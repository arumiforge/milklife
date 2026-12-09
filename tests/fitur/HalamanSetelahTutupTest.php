<?php

use App\Libraries\InfoPeserta;
use CodeIgniter\Config\Services;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\CekDataPendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Halaman publik setelah pendaftaran ditutup (F12-04, K199, K200): sorotan
 * keadaan tutup di halaman depan, menu, dan wizard; kartu tahap berikutnya;
 * pengingat bukti cetak; jendela dan teks tetap keputusan tanpa
 * pengembalian uang; pita judul berilustrasi rata kiri di desktop.
 * Data karangan dari `data:awal` (pendaftaran ditutup 30 November 2026).
 *
 * @internal
 */
final class HalamanSetelahTutupTest extends UjiBasisData
{
    use CekDataPendaftaran;
    use KirimFormulir;
    use StreamFilterTrait;
    use UnggahanSementara;

    protected function setUp(): void
    {
        parent::setUp();

        // Sesudah pendaftaran ditutup, sebelum pertemuan teknik 5 Desember.
        Time::setTestNow('2026-12-02 10:00:00', 'Asia/Jakarta');
        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    public function testHalamanDepanMenyorotKeadaanTutupDanTahapBerikutnya(): void
    {
        $this->lengkapiPengaturanCek();

        $hasil = $this->get('/');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        // Pembuka tenang (F15-40): keadaan tutup cukup di pita fakta, tanpa kotak sorotan di hero;
        // tombol Pendaftaran nonaktif tidak ditulis.
        $this->assertSame(0, $xpath->query('//*[@data-sorot-tutup="pembuka"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-tombol="pendaftaran"]')->length);

        // Tanpa tanggal tutup (K230): "Ditutup" saja di pita fakta, tanpa "sejak <tanggal>".
        $keadaan = $xpath->query('//*[@data-keadaan="ditutup"]')->item(0);
        $this->assertNotNull($keadaan);
        $this->assertSame('Ditutup', trim($xpath->query('.//*[@data-keadaan-ringkas]/p[2]', $keadaan)->item(0)->textContent));
        $this->assertSame(InfoPeserta::TUTUP_JUDUL . '.', trim($xpath->query('.//*[@data-keadaan-kalimat]', $keadaan)->item(0)->textContent));

        $this->assertStringNotContainsString('sejak', $keadaan->textContent);
        $this->assertStringNotContainsString('November', $keadaan->textContent);

        $this->assertSame(['cek', 'tahap'], array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-tombol'),
            iterator_to_array($xpath->query('//*[@data-tombol-utama]//a[@data-tombol]')),
        ));
        $this->assertSame('#tahap-berikutnya', $xpath->query('//a[@data-tombol="tahap"]')->item(0)->getAttribute('href'));

        // Menu: lencana "Pendaftaran ditutup" di tempat tombol Daftar, hanya di laci (kepala tanpa lencana, K310 butir 4).
        $this->assertSame(1, $xpath->query('//*[@data-laci-publik]//*[@data-lencana-tutup]')->length);
        $this->assertSame(0, $xpath->query('//header//*[@data-lencana-tutup]')->length);
        $this->assertSame(0, $xpath->query('//header//a[@href="' . site_url('pendaftaran') . '"]')->length);

        // Kartu tahap berikutnya dari Agenda: tiga tahap sesudah 30 November.
        $tahap = $xpath->query('//section[@id="tahap-berikutnya"]//li[@data-tahap]');
        $this->assertSame(3, $tahap->length);
        $this->assertSame(['berikutnya', 'akan_datang', 'akan_datang'], array_map(
            static fn (DOMElement $li): string => $li->getAttribute('data-tahap'),
            iterator_to_array($tahap),
        ));
        $this->assertStringContainsString('Pertemuan Teknik', $tahap->item(0)->textContent);
        $this->assertStringContainsString('Pengambilan nomor atlet (BIB)', $tahap->item(1)->textContent);
        $this->assertStringContainsString('9–12 Desember 2026, mulai pukul 06.30', $tahap->item(2)->textContent);
        $this->assertSame('step', $tahap->item(0)->getAttribute('aria-current'));
        $this->assertStringContainsString(InfoPeserta::CETAK_JUDUL, $xpath->query('//section[@id="tahap-berikutnya"]//*[@data-pengingat-cetak]')->item(0)->textContent);

        // Tahap dan tanggal penting satu bagian "What's Next" (K302 butir 2): Agenda tidak ditulis
        // lagi, jadi tiap tanggal tahap hanya sekali di luar pembuka (dan jawaban tanya-jawab yang
        // tertutup); jangkar lama `#jadwal` tetap ada.
        $this->assertSame("What's Next", trim($xpath->query('//section[@id="tahap-berikutnya"]//*[@data-judul-inggris]')->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//section[@id="jadwal"] | //*[@data-jadwal-butir]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="tahap-berikutnya"]//*[@id="jadwal"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-judul-inggris][normalize-space()="Key Dates"]')->length);
        $this->assertSame(3, $xpath->query('//section[@id="tahap-berikutnya"]//ol[@data-deret-tahap]/li')->length);
        $isi = implode(' ', array_map(
            static fn (DOMElement $s): string => $s->textContent,
            iterator_to_array($xpath->query('//main/section[not(@id="pembuka" or @id="faq")]')),
        ));
        foreach ($xpath->query('//section[@id="tahap-berikutnya"]//*[@data-tahap-waktu]') as $waktu) {
            $this->assertSame(1, substr_count($isi, trim($waktu->textContent)), 'Tanggal tidak tertulis dua kali: ' . trim($waktu->textContent));
        }

        // Daftar kelompok umur hanya informasi.
        $this->assertSame(1, $xpath->query('//*[@data-sorot-tutup="lomba"]')->length);

        // Jendela keputusan resmi (K200) sekali per jam (K226), dengan skripnya.
        $jendela = $xpath->query('//*[@data-jendela-keputusan]')->item(0);
        $this->assertNotNull($jendela);
        $this->assertSame('jam', $jendela->getAttribute('data-jendela-keputusan'));
        $this->assertSame('dialog', $jendela->getAttribute('role'));
        $this->assertSame('true', $jendela->getAttribute('aria-modal'));
        $this->assertStringContainsString('tidak bisa dikembalikan (refund)', $jendela->textContent);
        $this->assertStringContainsString('digantikan atlet lain', $jendela->textContent);
        $this->assertSame(1, $xpath->query('//*[@data-jendela-keputusan-wa][starts-with(@href, "https://wa.me/")]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/jendela-keputusan")]')->length);
    }

    /**
     * Hari lomba 9 Desember dengan Jadwal menyala dan tanpa isian admin
     * (F16-02, K319 butir 2): kepala Cek Jadwal, Cek Pendaftaran dan Bantuan
     * di Lainnya, hero Cek Jadwal bergaya kuas, menu bawah Beranda, Jadwal, Hasil,
     * Bantuan, Bagikan (K328). Pilihan admin menimpanya.
     */
    public function testHariLombaMenampilkanCekJadwal(): void
    {
        Time::setTestNow('2026-12-09 07:00:00', 'Asia/Jakarta');
        $this->lengkapiPengaturanCek();
        setting('HalamanDepan.tampil_jadwal', true);

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(['cek_jadwal'], array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-kepala-tombol'),
            iterator_to_array($xpath->query('//header//a[@data-kepala-tombol]')),
        ));
        $this->assertSame(site_url('cek-jadwal'), $xpath->query('//header//a[@data-kepala-tombol="cek_jadwal"]')->item(0)?->getAttribute('href'));
        $this->assertSame(['cek_pendaftaran', 'unduhan', 'bantuan', 'tanya', 'bagikan'], array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-lainnya-butir'),
            iterator_to_array($xpath->query('//header//*[@data-menu-lainnya]//*[@data-lainnya-butir]')),
        ));
        $this->assertSame(0, $xpath->query('//header//*[@data-menu-utama]//a[@data-menu-utama-butir="bantuan"]')->length);
        $this->assertSame(1, $xpath->query('//header//*[@data-menu-utama]//a[@data-menu-utama-butir="jadwal"]')->length);

        $hero = $xpath->query('//*[@data-tombol-utama]//a[@data-tombol]');
        $this->assertSame('cek-jadwal', $hero->item(0)?->getAttribute('data-tombol'));
        $this->assertTrue((bool) $hero->item(0)?->hasAttribute('data-utama'));
        $this->assertSame(site_url('cek-jadwal'), $hero->item(0)?->getAttribute('href'));
        $this->assertSame('jadwal', $hero->item(1)?->getAttribute('data-tombol'));

        // Menu bawah ponsel masa lomba (K328): Beranda, Jadwal, Hasil, Bantuan, Bagikan; tanpa Cek Jadwal.
        $this->assertSame(['Beranda', 'Jadwal', 'Hasil', 'Bantuan', 'Bagikan'], array_map(
            static fn (DOMElement $li): string => trim((string) $li->textContent),
            iterator_to_array($xpath->query('//nav[@data-menu-bawah-publik]//li')),
        ));
        $this->assertSame(site_url('jadwal'), $xpath->query('//nav[@data-menu-bawah-publik]//li[2]/a')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('bantuan'), $xpath->query('//nav[@data-menu-bawah-publik]//li[4]/a')->item(0)?->getAttribute('href'));
        $this->assertSame(0, $xpath->query('//nav[@data-menu-bawah-publik]//a[@href="' . site_url('cek-jadwal') . '"]')->length);

        // Laci ponsel: tombol Cek Jadwal, Cek Pendaftaran di daftar bawah.
        $this->assertSame(1, $xpath->query('//*[@data-laci-publik]//a[@href="' . site_url('cek-jadwal') . '"]')->length);
        $this->assertSame(1, $xpath->query('//ul[@data-laci-tambahan]//a[@href="' . site_url('cek-pendaftaran') . '"]')->length);

        // Pilihan admin menimpa: kepala Cek Pendaftaran berlabel sendiri, Bantuan tetap di menu utama, Bagikan disembunyikan.
        setting('HalamanDepan.tombol_kepala', 'cek_pendaftaran');
        setting('HalamanDepan.label_tombol_kepala', 'Cek data sekolah');
        setting('HalamanDepan.menu_bantuan', 'utama');
        setting('HalamanDepan.menu_bagikan', 'sembunyi');

        $xpath  = $this->xpathDari($this->get('/'));
        $tombol = $xpath->query('//header//a[@data-kepala-tombol]');
        $this->assertSame(1, $tombol->length);
        $this->assertSame('Cek data sekolah', trim((string) $tombol->item(0)?->textContent));
        $this->assertSame(site_url('cek-pendaftaran'), $tombol->item(0)?->getAttribute('href'));
        $this->assertSame(1, $xpath->query('//header//*[@data-menu-utama]//a[@data-menu-utama-butir="bantuan"]')->length);
        $this->assertSame(0, $xpath->query('//header//*[@data-lainnya-butir="bagikan"] | //header//*[@data-lainnya-butir="cek_pendaftaran"]')->length);
        $this->assertSame(1, $xpath->query('//header//*[@data-lainnya-butir="cek_jadwal"]')->length, 'Cek Jadwal bukan tombol kepala lagi: ke Lainnya.');
        $this->assertSame(1, $xpath->query('//nav[@data-menu-bawah-publik]//button[@data-buka-bagikan]')->length, 'Bagikan di menu bawah tetap.');
        $this->assertSame(site_url('cek-pendaftaran'), $xpath->query('//nav[@data-menu-bawah-publik]//li[2]/a')->item(0)?->getAttribute('href'));
    }

    public function testKartuTahapHilangSetelahSemuaTahapLewat(): void
    {
        $this->lengkapiPengaturanCek();
        Time::setTestNow('2026-12-13 08:00:00', 'Asia/Jakarta');

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(0, $xpath->query('//*[@id="tahap-berikutnya"]')->length);
        $this->assertSame(['cek'], array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-tombol'),
            iterator_to_array($xpath->query('//*[@data-tombol-utama]//a[@data-tombol]')),
        ));
        $this->assertSame(1, $xpath->query('//*[@data-keadaan="ditutup"]')->length);
    }

    public function testSaatTerbukaTidakAdaSorotanTutupNamunJendelaTetapAda(): void
    {
        $this->lengkapiPengaturanCek();
        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(0, $xpath->query('//*[@data-sorot-tutup or @data-lencana-tutup or @id="tahap-berikutnya"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-tombol="pendaftaran"][@href]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-jendela-keputusan="jam"]')->length, 'Keputusan resmi berlaku juga saat pendaftaran dibuka.');
    }

    public function testPengaturanBelumLengkapTanpaJendela(): void
    {
        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(0, $xpath->query('//*[@data-jendela-keputusan]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/jendela-keputusan")]')->length);
    }

    public function testCekPendaftaranTeksTetapDanJendelaSetiapHasil(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();

        // Tanpa hasil: hanya teks tetap.
        $xpath = $this->xpathDari($this->get('cek-pendaftaran'));
        $tetap = $xpath->query('//*[@data-keputusan-tetap]')->item(0);
        $this->assertNotNull($tetap);
        $this->assertStringContainsString(InfoPeserta::KEPUTUSAN_JUDUL, $tetap->textContent);
        $this->assertStringContainsString('tidak bisa dikembalikan (refund)', $tetap->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-jendela-keputusan]')->length);

        // Dengan hasil: jendela setiap kali, dan pengingat cetak di tiap kartu.
        $hasil = $this->get('cek-pendaftaran?kode=20300001');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(1, $xpath->query('//*[@data-jendela-keputusan="selalu"]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/jendela-keputusan")]')->length);
        $this->assertSame(2, $xpath->query('//article[contains(@class, "cek-kartu")]//*[@data-pengingat-cetak]')->length);
        // Pengingat cukup judul; penjelasan QR dan BIB hanya di Bantuan.
        $this->assertSame(InfoPeserta::CETAK_JUDUL, trim($xpath->query('//*[@data-pengingat-cetak]')->item(0)->textContent));
        $hasil->assertDontSee(InfoPeserta::CETAK_TEKS);
    }

    public function testWizardMenyorotKeadaanTutup(): void
    {
        $this->lengkapiPengaturanCek();

        $hasil = $this->get('pendaftaran');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $sorot = $xpath->query('//*[@data-sorot-tutup="pendaftaran"]')->item(0);
        $this->assertNotNull($sorot);
        $this->assertStringContainsString(InfoPeserta::TUTUP_JUDUL, $sorot->textContent);
        $this->assertSame(1, $xpath->query('.//*[@data-pengingat-cetak]', $sorot)->length);
        $this->assertSame(1, $xpath->query('.//a[contains(@href, "cek-pendaftaran")]', $sorot)->length);
        $this->assertSame(1, $xpath->query('.//a[contains(@href, "#tahap-berikutnya")]', $sorot)->length);
        $this->assertSame(0, $xpath->query('//form[@id="formulir-atlet"]')->length);
        // Lencana putih di atas oranye memakai oranye-600 supaya kontrasnya cukup (K237 butir 5).
        $this->assertSame(0, $xpath->query('//*[contains(@class, "bg-oranye-500")][contains(@class, "text-white")][normalize-space()]')->length);
    }

    public function testBantuanMenampilkanInformasiTerbaru(): void
    {
        $this->lengkapiPengaturanCek();

        $xpath = $this->xpathDari($this->get('bantuan'));
        $info  = $xpath->query('//*[@data-info-terbaru]')->item(0);

        $this->assertNotNull($info);
        $this->assertSame(1, $xpath->query('.//*[@data-sorot-tutup="bantuan"]', $info)->length);
        $this->assertSame(1, $xpath->query('.//*[@data-sorot-tutup="bantuan"]/span[contains(@class, "bg-oranye-600")]', $info)->length, 'Lencana Ditutup memakai oranye-600 (K237 butir 5).');
        $this->assertStringContainsString(InfoPeserta::CETAK_JUDUL, $xpath->query('.//*[@data-pengingat-cetak]', $info)->item(0)->textContent);
        $this->assertStringContainsString('tidak bisa dikembalikan (refund)', $xpath->query('.//*[@data-keputusan-tetap]', $info)->item(0)->textContent);

        // Saat terbuka: tanpa kartu keadaan tutup, pengingat dan keputusan tetap ada.
        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');
        $xpath = $this->xpathDari($this->get('bantuan'));
        $this->assertSame(0, $xpath->query('//*[@data-sorot-tutup]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-info-terbaru]//*[@data-keputusan-tetap]')->length);
    }

    public function testPitaJudulBerilustrasiDitandaiUntukRataKiri(): void
    {
        $this->lengkapiPengaturanCek();

        // Ilustrasi judul G9-09 Cek Pendaftaran (tiruan di folder gambar uji).
        $gambar = imagecreatetruecolor(96, 64);
        ob_start();
        imagewebp($gambar);
        $this->taruhGambarUji('judul/cek-pendaftaran.webp', (string) ob_get_clean());

        $xpath = $this->xpathDari($this->get('cek-pendaftaran'));
        $pita  = $xpath->query('//*[@data-judul-berilustrasi]')->item(0);
        $this->assertNotNull($pita);
        $this->assertStringContainsString('md:text-start', $xpath->query('.//div[contains(@class, "md:flex-1")]', $pita)->item(0)->getAttribute('class'));

        // Halaman depan tetap rata tengah: tidak ada penanda.
        $this->assertSame(0, $this->xpathDari($this->get('/'))->query('//*[@data-judul-berilustrasi]')->length);
    }
}
