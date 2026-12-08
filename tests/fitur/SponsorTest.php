<?php

use App\Libraries\Panel\MenuAdmin;
use App\Libraries\SvgAman;
use App\Libraries\Unggahan;
use App\Models\SponsorModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\CekDataPendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Pengaturan > Sponsor dan bagian "Didukung oleh" di atas kaki halaman publik
 * (F15-40). Nama sponsor dan logo karangan.
 *
 * @internal
 */
final class SponsorTest extends UjiBasisData
{
    use CekDataPendaftaran;
    use KirimFormulir;
    use StreamFilterTrait;
    use UnggahanSementara;

    private const ALAMAT = 'admin/pengaturan/sponsor';

    private const SVG_AMAN = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><style>.a{fill:#123}</style><rect class="a" width="10" height="10"/></svg>';

    protected function tearDown(): void
    {
        service('superglobals')->setFilesArray([]);
        Time::setTestNow();

        parent::tearDown();
    }

    public function testHalamanTertutupUntukYangBelumMasuk(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
    }

    public function testMenuPengaturanMemuatSponsor(): void
    {
        // Anggota butir Pengaturan di sidebar (F15-37) dan di deretan tab pengaturan, ditandai aktif.
        $this->assertContains(['label' => 'Sponsor', 'alamat' => self::ALAMAT], MenuAdmin::anggota(MenuAdmin::kelompok()[MenuAdmin::KELOMPOK_BAWAH][0]));

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertGreaterThanOrEqual(1, $xpath->query('//a[@href="' . site_url(self::ALAMAT) . '"][@aria-current="page"]')->length);
    }

    public function testTambahLogoPngTampilDiHalamanPublik(): void
    {
        // Tanpa sponsor: halaman admin menunjukkan daftar kosong, halaman publik tanpa bagian.
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//*[@data-sponsor-kosong]')->length);
        $this->assertSame(0, $this->xpathDari($this->get('/'))->query('//*[@data-sponsor-publik]')->length);

        $this->siapkanBerkas('logo', 'logo.png', self::isiPng());
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => '  Sponsor <b>Karangan</b> ', 'tautan' => 'https://contoh.test/karangan']);
        $baris = $this->db->table('sponsor')->get()->getRowArray();
        $this->assertIsArray($baris);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '#sponsor-' . $baris['id']);
        $this->assertSame('Sponsor <b>Karangan</b>', $baris['nama']);
        $this->assertSame('1', (string) $baris['tampil']);
        $this->assertStringStartsWith('unggahan/sponsor/', $baris['logo']);
        $this->assertTrue((new Unggahan())->ada($baris['logo']));

        // Daftar admin.
        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT);
        $halaman->assertDontSee('Sponsor <b>Karangan</b>');
        $this->assertSame(1, $this->xpathDari($halaman)->query('//*[@data-butir-sponsor]')->length);

        // Bagian publik di atas kaki halaman: alt = nama, tautan di tab baru.
        foreach (['/', 'unduhan', 'bantuan'] as $alamat) {
            $xpath   = $this->xpathDari($this->get($alamat));
            $bagian  = $xpath->query('//section[@data-sponsor-publik][following-sibling::footer]')->item(0);
            $this->assertNotNull($bagian, $alamat);
            $this->assertSame('Didukung oleh', trim((string) $xpath->query('.//h2', $bagian)->item(0)?->textContent));
        }

        $tautan = $xpath->query('//li[@data-sponsor]/a[@data-sponsor-tautan]')->item(0);
        $this->assertNotNull($tautan);
        $this->assertSame('https://contoh.test/karangan', $tautan->getAttribute('href'));
        $this->assertSame('_blank', $tautan->getAttribute('target'));
        $this->assertStringContainsString('noopener', $tautan->getAttribute('rel'));
        $img = $xpath->query('.//img', $tautan)->item(0);
        $this->assertSame('Sponsor <b>Karangan</b>', $img->getAttribute('alt'));
        $this->assertSame(base_url($baris['logo']), $img->getAttribute('src'));
        $this->assertStringContainsString('object-contain', $img->getAttribute('class'));
        $this->assertStringContainsString('h-12', $img->getAttribute('class'));
        $this->assertStringContainsString('lg:h-14', $img->getAttribute('class'));
        $this->assertStringContainsString('lg:max-w-40', $img->getAttribute('class'));
        // Tanpa kotak bergaris, baris yang lebih pendek tetap di tengah (K318 butir 4).
        $daftar = (string) $xpath->query('//*[@data-sponsor-publik]//ul')->item(0)?->getAttribute('class');
        $this->assertStringContainsString('flex-wrap', $daftar);
        $this->assertStringContainsString('justify-center', $daftar);
        $this->assertSame(0, $xpath->query('//*[@data-sponsor-publik]//*[contains(@class, "sponsor-publik-kotak") or contains(@class, "border")]')->length);
        $this->assertStringContainsString('focus-visible:ring-4', $tautan->getAttribute('class'));

        // Tidak di wizard pendaftaran (tanpa menu bawah, supaya tombol langkah tidak tertutup).
        $this->lengkapiPengaturanCek();
        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');
        $wizard = $this->xpathDari($this->get('pendaftaran'));
        $this->assertSame(1, $wizard->query('//script[@id="data-pendaftaran"]')->length, 'Prasyarat: wizard terbuka.');
        $this->assertSame(0, $wizard->query('//*[@data-sponsor-publik]')->length);
        Time::setTestNow();

        // Hapus: baris dan berkas logo hilang, bagian publik ikut hilang.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $baris['id'] . '/hapus'), self::ALAMAT);
        $this->assertSame(0, $this->db->table('sponsor')->countAllResults());
        $this->assertFalse((new Unggahan())->ada($baris['logo']));
        $this->assertSame(0, $this->xpathDari($this->get('/'))->query('//*[@data-sponsor-publik]')->length);
    }

    public function testTanpaTautanLogoTidakMenaut(): void
    {
        $this->tambahSponsor('Sponsor Polos');

        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(1, $xpath->query('//li[@data-sponsor]/span/img[@alt="Sponsor Polos"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-sponsor-tautan]')->length);
    }

    public function testSvgAmanDiterimaSvgBerskripDitolak(): void
    {
        $this->siapkanBerkas('logo', 'logo.svg', self::SVG_AMAN);
        $this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => 'Sponsor Vektor']);
        $logo = (string) $this->db->table('sponsor')->get()->getRow('logo');
        $this->assertStringEndsWith('.svg', $logo);

        $jahat = [
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="1" height="1"/></svg>',
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a xlink:href="javascript:alert(1)"><rect width="1" height="1"/></a></svg>',
            '<svg xmlns="http://www.w3.org/2000/svg"><foreignObject><div xmlns="http://www.w3.org/1999/xhtml">x</div></foreignObject></svg>',
            '<svg xmlns="http://www.w3.org/2000/svg"><image href="https://contoh.test/a.png"/></svg>',
        ];

        foreach ($jahat as $i => $isi) {
            $this->assertNotNull(SvgAman::periksa($isi), 'SVG jahat ' . $i);
            $this->siapkanBerkas('logo', 'jahat.svg', $isi);
            $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => 'Sponsor Jahat']), ['logo']);
        }

        $this->assertNull(SvgAman::periksa(self::SVG_AMAN));
        $this->assertSame(1, $this->db->table('sponsor')->countAllResults());
        $this->assertCount(1, $this->isiFolderUnggahan(), 'SVG yang ditolak tidak disimpan.');
    }

    public function testIsianSalahDitolak(): void
    {
        // Tanpa nama dan tanpa logo.
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => '']), ['nama', 'logo']);

        // Bukan gambar.
        $this->siapkanBerkas('logo', 'logo.png', self::isiPdf());
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => 'Sponsor Karangan']), ['logo']);

        // Lebih dari 1 MB.
        $this->siapkanBerkas('logo', 'besar.png', self::isiPng() . str_repeat("\0", SponsorModel::BATAS_LOGO));
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => 'Sponsor Karangan']), ['logo']);

        // Tautan bukan https.
        $this->siapkanBerkas('logo', 'logo.png', self::isiPng());
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => 'Sponsor Karangan', 'tautan' => 'javascript:alert(1)']), ['tautan']);

        $this->assertSame(0, $this->db->table('sponsor')->countAllResults());
        $this->assertSame([], $this->isiFolderUnggahan());
    }

    public function testUrutanDanSembunyikan(): void
    {
        $a = $this->tambahSponsor('Sponsor Satu');
        $b = $this->tambahSponsor('Sponsor Dua');
        $c = $this->tambahSponsor('Sponsor Tiga');

        $this->assertSame(['Sponsor Satu', 'Sponsor Dua', 'Sponsor Tiga'], $this->altPublik());

        // Turunkan yang pertama, naikkan yang terakhir.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a . '/turun'), self::ALAMAT . '#sponsor-' . $a);
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $c . '/naik'), self::ALAMAT . '#sponsor-' . $c);
        $this->assertSame(['Sponsor Dua', 'Sponsor Tiga', 'Sponsor Satu'], $this->altPublik());

        // Yang paling atas tidak bisa naik lagi.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $b . '/naik'), self::ALAMAT . '#sponsor-' . $b, 'Sponsor ini sudah paling atas.');

        // Sembunyikan satu: hilang dari publik, tetap di daftar admin.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $c . '/tampil'), self::ALAMAT . '#sponsor-' . $c, 'Sponsor "Sponsor Tiga" disembunyikan.');
        $this->assertSame(['Sponsor Dua', 'Sponsor Satu'], $this->altPublik());
        $this->assertSame(3, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//*[@data-butir-sponsor]')->length);

        // Semua disembunyikan: bagian publik tidak ditulis.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a . '/tampil');
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $b . '/tampil');
        $this->assertSame(0, $this->xpathDari($this->get('/'))->query('//*[@data-sponsor-publik]')->length);

        // Tampilkan lagi lewat formulir ubah.
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/' . $c . '/ubah'))->query('//form[@data-formulir-sponsor]')->length);
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $c, ['nama' => 'Sponsor Tiga Baru', 'tautan' => '', 'tampil' => '1']), self::ALAMAT . '#sponsor-' . $c);
        $this->assertSame(['Sponsor Tiga Baru'], $this->altPublik());
    }

    public function testGantiLogoMenghapusBerkasLama(): void
    {
        $id   = $this->tambahSponsor('Sponsor Karangan');
        $lama = (string) $this->db->table('sponsor')->where('id', $id)->get()->getRow('logo');

        $this->siapkanBerkas('logo', 'baru.webp', self::isiWebp());
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id, ['nama' => 'Sponsor Karangan', 'tampil' => '1']), self::ALAMAT . '#sponsor-' . $id);

        $baru = (string) $this->db->table('sponsor')->where('id', $id)->get()->getRow('logo');
        $this->assertNotSame($lama, $baru);
        $this->assertFalse((new Unggahan())->ada($lama));
        $this->assertTrue((new Unggahan())->ada($baru));
    }

    public function testSponsorTidakAdaDialihkan(): void
    {
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/999/hapus'), self::ALAMAT);
        $this->assertGagalDialihkan($this->bukaSebagaiAdmin(self::ALAMAT . '/999/ubah'), self::ALAMAT);
    }

    private function tambahSponsor(string $nama): int
    {
        $this->siapkanBerkas('logo', 'logo.png', self::isiPng());
        $this->kirimSebagaiAdmin(self::ALAMAT, ['nama' => $nama]);
        service('superglobals')->setFilesArray([]);

        return (int) $this->db->table('sponsor')->where('nama', $nama)->get()->getRow('id');
    }

    /**
     * @return list<string>
     */
    private function altPublik(): array
    {
        return array_map(
            static fn (DOMElement $img): string => $img->getAttribute('alt'),
            iterator_to_array($this->xpathDari($this->get('/'))->query('//*[@data-sponsor-publik]//li[@data-sponsor]//img')),
        );
    }
}
