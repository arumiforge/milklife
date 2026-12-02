<?php

namespace App\Libraries\Pengumuman;

/**
 * Aturan tautan butir teks berjalan dan tombol jendela pengumuman (F12-06, K202).
 *
 * Yang diterima hanya dua bentuk:
 *
 * - alamat di web ini, diawali satu garis miring: `/jadwal`, `/cek-pendaftaran`,
 *   `/unduhan#juknis`, atau `/` (halaman depan);
 * - alamat lengkap `https://` dengan nama situs, tanpa spasi dan tanpa nama
 *   pengguna atau sandi di dalamnya.
 *
 * Bentuk lain (`http://`, `javascript:`, `//situs-lain`, `www.…` tanpa
 * `https://`) ditolak, jadi yang tersimpan selalu aman ditulis di `href`.
 *
 *     TautanPengumuman::sah('/jadwal');                 // true
 *     TautanPengumuman::alamat('/jadwal');              // site_url('jadwal')
 *     TautanPengumuman::luar('https://instagram.com/x'); // true (buka di tab baru)
 */
final class TautanPengumuman
{
    /**
     * Panjang tautan paling banyak (huruf).
     */
    public const PANJANG = 500;

    /**
     * Pesan galat untuk isian tautan yang tidak sah, menyebut cara memperbaikinya.
     */
    public const GALAT = 'Tautan belum benar. Tulis alamat halaman di web ini yang diawali garis miring, misalnya /jadwal, atau alamat lengkap yang diawali https://.';

    public const GALAT_HTTP = 'Tautan harus diawali https:// (dengan huruf s), atau alamat halaman di web ini yang diawali garis miring, misalnya /jadwal.';

    /**
     * Apakah tautan boleh dipakai (lihat bentuk yang diterima di atas).
     */
    public static function sah(mixed $tautan): bool
    {
        if (! is_string($tautan) || $tautan === '' || mb_strlen($tautan) > self::PANJANG || preg_match('/[\s\x00-\x1F\x7F<>"\'`\\\\]/u', $tautan) === 1) {
            return false;
        }

        return self::dalam($tautan) || self::https($tautan);
    }

    /**
     * Pesan galat yang cocok untuk tautan yang tidak sah.
     */
    public static function pesanGalat(string $tautan): string
    {
        return str_starts_with(strtolower($tautan), 'http://') ? self::GALAT_HTTP : self::GALAT;
    }

    /**
     * Alamat siap ditulis di `href`: alamat web ini lewat `site_url()`,
     * alamat `https://` apa adanya. Tautan tidak sah menghasilkan `''`.
     */
    public static function alamat(?string $tautan): string
    {
        $tautan = (string) $tautan;

        if (! self::sah($tautan)) {
            return '';
        }

        if (self::dalam($tautan)) {
            return $tautan === '/' ? site_url('/') : site_url(ltrim($tautan, '/'));
        }

        return $tautan;
    }

    /**
     * Apakah tautan menuju situs lain (dibuka di tab baru).
     */
    public static function luar(?string $tautan): bool
    {
        $tautan = (string) $tautan;

        if (! self::https($tautan)) {
            return false;
        }

        $host = strtolower((string) parse_url($tautan, PHP_URL_HOST));

        return $host !== strtolower((string) parse_url(base_url(), PHP_URL_HOST));
    }

    /**
     * Alamat di web ini: diawali satu `/`, tanpa `..`, titik dua, atau garis miring terbalik.
     */
    private static function dalam(string $tautan): bool
    {
        return preg_match('#^/(?!/)[\w\-./?=&%\#+~,;@!]*$#u', $tautan) === 1
            && ! str_contains($tautan, '..')
            && ! str_contains($tautan, ':');
    }

    private static function https(string $tautan): bool
    {
        if (! str_starts_with(strtolower($tautan), 'https://')) {
            return false;
        }

        $bagian = parse_url($tautan);

        return is_array($bagian)
            && strtolower($bagian['scheme'] ?? '') === 'https'
            && preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i', $bagian['host'] ?? '') === 1
            && ! isset($bagian['user'])
            && ! isset($bagian['pass']);
    }
}
