<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;

/**
 * Unduhan PDF dan Excel rekap juara (F17-47, K375), semua kelompok atau
 * satu kelompok. PDF A4 atau F4 tegak bergaya mono resmi seperti PDF hari
 * lomba (`PdfHariLomba`, K298): kepala "REKAP JUARA" dengan nama kelompok,
 * satu kelompok per halaman, satu tabel per nomor. Excel satu lembar per
 * kelompok dengan kolom nomor lomba di depan.
 *
 *     $unduhan = new UnduhanRekapJuara($kelompok, true);
 *     $unduhan->pdf('f4');
 *     $unduhan->excel()->unduh(UnduhanRekapJuara::namaBerkas('xlsx', $kelompok));
 */
final class UnduhanRekapJuara
{
    /**
     * @param list<array<string, mixed>> $kelompok `RekapJuara::data()`, semua atau satu kelompok
     * @param bool                       $publik   hanya nomor terbit (keterangan berbeda)
     */
    public function __construct(private readonly array $kelompok, private readonly bool $publik)
    {
    }

    /**
     * Judul kolom tabel (label laporan untuk BIB dan Sekolah, F15-13).
     *
     * @return array<string, string>
     */
    public static function kolom(string $jenis = 'laporan'): array
    {
        return [
            'no'       => 'No',
            'bib'      => $jenis === 'web' ? Istilah::web('bib') : Istilah::laporan('bib'),
            'nama'     => 'Nama',
            'sekolah'  => $jenis === 'web' ? Istilah::web('sekolah') : Istilah::laporan('sekolah'),
            'prestasi' => 'Hasil akhir terbaik',
            'juara'    => 'Juara',
        ];
    }

    /**
     * Judul nomor: "Lari 60 m putra – KU 10".
     *
     * @param array{nama: string, kelompok_umur: string} $nomor
     */
    public static function judulNomor(array $nomor, string $jenis = 'web'): string
    {
        return Istilah::namaNomor($nomor['nama'], '', $jenis) . ' – ' . Istilah::kelompokUmur($nomor['kelompok_umur'], $jenis);
    }

    /**
     * `RekapJuara_KU8danKU10_MilkLifeAthleticsChallenge_2026.pdf`; tanpa
     * bagian nama kelompok bila semua kelompok.
     *
     * @param list<array<string, mixed>>|null $satu kelompok yang dipilih, `null` = semua
     */
    public static function namaBerkas(string $akhiran, ?array $satu = null): string
    {
        $bagian = $satu === null || count($satu) !== 1 ? '' : PdfHariLomba::rapat(RekapJuara::judul($satu[0], 'laporan'));

        return 'RekapJuara' . ($bagian === '' ? '' : '_' . $bagian) . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(): string
    {
        return view('hasil/rekap_juara_pdf', [
            'kelompok' => $this->kelompok,
            'publik'   => $this->publik,
            'kolom'    => self::kolom(),
        ], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf('Rekap Juara', $this->html(...), $kertas);
    }

    public function excel(): EksporExcel
    {
        $kolom = ['nomor' => 'Nomor lomba'] + self::kolom();
        $kolom['no']    = ['judul' => $kolom['no'], 'jenis' => 'angka'];
        $kolom['juara'] = ['judul' => $kolom['juara'], 'jenis' => 'angka'];

        $utama = null;
        $judul = [];

        foreach ($this->kelompok as $k) {
            $baris = [];

            foreach ($k['nomor'] as $n) {
                foreach ($n['baris'] as $b) {
                    $baris[] = ['nomor' => self::judulNomor($n, 'laporan'), 'prestasi' => RekapJuara::teksPrestasi($b, 'laporan')] + $b;
                }
            }

            $lembar = (new EksporExcel(self::judulLembar(RekapJuara::judul($k, 'laporan'), $judul), $kolom))->tambahBaris($baris);

            if ($utama === null) {
                $utama = $lembar;
            } else {
                $utama->tambahLembar($lembar);
            }
        }

        return $utama ?? new EksporExcel('Rekap juara', $kolom);
    }

    /**
     * Nama lembar Excel yang belum dipakai (paling banyak 31 huruf).
     *
     * @param array<string, true> $dipakai nama lembar yang sudah ada (huruf kecil), diperbarui
     */
    private static function judulLembar(string $nama, array &$dipakai): string
    {
        $nama  = trim((string) preg_replace('/[\\\\\/\?\*:\[\]]+/', ' ', $nama));
        $nama  = $nama === '' ? 'Rekap juara' : $nama;
        $judul = rtrim(mb_substr($nama, 0, 31));

        for ($i = 2; isset($dipakai[mb_strtolower($judul)]); $i++) {
            $judul = rtrim(mb_substr($nama, 0, 31 - mb_strlen(' (' . $i . ')'))) . ' (' . $i . ')';
        }

        $dipakai[mb_strtolower($judul)] = true;

        return $judul;
    }
}
