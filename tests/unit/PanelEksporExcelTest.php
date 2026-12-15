<?php

use App\Libraries\Panel\EksporExcel;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * `EksporExcel`: berkas `.xlsx` yang ditulis bisa dibaca ulang dengan isi,
 * jenis sel, dan format yang benar. Data karangan.
 *
 * @internal
 */
final class PanelEksporExcelTest extends CIUnitTestCase
{
    /**
     * @var list<string>
     */
    private array $berkasSementara = [];

    protected function tearDown(): void
    {
        foreach ($this->berkasSementara as $berkas) {
            if (is_file($berkas)) {
                unlink($berkas);
            }
        }

        parent::tearDown();
    }

    private function excelContoh(): EksporExcel
    {
        $excel = new EksporExcel('Pendaftaran', [
            'id_pendaftaran' => 'ID pendaftaran',
            'nisn'           => 'NISN',
            'nama_sekolah'   => 'Sekolah',
            'jumlah_atlet'   => ['judul' => 'Jumlah atlet', 'jenis' => 'angka'],
            'total'          => ['judul' => 'Total', 'jenis' => 'rupiah'],
        ]);

        return $excel->tambahBaris([
            ['id_pendaftaran' => 'MAC2A0000126', 'nisn' => '0099000001', 'nama_sekolah' => 'SD KARANGAN MAJU', 'jumlah_atlet' => '2', 'total' => '450000', 'lain' => 'diabaikan'],
            ['id_pendaftaran' => 'MAC2B0000226', 'nisn' => '9900000002', 'nama_sekolah' => '=1+2', 'jumlah_atlet' => 1, 'total' => 200000],
            ['id_pendaftaran' => 'MAC2A0000326', 'nisn' => null, 'nama_sekolah' => 'SD "Karangan" <Ceria>', 'total' => ''],
        ]);
    }

    private function bacaUlang(string $isi): Spreadsheet
    {
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-excel-');
        $this->berkasSementara[] = $berkas;
        file_put_contents($berkas, $isi);

        return IOFactory::createReader('Xlsx')->load($berkas);
    }

    public function testBerkasTerbacaUlang(): void
    {
        $isi = $this->excelContoh()->isi();

        // Berkas .xlsx adalah arsip ZIP.
        $this->assertStringStartsWith("PK\x03\x04", $isi);

        $lembar = $this->bacaUlang($isi)->getActiveSheet();

        $this->assertSame('Pendaftaran', $lembar->getTitle());
        $this->assertSame(
            [
                ['ID pendaftaran', 'NISN', 'Sekolah', 'Jumlah atlet', 'Total'],
                ['MAC2A0000126', '0099000001', 'SD KARANGAN MAJU', 2, 450000],
                ['MAC2B0000226', '9900000002', '=1+2', 1, 200000],
                ['MAC2A0000326', null, 'SD "Karangan" <Ceria>', null, null],
            ],
            $lembar->toArray(null, false, false, false),
        );
    }

    public function testJudulTebalDanDibekukan(): void
    {
        $lembar = $this->bacaUlang($this->excelContoh()->isi())->getActiveSheet();

        foreach (['A1', 'B1', 'C1', 'D1', 'E1'] as $sel) {
            $this->assertTrue($lembar->getStyle($sel)->getFont()->getBold(), $sel);
        }

        $this->assertFalse($lembar->getStyle('A2')->getFont()->getBold());
        $this->assertSame('A2', $lembar->getFreezePane());
    }

    public function testJenisSel(): void
    {
        $lembar = $this->bacaUlang($this->excelContoh()->isi())->getActiveSheet();

        // NISN dan teks yang diawali "=" tetap teks: nol di depan tidak hilang, rumus tidak dijalankan.
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('B2')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('C3')->getDataType());
        $this->assertSame('=1+2', $lembar->getCell('C3')->getValue());

        // Rupiah: bilangan dengan format Rp.
        $this->assertSame(DataType::TYPE_NUMERIC, $lembar->getCell('E2')->getDataType());
        $this->assertSame(EksporExcel::FORMAT_RUPIAH, $lembar->getStyle('E2')->getNumberFormat()->getFormatCode());
        $this->assertSame('Rp 450,000', $lembar->getCell('E2')->getFormattedValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $lembar->getCell('D3')->getDataType());
    }

    public function testLebarKolomOtomatis(): void
    {
        $lembar = $this->excelContoh()->lembar()->getActiveSheet();

        foreach (['A', 'B', 'C', 'D', 'E'] as $kolom) {
            $this->assertTrue($lembar->getColumnDimension($kolom)->getAutoSize(), $kolom);
        }
    }

    public function testTanpaBarisTetapAdaJudul(): void
    {
        $lembar = $this->bacaUlang((new EksporExcel('Kosong', ['a' => 'Kolom A']))->isi())->getActiveSheet();

        $this->assertSame([['Kolom A']], $lembar->toArray(null, false, false, false));
    }

    public function testJudulLembarDibersihkan(): void
    {
        $lembar = (new EksporExcel('Rekap: Per/Sekolah [Lunas] dan judul yang sangat panjang sekali', ['a' => 'A']))->lembar()->getActiveSheet();

        $this->assertSame('Rekap Per Sekolah Lunas dan jud', $lembar->getTitle());
        $this->assertSame(31, mb_strlen($lembar->getTitle()));
    }

    public function testJenisKolomTidakDikenalDitolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new EksporExcel('A', ['a' => ['judul' => 'A', 'jenis' => 'jam']]);
    }

    public function testJenisTanggal(): void
    {
        $excel = (new EksporExcel('Pendaftaran', [
            'id'      => 'ID',
            'tanggal' => ['judul' => 'Tanggal daftar', 'jenis' => 'tanggal'],
        ]))->tambahBaris([
            ['id' => 'a', 'tanggal' => '2026-11-02 10:22:33'],
            ['id' => 'b', 'tanggal' => '2026-11-02'],
            ['id' => 'c', 'tanggal' => null],
            ['id' => 'd', 'tanggal' => ''],
            ['id' => 'e', 'tanggal' => 'belum diketahui'],
            ['id' => 'f', 'tanggal' => '2026-02-30 10:00:00'],
            ['id' => 'g', 'tanggal' => '2026-12-31 23:59:59'],
        ]);
        $lembar = $this->bacaUlang($excel->isi())->getActiveSheet();

        // Sel tanggal Excel (nomor seri), tampil berformat Indonesia (K413).
        $this->assertSame(DataType::TYPE_NUMERIC, $lembar->getCell('B2')->getDataType());
        $this->assertSame(EksporExcel::FORMAT_TANGGAL_JAM, $lembar->getStyle('B2')->getNumberFormat()->getFormatCode());
        $this->assertEqualsWithDelta(46328 + (10 * 3600 + 22 * 60 + 33) / 86400, $lembar->getCell('B2')->getValue(), 1e-9);
        // Excel dan LibreOffice menampilkan `02/11/2026 10.22`; pemformat
        // PhpSpreadsheet membaca `mm` sesudah `"."` sebagai bulan, jadi yang
        // diuji di sini format angka dan nilainya.
        $this->assertTrue(Date::isDateTime($lembar->getCell('B2')));
        $this->assertSame('2026-11-02 10:22:33', Date::excelToDateTimeObject($lembar->getCell('B2')->getValue())->format('Y-m-d H:i:s'));

        // Tanggal saja: tanpa jam.
        $this->assertSame(DataType::TYPE_NUMERIC, $lembar->getCell('B3')->getDataType());
        $this->assertSame(EksporExcel::FORMAT_TANGGAL, $lembar->getStyle('B3')->getNumberFormat()->getFormatCode());
        $this->assertEquals(46328, $lembar->getCell('B3')->getValue());
        $this->assertSame('02/11/2026', $lembar->getCell('B3')->getFormattedValue());

        // Kosong tetap kosong; yang tidak bisa dibaca ditulis apa adanya sebagai teks.
        $this->assertNull($lembar->getCell('B4')->getValue());
        $this->assertNull($lembar->getCell('B5')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('B6')->getDataType());
        $this->assertSame('belum diketahui', $lembar->getCell('B6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('B7')->getDataType());
        $this->assertSame('2026-02-30 10:00:00', $lembar->getCell('B7')->getValue());

        // Urutan nomor seri sama dengan urutan waktu.
        $this->assertGreaterThan($lembar->getCell('B2')->getValue(), $lembar->getCell('B8')->getValue());
    }

    public function testTeksTanggal(): void
    {
        $this->assertSame('02/11/2026 10.22', EksporExcel::teksTanggal('2026-11-02 10:22:33'));
        $this->assertSame('02/11/2026', EksporExcel::teksTanggal('2026-11-02'));
        $this->assertSame('belum diketahui', EksporExcel::teksTanggal('belum diketahui'));
        $this->assertSame('2026-02-30', EksporExcel::teksTanggal('2026-02-30'));
        $this->assertSame('', EksporExcel::teksTanggal(null));
    }

    public function testNamaBerkas(): void
    {
        $this->assertSame('Pendaftaran_20261112.xlsx', EksporExcel::namaBerkasSah('Pendaftaran_20261112.xlsx'));
        $this->assertSame('Pendaftaran_20261112.xlsx', EksporExcel::namaBerkasSah('Pendaftaran_20261112'));
        $this->assertSame('Rekap_Per_Sekolah.xlsx', EksporExcel::namaBerkasSah('Rekap Per/Sekolah'));
        $this->assertSame('etc_passwd.xlsx', EksporExcel::namaBerkasSah('../../etc/passwd'));
        $this->assertSame('Data.xlsx', EksporExcel::namaBerkasSah('///'));
    }

    public function testUnduh(): void
    {
        $tanggapan = $this->excelContoh()->unduh('Pendaftaran Lunas');

        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        $tanggapan->buildHeaders();
        $this->assertStringContainsString(EksporExcel::MIME, $tanggapan->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('Pendaftaran_Lunas.xlsx', $tanggapan->getHeaderLine('Content-Disposition'));
    }
}
