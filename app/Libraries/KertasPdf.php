<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;

/**
 * Pilihan kertas PDF F4 atau A4 (F14-04, K241). Tombol PDF
 * (`komponen('tombol_pdf')`) mengirim `?kertas=f4` atau `?kertas=a4`; nilai
 * lain, termasuk kosong, jatuh ke bawaan dokumennya (bukti pendaftaran F4,
 * lainnya A4). Cetak BIB tidak memakai pilihan ini (ukuran BIB tetap).
 *
 *     $kertas = KertasPdf::dariPermintaan();               // 'a4' bila ?kertas tidak sah
 *     $mpdf   = new Mpdf(KertasPdf::opsi($kertas, true) + [...]);   // mendatar
 *     KertasPdf::alamat('/hasil/3/pdf?x=1', 'f4');       // '/hasil/3/pdf?x=1&kertas=f4'
 */
final class KertasPdf
{
    public const F4 = 'f4';
    public const A4 = 'a4';

    /**
     * Nama parameter alamat.
     */
    public const PARAMETER = 'kertas';

    /**
     * Lebar dan tinggi kertas tegak dalam milimeter.
     *
     * @var array<string, array{0: int, 1: int}>
     */
    public const UKURAN = [
        self::F4 => [215, 330],
        self::A4 => [210, 297],
    ];

    /**
     * Teks pilihan di menu tombol PDF.
     *
     * @var array<string, string>
     */
    public const LABEL = [
        self::F4 => 'F4 (215 × 330 mm)',
        self::A4 => 'A4',
    ];

    /**
     * `f4` atau `a4`; nilai lain menjadi `$bawaan`.
     */
    public static function sah(mixed $nilai, string $bawaan = self::A4): string
    {
        if (is_string($nilai) && isset(self::UKURAN[$nilai])) {
            return $nilai;
        }

        return isset(self::UKURAN[$bawaan]) ? $bawaan : self::A4;
    }

    /**
     * Kertas dari `?kertas=` permintaan yang sedang berjalan.
     */
    public static function dariPermintaan(string $bawaan = self::A4): string
    {
        $permintaan = service('request');

        return self::sah($permintaan instanceof IncomingRequest ? $permintaan->getGet(self::PARAMETER) : null, $bawaan);
    }

    /**
     * Opsi mPDF `format` dan `orientation` untuk kertas itu.
     *
     * @return array{format: array{0: int, 1: int}, orientation: 'L'|'P'}
     */
    public static function opsi(string $kertas, bool $mendatar = false): array
    {
        return ['format' => self::UKURAN[self::sah($kertas)], 'orientation' => $mendatar ? 'L' : 'P'];
    }

    /**
     * Alamat unduhan dengan `kertas=` (nilai lama diganti, parameter lain tetap).
     */
    public static function alamat(string $alamat, string $kertas): string
    {
        [$awal, $jangkar] = array_pad(explode('#', $alamat, 2), 2, null);
        [$jalur, $kueri]  = array_pad(explode('?', $awal, 2), 2, '');
        $bagian           = array_filter(explode('&', $kueri), static fn (string $b): bool => $b !== '' && ! str_starts_with($b, self::PARAMETER . '='));
        $bagian[]         = self::PARAMETER . '=' . self::sah($kertas);

        return $jalur . '?' . implode('&', $bagian) . ($jangkar === null ? '' : '#' . $jangkar);
    }
}
