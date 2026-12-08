<?php

use App\Controllers\BagikanController;
use App\Libraries\Bagikan;
use App\Libraries\MenuPublik;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Tombol Bagikan halaman publik (F13-10, K230): panel di tata letak publik
 * (tautan aplikasi, salin tautan, kode QR), alamat yang dibagikan tanpa kueri
 * atau kode, dan titik akhir `bagikan/qr` yang hanya menerima jalur publik
 * situs ini.
 *
 * @internal
 */
final class BagikanTest extends UjiBasisData
{
    use KirimFormulir;

    protected function setUp(): void
    {
        parent::setUp();

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    public function testJalurHalamanDanJalurSah(): void
    {
        $this->assertSame('', Bagikan::jalurHalaman(''));
        $this->assertSame('jadwal', Bagikan::jalurHalaman('jadwal'));
        $this->assertSame('hasil/12', Bagikan::jalurHalaman('/hasil/12/'));
        // Halaman pribadi tidak pernah dibagikan apa adanya.
        $this->assertSame('cek-pendaftaran', Bagikan::jalurHalaman('bukti/0123456789abcdef01234567/MAC2A0000126'));
        $this->assertSame('', Bagikan::jalurHalaman('admin/dasbor'));
        $this->assertSame('', Bagikan::jalurHalaman('jadwal/../admin'));

        $this->assertSame('', Bagikan::jalurSah('/'));
        $this->assertSame('jadwal', Bagikan::jalurSah('/jadwal'));
        $this->assertSame('hasil/klasemen', Bagikan::jalurSah('hasil/klasemen'));

        foreach ([null, ['/jadwal'], 'https://contoh.test/', '//contoh.test/jadwal', 'javascript:alert(1)', '/jadwal?kode=1', '/jadwal#atas', '/../admin', '/jadwal/./x', '/a\\b', '/jadwal dua', '/admin/dasbor', '/Admin', '/bukti/abc/MAC2A0000126', '/notifikasi/token', '/bagikan/qr', '/' . str_repeat('a', Bagikan::PANJANG_MAKS)] as $alamat) {
            $this->assertNull(Bagikan::jalurSah($alamat), var_export($alamat, true));
        }

        $this->assertSame(site_url('bagikan/qr') . '?alamat=%2Fjadwal', Bagikan::alamatQr('jadwal'));
        $this->assertSame('kode-qr-beranda.png', Bagikan::namaBerkasQr(''));
        $this->assertSame('kode-qr-hasil-klasemen.png', Bagikan::namaBerkasQr('hasil/klasemen'));
    }

    public function testKodeQrHalamanPublik(): void
    {
        $hasil = $this->get('bagikan/qr?alamat=%2Fjadwal');
        $hasil->assertOK();

        $jawaban = $hasil->response();
        $this->assertSame('image/png', $jawaban->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('public', $jawaban->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('kode-qr-jadwal.png', $jawaban->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith("\x89PNG", (string) $jawaban->getBody());
        $this->assertNotFalse(@imagecreatefromstring((string) $jawaban->getBody()));
    }

    public function testKodeQrMenolakAlamatLuarDanPribadi(): void
    {
        foreach (['https://contoh.test/', '//contoh.test', 'javascript:alert(1)', '/admin/dasbor', '/bukti/abc/MAC2A0000126', '/../admin', '/jadwal?kode=1'] as $alamat) {
            $hasil = $this->get('bagikan/qr?alamat=' . rawurlencode($alamat));
            $hasil->assertStatus(400);
            $this->assertStringNotContainsString('PNG', (string) $hasil->response()->getBody(), $alamat);
        }

        $this->get('bagikan/qr')->assertStatus(400);
    }

    public function testKodeQrDibatasiPerAlamatIp(): void
    {
        // Waktu pembatas tetap supaya jatah tidak terisi ulang selama uji berjalan.
        service('throttler')->setTestTime(time());

        for ($i = 0; $i < BagikanController::BATAS_PERMINTAAN; $i++) {
            $this->get('bagikan/qr?alamat=%2F')->assertOK();
        }

        $this->get('bagikan/qr?alamat=%2F')->assertStatus(429);
    }

    public function testPanelBagikanDiHalamanPublik(): void
    {
        $hasil = $this->get('bantuan');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $panel = $xpath->query('//div[@id="jendela-bagikan"][@role="dialog"][@aria-modal="true"][@data-jendela-bagikan]')->item(0);
        $this->assertNotNull($panel);
        $this->assertSame(site_url('bantuan'), $panel->getAttribute('data-alamat'));
        $this->assertStringContainsString('Bantuan', $panel->getAttribute('data-judul'));

        // Tautan aplikasi lain, dibuka di tab baru, berisi alamat halaman.
        $tautan = [];
        foreach ($xpath->query('.//a[@data-bagikan-ke]', $panel) as $a) {
            $tautan[$a->getAttribute('data-bagikan-ke')] = $a->getAttribute('href');
            $this->assertSame('_blank', $a->getAttribute('target'));
            $this->assertStringContainsString(rawurlencode(site_url('bantuan')), $a->getAttribute('href'));
        }
        $this->assertSame(['wa', 'facebook', 'x', 'telegram'], array_keys($tautan));
        $this->assertStringStartsWith('https://wa.me/?text=', $tautan['wa']);

        // Bagikan lewat aplikasi tersembunyi sampai skrip memastikan `navigator.share` ada.
        $this->assertSame(1, $xpath->query('.//button[@data-bagikan-aplikasi][@hidden]', $panel)->length);
        $this->assertSame(1, $xpath->query('.//button[@data-salin-tautan]', $panel)->length);
        $this->assertSame(site_url('bantuan'), $xpath->query('.//input[@data-bagikan-alamat][@readonly]', $panel)->item(0)?->getAttribute('value'));
        $this->assertSame(1, $xpath->query('.//*[@data-bagikan-pesan][@role="status"]', $panel)->length);

        // Kode QR dan unduhannya.
        $this->assertSame(Bagikan::alamatQr('bantuan'), $xpath->query('.//img[@data-bagikan-gambar-qr]', $panel)->item(0)?->getAttribute('src'));
        $unduh = $xpath->query('.//a[@data-unduh-qr]', $panel)->item(0);
        $this->assertSame(Bagikan::alamatQr('bantuan'), $unduh?->getAttribute('href'));
        $this->assertSame('kode-qr-bantuan.png', $unduh?->getAttribute('download'));
        $this->assertStringContainsString('Kode QR halaman ini', $panel->textContent);
        $this->assertStringContainsString('Instagram', $xpath->query('.//*[@data-catatan-instagram]', $panel)->item(0)?->textContent ?? '');

        // Tombol pembuka di menu Lainnya (layar lebar, K310) dan menu bawah (ponsel), skripnya dimuat.
        $this->assertSame(1, $xpath->query('//header//*[@data-menu-lainnya]//button[@data-buka-bagikan]')->length);
        $this->assertSame(1, $xpath->query('//nav[@data-menu-bawah-publik]//button[@data-buka-bagikan]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/bagikan.js")]')->length);
        // Bantuan di menu utama kepala (K310) dan laci (K230).
        $this->assertSame(1, $xpath->query('//header//nav[@aria-label="Menu utama"]//a[@href="' . site_url('bantuan') . '"]')->length);
        $this->assertSame(1, $xpath->query('//ul[@data-laci-tambahan]//a[@href="' . site_url('bantuan') . '"]')->length);
    }

    public function testHasilCekPendaftaranDibagikanTanpaKode(): void
    {
        $hasil = $this->get('cek-pendaftaran?kode=20300001');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $panel = $xpath->query('//div[@data-jendela-bagikan]')->item(0);
        $this->assertNotNull($panel);
        $this->assertSame(site_url('cek-pendaftaran'), $panel->getAttribute('data-alamat'));
        $this->assertSame(Bagikan::alamatQr('cek-pendaftaran'), $xpath->query('.//img[@data-bagikan-gambar-qr]', $panel)->item(0)?->getAttribute('src'));

        $html = $panel->ownerDocument->saveHTML($panel);
        $this->assertStringNotContainsString('20300001', (string) $html);
        $this->assertStringNotContainsString('kode%3D', (string) $html);
    }

    public function testMenuBawahBagikanPalingKanan(): void
    {
        $bawah = MenuPublik::bawah();

        $this->assertSame('Bagikan', $bawah[4]['label']);
        $this->assertTrue($bawah[4]['bagikan']);
        $this->assertSame(['Beranda', 'Cek'], array_column(array_slice($bawah, 0, 2), 'label'));
        $this->assertNotContains('Bantuan', array_column($bawah, 'label'));
    }
}
