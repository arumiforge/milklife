<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\JendelaPesan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Aturan mengganti cara start satu nomor (F15-09, K272) yang dipakai
 * bersama formulir satu nomor dan pengisian banyak nomor sekaligus
 * (F16-11, K326).
 *
 * - Nomor yang sudah punya hasil atau punya daftar heat dikunci tidak bisa
 *   diganti.
 * - Nomor yang sudah dibagi ke heat hanya bisa diganti bila admin mencentang
 *   "Hapus pembagian heat lama"; pembagian lamanya lalu dihapus
 *   (`SeriLintasan::hapusPembagianNomor()`), pesertanya tetap.
 * - Nomor yang cara start-nya sudah sama tidak diubah dan tidak dihitung
 *   sebagai galat.
 * - **Lintasan per heat** (F17-04, K333), hanya untuk Heat dan lintasan:
 *   bila diisi, setiap nomor yang diubah atau sudah Heat dan lintasan
 *   mendapat lintasan per heat itu (misalnya 4 untuk Kanga's Escape dan
 *   Formula 1). Urutan lintasan unggulan yang tidak cocok lagi dikosongkan
 *   (dipakai bawaan). Berlaku untuk pembagian berikutnya; pembagian yang
 *   sudah ada tidak berubah.
 * - **Banyak percobaan** (F17-11), 1 sampai `Percobaan::MAKSIMAL`: bila
 *   diisi, setiap nomor yang diubah atau sudah bercara start sama dan diisi
 *   per percobaan (nomor jarak dan komponen Trilomba jarak,
 *   `NomorLombaModel::pakaiPercobaan()`) mendapat banyak percobaan itu,
 *   misalnya 6 untuk Lempar Lembing atau 3 untuk komponen Trilomba (bawaan
 *   bila kosong: 4, komponen Trilomba 3, K376). Nomor lain dilewati dan
 *   dihitung di ringkasan.
 *
 *     $ganti = new GantiCaraStart();
 *     GantiCaraStart::halangan($seri->pembagianNomor($id), false);   // 'dibagi', 'dikunci', 'ada_hasil', atau null
 *     $hasil = $ganti->terapkan([12, 13, 14], CaraStart::LINTASAN, true);
 *     $hasil = $ganti->terapkan([20, 21], CaraStart::LINTASAN, false, 4);   // Kanga's Escape: 4 lintasan per heat
 *     $hasil = $ganti->terapkan([30, 31], CaraStart::LAPANGAN, false, null, 4);   // Lompat Jauh: 4 percobaan
 *     GantiCaraStart::teksRingkasan($hasil);   // "2 nomor diubah ke Heat dan lintasan. 1 nomor dilewati:"
 *
 * Setiap nomor yang berhasil diubah lewat `terapkan()` dicatat di riwayat
 * tindakan admin (`RiwayatAdmin::CARA_START`, F8-01); formulir satu nomor
 * memakai teks yang sama (`teksRiwayat()`, F17-51).
 */
final class GantiCaraStart
{
    public const ADA_HASIL = 'ada_hasil';
    public const DIKUNCI   = 'dikunci';
    public const DIBAGI    = 'dibagi';
    public const TIDAK_ADA = 'tidak_ada';

    /**
     * Alasan nomor dilewati, untuk ringkasan hasil.
     *
     * @var array<string, string>
     */
    public const ALASAN = [
        self::ADA_HASIL => 'sudah punya hasil',
        self::DIKUNCI   => 'daftar heat dikunci',
        self::DIBAGI    => 'sudah dibagi ke heat',
        self::TIDAK_ADA => 'tidak ditemukan, mungkin sudah dihapus',
    ];

    private BaseConnection $db;

    private SeriLintasan $seri;

    public function __construct(?BaseConnection $db = null, ?SeriLintasan $seri = null)
    {
        $this->db   = $db ?? db_connect();
        $this->seri = $seri ?? new SeriLintasan();
    }

    /**
     * Penghalang mengganti cara start menurut keadaan pembagian heat nomor
     * itu (`SeriLintasan::pembagianNomor()`), atau `null` bila boleh diganti.
     * Hasil didahulukan, lalu daftar dikunci, lalu sudah dibagi.
     *
     * @param array{dikunci: bool, ada_hasil: bool, dibagi: bool} $bagi
     */
    public static function halangan(array $bagi, bool $hapusPembagian): ?string
    {
        if ($bagi['ada_hasil']) {
            return self::ADA_HASIL;
        }

        if ($bagi['dikunci']) {
            return self::DIKUNCI;
        }

        if ($bagi['dibagi'] && ! $hapusPembagian) {
            return self::DIBAGI;
        }

        return null;
    }

    /**
     * Ganti cara start banyak nomor sekaligus (F16-11). Nomor yang terhalang
     * dilewati, nomor yang sudah sama tidak diubah; semuanya dalam satu
     * transaksi.
     *
     * @param list<int|string> $idNomor
     * @param int|null         $lintasanPerHeat 1 sampai `PembagiSeri::LINTASAN_MAKSIMAL`, hanya untuk Heat dan lintasan; `null` = tidak diubah
     * @param int|null         $jumlahPercobaan 1 sampai `Percobaan::MAKSIMAL`, hanya untuk nomor yang diisi per percobaan (F17-11); `null` = tidak diubah
     *
     * @return array{cara: string, diubah: list<array{id: int, nama: string}>, dilewati: list<array{id: int, nama: string, alasan: string}>, sama: int, pembagian_dihapus: int, lintasan: int|null, lintasan_diubah: int, percobaan: int|null, percobaan_diubah: int, percobaan_dipakai: int, percobaan_dilewati: int}
     */
    public function terapkan(array $idNomor, string $cara, bool $hapusPembagian, ?int $lintasanPerHeat = null, ?int $jumlahPercobaan = null): array
    {
        $lintasanPerHeat = $cara === CaraStart::LINTASAN && $lintasanPerHeat !== null && $lintasanPerHeat >= 1 && $lintasanPerHeat <= PembagiSeri::LINTASAN_MAKSIMAL ? $lintasanPerHeat : null;
        $jumlahPercobaan = $jumlahPercobaan !== null && $jumlahPercobaan >= 1 && $jumlahPercobaan <= Percobaan::MAKSIMAL ? $jumlahPercobaan : null;
        $hasil           = ['cara' => $cara, 'diubah' => [], 'dilewati' => [], 'sama' => 0, 'pembagian_dihapus' => 0, 'lintasan' => $lintasanPerHeat, 'lintasan_diubah' => 0, 'percobaan' => $jumlahPercobaan, 'percobaan_diubah' => 0, 'percobaan_dipakai' => 0, 'percobaan_dilewati' => 0];
        $id    = array_values(array_unique(array_filter(array_map('intval', $idNomor), static fn (int $i): bool => $i > 0)));

        if ($id === [] || ! CaraStart::sah($cara)) {
            return $hasil;
        }

        $model   = model(NomorLombaModel::class);
        $ada     = [];
        $riwayat = new RiwayatAdmin($this->db);
        // Komponen tiap tabel skor, untuk mengenali komponen Trilomba jarak (F17-11).
        $komponenTabel = $jumlahPercobaan === null ? [] : array_map(static fn (array $t): array => $t['komponen'], (new DataTabelSkor($this->db))->pilihan());

        // Urutan daftar Pengaturan > Nomor lomba: kelompok umur, lalu urutan nomor.
        foreach ($model->daftarLengkap() as $nomor) {
            if (in_array((int) $nomor['id'], $id, true)) {
                $ada[(int) $nomor['id']] = $nomor;
            }
        }

        foreach (array_diff($id, array_keys($ada)) as $hilang) {
            $hasil['dilewati'][] = ['id' => $hilang, 'nama' => 'Nomor #' . $hilang, 'alasan' => self::TIDAK_ADA];
        }

        $this->db->transBegin();

        try {
            foreach ($ada as $nomorId => $nomor) {
                $lama = CaraStart::dari($nomor['cara_start'] ?? null);
                $nama = NomorLombaModel::namaLengkap($nomor) . ' di ' . $nomor['nama_kelompok_umur'];

                if ($lama === $cara) {
                    $hasil['sama']++;
                    $this->aturLintasan($nomor, $nama, $lintasanPerHeat, $riwayat, $hasil);
                    $this->aturPercobaan($nomor, $nama, $jumlahPercobaan, $komponenTabel, $riwayat, $hasil);

                    continue;
                }

                $bagi   = $this->seri->pembagianNomor($nomorId);
                $alasan = self::halangan($bagi, $hapusPembagian);

                if ($alasan !== null) {
                    $hasil['dilewati'][] = ['id' => $nomorId, 'nama' => $nama, 'alasan' => $alasan];

                    continue;
                }

                $model->update($nomorId, ['cara_start' => $cara]);

                if ($bagi['dibagi']) {
                    $this->seri->hapusPembagianNomor($nomorId);
                    $hasil['pembagian_dihapus']++;
                }

                $riwayat->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::CARA_START, self::teksRiwayat($nama, $lama, $cara, $bagi['dibagi'], ' (ubah banyak nomor sekaligus)'));

                $hasil['diubah'][] = ['id' => $nomorId, 'nama' => $nama];
                $this->aturLintasan($nomor, $nama, $lintasanPerHeat, $riwayat, $hasil);
                $this->aturPercobaan($nomor, $nama, $jumlahPercobaan, $komponenTabel, $riwayat, $hasil);
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $hasil;
    }

    /**
     * Ringkasan riwayat admin untuk cara start yang diganti, dipakai
     * pengisian massal dan formulir satu nomor (F17-51), misalnya
     * "Cara start Lari 60 m Putra di KU 10 diganti dari belum diatur ke
     * Start bersama. Pembagian heat lama dihapus."
     *
     * @param string $asal keterangan di depan titik, misalnya " (ubah banyak nomor sekaligus)"
     */
    public static function teksRiwayat(string $nama, ?string $lama, string $baru, bool $pembagianDihapus, string $asal = ''): string
    {
        return 'Cara start ' . $nama . ' diganti dari ' . ($lama === null ? 'belum diatur' : CaraStart::LABEL[$lama])
            . ' ke ' . CaraStart::LABEL[$baru] . $asal . '.'
            . ($pembagianDihapus ? ' Pembagian heat lama dihapus.' : '');
    }

    /**
     * Simpan lintasan per heat satu nomor Heat dan lintasan (F17-04, K333)
     * bila berbeda; urutan lintasan unggulan yang tidak cocok dikosongkan.
     *
     * @param array<string, mixed>                                         $nomor baris `NomorLombaModel::daftarLengkap()`
     * @param array{lintasan: int|null, lintasan_diubah: int, cara: string} $hasil
     */
    private function aturLintasan(array $nomor, string $nama, ?int $lintasan, RiwayatAdmin $riwayat, array &$hasil): void
    {
        if ($lintasan === null) {
            return;
        }

        $baris = $this->db->table('nomor_lomba')->select('tempat_per_seri, urutan_lintasan')->where('id', (int) $nomor['id'])->get()->getRowArray() ?? [];
        $lama  = isset($baris['tempat_per_seri']) ? (int) $baris['tempat_per_seri'] : PembagiSeri::LINTASAN_BAWAAN;

        if ($lama === $lintasan && isset($baris['tempat_per_seri'])) {
            return;
        }

        $urutan = is_string($baris['urutan_lintasan'] ?? null) && $baris['urutan_lintasan'] !== '' && PembagiSeri::periksaUrutan($baris['urutan_lintasan'], $lintasan) === null ? $baris['urutan_lintasan'] : null;
        $this->db->table('nomor_lomba')->where('id', (int) $nomor['id'])->update(['tempat_per_seri' => $lintasan, 'urutan_lintasan' => $urutan]);
        $riwayat->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::CARA_START, 'Lintasan per heat ' . $nama . ' diganti dari ' . $lama . ' ke ' . $lintasan . ' (ubah banyak nomor sekaligus).');
        $hasil['lintasan_diubah']++;
    }

    /**
     * Simpan banyak percobaan satu nomor (F17-11) bila nomornya diisi per
     * percobaan dan banyaknya berbeda; nomor tanpa percobaan dihitung
     * dilewati.
     *
     * @param array<string, mixed>                                              $nomor         baris `NomorLombaModel::daftarLengkap()`
     * @param array<int, list<array{kode: string, nama: string, jenis: string}>> $komponenTabel id tabel skor => komponennya
     * @param array{percobaan: int|null, percobaan_diubah: int, percobaan_dipakai: int, percobaan_dilewati: int} $hasil
     */
    private function aturPercobaan(array $nomor, string $nama, ?int $jumlah, array $komponenTabel, RiwayatAdmin $riwayat, array &$hasil): void
    {
        if ($jumlah === null) {
            return;
        }

        $isian = [
            'jenis_hasil'   => (string) ($nomor['jenis_hasil'] ?? ''),
            'nama'          => (string) ($nomor['nama'] ?? ''),
            'tabel_skor_id' => (string) ($nomor['tabel_skor_id'] ?? ''),
            'komponen_skor' => (string) ($nomor['komponen_skor'] ?? ''),
        ];

        if (! NomorLombaModel::pakaiPercobaan($isian, $komponenTabel)) {
            $hasil['percobaan_dilewati']++;

            return;
        }

        $hasil['percobaan_dipakai']++;
        // Kosong = bawaan menurut nomor (K376): komponen Trilomba jarak 3, selain itu 4.
        $lama = Percobaan::jumlah($nomor['jumlah_percobaan'] ?? null, $isian['jenis_hasil'] === JenisHasil::MULTI ? Percobaan::BAWAAN_TRILOMBA : Percobaan::BAWAAN);

        if ($lama === $jumlah && ($nomor['jumlah_percobaan'] ?? null) !== null) {
            return;
        }

        $this->db->table('nomor_lomba')->where('id', (int) $nomor['id'])->update(['jumlah_percobaan' => $jumlah]);
        $riwayat->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::CARA_START, 'Banyak percobaan ' . $nama . ' diganti dari ' . $lama . ' ke ' . $jumlah . ' (ubah banyak nomor sekaligus).');
        $hasil['percobaan_diubah']++;
    }

    /**
     * Jendela pesan panel admin untuk hasil `terapkan()` (F16-06, K322):
     * kalimat ringkasan, daftar nomor yang dilewati beserta alasannya, dan
     * langkah berikutnya. Berjenis peringatan bila ada yang dilewati.
     *
     * @param array{cara: string, diubah: list<mixed>, dilewati: list<array{id: int, nama: string, alasan: string}>, sama: int, pembagian_dihapus: int, lintasan?: int|null, lintasan_diubah?: int, percobaan?: int|null, percobaan_diubah?: int, percobaan_dipakai?: int, percobaan_dilewati?: int} $hasil
     *
     * @return array{judul: string, isi: string, rincian: list<string>, jenis: string, catatan: string}
     */
    public static function jendela(array $hasil): array
    {
        $lewat = $hasil['dilewati'];

        return JendelaPesan::buat(
            'Cara start diubah',
            array_map(static fn (array $l): string => $l['nama'] . ': ' . (self::ALASAN[$l['alasan']] ?? $l['alasan']), $lewat),
            $lewat === [] ? 'sukses' : 'peringatan',
            self::teksRingkasan($hasil),
            $lewat === [] ? '' : 'Nomor yang dilewati bisa diubah lewat tombol Ubah setelah hasilnya dikosongkan atau kunci daftar heat-nya dibuka. Untuk nomor yang sudah dibagi, centang "Hapus pembagian heat lama" lalu terapkan lagi.',
        );
    }

    /**
     * Kalimat pembuka ringkasan hasil `terapkan()`, misalnya "28 nomor
     * diubah ke Heat dan lintasan. 3 nomor dilewati:". Daftar nomor yang
     * dilewati ditulis tampilan.
     *
     * @param array{cara: string, diubah: list<mixed>, dilewati: list<mixed>, sama: int, pembagian_dihapus: int, lintasan?: int|null, lintasan_diubah?: int, percobaan?: int|null, percobaan_diubah?: int, percobaan_dipakai?: int, percobaan_dilewati?: int} $hasil
     */
    public static function teksRingkasan(array $hasil): string
    {
        $label   = CaraStart::LABEL[$hasil['cara']] ?? $hasil['cara'];
        $diubah  = count($hasil['diubah']);
        $lewat   = count($hasil['dilewati']);
        $kalimat = [$diubah > 0 ? $diubah . ' nomor diubah ke ' . $label . '.' : 'Tidak ada nomor yang diubah.'];

        if ($hasil['pembagian_dihapus'] > 0) {
            $kalimat[] = 'Pembagian heat lama ' . $hasil['pembagian_dihapus'] . ' nomor dihapus. Bagi lagi di menu Heat dan lintasan.';
        }

        if ($hasil['sama'] > 0) {
            $kalimat[] = $hasil['sama'] . ' nomor sudah ' . $label . ', jadi ' . (($hasil['lintasan'] ?? null) === null && ($hasil['percobaan'] ?? null) === null ? '' : 'cara start-nya ') . 'tidak diubah.';
        }

        if (($hasil['lintasan'] ?? null) !== null) {
            $kalimat[] = ($hasil['lintasan_diubah'] ?? 0) > 0
                ? 'Lintasan per heat ' . $hasil['lintasan_diubah'] . ' nomor menjadi ' . $hasil['lintasan'] . '. Berlaku saat heat dibagi berikutnya; babak yang sudah dibagi dan belum dikunci perlu dibagi ulang.'
                : 'Lintasan per heat nomor yang dipilih sudah ' . $hasil['lintasan'] . '.';
        }

        // Banyak percobaan (F17-11).
        if (($hasil['percobaan'] ?? null) !== null) {
            if (($hasil['percobaan_diubah'] ?? 0) > 0) {
                $kalimat[] = 'Banyak percobaan ' . $hasil['percobaan_diubah'] . ' nomor menjadi ' . $hasil['percobaan'] . '.';
            } elseif (($hasil['percobaan_dipakai'] ?? 0) > 0) {
                $kalimat[] = 'Banyak percobaan nomor lompat dan lempar yang dipilih sudah ' . $hasil['percobaan'] . '.';
            }

            if (($hasil['percobaan_dilewati'] ?? 0) > 0) {
                $kalimat[] = $hasil['percobaan_dilewati'] . ' nomor tidak memakai percobaan, jadi banyak percobaannya tidak diubah.';
            }
        }

        if ($lewat > 0) {
            $kalimat[] = $lewat . ' nomor dilewati:';
        }

        return implode(' ', $kalimat);
    }
}
