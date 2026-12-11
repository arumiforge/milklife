<?php

namespace App\Libraries\Pendaftaran\Pemeriksa;

use DateTimeImmutable;

/**
 * Pembaca nilai kiriman wizard (bagian dari `PemeriksaPendaftaran`, F7-30):
 * nilai yang bentuknya salah dibaca sebagai kosong, tidak pernah melempar.
 */
final class MasukanPeriksa
{
    public static function teks(mixed $nilai): string
    {
        return is_string($nilai) || is_int($nilai) ? (string) $nilai : '';
    }

    /**
     * Karakter yang dibuang dari nama (K399, K401): karakter format Unicode
     * (`\p{Cf}`: word joiner U+2060, zero-width space U+200B, zero-width
     * joiner, BOM U+FEFF, soft hyphen, tanda arah, tag bendera) dan karakter
     * kendali selain spasi; emoji dan simbol gambar (`\p{Extended_Pictographic}`,
     * `\p{So}`: 😍 ❤ ★ 🇮🇩 ©) beserta pelengkapnya (warna kulit
     * U+1F3FB–1F3FF, pemilih varian U+FE00–FE0F dan U+E0100–E01EF, keycap
     * U+20E3). Huruf beraksen, angka, dan tanda baca tetap.
     */
    public const POLA_BUANG = '/(?!\s)[\p{Cf}\p{Cc}]|[\p{Extended_Pictographic}\p{So}\x{1F3FB}-\x{1F3FF}\x{FE00}-\x{FE0F}\x{E0100}-\x{E01EF}\x{20E3}]/u';

    /**
     * Spasi beruntun jadi satu, tepi dipangkas, dan karakter tak terlihat
     * serta emoji dibuang (`POLA_BUANG`). Karakter itu ikut tersalin dari
     * WhatsApp atau dokumen; Courier New tidak punya hurufnya, sehingga mPDF
     * mencetak kotak dan mengulang sebagian nama di Buku Acara.
     */
    public static function rapikanSpasi(string $teks): string
    {
        $teks = (string) preg_replace(self::POLA_BUANG, '', $teks);

        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    /**
     * @return list<mixed>
     */
    public static function daftar(mixed $nilai): array
    {
        return is_array($nilai) ? array_values($nilai) : [];
    }

    public static function tanggal(string $teks): ?DateTimeImmutable
    {
        $teks = trim($teks);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $teks) !== 1) {
            return null;
        }

        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $teks);
        $galat   = DateTimeImmutable::getLastErrors();

        if ($tanggal === false || ($galat !== false && ($galat['warning_count'] > 0 || $galat['error_count'] > 0))) {
            return null;
        }

        return $tanggal;
    }
}
