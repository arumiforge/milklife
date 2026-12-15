<?php

namespace App\Libraries\Panel;

use App\Models\JadwalModel;
use CodeIgniter\I18n\Time;
use DateTimeImmutable;
use Throwable;

/**
 * Kartu "Tahap berikutnya" di dasbor admin (F12-07, K203; diatur dari panel
 * sejak F16-07, K323).
 *
 * Langkahnya disimpan di tabel `langkah_dasbor` (`LangkahDasborModel`) dan
 * diatur admin di Pengaturan > Tahap dasbor. Kelas ini memegang aturannya:
 *
 * - `PEMICU`: pemicu data lama (bukti, BIB, heat, hasil, dan lainnya) dengan
 *   judul, ikon, dan tautan bawaannya. `pemicu()` membaca angka
 *   `RingkasanDasbor::persiapan()` menjadi kalimat keadaan dan tanda selesai.
 * - `nilai()` (murni): Otomatis = selesai bila pemicunya selesai **atau**
 *   tanggalnya sudah lewat (setelah pukul 23.59 hari itu, zona waktu
 *   aplikasi); Selesai dan Belum menimpa. Langkah Belum yang tanggalnya lewat
 *   diberi lencana oranye "Sudah lewat".
 * - `isiAwal()`: langkah lama F12-07 sebagai isi awal tabel. Tanggal
 *   pertemuan teknik dan daftar ulang dicari di Agenda (`jadwal`) menurut
 *   judulnya, tanggal lomba dari Pengaturan > Acara.
 * - `langkah()`: baris tabel menjadi butir kartu dasbor.
 * - `tampil()`: kartu tampil setelah pendaftaran ditutup, atau lebih awal
 *   bila admin sudah mengisi langkah sendiri.
 *
 *     $langkah = (new TahapBerikutnya())->langkah($baris, $persiapan, $buktiBaru);
 *
 * ikon-sprite: file-search printer video scan-qr-code list-ordered clipboard-pen trophy medal list-checks
 */
final class TahapBerikutnya
{
    /**
     * Pola judul agenda untuk tiap langkah bertanggal.
     */
    public const POLA_TEKNIK = '/teknik|technical/i';

    public const POLA_BIB = '/\bBIB\b|nomor atlet|nomor dada|daftar ulang|pengambilan/i';

    public const POLA_LOMBA = '/pelaksanaan lomba|hari lomba/i';

    public const OTOMATIS = 'otomatis';

    public const SELESAI = 'selesai';

    public const BELUM = 'belum';

    /**
     * Keadaan langkah dan labelnya di formulir.
     *
     * @var array<string, string>
     */
    public const KEADAAN = [
        self::OTOMATIS => 'Otomatis',
        self::SELESAI  => 'Selesai',
        self::BELUM    => 'Belum',
    ];

    /**
     * Ikon langkah tanpa pemicu.
     */
    public const IKON_BAWAAN = 'list-checks';

    /**
     * Pemicu data lama, berurutan seperti isi awal.
     *
     * - `judul`: judul langkah isi awal.
     * - `label`: nama pemicu di formulir Pengaturan > Tahap dasbor.
     * - `ikon`: ikon langkah.
     * - `tautan`: tautan bawaan; yang pertama menjadi kolom `tautan` isi awal.
     * - `data`: `true` bila selesainya dibaca dari data; selain itu langkahnya
     *   hanya selesai karena tanggal atau ditandai admin.
     *
     * @var array<string, array{judul: string, label: string, ikon: string, tautan: list<array{label: string, alamat: string}>, data: bool}>
     */
    public const PEMICU = [
        'bukti' => [
            'judul'  => 'Periksa bukti bayar yang tersisa',
            'label'  => 'Bukti bayar: selesai bila semua bukti bayar sudah diperiksa',
            'ikon'   => 'file-search',
            'tautan' => [['label' => 'Buka bukti baru', 'alamat' => 'admin/pendaftaran?bukti=baru']],
            'data'   => true,
        ],
        'bib' => [
            'judul'  => 'Urutkan dan cetak nomor atlet (BIB)',
            'label'  => 'BIB: selesai bila semua atlet Lunas sudah punya BIB',
            'ikon'   => 'printer',
            'tautan' => [['label' => 'Urutkan BIB', 'alamat' => 'admin/atlet/nomor-dada'], ['label' => 'Cetak BIB', 'alamat' => 'admin/nomor-atlet/cetak']],
            'data'   => true,
        ],
        'teknik' => [
            'judul'  => 'Pertemuan teknik (technical meeting)',
            'label'  => 'Pertemuan teknik: hanya ikon dan tautan',
            'ikon'   => 'video',
            'tautan' => [['label' => 'Lihat agenda', 'alamat' => 'admin/pengaturan/jadwal']],
            'data'   => false,
        ],
        'daftar_ulang' => [
            'judul'  => 'Daftar ulang dan pengambilan BIB',
            'label'  => 'Daftar ulang: hanya ikon dan tautan',
            'ikon'   => 'scan-qr-code',
            'tautan' => [['label' => 'Buka Daftar ulang', 'alamat' => 'admin/daftar-ulang']],
            'data'   => false,
        ],
        'seri' => [
            'judul'  => 'Susun heat dan lintasan',
            'label'  => 'Heat: selesai bila semua babak sudah dikunci',
            'ikon'   => 'list-ordered',
            'tautan' => [['label' => 'Heat dan lintasan', 'alamat' => 'admin/seri'], ['label' => 'Jadwal pertandingan', 'alamat' => 'admin/jadwal-pertandingan']],
            'data'   => true,
        ],
        'juri' => [
            'judul'  => 'Siapkan lembar juri',
            'label'  => 'Lembar juri: hanya ikon dan tautan',
            'ikon'   => 'clipboard-pen',
            'tautan' => [['label' => 'Lembar juri', 'alamat' => 'admin/juri']],
            'data'   => false,
        ],
        'hasil' => [
            'judul'  => 'Isi dan terbitkan hasil lomba',
            'label'  => 'Hasil: selesai bila hasil semua nomor lomba sudah terbit',
            'ikon'   => 'trophy',
            'tautan' => [['label' => 'Hasil lomba', 'alamat' => 'admin/hasil']],
            'data'   => true,
        ],
        'klasemen' => [
            'judul'  => 'Periksa klasemen',
            'label'  => 'Klasemen: hanya ikon dan tautan',
            'ikon'   => 'medal',
            'tautan' => [['label' => 'Klasemen', 'alamat' => 'admin/klasemen']],
            'data'   => false,
        ],
    ];

    private string $hariIni;

    /**
     * @param list<array<string, mixed>>|null $jadwal  Baris agenda (`JadwalModel::daftar()`); bawaan dibaca dari basis data.
     * @param string|null                     $hariIni `Y-m-d`; bawaan hari ini menurut zona waktu aplikasi (untuk uji).
     */
    public function __construct(private ?array $jadwal = null, ?string $hariIni = null)
    {
        $this->hariIni = $hariIni ?? Time::now(config('App')->appTimezone)->format('Y-m-d');
    }

    public function hariIni(): string
    {
        return $this->hariIni;
    }

    /**
     * Isi awal tabel `langkah_dasbor`: langkah lama F12-07 dengan tanggal yang
     * dihitung dari Agenda dan Data acara (bila ada).
     *
     * @return list<array{judul: string, keterangan: string, tanggal: string|null, tautan: string|null, pemicu: string, keadaan: string, urutan: int}>
     */
    public function isiAwal(): array
    {
        $teknik = $this->cariAgenda(self::POLA_TEKNIK);
        $bib    = $this->cariAgenda(self::POLA_BIB, self::POLA_TEKNIK);
        $lomba  = $this->tanggalLomba();

        $keterangan = [
            'teknik'       => self::keteranganAgenda($teknik),
            'daftar_ulang' => self::keteranganAgenda($bib),
            'juri'         => 'Cetak atau bagikan lembar juri per babak.',
            'klasemen'     => 'Klasemen terisi dari hasil yang sudah terbit.',
        ];
        $tanggal = [
            'teknik'       => self::hari($teknik['waktu'] ?? null),
            'daftar_ulang' => self::hari($bib['waktu'] ?? null),
            'hasil'        => $lomba === null ? null : self::hari($lomba[1]),
        ];

        $isi    = [];
        $urutan = 0;

        foreach (self::PEMICU as $kunci => $p) {
            $isi[] = [
                'judul'      => $p['judul'],
                'keterangan' => $keterangan[$kunci] ?? '',
                'tanggal'    => $tanggal[$kunci] ?? null,
                'tautan'     => $p['tautan'][0]['alamat'],
                'pemicu'     => $kunci,
                'keadaan'    => self::OTOMATIS,
                'urutan'     => ++$urutan,
            ];
        }

        return $isi;
    }

    /**
     * Keadaan pemicu data dari angka persiapan: kalimat singkat dan tanda
     * selesai. Pemicu tanpa data (`data` false) tidak pernah selesai di sini.
     *
     * Langkah "seri" memakai `babak` persiapan, yang sudah tanpa babak nomor
     * Tidak dilombakan dan babak Trilomba gabungan (K397), jadi selesai begitu
     * semua babak yang memang dibagi sudah dikunci.
     *
     * @param array<string, int> $persiapan `RingkasanDasbor::persiapan()`
     * @param int                $buktiBaru  bukti bayar baru yang belum diperiksa
     *
     * @return array<string, array{keadaan: string, selesai: bool}>
     */
    public static function pemicu(array $persiapan, int $buktiBaru): array
    {
        $atletLunas = $persiapan['atlet_lunas'] ?? 0;
        $bibLunas   = $persiapan['bib_lunas'] ?? 0;
        $babak      = $persiapan['babak'] ?? 0;
        $dikunci    = $persiapan['babak_dikunci'] ?? 0;
        $dilombakan = $persiapan['nomor_dilombakan'] ?? 0;
        $terbit     = $persiapan['hasil_terbit'] ?? 0;

        return [
            'bukti' => [
                'keadaan' => $buktiBaru > 0 ? $buktiBaru . ' bukti bayar baru belum diperiksa.' : 'Semua bukti bayar sudah diperiksa.',
                'selesai' => $buktiBaru === 0,
            ],
            'bib' => [
                'keadaan' => $atletLunas === 0 ? 'Belum ada atlet Lunas.' : $bibLunas . ' dari ' . $atletLunas . ' atlet Lunas sudah punya BIB.',
                'selesai' => $atletLunas > 0 && $bibLunas >= $atletLunas,
            ],
            'teknik'       => ['keadaan' => '', 'selesai' => false],
            'daftar_ulang' => ['keadaan' => '', 'selesai' => false],
            'seri'         => [
                'keadaan' => $babak === 0 ? 'Belum ada babak di jadwal pertandingan.' : angka($dikunci) . ' dari ' . angka($babak) . ' babak sudah dikunci.',
                'selesai' => $babak > 0 && $dikunci >= $babak,
            ],
            'juri'  => ['keadaan' => '', 'selesai' => false],
            'hasil' => [
                'keadaan' => $dilombakan === 0 ? 'Belum ada nomor lomba aktif.' : $terbit . ' dari ' . $dilombakan . ' nomor lomba sudah terbit.',
                'selesai' => $dilombakan > 0 && $terbit >= $dilombakan,
            ],
            'klasemen' => ['keadaan' => '', 'selesai' => false],
        ];
    }

    /**
     * Aturan selesai satu langkah (murni, K323).
     *
     * - Otomatis: selesai bila pemicunya selesai atau tanggalnya sudah lewat.
     * - Selesai / Belum: menimpa pemicu dan tanggal.
     * - `lewat`: tanggalnya sudah lewat, yaitu hari ini sesudah tanggal itu
     *   (lewat pukul 23.59 hari itu). `terlambat`: keadaan Belum dan sudah
     *   lewat, untuk lencana oranye "Sudah lewat".
     *
     * @param string|null $tanggal `Y-m-d` atau kosong
     * @param string      $hariIni `Y-m-d` menurut zona waktu aplikasi
     *
     * @return array{selesai: bool, otomatis_selesai: bool, lewat: bool, terlambat: bool}
     */
    public static function nilai(string $keadaan, bool $pemicuSelesai, ?string $tanggal, string $hariIni): array
    {
        $hari     = self::hari($tanggal);
        $lewat    = $hari !== null && $hariIni > $hari;
        $otomatis = $pemicuSelesai || $lewat;
        $selesai  = match ($keadaan) {
            self::SELESAI => true,
            self::BELUM   => false,
            default       => $otomatis,
        };

        return [
            'selesai'          => $selesai,
            'otomatis_selesai' => $otomatis,
            'lewat'            => $lewat,
            'terlambat'        => $keadaan === self::BELUM && $lewat,
        ];
    }

    /**
     * Keadaan baru setelah tombol di kartu dasbor (murni).
     *
     * - `selesai` (Tandai selesai): Selesai.
     * - `batal` (Batalkan): kembali ke Otomatis bila Otomatis tidak akan
     *   mencoretnya lagi; bila pemicu atau tanggalnya sudah menyatakan
     *   selesai, menjadi Belum supaya coretannya benar-benar hilang.
     */
    public static function keadaanSetelah(string $aksi, bool $otomatisSelesai): string
    {
        if ($aksi === 'selesai') {
            return self::SELESAI;
        }

        return $otomatisSelesai ? self::BELUM : self::OTOMATIS;
    }

    /**
     * Apakah kartu Tahap berikutnya tampil (murni). Selalu setelah
     * pendaftaran ditutup bila ada langkah; sebelum itu hanya bila admin
     * sudah mengisi langkah sendiri: ada langkah tanpa pemicu (ditambah
     * admin) atau langkah yang keadaannya diatur Selesai/Belum.
     *
     * @param list<array<string, mixed>> $baris baris `langkah_dasbor`
     */
    public static function tampil(bool $ditutup, array $baris): bool
    {
        if ($baris === []) {
            return false;
        }

        if ($ditutup) {
            return true;
        }

        foreach ($baris as $b) {
            if (trim((string) ($b['pemicu'] ?? '')) === '' || ($b['keadaan'] ?? self::OTOMATIS) !== self::OTOMATIS) {
                return true;
            }
        }

        return false;
    }

    /**
     * Baris `langkah_dasbor` menjadi butir kartu dasbor.
     *
     * @param list<array<string, mixed>> $baris     `LangkahDasborModel::semua()`
     * @param array<string, int>         $persiapan `RingkasanDasbor::persiapan()`
     *
     * @return list<array{id: int, kunci: string, judul: string, ikon: string, keterangan: string, keadaan_data: string, tautan: list<array{label: string, alamat: string}>, keadaan: string, selesai: bool, otomatis_selesai: bool, terlambat: bool, tanggal: string|null, jarak: string|null}>
     */
    public function langkah(array $baris, array $persiapan, int $buktiBaru): array
    {
        $pemicu = self::pemicu($persiapan, $buktiBaru);
        $hasil  = [];

        foreach ($baris as $b) {
            $kunci   = (string) ($b['pemicu'] ?? '');
            $kunci   = isset(self::PEMICU[$kunci]) ? $kunci : '';
            $keadaan = isset(self::KEADAAN[(string) ($b['keadaan'] ?? '')]) ? (string) $b['keadaan'] : self::OTOMATIS;
            $hari    = self::hari(isset($b['tanggal']) ? (string) $b['tanggal'] : null);
            $nilai   = self::nilai($keadaan, $kunci !== '' && $pemicu[$kunci]['selesai'], $hari, $this->hariIni);

            $hasil[] = [
                'id'               => (int) ($b['id'] ?? 0),
                'kunci'            => $kunci,
                'judul'            => (string) ($b['judul'] ?? ''),
                'ikon'             => $kunci !== '' ? self::PEMICU[$kunci]['ikon'] : self::IKON_BAWAAN,
                'keterangan'       => trim((string) ($b['keterangan'] ?? '')),
                'keadaan_data'     => $kunci !== '' ? $pemicu[$kunci]['keadaan'] : '',
                'tautan'           => self::tautan(isset($b['tautan']) ? (string) $b['tautan'] : '', $kunci),
                'keadaan'          => $keadaan,
                'selesai'          => $nilai['selesai'],
                'otomatis_selesai' => $nilai['otomatis_selesai'],
                'terlambat'        => $nilai['terlambat'],
                'tanggal'          => $hari === null ? null : tanggal_id($hari),
                'jarak'            => $hari === null || $nilai['selesai'] ? null : $this->jarak($hari),
            ];
        }

        return $hasil;
    }

    /**
     * Tautan butir: kolom `tautan` dengan label pemicunya bila sama, lalu
     * tautan pemicu lainnya selama tautan utamanya belum diubah admin.
     *
     * @return list<array{label: string, alamat: string}>
     */
    private static function tautan(string $tautan, string $kunci): array
    {
        $tautan = trim($tautan);
        $bawaan = $kunci !== '' ? self::PEMICU[$kunci]['tautan'] : [];
        $alamat = array_column($bawaan, 'alamat');

        if ($tautan === '') {
            return [];
        }

        if ($bawaan !== [] && $tautan === $alamat[0]) {
            return $bawaan;
        }

        $posisi = array_search($tautan, $alamat, true);

        return [['label' => $posisi === false ? 'Buka halaman' : $bawaan[$posisi]['label'], 'alamat' => $tautan]];
    }

    /**
     * "Hari ini", "Besok", "5 hari lagi", atau "Sudah lewat".
     */
    private function jarak(string $hari): string
    {
        if ($this->hariIni > $hari) {
            return 'Sudah lewat';
        }

        if ($this->hariIni === $hari) {
            return 'Hari ini';
        }

        $selisih = (int) (new DateTimeImmutable($this->hariIni))->diff(new DateTimeImmutable($hari))->days;

        return $selisih === 1 ? 'Besok' : $selisih . ' hari lagi';
    }

    /**
     * Jam (bila bukan 00.00) dan tempat agenda untuk keterangan isi awal.
     *
     * @param array{waktu: string|null, tempat: string}|null $agenda
     */
    private static function keteranganAgenda(?array $agenda): string
    {
        if ($agenda === null) {
            return '';
        }

        $bagian = [];
        $waktu  = (string) $agenda['waktu'];

        if (self::hari($waktu) !== null && strlen($waktu) >= 16 && ! str_ends_with($waktu, '00:00:00')) {
            $bagian[] = 'Pukul ' . str_replace(':', '.', substr($waktu, 11, 5));
        }

        if ($agenda['tempat'] !== '') {
            $bagian[] = $agenda['tempat'];
        }

        return $bagian === [] ? '' : implode(', ', $bagian) . '.';
    }

    /**
     * Agenda pertama (menurut urutan tampil) yang judulnya cocok dengan pola
     * dan tidak cocok dengan `$kecuali`.
     *
     * @return array{waktu: string|null, tempat: string}|null
     */
    private function cariAgenda(string $pola, ?string $kecuali = null): ?array
    {
        foreach ($this->jadwal() as $j) {
            $judul = (string) ($j['judul'] ?? '');

            if (preg_match($pola, $judul) === 1 && ($kecuali === null || preg_match($kecuali, $judul) !== 1)) {
                $waktu = trim((string) ($j['waktu'] ?? ''));

                return ['waktu' => $waktu === '' ? null : $waktu, 'tempat' => trim((string) ($j['tempat'] ?? ''))];
            }
        }

        return null;
    }

    /**
     * Rentang tanggal lomba dari Pengaturan > Acara, atau agenda pelaksanaan lomba.
     *
     * @return array{0: string, 1: string}|null
     */
    private function tanggalLomba(): ?array
    {
        $mulai   = trim((string) setting('Acara.tanggal_mulai'));
        $selesai = trim((string) setting('Acara.tanggal_selesai'));

        if (self::hari($mulai) !== null) {
            return [$mulai, self::hari($selesai) !== null ? $selesai : $mulai];
        }

        $agenda = $this->cariAgenda(self::POLA_LOMBA);

        return $agenda === null || $agenda['waktu'] === null ? null : [$agenda['waktu'], $agenda['waktu']];
    }

    /**
     * Bagian tanggal `Y-m-d` dari isian, atau null bila tidak sah.
     */
    public static function hari(?string $waktu): ?string
    {
        $hari = substr(trim((string) $waktu), 0, 10);
        $t    = DateTimeImmutable::createFromFormat('!Y-m-d', $hari);

        return $t !== false && $t->format('Y-m-d') === $hari ? $hari : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function jadwal(): array
    {
        if ($this->jadwal === null) {
            try {
                $this->jadwal = model(JadwalModel::class)->daftar();
            } catch (Throwable) {
                $this->jadwal = [];
            }
        }

        return $this->jadwal;
    }
}
