<?php

namespace App\Libraries\Hasil;

/**
 * Penguraian dan penulisan prestasi (F8-04, K124). Tanpa basis data; ada uji unit.
 *
 * Disimpan sebagai bilangan bulat:
 * - waktu dalam perseratus detik: `12,34` → 1234, `02'05"10` → 12510,
 *   `2:05,1` → 12510, `65` → 6500;
 * - jarak dalam sentimeter: `3,45` → 345, `12,5` → 1250, `4` → 400;
 * - poin apa adanya: `1250` → 1250.
 *
 * Koma atau titik boleh dipakai sebagai tanda desimal; satu atau dua angka
 * di belakangnya. Isian yang salah menghasilkan pesan yang menyebut contoh
 * yang benar.
 *
 * Format waktu gaya panitia (K296 butir 8): di bawah satu menit `7,30`;
 * mulai satu menit menit dua angka, petik satu, detik dua angka, petik dua,
 * perseratus, tanpa spasi: `03'38"25`. Format lama (`3:38,25`, `resmi`)
 * hanya untuk Buku Hasil dan lembar resmi. Isian menerima keduanya, juga
 * `3.38,25`, `3'38''25`, dan petik miring dari ponsel (`’ ” ′ ″`).
 *
 *     Prestasi::urai('2:05,10', 'waktu');   // ['nilai' => 12510, 'galat' => null]
 *     Prestasi::urai('02\'05"10', 'waktu'); // ['nilai' => 12510, 'galat' => null]
 *     Prestasi::urai('2.05', 'waktu');      // ['nilai' => 205, 'galat' => null]  (2,05 detik)
 *     Prestasi::urai('3 m', 'jarak');       // ['nilai' => null, 'galat' => 'Jarak … misalnya 3,45.']
 *     Prestasi::tulis(12510, 'waktu');      // '02\'05"10'
 *     Prestasi::tulis(12510, 'waktu', resmi: true); // '2:05,10'
 *     Prestasi::tulis(345, 'jarak');        // '3,45'
 *
 * Waktu tangan (F11-04, TR 19): dibulatkan ke atas ke 0,1 detik dan ditulis
 * dengan satu angka desimal. Hitungannya bilangan bulat, tanpa titik mengambang.
 *
 *     Prestasi::bulatTangan(1234);         // 1240 (12,34 → 12,4)
 *     Prestasi::tulis(1234, 'waktu', true); // '12,4'
 */
final class Prestasi
{
    /**
     * Batas atas yang masuk akal: waktu di bawah 100 menit, jarak di bawah
     * 100 meter, poin di bawah 100.000.
     *
     * @var array<string, int>
     */
    public const BATAS = [
        JenisHasil::WAKTU => 600000,
        JenisHasil::JARAK => 10000,
        JenisHasil::POIN  => 100000,
    ];

    /**
     * Tanda di lembar hasil nomor yang memakai waktu tangan (F11-04).
     */
    public const TANDA_TANGAN = 'Waktu tangan: dicatat dengan stopwatch dan dibulatkan ke atas ke 0,1 detik.';

    /**
     * @return array{nilai: int|null, galat: string|null} `nilai` null dan `galat` null = isian kosong
     */
    public static function urai(string $teks, string $jenis): array
    {
        $teks = $jenis === JenisHasil::WAKTU ? self::rapikanWaktu($teks) : trim(str_replace(' ', '', $teks));

        if ($teks === '') {
            return ['nilai' => null, 'galat' => null];
        }

        $nilai = match ($jenis) {
            JenisHasil::WAKTU => self::uraiWaktu($teks),
            JenisHasil::JARAK => self::uraiDesimal($teks),
            default           => preg_match('/^\d{1,6}$/D', $teks) === 1 ? (int) $teks : null,
        };

        $batas = self::BATAS[$jenis] ?? self::BATAS[JenisHasil::POIN];

        if ($nilai === null || $nilai < 1 || $nilai >= $batas) {
            return ['nilai' => null, 'galat' => self::pesanGalat($teks, $jenis)];
        }

        return ['nilai' => $nilai, 'galat' => null];
    }

    /**
     * Teks prestasi untuk ditampilkan dan dicetak; kosong bila belum diisi.
     * Waktu memakai gaya panitia (`7,30`, `03'38"25`); `$resmi` memakai
     * format lama (`3:38,25`) untuk Buku Hasil dan lembar resmi (K296).
     */
    public static function tulis(?int $nilai, string $jenis, bool $tangan = false, bool $resmi = false): string
    {
        if ($nilai === null) {
            return '';
        }

        if ($tangan && $jenis === JenisHasil::WAKTU) {
            return self::tulisTangan($nilai, $resmi);
        }

        if ($jenis === JenisHasil::POIN || $jenis === JenisHasil::MULTI) {
            return (string) $nilai;
        }

        $sisa = sprintf('%02d', $nilai % 100);

        if ($jenis === JenisHasil::JARAK) {
            return intdiv($nilai, 100) . ',' . $sisa;
        }

        return self::gabungWaktu(intdiv($nilai, 100), $sisa, $resmi);
    }

    /**
     * Teks waktu format lama (`3:38,25`) untuk Buku Hasil dan lembar resmi.
     */
    public static function tulisResmi(?int $nilai, string $jenis, bool $tangan = false): string
    {
        return self::tulis($nilai, $jenis, $tangan, true);
    }

    /**
     * Ubah teks waktu gaya panitia ke format lama: `03'38"25` → `3:38,25`,
     * `01'02"4` → `1:02,4`, `01'09"713` → `1:09,713`. Teks lain (`7,30`,
     * jarak, poin, kode) tetap.
     */
    public static function keResmi(string $teks): string
    {
        return preg_match('/^(\d+)\'(\d{2})"(\d+)$/D', $teks, $m) === 1
            ? (int) $m[1] . ':' . $m[2] . ',' . $m[3]
            : $teks;
    }

    /**
     * Urai waktu lari yang boleh memuat seperseribu detik (F9-09), misalnya
     * dari foto finis: `12,345` → `nilai` 1235 (dibulatkan ke atas ke
     * perseratus, seperti aturan World Athletics) dan `seperseribu` 12345.
     * Tanpa angka ketiga sama dengan `urai()` dan `seperseribu` null.
     *
     *     Prestasi::uraiWaktuRinci('12,341');    // ['nilai' => 1235, 'seperseribu' => 12341, 'galat' => null]
     *     Prestasi::uraiWaktuRinci('01\'09"713'); // ['nilai' => 6972, 'seperseribu' => 69713, 'galat' => null]
     *     Prestasi::uraiWaktuRinci('2:05,1');    // ['nilai' => 12510, 'seperseribu' => null, 'galat' => null]
     *
     * @return array{nilai: int|null, seperseribu: int|null, galat: string|null}
     */
    public static function uraiWaktuRinci(string $teks): array
    {
        $rapi   = self::rapikanWaktu($teks);
        $bagian = self::pecahWaktu($rapi);

        if ($bagian !== null && strlen($bagian[1]) === 3) {
            $ribu  = $bagian[0] * 1000 + (int) $bagian[1];
            $nilai = intdiv($ribu + 9, 10);

            if ($ribu < 1 || $nilai >= self::BATAS[JenisHasil::WAKTU]) {
                return ['nilai' => null, 'seperseribu' => null, 'galat' => self::pesanGalat($rapi, JenisHasil::WAKTU)];
            }

            return ['nilai' => $nilai, 'seperseribu' => $ribu, 'galat' => null];
        }

        $hasil = self::urai($teks, JenisHasil::WAKTU);

        return [
            'nilai'       => $hasil['nilai'],
            'seperseribu' => null,
            'galat'       => $hasil['galat'] === null ? null : $hasil['galat'] . ' Seperseribu detik dari foto finis boleh ditulis tiga angka, misalnya 12,345.',
        ];
    }

    /**
     * Waktu tangan (TR 19): perseratus detik dibulatkan ke atas ke 0,1 detik.
     * `1234` → `1240`, `1230` → `1230`, `1201` → `1210`.
     */
    public static function bulatTangan(int $nilai): int
    {
        return intdiv($nilai + 9, 10) * 10;
    }

    /**
     * Teks waktu tangan dengan satu angka desimal; nilai yang belum bulat
     * (data lama) ikut dibulatkan ke atas. `1234` → `12,4`, `12510` →
     * `02'05"1` (resmi `2:05,1`).
     */
    public static function tulisTangan(int $nilai, bool $resmi = false): string
    {
        $persepuluh = intdiv(self::bulatTangan($nilai), 10);

        return self::gabungWaktu(intdiv($persepuluh, 10), (string) ($persepuluh % 10), $resmi);
    }

    /**
     * Teks waktu dengan seperseribu detik: `12345` → `12,345`, `125123` →
     * `02'05"123` (resmi `2:05,123`).
     */
    public static function tulisSeperseribu(int $nilai, bool $resmi = false): string
    {
        return self::gabungWaktu(intdiv($nilai, 1000), sprintf('%03d', $nilai % 1000), $resmi);
    }

    /**
     * Detik utuh dan pecahan detik menjadi teks: di bawah satu menit `7,30`;
     * mulai satu menit `03'38"25` (gaya panitia, K296) atau `3:38,25` (resmi).
     */
    private static function gabungWaktu(int $detik, string $pecahan, bool $resmi): string
    {
        if ($detik < 60) {
            return $detik . ',' . $pecahan;
        }

        if ($resmi) {
            return intdiv($detik, 60) . ':' . sprintf('%02d', $detik % 60) . ',' . $pecahan;
        }

        return sprintf('%02d', intdiv($detik, 60)) . "'" . sprintf('%02d', $detik % 60) . '"' . $pecahan;
    }

    public static function pesanGalat(string $teks, string $jenis): string
    {
        $contoh = match ($jenis) {
            JenisHasil::WAKTU => 'Tulis detik dan perseratus detik, misalnya 12,34. Mulai satu menit, tulis menit, detik, dan perseratus, misalnya 01\'05"10 atau 1:05,10.',
            JenisHasil::JARAK => 'Tulis meter dengan koma, misalnya 3,45 untuk 3 meter 45 sentimeter.',
            default           => 'Tulis poin akhir berupa angka bulat tanpa titik, misalnya 1250.',
        };

        return 'Prestasi "' . $teks . '" belum benar. ' . $contoh;
    }

    private static function uraiWaktu(string $teks): ?int
    {
        $bagian = self::pecahWaktu($teks);

        if ($bagian === null || strlen($bagian[1]) > 2) {
            return null;
        }

        return $bagian[0] * 100 + ($bagian[1] === '' ? 0 : (int) str_pad($bagian[1], 2, '0'));
    }

    /**
     * Rapikan isian waktu: tanpa spasi, petik miring dari ponsel menjadi
     * petik lurus, dua petik satu (`''`) menjadi petik dua.
     */
    private static function rapikanWaktu(string $teks): string
    {
        $teks = (string) preg_replace('/\s+/u', '', $teks);
        $teks = str_replace(['’', '‘', '′', '´', '`', '”', '“', '″', '„'], ["'", "'", "'", "'", "'", '"', '"', '"', '"'], $teks);

        return str_replace("''", '"', $teks);
    }

    /**
     * Pecah waktu yang sudah dirapikan menjadi detik utuh dan angka pecahan
     * (0–3 angka, belum dibulatkan); null bila bentuknya tidak dikenal.
     * Menit: `3:38,25`, `03'38"25`, `3'38,25`, `3.38,25`, `03'38"`, `3:38`.
     * Detik saja: `7,30`, `7.30`, `65`.
     *
     * @return array{0: int, 1: string}|null
     */
    private static function pecahWaktu(string $teks): ?array
    {
        if (preg_match('/^(\d{1,2})[:\']([0-5]\d)(?:(?:"[,.]?|[,.])(\d{1,3})|")?$/D', $teks, $m) === 1
            || preg_match('/^(\d{1,2})\.([0-5]\d)(?:"[,.]?|,)(\d{1,3})$/D', $teks, $m) === 1) {
            return [(int) $m[1] * 60 + (int) $m[2], $m[3] ?? ''];
        }

        if (preg_match('/^(\d{1,4})(?:[,.](\d{1,3}))?$/D', $teks, $m) === 1) {
            return [(int) $m[1], $m[2] ?? ''];
        }

        return null;
    }

    private static function uraiDesimal(string $teks): ?int
    {
        if (preg_match('/^(\d{1,3})(?:[,.](\d{1,2}))?$/D', $teks, $m) !== 1) {
            return null;
        }

        return (int) $m[1] * 100 + (($m[2] ?? '') === '' ? 0 : (int) str_pad($m[2], 2, '0'));
    }
}
