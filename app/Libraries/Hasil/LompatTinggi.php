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
 * Format khusus Lompat Tinggi (F17-49, K377):
 * - Per nomor **Banyak ketinggian** (`nomor_lomba.jumlah_ketinggian`, 3–10,
 *   kosong 8) dan **Percobaan per ketinggian**
 *   (`nomor_lomba.percobaan_ketinggian`, 1–5, kosong 3):
 *   `jumlahKetinggian()`, `percobaanKetinggian()`.
 * - Isian wasit mengirim kotak per percobaan (`O`, `X`, atau kosong; juga
 *   `○` dan `✕` dari tampilan): `uraiTanda()` menerima daftar kotak dan
 *   memadatkannya (`['X', '', 'O']` => `XO`). Tanda lama berupa teks (`XXO`,
 *   `P`, `XP`) tetap terbaca.
 * - **Best** = ketinggian tertinggi yang berhasil (`terbaik()`), menjadi
 *   prestasi. **Hitung mundur** (`ukuran()`): best tertinggi, lalu gagal
 *   paling sedikit di ketinggian best, lalu total gagal paling sedikit
 *   sampai ketinggian best; sama semua = peringkat sama. Dipakai
 *   `UrutPeringkat::ukuran()` (dan kembarannya di `urut-peringkat.js`).
 * - Tanpa O dan gagal sebanyak percobaan per ketinggian = NM (`semuaGagal()`).
 *
 *     LompatTinggi::uraiDaftar('1,10 1,15 120');      // ['ketinggian' => [110, 115, 120], 'galat' => null]
 *     LompatTinggi::uraiTanda('xo');                  // ['tanda' => 'XO', 'galat' => null]
 *     LompatTinggi::uraiTanda(['X', '', '○']);        // ['tanda' => 'XO', 'galat' => null]
 *     LompatTinggi::urai([110 => 'o', 115 => 'xxx'], [110, 115]);
 *     // ['ketinggian' => [110 => 'O', 115 => 'XXX'], 'galat' => null]
 *     LompatTinggi::terbaik([110 => 'O', 115 => 'XO', 120 => 'XXX']);     // 115
 *     LompatTinggi::ukuran(115, [110 => 'O', 115 => 'XO', 120 => 'XXX']); // 1150000 - 1 × 100 - 1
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
     * Banyak ketinggian (kolom) per nomor (K377): kosong = bawaan.
     */
    public const KOLOM_BAWAAN   = 8;
    public const KOLOM_MINIMAL  = 3;
    public const KOLOM_MAKSIMAL = 10;

    /**
     * Percobaan per ketinggian per nomor (K377): kosong = bawaan.
     */
    public const PERCOBAAN_BAWAAN   = 3;
    public const PERCOBAAN_MAKSIMAL = 5;

    /**
     * Pengali ukuran hitung mundur: best × `SKALA` - gagal di best × 100 - total gagal.
     */
    public const SKALA = 10000;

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
     * Banyak ketinggian (kolom) nomor ini: `jumlah_ketinggian` bila 3–10, selain itu 8.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()` atau baris `nomor_lomba`
     */
    public static function jumlahKetinggian(array $nomor): int
    {
        $n = $nomor['jumlah_ketinggian'] ?? null;

        return is_numeric($n) && (int) $n >= self::KOLOM_MINIMAL && (int) $n <= self::KOLOM_MAKSIMAL ? (int) $n : self::KOLOM_BAWAAN;
    }

    /**
     * Percobaan per ketinggian nomor ini: `percobaan_ketinggian` bila 1–5, selain itu 3.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()` atau baris `nomor_lomba`
     */
    public static function percobaanKetinggian(array $nomor): int
    {
        $n = $nomor['percobaan_ketinggian'] ?? null;

        return is_numeric($n) && (int) $n >= 1 && (int) $n <= self::PERCOBAAN_MAKSIMAL ? (int) $n : self::PERCOBAAN_BAWAAN;
    }

    /**
     * Urai kepala kolom ketinggian dari Isian wasit (K377): satu isian per
     * kolom, sentimeter (`110`) atau meter (`1,10`), kosong boleh. Yang terisi
     * harus naik dari kiri ke kanan.
     *
     * @param array<array-key, mixed> $isian kolom => teks
     *
     * @return array{kolom: array<int, int|null>, galat: string|null} kolom => sentimeter atau null
     */
    public static function uraiKolom(array $isian): array
    {
        $kolom = [];
        $lalu  = null;

        foreach (array_values($isian) as $i => $teks) {
            $teks = is_scalar($teks) ? trim((string) $teks) : '';

            if ($teks === '') {
                $kolom[$i] = null;

                continue;
            }

            $cm = self::uraiTinggi($teks);

            if ($cm === null) {
                return ['kolom' => [], 'galat' => 'Ketinggian kolom ' . ($i + 1) . ' "' . $teks . '" belum benar. Tulis sentimeter seperti 110, antara ' . self::TERENDAH . ' dan ' . self::TERTINGGI . '.'];
            }

            if ($lalu !== null && $cm <= $lalu) {
                return ['kolom' => [], 'galat' => 'Ketinggian harus naik dari kiri ke kanan: ' . $cm . ' cm di kolom ' . ($i + 1) . ' tidak lebih tinggi dari ' . $lalu . ' cm sebelumnya.'];
            }

            $kolom[$i] = $cm;
            $lalu      = $cm;
        }

        if (count(array_filter($kolom, 'is_int')) > self::MAKSIMAL) {
            return ['kolom' => [], 'galat' => 'Ketinggian paling banyak ' . self::MAKSIMAL . '.'];
        }

        return ['kolom' => $kolom, 'galat' => null];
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
     * Urai satu tanda: teks (`XXO`, `xo`, `P`; tanda lama) atau daftar kotak
     * percobaan dari Isian wasit (`['X', '', 'O']`, K377). Kotak kosong
     * dipadatkan; sesudah O tidak boleh ada percobaan lagi. Paling banyak
     * `$percobaan` percobaan. Kosong = `tanda` null tanpa galat.
     *
     * @return array{tanda: string|null, galat: string|null}
     */
    public static function uraiTanda(mixed $teks, int $percobaan = self::PERCOBAAN_BAWAAN): array
    {
        $n = max(1, min(self::PERCOBAAN_MAKSIMAL, $percobaan));

        if (is_array($teks)) {
            $sel  = array_map(static fn ($t): string => is_scalar($t) ? self::rapikan((string) $t) : '', array_values($teks));
            $teks = implode('', array_map(static fn (string $t): string => $t === 'P' ? '' : $t, $sel));

            if (preg_match('/^[OX]*$/D', $teks) !== 1) {
                return ['tanda' => null, 'galat' => 'Isi kotak percobaan dengan O (berhasil), X (gagal), atau kosongkan.'];
            }

            if (substr_count($teks, 'O') > 1 || str_contains(substr($teks, 0, -1), 'O')) {
                return ['tanda' => null, 'galat' => 'Sesudah O (berhasil) tidak ada percobaan lagi di ketinggian itu. Kosongkan kotak sesudah O.'];
            }
        } else {
            $teks = is_scalar($teks) ? self::rapikan((string) $teks) : '';
        }

        if ($teks === '') {
            return ['tanda' => null, 'galat' => null];
        }

        if (preg_match('/^(X{0,' . ($n - 1) . '}O|X{1,' . $n . '}|X{0,' . ($n - 1) . '}P)$/D', $teks) !== 1) {
            return ['tanda' => null, 'galat' => 'Tanda "' . $teks . '" belum benar. ' . ($n === self::PERCOBAAN_BAWAAN ? self::PETUNJUK_TANDA : 'Paling banyak ' . $n . ' percobaan: X gagal, diakhiri O bila berhasil, atau P bila lewat.')];
        }

        return ['tanda' => $teks, 'galat' => null];
    }

    /**
     * Teks tanda tanpa spasi, huruf besar: `0` dan `○` dibaca O, `×` dan `✕`
     * dibaca X, `-` dibaca P.
     */
    private static function rapikan(string $teks): string
    {
        $teks = str_replace([' ', '○', '◯', '×', '✕', '✗', '–', '—'], ['', 'O', 'O', 'X', 'X', 'X', '-', '-'], trim($teks));

        return strtr(strtoupper($teks), ['0' => 'O', '-' => 'P']);
    }

    /**
     * Kotak percobaan satu ketinggian untuk Isian wasit (K377): `XO` =>
     * `['X', 'O', '']`; P (lewat) menjadi kotak kosong. Sepanjang
     * `$percobaan`, atau sepanjang tandanya bila lebih panjang.
     *
     * @return list<string> tiap kotak `O`, `X`, atau `''`
     */
    public static function sel(?string $tanda, int $percobaan = self::PERCOBAAN_BAWAAN): array
    {
        $huruf = str_replace('P', '', (string) $tanda);
        $huruf = $huruf === '' ? [] : str_split($huruf);

        return array_pad($huruf, max($percobaan, count($huruf)), '');
    }

    /**
     * Best: ketinggian tertinggi yang berhasil (tanda berisi O), atau `null`.
     *
     * @param array<int, string>|null $tanda sentimeter => tanda
     */
    public static function terbaik(?array $tanda): ?int
    {
        $best = null;

        foreach ($tanda ?? [] as $cm => $t) {
            if (str_contains($t, 'O') && ($best === null || (int) $cm > $best)) {
                $best = (int) $cm;
            }
        }

        return $best;
    }

    /**
     * Gagal (X) di ketinggian best dan total gagal sampai ketinggian best
     * (semua gagal bila tanpa best), untuk hitung mundur.
     *
     * @param array<int, string>|null $tanda
     *
     * @return array{di_best: int, total: int}
     */
    public static function gagal(?array $tanda): array
    {
        $best  = self::terbaik($tanda);
        $total = 0;

        foreach ($tanda ?? [] as $cm => $t) {
            if ($best === null || (int) $cm <= $best) {
                $total += substr_count($t, 'X');
            }
        }

        return ['di_best' => $best === null ? 0 : substr_count((string) ($tanda[$best] ?? ''), 'X'), 'total' => $total];
    }

    /**
     * Ukuran pembanding hitung mundur (K377), makin besar makin baik:
     * best × `SKALA` - gagal di best × 100 - total gagal. Tanpa tanda
     * berhasil (prestasi lama yang diisi langsung) = prestasi × `SKALA`.
     * `null` bila tanpa best dan tanpa prestasi.
     *
     * @param array<int, string>|null $tanda
     */
    public static function ukuran(?int $prestasi, ?array $tanda): ?int
    {
        $best = self::terbaik($tanda);

        if ($best === null) {
            return $prestasi === null || $prestasi <= 0 ? null : $prestasi * self::SKALA;
        }

        $gagal = self::gagal($tanda);

        return $best * self::SKALA - $gagal['di_best'] * 100 - $gagal['total'];
    }

    /**
     * Tanpa lompatan berhasil dan gagal sebanyak percobaan per ketinggian
     * (tersisih)? Bila ya, keterangan NM dipilih otomatis (K377).
     *
     * @param array<int, string>|null $tanda
     */
    public static function semuaGagal(?array $tanda, int $percobaan = self::PERCOBAAN_BAWAAN): bool
    {
        if ($tanda === null || self::terbaik($tanda) !== null) {
            return false;
        }

        return substr_count(implode('', $tanda), 'X') >= max(1, $percobaan);
    }

    /**
     * Urai tanda satu atlet. Hanya ketinggian di daftar babak yang dibaca.
     * Semua kosong = `ketinggian` null.
     *
     * @param array<array-key, mixed> $isian     sentimeter => teks tanda atau daftar kotak percobaan
     * @param list<int>               $daftar    ketinggian babak
     * @param int                     $percobaan percobaan per ketinggian (K377)
     *
     * @return array{ketinggian: array<int, string>|null, galat: string|null}
     */
    public static function urai(array $isian, array $daftar, int $percobaan = self::PERCOBAAN_BAWAAN): array
    {
        $tanda = [];

        foreach ($daftar as $cm) {
            $urai = self::uraiTanda($isian[$cm] ?? $isian[(string) $cm] ?? null, $percobaan);

            if ($urai['galat'] !== null) {
                return ['ketinggian' => null, 'galat' => 'Tinggi ' . $cm . ' cm: ' . $urai['galat']];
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
            if (! is_numeric($cm) || (int) $cm < self::TERENDAH || (int) $cm > self::TERTINGGI || self::uraiTanda($t, self::PERCOBAAN_MAKSIMAL)['tanda'] !== $t) {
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
