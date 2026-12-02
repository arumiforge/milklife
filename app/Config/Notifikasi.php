<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Notifikasi web push (F12-05, K201): pengunjung mengizinkan notifikasi,
 * panitia mengirimnya dari panel (Konten > Notifikasi).
 *
 * Kunci VAPID diisi dari `.env` dan dibuat sekali dengan
 * `php spark notifikasi:kunci`:
 *
 *     notifikasi.vapidPublik  = 'BAbc…'   # publik, dikirim ke peramban
 *     notifikasi.vapidRahasia = 'xYz…'    # rahasia, hanya di .env server
 *     notifikasi.subjek       = 'https://alamat-pendaftaran.contoh/'
 *
 * **Bila salah satu kunci kosong atau tidak sah, fitur notifikasi mati**:
 * tombol Aktifkan notifikasi tidak tampil, alamat langganan menjawab 404,
 * dan halaman panel hanya menjelaskan cara menyalakannya. Kunci rahasia
 * tidak pernah ditulis di git, log, cadangan panel, atau halaman.
 *
 * Kunci yang diganti membuat semua langganan lama tidak bisa dikirimi lagi
 * (layanan push menolaknya), jadi kunci cukup dibuat sekali per server.
 */
class Notifikasi extends BaseConfig
{
    /**
     * Kunci publik VAPID (base64url, 65 bita setelah diurai).
     */
    public string $vapidPublik = '';

    /**
     * Kunci rahasia VAPID (base64url, 32 bita setelah diurai). Hanya di `.env` server.
     */
    public string $vapidRahasia = '';

    /**
     * Alamat pengirim untuk layanan push: `mailto:…` atau alamat `https://`.
     * Kosong = `app.baseURL`.
     */
    public string $subjek = '';

    /**
     * Akhiran nama host layanan push yang diterima sebagai alamat langganan.
     * Server hanya mengirim ke host ini, jadi alamat langganan karangan tidak
     * bisa membuat server menghubungi alamat lain (misalnya jaringan dalam).
     *
     * - Chrome, Edge Android, Opera, Samsung Internet: `fcm.googleapis.com`
     * - Firefox: `updates.push.services.mozilla.com`
     * - Safari (macOS, iPhone, iPad): `web.push.apple.com`
     * - Edge Windows: `*.notify.windows.com`
     *
     * @var list<string>
     */
    public array $layananPush = [
        'fcm.googleapis.com',
        'android.googleapis.com',
        'push.services.mozilla.com',
        'push.apple.com',
        'notify.windows.com',
    ];

    /**
     * Batas waktu satu kiriman ke layanan push, dalam detik.
     */
    public int $batasWaktuKirim = 10;

    /**
     * Batas waktu seluruh pengiriman dari panel, dalam detik. Pengiriman
     * berjalan langsung saat admin menekan Kirim (tanpa antrean), jadi
     * dibatasi supaya halaman tidak menunggu terlalu lama. Langganan yang
     * belum sempat dikirimi dicatat di riwayat sebagai "belum terkirim".
     */
    public int $batasWaktuTotal = 40;

    /**
     * Banyaknya kiriman yang berjalan bersamaan.
     */
    public int $kirimBersamaan = 25;

    /**
     * Lama layanan push menyimpan notifikasi untuk perangkat yang sedang
     * mati, dalam detik (1 hari).
     */
    public int $lamaSimpan = 86400;

    /**
     * Batas permintaan langganan per alamat IP per menit.
     */
    public int $batasPermintaan = 20;

    /**
     * Baris riwayat kiriman per halaman di panel.
     */
    public int $riwayatPerHalaman = 20;
}
