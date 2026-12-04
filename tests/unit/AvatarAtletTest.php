<?php

use App\Libraries\AvatarAtlet;
use App\Libraries\GambarOpsional;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Avatar atlet per kelompok umur dan jenis kelamin (F12-09, K204):
 * aturan murni `AvatarAtlet` dan komponen `komponen('avatar')`, dengan
 * cadangan lingkaran berinisial selama gambar G12-01 belum ada.
 *
 * Gambar uji dibuat di folder sementara (`GambarOpsional::$folder`).
 *
 * @internal
 */
final class AvatarAtletTest extends CIUnitTestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder           = WRITEPATH . 'uji-avatar-' . bin2hex(random_bytes(4)) . '/';
        GambarOpsional::$folder = $this->folder;
        mkdir($this->folder . 'avatar', 0777, true);
    }

    protected function tearDown(): void
    {
        GambarOpsional::$folder = null;

        foreach (glob($this->folder . 'avatar/*') ?: [] as $berkas) {
            unlink($berkas);
        }

        rmdir($this->folder . 'avatar');
        rmdir($this->folder);

        parent::tearDown();
    }

    public function testAngkaKuJenisKelaminDanInisial(): void
    {
        $this->assertSame(10, AvatarAtlet::angkaKu('KU 10'));
        $this->assertSame(8, AvatarAtlet::angkaKu('KU 8'));
        $this->assertSame(15, AvatarAtlet::angkaKu(15));
        $this->assertNull(AvatarAtlet::angkaKu('Terbuka'));
        $this->assertNull(AvatarAtlet::angkaKu(null));

        $this->assertSame('putra', AvatarAtlet::jenisKelamin('L'));
        $this->assertSame('putra', AvatarAtlet::jenisKelamin('Laki-laki'));
        $this->assertSame('putri', AvatarAtlet::jenisKelamin('Putri'));
        $this->assertSame('putri', AvatarAtlet::jenisKelamin('Perempuan'));
        $this->assertNull(AvatarAtlet::jenisKelamin('X'));

        $this->assertSame('BS', AvatarAtlet::inisial('Budi Santoso'));
        $this->assertSame('NA', AvatarAtlet::inisial('ni kadek ayu'));
        $this->assertSame('MR', AvatarAtlet::inisial('M. Rizky'));
        $this->assertSame('D', AvatarAtlet::inisial('  Dewi  '));
        $this->assertSame('ÉS', AvatarAtlet::inisial('élodie siti'));
        $this->assertSame('', AvatarAtlet::inisial('123 .'));

        $this->assertSame('ku-10-putra', AvatarAtlet::kunci('KU 10', 'L'));
        $this->assertSame('ku-lain', AvatarAtlet::kunci('Terbuka', null));
        $this->assertSame('avatar/ku-18-putri.webp', AvatarAtlet::gambar('KU 18', 'P'));
        $this->assertNull(AvatarAtlet::gambar('KU 18', null));
        $this->assertSame(['kunci' => 'ku-12-putri', 'inisial' => 'SK'], AvatarAtlet::data('Siti Karangan', 'KU 12', 'P'));
    }

    public function testWarnaBerbedaTiapKelompokUmur(): void
    {
        $warna = array_map(AvatarAtlet::warna(...), ['KU 8', 'KU 10', 'KU 12', 'KU 15', 'KU 18']);

        $this->assertCount(5, array_unique($warna));
        $this->assertNotContains(AvatarAtlet::WARNA_LAIN, $warna);
        $this->assertSame(AvatarAtlet::WARNA_LAIN, AvatarAtlet::warna('KU 21'));
    }

    public function testCadanganLingkaranBerinisialTanpaGayaSebaris(): void
    {
        $html = komponen('avatar', ['nama' => 'Budi <Karangan>', 'ku' => 'KU 10', 'jenis_kelamin' => 'L', 'ukuran' => 'kecil']);

        $this->assertStringContainsString('data-avatar-kunci="ku-10-putra"', $html);
        $this->assertStringContainsString('data-avatar-jk="putra"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('<span data-avatar-inisial>BK</span>', $html);
        $this->assertStringContainsString(AvatarAtlet::WARNA[10], $html);
        $this->assertStringContainsString(AvatarAtlet::CINCIN['putra'], $html);
        $this->assertStringContainsString('size-8', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringNotContainsString('Karangan>', $html);

        // Berdiri sendiri: berlabel untuk pembaca layar.
        $berlabel = komponen('avatar', ['nama' => 'Siti', 'ku' => 'KU 12', 'jenis_kelamin' => 'P', 'alt' => 'Avatar Siti, KU 12 putri']);
        $this->assertStringContainsString('role="img" aria-label="Avatar Siti, KU 12 putri"', $berlabel);
        $this->assertStringNotContainsString('aria-hidden', $berlabel);

        // Tanpa nama dan KU: cadangan abu-abu berikon (templat JS Peserta).
        $kosong = komponen('avatar', []);
        $this->assertStringContainsString('data-avatar-kunci="ku-lain"', $kosong);
        $this->assertStringContainsString('#user', $kosong);
        $this->assertStringContainsString(AvatarAtlet::WARNA_LAIN, $kosong);
    }

    public function testGambarG1201DipakaiBilaBerkasnyaAda(): void
    {
        $gambar = imagecreatetruecolor(256, 256);
        imagewebp($gambar, $this->folder . 'avatar/ku-15-putri.webp', 10);

        $html = komponen('avatar', ['nama' => 'Dewi Karangan', 'ku' => 'KU 15', 'jenis_kelamin' => 'P']);
        $this->assertMatchesRegularExpression('#<img src="[^"]*aset/gambar/avatar/ku-15-putri\.webp\?v=[0-9a-f]{10}" alt=""#', html_entity_decode($html));
        $this->assertStringContainsString('data-avatar-gambar="ya"', $html);
        $this->assertStringNotContainsString('data-avatar-inisial', $html);

        // Jenis kelamin lain tanpa berkas tetap memakai inisial.
        $putra = komponen('avatar', ['nama' => 'Eko Karangan', 'ku' => 'KU 15', 'jenis_kelamin' => 'L']);
        $this->assertStringNotContainsString('<img', $putra);
        $this->assertStringContainsString('>EK</span>', $putra);
    }

    public function testPasanganTemplatMencakupSemuaKunciPeserta(): void
    {
        $pasangan = AvatarAtlet::pasanganTemplat(['KU 10', 'KU 9', 'Umum']);
        $kunci    = array_map(static fn (array $p): string => AvatarAtlet::kunci($p[0], $p[1]), $pasangan);

        // KU di palet, KU tambahan dari pilihan, lalu cadangan tanpa angka; tiap KU putra, putri, dan tanpa jenis kelamin.
        $this->assertSame([8, 'L'], $pasangan[0]);
        $this->assertSame([null, null], $pasangan[count($pasangan) - 1]);
        $this->assertCount(3 * 7, $pasangan);
        $this->assertSame(count($kunci), count(array_unique($kunci)));

        foreach (['KU 8', 'KU 9', 'KU 10', 'KU 18', 'Umum'] as $ku) {
            foreach (['L', 'P'] as $jk) {
                $this->assertContains(AvatarAtlet::kunci($ku, $jk), $kunci, $ku . ' ' . $jk);
            }
        }

        $this->assertContains('ku-lain', $kunci);
    }
}
