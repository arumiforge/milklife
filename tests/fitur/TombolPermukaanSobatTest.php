<?php

use App\Libraries\KelasTombol;
use CodeIgniter\Config\Services;
use CodeIgniter\I18n\Time;
use Tests\Support\CekDataPendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * F15-31 (K300 butir 1, 2, 3, 5; K308; K311; K313): tombol bersudut tanpa
 * kuas kecuali pembuka halaman depan, gradasi blok biru, placeholder satu
 * baris, Sobat tidak menutupi isi dan kaki, banner aplikasi hanya di bawah lg.
 *
 * @internal
 */
final class TombolPermukaanSobatTest extends UjiBasisData
{
    use CekDataPendaftaran;
    use KirimFormulir;

    protected function setUp(): void
    {
        parent::setUp();

        // Sesudah pendaftaran ditutup (`lengkapiPengaturanCek()`), sebelum lomba.
        Time::setTestNow('2026-12-02 10:00:00', 'Asia/Jakarta');
        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    public function testKuasHanyaDiTombolPembukaHalamanDepan(): void
    {
        $this->lengkapiPengaturanCek();

        $xpath = $this->xpathDari($this->get('/'));
        $kuas  = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " tombol-kuas ")]');
        $this->assertGreaterThan(0, $kuas->length);
        $this->assertSame($kuas->length, $xpath->query('//section[@id="pembuka"]//*[@data-tombol-utama]//a[@data-utama][contains(@class, "tombol-kuas")]')->length, 'Kuas hanya tombol utama pembuka.');

        // Tombol utama pembuka tetap berlatar penuh oranye bila gambar kuas gagal (K226).
        $this->assertStringContainsString(KelasTombol::ORANYE, $kuas->item(0)->getAttribute('class'));

        // Tombol kedua di latar putih berkisi (F15-40): putih bergaris abu-abu tipis.
        $kedua = $xpath->query('//*[@data-tombol-utama]//a[@data-tombol][not(@data-utama)]')->item(0);
        $this->assertNotNull($kedua);
        $this->assertStringContainsString('border-gray-200', $kedua->getAttribute('class'));
        $this->assertStringContainsString('bg-white', $kedua->getAttribute('class'));
        $this->assertStringNotContainsString('backdrop-blur', $kedua->getAttribute('class'));

        foreach (['bantuan', 'unduhan', 'cek-pendaftaran', 'hasil', 'pendaftaran'] as $alamat) {
            $this->assertStringNotContainsString('tombol-kuas', (string) $this->get($alamat)->getBody(), $alamat);
        }
    }

    public function testKomponenTombolBersudutDanGayaKuas(): void
    {
        $utama = komponen('tombol', ['label' => 'Unduh']);
        $this->assertStringContainsString('rounded-[10px]', $utama);
        $this->assertStringContainsString('min-h-11', $utama);
        $this->assertStringNotContainsString('tombol-kuas', $utama);

        $this->assertStringContainsString('tombol-utama-berart tombol-berart-oranye focus:ring-oranye-300 tombol-kuas', komponen('tombol', ['label' => 'Cek', 'varian' => 'oranye', 'gaya' => 'kuas']));
        $this->assertStringNotContainsString('tombol-kuas', komponen('tombol', ['label' => 'Batal', 'varian' => 'kedua', 'gaya' => 'kuas']), 'Kuas hanya untuk varian berlatar penuh.');
        $this->assertStringContainsString('hover:bg-gray-100', komponen('tombol', ['label' => 'Batal', 'varian' => 'hantu']));

        foreach (['KECIL', 'SEDANG', 'BESAR'] as $ukuran) {
            $this->assertMatchesRegularExpression('/\bmin-h-(11|12)\b/', constant(KelasTombol::class . '::' . $ukuran), 'Paling sedikit 44 px (K247).');
        }

        // Wizard JS memakai sudut yang sama.
        $this->assertStringContainsString("gap-2 rounded-[10px] text-center", (string) file_get_contents(FCPATH . 'aset/js/pendaftaran/dasar.js'));

        // Kuas di CSS hanya untuk `.tombol-kuas`; tombol berart biasa berlatar biru tua penuh.
        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');
        $this->assertDoesNotMatchRegularExpression('/\.ada-kuas-tombol-(biru|oranye) \.tombol-utama-berart(?!\.tombol-kuas)/', $css);
        $this->assertMatchesRegularExpression('/\.tombol-utama-berart \{\s*background-color: var\(--color-primary-900\);/', $css);
    }

    public function testGradasiBiruPadaPermukaanBesar(): void
    {
        $this->lengkapiPengaturanCek();

        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');
        $this->assertMatchesRegularExpression('/@utility latar-gradasi-biru \{\s*background-color: #021F7B;\s*background-image: linear-gradient\(160deg, #021F7B 0%, #123C9C 55%, #1F6FC0 100%\);/', $css);
        // Kaki putih, baris bawah dan kapsul kepala bergradasi biru (K318).
        $this->assertMatchesRegularExpression('/\.kaki-publik \{\s*@apply border-t border-gray-200 bg-white /', $css);
        $this->assertMatchesRegularExpression('/\.kaki-bawah \{\s*@apply latar-gradasi-biru /', $css);
        $this->assertMatchesRegularExpression('/\.kepala-bilah::before \{\s*@apply latar-gradasi-biru;/', $css);
        $this->assertMatchesRegularExpression('/\.kepala-publik\[data-kapsul\] \.kepala-bilah::before \{\s*opacity: 1;/', $css);

        $beranda = $this->xpathDari($this->get('/'));
        // Pita fakta tenang (F15-40): Ditutup cukup berupa teks abu-abu, tanpa kotak bergradasi.
        $this->assertSame(1, $beranda->query('//*[@data-keadaan="ditutup"]')->length);
        $this->assertSame(0, $beranda->query('//*[@data-pembuka-info]//*[contains(@class, "latar-gradasi-biru")]')->length);
        $this->assertSame(1, $beranda->query('//body[contains(@class, "bg-slate-50")]')->length, 'Latar halaman publik abu-abu sangat muda.');

        $bantuan = $this->xpathDari($this->get('bantuan'));
        $this->assertSame(1, $bantuan->query('//*[@data-sorot-tutup="bantuan"][contains(@class, "latar-gradasi-biru")]')->length);
        $this->assertSame(1, $bantuan->query('//footer[@data-kaki-publik][contains(@class, "kaki-publik")]')->length);

        $daftar = $this->xpathDari($this->get('pendaftaran'));
        $this->assertSame(1, $daftar->query('//*[@data-sorot-tutup="pendaftaran"]/*[contains(@class, "latar-gradasi-biru")]')->length);

        // Tombol tidak bergradasi.
        $this->assertStringNotContainsString('latar-gradasi', KelasTombol::UTAMA . KelasTombol::ORANYE);
    }

    public function testPlaceholderSatuBarisDanSingkat(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');
        $this->assertMatchesRegularExpression('/input:placeholder-shown \{\s*text-overflow: ellipsis;/', $css);
        $this->assertMatchesRegularExpression('/::placeholder \{\s*white-space: nowrap;\s*overflow: hidden;\s*text-overflow: ellipsis;/', $css);
        $this->assertMatchesRegularExpression('/textarea:placeholder-shown \{\s*white-space: nowrap;\s*overflow: hidden;\s*text-overflow: ellipsis;/', $css);

        setting('HalamanDepan.tampil_peserta', true);
        $this->db->table('faq')->insert(['kategori' => 'sebelum', 'pertanyaan' => 'Pertanyaan karangan?', 'jawaban' => 'Jawaban karangan.', 'urutan' => 1, 'aktif' => 1]);
        $placeholder = [];

        foreach (['peserta' => 'cari-peserta', 'bantuan' => 'cari-bantuan'] as $alamat => $id) {
            $isian = $this->xpathDari($this->get($alamat))->query('//input[@id="' . $id . '"]')->item(0);
            $this->assertNotNull($isian, $alamat);
            $placeholder[$alamat] = $isian->getAttribute('placeholder');
            $this->assertLessThanOrEqual(30, mb_strlen($placeholder[$alamat]), 'Sekitar 28 huruf, muat utuh di ponsel 360 px (K308): ' . $placeholder[$alamat]);
        }

        $babak = (string) file_get_contents(APPPATH . 'Views/admin/hasil/babak.php');
        $this->assertStringNotContainsString('placeholder="Boleh kosong, misalnya', $babak);
        $this->assertStringContainsString('Lokasi (boleh kosong)', $babak);
        $this->assertStringNotContainsString('Kosongkan bila tidak diganti."\'', (string) file_get_contents(APPPATH . 'Views/admin/pengaturan/cadangan.php'));
    }

    public function testSobatTidakMenutupiIsiDanKaki(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');
        $this->assertMatchesRegularExpression('/body:has\(\.tombol-asisten\) #isi \{\s*padding-bottom: 4\.5rem;/', $css);
        $this->assertMatchesRegularExpression('/\.tombol-asisten\[data-dekat-kaki\]:not\(\[aria-expanded="true"\], :focus-visible\) \{\s*opacity: 0;\s*visibility: hidden;/', $css);
        $this->assertMatchesRegularExpression('/\.tombol-asisten \{\s*bottom: calc\(1\.5rem \+ env\(safe-area-inset-bottom\)\);/', $css);

        $muat = (string) file_get_contents(FCPATH . 'aset/js/asisten-muat.js');
        $this->assertStringContainsString('IntersectionObserver', $muat);
        $this->assertStringContainsString("querySelector('[data-kaki-publik]')", $muat);
        $this->assertStringContainsString("toggleAttribute('data-dekat-kaki'", $muat);

        $tampilan = (string) file_get_contents(APPPATH . 'Views/tata_letak/_asisten.php');
        $this->assertMatchesRegularExpression('/class="tombol-asisten fixed end-6 [^"]*\bsize-12\b[^"]*\blg:size-14\b/', $tampilan, '48 px di ponsel, 56 px di lg, 24 px dari kanan.');
    }

    public function testBannerAplikasiHanyaDiBawahLg(): void
    {
        $this->lengkapiPengaturanCek();

        $xpath  = $this->xpathDari($this->get('/'));
        $banner = $xpath->query('//*[@data-banner-aplikasi]')->item(0);
        $this->assertNotNull($banner);
        $this->assertContains('lg:hidden', explode(' ', $banner->getAttribute('class')));
        $this->assertStringContainsString('rounded-[10px]', $xpath->query('.//button[@data-banner-pasang]', $banner)->item(0)->getAttribute('class'));
        // Butir Pasang aplikasi di menu Lainnya tetap.
        $this->assertSame(1, $xpath->query('//*[@data-menu-lainnya]//button[@data-pasang-aplikasi]')->length);

        $js = (string) file_get_contents(FCPATH . 'aset/js/aplikasi.js');
        $this->assertStringContainsString("matchMedia('(min-width: 64rem)')", $js);
        $this->assertStringContainsString('!(layarLebar && layarLebar.matches)', $js);

        $this->assertFileDoesNotExist(APPPATH . 'Views/tata_letak/_ajakan_aplikasi.php');
    }

    public function testKeteranganTerlipatNadaTerang(): void
    {
        $html = view('seri/_keterangan', ['isi' => '<p>Contoh.</p>', 'nada' => 'terang'], ['saveData' => false]);
        $this->assertStringContainsString('text-primary-100', $html);
        $this->assertStringNotContainsString(' open', $html);
    }
}
