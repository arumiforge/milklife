<?php

namespace App\Libraries;

/**
 * Tombol Bagikan halaman publik (F13-10, K230): alamat halaman yang boleh
 * dibagikan dan kode QR-nya.
 *
 * Yang dibagikan selalu alamat publik tanpa kueri dan tanpa kode: hasil Cek
 * Pendaftaran (`cek-pendaftaran?kode=…`) dibagikan sebagai `cek-pendaftaran`,
 * bukti pendaftaran (`bukti/<kode>/…`) sebagai `cek-pendaftaran`, dan
 * halaman pribadi lain (panel admin, notifikasi) sebagai halaman depan.
 *
 *     Bagikan::jalurHalaman('bukti/0123…/MAC2A0000126'); // 'cek-pendaftaran'
 *     Bagikan::jalurSah('/jadwal');                      // 'jadwal'
 *     Bagikan::jalurSah('https://contoh.test/');         // null (bukan jalur situs ini)
 *     Bagikan::alamatQr('jadwal');                       // 'http://…/bagikan/qr?alamat=%2Fjadwal'
 */
final class Bagikan
{
    /**
     * Segmen pertama jalur yang tidak pernah dibagikan atau dibuat kode QR-nya.
     */
    public const JALUR_PRIBADI = ['admin', 'bukti', 'notifikasi', 'bagikan'];

    /**
     * Panjang jalur paling banyak yang diterima titik akhir kode QR.
     */
    public const PANJANG_MAKS = 200;

    /**
     * Jalur halaman ini yang aman dibagikan (tanpa garis miring di depan;
     * `''` = halaman depan).
     */
    public static function jalurHalaman(string $uri): string
    {
        $jalur = self::rapikan($uri);

        if ($jalur === null) {
            return '';
        }

        $awal = strtolower(explode('/', $jalur)[0]);

        if ($awal === 'bukti') {
            return 'cek-pendaftaran';
        }

        return in_array($awal, self::JALUR_PRIBADI, true) ? '' : $jalur;
    }

    /**
     * Jalur kiriman titik akhir kode QR yang sah, atau `null` bila bukan jalur
     * di situs ini (alamat lengkap, `//host`, skema, `..`, kueri) atau jalur pribadi.
     */
    public static function jalurSah(mixed $alamat): ?string
    {
        if (! is_string($alamat) || strlen($alamat) > self::PANJANG_MAKS) {
            return null;
        }

        $jalur = self::rapikan($alamat);

        if ($jalur === null || in_array(strtolower(explode('/', $jalur)[0]), self::JALUR_PRIBADI, true)) {
            return null;
        }

        return $jalur;
    }

    /**
     * Alamat lengkap halaman untuk dibagikan.
     */
    public static function alamat(string $jalur): string
    {
        return $jalur === '' ? site_url('/') : site_url($jalur);
    }

    /**
     * Alamat gambar kode QR halaman (`bagikan/qr`).
     */
    public static function alamatQr(string $jalur): string
    {
        return site_url('bagikan/qr') . '?alamat=' . rawurlencode('/' . $jalur);
    }

    /**
     * Tautan bagikan ke aplikasi lain, urut tampil di panel. Instagram tidak
     * punya alamat bagikan untuk web; di HP Instagram muncul lewat tombol
     * "Bagikan lewat aplikasi" (`navigator.share`).
     *
     * @return list<array{kunci: string, label: string, alamat: string, ikon: string}>
     */
    public static function tautan(string $judul, string $alamat): array
    {
        $judul = trim($judul);
        $teks  = $judul === '' ? $alamat : $judul . "\n" . $alamat;

        return [
            ['kunci' => 'wa', 'label' => 'WhatsApp', 'alamat' => 'https://wa.me/?text=' . rawurlencode($teks), 'ikon' => 'message-circle'],
            ['kunci' => 'facebook', 'label' => 'Facebook', 'alamat' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($alamat), 'ikon' => 'facebook'],
            ['kunci' => 'x', 'label' => 'X (Twitter)', 'alamat' => 'https://twitter.com/intent/tweet?text=' . rawurlencode($judul) . '&url=' . rawurlencode($alamat), 'ikon' => 'twitter'],
            ['kunci' => 'telegram', 'label' => 'Telegram', 'alamat' => 'https://t.me/share/url?url=' . rawurlencode($alamat) . '&text=' . rawurlencode($judul), 'ikon' => 'send'],
        ];
    }

    /**
     * Nama berkas unduhan kode QR, misalnya `kode-qr-jadwal.png`.
     */
    public static function namaBerkasQr(string $jalur): string
    {
        $nama = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($jalur)), '-');

        return 'kode-qr-' . ($nama === '' ? 'beranda' : $nama) . '.png';
    }

    /**
     * Jalur tanpa garis miring di awal dan akhir, atau `null` bila memuat
     * sesuatu selain huruf, angka, `-`, `_`, `.`, dan `/` tunggal.
     */
    private static function rapikan(string $alamat): ?string
    {
        if (str_starts_with($alamat, '//')) {
            return null;
        }

        $jalur = trim($alamat, '/');

        if ($jalur === '') {
            return '';
        }

        if (preg_match('#\A[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*\z#', $jalur) !== 1) {
            return null;
        }

        foreach (explode('/', $jalur) as $segmen) {
            if (trim($segmen, '.') === '') {
                return null;
            }
        }

        return $jalur;
    }
}
