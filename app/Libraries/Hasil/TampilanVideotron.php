<?php

namespace App\Libraries\Hasil;

use App\Libraries\IsiHalamanDepan;
use App\Libraries\Istilah;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;

/**
 * Daftar tampilan videotron dan isi tiap tampilan tetap (F11-09, K173;
 * seperti slide sejak F15-19, K280).
 *
 * Videotron di arena dijalankan operator vendor. Mereka membuka halaman daftar
 * `/layar`, mencari acaranya, lalu mengeklik satu tautan: daftar atlet sebelum
 * lomba, hasil setelah lomba. **Satu tautan satu tampilan**, seperti satu
 * slide: paling banyak `BARIS` baris, tidak berganti sendiri. Tabel yang lebih
 * panjang dibagi beberapa tampilan dan setiap halamannya punya tautan sendiri
 * ("Daftar atlet 1/4", "2/4", …). Isinya diperbarui diam-diam supaya data
 * baru masuk tanpa memuat ulang.
 *
 * Jenis tampilan (alamat di bawah `layar/`, `<halaman>` mulai 1):
 *
 * - `atlet/<id babak>/<heat>/<halaman>`: daftar atlet satu heat (Heat dan
 *   lintasan), satu kelompok (Start bersama), atau satu daftar (Lapangan,
 *   heat 1), hanya setelah daftar heat dikunci (K272).
 * - `hasil/<id babak>/<heat>/<halaman>`: hasil satu heat atau kelompok.
 * - `hasil/<id babak>/gabungan/<halaman>`: peringkat gabungan babak; untuk
 *   Final berisi juara urut peringkat isian juri (K197).
 * - `sesi/<Y-m-d>/<pagi|siang|sore|tanpa-jam>[/<halaman>]`: semua hasil
 *   terbit di satu sesi. Sesi = tanggal dan bagian hari dari jam mulai babak.
 * - `hari/<Y-m-d>[/<halaman>]`: **semua hasil terbit satu hari sebagai
 *   rangkaian slide** (F17-06, K335), urut jadwal. Satu-satunya tampilan
 *   bertautan yang berganti sendiri: tiap slide tayang selama Lama tampilan
 *   Pengaturan > Videotron (atau `?lama=`), dengan transisi; panah kanan/kiri,
 *   Page Down/Page Up (remote presentasi), dan Spasi berpindah slide, P
 *   menjeda. `?putar=0` = hanya pindah dengan tombol. `<halaman>` = slide
 *   awal. Hasil yang baru terbit masuk ke rangkaian tanpa memuat ulang.
 * - `rangkaian/<Y-m-d>/<daftar-hasil|hasil>`: **satu tautan semua slide
 *   satu hari** (F17-40, K366): membuka slide pertama hari itu dengan
 *   `?rangkaian=`, lalu panah dan Page Up/Down pindah ke slide sebelum atau
 *   sesudahnya, juga ke acara lain (`deretHari()`). `daftar-hasil` = tiap
 *   acara Daftar atlet lalu Hasil; `hasil` = Hasil saja. Tidak berganti sendiri.
 * - `klasemen/<kunci>[/<halaman>]`: satu klasemen juara umum.
 * - `kelompok-umur/<id>[/<halaman>]`: semua hasil terbit satu kelompok umur.
 * - `nomor/<id>[/<halaman>]`: semua babak terbit satu nomor, Final paling atas.
 * - Alamat lama `seri/<id babak>/<heat>` (juga `heat/…`): hasil heat bila
 *   sudah terbit, selain itu daftar atlet heat itu. Alamat tanpa halaman
 *   memakai `?halaman=` atau halaman 1, jadi tautan lama tetap jalan.
 *
 * **Semua tautan selalu ada**, juga sebelum heat dikunci atau hasil terbit.
 * Tampilan yang belum siap berisi judul acara dan keterangan "Daftar atlet
 * belum ada" atau "Hasil belum ada". Banyak heat dan halaman di daftar
 * diperkirakan dari peserta (babak pertama: peserta Lunas nomor itu) sampai
 * datanya ada; yang belum bisa diperkirakan didaftar sebagai "1/1".
 *
 * Hanya data terbit, sama dengan papan putar (`PapanVideotron`): hasil dari
 * nomor yang `hasil_terbit_pada`-nya terisi, daftar atlet dari babak yang
 * daftar heat-nya dikunci (K140 butir 8). Baris hasil dan klasemen dari
 * `PapanVideotron::panelHasil()` dan `PapanVideotron::juaraUmum()`.
 *
 * Hasil per acara, per sesi, satu hari, dan tautan satu hari juga tayang
 * bila babaknya di-ACC panitia sebelum terbit (`tayang()`, F17-42, K368);
 * per nomor, per kelompok umur, klasemen, dan papan putar tetap hanya terbit.
 *
 * Istilah (F15-13): nama nomor (Putra, Putri, Mix), kelompok umur (KU),
 * babak (Penyisihan, Semi final, Final), Heat, dan Kelompok memakai label web
 * Pengaturan > Istilah di daftar dan di isi tampilan. Label kode keterangan
 * (DNS, DNF, DQ, NM) digambar `layar.js` dari `istilah` (`istilah()`) yang
 * ikut di JSON; papan putar mendapatkannya lewat `denganIstilah()`. Slide
 * tanpa baris judul kolom (F17-33, K359), jadi label kolom tidak dikirim. Penanda data (`sebutan`, `keterangan`, `tanda`) tetap
 * nilai aslinya.
 *
 * Gaya slide panitia Seri 1 (K296): setiap tampilan membawa `judul_slide`,
 * satu judul di tengah kepala ("Hasil Lari 1000 m - Putri KU 12 Final",
 * ditulis kapital oleh `layar.js`; babak selalu ada, heat dan halaman tidak,
 * `judulSlide()`), dan `latar` bawaan `oranye` (Hasil, klasemen, per KU,
 * per nomor) atau `biru` (Daftar atlet, per sesi). Heat, kelompok, atau
 * "Gabungan" ikut di `babak` panel ("Penyisihan · Heat 2"); `layar.js`
 * menulisnya kecil di bawah judul (F17-33, K359). Baris regu tanpa anggota.
 *
 * Isi tampilan (`tampilan()`) berbentuk sama dengan JSON papan putar, dibaca
 * `public/aset/js/layar.js` dalam mode tetap (`pengaturan.tetap`):
 *
 *     $t = new TampilanVideotron();
 *     $t->daftar();                                // ['hari' => […], 'sesi' => […], 'klasemen' => […], 'kelompok_umur' => […]]
 *     $t->tampilan('atlet', ['12', '2'], 1);       // ['versi' => …, 'judul' => '101 · Lari 60 m putra · KU 10 · Final · Heat 2', 'judul_slide' => 'Daftar atlet Lari 60 m - Putra KU 10 Final', 'latar' => 'biru', 'start' => […], …] atau null
 *     TampilanVideotron::jumlahHalaman(30);        // 4
 */
final class TampilanVideotron
{
    /**
     * Bagian hari => label. Sesi ditentukan dari jam mulai babak.
     *
     * @var array<string, string>
     */
    public const BAGIAN = [
        'pagi'      => 'Pagi',
        'siang'     => 'Siang',
        'sore'      => 'Sore',
        'tanpa-jam' => 'Jam menyusul',
    ];

    /**
     * Jam mulai bagian Siang dan Sore (WIB, `HH:MM`).
     */
    public const MULAI_SIANG = '11:00';

    public const MULAI_SORE = '15:00';

    /**
     * Baris paling banyak per tampilan (K280 butir 2).
     */
    public const BARIS = 8;

    /**
     * Jenis tampilan tetap => banyak bagian alamat sebelum nomor halaman.
     *
     * @var array<string, int>
     */
    public const ARGUMEN = [
        'atlet'         => 2,
        'hasil'         => 2,
        'seri'          => 2,
        'sesi'          => 2,
        'klasemen'      => 1,
        'kelompok-umur' => 1,
        'nomor'         => 1,
        'hari'          => 1,
    ];

    /**
     * Halaman paling besar yang diterima di alamat.
     */
    public const HALAMAN_MAKS = 999;

    /**
     * Jenis tautan satu hari `layar/rangkaian/<Y-m-d>/<jenis>` => label
     * tombol di daftar `/layar` (F17-40, K366).
     *
     * @var array<string, string>
     */
    public const RANGKAIAN = [
        'daftar-hasil' => 'Daftar atlet dan hasil',
        'hasil'        => 'Hasil saja',
    ];

    public const BELUM_ATLET = 'Daftar atlet belum ada';

    public const BELUM_HASIL = 'Hasil belum ada';

    public const KOSONG_HALAMAN_ATLET = 'Tidak ada atlet di halaman ini.';

    public const KOSONG_HALAMAN_HASIL = 'Tidak ada hasil di halaman ini.';

    private BaseConnection $db;

    private Time $sekarang;

    private HasilLomba $hasil;

    private SeriLintasan $seri;

    private PapanVideotron $papan;

    public function __construct(?BaseConnection $db = null, ?Time $sekarang = null)
    {
        $this->db       = $db ?? db_connect();
        $this->sekarang = $sekarang ?? Time::now(config('App')->appTimezone);
        $this->hasil    = new HasilLomba($this->db);
        $this->seri     = new SeriLintasan($this->db);
        $this->papan    = new PapanVideotron($this->db, $this->sekarang);
    }

    /**
     * Bagian hari dari jam mulai `HH:MM`: sebelum 11.00 Pagi, sebelum 15.00
     * Siang, selebihnya Sore; tanpa jam = `tanpa-jam`.
     */
    public static function bagianHari(?string $jam): string
    {
        if ($jam === null || $jam === '') {
            return 'tanpa-jam';
        }

        $jam = substr($jam, 0, 5);

        return $jam < self::MULAI_SIANG ? 'pagi' : ($jam < self::MULAI_SORE ? 'siang' : 'sore');
    }

    /**
     * Banyak tampilan untuk `$baris` baris (paling sedikit 1).
     */
    public static function jumlahHalaman(int $baris): int
    {
        return max(1, intdiv($baris + self::BARIS - 1, self::BARIS));
    }

    /**
     * Tautan per halaman: `$label` diikuti "1/4", "2/4", …; satu halaman
     * cukup `$label` saja, tanpa "1/1" (F17-33, K359). `$titik` memakai
     * pemisah " · " untuk label yang sudah berangka ("Heat 2 · 1/2").
     *
     * @return list<array{label: string, alamat: string}>
     */
    public static function tautanHalaman(string $label, string $alamat, int $baris, bool $titik = false): array
    {
        $jumlah  = self::jumlahHalaman($baris);
        $tautan  = [];
        $pemisah = $titik ? ' · ' : ' ';

        for ($i = 1; $i <= $jumlah; $i++) {
            $tautan[] = [
                'label'  => $jumlah === 1 ? $label : $label . $pemisah . $i . '/' . $jumlah,
                'alamat' => $alamat . '/' . $i,
            ];
        }

        return $tautan;
    }

    /**
     * Bagian alamat dan nomor halaman tampilan tetap, atau `null` bila
     * alamatnya tidak sah. Halaman di akhir alamat; tanpa itu dari `?halaman=`
     * (alamat lama) atau 1. `heat` = `seri` (F13-11).
     *
     * @param list<string> $argumen
     *
     * @return array{0: string, 1: list<string>, 2: int}|null
     */
    public static function uraiAlamat(string $jenis, array $argumen, mixed $halamanKueri = null): ?array
    {
        $jenis = $jenis === 'heat' ? 'seri' : $jenis;
        $n     = self::ARGUMEN[$jenis] ?? null;

        if ($n === null) {
            return null;
        }

        $halaman = 1;

        if (count($argumen) === $n + 1) {
            $teks = (string) array_pop($argumen);

            if (! ctype_digit($teks)) {
                return null;
            }

            $halaman = (int) $teks;
        } elseif (count($argumen) !== $n) {
            return null;
        } elseif (is_string($halamanKueri) && ctype_digit($halamanKueri)) {
            $halaman = (int) $halamanKueri;
        }

        return $halaman < 1 || $halaman > self::HALAMAN_MAKS ? null : [$jenis, array_values($argumen), $halaman];
    }

    /**
     * Isi halaman daftar `/layar`.
     *
     * - `hari`: per tanggal, acara (babak) urut jam lalu kode (K284), masing-
     *   masing dengan tautan `atlet` (Daftar atlet) dan `hasil` (Hasil);
     *   `tanggal` ISO (`Y-m-d`) untuk tab hari, dan `kode`, `nomor`, `ku`,
     *   `babak` terpisah untuk baris ringkas dan pencarian (F15-28, K301).
     * - `sesi`: per tanggal, tautan hasil per sesi (Pagi, Siang, Sore) dan
     *   `putar`, tautan rangkaian semua hasil hari itu (F17-06, K335).
     * - `klasemen`: tautan per klasemen juara umum.
     * - `kelompok_umur`: tautan per kelompok umur dan per nomor.
     *
     * @return array{hari: list<array<string, mixed>>, sesi: list<array<string, mixed>>, klasemen: list<array<string, mixed>>, kelompok_umur: list<array<string, mixed>>}
     */
    public function daftar(): array
    {
        $info   = $this->infoBabak();
        $hari   = [];
        $sesi   = [];
        $jadwal = (new JadwalPertandingan($this->db))->perHari(true);

        foreach ($jadwal as $tanggal => $daftarBabak) {
            $acara     = [];
            $sesiHari  = [];
            $labelHari = JadwalPertandingan::namaHari($tanggal);

            foreach ($daftarBabak as $b) {
                $i      = $info['babak'][$b['id']] ?? null;
                $terbit = $b['terbit'] && $b['ada_hasil'];
                // Hasil tayang di videotron: nomor terbit atau babak di-ACC panitia (F17-42, K368).
                $tayang = self::tayang($b) && $b['ada_hasil'];

                if ($i === null) {
                    continue;
                }

                $kode  = $b['nomor_acara'] === null ? '' : (string) $b['nomor_acara'];
                $nomor = Istilah::namaNomor($b['nomor_lengkap'], $b['kategori']);
                $ku    = Istilah::kelompokUmur($b['kelompok_umur']);
                $babak = Istilah::babak($b['babak']);

                $acara[] = [
                    'id'      => $b['id'],
                    'judul'   => implode(' · ', array_filter([$kode, $nomor, $ku, $babak], static fn (string $t): bool => $t !== '')),
                    // Bagian judul terpisah untuk baris ringkas (F15-28, K301).
                    'kode'    => $kode,
                    'nomor'   => $nomor,
                    'ku'      => $ku,
                    'babak'   => $babak,
                    'jam'     => $b['jam'] === null ? '' : str_replace(':', '.', $b['jam']),
                    'lokasi'  => $b['lokasi'],
                    'terbit'  => $terbit,
                    // Kolom ACC panitia di daftar `/layar` (F17-42, K368): terbit otomatis ACC.
                    'acc'     => self::tayang($b),
                    'dikunci' => $b['seri_dikunci'],
                    'atlet'   => $this->tautanAtlet($b['id'], $i),
                    'hasil'   => $this->tautanHasil($b['id'], $i, $tayang),
                ];

                $bagian = self::bagianHari($b['jam']);
                $sesiHari[$bagian] ??= ['bagian' => $bagian, 'label' => self::BAGIAN[$bagian], 'terbit' => 0, 'babak' => 0, 'baris' => []];
                $sesiHari[$bagian]['babak']++;

                if ($tayang && $i['hasil_total'] > 0) {
                    $sesiHari[$bagian]['terbit'] += $terbit ? 1 : 0;
                    $sesiHari[$bagian]['baris'][] = $i['hasil_total'];
                }
            }

            $hari[] = [
                'tanggal'   => $tanggal,
                'label'     => $labelHari,
                // Satu tautan semua slide hari itu, pindah dengan panah (F17-40, K366).
                'rangkaian' => array_map(static fn (string $jenis, string $label): array => ['label' => 'Semua slide: ' . $label, 'alamat' => 'layar/rangkaian/' . $tanggal . '/' . $jenis], array_keys(self::RANGKAIAN), self::RANGKAIAN),
                'acara'     => $acara,
            ];

            // Urutan tetap Pagi, Siang, Sore, lalu yang jamnya menyusul.
            $urut = [];

            foreach (array_keys(self::BAGIAN) as $bagian) {
                if (! isset($sesiHari[$bagian])) {
                    continue;
                }

                $s      = $sesiHari[$bagian];
                $label  = $bagian === 'tanpa-jam' ? 'Hasil jam menyusul' : 'Hasil sesi ' . mb_strtolower($s['label']);
                $urut[] = [
                    'bagian' => $bagian,
                    'label'  => $s['label'],
                    'terbit' => $s['terbit'],
                    'babak'  => $s['babak'],
                    'tautan' => self::tautanPanel($label, 'layar/sesi/' . $tanggal . '/' . $bagian, $s['baris']),
                ];
            }

            $sesi[] = [
                'tanggal' => $tanggal,
                'label'   => $labelHari,
                'sesi'    => $urut,
                // Rangkaian semua hasil hari itu yang berganti sendiri (F17-06, K335).
                'putar'   => ['label' => 'Semua hasil hari ini, berganti sendiri', 'alamat' => 'layar/hari/' . $tanggal],
            ];
        }

        $klasemen = array_map(static fn (array $k): array => [
            'kunci'  => $k['kunci'],
            'label'  => self::labelKu($k['label']),
            'tautan' => self::tautanHalaman('Klasemen ' . self::labelKu($k['label']), 'layar/klasemen/' . rawurlencode($k['kunci']), count($k['baris'])),
        ], $this->papan->juaraUmum());

        $kelompokUmur = [];

        foreach ($this->hasil->daftarNomor() as $ku) {
            $nomor   = [];
            $barisKu = [];

            // Nomor "Tidak dilombakan" keluar dari videotron (F11-03).
            foreach ($ku['nomor'] as $n) {
                if (! $n['dilombakan']) {
                    continue;
                }

                $terbit = $n['terbit_pada'] !== null;
                $baris  = $terbit ? array_values(array_filter($info['hasil_nomor'][$n['id']] ?? [], static fn (int $j): bool => $j > 0)) : [];
                $nama   = Istilah::namaNomor($n['nama'], (string) ($n['kategori'] ?? ''));
                array_push($barisKu, ...$baris);
                $nomor[] = [
                    'id'     => $n['id'],
                    'nama'   => $nama,
                    'terbit' => $terbit,
                    'tautan' => self::tautanPanel($nama, 'layar/nomor/' . $n['id'], $baris),
                ];
            }

            if ($nomor === []) {
                continue;
            }

            $namaKu         = Istilah::kelompokUmur($ku['nama']);
            $kelompokUmur[] = [
                'id'     => $ku['id'],
                'nama'   => $namaKu,
                'terbit' => count(array_filter($nomor, static fn (array $n): bool => $n['terbit'])),
                'tautan' => self::tautanPanel('Semua hasil ' . $namaKu, 'layar/kelompok-umur/' . $ku['id'], $barisKu),
                'nomor'  => $nomor,
            ];
        }

        return ['hari' => $hari, 'sesi' => $sesi, 'klasemen' => $klasemen, 'kelompok_umur' => $kelompokUmur];
    }

    /**
     * Isi satu tampilan tetap, atau `null` bila alamatnya tidak sah (babak,
     * nomor, atau kelompok umur tidak ada; tanggal atau bagian hari salah).
     *
     * @param list<string> $argumen bagian alamat setelah jenis, tanpa halaman
     *
     * @return array<string, mixed>|null
     */
    public function tampilan(string $jenis, array $argumen, int $halaman = 1, ?string $rangkaian = null): ?array
    {
        $rangkaian = isset(self::RANGKAIAN[(string) $rangkaian]) ? $rangkaian : null;
        $halaman = max(1, $halaman);
        $isi     = match ($jenis) {
            'atlet'         => $this->tampilanAtlet($argumen[0] ?? '', $argumen[1] ?? '', $halaman),
            'hasil'         => $this->tampilanHasil($argumen[0] ?? '', $argumen[1] ?? '', $halaman),
            'seri', 'heat'  => $this->tampilanSeri($argumen[0] ?? '', $argumen[1] ?? '', $halaman),
            'sesi'          => $this->tampilanSesi($argumen[0] ?? '', $argumen[1] ?? '', $halaman),
            'klasemen'      => $this->tampilanKlasemen($argumen[0] ?? '', $halaman),
            'kelompok-umur' => $this->tampilanKelompokUmur($argumen[0] ?? '', $halaman),
            'nomor'         => $this->tampilanNomor($argumen[0] ?? '', $halaman),
            'hari'          => $this->tampilanHari($argumen[0] ?? ''),
            default         => null,
        };

        if ($isi === null) {
            return null;
        }

        $acara = (new IsiHalamanDepan())->acara();
        $panel = $isi['hasil'][0] ?? null;
        $data  = [
            'acara'       => ['nama' => (string) $acara['nama'], 'seri_tahun' => (string) ($acara['seri_tahun'] ?? '')],
            'judul'       => $isi['judul'],
            // Satu judul slide di tengah kepala (K296 butir 1); per sesi, KU, dan nomor dari babak yang tampil.
            'judul_slide' => is_array($panel) && isset($panel['judul_slide']) ? $panel['judul_slide'] : $isi['judul_slide'],
            // Latar bawaan (K296 butir 2): biru untuk Daftar atlet dan per sesi, oranye untuk lainnya.
            'latar'       => $jenis === 'sesi' || $isi['isi'] === ['start'] ? 'biru' : 'oranye',
            // Kepala panel saat tampilan belum berisi: nama nomor, KU, babak (K280 butir 3).
            'kepala'      => $isi['kepala'] ?? ['judul' => $isi['judul'], 'ku' => '', 'sub' => ''],
            // Rangkaian satu hari berganti sendiri (F17-06, K335); tampilan lain tetap (K280).
            'pengaturan'  => ($isi['putar'] ?? false)
                ? ['isi' => $isi['isi'], 'tetap' => false, 'lama' => PapanVideotron::pengaturan()['lama'], 'transisi' => true]
                : ['isi' => $isi['isi'], 'tetap' => true],
            'halaman'     => ['ke' => $halaman, 'dari' => $isi['dari'] ?? 1],
            // Panah kiri/kanan di tampilan tetap (F17-39, K365); rangkaian satu hari punya putaran sendiri.
            'navigasi'    => ($isi['putar'] ?? false) ? null : $this->navigasi($jenis, $argumen, $halaman, (int) ($isi['dari'] ?? 1), $rangkaian),
            'kosong'      => $isi['kosong'],
            'start'       => $isi['start'] ?? [],
            'hasil'       => $isi['hasil'] ?? [],
            'juara_umum'  => $isi['juara_umum'] ?? [],
            // Kode keterangan (DNS, DNF, DQ, NM) di layar (F15-13).
            'istilah'     => self::istilah(),
        ];

        return ['versi' => substr(md5((string) json_encode($data)), 0, 16)] + $data;
    }

    /**
     * Alamat tampilan sebelum dan sesudah untuk panah kiri/kanan, Page Up/Down,
     * dan Spasi di tampilan tetap (F17-39, K365). Daftar atlet dan Hasil satu
     * acara mengikuti deret tombolnya di daftar `/layar`: halaman berikutnya
     * di heat yang sama, lalu heat berikutnya (Hasil: sampai Hasil gabungan).
     * Dibuka dari tautan satu hari (`?rangkaian=`, F17-40, K366): deret semua
     * slide hari itu (`deretHari()`), jadi panah juga pindah ke acara lain.
     * Tampilan lain hanya berpindah halaman. Tidak memutar di ujung: `null`.
     *
     * @param list<string> $argumen
     *
     * @return array{sebelum: string|null, sesudah: string|null}
     */
    private function navigasi(string $jenis, array $argumen, int $halaman, int $dari, ?string $rangkaian): array
    {
        $alamat = 'layar/' . $jenis . '/' . implode('/', $argumen);
        $dari   = max(1, $dari);
        $deret  = [];

        if (($jenis === 'atlet' || $jenis === 'hasil') && ctype_digit($argumen[0] ?? '')) {
            $id      = (int) $argumen[0];
            $tanggal = $rangkaian === null ? null : ((new JadwalPertandingan($this->db))->babak($id)['tanggal'] ?? null);

            if ($tanggal !== null) {
                $deret = $this->deretHari($tanggal, $rangkaian) ?? [];
            } elseif (($i = $this->infoBabak()['babak'][$id] ?? null) !== null) {
                $babak  = $this->seri->babak($id);
                $tayang = $babak !== null && self::tayang(['terbit' => ($babak['nomor']['terbit_pada'] ?? null) !== null, 'acc' => $babak['acc']]) && $babak['ada_hasil'];
                $deret  = array_column($jenis === 'atlet' ? $this->tautanAtlet($id, $i) : $this->tautanHasil($id, $i, $tayang), 'alamat');
            }
        }

        // Halaman heat ini di deret; tidak ada (alamat lama, data berubah): cukup halamannya sendiri.
        $ini = array_keys(array_filter($deret, static fn (string $a): bool => substr($a, 0, (int) strrpos($a, '/')) === $alamat));

        if ($ini === []) {
            $deret = array_map(static fn (int $h): string => $alamat . '/' . $h, range(1, $dari));
            $ini   = array_keys($deret);
        }

        // Banyak halaman nyata (`$dari`) didahulukan dari perkiraan deret.
        $sesudah = $halaman < $dari ? $alamat . '/' . ($halaman + 1) : ($deret[end($ini) + 1] ?? null);
        $sebelum = $halaman > 1 ? $alamat . '/' . min($halaman - 1, $dari) : ($deret[$ini[0] - 1] ?? null);

        return [
            'sebelum' => $sebelum === null ? null : site_url($sebelum),
            'sesudah' => $sesudah === null ? null : site_url($sesudah),
        ];
    }

    /**
     * Alamat semua slide satu hari untuk tautan satu hari (F17-40, K366),
     * sama dengan deret tombol di daftar `/layar`, acara urut jadwal:
     * `daftar-hasil` = tiap acara Daftar atlet lalu Hasil; `hasil` = Hasil
     * saja. Slide Hasil hanya yang sudah ada (F17-42, K369): babak tayang
     * (`tayang()`) dan heat atau gabungan yang berhasil; hasil baru masuk
     * deret begitu tersedia. `null` bila tanggal atau jenisnya salah; hari
     * tanpa acara `[]`.
     *
     * @return list<string>|null
     */
    public function deretHari(string $tanggal, string $jenis): ?array
    {
        $waktu = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        if (! isset(self::RANGKAIAN[$jenis]) || $waktu === false || $waktu->format('Y-m-d') !== $tanggal) {
            return null;
        }

        $info  = $this->infoBabak();
        $deret = [];

        foreach ((new JadwalPertandingan($this->db))->perHari(true)[$tanggal] ?? [] as $b) {
            $i = $info['babak'][$b['id']] ?? null;

            if ($i === null) {
                continue;
            }

            if ($jenis === 'daftar-hasil') {
                array_push($deret, ...array_column($this->tautanAtlet($b['id'], $i), 'alamat'));
            }

            // Hanya hasil yang sudah ada (F17-42, K369): babak tayang (terbit atau ACC), heat berhasil.
            if (! self::tayang($b) || ! $b['ada_hasil']) {
                continue;
            }

            foreach (array_column($this->tautanHasil($b['id'], $i, true), 'alamat') as $alamat) {
                $seri = explode('/', $alamat)[3] ?? '';

                if ($seri === 'gabungan' ? $i['hasil_total'] > 0 : ($i['hasil_seri'][(int) $seri] ?? 0) > 0) {
                    $deret[] = $alamat;
                }
            }
        }

        return $deret;
    }

    /**
     * Hasil babak tayang di videotron (F17-42, K368): nomornya terbit, atau
     * babaknya di-ACC panitia sebelum terbit. Terbit otomatis ACC.
     *
     * @param array{terbit: bool, acc?: bool} $b baris `JadwalPertandingan::perHari()` atau setara
     */
    public static function tayang(array $b): bool
    {
        return $b['terbit'] || ($b['acc'] ?? false);
    }

    /**
     * Label istilah untuk `layar.js` (F15-13): hanya kode keterangan (DNS,
     * DNF, DQ, NM, …). Label judul kolom tidak dikirim lagi karena slide
     * tanpa baris judul kolom (F17-33, K359).
     *
     * @return array{kode: array<string, string>}
     */
    public static function istilah(): array
    {
        $kode = [];

        foreach (array_keys(Istilah::KODE) as $k) {
            $kode[$k] = Istilah::kode($k);
        }

        return ['kode' => $kode];
    }

    /**
     * Judul slide satu baris seperti slide panitia (K296 butir 1): `$awal`
     * ("Hasil", "Daftar atlet") + nama nomor + " - " + Putra/Putri/Mix + KU +
     * babak. Kategori dibaca dari `$kategori` atau dari akhir nama (juga label
     * istilahnya), lalu ditulis dengan label Pengaturan > Istilah (K273).
     * Heat, kelompok, dan nomor halaman tidak ikut. `layar.js` menulisnya kapital.
     *
     *     TampilanVideotron::judulSlide('Hasil', 'Lari 1000 m putri', 'KU 12', 'Final'); // 'Hasil Lari 1000 m - Putri KU 12 Final'
     */
    public static function judulSlide(string $awal, string $namaNomor, string $kelompokUmur, string $babak, string $kategori = ''): string
    {
        [$dasar, $labelKategori] = self::pisahKategori(trim($namaNomor), $kategori);
        $ekor = implode(' ', array_filter([$labelKategori, trim($kelompokUmur), trim($babak)], static fn (string $t): bool => $t !== ''));

        return trim($awal . ' ' . $dasar) . ($ekor === '' ? '' : ' - ' . $ekor);
    }

    /**
     * Nama nomor tanpa kata kategori di akhirnya dan label kategorinya, misalnya
     * "Lari 60 m putra" → ["Lari 60 m", "Putra"], juga "Lari 60 m Boys" (paket
     * Internasional). Tanpa kategori: nama apa adanya dan label kosong.
     *
     * @return array{0: string, 1: string}
     */
    private static function pisahKategori(string $nama, string $kategori): array
    {
        foreach (['putra', 'putri', 'mix'] as $k) {
            if ($kategori !== '' && $kategori !== $k) {
                continue;
            }

            $kata = array_unique([$k, Istilah::web($k), Istilah::DAFTAR[$k]['indonesia'], Istilah::DAFTAR[$k]['internasional'], ...($k === 'mix' ? ['mixed', 'campuran'] : [])]);
            $pola = '/\s+(?:' . implode('|', array_map(static fn (string $t): string => preg_quote($t, '/'), $kata)) . ')$/iu';

            if (preg_match($pola, $nama) === 1) {
                return [(string) preg_replace($pola, '', $nama), Istilah::web($k)];
            }

            if ($kategori === $k) {
                return [$nama, Istilah::web($k)];
            }
        }

        return [$nama, ''];
    }

    /**
     * Judul slide klasemen, misalnya "Klasemen juara umum KU 8 dan KU 10", atau
     * "Klasemen sementara KU 8 dan KU 10" selama belum final (F17-10, K337).
     */
    private static function judulKlasemen(string $label, bool $sementara = false): string
    {
        return trim('Klasemen ' . ($sementara ? 'sementara' : mb_strtolower(Istilah::web('juara_umum'))) . ' ' . $label);
    }

    /**
     * Data papan putar (`PapanVideotron::data()`) dengan istilah (F15-13):
     * nama nomor, kelompok umur, dan babak di hasil dan jadwal, kelompok
     * umur di judul klasemen, serta `istilah` untuk `layar.js`. `versi`
     * dihitung ulang supaya label baru ikut sampai ke layar.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function denganIstilah(array $data): array
    {
        $acara = static function (array $b): array {
            if (isset($b['nomor']) && is_string($b['nomor'])) {
                $b['nomor'] = self::namaNomorTanpaKategori($b['nomor']);
            }

            if (isset($b['kelompok_umur']) && is_string($b['kelompok_umur'])) {
                $b['kelompok_umur'] = Istilah::kelompokUmur($b['kelompok_umur']);
            }

            if (isset($b['babak']) && is_string($b['babak'])) {
                $b['babak'] = self::babakSeri($b['babak']);
            }

            return $b;
        };

        foreach (['hasil', 'jadwal', 'berlangsung'] as $bagian) {
            if (isset($data[$bagian]) && is_array($data[$bagian])) {
                $data[$bagian] = array_map($acara, $data[$bagian]);
            }
        }

        // Judul slide tiap panel hasil dan klasemen (K296 butir 1), tanpa heat.
        foreach ($data['hasil'] ?? [] as $i => $b) {
            $data['hasil'][$i]['judul_slide'] = self::judulSlide('Hasil', (string) ($b['nomor'] ?? ''), (string) ($b['kelompok_umur'] ?? ''), explode(' · ', (string) ($b['babak'] ?? ''))[0]);
        }

        if (isset($data['juara_umum']) && is_array($data['juara_umum'])) {
            $data['juara_umum'] = array_map(static function (array $k): array {
                $label = self::labelKu((string) ($k['label'] ?? ''));

                return array_merge($k, ['label' => $label, 'judul_slide' => self::judulKlasemen($label, ! empty($k['sementara']))]);
            }, $data['juara_umum']);
        }

        unset($data['versi']);
        $data['istilah'] = self::istilah();

        return ['versi' => substr(md5((string) json_encode($data)), 0, 16)] + $data;
    }

    /**
     * Semua singkatan KU di teks dengan label istilah, misalnya judul
     * klasemen "KU 8 dan KU 10" (F15-13; `Istilah::kelompokUmur()` hanya
     * mengganti KU di awal).
     */
    private static function labelKu(string $teks): string
    {
        return implode(' ', array_map(
            static fn (string $kata): string => Istilah::kelompokUmur($kata),
            explode(' ', $teks),
        ));
    }

    /**
     * Nama nomor yang kategorinya tidak ikut di data (papan putar): akhiran
     * putra, putri, atau mixed diganti istilahnya (F15-13).
     */
    private static function namaNomorTanpaKategori(string $nama): string
    {
        foreach (['putra', 'putri', 'mix'] as $kategori) {
            $baru = Istilah::namaNomor($nama, $kategori);

            if ($baru !== $nama) {
                return $baru;
            }
        }

        return $nama;
    }

    /**
     * Babak dengan istilah, juga bila diikuti heat atau kelompok, misalnya
     * "Penyisihan · Heat 2" (F15-13).
     */
    private static function babakSeri(string $babak): string
    {
        $bagian = explode(' · ', $babak);

        foreach ($bagian as $i => $teks) {
            if ($i === 0) {
                $bagian[0] = Istilah::babak($teks);
            } elseif (preg_match('/^(Heat|Kelompok) (\d+)$/', $teks, $m) === 1) {
                $bagian[$i] = CaraStart::label($m[1]) . ' ' . $m[2];
            }
        }

        return implode(' · ', $bagian);
    }

    // ---------- Tampilan per acara ----------

    /**
     * Daftar atlet satu heat, kelompok, atau daftar lapangan, setelah dikunci.
     *
     * @return array<string, mixed>|null
     */
    private function tampilanAtlet(string $babakId, string $nomorSeri, int $halaman): ?array
    {
        $babak = $this->babakSah($babakId, $nomorSeri);

        if ($babak === null) {
            return null;
        }

        $seri  = (int) $nomorSeri;
        $nomor = Istilah::nomor($babak['nomor']);
        $dasar = $this->dasarAcara($babak, $seri, 'Daftar atlet') + ['isi' => ['start']];

        if (! $nomor['dilombakan']) {
            return $dasar + ['kosong' => 'Nomor ini tidak dilombakan.'];
        }

        if (! $babak['dikunci']) {
            return $dasar + ['kosong' => self::BELUM_ATLET];
        }

        $baris = [];

        foreach ($this->seri->peserta($babak) as $p) {
            if ($p['seri'] === $seri) {
                $baris[] = [
                    'lintasan'   => $p['lintasan'],
                    'nama'       => $p['nama'],
                    'sekolah'    => $p['sekolah'],
                    // Regu cukup nama regu (sudah memuat sekolah), tanpa anggota di videotron (F17-33, K359).
                    'nomor_dada' => $p['nomor_dada'] === null ? null : (string) $p['nomor_dada'],
                ];
            }
        }

        $potong = array_slice($baris, ($halaman - 1) * self::BARIS, self::BARIS);
        $dasar += ['dari' => self::jumlahHalaman(count($baris))];

        if ($potong === []) {
            return $dasar + ['kosong' => $baris === [] ? self::BELUM_ATLET : self::KOSONG_HALAMAN_ATLET];
        }

        return $dasar + ['kosong' => self::BELUM_ATLET, 'start' => [[
            'id'            => $nomor['id'],
            'kunci'         => 'start:' . $babak['id'] . ':' . $seri . ':' . $halaman,
            'nomor'         => $nomor['nama'],
            'kelompok_umur' => $nomor['kelompok_umur'],
            'babak'         => $dasar['kepala']['sub'],
            'beregu'        => $nomor['jenis'] === 'beregu',
            'lintasan'      => $babak['aturan']['lintasan'],
            'baris'         => $potong,
        ]]];
    }

    /**
     * Hasil satu heat atau kelompok (`$nomorSeri` angka) atau peringkat
     * gabungan babak (`gabungan`), setelah hasil nomornya terbit.
     *
     * @return array<string, mixed>|null
     */
    private function tampilanHasil(string $babakId, string $nomorSeri, int $halaman): ?array
    {
        $gabungan = $nomorSeri === 'gabungan';
        $babak    = $this->babakSah($babakId, $gabungan ? '1' : $nomorSeri);

        if ($babak === null) {
            return null;
        }

        $seri  = $gabungan ? null : (int) $nomorSeri;
        $nomor = Istilah::nomor($babak['nomor']);
        $dasar = $this->dasarAcara($babak, $seri, 'Hasil') + ['isi' => ['hasil']];

        if (! $nomor['dilombakan']) {
            return $dasar + ['kosong' => 'Nomor ini tidak dilombakan.'];
        }

        // Belum terbit dan belum di-ACC panitia: belum tayang (F17-42, K368).
        if (! self::tayang(['terbit' => $nomor['terbit_pada'] !== null, 'acc' => $babak['acc']]) || ! $babak['ada_hasil']) {
            return $dasar + ['kosong' => self::BELUM_HASIL];
        }

        $panel  = $this->papan->panelHasil($nomor, ['id' => $babak['id'], 'nama' => $babak['nama']], $this->hasil, $seri, $this->seri->lolosDari($babak));
        $semua  = $panel['baris'];
        $potong = array_slice($semua, ($halaman - 1) * self::BARIS, self::BARIS);
        $dasar += ['dari' => self::jumlahHalaman(count($semua))];

        if ($potong === []) {
            return $dasar + ['kosong' => $semua === [] ? self::BELUM_HASIL : self::KOSONG_HALAMAN_HASIL];
        }

        return $dasar + ['kosong' => self::BELUM_HASIL, 'hasil' => [[
            'kunci'       => $panel['kunci'] . ':' . $halaman,
            'babak'       => $dasar['kepala']['sub'],
            'baris'       => $potong,
            'judul_slide' => $dasar['judul_slide'],
        ] + $panel]];
    }

    /**
     * Alamat lama `seri/<babak>/<heat>` (F11-09): hasil heat bila sudah
     * terbit dan berisi, selain itu daftar atlet heat itu.
     *
     * @return array<string, mixed>|null
     */
    private function tampilanSeri(string $babakId, string $nomorSeri, int $halaman): ?array
    {
        $hasil = $this->tampilanHasil($babakId, $nomorSeri, $halaman);

        if ($hasil === null || ($hasil['hasil'] ?? []) !== []) {
            return $hasil;
        }

        return $this->tampilanAtlet($babakId, $nomorSeri, $halaman);
    }

    /**
     * Babak dari alamat bila sah (`SeriLintasan::babak()`), atau `null`.
     *
     * @return array<string, mixed>|null
     */
    private function babakSah(string $babakId, string $nomorSeri): ?array
    {
        if (! ctype_digit($babakId) || ! ctype_digit($nomorSeri) || (int) $nomorSeri < 1) {
            return null;
        }

        return $this->seri->babak((int) $babakId);
    }

    /**
     * Judul dan kepala tampilan satu acara: "101 · Lari 60 m putra · KU 10 ·
     * Final · Heat 2". Kelompok untuk Start bersama yang dibagi; tanpa heat
     * untuk satu daftar (Lapangan, Start bersama satu kelompok), babak yang
     * hanya satu heat (K403), dan peringkat gabungan. Nama nomor, kelompok umur, babak, Heat, dan
     * Kelompok memakai istilah (F15-13).
     *
     * `judul_slide`: `$awal` + nomor + kategori + KU + babak tanpa heat (K296).
     *
     * @param array<string, mixed> $babak `SeriLintasan::babak()`
     *
     * @return array{judul: string, judul_slide: string, kepala: array{judul: string, ku: string, sub: string}}
     */
    private function dasarAcara(array $babak, ?int $seri, string $awal): array
    {
        $nomor  = Istilah::nomor($babak['nomor']);
        $jumlah = (int) ($babak['jumlah_seri'] ?? 0);
        $sub    = Istilah::babak((string) $babak['nama']);

        // Babak satu heat tanpa "Heat 1" (K403); belum dibagi: heat 2 dan seterusnya tetap ditulis.
        if ($seri !== null && ($jumlah > 1 || ($babak['aturan']['lintasan'] && $jumlah === 0 && $seri > 1))) {
            $sub .= ' · ' . CaraStart::label($babak['aturan']['lintasan'] ? PapanVideotron::SEBUTAN_HEAT : 'Kelompok') . ' ' . $seri;
        } elseif ($seri === null && $jumlah > 1) {
            $sub .= ' · Gabungan';
        }

        $judul = implode(' · ', array_filter([
            $babak['nomor_acara'] === null ? '' : (string) $babak['nomor_acara'],
            (string) $nomor['nama'],
            (string) $nomor['kelompok_umur'],
            $sub,
        ], static fn (string $t): bool => $t !== ''));

        return [
            'judul'       => $judul,
            'judul_slide' => self::judulSlide($awal, (string) $babak['nomor']['nama'], (string) $nomor['kelompok_umur'], Istilah::babak((string) $babak['nama']), (string) ($babak['nomor']['kategori'] ?? '')),
            'kepala'      => ['judul' => (string) $nomor['nama'], 'ku' => (string) $nomor['kelompok_umur'], 'sub' => $sub],
        ];
    }

    // ---------- Tampilan gabungan ----------

    /**
     * @return array<string, mixed>|null
     */
    private function tampilanSesi(string $tanggal, string $bagian, int $halaman): ?array
    {
        $waktu = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        if (! isset(self::BAGIAN[$bagian]) || $waktu === false || $waktu->format('Y-m-d') !== $tanggal) {
            return null;
        }

        $panel = [];

        foreach ((new JadwalPertandingan($this->db))->perHari(true)[$tanggal] ?? [] as $b) {
            if (self::bagianHari($b['jam']) !== $bagian || ! self::tayang($b) || ! $b['ada_hasil']) {
                continue;
            }

            $nomor = $this->hasil->nomor($b['nomor_id']);

            if ($nomor !== null) {
                $panel[] = $this->panelBabak($nomor, ['id' => $b['id'], 'nama' => $b['babak']]);
            }
        }

        $label = $bagian === 'tanpa-jam' ? 'Sesi jam menyusul' : 'Sesi ' . mb_strtolower(self::BAGIAN[$bagian]);

        return $this->halamanPanel([
            'judul'       => $label . ' · ' . JadwalPertandingan::namaHari($tanggal),
            'judul_slide' => 'Hasil ' . mb_strtolower($label) . ' - ' . JadwalPertandingan::namaHari($tanggal),
            'isi'         => ['hasil'],
            'kosong'      => self::BELUM_HASIL,
        ], $panel, $halaman);
    }

    /**
     * Semua hasil terbit satu hari, satu panel per babak urut jadwal
     * (F17-06, K335). Tidak dipotong per halaman di server: `layar.js`
     * memotong per 8 baris dan memutarnya.
     *
     * @return array<string, mixed>|null
     */
    private function tampilanHari(string $tanggal): ?array
    {
        $waktu = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        if ($waktu === false || $waktu->format('Y-m-d') !== $tanggal) {
            return null;
        }

        $panel = [];

        foreach ((new JadwalPertandingan($this->db))->perHari(true)[$tanggal] ?? [] as $b) {
            if (! self::tayang($b) || ! $b['ada_hasil']) {
                continue;
            }

            $nomor = $this->hasil->nomor($b['nomor_id']);

            if ($nomor !== null) {
                $panel[] = $this->panelBabak($nomor, ['id' => $b['id'], 'nama' => $b['babak']]);
            }
        }

        $hari = JadwalPertandingan::namaHari($tanggal);

        return [
            'judul'       => 'Hasil ' . $hari,
            'judul_slide' => 'Hasil ' . $hari,
            'kepala'      => ['judul' => 'Hasil ' . $hari, 'ku' => '', 'sub' => ''],
            'isi'         => ['hasil'],
            'putar'       => true,
            'dari'        => 1,
            'kosong'      => self::BELUM_HASIL,
            'hasil'       => array_values(array_filter($panel, static fn (array $p): bool => ($p['baris'] ?? []) !== [])),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tampilanKlasemen(string $kunci, int $halaman): ?array
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,40}$/', $kunci) !== 1) {
            return null;
        }

        $klasemen = array_values(array_filter($this->papan->juaraUmum(), static fn (array $k): bool => $k['kunci'] === $kunci));
        $sementara = $klasemen !== [] && ! empty($klasemen[0]['sementara']);
        $judulKu  = 'Klasemen ' . ($sementara ? 'sementara' : mb_strtolower(Istilah::web('juara_umum')));
        $label    = $klasemen === [] ? '' : self::labelKu($klasemen[0]['label']);
        $judul    = $judulKu . ($klasemen === [] ? '' : ' · ' . $label);
        $baris    = $klasemen === [] ? [] : $klasemen[0]['baris'];
        $potong   = array_slice($baris, ($halaman - 1) * self::BARIS, self::BARIS);

        return [
            'judul'       => $judul,
            'judul_slide' => self::judulKlasemen($label, $sementara),
            'kepala'      => ['judul' => $klasemen === [] ? $judulKu : $label, 'ku' => '', 'sub' => ''],
            'isi'        => ['juara_umum'],
            'dari'       => self::jumlahHalaman(count($baris)),
            'kosong'     => $baris !== [] && $potong === [] ? 'Tidak ada sekolah di halaman ini.' : 'Klasemen belum ada',
            'juara_umum' => $potong === [] ? [] : [['kunci' => $kunci . ':' . $halaman, 'baris' => $potong, 'label' => $label] + $klasemen[0]],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tampilanKelompokUmur(string $id, int $halaman): ?array
    {
        if (! ctype_digit($id)) {
            return null;
        }

        $ku = $this->db->table('kelompok_umur')->select('id, nama')->where('id', (int) $id)->get()->getRowArray();

        if (! is_array($ku)) {
            return null;
        }

        $panel = [];

        foreach ($this->hasil->daftarNomor(true) as $daftar) {
            if ($daftar['id'] !== (int) $ku['id']) {
                continue;
            }

            foreach ($daftar['nomor'] as $n) {
                $nomor = $n['dilombakan'] && $n['terbit_pada'] !== null ? $this->hasil->nomor($n['id']) : null;

                if ($nomor !== null) {
                    array_push($panel, ...$this->panelNomor($nomor));
                }
            }
        }

        return $this->halamanPanel([
            'judul'       => 'Hasil ' . Istilah::kelompokUmur((string) $ku['nama']),
            'judul_slide' => 'Hasil ' . Istilah::kelompokUmur((string) $ku['nama']),
            'isi'         => ['hasil'],
            'kosong'      => self::BELUM_HASIL,
        ], $panel, $halaman);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tampilanNomor(string $id, int $halaman): ?array
    {
        $nomor = ctype_digit($id) ? $this->hasil->nomor((int) $id) : null;

        if ($nomor === null) {
            return null;
        }

        $asli  = $nomor;
        $nomor = Istilah::nomor($nomor);
        $dasar = [
            'judul'       => $nomor['nama'] . ' · ' . $nomor['kelompok_umur'],
            'judul_slide' => self::judulSlide('Hasil', (string) $asli['nama'], (string) $nomor['kelompok_umur'], '', (string) ($asli['kategori'] ?? '')),
            'kepala'      => ['judul' => (string) $nomor['nama'], 'ku' => (string) $nomor['kelompok_umur'], 'sub' => ''],
            'isi'    => ['hasil'],
            'kosong' => $nomor['dilombakan'] ? self::BELUM_HASIL : 'Nomor ini tidak dilombakan.',
        ];

        return $this->halamanPanel($dasar, $nomor['terbit_pada'] === null || ! $nomor['dilombakan'] ? [] : $this->panelNomor($nomor), $halaman);
    }

    /**
     * Pecah panel hasil per `BARIS` baris (satu panel per tampilan, panel
     * berikutnya mulai di tampilan baru) lalu ambil tampilan `$halaman`.
     *
     * @param array<string, mixed>       $dasar
     * @param list<array<string, mixed>> $panel
     *
     * @return array<string, mixed>
     */
    private function halamanPanel(array $dasar, array $panel, int $halaman): array
    {
        $potong = [];

        foreach ($panel as $p) {
            foreach (array_chunk($p['baris'], self::BARIS) as $i => $baris) {
                $potong[] = ['kunci' => $p['kunci'] . ':' . ($i + 1), 'baris' => $baris] + $p;
            }
        }

        $dasar['dari'] = max(1, count($potong));

        if ($potong !== [] && ! isset($potong[$halaman - 1])) {
            $dasar['kosong'] = self::KOSONG_HALAMAN_HASIL;
        }

        return $dasar + ['hasil' => isset($potong[$halaman - 1]) ? [$potong[$halaman - 1]] : []];
    }

    /**
     * Panel semua babak satu nomor terbit, Final paling atas lalu babak yang
     * lebih akhir; babak tanpa baris tidak ikut.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     *
     * @return list<array<string, mixed>>
     */
    private function panelNomor(array $nomor): array
    {
        $babak = $this->db->table('babak')->select('id, nama')->where('nomor_lomba_id', $nomor['id'])
            ->orderBy('final', 'DESC')->orderBy('urutan', 'DESC')->orderBy('id', 'DESC')
            ->get()->getResultArray();

        return array_map(fn (array $b): array => $this->panelBabak($nomor, ['id' => (int) $b['id'], 'nama' => (string) $b['nama']]), $babak);
    }

    /**
     * Panel hasil satu babak dengan tanda lolos Q (pilihan panitia, K196).
     * Nama nomor, kelompok umur, dan babak memakai istilah (F15-13).
     *
     * @param array<string, mixed>        $nomor
     * @param array{id: int, nama: string} $babak
     *
     * @return array<string, mixed>
     */
    private function panelBabak(array $nomor, array $babak): array
    {
        $lengkap = $this->seri->babak($babak['id']);
        $istilah = Istilah::nomor($nomor);

        // Tanda lolos: peserta yang sudah masuk babak sesudahnya (sama dengan bagan publik).
        return $this->papan->panelHasil($istilah, ['id' => $babak['id'], 'nama' => Istilah::babak($babak['nama'])], $this->hasil, null, $lengkap === null ? [] : $this->seri->lolosDari($lengkap))
            + ['judul_slide' => self::judulSlide('Hasil', (string) $nomor['nama'], (string) $istilah['kelompok_umur'], Istilah::babak($babak['nama']), (string) ($nomor['kategori'] ?? ''))];
    }

    // ---------- Tautan di daftar ----------

    /**
     * Tautan per halaman untuk tampilan berisi beberapa panel (sesi, kelompok
     * umur, nomor): satu panel per tampilan, jadi banyak halaman = jumlah
     * halaman tiap panel. Belum ada panel = satu tautan "1/1".
     *
     * @param list<int> $barisPanel banyak baris tiap panel yang berisi
     *
     * @return list<array{label: string, alamat: string}>
     */
    private static function tautanPanel(string $label, string $alamat, array $barisPanel): array
    {
        $jumlah = 0;

        foreach ($barisPanel as $n) {
            $jumlah += $n > 0 ? self::jumlahHalaman($n) : 0;
        }

        return self::tautanHalaman($label, $alamat, max(1, $jumlah) * self::BARIS);
    }

    /**
     * Tautan Daftar atlet satu acara: per heat (Heat dan lintasan), per
     * kelompok (Start bersama yang dibagi), atau satu daftar ("Daftar atlet",
     * juga untuk babak yang hanya satu heat, K403).
     *
     * @param array<string, mixed> $i `infoBabak()`
     *
     * @return list<array{label: string, alamat: string}>
     */
    private function tautanAtlet(int $babakId, array $i): array
    {
        $tautan = [];

        foreach ($i['seri'] as $s => $n) {
            $alamat = 'layar/atlet/' . $babakId . '/' . $s;
            array_push($tautan, ...($i['satu_daftar'] || count($i['seri']) === 1
                ? self::tautanHalaman('Daftar atlet', $alamat, $n)
                : self::tautanHalaman(CaraStart::label($i['sebutan']) . ' ' . $s, $alamat, $n, true)));
        }

        return $tautan;
    }

    /**
     * Tautan Hasil satu acara: per heat atau kelompok bila lebih dari satu,
     * lalu peringkat gabungan babak ("Hasil" saja bila hanya satu heat). Sebelum terbit banyak halamannya
     * diperkirakan dari peserta.
     *
     * @param array<string, mixed> $i `infoBabak()`
     *
     * @return list<array{label: string, alamat: string}>
     */
    private function tautanHasil(int $babakId, array $i, bool $terbit): array
    {
        $tautan = [];

        if (count($i['seri']) > 1) {
            foreach ($i['seri'] as $s => $n) {
                array_push($tautan, ...self::tautanHalaman('Hasil ' . mb_strtolower(CaraStart::label($i['sebutan'])) . ' ' . $s, 'layar/hasil/' . $babakId . '/' . $s, $terbit ? ($i['hasil_seri'][$s] ?? 0) : $n, true));
            }
        }

        // Satu heat atau satu daftar: cukup "Hasil"; lebih dari satu: "Hasil gabungan" (F17-33, K359).
        $label = count($i['seri']) > 1 ? 'Hasil gabungan' : 'Hasil';
        array_push($tautan, ...self::tautanHalaman($label, 'layar/hasil/' . $babakId . '/gabungan', $terbit ? $i['hasil_total'] : array_sum($i['seri'])));

        return $tautan;
    }

    /**
     * Keadaan semua babak untuk daftar, dari beberapa kueri sekaligus:
     *
     * - `seri`: nomor heat atau kelompok => banyak peserta. Setelah dibagi
     *   dari pembagiannya; sebelum itu diperkirakan dari peserta (babak
     *   pertama: peserta Lunas nomor itu) menurut cara start (K272); tanpa
     *   perkiraan satu heat kosong (tautan "1/1").
     * - `hasil_seri`, `hasil_total`: banyak baris berhasil per heat dan babak.
     * - `satu_daftar`: tanpa heat (Lapangan, Start bersama satu kelompok).
     * - `sebutan`: penanda `Heat` atau `Kelompok` (`CaraStart::kolom()`);
     *   tampil lewat `CaraStart::label()` (F15-13).
     * - `hasil_nomor`: id nomor => banyak baris berhasil tiap babaknya.
     *
     * @return array{babak: array<int, array<string, mixed>>, hasil_nomor: array<int, list<int>>}
     */
    private function infoBabak(): array
    {
        $hitung = [];

        foreach ($this->db->table('hasil')
            ->select('babak_id, seri, COUNT(*) AS peserta, SUM(peringkat IS NOT NULL OR prestasi IS NOT NULL OR (keterangan IS NOT NULL AND keterangan <> \'\')) AS berhasil', false)
            ->groupBy('babak_id, seri')->get()->getResultArray() as $h) {
            $hitung[(int) $h['babak_id']][$h['seri'] === null ? 0 : (int) $h['seri']] = ['peserta' => (int) $h['peserta'], 'berhasil' => (int) $h['berhasil']];
        }

        $nomor = [];

        foreach ($this->db->table('nomor_lomba')->select('id, jenis, jenis_hasil, cara_start, tempat_per_seri')->get()->getResultArray() as $n) {
            $cara     = CaraStart::dari($n['cara_start']);
            $lintasan = CaraStart::pakaiLintasan($cara, (string) $n['jenis_hasil']);
            $tempat   = $n['tempat_per_seri'] === null ? PembagiSeri::tempatBawaan((string) $n['jenis_hasil']) : (int) $n['tempat_per_seri'];

            $nomor[(int) $n['id']] = [
                'beregu'   => $n['jenis'] === 'beregu',
                'lintasan' => $lintasan,
                'tempat'   => $lintasan && $tempat < 1 ? PembagiSeri::LINTASAN_BAWAAN : ($lintasan ? $tempat : 0),
            ];
        }

        $calon      = $this->jumlahCalon($nomor);
        $babak      = [];
        $hasilNomor = [];

        foreach ($this->seri->semuaBabak() as $nomorId => $daftar) {
            $n = $nomor[$nomorId] ?? ['beregu' => false, 'lintasan' => true, 'tempat' => PembagiSeri::LINTASAN_BAWAAN];

            foreach ($daftar as $urut => $b) {
                $h         = $hitung[$b['id']] ?? [];
                $hasilSeri = [];
                $total     = 0;

                foreach ($h as $s => $j) {
                    $total += $j['berhasil'];

                    if ($s > 0) {
                        $hasilSeri[$s] = $j['berhasil'];
                    }
                }

                $peserta = $b['peserta'] > 0 ? $b['peserta'] : ($urut === 0 ? ($calon[$nomorId] ?? 0) : 0);
                $seri    = [];

                if ($b['dibagi'] > 0) {
                    foreach ($h as $s => $j) {
                        if ($s > 0) {
                            $seri[$s] = $j['peserta'];
                        }
                    }

                    ksort($seri);
                } elseif ($peserta > 0 && $n['lintasan']) {
                    foreach (PembagiSeri::ukuranSeri($peserta, PembagiSeri::jumlahSeri($peserta, $n['tempat'])) as $s => $ukuran) {
                        $seri[$s + 1] = $ukuran;
                    }
                }

                if ($seri === []) {
                    $seri = [1 => $peserta];
                }

                $babak[$b['id']] = [
                    'seri'        => $seri,
                    'satu_daftar' => ! $n['lintasan'] && count($seri) === 1,
                    'sebutan'     => $n['lintasan'] ? PapanVideotron::SEBUTAN_HEAT : 'Kelompok',
                    'hasil_seri'  => $hasilSeri,
                    'hasil_total' => $total,
                ];
                $hasilNomor[$nomorId][] = $total;
            }
        }

        return ['babak' => $babak, 'hasil_nomor' => $hasilNomor];
    }

    /**
     * Banyak calon peserta (Lunas) per nomor: atlet untuk nomor individu,
     * regu untuk nomor beregu. Hanya untuk memperkirakan banyak tautan.
     *
     * @param array<int, array{beregu: bool}> $nomor
     *
     * @return array<int, int>
     */
    private function jumlahCalon(array $nomor): array
    {
        $jumlah = [];

        foreach ($this->db->table('atlet_nomor an')
            ->select("an.nomor_lomba_id, COUNT(DISTINCT CASE WHEN an.regu IS NULL THEN a.id END) AS atlet, COUNT(DISTINCT CASE WHEN an.regu IS NOT NULL THEN CONCAT(a.pendaftaran_id, ':', an.regu) END) AS regu", false)
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('p.status', 'lunas')
            ->groupBy('an.nomor_lomba_id')
            ->get()->getResultArray() as $r) {
            $id          = (int) $r['nomor_lomba_id'];
            $jumlah[$id] = ($nomor[$id]['beregu'] ?? false) ? (int) $r['regu'] : (int) $r['atlet'];
        }

        return $jumlah;
    }
}
