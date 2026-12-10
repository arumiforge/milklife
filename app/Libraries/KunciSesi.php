<?php

namespace App\Libraries;

/**
 * Melepas kunci berkas sesi selama menunggu layanan luar (layanan AI).
 *
 * Sesi disimpan di berkas (`FileHandler`) dan dikunci sampai permintaan
 * selesai. Selama satu permintaan menunggu layanan AI (sampai Batas waktu
 * di Pengaturan > Sobat MilkLife), semua halaman lain di peramban yang sama
 * ikut menunggu: bilah muat di atas halaman berjalan terus dan web terasa
 * macet. Lepas kuncinya dulu sebelum memanggil layanan luar.
 *
 *     KunciSesi::lepas();                                  // sesi tidak ditulis lagi
 *     $hasil = KunciSesi::selama(fn () => $klien->kirim()); // sesi dibuka lagi sesudahnya
 */
final class KunciSesi
{
    /**
     * Tutup sesi (data tetap bisa dibaca, perubahan sesudahnya tidak disimpan).
     */
    public static function lepas(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    /**
     * Jalankan `$kerja` tanpa memegang kunci sesi, lalu buka sesi lagi supaya
     * pesan kilat sesudahnya tetap tersimpan.
     *
     * @template T
     *
     * @param callable(): T $kerja
     *
     * @return T
     */
    public static function selama(callable $kerja): mixed
    {
        $aktif = session_status() === PHP_SESSION_ACTIVE;

        if ($aktif) {
            session_write_close();
        }

        try {
            return $kerja();
        } finally {
            if ($aktif && session_status() === PHP_SESSION_NONE && ! headers_sent()) {
                session_start();
            }
        }
    }
}
