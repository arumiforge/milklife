<?php

use App\Libraries\PemeriksaanProduksi;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Cookie;

/**
 * Pemeriksaan HTTPS saat aplikasi menyala di produksi (K236, F14-03).
 *
 * @internal
 */
final class PemeriksaanProduksiTest extends CIUnitTestCase
{
    public function testAmanBilaKeduanyaNyala(): void
    {
        $this->assertSame([], PemeriksaanProduksi::masalah(...$this->pengaturan(true, true)));
        $this->assertSame([], PemeriksaanProduksi::untuk('production', false, ...$this->pengaturan(true, true)));
    }

    public function testMenyebutYangMati(): void
    {
        $this->assertSame(['app.forceGlobalSecureRequests = true'], PemeriksaanProduksi::masalah(...$this->pengaturan(false, true)));
        $this->assertSame(['cookie.secure = true'], PemeriksaanProduksi::masalah(...$this->pengaturan(true, false)));
        $this->assertSame(
            ['app.forceGlobalSecureRequests = true', 'cookie.secure = true'],
            PemeriksaanProduksi::untuk('production', false, ...$this->pengaturan(false, false)),
        );
    }

    /**
     * Pengembangan, uji, dan perintah spark tidak pernah dihentikan.
     */
    public function testHanyaPermintaanWebDiProduksi(): void
    {
        [$app, $cookie] = $this->pengaturan(false, false);

        $this->assertSame([], PemeriksaanProduksi::untuk('development', false, $app, $cookie));
        $this->assertSame([], PemeriksaanProduksi::untuk('testing', false, $app, $cookie));
        $this->assertSame([], PemeriksaanProduksi::untuk('production', true, $app, $cookie));

        // Uji ini sendiri berjalan di lingkungan testing.
        $this->assertSame('testing', ENVIRONMENT);
        $this->assertSame([], PemeriksaanProduksi::untuk(ENVIRONMENT, is_cli(), $app, $cookie));
    }

    public function testPesanLogDanHalamanJelas(): void
    {
        $masalah = ['app.forceGlobalSecureRequests = true', 'cookie.secure = true'];

        $log = PemeriksaanProduksi::pesanLog($masalah);
        $this->assertStringContainsString('app.forceGlobalSecureRequests = true dan cookie.secure = true', $log);
        $this->assertStringContainsString('.env', $log);

        $halaman = PemeriksaanProduksi::halaman($masalah);
        $this->assertStringContainsString('<html lang="id">', $halaman);
        $this->assertStringContainsString('Web belum bisa dibuka', $halaman);
        $this->assertStringContainsString('503', $halaman);
        $this->assertStringContainsString('hubungi panitia', $halaman);
        $this->assertStringContainsString('tulis app.forceGlobalSecureRequests = true dan cookie.secure = true di berkas .env', $halaman);
        $this->assertStringNotContainsString('<?', $halaman);
    }

    /**
     * Peristiwa `pre_system` memanggil pemeriksaan ini.
     */
    public function testDipanggilSaatBoot(): void
    {
        $events = (string) file_get_contents(APPPATH . 'Config/Events.php');

        $this->assertMatchesRegularExpression("/Events::on\\('pre_system'.*PemeriksaanProduksi::jalankan\\(\\);/s", $events);
    }

    /**
     * Panduan produksi menyebut pemeriksaan ini.
     */
    public function testPanduanMenyebutPemeriksaan(): void
    {
        $panduan = (string) file_get_contents(ROOTPATH . 'dokumen/final/panduan-pemasangan-produksi.md');

        $this->assertStringContainsString('K236', $panduan);
        $this->assertStringContainsString('Web belum bisa dibuka', $panduan);
    }

    /**
     * @return array{App, Cookie}
     */
    private function pengaturan(bool $https, bool $kukiAman): array
    {
        $app                            = new App();
        $app->forceGlobalSecureRequests = $https;
        $cookie                         = new Cookie();
        $cookie->secure                 = $kukiAman;

        return [$app, $cookie];
    }
}
