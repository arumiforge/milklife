<?php

namespace App\Libraries\HariLomba;

use App\Controllers\Admin\Pengaturan\AcaraController;
use App\Libraries\KertasPdf;
use App\Libraries\Unggahan;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Bagian bersama PDF hari lomba (F8-03): pembuat mPDF, nama acara, seri dan
 * tahun, logo persegi, dan bagian nama berkas. Polanya sama dengan
 * `Panel\RekapPdf` dan bukti pendaftaran.
 *
 * Kepala dan kaki baru (F14-04, K241) untuk jadwal, heat dan lintasan, lembar
 * juri, hasil, klasemen, daftar peserta, dan daftar ulang: kertas F4 atau A4
 * (`KertasPdf`), kepala kiri judul dokumen dan keterangan, kanan logo; kaki
 * kiri "MILKLIFE ATHLETICS CHALLENGE Seri 2 Tahun 2026", kanan "hal : 1/2".
 *
 *     // di view: kepala dan kaki halaman pertama, lalu kepala baru per bagian
 *     PdfHariLomba::kepala('JADWAL PERTANDINGAN', 'Rabu, 9 Desember 2026', $logo);
 *     PdfHariLomba::kepala('DAFTAR PESERTA', 'Lari 60 m putra – KU 10', $logo, 1);
 *     // di pustaka: isi berkas PDF
 *     PdfHariLomba::pdf('Jadwal pertandingan', $this->html(...), 'f4');
 */
final class PdfHariLomba
{
    /**
     * Margin dokumen berkepala-kaki (mm). Kepala setinggi logo (19 mm) mulai
     * 8 mm dari tepi atas, isi mulai 33 mm; kaki 7 mm dari tepi bawah.
     *
     * @var array<string, int>
     */
    private const OPSI_BERKEPALA = [
        'margin_top'    => 33,
        'margin_header' => 8,
        'margin_bottom' => 15,
        'margin_footer' => 7,
    ];

    /**
     * Nama huruf lembar resmi di mPDF: Courier New, huruf standar PASI dari
     * folder `font/` (K290; menggantikan Courier Prime K286).
     */
    public const HURUF_RESMI = 'couriernew';

    /**
     * Folder huruf resmi. Di luar `public/` supaya berkasnya tidak bisa diunduh
     * dari web: lisensi Courier New hanya untuk dipakai panitia, bukan disebar.
     */
    public const FOLDER_HURUF_RESMI = ROOTPATH . 'font';

    /**
     * Berkas Courier New per gaya mPDF (nama berkas Windows): Regular, Bold,
     * Italic, Bold Italic.
     *
     * @var array<string, string>
     */
    public const BERKAS_HURUF_RESMI = ['R' => 'cour.ttf', 'B' => 'courbd.ttf', 'I' => 'couri.ttf', 'BI' => 'courbi.ttf'];

    /**
     * Opsi mPDF huruf resmi (K290): Courier New dari `font/`, empat gaya.
     * Berkas yang hilang membuat mPDF galat (tidak diganti diam-diam, karena
     * ukuran huruf disimpan di cache `writable/cache/mpdf` yang bertahan antar
     * deploy). Huruf di luar latin dasar memakai DejaVu.
     *
     * @return array<string, mixed>
     */
    public static function opsiHurufResmi(): array
    {
        return [
            'fontDir'          => [...(new ConfigVariables())->getDefaults()['fontDir'], self::FOLDER_HURUF_RESMI],
            'fontdata'         => (new FontVariables())->getDefaults()['fontdata'] + [self::HURUF_RESMI => self::BERKAS_HURUF_RESMI],
            'default_font'     => self::HURUF_RESMI,
            'useSubstitutions' => true,
            'backupSubsFont'   => ['dejavusans'],
        ];
    }

    /**
     * @param array<string, mixed> $opsi opsi mPDF tambahan (format, margin)
     */
    public static function mpdf(array $opsi): Mpdf
    {
        return new Mpdf($opsi + [
            'tempDir'       => WRITEPATH . 'cache/mpdf',
            'default_font'  => 'dejavusans',
            'margin_left'   => 12,
            'margin_right'  => 12,
            'margin_top'    => 10,
            'margin_bottom' => 12,
        ]);
    }

    /**
     * mPDF untuk dokumen berkepala-kaki `kepala()`, kertas F4 atau A4.
     *
     * @param array<string, mixed> $opsi opsi mPDF tambahan
     */
    public static function mpdfBerkepala(string $kertas, bool $mendatar = false, array $opsi = []): Mpdf
    {
        $mpdf = self::mpdf($opsi + KertasPdf::opsi($kertas, $mendatar) + self::OPSI_BERKEPALA);
        // Judul (h1–h6) tepat sebelum tabel ikut pindah halaman bersama tabelnya.
        $mpdf->use_kwt = true;

        return $mpdf;
    }

    /**
     * Isi berkas PDF dari HTML yang memakai `kepala()`. `$html` menerima
     * apakah logo ada.
     *
     * @param callable(bool): string $html
     */
    public static function pdf(string $judul, callable $html, string $kertas, bool $mendatar = false): string
    {
        $mpdf = self::mpdfBerkepala($kertas, $mendatar);
        $logo = self::logoPng();

        if ($logo !== null) {
            $mpdf->imageVars['logo'] = $logo;
        }

        $mpdf->SetTitle($judul);
        $mpdf->WriteHTML($html($logo !== null));

        return $mpdf->Output('', 'S');
    }

    /**
     * HTML kepala (dan kaki, untuk `$ke` 0) PDF hari lomba; `$ke` lebih dari
     * 0 memulai halaman baru berkepala baru.
     */
    public static function kepala(string $judul, string $subjudul, bool $logo, int $ke = 0): string
    {
        return view('tata_letak/_pdf_hari_lomba', [
            'judul'    => $judul,
            'subjudul' => $subjudul,
            'logo'     => $logo,
            'kaki'     => self::teksKaki(),
            'ke'       => $ke,
        ], ['saveData' => false, 'debug' => false]);
    }

    /**
     * Teks kaki kiri: `MILKLIFE ATHLETICS CHALLENGE Seri 2 Tahun 2026`.
     */
    public static function teksKaki(): string
    {
        return trim(self::namaAcara() . ' ' . self::seriTahun());
    }

    public static function namaAcara(): string
    {
        return mb_strtoupper(AcaraController::namaTampil());
    }

    /**
     * `Seri 2 Tahun 2026`; bagian yang kosong dilewati.
     */
    public static function seriTahun(): string
    {
        $seri  = trim((string) setting('Acara.seri'));
        $tahun = trim((string) setting('Acara.tahun'));

        return trim(($seri !== '' ? 'Seri ' . $seri : '') . ($tahun !== '' ? ' Tahun ' . $tahun : ''));
    }

    /**
     * Bagian akhir nama berkas: `_MilkLifeAthleticsChallenge_2026`.
     */
    public static function akhiranBerkas(): string
    {
        $bagian = array_filter([self::rapat(AcaraController::namaTampil()), self::rapat(setting('Acara.tahun'))], static fn (string $b): bool => $b !== '');

        return $bagian === [] ? '' : '_' . implode('_', $bagian);
    }

    /**
     * Teks yang aman untuk nama berkas: huruf dan angka saja.
     */
    public static function rapat(mixed $nilai): string
    {
        return is_scalar($nilai) ? (string) preg_replace('/[^A-Za-z0-9]+/', '', (string) $nilai) : '';
    }

    /**
     * Logo persegi sebagai PNG transparan, atau `null` bila belum diunggah.
     */
    public static function logoPng(Unggahan $unggahan = new Unggahan()): ?string
    {
        $jalur  = trim((string) setting('HalamanDepan.logo_persegi'));
        $penuh  = $jalur !== '' && $unggahan->ada($jalur) ? $unggahan->jalurPenuh($jalur) : null;
        $gambar = $penuh === null ? false : @imagecreatefromstring((string) file_get_contents($penuh));

        if ($gambar === false) {
            return null;
        }

        imagesavealpha($gambar, true);
        ob_start();
        imagepng($gambar);

        return (string) ob_get_clean();
    }
}
