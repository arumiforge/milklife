<?php

namespace App\Libraries\Panel;

/**
 * Pilihan tujuan langkah Tahap dasbor (F18-03, K394): halaman panel berlabel
 * menurut menu (`MenuAdmin`), misalnya "BIB › Urutkan BIB", untuk isian
 * Tautan panel di `pengaturan/tahap_dasbor/_isian.php` dan label tujuan di
 * daftar langkah.
 *
 * Jalur yang tidak ada di menu tetap boleh lewat pilihan "Jalur lain"
 * (`LAIN`), lalu diperiksa `LangkahDasborModel::tautanSah()` seperti
 * sebelumnya; data lama tetap terbaca.
 */
final class TujuanLangkah
{
    /**
     * Nilai pilihan "Jalur lain" (isian jalur diketik sendiri).
     */
    public const LAIN = 'lain';

    /**
     * Halaman panel per kelompok menu, urut seperti sidebar: kelompok =>
     * [alamat => label]. Butir tanpa tab cukup labelnya ("Buku Acara"); tab
     * dan anak ditulis "Butir › Tab", kecuali tab yang labelnya sama dengan
     * butirnya ("Atlet"). Satu alamat hanya muncul sekali.
     *
     * @return array<string, array<string, string>>
     */
    public static function pilihan(): array
    {
        $hasil = [];
        $sudah = [];

        foreach (MenuAdmin::kelompok(MenuAdmin::hariLombaDulu()) as $kelompok => $semuaButir) {
            foreach ($semuaButir as $butir) {
                $halaman = MenuAdmin::anggota($butir);

                if (! in_array($butir['alamat'], array_column($halaman, 'alamat'), true)) {
                    array_unshift($halaman, ['label' => $butir['label'], 'alamat' => $butir['alamat']]);
                }

                foreach ($halaman as $satu) {
                    if (isset($sudah[$satu['alamat']])) {
                        continue;
                    }

                    $sudah[$satu['alamat']] = true;

                    $hasil[$kelompok][$satu['alamat']] = $satu['label'] === $butir['label']
                        ? $butir['label']
                        : $butir['label'] . ' › ' . $satu['label'];
                }
            }
        }

        return $hasil;
    }

    /**
     * Label tujuan untuk jalur tersimpan: label menu bila jalurnya (atau
     * jalurnya tanpa kueri dan jangkar) ada di menu, atau null.
     *
     * @param array<string, array<string, string>>|null $pilihan hasil `pilihan()`, supaya tidak dihitung ulang per baris
     */
    public static function label(string $tautan, ?array $pilihan = null): ?string
    {
        $tautan = ltrim(trim($tautan), '/');

        if ($tautan === '') {
            return null;
        }

        $semua = array_merge(...array_values($pilihan ?? self::pilihan()));
        $jalur = rtrim((string) preg_replace('/[?#].*\z/s', '', $tautan), '/');

        return $semua[$tautan] ?? $semua[$jalur] ?? null;
    }
}
