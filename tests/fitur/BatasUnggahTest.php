<?php

use App\Filters\BatasUnggahFilter;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PulihkanServer;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Kiriman yang melebihi `post_max_size` PHP (F3-04), dan kiriman yang
 * terpotong karena `max_input_vars`.
 *
 * PHP membuang seluruh isian dan berkas kiriman seperti itu, termasuk token
 * CSRF. Filter `batasunggah` (sebelum `csrf`) mengenalinya dari
 * `CONTENT_LENGTH` yang besar sementara isian dan berkasnya kosong, lalu
 * mengalihkan kembali ke halaman asal dengan pesan kilat `pesan_galat`.
 *
 * Di uji, kiriman kebesaran ditiru dengan `CONTENT_LENGTH` di atas batas dan
 * isian kosong, sama seperti yang diterima aplikasi dari PHP.
 *
 * @internal
 */
final class BatasUnggahTest extends UjiBasisData
{
    use KirimFormulir;
    use PulihkanServer;

    private const HALAMAN = 'admin/pengaturan/halaman-depan';

    protected function setUp(): void
    {
        parent::setUp();
        $this->simpanServer();
    }

    protected function tearDown(): void
    {
        $this->pulihkanServer();

        parent::tearDown();
    }

    // ---------- Aturan ----------

    public function testUkuranDariPhpIni(): void
    {
        $this->assertSame(12 * 1024 * 1024, BatasUnggahFilter::bitaDariIni('12M'));
        $this->assertSame(512 * 1024, BatasUnggahFilter::bitaDariIni('512K'));
        $this->assertSame(1024 ** 3, BatasUnggahFilter::bitaDariIni('1g'));
        $this->assertSame(8_388_608, BatasUnggahFilter::bitaDariIni('8388608'));
        $this->assertSame(0, BatasUnggahFilter::bitaDariIni('0'));
        $this->assertSame(0, BatasUnggahFilter::bitaDariIni(''));
        $this->assertSame(0, BatasUnggahFilter::bitaDariIni('banyak'));
    }

    public function testPesanMenyebutBatasDanCaraMemperbaiki(): void
    {
        $pesan = BatasUnggahFilter::pesan(12 * 1024 * 1024);

        $this->assertStringContainsString('batas 12 MB', $pesan);
        $this->assertStringContainsString('Perkecil dulu ukuran berkasnya', $pesan);
        $this->assertStringContainsString('lalu kirim lagi', $pesan);

        $this->assertStringContainsString('batas 512 KB', BatasUnggahFilter::pesan(512 * 1024));
    }

    public function testAlamatSendiri(): void
    {
        $dasar = rtrim(base_url(), '/');

        $this->assertTrue(BatasUnggahFilter::alamatSendiri($dasar . '/admin/pengaturan/halaman-depan'));
        $this->assertTrue(BatasUnggahFilter::alamatSendiri($dasar . '/admin/pengaturan/jadwal/3/ubah?tab=1'));
        $this->assertTrue(BatasUnggahFilter::alamatSendiri($dasar . '/'));
        $this->assertTrue(BatasUnggahFilter::alamatSendiri($dasar));

        foreach ([
            null,
            '',
            'https://jahat.example/admin',
            '//jahat.example/admin',
            '/admin/dasbor',
            $dasar . '.jahat.example/admin',
            $dasar . '@jahat.example/admin',
            $dasar . '/admin/../../keluar',
            $dasar . "/admin\r\nLocation: https://jahat.example/",
            $dasar . '/admin\\jahat',
            'javascript:alert(1)',
            $dasar . '/' . str_repeat('a', 2001),
        ] as $alamat) {
            $this->assertFalse(BatasUnggahFilter::alamatSendiri($alamat), 'Seharusnya ditolak: ' . var_export($alamat, true));
        }
    }

    // ---------- Kiriman kebesaran ----------

    public function testKirimanKebesaranKembaliKeHalamanAsalDenganPesan(): void
    {
        setting('HalamanDepan.judul', 'Judul lama');

        $asal  = site_url(self::HALAMAN);
        $hasil = $this->kirimKebesaran(self::HALAMAN, ['Referer' => $asal]);

        $hasil->assertRedirectTo($asal);
        $this->assertPesanBatas($hasil);
        $this->assertSame('Judul lama', setting('HalamanDepan.judul'), 'Pengaturan tidak boleh berubah.');
    }

    public function testKirimanFetchKebesaranMendapatJawabanJson(): void
    {
        // Halaman ubah pendaftaran mengirim badan JSON lewat `fetch` (F15-07).
        $hasil = $this->kirimKebesaran('admin/pendaftaran/1', ['Content-Type' => 'application/json', 'Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);

        $hasil->assertStatus(413);
        $this->assertFalse($hasil->isRedirect());
        $this->assertSame(
            ['status' => 'kebesaran', 'pesan' => BatasUnggahFilter::pesan($this->batas())],
            json_decode((string) $hasil->getJSON(), true),
        );
    }

    public function testPesanTampilDiHalamanPengaturan(): void
    {
        $this->kirimKebesaran(self::HALAMAN, ['Referer' => site_url(self::HALAMAN)]);

        // Sesi dari kiriman tadi (berisi pesan kilat) dibawa ke halaman berikutnya.
        $hasil = $this->bukaSebagaiAdmin(self::HALAMAN, $_SESSION);
        $hasil->assertOK();

        $xpath = $this->xpathDari($hasil);
        $kotak = $xpath->query('//main//dialog[@data-jendela-pesan][@data-jenis="galat"]')->item(0);
        $this->assertNotNull($kotak, 'Pesan galat tidak tampil di halaman pengaturan.');
        $this->assertStringContainsString('lebih dari batas ' . $this->batasTeks(), $kotak->textContent);
    }

    public function testHalamanDaftarDataKembaliKeFormulirUbah(): void
    {
        // `POST admin/pengaturan/unduhan/5` tidak punya `GET`, jadi kembali ke
        // halaman asal yang dibuka peramban.
        $asal  = site_url('admin/pengaturan/unduhan/5/ubah');
        $hasil = $this->kirimKebesaran('admin/pengaturan/unduhan/5', ['Referer' => $asal]);

        $hasil->assertRedirectTo($asal);
        $this->assertPesanBatas($hasil);
    }

    public function testHalamanTerakhirDiSesiDidahulukan(): void
    {
        $asal  = site_url('admin/pengaturan/unduhan/tambah');
        $hasil = $this->kirimKebesaran('admin/pengaturan/unduhan', ['Referer' => site_url('admin/pengaturan')], ['_ci_previous_url' => $asal]);

        $hasil->assertRedirectTo($asal);
    }

    public function testAlamatAsalDariSitusLainTidakDipakai(): void
    {
        foreach ([
            'https://jahat.example/tiruan',
            rtrim(base_url(), '/') . '.jahat.example/admin',
            '//jahat.example/',
        ] as $referer) {
            $hasil = $this->kirimKebesaran(self::HALAMAN, ['Referer' => $referer], ['_ci_previous_url' => 'https://jahat.example/lain']);

            $hasil->assertRedirectTo(site_url('admin/dasbor'));
            $this->assertPesanBatas($hasil);
        }
    }

    public function testTanpaAlamatAsalKeDasbor(): void
    {
        $hasil = $this->kirimKebesaran(self::HALAMAN);

        $hasil->assertRedirectTo(site_url('admin/dasbor'));
        $this->assertPesanBatas($hasil);
    }

    public function testAlamatCadanganHalamanPublikKeHalamanDepan(): void
    {
        foreach (['pendaftaran' => '/', 'admin/pengaturan/acara' => 'admin/dasbor', 'admin' => 'admin/dasbor', 'administrasi' => '/'] as $jalur => $cadangan) {
            $permintaan = $this->permintaan($jalur);

            $this->assertSame(site_url($cadangan), BatasUnggahFilter::alamatKembali($permintaan), "Cadangan untuk {$jalur}.");
        }
    }

    // ---------- Kiriman terpotong karena max_input_vars ----------

    public function testJumlahIsianYangMencapaiBatasDianggapTerpotong(): void
    {
        $permintaan = $this->permintaan('admin/pendaftaran/5');

        // Setiap nilai dihitung, termasuk anggota larik dan isian bersarang.
        $permintaan->setGlobal('post', ['a' => '1', 'b' => ['1', '2'], 'c' => [['x' => '1'], ['x' => '2']]]);
        $this->assertFalse(BatasUnggahFilter::terpotong($permintaan, 6));
        $this->assertTrue(BatasUnggahFilter::terpotong($permintaan, 5));
        $this->assertTrue(BatasUnggahFilter::terpotong($permintaan, 4));
        $this->assertFalse(BatasUnggahFilter::terpotong($permintaan, 0), 'Batas 0 berarti tanpa batas.');

        $permintaan->setGlobal('post', []);
        $this->assertFalse(BatasUnggahFilter::terpotong($permintaan, 1));
    }

    public function testPesanTerpotongMenyebutBatasDanTidakAdaYangBerubah(): void
    {
        $pesan = BatasUnggahFilter::pesanTerpotong(10000);

        $this->assertStringContainsString('batas server 10.000 isian', $pesan);
        $this->assertStringContainsString('Tidak ada data yang berubah.', $pesan);
        $this->assertStringContainsString('max_input_vars', $pesan);
    }

    public function testKirimanTerpotongDitolakTanpaMenyimpan(): void
    {
        $asal  = site_url('admin/pengaturan/acara');
        $hasil = $this->withHeaders(['Referer' => $asal])
            ->kirimSebagaiAdmin('admin/pengaturan/acara', ['nama' => 'Lomba Lari Karangan'] + $this->isianSampaiBatas());

        $hasil->assertRedirectTo($asal);
        $this->assertSame(BatasUnggahFilter::pesanTerpotong($this->batasIsian()), $_SESSION['pesan_galat'] ?? null);
        $this->assertSame('', setting('Acara.nama'), 'Pengaturan tidak boleh berubah.');
    }

    public function testKirimanFetchTerpotongMendapatJawabanJson(): void
    {
        $hasil = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->kirimSebagaiAdmin('admin/pengaturan/acara', ['nama' => 'Lomba Lari Karangan'] + $this->isianSampaiBatas());

        $hasil->assertStatus(413);
        $this->assertSame(
            ['status' => 'terpotong', 'pesan' => BatasUnggahFilter::pesanTerpotong($this->batasIsian())],
            json_decode((string) $hasil->getJSON(), true),
        );
        $this->assertSame('', setting('Acara.nama'));
    }

    // ---------- Kiriman lain tidak berubah ----------

    public function testKirimanBiasaTetapTersimpan(): void
    {
        $this->aturPanjang('2048');

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/acara', [
            'nama'            => 'Lomba Lari Karangan',
            'seri'            => '3',
            'tahun'           => '2027',
            'tempat'          => 'Stadion Karangan',
            'tanggal_mulai'   => '2027-01-30',
            'tanggal_selesai' => '2027-02-01',
        ]);

        $this->assertBerhasilDialihkan($hasil, 'admin/pengaturan/acara', 'Data acara disimpan');
        $this->assertSame('Lomba Lari Karangan', setting('Acara.nama'));
    }

    public function testCsrfTetapMemeriksaKirimanKecilTanpaToken(): void
    {
        $this->aturPanjang('0');

        $this->assertTokenCsrfWajib(self::HALAMAN, []);
        $this->assertTokenCsrfWajib('admin/pengaturan/acara', ['nama' => 'Lomba Lari Karangan']);
        $this->assertSame('', setting('Acara.nama'));
    }

    public function testKirimanBesarYangMasihBerisiTetapDiperiksaCsrf(): void
    {
        // Ukuran besar tetapi isiannya ada: bukan kiriman yang dibuang PHP,
        // jadi filter tidak ikut campur dan CSRF tetap menolak token salah.
        $this->aturPanjang((string) ($this->batas() + 1));

        $this->assertTokenCsrfWajib('admin/pengaturan/acara', ['nama' => 'Lomba Lari Karangan']);
        $this->assertSame('', setting('Acara.nama'));
    }

    public function testBatasNolBerartiTanpaBatas(): void
    {
        $permintaan = $this->permintaan('admin/pengaturan/halaman-depan');
        $permintaan->setGlobal('post', []);
        $permintaan->setGlobal('server', ['CONTENT_LENGTH' => '999999999999']);

        $this->assertFalse(BatasUnggahFilter::kebesaran($permintaan, 0));
        $this->assertTrue(BatasUnggahFilter::kebesaran($permintaan, 1024));

        $permintaan->setGlobal('server', ['CONTENT_LENGTH' => '1024']);
        $this->assertFalse(BatasUnggahFilter::kebesaran($permintaan, 1024));

        $permintaan->setGlobal('server', ['CONTENT_LENGTH' => 'banyak']);
        $this->assertFalse(BatasUnggahFilter::kebesaran($permintaan, 1024));

        $permintaan->setGlobal('server', []);
        $this->assertFalse(BatasUnggahFilter::kebesaran($permintaan, 1024));

        // Isian masih ada: bukan kiriman yang dibuang PHP.
        $permintaan->setGlobal('server', ['CONTENT_LENGTH' => '999999999999']);
        $permintaan->setGlobal('post', ['judul' => 'Isi']);
        $this->assertFalse(BatasUnggahFilter::kebesaran($permintaan, 1024));
    }

    public function testFilterBerjalanSebelumCsrf(): void
    {
        $sebelum = config('Filters')->globals['before'];

        $this->assertContains('batasunggah', $sebelum);
        $this->assertContains('csrf', $sebelum);
        $this->assertLessThan(array_search('csrf', $sebelum, true), array_search('batasunggah', $sebelum, true));
    }

    // ---------- Bantuan ----------

    /**
     * Kirim `POST` seperti yang diterima aplikasi setelah PHP membuang
     * kiriman kebesaran: `CONTENT_LENGTH` di atas batas, isian kosong,
     * tanpa token CSRF.
     *
     * @param array<string, string> $kepala
     * @param array<string, mixed>  $sesi
     */
    private function kirimKebesaran(string $alamat, array $kepala = [], array $sesi = []): TestResponse
    {
        $this->aturPanjang((string) ($this->batas() + 1));
        Services::resetSingle('security');

        try {
            return $this->withSession($sesi + UjiHalaman::SESI_ADMIN)->withHeaders($kepala)->post($alamat);
        } catch (SecurityException $e) {
            $this->fail('Kiriman kebesaran seharusnya dialihkan dengan pesan, bukan ditolak CSRF: ' . $e->getMessage());
        }
    }

    private function permintaan(string $jalur): IncomingRequest
    {
        $config = config('App');

        return new IncomingRequest($config, new SiteURI($config, $jalur), null, new UserAgent());
    }

    /**
     * Panjang isi kiriman seperti yang dilaporkan peramban (`CONTENT_LENGTH`).
     */
    private function aturPanjang(string $panjang): void
    {
        service('superglobals')->setServer('CONTENT_LENGTH', $panjang);
    }

    private function assertPesanBatas(TestResponse $hasil): void
    {
        $pesan = $_SESSION['pesan_galat'] ?? null;

        $this->assertIsString($pesan, 'Pesan kilat pesan_galat tidak ada.');
        $this->assertSame(BatasUnggahFilter::pesan($this->batas()), $pesan);
        $this->assertStringContainsString('lebih dari batas ' . $this->batasTeks(), $pesan);
    }

    private function batas(): int
    {
        $batas = BatasUnggahFilter::bitaDariIni((string) ini_get('post_max_size'));

        if ($batas <= 0) {
            $this->markTestSkipped('post_max_size tidak dibatasi di PHP ini.');
        }

        return $batas;
    }

    private function batasIsian(): int
    {
        $batas = (int) ini_get('max_input_vars');

        if ($batas <= 0) {
            $this->markTestSkipped('max_input_vars tidak dibatasi di PHP ini.');
        }

        return $batas;
    }

    /**
     * Isian tambahan sehingga kiriman (dengan token CSRF dan satu isian lain)
     * berisi tepat `max_input_vars` nilai, seperti kiriman yang dipotong PHP.
     *
     * @return array<string, list<string>>
     */
    private function isianSampaiBatas(): array
    {
        return ['isian_tambahan' => array_fill(0, $this->batasIsian() - 2, 'x')];
    }

    private function batasTeks(): string
    {
        return App\Libraries\Unggahan::ukuranTeks($this->batas());
    }
}
