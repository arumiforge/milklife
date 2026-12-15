<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\RiwayatAdmin;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Hasil gabungan nomor multi-lomba dari beberapa nomor komponen (F17-01, K330).
 *
 * Panitia boleh menjalankan tiap komponen Trilomba sebagai nomor sendiri
 * (misalnya "Trilomba - 60 m", "Trilomba - Lompat Jauh", "Trilomba - Tolak
 * Peluru" Putra KU 12) supaya punya kode, jam, dan cara start sendiri. Nomor
 * gabungan ("Trilomba" Putra KU 12) memakai tabel skor yang sama dengan semua
 * komponennya; tiap nomor komponen menandai nomor gabungannya di
 * `nomor_lomba.gabung_ke`.
 *
 * - Nomor gabungan: nomor multi-lomba **lebih dari satu komponen** (Trilomba
 *   utuh); nomor satu komponen ("Trilomba - Lompat Jauh") tidak ditawari
 *   menjadi nomor gabungan (F17-20).
 * - Calon komponen: nomor individu multi-lomba **satu komponen** di kelompok
 *   umur dan kategori yang sama, dengan tabel skor yang sama, dan bukan nomor
 *   gabungan; komponen yang sudah tersimpan tetap tampil (F17-20).
 * - Gabungkan: peserta babak Final nomor gabungan = semua atlet di babak
 *   Final komponennya (tanpa daftar ulang ke nomor itu); prestasi mentah tiap
 *   komponen disalin, lalu poin dan totalnya dihitung seperti isian wasit
 *   (`HasilLomba::simpanHasil()`). Peringkat tidak diubah: admin atau wasit
 *   mengisinya (K197, K299), misalnya lewat Isi peringkat dari prestasi.
 *   Boleh diulang setiap kali hasil komponen berubah.
 * - Nomor komponen tidak memberi juara di klasemen (`HasilLomba::juara()`).
 *
 *     $gabungan = new GabunganNomor();
 *     $gabungan->calon($nomor);              // nomor yang bisa dipilih sebagai komponen
 *     $gabungan->simpanKomponen($nomor, [22, 74, 75]);
 *     $gabungan->gabungkan($nomor);          // ['babak_id' => 101, 'atlet' => 24, 'belum' => [...]]
 */
final class GabunganNomor
{
    /**
     * Keterangan atlet yang tidak punya prestasi di komponen mana pun, bila
     * komponennya tidak menyebut keterangan yang berlaku untuk multi-lomba.
     */
    public const KETERANGAN_KOSONG = 'DNS';

    private BaseConnection $db;

    private HasilLomba $hasil;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db    = $db ?? db_connect();
        $this->hasil = new HasilLomba($this->db);
    }

    /**
     * Nomor ini bisa menjadi nomor gabungan? Individu, multi-lomba dengan
     * lebih dari satu komponen (F17-20), dan bukan komponen nomor lain. Murni.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     */
    public static function bisaGabungan(array $nomor, ?int $gabungKe): bool
    {
        return $nomor['jenis'] === 'individu' && $nomor['jenis_hasil'] === JenisHasil::MULTI && count((array) $nomor['komponen']) > 1 && $gabungKe === null;
    }

    /**
     * Id nomor gabungan milik nomor ini, atau `null`.
     */
    public function gabungKe(int $nomorId): ?int
    {
        $baris = $this->db->table('nomor_lomba')->select('gabung_ke')->where('id', $nomorId)->get()->getRowArray();

        if (! is_array($baris) || $baris['gabung_ke'] === null) {
            return null;
        }

        $ada = $this->db->table('nomor_lomba')->select('id')->where('id', (int) $baris['gabung_ke'])->get()->getRowArray();

        return is_array($ada) && (int) $baris['gabung_ke'] !== $nomorId ? (int) $baris['gabung_ke'] : null;
    }

    /**
     * Calon komponen nomor gabungan, urut seperti daftar nomor lomba.
     *
     * @param array<string, mixed> $gabungan `HasilLomba::nomor()`
     *
     * @return list<array{id: int, nama: string, nama_kalimat: string, komponen: list<array{kode: string, nama: string, jenis: string}>, dipilih: bool, milik_lain: string|null}>
     */
    public function calon(array $gabungan): array
    {
        $induk = array_flip(array_map('intval', array_column($this->db->table('nomor_lomba')->select('gabung_ke')->where('gabung_ke IS NOT NULL', null, false)->get()->getResultArray(), 'gabung_ke')));
        $nama  = array_column($this->db->table('nomor_lomba')->select('id, nama, kategori')->get()->getResultArray(), null, 'id');
        $calon = [];

        $baris = $this->db->table('nomor_lomba')
            ->select('id, gabung_ke')
            ->where('kelompok_umur_id', $gabungan['kelompok_umur_id'])
            ->where('kategori', $gabungan['kategori'])
            ->where('jenis', 'individu')
            ->where('jenis_hasil', JenisHasil::MULTI)
            ->where('tabel_skor_id', $gabungan['tabel_skor_id'])
            ->where('id !=', $gabungan['id'])
            ->orderBy('urutan')->orderBy('id')
            ->get()->getResultArray();

        foreach ($baris as $b) {
            $id = (int) $b['id'];

            // Nomor gabungan lain tidak bisa menjadi komponen.
            if (isset($induk[$id])) {
                continue;
            }

            $nomor = $this->hasil->nomor($id);

            if ($nomor === null) {
                continue;
            }

            $dipilih = $b['gabung_ke'] !== null && (int) $b['gabung_ke'] === $gabungan['id'];

            // Hanya nomor satu komponen yang menjadi komponen (F17-20), kecuali sudah tersimpan.
            if (count((array) $nomor['komponen']) !== 1 && ! $dipilih) {
                continue;
            }

            $milik = $b['gabung_ke'] === null || (int) $b['gabung_ke'] === $gabungan['id'] || ! isset($nama[(int) $b['gabung_ke']]) ? null : NomorLombaModel::namaLengkap($nama[(int) $b['gabung_ke']]);

            $calon[] = [
                'id'           => $id,
                'nama'         => $nomor['nama'],
                'nama_kalimat' => $nomor['nama_kalimat'],
                'komponen'     => $nomor['komponen'],
                'dipilih'      => $dipilih,
                'milik_lain'   => $milik,
            ];
        }

        return $calon;
    }

    /**
     * Periksa pilihan komponen (murni): semuanya calon yang bebas, komponen
     * skornya ada di nomor gabungan, dan tidak ada komponen yang dipakai dua
     * nomor. `null` bila boleh disimpan.
     *
     * @param array<string, mixed>                                                                                          $gabungan `HasilLomba::nomor()`
     * @param list<array{id: int, nama: string, nama_kalimat?: string, komponen: list<array{kode: string, nama: string}>, milik_lain: string|null}> $calon    `calon()`
     * @param list<int>                                                                                                     $dipilih
     */
    public static function periksaPilihan(array $gabungan, array $calon, array $dipilih): ?string
    {
        $calon    = array_column($calon, null, 'id');
        $kodeSah  = array_column($gabungan['komponen'], 'nama', 'kode');
        $pemakai  = [];

        foreach ($dipilih as $id) {
            $c = $calon[$id] ?? null;

            if ($c === null) {
                return 'Ada nomor yang tidak bisa dipilih sebagai komponen. Muat ulang halaman, lalu pilih lagi.';
            }

            // Nama untuk kalimat, putra/putri huruf kecil (K398 butir 8).
            $namaC = (string) ($c['nama_kalimat'] ?? $c['nama']);

            if ($c['milik_lain'] !== null) {
                return $namaC . ' sudah menjadi komponen ' . $c['milik_lain'] . '. Lepaskan dulu di halaman hasil nomor itu.';
            }

            foreach ($c['komponen'] as $k) {
                if (! isset($kodeSah[$k['kode']])) {
                    return $namaC . ' memakai komponen ' . $k['nama'] . ', padahal ' . ($gabungan['nama_kalimat'] ?? $gabungan['nama']) . ' tidak menghitungnya. Periksa komponen skor kedua nomor di Pengaturan > Nomor lomba.';
                }

                if (isset($pemakai[$k['kode']])) {
                    return 'Komponen ' . $k['nama'] . ' dipakai dua nomor: ' . $pemakai[$k['kode']] . ' dan ' . $namaC . '. Pilih salah satu.';
                }

                $pemakai[$k['kode']] = $namaC;
            }
        }

        return null;
    }

    /**
     * Simpan nomor komponen: yang dipilih ditandai, yang dilepas dikosongkan.
     *
     * @param array<string, mixed> $gabungan `HasilLomba::nomor()`
     * @param list<int>            $dipilih
     *
     * @return string|null galat, `null` bila tersimpan
     */
    public function simpanKomponen(array $gabungan, array $dipilih): ?string
    {
        $dipilih = array_values(array_unique(array_map('intval', $dipilih)));
        $galat   = self::periksaPilihan($gabungan, $this->calon($gabungan), $dipilih);

        if ($galat !== null) {
            return $galat;
        }

        $sekarang = date('Y-m-d H:i:s');

        try {
            $this->transaksi(function () use ($gabungan, $dipilih, $sekarang): void {
                $lepas = $this->db->table('nomor_lomba')->where('gabung_ke', $gabungan['id']);

                if ($dipilih !== []) {
                    $lepas->whereNotIn('id', $dipilih);
                }

                $lepas->update(['gabung_ke' => null, 'diubah_pada' => $sekarang]);

                if ($dipilih !== []) {
                    $this->db->table('nomor_lomba')->whereIn('id', $dipilih)->update(['gabung_ke' => $gabungan['id'], 'diubah_pada' => $sekarang]);
                }

                $nama = array_column($this->calon($gabungan), 'nama', 'id');
                $daftar = array_map(static fn (int $id): string => (string) ($nama[$id] ?? $id), $dipilih);
                (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::GABUNG_HASIL, 'Komponen ' . $gabungan['nama'] . ' ' . $gabungan['kelompok_umur'] . ': '
                    . ($daftar === [] ? 'dilepas semua.' : implode(', ', $daftar) . '.'));
            });
        } catch (Throwable $e) {
            log_message('error', 'Simpan komponen {nomor}: {pesan}', ['nomor' => $gabungan['id'], 'pesan' => $e->getMessage()]);

            return 'Pilihan komponen belum tersimpan. Coba lagi.';
        }

        return null;
    }

    /**
     * Keadaan komponen untuk halaman hasil nomor gabungan: tiap komponen
     * dengan babak Final, banyak peserta, dan banyak yang sudah berhasil
     * (prestasi komponen atau keterangan); `kurang` = komponen skor nomor
     * gabungan yang belum ada nomornya.
     *
     * @param array<string, mixed> $gabungan `HasilLomba::nomor()`
     *
     * @return array{komponen: list<array{id: int, nama: string, nama_kalimat: string, babak_id: int|null, peserta: int, terisi: int, hasil: list<array<string, mixed>>, kode: list<string>}>, kurang: list<string>, babak_id: int|null}
     */
    public function keadaan(array $gabungan): array
    {
        $komponen = [];
        $dipakai  = [];

        foreach ($this->db->table('nomor_lomba')->select('id')->where('gabung_ke', $gabungan['id'])->where('id !=', $gabungan['id'])->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $b) {
            $nomor = $this->hasil->nomor((int) $b['id']);

            if ($nomor === null) {
                continue;
            }

            $final = $this->finalId($nomor['id']);
            $hasil = $final === null ? [] : $this->hasil->hasilBabak($final, $nomor);
            $kode  = array_column($nomor['komponen'], 'kode');

            foreach ($kode as $k) {
                $dipakai[$k] = true;
            }

            $komponen[] = [
                'id'           => $nomor['id'],
                'nama'         => $nomor['nama'],
                'nama_kalimat' => $nomor['nama_kalimat'],
                'babak_id'     => $final,
                'peserta'      => count($hasil),
                'terisi'       => count(array_filter($hasil, static fn (array $h): bool => self::terisi($h, $kode))),
                'hasil'        => $hasil,
                'kode'         => $kode,
            ];
        }

        return [
            'komponen' => $komponen,
            'kurang'   => array_values(array_map(static fn (array $k): string => $k['nama'], array_filter($gabungan['komponen'], static fn (array $k): bool => ! isset($dipakai[$k['kode']])))),
            'babak_id' => $this->finalId($gabungan['id']),
        ];
    }

    /**
     * Satu baris hasil komponen sudah berhasil? Ada prestasi di salah satu
     * komponennya, atau keterangan (DNS, DNF, DQ, NM). Murni.
     *
     * @param array<string, mixed> $h    satu baris `HasilLomba::hasilBabak()`
     * @param list<string>         $kode kode komponen nomor itu
     */
    public static function terisi(array $h, array $kode): bool
    {
        if (($h['keterangan'] ?? null) !== null) {
            return true;
        }

        foreach ($kode as $k) {
            if (($h['rincian_isian'][$k] ?? '') !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Isian nomor gabungan per atlet dari hasil komponennya (murni): teks
     * prestasi tiap kode komponen (kosong = 0 poin, K143) dan keterangan.
     * Atlet tanpa prestasi di komponen mana pun mendapat keterangan komponen
     * pertama yang berlaku untuk multi-lomba (DNS, DNF, DQ), atau DNS.
     *
     * @param list<string>                                                                           $kode     kode komponen nomor gabungan
     * @param array<string, array{komponen: array<string, string>, keterangan: list<string|null>}> $perAtlet kunci atlet => isian dari komponen
     *
     * @return array<string, array{komponen: array<string, string>, keterangan: string}>
     */
    public static function isian(array $kode, array $perAtlet): array
    {
        $isian = [];

        foreach ($perAtlet as $kunci => $a) {
            $komponen = [];

            foreach ($kode as $k) {
                $komponen[$k] = (string) ($a['komponen'][$k] ?? '');
            }

            $keterangan = '';

            if (implode('', $komponen) === '') {
                $keterangan = self::KETERANGAN_KOSONG;

                foreach ($a['keterangan'] as $ket) {
                    if ($ket !== null && ! in_array($ket, Peringkat::HANYA_JARAK, true)) {
                        $keterangan = $ket;

                        break;
                    }
                }
            }

            $isian[$kunci] = ['komponen' => $komponen, 'keterangan' => $keterangan];
        }

        return $isian;
    }

    /**
     * Isian komponen per atlet dari Final tiap komponen (murni), bahan
     * `isian()`: kunci atlet => teks prestasi per kode komponen dan
     * keterangan tiap komponen. Dipakai `gabungkan()` dan Pengecekan
     * Trilomba (F17-09) supaya keduanya membaca hasil komponen dengan cara
     * yang sama.
     *
     * @param list<array{kode: list<string>, hasil: list<array<string, mixed>>}> $komponen `keadaan()['komponen']`
     *
     * @return array<string, array{komponen: array<string, string>, keterangan: list<string|null>}>
     */
    public static function perAtlet(array $komponen): array
    {
        $perAtlet = [];

        foreach ($komponen as $k) {
            foreach ($k['hasil'] as $h) {
                if (! str_starts_with((string) $h['kunci'], 'a:')) {
                    continue;
                }

                $perAtlet[$h['kunci']] ??= ['komponen' => [], 'keterangan' => []];

                foreach ($k['kode'] as $kode) {
                    $perAtlet[$h['kunci']]['komponen'][$kode] = (string) ($h['rincian_isian'][$kode] ?? '');
                }

                $perAtlet[$h['kunci']]['keterangan'][] = $h['keterangan'];
            }
        }

        return $perAtlet;
    }

    /**
     * Gabungkan hasil komponen ke babak Final nomor gabungan (dibuat bila
     * belum ada). Peserta disamakan dengan atlet di Final komponen; prestasi
     * dan poin ditulis ulang, peringkat dibiarkan.
     *
     * @param array<string, mixed> $gabungan `HasilLomba::nomor()`
     *
     * @return array{galat: string}|array{babak_id: int, atlet: int, belum: list<string>}
     */
    public function gabungkan(array $gabungan): array
    {
        $keadaan = $this->keadaan($gabungan);

        if ($keadaan['komponen'] === []) {
            return ['galat' => 'Pilih dulu nomor komponennya, lalu gabungkan lagi.'];
        }

        $belum = [];

        foreach ($keadaan['komponen'] as $k) {
            if ($k['babak_id'] === null) {
                return ['galat' => $k['nama_kalimat'] . ' belum punya babak Final. Gabungkan setelah semua komponen punya hasil Final.'];
            }

            if ($k['terisi'] === 0) {
                return ['galat' => 'Hasil ' . $k['nama'] . ' belum diisi. Gabungkan setelah semua komponen punya hasil.'];
            }

            if ($k['terisi'] < $k['peserta']) {
                $belum[] = $k['nama'] . ': ' . ($k['peserta'] - $k['terisi']) . ' atlet belum punya hasil';
            }
        }

        $perAtlet = self::perAtlet($keadaan['komponen']);
        $babakId  = $keadaan['babak_id'];

        if ($babakId === null) {
            $baru = $this->hasil->tambahBabak($gabungan['id'], 'Final', true, 'kosong');

            if (isset($baru['galat'])) {
                return ['galat' => 'Babak Final ' . $gabungan['nama'] . ' belum bisa dibuat: ' . implode(' ', $baru['galat'])];
            }

            $babakId = (int) $baru['id'];
        }

        try {
            $idHasil = $this->samakanPeserta($babakId, array_keys($perAtlet));
        } catch (Throwable $e) {
            log_message('error', 'Gabungkan hasil {nomor}: {pesan}', ['nomor' => $gabungan['id'], 'pesan' => $e->getMessage()]);

            return ['galat' => 'Peserta ' . $gabungan['nama'] . ' belum bisa disamakan dengan komponennya. Coba lagi.'];
        }

        $kiriman = [];

        foreach (self::isian(array_column($gabungan['komponen'], 'kode'), $perAtlet) as $kunci => $isi) {
            if (isset($idHasil[$kunci])) {
                $kiriman[$idHasil[$kunci]] = $isi;
            }
        }

        $galat = $this->hasil->simpanHasil($babakId, $kiriman);

        if ($galat !== []) {
            return ['galat' => 'Hasil gabungan belum tersimpan: ' . implode(' ', array_unique(array_values($galat)))];
        }

        (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::GABUNG_HASIL, 'Hasil ' . implode(', ', array_column($keadaan['komponen'], 'nama')) . ' digabung ke ' . $gabungan['nama'] . ' ' . $gabungan['kelompok_umur'] . ' (' . count($kiriman) . ' atlet).');

        return ['babak_id' => $babakId, 'atlet' => count($kiriman), 'belum' => $belum];
    }

    /**
     * Samakan peserta babak dengan daftar atlet: yang belum ada ditambah,
     * yang tidak ada lagi di komponen dihapus.
     *
     * @param list<string> $kunci kunci atlet `a:<id>`
     *
     * @return array<string, int> kunci atlet => id baris hasil
     */
    private function samakanPeserta(int $babakId, array $kunci): array
    {
        $ingin = [];

        foreach ($kunci as $k) {
            $ingin[(int) substr($k, 2)] = true;
        }

        $sekarang = date('Y-m-d H:i:s');

        $ada = $this->transaksi(function () use ($babakId, $ingin, $sekarang): array {
            $ada = [];

            foreach ($this->db->table('hasil')->select('id, atlet_id')->where('babak_id', $babakId)->get()->getResultArray() as $h) {
                $atlet = $h['atlet_id'] === null ? 0 : (int) $h['atlet_id'];

                if (! isset($ingin[$atlet]) || isset($ada[$atlet])) {
                    $this->db->table('hasil')->where('id', (int) $h['id'])->delete();

                    continue;
                }

                $ada[$atlet] = (int) $h['id'];
            }

            foreach (array_keys($ingin) as $atlet) {
                if (! isset($ada[$atlet])) {
                    $this->db->table('hasil')->insert(['babak_id' => $babakId, 'atlet_id' => $atlet, 'pendaftaran_id' => null, 'regu' => null, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
                    $ada[$atlet] = (int) $this->db->insertID();
                }
            }

            return $ada;
        });

        $hasil = [];

        foreach ($ada as $atlet => $id) {
            $hasil['a:' . $atlet] = $id;
        }

        return $hasil;
    }

    /**
     * Jalankan `$kerja` dalam satu transaksi (pola `HasilLomba::transaksi()`:
     * transBegin/transCommit dalam try/catch).
     *
     * @template T
     *
     * @param callable(): T $kerja
     *
     * @return T
     */
    private function transaksi(callable $kerja): mixed
    {
        $this->db->transBegin();

        try {
            $hasil = $kerja();
            $this->db->transCommit();

            return $hasil;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Id babak Final satu nomor, atau `null`.
     */
    private function finalId(int $nomorId): ?int
    {
        $b = $this->db->table('babak')->select('id')->where('nomor_lomba_id', $nomorId)->where('final', 1)->orderBy('id')->get()->getRowArray();

        return is_array($b) ? (int) $b['id'] : null;
    }
}
