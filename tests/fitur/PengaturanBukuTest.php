<?php

use App\Libraries\HariLomba\BingkaiBuku;
use App\Libraries\HariLomba\PengaturanBuku;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Pengaturan > Buku (F15-18, K294): sampul, teks kaki, logo, kota, dan dua
 * penanda tangan; unggah, ganti, dan hapus gambar. Semua nama karangan.
 *
 * @internal
 */
final class PengaturanBukuTest extends UjiBasisData
{
    use KirimFormulir;
    use UnggahanSementara;

    public function testHalamanDanMenu(): void
    {
        $this->assertBelumMasukDialihkan('admin/pengaturan/buku');
        $this->assertBelumMasukDialihkan('admin/pengaturan/buku', 'post');

        $halaman = $this->bukaSebagaiAdmin('admin/pengaturan/buku');
        $halaman->assertOK();
        $halaman->assertSee('Unggah sampul Buku Acara');
        $halaman->assertDontSee('Penanda tangan 2');
        $this->bukaSebagaiAdmin('admin/pengaturan/buku?tab=ttd')->assertSee('Penanda tangan 2');
        $this->assertStringContainsString('placeholder="' . mb_strtoupper(App\Controllers\Admin\Pengaturan\AcaraController::namaTampil()) . '"', (string) $this->bukaSebagaiAdmin('admin/pengaturan/buku?tab=kaki')->getBody());

        $this->bukaSebagaiAdmin('admin/pengaturan')->assertSee('admin/pengaturan/buku');
    }

    public function testSimpanTeksDanGambarLaluHapus(): void
    {
        $this->siapkanBerkas('sampul_acara', 'sampul.jpg', self::isiJpg());
        $this->siapkanBerkas('ttd1_gambar', 'ttd.png', self::isiPng());

        $this->kirimSebagaiAdmin('admin/pengaturan/buku', $this->isian(['kaki' => '  Kejuaraan   Karangan ', 'kota' => 'Surakarta', 'ttd1_jabatan' => 'Technical Delegate', 'ttd1_nama' => 'Budi Karangan']))
            ->assertRedirectTo(site_url('admin/pengaturan/buku'));

        $nilai = PengaturanBuku::semua();
        $this->assertSame('Kejuaraan Karangan', $nilai['kaki']);
        $this->assertSame('KEJUARAAN KARANGAN', PengaturanBuku::teksKaki());
        $this->assertSame('12 | KEJUARAAN KARANGAN', BingkaiBuku::teksKaki('12'));
        $this->assertMatchesRegularExpression('#^unggahan/buku/[0-9a-f]{32}\.jpg$#', $nilai['sampul_acara']);
        $this->assertMatchesRegularExpression('#^unggahan/buku/[0-9a-f]{32}\.png$#', $nilai['ttd1_gambar']);
        $this->assertSame([['jabatan' => 'Technical Delegate', 'nama' => 'Budi Karangan', 'gambar' => $this->jalurUnggahan($nilai['ttd1_gambar'])]], PengaturanBuku::penandaTangan());
        $this->assertEqualsCanonicalizing([$nilai['sampul_acara'], $nilai['ttd1_gambar']], $this->isiFolderUnggahan());
        $this->bukaSebagaiAdmin('admin/pengaturan/buku')->assertSee('Hapus sampul Buku Acara');

        // Ganti sampul: berkas lama dibuang. Hapus tanda tangan lewat centang.
        service('superglobals')->setFilesArray([]);
        $this->siapkanBerkas('sampul_acara', 'sampul-baru.png', self::isiPng());
        $this->kirimSebagaiAdmin('admin/pengaturan/buku', $this->isian(['hapus_ttd1_gambar' => '1']));

        $baru = PengaturanBuku::semua();
        $this->assertNotSame($nilai['sampul_acara'], $baru['sampul_acara']);
        $this->assertSame('', $baru['ttd1_gambar']);
        $this->assertSame('', $baru['kaki'], 'Teks kaki kosong kembali ke nama acara.');
        $this->assertSame([$baru['sampul_acara']], $this->isiFolderUnggahan());

        service('superglobals')->setFilesArray([]);
        $this->kirimSebagaiAdmin('admin/pengaturan/buku', $this->isian(['hapus_sampul_acara' => '1']));
        $this->assertNull(PengaturanBuku::gambar('sampul_acara'));
        $this->assertSame([], $this->isiFolderUnggahan());
    }

    public function testPilMembukaSatuBagianDanSimpanKembaliKePilItu(): void
    {
        foreach (array_keys(App\Controllers\Admin\Pengaturan\BukuController::PIL) as $kunci) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/buku?tab=' . $kunci));
            $this->assertSame($kunci, $xpath->query('//nav[@aria-label="Bagian pengaturan buku"]//a[@aria-current="true"]')->item(0)?->getAttribute('data-pil'));
            $this->assertSame($kunci, $xpath->query('//form//input[@type="hidden"][@name="tab"]')->item(0)?->getAttribute('value'));
        }
        $this->assertSame('sampul', $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/buku?tab=tidak-ada'))->query('//*[@data-pil-pengaturan]')->item(0)?->getAttribute('data-pil-pengaturan'));

        setting('Buku.kaki', 'Kaki Lama');
        $this->kirimSebagaiAdmin('admin/pengaturan/buku', ['tab' => 'ttd', 'kota' => 'Surakarta', 'ttd1_jabatan' => '', 'ttd1_nama' => '', 'ttd2_jabatan' => '', 'ttd2_nama' => ''])
            ->assertRedirectTo(site_url('admin/pengaturan/buku') . '?tab=ttd');
        $this->assertSame('Surakarta', PengaturanBuku::semua()['kota']);
        $this->assertSame('Kaki Lama', PengaturanBuku::semua()['kaki'], 'Isian pil lain tidak ikut berubah.');

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/buku', ['tab' => 'kaki', 'kaki' => str_repeat('A', 61)]);
        $hasil->assertOK();
        $this->assertSame('kaki', $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan]')->item(0)?->getAttribute('data-pil-pengaturan'));
        $this->assertSame('Kaki Lama', PengaturanBuku::semua()['kaki']);
    }

    public function testIsianSalahDitolakTanpaMenyimpan(): void
    {
        $this->siapkanBerkas('ttd2_gambar', 'ttd.jpg', self::isiJpg());
        $this->siapkanBerkas('logo_kiri', 'logo.png', '<?php echo 1;');

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/buku', $this->isian(['kaki' => str_repeat('A', 61), 'ttd2_nama' => 'Sari Karangan']));

        $hasil->assertOK();
        $hasil->assertSee('Teks kaki buku paling banyak 60 huruf');
        $hasil->assertSee('Gambar tanda tangan penanda tangan 2');
        $hasil->assertSee('Logo kiri kop Buku Hasil');
        $this->assertSame([], $this->isiFolderUnggahan());
        $this->assertSame('', PengaturanBuku::semua()['ttd2_nama']);
    }

    /**
     * @param array<string, string> $tambah
     *
     * @return array<string, string>
     */
    private function isian(array $tambah = []): array
    {
        return $tambah + array_fill_keys(array_keys(PengaturanBuku::TEKS), '');
    }
}
