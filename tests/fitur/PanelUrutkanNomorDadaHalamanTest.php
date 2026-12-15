<?php

use App\Libraries\BuktiPendaftaran;
use App\Libraries\DataPendaftaran;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Panel\UrutkanNomorDada;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman Urutkan Nomor Dada (K111) dan keterangannya di daftar atlet,
 * rincian pendaftaran, Cek Pendaftaran, dan bukti PDF.
 *
 * @internal
 */
final class PanelUrutkanNomorDadaHalamanTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const ALAMAT = 'admin/atlet/nomor-dada';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testHalamanHanyaUntukAdmin(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
    }

    public function testDaftarAtletPunyaTombolKeHalamanIni(): void
    {
        $hasil = $this->bukaSebagaiAdmin('admin/atlet');

        $this->assertSame(site_url(self::ALAMAT), $this->xpathDari($hasil)->query('//a[@id="tombol-urutkan-nomor-dada"]')->item(0)->getAttribute('href'));
        $hasil->assertDontSeeElement('#keterangan-nomor-dada');
    }

    public function testRingkasanDanTanpaKetikUrutkanDitolak(): void
    {
        $p = $this->buatPendaftaranPanel();
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT);
        $halaman->assertOK();
        $halaman->assertSee('Nomor atlet (BIB) belum pernah diurutkan ulang.');
        $this->assertStringContainsString('2 atlet dari 1 sekolah', $this->teksSimpul($this->xpathDari($halaman)->query('//*[@id="ringkasan-jumlah"]')->item(0)));

        $this->assertGagalDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT, ['konfirmasi' => 'ya']),
            self::ALAMAT,
            'Nomor atlet (BIB) belum diurutkan. Ketik URUTKAN di kotak konfirmasi, lalu tekan tombolnya lagi.',
        );
        $this->assertNull(setting('NomorDada.diurutkan_pada'));
    }

    public function testUrutkanLaluKeteranganTampilDiPanelCekDanPdf(): void
    {
        $status = new StatusPembayaran();
        $x      = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel()]]);
        $y      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999912', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel()]]);
        $status->tandaiLunas($y['id']);
        $status->tandaiLunas($x['id']);

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT, ['konfirmasi' => 'urutkan']),
            self::ALAMAT,
            'Nomor atlet (BIB) 2 atlet dari 2 sekolah sudah diurutkan ulang per sekolah.',
        );
        $this->assertSame('2001', $this->db->table('atlet')->where('id', $x['atlet'][0])->get()->getRow()->nomor_dada);

        // Panel: halaman ini, daftar atlet, dan rincian pendaftaran.
        $this->bukaSebagaiAdmin(self::ALAMAT)->assertSee('Terakhir diurutkan ulang');
        $this->bukaSebagaiAdmin('admin/atlet')->assertSeeElement('#keterangan-nomor-dada');
        $this->bukaSebagaiAdmin('admin/pendaftaran/' . $x['id'])->assertSeeElement('#keterangan-nomor-dada');

        // Cek Pendaftaran.
        $cek = $this->get('cek-pendaftaran?kode=' . $x['id_pendaftaran']);
        $cek->assertOK();
        $cek->assertSee('Nomor atlet (BIB) sudah diurutkan ulang per sekolah oleh panitia');

        // Bukti PDF: keterangan di blok penutup, dasar halaman terakhir.
        $penutup = view('bukti/pdf_qr', ['keteranganNomorDada' => App\Libraries\Panel\UrutkanNomorDada::keterangan('lunas')]);
        $this->assertStringContainsString('class="keterangan-nomor-dada"', $penutup);
        $this->assertStringContainsString('diurutkan ulang per sekolah', $penutup);
        $this->assertStringNotContainsString('keterangan-nomor-dada', view('bukti/pdf_qr', ['keteranganNomorDada' => null]));
        $this->assertStringStartsWith('%PDF', (new BuktiPendaftaran((new DataPendaftaran())->cariId($x['id_pendaftaran'])))->pdf());
    }

    public function testTombolMatiSelamaBibTerkunciDenganAlasan(): void
    {
        $p = $this->buatPendaftaranPanel();
        (new StatusPembayaran())->tandaiLunas($p['id']);

        // Belum terkunci: isian dan tombol hidup, rujukan Agenda berupa tautan.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertFalse($xpath->query('//input[@id="konfirmasi"]')->item(0)->hasAttribute('disabled'));
        $this->assertFalse($xpath->query('//form[@id="formulir-urutkan"]//button[@type="submit"]')->item(0)->hasAttribute('disabled'));
        $this->assertSame(0, $xpath->query('//*[@id="alasan-terkunci"]')->length);
        $this->assertSame(site_url('admin/pengaturan/jadwal'), $xpath->query('//a[.="Pengaturan › Agenda"]')->item(0)?->getAttribute('href'));
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/atlet'))->query('//*[@id="alasan-bib-terkunci"]')->length);

        // BIB khusus mengunci: isian dan tombol mati, alasan satu baris.
        $this->db->table('bib_khusus')->insert(['kelompok_umur_id' => $this->idInduk['ku10'], 'nomor_dada' => '2901', 'nama' => 'Tamu Karangan', 'dibuat_pada' => '2026-12-04 08:00:00']);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertTrue($xpath->query('//input[@id="konfirmasi"]')->item(0)->hasAttribute('disabled'));
        $tombol = $xpath->query('//form[@id="formulir-urutkan"]//button[@type="submit"]')->item(0);
        $this->assertTrue($tombol->hasAttribute('disabled'));
        $this->assertSame('alasan-terkunci', $tombol->getAttribute('aria-describedby'));
        $this->assertSame(
            'BIB terkunci karena ada 1 BIB khusus. Hapus dulu BIB khususnya bila memang perlu mengurutkan ulang.',
            $this->teksSimpul($xpath->query('//*[@id="alasan-terkunci"]')->item(0)),
        );

        // Halaman Atlet: tombol Urutkan BIB ikut mati dengan alasan yang sama.
        $atlet  = $this->xpathDari($this->bukaSebagaiAdmin('admin/atlet'));
        $tautan = $atlet->query('//a[@id="tombol-urutkan-nomor-dada"]')->item(0);
        $this->assertSame('true', $tautan->getAttribute('aria-disabled'));
        $this->assertSame('alasan-bib-terkunci', $tautan->getAttribute('aria-describedby'));
        $this->assertStringContainsString('1 BIB khusus', $this->teksSimpul($atlet->query('//*[@id="alasan-bib-terkunci"]')->item(0)));

        // Penolakan server tetap.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT, ['konfirmasi' => 'URUTKAN']), self::ALAMAT);
    }

    public function testAlasanTerkunciMengikutiUrutanPenolakan(): void
    {
        $this->assertNull(UrutkanNomorDada::alasanTerkunci(0, 0));
        $this->assertSame('BIB terkunci karena 1.200 BIB cadangan sudah dipakai atlet.', UrutkanNomorDada::alasanTerkunci(1200, 0));
        $this->assertStringContainsString('BIB khusus', (string) UrutkanNomorDada::alasanTerkunci(3, 2), 'BIB khusus diperiksa lebih dulu, sama dengan urutkan().');
    }

    private function teksSimpul(DOMNode $simpul): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $simpul->textContent));
    }
}
