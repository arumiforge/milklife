<?php

use App\Libraries\MenuPublik;
use Tests\Support\KirimFormulir;
use Tests\Support\PendaftaranContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman Katalog tampilan (`admin/gaya`) dan tata letak bertampilan baru
 * `publik_tw.php` / `admin_tw.php` (Tahap 9, F9-01, K140, K141): Flowbite Pro
 * (Tailwind) tanpa Bootstrap, JS Flowbite lokal, menu baru, menu bawah ponsel
 * 5 butir (K133).
 *
 * @internal
 */
final class KatalogTampilanTest extends UjiBasisData
{
    use KirimFormulir;
    use PendaftaranContoh;

    public function testKatalogHanyaUntukAdmin(): void
    {
        $this->get('admin/gaya')->assertRedirectTo(site_url('admin/masuk'));
    }

    public function testKatalogMemakaiTataLetakBaru(): void
    {
        $hasil = $this->bukaSebagaiAdmin('admin/gaya');
        $hasil->assertOK();
        $html = (string) $hasil->response()->getBody();

        $this->assertStringContainsString('aset/css/tw.css', $html);
        $this->assertStringContainsString('aset/vendor/flowbite/flowbite.min.js', $html);
        $this->assertStringContainsString('type="module" src="' . base_url('aset/js/adegan-merek.js'), $html);
        $this->assertStringNotContainsString('bootstrap', $html, 'Tata letak baru tidak memuat Bootstrap.');

        $xpath = $this->xpathDari($hasil);
        $this->assertSame('Katalog tampilan', trim($xpath->query('//header//h1')->item(0)->textContent));
        $this->assertGreaterThan(0, $xpath->query('//*[@data-carousel-item]')->length, 'Carousel berindikator.');
        $this->assertGreaterThan(0, $xpath->query('//*[@data-carousel-slide-to]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="menu-laci"]')->length);

        // Gaya editorial F10-05: semua kelas baru tampil di katalog.
        foreach (['judul-tampilan', 'alis', 'tombol-utama-berart', 'pemisah-lintasan', 'bingkai-foto', 'tekstur-kertas'] as $kelas) {
            $this->assertGreaterThan(0, $xpath->query('//*[@data-katalog-editorial]//*[contains(concat(" ", normalize-space(@class), " "), " ' . $kelas . ' ")]')->length, $kelas);
        }
    }

    public function testMenuBawahPonselLimaButir(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/gaya'));
        $butir = $xpath->query('//nav[@aria-label="Menu bawah"]//li/*[self::a or self::button]');

        $label = [];
        foreach ($butir as $a) {
            $label[] = trim($a->textContent);
        }

        // K174 butir 3: Pengaturan menggantikan butir Menu; sidebar dibuka tombol di kepala.
        $this->assertSame(['Dasbor', 'Pendaftaran', 'Atlet', 'Rekap', 'Pengaturan'], $label);
    }

    public function testTataLetakPublikBaruDanMenunya(): void
    {
        setting('Acara.nama', 'Lomba Lari Karangan');

        $html = view('tata_letak/publik_tw');

        $this->assertStringContainsString('Lomba Lari Karangan', $html);
        $this->assertStringContainsString('aset/css/tw.css', $html);
        $this->assertStringNotContainsString('bootstrap', $html);
        $this->assertStringContainsString('href="' . site_url('cek-pendaftaran') . '"', $html);
        $this->assertStringContainsString('Masuk panitia', $html);
        $this->assertNotContains('Daftar', array_column(MenuPublik::tombol(), 'label'), 'Tombol Daftar di kepala hanya saat pendaftaran terbuka.');
    }

    public function testTombolDaftarSaatPendaftaranTerbuka(): void
    {
        $this->bukaPendaftaranUji();

        $label = array_column(MenuPublik::tombol(), 'label');

        $this->assertSame(['Cek Pendaftaran', 'Daftar'], $label);
        // Menu utama F10-07 (K154): Jadwal dan Peserta bersakelar, Hasil hanya setelah ada yang terbit;
        // Unduhan dan Bantuan pindah ke bilah atas.
        $this->assertSame(['Beranda'], array_column(MenuPublik::butir(), 'label'), 'Hasil hanya setelah ada yang terbit.');
        $this->assertSame(['Unduhan', 'Bantuan', 'Masuk panitia'], array_column(MenuPublik::bilahAtas(), 'label'), 'Galeri bersakelar; Tanya Panitia hanya bila nomor WA diisi; Masuk panitia selalu di akhir (F10-08).');
        // Menu bawah K230: Daftar di tengah dan menonjol; Jadwal yang mati diganti Unduhan; Bagikan paling kanan.
        $this->assertSame(['Beranda', 'Cek', 'Daftar', 'Unduhan', 'Bagikan'], array_column(MenuPublik::bawah(), 'label'));
        $this->assertSame([false, false, true, false, false], array_column(MenuPublik::bawah(), 'utama'));
        $this->assertSame([false, false, false, false, true], array_column(MenuPublik::bawah(), 'bagikan'));
    }

    public function testMenuBawahSetelahPendaftaranDitutupDanJadwalMenyala(): void
    {
        $this->bukaPendaftaranUji();
        setting('Pendaftaran.akhir', '2026-01-02 23:59:00');
        setting('HalamanDepan.tampil_jadwal', true);

        // K230: tombol tengah menjadi Hasil dengan tampilan menonjol yang sama.
        // Masa lomba (K328): Jadwal di kiri tombol tengah, Bantuan di kanan, tanpa Cek Jadwal (labelnya terpotong di ponsel).
        $bawah = MenuPublik::bawah();
        $this->assertSame(['Beranda', 'Jadwal', 'Hasil', 'Bantuan', 'Bagikan'], array_column($bawah, 'label'));
        $this->assertSame(site_url('jadwal'), $bawah[1]['alamat']);
        $this->assertSame('calendar-days', $bawah[1]['ikon']);
        $this->assertSame(site_url('bantuan'), $bawah[3]['alamat']);
        $this->assertSame(site_url('hasil'), $bawah[2]['alamat']);
        $this->assertTrue($bawah[2]['utama']);
    }
}
