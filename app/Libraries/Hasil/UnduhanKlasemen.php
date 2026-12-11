<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;

/**
 * Unduhan PDF dan Excel klasemen sekolah (F8-05, K124 butir 8). PDF A4 atau F4
 * tegak berkepala "KLASEMEN SEKOLAH" (F14-04, K241), satu tabel per klasemen
 * kelompok umur (F11-02); Excel satu lembar per
 * klasemen. Kolom poin hanya pada metode Poin (F17-16, K342); kalimat
 * susunan klasemen dan cara juara umum ditentukan mengikuti Pengaturan >
 * Hasil (F9-11, F11-02).
 *
 *     $unduhan = new UnduhanKlasemen($hasil->klasemen(true), true);
 *     $unduhan->pdf('f4');
 *     $unduhan->excel()->unduh(UnduhanKlasemen::namaBerkas('xlsx'));
 */
final class UnduhanKlasemen
{
    /**
     * @var array<string, string>
     */
    public const KOLOM_EXCEL = [
        'peringkat'  => 'Peringkat',
        'sekolah'    => 'Sekolah',
        'npsn'       => 'NPSN',
        'emas'       => 'Juara I',
        'perak'      => 'Juara II',
        'perunggu'   => 'Juara III',
        'jumlah'     => 'Jumlah',
        'poin'       => 'Poin',
        'juara_umum' => 'Juara umum',
    ];

    /**
     * Judul kolom Excel dengan label laporan Pengaturan > Istilah (F15-13):
     * Peringkat, Sekolah, Poin, dan Juara umum; Juara I–III tetap selama
     * label Emas, Perak, dan Perunggu paket Indonesia.
     *
     * @return array<string, string>
     */
    public static function kolomExcel(): array
    {
        return array_replace(self::KOLOM_EXCEL, [
            'peringkat'  => Istilah::laporan('peringkat'),
            'sekolah'    => Istilah::laporan('sekolah'),
            'emas'       => Istilah::atau('emas', self::KOLOM_EXCEL['emas'], 'laporan'),
            'perak'      => Istilah::atau('perak', self::KOLOM_EXCEL['perak'], 'laporan'),
            'perunggu'   => Istilah::atau('perunggu', self::KOLOM_EXCEL['perunggu'], 'laporan'),
            'poin'       => Istilah::laporan('poin'),
            'juara_umum' => Istilah::laporan('juara_umum'),
        ]);
    }

    /**
     * @param array<string, array<string, mixed>> $klasemen `HasilLomba::klasemen()` atau `Klasemen::hitung()`
     * @param bool                                $publik   hanya nomor terbit (judul berbeda)
     */
    public function __construct(private readonly array $klasemen, private readonly bool $publik)
    {
    }

    public static function namaBerkas(string $akhiran): string
    {
        return 'Klasemen' . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(): string
    {
        return view('hasil/klasemen_pdf', [
            'klasemen'   => $this->klasemen,
            'publik'     => $this->publik,
            'poin'       => MetodeKlasemen::tampilPoin(),
            'keterangan' => Klasemen::teksSusunan(MetodeKlasemen::susunan(), MetodeKlasemen::namaLuar()) . ' ' . Klasemen::keterangan(MetodeKlasemen::metode(), MetodeKlasemen::poin()),
        ], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf('Klasemen Sekolah', $this->html(...), $kertas);
    }

    public function excel(): EksporExcel
    {
        $judul = self::kolomExcel();

        // Metode Medali: tanpa kolom poin (F17-16, K342).
        if (! MetodeKlasemen::tampilPoin()) {
            unset($judul['poin']);
        }

        $kolom = $judul;

        foreach (array_intersect(['peringkat', 'emas', 'perak', 'perunggu', 'jumlah', 'poin'], array_keys($judul)) as $angka) {
            $kolom[$angka] = ['judul' => $judul[$angka], 'jenis' => 'angka'];
        }

        $utama = null;

        foreach ($this->klasemen as $klasemen) {
            $lembar = (new EksporExcel(str_replace('/', ' ', Istilah::kelompokUmur($klasemen['label'], 'laporan')), $kolom))->tambahBaris(array_map(static fn (array $b): array => [
                'juara_umum' => $b['juara_umum'] === null ? '' : Istilah::laporan('juara_umum') . ' ' . str_repeat('I', $b['juara_umum']),
            ] + $b, $klasemen['baris']));

            if ($utama === null) {
                $utama = $lembar;
            } else {
                $utama->tambahLembar($lembar);
            }
        }

        return $utama ?? new EksporExcel('Klasemen', $kolom);
    }
}
