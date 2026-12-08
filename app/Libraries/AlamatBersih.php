<?php

namespace App\Libraries;

/**
 * Penggal alamat bersih halaman tabel publik (F15-41, K307 butir 4, K312):
 * kelompok umur, putra/putri, nomor lomba, dan klasemen menjadi segmen jalur
 * seperti hari Jadwal (K266), misalnya `/peserta/ku-10/putri/2`,
 * `/hasil/ku-10`, `/hasil/klasemen/ku-8-dan-ku-10`, `/rekor/ku-12`.
 *
 * Penggal dibuat dari nama asli di basis data (bukan label Pengaturan >
 * Istilah), jadi alamat tidak berubah saat istilah web diganti.
 *
 *     AlamatBersih::penggal("Kanga's Escape putra"); // 'kangas-escape-putra'
 *     AlamatBersih::kelompokUmur('KU 10');            // 'ku-10'
 *     AlamatBersih::kelompokUmur('Terbuka');          // 'ku-terbuka'
 *     AlamatBersih::jenisKelamin('P');                // 'putri'
 */
final class AlamatBersih
{
    /**
     * Penggal jenis kelamin di alamat.
     */
    public const JENIS_KELAMIN = ['L' => 'putra', 'P' => 'putri'];

    /**
     * Huruf kecil, tanpa tanda petik, selain huruf dan angka menjadi `-`.
     */
    public static function penggal(string $teks): string
    {
        $teks = strtolower(str_replace(["'", '’', '`'], '', $teks));

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $teks), '-');
    }

    /**
     * Penggal kelompok umur, selalu berawalan `ku-` supaya bisa dikenali.
     */
    public static function kelompokUmur(string $nama): string
    {
        $penggal = self::penggal($nama);

        if ($penggal === '' || $penggal === 'ku') {
            return 'ku-lain';
        }

        return str_starts_with($penggal, 'ku-') ? $penggal : 'ku-' . $penggal;
    }

    /**
     * Penggal putra/putri dari kode `L`/`P`, atau `null`.
     */
    public static function jenisKelamin(?string $kode): ?string
    {
        return $kode === null ? null : (self::JENIS_KELAMIN[$kode] ?? null);
    }

    /**
     * Kode `L`/`P` dari penggal `putra`/`putri`, atau `null`.
     */
    public static function kodeJenisKelamin(string $penggal): ?string
    {
        $kode = array_search($penggal, self::JENIS_KELAMIN, true);

        return is_string($kode) ? $kode : null;
    }
}
