<?php

use App\Filters\ProsesBerkasFilter;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Penyaring `prosesberkas` untuk unggah dan unduh di latar (K374, F17-46).
 *
 * Permintaan berkepala `X-Proses-Berkas: 1` yang dijawab pengalihan
 * mendapat `200 {"alamat": …}` tanpa `Location`, dan pesan kilatnya tetap
 * untuk halaman berikutnya. Permintaan lain dan jawaban lain tidak berubah.
 *
 * @internal
 */
final class ProsesBerkasFilterTest extends UjiBasisData
{
    use KirimFormulir;

    private const HALAMAN = 'admin/pengaturan/acara';

    protected function setUp(): void
    {
        parent::setUp();

        // Jawaban bersama dari uji lain (mis. JSON 413 `BatasUnggahTest`) tidak ikut terbawa.
        Services::resetSingle('response');
        Services::resetSingle('redirectresponse');
    }

    protected function tearDown(): void
    {
        // Penyaring mengubah jawaban pengalihan bersama; uji berikutnya mulai dari yang baru.
        Services::resetSingle('response');
        Services::resetSingle('redirectresponse');

        parent::tearDown();
    }

    /**
     * @return array<string, string>
     */
    private function isianAcara(): array
    {
        return [
            'nama'            => 'Lomba Lari Karangan',
            'seri'            => '3',
            'tahun'           => '2027',
            'tempat'          => 'Stadion Karangan',
            'tanggal_mulai'   => '2027-01-30',
            'tanggal_selesai' => '2027-02-01',
        ];
    }

    public function testPengalihanMenjadiJsonDanPesanKilatTetapAda(): void
    {
        $hasil = $this->withHeaders([ProsesBerkasFilter::KEPALA => '1'])
            ->kirimSebagaiAdmin(self::HALAMAN, $this->isianAcara());

        $hasil->assertStatus(200);
        $this->assertSame('', $hasil->response()->getHeaderLine('Location'));
        $this->assertStringContainsString('application/json', $hasil->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('no-store', $hasil->response()->getHeaderLine('Cache-Control'));
        $this->assertSame(['alamat' => site_url(self::HALAMAN)], json_decode((string) $hasil->getJSON(), true));
        $this->assertSame('Lomba Lari Karangan', setting('Acara.nama'), 'Kiriman tetap disimpan.');

        // Pesan kilat belum terpakai: tampil di halaman yang dibuka berikutnya.
        $sesi = $_SESSION;
        $this->assertTrue(isset($sesi['pesan_jendela']) || isset($sesi['pesan_sukses']), 'Pesan kilat hilang.');

        $halaman = $this->withHeaders([])->bukaSebagaiAdmin(self::HALAMAN, $sesi);
        $halaman->assertOK();
        $halaman->assertSee('Data acara disimpan');
    }

    public function testTanpaKepalaTetapPengalihanBiasa(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::HALAMAN, $this->isianAcara());

        $this->assertBerhasilDialihkan($hasil, self::HALAMAN, 'Data acara disimpan');
    }

    public function testJawabanBukanPengalihanTidakBerubah(): void
    {
        // Isian salah ditampilkan ulang sebagai halaman HTML (200).
        $hasil = $this->withHeaders([ProsesBerkasFilter::KEPALA => '1'])
            ->kirimSebagaiAdmin(self::HALAMAN, ['nama' => ''] + $this->isianAcara());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['nama']);
        $this->assertStringContainsString('text/html', $hasil->response()->getHeaderLine('Content-Type'));

        // Halaman biasa (`GET`) juga tidak berubah.
        $halaman = $this->withHeaders([ProsesBerkasFilter::KEPALA => '1'])->bukaSebagaiAdmin(self::HALAMAN);
        $halaman->assertOK();
        $this->assertStringContainsString('text/html', $halaman->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('<html', (string) $halaman->response()->getBody());
    }

    public function testPengalihanDariPenyaringSebelumIkutDiubah(): void
    {
        // Belum masuk: penjaga admin (penyaring *before*) mengalihkan ke halaman masuk.
        $hasil = $this->withHeaders([ProsesBerkasFilter::KEPALA => '1'])->get('admin/hasil/buku/pdf');

        $hasil->assertStatus(200);
        $this->assertSame('', $hasil->response()->getHeaderLine('Location'));
        $this->assertSame(['alamat' => site_url('admin/masuk')], json_decode((string) $hasil->getJSON(), true));
    }

    public function testPengalihanKeSitusLainDibiarkan(): void
    {
        $filter = new ProsesBerkasFilter();

        foreach (['https://jahat.example/tiruan', '//jahat.example/', rtrim(base_url(), '/') . '.jahat.example/'] as $alamat) {
            $jawaban = Services::response(null, false)->redirect($alamat);

            $this->assertNull($filter->after($this->permintaan('1'), $jawaban), $alamat);
            $this->assertSame($alamat, $jawaban->getHeaderLine('Location'));
        }

        // Kepala selain `1` tidak dihitung.
        $jawaban = Services::response(null, false)->redirect(site_url('admin/dasbor'));
        $this->assertNull($filter->after($this->permintaan(''), $jawaban));
        $this->assertNull($filter->after($this->permintaan('ya'), $jawaban));
        $this->assertSame(site_url('admin/dasbor'), $jawaban->getHeaderLine('Location'));
    }

    private function permintaan(string $kepala): IncomingRequest
    {
        $config     = config('App');
        $permintaan = new IncomingRequest($config, new SiteURI($config, 'admin/pengaturan/acara'), null, new UserAgent());

        if ($kepala !== '') {
            $permintaan->setHeader(ProsesBerkasFilter::KEPALA, $kepala);
        }

        return $permintaan;
    }
}
