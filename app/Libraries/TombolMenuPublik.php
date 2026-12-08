<?php

namespace App\Libraries;

/**
 * Satu sumber aturan tombol dan menu publik (F16-02, K319).
 *
 * Murni: tidak membaca pengaturan, basis data, atau alamat. Masukannya
 * keadaan situs (`keadaanDari()`), halaman yang hidup (`$hidup`), dan pilihan
 * admin di Pengaturan > Halaman depan, bagian Tombol dan menu (`$pilihan`).
 * `MenuPublik::aturan()` mengumpulkan masukan itu dari pengaturan.
 *
 * Keadaan:
 * - `buka`: sebelum dan selama pendaftaran dibuka (termasuk belum dibuka dan
 *   pengaturan belum lengkap);
 * - `masa_lomba`: pendaftaran ditutup dan halaman Jadwal menyala;
 * - `ditutup`: pendaftaran ditutup dan halaman Jadwal mati;
 * - `arsip`: mode arsip menyala (F15-03).
 *
 * Bawaan (pilihan Otomatis, K319 butir 2):
 * - buka: kepala Cek Pendaftaran + Daftar; hero Daftar sekarang (atau
 *   Pendaftaran nonaktif dengan keterangan) + Lihat hasil lomba (sakelar hasil
 *   di atas), Lihat jadwal lomba (Jadwal menyala), atau Cek Pendaftaran (F15-40);
 * - masa lomba: kepala Cek Jadwal; hero Cek Jadwal (kuas) + Lihat hasil lomba
 *   atau Lihat jadwal lomba; Cek Pendaftaran dan Bantuan di Lainnya; butir Cek
 *   menu bawah menjadi Cek Jadwal;
 * - ditutup: kepala Cek Pendaftaran; hero Cek Pendaftaran + Lihat hasil lomba
 *   atau Lihat tahap berikutnya (K199);
 * - arsip: kepala Cek Pendaftaran; hero Hasil lomba, Klasemen sekolah, Galeri
 *   foto, Ringkasan seri (pilihan hero admin tidak berlaku).
 *
 * Pilihan admin menimpa bawaan. Tombol yang halamannya mati tidak tampil.
 * Tombol Daftar di kepala tetap tampil selama pendaftaran dibuka. Butir menu
 * yang sama dengan tombol kepala disembunyikan selama tempatnya Otomatis.
 * Menu utama paling banyak `BATAS_UTAMA` butir termasuk Beranda; selebihnya
 * pindah ke Lainnya.
 *
 * ikon-sprite: calendar-search calendar-days trophy award images arrow-down arrow-right search
 */
final class TombolMenuPublik
{
    public const BUKA       = 'buka';
    public const MASA_LOMBA = 'masa_lomba';
    public const DITUTUP    = 'ditutup';
    public const ARSIP      = 'arsip';

    /**
     * Nama keadaan untuk ringkasan "Yang tampil sekarang" di Pengaturan.
     */
    public const KEADAAN = [
        self::BUKA       => 'Sebelum atau selama pendaftaran dibuka',
        self::MASA_LOMBA => 'Masa lomba: pendaftaran ditutup dan halaman Jadwal menyala',
        self::DITUTUP    => 'Pendaftaran ditutup dan halaman Jadwal mati',
        self::ARSIP      => 'Mode arsip',
    ];

    public const OTOMATIS = 'otomatis';
    public const TANPA    = 'tanpa';

    /**
     * Pilihan tombol kepala dan hero: kode => nama pilihan, label kepala,
     * label hero, alamat (relatif terhadap `site_url()`, atau `#…` di halaman
     * depan), ikon, kunci `data-tombol` hero, dan keterangan saat halamannya mati.
     *
     * @var array<string, array{pilihan: string, kepala: string, hero: string, alamat: string, ikon: string, kunci: string, mati: string}>
     */
    public const TOMBOL = [
        'daftar'          => ['pilihan' => 'Daftar', 'kepala' => 'Daftar', 'hero' => 'Daftar sekarang', 'alamat' => 'pendaftaran', 'ikon' => 'arrow-right', 'kunci' => 'pendaftaran', 'mati' => 'hanya tampil selama pendaftaran dibuka'],
        'cek_pendaftaran' => ['pilihan' => 'Cek Pendaftaran', 'kepala' => 'Cek Pendaftaran', 'hero' => 'Cek Pendaftaran', 'alamat' => 'cek-pendaftaran', 'ikon' => 'search', 'kunci' => 'cek', 'mati' => ''],
        'cek_jadwal'      => ['pilihan' => 'Cek Jadwal', 'kepala' => 'Cek Jadwal', 'hero' => 'Cek Jadwal', 'alamat' => 'cek-jadwal', 'ikon' => 'calendar-search', 'kunci' => 'cek-jadwal', 'mati' => 'halaman Jadwal mati'],
        'jadwal'          => ['pilihan' => 'Jadwal', 'kepala' => 'Jadwal', 'hero' => 'Lihat jadwal lomba', 'alamat' => 'jadwal', 'ikon' => 'calendar-days', 'kunci' => 'jadwal', 'mati' => 'halaman Jadwal mati'],
        'hasil'           => ['pilihan' => 'Hasil', 'kepala' => 'Hasil', 'hero' => 'Lihat hasil lomba', 'alamat' => 'hasil', 'ikon' => 'trophy', 'kunci' => 'hasil', 'mati' => 'belum ada hasil yang diterbitkan'],
        'klasemen'        => ['pilihan' => 'Klasemen', 'kepala' => 'Klasemen', 'hero' => 'Klasemen sekolah', 'alamat' => 'hasil/klasemen', 'ikon' => 'award', 'kunci' => 'klasemen', 'mati' => 'belum ada hasil yang diterbitkan'],
        'galeri'          => ['pilihan' => 'Galeri', 'kepala' => 'Galeri', 'hero' => 'Galeri foto', 'alamat' => 'galeri', 'ikon' => 'images', 'kunci' => 'galeri', 'mati' => 'halaman Galeri mati'],
        'tahap'           => ['pilihan' => 'Tahap berikutnya', 'kepala' => 'Tahap berikutnya', 'hero' => 'Lihat tahap berikutnya', 'alamat' => '#tahap-berikutnya', 'ikon' => 'arrow-down', 'kunci' => 'tahap', 'mati' => 'hanya tampil setelah pendaftaran ditutup, selama masih ada tahap berikutnya'],
    ];

    /**
     * Butir menu yang tempatnya bisa diatur: kunci => label, `tombol` (bukan
     * tautan; tidak bisa di menu utama), dan keterangan saat halamannya mati.
     *
     * @var array<string, array{label: string, tombol: bool, mati: string}>
     */
    public const MENU = [
        'jadwal'          => ['label' => 'Jadwal', 'tombol' => false, 'mati' => 'halaman Jadwal mati'],
        'hasil'           => ['label' => 'Hasil', 'tombol' => false, 'mati' => 'belum ada hasil yang diterbitkan'],
        'peserta'         => ['label' => 'Peserta', 'tombol' => false, 'mati' => 'halaman Peserta mati'],
        'bantuan'         => ['label' => 'Bantuan', 'tombol' => false, 'mati' => ''],
        'cek_pendaftaran' => ['label' => 'Cek Pendaftaran', 'tombol' => false, 'mati' => ''],
        'cek_jadwal'      => ['label' => 'Cek Jadwal', 'tombol' => false, 'mati' => 'halaman Jadwal mati'],
        'unduhan'         => ['label' => 'Unduhan', 'tombol' => false, 'mati' => ''],
        'galeri'          => ['label' => 'Galeri', 'tombol' => false, 'mati' => 'halaman Galeri mati'],
        'ringkasan'       => ['label' => 'Ringkasan', 'tombol' => false, 'mati' => 'halaman Ringkasan mati (Laporan akhir)'],
        'tanya'           => ['label' => 'Tanya panitia', 'tombol' => false, 'mati' => 'nomor WA tanya admin belum diisi'],
        'bagikan'         => ['label' => 'Bagikan', 'tombol' => true, 'mati' => ''],
        'notifikasi'      => ['label' => 'Aktifkan notifikasi', 'tombol' => true, 'mati' => 'notifikasi belum dinyalakan di server'],
        'aplikasi'        => ['label' => 'Pasang aplikasi', 'tombol' => true, 'mati' => ''],
    ];

    public const UTAMA    = 'utama';
    public const LAINNYA  = 'lainnya';
    public const SEMBUNYI = 'sembunyi';

    /**
     * Pilihan tempat butir menu.
     */
    public const TEMPAT = [
        self::OTOMATIS => 'Otomatis',
        self::UTAMA    => 'Menu utama',
        self::LAINNYA  => 'Lainnya',
        self::SEMBUNYI => 'Sembunyi',
    ];

    /**
     * Butir menu utama paling banyak, termasuk Beranda.
     */
    public const BATAS_UTAMA = 5;

    /**
     * Label pengganti paling panjang.
     */
    public const BATAS_LABEL = 40;

    /**
     * Urutan butir di menu utama dan di Lainnya.
     */
    private const URUTAN_UTAMA   = ['jadwal', 'hasil', 'peserta', 'bantuan', 'cek_pendaftaran', 'cek_jadwal', 'unduhan', 'galeri', 'ringkasan', 'tanya'];
    private const URUTAN_LAINNYA = ['cek_pendaftaran', 'cek_jadwal', 'jadwal', 'hasil', 'peserta', 'unduhan', 'galeri', 'ringkasan', 'bantuan', 'tanya', 'bagikan', 'notifikasi', 'aplikasi'];

    /**
     * @var array<string, string>|null tempat akhir tiap butir menu (dihitung sekali)
     */
    private ?array $tempat = null;

    /**
     * @param string               $keadaan salah satu `BUKA`, `MASA_LOMBA`, `DITUTUP`, `ARSIP`
     * @param array<string, mixed> $hidup   kode tombol dan kunci menu => halaman hidup (bool);
     *                                      juga `hasil_di_atas` (bool), `ringkasan` (bool),
     *                                      `disiapkan` (bool, pengaturan belum lengkap), dan
     *                                      `keterangan_pendaftaran` (string|null). Kunci yang
     *                                      tidak ada berarti mati.
     * @param array<string, mixed> $pilihan `tombol_kepala`, `tombol_hero`, `tombol_hero_kedua`
     *                                      (kode `TOMBOL`, `OTOMATIS`, atau `TANPA`), `label_kepala`,
     *                                      `label_hero`, `label_hero_kedua` (string, kosong = bawaan),
     *                                      dan `menu` (kunci `MENU` => kunci `TEMPAT`)
     */
    public function __construct(
        private readonly string $keadaan,
        private readonly array $hidup,
        private readonly array $pilihan = [],
    ) {
    }

    /**
     * Keadaan situs dari mode arsip, pendaftaran ditutup, dan sakelar Jadwal.
     */
    public static function keadaanDari(bool $arsip, bool $ditutup, bool $jadwalHidup): string
    {
        return match (true) {
            $arsip                  => self::ARSIP,
            $ditutup && $jadwalHidup => self::MASA_LOMBA,
            $ditutup                => self::DITUTUP,
            default                 => self::BUKA,
        };
    }

    /**
     * Pilihan tombol yang sah dibaca dari isian; selain itu Otomatis.
     */
    public static function rapikanTombol(mixed $kode): string
    {
        $kode = is_string($kode) ? $kode : '';

        return isset(self::TOMBOL[$kode]) || $kode === self::TANPA ? $kode : self::OTOMATIS;
    }

    /**
     * Tempat butir menu yang sah; menu utama untuk butir berupa tombol menjadi Lainnya.
     */
    public static function rapikanTempat(string $kunci, mixed $tempat): string
    {
        $tempat = is_string($tempat) && isset(self::TEMPAT[$tempat]) ? $tempat : self::OTOMATIS;

        return $tempat === self::UTAMA && (self::MENU[$kunci]['tombol'] ?? false) ? self::LAINNYA : $tempat;
    }

    public function keadaan(): string
    {
        return $this->keadaan;
    }

    /**
     * Halaman tujuan tombol atau butir menu hidup.
     */
    public function hidup(string $kode): bool
    {
        return (bool) ($this->hidup[$kode] ?? false);
    }

    /**
     * Tombol kanan kepala, urut dari kiri. Daftar (oranye) selalu paling
     * kanan selama pendaftaran dibuka.
     *
     * @return list<array{kode: string, label: string, alamat: string, ikon: string, varian: string}>
     */
    public function tombolKepala(): array
    {
        $pilihan = self::rapikanTombol($this->pilihan['tombol_kepala'] ?? null);
        $label   = '';

        if ($pilihan === self::OTOMATIS) {
            $kode = $this->keadaan === self::MASA_LOMBA ? 'cek_jadwal' : 'cek_pendaftaran';
        } else {
            $kode  = $pilihan;
            $label = $this->labelPengganti('label_kepala');
        }

        $tombol = [];

        if ($kode !== self::TANPA && $this->hidup($kode)) {
            $tombol[] = $this->tombolKepalaDari($kode, $label);
        }

        if ($kode !== 'daftar' && $this->hidup('daftar')) {
            $tombol[] = $this->tombolKepalaDari('daftar', '');
        }

        return $tombol;
    }

    /**
     * Tombol pembuka halaman depan (hero). Butir `utama` bergaya kuas. Tombol
     * tanpa alamat tampil nonaktif dengan `keterangan`.
     *
     * @return list<array{kunci: string, label: string, alamat: string|null, utama: bool, keterangan?: string|null}>
     */
    public function tombolHero(): array
    {
        if ($this->keadaan === self::ARSIP) {
            return $this->tombolHeroArsip();
        }

        $pilihanUtama = self::rapikanTombol($this->pilihan['tombol_hero'] ?? null);
        $pilihanKedua = self::rapikanTombol($this->pilihan['tombol_hero_kedua'] ?? null);

        $utama = $pilihanUtama === self::OTOMATIS
            ? $this->heroUtamaOtomatis()
            : $this->tombolHeroDari($pilihanUtama, true, $this->labelPengganti('label_hero'));

        $kedua = $pilihanKedua === self::OTOMATIS
            ? $this->heroKeduaOtomatis()
            : $this->tombolHeroDari($pilihanKedua, false, $this->labelPengganti('label_hero_kedua'));

        // Tombol yang sama tidak ditulis dua kali.
        if ($utama !== null && $kedua !== null && $utama['kunci'] === $kedua['kunci']) {
            $kedua = null;
        }

        return array_values(array_filter([$utama, $kedua]));
    }

    /**
     * Tempat akhir tiap butir menu (`UTAMA`, `LAINNYA`, `SEMBUNYI`), setelah
     * halaman mati, tombol kepala, dan batas menu utama diperhitungkan.
     *
     * @return array<string, string>
     */
    public function tempat(): array
    {
        if ($this->tempat !== null) {
            return $this->tempat;
        }

        $kepala = array_column($this->tombolKepala(), 'kode');
        $tempat = [];

        foreach (array_keys(self::MENU) as $kunci) {
            $pilihan = self::rapikanTempat($kunci, $this->pilihan['menu'][$kunci] ?? null);

            if (! $this->hidup($kunci)) {
                $tempat[$kunci] = self::SEMBUNYI;
            } elseif ($pilihan !== self::OTOMATIS) {
                $tempat[$kunci] = $pilihan;
            } elseif (in_array($kunci, $kepala, true)) {
                // Sudah menjadi tombol kepala (juga di laci ponsel).
                $tempat[$kunci] = self::SEMBUNYI;
            } else {
                $tempat[$kunci] = $this->tempatOtomatis($kunci);
            }
        }

        // Menu utama paling banyak BATAS_UTAMA butir termasuk Beranda; selebihnya ke Lainnya.
        $muat = self::BATAS_UTAMA - 1;

        foreach (self::URUTAN_UTAMA as $kunci) {
            if ($tempat[$kunci] !== self::UTAMA) {
                continue;
            }

            if ($muat > 0) {
                $muat--;
            } else {
                $tempat[$kunci] = self::LAINNYA;
            }
        }

        return $this->tempat = $tempat;
    }

    /**
     * Butir menu utama sesudah Beranda, urut dari kiri.
     *
     * @return list<string>
     */
    public function menuUtama(): array
    {
        return array_values(array_filter(self::URUTAN_UTAMA, fn (string $k): bool => $this->tempat()[$k] === self::UTAMA));
    }

    /**
     * Butir menu Lainnya, urut dari atas (tautan lalu tombol).
     *
     * @return list<string>
     */
    public function menuLainnya(): array
    {
        return array_values(array_filter(self::URUTAN_LAINNYA, fn (string $k): bool => $this->tempat()[$k] === self::LAINNYA));
    }

    /**
     * Tujuan butir Cek di menu bawah ponsel: `cek_jadwal` atau `cek_pendaftaran`.
     * Mengikuti tombol Cek di kepala; tanpa tombol Cek, menurut keadaan.
     */
    public function cekBawah(): string
    {
        $kepala = array_column($this->tombolKepala(), 'kode');

        if (in_array('cek_jadwal', $kepala, true)) {
            return 'cek_jadwal';
        }

        if (in_array('cek_pendaftaran', $kepala, true)) {
            return 'cek_pendaftaran';
        }

        return $this->keadaan === self::MASA_LOMBA && $this->hidup('cek_jadwal') ? 'cek_jadwal' : 'cek_pendaftaran';
    }

    // ---------- Bawaan ----------

    private function tempatOtomatis(string $kunci): string
    {
        return match ($kunci) {
            'jadwal', 'hasil', 'peserta' => self::UTAMA,
            'bantuan'                    => $this->keadaan === self::MASA_LOMBA ? self::LAINNYA : self::UTAMA,
            default                      => self::LAINNYA,
        };
    }

    /**
     * @return array{kunci: string, label: string, alamat: string|null, utama: bool, keterangan?: string|null}
     */
    private function heroUtamaOtomatis(): array
    {
        return match ($this->keadaan) {
            self::MASA_LOMBA => $this->tombolHeroDari('cek_jadwal', true, '') ?? $this->tombolHeroTetap('cek_pendaftaran', true),
            self::DITUTUP    => $this->tombolHeroTetap('cek_pendaftaran', true),
            // Daftar hanya bisa dipakai saat terbuka; selain itu nonaktif dengan keterangan keadaannya (rancangan 6.1).
            default => $this->hidup('daftar')
                ? ['kunci' => 'pendaftaran', 'label' => self::TOMBOL['daftar']['hero'], 'alamat' => self::TOMBOL['daftar']['alamat'], 'utama' => true, 'keterangan' => null]
                : ['kunci' => 'pendaftaran', 'label' => 'Pendaftaran', 'alamat' => null, 'utama' => true, 'keterangan' => $this->hidup['keterangan_pendaftaran'] ?? null],
        };
    }

    /**
     * @return array{kunci: string, label: string, alamat: string|null, utama: bool}|null
     */
    private function heroKeduaOtomatis(): ?array
    {
        if ($this->hidup('hasil_di_atas')) {
            return $this->tombolHeroTetap('hasil', false);
        }

        if ($this->hidup('jadwal')) {
            return $this->tombolHeroTetap('jadwal', false);
        }

        return match ($this->keadaan) {
            self::DITUTUP => $this->tombolHeroDari('tahap', false, ''),
            // Cek hanya bisa dipakai bila pengaturan lengkap (rancangan 6.1).
            self::BUKA => ['kunci' => 'cek', 'label' => self::TOMBOL['cek_pendaftaran']['hero'], 'alamat' => $this->hidup('disiapkan') ? null : self::TOMBOL['cek_pendaftaran']['alamat'], 'utama' => false],
            default    => null,
        };
    }

    /**
     * Mode arsip (F15-03): Hasil lomba (utama), Klasemen sekolah, Galeri foto
     * bila halamannya dinyalakan, Ringkasan seri bila sakelarnya menyala.
     *
     * @return list<array{kunci: string, label: string, alamat: string, utama: bool}>
     */
    private function tombolHeroArsip(): array
    {
        $tombol = [
            ['kunci' => 'hasil', 'label' => 'Hasil lomba', 'alamat' => 'hasil', 'utama' => true],
            ['kunci' => 'klasemen', 'label' => 'Klasemen sekolah', 'alamat' => 'hasil/klasemen', 'utama' => false],
        ];

        if ($this->hidup('galeri')) {
            $tombol[] = ['kunci' => 'galeri', 'label' => 'Galeri foto', 'alamat' => 'galeri', 'utama' => false];
        }

        if ($this->hidup('ringkasan')) {
            $tombol[] = ['kunci' => 'ringkasan', 'label' => 'Ringkasan seri', 'alamat' => 'ringkasan', 'utama' => false];
        }

        return $tombol;
    }

    // ---------- Pembentuk ----------

    /**
     * @return array{kode: string, label: string, alamat: string, ikon: string, varian: string}
     */
    private function tombolKepalaDari(string $kode, string $label): array
    {
        $data = self::TOMBOL[$kode];

        return [
            'kode'   => $kode,
            'label'  => $label !== '' ? $label : $data['kepala'],
            'alamat' => $data['alamat'],
            'ikon'   => $data['ikon'],
            'varian' => $kode === 'daftar' ? 'oranye' : 'kedua',
        ];
    }

    /**
     * Tombol hero pilihan; `null` bila tanpa tombol atau halamannya mati.
     *
     * @return array{kunci: string, label: string, alamat: string, utama: bool}|null
     */
    private function tombolHeroDari(string $kode, bool $utama, string $label): ?array
    {
        if ($kode === self::TANPA || ! isset(self::TOMBOL[$kode]) || ! $this->hidup($kode)) {
            return null;
        }

        $tombol = $this->tombolHeroTetap($kode, $utama);

        if ($label !== '') {
            $tombol['label'] = $label;
        }

        return $tombol;
    }

    /**
     * Tombol hero tanpa memeriksa halaman hidup (dipakai bawaan yang sudah memeriksanya).
     *
     * @return array{kunci: string, label: string, alamat: string, utama: bool}
     */
    private function tombolHeroTetap(string $kode, bool $utama): array
    {
        $data = self::TOMBOL[$kode];

        return ['kunci' => $data['kunci'], 'label' => $data['hero'], 'alamat' => $data['alamat'], 'utama' => $utama];
    }

    private function labelPengganti(string $kunci): string
    {
        $label = trim((string) ($this->pilihan[$kunci] ?? ''));

        return mb_substr($label, 0, self::BATAS_LABEL);
    }
}
