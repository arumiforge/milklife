<?php

namespace App\Libraries\Panel;

use App\Libraries\Asisten\BatasPemakaian;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\MetodeKlasemen;
use App\Libraries\Jenjang;
use App\Libraries\Pendaftaran\Kabupaten;
use App\Libraries\Pengunjung;
use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Throwable;

/**
 * Data laporan akhir panitia dan halaman ringkasan publik seri (F15-02,
 * K260 butir 3). Tidak menghitung ulang: angkanya diambil dari pustaka yang
 * sudah dipakai panel, jadi selalu sama dengan halaman asalnya.
 *
 * - `Rekap`: atlet per kelompok umur dan putra/putri
 *   (`ringkasanAtlet('lunas')`), sekolah Lunas (`susun('sekolah', 'lunas')`,
 *   dikelompokkan lagi per jenjang dan kabupaten), dan uang
 *   (`susun('keuangan')`, tanpa pendaftaran susulan).
 * - `AnalitikKehadiran`: daftar ulang dan atlet Ikut/Tidak ikut.
 * - `AnalitikHasil`: keadaan hasil per nomor (nomor terbit) dan rekor baru.
 * - `AnalitikKeuangan`: tagihan per kabupaten (tanpa susulan).
 * - `HasilLomba::juara(true)` dan `klasemen(true)`: juara I–III per nomor dan
 *   juara umum, **hanya nomor yang hasilnya sudah terbit**, sama dengan
 *   halaman Hasil dan Klasemen publik.
 * - Pemakaian web: `Pengunjung` (kunjungan halaman publik), pemakaian Sobat
 *   MilkLife (`BatasPemakaian::TABEL`), dan perangkat berlangganan
 *   notifikasi. Pemasangan aplikasi tidak dicatat web.
 *
 * Pendaftaran susulan (K258) langsung Lunas, jadi atletnya ikut dihitung
 * sebagai atlet dan sekolah; uangnya tidak, karena `Rekap` dan
 * `AnalitikKeuangan` sudah melewatinya.
 *
 *     $r = new RingkasanSeri();
 *     $r->laporan();  // bentuk `AnalitikBagian` (angka, grafik, tabel) + `ringkas`, `juara_umum`
 *     $r->publik();   // angka utama dan juara umum, tanpa uang dan data pribadi
 *
 * Bentuk `laporan()` sama dengan satu bagian Analitik, jadi pratinjau panel
 * digambar `aset/js/analitik.js` dan grafik PDF oleh `GrafikSvg` dengan warna
 * yang sama.
 */
final class RingkasanSeri extends AnalitikBagian
{
    public const UMUR_TEMBOLOK = 60;

    /**
     * Halaman publik dibuka banyak pengunjung; angkanya cukup diperbarui lima menit sekali.
     */
    public const UMUR_TEMBOLOK_PUBLIK = 300;

    /**
     * Paling banyak hari di grafik dan tabel pemakaian web.
     */
    public const HARI_PEMAKAIAN = 366;

    /**
     * Romawi juara.
     *
     * @var array<int, string>
     */
    public const ROMAWI = [1 => 'I', 2 => 'II', 3 => 'III'];

    private ?CacheInterface $tembolok;

    private string $hariIni;

    /**
     * @param CacheInterface|false|null $tembolok null = tembolok bawaan (`cache()`, kecuali saat uji), false = tanpa tembolok
     * @param string|null               $hariIni  Y-m-d untuk uji (pemakaian web)
     */
    public function __construct(?BaseConnection $db = null, CacheInterface|false|null $tembolok = null, ?string $hariIni = null)
    {
        parent::__construct($db);
        $this->hariIni  = Pengunjung::tanggalSah($hariIni, Time::now(config('App')->appTimezone)->format('Y-m-d'));
        $this->tembolok = match (true) {
            $tembolok === false                 => null,
            $tembolok instanceof CacheInterface => $tembolok,
            default                             => ENVIRONMENT === 'testing' ? null : cache(),
        };
    }

    /**
     * Laporan admin lengkap, ditambah waktu dibuat; tersimpan di tembolok
     * `UMUR_TEMBOLOK` detik kecuali `$segar`.
     *
     * @return array<string, mixed>
     */
    public function laporan(bool $segar = false): array
    {
        return $this->dariTembolok('laporan_akhir', self::UMUR_TEMBOLOK, $segar, fn (): array => $this->susun(new AnalitikSaringan()) + [
            'bagian'     => 'laporan',
            'judul'      => 'Laporan akhir',
            'diperbarui' => Time::now(config('App')->appTimezone)->format('H.i'),
            'dibuat'     => Time::now(config('App')->appTimezone)->format('Y-m-d H:i:s'),
            'saringan'   => [],
        ]);
    }

    /**
     * Data halaman ringkasan publik: angka utama (atlet, sekolah, kabupaten,
     * nomor terbit, atlet hadir) dan juara umum dari nomor terbit. Tanpa
     * uang, NISN, atau data pribadi lain.
     *
     * @return array{angka: array{atlet: int, putra: int, putri: int, sekolah: int, kabupaten: int, nomor: int, hadir: int}, juara_umum: list<array{label: string, juara: list<array{juara_umum: int, sekolah: string, emas: int, perak: int, perunggu: int, poin: int}>}>, ada_terbit: bool}
     */
    public function publik(bool $segar = false): array
    {
        return $this->dariTembolok('ringkasan_publik', self::UMUR_TEMBOLOK_PUBLIK, $segar, function (): array {
            $lomba    = new HasilLomba($this->db);
            $sekolah  = (new Rekap($this->db))->susun('sekolah', 'lunas');
            $atlet    = (new Rekap($this->db))->ringkasanAtlet('lunas');
            $hadir    = (new AnalitikKehadiran($this->db))->susun(new AnalitikSaringan())['tabel']['per_ku']['jumlah'] ?? [];
            $terbit   = 0;

            foreach ($lomba->daftarNomor(true) as $ku) {
                foreach ($ku['nomor'] as $n) {
                    $terbit += $n['terbit_pada'] !== null && $n['dilombakan'] ? 1 : 0;
                }
            }

            return [
                'angka' => [
                    'atlet'     => $atlet['atlet'],
                    'putra'     => $atlet['putra'],
                    'putri'     => $atlet['putri'],
                    'sekolah'   => count($sekolah['baris']),
                    'kabupaten' => count(self::perKabupaten($sekolah['baris'])),
                    'nomor'     => $terbit,
                    'hadir'     => (int) ($hadir['ikut'] ?? 0),
                ],
                'juara_umum' => self::juaraUmum($lomba->klasemen(true)),
                'ada_terbit' => $terbit > 0,
            ];
        });
    }

    public function susun(AnalitikSaringan $s): array
    {
        $rekap     = new Rekap($this->db);
        $atlet     = $rekap->ringkasanAtlet('lunas');
        $sekolah   = $rekap->susun('sekolah', 'lunas');
        $uang      = $rekap->susun('keuangan')['jumlah'] ?? [];
        $kehadiran = (new AnalitikKehadiran($this->db))->susun($s);
        $hasil     = (new AnalitikHasil($this->db))->susun($s);
        $keuangan  = (new AnalitikKeuangan($this->db))->susun($s);
        $lomba     = new HasilLomba($this->db);
        $klasemen  = $lomba->klasemen(true);
        $juara     = $this->juara($lomba->juara(true));
        $pemakaian = $this->pemakaian();

        $hadir     = $kehadiran['tabel']['per_ku']['jumlah'] ?? [];
        $ambil     = $kehadiran['tabel']['per_kabupaten']['jumlah'] ?? [];
        $keadaan   = array_count_values(array_column($hasil['tabel']['keadaan']['baris'], 'keadaan'));
        $terbit    = $keadaan[AnalitikHasil::KEADAAN['terbit']] ?? 0;
        $dilombakan = count($hasil['tabel']['keadaan']['baris']) - ($keadaan[AnalitikHasil::KEADAAN['tidak']] ?? 0);
        $jenjang   = self::perJenjang($sekolah['baris']);
        $kabupaten = self::perKabupaten($sekolah['baris']);
        $sjumlah   = $sekolah['jumlah'] ?? [];
        $susulan   = $this->susulan();

        $ringkas = [
            'pendaftaran'        => (int) ($sjumlah['jumlah_pendaftaran'] ?? 0),
            'susulan'            => $susulan,
            'sekolah'            => count($sekolah['baris']),
            'kabupaten'          => count($kabupaten),
            'atlet'              => $atlet['atlet'],
            'putra'              => $atlet['putra'],
            'putri'              => $atlet['putri'],
            'entri'              => $atlet['entri'],
            'hadir'              => (int) ($hadir['ikut'] ?? 0),
            'tidak_ikut'         => (int) ($hadir['tidak_ikut'] ?? 0),
            'belum_diverifikasi' => (int) ($hadir['belum'] ?? 0),
            'daftar_ulang'       => (int) ($ambil['sudah'] ?? 0),
            'nomor_dilombakan'   => $dilombakan,
            'nomor_terbit'       => $terbit,
            'juara'              => count($juara),
            'rekor'              => count($hasil['tabel']['rekor']['baris']),
            'kunjungan'          => $pemakaian['kunjungan'],
            'pengunjung'         => $pemakaian['pengunjung'],
            'sobat'              => $pemakaian['sobat'],
            'sobat_lengkap'      => $pemakaian['sobat_lengkap'],
            'notifikasi'         => $pemakaian['notifikasi'],
            'tagihan'            => (int) ($uang['total'] ?? 0),
            'lunas'              => (int) ($uang['lunas'] ?? 0),
            'belum'              => (int) ($uang['belum'] ?? 0),
        ];

        $hasilAkhir = [
            'angka' => [
                self::angka('Pendaftaran Lunas', $ringkas['pendaftaran'], $susulan > 0 ? 'termasuk ' . $susulan . ' pendaftaran susulan' : ''),
                self::angka('Sekolah', $ringkas['sekolah'], $ringkas['kabupaten'] . ' kabupaten'),
                self::angka('Atlet', $ringkas['atlet'], $ringkas['putra'] . ' putra, ' . $ringkas['putri'] . ' putri'),
                self::angka('Entri nomor lomba', $ringkas['entri']),
                self::angka('Atlet hadir', $ringkas['hadir'], 'ditandai Ikut saat daftar ulang'),
                self::angka('Nomor terbit', $terbit, 'dari ' . $dilombakan . ' nomor dilombakan'),
                self::angka('Rekor baru (CR)', $ringkas['rekor']),
                self::angka('Pengunjung web', $ringkas['pengunjung'], $ringkas['kunjungan'] . ' halaman dibuka'),
                self::angka('Pertanyaan ke Sobat', $ringkas['sobat'], $ringkas['sobat_lengkap'] . ' dijawab lengkap'),
                self::angka('Pembayaran Lunas', $ringkas['lunas'], 'dari tagihan ' . rupiah($ringkas['tagihan']) . ', tanpa pendaftaran susulan', 'rupiah'),
            ],
            'grafik'  => [],
            'tabel'   => [],
            'catatan' => 'Hanya pendaftaran Lunas. Juara, klasemen, dan rekor hanya dari nomor yang hasilnya sudah terbit. Pendaftaran susulan dihitung sebagai atlet, tidak dihitung dalam uang.',
        ];

        // ---------- Peserta ----------
        $hasilAkhir['grafik']['atlet_ku'] = self::grafik('kolom', 'Atlet per kelompok umur', 'Putra dan putri, pendaftaran Lunas', array_column($atlet['per_ku'], 'nama'), [
            ['nama' => 'Putra', 'data' => array_column($atlet['per_ku'], 'putra'), 'warna' => 'biru'],
            ['nama' => 'Putri', 'data' => array_column($atlet['per_ku'], 'putri'), 'warna' => 'merahMuda'],
        ], ['tumpuk' => true, 'satuan' => 'atlet', 'tabel' => 'atlet_ku']);
        $hasilAkhir['tabel']['atlet_ku'] = self::tabel('Atlet per kelompok umur', [
            'nama'  => 'Kelompok umur',
            'putra' => ['judul' => 'Putra', 'jenis' => 'angka'],
            'putri' => ['judul' => 'Putri', 'jenis' => 'angka'],
            'atlet' => ['judul' => 'Atlet', 'jenis' => 'angka'],
            'entri' => ['judul' => 'Entri nomor lomba', 'jenis' => 'angka'],
        ], $atlet['per_ku'], true, 'Satu atlet dihitung sekali walau ikut beberapa nomor lomba.');

        $hasilAkhir['grafik']['sekolah_jenjang'] = self::grafik('donat', 'Sekolah per jenjang', 'SD, SMP, dan SMA', array_column($jenjang, 'jenjang'), [
            ['nama' => 'Sekolah', 'data' => array_column($jenjang, 'sekolah')],
        ], ['lebar' => 'sepertiga', 'satuan' => 'sekolah', 'warna' => ['toska', 'biru', 'ungu'], 'tabel' => 'sekolah_jenjang']);
        $hasilAkhir['grafik']['sekolah_kabupaten'] = self::grafik('batang', 'Sekolah per kabupaten', 'Sekolah dengan pendaftaran Lunas', array_column($kabupaten, 'kabupaten'), [
            ['nama' => 'Sekolah', 'data' => array_column($kabupaten, 'sekolah'), 'warna' => 'biru'],
        ], ['lebar' => 'sepertiga', 'satuan' => 'sekolah', 'tabel' => 'sekolah_kabupaten']);

        $kolomKelompok = [
            'sekolah'     => ['judul' => 'Sekolah', 'jenis' => 'angka'],
            'pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'atlet'       => ['judul' => 'Atlet', 'jenis' => 'angka'],
        ];
        $hasilAkhir['tabel']['sekolah_jenjang']   = self::tabel('Sekolah per jenjang', ['jenjang' => 'Jenjang'] + $kolomKelompok, $jenjang, true);
        $hasilAkhir['tabel']['sekolah_kabupaten'] = self::tabel('Sekolah per kabupaten', ['kabupaten' => 'Kabupaten'] + $kolomKelompok, $kabupaten, true);
        $hasilAkhir['tabel']['sekolah']           = self::tabel('Sekolah', array_diff_key($sekolah['kolom'], ['tagihan' => true]), $sekolah['baris'], true);

        // ---------- Kehadiran ----------
        $hasilAkhir['grafik']['kehadiran'] = ['tabel' => 'kehadiran', 'lebar' => 'separuh', 'judul' => 'Kehadiran atlet per kelompok umur'] + $kehadiran['grafik']['ku'];
        $hasilAkhir['grafik']['daftar_ulang'] = ['tabel' => 'daftar_ulang', 'lebar' => 'separuh'] + $kehadiran['grafik']['kabupaten_sekolah'];
        $hasilAkhir['tabel']['kehadiran']     = ['judul' => 'Kehadiran atlet per kelompok umur'] + $kehadiran['tabel']['per_ku'];
        $hasilAkhir['tabel']['daftar_ulang']  = $kehadiran['tabel']['per_kabupaten'];

        // ---------- Hasil ----------
        $hasilAkhir['tabel']['juara'] = self::tabel('Juara per nomor lomba', [
            'kelompok_umur' => 'Kelompok umur',
            'nomor'         => 'Nomor lomba',
            'juara'         => 'Juara',
            'nama'          => 'Nama',
            'sekolah'       => 'Sekolah',
        ], $juara, false, 'Juara I–III babak Final, hanya nomor yang hasilnya sudah terbit.');
        // Kolom poin hanya pada metode Poin (F17-16, K342).
        $tampilPoin = MetodeKlasemen::tampilPoin();
        $hasilAkhir['tabel']['klasemen'] = self::tabel('Klasemen juara umum', array_filter([
            'klasemen'   => 'Klasemen',
            'peringkat'  => ['judul' => 'Peringkat', 'jenis' => 'angka'],
            'juara_umum' => 'Juara umum',
            'sekolah'    => 'Sekolah',
            'emas'       => ['judul' => 'Emas', 'jenis' => 'angka'],
            'perak'      => ['judul' => 'Perak', 'jenis' => 'angka'],
            'perunggu'   => ['judul' => 'Perunggu', 'jenis' => 'angka'],
            'jumlah'     => ['judul' => 'Jumlah medali', 'jenis' => 'angka'],
            'poin'       => $tampilPoin ? ['judul' => 'Poin', 'jenis' => 'angka'] : null,
        ]), self::barisKlasemen($klasemen), false, 'Dari nomor yang hasilnya sudah terbit, sama dengan halaman Klasemen.');
        $hasilAkhir['tabel']['nomor'] = $hasil['tabel']['keadaan'];
        $hasilAkhir['tabel']['rekor'] = $hasil['tabel']['rekor'];

        // ---------- Pemakaian web ----------
        $hari = $pemakaian['per_hari'];
        $hasilAkhir['grafik']['pemakaian'] = self::grafik('garis', 'Pemakaian web per hari', 'Pengunjung halaman publik dan pertanyaan ke Sobat MilkLife', array_map(self::tanggalPendek(...), array_column($hari, 'tanggal')), [
            ['nama' => 'Pengunjung', 'data' => array_column($hari, 'pengunjung'), 'warna' => 'toska', 'jenis' => 'kolom'],
            ['nama' => 'Pertanyaan ke Sobat', 'data' => array_column($hari, 'sobat'), 'warna' => 'oranye'],
        ], ['lebar' => 'penuh', 'tabel' => 'pemakaian']);
        $hasilAkhir['tabel']['pemakaian'] = self::tabel('Pemakaian web per hari', [
            'tanggal'    => 'Tanggal',
            'pengunjung' => ['judul' => 'Pengunjung', 'jenis' => 'angka'],
            'kunjungan'  => ['judul' => 'Halaman dibuka', 'jenis' => 'angka'],
            'sobat'      => ['judul' => 'Pertanyaan ke Sobat', 'jenis' => 'angka'],
        ], array_map(static fn (array $h): array => ['tanggal' => tanggal_id($h['tanggal'])] + $h, $hari), true, 'Pemasangan aplikasi tidak dicatat web. Perangkat yang berlangganan notifikasi: ' . $pemakaian['notifikasi'] . '.');

        // ---------- Uang (hanya laporan admin) ----------
        $hasilAkhir['grafik']['keuangan']  = ['tabel' => 'keuangan', 'lebar' => 'penuh'] + $keuangan['grafik']['kabupaten'];
        $hasilAkhir['tabel']['keuangan']   = $keuangan['tabel']['per_kabupaten'];

        $hasilAkhir['ringkas']    = $ringkas;
        $hasilAkhir['juara_umum'] = self::juaraUmum($klasemen);
        $hasilAkhir['tampil_poin'] = $tampilPoin;

        return $hasilAkhir;
    }

    /**
     * Juara umum I–III setiap klasemen.
     *
     * @param array<string, array<string, mixed>> $klasemen `HasilLomba::klasemen()`
     *
     * @return list<array{label: string, juara: list<array{juara_umum: int, sekolah: string, emas: int, perak: int, perunggu: int, poin: int}>}>
     */
    public static function juaraUmum(array $klasemen): array
    {
        $hasil = [];

        foreach ($klasemen as $k) {
            $juara = [];

            foreach ($k['baris'] as $b) {
                if ($b['juara_umum'] !== null) {
                    $juara[] = [
                        'juara_umum' => (int) $b['juara_umum'],
                        'sekolah'    => (string) $b['sekolah'],
                        'emas'       => (int) $b['emas'],
                        'perak'      => (int) $b['perak'],
                        'perunggu'   => (int) $b['perunggu'],
                        'poin'       => (int) $b['poin'],
                    ];
                }
            }

            if ($juara !== []) {
                $hasil[] = ['label' => (string) $k['label'], 'juara' => $juara];
            }
        }

        return $hasil;
    }

    /**
     * Sekolah Lunas per jenjang (dari baris `Rekap` sekolah, jenjang sudah berlabel).
     *
     * @param list<array<string, mixed>> $sekolah
     *
     * @return list<array{jenjang: string, sekolah: int, pendaftaran: int, atlet: int}>
     */
    private static function perJenjang(array $sekolah): array
    {
        $isi = [];

        foreach (Jenjang::semua() as $label) {
            $isi[$label] = ['jenjang' => $label, 'sekolah' => 0, 'pendaftaran' => 0, 'atlet' => 0];
        }

        foreach ($sekolah as $s) {
            $label = (string) ($s['jenjang'] ?? '');
            $label = $label === '' ? 'Lainnya' : $label;
            $isi[$label] ??= ['jenjang' => $label, 'sekolah' => 0, 'pendaftaran' => 0, 'atlet' => 0];
            $isi[$label]['sekolah']++;
            $isi[$label]['pendaftaran'] += (int) $s['jumlah_pendaftaran'];
            $isi[$label]['atlet'] += (int) $s['jumlah_atlet'];
        }

        return array_values($isi);
    }

    /**
     * Sekolah Lunas per kabupaten; lima kabupaten peserta selalu ada.
     *
     * @param list<array<string, mixed>> $sekolah
     *
     * @return list<array{kabupaten: string, sekolah: int, pendaftaran: int, atlet: int}>
     */
    private static function perKabupaten(array $sekolah): array
    {
        $isi = [];

        foreach ($sekolah as $s) {
            $nama = Kabupaten::baku($s['kabupaten'] ?? null) ?? trim((string) ($s['kabupaten'] ?? ''));
            $nama = $nama === '' ? 'Lainnya' : $nama;
            $isi[$nama] ??= ['kabupaten' => $nama, 'sekolah' => 0, 'pendaftaran' => 0, 'atlet' => 0];
            $isi[$nama]['sekolah']++;
            $isi[$nama]['pendaftaran'] += (int) $s['jumlah_pendaftaran'];
            $isi[$nama]['atlet'] += (int) $s['jumlah_atlet'];
        }

        uasort($isi, static fn (array $a, array $b): int => [$b['sekolah'], $a['kabupaten']] <=> [$a['sekolah'], $b['kabupaten']]);

        return array_values($isi);
    }

    /**
     * Baris tabel juara per nomor, urut nomor lalu peringkat.
     *
     * @param list<array<string, mixed>> $juara `HasilLomba::juara()`
     *
     * @return list<array{kelompok_umur: string, nomor: string, juara: string, peringkat: int, nama: string, sekolah: string}>
     */
    private function juara(array $juara): array
    {
        $urut = [];

        foreach ($juara as $i => $j) {
            $urut[] = [$i, $j];
        }

        // Urutan nomor dari HasilLomba tetap; dalam satu nomor menurut peringkat.
        $nomorKe = [];

        foreach ($juara as $j) {
            $nomorKe[(int) $j['nomor_id']] ??= count($nomorKe);
        }

        usort($urut, static fn (array $a, array $b): int => [$nomorKe[(int) $a[1]['nomor_id']], (int) $a[1]['peringkat'], $a[0]] <=> [$nomorKe[(int) $b[1]['nomor_id']], (int) $b[1]['peringkat'], $b[0]]);

        return array_map(static fn (array $u): array => [
            'kelompok_umur' => (string) $u[1]['kelompok_umur'],
            'nomor'         => (string) $u[1]['nomor'],
            'juara'         => self::ROMAWI[(int) $u[1]['peringkat']] ?? (string) $u[1]['peringkat'],
            'peringkat'     => (int) $u[1]['peringkat'],
            'nama'          => (string) $u[1]['nama'],
            'sekolah'       => (string) $u[1]['sekolah'],
        ], $urut);
    }

    /**
     * @param array<string, array<string, mixed>> $klasemen
     *
     * @return list<array<string, mixed>>
     */
    private static function barisKlasemen(array $klasemen): array
    {
        $baris = [];

        foreach ($klasemen as $k) {
            foreach ($k['baris'] as $b) {
                $baris[] = [
                    'klasemen'   => (string) $k['label'],
                    'peringkat'  => (int) $b['peringkat'],
                    'juara_umum' => $b['juara_umum'] === null ? '' : 'Juara umum ' . self::ROMAWI[(int) $b['juara_umum']],
                    'sekolah'    => (string) $b['sekolah'],
                    'emas'       => (int) $b['emas'],
                    'perak'      => (int) $b['perak'],
                    'perunggu'   => (int) $b['perunggu'],
                    'jumlah'     => (int) $b['jumlah'],
                    'poin'       => (int) $b['poin'],
                ];
            }
        }

        return $baris;
    }

    /**
     * Pendaftaran susulan Lunas (K258).
     */
    private function susulan(): int
    {
        try {
            return (int) $this->baca("SELECT COUNT(*) AS n FROM {pendaftaran} p WHERE p.susulan = 1 AND p.status = 'lunas'")[0]['n'];
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Pengunjung halaman publik dan pertanyaan ke Sobat per hari, sejak
     * catatan pertama sampai hari ini (paling banyak `HARI_PEMAKAIAN` hari),
     * dan perangkat yang berlangganan notifikasi.
     *
     * @return array{kunjungan: int, pengunjung: int, sobat: int, sobat_lengkap: int, notifikasi: int, per_hari: list<array{tanggal: string, pengunjung: int, kunjungan: int, sobat: int}>}
     */
    private function pemakaian(): array
    {
        $sobat = [];

        try {
            foreach ($this->baca('SELECT tanggal, pesan, pesan_ai FROM {' . BatasPemakaian::TABEL . '} ORDER BY tanggal') as $b) {
                $sobat[(string) $b['tanggal']] = ['pesan' => (int) $b['pesan'], 'pesan_ai' => (int) $b['pesan_ai']];
            }
        } catch (Throwable) {
            $sobat = [];
        }

        try {
            $pengunjung = new Pengunjung($this->db);
            $awal       = min(array_filter([$pengunjung->tanggalPertama(), array_key_first($sobat)]) ?: [$this->hariIni]);
            $awal       = max((string) $awal, Pengunjung::geser($this->hariIni, -(self::HARI_PEMAKAIAN - 1)));
            $hari       = $pengunjung->perHari($awal, $this->hariIni);
        } catch (Throwable) {
            $hari = [];
        }

        try {
            $notifikasi = (int) $this->baca('SELECT COUNT(*) AS n FROM {langganan_notifikasi}')[0]['n'];
        } catch (Throwable) {
            $notifikasi = 0;
        }

        $perHari = array_map(static fn (array $h): array => [
            'tanggal'    => $h['tanggal'],
            'pengunjung' => $h['unik'],
            'kunjungan'  => $h['kunjungan'],
            'sobat'      => $sobat[$h['tanggal']]['pesan'] ?? 0,
        ], $hari);

        return [
            'kunjungan'     => (int) array_sum(array_column($hari, 'kunjungan')),
            'pengunjung'    => (int) array_sum(array_column($hari, 'unik')),
            'sobat'         => (int) array_sum(array_column($sobat, 'pesan')),
            'sobat_lengkap' => (int) array_sum(array_column($sobat, 'pesan_ai')),
            'notifikasi'    => $notifikasi,
            'per_hari'      => $perHari,
        ];
    }

    /**
     * @param callable(): array<string, mixed> $susun
     *
     * @return array<string, mixed>
     */
    private function dariTembolok(string $kunci, int $umur, bool $segar, callable $susun): array
    {
        if (! $segar && $this->tembolok !== null) {
            $simpan = $this->tembolok->get($kunci);

            if (is_array($simpan)) {
                return $simpan;
            }
        }

        $data = $susun();
        $this->tembolok?->save($kunci, $data, $umur);

        return $data;
    }
}
