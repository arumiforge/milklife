<?php

use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Art G10 di halaman depan (F10-10). Sejak F15-40 (K314, K315) tokoh G10-01,
 * garis kecepatan di hero, dan pemisah lintasan tidak dipasang lagi, meski
 * berkasnya ada; berkas tiruan ditaruh di folder gambar uji (`GambarCodexKosong`).
 * CSS elemen G10-11 tetap ada untuk halaman lain dan katalog gaya.
 *
 * @internal
 */
final class HalamanDepanTokohTest extends UjiBasisData
{
    use KirimFormulir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db->table('kelompok_umur')->insert([
            'nama'              => 'KU Karangan',
            'tahun_lahir_awal'  => 2016,
            'tahun_lahir_akhir' => 2018,
            'biaya_individu'    => null,
            'urutan'            => 1,
            'aktif'             => 1,
        ]);
        $this->db->table('nomor_lomba')->insert([
            'kelompok_umur_id' => (int) $this->db->insertID(),
            'nama'             => 'Lari Karangan 60 m',
            'jenis'            => 'individu',
            'kategori'         => 'putra',
            'urutan'           => 1,
            'aktif'            => 1,
        ]);
    }

    public function testTanpaBerkasTanpaBagianTokoh(): void
    {
        $hasil = $this->get('/');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(0, $xpath->query('//*[@id="atlet"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-garis-kecepatan]')->length);
        $this->assertStringNotContainsString('gambar/tokoh/', (string) $hasil->response()->getBody());
    }

    public function testArtTokohDanPemisahTidakDipasangLagi(): void
    {
        // K314/K315: meski berkas art lama masih ada, halaman depan tidak memakainya.
        foreach (['tokoh/lembar-tokoh', 'tokoh/tokoh-a', 'tokoh/tokoh-c', 'elemen/garis-kecepatan', 'elemen/pemisah-lintasan', 'elemen/tekstur-kertas', 'pola/garis-lintasan'] as $berkas) {
            $this->taruhGambarUji($berkas . '.webp');
        }

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(0, $xpath->query('//*[@id="atlet"]')->length, 'Tanpa atlet terverifikasi, bagian atlet tidak ditulis.');
        $this->assertSame(0, $xpath->query('//*[@data-tokoh-lembar or @data-tokoh-tunggal or @data-garis-kecepatan]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-hiasan="pemisah-lintasan" or @data-hiasan="garis-lintasan"]')->length);
        $this->assertSame(0, $xpath->query('//section[contains(concat(" ", @class, " "), " tekstur-kertas ")]')->length);
        $this->assertStringNotContainsString('gambar/tokoh/', (string) $hasil->response()->getBody());
    }

    public function testCssElemenBaruHanyaDiBawahPenanda(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/css/tw.css');

        $this->assertMatchesRegularExpression('#\.ada-kuas-sorot\s+\.sorot-kuas\s*\{[^}]*kuas-sorot\.webp#', $css);
        $this->assertMatchesRegularExpression('#\.ada-garis-kecepatan\s+\.garis-kecepatan\s*\{[^}]*garis-kecepatan\.webp#', $css);
    }
}
