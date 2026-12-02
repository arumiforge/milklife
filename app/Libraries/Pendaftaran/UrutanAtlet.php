<?php

namespace App\Libraries\Pendaftaran;

/**
 * Urutan atlet di bukti pendaftaran, Cek Pendaftaran, dan rincian
 * pendaftaran di admin, termasuk anggota tiap regu (K207).
 *
 * 1. Kelompok umur menurut urutan di Pengaturan (`kelompok_umur.urutan`, lalu
 *    `id`; termuda dulu), sama seperti urutan kelompok umur di tempat lain.
 * 2. Putra (`L`) lalu putri (`P`).
 * 3. Nomor atlet (BIB) naik, dibandingkan sebagai angka (98 sebelum 105,
 *    105 sebelum 1002). Atlet tanpa nomor atlet, atau yang nomornya belum
 *    boleh tampil, di belakang atlet bernomor.
 * 4. Nama (tanpa membedakan huruf besar-kecil), lalu `id` atlet.
 *
 * Aturan murni tanpa basis data. Pemanggil menyusun kunci tiap baris:
 *
 *     $atlet = UrutanAtlet::urutkan($atlet, static fn (array $a): array => UrutanAtlet::kunci(
 *         [(int) $a['ku_urutan'], (int) $a['kelompok_umur_id']], $a['jenis_kelamin'], $a['nomor_dada'], $a['nama'], (int) $a['id'],
 *     ));
 *
 * Anggota regu memakai `urutkanRegu()`: inti dulu lalu cadangan (K105), di
 * dalamnya aturan yang sama. Urutan regu sendiri tidak diubah.
 *
 * @phpstan-type Kunci array{ku: list<int>, jenis_kelamin: int, nomor: string|null, nama: string, id: int}
 */
final class UrutanAtlet
{
    /**
     * Kunci urut satu atlet.
     *
     * @param list<int>       $kelompokUmur urutan kelompok umur, misalnya `[urutan, id]`
     * @param int|string|null $nomorDada    `null` atau kosong: tanpa nomor atlet (atau belum boleh tampil)
     *
     * @return Kunci
     */
    public static function kunci(array $kelompokUmur, ?string $jenisKelamin, int|string|null $nomorDada, ?string $nama, int $id = 0): array
    {
        $nomor = $nomorDada === null ? '' : trim((string) $nomorDada);

        return [
            'ku'            => array_values(array_map('intval', $kelompokUmur)),
            'jenis_kelamin' => $jenisKelamin === 'P' ? 1 : 0,
            'nomor'         => $nomor === '' ? null : $nomor,
            'nama'          => mb_strtoupper(trim((string) $nama)),
            'id'            => $id,
        ];
    }

    /**
     * Bandingkan dua kunci dari `kunci()`: negatif bila `$a` lebih dulu.
     *
     * @param Kunci $a
     * @param Kunci $b
     */
    public static function bandingkan(array $a, array $b): int
    {
        return ($a['ku'] <=> $b['ku'])
            ?: ($a['jenis_kelamin'] <=> $b['jenis_kelamin'])
            ?: self::bandingkanNomor($a['nomor'], $b['nomor'])
            ?: strcmp($a['nama'], $b['nama'])
            ?: ($a['id'] <=> $b['id']);
    }

    /**
     * Urutkan baris menurut kunci tiap baris. Baris yang kuncinya sama tetap
     * dalam urutan semula. Kunci larik tidak dipertahankan.
     *
     * @template T
     *
     * @param array<array-key, T>  $baris
     * @param callable(T): Kunci $kunci
     *
     * @return list<T>
     */
    public static function urutkan(array $baris, callable $kunci): array
    {
        $baris = array_values($baris);
        $kunciBaris = array_map($kunci, $baris);
        $urutan     = array_keys($baris);

        usort($urutan, static fn (int $x, int $y): int => self::bandingkan($kunciBaris[$x], $kunciBaris[$y]) ?: $x <=> $y);

        return array_map(static fn (int $i): mixed => $baris[$i], $urutan);
    }

    /**
     * Urutkan anggota satu regu: inti dulu lalu cadangan (K105), di dalam
     * masing-masing menurut `urutkan()`.
     *
     * @template T of array<string, mixed>
     *
     * @param array<array-key, T>  $anggota baris dengan `peran` (`inti`/`cadangan`)
     * @param callable(T): Kunci $kunci
     *
     * @return list<T>
     */
    public static function urutkanRegu(array $anggota, callable $kunci): array
    {
        $inti     = array_filter($anggota, static fn (array $a): bool => ($a['peran'] ?? Regu::INTI) === Regu::INTI);
        $cadangan = array_filter($anggota, static fn (array $a): bool => ($a['peran'] ?? Regu::INTI) !== Regu::INTI);

        return [...self::urutkan($inti, $kunci), ...self::urutkan($cadangan, $kunci)];
    }

    /**
     * Nomor atlet naik sebagai angka; tanpa nomor di belakang. Nomor yang
     * bukan angka saja dibandingkan secara alami.
     */
    private static function bandingkanNomor(?string $a, ?string $b): int
    {
        if ($a === null || $b === null) {
            return ($a === null) <=> ($b === null);
        }

        if (ctype_digit($a) && ctype_digit($b)) {
            $a = ltrim($a, '0');
            $b = ltrim($b, '0');

            // Panjang dulu, lalu teks: angka sepanjang apa pun tanpa meluap.
            return (strlen($a) <=> strlen($b)) ?: strcmp($a, $b);
        }

        return strnatcasecmp($a, $b);
    }
}
