<?php

use App\Libraries\Panel\Analitik;
use App\Libraries\Panel\AnalitikSaringan;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\MenuAdmin;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Halaman Analitik (F13-13): menu, tab, data JSON per bagian, unduhan
 * Excel per tabel, saringan, dan hanya untuk admin.
 *
 * @internal
 */
final class AnalitikHalamanTest extends UjiBasisData
{
    use FeatureTestTrait;
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();

        parent::tearDown();
    }

    public function testHalamanTabDanMenu(): void
    {
        $hasil = $this->bukaSebagaiAdmin('admin/analitik?jk=P&kabupaten=Kudus&ku=999');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        // Satu tab dan satu panel per bagian; tab pertama terbuka.
        $tab = [];
        foreach ($xpath->query('//*[@role="tablist"]//button[@role="tab"]') as $t) {
            $tab[] = $t->getAttribute('data-tab-analitik');
        }
        $this->assertSame(array_keys(Analitik::BAGIAN), $tab);
        $this->assertSame('true', $xpath->query('//button[@id="tab-pendaftaran"]')->item(0)?->getAttribute('aria-selected'));

        foreach (array_keys(Analitik::BAGIAN) as $i => $bagian) {
            $panel = $xpath->query('//section[@role="tabpanel"][@data-bagian="' . $bagian . '"]')->item(0);
            $this->assertNotNull($panel, $bagian);
            $this->assertSame(site_url('admin/analitik/' . $bagian . '/data'), $panel->getAttribute('data-alamat'));
            $this->assertSame($i > 0, $panel->hasAttribute('hidden'), $bagian);
        }

        // Saringan dari alamat dipilih; nilai di luar pilihan diabaikan.
        $this->assertSame('P', $xpath->query('//select[@name="jk"]/option[@selected]')->item(0)?->getAttribute('value'));
        $this->assertSame('Kudus', $xpath->query('//select[@name="kabupaten"]/option[@selected]')->item(0)?->getAttribute('value'));
        $this->assertSame(0, $xpath->query('//select[@name="ku"]/option[@selected]')->length);
        $this->assertSame(['jk' => 'P', 'kabupaten' => 'Kudus'], json_decode((string) $xpath->query('//script[@id="data-analitik"]')->item(0)?->textContent, true)['saringan']);

        // Tab Analitik di butir Rekap (F15-37): butir Rekap menyala, tab ditandai; jejak Dasbor › Rekap › Analitik.
        $this->assertSame('Rekap', MenuAdmin::butirAktif('admin/analitik')['label'] ?? null);
        $this->assertSame(1, $xpath->query('//nav[@data-menu-admin="samping"]//a[@aria-current="page"][@data-menu-tautan="admin/rekap"]')->length);
        $this->assertSame(1, $xpath->query('//nav[@data-tab-menu="admin/rekap"][@data-gaya-tab="garis"]//a[@aria-current="page"][normalize-space()="Analitik"]')->length);
        $this->assertSame(0, $xpath->query('//nav[@data-menu-admin="bawah"]//a[@data-menu-tautan="admin/analitik"]')->length, 'Menu bawah tetap lima butir.');
        $this->assertSame(1, $xpath->query('//nav[@data-jejak]//ol/li[last()]/*[@aria-current="page"][normalize-space()="Analitik"]')->length);

        $html = $hasil->getBody();
        $this->assertStringContainsString(aset('vendor/apexcharts/apexcharts.min.js'), $html);
        $this->assertStringContainsString(aset('js/analitik.js'), $html);
        $this->assertStringContainsString(aset('js/tabel-admin.js'), $html);
        $this->assertSame(0, preg_match('/<[^>]+\son[a-z]+=|<[^>]+\sstyle=/i', (string) preg_replace('#<svg.*?</svg>#s', '', $html)), 'Tanpa atribut on…= atau style (CSP).');
    }

    public function testDataJsonPerBagianDenganSaringan(): void
    {
        $this->buatPendaftaranPanel();
        $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SMP KARANGAN JAYA', 'npsn' => '99999913', 'jenjang' => 'B', 'kabupaten' => 'Jepara'],
            'status'  => 'lunas',
            'atlet'   => [$this->atletPanel(['ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor' => ['lari80putri']])],
        ]);

        foreach (array_keys(Analitik::BAGIAN) as $bagian) {
            $hasil = $this->bukaSebagaiAdmin('admin/analitik/' . $bagian . '/data');
            $hasil->assertOK();
            $data = json_decode($hasil->getJSON(), true);
            $this->assertSame($bagian, $data['bagian']);
            $this->assertSame(['angka', 'grafik', 'tabel'], array_values(array_intersect(['angka', 'grafik', 'tabel'], array_keys($data))));
        }

        $semua = json_decode($this->bukaSebagaiAdmin('admin/analitik/pendaftaran/data')->getJSON(), true);
        $jepara = json_decode($this->bukaSebagaiAdmin('admin/analitik/pendaftaran/data?kabupaten=Jepara')->getJSON(), true);
        $this->assertSame(3, array_column($semua['angka'], 'nilai', 'label')['Atlet unik']);
        $this->assertSame(1, array_column($jepara['angka'], 'nilai', 'label')['Atlet unik']);
        $this->assertSame(['Kabupaten: Jepara'], $jepara['saringan']);
    }

    /**
     * F14-13 (K250): setiap grafik yang dikirim server mendapat tombol ikon
     * unduh gambar. Kartu grafik disusun `analitik.js` dari data JSON, jadi
     * yang diperiksa: templat tombol di halaman (gaya `tombol_unduh`, nama
     * aksesibel, tanpa atribut `style`/`on…`), setiap grafik di data setiap
     * bagian punya judul untuk nama tombol dan nama berkas, dan kartu grafik
     * berdata di `analitik.js` selalu memasang tombol dari templat itu.
     */
    public function testSetiapGrafikPunyaTombolUnduhGambar(): void
    {
        $this->buatPendaftaranPanel(['status' => 'lunas']);

        $hasil = $this->bukaSebagaiAdmin('admin/analitik');
        $hasil->assertOK();
        $xpath  = $this->xpathDari($hasil);
        $templat = $xpath->query('//template[@id="tombol-unduh-grafik"]')->item(0);
        $this->assertNotNull($templat, 'Templat tombol unduh grafik ada.');

        // DOMDocument menaruh isi <template> sebagai anak biasa.
        $tombol = $xpath->query('.//button[@type="button"][@data-unduh-grafik][@data-tombol-unduh="gambar"]', $templat);
        $this->assertSame(1, $tombol->length);
        $tombol = $tombol->item(0);
        $this->assertInstanceOf(DOMElement::class, $tombol);
        $this->assertStringContainsString('size-11', $tombol->getAttribute('class'));
        $this->assertSame('Unduh grafik sebagai gambar', $tombol->getAttribute('aria-label'));
        $this->assertSame(1, $xpath->query('.//svg/use[contains(@href, "#image-down")]', $tombol)->length, 'Ikon unduh gambar.');
        $this->assertSame('Unduh gambar', trim((string) $xpath->query('.//span[@aria-hidden="true"]', $tombol)->item(0)?->textContent));
        $this->assertStringEndsWith('.woff2', (string) $xpath->query('//script[@id="data-analitik"]')->item(0)?->getAttribute('data-huruf'));

        $grafik = 0;

        foreach (array_keys(Analitik::BAGIAN) as $bagian) {
            $data = json_decode($this->bukaSebagaiAdmin('admin/analitik/' . $bagian . '/data')->getJSON(), true);
            $this->assertNotEmpty($data['grafik'], $bagian);

            foreach ($data['grafik'] as $kunci => $g) {
                $this->assertIsString($g['judul'], $bagian . '.' . $kunci);
                $this->assertNotSame('', trim($g['judul']), $bagian . '.' . $kunci);
                $this->assertContains($g['jenis'], ['kolom', 'batang', 'donat', 'garis', 'peta', 'sebaran'], $bagian . '.' . $kunci . ': jenis yang digambar analitik.js.');
                $grafik++;
            }
        }
        $this->assertGreaterThan(count(Analitik::BAGIAN), $grafik);

        // Satu-satunya pembuat kartu grafik memasang tombol dari templat untuk setiap grafik berdata.
        $js = (string) file_get_contents(FCPATH . 'aset/js/analitik.js');
        $this->assertSame(1, substr_count($js, "setAttribute('data-grafik-analitik'"), 'Kartu grafik hanya dibuat kartuGrafik().');
        $this->assertMatchesRegularExpression('/function kartuGrafik\(.*?pasangTombolUnduh\(kartu, g\.judul\).*?\n    }\n/s', $js);
        $this->assertStringContainsString("getElementById('tombol-unduh-grafik')", $js);
        $this->assertStringContainsString("'Unduh grafik ' + judul + ' sebagai gambar'", $js);
    }

    public function testUnduhExcelPerTabelDanSemuaTabel(): void
    {
        $this->buatPendaftaranPanel(['status' => 'lunas']);

        $satu = $this->bukaSebagaiAdmin('admin/analitik/keuangan/excel?tabel=per_kabupaten&kabupaten=Kudus');
        $satu->response()->buildHeaders();
        $this->assertStringStartsWith(EksporExcel::MIME, $satu->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('filename="Analitik_Keuangan_Per_Kabupaten_', $satu->response()->getHeaderLine('Content-Disposition'));
        $buku = $this->baca($satu);
        $this->assertSame(['Keuangan per kabupaten'], $buku->getSheetNames());
        $this->assertSame('Kudus', $buku->getActiveSheet()->getCell('A2')->getValue());
        $this->assertSame('Jumlah', $buku->getActiveSheet()->getCell('A3')->getValue());

        $semua = $this->bukaSebagaiAdmin('admin/analitik/hasil/excel');
        $data  = (new Analitik(db_connect(), false))->data('hasil', new AnalitikSaringan());
        $this->assertCount(count($data['tabel']), $this->baca($semua)->getSheetNames(), 'Satu sheet per tabel.');

        $this->expectException(PageNotFoundException::class);
        $this->bukaSebagaiAdmin('admin/analitik/keuangan/excel?tabel=tidak_ada');
    }

    public function testHanyaAdmin(): void
    {
        $alamat = ['admin/analitik', 'admin/analitik/pendaftaran/data', 'admin/analitik/keuangan/excel'];

        foreach ($alamat as $satu) {
            $this->get($satu)->assertRedirectTo(site_url('admin/masuk'));
        }

        foreach ($alamat as $satu) {
            $this->bukaSebagaiAdmin($satu, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
        }
    }

    private function baca(TestResponse $hasil): Spreadsheet
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $isi    = (string) ob_get_clean();
        $berkas = tempnam(sys_get_temp_dir(), 'analitik') . '.xlsx';
        file_put_contents($berkas, $isi);

        try {
            return IOFactory::load($berkas);
        } finally {
            @unlink($berkas);
        }
    }
}
