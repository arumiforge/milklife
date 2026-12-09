<?php

namespace App\Libraries\Hasil;

/**
 * Sakelar isi dokumen hasil (F17-27, K351), diatur di Pengaturan > Hasil:
 * tanda CR dan teks "Peringkat gabungan semua heat" bisa dimatikan di
 * dokumen (Buku Hasil, PDF dan Excel hasil nomor, daftar heat PDF, Rekap UPP
 * PDF). Halaman web dan videotron tetap menampilkannya.
 *
 *     DokumenHasil::tandaRekor();              // bawaan true
 *     DokumenHasil::simpan(false, true);
 *     DokumenHasil::bersihkan($dataBukuHasil);  // data Buku Hasil untuk dokumen
 */
final class DokumenHasil
{
    /**
     * Awal teks peringkat gabungan di Buku Hasil dan daftar heat.
     */
    public const AWAL_GABUNGAN = 'Peringkat gabungan semua ';

    public static function tandaRekor(): bool
    {
        return (bool) (setting('DokumenHasil.tanda_rekor') ?? true);
    }

    public static function teksGabungan(): bool
    {
        return (bool) (setting('DokumenHasil.teks_gabungan') ?? true);
    }

    public static function simpan(bool $tandaRekor, bool $teksGabungan): void
    {
        setting('DokumenHasil.tanda_rekor', $tandaRekor);
        setting('DokumenHasil.teks_gabungan', $teksGabungan);
    }

    /**
     * Data Buku Hasil (`BukuHasil::data()`) untuk dokumen menurut sakelar:
     * kolom `rekor` dikosongkan dan judul "Peringkat gabungan semua …"
     * dihapus bila sakelarnya mati. Murni selain membaca sakelar.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function bersihkan(array $data, ?bool $tandaRekor = null, ?bool $teksGabungan = null): array
    {
        $tandaRekor   ??= self::tandaRekor();
        $teksGabungan ??= self::teksGabungan();

        if ($tandaRekor && $teksGabungan) {
            return $data;
        }

        $kosongkan = static function (array $isi) use (&$kosongkan): array {
            foreach ($isi as $k => $v) {
                if ($k === 'rekor' && is_string($v)) {
                    $isi[$k] = '';
                } elseif (is_array($v)) {
                    $isi[$k] = $kosongkan($v);
                }
            }

            return $isi;
        };

        foreach ((array) ($data['event'] ?? []) as $i => $e) {
            foreach ((array) ($e['babak'] ?? []) as $j => $b) {
                if (! $teksGabungan && is_string($b['gabungan'] ?? null) && str_starts_with($b['gabungan'], self::AWAL_GABUNGAN)) {
                    $b['gabungan'] = '';
                }

                $data['event'][$i]['babak'][$j] = $tandaRekor ? $b : $kosongkan($b);
            }
        }

        return $data;
    }
}
