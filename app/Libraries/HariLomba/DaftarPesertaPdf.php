<?php

namespace App\Libraries\HariLomba;

use App\Libraries\KertasPdf;

/**
 * PDF daftar peserta (F8-03): satu nomor lomba per halaman, A4 atau F4 tegak,
 * tiap halaman berkepala "DAFTAR PESERTA" dan nama nomornya (F14-04, K241).
 *
 *     $pdf = new DaftarPesertaPdf([(new DaftarPeserta())->susun(10)]);
 *     $pdf->pdf('f4');                   // isi berkas PDF
 *     DaftarPesertaPdf::namaBerkas('KU 10 Lari 60 m putra', 'pdf');
 *     // 'DaftarPeserta_KU10Lari60mputra_MilkLifeAthleticsChallenge_2026.pdf'
 */
final class DaftarPesertaPdf
{
    /**
     * @param list<array<string, mixed>> $semua hasil `DaftarPeserta::susun()`
     */
    public function __construct(private readonly array $semua)
    {
    }

    public static function namaBerkas(string $judul, string $akhiran): string
    {
        return 'DaftarPeserta_' . PdfHariLomba::rapat($judul) . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(bool $logo): string
    {
        return view('admin/hari_lomba/daftar_peserta_pdf', [
            'semua' => $this->semua,
            'logo'  => $logo,
        ], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf('Daftar Peserta', $this->html(...), $kertas);
    }
}
