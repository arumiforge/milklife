<?php

namespace App\Libraries;

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Notifikasi\KunciVapid;
use Throwable;

/**
 * Menu halaman publik bertampilan baru (`tata_letak/publik_tw.php`, Tahap 9, K140).
 *
 * Satu-satunya tempat menu publik ditulis. Butir yang halamannya belum dibuka
 * admin tidak tampil (sakelar halaman yang sama, rencana Tahap 9).
 *
 * Tombol dan tempat butir menu diatur `TombolMenuPublik` (F16-02, K319):
 * bawaan menurut keadaan (buka, masa lomba, ditutup, arsip), bisa ditimpa
 * admin di Pengaturan > Halaman depan, bagian Tombol dan menu. `aturan()`
 * mengumpulkan masukannya; tata letak memanggilnya sekali lalu meneruskannya
 * ke metode di bawah.
 *
 * Susunan navigasi F10-07 (K154), kepala logo tengah F15-30 (K310):
 * - `utama()`: menu kiri kepala layar `lg`: Beranda lalu butir bertempat
 *   Menu utama (bawaan Jadwal, Hasil, Peserta, Bantuan; masa lomba tanpa
 *   Bantuan), paling banyak `TombolMenuPublik::BATAS_UTAMA` butir;
 * - `butir()`: menu utama di laci ponsel, yaitu `utama()` tanpa Bantuan
 *   (Bantuan di daftar bawah laci);
 * - `tombol()`: tombol di kanan kepala (bawaan Cek Pendaftaran, Daftar saat
 *   buka, Cek Jadwal pada masa lomba); setelah pendaftaran ditutup,
 *   `ditutup()` membuat laci ponsel menulis lencana "Pendaftaran ditutup"
 *   (bukan tautan) di tempat Daftar (F12-04; di kepala tidak lagi, K310 butir 4);
 * - `lainnya()`: tautan di menu Lainnya kepala layar `lg` (bawaan Unduhan,
 *   Galeri, Ringkasan, Tanya panitia; masa lomba ditambah Cek Pendaftaran dan
 *   Bantuan); `tombolLainnya()`: Bagikan, notifikasi, dan Pasang aplikasi
 *   yang tidak disembunyikan admin;
 * - `bilahAtas()`: daftar bawah laci ponsel, yaitu `lainnya()` ditambah
 *   Bantuan bila di menu utama, lalu Masuk panitia;
 * - `mediaSosial()`: ikon media sosial dari Pengaturan > Kontak (kaki dan laci);
 * - `bawah()`: butir menu bawah ponsel, Bagikan paling kanan (K230); butir
 *   Cek menjadi Cek Jadwal pada masa lomba (K319).
 *
 * ikon-sprite: house calendar-days trophy users download images circle-help message-circle pencil-line search lock share-2
 * ikon-sprite: chart-pie chevron-down bell smartphone calendar-search
 */
final class MenuPublik
{
    /**
     * Butir centang Menu Lainnya lama (F10-07): `HalamanDepan.bilah_atas_<kunci>`.
     * Hanya dibaca sebagai pilihan awal sampai bagian Tombol dan menu disimpan
     * (centang mati = Sembunyi, K319), lalu kuncinya dihapus.
     */
    public const BILAH_ATAS_LAMA = ['unduhan', 'galeri', 'bantuan', 'tanya'];

    /**
     * Aturan tombol dan menu untuk keadaan dan pengaturan saat ini.
     */
    public static function aturan(?IsiHalamanDepan $isi = null): TombolMenuPublik
    {
        try {
            $isi ??= new IsiHalamanDepan();
            $bukaTutup = $isi->bukaTutup();
        } catch (Throwable) {
            $bukaTutup = null;
        }

        $arsip   = $bukaTutup?->arsip() ?? false;
        $ditutup = $bukaTutup?->keadaan() === BukaTutupPendaftaran::DITUTUP;
        $jadwal  = self::sakelar('HalamanDepan.tampil_jadwal');
        $diHasil = url_is('hasil') || url_is('hasil/*');

        try {
            $adaHasil = (new HasilLomba())->adaTerbit();
        } catch (Throwable) {
            $adaHasil = false;
        }

        try {
            $wa = $isi?->waTanya();
        } catch (Throwable) {
            $wa = null;
        }

        try {
            $tahap = $ditutup && ! $arsip && $isi !== null && TahapBerikutnya::masihBerjalan($isi->tahapBerikutnya());
        } catch (Throwable) {
            $tahap = false;
        }

        try {
            $vapid = KunciVapid::publik() !== null;
        } catch (Throwable) {
            $vapid = false;
        }

        $galeri = self::sakelar('Galeri.tampil');

        $hidup = [
            // Tombol
            'daftar'          => $bukaTutup?->terbuka() ?? false,
            'cek_pendaftaran' => true,
            'cek_jadwal'      => $jadwal,
            'jadwal'          => $jadwal,
            'hasil'           => $adaHasil || $diHasil,
            'klasemen'        => $adaHasil,
            'galeri'          => $galeri,
            'tahap'           => $tahap,
            // Butir menu lain
            'peserta'    => self::sakelar('HalamanDepan.tampil_peserta'),
            'bantuan'    => true,
            'unduhan'    => true,
            'ringkasan'  => self::sakelar('Ringkasan.tampil'),
            'tanya'      => $wa !== null,
            'bagikan'    => true,
            'notifikasi' => $vapid,
            'aplikasi'   => true,
            // Keterangan hero
            'hasil_di_atas'          => self::sakelar('HalamanDepan.hasil_di_atas'),
            'disiapkan'              => $bukaTutup === null || $bukaTutup->keadaan() === BukaTutupPendaftaran::DISIAPKAN,
            'keterangan_pendaftaran' => $bukaTutup === null ? 'Segera' : IsiHalamanDepan::keteranganPendaftaran($bukaTutup),
        ];

        return new TombolMenuPublik(TombolMenuPublik::keadaanDari($arsip, $ditutup, $jadwal), $hidup, self::pilihan());
    }

    /**
     * Pilihan admin di bagian Tombol dan menu (F16-02). Butir menu yang belum
     * pernah disimpan memakai centang Menu Lainnya lama: centang mati = Sembunyi.
     *
     * @return array{tombol_kepala: string, tombol_hero: string, tombol_hero_kedua: string, label_kepala: string, label_hero: string, label_hero_kedua: string, menu: array<string, string>}
     */
    public static function pilihan(): array
    {
        $baca = static function (string $kunci): mixed {
            try {
                return setting('HalamanDepan.' . $kunci);
            } catch (Throwable) {
                return null;
            }
        };

        $pilihan = [
            'tombol_kepala'     => TombolMenuPublik::rapikanTombol($baca('tombol_kepala')),
            'tombol_hero'       => TombolMenuPublik::rapikanTombol($baca('tombol_hero')),
            'tombol_hero_kedua' => TombolMenuPublik::rapikanTombol($baca('tombol_hero_kedua')),
            'label_kepala'      => trim((string) $baca('label_tombol_kepala')),
            'label_hero'        => trim((string) $baca('label_tombol_hero')),
            'label_hero_kedua'  => trim((string) $baca('label_tombol_hero_kedua')),
            'menu'              => [],
        ];

        foreach (array_keys(TombolMenuPublik::MENU) as $kunci) {
            $nilai = $baca('menu_' . $kunci);

            if (($nilai === null || $nilai === '') && in_array($kunci, self::BILAH_ATAS_LAMA, true)) {
                $lama  = $baca('bilah_atas_' . $kunci);
                $nilai = $lama !== null && ! (bool) $lama ? TombolMenuPublik::SEMBUNYI : TombolMenuPublik::OTOMATIS;
            }

            $pilihan['menu'][$kunci] = TombolMenuPublik::rapikanTempat($kunci, $nilai);
        }

        return $pilihan;
    }

    /**
     * Menu utama laci ponsel: `utama()` tanpa Bantuan (Bantuan di `bilahAtas()`).
     *
     * @return list<array{kunci: string, label: string, alamat: string, aktif: bool, ikon: string, luar: bool}>
     */
    public static function butir(?TombolMenuPublik $aturan = null): array
    {
        return array_values(array_filter(
            self::utama($aturan),
            static fn (array $b): bool => $b['kunci'] !== 'bantuan',
        ));
    }

    /**
     * Menu kiri kepala layar `lg` (K310): Beranda lalu butir bertempat Menu
     * utama. Butir yang halamannya mati tidak tampil.
     *
     * @return list<array{kunci: string, label: string, alamat: string, aktif: bool, ikon: string, luar: bool}>
     */
    public static function utama(?TombolMenuPublik $aturan = null): array
    {
        $aturan ??= self::aturan();

        return array_values(array_filter([self::beranda(), ...array_map(self::tautan(...), $aturan->menuUtama())]));
    }

    /**
     * Tautan di menu Lainnya kepala layar `lg`. Bagikan, notifikasi, dan
     * Pasang aplikasi ditulis tata letak (`tombolLainnya()`).
     *
     * @return list<array{kunci: string, label: string, alamat: string, aktif: bool, ikon: string, luar: bool}>
     */
    public static function lainnya(?TombolMenuPublik $aturan = null): array
    {
        $aturan ??= self::aturan();

        return array_values(array_filter(array_map(self::tautan(...), $aturan->menuLainnya())));
    }

    /**
     * Butir berupa tombol (`bagikan`, `notifikasi`, `aplikasi`) yang tidak
     * disembunyikan admin. Notifikasi dan Pasang aplikasi tetap tersembunyi
     * sampai `aset/js/aplikasi.js` memastikan peramban mendukungnya.
     *
     * @return list<string>
     */
    public static function tombolLainnya(?TombolMenuPublik $aturan = null): array
    {
        $aturan ??= self::aturan();

        return array_values(array_filter(
            ['bagikan', 'notifikasi', 'aplikasi'],
            static fn (string $k): bool => $aturan->tempat()[$k] !== TombolMenuPublik::SEMBUNYI,
        ));
    }

    /**
     * Tombol di kanan kepala dan di laci ponsel (`TombolMenuPublik::tombolKepala()`).
     *
     * @return list<array{kode: string, label: string, alamat: string, varian: string, ikon: string}>
     */
    public static function tombol(?TombolMenuPublik $aturan = null): array
    {
        $aturan ??= self::aturan();

        return array_map(static fn (array $t): array => [
            'kode'   => $t['kode'],
            'label'  => $t['label'],
            'alamat' => str_starts_with($t['alamat'], '#') ? site_url('/') . $t['alamat'] : site_url($t['alamat']),
            'varian' => $t['varian'],
            'ikon'   => $t['ikon'],
        ], $aturan->tombolKepala());
    }

    /**
     * Daftar bawah laci ponsel: tautan Lainnya ditambah Bantuan bila di menu
     * utama, lalu Masuk panitia yang selalu ada di akhir (F10-08). Kepala
     * layar lebar memakai `lainnya()` dan kaki menulis Masuk panitia.
     * `luar` = tautan ke situs lain (WA), dibuka di tab baru.
     *
     * @return list<array{kunci: string, label: string, alamat: string, aktif: bool, ikon: string, luar: bool}>
     */
    public static function bilahAtas(?TombolMenuPublik $aturan = null): array
    {
        $aturan ??= self::aturan();
        $tempat = $aturan->tempat();
        $butir  = [];

        foreach (['cek_pendaftaran', 'cek_jadwal', 'jadwal', 'hasil', 'peserta', 'unduhan', 'galeri', 'ringkasan', 'bantuan', 'tanya'] as $kunci) {
            if ($tempat[$kunci] === TombolMenuPublik::LAINNYA || ($kunci === 'bantuan' && $tempat[$kunci] === TombolMenuPublik::UTAMA)) {
                $butir[] = self::tautan($kunci);
            }
        }

        // Masuk panitia selalu ada, paling akhir (F10-08); di layar lebar di kaki halaman (K300 butir 4).
        $butir[] = ['kunci' => 'masuk', 'label' => 'Masuk panitia', 'alamat' => site_url('admin/masuk'), 'aktif' => false, 'ikon' => 'lock', 'luar' => false];

        return array_values(array_filter($butir));
    }

    /**
     * Media sosial dari Pengaturan > Kontak dengan nama ikon Lucide.
     *
     * @return list<array{label: string, alamat: string, ikon: string}>
     */
    public static function mediaSosial(): array
    {
        try {
            $daftar = (new IsiHalamanDepan())->mediaSosial();
        } catch (Throwable) {
            return [];
        }

        return array_map(static fn (array $baris): array => [
            'label'  => $baris['label'] !== '' ? $baris['label'] : $baris['alamat_ringkas'],
            'alamat' => $baris['alamat'],
            // Nama Bootstrap Icons dari `TautanModel` ke Lucide (sama dengan `beranda/_kontak.php`).
            'ikon' => match ($baris['ikon']) {
                'instagram', 'facebook', 'youtube' => $baris['ikon'],
                'twitter-x' => 'twitter',
                'tiktok'    => 'music',
                'whatsapp'  => 'message-circle',
                'telegram'  => 'send',
                default     => 'globe',
            },
        ], $daftar);
    }

    /**
     * Butir menu bawah ponsel (K230, F13-10): Beranda, Cek, tombol tengah,
     * Jadwal, Bagikan. Butir Cek menuju Cek Pendaftaran, atau Cek Jadwal
     * pada masa lomba atau bila admin memilih Cek Jadwal di kepala (K319,
     * `TombolMenuPublik::cekBawah()`). Tombol tengah (`utama`) tampil lebih
     * besar dan menonjol: Daftar, lalu Hasil setelah pendaftaran ditutup. Bila
     * Jadwal dimatikan, butir keempat diganti Unduhan. Butir terakhir
     * (`bagikan`) berupa tombol yang membuka panel Bagikan
     * (`tata_letak/_bagikan_publik`), bukan tautan. Menggantikan susunan K175.
     *
     * @return list<array{label: string, alamat: string, aktif: bool, ikon: string, utama: bool, bagikan: bool}>
     */
    public static function bawah(?TombolMenuPublik $aturan = null): array
    {
        $aturan ??= self::aturan();

        $tengah = self::ditutup()
            ? ['label' => 'Hasil', 'alamat' => site_url('hasil'), 'aktif' => url_is('hasil') || url_is('hasil/*'), 'ikon' => 'trophy']
            : ['label' => 'Daftar', 'alamat' => site_url('pendaftaran'), 'aktif' => url_is('pendaftaran') || url_is('pendaftaran/*'), 'ikon' => 'pencil-line'];

        $jadwal  = ['label' => 'Jadwal', 'alamat' => site_url('jadwal'), 'aktif' => url_is('jadwal') || url_is('jadwal/*'), 'ikon' => 'calendar-days'];
        $bagikan = ['label' => 'Bagikan', 'alamat' => '', 'aktif' => false, 'ikon' => 'share-2', 'bagikan' => true];

        // Masa lomba (butir Cek mengarah ke Cek Jadwal, K328): label "Cek Jadwal" terpotong di
        // ponsel, jadi butir Cek diganti Jadwal di kiri tombol tengah dan tempat Jadwal diisi Bantuan.
        // Cek Jadwal tetap terjangkau dari tombol kepala, hero, laci, dan halaman Jadwal.
        if ($aturan->cekBawah() === 'cek_jadwal') {
            $butir = [
                self::beranda(),
                $jadwal,
                $tengah + ['utama' => true],
                ['label' => 'Bantuan', 'alamat' => site_url('bantuan'), 'aktif' => url_is('bantuan') || url_is('bantuan/*'), 'ikon' => 'circle-help'],
                $bagikan,
            ];
        } else {
            $butir = [
                self::beranda(),
                ['label' => 'Cek', 'alamat' => site_url('cek-pendaftaran'), 'aktif' => url_is('cek-pendaftaran') || url_is('cek-pendaftaran/*'), 'ikon' => 'search'],
                $tengah + ['utama' => true],
                self::sakelar('HalamanDepan.tampil_jadwal')
                    ? $jadwal
                    : ['label' => 'Unduhan', 'alamat' => site_url('unduhan'), 'aktif' => url_is('unduhan'), 'ikon' => 'download'],
                $bagikan,
            ];
        }

        return array_map(static fn (array $b): array => [
            'label'   => $b['label'],
            'alamat'  => $b['alamat'],
            'aktif'   => $b['aktif'],
            'ikon'    => $b['ikon'],
            'utama'   => $b['utama'] ?? false,
            'bagikan' => $b['bagikan'] ?? false,
        ], $butir);
    }

    // ---------- Butir bersama ----------

    /**
     * @return array{kunci: string, label: string, alamat: string, aktif: bool, ikon: string, luar: bool}
     */
    private static function beranda(): array
    {
        return ['kunci' => 'beranda', 'label' => 'Beranda', 'alamat' => site_url('/'), 'aktif' => url_is('/'), 'ikon' => 'house', 'luar' => false];
    }

    /**
     * Tautan butir menu (kunci `TombolMenuPublik::MENU` berupa tautan);
     * `null` bila alamatnya tidak bisa dibentuk (nomor WA tanya kosong).
     *
     * @return array{kunci: string, label: string, alamat: string, aktif: bool, ikon: string, luar: bool}|null
     */
    private static function tautan(string $kunci): ?array
    {
        $halaman = static fn (string $label, string $alamat, string $ikon): array => [
            'kunci'  => $kunci,
            'label'  => $label,
            'alamat' => site_url($alamat),
            'aktif'  => url_is($alamat) || url_is($alamat . '/*'),
            'ikon'   => $ikon,
            'luar'   => false,
        ];

        if ($kunci === 'tanya') {
            try {
                $wa = (new IsiHalamanDepan())->waTanya();
            } catch (Throwable) {
                $wa = null;
            }

            return $wa === null ? null : ['kunci' => 'tanya', 'label' => 'Tanya panitia', 'alamat' => $wa, 'aktif' => false, 'ikon' => 'message-circle', 'luar' => true];
        }

        return match ($kunci) {
            'jadwal'          => $halaman('Jadwal', 'jadwal', 'calendar-days'),
            'hasil'           => $halaman('Hasil', 'hasil', 'trophy'),
            'peserta'         => $halaman('Peserta', 'peserta', 'users'),
            'bantuan'         => $halaman('Bantuan', 'bantuan', 'circle-help'),
            'cek_pendaftaran' => $halaman('Cek Pendaftaran', 'cek-pendaftaran', 'search'),
            'cek_jadwal'      => $halaman('Cek Jadwal', 'cek-jadwal', 'calendar-search'),
            'unduhan'         => $halaman('Unduhan', 'unduhan', 'download'),
            'galeri'          => $halaman('Galeri', 'galeri', 'images'),
            'ringkasan'       => $halaman('Ringkasan', 'ringkasan', 'chart-pie'),
            default           => null,
        };
    }

    /**
     * Pendaftaran sudah ditutup (bukan belum dibuka atau masih disiapkan).
     * Laci ponsel lalu menampilkan lencana "Pendaftaran ditutup" di tempat
     * tombol Daftar (F12-04, K199 butir 2); kepala tidak lagi (K310 butir 4).
     */
    public static function ditutup(): bool
    {
        try {
            return (new IsiHalamanDepan())->bukaTutup()->keadaan() === BukaTutupPendaftaran::DITUTUP;
        } catch (Throwable) {
            return false;
        }
    }

    private static function sakelar(string $kunci): bool
    {
        try {
            return (bool) setting($kunci);
        } catch (Throwable) {
            return false;
        }
    }
}
