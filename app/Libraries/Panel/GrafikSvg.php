<?php

namespace App\Libraries\Panel;

/**
 * Grafik Analitik sebagai gambar SVG untuk PDF (F15-02). Masukannya satu
 * grafik berbentuk `AnalitikBagian::grafik()`, jadi PDF laporan akhir
 * memakai judul, seri, dan warna yang sama dengan grafik ApexCharts di
 * `aset/js/analitik.js` (palet `WARNA` di bawah sama dengan `WARNA` di sana).
 *
 *     $svg = GrafikSvg::svg($laporan['grafik']['atlet_ku']);  // null bila tanpa data
 *     $mpdf->imageVars['grafik_atlet_ku'] = $svg;             // <img src="var:grafik_atlet_ku">
 *
 * Jenis yang digambar: `kolom` (tegak, bertumpuk atau berdampingan),
 * `batang` (mendatar), `donat`, dan `garis` (seri berjenis `kolom` digambar
 * sebagai kolom). Jenis lain digambar sebagai kolom. Tanpa JavaScript dan
 * tanpa pustaka: hanya `rect`, `path`, `circle`, `line`, dan `text`, yang
 * dibaca mPDF.
 */
final class GrafikSvg
{
    /**
     * Warna merek, sama dengan `WARNA` di `aset/js/analitik.js`.
     *
     * @var array<string, string>
     */
    public const WARNA = [
        'biru'      => '#234987',
        'biruTua'   => '#021F7B',
        'oranye'    => '#E85F31',
        'biruMuda'  => '#9BCCEC',
        'hijau'     => '#0E9F6E',
        'toska'     => '#12ADBD',
        'ungu'      => '#7E3AF2',
        'merahMuda' => '#E74694',
        'kuning'    => '#E3A008',
        'merah'     => '#E02424',
        'abu'       => '#9CA3AF',
    ];

    /**
     * Urutan warna seri tanpa warna sendiri, sama dengan `URUT_WARNA` di `analitik.js`.
     *
     * @var list<string>
     */
    public const URUT_WARNA = ['biru', 'oranye', 'toska', 'ungu', 'merahMuda', 'hijau', 'kuning', 'biruMuda', 'merah', 'abu'];

    private const GARIS = '#EEF2F7';

    private const LABEL = '#6B7280';

    private const TEKS = '#1B2433';

    private const HURUF = 'font-family="dejavusans"';

    /**
     * Ada nilai lebih dari 0 di salah satu seri?
     *
     * @param array<string, mixed> $g
     */
    public static function adaData(array $g): bool
    {
        if (($g['kategori'] ?? []) === []) {
            return false;
        }

        foreach ($g['seri'] ?? [] as $s) {
            if (array_sum(array_map(static fn (mixed $n): float => (float) $n, $s['data'] ?? [])) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * SVG utuh, atau `null` bila grafik tanpa data.
     *
     * @param array<string, mixed> $g
     */
    public static function svg(array $g, int $lebar = 700): ?string
    {
        if (! self::adaData($g)) {
            return null;
        }

        [$tinggi, $isi] = match ($g['jenis']) {
            'donat'  => self::donat($g, $lebar),
            'batang' => self::batang($g, $lebar),
            'garis'  => self::garis($g, $lebar),
            default  => self::kolom($g, $lebar),
        };

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $lebar . '" height="' . $tinggi . '" viewBox="0 0 ' . $lebar . ' ' . $tinggi . '">'
            . '<rect x="0" y="0" width="' . $lebar . '" height="' . $tinggi . '" fill="#FFFFFF"/>' . $isi . '</svg>';
    }

    /**
     * Warna heksa seri ke-`$i`.
     */
    public static function warna(?string $nama, int $i): string
    {
        return self::WARNA[$nama ?? ''] ?? self::WARNA[self::URUT_WARNA[$i % count(self::URUT_WARNA)]];
    }

    /**
     * Angka untuk label: ribuan bertitik, rupiah diringkas ("Rp 1,2 jt").
     */
    public static function angka(float|int $n, string $satuan = ''): string
    {
        if ($satuan === 'rupiah') {
            $n = (float) $n;

            return match (true) {
                abs($n) >= 1_000_000_000 => 'Rp ' . number_format($n / 1_000_000_000, 1, ',', '.') . ' M',
                abs($n) >= 1_000_000     => 'Rp ' . number_format($n / 1_000_000, 1, ',', '.') . ' jt',
                abs($n) >= 1_000         => 'Rp ' . number_format($n / 1_000, 0, ',', '.') . ' rb',
                default                  => 'Rp ' . number_format($n, 0, ',', '.'),
            };
        }

        return number_format((float) $n, 0, ',', '.');
    }

    /**
     * Kolom tegak; `tumpuk` menumpuk seri, selain itu berdampingan.
     *
     * @param array<string, mixed> $g
     *
     * @return array{0: int, 1: string}
     */
    private static function kolom(array $g, int $lebar): array
    {
        $kategori = $g['kategori'];
        $seri     = $g['seri'];
        $tumpuk   = (bool) ($g['tumpuk'] ?? false);
        $atas     = self::tinggiLegenda($seri);
        $kiri     = 54;
        $bawah    = 34;
        $tinggi   = 260 + $atas;
        $luas     = $lebar - $kiri - 12;
        $dasar    = $tinggi - $bawah;
        $puncak   = $atas + 10;
        $maks     = self::maks($seri, $tumpuk);
        $isi      = self::legenda($seri, $lebar) . self::sumbuY($maks, $kiri, $lebar - 12, $puncak, $dasar, (string) ($g['satuan'] ?? ''));
        $n        = count($kategori);
        $slot     = $luas / max(1, $n);
        $lebarKol = min(48, $slot * 0.7);
        $jarang   = max(1, (int) ceil($n / max(1, floor($luas / 56))));

        foreach ($kategori as $i => $label) {
            $x = $kiri + $slot * $i + ($slot - $lebarKol) / 2;

            if ($tumpuk) {
                $y = $dasar;

                foreach ($seri as $j => $s) {
                    $nilai = (float) ($s['data'][$i] ?? 0);
                    $h     = $maks > 0 ? $nilai / $maks * ($dasar - $puncak) : 0;
                    $y -= $h;
                    $isi .= $h > 0 ? self::persegi($x, $y, $lebarKol, $h, self::warna($s['warna'] ?? null, $j)) : '';
                }

                $total = array_sum(array_map(static fn (array $s): float => (float) ($s['data'][$i] ?? 0), $seri));
                $isi .= $total > 0 ? self::teks($x + $lebarKol / 2, $y - 4, self::angka($total, (string) ($g['satuan'] ?? '')), 'middle', 10, self::TEKS) : '';
            } else {
                $lebarSatu = $lebarKol / max(1, count($seri));

                foreach ($seri as $j => $s) {
                    $nilai = (float) ($s['data'][$i] ?? 0);
                    $h     = $maks > 0 ? $nilai / $maks * ($dasar - $puncak) : 0;
                    $isi .= $h > 0 ? self::persegi($x + $lebarSatu * $j, $dasar - $h, $lebarSatu, $h, self::warna($s['warna'] ?? null, $j)) : '';
                }
            }

            if ($i % $jarang === 0) {
                $isi .= self::teks($x + $lebarKol / 2, $dasar + 16, self::potong((string) $label, (int) max(6, $slot * $jarang / 6.5)), 'middle', 10, self::LABEL);
            }
        }

        return [$tinggi, $isi];
    }

    /**
     * Batang mendatar untuk label panjang (kabupaten, sekolah).
     *
     * @param array<string, mixed> $g
     *
     * @return array{0: int, 1: string}
     */
    private static function batang(array $g, int $lebar): array
    {
        $kategori = $g['kategori'];
        $seri     = $g['seri'];
        $atas     = self::tinggiLegenda($seri);
        $baris    = 22;
        $kiri     = 170;
        $kanan    = 70;
        $tinggi   = $atas + 10 + count($kategori) * $baris + 8;
        $maks     = self::maks($seri, true);
        $luas     = $lebar - $kiri - $kanan;
        $isi      = self::legenda($seri, $lebar);

        foreach ($kategori as $i => $label) {
            $y     = $atas + 10 + $i * $baris;
            $x     = $kiri;
            $total = 0.0;
            $isi .= self::teks($kiri - 8, $y + $baris / 2 + 4, self::potong((string) $label, 28), 'end', 10, self::TEKS);

            foreach ($seri as $j => $s) {
                $nilai = (float) ($s['data'][$i] ?? 0);
                $w     = $maks > 0 ? $nilai / $maks * $luas : 0;
                $isi .= $w > 0 ? self::persegi($x, $y + 4, $w, $baris - 8, self::warna($s['warna'] ?? null, $j)) : '';
                $x += $w;
                $total += $nilai;
            }

            $isi .= self::teks($x + 6, $y + $baris / 2 + 4, self::angka($total, (string) ($g['satuan'] ?? '')), 'start', 10, self::TEKS);
        }

        return [$tinggi, $isi];
    }

    /**
     * Donat satu seri dengan legenda di kanan (nilai dan persen) dan jumlah di tengah.
     *
     * @param array<string, mixed> $g
     *
     * @return array{0: int, 1: string}
     */
    private static function donat(array $g, int $lebar): array
    {
        $data   = array_map(static fn (mixed $n): float => (float) $n, $g['seri'][0]['data'] ?? []);
        $total  = array_sum($data);
        $warna  = $g['warna'] ?? [];
        $tinggi = max(200, 40 + count($data) * 22);
        $cx     = 110;
        $cy     = $tinggi / 2;
        $r      = 88;
        $rd     = 54;
        $sudut  = -M_PI / 2;
        $isi    = '';

        foreach ($data as $i => $nilai) {
            if ($nilai <= 0) {
                continue;
            }

            $warnaIni = self::warna($warna[$i] ?? null, $i);

            if ($nilai >= $total) {
                $isi .= '<circle cx="' . $cx . '" cy="' . self::f($cy) . '" r="' . (($r + $rd) / 2) . '" fill="none" stroke="' . $warnaIni . '" stroke-width="' . ($r - $rd) . '"/>';
                continue;
            }

            $akhir = $sudut + $nilai / $total * 2 * M_PI;
            $besar = $akhir - $sudut > M_PI ? 1 : 0;
            $isi .= '<path fill="' . $warnaIni . '" d="M ' . self::titik($cx, $cy, $r, $sudut) . ' A ' . $r . ' ' . $r . ' 0 ' . $besar . ' 1 ' . self::titik($cx, $cy, $r, $akhir)
                . ' L ' . self::titik($cx, $cy, $rd, $akhir) . ' A ' . $rd . ' ' . $rd . ' 0 ' . $besar . ' 0 ' . self::titik($cx, $cy, $rd, $sudut) . ' Z"/>';
            $sudut = $akhir;
        }

        $satuan = (string) ($g['satuan'] ?? '');
        $isi .= self::teks($cx, $cy + 2, self::angka($total, $satuan), 'middle', $satuan === 'rupiah' ? 13 : 20, '#021F7B', true);
        $isi .= self::teks($cx, $cy + 18, 'Semua', 'middle', 10, self::LABEL);

        $y0 = $cy - count($data) * 11;

        foreach ($g['kategori'] as $i => $label) {
            $y     = $y0 + $i * 22;
            $nilai = $data[$i] ?? 0;
            $isi .= self::persegi(240, $y + 3, 12, 12, self::warna($warna[$i] ?? null, $i));
            $isi .= self::teks(260, $y + 13, self::potong((string) $label, 40) . ': ' . self::angka($nilai, $satuan) . ($total > 0 ? ' (' . round($nilai / $total * 100) . '%)' : ''), 'start', 11, self::TEKS);
        }

        return [(int) $tinggi, $isi];
    }

    /**
     * Garis per seri; seri berjenis `kolom` digambar sebagai kolom di belakang garis.
     *
     * @param array<string, mixed> $g
     *
     * @return array{0: int, 1: string}
     */
    private static function garis(array $g, int $lebar): array
    {
        $kategori = $g['kategori'];
        $seri     = $g['seri'];
        $atas     = self::tinggiLegenda($seri);
        $kiri     = 54;
        $bawah    = 34;
        $tinggi   = 240 + $atas;
        $dasar    = $tinggi - $bawah;
        $puncak   = $atas + 10;
        $luas     = $lebar - $kiri - 12;
        $n        = count($kategori);
        $slot     = $luas / max(1, $n);
        $maks     = self::maks($seri, false);
        $isi      = self::legenda($seri, $lebar) . self::sumbuY($maks, $kiri, $lebar - 12, $puncak, $dasar, (string) ($g['satuan'] ?? ''));
        $skala    = static fn (float $v): float => $maks > 0 ? $dasar - $v / $maks * ($dasar - $puncak) : $dasar;
        $jarang   = max(1, (int) ceil($n / max(1, floor($luas / 56))));

        foreach ($seri as $j => $s) {
            if (($s['jenis'] ?? '') !== 'kolom') {
                continue;
            }

            foreach ($kategori as $i => $_) {
                $nilai = (float) ($s['data'][$i] ?? 0);
                $w     = max(1.0, $slot * 0.6);
                $isi .= $nilai > 0 ? self::persegi($kiri + $slot * $i + ($slot - $w) / 2, $skala($nilai), $w, $dasar - $skala($nilai), self::warna($s['warna'] ?? null, $j)) : '';
            }
        }

        foreach ($seri as $j => $s) {
            if (($s['jenis'] ?? '') === 'kolom') {
                continue;
            }

            $titik = [];

            foreach ($kategori as $i => $_) {
                $titik[] = self::f($kiri + $slot * $i + $slot / 2) . ' ' . self::f($skala((float) ($s['data'][$i] ?? 0)));
            }

            $isi .= '<path fill="none" stroke="' . self::warna($s['warna'] ?? null, $j) . '" stroke-width="2.5" d="M ' . implode(' L ', $titik) . '"/>';
        }

        foreach ($kategori as $i => $label) {
            if ($i % $jarang === 0) {
                $isi .= self::teks($kiri + $slot * $i + $slot / 2, $dasar + 16, self::potong((string) $label, 10), 'middle', 10, self::LABEL);
            }
        }

        return [$tinggi, $isi];
    }

    /**
     * Garis bantu dan label sumbu tegak (empat bagian).
     */
    private static function sumbuY(float $maks, float $kiri, float $kanan, float $puncak, float $dasar, string $satuan): string
    {
        $isi = '';

        for ($i = 0; $i <= 4; $i++) {
            $y   = $dasar - ($dasar - $puncak) * $i / 4;
            $isi .= '<line x1="' . self::f($kiri) . '" y1="' . self::f($y) . '" x2="' . self::f($kanan) . '" y2="' . self::f($y) . '" stroke="' . ($i === 0 ? '#D1D5DB' : self::GARIS) . '" stroke-width="1"/>';
            $isi .= self::teks($kiri - 6, $y + 4, self::angka(round($maks * $i / 4), $satuan), 'end', 9, self::LABEL);
        }

        return $isi;
    }

    /**
     * @param list<array<string, mixed>> $seri
     */
    private static function tinggiLegenda(array $seri): int
    {
        return count($seri) > 1 ? 24 : 4;
    }

    /**
     * Legenda seri di kiri atas (hanya bila lebih dari satu seri).
     *
     * @param list<array<string, mixed>> $seri
     */
    private static function legenda(array $seri, int $lebar): string
    {
        if (count($seri) < 2) {
            return '';
        }

        $isi = '';
        $x   = 54.0;

        foreach ($seri as $j => $s) {
            $nama = self::potong((string) $s['nama'], 30);
            $isi .= self::persegi($x, 6, 10, 10, self::warna($s['warna'] ?? null, $j));
            $isi .= self::teks($x + 14, 15, $nama, 'start', 10, self::TEKS);
            $x += 30 + mb_strlen($nama) * 6.2;

            if ($x > $lebar - 60) {
                break;
            }
        }

        return $isi;
    }

    /**
     * Nilai tertinggi untuk skala (jumlah per kategori bila bertumpuk), dibulatkan ke atas.
     *
     * @param list<array<string, mixed>> $seri
     */
    private static function maks(array $seri, bool $tumpuk): float
    {
        $maks = 0.0;
        $n    = max(array_map(static fn (array $s): int => count($s['data'] ?? []), $seri) ?: [0]);

        for ($i = 0; $i < $n; $i++) {
            $nilai = array_map(static fn (array $s): float => (float) ($s['data'][$i] ?? 0), $seri);
            $maks  = max($maks, $tumpuk ? array_sum($nilai) : max($nilai ?: [0]));
        }

        if ($maks <= 0) {
            return 0.0;
        }

        // Empat jarak sumbu bulat (1, 2, 2,5, 5 × 10ⁿ, tanpa pecahan) supaya label sumbu tidak berulang.
        $jarak   = $maks / 4;
        $pangkat = $jarak < 1 ? 1 : 10 ** floor(log10($jarak));

        foreach ([1, 2, 2.5, 5, 10] as $kali) {
            $langkah = $kali * $pangkat;

            if ($langkah >= $jarak && fmod($langkah, 1.0) === 0.0) {
                return 4 * $langkah;
            }
        }

        return $maks;
    }

    private static function persegi(float $x, float $y, float $w, float $h, string $warna): string
    {
        return '<rect x="' . self::f($x) . '" y="' . self::f($y) . '" width="' . self::f($w) . '" height="' . self::f($h) . '" fill="' . $warna . '"/>';
    }

    private static function teks(float $x, float $y, string $isi, string $tambat, int $ukuran, string $warna, bool $tebal = false): string
    {
        return '<text x="' . self::f($x) . '" y="' . self::f($y) . '" ' . self::HURUF . ' font-size="' . $ukuran . '" fill="' . $warna . '" text-anchor="' . $tambat . '"'
            . ($tebal ? ' font-weight="bold"' : '') . '>' . htmlspecialchars($isi, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</text>';
    }

    private static function titik(float $cx, float $cy, float $r, float $sudut): string
    {
        return self::f($cx + $r * cos($sudut)) . ' ' . self::f($cy + $r * sin($sudut));
    }

    private static function potong(string $teks, int $paling): string
    {
        return mb_strlen($teks) > $paling ? rtrim(mb_substr($teks, 0, max(1, $paling - 1))) . '…' : $teks;
    }

    private static function f(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
    }
}
