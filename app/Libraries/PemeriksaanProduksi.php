<?php

namespace App\Libraries;

use Config\App;
use Config\Cookie;

/**
 * Pemeriksaan pengaturan HTTPS saat aplikasi menyala di produksi (K236).
 *
 * Kuki sesi dan CSRF hanya aman bila `cookie.secure` dan
 * `app.forceGlobalSecureRequests` di `.env` bernilai `true`. Keduanya bawaan
 * `false` supaya komputer pengembang bisa memakai `http://`. Di
 * `ENVIRONMENT === 'production'` setiap permintaan web diperiksa di peristiwa
 * `pre_system` (`Config/Events.php`); bila salah satu mati, aplikasi berhenti
 * dengan catatan log `critical` dan halaman galat 503, sehingga salah isi
 * `.env` langsung terlihat saat `mlk deploy` memeriksa kesehatan. Lingkungan
 * `development` dan `testing` serta perintah `spark` tidak diperiksa.
 */
final class PemeriksaanProduksi
{
    /**
     * Pengaturan yang belum aman, sebagai baris `.env` yang perlu ditulis.
     *
     * @return list<string>
     */
    public static function masalah(?App $app = null, ?Cookie $cookie = null): array
    {
        $app ??= config(App::class);
        $cookie ??= config(Cookie::class);
        $masalah = [];

        if (! $app->forceGlobalSecureRequests) {
            $masalah[] = 'app.forceGlobalSecureRequests = true';
        }

        if (! $cookie->secure) {
            $masalah[] = 'cookie.secure = true';
        }

        return $masalah;
    }

    /**
     * Masalah yang menghentikan permintaan ini: hanya permintaan web di
     * lingkungan `production`.
     *
     * @return list<string>
     */
    public static function untuk(string $lingkungan, bool $cli, ?App $app = null, ?Cookie $cookie = null): array
    {
        if ($lingkungan !== 'production' || $cli) {
            return [];
        }

        return self::masalah($app, $cookie);
    }

    /**
     * Kalimat catatan log untuk pengelola server.
     *
     * @param list<string> $masalah
     */
    public static function pesanLog(array $masalah): string
    {
        return 'Aplikasi dihentikan: pengaturan HTTPS di .env belum aman untuk produksi. Tulis '
            . implode(' dan ', $masalah)
            . ' di .env, lalu muat ulang halaman (panduan pemasangan produksi bagian 4).';
    }

    /**
     * Halaman galat 503 untuk pengunjung dan pengelola server.
     *
     * @param list<string> $masalah
     */
    public static function halaman(array $masalah): string
    {
        $galat = [
            'kode'   => '503',
            'judul'  => 'Web belum bisa dibuka',
            'gambar' => 'galat-500.webp',
            'pesan'  => [
                'Pengaturan keamanan server belum lengkap, jadi web ditutup sementara supaya data Anda tetap aman.',
                'Coba buka lagi beberapa menit lagi. Bila pesan ini masih muncul, hubungi panitia.',
                'Untuk pengelola server: tulis ' . implode(' dan ', $masalah) . ' di berkas .env, lalu muat ulang halaman ini.',
            ],
        ];

        ob_start();

        try {
            require APPPATH . 'Views/errors/html/_galat.php';
        } finally {
            $isi = (string) ob_get_clean();
        }

        return $isi;
    }

    /**
     * Hentikan permintaan ini bila pengaturan belum aman: catat di log, kirim
     * halaman 503, lalu keluar. Dipanggil dari `Config/Events.php`.
     */
    public static function jalankan(): void
    {
        $masalah = self::untuk(ENVIRONMENT, is_cli());

        if ($masalah === []) {
            return;
        }

        log_message('critical', self::pesanLog($masalah));

        service('response')
            ->setStatusCode(503)
            ->setHeader('Retry-After', '300')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(self::halaman($masalah))
            ->send();

        exit(1);
    }
}
