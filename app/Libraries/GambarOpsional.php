<?php

namespace App\Libraries;

use InvalidArgumentException;

/**
 * Gambar opsional di `public/aset/gambar/` (F9-19, K41, K150): gambar Codex
 * hanya dirender bila berkasnya sudah ada, sehingga halaman tetap rapi (tanpa
 * ruang kosong, galat, atau permintaan 404) sebelum gambarnya diserahkan.
 * Pembungkus pendeknya `gambar_opsional()` dan `ada_gambar()` di
 * `app/Helpers/tampilan_helper.php`.
 *
 *     GambarOpsional::img('admin/masuk.webp', ['class' => 'h-40 w-auto']);  // '' bila belum ada
 *     GambarOpsional::alamat('bagikan/umum.jpg');                           // URL mutlak ber-?v=, atau null
 *
 * Jalur selalu relatif terhadap `public/aset/gambar/`.
 */
final class GambarOpsional
{
    /**
     * Gambar bagikan G9-10 (`bagikan/<berkas>.jpg`) per segmen pertama alamat halaman publik.
     */
    public const BAGIKAN = [
        'jadwal'  => 'jadwal',
        'hasil'   => 'hasil',
        'peserta' => 'peserta',
        'galeri'  => 'galeri',
        'bantuan' => 'bantuan',
    ];

    /**
     * Elemen berart G10-11 (`elemen/<nama>.webp`) yang dipakai kelas CSS F10-05 lewat kelas
     * penanda `ada-<nama>` di `<html>` tata letak publik (lihat `penandaElemen()`).
     * Ornamen judul (`ornamen-judul-kiri/kanan`) tidak dipakai lagi sejak F10-08
     * (pemilik meminta tanpa hiasan sebelum tulisan, K168) dan berkasnya sudah dihapus.
     * `kuas-sorot` dan `garis-kecepatan` dipasang F10-10.
     */
    public const ELEMEN = [
        'kuas-tombol-oranye',
        'kuas-tombol-biru',
        'pemisah-lintasan',
        'bingkai-sudut',
        'tekstur-kertas',
        'kuas-sorot',
        'garis-kecepatan',
    ];

    /**
     * Kueri media `<source>` WebP beranimasi (F14-19): hanya bila pengunjung tidak memilih kurangi gerak.
     */
    public const MEDIA_GERAK = '(prefers-reduced-motion: no-preference)';

    /**
     * Folder pengganti `public/aset/gambar/` untuk uji (berakhiran `/`); null = folder asli.
     */
    public static ?string $folder = null;

    /**
     * Jalur penuh berkas, atau `null` bila belum ada.
     */
    public static function berkas(string $jalur): ?string
    {
        $berkas = self::folder() . self::periksa($jalur);

        return is_file($berkas) ? $berkas : null;
    }

    public static function ada(string $jalur): bool
    {
        return self::berkas($jalur) !== null;
    }

    /**
     * Alamat mutlak berkas dengan penanda versi (`?v=<sidik isi>`, K253), atau `null` bila belum ada.
     */
    public static function alamat(string $jalur): ?string
    {
        $berkas = self::berkas($jalur);

        if ($berkas === null) {
            return null;
        }

        $sidik = sidik_berkas($berkas);

        return base_url('aset/gambar/' . ltrim($jalur, '/')) . ($sidik === null ? '' : '?v=' . $sidik);
    }

    /**
     * Lebar dan tinggi berkas dalam piksel, atau `null` bila belum ada atau tidak terbaca.
     *
     * @return array{0: int, 1: int}|null
     */
    public static function ukuran(string $jalur): ?array
    {
        static $simpan = [];

        $berkas = self::berkas($jalur);

        if ($berkas === null) {
            return null;
        }

        $kunci = $berkas . '|' . (int) @filemtime($berkas);

        if (! array_key_exists($kunci, $simpan)) {
            $info           = @getimagesize($berkas);
            $simpan[$kunci] = is_array($info) && $info[0] > 0 && $info[1] > 0 ? [(int) $info[0], (int) $info[1]] : null;
        }

        return $simpan[$kunci];
    }

    /**
     * Tag `<img>` bila berkasnya ada, selain itu teks kosong.
     *
     * - `alt` bawaan `''` (hiasan) dan ditambah `aria-hidden="true"`; beri teks bila gambarnya bermakna.
     * - `loading` bawaan `lazy`; isi `false` untuk gambar di atas lipatan (dimuat langsung).
     * - `width`/`height` diambil dari berkas bila tidak diberikan, supaya tata letak tidak bergeser.
     * - Atribut lain (`class`, `data-*`) lewat `atribut_html()`; `style` dan `on…` ditolak (CSP, K127).
     *
     * @param array<string, scalar|null> $atribut
     */
    public static function img(string $jalur, array $atribut = []): string
    {
        $alamat = self::alamat($jalur);

        if ($alamat === null) {
            return '';
        }

        $alt    = (string) ($atribut['alt'] ?? '');
        $ukuran = self::ukuran($jalur);
        unset($atribut['alt'], $atribut['src']);

        $atribut += [
            'width'    => $ukuran[0] ?? null,
            'height'   => $ukuran[1] ?? null,
            'loading'  => 'lazy',
            'decoding' => 'async',
        ];

        if ($alt === '') {
            $atribut['aria-hidden'] = 'true';
        }

        return '<img src="' . esc($alamat, 'attr') . '" alt="' . esc($alt, 'attr') . '"' . atribut_html($atribut) . '>';
    }

    /**
     * Jalur pasangan beranimasi sebuah gambar (F14-19, K259): `asisten/sobat.webp`
     * menjadi `asisten/sobat-gerak.webp`.
     */
    public static function jalurGerak(string $jalur): string
    {
        return (string) preg_replace('#\.(webp|png|jpe?g|svg)$#', '-gerak.$1', $jalur);
    }

    /**
     * Gambar diam dengan pasangan WebP beranimasi bila ada (F14-19, K259).
     *
     * - Berkas diam belum ada: teks kosong (pemanggil memakai ikon).
     * - Hanya berkas diam: `<img>` biasa seperti `img()`.
     * - Berkas `-gerak` juga ada: `<picture class="maskot-gerak">` dengan
     *   `<source media="(prefers-reduced-motion: no-preference)">`, jadi
     *   pengunjung yang memilih kurangi gerak tetap melihat berkas diam.
     *
     * @param array<string, scalar|null> $atribut atribut `<img>`, sama dengan `img()`
     */
    public static function imgGerak(string $jalur, array $atribut = []): string
    {
        $img = self::img($jalur, $atribut);

        if ($img === '') {
            return '';
        }

        $gerak = self::alamat(self::jalurGerak($jalur));

        if ($gerak === null) {
            return $img;
        }

        return '<picture class="maskot-gerak"><source srcset="' . esc($gerak, 'attr') . '" type="image/webp" media="' . esc(self::MEDIA_GERAK, 'attr') . '">' . $img . '</picture>';
    }

    /**
     * Alamat mutlak gambar bagikan (Open Graph) untuk alamat halaman publik
     * (misalnya `hasil/klasemen`): gambar halamannya, cadangan `umum.jpg`,
     * atau `null` bila keduanya belum ada (tag `og:image` tidak ditulis).
     */
    public static function bagikan(string $alamatHalaman): ?string
    {
        $segmen = strtolower(explode('/', trim($alamatHalaman, '/'))[0]);
        $berkas = self::BAGIKAN[$segmen] ?? null;

        return ($berkas === null ? null : self::alamat('bagikan/' . $berkas . '.jpg')) ?? self::alamat('bagikan/umum.jpg');
    }

    /**
     * Kelas penanda `ada-<nama>` untuk setiap elemen G10-11 yang berkasnya ada, dipisah spasi
     * (F10-05). CSS hanya merujuk berkas elemen di bawah kelas penandanya, jadi tanpa
     * berkas tidak ada permintaan 404 dan elemen memakai warna padat.
     */
    public static function penandaElemen(): string
    {
        $kelas = [];

        foreach (self::ELEMEN as $nama) {
            if (self::ada('elemen/' . $nama . '.webp')) {
                $kelas[] = 'ada-' . $nama;
            }
        }

        return implode(' ', $kelas);
    }

    private static function folder(): string
    {
        return self::$folder ?? FCPATH . 'aset/gambar/';
    }

    /**
     * Tolak jalur yang keluar dari folder gambar atau bukan berkas gambar.
     */
    private static function periksa(string $jalur): string
    {
        $jalur = ltrim($jalur, '/');

        if (preg_match('#^[a-z0-9][a-z0-9_/-]*\.(webp|png|jpe?g|svg)$#', $jalur) !== 1 || str_contains($jalur, '..') || str_contains($jalur, '//')) {
            throw new InvalidArgumentException('Jalur gambar tidak sah: ' . $jalur);
        }

        return $jalur;
    }
}
