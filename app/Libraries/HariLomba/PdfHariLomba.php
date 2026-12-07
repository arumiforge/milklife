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
 * Gaya mono resmi (F15-26, K298, K290) untuk jadwal, heat dan lintasan,
 * klasemen, daftar peserta, dan daftar ulang, seperti Buku Hasil dan Rekap
 * UPP: Courier New hitam-putih, kertas F4 atau A4 (`KertasPdf`), kepala rata
 * tengah (nama acara, seri dan tahun, judul dokumen, keterangan) dengan garis
 * tebal di bawahnya, judul kolom bergaris titik, tanpa garis sel dan warna
 * latar (`gaya()`). Kaki sama dengan Buku Hasil dan Buku Acara:
 * "n | N A M A  A C A R A" (`BingkaiBuku::kaki()`). Kolom yang kosong di
 * semua baris dibuang dengan `kolomTerisi()`.
 *
 *     // di view: kepala dan kaki halaman pertama, lalu kepala baru per bagian
 *     PdfHariLomba::kepala('JADWAL PERTANDINGAN', 'Rabu, 9 Desember 2026');
 *     PdfHariLomba::kepala('DAFTAR PESERTA', 'Lari 60 m putra – KU 10', 1);
 *     // di pustaka: isi berkas PDF
 *     PdfHariLomba::pdf('Jadwal pertandingan', $this->html(...), 'f4');
 */
final class PdfHariLomba
{
    /**
     * Margin dokumen berkepala-kaki (mm). Kepala empat baris mulai 9 mm dari
     * tepi atas, isi mulai 37 mm; kaki 7 mm dari tepi bawah, seperti Buku
     * Hasil.
     *
     * @var array<string, int>
     */
    private const OPSI_BERKEPALA = [
        'margin_left'   => BingkaiBuku::MARGIN,
        'margin_right'  => BingkaiBuku::MARGIN,
        'margin_top'    => 37,
        'margin_header' => 9,
        'margin_bottom' => 16,
        'margin_footer' => 7,
    ];

    /**
     * Ukuran huruf isi bawaan PDF hari lomba (pt).
     */
    public const UKURAN_HURUF = 9.5;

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
        $mpdf = self::mpdf($opsi + KertasPdf::opsi($kertas, $mendatar) + self::OPSI_BERKEPALA + BingkaiBuku::opsiHuruf());
        // Judul (h1–h6) tepat sebelum tabel ikut pindah halaman bersama tabelnya.
        $mpdf->use_kwt = true;

        return $mpdf;
    }

    /**
     * Isi berkas PDF dari HTML yang memakai `kepala()`.
     *
     * @param callable(): string $html
     */
    public static function pdf(string $judul, callable $html, string $kertas, bool $mendatar = false): string
    {
        $mpdf = self::mpdfBerkepala($kertas, $mendatar);
        $mpdf->SetTitle($judul);
        $mpdf->WriteHTML($html());

        return $mpdf->Output('', 'S');
    }

    /**
     * HTML kepala (dan kaki, untuk `$ke` 0) PDF hari lomba; `$ke` lebih dari
     * 0 memulai halaman baru berkepala baru.
     */
    public static function kepala(string $judul, string $subjudul = '', int $ke = 0): string
    {
        return view('tata_letak/_pdf_hari_lomba', [
            'acara'    => self::barisAcara(),
            'judul'    => $judul,
            'subjudul' => $subjudul,
            'ke'       => $ke,
        ], ['saveData' => false, 'debug' => false]);
    }

    /**
     * Baris atas kepala: nama acara dan "SERI 2 TAHUN 2026", huruf besar;
     * bagian yang kosong dilewati. Sama dengan kepala Rekap UPP.
     *
     * @return list<string>
     */
    public static function barisAcara(): array
    {
        return array_values(array_filter([self::namaAcara(), mb_strtoupper(self::seriTahun())], static fn (string $b): bool => $b !== ''));
    }

    /**
     * CSS mono resmi PDF hari lomba (K298): Courier New hitam, tabel
     * `table.data` tanpa garis sel dan warna latar, judul kolom tebal bergaris
     * titik, baris juara tebal (`tr.juara`), kolom isian tangan bergaris
     * titik (`.isian`).
     */
    public static function gaya(float $ukuran = self::UKURAN_HURUF): string
    {
        return view('tata_letak/_gaya_pdf_hari_lomba', ['ukuran' => $ukuran], ['saveData' => false, 'debug' => false]);
    }

    /**
     * Kolom yang terisi di sedikitnya satu baris (K298): kolom yang kosong di
     * semua baris tidak ditampilkan. `$wajib` tetap tampil walau kosong,
     * misalnya kolom isian tangan (Tanda tangan, Catatan juri). Nilai `null`,
     * `''`, dan spasi dianggap kosong; `0` terisi. Tanpa baris semua kolom
     * tetap, supaya tabel kosong masih berjudul.
     *
     * @template T
     *
     * @param array<string, T>                                     $kolom kunci => definisi kolom
     * @param list<array<string, mixed>>                           $baris
     * @param (callable(array<string, mixed>, string): mixed)|null $nilai isi sel; bawaan `$baris[$kunci]`
     * @param list<string>                                         $wajib
     *
     * @return array<string, T>
     */
    public static function kolomTerisi(array $kolom, array $baris, ?callable $nilai = null, array $wajib = []): array
    {
        if ($baris === []) {
            return $kolom;
        }

        $nilai ??= static fn (array $b, string $k): mixed => $b[$k] ?? null;

        return array_filter($kolom, static function (string $kunci) use ($baris, $nilai, $wajib): bool {
            if (in_array($kunci, $wajib, true)) {
                return true;
            }

            foreach ($baris as $b) {
                $isi = $nilai($b, $kunci);

                if ($isi !== null && trim(is_scalar($isi) ? (string) $isi : '') !== '') {
                    return true;
                }
            }

            return false;
        }, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Teks kaki: "n | NAMA ACARA" seperti Buku Hasil (`BingkaiBuku::teksKaki()`).
     */
    public static function teksKaki(string $halaman = '{PAGENO}'): string
    {
        return BingkaiBuku::teksKaki($halaman);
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
