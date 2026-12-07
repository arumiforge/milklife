<?php

namespace App\Libraries\Hasil;

/**
 * Tabel ketinggian Lompat Tinggi untuk laporan Buku Hasil (F15-14, K274
 * butir 3), murni tanpa basis data.
 *
 * - **Daftar ketinggian per babak** (`babak.ketinggian`): sentimeter, naik,
 *   misalnya `[110,115,120]`. Diisi wasit di Isian wasit.
 * - **Tanda per atlet per ketinggian** (`hasil.ketinggian`): `O` (berhasil
 *   percobaan pertama), `XO`, `XXO`, `XXX` (gagal tiga kali), `X` dan `XX`
 *   (gagal lalu tidak melompat lagi di tinggi itu), `P` (lewat), `XP`,
 *   `XXP` (gagal lalu lewat ke tinggi berikutnya). `-` dibaca `P`, angka 0
 *   dibaca `O`.
 *
 * Prestasi tetap diisi juri (K197, K146): sistem hanya menyimpan dan
 * menampilkan tanda, tidak menghitung prestasi atau peringkat.
 *
 *     LompatTinggi::uraiDaftar('1,10 1,15 120');      // ['ketinggian' => [110, 115, 120], 'galat' => null]
 *     LompatTinggi::uraiTanda('xo');                  // ['tanda' => 'XO', 'galat' => null]
 *     LompatTinggi::urai([110 => 'o', 115 => 'xxx'], [110, 115]);
 *     // ['ketinggian' => [110 => 'O', 115 => 'XXX'], 'galat' => null]
 *     LompatTinggi::tulisTinggi(115);                 // '1,15'
 */
final class LompatTinggi
{
    /**
     * Banyak ketinggian paling banyak dalam satu babak.
     */
    public const MAKSIMAL = 40;

    /**
     * Ketinggian yang diterima (sentimeter).
     */
    public const TERENDAH  = 30;
    public const TERTINGGI = 300;

    public const PETUNJUK_TANDA = 'Tulis O (berhasil), XO, XXO, XXX, X, XX, atau P (lewat), atau kosongkan.';

    /**
     * Nomor ini Lompat Tinggi? Nomor jarak yang namanya memuat "Lompat Tinggi".
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     */
    public static function adalah(array $nomor): bool
    {
        return ($nomor['jenis_hasil'] ?? null) === JenisHasil::JARAK
            && str_contains(mb_strtolower((string) ($nomor['nama'] ?? '')), 'lompat tinggi');
    }

    /**
     * Urai daftar ketinggian dari isian wasit: dipisah spasi, titik koma,
     * atau baris baru; tiap tinggi dalam meter (`1,15`, `1.15`) atau
     * sentimeter (`115`). Hasil diurutkan naik tanpa yang ganda.
     *
     * @return array{ketinggian: list<int>, galat: string|null}
     */
    public static function uraiDaftar(string $teks): array
    {
        $bagian = preg_split('/[\s;]+/u', trim($teks), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tinggi = [];

        foreach ($bagian as $b) {
            $cm = self::uraiTinggi($b);

            if ($cm === null) {
                return ['ketinggian' => [], 'galat' => 'Ketinggian "' . $b . '" belum benar. Tulis dalam meter seperti 1,15 atau sentimeter seperti 115, antara ' . self::tulisTinggi(self::TERENDAH) . ' dan ' . self::tulisTinggi(self::TERTINGGI) . ' m, dipisah spasi.'];
            }

            $tinggi[$cm] = $cm;
        }

        if (count($tinggi) > self::MAKSIMAL) {
            return ['ketinggian' => [], 'galat' => 'Ketinggian paling banyak ' . self::MAKSIMAL . '.'];
        }

        sort($tinggi);

        return ['ketinggian' => $tinggi, 'galat' => null];
    }

    /**
     * Satu tinggi (meter berkoma atau sentimeter) menjadi sentimeter, atau `null`.
     */
    public static function uraiTinggi(string $teks): ?int
    {
        $teks = trim($teks);

        if (preg_match('/^(\d)[.,](\d{1,2})$/D', $teks, $m) === 1) {
            $cm = (int) $m[1] * 100 + (int) str_pad($m[2], 2, '0');
        } elseif (preg_match('/^\d{2,3}$/D', $teks) === 1) {
            $cm = (int) $teks;
        } else {
            return null;
        }

        return $cm >= self::TERENDAH && $cm <= self::TERTINGGI ? $cm : null;
    }

    /**
     * Tinggi sentimeter sebagai meter berkoma: 115 => "1,15".
     */
    public static function tulisTinggi(int $cm): string
    {
        return Prestasi::tulis($cm, JenisHasil::JARAK);
    }

    /**
     * Urai satu tanda. Kosong = `tanda` null tanpa galat.
     *
     * @return array{tanda: string|null, galat: string|null}
     */
    public static function uraiTanda(mixed $teks): array
    {
        $teks = is_scalar($teks) ? strtoupper(str_replace([' ', '×', '–', '—'], ['', 'X', '-', '-'], trim((string) $teks))) : '';
        $teks = strtr($teks, ['0' => 'O', '-' => 'P']);

        if ($teks === '') {
            return ['tanda' => null, 'galat' => null];
        }

        if (preg_match('/^(X{0,2}O|X{1,3}|X{0,2}P)$/D', $teks) !== 1) {
            return ['tanda' => null, 'galat' => 'Tanda "' . $teks . '" belum benar. ' . self::PETUNJUK_TANDA];
        }

        return ['tanda' => $teks, 'galat' => null];
    }

    /**
     * Urai tanda satu atlet. Hanya ketinggian di daftar babak yang dibaca.
     * Semua kosong = `ketinggian` null.
     *
     * @param array<array-key, mixed> $isian  sentimeter => teks tanda
     * @param list<int>               $daftar ketinggian babak
     *
     * @return array{ketinggian: array<int, string>|null, galat: string|null}
     */
    public static function urai(array $isian, array $daftar): array
    {
        $tanda = [];

        foreach ($daftar as $cm) {
            $urai = self::uraiTanda($isian[$cm] ?? $isian[(string) $cm] ?? null);

            if ($urai['galat'] !== null) {
                return ['ketinggian' => null, 'galat' => 'Tinggi ' . self::tulisTinggi($cm) . ' m: ' . $urai['galat']];
            }

            if ($urai['tanda'] !== null) {
                $tanda[$cm] = $urai['tanda'];
            }
        }

        return ['ketinggian' => $tanda === [] ? null : $tanda, 'galat' => null];
    }

    /**
     * Baca kolom `babak.ketinggian`; rusak atau kosong = `[]`.
     *
     * @return list<int>
     */
    public static function bacaDaftar(mixed $json): array
    {
        $data = is_string($json) && $json !== '' ? json_decode($json, true) : null;

        if (! is_array($data) || ! array_is_list($data) || count($data) > self::MAKSIMAL) {
            return [];
        }

        $tinggi = [];

        foreach ($data as $cm) {
            if (! is_int($cm) || $cm < self::TERENDAH || $cm > self::TERTINGGI) {
                return [];
            }

            $tinggi[$cm] = $cm;
        }

        sort($tinggi);

        return $tinggi;
    }

    /**
     * Isi kolom `babak.ketinggian`; `null` bila kosong.
     *
     * @param list<int> $daftar
     */
    public static function tulisDaftar(array $daftar): ?string
    {
        return $daftar === [] ? null : (string) json_encode(array_values($daftar));
    }

    /**
     * Baca kolom `hasil.ketinggian`; rusak atau kosong = `null`.
     *
     * @return array<int, string>|null sentimeter => tanda, urut naik
     */
    public static function baca(mixed $json): ?array
    {
        $data = is_string($json) && $json !== '' ? json_decode($json, true) : null;

        if (! is_array($data) || $data === [] || count($data) > self::MAKSIMAL) {
            return null;
        }

        $tanda = [];

        foreach ($data as $cm => $t) {
            if (! is_numeric($cm) || (int) $cm < self::TERENDAH || (int) $cm > self::TERTINGGI || self::uraiTanda($t)['tanda'] !== $t) {
                return null;
            }

            $tanda[(int) $cm] = $t;
        }

        ksort($tanda);

        return $tanda;
    }

    /**
     * Isi kolom `hasil.ketinggian`; `null` bila kosong.
     *
     * @param array<int, string>|null $tanda
     */
    public static function tulis(?array $tanda): ?string
    {
        if ($tanda === null || $tanda === []) {
            return null;
        }

        ksort($tanda);

        return (string) json_encode(array_combine(array_map('strval', array_keys($tanda)), array_values($tanda)));
    }

    /**
     * Teks pendek tanda satu atlet untuk tampilan: "1,10 O · 1,15 XO · 1,20 XXX".
     *
     * @param array<int, string>|null $tanda
     */
    public static function ringkasan(?array $tanda): string
    {
        $teks = [];

        foreach ($tanda ?? [] as $cm => $t) {
            $teks[] = self::tulisTinggi($cm) . ' ' . $t;
        }

        return implode(' · ', $teks);
    }
}
