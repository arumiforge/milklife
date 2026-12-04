<?php

namespace App\Libraries\HariLomba;

use App\Libraries\KertasPdf;

/**
 * PDF daftar ulang (F12-01, K195), A4 atau F4 mendatar, pola `DaftarPesertaPdf`
 * dengan kepala dan kaki hari lomba (F14-04, K241):
 *
 * - `sekolah`: rekap per sekolah (jumlah atlet Ikut/Tidak ikut/belum, BIB diambil);
 * - `atlet`: rekap per atlet (keadaan verifikasi);
 * - `hadir`: daftar hadir siap cetak, satu baris per sekolah dengan kolom
 *   nama dan tanda tangan pengambil BIB.
 *
 * Baris dari `RekapDaftarUlang` (`semuaBaris()` dengan saringan yang sama
 * seperti tabel), lalu `RekapDaftarUlang::barisEkspor()`.
 *
 *     $pdf = new DaftarUlangPdf('hadir', $baris, 'Semua sekolah');
 *     $pdf->pdf('f4');
 *     DaftarUlangPdf::namaBerkas('hadir', 'pdf');   // 'DaftarHadirDaftarUlang_20261208_MilkLifeAthleticsChallenge_2026.pdf'
 */
final class DaftarUlangPdf
{
    /**
     * Jenis => judul PDF.
     *
     * @var array<string, string>
     */
    public const JUDUL = [
        'sekolah' => 'Rekap Daftar Ulang per Sekolah',
        'atlet'   => 'Rekap Daftar Ulang per Atlet',
        'hadir'   => 'Daftar Hadir Pengambilan Nomor Atlet (BIB)',
    ];

    /**
     * @param list<array<string, mixed>> $baris
     */
    public function __construct(private readonly string $jenis, private readonly array $baris, private readonly string $keterangan = '')
    {
    }

    public static function namaBerkas(string $jenis, string $akhiran): string
    {
        $awal = ['sekolah' => 'RekapDaftarUlangSekolah', 'atlet' => 'RekapDaftarUlangAtlet', 'hadir' => 'DaftarHadirDaftarUlang'][$jenis] ?? 'DaftarUlang';

        return $awal . '_' . date('Ymd') . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(bool $logo): string
    {
        return view('admin/hari_lomba/daftar_ulang_pdf', [
            'jenis'      => $this->jenis,
            'judul'      => self::JUDUL[$this->jenis] ?? 'Daftar Ulang',
            'baris'      => $this->baris,
            'keterangan' => $this->keterangan,
            'logo'       => $logo,
            'dicetak'    => tanggal_id(date('Y-m-d H:i:s'), true),
        ], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf(self::JUDUL[$this->jenis] ?? 'Daftar Ulang', $this->html(...), $kertas, true);
    }
}
