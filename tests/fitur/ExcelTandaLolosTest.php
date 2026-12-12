<?php

use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Istilah;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\HasilBukuContoh;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Kolom Lolos (Q/q) di Excel hasil nomor dan Excel Semua hasil babak
 * (F17-59, K408): isinya sama dengan PDF, jadi ikut aturan lolos (K406),
 * hilang dengan pilihan tanpa tanda lolos, dan tidak ada di babak tanpa
 * tanda. Contoh: Lari 60 m KU 10 Putra, Penyisihan dua heat ke Final.
 * Semua nama dan NISN karangan.
 *
 * @internal
 */
final class ExcelTandaLolosTest extends UjiBasisData
{
    use HasilBukuContoh;
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Istilah::lupakan();
        $this->siapkanHasil();

        // Aturan 2 heat diubah jadi 1 kedatangan teratas + 4 waktu terbaik supaya Q dan q sama-sama muncul.
        AturanLolos::simpan(array_map(static fn (array $a): array => $a['heat_min'] === 2 ? ['juara' => 1, 'waktu' => 4] + $a : $a, AturanLolos::BAWAAN));
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testExcelHasilNomorBerkolomLolosMenurutAturan(): void
    {
        $nomor  = $this->idInduk['lari60putra'];
        $harap  = ['2001' => 'Q', '2004' => 'Q', '2002' => 'q', '2005' => 'q', '2003' => 'q', '2006' => ''];
        $lembar = $this->bacaExcel($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/excel'));

        // Penyisihan: kolom Lolos paling akhir, Q pemenang tiap heat, q waktu terbaik berikutnya.
        $this->assertSame('Lolos', array_key_last($lembar[0]));
        $this->assertSame($harap, $this->tandaPerBib($lembar[0]));
        // Final tanpa babak sesudahnya: tanpa kolom Lolos.
        $this->assertArrayNotHasKey('Lolos', $lembar[1]);

        // Gabungan saja dan halaman publik sama isinya.
        $this->assertSame($harap, $this->tandaPerBib($this->bacaExcel($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/gabungan/excel'))[0]));
        $this->assertSame($harap, $this->tandaPerBib($this->bacaExcel($this->get('hasil/' . $nomor . '/excel'))[0]));

        // Pilihan tanpa tanda lolos (K361): kolom Lolos hilang.
        $this->assertArrayNotHasKey('Lolos', $this->bacaExcel($this->get('hasil/' . $nomor . '/excel?lolos=tanpa'))[0]);

        // Tanpa aturan lolos (K371): semua yang lolos bertanda q.
        AturanLolos::simpan([]);
        $this->assertSame(['2001' => 'q', '2004' => 'q', '2002' => 'q', '2005' => 'q', '2003' => 'q', '2006' => ''], $this->tandaPerBib($this->bacaExcel($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/excel'))[0]));
    }

    public function testExcelSemuaHasilBabakBerkolomLolos(): void
    {
        $lembar = $this->bacaExcel($this->bukaSebagaiAdmin('admin/hasil/babak/' . $this->babak['penyisihan'] . '/semua/excel'))[0];
        $this->assertSame('Lolos', array_key_last($lembar));
        $this->assertSame(['2001' => 'Q', '2004' => 'Q', '2002' => 'q', '2005' => 'q', '2003' => 'q', '2006' => ''], $this->tandaPerBib($lembar));

        $this->assertArrayNotHasKey('Lolos', $this->bacaExcel($this->bukaSebagaiAdmin('admin/hasil/babak/' . $this->babak['final'] . '/semua/excel'))[0]);
    }

    /**
     * @param array<string, list<string>> $kolom judul kolom => isi
     *
     * @return array<string, string> BIB => tanda lolos, urut baris
     */
    private function tandaPerBib(array $kolom): array
    {
        return array_combine($kolom['BIB'], $kolom['Lolos']);
    }

    /**
     * Tiap lembar sebagai judul kolom => isi kolom (baris pertama = judul).
     *
     * @return list<array<string, list<string>>>
     */
    private function bacaExcel(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);

        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-lolos-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            $semua = [];

            foreach (IOFactory::load($berkas)->getAllSheets() as $lembar) {
                $baris = $lembar->toArray();
                $judul = array_shift($baris);
                $isi   = [];

                foreach ($judul as $i => $j) {
                    $isi[(string) $j] = array_map(static fn (array $b): string => (string) ($b[$i] ?? ''), $baris);
                }

                $semua[] = $isi;
            }

            return $semua;
        } finally {
            @unlink($berkas);
        }
    }
}
