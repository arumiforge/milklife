<?php

namespace App\Libraries\Panel;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\KertasPdf;

/**
 * PDF laporan akhir panitia (F15-02, K260 butir 3): kop berlogo acara
 * (logo persegi Pengaturan > Halaman depan, seperti rekap PDF), angka utama,
 * grafik (`GrafikSvg`, warna Analitik), juara umum, juara per nomor, rekor,
 * kehadiran, pemakaian web, dan uang. Kertas A4 atau F4 tegak (`KertasPdf`).
 *
 *     $pdf = new LaporanAkhirPdf((new RingkasanSeri())->laporan());
 *     $pdf->namaBerkas();  // 'LaporanAkhir_MilkLifeAthleticsChallenge_2026.pdf'
 *     $pdf->pdf('f4');
 */
final class LaporanAkhirPdf
{
    /**
     * Grafik yang ikut PDF, urut tampil. Tabel lengkap ada di Excel.
     */
    public const GRAFIK = ['atlet_ku', 'sekolah_jenjang', 'sekolah_kabupaten', 'kehadiran', 'daftar_ulang', 'pemakaian', 'keuangan'];

    public const BATAS_WAKTU = 120;

    /**
     * @param array<string, mixed> $laporan `RingkasanSeri::laporan()`
     */
    public function __construct(private readonly array $laporan)
    {
    }

    public static function namaBerkas(string $akhiran = 'pdf'): string
    {
        return 'LaporanAkhir' . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    /**
     * Gambar SVG grafik yang punya data, kunci `grafik_<kunci>`.
     *
     * @return array<string, string>
     */
    public function gambar(): array
    {
        $gambar = [];

        foreach (self::GRAFIK as $kunci) {
            $svg = isset($this->laporan['grafik'][$kunci]) ? GrafikSvg::svg($this->laporan['grafik'][$kunci]) : null;

            if ($svg !== null) {
                $gambar['grafik_' . $kunci] = $svg;
            }
        }

        return $gambar;
    }

    public function html(bool $logo): string
    {
        return view('admin/laporan_akhir/pdf', [
            'laporan'   => $this->laporan,
            'grafik'    => array_keys($this->gambar()),
            'namaAcara' => PdfHariLomba::namaAcara(),
            'seriTahun' => PdfHariLomba::seriTahun(),
            'logo'      => $logo,
        ], ['saveData' => false, 'debug' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        perpanjang_batas_waktu(self::BATAS_WAKTU);

        $mpdf = PdfHariLomba::mpdf(KertasPdf::opsi($kertas) + ['margin_top' => 12, 'margin_bottom' => 14]);
        $logo = PdfHariLomba::logoPng();

        if ($logo !== null) {
            $mpdf->imageVars['logo'] = $logo;
        }

        foreach ($this->gambar() as $nama => $svg) {
            $mpdf->imageVars[$nama] = $svg;
        }

        $mpdf->SetTitle('Laporan akhir ' . PdfHariLomba::namaAcara());
        $mpdf->SetFooter('Laporan akhir ' . PdfHariLomba::seriTahun() . '||{PAGENO} / {nbpg}');
        $mpdf->WriteHTML($this->html($logo !== null));

        return $mpdf->Output('', 'S');
    }
}
