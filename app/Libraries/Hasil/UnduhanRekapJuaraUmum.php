<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;

/**
 * Unduhan PDF dan Excel rekap juara umum (K405), semua klasemen atau satu
 * klasemen. PDF A4 atau F4 tegak bergaya mono resmi (`PdfHariLomba`, K298):
 * kepala "REKAP JUARA UMUM", lalu semua klasemen berurutan di halaman yang
 * sama (tiap klasemen paling banyak tiga sekolah, ditambah peringkat sama).
 * Excel satu lembar berisi semua klasemen. Dokumen tidak menyebut keadaan
 * terbit, tetapi menulis "sementara" untuk klasemen sementara.
 *
 *     $unduhan = new UnduhanRekapJuaraUmum($kelompok);
 *     $unduhan->pdf('f4');
 *     $unduhan->excel()->unduh(UnduhanRekapJuaraUmum::namaBerkas('xlsx', $kelompok));
 */
final class UnduhanRekapJuaraUmum
{
    /**
     * @param list<array<string, mixed>> $kelompok `RekapJuaraUmum::data()`, semua atau satu klasemen
     */
    public function __construct(private readonly array $kelompok)
    {
    }

    /**
     * Judul kolom: Juara umum, Sekolah, Juara I–III, Jumlah, dan Poin hanya
     * untuk metode Poin (K342).
     *
     * @return array<string, string>
     */
    public static function kolom(bool $poin, string $jenis = 'laporan'): array
    {
        return ['peringkat' => $jenis === 'web' ? Istilah::web('juara_umum') : Istilah::laporan('juara_umum')]
            + array_diff_key(UnduhanRekapMedaliSekolah::kolomRingkasan($poin, $jenis), ['peringkat' => true]);
    }

    /**
     * Keterangan klasemen sementara, atau string kosong bila sudah final.
     *
     * @param array{sementara: bool, belum: int} $kelompok
     */
    public static function teksSementara(array $kelompok): string
    {
        if (! $kelompok['sementara']) {
            return '';
        }

        return 'Klasemen sementara' . ($kelompok['belum'] > 0 ? ': ' . $kelompok['belum'] . ' nomor belum selesai.' : '.')
            . ' Juara umum ditetapkan setelah semua nomor selesai.';
    }

    /**
     * `RekapJuaraUmum_KU8danKU10_MilkLifeAthleticsChallenge_2026.pdf`; tanpa
     * nama klasemen bila semua klasemen.
     *
     * @param list<array<string, mixed>>|null $satu klasemen yang dipilih, `null` = semua
     */
    public static function namaBerkas(string $akhiran, ?array $satu = null): string
    {
        $bagian = $satu === null || count($satu) !== 1 ? '' : '_' . PdfHariLomba::rapat(RekapJuara::judul($satu[0], 'laporan'));

        return 'RekapJuaraUmum' . $bagian . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(): string
    {
        return view('hasil/rekap_juara_umum_pdf', ['kelompok' => $this->kelompok], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf('Rekap Juara Umum', $this->html(...), $kertas);
    }

    public function excel(): EksporExcel
    {
        $poin  = (bool) ($this->kelompok[0]['poin'] ?? false);
        $judul = self::kolom($poin);
        $kolom = [
            'kelompok'  => 'Klasemen',
            'peringkat' => ['judul' => $judul['peringkat'], 'jenis' => 'angka'],
            'sekolah'   => $judul['sekolah'],
            'npsn'      => 'NPSN',
        ] + array_map(static fn (string $j): array => ['judul' => $j, 'jenis' => 'angka'], array_diff_key($judul, ['peringkat' => true, 'sekolah' => true]))
            + ['keadaan' => 'Keadaan'];
        $baris = [];

        foreach ($this->kelompok as $k) {
            foreach ($k['sekolah'] as $s) {
                $baris[] = ['kelompok' => RekapJuara::judul($k, 'laporan'), 'npsn' => (string) ($s['npsn'] ?? ''), 'keadaan' => $k['sementara'] ? 'Sementara' : 'Final'] + $s;
            }
        }

        return (new EksporExcel('Juara umum', $kolom))->tambahBaris($baris);
    }
}
