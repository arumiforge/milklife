<?php

namespace App\Libraries\Hasil;

/**
 * Bantuan mengurutkan peringkat dari prestasi (F15-27, K299). Tanpa basis
 * data; ada uji unit, dan kembarannya di peramban `aset/js/urut-peringkat.js`
 * diuji dengan contoh yang sama (`tests/_support/contoh-urut-peringkat.json`).
 *
 * Rekap wasit tetap hasil final (K197, K299): kelas ini hanya mengusulkan
 * peringkat untuk tombol **Isi peringkat dari prestasi** dan menemukan
 * peringkat isian yang berbeda dari urutan prestasi. Tidak ada yang disimpan
 * atau diubah di sini.
 *
 * Aturan usulan:
 * - nomor waktu: tercepat dulu; jarak, tinggi, poin, dan multi-lomba
 *   (total poin): terbesar dulu;
 * - DNS, DNF, DQ, dan NM tanpa peringkat; r berperingkat menurut prestasinya
 *   (`Peringkat::tanpaPeringkat()`);
 * - baris tanpa prestasi tidak diberi peringkat;
 * - waktu dibandingkan sampai seperseribu detik bila diisi (`ukuran()`);
 * - prestasi sama di nomor waktu diurutkan menurut Kedatangan bila semua
 *   baris yang sama itu punya Kedatangan; Kedatangan yang sama, atau ada
 *   yang kosong, berperingkat sama;
 * - Lompat Tinggi (baris dengan kunci `ketinggian`, K377): hitung mundur,
 *   yaitu best, lalu gagal paling sedikit di best, lalu total gagal paling
 *   sedikit (`LompatTinggi::ukuran()`); yang masih sama berperingkat sama,
 *   kecuali di peringkat 1–3: bila semua baris yang sama itu punya urutan
 *   **tanding ulang** (`tanding_ulang`, 1 = terbaik, K400), diurutkan
 *   menurutnya seperti Kedatangan; tanding ulang yang sama tetap sama.
 *   Baris yang boleh diberi tanding ulang (sama di 1–3 sebelum tanding
 *   ulang) ada di `ulang`;
 * - prestasi sama di nomor lain berperingkat sama (1, 2, 2, 4).
 * Baris yang berbagi peringkat usulan ditandai (`sama`) supaya wasit
 * memutuskan.
 *
 * Perbedaan (`beda()`): peringkat isian di luar rentang tempat kelompok
 * prestasinya, atau terbalik dengan baris lain. Prestasi sama yang diberi
 * peringkat berbeda bukan perbedaan; baris tanpa peringkat isian atau tanpa
 * usulan tidak dibandingkan; baris yang belum berprestasi melonggarkan
 * rentangnya.
 *
 *     $usul = UrutPeringkat::usul([
 *         11 => ['prestasi' => 1234, 'keterangan' => null, 'urutan_tiba' => 2],
 *         12 => ['prestasi' => 1201, 'keterangan' => null, 'urutan_tiba' => 1],
 *         13 => ['prestasi' => null, 'keterangan' => 'DNS', 'urutan_tiba' => null],
 *     ], JenisHasil::WAKTU);
 *     // ['peringkat' => [11 => 2, 12 => 1, 13 => null], 'rentang' => [11 => [2, 2], 12 => [1, 1]], 'sama' => []]
 */
final class UrutPeringkat
{
    /**
     * Pesan di atas daftar perbedaan, juga dipakai dialog di peramban.
     */
    public const JUDUL_BEDA = 'Peringkat berbeda dari urutan prestasi:';

    /**
     * Tanda di kartu yang berbagi peringkat usulan.
     */
    public const TANDA_SAMA = 'Prestasi sama, tentukan peringkatnya.';

    /**
     * Tanda di kartu Lompat Tinggi yang sama di peringkat 1–3 (K400).
     */
    public const TANDA_ULANG = 'Prestasi sama di 3 besar. Isi urutan Tanding ulang: 1 untuk yang terbaik.';

    /**
     * Tanding ulang Lompat Tinggi (K400) hanya untuk prestasi sama yang
     * kelompoknya mulai di peringkat 1 sampai `TANDING_ULANG_SAMPAI`.
     */
    public const TANDING_ULANG_SAMPAI = 3;

    /**
     * Usulan peringkat satu kelompok baris (satu heat, atau satu babak bila
     * peringkatnya gabungan).
     *
     * @param array<int|string, array{prestasi?: int|null, seperseribu?: int|null, keterangan?: string|null, urutan_tiba?: int|null, tanding_ulang?: int|null}> $baris id => baris
     *
     * @return array{peringkat: array<int|string, int|null>, rentang: array<int|string, array{0: int, 1: int}>, sama: list<int|string>, ulang: list<int|string>}
     */
    public static function usul(array $baris, string $jenis): array
    {
        $waktu     = $jenis === JenisHasil::WAKTU;
        $peringkat = array_fill_keys(array_keys($baris), null);
        $dinilai   = [];

        foreach ($baris as $id => $b) {
            $ukuran = self::ukuran($b, $jenis);

            if ($ukuran !== null && ! Peringkat::tanpaPeringkat($b['keterangan'] ?? null)) {
                // Penentu prestasi sama: Kedatangan (waktu) atau tanding ulang (Lompat Tinggi, K400).
                $tinggi    = ! $waktu && array_key_exists('ketinggian', $b);
                $dinilai[] = ['id' => $id, 'ukuran' => $ukuran, 'tinggi' => $tinggi, 'tiba' => self::angka($waktu ? ($b['urutan_tiba'] ?? null) : ($tinggi ? ($b['tanding_ulang'] ?? null) : null))];
            }
        }

        // Urutan stabil: prestasi, lalu penentu (kosong di belakang), lalu urutan baris.
        $urut = array_keys($dinilai);
        usort($urut, static function (int $a, int $b) use ($dinilai, $waktu): int {
            $x = $dinilai[$a];
            $y = $dinilai[$b];
            $banding = $waktu ? $x['ukuran'] <=> $y['ukuran'] : $y['ukuran'] <=> $x['ukuran'];

            if ($banding === 0) {
                $banding = ($x['tiba'] ?? PHP_INT_MAX) <=> ($y['tiba'] ?? PHP_INT_MAX);
            }

            return $banding !== 0 ? $banding : $a <=> $b;
        });

        $rentang = [];
        $hitung  = [];
        $ulang   = [];
        $jumlah  = count($urut);

        for ($i = 0; $i < $jumlah; $i++) {
            $kini = $dinilai[$urut[$i]];
            $awal = $i;

            while ($awal > 0 && $dinilai[$urut[$awal - 1]]['ukuran'] === $kini['ukuran']) {
                $awal--;
            }

            $akhir = $i;

            while ($akhir + 1 < $jumlah && $dinilai[$urut[$akhir + 1]]['ukuran'] === $kini['ukuran']) {
                $akhir++;
            }

            $sebelum = $i > $awal ? $dinilai[$urut[$i - 1]] : null;
            // Lompat Tinggi sama di peringkat 1–3 (K400): boleh tanding ulang.
            $bolehUlang = $kini['tinggi'] && $akhir > $awal && $awal < self::TANDING_ULANG_SAMPAI;

            if ($bolehUlang) {
                $ulang[] = $kini['id'];
            }

            // Waktu sama diurutkan menurut Kedatangan, Lompat Tinggi menurut tanding ulang,
            // hanya bila semua baris kelompok itu punya penentunya.
            $pakaiTiba = $waktu || $bolehUlang;

            for ($j = $awal; $pakaiTiba && $j <= $akhir; $j++) {
                $pakaiTiba = $dinilai[$urut[$j]]['tiba'] !== null;
            }

            if ($sebelum === null || ($pakaiTiba && $sebelum['tiba'] !== $kini['tiba'])) {
                $nilai = $i + 1;
            } else {
                // Prestasi sama: berperingkat sama dan ditandai.
                $nilai = $peringkat[$sebelum['id']];
            }

            $peringkat[$kini['id']] = $nilai;
            $rentang[$kini['id']]   = [$awal + 1, $akhir + 1];
            $hitung[$nilai]         = ($hitung[$nilai] ?? 0) + 1;
        }

        $sama = [];

        foreach ($urut as $i) {
            $id = $dinilai[$i]['id'];

            if ($hitung[$peringkat[$id]] > 1) {
                $sama[] = $id;
            }
        }

        return ['peringkat' => $peringkat, 'rentang' => $rentang, 'sama' => $sama, 'ulang' => $ulang];
    }

    /**
     * Baris yang peringkat isiannya berbeda dari urutan prestasi.
     *
     * Rentang tempat satu baris: dari 1 + banyak baris yang prestasinya lebih
     * baik, sampai banyak baris yang lebih baik atau sama, ditambah baris
     * yang belum berprestasi (bukan DNS/DNF/DQ/NM), karena tempatnya belum
     * diketahui: heat lain di babak gabungan yang belum diisi tidak membuat
     * peringatan palsu. Dua baris yang peringkatnya terbalik dari prestasinya
     * juga berbeda walau masing-masing masih di rentangnya (`dengan` = baris
     * pasangannya). Bila semua baris berprestasi, pemeriksaan rentang saja
     * sudah menemukan semua perbedaan.
     *
     * @param array<int|string, array<string, mixed>> $baris id => baris seperti `usul()`
     * @param array<int|string, int|null>             $diisi id => peringkat isian
     *
     * @return list<array{id: int|string, diisi: int, dari: int, sampai: int, dengan: int|string|null}>
     */
    public static function beda(array $baris, string $jenis, array $diisi): array
    {
        $usul  = self::usul($baris, $jenis);
        $belum = 0;
        $isi   = [];

        foreach ($baris as $id => $b) {
            if (! isset($usul['rentang'][$id])) {
                $belum += self::ukuran($b, $jenis) === null && ! Peringkat::tanpaPeringkat($b['keterangan'] ?? null) ? 1 : 0;

                continue;
            }

            $nilai = self::angka($diisi[$id] ?? null);

            if ($nilai !== null) {
                $isi[$id] = $nilai;
            }
        }

        $hasil = [];

        foreach ($isi as $id => $nilai) {
            [$dari, $sampai] = $usul['rentang'][$id];

            if ($nilai < $dari || $nilai > $sampai + $belum) {
                $hasil[$id] = ['id' => $id, 'diisi' => $nilai, 'dari' => $dari, 'sampai' => $sampai + $belum, 'dengan' => null];
            }
        }

        // Peringkat terbalik: prestasi lebih baik tetapi peringkat sama atau lebih besar.
        // Baris yang sudah di luar rentangnya tidak ikut, supaya pasangannya tidak ikut disebut.
        $diLuar = $hasil;

        foreach ($isi as $x => $nilaiX) {
            foreach ($isi as $y => $nilaiY) {
                if (! isset($diLuar[$x]) && ! isset($diLuar[$y]) && $usul['rentang'][$x][1] < $usul['rentang'][$y][0] && $nilaiX >= $nilaiY) {
                    foreach ([[$x, $y], [$y, $x]] as [$ini, $lawan]) {
                        $hasil[$ini] ??= ['id' => $ini, 'diisi' => $isi[$ini], 'dari' => $usul['rentang'][$ini][0], 'sampai' => $usul['rentang'][$ini][1] + $belum, 'dengan' => $lawan];
                    }
                }
            }
        }

        $hasil = array_values($hasil);
        usort($hasil, static fn (array $a, array $b): int => [$a['dari'], $a['diisi']] <=> [$b['dari'], $b['diisi']]);

        return $hasil;
    }

    /**
     * Perbedaan peringkat di hasil satu babak yang sudah tersimpan, per heat
     * atau gabungan semua heat. `$hanyaSeri` membatasi baris yang dilaporkan
     * (Isian wasit menyimpan satu heat), tetapi urutannya tetap dihitung dari
     * semua heat bila peringkatnya gabungan.
     *
     * @param list<array<string, mixed>> $hasil `HasilLomba::hasilBabak()`
     *
     * @return list<array{id: int, nama: string, diisi: int, dari: int, sampai: int, dengan: string|null}>
     */
    public static function bedaBabak(array $hasil, string $jenis, bool $gabungan, ?int $hanyaSeri = null): array
    {
        $kelompok = [];
        $nama     = [];

        foreach ($hasil as $h) {
            $seri = (int) ($h['seri'] ?? 0);

            if (! $gabungan && $hanyaSeri !== null && $seri !== $hanyaSeri) {
                continue;
            }

            $kelompok[$gabungan ? 0 : $seri][$h['id']] = $h;
            $nama[$h['id']] = ['nama' => IsianWasit::namaBaris($h), 'seri' => $seri];
        }

        ksort($kelompok);
        $daftar = [];

        foreach ($kelompok as $baris) {
            foreach (self::beda($baris, $jenis, array_column($baris, 'peringkat', 'id')) as $b) {
                if ($hanyaSeri === null || $nama[$b['id']]['seri'] === $hanyaSeri) {
                    $daftar[] = ['id' => (int) $b['id'], 'nama' => $nama[$b['id']]['nama'], 'dengan' => $b['dengan'] === null ? null : $nama[$b['dengan']]['nama']] + $b;
                }
            }
        }

        return $daftar;
    }

    /**
     * Pesan perbedaan untuk pemberitahuan sesudah simpan, `null` bila tidak ada:
     * "Peringkat berbeda dari urutan prestasi: BIB 012 Budi (diisi 3, menurut prestasi 2); …"
     *
     * @param list<array{nama: string, diisi: int, dari: int, sampai: int, dengan: string|null}> $beda `bedaBabak()`
     */
    public static function pesan(array $beda): ?string
    {
        if ($beda === []) {
            return null;
        }

        $bagian = array_map(static fn (array $b): string => $b['nama'] . ' (' . self::teksBeda($b['diisi'], $b['dari'], $b['sampai'], $b['dengan']) . ')', $beda);

        return self::JUDUL_BEDA . ' ' . implode('; ', $bagian) . '. Hasil tetap tersimpan seperti diisi. Bila keliru, betulkan peringkatnya lalu simpan lagi.';
    }

    /**
     * "diisi 3, menurut prestasi 2", ditambah "terbalik dengan BIB 014 Citra"
     * untuk peringkat yang terbalik dengan baris lain. Kembarannya di
     * peramban `UrutPeringkat.teksBeda()`.
     */
    public static function teksBeda(int $diisi, int $dari, int $sampai, ?string $dengan): string
    {
        return 'diisi ' . $diisi . ', menurut prestasi ' . self::teksRentang($dari, $sampai) . ($dengan === null ? '' : ', terbalik dengan ' . $dengan);
    }

    /**
     * "2", atau "2–3" untuk prestasi sama.
     */
    public static function teksRentang(int $dari, int $sampai): string
    {
        return $dari === $sampai ? (string) $dari : $dari . '–' . $sampai;
    }

    /**
     * Ukuran pembanding satu baris, `null` bila tanpa prestasi. Waktu dalam
     * seperseribu detik: seperseribu bila diisi, selain itu perseratus × 10.
     *
     * @param array<string, mixed> $b
     */
    public static function ukuran(array $b, string $jenis): ?int
    {
        $prestasi = self::angka($b['prestasi'] ?? null);

        if ($prestasi === null) {
            return null;
        }

        if ($jenis !== JenisHasil::WAKTU) {
            // Lompat Tinggi (K377): hitung mundur dari tanda O/X tiap ketinggian.
            if (array_key_exists('ketinggian', $b)) {
                return LompatTinggi::ukuran($prestasi, self::tanda($b['ketinggian']));
            }

            return $prestasi;
        }

        return self::angka($b['seperseribu'] ?? null) ?? $prestasi * 10;
    }

    /**
     * Tanda Lompat Tinggi satu baris: sentimeter => tanda, atau `null`.
     *
     * @return array<int, string>|null
     */
    private static function tanda(mixed $ketinggian): ?array
    {
        if (! is_array($ketinggian)) {
            return null;
        }

        $tanda = [];

        foreach ($ketinggian as $cm => $t) {
            if (is_numeric($cm) && is_string($t)) {
                $tanda[(int) $cm] = $t;
            }
        }

        return $tanda === [] ? null : $tanda;
    }

    private static function angka(mixed $nilai): ?int
    {
        if (is_int($nilai)) {
            return $nilai > 0 ? $nilai : null;
        }

        return is_string($nilai) && preg_match('/^\d{1,9}$/D', $nilai) === 1 && (int) $nilai > 0 ? (int) $nilai : null;
    }
}
