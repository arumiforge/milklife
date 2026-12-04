<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pembaruan service worker sesudah deploy (`public/sw.js`, `alamat_service_worker()`, K253).
 *
 * @internal
 */
final class ServiceWorkerTest extends CIUnitTestCase
{
    public function testAlamatBerversiDariSidikIsi(): void
    {
        $alamat = alamat_service_worker();

        $this->assertMatchesRegularExpression('#^' . preg_quote(base_url('sw.js'), '#') . '\?v=[0-9a-f]{10}$#', $alamat);
        // Isi berkas tidak berubah: alamat tetap, jadi tidak ada pemasangan ulang.
        $this->assertSame($alamat, alamat_service_worker());
    }

    public function testSwMemakaiSidikAlamatUntukNamaTembolok(): void
    {
        $sw = (string) file_get_contents(FCPATH . 'sw.js');

        $this->assertStringContainsString("var SIDIK = new URL(self.location.href).searchParams.get('v') || '';", $sw);
        $this->assertMatchesRegularExpression("/var VERSI = '[a-z0-9-]+' \\+ \\(SIDIK \\? '-' \\+ SIDIK : ''\\);/", $sw);
        $this->assertStringContainsString("var TEMBOLOK_ASET = 'milklife-aset-' + VERSI;", $sw);
        // Tembolok lama dihapus saat versi baru aktif.
        $this->assertStringContainsString("n.indexOf('milklife-') === 0 && n !== TEMBOLOK_ASET", $sw);
        // Berkas pra-muat tidak diambil dari tembolok HTTP.
        $this->assertStringContainsString("new Request(alamat, { cache: 'reload' })", $sw);
    }

    /**
     * Berkas pra-muat di `sw.js` harus ikut dalam sidik `alamat_service_worker()`.
     */
    public function testBerkasPraMuatIkutSidik(): void
    {
        $sw = (string) file_get_contents(FCPATH . 'sw.js');

        $this->assertSame(1, preg_match('/tembolok\.addAll\(\[([^\]]+)\]/', $sw, $m));
        $nama = array_map('trim', explode(',', $m[1]));
        $this->assertSame(['LURING', 'IKON'], $nama);

        $sumber = (string) file_get_contents(APPPATH . 'Helpers/aplikasi_helper.php');
        $this->assertSame(1, preg_match("/foreach \\(\\['sw\\.js', ([^\\]]+)\\] as \\\$jalur\\)/", $sumber, $daftar));

        foreach ($nama as $variabel) {
            $this->assertSame(1, preg_match("/var {$variabel} = AKAR \\+ '([^']+)';/", $sw, $jalur), $variabel);
            $this->assertStringContainsString("'" . $jalur[1] . "'", $daftar[1], $variabel . ' belum ikut sidik alamat_service_worker().');
            $this->assertFileExists(FCPATH . $jalur[1]);
        }
    }
}
