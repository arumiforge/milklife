<?php

namespace App\Libraries\Hasil;

/**
 * Percobaan nomor lompat/lempar (F9-09, K140 butir 7c). Tanpa basis data; ada uji unit.
 *
 * - Banyak percobaan diatur per nomor (`nomor_lomba.jumlah_percobaan`,
 *   1 sampai 10). Kosong = bawaan menurut nomor (`jumlahUntuk()`, K376):
 *   4 untuk nomor jarak, 3 untuk komponen Trilomba jarak.
 * - Tiap percobaan berisi jarak (sentimeter), `X` (gagal), `-` (lewat), atau
 *   kosong (belum diisi). Prestasi = jarak sah terbaik.
 * - Jarak sah diurutkan dari yang terjauh (`sah()`). Sejak K197 sistem
 *   tidak memakainya untuk memecah peringkat; peringkat diisi juri.
 *
 * - Semua percobaan X = keterangan NM otomatis (`semuaGagal()`, F11-05).
 *
 * - Komponen Trilomba (F17-11): nomor multi-lomba berisi tepat satu komponen
 *   jarak (Lompat Jauh, Tolak Peluru) juga memakai percobaan
 *   (`komponenJarak()`, `dipakai()`). Jarak sah terbaik menjadi prestasi
 *   komponen, lalu poinnya dicari di tabel skor.
 *
 * Disimpan di `hasil.percobaan` sebagai JSON, misalnya `[345,"X",350]`.
 *
 *     Percobaan::urai(['3,45', 'x', '3,50'], 3);
 *     // ['percobaan' => [345, 'X', 350], 'galat' => null]
 *     Percobaan::terbaik([345, 'X', 350]);     // 350
 *     Percobaan::sah([345, 'X', 350]);         // [350, 345]
 *     Percobaan::teks([345, 'X', null]);       // ['3,45', 'X', '']
 */
final class Percobaan
{
    /**
     * Banyak percobaan bila kolom kosong (K376): nomor jarak 4, komponen
     * Trilomba jarak 3.
     */
    public const BAWAAN          = 4;
    public const BAWAAN_TRILOMBA = 3;
    public const MAKSIMAL        = 10;

    public const GAGAL = 'X';
    public const LEWAT = '-';

    /**
     * Komponen jarak satu-satunya nomor multi-lomba (komponen Trilomba Lompat
     * Jauh atau Tolak Peluru, F17-11), atau `null` bila nomor bukan multi,
     * berisi lebih dari satu komponen, atau komponennya bukan jarak.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()` (`jenis_hasil`, `komponen`)
     *
     * @return array{kode: string, nama: string, jenis: string}|null
     */
    public static function komponenJarak(array $nomor): ?array
    {
        $komponen = ($nomor['jenis_hasil'] ?? null) === JenisHasil::MULTI && is_array($nomor['komponen'] ?? null) ? array_values($nomor['komponen']) : [];

        if (count($komponen) !== 1 || ! is_array($komponen[0]) || ($komponen[0]['jenis'] ?? null) !== JenisHasil::JARAK || ! is_string($komponen[0]['kode'] ?? null)) {
            return null;
        }

        return ['kode' => $komponen[0]['kode'], 'nama' => (string) ($komponen[0]['nama'] ?? $komponen[0]['kode']), 'jenis' => JenisHasil::JARAK];
    }

    /**
     * Nomor ini diisi per percobaan? Nomor jarak, atau komponen Trilomba
     * jarak (F17-11).
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     */
    public static function dipakai(array $nomor): bool
    {
        return ($nomor['jenis_hasil'] ?? null) === JenisHasil::JARAK || self::komponenJarak($nomor) !== null;
    }

    /**
     * Banyak percobaan yang berlaku dari isi kolom (kosong atau di luar batas = `$bawaan`).
     */
    public static function jumlah(mixed $nilai, int $bawaan = self::BAWAAN): int
    {
        return is_numeric($nilai) && (int) $nilai >= 1 && (int) $nilai <= self::MAKSIMAL ? (int) $nilai : $bawaan;
    }

    /**
     * Banyak percobaan bawaan nomor ini bila kolomnya kosong (K376):
     * komponen Trilomba jarak 3, selain itu 4.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()` (`jenis_hasil`, `komponen`)
     */
    public static function bawaan(array $nomor): int
    {
        return self::komponenJarak($nomor) !== null ? self::BAWAAN_TRILOMBA : self::BAWAAN;
    }

    /**
     * Banyak percobaan yang berlaku untuk satu nomor (K376): isi kolom
     * `jumlah_percobaan` bila 1 sampai `MAKSIMAL`, selain itu `bawaan()`.
     * Satu-satunya tempat angka bawaan dipakai; jangan menulis angka tetap.
     *
     *     Percobaan::jumlahUntuk(['jenis_hasil' => 'jarak', 'jumlah_percobaan' => null]); // 4
     *     Percobaan::jumlahUntuk(['jenis_hasil' => 'jarak', 'jumlah_percobaan' => 6]);    // 6
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()` atau baris yang memuat `jenis_hasil`, `komponen`, `jumlah_percobaan`
     */
    public static function jumlahUntuk(array $nomor): int
    {
        return self::jumlah($nomor['jumlah_percobaan'] ?? null, self::bawaan($nomor));
    }

    /**
     * Urai isian percobaan. Isian di luar `$jumlah` diabaikan. Semua kosong =
     * `percobaan` null (prestasi tidak dicatat).
     *
     * @param array<array-key, mixed> $isian
     *
     * @return array{percobaan: list<int|string|null>|null, galat: string|null}
     */
    public static function urai(array $isian, int $jumlah): array
    {
        $isian     = array_values($isian);
        $percobaan = [];
        $ada       = false;

        for ($i = 0; $i < $jumlah; $i++) {
            $teks = is_scalar($isian[$i] ?? null) ? trim(str_replace(' ', '', (string) $isian[$i])) : '';

            if ($teks === '') {
                $percobaan[] = null;

                continue;
            }

            $ada = true;

            if (in_array(mb_strtoupper($teks), ['X', '×'], true)) {
                $percobaan[] = self::GAGAL;

                continue;
            }

            if (in_array($teks, ['-', '–', '—'], true) || mb_strtoupper($teks) === 'P') {
                $percobaan[] = self::LEWAT;

                continue;
            }

            $nilai = Prestasi::urai($teks, JenisHasil::JARAK);

            if ($nilai['nilai'] === null) {
                return ['percobaan' => null, 'galat' => 'Percobaan ' . ($i + 1) . ': "' . $teks . '" belum benar. Tulis meter dengan koma, misalnya 3,45, atau X bila gagal dan - bila dilewati.'];
            }

            $percobaan[] = $nilai['nilai'];
        }

        return ['percobaan' => $ada ? $percobaan : null, 'galat' => null];
    }

    /**
     * Jarak sah, urut dari yang terjauh.
     *
     * @param list<int|string|null> $percobaan
     *
     * @return list<int>
     */
    public static function sah(array $percobaan): array
    {
        $sah = array_values(array_filter($percobaan, 'is_int'));
        rsort($sah);

        return $sah;
    }

    /**
     * Jarak sah terjauh, atau `null` bila tidak ada lompatan/lemparan sah.
     *
     * @param list<int|string|null> $percobaan
     */
    public static function terbaik(array $percobaan): ?int
    {
        return self::sah($percobaan)[0] ?? null;
    }

    /**
     * Semua percobaan sudah diisi dan tidak ada yang sah (setidaknya satu X,
     * sisanya X atau dilewati)? Bila ya, keterangan NM dipilih otomatis
     * (F11-05, CR 25).
     *
     * @param list<int|string|null>|null $percobaan
     */
    public static function semuaGagal(?array $percobaan, int $jumlah): bool
    {
        if ($percobaan === null || self::sah($percobaan) !== [] || ! in_array(self::GAGAL, $percobaan, true)) {
            return false;
        }

        return count(array_filter($percobaan, static fn ($p): bool => $p !== null)) >= $jumlah;
    }

    /**
     * Teks tiap percobaan untuk isian dan tampilan, sepanjang `$jumlah`
     * (atau sepanjang isinya bila `$jumlah` null).
     *
     * @param list<int|string|null>|null $percobaan
     *
     * @return list<string>
     */
    public static function teks(?array $percobaan, ?int $jumlah = null): array
    {
        $percobaan ??= [];
        $jumlah    ??= count($percobaan);
        $teks        = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $p      = $percobaan[$i] ?? null;
            $teks[] = is_int($p) ? Prestasi::tulis($p, JenisHasil::JARAK) : (string) $p;
        }

        return $teks;
    }

    /**
     * Baca kolom `hasil.percobaan`; rusak atau kosong = `null`.
     *
     * @return list<int|string|null>|null
     */
    public static function baca(mixed $json): ?array
    {
        if (! is_string($json) || $json === '') {
            return null;
        }

        $data = json_decode($json, true);

        if (! is_array($data) || $data === [] || count($data) > self::MAKSIMAL || ! array_is_list($data)) {
            return null;
        }

        $percobaan = [];

        foreach ($data as $p) {
            if (is_int($p) && $p > 0 && $p < Prestasi::BATAS[JenisHasil::JARAK]) {
                $percobaan[] = $p;
            } elseif ($p === self::GAGAL || $p === self::LEWAT || $p === null) {
                $percobaan[] = $p;
            } else {
                return null;
            }
        }

        return $percobaan;
    }

    /**
     * Isi kolom `hasil.percobaan`; `null` bila tidak ada percobaan.
     *
     * @param list<int|string|null>|null $percobaan
     */
    public static function tulis(?array $percobaan): ?string
    {
        return $percobaan === null || array_filter($percobaan, static fn ($p): bool => $p !== null) === [] ? null : (string) json_encode(array_values($percobaan));
    }
}
