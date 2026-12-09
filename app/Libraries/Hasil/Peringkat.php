<?php

namespace App\Libraries\Hasil;

use App\Libraries\Istilah;

/**
 * Keterangan hasil dan aturan peringkat (F8-04, F11-05). Tanpa basis data; ada uji unit.
 *
 * Sejak K197 peringkat **diisi juri apa adanya**; sistem tidak menghitung
 * peringkat dan tidak memakai pemecah seri. Kelas ini hanya mengurus kode
 * keterangan:
 * - DNS, DNF, DQ, dan NM tidak berperingkat (`tanpaPeringkat()`); peringkat
 *   isian pada baris seperti itu dikosongkan saat disimpan.
 * - r (mundur, CR 25) tetap boleh berperingkat.
 * - NM dan r hanya untuk nomor jarak; pasal hanya untuk DQ.
 *
 *     Peringkat::keterangan('dns');     // 'DNS'
 *     Peringkat::tanpaPeringkat('r');   // false
 *     Peringkat::teks('DQ', 'TR16.8');  // 'DQ (TR16.8)'
 */
final class Peringkat
{
    /**
     * Keterangan hasil. Semua tanpa peringkat kecuali `TETAP_DINILAI`.
     * NM dan r (F11-05, CR 25) hanya untuk nomor lompat dan lempar.
     *
     * @var array<string, string> kode => arti
     */
    public const KETERANGAN = [
        'DNS' => 'Tidak start',
        'DNF' => 'Tidak finis',
        'DQ'  => 'Diskualifikasi',
        'NM'  => 'Tanpa lompatan atau lemparan sah',
        'r'   => 'Mundur',
    ];

    /**
     * Keterangan yang tetap boleh berperingkat (F11-05).
     */
    public const TETAP_DINILAI = ['r'];

    /**
     * Keterangan khusus nomor lompat dan lempar (jenis hasil jarak, F11-05).
     */
    public const HANYA_JARAK = ['NM', 'r'];

    /**
     * Panjang paling banyak pasal diskualifikasi, misalnya `TR16.8` (F11-05).
     */
    public const PANJANG_PASAL = 12;

    /**
     * Keterangan yang sah (huruf besar-kecil tidak dibedakan, ditulis sesuai
     * `KETERANGAN`), atau `null` untuk kosong dan isian lain.
     */
    public static function keterangan(mixed $nilai): ?string
    {
        $nilai = is_string($nilai) ? strtoupper(trim($nilai)) : '';

        foreach (array_keys(self::KETERANGAN) as $kode) {
            if (strtoupper($kode) === $nilai) {
                return $kode;
            }
        }

        return null;
    }

    /**
     * Keterangan ini menghapus peringkat? (DNS, DNF, DQ, NM; bukan r atau kosong)
     */
    public static function tanpaPeringkat(?string $keterangan): bool
    {
        $kode = self::keterangan($keterangan);

        return $kode !== null && ! in_array($kode, self::TETAP_DINILAI, true);
    }

    /**
     * Pasal diskualifikasi yang dirapikan (spasi ganda dibuang), `null` bila
     * kosong, atau `false` bila terlalu panjang atau memuat tanda lain selain
     * huruf, angka, titik, koma, garis miring, tanda hubung, dan kurung.
     */
    public static function pasal(mixed $nilai): string|false|null
    {
        $teks = is_string($nilai) ? trim((string) preg_replace('/\s+/u', ' ', $nilai)) : '';

        if ($teks === '') {
            return null;
        }

        return mb_strlen($teks) <= self::PANJANG_PASAL && preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .,\/()\-]*$/uD', $teks) === 1 ? $teks : false;
    }

    /**
     * Pilihan keterangan untuk isian sesuai jenis hasil nomor: NM dan r hanya
     * untuk nomor jarak (F11-05).
     *
     * @return array<string, string> kode => arti
     */
    public static function pilihan(string $jenis): array
    {
        return $jenis === JenisHasil::JARAK ? self::KETERANGAN : array_diff_key(self::KETERANGAN, array_flip(self::HANYA_JARAK));
    }

    /**
     * Jenis hasil untuk pilihan keterangan satu nomor: nomor yang diisi per
     * percobaan (jarak, juga komponen Trilomba jarak, F17-11) memakai
     * keterangan nomor jarak (NM dan r).
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     */
    public static function jenisKeterangan(array $nomor): string
    {
        return Percobaan::dipakai($nomor) ? JenisHasil::JARAK : (string) ($nomor['jenis_hasil'] ?? '');
    }

    /**
     * Arti kode keterangan untuk keterangan halaman dan PDF hasil satu nomor.
     * NM dan r hanya disebut di nomor jarak (F11-05).
     */
    public static function legenda(string $jenis, string $label = 'web'): string
    {
        $k = static fn (string $kode): string => Istilah::kode($kode, $label);

        return $k('DNS') . ' = tidak start, ' . $k('DNF') . ' = tidak finis, ' . $k('DQ') . ' = diskualifikasi.'
            . ($jenis === JenisHasil::JARAK ? ' ' . $k('NM') . ' = tanpa lompatan atau lemparan sah, r = mundur (prestasi sebelum mundur tetap dinilai).' : '');
    }

    /**
     * Isi sel prestasi (K298): prestasi, lalu kode keterangan bila ada, dalam
     * satu sel: "9,42", "DNS", "DQ (TR16.8)", "3,45 r". CR tidak ikut; CR
     * di kolom sendiri.
     */
    public static function prestasiKode(string $prestasi, ?string $keterangan, ?string $pasal = null, string $label = 'web'): string
    {
        return trim($prestasi . ' ' . self::teks($keterangan, $pasal, $label));
    }

    /**
     * Teks keterangan untuk tampilan: kode, ditambah pasal untuk DQ, misalnya
     * `DQ (TR16.8)`. Kosong bila tanpa keterangan. Kode memakai istilah
     * (`Istilah::kode()`, F15-13); `$label` = `web` atau `laporan`.
     */
    public static function teks(?string $keterangan, ?string $pasal = null, string $label = 'web'): string
    {
        if ($keterangan === null || $keterangan === '') {
            return '';
        }

        $kode = Istilah::kode($keterangan, $label);

        return $keterangan === 'DQ' && $pasal !== null && $pasal !== '' ? $kode . ' (' . $pasal . ')' : $kode;
    }
}
