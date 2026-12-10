<?php

namespace App\Libraries;

use CodeIgniter\Database\Exceptions\DatabaseException;
use InvalidArgumentException;
use mysqli_sql_exception;

/**
 * Istilah sistem yang bisa diganti admin (F15-12, K273), misalnya BIB menjadi
 * COMP atau Sekolah menjadi Team. Setiap istilah punya dua label: **web**
 * (publik, panel, videotron, flyer) dan **laporan** (PDF dan Excel resmi).
 *
 *     Istilah::web('bib');                                  // 'BIB', atau isian admin
 *     Istilah::laporan('sekolah');                          // 'Sekolah', atau 'Team'
 *     Istilah::web('aturan_lolos', ['n' => 2, 'm' => 3]);   // tempat {n} dan {m} diisi angka
 *
 * - Daftar kunci tetap di kode (`DAFTAR`): paket Indonesia, paket
 *   Internasional (gaya Hy-Tek), bawaan sistem, batas panjang, dan tempat
 *   pemakaian. Bawaan sistem = paket Indonesia, kecuali judul kolom hasil
 *   Peringkat, Tahun lahir, Waktu, Jarak, Tinggi, dan Poin yang memakai label
 *   Internasional supaya tabel PDF ringkas (`awal`, K295). Judul kolom huruf
 *   awal kapital (Rank, Time, …); singkatan (BIB, YR, COMP, CR) tetap
 *   (K298).
 * - Isian admin disimpan di `setting('Istilah.isian')` (`Config\Istilah`)
 *   sebagai JSON, hanya yang berbeda dari bawaan sistem. Label kosong atau
 *   rusak kembali ke bawaan. Ikut cadangan pengaturan (tabel `settings`).
 * - Dibaca sekali per permintaan: hasil urai JSON disimpan selama teks
 *   tersimpannya sama (`setting()` sendiri sudah menembolok per permintaan).
 * - Teks bebas (tanya-jawab, pengumuman, panduan) tidak memakai pustaka ini (K273 butir 5).
 *
 * Halaman pengaturan: `Admin\Pengaturan\IstilahController`. Penerapan
 * (F15-13): `atau()` untuk singkatan bawaan ("Per.", "Lint."), `kode()` untuk
 * DNS/DNF/DQ/NM/Q/q/CR di tampilan saja, `babak()`, `namaNomor()`,
 * `kelompokUmur()`, `jenisKelamin()` (F15-22), dan `nomor()` untuk nama yang
 * tersimpan dalam bahasa Indonesia. Kelompok Jadwal (F16-05, K321): sebutan
 * UPP dan ISHOMA, dirangkai `ButirJadwal::judul()` dan `ButirJadwal::sebutan()`.
 */
final class Istilah
{
    /**
     * Kelompok tabel di halaman pengaturan, berurutan.
     *
     * @var array<string, string>
     */
    public const KELOMPOK = [
        'atlet'   => 'Atlet dan sekolah',
        'babak'   => 'Babak dan heat',
        'kolom'   => 'Kolom hasil',
        'kode'    => 'Kode',
        'juara'   => 'Juara',
        'laporan' => 'Laporan',
        'jadwal'  => 'Jadwal',
    ];

    /**
     * Paket siap pakai (K273 butir 2).
     *
     * @var array<string, string>
     */
    public const PAKET = [
        'indonesia'     => 'Indonesia',
        'internasional' => 'Internasional',
    ];

    /**
     * Jenis label: web (tampilan) dan laporan (PDF, Excel).
     *
     * @var array<string, string>
     */
    public const JENIS = [
        'web'     => 'Label web',
        'laporan' => 'Label laporan',
    ];

    /**
     * Tempat isian angka di kalimat aturan lolos.
     *
     * @var list<string>
     */
    public const TEMPAT_ANGKA = ['{n}', '{m}'];

    /**
     * Semua istilah, berurutan seperti tabel pengaturan (K273 butir 4).
     *
     * - `kelompok`: kunci `KELOMPOK`.
     * - `istilah`: nama istilah di halaman pengaturan.
     * - `indonesia`, `internasional`: isi paket.
     * - `awal`: bawaan sistem bila berbeda dari paket Indonesia (K295).
     * - `panjang`: huruf terbanyak label.
     * - `dipakai`: tempat pemakaian, untuk admin.
     * - `angka`: tempat angka yang wajib ada di label (kalimat aturan lolos).
     *
     * @var array<string, array{kelompok: string, istilah: string, indonesia: string, internasional: string, awal?: string, panjang: int, dipakai: string, angka?: list<string>}>
     */
    public const DAFTAR = [
        // Atlet dan sekolah
        'bib' => [
            'kelompok' => 'atlet', 'istilah' => 'BIB (nomor atlet)', 'indonesia' => 'BIB', 'internasional' => 'COMP', 'panjang' => 12,
            'dipakai'  => 'Daftar atlet, daftar peserta, daftar heat, lembar juri, hasil, videotron',
        ],
        'sekolah' => [
            'kelompok' => 'atlet', 'istilah' => 'Sekolah', 'indonesia' => 'Sekolah', 'internasional' => 'Team', 'panjang' => 20,
            'dipakai'  => 'Daftar peserta, daftar heat, lembar juri, hasil, rekap juara',
        ],
        'kelompok_umur' => [
            'kelompok' => 'atlet', 'istilah' => 'Kelompok umur', 'indonesia' => 'Kelompok umur', 'internasional' => 'Age Group', 'panjang' => 24,
            'dipakai'  => 'Judul nomor lomba, saringan, rekap, klasemen',
        ],
        'ku' => [
            'kelompok' => 'atlet', 'istilah' => 'Singkatan kelompok umur', 'indonesia' => 'KU', 'internasional' => 'AG', 'panjang' => 6,
            'dipakai'  => 'Nama nomor lomba (KU 12), kolom ringkas, videotron',
        ],
        'putra' => [
            'kelompok' => 'atlet', 'istilah' => 'Putra', 'indonesia' => 'Putra', 'internasional' => 'Boys', 'panjang' => 16,
            'dipakai'  => 'Nama nomor lomba, saringan, hasil, klasemen',
        ],
        'putri' => [
            'kelompok' => 'atlet', 'istilah' => 'Putri', 'indonesia' => 'Putri', 'internasional' => 'Girls', 'panjang' => 16,
            'dipakai'  => 'Nama nomor lomba, saringan, hasil, klasemen',
        ],
        'mix' => [
            'kelompok' => 'atlet', 'istilah' => 'Mix (putra dan putri)', 'indonesia' => 'Mix', 'internasional' => 'Mixed', 'panjang' => 16,
            'dipakai'  => 'Nama nomor beregu campuran',
        ],
        'tahun_lahir' => [
            'kelompok' => 'atlet', 'istilah' => 'Tahun lahir', 'indonesia' => 'Tahun lahir', 'internasional' => 'YR', 'awal' => 'YR', 'panjang' => 16,
            'dipakai'  => 'Kolom daftar peserta dan hasil',
        ],

        // Babak dan heat
        'heat' => [
            'kelompok' => 'babak', 'istilah' => 'Heat', 'indonesia' => 'Heat', 'internasional' => 'Heat', 'panjang' => 16,
            'dipakai'  => 'Daftar heat, lembar juri, isian wasit, hasil, videotron',
        ],
        'lintasan' => [
            'kelompok' => 'babak', 'istilah' => 'Lintasan', 'indonesia' => 'Lintasan', 'internasional' => 'Lane', 'panjang' => 16,
            'dipakai'  => 'Daftar heat, lembar juri, hasil',
        ],
        'urutan_tampil' => [
            'kelompok' => 'babak', 'istilah' => 'Urutan tampil (nomor lapangan)', 'indonesia' => 'Urutan tampil', 'internasional' => 'Order', 'panjang' => 20,
            'dipakai'  => 'Daftar peserta lapangan, lembar juri lapangan',
        ],
        'kelompok_start' => [
            'kelompok' => 'babak', 'istilah' => 'Kelompok start bersama', 'indonesia' => 'Kelompok start bersama', 'internasional' => 'Section', 'panjang' => 30,
            'dipakai'  => 'Daftar heat dan lembar juri nomor start bersama',
        ],
        'penyisihan' => [
            'kelompok' => 'babak', 'istilah' => 'Penyisihan', 'indonesia' => 'Penyisihan', 'internasional' => 'Preliminaries', 'panjang' => 20,
            'dipakai'  => 'Nama babak di jadwal, hasil, videotron',
        ],
        'semi_final' => [
            'kelompok' => 'babak', 'istilah' => 'Semi final', 'indonesia' => 'Semi final', 'internasional' => 'Semi-Finals', 'panjang' => 20,
            'dipakai'  => 'Nama babak di jadwal, hasil, videotron',
        ],
        'final' => [
            'kelompok' => 'babak', 'istilah' => 'Final', 'indonesia' => 'Final', 'internasional' => 'Finals', 'panjang' => 20,
            'dipakai'  => 'Nama babak di jadwal, hasil, videotron',
        ],

        // Kolom hasil
        'peringkat' => [
            'kelompok' => 'kolom', 'istilah' => 'Peringkat', 'indonesia' => 'Peringkat', 'internasional' => 'Rank', 'awal' => 'Rank', 'panjang' => 16,
            'dipakai'  => 'Kolom hasil dan klasemen',
        ],
        'prestasi' => [
            'kelompok' => 'kolom', 'istilah' => 'Prestasi', 'indonesia' => 'Prestasi', 'internasional' => 'Mark', 'panjang' => 16,
            'dipakai'  => 'Kolom hasil, lembar juri, isian wasit',
        ],
        'waktu' => [
            'kelompok' => 'kolom', 'istilah' => 'Prestasi waktu', 'indonesia' => 'Waktu', 'internasional' => 'Time', 'awal' => 'Time', 'panjang' => 16,
            'dipakai'  => 'Kolom hasil nomor lari dan jalan',
        ],
        'jarak' => [
            'kelompok' => 'kolom', 'istilah' => 'Prestasi jarak', 'indonesia' => 'Jarak', 'internasional' => 'Distance', 'awal' => 'Distance', 'panjang' => 16,
            'dipakai'  => 'Kolom hasil nomor lompat dan lempar',
        ],
        'tinggi' => [
            'kelompok' => 'kolom', 'istilah' => 'Prestasi tinggi', 'indonesia' => 'Tinggi', 'internasional' => 'Height', 'awal' => 'Height', 'panjang' => 16,
            'dipakai'  => 'Kolom hasil nomor lompat tinggi',
        ],
        'poin' => [
            'kelompok' => 'kolom', 'istilah' => 'Prestasi poin', 'indonesia' => 'Poin', 'internasional' => 'Points', 'awal' => 'Points', 'panjang' => 16,
            'dipakai'  => 'Kolom hasil nomor multi-lomba dan klasemen poin',
        ],
        'angin' => [
            'kelompok' => 'kolom', 'istilah' => 'Angin', 'indonesia' => 'Angin', 'internasional' => 'Wind', 'panjang' => 16,
            'dipakai'  => 'Kolom hasil nomor yang diukur anginnya',
        ],

        // Kode
        'dns' => [
            'kelompok' => 'kode', 'istilah' => 'DNS (tidak start)', 'indonesia' => 'DNS', 'internasional' => 'DNS', 'panjang' => 6,
            'dipakai'  => 'Keterangan hasil',
        ],
        'dnf' => [
            'kelompok' => 'kode', 'istilah' => 'DNF (tidak selesai)', 'indonesia' => 'DNF', 'internasional' => 'DNF', 'panjang' => 6,
            'dipakai'  => 'Keterangan hasil',
        ],
        'dq' => [
            'kelompok' => 'kode', 'istilah' => 'DQ (diskualifikasi)', 'indonesia' => 'DQ', 'internasional' => 'DQ', 'panjang' => 6,
            'dipakai'  => 'Keterangan hasil',
        ],
        'nm' => [
            'kelompok' => 'kode', 'istilah' => 'NM (tanpa prestasi sah)', 'indonesia' => 'NM', 'internasional' => 'NM', 'panjang' => 6,
            'dipakai'  => 'Keterangan hasil nomor lapangan',
        ],
        'lolos_peringkat' => [
            'kelompok' => 'kode', 'istilah' => 'Q (lolos karena peringkat)', 'indonesia' => 'Q', 'internasional' => 'Q', 'panjang' => 6,
            'dipakai'  => 'Tanda lolos di hasil babak',
        ],
        'lolos_waktu' => [
            'kelompok' => 'kode', 'istilah' => 'q (lolos karena prestasi)', 'indonesia' => 'q', 'internasional' => 'q', 'panjang' => 6,
            'dipakai'  => 'Tanda lolos di hasil babak',
        ],
        'rekor' => [
            'kelompok' => 'kode', 'istilah' => 'CR (rekor kejuaraan)', 'indonesia' => 'CR', 'internasional' => 'CR', 'panjang' => 6,
            'dipakai'  => 'Tanda rekor di hasil dan daftar rekor',
        ],

        // Juara
        'juara_umum' => [
            'kelompok' => 'juara', 'istilah' => 'Juara umum', 'indonesia' => 'Juara umum', 'internasional' => 'Overall Champion', 'panjang' => 30,
            'dipakai'  => 'Klasemen, rekap juara',
        ],
        'perolehan_medali' => [
            'kelompok' => 'juara', 'istilah' => 'Perolehan medali', 'indonesia' => 'Perolehan medali', 'internasional' => 'Medal Standings', 'panjang' => 30,
            'dipakai'  => 'Klasemen, rekap juara, videotron',
        ],
        'emas' => [
            'kelompok' => 'juara', 'istilah' => 'Emas', 'indonesia' => 'Emas', 'internasional' => 'Gold', 'panjang' => 16,
            'dipakai'  => 'Klasemen, rekap juara',
        ],
        'perak' => [
            'kelompok' => 'juara', 'istilah' => 'Perak', 'indonesia' => 'Perak', 'internasional' => 'Silver', 'panjang' => 16,
            'dipakai'  => 'Klasemen, rekap juara',
        ],
        'perunggu' => [
            'kelompok' => 'juara', 'istilah' => 'Perunggu', 'indonesia' => 'Perunggu', 'internasional' => 'Bronze', 'panjang' => 16,
            'dipakai'  => 'Klasemen, rekap juara',
        ],

        // Laporan
        'hasil_gabungan' => [
            'kelompok' => 'laporan', 'istilah' => 'Hasil gabungan menurut waktu', 'indonesia' => 'Hasil gabungan menurut waktu', 'internasional' => 'Compiled By Time', 'panjang' => 40,
            'dipakai'  => 'Judul hasil gabungan semua heat',
        ],
        'aturan_lolos' => [
            'kelompok' => 'laporan', 'istilah' => 'Kalimat aturan lolos', 'indonesia' => 'Lolos ke babak berikutnya: {n} terbaik tiap heat (Q) dan {m} prestasi terbaik berikutnya (q).',
            'internasional' => 'Qualifying: first {n} in each heat (Q) and the next {m} best (q) advance.', 'panjang' => 160,
            'dipakai'  => 'Keterangan di bawah hasil babak penyisihan dan semi final',
            'angka'    => ['{n}', '{m}'],
        ],
        'aturan_lolos_gabungan' => [
            'kelompok' => 'laporan', 'istilah' => 'Kalimat aturan lolos gabungan', 'indonesia' => 'Lolos ke babak berikutnya: {m} prestasi terbaik gabungan semua heat (q).',
            'internasional' => 'Qualifying: the {m} best of all heats combined (q) advance.', 'panjang' => 160,
            'dipakai'  => 'Keterangan di bawah hasil babak beberapa heat (lolos dari peringkat gabungan)',
            'angka'    => ['{m}'],
        ],
        'technical_delegate' => [
            'kelompok' => 'laporan', 'istilah' => 'Technical Delegate', 'indonesia' => 'Technical Delegate', 'internasional' => 'Technical Delegate', 'panjang' => 40,
            'dipakai'  => 'Tanda tangan di lembar hasil resmi',
        ],

        // Jadwal (K321): baris UPP dan ISHOMA. Isian bebas UPP dari admin tidak ikut berubah.
        'upp' => [
            'kelompok' => 'jadwal', 'istilah' => 'Singkatan UPP', 'indonesia' => 'UPP', 'internasional' => 'VC', 'panjang' => 12,
            'dipakai'  => 'Baris UPP di jadwal web, PDF, JPG, dan Excel, Buku Acara, jadwal cetak, Rekap UPP, jadwal pertandingan panel',
        ],
        'upp_panjang' => [
            'kelompok' => 'jadwal', 'istilah' => 'Kepanjangan UPP', 'indonesia' => 'Upacara penyerahan piala', 'internasional' => 'Victory Ceremony', 'panjang' => 40,
            'dipakai'  => 'Judul baris UPP di jadwal, Excel jadwal, judul ringkasan UPP di Buku Acara',
        ],
        'ishoma' => [
            'kelompok' => 'jadwal', 'istilah' => 'Singkatan ISHOMA', 'indonesia' => 'ISHOMA', 'internasional' => 'Break', 'panjang' => 12,
            'dipakai'  => 'Baris ISHOMA di jadwal web, PDF, JPG, dan Excel, Buku Acara, jadwal cetak, jadwal pertandingan panel',
        ],
        'ishoma_panjang' => [
            'kelompok' => 'jadwal', 'istilah' => 'Kepanjangan ISHOMA', 'indonesia' => 'Istirahat, Sholat, dan Makan', 'internasional' => 'Prayer and Lunch', 'panjang' => 40,
            'dipakai'  => 'Judul baris ISHOMA di jadwal, Excel jadwal, Buku Acara, jadwal cetak',
        ],
    ];

    /**
     * Kode tersimpan => kunci istilah (`kode()`).
     *
     * @var array<string, string>
     */
    public const KODE = [
        'DNS' => 'dns',
        'DNF' => 'dnf',
        'DQ'  => 'dq',
        'NM'  => 'nm',
        'Q'   => 'lolos_peringkat',
        'q'   => 'lolos_waktu',
        'CR'  => 'rekor',
    ];

    /**
     * Nama babak tersimpan => kunci istilah (`babak()`).
     *
     * @var array<string, string>
     */
    public const BABAK = ['Penyisihan' => 'penyisihan', 'Semi final' => 'semi_final', 'Final' => 'final'];

    /**
     * Teks tersimpan yang terakhir diurai, dan hasilnya.
     */
    private static ?string $mentah = null;

    /**
     * @var array<string, array{web?: string, laporan?: string}>
     */
    private static array $urai = [];

    /**
     * Label web (publik, panel, videotron, flyer).
     *
     * @param array<string, int|string> $angka isi tempat angka, misalnya `['n' => 2, 'm' => 3]`
     */
    public static function web(string $kunci, array $angka = []): string
    {
        return self::isiAngka(self::label($kunci, 'web'), $angka);
    }

    /**
     * Label laporan resmi (PDF dan Excel).
     *
     * @param array<string, int|string> $angka isi tempat angka, misalnya `['n' => 2, 'm' => 3]`
     */
    public static function laporan(string $kunci, array $angka = []): string
    {
        return self::isiAngka(self::label($kunci, 'laporan'), $angka);
    }

    /**
     * Label untuk tempat yang memakai bentuk lain dari paket Indonesia,
     * misalnya singkatan "Per." untuk Peringkat atau "Lint." untuk Lintasan
     * (F15-13): `$asli` tetap dipakai selama label sama dengan paket
     * Indonesia, supaya tampilan dengan paket Indonesia tidak berubah.
     *
     *     Istilah::atau('peringkat', 'Per.');            // 'Per.' (paket Indonesia), 'Rank' (bawaan, Internasional)
     *     Istilah::atau('lintasan', 'Lint.', 'laporan'); // 'Lint.' atau 'Lane'
     */
    public static function atau(string $kunci, string $asli, string $jenis = 'web'): string
    {
        $label = self::label($kunci, $jenis);

        return $label === self::DAFTAR[$kunci]['indonesia'] ? $asli : $label;
    }

    /**
     * Kode keterangan dan tanda hasil dengan label istilah (F15-13): DNS,
     * DNF, DQ, NM, Q, q, CR. Hanya untuk tampilan; nilai tersimpan tetap
     * kode aslinya. Kode lain (misalnya r) dikembalikan apa adanya.
     */
    public static function kode(string $kode, string $jenis = 'web'): string
    {
        $kunci = self::KODE[$kode] ?? null;

        return $kunci === null ? $kode : self::label($kunci, $jenis);
    }

    /**
     * Nama babak dengan istilah (Penyisihan, Semi final, Final); nama lain
     * (misalnya "Final A") apa adanya.
     */
    public static function babak(string $nama, string $jenis = 'web'): string
    {
        $rapat = mb_strtolower(str_replace([' ', '-'], '', trim($nama)));

        foreach (self::BABAK as $asli => $kunci) {
            if ($rapat === mb_strtolower(str_replace(' ', '', $asli))) {
                return self::label($kunci, $jenis);
            }
        }

        return $nama;
    }

    /**
     * Nama nomor lomba dengan istilah kategori di akhir nama, misalnya
     * "Lari 60 m Putra" menjadi "Lari 60 m Boys" (F15-13). Nama tidak
     * diubah selama label kategori sama dengan paket Indonesia, atau bila
     * akhir namanya bukan kata kategori. Tanpa `$kategori`, kategori dibaca
     * dari kata terakhir nama (putra, putri, mixed).
     */
    public static function namaNomor(string $nama, string $kategori = '', string $jenis = 'web'): string
    {
        if ($kategori === '' && preg_match('/\s(putra|putri|mix|mixed)$/iu', $nama, $cocok) === 1) {
            $kategori = str_starts_with(mb_strtolower($cocok[1]), 'mix') ? 'mix' : mb_strtolower($cocok[1]);
        }

        if (! in_array($kategori, ['putra', 'putri', 'mix'], true)) {
            return $nama;
        }

        $label = self::label($kategori, $jenis);

        if ($label === self::DAFTAR[$kategori]['indonesia']) {
            return $nama;
        }

        $akhiran = $kategori === 'mix' ? '(?:mix|mixed|campuran)' : $kategori;

        return (string) preg_replace('/(?<=\s)' . $akhiran . '$/iu', $label, $nama);
    }

    /**
     * Nama kelompok umur dengan singkatan KU dari istilah, misalnya "KU 12"
     * menjadi "AG 12", juga di gabungan "KU 8 dan KU 10" (F15-13). Nama
     * tanpa KU apa adanya.
     */
    public static function kelompokUmur(string $nama, string $jenis = 'web'): string
    {
        $label = self::label('ku', $jenis);

        return $label === self::DAFTAR['ku']['indonesia'] ? $nama : (string) preg_replace('/(?<!\p{L})KU(?=\s|\d|$)/u', $label, $nama);
    }

    /**
     * Teks putra, putri, atau mix (`$tampil`, misalnya "Putra" dari
     * `NomorLombaModel::KATEGORI`) dengan label istilah kategori `$kategori`
     * (F15-22). Teks tetap selama labelnya paket Indonesia; kategori lain
     * apa adanya.
     *
     *     Istilah::jenisKelamin('putra', 'Putra');    // 'Putra', atau 'Boys'
     */
    public static function jenisKelamin(string $kategori, string $tampil, string $jenis = 'web'): string
    {
        return in_array($kategori, ['putra', 'putri', 'mix'], true) ? self::atau($kategori, $tampil, $jenis) : $tampil;
    }

    /**
     * Data nomor lomba (`HasilLomba::nomor()` atau baris yang punya `nama`,
     * `kategori`, dan `kelompok_umur`) dengan nama nomor dan kelompok umur
     * memakai istilah. Kunci lain tidak berubah.
     *
     * @param array<string, mixed> $nomor
     *
     * @return array<string, mixed>
     */
    public static function nomor(array $nomor, string $jenis = 'web'): array
    {
        if (isset($nomor['nama'], $nomor['kategori'])) {
            $nomor['nama'] = self::namaNomor((string) $nomor['nama'], (string) $nomor['kategori'], $jenis);
        }

        if (isset($nomor['kelompok_umur']) && is_string($nomor['kelompok_umur'])) {
            $nomor['kelompok_umur'] = self::kelompokUmur($nomor['kelompok_umur'], $jenis);
        }

        return $nomor;
    }

    /**
     * Label tersimpan atau bawaan sistem, tanpa mengisi tempat angka.
     */
    public static function label(string $kunci, string $jenis): string
    {
        self::pastikanKunci($kunci);

        if (! isset(self::JENIS[$jenis])) {
            throw new InvalidArgumentException('Jenis label istilah tidak dikenal: ' . $jenis);
        }

        $nilai = self::tersimpan()[$kunci][$jenis] ?? null;

        return $nilai !== null && self::periksa($kunci, $nilai) === null ? $nilai : self::bawaan($kunci);
    }

    /**
     * Bawaan sistem satu istilah (tanpa `$paket`), atau isi satu paket.
     * Bawaan sistem = paket Indonesia, kecuali istilah yang punya `awal` (K295).
     */
    public static function bawaan(string $kunci, ?string $paket = null): string
    {
        self::pastikanKunci($kunci);

        if ($paket === null) {
            return self::DAFTAR[$kunci]['awal'] ?? self::DAFTAR[$kunci]['indonesia'];
        }

        if (! isset(self::PAKET[$paket])) {
            throw new InvalidArgumentException('Paket istilah tidak dikenal: ' . $paket);
        }

        return self::DAFTAR[$kunci][$paket];
    }

    /**
     * Semua istilah untuk halaman pengaturan, berkelompok seperti `KELOMPOK`.
     *
     * @return array<string, list<array{kunci: string, istilah: string, web: string, laporan: string, bawaan: string, panjang: int, dipakai: string, disunting: bool}>>
     */
    public static function semua(): array
    {
        $hasil = array_fill_keys(array_keys(self::KELOMPOK), []);

        foreach (self::DAFTAR as $kunci => $butir) {
            $web     = self::label($kunci, 'web');
            $laporan = self::label($kunci, 'laporan');
            $bawaan  = self::bawaan($kunci);

            $hasil[$butir['kelompok']][] = [
                'kunci'     => $kunci,
                'istilah'   => $butir['istilah'],
                'web'       => $web,
                'laporan'   => $laporan,
                'bawaan'    => $bawaan,
                'panjang'   => $butir['panjang'],
                'dipakai'   => $butir['dipakai'],
                'disunting' => $web !== $bawaan || $laporan !== $bawaan,
            ];
        }

        return $hasil;
    }

    /**
     * Paket yang isinya sama persis dengan semua label sekarang, atau `null`
     * bila sudah diubah satu per satu.
     */
    public static function paketSekarang(): ?string
    {
        foreach (array_keys(self::PAKET) as $paket) {
            $sama = true;

            foreach (array_keys(self::DAFTAR) as $kunci) {
                $isi = self::bawaan($kunci, $paket);

                if (self::label($kunci, 'web') !== $isi || self::label($kunci, 'laporan') !== $isi) {
                    $sama = false;
                    break;
                }
            }

            if ($sama) {
                return $paket;
            }
        }

        return null;
    }

    /**
     * Semua label web dan laporan masih bawaan sistem (belum ada isian admin
     * yang berbeda).
     */
    public static function masihBawaan(): bool
    {
        foreach (array_keys(self::DAFTAR) as $kunci) {
            $bawaan = self::bawaan($kunci);

            if (self::label($kunci, 'web') !== $bawaan || self::label($kunci, 'laporan') !== $bawaan) {
                return false;
            }
        }

        return true;
    }

    /**
     * Rapikan label ketikan admin: satu baris, spasi berlebih dibuang.
     */
    public static function rapikan(string $nilai): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $nilai));
    }

    /**
     * Pesan galat untuk label yang sudah dirapikan, atau `null` bila boleh.
     * Label boleh apa saja, termasuk "Seri" (K273 butir 3), asal tidak kosong,
     * tidak melebihi batas panjang, dan kalimat aturan lolos memuat {n} dan {m}.
     */
    public static function periksa(string $kunci, string $nilai): ?string
    {
        self::pastikanKunci($kunci);
        $butir = self::DAFTAR[$kunci];

        if ($nilai === '') {
            return 'belum diisi. Tulis labelnya, misalnya "' . self::bawaan($kunci) . '".';
        }

        if (mb_strlen($nilai) > $butir['panjang']) {
            return 'terlalu panjang (' . mb_strlen($nilai) . ' huruf). Persingkat menjadi paling banyak ' . $butir['panjang'] . ' huruf.';
        }

        $hilang = array_values(array_filter($butir['angka'] ?? [], static fn (string $tempat): bool => ! str_contains($nilai, $tempat)));

        if ($hilang !== []) {
            return 'harus memuat ' . implode(' dan ', $hilang) . ' sebagai tempat angka. Contoh: "' . self::bawaan($kunci) . '".';
        }

        return null;
    }

    /**
     * Simpan semua label. Label yang sama dengan bawaan sistem tidak
     * disimpan, jadi bawaan yang berubah di kode ikut terpakai. Label harus
     * sudah lolos `periksa()`.
     *
     * @param array<string, array{web: string, laporan: string}> $isian per kunci
     */
    public static function simpan(array $isian): void
    {
        $simpan = [];

        foreach (array_keys(self::DAFTAR) as $kunci) {
            $bawaan = self::bawaan($kunci);
            $baris  = [];

            foreach (array_keys(self::JENIS) as $jenis) {
                $nilai = $isian[$kunci][$jenis] ?? $bawaan;

                if ($nilai !== $bawaan) {
                    $baris[$jenis] = $nilai;
                }
            }

            if ($baris !== []) {
                $simpan[$kunci] = $baris;
            }
        }

        if ($simpan === []) {
            setting()->forget('Istilah.isian');
        } else {
            setting('Istilah.isian', json_encode($simpan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }

        self::lupakan();
    }

    /**
     * Isi semua label web dan laporan dengan satu paket.
     */
    public static function pakaiPaket(string $paket): void
    {
        $isian = [];

        foreach (array_keys(self::DAFTAR) as $kunci) {
            $isi           = self::bawaan($kunci, $paket);
            $isian[$kunci] = ['web' => $isi, 'laporan' => $isi];
        }

        self::simpan($isian);
    }

    /**
     * Label semua istilah sekarang, untuk dibandingkan dan disimpan ulang.
     *
     * @return array<string, array{web: string, laporan: string}>
     */
    public static function labelSekarang(): array
    {
        $hasil = [];

        foreach (array_keys(self::DAFTAR) as $kunci) {
            $hasil[$kunci] = ['web' => self::label($kunci, 'web'), 'laporan' => self::label($kunci, 'laporan')];
        }

        return $hasil;
    }

    /**
     * Lupakan hasil urai, supaya isian baru langsung terbaca.
     */
    public static function lupakan(): void
    {
        self::$mentah = null;
        self::$urai   = [];
    }

    /**
     * @return array<string, array{web?: string, laporan?: string}>
     */
    private static function tersimpan(): array
    {
        try {
            $mentah = (string) setting('Istilah.isian');
        } catch (DatabaseException|mysqli_sql_exception) {
            // Tabel pengaturan belum ada (sebelum migrasi, uji unit tanpa
            // basis data): pakai bawaan sistem tanpa mengingat hasilnya.
            return [];
        }

        if ($mentah === self::$mentah) {
            return self::$urai;
        }

        $data  = json_decode($mentah, true);
        $hasil = [];

        if (is_array($data)) {
            foreach ($data as $kunci => $baris) {
                if (! is_string($kunci) || ! isset(self::DAFTAR[$kunci]) || ! is_array($baris)) {
                    continue;
                }

                foreach (array_keys(self::JENIS) as $jenis) {
                    if (isset($baris[$jenis]) && is_string($baris[$jenis])) {
                        $hasil[$kunci][$jenis] = self::rapikan($baris[$jenis]);
                    }
                }
            }
        }

        self::$mentah = $mentah;
        self::$urai   = $hasil;

        return $hasil;
    }

    /**
     * @param array<string, int|string> $angka
     */
    private static function isiAngka(string $label, array $angka): string
    {
        if ($angka === []) {
            return $label;
        }

        $ganti = [];

        foreach ($angka as $nama => $nilai) {
            $ganti['{' . $nama . '}'] = (string) $nilai;
        }

        return strtr($label, $ganti);
    }

    private static function pastikanKunci(string $kunci): void
    {
        if (! isset(self::DAFTAR[$kunci])) {
            throw new InvalidArgumentException('Istilah tidak dikenal: ' . $kunci);
        }
    }
}
