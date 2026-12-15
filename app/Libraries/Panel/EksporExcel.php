<?php

namespace App\Libraries\Panel;

use CodeIgniter\HTTP\DownloadResponse;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Berkas Excel (`.xlsx`) dari judul kolom dan baris data (rencana Tahap 6,
 * "Tabel dan ekspor").
 *
 * - Baris pertama berisi judul kolom, ditebalkan dan dibekukan saat digulir.
 * - Lebar kolom menyesuaikan isi.
 * - Jenis kolom:
 *   - `teks` (bawaan): selalu disimpan sebagai teks, jadi NISN, NPSN, nomor
 *     WA, dan ID tidak kehilangan angka nol di depan, dan isian yang diawali
 *     `=` tidak pernah dijalankan sebagai rumus;
 *   - `angka`: bilangan bulat;
 *   - `rupiah`: bilangan bulat rupiah dengan format `"Rp "#,##0`, jadi tetap
 *     bisa dijumlahkan di Excel;
 *   - `tanggal`: nilai `Y-m-d H:i:s` atau `Y-m-d` menjadi sel tanggal Excel
 *     (nomor seri) yang tampil `02/11/2026 10.22` atau `02/11/2026`, jadi tetap
 *     bisa diurutkan dan disaring sebagai tanggal (K413). Nilai yang tidak
 *     bisa dibaca ditulis apa adanya sebagai teks.
 *   Nilai kosong (`null` atau `''`) menjadi sel kosong.
 *
 * Pemakaian di pengendali (saringan sama dengan JSON-nya, lihat `TabelSisiServer`):
 *
 *     $excel = new EksporExcel('Pendaftaran', [
 *         'id_pendaftaran' => 'ID pendaftaran',
 *         'nama_sekolah'   => 'Sekolah',
 *         'total'          => ['judul' => 'Total', 'jenis' => 'rupiah'],
 *     ]);
 *     $excel->tambahBaris($tabel->semuaBaris($pembuat, $this->request->getGet()));
 *
 *     return $excel->unduh('Pendaftaran_' . date('Ymd') . '.xlsx');
 *
 * Baris boleh berisi kunci lain; hanya kunci kolom yang ditulis, berurutan
 * sesuai daftar kolom.
 */
final class EksporExcel
{
    public const JENIS = ['teks', 'angka', 'rupiah', 'tanggal'];

    public const FORMAT_RUPIAH = '"Rp "#,##0';

    /**
     * Format angka sel tanggal berjam (`02/11/2026 10.22`, K413).
     */
    public const FORMAT_TANGGAL_JAM = 'dd/mm/yyyy hh"."mm';

    /**
     * Format angka sel tanggal tanpa jam (`02/11/2026`).
     */
    public const FORMAT_TANGGAL = 'dd/mm/yyyy';

    public const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * @var array<string, array{judul: string, jenis: string}>
     */
    private array $kolom = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $baris = [];

    private string $judulLembar;

    /**
     * @var list<self> lembar berikutnya di berkas yang sama
     */
    private array $lembarLain = [];

    /**
     * @param string                                                     $judulLembar Nama lembar kerja (tab di bawah Excel).
     * @param array<string, array{judul: string, jenis?: string}|string> $kolom       Kunci data => judul, atau `['judul' => …, 'jenis' => …]`.
     */
    public function __construct(string $judulLembar, array $kolom)
    {
        if ($kolom === []) {
            throw new InvalidArgumentException('Daftar kolom Excel kosong.');
        }

        foreach ($kolom as $kunci => $definisi) {
            $definisi = is_string($definisi) ? ['judul' => $definisi] : $definisi;
            $jenis    = $definisi['jenis'] ?? 'teks';

            if (! in_array($jenis, self::JENIS, true)) {
                throw new InvalidArgumentException("Jenis kolom Excel tidak dikenal: {$jenis}.");
            }

            $this->kolom[(string) $kunci] = ['judul' => $definisi['judul'], 'jenis' => $jenis];
        }

        $this->judulLembar = self::judulLembarSah($judulLembar);
    }

    /**
     * @param iterable<array<string, mixed>> $baris
     */
    public function tambahBaris(iterable $baris): self
    {
        foreach ($baris as $satu) {
            $this->baris[] = $satu;
        }

        return $this;
    }

    /**
     * Tambah lembar kerja lain di belakang lembar ini (misalnya rekap keuangan
     * dan tim tanpa pembayar).
     */
    public function tambahLembar(self $lembar): self
    {
        $this->lembarLain[] = $lembar;

        return $this;
    }

    /**
     * Kolom lembar ini: kunci data => judul dan jenis (dipakai `EksporPdf`, F12-08).
     *
     * @return array<string, array{judul: string, jenis: string}>
     */
    public function kolom(): array
    {
        return $this->kolom;
    }

    /**
     * Baris lembar ini apa adanya (dipakai `EksporPdf`, F12-08).
     *
     * @return list<array<string, mixed>>
     */
    public function baris(): array
    {
        return $this->baris;
    }

    /**
     * Lembar kerja PhpSpreadsheet yang sudah terisi.
     */
    public function lembar(): Spreadsheet
    {
        $buku   = new Spreadsheet();
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle($this->judulLembar);

        $nomor = 1;

        foreach ($this->kolom as $kolom) {
            $lembar->setCellValueExplicit([$nomor, 1], $kolom['judul'], DataType::TYPE_STRING);
            $nomor++;
        }

        $akhir = Coordinate::stringFromColumnIndex(count($this->kolom));
        $lembar->getStyle('A1:' . $akhir . '1')->getFont()->setBold(true);
        $lembar->freezePane('A2');

        $barisKe = 2;

        foreach ($this->baris as $satu) {
            $nomor = 1;

            foreach ($this->kolom as $kunci => $kolom) {
                $this->tulisSel($lembar, $nomor, $barisKe, $satu[$kunci] ?? null, $kolom['jenis']);
                $nomor++;
            }

            $barisKe++;
        }

        $nomor = 1;

        foreach ($this->kolom as $kolom) {
            $huruf = Coordinate::stringFromColumnIndex($nomor);
            $lembar->getColumnDimension($huruf)->setAutoSize(true);

            if ($kolom['jenis'] === 'rupiah' && $barisKe > 2) {
                $lembar->getStyle($huruf . '2:' . $huruf . ($barisKe - 1))->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
            }

            $nomor++;
        }

        foreach ($this->lembarLain as $lain) {
            $bukuLain = $lain->lembar();
            $buku->addExternalSheet($bukuLain->getActiveSheet());
        }

        $buku->setActiveSheetIndex(0);
        $buku->getProperties()->setTitle($this->judulLembar)->setCreator('Panel admin')->setLastModifiedBy('Panel admin');

        return $buku;
    }

    /**
     * Isi berkas `.xlsx`.
     */
    public function isi(): string
    {
        $buku = $this->lembar();
        $penulis = new Xlsx($buku);

        ob_start();

        try {
            $penulis->save('php://output');
        } finally {
            $isi = (string) ob_get_clean();
            $buku->disconnectWorksheets();
        }

        return $isi;
    }

    /**
     * Tanggapan unduhan berkas `.xlsx`.
     */
    public function unduh(string $namaBerkas): DownloadResponse
    {
        $tanggapan = service('response')->download(self::namaBerkasSah($namaBerkas), $this->isi());
        $tanggapan->setContentType(self::MIME);

        return $tanggapan;
    }

    /**
     * Nama berkas tanpa karakter yang mengganggu unduhan, selalu berakhiran `.xlsx`.
     */
    public static function namaBerkasSah(string $nama): string
    {
        $nama = preg_replace('/\.xlsx$/iD', '', trim($nama)) ?? '';
        $nama = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $nama) ?? '';
        $nama = trim($nama, '_');

        return ($nama === '' ? 'Data' : $nama) . '.xlsx';
    }

    /**
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $lembar
     */
    private function tulisSel($lembar, int $kolom, int $baris, mixed $nilai, string $jenis): void
    {
        if ($nilai === null || $nilai === '') {
            return;
        }

        if ($jenis === 'tanggal') {
            $baca = self::bacaTanggal($nilai);

            if ($baca !== null) {
                $lembar->setCellValueExplicit([$kolom, $baris], Date::dateTimeToExcel($baca[0]), DataType::TYPE_NUMERIC);
                $lembar->getStyle([$kolom, $baris])->getNumberFormat()->setFormatCode($baca[1] ? self::FORMAT_TANGGAL_JAM : self::FORMAT_TANGGAL);

                return;
            }

            $lembar->setCellValueExplicit([$kolom, $baris], is_scalar($nilai) ? (string) $nilai : '', DataType::TYPE_STRING);

            return;
        }

        if ($jenis !== 'teks' && is_numeric($nilai)) {
            $lembar->setCellValueExplicit([$kolom, $baris], (int) round((float) $nilai), DataType::TYPE_NUMERIC);

            return;
        }

        $lembar->setCellValueExplicit([$kolom, $baris], is_scalar($nilai) ? (string) $nilai : '', DataType::TYPE_STRING);
    }

    /**
     * Tanggal dari nilai basis data `Y-m-d H:i:s` atau `Y-m-d`, atau `null`
     * bila nilainya tidak berbentuk itu atau bukan tanggal yang sah.
     *
     * @return array{0: DateTimeImmutable, 1: bool}|null [tanggal, berjam]
     */
    public static function bacaTanggal(mixed $nilai): ?array
    {
        if (! is_string($nilai)) {
            return null;
        }

        $nilai = trim($nilai);

        foreach (['Y-m-d H:i:s' => true, 'Y-m-d' => false] as $format => $berjam) {
            $tanggal = DateTimeImmutable::createFromFormat('!' . $format, $nilai);

            if ($tanggal !== false && $tanggal->format($format) === $nilai) {
                return [$tanggal, $berjam];
            }
        }

        return null;
    }

    /**
     * Teks tanggal seperti tampilan sel `tanggal` di Excel: `02/11/2026 10.22`
     * atau `02/11/2026`; nilai yang tidak bisa dibaca dikembalikan apa adanya
     * (dipakai `EksporPdf`).
     */
    public static function teksTanggal(mixed $nilai): string
    {
        $baca = self::bacaTanggal($nilai);

        if ($baca === null) {
            return is_scalar($nilai) ? (string) $nilai : '';
        }

        return $baca[0]->format($baca[1] ? 'd/m/Y H.i' : 'd/m/Y');
    }

    /**
     * Judul lembar Excel: paling panjang 31 karakter dan tanpa `\ / ? * : [ ]`.
     */
    private static function judulLembarSah(string $judul): string
    {
        $judul = preg_replace('/[\\\\\/\?\*:\[\]]+/', ' ', $judul) ?? '';
        $judul = trim(preg_replace('/\s+/u', ' ', $judul) ?? '');
        $judul = rtrim(mb_substr($judul, 0, 31));

        return $judul === '' ? 'Data' : $judul;
    }
}
