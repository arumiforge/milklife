<?php

use App\Controllers\Admin\Pengaturan\HalamanDepanController;
use App\Libraries\TombolMenuPublik;
use App\Libraries\Unggahan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Halaman pengaturan isi halaman depan (F2-05): empat gambar, teks, dan
 * pesan WA.
 *
 * @internal
 */
final class PengaturanHalamanDepanTest extends UjiBasisData
{
    use KirimFormulir;
    use UnggahanSementara;

    private const ALAMAT = 'admin/pengaturan/halaman-depan';

    private const EMBED = 'https://www.google.com/maps/embed?pb=!1m18!2sStadion%20Karangan!5e0';

    private const KELAS_TANPA_GAMBAR = '[contains(concat(" ", @class, " "), " tanpa-gambar ")]';

    /**
     * @return array<string, string>
     */
    private static function isianSah(array $ganti = []): array
    {
        return $ganti + [
            'judul'          => 'Ayo ikut Lomba Karangan!',
            'teks'           => "Paragraf pertama.\r\n\r\nParagraf kedua.",
            'footer'         => 'Panitia Lomba Karangan 2026',
            'nomor_wa_tanya' => '+62 812 3456 7890',
            'pesan_tanya'    => 'Halo admin, saya mau bertanya.',
            'pesan_bagikan'  => 'Yuk daftar di http://contoh.test/',
            'peta_embed'     => self::EMBED,
            'peta_tautan'    => 'https://maps.google.com/?q=Stadion+Karangan',
        ];
    }

    public function testTertutupUntukYangBelumMasuk(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
    }

    public function testFormulirTerbukaDenganKotakTanpaGambar(): void
    {
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);
        $hasil->assertOK();
        $hasil->assertSee('Gambar dan logo');

        $xpath = $this->xpathDari($hasil);
        $this->assertSame(1, $xpath->query('//nav[@data-tab-menu="admin/pengaturan/halaman-depan"]//a[@aria-current="page"][contains(., "Halaman depan")]')->length);
        $this->assertSame('multipart/form-data', $xpath->query('//form[@action="' . site_url(self::ALAMAT) . '"]')->item(0)?->getAttribute('enctype'));

        foreach (array_keys(HalamanDepanController::GAMBAR) as $kunci) {
            $this->assertSame(1, $xpath->query('//*[@data-pratinjau="' . $kunci . '"]//*' . self::KELAS_TANPA_GAMBAR)->length, "Kotak tanpa gambar {$kunci}.");
            $this->assertSame(1, $xpath->query('//input[@type="file" and @name="' . $kunci . '"]')->length);
            $this->assertSame(0, $xpath->query('//input[@name="hapus_' . $kunci . '"]')->length);
            $this->assertSame((string) Unggahan::BATAS_GAMBAR, $xpath->query('//input[@name="' . $kunci . '"]')->item(0)?->getAttribute('data-ukuran-maksimal'));
        }

        $this->assertSame('', $xpath->query('//input[@name="judul"]')->item(0)?->getAttribute('value'));
        foreach (['teks', 'footer'] as $kotak) {
            $this->assertSame(1, $xpath->query('//textarea[@name="' . $kotak . '"]')->length);
        }

        // Tombol WA ada di pil Tombol dan menu (F16-09).
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=tombol'));
        $this->assertSame('', $xpath->query('//section[@id="tombol-wa"]//input[@name="nomor_wa_tanya"]')->item(0)?->getAttribute('value'));
        foreach (['pesan_tanya', 'pesan_bagikan'] as $kotak) {
            $this->assertSame(1, $xpath->query('//textarea[@name="' . $kotak . '"]')->length);
        }
    }

    public function testFormulirMenampilkanNilaiTersimpan(): void
    {
        setting('HalamanDepan.judul', 'Judul <Karangan>');
        setting('HalamanDepan.teks', "Baris satu\nBaris dua");
        setting('HalamanDepan.nomor_wa_tanya', '6281234567890');

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));

        $this->assertSame('Judul <Karangan>', $xpath->query('//input[@name="judul"]')->item(0)?->getAttribute('value'));
        $this->assertSame("Baris satu\nBaris dua", $xpath->query('//textarea[@name="teks"]')->item(0)?->textContent);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=tombol'));
        $this->assertSame('0812-3456-7890', $xpath->query('//input[@name="nomor_wa_tanya"]')->item(0)?->getAttribute('value'));
    }

    public function testSimpanBerhasil(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Isi halaman depan tersimpan.');
        $this->assertSame('Ayo ikut Lomba Karangan!', setting('HalamanDepan.judul'));
        $this->assertSame("Paragraf pertama.\n\nParagraf kedua.", setting('HalamanDepan.teks'));
        $this->assertSame('Panitia Lomba Karangan 2026', setting('HalamanDepan.footer'));
        $this->assertSame('6281234567890', setting('HalamanDepan.nomor_wa_tanya'));
        $this->assertSame('Halo admin, saya mau bertanya.', setting('HalamanDepan.pesan_tanya'));
        $this->assertSame('Yuk daftar di http://contoh.test/', setting('HalamanDepan.pesan_bagikan'));
    }

    /**
     * Bagian Tombol dan menu (F16-02, K319): centang Menu Lainnya lama dibaca
     * sekali sebagai pilihan awal, pilihan tersimpan, kunci lama dihapus, dan
     * ringkasan "Yang tampil sekarang".
     */
    public function testTombolDanMenuDariCentangLamaLaluTersimpan(): void
    {
        $dipilih = static fn (DOMXPath $xpath, string $nama): string => (string) $xpath->query('//section[@data-pengaturan-tombol-menu]//select[@name="' . $nama . '"]/option[@selected]')->item(0)?->getAttribute('value');

        // Centang lama Galeri mati = Sembunyi; yang lain Otomatis.
        setting('HalamanDepan.bilah_atas_galeri', false);
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=tombol'));
        $this->assertSame(0, $xpath->query('//*[@data-pengaturan-bilah-atas] | //input[starts-with(@name, "bilah_atas_")]')->length, 'Centang lama diganti tabel butir menu.');
        $this->assertSame('sembunyi', $dipilih($xpath, 'menu_galeri'));
        $this->assertSame('otomatis', $dipilih($xpath, 'menu_unduhan'));
        $this->assertSame('otomatis', $dipilih($xpath, 'tombol_kepala'));
        $this->assertSame(0, $xpath->query('//select[@name="menu_bagikan"]/option[@value="utama"]')->length, 'Bagikan berupa tombol: tanpa Menu utama.');
        $this->assertSame(1, $xpath->query('//select[@name="menu_jadwal"]/option[@value="utama"]')->length);
        $this->assertStringContainsString('halaman Jadwal mati', (string) $xpath->query('//select[@name="tombol_kepala"]/option[@value="cek_jadwal"]')->item(0)?->textContent);
        $ringkasan = $xpath->query('//*[@data-ringkasan-tombol-menu]')->item(0);
        $this->assertNotNull($ringkasan);
        $this->assertSame('Cek Pendaftaran', trim((string) $xpath->query('.//*[@data-ringkasan="kepala"]', $ringkasan)->item(0)?->textContent));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah([
            'tombol_kepala'       => 'cek_jadwal',
            'label_tombol_kepala' => 'Cari jadwal atlet',
            'tombol_hero'         => 'hapus',
            'menu_bantuan'        => 'lainnya',
            'menu_unduhan'        => 'sembunyi',
            'menu_bagikan'        => 'utama',
        ]));

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $this->assertSame('cek_jadwal', setting('HalamanDepan.tombol_kepala'));
        $this->assertSame('Cari jadwal atlet', setting('HalamanDepan.label_tombol_kepala'));
        $this->assertSame('otomatis', setting('HalamanDepan.tombol_hero'), 'Pilihan tidak dikenal menjadi Otomatis.');
        $this->assertSame('lainnya', setting('HalamanDepan.menu_bantuan'));
        $this->assertSame('sembunyi', setting('HalamanDepan.menu_unduhan'));
        $this->assertSame('lainnya', setting('HalamanDepan.menu_bagikan'));
        $this->assertSame('otomatis', setting('HalamanDepan.menu_galeri'), 'Pilihan awal dari centang lama ikut tersimpan seperti yang dikirim.');
        $this->assertTrue(setting('HalamanDepan.bilah_atas_galeri'), 'Kunci lama dihapus: kembali ke bawaan dan tidak dibaca lagi.');

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=tombol'));
        $this->assertSame('cek_jadwal', $dipilih($xpath, 'tombol_kepala'));
        $this->assertSame('Cari jadwal atlet', $xpath->query('//input[@name="label_tombol_kepala"]')->item(0)?->getAttribute('value'));
        $this->assertSame('lainnya', $xpath->query('//tr[@data-butir-menu="bantuan"]/td[@data-tempat-sekarang]')->item(0)?->getAttribute('data-tempat-sekarang'));
        $this->assertSame('sembunyi', $xpath->query('//tr[@data-butir-menu="jadwal"]/td[@data-tempat-sekarang]')->item(0)?->getAttribute('data-tempat-sekarang'), 'Halaman Jadwal mati.');

        // Label terlalu panjang: tidak ada yang tersimpan, isian yang dikirim tetap tampil.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['label_tombol_hero' => str_repeat('a', TombolMenuPublik::BATAS_LABEL + 1), 'menu_peserta' => 'utama']));
        $hasil->assertSee('Label tombol utama pembuka terlalu panjang');
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('true', $xpath->query('//input[@name="label_tombol_hero"]')->item(0)?->getAttribute('aria-invalid'));
        $this->assertSame('utama', $dipilih($xpath, 'menu_peserta'));
        $this->assertSame('otomatis', setting('HalamanDepan.menu_peserta'));
        $this->assertSame('', setting('HalamanDepan.label_tombol_hero'));
    }

    public function testSemuaBolehKosong(): void
    {
        setting('HalamanDepan.judul', 'Judul Lama');

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, array_fill_keys(array_keys(self::isianSah()), ''));

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $this->assertSame('', setting('HalamanDepan.judul'));
        $this->assertSame('', setting('HalamanDepan.nomor_wa_tanya'));
    }

    public function testIsianSalahDitampilkanUlang(): void
    {
        setting('HalamanDepan.judul', 'Judul Lama');

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah([
            'tab'    => 'gambar',
            'judul'  => str_repeat('J', 151),
            'teks'   => str_repeat('t', 2001),
            'footer' => str_repeat('f', 501),
        ]));

        $this->assertIsianSalahDitampilkanUlang($hasil, ['judul', 'teks', 'footer']);
        $hasil->assertSee('Judul terlalu panjang. Persingkat menjadi paling banyak 150 huruf.');
        $hasil->assertSee('Teks pengantar terlalu panjang. Persingkat menjadi paling banyak 2.000 huruf.');
        $this->assertSame('Judul Lama', setting('HalamanDepan.judul'));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah([
            'tab'            => 'tombol',
            'nomor_wa_tanya' => '12345',
            'pesan_tanya'    => str_repeat('p', 1001),
            'pesan_bagikan'  => str_repeat('b', 1001),
        ]));

        $this->assertIsianSalahDitampilkanUlang($hasil, ['nomor_wa_tanya', 'pesan_tanya', 'pesan_bagikan']);
        $hasil->assertSee('Nomor WA belum benar.');
        $this->assertSame('tombol', $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan]')->item(0)?->getAttribute('data-pil-pengaturan'));
    }

    /**
     * Pil (F16-09, K325): setiap pil terbuka lewat `?tab=`, hanya isinya yang
     * dirender, kunci tidak dikenal membuka pil pertama, dan tab membawa
     * jangkar lama untuk `pil-pengaturan.js`.
     */
    public function testSetiapPilTerbuka(): void
    {
        $penanda = [
            'gambar'   => '//section[@id="gambar-logo"]',
            'tombol'   => '//section[@data-pengaturan-tombol-menu] | //section[@id="tombol-wa"]',
            'lomba'    => '//section[@id="bagian-lomba"]//input[@name="tampilkan_biaya"]',
            'carousel' => '//section[@id="carousel"]',
            'peta'     => '//section[@data-pengaturan-peta]',
            'halaman'  => '//section[@id="halaman-peserta"] | //section[@id="halaman-jadwal"]',
        ];

        foreach (array_keys(HalamanDepanController::PIL) as $kunci) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=' . $kunci));

            $this->assertSame($kunci, $xpath->query('//nav[@aria-label="Bagian pengaturan halaman depan"]//a[@aria-current="true"]')->item(0)?->getAttribute('data-pil'));
            $this->assertSame(count(HalamanDepanController::PIL), $xpath->query('//nav[@aria-label="Bagian pengaturan halaman depan"]//a[starts-with(@href, "' . site_url(self::ALAMAT) . '?tab=")]')->length);

            foreach ($penanda as $pil => $bagian) {
                $this->assertSame($pil === $kunci, $xpath->query($bagian)->length > 0, "Pil {$kunci}: bagian {$pil}.");
            }

            $formulir = $xpath->query('//form[@action="' . site_url(self::ALAMAT) . '"]//input[@type="hidden" and @name="tab"]')->item(0);
            $this->assertSame(in_array($kunci, ['gambar', 'tombol', 'lomba', 'peta'], true) ? $kunci : null, $formulir?->getAttribute('value'));
        }

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=tidak-ada'));
        $this->assertSame('gambar', $xpath->query('//*[@data-pil-pengaturan]')->item(0)?->getAttribute('data-pil-pengaturan'));
        $this->assertStringContainsString('carousel', (string) $xpath->query('//a[@data-pil="carousel"]')->item(0)?->getAttribute('data-jangkar-pil'));
        $this->assertSame(1, $xpath->query('//script[contains(@src, "pil-pengaturan")]')->length);
    }

    /**
     * Simpan satu pil hanya mengubah isian pil itu dan kembali ke pil yang sama.
     */
    public function testSimpanSatuPilTidakMengubahPilLain(): void
    {
        setting('HalamanDepan.judul', 'Judul Lama');
        setting('HalamanDepan.tampilkan_biaya', true);
        setting('HalamanDepan.tombol_kepala', 'cek_jadwal');

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'peta', 'peta_embed' => self::EMBED, 'peta_tautan' => '']);

        $hasil->assertRedirectTo(site_url(self::ALAMAT) . '?tab=peta');
        $this->assertSame(self::EMBED, setting('HalamanDepan.peta_embed'));
        $this->assertSame('Judul Lama', setting('HalamanDepan.judul'));
        $this->assertTrue(setting('HalamanDepan.tampilkan_biaya'), 'Sakelar pil Bagian lomba tidak ikut mati.');
        $this->assertSame('cek_jadwal', setting('HalamanDepan.tombol_kepala'));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'lomba']);

        $hasil->assertRedirectTo(site_url(self::ALAMAT) . '?tab=lomba');
        $this->assertFalse(setting('HalamanDepan.tampilkan_biaya'));
        $this->assertSame(self::EMBED, setting('HalamanDepan.peta_embed'));
        $this->assertSame('Judul Lama', setting('HalamanDepan.judul'));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'gambar', 'judul' => 'Judul Baru']);

        $hasil->assertRedirectTo(site_url(self::ALAMAT) . '?tab=gambar');
        $this->assertSame('Judul Baru', setting('HalamanDepan.judul'));
        $this->assertSame('cek_jadwal', setting('HalamanDepan.tombol_kepala'));
    }

    // ---------- Peta lokasi (F10-02) ----------

    public function testPetaBawaanTampilDiFormulir(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=peta'));

        $this->assertStringStartsWith('https://www.google.com/maps/embed?pb=', $xpath->query('//section[@data-pengaturan-peta]//textarea[@name="peta_embed"]')->item(0)?->textContent);
        $this->assertStringContainsString('Supersoccer%20Arena', $xpath->query('//textarea[@name="peta_embed"]')->item(0)?->textContent);
        $this->assertSame('https://maps.google.com/?q=Supersoccer+Arena+Kudus', $xpath->query('//section[@data-pengaturan-peta]//input[@name="peta_tautan"]')->item(0)?->getAttribute('value'));
    }

    public function testPetaTersimpan(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $this->assertSame(self::EMBED, setting('HalamanDepan.peta_embed'));
        $this->assertSame('https://maps.google.com/?q=Stadion+Karangan', setting('HalamanDepan.peta_tautan'));
    }

    public function testKodeIframeUtuhDiambilAlamatnya(): void
    {
        $kode = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!2sStadion%20Karangan&amp;hl=id" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>';

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['peta_embed' => $kode]));

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $this->assertSame('https://www.google.com/maps/embed?pb=!1m18!2sStadion%20Karangan&hl=id', setting('HalamanDepan.peta_embed'));
    }

    public function testPetaBolehKosong(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['peta_embed' => '', 'peta_tautan' => '']));

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $this->assertSame('', setting('HalamanDepan.peta_embed'));
        $this->assertSame('', setting('HalamanDepan.peta_tautan'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function petaSalah(): iterable
    {
        yield 'bukan embed' => ['https://www.google.com/maps/place/Stadion+Karangan', 'maps.google.com/?q=Karangan'];
        yield 'http biasa' => ['http://www.google.com/maps/embed?pb=!1m18', 'http://maps.google.com/?q=Karangan'];
        yield 'asal lain' => ['https://www.google.com.contoh.test/maps/embed?pb=1', 'javascript:alert(1)'];
        yield 'kutip' => ['https://www.google.com/maps/embed?pb="><script>', 'https://maps.google.com/?q="><b>'];
    }

    #[DataProvider('petaSalah')]
    public function testPetaSalahDitolak(string $embed, string $tautan): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['judul' => 'Judul Baru', 'peta_embed' => $embed, 'peta_tautan' => $tautan]));

        $this->assertIsianSalahDitampilkanUlang($hasil, ['peta_embed', 'peta_tautan']);
        $hasil->assertSee('Alamat peta harus alamat embed Google Maps');
        $hasil->assertSee('Tautan buka peta harus alamat web lengkap');
        $this->assertSame('', setting('HalamanDepan.judul'), 'Tidak ada yang tersimpan.');
        $this->assertStringContainsString('Supersoccer', (string) setting('HalamanDepan.peta_embed'));
    }

    public function testTokenCsrfWajib(): void
    {
        $this->assertTokenCsrfWajib(self::ALAMAT, self::isianSah());
        $this->assertSame('', setting('HalamanDepan.judul'));
    }

    public function testUnggahSemuaGambar(): void
    {
        $this->siapkanBerkas('gambar_kepala', 'kepala.jpg', self::isiJpg());
        $this->siapkanBerkas('logo_persegi', 'persegi.png', self::isiPng());
        $this->siapkanBerkas('logo_persegi_panjang', 'panjang.webp', self::isiWebp());
        $this->siapkanBerkas('logo_djarum', 'djarum.png', self::isiPng());

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $jalur = [];
        foreach (array_keys(HalamanDepanController::GAMBAR) as $kunci) {
            $jalur[$kunci] = (string) setting('HalamanDepan.' . $kunci);
            $this->assertMatchesRegularExpression('#^unggahan/halaman-depan/[a-f0-9]{32}\.(jpg|png|webp)$#', $jalur[$kunci]);
        }
        $this->assertStringEndsWith('.jpg', $jalur['gambar_kepala']);
        $this->assertStringEndsWith('.webp', $jalur['logo_persegi_panjang']);
        $this->assertCount(4, $this->isiFolderUnggahan());

        // Pratinjau tampil, dengan pilihan hapus.
        service('superglobals')->setFilesArray([]);
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        foreach ($jalur as $kunci => $j) {
            $this->assertSame(1, $xpath->query('//*[@data-pratinjau="' . $kunci . '"]//img[@src="' . base_url($j) . '"]')->length, "Pratinjau {$kunci}.");
            $this->assertSame(1, $xpath->query('//input[@name="hapus_' . $kunci . '"][@data-konfirmasi-centang]')->length);
        }
        $this->assertSame(0, $xpath->query('//*' . self::KELAS_TANPA_GAMBAR)->length);
    }

    public function testGantiDanHapusGambar(): void
    {
        $this->siapkanBerkas('gambar_kepala', 'kepala.png', self::isiPng());
        $this->siapkanBerkas('logo_djarum', 'djarum.png', self::isiPng());
        $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());
        $kepalaLama = (string) setting('HalamanDepan.gambar_kepala');
        $djarumLama = (string) setting('HalamanDepan.logo_djarum');

        service('superglobals')->setFilesArray([]);
        $this->siapkanBerkas('gambar_kepala', 'kepala-baru.jpg', self::isiJpg());
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['hapus_logo_djarum' => '1', 'hapus_logo_persegi' => '1']));

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $kepalaBaru = (string) setting('HalamanDepan.gambar_kepala');
        $this->assertNotSame($kepalaLama, $kepalaBaru);
        $this->assertSame('', setting('HalamanDepan.logo_djarum'));
        $this->assertSame('', setting('HalamanDepan.logo_persegi'));
        $this->assertSame([$kepalaBaru], $this->isiFolderUnggahan(), 'Berkas lama yang diganti dan dihapus sudah dibuang.');
        $this->assertNotContains($djarumLama, $this->isiFolderUnggahan());
    }

    public function testSimpanTanpaMemilihGambarTidakMengubahGambar(): void
    {
        $this->siapkanBerkas('logo_persegi', 'persegi.png', self::isiPng());
        $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());
        $jalur = (string) setting('HalamanDepan.logo_persegi');

        service('superglobals')->setFilesArray([]);
        $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['judul' => 'Judul Baru']));

        $this->assertSame($jalur, setting('HalamanDepan.logo_persegi'));
        $this->assertSame([$jalur], $this->isiFolderUnggahan());
    }

    public function testUnggahanDitolakTidakMenyimpanApaPun(): void
    {
        setting('HalamanDepan.judul', 'Judul Lama');

        $this->siapkanBerkas('gambar_kepala', 'kepala.png', self::isiPng());
        $this->siapkanBerkas('logo_persegi', 'persegi.png', self::isiPdf());
        $this->siapkanBerkas('logo_djarum', 'djarum.png', '', UPLOAD_ERR_INI_SIZE);

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['logo_persegi', 'logo_djarum']);
        $hasil->assertSee('Logo persegi: Jenis gambar tidak bisa dipakai.');
        $hasil->assertSee('Logo Bakti Olahraga Djarum Foundation: Ukuran gambar terlalu besar.');
        $hasil->assertSee('Gambar kepala yang tadi dipilih belum tersimpan');
        $this->assertSame('Judul Lama', setting('HalamanDepan.judul'));
        $this->assertSame('', setting('HalamanDepan.gambar_kepala'));
        $this->assertSame([], $this->isiFolderUnggahan());
    }

    public function testGambarKosongDitolak(): void
    {
        $this->siapkanBerkas('logo_persegi_panjang', 'panjang.png', '');
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['logo_persegi_panjang']);
        $this->assertSame([], $this->isiFolderUnggahan());
    }
}
