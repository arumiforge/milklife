<?php

namespace App\Libraries\Hasil;

use App\Libraries\Istilah;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Pengecekan Trilomba (F17-09): langkah nomor gabungan Trilomba dari nomor
 * komponennya (F17-01, K330) sudah lengkap dan sesuai? Hanya membaca; cara
 * menggabungkan tetap di `GabunganNomor`.
 *
 * Satu kartu per nomor gabungan: nomor yang bisa menjadi nomor gabungan
 * (`GabunganNomor::bisaGabungan()`) dan sudah punya nomor komponen atau
 * punya calon komponen. Trilomba yang dilombakan utuh tanpa nomor komponen
 * tidak diperiksa. Langkah tiap kartu, urut kerja admin:
 *
 * - `nomor`: nomor gabungan tidak bertanda Tidak dilombakan (multi-lomba dan
 *   bertabel skor sudah syarat kartu);
 * - `komponen`: satu nomor per komponen tabel skor, satu komponen per nomor,
 *   KU, kategori, dan tabel skor sama;
 * - `final`: tiap komponen punya cara start, babak Final, peserta, dan hasil
 *   (prestasi atau keterangan) untuk semua atlet;
 * - `atlet`: atlet Final semua komponen sama; yang tidak ikut satu komponen
 *   disebut namanya;
 * - `gabung`: isi Final nomor gabungan sama dengan hasil komponen sekarang
 *   (`GabunganNomor::perAtlet()` dan `isian()`), jadi Gabungkan hasil sudah
 *   dijalankan setelah perubahan hasil komponen terakhir. Isinya yang
 *   dibandingkan, bukan waktu ubah, karena simpan tanpa perubahan tidak
 *   menulis waktu baru;
 * - `peringkat`: semua atlet yang dinilai sudah berperingkat;
 * - `terbit`: hasil nomor gabungan sudah diterbitkan;
 * - `upp`: nomor gabungan, langsung atau lewat komponennya, masuk tepat satu
 *   butir UPP (Rekap UPP mengganti komponen dengan nomor gabungannya, F17-07).
 *
 *     $cek = new PengecekanTrilomba();
 *     $cek->semua();                       // [['nomor' => […], 'judul' => 'Trilomba Putra KU 12', 'langkah' => […], 'beres' => false, 'perlu' => 2], …]
 *     PengecekanTrilomba::ringkas($kartu); // ['jumlah' => 2, 'belum' => ['Trilomba Putri KU 12']]
 */
final class PengecekanTrilomba
{
    private BaseConnection $db;

    private HasilLomba $hasil;

    private GabunganNomor $gabungan;

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $upp = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db       = $db ?? db_connect();
        $this->hasil    = new HasilLomba($this->db);
        $this->gabungan = new GabunganNomor($this->db);
    }

    /**
     * Semua kartu, urut kelompok umur lalu urutan nomor.
     *
     * @return list<array{nomor: array<string, mixed>, judul: string, langkah: list<array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}>, beres: bool, perlu: int}>
     */
    public function semua(): array
    {
        $kartu = [];

        foreach ($this->db->table('nomor_lomba nl')
            ->select('nl.id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->where('nl.jenis', 'individu')
            ->where('nl.jenis_hasil', JenisHasil::MULTI)
            ->orderBy('ku.urutan')->orderBy('nl.urutan')->orderBy('nl.id')
            ->get()->getResultArray() as $b) {
            $nomor = $this->hasil->nomor((int) $b['id']);

            if ($nomor === null || ! GabunganNomor::bisaGabungan($nomor, $this->gabungan->gabungKe($nomor['id']))) {
                continue;
            }

            $punya = $this->db->table('nomor_lomba')->where('gabung_ke', $nomor['id'])->where('id !=', $nomor['id'])->countAllResults() > 0;

            if (! $punya && $this->gabungan->calon($nomor) === []) {
                continue;
            }

            $kartu[] = $this->kartu($nomor);
        }

        return $kartu;
    }

    /**
     * Banyak kartu dan judul kartu yang belum beres (murni), untuk ringkasan
     * di halaman Pengecekan.
     *
     * @param list<array{judul: string, beres: bool}> $kartu
     *
     * @return array{jumlah: int, belum: list<string>}
     */
    public static function ringkas(array $kartu): array
    {
        return [
            'jumlah' => count($kartu),
            'belum'  => array_values(array_map(static fn (array $k): string => $k['judul'], array_filter($kartu, static fn (array $k): bool => ! $k['beres']))),
        ];
    }

    /**
     * Satu kartu nomor gabungan.
     *
     * @param array<string, mixed> $gabungan `HasilLomba::nomor()`
     *
     * @return array{nomor: array<string, mixed>, judul: string, langkah: list<array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}>, beres: bool, perlu: int}
     */
    public function kartu(array $gabungan): array
    {
        $keadaan  = $this->gabungan->keadaan($gabungan);
        $komponen = [];

        foreach ($keadaan['komponen'] as $k) {
            $komponen[] = $k + ['nomor' => $this->hasil->nomor($k['id'])];
        }

        $finalId = $keadaan['babak_id'];
        $hasilG  = $finalId === null ? [] : $this->hasil->hasilBabak($finalId, $gabungan);

        $langkah = [
            $this->langkahNomor($gabungan),
            self::langkahKomponen($gabungan, $komponen, $keadaan['kurang']),
            self::langkahFinal($komponen),
            self::langkahAtlet($komponen),
            self::langkahGabung($gabungan, $komponen, $finalId, $hasilG),
            self::langkahPeringkat($finalId, $hasilG),
            self::langkahTerbit($gabungan),
            $this->langkahUpp($gabungan, $komponen),
        ];

        $perlu = count(array_filter($langkah, static fn (array $l): bool => ! $l['beres']));

        return [
            'nomor'   => $gabungan,
            'judul'   => $gabungan['nama'] . ' ' . $gabungan['kelompok_umur'],
            'langkah' => $langkah,
            'beres'   => $perlu === 0,
            'perlu'   => $perlu,
        ];
    }

    /**
     * Atlet yang tidak ada di Final semua komponen (murni): nama atlet =>
     * nama komponen yang tidak memuatnya, urut nama.
     *
     * @param list<array{nama: string, nama_kalimat?: string, hasil: list<array<string, mixed>>}> $komponen
     *
     * @return array<string, list<string>>
     */
    public static function atletTidakLengkap(array $komponen): array
    {
        $nama = [];
        $ikut = [];

        foreach ($komponen as $i => $k) {
            foreach ($k['hasil'] as $h) {
                if (str_starts_with((string) $h['kunci'], 'a:')) {
                    $nama[$h['kunci']]     = (string) $h['nama'];
                    $ikut[$h['kunci']][$i] = true;
                }
            }
        }

        $hasil = [];

        foreach ($nama as $kunci => $n) {
            $tidak = [];

            foreach ($komponen as $i => $k) {
                if (! isset($ikut[$kunci][$i])) {
                    // Dipakai di kalimat, putra/putri huruf kecil (K398 butir 8).
                    $tidak[] = (string) ($k['nama_kalimat'] ?? $k['nama']);
                }
            }

            if ($tidak !== []) {
                $hasil[$n . (isset($hasil[$n]) ? ' (' . $kunci . ')' : '')] = $tidak;
            }
        }

        ksort($hasil);

        return $hasil;
    }

    /**
     * Banyak atlet yang isi Final nomor gabungannya berbeda dengan hasil
     * komponen sekarang (murni): atlet yang belum ada, yang tidak ada lagi di
     * komponen, atau yang prestasi komponen atau keterangannya beda.
     *
     * @param array<string, array{komponen: array<string, string>, keterangan: string}> $harapan `GabunganNomor::isian()`
     * @param list<array<string, mixed>>                                               $hasil   `HasilLomba::hasilBabak()` Final nomor gabungan
     */
    public static function beda(array $harapan, array $hasil): int
    {
        $ada  = [];
        $beda = 0;

        foreach ($hasil as $h) {
            $ada[(string) $h['kunci']] = ['komponen' => (array) $h['rincian_isian'], 'keterangan' => (string) ($h['keterangan'] ?? '')];
        }

        foreach ($harapan as $kunci => $isi) {
            $sekarang = $ada[$kunci] ?? null;
            unset($ada[$kunci]);

            if ($sekarang === null || $sekarang['keterangan'] !== $isi['keterangan']) {
                $beda++;

                continue;
            }

            foreach ($isi['komponen'] as $kode => $teks) {
                if ((string) ($sekarang['komponen'][$kode] ?? '') !== $teks) {
                    $beda++;

                    break;
                }
            }
        }

        return $beda + count($ada);
    }

    /**
     * @param array<string, mixed> $gabungan
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private function langkahNomor(array $gabungan): array
    {
        $beres = (bool) ($gabungan['dilombakan'] ?? true);

        return self::langkah('nomor', 'Nomor gabungan', $beres,
            $beres
                ? 'Multi-lomba dengan ' . count((array) $gabungan['komponen']) . ' komponen tabel skor, dilombakan.'
                : 'Bertanda Tidak dilombakan. Selama tanda itu menyala, total poinnya tidak tampil di Hasil dan juaranya tidak dihitung di klasemen.',
            [],
            $beres ? [] : [self::tautan('Ubah di Pengaturan > Nomor lomba', 'admin/pengaturan/nomor-lomba/' . $gabungan['id'] . '/ubah')]);
    }

    /**
     * @param array<string, mixed>             $gabungan
     * @param list<array<string, mixed>>       $komponen `keadaan()['komponen']` dengan `nomor`
     * @param list<string>                     $kurang
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private static function langkahKomponen(array $gabungan, array $komponen, array $kurang): array
    {
        $tautan = [self::tautan('Pilih komponen', 'admin/hasil/nomor/' . $gabungan['id'] . '#gabungan')];

        if ($komponen === []) {
            return self::langkah('komponen', 'Nomor komponen', false, 'Belum ada nomor komponen yang dipilih. Centang nomor 60 m, Lompat Jauh, dan Tolak Peluru di kartu Hasil gabungan.', [], $tautan);
        }

        $kodeSah = array_column((array) $gabungan['komponen'], 'nama', 'kode');
        $pemakai = [];
        $masalah = [];

        foreach ($komponen as $k) {
            $n = $k['nomor'];

            if ($n === null) {
                continue;
            }

            if (count((array) $n['komponen']) !== 1) {
                $masalah[] = $k['nama_kalimat'] . ' memakai ' . count((array) $n['komponen']) . ' komponen skor; nomor komponen hanya satu komponen.';
            }

            if ($n['kelompok_umur_id'] !== $gabungan['kelompok_umur_id']) {
                $masalah[] = $k['nama_kalimat'] . ' ada di ' . $n['kelompok_umur'] . ', bukan ' . $gabungan['kelompok_umur'] . '.';
            }

            if ($n['kategori'] !== $gabungan['kategori']) {
                $masalah[] = $k['nama_kalimat'] . ' kategori ' . (NomorLombaModel::KATEGORI[$n['kategori']] ?? $n['kategori']) . ', bukan ' . (NomorLombaModel::KATEGORI[$gabungan['kategori']] ?? $gabungan['kategori']) . '.';
            }

            if ($n['tabel_skor_id'] !== $gabungan['tabel_skor_id']) {
                $masalah[] = $k['nama_kalimat'] . ' memakai tabel skor lain.';
            }

            foreach ((array) $n['komponen'] as $kk) {
                if (! isset($kodeSah[$kk['kode']])) {
                    $masalah[] = $k['nama_kalimat'] . ' memakai komponen ' . $kk['nama'] . ', padahal ' . $gabungan['nama_kalimat'] . ' tidak menghitungnya.';
                } elseif (isset($pemakai[$kk['kode']])) {
                    $masalah[] = 'Komponen ' . $kk['nama'] . ' dipakai dua nomor: ' . $pemakai[$kk['kode']] . ' dan ' . $k['nama_kalimat'] . '.';
                } else {
                    $pemakai[$kk['kode']] = $k['nama_kalimat'];
                }
            }
        }

        foreach ($kurang as $nama) {
            $masalah[] = 'Belum ada nomor untuk komponen ' . $nama . '; komponen itu dihitung 0 poin.';
        }

        $nama = array_column($komponen, 'nama');

        return $masalah === []
            ? self::langkah('komponen', 'Nomor komponen', true, implode(', ', $nama) . '. Satu nomor per komponen, kelompok umur dan kategori sama.', [], [])
            : self::langkah('komponen', 'Nomor komponen', false, 'Pilihan komponen belum sesuai.', $masalah, $tautan);
    }

    /**
     * @param list<array<string, mixed>> $komponen
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private static function langkahFinal(array $komponen): array
    {
        if ($komponen === []) {
            return self::langkah('final', 'Final tiap komponen', false, 'Menunggu nomor komponen dipilih.', [], []);
        }

        $masalah = [];
        $tautan  = [];

        foreach ($komponen as $k) {
            if (($k['nomor']['cara_start'] ?? null) === null) {
                $masalah[] = $k['nama'] . ': cara start belum diatur.';
                $tautan[]  = self::tautan('Cara start ' . $k['nama'], 'admin/pengaturan/nomor-lomba/' . $k['id'] . '/ubah');
            }

            $hasil = match (true) {
                $k['babak_id'] === null       => $k['nama'] . ': belum punya babak Final.',
                $k['peserta'] === 0           => $k['nama'] . ': Final belum punya peserta.',
                $k['terisi'] < $k['peserta']  => $k['nama'] . ': ' . ($k['peserta'] - $k['terisi']) . ' dari ' . $k['peserta'] . ' atlet belum punya prestasi atau keterangan.',
                default                       => null,
            };

            if ($hasil !== null) {
                $masalah[] = $hasil;
                $tautan[]  = self::tautan('Hasil ' . $k['nama'], $k['babak_id'] === null ? 'admin/hasil/nomor/' . $k['id'] : 'admin/hasil/babak/' . $k['babak_id']);
            }
        }

        return $masalah === []
            ? self::langkah('final', 'Final tiap komponen', true, 'Semua komponen punya cara start dan Final yang hasilnya lengkap.', [], [])
            : self::langkah('final', 'Final tiap komponen', false, 'Ada komponen yang belum siap digabung.', $masalah, $tautan);
    }

    /**
     * @param list<array<string, mixed>> $komponen
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private static function langkahAtlet(array $komponen): array
    {
        $tanpaFinal = array_filter($komponen, static fn (array $k): bool => $k['babak_id'] === null);

        if ($komponen === [] || $tanpaFinal !== []) {
            return self::langkah('atlet', 'Atlet sama di semua komponen', false, 'Menunggu semua komponen punya babak Final.', [], []);
        }

        $tidak = self::atletTidakLengkap($komponen);

        if ($tidak === []) {
            $jumlah = count(GabunganNomor::perAtlet($komponen));

            return self::langkah('atlet', 'Atlet sama di semua komponen', $jumlah > 0, $jumlah > 0 ? $jumlah . ' atlet ikut Final semua komponen.' : 'Final komponen belum punya peserta.', [], []);
        }

        $rincian  = [];
        $kurang   = [];

        foreach ($tidak as $nama => $komponenNama) {
            $rincian[] = $nama . ': tidak ada di ' . implode(', ', $komponenNama) . '.';

            foreach ($komponenNama as $kn) {
                $kurang[$kn] = true;
            }
        }

        $tautan = [];

        foreach ($komponen as $k) {
            if (isset($kurang[(string) ($k['nama_kalimat'] ?? $k['nama'])])) {
                $tautan[] = self::tautan('Peserta ' . $k['nama'], 'admin/hasil/babak/' . $k['babak_id']);
            }
        }

        return self::langkah('atlet', 'Atlet sama di semua komponen', false,
            count($tidak) . ' atlet tidak ada di Final semua komponen. Komponen yang tidak diikuti dihitung 0 poin; bila atlet itu memang tidak ikut, tambahkan ke Final komponen itu dengan keterangan DNS.',
            $rincian, $tautan);
    }

    /**
     * @param array<string, mixed>       $gabungan
     * @param list<array<string, mixed>> $komponen
     * @param list<array<string, mixed>> $hasilG   Final nomor gabungan
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private static function langkahGabung(array $gabungan, array $komponen, ?int $finalId, array $hasilG): array
    {
        $tautan = [self::tautan('Gabungkan hasil', 'admin/hasil/nomor/' . $gabungan['id'] . '#gabungan')];

        if ($komponen === []) {
            return self::langkah('gabung', 'Gabungkan hasil', false, 'Menunggu nomor komponen dipilih.', [], []);
        }

        if ($finalId === null || $hasilG === []) {
            return self::langkah('gabung', 'Gabungkan hasil', false, 'Gabungkan hasil belum dijalankan.', [], $tautan);
        }

        $harapan = GabunganNomor::isian(array_column((array) $gabungan['komponen'], 'kode'), GabunganNomor::perAtlet($komponen));
        $beda    = self::beda($harapan, $hasilG);

        return $beda === 0
            ? self::langkah('gabung', 'Gabungkan hasil', true, 'Hasil gabungan sama dengan hasil komponen sekarang (' . count($hasilG) . ' atlet).', [], [])
            : self::langkah('gabung', 'Gabungkan hasil', false, 'Hasil komponen berubah sesudah digabung: ' . $beda . ' atlet berbeda. Tekan Gabungkan hasil lagi.', [], $tautan);
    }

    /**
     * @param list<array<string, mixed>> $hasilG Final nomor gabungan
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private static function langkahPeringkat(?int $finalId, array $hasilG): array
    {
        if ($finalId === null || $hasilG === []) {
            return self::langkah('peringkat', 'Peringkat gabungan', false, 'Menunggu hasil gabungan.', [], []);
        }

        $belum = count(array_filter($hasilG, static fn (array $h): bool => $h['peringkat'] === null && ! Peringkat::tanpaPeringkat($h['keterangan'])));

        return $belum === 0
            ? self::langkah('peringkat', 'Peringkat gabungan', true, 'Semua atlet yang dinilai sudah berperingkat.', [], [])
            : self::langkah('peringkat', 'Peringkat gabungan', false, $belum . ' atlet belum berperingkat. Buka Final, tekan Isi peringkat dari prestasi, lalu simpan.', [], [self::tautan('Buka Final', 'admin/hasil/babak/' . $finalId)]);
    }

    /**
     * @param array<string, mixed> $gabungan
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private static function langkahTerbit(array $gabungan): array
    {
        $terbit = $gabungan['terbit_pada'] ?? null;

        return $terbit !== null
            ? self::langkah('terbit', 'Hasil diterbitkan', true, 'Diterbitkan ' . tanggal_id((string) $terbit, true) . '.', [], [])
            : self::langkah('terbit', 'Hasil diterbitkan', false, 'Belum diterbitkan, jadi belum tampil di halaman Hasil publik.', [], [self::tautan('Terbitkan', 'admin/hasil/nomor/' . $gabungan['id'] . '#terbit')]);
    }

    /**
     * @param array<string, mixed>       $gabungan
     * @param list<array<string, mixed>> $komponen
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private function langkahUpp(array $gabungan, array $komponen): array
    {
        $upp     = Istilah::label('upp', 'web');
        $nama    = array_column($komponen, 'nama_kalimat', 'id');
        $masuk   = [];

        foreach ($this->butirUpp() as $b) {
            $ids = array_map('intval', (array) $b['nomor']);

            if (in_array((int) $gabungan['id'], $ids, true)) {
                $masuk[] = $upp . ' ' . RekapUpp::waktu($b);

                continue;
            }

            $lewat = array_values(array_intersect_key($nama, array_flip($ids)));

            if ($lewat !== []) {
                $masuk[] = $upp . ' ' . RekapUpp::waktu($b) . ' (lewat ' . implode(', ', $lewat) . ')';
            }
        }

        $tautan = [self::tautan('Jadwal pertandingan', 'admin/jadwal-pertandingan'), self::tautan('Rekap ' . $upp, 'admin/rekap-upp')];

        if ($masuk === []) {
            return self::langkah('upp', 'Masuk ' . $upp, false, 'Belum masuk ' . $upp . ' mana pun. Tambahkan ' . $gabungan['nama_kalimat'] . ' ke butir ' . $upp . ' di Jadwal pertandingan.', [], $tautan);
        }

        if (count($masuk) > 1) {
            return self::langkah('upp', 'Masuk ' . $upp, false, 'Masuk ' . count($masuk) . ' butir ' . $upp . '; cukup satu. Hapus nomor ini atau komponennya dari ' . $upp . ' yang lain.', $masuk, $tautan);
        }

        return self::langkah('upp', 'Masuk ' . $upp, true, 'Masuk ' . $masuk[0] . '. Rekap ' . $upp . ' memakai total poin ' . $gabungan['nama_kalimat'] . ', bukan juara komponen.', [], []);
    }

    /**
     * Butir UPP, sekali per permintaan.
     *
     * @return list<array<string, mixed>>
     */
    private function butirUpp(): array
    {
        return $this->upp ??= (new RekapUpp($this->db))->semua();
    }

    /**
     * @param list<string>                                 $rincian
     * @param list<array{label: string, alamat: string}> $tautan
     *
     * @return array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}
     */
    private static function langkah(string $kunci, string $judul, bool $beres, string $pesan, array $rincian, array $tautan): array
    {
        return ['kunci' => $kunci, 'judul' => $judul, 'beres' => $beres, 'pesan' => $pesan, 'rincian' => $rincian, 'tautan' => $tautan];
    }

    /**
     * @return array{label: string, alamat: string}
     */
    private static function tautan(string $label, string $alamat): array
    {
        return ['label' => $label, 'alamat' => $alamat];
    }
}
