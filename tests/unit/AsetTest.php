<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Fungsi `aset()` dan `sidik_berkas()` di `app/Helpers/aplikasi_helper.php`.
 *
 * Uji membuat berkas sementara di `public/aset/` dan menghapusnya lagi.
 *
 * @internal
 */
final class AsetTest extends CIUnitTestCase
{
    private const FOLDER_UJI = 'uji-sementara-aset';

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

        foreach ([FCPATH . 'aset/vendor/' . self::FOLDER_UJI, FCPATH . 'aset/' . self::FOLDER_UJI] as $folder) {
            if (is_dir($folder)) {
                rmdir($folder);
            }
        }

        parent::tearDown();
    }

    /**
     * Alamat tanpa penanda versi `?v=…` (K86, K253).
     */
    private static function tanpaVersi(string $alamat): string
    {
        return (string) preg_replace('/\?v=[0-9a-f]{10}$/', '', $alamat);
    }

    /**
     * Penanda versi sebuah alamat `aset()`, atau `null` bila tanpa penanda.
     */
    private static function versi(string $alamat): ?string
    {
        return preg_match('/\?v=([0-9a-f]{10})$/', $alamat, $m) === 1 ? $m[1] : null;
    }

    public function testPenandaVersiDariSidikIsiBerkas(): void
    {
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.css', 'body{color:red}');
        $algo = in_array('xxh128', hash_algos(), true) ? 'xxh128' : 'md5';

        $this->assertSame(
            base_url('aset/' . self::FOLDER_UJI . '/contoh.css') . '?v=' . substr(hash($algo, 'body{color:red}'), 0, 10),
            aset(self::FOLDER_UJI . '/contoh.css'),
        );
        // Berkas yang tidak ada tanpa penanda.
        $this->assertSame(base_url('aset/' . self::FOLDER_UJI . '/tidak-ada.css'), aset(self::FOLDER_UJI . '/tidak-ada.css'));
        $this->assertNull(sidik_berkas(FCPATH . 'aset/' . self::FOLDER_UJI . '/tidak-ada.css'));
    }

    public function testIsiSamaVersiSamaWalauWaktuUbahBerbeda(): void
    {
        $this->buatBerkas(self::FOLDER_UJI . '/satu.js', 'console.log(1);');
        $this->buatBerkas(self::FOLDER_UJI . '/dua.js', 'console.log(1);');
        touch(FCPATH . 'aset/' . self::FOLDER_UJI . '/satu.js', 1_700_000_000);
        touch(FCPATH . 'aset/' . self::FOLDER_UJI . '/dua.js', 1_800_000_000);
        clearstatcache();

        $satu = self::versi(aset(self::FOLDER_UJI . '/satu.js'));
        $this->assertNotNull($satu);
        $this->assertSame($satu, self::versi(aset(self::FOLDER_UJI . '/dua.js')));

        // Berkas yang sama disentuh lagi (misalnya dibuat ulang saat deploy): versi tetap.
        touch(FCPATH . 'aset/' . self::FOLDER_UJI . '/satu.js', 1_900_000_000);
        clearstatcache();
        $this->assertSame($satu, self::versi(aset(self::FOLDER_UJI . '/satu.js')));
    }

    public function testIsiBerubahVersiBerubah(): void
    {
        $jalur = self::FOLDER_UJI . '/contoh.css';
        $this->buatBerkas($jalur, 'a{color:red}');
        touch(FCPATH . 'aset/' . $jalur, 1_700_000_000);
        clearstatcache();
        $lama = self::versi(aset($jalur));

        file_put_contents(FCPATH . 'aset/' . $jalur, 'a{color:blue}');
        touch(FCPATH . 'aset/' . $jalur, 1_700_000_100);
        clearstatcache();
        $baru = self::versi(aset($jalur));

        $this->assertNotNull($lama);
        $this->assertNotNull($baru);
        $this->assertNotSame($lama, $baru);
    }

    public function testSidikDiambilDariTembolok(): void
    {
        $jalur = self::FOLDER_UJI . '/contoh.css';
        $this->buatBerkas($jalur, 'a{}');
        $berkas = FCPATH . 'aset/' . $jalur;
        clearstatcache();

        // Kunci jalur + waktu ubah + ukuran: isi tembolok dipakai tanpa membaca berkas lagi.
        $kunci = 'sidik_berkas_' . md5($berkas . '|' . filemtime($berkas) . '|' . filesize($berkas));
        cache()->save($kunci, 'abcdef0123', 60);

        try {
            $this->assertSame('abcdef0123', self::versi(aset($jalur)));
        } finally {
            cache()->delete($kunci);
        }
    }

    public function testVersiBerkasMinDariIsiBerkasMin(): void
    {
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.js', 'var a = 1;');
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.min.js', 'var a=1;');
        config('Aplikasi')->minify = true;

        $this->assertSame(sidik_berkas(FCPATH . 'aset/' . self::FOLDER_UJI . '/contoh.min.js'), self::versi(aset(self::FOLDER_UJI . '/contoh.js')));
        $this->assertNotSame(sidik_berkas(FCPATH . 'aset/' . self::FOLDER_UJI . '/contoh.js'), self::versi(aset(self::FOLDER_UJI . '/contoh.js')));
    }

    public function testVendorTanpaVersi(): void
    {
        $jalur = 'vendor/' . self::FOLDER_UJI . '/pustaka.js';
        $this->buatBerkas($jalur, 'var pustaka;');

        foreach ([false, true] as $minify) {
            config('Aplikasi')->minify = $minify;
            $this->assertSame(base_url('aset/' . $jalur), aset($jalur));
        }
    }

    public function testAlamatBiasa(): void
    {
        $this->assertSame(base_url('aset/css/tema.css'), self::tanpaVersi(aset('css/tema.css')));
        $this->assertSame(base_url('aset/css/tema.css'), self::tanpaVersi(aset('/css/tema.css')));
        $this->assertStringEndsWith('/aset/css/tema.css', self::tanpaVersi(aset('css/tema.css')));
    }

    public function testMinifyMatiTetapBerkasAsli(): void
    {
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.css');
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.min.css');
        config('Aplikasi')->minify = false;

        $this->assertSame(base_url('aset/' . self::FOLDER_UJI . '/contoh.css'), self::tanpaVersi(aset(self::FOLDER_UJI . '/contoh.css')));
    }

    public function testMinifyAktifMemilihBerkasMin(): void
    {
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.css');
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.min.css');
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.js');
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.min.js');
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.svg');
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.min.svg');
        config('Aplikasi')->minify = true;

        $this->assertSame(base_url('aset/' . self::FOLDER_UJI . '/contoh.min.css'), self::tanpaVersi(aset(self::FOLDER_UJI . '/contoh.css')));
        $this->assertSame(base_url('aset/' . self::FOLDER_UJI . '/contoh.min.js'), self::tanpaVersi(aset(self::FOLDER_UJI . '/contoh.js')));
        $this->assertSame(base_url('aset/' . self::FOLDER_UJI . '/contoh.min.svg'), self::tanpaVersi(aset(self::FOLDER_UJI . '/contoh.svg')));
    }

    public function testMinifyAktifTanpaBerkasMinTidakBerubah(): void
    {
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.css');
        config('Aplikasi')->minify = true;

        $this->assertSame(base_url('aset/' . self::FOLDER_UJI . '/contoh.css'), self::tanpaVersi(aset(self::FOLDER_UJI . '/contoh.css')));
    }

    public function testJalurMinTidakDiubah(): void
    {
        $this->buatBerkas(self::FOLDER_UJI . '/contoh.min.css');
        config('Aplikasi')->minify = true;

        $this->assertSame(base_url('aset/' . self::FOLDER_UJI . '/contoh.min.css'), self::tanpaVersi(aset(self::FOLDER_UJI . '/contoh.min.css')));
    }

    public function testJalurVendorTidakDiubah(): void
    {
        $jalur = 'vendor/' . self::FOLDER_UJI . '/contoh.css';
        $this->buatBerkas($jalur);
        $this->buatBerkas('vendor/' . self::FOLDER_UJI . '/contoh.min.css');
        config('Aplikasi')->minify = true;

        $this->assertSame(base_url('aset/' . $jalur), aset($jalur));
        $this->assertSame(
            base_url('aset/vendor/bootstrap/css/bootstrap.min.css'),
            aset('vendor/bootstrap/css/bootstrap.min.css'),
        );
    }

    public function testMinifyDibacaDariEnv(): void
    {
        $_ENV['aplikasi.minify'] = 'true';

        try {
            $this->assertTrue((new Config\Aplikasi())->minify);
        } finally {
            unset($_ENV['aplikasi.minify']);
        }

        $_ENV['aplikasi.minify'] = 'false';

        try {
            $this->assertFalse((new Config\Aplikasi())->minify);
        } finally {
            unset($_ENV['aplikasi.minify']);
        }
    }

    private function buatBerkas(string $jalur, string $isi = '/* berkas uji */'): void
    {
        $berkas = FCPATH . 'aset/' . $jalur;

        if (! is_dir(dirname($berkas))) {
            mkdir(dirname($berkas), 0777, true);
        }

        file_put_contents($berkas, $isi);
        $this->berkasSementara[] = $berkas;
    }
}
