<?php

namespace App\Libraries\Hasil;

/**
 * Aturan lolos ke babak berikutnya dari babak beberapa heat (F17-57, K406;
 * mengubah K371 untuk nomor yang punya aturan). Diatur panitia di
 * Pengaturan > Aturan lolos dan disimpan sebagai JSON di `LolosBabak.aturan`.
 *
 * Satu aturan:
 * - `nama`: sebutan untuk panitia;
 * - `kata`: kata di nama nomor, dipisah koma (misalnya "Lari"); kosong =
 *   semua nomor Heat dan lintasan berhasil waktu;
 * - `jarak_min`, `jarak_max`: jarak di nama nomor dalam meter ("Lari 60 m"
 *   = 60), `null` = tanpa batas; nomor yang namanya tanpa jarak hanya cocok
 *   dengan aturan tanpa batas jarak. Estafet ("4 × 100 m") tidak punya jarak;
 * - `babak`: babak tujuan, `Final`, `Semi final`, atau `lanjutan` (semua);
 * - `heat_min`, `heat_max`: banyak heat babak asal (`heat_max` `null` =
 *   tanpa batas atas);
 * - `juara`: banyak kedatangan teratas tiap heat yang lolos (Q);
 * - `waktu`: banyak waktu terbaik berikutnya dari gabungan semua heat (q),
 *   selain yang sudah lolos lewat kedatangan;
 * - `aktif`: aturan dipakai atau tidak (F17-60, K409); yang dimatikan tetap
 *   tersimpan tetapi dilewati.
 *
 * Sakelar utama `LolosBabak.aktif` (`aktif()`, F17-60, K409) mematikan semua
 * aturan sekaligus: Susun babak berikut, Isi ulang, Tambah babak, dan tanda
 * Q/q kembali ke waktu gabungan (K371).
 *
 * Aturan pertama yang cocok dan aktif dipakai (`pilih()`). Tanpa aturan yang cocok
 * babak beberapa heat tetap lolos dari waktu gabungan (K371). Sistem hanya
 * mengusulkan: panitia tetap mencentang di Susun babak berikut (K196).
 *
 *     AturanLolos::pilih(['nama' => 'Lari 100 m', 'jenis_hasil' => 'waktu'], 'Final', 3); // Q 2 + q 2
 *     AturanLolos::tentukan($baris, $aturan);  // ['Q' => […], 'q' => […], 'sama' => […], 'belum' => 0]
 */
final class AturanLolos
{
    public const BABAK = [
        'Final'      => 'Final',
        'Semi final' => 'Semi final',
        'lanjutan'   => 'Semua babak lanjutan',
    ];

    /**
     * Aturan panitia Seri 2 (K406): lari perorangan 60–400 m ke Final.
     * 2 heat = 3 pertama tiap heat + 2 waktu terbaik; 3 heat = 2 + 2;
     * 4 heat = 1 + 4; 5 heat = 1 + 3; 6 heat atau lebih = 8 waktu terbaik.
     *
     * @var list<array{nama: string, kata: string, jarak_min: int|null, jarak_max: int|null, babak: string, heat_min: int, heat_max: int|null, juara: int, waktu: int, aktif: bool}>
     */
    public const BAWAAN = [
        ['nama' => 'Final lari 60–400 m dari 2 heat', 'kata' => 'Lari', 'jarak_min' => 60, 'jarak_max' => 400, 'babak' => 'Final', 'heat_min' => 2, 'heat_max' => 2, 'juara' => 3, 'waktu' => 2, 'aktif' => true],
        ['nama' => 'Final lari 60–400 m dari 3 heat', 'kata' => 'Lari', 'jarak_min' => 60, 'jarak_max' => 400, 'babak' => 'Final', 'heat_min' => 3, 'heat_max' => 3, 'juara' => 2, 'waktu' => 2, 'aktif' => true],
        ['nama' => 'Final lari 60–400 m dari 4 heat', 'kata' => 'Lari', 'jarak_min' => 60, 'jarak_max' => 400, 'babak' => 'Final', 'heat_min' => 4, 'heat_max' => 4, 'juara' => 1, 'waktu' => 4, 'aktif' => true],
        ['nama' => 'Final lari 60–400 m dari 5 heat', 'kata' => 'Lari', 'jarak_min' => 60, 'jarak_max' => 400, 'babak' => 'Final', 'heat_min' => 5, 'heat_max' => 5, 'juara' => 1, 'waktu' => 3, 'aktif' => true],
        ['nama' => 'Final lari 60–400 m dari 6 heat atau lebih', 'kata' => 'Lari', 'jarak_min' => 60, 'jarak_max' => 400, 'babak' => 'Final', 'heat_min' => 6, 'heat_max' => null, 'juara' => 0, 'waktu' => 8, 'aktif' => true],
    ];

    public const NAMA_MAKSIMAL = 80;

    /** Batas isian Q dan q. */
    public const LOLOS_MAKSIMAL = 99;

    /** Batas isian jarak, meter. */
    public const JARAK_MAKSIMAL = 50000;

    /**
     * Aturan tersimpan urut prioritas; belum pernah disimpan = `BAWAAN`.
     *
     * @return list<array{nama: string, kata: string, jarak_min: int|null, jarak_max: int|null, babak: string, heat_min: int, heat_max: int|null, juara: int, waktu: int, aktif: bool}>
     */
    public static function semua(): array
    {
        $teks = (string) (setting('LolosBabak.aturan') ?? '');

        if (trim($teks) === '') {
            return self::BAWAAN;
        }

        $data = json_decode($teks, true);

        return is_array($data) ? self::periksa(array_map(self::keIsian(...), array_filter($data, 'is_array')))['aturan'] : self::BAWAAN;
    }

    /**
     * @param list<array<string, mixed>> $aturan hasil `periksa()`
     */
    public static function simpan(array $aturan): void
    {
        setting('LolosBabak.aturan', (string) json_encode(array_values($aturan), JSON_UNESCAPED_UNICODE));
    }

    /**
     * Sakelar utama aturan lolos (F17-60, K409); bawaan nyala.
     */
    public static function aktif(): bool
    {
        return (bool) (setting('LolosBabak.aktif') ?? true);
    }

    public static function simpanAktif(bool $aktif): void
    {
        setting('LolosBabak.aktif', $aktif);
    }

    /**
     * Aturan pertama yang cocok untuk nomor, jenis babak tujuan, dan banyak
     * heat babak asal, atau `null`. Hanya nomor berhasil waktu dengan Heat
     * dan lintasan, dari babak asal lebih dari satu heat. Aturan yang
     * dimatikan dilewati; aturan tersimpan (`$aturan` null) juga tidak
     * dipakai bila sakelar utama mati (K409).
     *
     * @param array<string, mixed>            $nomor  minimal `nama`, `jenis_hasil`; `cara_start` bila ada
     * @param list<array<string, mixed>>|null $aturan null = `semua()`
     *
     * @return array<string, mixed>|null
     */
    public static function pilih(array $nomor, string $jenisTujuan, int $jumlahHeat, ?array $aturan = null): ?array
    {
        if (($nomor['jenis_hasil'] ?? null) !== JenisHasil::WAKTU || $jumlahHeat < 2) {
            return null;
        }

        if (array_key_exists('cara_start', $nomor) && CaraStart::dari($nomor['cara_start']) !== CaraStart::LINTASAN) {
            return null;
        }

        if ($aturan === null && ! self::aktif()) {
            return null;
        }

        foreach ($aturan ?? self::semua() as $a) {
            if (($a['aktif'] ?? true) !== false && self::cocok($a, (string) ($nomor['nama'] ?? ''), $jenisTujuan, $jumlahHeat)) {
                return $a;
            }
        }

        return null;
    }

    /**
     * Cocokkah satu aturan? Murni.
     *
     * @param array<string, mixed> $a
     */
    public static function cocok(array $a, string $namaNomor, string $jenisTujuan, int $jumlahHeat): bool
    {
        if (($a['babak'] ?? 'lanjutan') !== 'lanjutan' && $a['babak'] !== $jenisTujuan) {
            return false;
        }

        if ($jumlahHeat < (int) ($a['heat_min'] ?? 2) || (($a['heat_max'] ?? null) !== null && $jumlahHeat > (int) $a['heat_max'])) {
            return false;
        }

        $min = $a['jarak_min'] ?? null;
        $max = $a['jarak_max'] ?? null;

        if ($min !== null || $max !== null) {
            $jarak = self::jarak($namaNomor);

            if ($jarak === null || ($min !== null && $jarak < (int) $min) || ($max !== null && $jarak > (int) $max)) {
                return false;
            }
        }

        $kata = AturanBagi::kata((string) ($a['kata'] ?? ''));

        if ($kata === []) {
            return true;
        }

        foreach ($kata as $k) {
            if (preg_match('/(?<![\p{L}\d])' . preg_quote($k, '/') . '(?![\p{L}\d])/iu', $namaNomor) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Jarak lari dari nama nomor dalam meter: "Lari 60 m" = 60, "Lari 1.500 m"
     * = 1500, "LARI 100M" = 100. Estafet ("4 × 100 m", "8x50 m") dan nama
     * tanpa jarak = `null`.
     */
    public static function jarak(string $nama): ?int
    {
        if (preg_match('/\d\s*[x×]\s*\d/iu', $nama) === 1) {
            return null;
        }

        if (preg_match('/(?<![\d.,])(\d{1,3}(?:\.\d{3})+|\d+)\s*(?:m|meter)(?![\p{L}])/iu', $nama, $cocok) !== 1) {
            return null;
        }

        return (int) str_replace('.', '', $cocok[1]);
    }

    /**
     * Siapa yang lolos menurut aturan, murni.
     *
     * - Q: kedatangan 1 sampai `juara` di tiap heat (`pl_heat`), hanya yang
     *   berperingkat (DNS, DNF, DQ, dan yang belum diisi tidak).
     * - q: `waktu` peringkat gabungan terbaik (`pg`) berikutnya di luar Q.
     * - `sama`: peserta yang berebut tempat terakhir dengan prestasi sama
     *   (kedatangan sama di batas Q, atau waktu sama di batas q). Mereka tidak
     *   dimasukkan; panitia yang memutuskan (K406). Tempat yang diperebutkan
     *   tidak diisi peserta lain.
     * - `belum`: banyak peserta yang belum punya prestasi atau keterangan.
     *
     * @param list<array<string, mixed>> $baris  `PeringkatGabungan::urut()` (berkunci `kunci`, `seri`, `pg`, `pl_heat`, `prestasi`, `keterangan`)
     * @param array<string, mixed>       $aturan satu aturan (`juara`, `waktu`)
     *
     * @return array{Q: list<string>, q: list<string>, sama: list<string>, belum: int}
     */
    public static function tentukan(array $baris, array $aturan): array
    {
        $juara  = max(0, (int) ($aturan['juara'] ?? 0));
        $waktu  = max(0, (int) ($aturan['waktu'] ?? 0));
        $hasil  = ['Q' => [], 'q' => [], 'sama' => [], 'belum' => 0];
        $perHeat = [];

        foreach ($baris as $b) {
            if (($b['prestasi'] ?? null) === null && ($b['keterangan'] ?? null) === null) {
                $hasil['belum']++;
            }

            if (($b['seri'] ?? null) !== null && ($b['pl_heat'] ?? null) !== null && ($b['pg'] ?? null) !== null) {
                $perHeat[(int) $b['seri']][] = $b;
            }
        }

        ksort($perHeat);
        $sudah = [];

        if ($juara > 0) {
            foreach ($perHeat as $isi) {
                $pilih = self::ambil($isi, 'pl_heat', $juara);
                array_push($hasil['Q'], ...$pilih['masuk']);
                array_push($hasil['sama'], ...$pilih['sama']);
            }

            $sudah = array_flip([...$hasil['Q'], ...$hasil['sama']]);
        }

        if ($waktu > 0) {
            $sisa = array_values(array_filter($baris, static fn (array $b): bool => ($b['pg'] ?? null) !== null && ! isset($sudah[(string) $b['kunci']])));
            $pilih = self::ambil($sisa, 'pg', $waktu);
            $hasil['q'] = $pilih['masuk'];
            array_push($hasil['sama'], ...$pilih['sama']);
        }

        return $hasil;
    }

    /**
     * `$tempat` baris teratas menurut kolom urut `$kunci`; bila baris di batas
     * berurut sama dan tidak muat semua, semuanya masuk `sama`.
     *
     * @param list<array<string, mixed>> $baris
     *
     * @return array{masuk: list<string>, sama: list<string>}
     */
    private static function ambil(array $baris, string $kunci, int $tempat): array
    {
        usort($baris, static fn (array $x, array $y): int => (int) $x[$kunci] <=> (int) $y[$kunci]);
        $perNilai = [];

        foreach ($baris as $b) {
            $perNilai[(int) $b[$kunci]][] = (string) $b['kunci'];
        }

        $masuk = [];
        $sama  = [];

        foreach ($perNilai as $isi) {
            $sisa = $tempat - count($masuk);

            if ($sisa <= 0) {
                break;
            }

            if (count($isi) <= $sisa) {
                array_push($masuk, ...$isi);

                continue;
            }

            $sama = $isi;

            break;
        }

        return ['masuk' => $masuk, 'sama' => $sama];
    }

    /**
     * Periksa isian formulir (daftar baris). Baris yang ditandai `hapus` atau
     * kosong sama sekali dilewati.
     *
     * @param array<int|string, mixed> $isian
     *
     * @return array{aturan: list<array{nama: string, kata: string, jarak_min: int|null, jarak_max: int|null, babak: string, heat_min: int, heat_max: int|null, juara: int, waktu: int, aktif: bool}>, galat: array<string, string>}
     */
    public static function periksa(array $isian): array
    {
        $aturan = [];
        $galat  = [];
        $teks   = static fn (array $b, string $k): string => is_scalar($b[$k] ?? null) ? trim((string) $b[$k]) : '';

        foreach (array_values($isian) as $i => $b) {
            if (! is_array($b) || ! empty($b['hapus'])) {
                continue;
            }

            $nama  = $teks($b, 'nama');
            $kata  = implode(', ', AturanBagi::kata($teks($b, 'kata')));
            $babak = $teks($b, 'babak');
            $isi   = ['jarak_min' => $teks($b, 'jarak_min'), 'jarak_max' => $teks($b, 'jarak_max'), 'heat_min' => $teks($b, 'heat_min'), 'heat_max' => $teks($b, 'heat_max'), 'juara' => $teks($b, 'juara'), 'waktu' => $teks($b, 'waktu')];

            // Baris tanpa satu pun isian ketik (baris kosong formulir) dilewati.
            if ($nama === '' && $kata === '' && implode('', $isi) === '') {
                continue;
            }

            $n = $i + 1;

            if ($nama === '') {
                $nama = 'Aturan ' . $n;
            }

            if (mb_strlen($nama) > self::NAMA_MAKSIMAL) {
                $galat[$i . '.nama'] = 'Nama aturan ' . $n . ' paling banyak ' . self::NAMA_MAKSIMAL . ' huruf.';
            }

            if (! isset(self::BABAK[$babak])) {
                $galat[$i . '.babak'] = 'Pilih babak tujuan untuk aturan ' . $n . '.';
            }

            $angka = static fn (string $v, ?int $kosong): ?int => $v === '' ? $kosong : (ctype_digit($v) ? (int) $v : -1);

            $jarakMin = $angka($isi['jarak_min'], null);
            $jarakMax = $angka($isi['jarak_max'], null);

            if (($jarakMin !== null && ($jarakMin < 1 || $jarakMin > self::JARAK_MAKSIMAL)) || ($jarakMax !== null && ($jarakMax < 1 || $jarakMax > self::JARAK_MAKSIMAL))) {
                $galat[$i . '.jarak_min'] = 'Jarak aturan ' . $n . ' harus angka meter, misalnya 60 dan 400.';
            } elseif ($jarakMin !== null && $jarakMax !== null && $jarakMax < $jarakMin) {
                $galat[$i . '.jarak_min'] = 'Jarak paling pendek aturan ' . $n . ' lebih besar dari paling jauh.';
            }

            $heatMin = $angka($isi['heat_min'], 2);
            $heatMax = $angka($isi['heat_max'], null);

            if ($heatMin < 2 || $heatMin > PembagiSeri::SERI_MAKSIMAL || ($heatMax !== null && ($heatMax < 2 || $heatMax > PembagiSeri::SERI_MAKSIMAL))) {
                $galat[$i . '.heat_min'] = 'Banyak heat aturan ' . $n . ' harus angka 2 sampai ' . PembagiSeri::SERI_MAKSIMAL . '.';
            } elseif ($heatMax !== null && $heatMax < $heatMin) {
                $galat[$i . '.heat_min'] = 'Banyak heat paling sedikit aturan ' . $n . ' lebih besar dari paling banyak.';
            }

            $juara = $angka($isi['juara'], 0);
            $waktu = $angka($isi['waktu'], 0);

            if ($juara < 0 || $juara > self::LOLOS_MAKSIMAL) {
                $galat[$i . '.juara'] = 'Kedatangan teratas tiap heat aturan ' . $n . ' harus angka 0 sampai ' . self::LOLOS_MAKSIMAL . '.';
            }

            if ($waktu < 0 || $waktu > self::LOLOS_MAKSIMAL) {
                $galat[$i . '.waktu'] = 'Waktu terbaik aturan ' . $n . ' harus angka 0 sampai ' . self::LOLOS_MAKSIMAL . '.';
            } elseif ($juara === 0 && $waktu === 0) {
                $galat[$i . '.juara'] = 'Aturan ' . $n . ' belum meloloskan siapa pun. Isi kedatangan teratas tiap heat, waktu terbaik, atau keduanya.';
            }

            $aturan[] = [
                'nama'      => $nama,
                'kata'      => $kata,
                'jarak_min' => $jarakMin,
                'jarak_max' => $jarakMax,
                'babak'     => $babak,
                'heat_min'  => max(2, (int) $heatMin),
                'heat_max'  => $heatMax,
                'juara'     => max(0, (int) $juara),
                'waktu'     => max(0, (int) $waktu),
                'aktif'     => AturanBagi::aktifIsian($b),
            ];
        }

        return ['aturan' => $aturan, 'galat' => $galat];
    }

    /**
     * Aturan tersimpan sebagai isian formulir (semua teks).
     *
     * @param array<string, mixed> $a
     *
     * @return array<string, string>
     */
    public static function keIsian(array $a): array
    {
        $isian = [];

        foreach (['nama', 'kata', 'jarak_min', 'jarak_max', 'babak', 'heat_min', 'heat_max', 'juara', 'waktu'] as $k) {
            $isian[$k] = is_scalar($a[$k] ?? null) ? (string) $a[$k] : '';
        }

        $isian['aktif'] = AturanBagi::aktifIsian($a) ? '1' : '0';

        return $isian;
    }

    /**
     * Kalimat singkat satu aturan, misalnya "Nomor Lari 60–400 m · Final ·
     * dari 2 heat: 3 kedatangan teratas tiap heat (Q) + 2 waktu terbaik
     * berikutnya (q)".
     *
     * @param array<string, mixed> $a
     */
    public static function teks(array $a): string
    {
        $heat = $a['heat_max'] === null ? $a['heat_min'] . ' heat atau lebih'
            : ($a['heat_min'] === $a['heat_max'] ? $a['heat_min'] . ' heat' : $a['heat_min'] . '–' . $a['heat_max'] . ' heat');
        $jarak = match (true) {
            $a['jarak_min'] !== null && $a['jarak_max'] !== null => ' ' . $a['jarak_min'] . '–' . $a['jarak_max'] . ' m',
            $a['jarak_min'] !== null                             => ' ' . $a['jarak_min'] . ' m ke atas',
            $a['jarak_max'] !== null                             => ' sampai ' . $a['jarak_max'] . ' m',
            default                                              => '',
        };
        $nomor = $a['kata'] === '' ? ($jarak === '' ? 'Semua nomor lari ber-heat' : 'Nomor' . $jarak) : 'Nomor ' . $a['kata'] . $jarak;

        return $nomor . ' · ' . self::BABAK[$a['babak']] . ' · dari ' . $heat . ': ' . self::teksLolos($a);
    }

    /**
     * Isi aturan dalam kalimat, misalnya "3 kedatangan teratas tiap heat (Q)
     * + 2 waktu terbaik berikutnya (q)".
     *
     * @param array<string, mixed> $a
     */
    public static function teksLolos(array $a): string
    {
        $bagian = [];

        if ((int) $a['juara'] > 0) {
            $bagian[] = ((int) $a['juara'] === 1 ? 'juara' : $a['juara'] . ' kedatangan teratas') . ' tiap heat (Q)';
        }

        if ((int) $a['waktu'] > 0) {
            $bagian[] = $a['waktu'] . ' waktu terbaik ' . ((int) $a['juara'] > 0 ? 'berikutnya ' : 'gabungan semua heat ') . '(q)';
        }

        return implode(' + ', $bagian);
    }
}
