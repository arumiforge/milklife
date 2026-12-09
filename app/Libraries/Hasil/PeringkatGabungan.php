<?php

namespace App\Libraries\Hasil;

/**
 * Peringkat gabungan semua heat atau kelompok dari prestasi (F17-07, K336),
 * murni tanpa basis data.
 *
 * Babak Heat dan lintasan atau Start bersama yang dibagi lebih dari satu heat
 * atau kelompok diurutkan dari prestasi terbaik semua heat, bukan dari
 * peringkat di heat masing-masing. Dipakai halaman Semua hasil babak di
 * panel, tabel gabungan di hasil publik dan Buku Hasil, videotron Hasil
 * gabungan, unduhan PDF dan Excel, dan urutan calon di Susun babak berikut.
 *
 * Aturan sama dengan tombol Isi peringkat dari prestasi (`UrutPeringkat`):
 * nomor waktu tercepat dulu, nomor lain terbesar dulu; DNS, DNF, DQ, dan NM
 * tanpa peringkat; r tetap berperingkat; baris tanpa prestasi belum
 * berperingkat. Kedatangan hanya berlaku di dalam satu heat, jadi waktu sama
 * dari heat berbeda berperingkat sama; waktu sama di heat yang sama
 * diurutkan menurut Kedatangan bila semuanya terisi.
 *
 * Babak berperingkat gabungan (`CaraStart::peringkatGabungan()`: Penyisihan,
 * Semi final, dan Final yang dibagi lebih dari satu heat atau kelompok)
 * menyimpan peringkat ini sebagai peringkat resmi
 * (`HasilLomba::simpanHasil()`); peringkat di heat diturunkan dari urutannya
 * (`pl_heat`, `BukuHasil::plHeat()`). Babak satu heat dan Lapangan tetap
 * memakai peringkat isian wasit (K197, K299).
 *
 *     PeringkatGabungan::berlaku('lintasan', 3);   // true
 *     PeringkatGabungan::hitung([
 *         ['id' => 1, 'seri' => 1, 'prestasi' => 1250, 'keterangan' => null, 'urutan_tiba' => 1],
 *         ['id' => 2, 'seri' => 2, 'prestasi' => 1210, 'keterangan' => null, 'urutan_tiba' => 1],
 *     ], JenisHasil::WAKTU);                       // [1 => 2, 2 => 1]
 */
final class PeringkatGabungan
{
    /**
     * Urutan baris tanpa peringkat di akhir daftar.
     *
     * @var list<string>
     */
    private const URUT_KODE = ['DNF', 'DQ', 'NM', 'DNS'];

    /**
     * Babak ini punya peringkat gabungan semua heat atau kelompok: Heat dan
     * lintasan atau Start bersama yang dibagi lebih dari satu.
     */
    public static function berlaku(?string $caraStart, int $jumlahSeri): bool
    {
        return CaraStart::peringkatGabungan(CaraStart::dari($caraStart), false, $jumlahSeri);
    }

    /**
     * Peringkat gabungan per baris.
     *
     * @param list<array<string, mixed>> $baris baris `HasilLomba::hasilBabak()` (cukup `id`, `seri`, `prestasi`, `seperseribu`, `keterangan`, `urutan_tiba`)
     *
     * @return array<int, int|null> id hasil => peringkat gabungan
     */
    public static function hitung(array $baris, string $jenis): array
    {
        $isian = [];
        $seri  = [];

        foreach ($baris as $b) {
            $id         = (int) $b['id'];
            $seri[$id]  = isset($b['seri']) ? (int) $b['seri'] : null;
            // Tanpa Kedatangan dulu: Kedatangan heat lain tidak bisa dibandingkan.
            $isian[$id] = ['prestasi' => $b['prestasi'] ?? null, 'seperseribu' => $b['seperseribu'] ?? null, 'keterangan' => $b['keterangan'] ?? null, 'urutan_tiba' => null];
        }

        $peringkat = UrutPeringkat::usul($isian, $jenis)['peringkat'];

        if ($jenis !== JenisHasil::WAKTU) {
            return $peringkat;
        }

        // Waktu sama di heat yang sama: diurutkan menurut Kedatangan (UrutPeringkat).
        $kelompok = [];

        foreach ($peringkat as $id => $nilai) {
            if ($nilai !== null) {
                $kelompok[$nilai][] = $id;
            }
        }

        foreach ($kelompok as $nilai => $ids) {
            if (count($ids) < 2 || count(array_unique(array_map(static fn (int $id): ?int => $seri[$id], $ids))) > 1) {
                continue;
            }

            $sama = [];

            foreach ($ids as $id) {
                $b         = self::cari($baris, $id);
                $sama[$id] = ['prestasi' => $b['prestasi'] ?? null, 'seperseribu' => $b['seperseribu'] ?? null, 'keterangan' => $b['keterangan'] ?? null, 'urutan_tiba' => $b['urutan_tiba'] ?? null];
            }

            foreach (UrutPeringkat::usul($sama, $jenis)['peringkat'] as $id => $urut) {
                $peringkat[$id] = $urut === null ? $nilai : $nilai + $urut - 1;
            }
        }

        return $peringkat;
    }

    /**
     * Semua baris urut peringkat gabungan, dengan `pg` (peringkat gabungan)
     * dan `pl_heat` (urutan di heatnya menurut peringkat tersimpan, seperti
     * kolom PL Buku Hasil). Baris tanpa peringkat di akhir: belum diisi,
     * lalu DNF, DQ, NM, DNS; sama peringkat urut heat lalu lintasan.
     *
     * @param list<array<string, mixed>> $baris baris `HasilLomba::hasilBabak()` (urut peringkat tersimpan)
     *
     * @return list<array<string, mixed>>
     */
    public static function urut(array $baris, string $jenis): array
    {
        $pg     = self::hitung($baris, $jenis);
        $plHeat = self::plHeat($baris);
        $hasil  = [];

        foreach ($baris as $b) {
            $hasil[] = ['pg' => $pg[(int) $b['id']] ?? null, 'pl_heat' => $plHeat[(int) $b['id']] ?? null] + $b;
        }

        usort($hasil, static fn (array $x, array $y): int => self::kunciUrut($x) <=> self::kunciUrut($y));

        return $hasil;
    }

    /**
     * Peringkat di heat tiap baris, diturunkan dari urutan peringkat
     * tersimpan di heat itu (kolom PL Buku Hasil, `BukuHasil::plHeat()`);
     * baris tanpa heat atau tanpa peringkat `null`.
     *
     * @param list<array<string, mixed>> $baris baris `HasilLomba::hasilBabak()` (urut peringkat tersimpan)
     *
     * @return array<int, int|null> id hasil => peringkat di heat
     */
    public static function plHeat(array $baris): array
    {
        $perHeat = [];

        foreach ($baris as $b) {
            $perHeat[$b['seri'] ?? 0][] = $b;
        }

        $hasil = [];

        foreach ($perHeat as $s => $isi) {
            usort($isi, static fn (array $x, array $y): int => ($x['peringkat'] ?? PHP_INT_MAX) <=> ($y['peringkat'] ?? PHP_INT_MAX));

            foreach (BukuHasil::plHeat($isi) as $b) {
                $hasil[(int) $b['id']] = $s === 0 ? null : $b['pl'];
            }
        }

        return $hasil;
    }

    /**
     * @param array<string, mixed> $b
     *
     * @return list<int|string>
     */
    private static function kunciUrut(array $b): array
    {
        $kode = Peringkat::keterangan($b['keterangan'] ?? null);
        $isi  = $b['pg'] !== null ? 0 : ($kode === null || ! Peringkat::tanpaPeringkat($kode) ? 1 : 2 + (int) array_search($kode, self::URUT_KODE, true));

        return [$isi, $b['pg'] ?? PHP_INT_MAX, $b['seri'] ?? PHP_INT_MAX, $b['lintasan'] ?? PHP_INT_MAX, (string) ($b['nomor_dada'] ?? ''), (string) ($b['nama'] ?? '')];
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return array<string, mixed>
     */
    private static function cari(array $baris, int $id): array
    {
        foreach ($baris as $b) {
            if ((int) $b['id'] === $id) {
                return $b;
            }
        }

        return [];
    }
}
