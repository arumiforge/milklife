<?php

namespace App\Libraries\Hasil;

/**
 * Aturan pembagian babak lanjutan Heat dan lintasan (F17-25, K350;
 * menggantikan aturan tertanam lari dan estafet F17-22, K347). Diatur
 * panitia di Pengaturan > Aturan bagi babak dan disimpan sebagai JSON di
 * `BagiBabak.aturan`.
 *
 * Satu aturan:
 * - `nama`: sebutan untuk panitia;
 * - `kata`: kata di nama nomor, dipisah koma (misalnya "Lari, Estafet");
 *   kosong = semua nomor Heat dan lintasan;
 * - `babak`: `lanjutan` (semua babak lanjutan), `Semi final`, atau `Final`;
 * - `heat_min`, `heat_max`: banyak heat babak itu (heat_max `null` = tanpa
 *   batas atas);
 * - `heat`: `bergiliran` (heat 1 peringkat 1, 3, 5, …; heat 2 peringkat 2,
 *   4, 6, …) atau `zigzag` (1, 4, 5, 8, … / 2, 3, 6, 7, …);
 * - `lintasan`: `acak` (lintasan 1 sampai banyak peserta heat, diacak),
 *   `tetap` (peringkat terbaik di heat itu mendapat lintasan pertama
 *   `urutan`, dan seterusnya), atau `undian` (kelompok lintasan dipisah
 *   titik koma, diundi di dalam kelompok);
 * - `urutan`: daftar lintasan untuk `tetap` dan `undian`;
 * - `aktif`: aturan dipakai atau tidak (F17-60, K409); yang dimatikan tetap
 *   tersimpan tetapi dilewati.
 *
 * Aturan pertama yang cocok dan aktif dipakai (`pilih()`); tanpa aturan yang cocok
 * babak lanjutan memakai zig-zag dengan urutan lintasan nomor itu (K196).
 * Babak pertama tidak memakai aturan ini (K196, K333).
 *
 *     AturanBagi::semua();                                       // aturan tersimpan atau bawaan
 *     AturanBagi::pilih(['nama' => 'Lari 60 m'], 'Final', 1);     // aturan Final satu heat
 *     AturanBagi::periksa($_POST['aturan']);                     // ['aturan' => …, 'galat' => …]
 */
final class AturanBagi
{
    public const BABAK = [
        'lanjutan'   => 'Semua babak lanjutan',
        'Semi final' => 'Semi final',
        'Final'      => 'Final',
    ];

    public const HEAT = [
        'bergiliran' => 'Bergiliran lurus',
        'zigzag'     => 'Zig-zag',
    ];

    public const LINTASAN = [
        'acak'   => 'Diacak',
        'tetap'  => 'Tetap menurut peringkat',
        'undian' => 'Kelompok diundi',
    ];

    /**
     * Aturan panitia Seri 2 (K347, K350): Final satu heat lari dan estafet
     * lintasan tetap 4, 5, 3, 6, 2, 7, 1, 8; babak lanjutan lainnya
     * bergiliran lurus dengan lintasan diacak.
     *
     * @var list<array{nama: string, kata: string, babak: string, heat_min: int, heat_max: int|null, heat: string, lintasan: string, urutan: string, aktif: bool}>
     */
    public const BAWAAN = [
        ['nama' => 'Final lari dan estafet satu heat', 'kata' => 'Lari, Estafet', 'babak' => 'Final', 'heat_min' => 1, 'heat_max' => 1, 'heat' => 'bergiliran', 'lintasan' => 'tetap', 'urutan' => '4,5,3,6,2,7,1,8', 'aktif' => true],
        ['nama' => 'Babak lanjutan lari dan estafet', 'kata' => 'Lari, Estafet', 'babak' => 'lanjutan', 'heat_min' => 1, 'heat_max' => null, 'heat' => 'bergiliran', 'lintasan' => 'acak', 'urutan' => '', 'aktif' => true],
    ];

    public const NAMA_MAKSIMAL = 80;

    /**
     * Aturan tersimpan urut prioritas; belum pernah disimpan = `BAWAAN`.
     *
     * @return list<array{nama: string, kata: string, babak: string, heat_min: int, heat_max: int|null, heat: string, lintasan: string, urutan: string, aktif: bool}>
     */
    public static function semua(): array
    {
        $teks = (string) (setting('BagiBabak.aturan') ?? '');

        if (trim($teks) === '') {
            return self::BAWAAN;
        }

        $data = json_decode($teks, true);

        return is_array($data) ? self::periksa($data)['aturan'] : self::BAWAAN;
    }

    /**
     * @param list<array<string, mixed>> $aturan hasil `periksa()`
     */
    public static function simpan(array $aturan): void
    {
        setting('BagiBabak.aturan', (string) json_encode(array_values($aturan), JSON_UNESCAPED_UNICODE));
    }

    /**
     * Aturan pertama yang cocok untuk nomor, babak lanjutan, dan banyak heat,
     * atau `null`.
     *
     * @param array<string, mixed>            $nomor  minimal `nama`
     * @param list<array<string, mixed>>|null $aturan null = `semua()`
     *
     * @return array<string, mixed>|null
     */
    public static function pilih(array $nomor, string $namaBabak, bool $final, int $jumlahHeat, ?array $aturan = null): ?array
    {
        // Trilomba utuh hanya punya satu babak Final (K346), tidak dibagi dari peringkat.
        if (($nomor['jenis_hasil'] ?? null) === JenisHasil::MULTI) {
            return null;
        }

        $jenis = $final ? 'Final' : HasilLomba::jenisBabak($namaBabak);

        foreach ($aturan ?? self::semua() as $a) {
            if (($a['aktif'] ?? true) !== false && self::cocok($a, (string) ($nomor['nama'] ?? ''), $jenis, $jumlahHeat)) {
                return $a;
            }
        }

        return null;
    }

    /**
     * Aturan yang namanya cocok dengan nomor ini, urut prioritas, untuk
     * keterangan di halaman Heat nomor (jenis babak dan banyak heat belum
     * dilihat). Trilomba utuh tidak punya.
     *
     * @param array<string, mixed> $nomor
     *
     * @return list<array<string, mixed>>
     */
    public static function untukNomor(array $nomor, ?array $aturan = null): array
    {
        if (($nomor['jenis_hasil'] ?? null) === JenisHasil::MULTI) {
            return [];
        }

        return array_values(array_filter($aturan ?? self::semua(), static fn (array $a): bool => ($a['aktif'] ?? true) !== false && self::cocok(['babak' => 'lanjutan', 'heat_min' => 1, 'heat_max' => null] + $a, (string) ($nomor['nama'] ?? ''), null, 1)));
    }

    /**
     * Cocokkah satu aturan? Murni.
     *
     * @param array<string, mixed> $a
     */
    public static function cocok(array $a, string $namaNomor, ?string $jenisBabak, int $jumlahHeat): bool
    {
        if (($a['babak'] ?? 'lanjutan') !== 'lanjutan' && $a['babak'] !== $jenisBabak) {
            return false;
        }

        if ($jumlahHeat < (int) ($a['heat_min'] ?? 1) || (($a['heat_max'] ?? null) !== null && $jumlahHeat > (int) $a['heat_max'])) {
            return false;
        }

        $kata = self::kata((string) ($a['kata'] ?? ''));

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
     * Aturan aktif menurut isian atau data tersimpan (F17-60, K409): tanpa
     * kunci `aktif` (aturan lama) = aktif; `'0'`, `''`, atau `false` = mati.
     *
     * @param array<string, mixed> $b
     */
    public static function aktifIsian(array $b): bool
    {
        if (! array_key_exists('aktif', $b)) {
            return true;
        }

        return ! in_array(is_scalar($b['aktif']) ? trim((string) $b['aktif']) : '', ['', '0'], true);
    }

    /**
     * Kata nomor dari isian dipisah koma, tanpa yang kosong.
     *
     * @return list<string>
     */
    public static function kata(string $teks): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $teks)), static fn (string $k): bool => $k !== ''));
    }

    /**
     * Periksa isian formulir (daftar baris). Baris yang ditandai `hapus` atau
     * kosong sama sekali dilewati.
     *
     * @param array<int|string, mixed> $isian
     *
     * @return array{aturan: list<array{nama: string, kata: string, babak: string, heat_min: int, heat_max: int|null, heat: string, lintasan: string, urutan: string, aktif: bool}>, galat: array<string, string>}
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

            $nama     = $teks($b, 'nama');
            $kata     = implode(', ', self::kata($teks($b, 'kata')));
            $babak    = $teks($b, 'babak');
            $heat     = $teks($b, 'heat');
            $lintasan = $teks($b, 'lintasan');
            $min      = $teks($b, 'heat_min');
            $max      = $teks($b, 'heat_max');
            $urutan   = $teks($b, 'urutan');

            // Baris tanpa satu pun isian ketik (baris kosong formulir) dilewati.
            if ($nama === '' && $kata === '' && $urutan === '' && $min === '' && $max === '') {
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
                $galat[$i . '.babak'] = 'Pilih babak untuk aturan ' . $n . '.';
            }

            if (! isset(self::HEAT[$heat])) {
                $galat[$i . '.heat'] = 'Pilih cara membagi heat untuk aturan ' . $n . '.';
            }

            if (! isset(self::LINTASAN[$lintasan])) {
                $galat[$i . '.lintasan'] = 'Pilih cara mengisi lintasan untuk aturan ' . $n . '.';
            }

            $heatMin = $min === '' ? 1 : (ctype_digit($min) ? (int) $min : 0);
            $heatMax = $max === '' ? null : (ctype_digit($max) ? (int) $max : 0);

            if ($heatMin < 1 || $heatMin > PembagiSeri::SERI_MAKSIMAL || ($heatMax !== null && ($heatMax < 1 || $heatMax > PembagiSeri::SERI_MAKSIMAL))) {
                $galat[$i . '.heat_min'] = 'Banyak heat aturan ' . $n . ' harus angka 1 sampai ' . PembagiSeri::SERI_MAKSIMAL . '.';
            } elseif ($heatMax !== null && $heatMax < $heatMin) {
                $galat[$i . '.heat_min'] = 'Banyak heat paling sedikit aturan ' . $n . ' lebih besar dari paling banyak.';
            }

            if (in_array($lintasan, ['tetap', 'undian'], true)) {
                $salah = self::periksaUrutan($urutan);

                if ($salah !== null) {
                    $galat[$i . '.urutan'] = 'Urutan lintasan aturan ' . $n . ': ' . $salah;
                } else {
                    $urutan = $lintasan === 'tetap' ? implode(',', self::lajur($urutan)) : PembagiSeri::rapikanUrutan($urutan);
                }
            } else {
                $urutan = '';
            }

            $aturan[] = ['nama' => $nama, 'kata' => $kata, 'babak' => $babak, 'heat_min' => $heatMin, 'heat_max' => $heatMax, 'heat' => $heat, 'lintasan' => $lintasan, 'urutan' => $urutan, 'aktif' => self::aktifIsian($b)];
        }

        return ['aturan' => $aturan, 'galat' => $galat];
    }

    /**
     * Periksa urutan lintasan aturan: angka 1 sampai `LINTASAN_MAKSIMAL`,
     * masing-masing paling banyak sekali. Tidak harus memuat semua lintasan:
     * lintasan yang tidak disebut dipakai sesudahnya, urut naik.
     */
    public static function periksaUrutan(string $teks): ?string
    {
        if (trim($teks) === '') {
            return 'isi lintasan dipisah koma, misalnya 4,5,3,6,2,7,1,8.';
        }

        if (preg_match('/^[\d\s,;]+$/D', $teks) !== 1) {
            return 'hanya angka, koma, dan titik koma.';
        }

        $lajur = self::lajur($teks);

        if ($lajur === [] || min($lajur) < 1 || max($lajur) > PembagiSeri::LINTASAN_MAKSIMAL) {
            return 'lintasan harus 1 sampai ' . PembagiSeri::LINTASAN_MAKSIMAL . '.';
        }

        if (count($lajur) !== count(array_unique($lajur))) {
            return 'setiap lintasan hanya boleh disebut sekali.';
        }

        return null;
    }

    /**
     * Semua lintasan di isian, urut tulis.
     *
     * @return list<int>
     */
    public static function lajur(string $teks): array
    {
        return array_map('intval', preg_split('/[\s,;]+/', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    /**
     * Kalimat singkat satu aturan, misalnya "Nomor berkata Lari, Estafet ·
     * Final · 1 heat: heat bergiliran lurus, lintasan tetap 4,5,3,6,2,7,1,8".
     *
     * @param array<string, mixed> $a
     */
    public static function teks(array $a): string
    {
        $heat = $a['heat_max'] === null ? ($a['heat_min'] <= 1 ? 'berapa pun heat' : $a['heat_min'] . ' heat atau lebih')
            : ($a['heat_min'] === $a['heat_max'] ? $a['heat_min'] . ' heat' : $a['heat_min'] . '–' . $a['heat_max'] . ' heat');
        return ($a['kata'] === '' ? 'Semua nomor Heat dan lintasan' : 'Nomor ' . $a['kata']) . ' · ' . self::BABAK[$a['babak']] . ' · ' . $heat
            . ': heat ' . mb_strtolower(self::HEAT[$a['heat']]) . ' menurut peringkat, ' . self::teksLintasan($a);
    }

    /**
     * Cara lintasan aturan dalam kalimat, misalnya "lintasan tetap menurut
     * peringkat 4,5,3,6,2,7,1,8".
     *
     * @param array<string, mixed> $a
     */
    public static function teksLintasan(array $a): string
    {
        return match ($a['lintasan'] ?? 'acak') {
            'tetap'  => 'lintasan tetap menurut peringkat ' . ($a['urutan'] ?? ''),
            'undian' => 'kelompok lintasan ' . ($a['urutan'] ?? '') . ' diundi',
            default  => 'lintasan diacak',
        };
    }
}
