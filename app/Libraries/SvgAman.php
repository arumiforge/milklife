<?php

namespace App\Libraries;

/**
 * Pemeriksa logo SVG unggahan admin (logo sponsor, F15-40).
 *
 * Berkas SVG di folder publik bisa dibuka langsung di peramban, dan saat itu
 * skrip di dalamnya ikut berjalan. Karena itu SVG ditolak (tidak dibersihkan)
 * bila berisi apa pun yang bisa menjalankan kode atau memuat isi dari luar:
 *
 * - elemen `script`, `foreignObject`, `iframe`, `embed`, `object`, `audio`,
 *   `video`, `handler`, `listener`, `set`, `animate*` yang mengubah tautan;
 * - atribut peristiwa `on…` (misalnya `onload`);
 * - `javascript:`, `vbscript:`, `data:text/html` di mana pun;
 * - `href`/`xlink:href` ke alamat luar (hanya `#jangkar` dan `data:image/…`
 *   yang boleh);
 * - deklarasi `<!DOCTYPE`/`<!ENTITY` (mencegah XXE dan "bom" entitas);
 * - `@import` atau `url(` ke alamat luar di dalam gaya.
 *
 * Pemakaian:
 *
 *     $pesan = SvgAman::periksa((string) file_get_contents($jalur)); // null = aman
 */
final class SvgAman
{
    /**
     * Elemen yang tidak boleh ada (huruf kecil, tanpa awalan ruang nama).
     */
    private const ELEMEN_DILARANG = ['script', 'foreignobject', 'iframe', 'embed', 'object', 'audio', 'video', 'handler', 'listener', 'set', 'animate', 'animatemotion', 'animatetransform', 'base', 'meta', 'link'];

    /**
     * Pesan galat bila SVG tidak aman atau bukan SVG; `null` bila aman.
     */
    public static function periksa(string $isi): ?string
    {
        $tolak = 'Logo SVG ini tidak bisa dipakai karena berisi skrip atau tautan ke luar. Simpan ulang logo sebagai SVG polos, atau unggah PNG.';

        if (trim($isi) === '' || preg_match('/<svg[\s>]/i', $isi) !== 1) {
            return 'Berkas ini bukan gambar SVG. Unggah logo PNG, JPG, WEBP, atau SVG.';
        }

        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $isi) === 1) {
            return $tolak;
        }

        if (preg_match('/(java|vb)script\s*:|data\s*:\s*text\/html|@import/i', $isi) === 1) {
            return $tolak;
        }

        $dom = new \DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $baca = $dom->loadXML($isi, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        if (! $baca || $dom->documentElement === null || strtolower($dom->documentElement->localName) !== 'svg') {
            return 'Berkas SVG ini rusak atau tidak bisa dibaca. Simpan ulang logo sebagai SVG, atau unggah PNG.';
        }

        foreach ($dom->getElementsByTagName('*') as $elemen) {
            if (in_array(strtolower((string) $elemen->localName), self::ELEMEN_DILARANG, true)) {
                return $tolak;
            }

            if (strtolower((string) $elemen->localName) === 'style' && preg_match('/url\(\s*[\'"]?\s*(?!#)/i', (string) $elemen->textContent) === 1) {
                return $tolak;
            }

            foreach ($elemen->attributes ?? [] as $atribut) {
                $nama  = strtolower((string) $atribut->localName);
                $nilai = trim((string) $atribut->value);

                if (str_starts_with($nama, 'on')) {
                    return $tolak;
                }

                if ($nama === 'href' && $nilai !== '' && ! str_starts_with($nilai, '#') && preg_match('#^data:image/(png|jpe?g|webp|gif);base64,#i', $nilai) !== 1) {
                    return $tolak;
                }

                if (preg_match('/url\(\s*[\'"]?\s*(?!#)/i', $nilai) === 1) {
                    return $tolak;
                }
            }
        }

        return null;
    }
}
