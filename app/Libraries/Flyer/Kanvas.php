<?php

namespace App\Libraries\Flyer;

use Mpdf\Mpdf;
use RuntimeException;

/**
 * Kanvas satu flyer JPG (F14-07, K242): 1080 × 1350 piksel, JPG mutu 90,
 * digambar dengan GD seperti `HariLomba\GambarBib` (tanpa pustaka baru).
 *
 * Semua ukuran dan letak dalam piksel flyer (1080 lebar). Di dalamnya kanvas
 * digambar dua kali lebih besar lalu dikecilkan saat `jpg()`, supaya tepi
 * kotak membulat dan lingkaran halus (GD tidak menghaluskan bentuk).
 *
 * Huruf (dicatat untuk K242): FreeSans Bold dan FreeSans dari paket mPDF
 * (`vendor/mpdf/mpdf/ttfonts/`, GNU FreeFont, GPL dengan pengecualian huruf),
 * paling mirip huruf sans tebal flyer Seri 1. Bila berkasnya tidak ada,
 * DejaVu Sans Bold dan DejaVu Sans dari paket yang sama.
 *
 * Tulisan yang lebih lebar dari bidangnya dikecilkan sampai batas tertentu,
 * lalu dipotong dengan "…" (`pas()`), jadi tidak pernah keluar dari kotak.
 *
 *     $k = new Kanvas(FCPATH . 'aset/gambar/flyer/latar-hasil-biru.jpg');
 *     $k->kotak(44, 466, 74, 95, 10, '#A6D4F2');
 *     $k->teks('1.', 81, 513, 40, '#1E3A8A', 'tengah');
 *     $jpg = $k->jpg();
 */
final class Kanvas
{
    public const LEBAR = 1080;

    public const TINGGI = 1350;

    public const MUTU = 90;

    /**
     * Kelipatan gambar kerja; dikecilkan ke ukuran flyer saat `jpg()`.
     */
    private const S = 2;

    /**
     * Tulisan paling kecil saat dikecilkan supaya muat, dibanding ukuran semula.
     */
    private const KECIL_MIN = 0.6;

    /**
     * Latar yang sudah dikecilkan ke ukuran kerja, per berkas.
     *
     * @var array<string, \GdImage>
     */
    private static array $latar = [];

    /**
     * @var array<string, float> berkas huruf => tinggi huruf besar per ukuran
     */
    private static array $tinggiH = [];

    private \GdImage $g;

    /**
     * @param string $latar jalur JPG latar; dikecilkan/dibesarkan ke lebar flyer, rata atas, kelebihan bawah dipotong
     */
    public function __construct(string $latar)
    {
        $this->g = imagecreatetruecolor(self::LEBAR * self::S, self::TINGGI * self::S);
        imagecopy($this->g, self::latar($latar), 0, 0, 0, 0, self::LEBAR * self::S, self::TINGGI * self::S);
        imagealphablending($this->g, true);
    }

    public function __destruct()
    {
        imagedestroy($this->g);
    }

    /**
     * Berkas huruf: FreeSans (tebal atau biasa), atau DejaVu Sans dari paket mPDF.
     *
     * @throws RuntimeException Bila tidak ada huruf yang bisa dipakai.
     */
    public static function huruf(bool $tebal = true): string
    {
        $folder = dirname((string) (new \ReflectionClass(Mpdf::class))->getFileName(), 2) . '/ttfonts/';

        foreach ($tebal ? ['FreeSansBold.ttf', 'DejaVuSans-Bold.ttf'] : ['FreeSans.ttf', 'DejaVuSans.ttf'] as $berkas) {
            if (is_file($folder . $berkas)) {
                return $folder . $berkas;
            }
        }

        throw new RuntimeException('Huruf FreeSans atau DejaVu Sans tidak ditemukan di paket mPDF. Jalankan composer install di server, lalu coba lagi.');
    }

    /**
     * Lebar tulisan (piksel flyer) pada ukuran huruf `$ukuran` piksel.
     */
    public static function lebar(string $teks, float $ukuran, bool $tebal = true): float
    {
        if ($teks === '') {
            return 0.0;
        }

        $kotak = imagettfbbox($ukuran * 0.75, 0, self::huruf($tebal), $teks);

        return $kotak === false ? 0.0 : (float) ($kotak[2] - $kotak[0]);
    }

    /**
     * Tulisan dan ukurannya supaya muat di `$lebarMaks`: dikecilkan sampai
     * `KECIL_MIN` kali ukuran semula, lalu dipotong per huruf dengan "…".
     *
     * @return array{teks: string, ukuran: float}
     */
    public static function pas(string $teks, float $ukuran, float $lebarMaks, bool $tebal = true): array
    {
        $teks = trim((string) preg_replace('/\s+/u', ' ', $teks));

        if ($teks === '' || self::lebar($teks, $ukuran, $tebal) <= $lebarMaks) {
            return ['teks' => $teks, 'ukuran' => $ukuran];
        }

        $kecil = max($ukuran * self::KECIL_MIN, $ukuran * $lebarMaks / self::lebar($teks, $ukuran, $tebal));

        if (self::lebar($teks, $kecil, $tebal) <= $lebarMaks) {
            return ['teks' => $teks, 'ukuran' => round($kecil, 2)];
        }

        $huruf = mb_str_split($teks);

        while (count($huruf) > 1) {
            array_pop($huruf);
            $calon = rtrim(implode('', $huruf), " \t.,-–·|") . '…';

            if (self::lebar($calon, $kecil, $tebal) <= $lebarMaks) {
                return ['teks' => $calon, 'ukuran' => round($kecil, 2)];
            }
        }

        return ['teks' => '…', 'ukuran' => round($kecil, 2)];
    }

    /**
     * Tulis satu baris. `$tengahY` = tengah tegak huruf besar. `$rata`:
     * kiri (`$x` tepi kiri), tengah, atau kanan (`$x` tepi kanan). Dengan
     * `$lebarMaks`, tulisan dikecilkan atau dipotong supaya muat.
     *
     * @return float lebar tulisan yang tergambar
     */
    public function teks(string $teks, float $x, float $tengahY, float $ukuran, string $warna, string $rata = 'kiri', ?float $lebarMaks = null, bool $tebal = true, bool $bayangan = false): float
    {
        if ($lebarMaks !== null) {
            ['teks' => $teks, 'ukuran' => $ukuran] = self::pas($teks, $ukuran, $lebarMaks, $tebal);
        }

        if ($teks === '') {
            return 0.0;
        }

        $huruf = self::huruf($tebal);
        $lebar = self::lebar($teks, $ukuran, $tebal);
        $kiri  = match ($rata) {
            'tengah' => $x - $lebar / 2,
            'kanan'  => $x - $lebar,
            default  => $x,
        };
        $kotak = imagettfbbox($ukuran * 0.75 * self::S, 0, $huruf, $teks);
        $geser = $kotak === false ? 0 : $kotak[0];
        $dasar = $tengahY + self::tinggiHurufBesar($huruf) * $ukuran / 2;
        $px    = (int) round($kiri * self::S) - $geser;
        $py    = (int) round($dasar * self::S);

        if ($bayangan) {
            imagettftext($this->g, $ukuran * 0.75 * self::S, 0, $px + 2 * self::S, $py + 3 * self::S, $this->warna('#000000', 95), $huruf, $teks);
        }

        imagettftext($this->g, $ukuran * 0.75 * self::S, 0, $px, $py, $this->warna($warna), $huruf, $teks);

        return $lebar;
    }

    /**
     * Kotak berisi warna dengan sudut membulat `$jari`.
     */
    public function kotak(float $x, float $y, float $lebar, float $tinggi, float $jari, string $warna, int $alpha = 0): void
    {
        $w  = $this->warna($warna, $alpha);
        $x0 = (int) round($x * self::S);
        $y0 = (int) round($y * self::S);
        $x1 = (int) round(($x + $lebar) * self::S) - 1;
        $y1 = (int) round(($y + $tinggi) * self::S) - 1;
        $r  = (int) round(min($jari, $lebar / 2, $tinggi / 2) * self::S);

        if ($r <= 0) {
            imagefilledrectangle($this->g, $x0, $y0, $x1, $y1, $w);

            return;
        }

        if ($alpha > 0) {
            // Bening: per baris supaya bagian yang bertumpuk tidak lebih gelap.
            for ($py = $y0; $py <= $y1; $py++) {
                $dy = max(0, $y0 + $r - $py - 0.5, $py + 0.5 - ($y1 - $r));
                $dx = $dy > 0 ? $r - sqrt(max(0, $r * $r - $dy * $dy)) : 0;
                imagefilledrectangle($this->g, (int) round($x0 + $dx), $py, (int) round($x1 - $dx), $py, $w);
            }

            return;
        }

        imagefilledrectangle($this->g, $x0 + $r, $y0, $x1 - $r, $y1, $w);
        imagefilledrectangle($this->g, $x0, $y0 + $r, $x1, $y1 - $r, $w);

        foreach ([[$x0 + $r, $y0 + $r], [$x1 - $r, $y0 + $r], [$x0 + $r, $y1 - $r], [$x1 - $r, $y1 - $r]] as [$cx, $cy]) {
            imagefilledellipse($this->g, $cx, $cy, 2 * $r, 2 * $r, $w);
        }
    }

    /**
     * Pil (kotak membulat) bergradien mendatar melewati `$warna` berurutan.
     *
     * @param list<string> $warna paling sedikit dua warna hex
     */
    public function pilGradien(float $x, float $y, float $lebar, float $tinggi, float $jari, array $warna): void
    {
        $x0 = (int) round($x * self::S);
        $x1 = (int) round(($x + $lebar) * self::S) - 1;
        $y0 = $y * self::S;
        $y1 = ($y + $tinggi) * self::S - 1;
        $r  = min($jari, $lebar / 2, $tinggi / 2) * self::S;
        $n  = count($warna) - 1;

        for ($px = $x0; $px <= $x1; $px++) {
            $t   = $x1 === $x0 ? 0 : ($px - $x0) / ($x1 - $x0) * $n;
            $i   = min($n - 1, (int) floor($t));
            $rgb = self::campur($warna[$i], $warna[$i + 1], $t - $i);
            $dx  = max(0, $x0 + $r - $px - 0.5, $px + 0.5 - ($x1 - $r));
            $dy  = $dx > 0 ? $r - sqrt(max(0, $r * $r - $dx * $dx)) : 0;
            imagefilledrectangle($this->g, $px, (int) round($y0 + $dy), $px, (int) round($y1 - $dy), imagecolorallocate($this->g, $rgb[0], $rgb[1], $rgb[2]));
        }
    }

    /**
     * Garis mendatar tipis yang memudar ke kedua ujung.
     */
    public function garisPudar(float $x, float $y, float $lebar, float $tebal, string $warna, int $alphaTengah = 20): void
    {
        $x0 = (int) round($x * self::S);
        $x1 = (int) round(($x + $lebar) * self::S);
        $y0 = (int) round($y * self::S);
        $y1 = (int) round(($y + $tebal) * self::S) - 1;

        for ($px = $x0; $px < $x1; $px++) {
            $t     = ($px - $x0) / max(1, $x1 - $x0);
            $alpha = (int) round(127 - (127 - $alphaTengah) * min(1, sin(M_PI * $t) * 1.6));
            imagefilledrectangle($this->g, $px, $y0, $px, $y1, $this->warna($warna, $alpha));
        }
    }

    /**
     * Garis tegak tipis (pemisah kolom).
     */
    public function garisTegak(float $x, float $y, float $tinggi, float $tebal, string $warna, int $alpha = 0): void
    {
        imagefilledrectangle($this->g, (int) round(($x - $tebal / 2) * self::S), (int) round($y * self::S), (int) round(($x + $tebal / 2) * self::S) - 1, (int) round(($y + $tinggi) * self::S) - 1, $this->warna($warna, $alpha));
    }

    public function lingkaran(float $cx, float $cy, float $jari, string $warna, int $alpha = 0): void
    {
        $d = (int) round(2 * $jari * self::S);
        imagefilledellipse($this->g, (int) round($cx * self::S), (int) round($cy * self::S), $d, $d, $this->warna($warna, $alpha));
    }

    /**
     * Isi JPG 1080 × 1350 mutu 90.
     */
    public function jpg(int $mutu = self::MUTU): string
    {
        $hasil = imagecreatetruecolor(self::LEBAR, self::TINGGI);
        imagecopyresampled($hasil, $this->g, 0, 0, 0, 0, self::LEBAR, self::TINGGI, self::LEBAR * self::S, self::TINGGI * self::S);
        ob_start();
        imagejpeg($hasil, null, $mutu);
        imagedestroy($hasil);

        return (string) ob_get_clean();
    }

    /**
     * Latar ukuran kerja: lebar flyer, rata atas; bagian bawah yang kurang
     * diisi warna baris terbawah latar.
     */
    private static function latar(string $jalur): \GdImage
    {
        if (isset(self::$latar[$jalur])) {
            return self::$latar[$jalur];
        }

        $lebar  = self::LEBAR * self::S;
        $tinggi = self::TINGGI * self::S;
        $dasar  = imagecreatetruecolor($lebar, $tinggi);
        $sumber = is_file($jalur) ? @imagecreatefromjpeg($jalur) : false;

        if ($sumber === false) {
            imagefill($dasar, 0, 0, (int) imagecolorallocate($dasar, 0x1F, 0x3A, 0x8A));

            return self::$latar[$jalur] = $dasar;
        }

        $tinggiSumber = (int) round(imagesy($sumber) * $lebar / imagesx($sumber));
        imagecopyresampled($dasar, $sumber, 0, 0, 0, 0, $lebar, $tinggiSumber, imagesx($sumber), imagesy($sumber));

        if ($tinggiSumber < $tinggi) {
            $bawah = imagecolorat($dasar, (int) ($lebar / 2), $tinggiSumber - 1);
            imagefilledrectangle($dasar, 0, $tinggiSumber, $lebar - 1, $tinggi - 1, $bawah);
        }

        imagedestroy($sumber);

        return self::$latar[$jalur] = $dasar;
    }

    /**
     * Tinggi huruf "H" dibagi ukuran huruf (sekitar 0,72).
     */
    private static function tinggiHurufBesar(string $huruf): float
    {
        if (! isset(self::$tinggiH[$huruf])) {
            $kotak                  = imagettfbbox(75, 0, $huruf, 'H');
            self::$tinggiH[$huruf] = $kotak === false ? 0.72 : ($kotak[1] - $kotak[7]) / 100;
        }

        return self::$tinggiH[$huruf];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function campur(string $a, string $b, float $t): array
    {
        $ra = self::rgb($a);
        $rb = self::rgb($b);

        return [(int) round($ra[0] + ($rb[0] - $ra[0]) * $t), (int) round($ra[1] + ($rb[1] - $ra[1]) * $t), (int) round($ra[2] + ($rb[2] - $ra[2]) * $t)];
    }

    private function warna(string $hex, int $alpha = 0): int
    {
        [$r, $g, $b] = self::rgb($hex);

        return (int) imagecolorallocatealpha($this->g, $r, $g, $b, max(0, min(127, $alpha)));
    }
}
