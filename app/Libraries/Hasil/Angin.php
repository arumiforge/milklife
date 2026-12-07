<?php

namespace App\Libraries\Hasil;

/**
 * Angin untuk laporan Buku Hasil (F15-14, K274 butir 3), murni tanpa basis data.
 *
 * - **Per heat** (`babak.angin_seri`): nomor waktu bercara start Heat dan
 *   lintasan (`perHeat()`), satu nilai tiap heat.
 * - **Per lompatan** (`hasil.angin_percobaan`): Lompat Jauh
 *   (`perLompatan()`), sejajar daftar percobaan.
 *
 * Isian tidak wajib. Nilai dalam meter per detik dengan tanda, satu angka
 * di belakang titik, seperti di lembar hasil resmi: `+1.2`, `-0.7`, `0.0`.
 * Koma boleh dipakai saat mengisi (`1,2` menjadi `+1.2`). `NWI` (no wind
 * information) untuk angin yang tidak terukur.
 *
 *     Angin::urai('1,2');                    // ['nilai' => '+1.2', 'galat' => null]
 *     Angin::urai('-0.7');                   // ['nilai' => '-0.7', 'galat' => null]
 *     Angin::urai('nwi');                    // ['nilai' => 'NWI', 'galat' => null]
 *     Angin::tulisSeri([2 => '+1.2']);       // '{"2":"+1.2"}'
 *     Angin::bacaPercobaan('["+0.4",null]'); // ['+0.4', null]
 */
final class Angin
{
    public const TANPA_ALAT = 'NWI';

    /**
     * Batas mutlak angin (m/s) yang diterima.
     */
    public const BATAS = 9.9;

    /**
     * Pesan galat isian angin.
     */
    public const PETUNJUK = 'Tulis angin seperti +1,2 atau -0,7 (meter per detik), atau NWI bila tidak terukur. Boleh dikosongkan.';

    /**
     * Nomor ini mencatat angin per heat? Nomor waktu bercara start Heat dan
     * lintasan (K272); cara start yang belum diatur dianggap lintasan
     * (`CaraStart::pakaiLintasan()`).
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     */
    public static function perHeat(array $nomor): bool
    {
        return ($nomor['jenis_hasil'] ?? null) === JenisHasil::WAKTU
            && CaraStart::pakaiLintasan(CaraStart::dari($nomor['cara_start'] ?? null), JenisHasil::WAKTU);
    }

    /**
     * Nomor ini mencatat angin per lompatan? Lompat Jauh (nomor jarak).
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     */
    public static function perLompatan(array $nomor): bool
    {
        return ($nomor['jenis_hasil'] ?? null) === JenisHasil::JARAK
            && str_contains(mb_strtolower((string) ($nomor['nama'] ?? '')), 'lompat jauh');
    }

    /**
     * Urai satu isian angin. Kosong = `nilai` null tanpa galat.
     *
     * @return array{nilai: string|null, galat: string|null}
     */
    public static function urai(mixed $teks): array
    {
        $teks = is_scalar($teks) ? str_replace([' ', '−', '–'], ['', '-', '-'], trim((string) $teks)) : '';

        if ($teks === '') {
            return ['nilai' => null, 'galat' => null];
        }

        if (strtoupper($teks) === self::TANPA_ALAT) {
            return ['nilai' => self::TANPA_ALAT, 'galat' => null];
        }

        if (preg_match('/^([+-]?)(\d{1,2})(?:[.,](\d))?$/D', $teks, $m) !== 1) {
            return ['nilai' => null, 'galat' => 'Angin "' . $teks . '" belum benar. ' . self::PETUNJUK];
        }

        $persepuluh = (int) $m[2] * 10 + (int) ($m[3] ?? 0);

        if ($persepuluh > (int) (self::BATAS * 10)) {
            return ['nilai' => null, 'galat' => 'Angin "' . $teks . '" terlalu besar. ' . self::PETUNJUK];
        }

        return ['nilai' => self::tulisAngka($m[1] === '-' ? -$persepuluh : $persepuluh), 'galat' => null];
    }

    /**
     * Teks angin dari persepuluh meter per detik: `+1.2`, `-0.7`, `0.0`.
     */
    public static function tulisAngka(int $persepuluh): string
    {
        $tanda = $persepuluh > 0 ? '+' : ($persepuluh < 0 ? '-' : '');
        $mutlak = abs($persepuluh);

        return $tanda . intdiv($mutlak, 10) . '.' . ($mutlak % 10);
    }

    /**
     * Nilai tersimpan yang sah (hasil `urai()`)?
     */
    public static function sah(mixed $nilai): bool
    {
        return is_string($nilai) && $nilai !== '' && self::urai($nilai)['nilai'] === $nilai;
    }

    /**
     * Baca kolom `babak.angin_seri`; rusak atau kosong = `[]`.
     *
     * @return array<int, string> nomor heat => angin
     */
    public static function bacaSeri(mixed $json): array
    {
        $data = is_string($json) && $json !== '' ? json_decode($json, true) : null;
        $seri = [];

        foreach (is_array($data) ? $data : [] as $n => $angin) {
            if (is_numeric($n) && (int) $n >= 1 && (int) $n <= 99 && self::sah($angin)) {
                $seri[(int) $n] = $angin;
            }
        }

        ksort($seri);

        return $seri;
    }

    /**
     * Isi kolom `babak.angin_seri`; `null` bila tidak ada angin.
     *
     * @param array<int, string|null> $seri nomor heat => angin
     */
    public static function tulisSeri(array $seri): ?string
    {
        $seri = array_filter($seri, static fn ($a): bool => is_string($a) && $a !== '');
        ksort($seri);

        return $seri === [] ? null : (string) json_encode(array_combine(array_map('strval', array_keys($seri)), array_values($seri)));
    }

    /**
     * Baca kolom `hasil.angin_percobaan`; rusak atau kosong = `null`.
     *
     * @return list<string|null>|null
     */
    public static function bacaPercobaan(mixed $json): ?array
    {
        $data = is_string($json) && $json !== '' ? json_decode($json, true) : null;

        if (! is_array($data) || $data === [] || count($data) > Percobaan::MAKSIMAL || ! array_is_list($data)) {
            return null;
        }

        foreach ($data as $angin) {
            if ($angin !== null && ! self::sah($angin)) {
                return null;
            }
        }

        return $data;
    }

    /**
     * Isi kolom `hasil.angin_percobaan`; `null` bila semua kosong.
     *
     * @param list<string|null>|null $angin
     */
    public static function tulisPercobaan(?array $angin): ?string
    {
        if ($angin === null || array_filter($angin, static fn ($a): bool => $a !== null) === []) {
            return null;
        }

        // Kosong di ujung tidak disimpan.
        while ($angin !== [] && end($angin) === null) {
            array_pop($angin);
        }

        return (string) json_encode(array_values($angin));
    }

    /**
     * Urai isian angin tiap lompatan, sepanjang `$jumlah` percobaan.
     *
     * @param array<array-key, mixed> $isian
     *
     * @return array{angin: list<string|null>|null, galat: string|null}
     */
    public static function uraiPercobaan(array $isian, int $jumlah): array
    {
        $isian = array_values($isian);
        $angin = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $urai = self::urai($isian[$i] ?? null);

            if ($urai['galat'] !== null) {
                return ['angin' => null, 'galat' => 'Angin percobaan ' . ($i + 1) . ': ' . $urai['galat']];
            }

            $angin[] = $urai['nilai'];
        }

        return ['angin' => array_filter($angin, static fn ($a): bool => $a !== null) === [] ? null : $angin, 'galat' => null];
    }

    /**
     * Teks angin tiap lompatan untuk isian dan tampilan, sepanjang `$jumlah`.
     *
     * @param list<string|null>|null $angin
     *
     * @return list<string>
     */
    public static function teks(?array $angin, int $jumlah): array
    {
        $teks = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $teks[] = (string) ($angin[$i] ?? '');
        }

        return $teks;
    }
}
