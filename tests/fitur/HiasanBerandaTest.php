<?php

use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Hiasan G9-02 dan G9-12 di halaman depan dan halaman masuk (F9-19): latar
 * pita dan lintasan, perlengkapan di kartu kelompok umur, tokoh bergantian,
 * pemisah lintasan, dan latar stadion di halaman masuk. Pola titik G9-12 tidak
 * dipakai lagi (G10-12, F10-10).
 * Semua hanya tampil bila berkasnya ada; berkas tiruan ditaruh di folder
 * gambar uji (`GambarCodexKosong`). Nama dan isi karangan.
 *
 * @internal
 */
final class HiasanBerandaTest extends UjiBasisData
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

    public function testTanpaBerkasTanpaHiasan(): void
    {
        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(1, $xpath->query('//*[@data-pembuka-ku]')->length, 'Prasyarat: kartu kelompok umur tampil.');
        $this->assertSame(0, $xpath->query('//*[@data-hiasan]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-latar-lintasan-gradien]')->length, 'Tanpa latar lintasan tanpa gradien.');
        $this->assertSame(0, $xpath->query('//section[@id="pembuka"]//img')->length);
        $this->assertStringNotContainsString('pola-titik', (string) $xpath->query('//body')->item(0)?->getAttribute('class'));

        $xpath = $this->xpathDari($this->get('admin/masuk'));
        $this->assertSame(0, $xpath->query('//*[@data-hiasan]')->length);
    }

    public function testDenganBerkasHiasanTerpasang(): void
    {
        foreach (['beranda/latar-pita.webp', 'beranda/latar-lintasan.webp', 'beranda/kartu-ku.webp', 'beranda/tokoh-lompat.webp', 'pola/pita-sudut.webp', 'pola/garis-lintasan.webp', 'pola/titik-halus.webp', 'pola/bintik-stadion.webp', 'beranda/hero-sapuan.webp'] as $berkas) {
            $this->taruhGambarUji($berkas);
        }

        $xpath = $this->xpathDari($this->get('/'));

        // Latar pita di belakang pembuka tanpa foto, hanya mulai md; pita sudut G9-12 hanya di ponsel.
        $pita = $xpath->query('//section[@id="pembuka"]/*[@data-pembuka-hero]/img[@data-hiasan="latar-pita"][@aria-hidden="true"]')->item(0);
        $this->assertNotNull($pita);
        $this->assertStringContainsString('hidden', $pita->getAttribute('class'));
        $this->assertStringContainsString('md:block', $pita->getAttribute('class'));
        $this->assertStringContainsString('md:hidden', (string) $xpath->query('//img[@data-hiasan="pita-sudut"]')->item(0)?->getAttribute('class'));

        // Sapuan hero G10-02 mulai md, di belakang isi hero (F10-06).
        $sapuan = $xpath->query('//*[@data-pembuka-hero]/img[@data-hiasan="hero-sapuan"][@aria-hidden="true"][@loading="lazy"]')->item(0);
        $this->assertNotNull($sapuan);
        $this->assertStringContainsString('md:block', $sapuan->getAttribute('class'));

        // Tokoh yang berkasnya ada dipakai walaupun bukan giliran harinya.
        $this->assertStringContainsString('beranda/tokoh-lompat.webp', (string) $xpath->query('//section[@id="pembuka"]//img[contains(@src, "tokoh-")]')->item(0)?->getAttribute('src'));

        // Latar lintasan di pembungkus selebar halaman (bukan di wadah max-w-screen-xl), juga di ponsel
        // dengan gradien terang yang hanya di bawah md (K307 butir 2).
        $kuDeret = $xpath->query('//*[@data-pembuka-ku]')->item(0);
        $this->assertStringNotContainsString('max-w-screen-xl', (string) $kuDeret?->getAttribute('class'));
        $latarKu = (string) $xpath->query('//*[@data-pembuka-ku]/img[@data-hiasan="latar-lintasan"]')->item(0)?->getAttribute('class');
        $this->assertStringContainsString('size-full', $latarKu);
        $this->assertDoesNotMatchRegularExpression('/(^| )hidden( |$)/', $latarKu);
        $this->assertStringContainsString('md:hidden', (string) $xpath->query('//*[@data-pembuka-ku]/*[@data-latar-lintasan-gradien]')->item(0)?->getAttribute('class'));
        $this->assertSame(1, $xpath->query('//*[@data-pembuka-ku]/div[contains(@class, "max-w-screen-xl")]/ul//a[@data-ku-kartu]')->length);
        $this->assertSame(1, $xpath->query('//article[@data-lomba-ku]//img[@data-hiasan="kartu-ku"]')->length);
        $this->assertSame(1, $xpath->query('//article[@data-lomba-ku]//h3[text()="KU Karangan"]')->length, 'Judul kartu tetap ada.');
        $this->assertGreaterThanOrEqual(1, $xpath->query('//div[@data-hiasan="garis-lintasan"][@aria-hidden="true"]/img[contains(@src, "pola/garis-lintasan.webp")]')->length);
        $this->assertStringNotContainsString('pola-titik', (string) $xpath->query('//body')->item(0)?->getAttribute('class'), 'Pola titik dilarang (G10-12), walaupun berkas lamanya masih ada.');

        // Halaman masuk: stadion G10-12 mulai lg menjadi latar seluruh layar (di belakang kartu dan
        // ilustrasi, sebelum <main>), diredam lapisan terang (kontras isi kartu).
        $xpath = $this->xpathDari($this->get('admin/masuk'));
        $this->assertSame(0, $xpath->query('//main//img[@data-hiasan="bintik-stadion"]')->length);
        $this->assertStringContainsString('lg:block', (string) $xpath->query('//main/preceding-sibling::img[@data-hiasan="bintik-stadion"]')->item(0)?->getAttribute('class'));
        $lapisan = $xpath->query('//main/preceding-sibling::img[@data-hiasan="bintik-stadion"]/following-sibling::div[1][@data-lapisan-stadion][@aria-hidden="true"]')->item(0);
        $this->assertNotNull($lapisan);
        $this->assertStringContainsString('bg-primary-50/80', $lapisan->getAttribute('class'));
    }

    public function testGambarG11DipakaiBilaAda(): void
    {
        $this->db->table('kelompok_umur')->where('nama', 'KU Karangan')->update(['nama' => 'KU 10']);

        // Tanpa berkas G11: angka KU berisian gradien dan kartu bergaris cadangan (K175).
        $xpath = $this->xpathDari($this->get('/'));
        $angka = $xpath->query('//a[@data-ku-kartu]//*[contains(concat(" ", @class, " "), " isian-ku ")]')->item(0);
        $this->assertSame('10', trim((string) $angka?->textContent));
        $this->assertStringContainsString('isian-ku-1', $angka->getAttribute('class'));
        $this->assertStringNotContainsString('isian-ku-gambar', $angka->getAttribute('class'));
        $this->assertStringContainsString('kartu-ku-garis', (string) $xpath->query('//a[@data-ku-kartu]')->item(0)?->getAttribute('class'));

        foreach (['ku/ku-10-art.webp', 'ku/ku-10-isian.webp', 'beranda/hero-kiri.webp', 'beranda/hero-kiri-ponsel.webp'] as $berkas) {
            $this->taruhGambarUji($berkas);
        }

        $xpath = $this->xpathDari($this->get('/'));
        $kartu = $xpath->query('//a[@data-ku-kartu]')->item(0);
        $this->assertStringNotContainsString('kartu-ku-garis', $kartu->getAttribute('class'));
        $this->assertSame(1, $xpath->query('.//img[@data-hiasan="ku-art"][@aria-hidden="true"][contains(@src, "ku/ku-10-art.webp")]', $kartu)->length);
        $this->assertSame(1, $xpath->query('.//*[@data-isian-gambar][contains(concat(" ", @class, " "), " isian-ku-gambar-10 ")]', $kartu)->length);

        // Latar hero kiri G11-02: versi lebar mulai lg, versi tegak di bawahnya.
        $this->assertStringContainsString('lg:block', (string) $xpath->query('//*[@data-pembuka-hero]/img[@data-hiasan="hero-kiri"][@aria-hidden="true"]')->item(0)?->getAttribute('class'));
        $this->assertStringContainsString('lg:hidden', (string) $xpath->query('//*[@data-pembuka-hero]/img[@data-hiasan="hero-kiri-ponsel"][@aria-hidden="true"]')->item(0)?->getAttribute('class'));

        // CSS merujuk tekstur tiap KU hanya lewat kelas yang ditulis view bila berkasnya ada.
        $css = (string) file_get_contents(FCPATH . 'aset/css/tw.css');
        foreach ([8, 10, 12, 15, 18] as $n) {
            $this->assertStringContainsString('gambar/ku/ku-' . $n . '-isian.webp', $css);
        }
    }

    public function testTanpaRujukanPolaTitik(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/css/tw.css');

        $this->assertStringNotContainsString('titik-halus', $css);
        $this->assertStringNotContainsString('pola-titik', $css);
    }
}
