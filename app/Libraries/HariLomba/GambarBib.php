<?php

namespace App\Libraries\HariLomba;

use Mpdf\Mpdf;
use RuntimeException;

/**
 * Gambar JPG satu nomor atlet (BIB) (K137, K198, K205, K206): 2480 × 1754
 * piksel (210 × 148,5 mm pada 300 dpi), di atas latar unggahan dari
 * `TampilanBib`. Tata letaknya mengikuti latar panitia
 * (`data/bib/latar-bib-panitia-seri-2.jpg`): bidang biru tua di atas dan
 * kotak putih bening di tengah (`KOTAK`).
 *
 * - Bidang atas: logo MilkLife Athletics Challenge di sudut kiri atas dan
 *   kanan atas, kelompok umur (nama dari pengaturan) besar berwarna putih di
 *   tengah di antara keduanya.
 * - Kotak: nomor atlet sebesar mungkin berwarna biru tua, lalu nama atlet
 *   dan sekolah (keduanya huruf besar) di dekat tepi bawah kotak sebagai hiasan: kecil,
 *   berukuran sama, putih bergaris tepi hitam tipis. Sekolah dua baris hanya
 *   bila perlu.
 * - Warna tulisan tetap. Tanpa kepala lain (nama acara atau seri).
 * - Latar unggahan dipakai apa adanya, tanpa pita atau kotak tambahan. Tanpa
 *   latar, BIB polos: hitam di atas tepi atas kotak, putih di bawahnya.
 * - BIB cadangan (`cadangan` true, K256): sama, tetapi nama dan sekolah
 *   diganti dua garis isian tipis berlabel kecil "Nama" dan "Sekolah" untuk
 *   ditulis tangan (putih bergaris tepi hitam; tanpa latar hitam).
 *
 * Tata letak dalam milimeter (`tataLetak()`) dipakai juga oleh PDF
 * (`CetakBib`), jadi gambar dan PDF selalu sama. Tulisan yang terlalu lebar
 * dikecilkan supaya muat dan tidak pernah keluar dari bidangnya.
 *
 * Huruf tanpa kait (sans-serif, K205): Barlow Condensed 800 (huruf tampilan
 * web, OFL, K155) dari `public/aset/vendor/barlow-condensed/`, dibuat
 * `npm run vendor`; bila berkasnya tidak ada, DejaVu Sans Bold dari paket mPDF.
 *
 *     $gambar = new GambarBib(TampilanBib::dariPengaturan(), TampilanBib::logoPng());
 *     $jpg    = $gambar->jpg(['nomor_dada' => '2001', 'kelompok_umur' => 'KU 10', 'nama' => 'Nama Atlet', 'sekolah' => 'SD Contoh']);
 */
final class GambarBib
{
    /**
     * Ukuran satu BIB dalam milimeter.
     */
    public const LEBAR_MM = 210;

    public const TINGGI_MM = 148.5;

    /**
     * Kotak putih bening di tengah latar panitia: kiri, atas, kanan, bawah
     * (mm), diukur dari latar panitia terbaru (2 Desember 2026). Bidang di
     * atas kotak (0 sampai `KOTAK[1]`) adalah bidang kelompok umur.
     */
    public const KOTAK = [10.3, 37.8, 199.7, 141.2];

    /**
     * Logo di sudut kiri atas dan kanan atas: tinggi, lebar paling besar, dan
     * jarak dari tepi kiri/kanan kertas (mm). Logo berada di tengah tegak
     * bidang kelompok umur.
     */
    private const LOGO_TINGGI = 30.0;

    private const LOGO_LEBAR_MAKS = 40.0;

    private const LOGO_TEPI = 8.0;

    /**
     * Kelompok umur: tinggi huruf besar paling tinggi dan jarak paling dekat
     * ke logo (mm); titik tengah tegaknya di tengah bidang kelompok umur.
     */
    private const KU_TINGGI = 26.0;

    private const KU_JARAK = 5.0;

    /**
     * Isi kotak (mm): jarak kiri-kanan dari tepi kotak, jarak atas nomor dari
     * tepi atas kotak, jarak bawah nomor bila tanpa nama dan sekolah, dan
     * tinggi huruf besar nomor paling tinggi.
     */
    private const ISI_TEPI = 7.0;

    private const ISI_ATAS = 5.0;

    private const ISI_BAWAH = 6.0;

    private const NOMOR_TINGGI = 78.0;

    /**
     * Nama dan sekolah di dekat tepi bawah kotak (mm): tinggi huruf besar,
     * jarak garis dasar baris terakhir dari tepi bawah kotak (cukup untuk
     * kaki huruf g, j, p, y dan garis tepinya), jarak antarbaris (kali tinggi
     * huruf besar), jarak nomor ke nama, dan baris sekolah paling banyak.
     */
    private const HIASAN_TINGGI = 4.2;

    private const HIASAN_BAWAH = 2.6;

    private const HIASAN_BARIS = 1.6;

    private const NOMOR_JARAK = 4.0;

    private const SEKOLAH_BARIS_MAKS = 2;

    /**
     * BIB cadangan (K256): dua garis isian tulis tangan (mm) menggantikan
     * nama dan sekolah. Garis bawah (sekolah) sejauh `ISIAN_BAWAH` dari tepi
     * bawah kotak, garis nama `ISIAN_JARAK` di atasnya, ruang tulis di atas
     * garis nama `ISIAN_RUANG`, tebal garis `ISIAN_TEBAL`, tinggi huruf besar
     * label kecil "Nama" dan "Sekolah", dan jarak label ke garis.
     */
    private const ISIAN_BAWAH = 4.5;

    private const ISIAN_JARAK = 10.0;

    private const ISIAN_RUANG = 7.5;

    public const ISIAN_TEBAL = 0.5;

    private const ISIAN_LABEL_TINGGI = 3.2;

    private const ISIAN_LABEL_JARAK = 2.5;

    public const WARNA_KU = '#FFFFFF';

    public const WARNA_NOMOR = '#021F7B';

    /**
     * Nama dan sekolah: putih dengan garis tepi hitam setebal `GARIS_MM` di
     * luar huruf.
     */
    public const WARNA_HIASAN = '#FFFFFF';

    public const WARNA_GARIS = '#000000';

    public const GARIS_MM = 0.25;

    /**
     * Tanpa latar: BIB polos, hitam di atas (bidang kelompok umur) dan putih
     * di bawah, berbatas di tepi atas kotak (`KOTAK[1]`).
     */
    public const WARNA_ATAS_POLOS = '#000000';

    public const WARNA_BAWAH_POLOS = '#FFFFFF';

    /**
     * Piksel per milimeter pada 300 dpi.
     */
    private const MM = 300 / 25.4;

    private const MUTU = 90;

    /**
     * Perbandingan tinggi huruf besar dengan ukuran huruf, per berkas huruf.
     *
     * @var array<string, float>
     */
    private static array $tinggiHurufBesar = [];

    /**
     * Gambar dasar yang sama untuk semua BIB: latar, kotak, dan logo.
     */
    private \GdImage $dasar;

    private string $huruf;

    /**
     * Latar unggahan terpakai; tanpa latar, garis isian BIB cadangan hitam.
     */
    private bool $adaLatar = false;

    /**
     * Ukuran logo dalam milimeter: [lebar, tinggi]; `null` bila tanpa logo.
     *
     * @var array{0: float, 1: float}|null
     */
    private ?array $ukuranLogo = null;

    public function __construct(
        TampilanBib $tampilan,
        ?string $logoPng,
        ?string $latarJpg = null,
    ) {
        $this->huruf = self::huruf();
        $this->dasar = $this->buatDasar($logoPng, $latarJpg ?? $tampilan->latarJpg());
    }

    public function __destruct()
    {
        imagedestroy($this->dasar);
    }

    /**
     * Berkas huruf untuk semua tulisan BIB, di JPG dan PDF: Barlow Condensed
     * 800, atau DejaVu Sans Bold. Keduanya huruf tanpa kait (sans-serif,
     * K205); tidak pernah jatuh ke huruf lain.
     *
     * `$barlow`: jalur Barlow Condensed lain, hanya untuk uji.
     *
     * @throws RuntimeException Bila keduanya tidak ada.
     */
    public static function huruf(?string $barlow = null): string
    {
        $barlow ??= FCPATH . 'aset/vendor/barlow-condensed/barlow-condensed-latin-800-normal.ttf';

        if (is_file($barlow)) {
            return $barlow;
        }

        $dejavu = dirname((string) (new \ReflectionClass(Mpdf::class))->getFileName(), 2) . '/ttfonts/DejaVuSans-Bold.ttf';

        if (! is_file($dejavu)) {
            throw new RuntimeException('Huruf DejaVu Sans tidak ditemukan di paket mPDF. Jalankan composer install di server, lalu coba lagi.');
        }

        return $dejavu;
    }

    /**
     * Tata letak satu BIB dalam milimeter, untuk JPG dan PDF.
     *
     * - `ku`, `nomor`, `nama`: satu baris: teks, ukuran huruf (pt), titik
     *   tengah mendatar `x`, dan garis dasar `dasar`. Teks kosong = tidak dicetak.
     * - `sekolah`: satu atau dua baris, seukuran nama.
     * - `tulisan`: semua baris yang dicetak beserta warnanya; `garis` true =
     *   diberi garis tepi hitam (`GARIS_MM`).
     * - `logo`: dua kotak [x, y, lebar, tinggi] (sudut kiri atas, sudut kanan
     *   atas), kosong bila tanpa logo.
     * - `isian`: BIB cadangan (`cadangan` true, K256): garis isian nama dan
     *   sekolah [x1, x2, y] untuk ditulis tangan, menggantikan nama dan
     *   sekolah; labelnya ikut `tulisan`. Kosong untuk BIB biasa.
     *
     * @param array{nomor_dada: string, kelompok_umur: string, nama?: string, sekolah?: string, cadangan?: bool} $atlet
     * @param array{0: float, 1: float}|null                                                  $ukuranLogo [lebar, tinggi] mm
     *
     * @return array{ku: array{teks: string, pt: float, x: float, dasar: float}, nomor: array{teks: string, pt: float, x: float, dasar: float}, nama: array{teks: string, pt: float, x: float, dasar: float}, sekolah: list<array{teks: string, pt: float, x: float, dasar: float}>, tulisan: list<array{teks: string, pt: float, x: float, dasar: float, warna: string, garis: bool}>, logo: list<array{0: float, 1: float, 2: float, 3: float}>, isian: list<array{label: string, x1: float, x2: float, y: float}>}
     */
    public static function tataLetak(array $atlet, ?array $ukuranLogo, string $huruf): array
    {
        $tengahX = self::LEBAR_MM / 2;
        $logo    = [];
        $tepiKu  = self::LOGO_TEPI;

        if ($ukuranLogo !== null) {
            [$lebar, $tinggi] = $ukuranLogo;
            $logo[] = [self::LOGO_TEPI, (self::KOTAK[1] - $tinggi) / 2, $lebar, $tinggi];
            $logo[] = [self::LEBAR_MM - self::LOGO_TEPI - $lebar, (self::KOTAK[1] - $tinggi) / 2, $lebar, $tinggi];
            $tepiKu = self::LOGO_TEPI + $lebar + self::KU_JARAK;
        }

        $ku = self::baris(trim($atlet['kelompok_umur']), $huruf, self::KU_TINGGI, self::LEBAR_MM - 2 * $tepiKu, $tengahX, self::KOTAK[1] / 2);

        // Nama dan sekolah seukuran: ukuran terkecil yang membuat keduanya muat.
        $lebarIsi = self::KOTAK[2] - self::KOTAK[0] - 2 * self::ISI_TEPI;
        $teksNama = mb_strtoupper(trim($atlet['nama'] ?? ''));
        $nama     = self::baris($teksNama, $huruf, self::HIASAN_TINGGI, $lebarIsi, $tengahX, 0);
        $sekolah  = self::bungkus(mb_strtoupper(trim($atlet['sekolah'] ?? '')), $huruf, self::HIASAN_TINGGI, $lebarIsi);
        $ptHiasan = min($teksNama === '' ? INF : $nama['pt'], $sekolah['baris'] === [] ? INF : $sekolah['pt']);
        $hiasan   = [...($teksNama === '' ? [] : [$teksNama]), ...$sekolah['baris']];

        // Nama dan sekolah dari bawah ke atas, baris terakhir dekat tepi bawah kotak.
        $baris = [];
        $bawah = self::KOTAK[3] - self::ISI_BAWAH;
        $isian = [];

        if (! empty($atlet['cadangan'])) {
            // BIB cadangan (K256): garis isian nama dan sekolah, tanpa teks nama dan sekolah.
            [$isian, $label] = self::isian($huruf);
            $hiasan          = [];
            $teksNama        = '';
            $nama            = self::baris('', $huruf, self::HIASAN_TINGGI, $lebarIsi, $tengahX, 0);
            $bawah           = $isian[0]['y'] - self::ISIAN_RUANG;
            $baris           = $label;
        }

        if ($hiasan !== []) {
            $tinggiH = self::tinggiHuruf($huruf, $ptHiasan);
            $dasar   = self::KOTAK[3] - self::HIASAN_BAWAH - (count($hiasan) - 1) * $tinggiH * self::HIASAN_BARIS;
            $bawah   = $dasar - $tinggiH - self::NOMOR_JARAK;

            foreach ($hiasan as $i => $teks) {
                $baris[] = ['teks' => $teks, 'pt' => round($ptHiasan, 2), 'x' => $tengahX, 'dasar' => round($dasar + $i * $tinggiH * self::HIASAN_BARIS, 2)];
            }
        }

        // Nomor mengisi ruang di atas nama, paling tinggi NOMOR_TINGGI, di tengah ruangnya.
        $atas  = self::KOTAK[1] + self::ISI_ATAS;
        $nomor = self::baris(trim($atlet['nomor_dada']), $huruf, min(self::NOMOR_TINGGI, $bawah - $atas), $lebarIsi, $tengahX, ($atas + $bawah) / 2);

        if ($teksNama !== '') {
            $nama = array_shift($baris);
        }

        $tulisan = [
            [...$ku, 'warna' => self::WARNA_KU, 'garis' => false],
            [...$nomor, 'warna' => self::WARNA_NOMOR, 'garis' => false],
            [...$nama, 'warna' => self::WARNA_HIASAN, 'garis' => true],
        ];

        foreach ($baris as $b) {
            $tulisan[] = [...$b, 'warna' => self::WARNA_HIASAN, 'garis' => true];
        }

        return [
            'ku'      => $ku,
            'nomor'   => $nomor,
            'nama'    => $nama,
            'sekolah' => $isian === [] ? $baris : [],
            'tulisan' => array_values(array_filter($tulisan, static fn (array $t): bool => $t['teks'] !== '')),
            'logo'    => $logo,
            'isian'   => $isian,
        ];
    }

    /**
     * Garis isian BIB cadangan (K256) dan labelnya: garis nama lalu garis
     * sekolah, mulai setelah label terlebar sampai tepi kanan isi kotak.
     * Label rata kiri dengan garis dasar setinggi garisnya.
     *
     * @return array{0: list<array{label: string, x1: float, x2: float, y: float}>, 1: list<array{teks: string, pt: float, x: float, dasar: float}>}
     */
    private static function isian(string $huruf): array
    {
        $kiri   = self::KOTAK[0] + self::ISI_TEPI;
        $kanan  = self::KOTAK[2] - self::ISI_TEPI;
        $ySek   = self::KOTAK[3] - self::ISIAN_BAWAH;
        $pt     = self::baris('H', $huruf, self::ISIAN_LABEL_TINGGI, $kanan - $kiri, 0, 0)['pt'];
        $daftar = ['Nama' => $ySek - self::ISIAN_JARAK, 'Sekolah' => $ySek];
        $lebar  = max(array_map(static fn (string $t): float => self::lebarTeks($t, $huruf, $pt), array_keys($daftar)));
        $garis  = [];
        $label  = [];

        foreach ($daftar as $teks => $y) {
            $garis[] = ['label' => $teks, 'x1' => round($kiri + $lebar + self::ISIAN_LABEL_JARAK, 2), 'x2' => round($kanan, 2), 'y' => round($y, 2)];
            $label[] = ['teks' => $teks, 'pt' => $pt, 'x' => round($kiri + self::lebarTeks($teks, $huruf, $pt) / 2, 2), 'dasar' => round($y, 2)];
        }

        return [$garis, $label];
    }

    /**
     * Ukuran logo [lebar, tinggi] mm dari ukuran gambarnya dalam piksel:
     * setinggi `LOGO_TINGGI`, kecuali logo lebar yang dibatasi `LOGO_LEBAR_MAKS`.
     *
     * @return array{0: float, 1: float}
     */
    public static function ukuranLogo(int $lebarPx, int $tinggiPx): array
    {
        $lebar = self::LOGO_TINGGI * $lebarPx / max(1, $tinggiPx);

        if ($lebar > self::LOGO_LEBAR_MAKS) {
            return [self::LOGO_LEBAR_MAKS, self::LOGO_LEBAR_MAKS * $tinggiPx / max(1, $lebarPx)];
        }

        return [$lebar, self::LOGO_TINGGI];
    }

    /**
     * @param array{nomor_dada: string, kelompok_umur: string, nama?: string, sekolah?: string, cadangan?: bool} $atlet
     */
    public function jpg(array $atlet, int $mutu = self::MUTU): string
    {
        $gambar = imagecreatetruecolor(TampilanBib::LEBAR, TampilanBib::TINGGI);
        imagecopy($gambar, $this->dasar, 0, 0, 0, 0, TampilanBib::LEBAR, TampilanBib::TINGGI);
        imagealphablending($gambar, true);

        $letak = self::tataLetak($atlet, $this->ukuranLogo, $this->huruf);

        foreach ($letak['isian'] as $garis) {
            $this->garisIsian($gambar, $garis);
        }

        foreach ($letak['tulisan'] as $baris) {
            $this->tulis($gambar, $baris);
        }

        // Tandai 300 dpi supaya aplikasi cetak memakai ukuran 210 × 148,5 mm.
        imageresolution($gambar, 300, 300);
        ob_start();
        imagejpeg($gambar, null, $mutu);
        imagedestroy($gambar);

        return (string) ob_get_clean();
    }

    private function buatDasar(?string $logoPng, ?string $latarJpg): \GdImage
    {
        $dasar = imagecreatetruecolor(TampilanBib::LEBAR, TampilanBib::TINGGI);
        $latar = $latarJpg === null ? false : @imagecreatefromstring($latarJpg);

        if ($latar !== false) {
            imagecopyresampled($dasar, $latar, 0, 0, 0, 0, TampilanBib::LEBAR, TampilanBib::TINGGI, imagesx($latar), imagesy($latar));
            imagedestroy($latar);
            $this->adaLatar = true;
        } else {
            // BIB polos: hitam di atas, putih di bawah, berbatas di tepi atas kotak.
            imagefill($dasar, 0, 0, self::warna($dasar, self::WARNA_BAWAH_POLOS));
            imagefilledrectangle($dasar, 0, 0, TampilanBib::LEBAR - 1, self::px(self::KOTAK[1]) - 1, self::warna($dasar, self::WARNA_ATAS_POLOS));
        }

        imagealphablending($dasar, true);

        $logo = $logoPng === null ? false : @imagecreatefromstring($logoPng);

        if ($logo !== false) {
            $this->ukuranLogo = self::ukuranLogo(imagesx($logo), imagesy($logo));
            $letak            = self::tataLetak(['nomor_dada' => '', 'kelompok_umur' => ''], $this->ukuranLogo, $this->huruf);

            foreach ($letak['logo'] as [$x, $y, $l, $t]) {
                imagecopyresampled($dasar, $logo, self::px($x), self::px($y), 0, 0, self::px($l), self::px($t), imagesx($logo), imagesy($logo));
            }

            imagedestroy($logo);
        }

        return $dasar;
    }

    /**
     * Garis isian BIB cadangan (K256): di atas latar putih bergaris tepi
     * hitam tipis seperti tulisan nama; tanpa latar hitam polos.
     *
     * @param array{x1: float, x2: float, y: float} $garis
     */
    private function garisIsian(\GdImage $gambar, array $garis): void
    {
        $setengah = self::ISIAN_TEBAL / 2;

        if ($this->adaLatar) {
            $tepi = $setengah + self::GARIS_MM;
            imagefilledrectangle($gambar, self::px($garis['x1'] - self::GARIS_MM), self::px($garis['y'] - $tepi), self::px($garis['x2'] + self::GARIS_MM), self::px($garis['y'] + $tepi), self::warna($gambar, self::WARNA_GARIS));
            imagefilledrectangle($gambar, self::px($garis['x1']), self::px($garis['y'] - $setengah), self::px($garis['x2']), self::px($garis['y'] + $setengah), self::warna($gambar, self::WARNA_HIASAN));

            return;
        }

        imagefilledrectangle($gambar, self::px($garis['x1']), self::px($garis['y'] - $setengah), self::px($garis['x2']), self::px($garis['y'] + $setengah), self::warna($gambar, self::WARNA_GARIS));
    }

    /**
     * Tulis satu baris rata tengah dengan garis dasar dari `tataLetak()`.
     * Garis tepi: tulisan hitam digeser melingkar sejauh `GARIS_MM` di
     * bawah tulisan berwarna.
     *
     * @param array{teks: string, pt: float, x: float, dasar: float, warna: string, garis: bool} $baris
     */
    private function tulis(\GdImage $gambar, array $baris): void
    {
        // Ukuran huruf GD dalam titik pada 96 dpi; gambar ini 300 dpi.
        $ukuran = $baris['pt'] * 300 / 96;
        $kotak  = imagettfbbox($ukuran, 0, $this->huruf, $baris['teks']);
        $lebar  = $kotak === false ? 0 : $kotak[2] - $kotak[0];
        $x      = (int) round(self::px($baris['x']) - $lebar / 2) - ($kotak === false ? 0 : $kotak[0]);
        $y      = self::px($baris['dasar']);

        if ($baris['garis']) {
            $hitam = self::warna($gambar, self::WARNA_GARIS);
            $jari  = self::GARIS_MM * self::MM;

            for ($sudut = 0; $sudut < 360; $sudut += 15) {
                $dx = (int) round($jari * cos(deg2rad($sudut)));
                $dy = (int) round($jari * sin(deg2rad($sudut)));
                imagettftext($gambar, $ukuran, 0, $x + $dx, $y + $dy, $hitam, $this->huruf, $baris['teks']);
            }
        }

        imagettftext($gambar, $ukuran, 0, $x, $y, self::warna($gambar, $baris['warna']), $this->huruf, $baris['teks']);
    }

    /**
     * Satu baris teks: ukuran huruf (pt) supaya tinggi huruf besarnya
     * `$tinggi` mm, dikecilkan bila lebih lebar dari `$lebarMaks` mm; garis
     * dasar supaya tengah huruf besar di `$tengahY`.
     *
     * @return array{teks: string, pt: float, x: float, dasar: float}
     */
    private static function baris(string $teks, string $huruf, float $tinggi, float $lebarMaks, float $tengahX, float $tengahY): array
    {
        $rasio = self::tinggiHurufBesar($huruf);
        $pt    = $tinggi / ($rasio * 25.4 / 72);

        if ($teks !== '') {
            $lebar = self::lebarTeks($teks, $huruf, $pt);

            if ($lebar > $lebarMaks) {
                $pt *= $lebarMaks / $lebar;
            }
        }

        return ['teks' => $teks, 'pt' => round($pt, 2), 'x' => $tengahX, 'dasar' => round($tengahY + $rasio * $pt * 25.4 / 72 / 2, 2)];
    }

    /**
     * Teks sekolah: satu baris bila muat; bila tidak, dibungkus per kata
     * menjadi dua baris; bila dua baris belum cukup, huruf dikecilkan sedikit
     * demi sedikit sampai muat.
     *
     * @return array{baris: list<string>, pt: float}
     */
    private static function bungkus(string $teks, string $huruf, float $tinggi, float $lebarMaks): array
    {
        $pt    = $tinggi / (self::tinggiHurufBesar($huruf) * 25.4 / 72);
        $baris = [];

        if ($teks === '') {
            return ['baris' => [], 'pt' => $pt];
        }

        $kata = preg_split('/\s+/u', $teks) ?: [$teks];

        for ($coba = 0; $coba < 100; $coba++) {
            $baris = [];
            $kini  = '';

            foreach ($kata as $k) {
                $calon = $kini === '' ? $k : $kini . ' ' . $k;

                if ($kini !== '' && self::lebarTeks($calon, $huruf, $pt) > $lebarMaks) {
                    $baris[] = $kini;
                    $kini    = $k;
                } else {
                    $kini = $calon;
                }
            }

            $baris[] = $kini;
            $muat    = count($baris) <= self::SEKOLAH_BARIS_MAKS;

            foreach ($baris as $b) {
                $muat = $muat && self::lebarTeks($b, $huruf, $pt) <= $lebarMaks;
            }

            if ($muat) {
                break;
            }

            $pt *= 0.96;
        }

        return ['baris' => $baris, 'pt' => $pt];
    }

    /**
     * Lebar tulisan (mm) pada ukuran `$pt`.
     */
    private static function lebarTeks(string $teks, string $huruf, float $pt): float
    {
        // GD: ukuran 100 pada 96 dpi = 100 pt; piksel 96 dpi ke mm.
        $kotak = imagettfbbox(100, 0, $huruf, $teks);

        return $kotak === false ? 0.0 : ($kotak[2] - $kotak[0]) * 25.4 / 96 * $pt / 100;
    }

    /**
     * Tinggi huruf besar (mm) pada ukuran `$pt`.
     */
    private static function tinggiHuruf(string $huruf, float $pt): float
    {
        return self::tinggiHurufBesar($huruf) * $pt * 25.4 / 72;
    }

    /**
     * Tinggi huruf "H" dibagi ukuran huruf (sekitar 0,7).
     */
    private static function tinggiHurufBesar(string $huruf): float
    {
        if (! isset(self::$tinggiHurufBesar[$huruf])) {
            $kotak = imagettfbbox(100, 0, $huruf, 'H');
            // 100 pt pada 96 dpi = 133,3 piksel per em.
            self::$tinggiHurufBesar[$huruf] = $kotak === false ? 0.7 : ($kotak[1] - $kotak[7]) / (100 * 96 / 72);
        }

        return self::$tinggiHurufBesar[$huruf];
    }

    private static function px(float $mm): int
    {
        return (int) round($mm * self::MM);
    }

    private static function warna(\GdImage $gambar, string $hex): int
    {
        return (int) imagecolorallocate($gambar, (int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2)));
    }
}
