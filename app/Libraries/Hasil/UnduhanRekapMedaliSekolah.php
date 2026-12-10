<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;

/**
 * Unduhan PDF dan Excel rekap perolehan medali per sekolah (F17-56, K385),
 * semua kelompok atau satu kelompok, isi lengkap (ringkasan dan daftar
 * atlet) atau ringkasan saja. PDF A4 atau F4 tegak bergaya mono resmi
 * (`PdfHariLomba`, K298): kepala "REKAP PEROLEHAN MEDALI" dengan nama
 * kelompok, satu kelompok per halaman. Excel satu lembar ringkasan per
 * kelompok, ditambah satu lembar atlet per kelompok bila lengkap.
 *
 *     $unduhan = new UnduhanRekapMedaliSekolah($kelompok, 'ringkasan');
 *     $unduhan->pdf('f4');
 *     $unduhan->excel()->unduh(UnduhanRekapMedaliSekolah::namaBerkas('xlsx', $kelompok, 'ringkasan'));
 */
final class UnduhanRekapMedaliSekolah
{
    /**
     * @param list<array<string, mixed>> $kelompok `RekapMedaliSekolah::data()`, semua atau satu kelompok
     * @param string                     $isi      `lengkap` | `ringkasan`
     */
    public function __construct(private readonly array $kelompok, private readonly string $isi = 'lengkap')
    {
    }

    /**
     * Judul kolom ringkasan; Poin hanya untuk metode Poin (K342).
     *
     * @return array<string, string>
     */
    public static function kolomRingkasan(bool $poin, string $jenis = 'laporan'): array
    {
        return [
            'peringkat' => Istilah::atau('peringkat', 'Per.', $jenis),
            'sekolah'   => $jenis === 'web' ? Istilah::web('sekolah') : Istilah::laporan('sekolah'),
            'emas'      => Istilah::atau('emas', 'Juara I', $jenis),
            'perak'     => Istilah::atau('perak', 'Juara II', $jenis),
            'perunggu'  => Istilah::atau('perunggu', 'Juara III', $jenis),
            'jumlah'    => 'Jumlah',
        ] + ($poin ? ['poin' => $jenis === 'web' ? Istilah::web('poin') : Istilah::laporan('poin')] : []);
    }

    /**
     * Judul kolom daftar atlet satu sekolah.
     *
     * @return array<string, string>
     */
    public static function kolomAtlet(string $jenis = 'laporan'): array
    {
        return [
            'no'       => 'No',
            'nomor'    => 'Nomor lomba',
            'bib'      => $jenis === 'web' ? Istilah::web('bib') : Istilah::laporan('bib'),
            'nama'     => 'Nama',
            'prestasi' => 'Prestasi',
            'juara'    => 'Juara',
        ];
    }

    /**
     * Nomor lomba satu baris atlet: "Lari 60 m putra – KU 10".
     *
     * @param array{nomor: string, kelompok_umur: string} $atlet
     */
    public static function judulNomor(array $atlet, string $jenis = 'web'): string
    {
        return UnduhanRekapJuara::judulNomor(['nama' => $atlet['nomor'], 'kelompok_umur' => $atlet['kelompok_umur']], $jenis);
    }

    /**
     * `RekapMedaliSekolah_KU8danKU10_Ringkasan_MilkLifeAthleticsChallenge_2026.pdf`;
     * tanpa nama kelompok bila semua kelompok, tanpa "Ringkasan" bila lengkap.
     *
     * @param list<array<string, mixed>>|null $satu kelompok yang dipilih, `null` = semua
     */
    public static function namaBerkas(string $akhiran, ?array $satu = null, string $isi = 'lengkap'): string
    {
        $bagian = $satu === null || count($satu) !== 1 ? '' : '_' . PdfHariLomba::rapat(RekapJuara::judul($satu[0], 'laporan'));

        return 'RekapMedaliSekolah' . $bagian . ($isi === 'ringkasan' ? '_Ringkasan' : '') . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(): string
    {
        return view('hasil/rekap_medali_sekolah_pdf', [
            'kelompok' => $this->kelompok,
            'lengkap'  => $this->isi !== 'ringkasan',
        ], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf('Rekap Perolehan Medali', $this->html(...), $kertas);
    }

    public function excel(): EksporExcel
    {
        $utama   = null;
        $dipakai = [];
        $tambah  = static function (EksporExcel $lembar) use (&$utama): void {
            if ($utama === null) {
                $utama = $lembar;
            } else {
                $utama->tambahLembar($lembar);
            }
        };

        foreach ($this->kelompok as $k) {
            $judul = RekapJuara::judul($k, 'laporan');
            $kolom = self::kolomRingkasan($k['poin']);
            $kolom = ['peringkat' => ['judul' => $kolom['peringkat'], 'jenis' => 'angka'], 'sekolah' => $kolom['sekolah'], 'npsn' => 'NPSN']
                + array_map(static fn (string $j): array => ['judul' => $j, 'jenis' => 'angka'], array_diff_key($kolom, ['peringkat' => true, 'sekolah' => true]));

            $tambah((new EksporExcel(UnduhanRekapJuara::judulLembar($judul, $dipakai), $kolom))->tambahBaris(
                array_map(static fn (array $s): array => array_diff_key($s, ['atlet' => true]) + ['npsn' => (string) ($s['npsn'] ?? '')], $k['sekolah']),
            ));

            if ($this->isi === 'ringkasan') {
                continue;
            }

            $atlet = self::kolomAtlet();
            $baris = [];

            foreach ($k['sekolah'] as $s) {
                foreach ($s['atlet'] as $a) {
                    $baris[] = ['peringkat' => $s['peringkat'], 'sekolah' => $s['sekolah'], 'nomor' => self::judulNomor($a, 'laporan'), 'prestasi' => RekapJuara::teksPrestasi($a, 'laporan')] + $a;
                }
            }

            $tambah((new EksporExcel(UnduhanRekapJuara::judulLembar($judul . ' atlet', $dipakai), [
                'peringkat' => ['judul' => Istilah::atau('peringkat', 'Per.', 'laporan'), 'jenis' => 'angka'],
                'sekolah'   => Istilah::laporan('sekolah'),
                'no'        => ['judul' => $atlet['no'], 'jenis' => 'angka'],
                'nomor'     => $atlet['nomor'],
                'bib'       => $atlet['bib'],
                'nama'      => $atlet['nama'],
                'prestasi'  => $atlet['prestasi'],
                'juara'     => ['judul' => $atlet['juara'], 'jenis' => 'angka'],
            ]))->tambahBaris($baris));
        }

        return $utama ?? new EksporExcel('Rekap medali', self::kolomRingkasan(false));
    }
}
