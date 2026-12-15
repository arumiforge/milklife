<?php

namespace App\Libraries\Panel;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\KertasPdf;
use CodeIgniter\HTTP\ResponseInterface;
use Mpdf\HTMLParserMode;

/**
 * PDF tabel data panel admin (F12-08, K203): A4 atau F4 mendatar (`?kertas=`,
 * F14-04, K241) dengan kepala
 * acara dan logo persegi seperti rekap PDF, judul, keterangan saringan
 * aktif, waktu cetak, lalu satu tabel. Kolom dan barisnya sama dengan Excel
 * halaman itu, jadi isinya ikut saringan, pencarian, dan urutan yang sama.
 *
 * Pemakaian di pengendali (lihat `AtletController::pdf()`):
 *
 *     $excel = self::lembarExcel($this->request->getGet());           // EksporExcel
 *     $pdf   = EksporPdf::dariExcel($excel, 'Daftar Atlet', EksporPdf::teksSaringan(
 *         $tabel->parameter($this->request->getGet()),                 // TabelSisiServer
 *         ['status' => ['Status', ['lunas' => 'Lunas', 'menunggu' => 'Menunggu']], 'kabupaten' => ['Kabupaten/Kota', null]],
 *     ));
 *
 *     return $pdf->unduh('Atlet_' . date('Ymd'));                      // Atlet_20261201.pdf
 *
 * Jenis kolom sama dengan `EksporExcel`: `teks`, `angka` (1.234), `rupiah`
 * (Rp 1.234), `tanggal` (02/11/2026 10.22, K413; ditulis sebagai teks).
 * Teks selalu di-escape.
 */
final class EksporPdf
{
    /**
     * Batas waktu pembuatan PDF (detik); tabel ribuan baris butuh lebih dari 30 detik.
     */
    public const BATAS_WAKTU = 300;

    /**
     * @var array<string, array{judul: string, jenis: string}>
     */
    private readonly array $kolom;

    /**
     * @var list<array<string, mixed>>
     */
    private readonly array $baris;

    /**
     * Kolom berjenis `tanggal` ditulis sebagai teks `02/11/2026 10.22`, sama
     * dengan tampilan selnya di Excel (K413).
     *
     * @param array<string, array{judul: string, jenis: string}> $kolom
     * @param list<array<string, mixed>>                          $baris
     * @param list<string>                                        $keterangan baris keterangan di bawah judul
     */
    public function __construct(
        private readonly string $judul,
        array $kolom,
        array $baris,
        private readonly array $keterangan = [],
    ) {
        $tanggal = [];

        foreach ($kolom as $kunci => $definisi) {
            if ($definisi['jenis'] === 'tanggal') {
                $tanggal[]              = $kunci;
                $kolom[$kunci]['jenis'] = 'teks';
            }
        }

        if ($tanggal !== []) {
            foreach ($baris as $ke => $satu) {
                foreach ($tanggal as $kunci) {
                    if (isset($satu[$kunci]) && $satu[$kunci] !== '') {
                        $baris[$ke][$kunci] = EksporExcel::teksTanggal($satu[$kunci]);
                    }
                }
            }
        }

        $this->kolom = $kolom;
        $this->baris = $baris;
    }

    /**
     * PDF dari kolom dan baris lembar Excel yang sama.
     *
     * @param list<string> $keterangan
     */
    public static function dariExcel(EksporExcel $excel, string $judul, array $keterangan = []): self
    {
        return new self($judul, $excel->kolom(), $excel->baris(), $keterangan);
    }

    /**
     * Keterangan saringan dan pencarian aktif dalam bahasa sehari-hari, misalnya
     * `['Saringan: Status Lunas, Kabupaten/Kota Kudus', 'Pencarian: "budi"']`.
     *
     * @param array{cari: string, saringan: array<string, string>}                          $parameter hasil `TabelSisiServer::parameter()`
     * @param array<string, array{0: string, 1: array<string, string>|(callable(string): string)|null}> $label nama saringan => [judul, nilai => label | fungsi | null (nilai apa adanya)]
     *
     * @return list<string>
     */
    public static function teksSaringan(array $parameter, array $label): array
    {
        $bagian = [];

        foreach ($parameter['saringan'] as $nama => $nilai) {
            if (! isset($label[$nama])) {
                continue;
            }

            [$judul, $nilaiLabel] = $label[$nama];
            $teks = is_array($nilaiLabel) ? ($nilaiLabel[$nilai] ?? $nilai) : (is_callable($nilaiLabel) ? $nilaiLabel($nilai) : $nilai);

            $bagian[] = $judul . ' ' . $teks;
        }

        $hasil = [$bagian === [] ? 'Saringan: semua data' : 'Saringan: ' . implode(', ', $bagian)];

        if ($parameter['cari'] !== '') {
            $hasil[] = 'Pencarian: "' . $parameter['cari'] . '"';
        }

        return $hasil;
    }

    /**
     * Baris per potongan tabel yang ditulis ke mPDF sekali jalan; HTML yang
     * terlalu besar ditolak mPDF (pcre.backtrack_limit).
     */
    public const BARIS_PER_POTONGAN = 300;

    /**
     * HTML dokumen utuh (dipakai uji dan sebagai acuan isi PDF).
     */
    public function html(bool $logo): string
    {
        return $this->bagian('semua', $logo, $this->baris, 0);
    }

    /**
     * @param 'awal'|'tabel'|'semua'     $bagian
     * @param list<array<string, mixed>> $baris
     */
    private function bagian(string $bagian, bool $logo, array $baris, int $mulai): string
    {
        return view('admin/_ekspor_pdf', [
            'bagian'     => $bagian,
            'judul'      => $this->judul,
            'kolom'      => $this->kolom,
            'baris'      => $baris,
            'mulai'      => $mulai,
            'jumlah'     => count($this->baris),
            'keterangan' => $this->keterangan,
            'namaAcara'  => PdfHariLomba::namaAcara(),
            'seriTahun'  => PdfHariLomba::seriTahun(),
            'logo'       => $logo,
        ], ['saveData' => false, 'debug' => false]);
    }

    /**
     * Isi berkas PDF. Tabel ditulis per potongan `BARIS_PER_POTONGAN` baris;
     * judul kolom diulang di setiap potongan dan setiap halaman.
     */
    public function pdf(string $kertas = KertasPdf::A4): string
    {
        perpanjang_batas_waktu(self::BATAS_WAKTU);

        $mpdf = PdfHariLomba::mpdf(KertasPdf::opsi($kertas, true) + [
            'simpleTables'  => true,
            'packTableData' => true,
        ]);
        $logo = PdfHariLomba::logoPng();

        if ($logo !== null) {
            $mpdf->imageVars['logo'] = $logo;
        }

        $mpdf->SetTitle($this->judul);
        $mpdf->SetFooter($this->judul . '||{PAGENO} / {nbpg}');
        $mpdf->WriteHTML($this->bagian('awal', $logo !== null, [], 0));

        foreach (array_chunk($this->baris, self::BARIS_PER_POTONGAN) as $ke => $potongan) {
            $mpdf->WriteHTML($this->bagian('tabel', $logo !== null, $potongan, $ke * self::BARIS_PER_POTONGAN), HTMLParserMode::HTML_BODY);
        }

        return $mpdf->Output('', 'S');
    }

    /**
     * Tanggapan unduhan `<nama>.pdf`, kertas dari `?kertas=` permintaan.
     */
    public function unduh(string $namaBerkas): ResponseInterface
    {
        return service('response')
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . self::namaBerkasSah($namaBerkas) . '"')
            ->setBody($this->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Nama berkas tanpa karakter yang mengganggu unduhan, selalu berakhiran `.pdf`.
     */
    public static function namaBerkasSah(string $nama): string
    {
        $nama = preg_replace('/\.pdf$/iD', '', trim($nama)) ?? '';
        $nama = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $nama) ?? '';
        $nama = trim($nama, '_');

        return ($nama === '' ? 'Data' : $nama) . '.pdf';
    }
}
