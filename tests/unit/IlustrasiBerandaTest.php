<?php

use App\Libraries\IlustrasiBeranda;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\GambarCodexKosong;

/**
 * Ilustrasi Codex halaman depan (F9-03): hanya tampil bila berkasnya ada (K41),
 * dan nama nomor lomba dipetakan ke gambar G9-05. Gambar putra/putri G14-01
 * dipakai bila ada, selain itu gambar lama (K243, F14-08).
 *
 * @internal
 */
final class IlustrasiBerandaTest extends CIUnitTestCase
{
    use GambarCodexKosong;

    public function testBerkasYangBelumAdaTidakTampil(): void
    {
        $this->assertNull(IlustrasiBeranda::alamat('gambar/beranda/tidak-ada-' . bin2hex(random_bytes(4)) . '.webp'));

        $this->taruhGambarUji('nomor-uji/contoh.webp');
        $alamat = IlustrasiBeranda::alamat('/gambar/nomor-uji/contoh.webp');

        $this->assertNotNull($alamat);
        $this->assertStringContainsString('aset/gambar/nomor-uji/contoh.webp', $alamat);
    }

    public function testNamaNomorKeGambar(): void
    {
        $peta = new ReflectionClassConstant(IlustrasiBeranda::class, 'NOMOR');
        $this->assertContains('lompat-jauh', $peta->getValue());

        // Tanpa berkas G9-05, tidak ada gambar walaupun namanya cocok.
        $contoh = ['Lari 60 m' => 'lari-pendek', 'Lari 800 m' => 'lari-menengah', 'Lompat Jauh' => 'lompat-jauh', 'Estafet 4 × 50 m' => 'estafet', 'Kanga\'s Escape' => 'kangas-escape'];

        foreach (array_keys($contoh) as $nama) {
            $this->assertNull(IlustrasiBeranda::nomor($nama), $nama);
        }

        foreach ($contoh as $nama => $berkas) {
            $this->taruhGambarUji('nomor/' . $berkas . '.webp');
            $this->assertMatchesRegularExpression('#aset/gambar/nomor/' . $berkas . '\.webp\?v=[0-9a-f]{10}$#', (string) IlustrasiBeranda::nomor($nama), $nama);
        }

        $this->assertNull(IlustrasiBeranda::nomor('Nomor Karangan'));
    }

    public function testGambarPutraPutriDenganCadangan(): void
    {
        $berkas = static fn (?string $alamat): ?string => $alamat === null ? null : basename((string) parse_url($alamat, PHP_URL_PATH));

        // Belum ada berkas sama sekali.
        $this->assertNull(IlustrasiBeranda::nomor('Lompat Jauh', 'putra'));

        // Hanya gambar lama: semua jenis kelamin memakainya.
        $this->taruhGambarUji('nomor/lompat-jauh.webp');

        foreach (['putra', 'Putri', 'mix', 'Mixed', 'L', 'P', '', null] as $jk) {
            $this->assertSame('lompat-jauh.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', $jk)), var_export($jk, true));
        }

        // Gambar putra tiba lebih dulu: putri, campuran, dan tanpa jenis kelamin tetap gambar lama.
        $this->taruhGambarUji('nomor/lompat-jauh-putra.webp');
        $this->assertSame('lompat-jauh-putra.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', 'putra')));
        $this->assertSame('lompat-jauh-putra.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh Putra', 'Putra')));
        $this->assertSame('lompat-jauh-putra.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', 'L')));
        $this->assertSame('lompat-jauh.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', 'putri')));
        $this->assertSame('lompat-jauh.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', 'mix')));
        $this->assertSame('lompat-jauh.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh')));

        $this->taruhGambarUji('nomor/lompat-jauh-putri.webp');
        $this->assertSame('lompat-jauh-putri.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', 'Putri')));
        $this->assertSame('lompat-jauh-putri.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', 'P')));
        $this->assertSame('lompat-jauh.webp', $berkas(IlustrasiBeranda::nomor('Lompat Jauh', 'Mixed')));

        // Hanya gambar putra/putri tanpa gambar lama: campuran tidak bergambar.
        $this->taruhGambarUji('nomor/lari-pendek-putri.webp');
        $this->assertSame('lari-pendek-putri.webp', $berkas(IlustrasiBeranda::nomor('Lari 60 m', 'putri')));
        $this->assertNull(IlustrasiBeranda::nomor('Lari 60 m', 'putra'));
        $this->assertNull(IlustrasiBeranda::nomor('Lari 60 m'));

        // Nama nomor tetap dipetakan seperti sebelumnya.
        $this->taruhGambarUji('nomor/lari-menengah-putra.webp');
        $this->assertSame('lari-menengah-putra.webp', $berkas(IlustrasiBeranda::nomor('Lari 800 m', 'putra')));
        $this->assertNull(IlustrasiBeranda::nomor('Nomor Karangan', 'putra'));
    }

    public function testKodeJenisKelamin(): void
    {
        $this->assertSame('putra', IlustrasiBeranda::jenisKelamin('Putra'));
        $this->assertSame('putra', IlustrasiBeranda::jenisKelamin('L'));
        $this->assertSame('putri', IlustrasiBeranda::jenisKelamin(' putri '));
        $this->assertSame('putri', IlustrasiBeranda::jenisKelamin('P'));
        $this->assertNull(IlustrasiBeranda::jenisKelamin('mix'));
        $this->assertNull(IlustrasiBeranda::jenisKelamin('Mixed'));
        $this->assertNull(IlustrasiBeranda::jenisKelamin(''));
        $this->assertNull(IlustrasiBeranda::jenisKelamin(null));
    }
}
