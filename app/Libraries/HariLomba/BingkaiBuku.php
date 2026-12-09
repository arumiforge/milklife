<?php

namespace App\Libraries\HariLomba;

use App\Libraries\KertasPdf;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;

/**
 * Bingkai bersama Buku Acara (F15-18) dan Buku Hasil (F15-15), K294:
 *
 * - huruf: Courier New untuk isi (`PdfHariLomba::opsiHurufResmi()`, K290)
 *   ditambah Caladea (OFL, `font/OFL-Caladea.txt`) untuk kaki;
 * - **kaki gaya contoh Hasil POPDA**: "n | N A M A  A C A R A" rata kiri,
 *   tebal miring berspasi, garis tipis di atasnya, tanpa jumlah halaman
 *   (`kaki()`, teks dari `PengaturanBuku::teksKaki()`). Jarak huruf dan kata
 *   memakai `letter-spacing` dan `word-spacing`, bukan spasi di antara huruf:
 *   spasi Caladea di mPDF terlalu sempit sehingga kaki terbaca
 *   "2|MILKLIFE" (K295);
 * - **sampul** gambar unggahan satu halaman penuh tanpa kepala dan kaki
 *   (`tulisSampul()`); tanpa gambar, tanpa sampul. Nomor halaman isi mulai
 *   dari 1 setelah sampul;
 * - **hitung Hal.** dua lintasan (`denganHal()`): lintasan pertama mencatat
 *   halaman awal tiap bagian (`catatHalaman()`), lintasan kedua mengisi
 *   nomornya di daftar (jadwal atau daftar isi).
 *
 *     $buku = BingkaiBuku::denganHal(static function (array $hal, array &$catat) use ($kertas): Mpdf {
 *         $mpdf = BingkaiBuku::mpdf($kertas);
 *         $ada  = BingkaiBuku::tulisSampul($mpdf, PengaturanBuku::gambar('sampul_acara'));
 *         $mpdf->WriteHTML($css, HTMLParserMode::HEADER_CSS);
 *         BingkaiBuku::tulis($mpdf, BingkaiBuku::kaki());
 *         // daftar memakai $hal['babak-12'] ?? '' sebagai Hal.; tiap bagian:
 *         BingkaiBuku::tulis($mpdf, BingkaiBuku::pindahHalaman('kepala3', [], $ada));
 *         BingkaiBuku::catatHalaman($mpdf, $catat, 'babak-12');
 *         return $mpdf;
 *     });
 *     $buku['pdf'];       // isi berkas
 *     $buku['halaman'];   // ['babak-12' => 5, …]
 */
final class BingkaiBuku
{
    /**
     * Nama huruf kaki di mPDF.
     */
    public const HURUF_KAKI = 'caladea';

    /**
     * Berkas Caladea per gaya mPDF, di `font/`.
     *
     * @var array<string, string>
     */
    public const BERKAS_HURUF_KAKI = ['R' => 'Caladea-Regular.ttf', 'B' => 'Caladea-Bold.ttf', 'I' => 'Caladea-Italic.ttf', 'BI' => 'Caladea-BoldItalic.ttf'];

    /**
     * Skala huruf kedua buku (pt), sama untuk unsur yang setara: isi, tabel,
     * judul kolom, judul acara, heat, babak, dan nomor, serta kop memakai
     * `UKURAN_ISI` (judul dibedakan dengan tebal, bukan ukuran); catatan
     * kecil (keterangan, angin per lompatan, rincian Trilomba) dan kaki
     * memakai `UKURAN_KECIL`.
     */
    public const UKURAN_ISI = 10;

    public const UKURAN_KECIL = 9;

    /**
     * Ukuran huruf kaki (pt).
     */
    public const UKURAN_KAKI = self::UKURAN_KECIL;

    /**
     * Jarak antarhuruf dan tambahan jarak antarkata kaki (CSS mPDF).
     */
    public const JARAK_HURUF_KAKI = '0.6mm';

    public const JARAK_KATA_KAKI = '1.4mm';

    /**
     * Margin kiri dan kanan isi (mm).
     */
    public const MARGIN = 13;

    /**
     * Kunci catatan halaman: hanya halaman yang dicatat, dipakai `denganHal()`.
     */
    public const KUNCI_HALAMAN = '__halaman';

    /**
     * Opsi mPDF huruf buku: Courier New (isi) dan Caladea (kaki).
     *
     * @return array<string, mixed>
     */
    public static function opsiHuruf(): array
    {
        $opsi = PdfHariLomba::opsiHurufResmi();
        $opsi['fontdata'][self::HURUF_KAKI] = self::BERKAS_HURUF_KAKI;

        return $opsi;
    }

    /**
     * mPDF buku, A4 atau F4 tegak. Margin atas dan kepala bisa diganti per
     * bagian lewat atribut `<pagebreak margin-top="…">`.
     *
     * @param array<string, mixed> $opsi opsi tambahan (margin atas, kepala)
     */
    public static function mpdf(string $kertas, array $opsi = []): Mpdf
    {
        $mpdf = PdfHariLomba::mpdf($opsi + KertasPdf::opsi($kertas) + [
            'margin_left'   => self::MARGIN,
            'margin_right'  => self::MARGIN,
            'margin_top'    => 36,
            'margin_header' => 9,
            'margin_bottom' => 16,
            'margin_footer' => 7,
        ] + self::opsiHuruf());
        // Judul tepat sebelum tabel ikut pindah halaman bersama tabelnya.
        $mpdf->use_kwt = true;
        // Ukuran huruf tabel tetap di semua halaman: tabel tidak dikecilkan
        // supaya muat; kolom panjang turun baris.
        $mpdf->shrink_tables_to_fit = 1;

        return $mpdf;
    }

    /**
     * Teks kaki untuk halaman `$halaman`: "12 | MILKLIFE ATHLETICS CHALLENGE"
     * (PDF memakai `{PAGENO}`); renggangnya dari gaya `kaki()`.
     */
    public static function teksKaki(string $halaman, ?string $kaki = null): string
    {
        return $halaman . ' | ' . trim((string) preg_replace('/\s+/u', ' ', $kaki ?? PengaturanBuku::teksKaki()));
    }

    /**
     * Definisi kaki halaman bernama `kaki` (HTML mPDF), garis tipis di atas.
     */
    public static function kaki(?string $kaki = null): string
    {
        return '<htmlpagefooter name="kaki"><div data-kaki-buku style="border-top: 0.2mm solid #000000; padding-top: 1.2mm; text-align: left; font-family: '
            . self::HURUF_KAKI . '; font-weight: bold; font-style: italic; font-size: ' . self::UKURAN_KAKI . 'pt; letter-spacing: ' . self::JARAK_HURUF_KAKI . '; word-spacing: ' . self::JARAK_KATA_KAKI . '; color: #000000;">'
            . esc(self::teksKaki('{PAGENO}', $kaki)) . '</div></htmlpagefooter>';
    }

    /**
     * Halaman sampul: gambar satu halaman penuh tanpa kepala dan kaki,
     * dipaskan ke kertas tanpa terpotong dan diletakkan di tengah. Tanpa
     * gambar tidak ada halaman yang dibuat. `true` bila sampul ditulis.
     */
    public static function tulisSampul(Mpdf $mpdf, ?string $gambar): bool
    {
        $ukuran = $gambar === null ? false : @getimagesize($gambar);

        if ($ukuran === false || $ukuran[0] < 1 || $ukuran[1] < 1) {
            return false;
        }

        $mpdf->AddPageByArray(['margin-left' => 0, 'margin-right' => 0, 'margin-top' => 0, 'margin-bottom' => 0, 'margin-header' => 0, 'margin-footer' => 0]);
        $skala = min($mpdf->w / $ukuran[0], $mpdf->h / $ukuran[1]);
        $lebar = $ukuran[0] * $skala;
        $tinggi = $ukuran[1] * $skala;
        $mpdf->Image($gambar, ($mpdf->w - $lebar) / 2, ($mpdf->h - $tinggi) / 2, $lebar, $tinggi, '', '', true, false);

        return true;
    }

    /**
     * Atribut `<pagebreak>` untuk memulai halaman isi pertama setelah sampul
     * (nomor halaman mulai lagi dari 1) atau bagian baru.
     *
     * @param array<string, int|string> $tambah atribut lain (margin-top, …)
     */
    public static function pindahHalaman(string $kepala, array $tambah = [], bool $mulaiLagi = false): string
    {
        // Margin ditulis lengkap: halaman sampul memakai margin 0 yang terbawa ke halaman berikutnya.
        $atribut = ['odd-header-name' => 'html_' . $kepala, 'odd-header-value' => 'on', 'odd-footer-name' => 'html_kaki', 'odd-footer-value' => 'on']
            + $tambah + ['margin-left' => self::MARGIN, 'margin-right' => self::MARGIN, 'margin-bottom' => 16, 'margin-header' => 9, 'margin-footer' => 7];

        if ($mulaiLagi) {
            $atribut['resetpagenum'] = 1;
        }

        // Angka margin dalam mm; tanpa satuan mPDF membacanya sebagai piksel.
        return '<pagebreak ' . implode(' ', array_map(static fn (string $k, int|string $v): string => $k . '="' . esc(is_int($v) && str_starts_with($k, 'margin-') ? $v . 'mm' : (string) $v, 'attr') . '"', array_keys($atribut), $atribut)) . ' />';
    }

    /**
     * Catat halaman (nomor tercetak) tempat bagian `$kunci` dimulai.
     *
     * @param array<string, mixed> $hal
     */
    public static function catatHalaman(Mpdf $mpdf, array &$hal, string $kunci): void
    {
        $hal[self::KUNCI_HALAMAN][$kunci] ??= max(1, (int) $mpdf->docPageNum($mpdf->page));
    }

    /**
     * Penanda halaman tak terlihat untuk bagian `$kunci`, ditaruh di judul
     * bagian. Dipakai `catatTanda()` bila judul ditulis bersama isinya dalam
     * blok `page-break-inside: avoid` yang bisa pindah halaman.
     */
    public static function tanda(string $kunci): string
    {
        return '<a name="' . esc(self::namaTanda($kunci), 'attr') . '"></a>';
    }

    /**
     * Catat halaman tempat penanda `tanda($kunci)` tercetak; tanpa penanda,
     * halaman sekarang.
     *
     * @param array<string, mixed> $hal
     */
    public static function catatTanda(Mpdf $mpdf, array &$hal, string $kunci): void
    {
        $halaman = $mpdf->internallink[self::namaTanda($kunci)]['PAGE'] ?? $mpdf->page;
        $hal[self::KUNCI_HALAMAN][$kunci] ??= max(1, (int) $mpdf->docPageNum($halaman));
    }

    private static function namaTanda(string $kunci): string
    {
        return 'hal-' . $kunci;
    }

    /**
     * Buat PDF dua lintasan: `$tulis` dipanggil dengan peta halaman kosong,
     * lalu sekali lagi dengan peta hasil lintasan pertama, supaya kolom Hal.
     * menunjuk halaman yang benar. Lintasan kedua hanya mengisi angka di
     * kolom selebar tetap, jadi halaman tidak bergeser.
     *
     * @param callable $tulis fn (array<string, int> $hal, array &$catat): Mpdf; `$catat` diisi `catatHalaman()`
     *
     * @return array{pdf: string, halaman: array<string, int>}
     */
    public static function denganHal(callable $tulis): array
    {
        $catat = [];
        $tulis([], $catat);
        $hal   = $catat[self::KUNCI_HALAMAN] ?? [];
        $catat = [];
        $mpdf  = $tulis($hal, $catat);

        return ['pdf' => $mpdf->Output('', 'S'), 'halaman' => $catat[self::KUNCI_HALAMAN] ?? []];
    }

    /**
     * Tulis HTML isi (tanpa `<html>`) ke mPDF.
     */
    public static function tulis(Mpdf $mpdf, string $html): void
    {
        $mpdf->WriteHTML($html, HTMLParserMode::HTML_BODY);
    }

    /**
     * Banyak huruf `=` selebar isi halaman untuk garis `====` huruf mono
     * berukuran `$pt` (lebar huruf Courier 0,6 em).
     */
    public static function lebarGaris(string $kertas, float $pt): int
    {
        $lebar = (KertasPdf::sah($kertas) === KertasPdf::F4 ? 215 : 210) - 2 * self::MARGIN;

        return (int) floor($lebar / ($pt * 0.6 * 25.4 / 72));
    }
}
