<?php

namespace App\Libraries;

use App\Controllers\Admin\Pengaturan\AcaraController;
use App\Libraries\Bantuan\JawabanFaq;
use Throwable;

/**
 * Mode arsip seri (F15-03, K260 butir 4): sakelar admin di Pengaturan > Data
 * acara (`Arsip.aktif`, bawaan mati, tidak pernah menyala sendiri) dan ucapan
 * terima kasih Markdown sederhana (`Arsip.ucapan`).
 *
 * Saat menyala, `BukaTutupPendaftaran` (lewat `DataKelengkapan::bukaTutup()`)
 * menutup wizard pendaftaran dan daftar ulang; tidak ada jalur kedua. Halaman
 * depan (`IsiHalamanDepan`) menampilkan ucapan, juara umum, dan tautan besar
 * ke Hasil, Klasemen, Galeri, dan Ringkasan; jadwal, biaya, dan tahap
 * pendaftaran disembunyikan. Mematikannya mengembalikan web seperti semula,
 * karena tidak ada data lain yang diubah.
 *
 *     ModeArsip::aktif();       // true bila sakelar menyala
 *     ModeArsip::ucapan();      // teks Markdown, atau ucapan bawaan bila kosong
 *     ModeArsip::ucapanHtml();  // HTML aman siap tampil
 *     ModeArsip::judul();       // "Seri 2 sudah selesai"
 */
final class ModeArsip
{
    /**
     * Panjang terpanjang ucapan terima kasih (huruf).
     */
    public const PANJANG_UCAPAN = 2000;

    /**
     * Sakelar mode arsip. Pengaturan yang tidak terbaca dianggap mati.
     */
    public static function aktif(): bool
    {
        try {
            return (bool) setting('Arsip.aktif');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Ucapan tersimpan apa adanya (`''` bila belum diisi), untuk formulir admin.
     */
    public static function ucapanTersimpan(): string
    {
        try {
            return trim(str_replace("\r\n", "\n", (string) setting('Arsip.ucapan')));
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Ucapan yang tampil: isian admin, atau ucapan bawaan bila kosong.
     */
    public static function ucapan(): string
    {
        $ucapan = self::ucapanTersimpan();

        return $ucapan !== '' ? $ucapan : self::ucapanBawaan();
    }

    /**
     * Ucapan bawaan dengan nama acara dan seri dari Pengaturan > Data acara.
     */
    public static function ucapanBawaan(): string
    {
        return '**Terima kasih** kepada semua atlet, pelatih, ofisial, orang tua, sekolah, dan panitia yang sudah meramaikan '
            . self::namaSeri() . '. Hasil lomba, klasemen sekolah, dan foto tetap bisa dilihat di sini. Sampai jumpa di seri berikutnya!';
    }

    /**
     * Ucapan Markdown sederhana sebagai HTML aman: teks di-escape, tautan di
     * luar web dibuka di tab baru, sama dengan jendela pengumuman.
     */
    public static function ucapanHtml(?string $markdown = null): string
    {
        $markdown = trim($markdown ?? self::ucapan());

        return $markdown === '' ? '' : JawabanFaq::rapikanTautan(MarkdownSederhana::html($markdown));
    }

    /**
     * Judul keadaan arsip: "Seri 2 sudah selesai", atau "Lomba sudah selesai"
     * bila seri belum diisi.
     */
    public static function judul(): string
    {
        $seri = self::seri();

        return $seri !== '' ? 'Seri ' . $seri . ' sudah selesai' : BukaTutupPendaftaran::ARSIP_JUDUL;
    }

    /**
     * "MilkLife Athletics Challenge Seri 2 – 2026", atau nama acara saja.
     */
    private static function namaSeri(): string
    {
        try {
            $nama  = AcaraController::namaTampil();
            $tahun = trim((string) setting('Acara.tahun'));
        } catch (Throwable) {
            return 'acara ini';
        }

        $seri = self::seri();

        return trim($nama . ($seri !== '' ? ' Seri ' . $seri : '') . ($tahun !== '' ? ' – ' . $tahun : ''));
    }

    private static function seri(): string
    {
        try {
            return trim((string) setting('Acara.seri'));
        } catch (Throwable) {
            return '';
        }
    }
}
