<?php

use App\Libraries\HariLomba\UnduhanZipAlir;
use App\Libraries\Panel\BibKhusus;
use App\Libraries\Panel\MenuAdmin;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Halaman BIB khusus (K268): menu, formulir beberapa nama, isian salah, BIB
 * baru dengan ZIP, JPG per BIB, ZIP semua dan pilihan, ubah, hapus, dan
 * hanya untuk admin. Semua nama karangan.
 *
 * @internal
 */
final class BibKhususHalamanTest extends UjiBasisData
{
    use FeatureTestTrait;
    use KirimFormulir;
    use PanelDataContoh;

    private const ALAMAT = 'admin/bib-khusus';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testMenuDanKeadaanKosong(): void
    {
        // Tab BIB khusus di butir BIB (F15-37), tepat sesudah Cetak BIB.
        $butir = MenuAdmin::butirAktif(self::ALAMAT);
        $this->assertSame('BIB', $butir['label'] ?? null);
        $alamat = array_column($butir['tab'], 'alamat');
        $this->assertSame(array_search('admin/nomor-atlet/cetak', $alamat, true) + 1, array_search(self::ALAMAT, $alamat, true), 'Tepat sesudah Cetak BIB.');

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(1, $xpath->query('//nav[@data-menu-admin="samping"]//a[@aria-current="page"][@data-menu-tautan="admin/nomor-atlet/cetak"]')->length);
        $this->assertSame(1, $xpath->query('//nav[@data-tab-menu="admin/nomor-atlet/cetak"]//a[@aria-current="page"][@href="' . site_url(self::ALAMAT) . '"]')->length);
        $this->assertSame(3, $xpath->query('//form[@id="formulir-bib-khusus"]//ol[@data-daftar-baris]/li[@data-baris]')->length, 'Tiga baris tanpa JavaScript.');
        $this->assertSame(1, $xpath->query('//form[@id="formulir-bib-khusus"]//template[@data-templat-baris]')->length);
        $this->assertSame(3, $xpath->query('//select[@name="baris[0][ku]"]/option[@value!=""]')->length, 'Semua kelompok umur.');
        $this->assertSame(0, $xpath->query('//table[@id="tabel-bib-khusus"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="bib-baru"]')->length);
    }

    public function testBuatBeberapaNamaLaluBibBaruDanZipnya(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['baris' => [
            ['nama' => 'Sari Karangan', 'sekolah' => 'SD Karangan Satu', 'ku' => (string) $this->idInduk['ku10']],
            ['nama' => '', 'sekolah' => '', 'ku' => (string) $this->idInduk['ku12']],
            ['nama' => 'Tamu Karangan', 'sekolah' => '', 'ku' => (string) $this->idInduk['ku12']],
        ]]);

        $hasil->assertRedirectTo(site_url(self::ALAMAT . '#bib-baru'));
        $this->assertSame('2 BIB khusus dibuat: 2001 Sari Karangan (KU 10); 3001 Tamu Karangan (KU 12).', $_SESSION['pesan_jendela']['isi'] ?? null);
        $id = array_map('intval', array_column($this->db->table('bib_khusus')->orderBy('id')->get()->getResultArray(), 'id'));
        $hasil->assertSessionHas('bib_khusus_baru', $id);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT, ['bib_khusus_baru' => $id, '__ci_vars' => ['bib_khusus_baru' => 'new']]));
        $this->assertSame(2, $xpath->query('//*[@id="bib-baru"]//li')->length);
        $zip = $xpath->query('//a[@id="zip-bib-baru"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $zip);
        $this->assertStringContainsString('zip?id%5B0%5D=' . $id[0] . '&id%5B1%5D=' . $id[1], $zip->getAttribute('href'));
        $this->assertSame(['2001', '3001'], $this->kolomBib($xpath));
        $this->assertSame(1, $xpath->query('//table[@id="tabel-bib-khusus"][@data-tabel-klien]')->length);
        $this->assertSame(2, $xpath->query('//table[@id="tabel-bib-khusus"]//input[@type="checkbox"][@name="id[]"][@form="pilih-bib-khusus"]')->length);
        $this->assertSame(2, $xpath->query('//table[@id="tabel-bib-khusus"]//form[@data-konfirmasi]')->length);
        $this->assertSame(1, $xpath->query('//a[@id="zip-bib-khusus-semua"]')->length);
    }

    public function testIsianSalahDitampilkanUlang(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['baris' => [
            ['nama' => 'Benar Karangan', 'sekolah' => '', 'ku' => (string) $this->idInduk['ku10']],
            ['nama' => '', 'sekolah' => 'SD Karangan Disalin', 'ku' => (string) $this->idInduk['ku10']],   // tanpa nama: dilewati
            ['nama' => 'Lupa Karangan', 'sekolah' => str_repeat('s', BibKhusus::SEKOLAH_MAKS + 1), 'ku' => ''],
        ]]);

        $this->assertIsianSalahDitampilkanUlang($hasil, ['baris[1][sekolah]', 'baris[1][ku]']);
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('Benar Karangan', $xpath->query('//input[@name="baris[0][nama]"]')->item(0)?->getAttribute('value'));
        $this->assertSame('Lupa Karangan', $xpath->query('//input[@name="baris[1][nama]"]')->item(0)?->getAttribute('value'));
        $this->assertSame(3, $xpath->query('//ol[@data-daftar-baris]/li')->length, 'Dua baris isian ditambah satu baris kosong.');
        $this->assertSame(1, $xpath->query('//*[@id="galat-isian"]//a[@href="#baris-1-ku"]')->length);
        $this->assertSame(0, $this->db->table('bib_khusus')->countAllResults());

        // Semua baris tanpa nama.
        $kosong = $this->kirimSebagaiAdmin(self::ALAMAT, ['baris' => [['nama' => '', 'sekolah' => 'SD Karangan', 'ku' => '']]]);
        $this->assertIsianSalahDitampilkanUlang($kosong, ['baris[0][nama]']);
    }

    public function testJpgDanZip(): void
    {
        $id = (new BibKhusus())->buat([
            ['nama' => 'Sari Karangan', 'sekolah' => 'SD Karangan', 'ku' => $this->idInduk['ku10']],
            ['nama' => 'Tamu/Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku12']],
        ])['id'];

        $jpg = $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $id[0] . '/jpg');
        $jpg->assertOK();
        $this->assertStringStartsWith('image/jpeg', $jpg->response()->getHeaderLine('Content-Type'));
        $this->assertSame('inline; filename="BIB_Khusus_2001_Sari Karangan.jpg"', $jpg->response()->getHeaderLine('Content-Disposition'));
        $this->assertSame("\xFF\xD8", substr((string) $jpg->response()->getBody(), 0, 2));

        $semua = $this->bacaZip($this->bukaSebagaiAdmin(self::ALAMAT . '/zip'), 'BIB_Khusus_Semua');
        $this->assertSame(['KU 10/BIB_Khusus_2001_Sari Karangan.jpg', 'KU 12/BIB_Khusus_3001_TamuKarangan.jpg'], array_keys($semua));
        $this->assertSame("\xFF\xD8", substr($semua['KU 10/BIB_Khusus_2001_Sari Karangan.jpg'], 0, 2));

        $pilih = $this->bacaZip($this->bukaSebagaiAdmin(self::ALAMAT . '/zip?id[]=' . $id[1]), 'BIB_Khusus_1_BIB');
        $this->assertSame(['BIB_Khusus_3001_TamuKarangan.jpg'], array_keys($pilih));
        $this->assertSame(['BIB_Khusus_2001_Sari Karangan.jpg', 'BIB_Khusus_3001_TamuKarangan.jpg'], array_keys($this->bacaZip($this->bukaSebagaiAdmin(self::ALAMAT . '/zip?id=' . $id[0] . ',' . $id[1]), 'BIB_Khusus_2_BIB')));

        $this->assertTidakDitemukan(self::ALAMAT . '/99999/jpg');
        $this->assertTidakDitemukan(self::ALAMAT . '/zip?id[]=99999');
    }

    public function testUbahDanHapusLewatFormulir(): void
    {
        $id = (new BibKhusus())->buat([
            ['nama' => 'Salah Ketik', 'sekolah' => '', 'ku' => $this->idInduk['ku10']],
            ['nama' => 'Dua Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']],
        ])['id'];

        $form = $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $id[0] . '/ubah');
        $form->assertOK();
        $xpath = $this->xpathDari($form);
        $this->assertSame('Salah Ketik', $xpath->query('//input[@name="nama"]')->item(0)?->getAttribute('value'));
        $this->assertSame((string) $this->idInduk['ku10'], $xpath->query('//select[@name="ku"]/option[@selected]')->item(0)?->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//img[@id="gambar-bib-khusus"][contains(@src, "/' . $id[0] . '/jpg")]')->length);

        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id[0] . '/ubah', ['nama' => '', 'sekolah' => '', 'ku' => (string) $this->idInduk['ku10']]), ['nama']);

        $ubah = $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id[0] . '/ubah', ['nama' => 'Benar Karangan', 'sekolah' => 'SD Karangan', 'ku' => (string) $this->idInduk['ku12']]);
        $ubah->assertRedirectTo(site_url(self::ALAMAT . '#bib-' . $id[0]));
        $ubah->assertSessionHas('pesan_jendela');
        $this->assertSame(['nomor_dada' => '3001', 'nama' => 'Benar Karangan', 'sekolah' => 'SD Karangan'], $this->db->table('bib_khusus')->select('nomor_dada, nama, sekolah')->where('id', $id[0])->get()->getRowArray());

        $hapus = $this->kirimSebagaiAdmin(self::ALAMAT . '/hapus', ['id' => [(string) $id[0], (string) $id[1]]]);
        $hapus->assertRedirectTo(site_url(self::ALAMAT . '#daftar-bib-khusus'));
        $hapus->assertSessionHas('pesan_jendela');
        $this->assertSame(0, $this->db->table('bib_khusus')->countAllResults());

        $this->kirimSebagaiAdmin(self::ALAMAT . '/hapus', ['id' => []])->assertSessionHas('pesan_galat', 'Pilih BIB khusus yang akan dihapus.');
        $this->assertTidakDitemukan(self::ALAMAT . '/' . $id[0] . '/ubah');
    }

    public function testHanyaUntukAdmin(): void
    {
        $id = (new BibKhusus())->buat([['nama' => 'Tamu Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']]])['id'][0];

        foreach ([self::ALAMAT, self::ALAMAT . '/zip', self::ALAMAT . '/' . $id . '/ubah', self::ALAMAT . '/' . $id . '/jpg'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
            $this->bukaSebagaiAdmin($alamat, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
            $this->bukaSebagaiAdmin($alamat, UjiHalaman::SESI_WASIT)->assertRedirectTo(site_url('admin/wasit'));
        }

        $kiriman = [
            self::ALAMAT                       => ['baris' => [['nama' => 'Baru Karangan', 'sekolah' => '', 'ku' => (string) $this->idInduk['ku10']]]],
            self::ALAMAT . '/' . $id . '/ubah' => ['nama' => 'Ganti Karangan', 'sekolah' => '', 'ku' => (string) $this->idInduk['ku10']],
            self::ALAMAT . '/hapus'            => ['id' => [(string) $id]],
        ];

        foreach ($kiriman as $alamat => $isian) {
            $this->assertBelumMasukDialihkan($alamat, 'post');
            $this->kirimSebagaiAdmin($alamat, $isian, UjiHalaman::SESI_JURI)->assertStatus(403);
            $this->kirimSebagaiAdmin($alamat, $isian, UjiHalaman::SESI_WASIT)->assertStatus(403);
            $this->assertTokenCsrfWajib($alamat, $isian);
        }

        $this->assertSame([['nomor_dada' => '2001', 'nama' => 'Tamu Karangan']], $this->db->table('bib_khusus')->select('nomor_dada, nama')->get()->getResultArray());
    }

    private function assertTidakDitemukan(string $alamat): void
    {
        try {
            $this->bukaSebagaiAdmin($alamat)->assertStatus(404);
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    /**
     * @return list<string>
     */
    private function kolomBib(DOMXPath $xpath): array
    {
        $nomor = [];
        foreach ($xpath->query('//table[@id="tabel-bib-khusus"]/tbody/tr') as $tr) {
            $nomor[] = $tr instanceof DOMElement ? $tr->getAttribute('data-bib') : '';
        }

        return $nomor;
    }

    /**
     * @return array<string, string>
     */
    private function bacaZip(TestResponse $hasil, string $awalNama): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(UnduhanZipAlir::class, $tanggapan);
        $this->assertStringStartsWith('attachment; filename="' . $awalNama, $tanggapan->getHeaderLine('Content-Disposition'));
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'bib-khusus-zip');
        file_put_contents($berkas, (string) ob_get_clean());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($berkas, ZipArchive::CHECKCONS));
        $isi = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $isi[(string) $zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
        }

        $zip->close();
        @unlink($berkas);
        ksort($isi);

        return $isi;
    }
}
