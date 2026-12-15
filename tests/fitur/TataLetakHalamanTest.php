<?php

use App\Filters\ProsesBerkasFilter;
use App\Libraries\Panel\MenuAdmin;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Tata letak publik, admin, dan polos yang jadi (F1-05), beserta komponen
 * "tanpa gambar" dan bilah kemajuan. Sejak F2-02 nama dan data acara diambil
 * dari pengaturan, jadi uji yang memeriksanya mengisi pengaturan lebih dulu.
 * Dasbor membaca tabel pendaftaran, jadi kelas ini memakai `UjiBasisData`
 * (basis data dimigrasi ulang tiap uji) supaya keadaan kosongnya tidak
 * bergantung pada sisa data uji lain.
 *
 * @internal
 */
final class TataLetakHalamanTest extends UjiBasisData
{
    use FeatureTestTrait;

    /**
     * Kelompok menu samping panel admin (rencana Tahap 9, F9-14), dibaca dari
     * `App\Libraries\Panel\MenuAdmin` supaya butir menu baru tidak perlu
     * mengubah uji ini (K212): label per kelompok.
     *
     * @return array<string, list<string>>
     */
    private static function menuSamping(): array
    {
        return array_map(
            static fn (array $butir): array => array_column($butir, 'label'),
            MenuAdmin::kelompok(),
        );
    }

    /**
     * Alamat semua anggota butir (tab dan anak, selain halaman butir itu
     * sendiri) di menu samping, urut seperti di sidebar (F15-37).
     *
     * @return list<string>
     */
    private static function anakMenuSamping(): array
    {
        $anak = [];

        foreach (MenuAdmin::semuaButir() as $butir) {
            foreach (MenuAdmin::anggota($butir) as $a) {
                if ($a['alamat'] !== $butir['alamat']) {
                    $anak[] = $a['alamat'];
                }
            }
        }

        return $anak;
    }

    // ---------- Publik ----------

    public function testHalamanDepanMemakaiTataLetakPublikBaru(): void
    {
        $this->isiDataAcara();

        $hasil = $this->get('/');
        $hasil->assertOK();

        $html  = $hasil->getBody();
        $xpath = $this->xpath($html);

        // Tata letak baru (F9-03): Tailwind dan Flowbite, tanpa Bootstrap.
        $this->assertSame(1, $xpath->query('//header[@data-kepala-publik]')->length);
        $this->assertSame(1, $xpath->query('//header//nav[@aria-label="Menu utama"]')->length);
        $this->assertSame(1, $xpath->query('//main[@id="isi"]')->length);
        $this->assertSame(1, $xpath->query('//a[@href="#isi"][contains(., "Lompat ke isi")]')->length);
        $this->assertSame(1, $xpath->query('//link[@rel="stylesheet"][contains(@href, "aset/css/tw.css")]')->length);
        $this->assertSame(0, $xpath->query('//link[contains(@href, "bootstrap")] | //script[contains(@src, "bootstrap")]')->length, 'Bootstrap tidak dimuat.');
        $this->assertSame(1, $xpath->query('//script[contains(@src, "vendor/flowbite/flowbite.min.js")]')->length);

        // Kepala logo tengah (K310): hanya logo bertautan ke Beranda; tanpa berkas logo nama acara
        // sebagai teks. Tanpa tulisan seri dan tanpa bilah utilitas biru (F15-30).
        $merek = $xpath->query('//header//a[@data-merek]')->item(0);
        $this->assertNotNull($merek);
        $this->assertSame(site_url('/'), $merek->getAttribute('href'));
        $this->assertSame('MilkLife Athletics Challenge', $this->teks($merek) !== '' ? $this->teks($merek) : $xpath->query('.//img', $merek)->item(0)?->getAttribute('alt'));
        $this->assertSame(0, $xpath->query('//*[@data-bilah-atas] | //header//*[@data-kepala-seri] | //header//*[@data-lencana-tutup]')->length);
        $this->assertSame(1, $xpath->query('//div[@data-penanda-kepala]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/kepala-publik.js")]')->length);
        $this->assertStringContainsString('ada-kepala-publik', $xpath->query('//body')->item(0)->getAttribute('class'));

        // Kaki (K318): tanpa nama acara dan seri; hak cipta dan teks kaki admin di baris bawah.
        $this->assertSame(0, $xpath->query('//footer//*[@data-kaki-nama or @data-kaki-seri]')->length);
        $this->assertSame('© 2026 MilkLife Athletics Challenge', $this->teks($xpath->query('//footer//*[@data-kaki-bawah]//*[@data-kaki-hak-cipta]')->item(0)));
        $this->assertSame('MilkLife Athletics Challenge 2026', $this->teks($xpath->query('//footer//*[@data-kaki-bawah]//*[@data-kaki-teks]')->item(0)));

        // Kepala halaman depan (rinciannya di HalamanDepanKepalaTest).
        $this->assertSame(1, $xpath->query('//main//h1')->length, 'Halaman depan punya tepat satu h1.');
        $hasil->assertSee('Pendaftaran sedang disiapkan.');
        $hasil->assertSee('Seri 2 – 2026');
        // Di ponsel lokasi disingkat SSA (K179); nama lengkap tetap ada untuk layar lebar dan pembaca layar.
        $this->assertStringStartsWith('Hari lomba 9–12 Desember 2026 Lokasi', $this->teks($xpath->query('//*[@data-pembuka-waktu]')->item(0)));
        $this->assertStringEndsWith('Supersoccer Arena, Kudus', $this->teks($xpath->query('//*[@data-pembuka-waktu]')->item(0)));
        $this->assertSame(1, $xpath->query('//main/section[@id="pembuka"]')->length);
    }

    /**
     * Tata letak lama Bootstrap (publik, admin, polos) dan potongannya dilepas
     * setelah semua halaman pindah ke Tailwind (F9-17); tidak ada view yang
     * masih memakainya.
     */
    public function testTataLetakLamaDilepas(): void
    {
        foreach (['tata_letak/publik', 'tata_letak/admin', 'tata_letak/polos', 'tata_letak/_menu_admin', 'tata_letak/_pesan_publik', 'tata_letak/_tanpa_gambar', 'admin/_pesan', 'admin/_galat_isian', 'admin/_jejak'] as $view) {
            $this->assertFileDoesNotExist(APPPATH . 'Views/' . $view . '.php', $view);
        }

        $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views', FilesystemIterator::SKIP_DOTS));

        foreach ($berkas as $b) {
            if ($b->getExtension() !== 'php') {
                continue;
            }
            $isi = (string) file_get_contents($b->getPathname());
            $this->assertDoesNotMatchRegularExpression("#extend\\('tata_letak/(publik|admin|polos)'\\)#", $isi, $b->getPathname());
            $this->assertDoesNotMatchRegularExpression('#\\bbi bi-|bootstrap|data-bs-#', $isi, $b->getPathname());
        }
    }

    /**
     * Tata letak publik memuat bilah muat, jendela konfirmasi (K89) lewat
     * halaman contoh, dan skrip halaman paling akhir.
     */
    public function testTataLetakPublikHalamanContoh(): void
    {
        $this->isiDataAcara();

        $html  = $this->renderDiAlamat('unduhan', 'Tests\Support\Views\contoh_publik');
        $xpath = $this->xpath($html);

        $this->assertSame(1, $xpath->query('//main[@id="isi"]//p[@id="isi-contoh"]')->length);
        $this->assertSame(1, $xpath->query('//header//nav')->length);
        $this->assertSame(1, $xpath->query('//footer')->length);
        $this->assertSame(0, $xpath->query('//link[contains(@href, "bootstrap")] | //script[contains(@src, "bootstrap")]')->length);
        $this->assertGreaterThan(strpos($html, aset('js/kemajuan.js')), strpos($html, '<script id="skrip-contoh">'));
    }

    public function testMenuPublikBaru(): void
    {
        $butir = function (string $alamat): array {
            $hasil = [];

            foreach ($this->xpath($this->get($alamat)->getBody())->query('//nav[@aria-label="Menu utama"]//ul/li/a') as $tautan) {
                $hasil[$this->teks($tautan)] = $tautan;
            }

            return $hasil;
        };

        // Menu utama kepala (K310): Beranda, Jadwal, Hasil, Peserta, Bantuan (yang mati tidak tampil).
        $depan = $butir('/');
        $this->assertSame(['Beranda', 'Bantuan'], array_keys($depan));
        $this->assertSame('page', $depan['Beranda']->getAttribute('aria-current'));

        setting('HalamanDepan.tampil_jadwal', true);
        setting('HalamanDepan.tampil_peserta', true);
        $jadwal = $butir('jadwal');
        $this->assertSame(['Beranda', 'Jadwal', 'Peserta', 'Bantuan'], array_keys($jadwal));
        $this->assertSame('page', $jadwal['Jadwal']->getAttribute('aria-current'));
        $this->assertFalse($jadwal['Beranda']->hasAttribute('aria-current'));
    }

    /**
     * Menu Lainnya kepala (K310, F15-30): butir pilihan admin (dulu bilah atas
     * K154) tanpa Bantuan dan Masuk panitia, lalu Bagikan; Masuk panitia dan
     * media sosial di kaki halaman (K300 butir 4).
     */
    public function testMenuLainnyaDanKakiPublik(): void
    {
        setting('HalamanDepan.nomor_wa_tanya', '6281234567890');
        setting('Galeri.tampil', true);
        db_connect()->table('tautan')->insertBatch([
            ['jenis' => 'media_sosial', 'label' => 'Instagram Karangan', 'nilai' => 'https://instagram.com/lomba_karangan', 'urutan' => 1],
            ['jenis' => 'narahubung', 'label' => 'Budi Karangan', 'nilai' => '081234567890', 'urutan' => 1],
        ]);

        $xpath  = $this->xpath($this->get('unduhan')->getBody());
        $tombol = $xpath->query('//header//button[@data-buka-lainnya]')->item(0);
        $this->assertNotNull($tombol);
        $this->assertSame('false', $tombol->getAttribute('aria-expanded'));
        $this->assertSame('menu-lainnya', $tombol->getAttribute('aria-controls'));
        $panel = $xpath->query('//header//*[@id="menu-lainnya"][@data-menu-lainnya]')->item(0);
        $this->assertNotNull($panel);
        $this->assertTrue($panel->hasAttribute('hidden'));
        $this->assertSame(['unduhan', 'galeri', 'tanya', 'bagikan'], array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-lainnya-butir'),
            iterator_to_array($xpath->query('.//*[@data-lainnya-butir]', $panel)),
        ));
        $this->assertSame('page', $xpath->query('.//a[@data-lainnya-butir="unduhan"]', $panel)->item(0)?->getAttribute('aria-current'));
        $tanya = $xpath->query('.//a[@data-lainnya-butir="tanya"]', $panel)->item(0);
        $this->assertStringStartsWith('https://wa.me/6281234567890', (string) $tanya?->getAttribute('href'));
        $this->assertSame('_blank', $tanya?->getAttribute('target'));
        $this->assertSame(1, $xpath->query('.//button[@data-pasang-aplikasi]', $panel)->length);

        // Kepala: Cek Pendaftaran, tanpa Masuk panitia dan media sosial.
        $this->assertSame(1, $xpath->query('//header//a[@data-kepala-tombol][@href="' . site_url('cek-pendaftaran') . '"]')->length);
        $this->assertSame(0, $xpath->query('//header//a[@href="' . site_url('admin/masuk') . '"] | //header//a[@href="https://instagram.com/lomba_karangan"]')->length);

        // Kaki: Masuk panitia, media sosial, narahubung WA; laci tetap berisi Masuk panitia dan media sosial.
        $this->assertSame(1, $xpath->query('//footer//a[@data-kaki-masuk][@href="' . site_url('admin/masuk') . '"]')->length);
        $this->assertSame(1, $xpath->query('//footer//ul[@data-kaki-sosial]//a[@href="https://instagram.com/lomba_karangan"]')->length);
        $this->assertSame(1, $xpath->query('//footer//ul[@data-kaki-kontak]//a[@href="https://wa.me/6281234567890"]')->length);
        // Tautan kaki hanya Sobat, Pasang aplikasi, dan Masuk panitia (K318): tanpa menu dan isi Lainnya.
        $this->assertSame(0, $xpath->query('//footer//ul[@data-kaki-tautan]//a[@href="' . site_url('galeri') . '"]')->length);
        $this->assertSame(1, $xpath->query('//ul[@data-laci-tambahan]//a[@href="' . site_url('admin/masuk') . '"]')->length);
        $this->assertSame(1, $xpath->query('//ul[@data-laci-sosial]//a[@href="https://instagram.com/lomba_karangan"]')->length, 'Media sosial juga di laci.');

        // Butir yang tidak dicentang admin hilang dari menu Lainnya, laci, dan kaki.
        setting('HalamanDepan.bilah_atas_unduhan', false);
        setting('HalamanDepan.bilah_atas_tanya', false);
        $xpath = $this->xpath($this->get('/')->getBody());
        $this->assertSame(0, $xpath->query('//*[@data-lainnya-butir="unduhan"] | //*[@data-lainnya-butir="tanya"]')->length);
        $this->assertSame(1, $xpath->query('//a[@data-lainnya-butir="galeri"]')->length);
        $this->assertSame(0, $xpath->query('//ul[@data-laci-tambahan]//a[@href="' . site_url('unduhan') . '"]')->length);
        $this->assertSame(0, $xpath->query('//footer//a[@href="' . site_url('unduhan') . '"]')->length);
    }

    /**
     * Salin ID pendaftaran sekali klik (F10-08): skrip, templat ikon, dan pesan
     * "tersalin" ada di tata letak publik (contoh ID di keterangan Cek: `CekPendaftaranTest`).
     */
    /**
     * Kaki putih empat kolom (F16-01, K318 butir 2 dan 3): media sosial,
     * Tautan (Sobat bila asisten tampil, Pasang aplikasi, Masuk panitia),
     * Kontak, logo Djarum; kolom kosong tidak ditulis; hak cipta dan teks kaki
     * admin di baris bawah bergradasi biru.
     */
    public function testKakiEmpatKolomDanTautanSobat(): void
    {
        // Tanpa media sosial, narahubung, dan logo Djarum: hanya Tautan.
        $xpath = $this->xpath($this->get('unduhan')->getBody());
        $this->assertSame(['tautan'], $this->kolomKaki($xpath));
        $this->assertSame('1', $xpath->query('//footer//*[@data-kaki-kisi]')->item(0)?->getAttribute('data-kaki-kisi'));

        // Logo Djarum bawaan menambah satu kolom.
        $this->taruhGambarUji('logo-djarum.png', (string) file_get_contents(ROOTPATH . 'sumber/logo/logo-djarum-foundation.png'));
        $xpath = $this->xpath($this->get('unduhan')->getBody());
        $this->assertSame(['tautan', 'logo'], $this->kolomKaki($xpath));
        $this->assertSame('2', $xpath->query('//footer//*[@data-kaki-kisi]')->item(0)?->getAttribute('data-kaki-kisi'));

        db_connect()->table('tautan')->insertBatch([
            ['jenis' => 'media_sosial', 'label' => 'Instagram Karangan', 'nilai' => 'https://instagram.com/lomba_karangan', 'urutan' => 1],
            ['jenis' => 'narahubung', 'label' => 'Budi Karangan', 'nilai' => '081234567890', 'urutan' => 1],
        ]);

        // Sobat mati: Tautan hanya Pasang aplikasi (tersembunyi sampai aplikasi.js menampilkannya) dan Masuk panitia.
        $xpath = $this->xpath($this->get('unduhan')->getBody());
        $this->assertSame(['sosial', 'tautan', 'kontak', 'logo'], $this->kolomKaki($xpath));
        $kisi = $xpath->query('//footer//*[@data-kaki-kisi]')->item(0);
        $this->assertStringContainsString('lg:grid-cols-4', (string) $kisi?->getAttribute('class'));
        $this->assertSame(1, $xpath->query('//footer[contains(@class, "kaki-publik")]//*[@data-kaki-kolom="sosial"]//a[@href="https://instagram.com/lomba_karangan"]')->length);
        $this->assertSame(1, $xpath->query('//footer//*[@data-kaki-kolom="kontak"]//a[starts-with(@href, "https://wa.me/6281234567890")]')->length);
        $this->assertSame(1, $xpath->query('//footer//*[@data-kaki-kolom="logo"]/img[@data-kaki-logo]')->length);
        $this->assertSame(0, $xpath->query('//footer//*[@data-kaki-kolom="logo"]//span[contains(@class, "bg-white")]')->length, 'Logo tanpa kapsul putih.');
        $tautan = $xpath->query('//footer//ul[@data-kaki-tautan]')->item(0);
        $this->assertNotNull($tautan);
        $this->assertSame(0, $xpath->query('.//*[@data-kaki-sobat]', $tautan)->length);
        $this->assertSame(1, $xpath->query('./li[@hidden][@data-butir-aplikasi="pasang"]/button[@data-pasang-aplikasi]', $tautan)->length);
        $this->assertSame(1, $xpath->query('./li/a[@data-kaki-masuk]', $tautan)->length);
        $this->assertSame(2, $xpath->query('./li', $tautan)->length, 'Hanya Pasang aplikasi dan Masuk panitia.');

        // Baris bawah: hak cipta di kiri, teks kaki admin di kanan.
        $bawah = $xpath->query('//footer/*[@data-kaki-bawah][contains(@class, "kaki-bawah")]')->item(0);
        $this->assertNotNull($bawah);
        $this->assertSame(['data-kaki-hak-cipta', 'data-kaki-teks'], array_map(
            static fn (DOMElement $p): string => $p->hasAttribute('data-kaki-hak-cipta') ? 'data-kaki-hak-cipta' : 'data-kaki-teks',
            iterator_to_array($xpath->query('.//p', $bawah)),
        ));

        // Sobat menyala: butir Sobat membuka panel asisten; tidak di halaman tanpa Sobat.
        setting('Asisten.tampil', true);
        $xpath = $this->xpath($this->get('unduhan')->getBody());
        $sobat = $xpath->query('//footer//ul[@data-kaki-tautan]/li[1]/button[@data-kaki-sobat]')->item(0);
        $this->assertNotNull($sobat);
        $this->assertSame('panel-asisten', $sobat->getAttribute('aria-controls'));
        $this->assertSame('Sobat MilkLife', $this->teks($sobat));
        $this->assertSame(1, $xpath->query('//*[@id="panel-asisten"]')->length);
        $this->assertSame(0, $this->xpath($this->get('cek-pendaftaran')->getBody())->query('//*[@data-kaki-sobat]')->length);
    }

    public function testSalinIdPendaftaranPublik(): void
    {
        $html  = $this->get('cek-pendaftaran')->getBody();
        $xpath = $this->xpath($html);

        $this->assertStringContainsString(aset('js/salin-id.js'), $html);
        $templat = $xpath->query('//template[@id="templat-salin-id"]')->item(0);
        $this->assertNotNull($templat);
        $this->assertStringContainsString('#copy', $templat->ownerDocument->saveHTML($templat));
        $this->assertSame(1, $xpath->query('//*[@data-salin-pesan][@role="status"][@aria-live="polite"][@hidden][@data-tanpa-salin]')->length);
    }

    /**
     * Laci kanan ponsel dan menu bawah (F10-07, K154; F10-08).
     */
    public function testLaciDanMenuBawahPublik(): void
    {
        $html  = $this->get('bantuan')->getBody();
        $xpath = $this->xpath($html);

        // Laci: dialog tertutup, dibuka tombol menu di kanan kepala halaman (F10-08), muncul dari kanan.
        $laci = $xpath->query('//div[@id="laci-publik"][@role="dialog"][@aria-modal="true"][@aria-labelledby="laci-publik-judul"]')->item(0);
        $this->assertNotNull($laci);
        $this->assertStringContainsString('invisible', $laci->getAttribute('class'));
        $this->assertSame(1, $xpath->query('//header//button[@data-buka-laci][@aria-controls="laci-publik"][@aria-expanded="false"]')->length);
        $this->assertSame(1, $xpath->query('//button[@data-buka-laci]')->length);
        $this->assertStringContainsString('end-0', $laci->getAttribute('class'));
        $this->assertSame(1, $xpath->query('//div[@id="laci-publik"]//button[@data-tutup-laci]')->length);
        $this->assertSame(1, $xpath->query('//div[@data-latar-laci]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-collapse-toggle]')->length, 'Menu turun lama diganti laci.');
        $this->assertStringContainsString(aset('js/menu-publik.js'), $html);
        // Laci berisi menu utama, tombol Cek Pendaftaran, dan butir bilah atas.
        $this->assertSame(1, $xpath->query('//ul[@data-laci-utama]//a[@href="' . site_url('/') . '"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="laci-publik"]//a[@href="' . site_url('cek-pendaftaran') . '"]')->length);
        $this->assertSame('page', $xpath->query('//ul[@data-laci-tambahan]//a[@href="' . site_url('bantuan') . '"]')->item(0)?->getAttribute('aria-current'));

        // Menu bawah K230: Beranda, Cek, Daftar (tengah, menonjol), Jadwal atau Unduhan, Bagikan; ruang bawah di body.
        $bawah = $xpath->query('//nav[@data-menu-bawah-publik][@aria-label="Menu bawah"]')->item(0);
        $this->assertNotNull($bawah);
        $this->assertSame(['Beranda', 'Cek', 'Daftar', 'Unduhan', 'Bagikan'], array_map(
            fn (DOMElement $el): string => $this->teks($el),
            iterator_to_array($xpath->query('.//li/*', $bawah)),
        ), 'Jadwal mati: butir keempat Unduhan.');
        $this->assertSame(site_url('pendaftaran'), $xpath->query('.//a[@data-menu-bawah-utama]', $bawah)->item(0)?->getAttribute('href'));
        $this->assertSame(0, $xpath->query('.//a[@href="' . site_url('bantuan') . '"]', $bawah)->length, 'Bantuan pindah ke bilah atas dan laci (K230).');
        $this->assertSame(1, $xpath->query('.//li[last()]/button[@data-buka-bagikan][@aria-controls="jendela-bagikan"]', $bawah)->length);
        // Label paling kecil 12 px (K237 butir 6).
        $this->assertSame(0, $xpath->query('.//*[contains(@class, "text-[0.6875rem]")]', $bawah)->length);
        $this->assertSame(4, $xpath->query('.//li/*[not(@data-menu-bawah-utama)][contains(concat(" ", @class, " "), " text-xs ")]', $bawah)->length);
        $this->assertSame(1, $xpath->query('//body[contains(concat(" ", @class, " "), " ada-menu-bawah ")]')->length);
    }

    // ---------- Admin ----------

    public function testDasborMemakaiTataLetakAdminBaru(): void
    {
        $hasil = $this->withSession(UjiHalaman::SESI_ADMIN)->get('admin/dasbor');
        $hasil->assertOK();

        $html  = $hasil->getBody();
        $xpath = $this->xpath($html);

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertSame(1, $xpath->query('//body[@data-tata="tw"]')->length, 'Dasbor memakai tata letak admin_tw (F9-14).');
        $this->assertStringContainsString(aset('css/tw.css'), $html);
        $this->assertStringNotContainsString('bootstrap.min.css', $html);

        // Kepala halaman (K174 butir 1, K305 butir 1): judul hanya untuk pembaca
        // layar, tombol lipat sidebar, jejak, dan kotak cari menu (Ctrl K).
        $kepala = $xpath->query('//header[@data-kepala-admin]')->item(0);
        $this->assertNotNull($kepala);
        $this->assertStringContainsString('h-14', $kepala->getAttribute('class'));
        $this->assertSame(1, $xpath->query('.//button[@data-lipat-sidebar][@aria-controls="menu-laci"][@aria-pressed="false"]//*[@aria-label="Lipat menu samping"]', $kepala)->length);
        $this->assertSame(1, $xpath->query('.//nav[@data-jejak]', $kepala)->length, 'Jejak di kepala halaman.');
        $this->assertStringContainsString('Control+K', $xpath->query('.//input[@id="cari-menu"]', $kepala)->item(0)?->getAttribute('aria-keyshortcuts') ?? '');
        $this->assertSame('Dasbor', $this->teks($xpath->query('.//h1[contains(concat(" ", @class, " "), " sr-only ")]', $kepala)->item(0)));
        $cari = $xpath->query('.//*[@data-cari-menu]', $kepala)->item(0);
        $this->assertNotNull($cari, 'Kotak cari menu tidak ada.');
        $isian = $xpath->query('.//input[@id="cari-menu"][@type="search"][@role="combobox"][@aria-controls="cari-menu-hasil"]', $cari)->item(0);
        $this->assertNotNull($isian);
        $this->assertSame('Cari menu', $this->teks($xpath->query('.//label[@for="cari-menu"]', $cari)->item(0)));
        $this->assertSame(1, $xpath->query('.//ul[@id="cari-menu-hasil"][@role="listbox"]', $cari)->length);
        $this->assertSame(1, $xpath->query('.//button[@data-cari-menu-buka][@aria-controls="cari-menu-panel"]//*[@aria-label="Cari menu"]', $cari)->length, 'Tombol ikon cari menu di ponsel bernama aksesibel.');
        $this->assertSame(1, $xpath->query('.//button[@data-cari-menu-tutup]//*[@aria-label="Tutup pencarian menu"]', $cari)->length);
        $this->assertStringContainsString('"' . aset('js/cari-menu.js') . '"', $html);
        // Teks ringkas, tombol aksi ponsel, dan label cari tabel (F11-10, K174 butir 4, 6, 7).
        $this->assertStringContainsString('"' . aset('js/panel-ringkas.js') . '"', $html);
        // Tombol unduh ikon: ketuk dulu untuk menampilkan teks di layar sentuh (F11-13, K177).
        $this->assertStringContainsString('"' . aset('js/tombol-unduh.js') . '"', $html);

        // Kartu akun di bawah sidebar (K305 butir 1): inisial, nama (ke Akun),
        // peran, tautan halaman depan (tab baru), dan Keluar ikon saja.
        $akun = $xpath->query('//aside[@id="menu-laci"]//*[@data-akun-admin]')->item(0);
        $this->assertNotNull($akun);
        $this->assertSame('AU', $this->teks($xpath->query('.//*[contains(@class, "menu-admin-inisial")]', $akun)->item(0)));
        $this->assertSame(site_url('admin/akun'), $xpath->query('.//a[@data-nama-admin]', $akun)->item(0)?->getAttribute('href'));
        $this->assertStringContainsString('Admin Uji', $this->teks($akun));
        $keluar = $xpath->query('.//form[@method="post"]//button[@type="submit"][@data-keluar-admin]', $akun)->item(0);
        $this->assertNotNull($keluar);
        $this->assertSame('Keluar', $this->teks($keluar));
        $this->assertSame('_blank', $xpath->query('.//a[@data-menu-halaman-depan]', $akun)->item(0)?->getAttribute('target'));
        $this->assertSame(site_url('/'), $xpath->query('.//a[@data-menu-halaman-depan]', $akun)->item(0)?->getAttribute('href'));
        $this->assertFormulirKeluarBerCsrf($xpath);

        // Di ponsel menu samping menjadi laci yang dibuka tombol menu di kepala
        // halaman dan ditutup tombol di dalamnya (K131, K133).
        $samping = $xpath->query('//nav[@data-menu-admin="samping"][@aria-label]')->item(0);
        $bawah   = $xpath->query('//nav[@data-menu-admin="bawah"][@aria-label]')->item(0);
        $this->assertNotNull($samping, 'Menu samping tidak ada.');
        $this->assertNotNull($bawah, 'Menu bawah tidak ada.');
        $laci = $xpath->query('ancestor::aside[@id="menu-laci"]', $samping)->item(0);
        $this->assertNotNull($laci);
        $tombolMenu = $xpath->query('.//button[@data-drawer-toggle="menu-laci"]', $kepala)->item(0);
        $this->assertNotNull($tombolMenu, 'Tombol menu di kepala halaman tidak ada.');
        $this->assertSame('menu-laci', $tombolMenu->getAttribute('aria-controls'));
        $this->assertSame('Buka menu', $xpath->query('.//*[@aria-label]', $tombolMenu)->item(0)?->getAttribute('aria-label'));
        $this->assertSame(1, $xpath->query('.//button[@data-drawer-hide="menu-laci"]//*[@aria-label="Tutup menu"]', $laci)->length);

        // Menu bawah: 5 butir, Pengaturan menggantikan Menu (K174 butir 3).
        $this->assertSame([
            ['Dasbor', site_url('admin/dasbor'), 'page'],
            ['Pendaftaran', site_url('admin/pendaftaran'), ''],
            ['Atlet', site_url('admin/atlet'), ''],
            ['Rekap', site_url('admin/rekap'), ''],
            ['Pengaturan', site_url('admin/pengaturan'), ''],
        ], $this->daftarMenu($xpath, $bawah));
        $this->assertSame(0, $xpath->query('.//button', $bawah)->length, 'Menu bawah tanpa tombol Menu.');
        $this->assertSame(5, $xpath->query('./ul/li', $bawah)->length);
        // Butir aktif: ikon dan label oranye (K133, F10-03).
        $this->assertStringContainsString('text-oranye-500', $xpath->query('.//a[@aria-current="page"]//*[name()="svg"]', $bawah)->item(0)?->getAttribute('class') ?? '');
        $this->assertStringContainsString('text-oranye-600', $xpath->query('.//a[@aria-current="page"]', $bawah)->item(0)?->getAttribute('class') ?? '');

        // Menu samping berkelompok menurut tahap acara (K305 butir 2, F15-37).
        $this->assertSame(self::menuSamping(), $this->kelompokMenu($xpath, $samping));
        // Selama pendaftaran belum ditutup, Pendaftaran di atas Hari lomba dan Hasil.
        $this->assertSame(['Dasbor', 'Pendaftaran', 'Hari lomba', 'Hasil', 'Situs', 'Pengaturan'], array_keys(self::menuSamping()));
        $this->assertSame(['Dasbor', 'Hari lomba', 'Hasil', 'Pendaftaran', 'Situs', 'Pengaturan'], array_keys(MenuAdmin::kelompok(true)));
        $this->assertSame(['Dasbor', 'Pendaftaran', 'Hari lomba', 'Hasil', 'Situs'], array_map(static fn (DOMElement $k): string => $k->getAttribute('data-menu-kelompok'), iterator_to_array($xpath->query('.//*[@data-menu-bagian="atas"]/*[@data-menu-kelompok]', $samping))));
        // Pengaturan di bagian bawah, kelompok tanpa label; label kelompok lain kecil abu-abu.
        $this->assertSame(1, $xpath->query('.//*[@data-menu-bagian="bawah"]/*[@data-menu-kelompok="Pengaturan"]', $samping)->length);
        $this->assertSame(['Pendaftaran', 'Hari lomba', 'Hasil', 'Situs'], array_map($this->teks(...), iterator_to_array($xpath->query('.//p[contains(@class, "menu-admin-judul")]', $samping))));

        // Anggota tab dan anak (F15-37): tautan tersembunyi untuk pencarian menu.
        $anak = [];
        foreach ($xpath->query('.//a[@data-menu-anak]', $samping) as $tautan) {
            $anak[] = $tautan->getAttribute('data-menu-tautan');
            $this->assertNotNull($xpath->query('ancestor::ul[@data-menu-anggota][@hidden]', $tautan)->item(0), $tautan->getAttribute('data-menu-tautan'));
        }
        $this->assertSame(self::anakMenuSamping(), $anak);
        foreach (['admin/pengaturan/cadangan', 'admin/klasemen', 'admin/atlet-ditolak', 'admin/analitik', 'admin/pengecekan', 'admin/notifikasi'] as $alamat) {
            $this->assertContains($alamat, $anak);
        }
        $this->assertSame(0, $xpath->query('.//button[@data-lipat]', $samping)->length, 'Tanpa submenu lipat.');
        $this->assertSame(1, $xpath->query('//head/script[@src="' . aset('js/menu-admin.js') . '"]')->length, 'Skrip lipat sidebar dimuat di head.');

        // Sidebar terang (K305 butir 1, menggantikan biru tua K154): logo resmi
        // (tanpa logo: ikon pengganti) tanpa wadah berlatar.
        $this->assertStringContainsString('menu-admin', $laci->getAttribute('class'));
        $this->assertStringNotContainsString('bg-primary-900', $laci->getAttribute('class'));
        $this->assertStringContainsString('w-64', $laci->getAttribute('class'));
        $pojok = $xpath->query('.//*[@data-pojok-admin]', $laci)->item(0);
        $this->assertNotNull($pojok);
        $this->assertStringNotContainsString('bg-primary-700', $pojok->getAttribute('class'));
        $this->assertSame(1, $xpath->query('.//a[@data-merek-admin]/span[.//img[@data-logo-merek] or .//*[name()="svg"]]', $pojok)->length);
        $this->assertSame(0, $xpath->query('.//a[@data-merek-admin]//*[contains(@class, "bg-white")]', $pojok)->length);

        // Jejak navigasi bawaan dari menu (F10-03).
        $this->assertSame(['Dasbor'], $this->labelJejak($xpath));
        $this->assertSame(0, $xpath->query('//nav[@data-jejak]//*[name()="use"][contains(@href, "#house")]')->length, 'Jejak tanpa ikon rumah.');
        // Dasbor tanpa baris tab.
        $this->assertSame(0, $xpath->query('//*[@data-tab-menu]')->length);
        // Tanpa isi kolom kanan: tanpa kolom, tombol laci, dan pembungkus tiga kolom (F18-05).
        $this->assertSame(0, $xpath->query('//*[@id="kolom-kanan"] | //*[@data-tiga-kolom] | //*[@data-buka-kanan] | //*[@data-lipat-kanan]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-isi-admin]/main[@id="isi"]')->length);
        $this->assertSame(1, $xpath->query('//div[@data-latar-laci][@hidden]')->length);
        $this->assertSame(1, $xpath->query('//head/script[@src="' . aset('js/kolom-kanan.js') . '"]')->length, 'Skrip kolom kanan dan laci dimuat di head.');

        // Ikon dekoratif disembunyikan dari pembaca layar.
        foreach ($xpath->query('//nav[@data-menu-admin]//*[name()="svg"]') as $ikon) {
            $this->assertSame('true', $ikon->getAttribute('aria-hidden'));
        }

        // Tanpa teks footer.
        $this->assertSame(0, $xpath->query('//footer')->length, 'Panel admin tidak boleh punya footer.');

        // Bilah kemajuan: ada, tersembunyi sampai dipanggil, skripnya dimuat.
        $bilah = $xpath->query('//*[@id="bilah-kemajuan"]')->item(0);
        $this->assertNotNull($bilah);
        $this->assertTrue($bilah->hasAttribute('hidden'));
        $this->assertSame(1, $xpath->query('.//*[contains(@class, "bilah-kemajuan-isi")]', $bilah)->length);
        $this->assertStringContainsString('"' . aset('js/kemajuan.js') . '"', $html);

        // Keadaan kosong yang ramah, tanpa angka karangan.
        $isi = $this->teks($xpath->query('//main[@id="isi"]')->item(0));
        $this->assertStringContainsString('Belum ada pendaftaran', $isi);
        $this->assertStringContainsString('Langkah berikutnya', $isi);
        $this->assertSame(1, $xpath->query('//*[@data-dasbor-kosong]')->length);

        // Grafik ada di Analitik (F13-13), bukan di dasbor.
        $this->assertSame(0, $xpath->query('//*[@data-grafik]')->length);
        $this->assertSame(1, $xpath->query('//main//a[@id="tautan-analitik"]')->length);

        // Kotak tanpa gambar di Pengecekan (K102), juga bertata letak baru.
        $this->assertSame(0, $xpath->query('//main//*[@data-tanpa-gambar]')->length);
        $pengecekan = $this->xpath($this->withSession(UjiHalaman::SESI_ADMIN)->get('admin/pengecekan')->getBody());
        $this->assertSame(1, $pengecekan->query('//body[@data-tata="tw"]')->length);
        $this->assertSame(1, $pengecekan->query('//main//*[@data-tanpa-gambar][@role="img"]')->length);
        // Pengecekan anggota Dasbor (F15-37): butir Dasbor menyala, jejak Dasbor › Pengecekan.
        $this->assertSame(1, $pengecekan->query('//nav[@data-menu-admin="samping"]//a[@aria-current="page"][@data-menu-tautan="admin/dasbor"]')->length);
        $this->assertSame(['Dasbor', 'Pengecekan'], $this->labelJejak($pengecekan));
    }

    public function testPenandaMenuAktifMengikutiAlamat(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;

        // Halaman di bawah butir menu ikut menandai butir itu.
        $xpath = $this->xpath($this->renderDiAlamat('admin/dasbor/rincian', 'Tests\Support\Views\contoh_admin'));
        $this->assertSame(2, $xpath->query('//a[@data-menu-tautan][@aria-current="page"]')->length);

        // Halaman lain tidak menandai Dasbor; jejaknya hanya judul halaman.
        $xpath = $this->xpath($this->renderDiAlamat('admin/lain', 'Tests\Support\Views\contoh_admin'));
        $this->assertSame(0, $xpath->query('//nav[@data-menu-admin]//*[@aria-current]')->length);
        $this->assertSame(['Dasbor', 'Judul Contoh admin'], $this->labelJejak($xpath));
        // Tautan menu bawah (K174), butir dan anggotanya di menu samping.
        $this->assertSame(
            count(MenuAdmin::bawah()) + count(MenuAdmin::semuaButir()) + count(self::anakMenuSamping()),
            $xpath->query('//a[@data-menu-tautan]')->length,
        );

        // Alamat yang hanya berawalan sama tidak dianggap halaman di bawahnya.
        $xpath = $this->xpath($this->renderDiAlamat('admin/dasborlain', 'Tests\Support\Views\contoh_admin'));
        $this->assertSame(0, $xpath->query('//nav[@data-menu-admin]//*[@aria-current]')->length);

        // Halaman yang alamatnya paling cocok menang, lalu butir yang memuatnya
        // menyala (F15-37): Konten dan Videotron di bawah admin/pengaturan tidak
        // ikut menandai Pengaturan; tab menandai butirnya.
        foreach ([
            'admin/pengaturan/galeri/3/ubah'   => 'admin/pengaturan/halaman-depan',
            'admin/pengaturan/bantuan'         => 'admin/pengaturan/halaman-depan',
            'admin/pengaturan/videotron'       => 'admin/pengaturan/videotron',
            'admin/pengaturan/acara'           => 'admin/pengaturan',
            'admin/pengaturan/jadwal/3/ubah'   => 'admin/pengaturan',
            'admin/sekolah/usulan'             => 'admin/sekolah',
            'admin/nomor-atlet/cetak/contoh'   => 'admin/nomor-atlet/cetak',
            'admin/atlet/nomor-dada'           => 'admin/nomor-atlet/cetak',
            'admin/klasemen'                   => 'admin/hasil',
            'admin/seri/babak/4'               => 'admin/seri',
        ] as $alamat => $butir) {
            $xpath = $this->xpath($this->renderDiAlamat($alamat, 'Tests\Support\Views\contoh_admin'));
            $aktif = [];

            foreach ($xpath->query('//nav[@data-menu-admin="samping"]//a[@data-menu-tautan][@aria-current="page"]') as $tautan) {
                $aktif[] = $tautan->getAttribute('data-menu-tautan');
            }

            $this->assertSame([$butir], $aktif, $alamat);

            // Menu bawah menyala bila butirnya ada di menu bawah (K157, F15-37).
            $bawah = $xpath->query('//nav[@data-menu-admin="bawah"]//a[@aria-current="page"]')->item(0)?->getAttribute('data-menu-tautan');
            $this->assertSame($butir === 'admin/pengaturan' ? 'admin/pengaturan' : null, $bawah, $alamat);
        }
    }

    /**
     * Jejak bawaan (F10-03): induk submenu, butir menu, lalu judul halaman;
     * halaman yang menulis jejak sendiri tidak mendapat jejak kedua.
     */
    public function testJejakBawaanDariMenu(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;

        foreach ([
            'admin/pengaturan/jadwal/3/ubah' => ['Dasbor', 'Pengaturan', 'Agenda', 'Judul Contoh admin'],
            'admin/pengaturan/jadwal'        => ['Dasbor', 'Pengaturan', 'Agenda'],
            'admin/rekap/keuangan'           => ['Dasbor', 'Rekap', 'Judul Contoh admin'],
            'admin/seri/babak/4'             => ['Dasbor', 'Heat dan lintasan', 'Judul Contoh admin'],
        ] as $alamat => $harapan) {
            $xpath = $this->xpath($this->renderDiAlamat($alamat, 'Tests\Support\Views\contoh_admin'));
            $this->assertSame($harapan, $this->labelJejak($xpath), $alamat);
            $this->assertSame(1, $xpath->query('//nav[@data-jejak]//*[@aria-current="page"]')->length, $alamat);
        }

        // Tautan butir induk mengarah ke halamannya.
        $xpath = $this->xpath($this->renderDiAlamat('admin/pengaturan/jadwal/3/ubah', 'Tests\Support\Views\contoh_admin'));
        $this->assertSame(site_url('admin/pengaturan/jadwal'), $xpath->query('//nav[@data-jejak]//ol//a[normalize-space()="Agenda"]')->item(0)?->getAttribute('href'));

        // Judul yang sama dengan butir menu tidak diulang.
        $this->assertSame([['label' => 'Pengaturan', 'alamat' => 'admin/pengaturan'], ['label' => 'Data acara']], $this->jejakDiAlamat('admin/pengaturan/acara', 'Data acara'));
        $this->assertSame([['label' => 'Sekolah', 'alamat' => 'admin/sekolah'], ['label' => 'Usulan']], $this->jejakDiAlamat('admin/sekolah/usulan', 'Usulan Nama Sekolah'));
        // Jejak mengikuti butir dan tab (F15-37).
        $this->assertSame([['label' => 'Hasil lomba', 'alamat' => 'admin/hasil'], ['label' => 'Klasemen']], $this->jejakDiAlamat('admin/klasemen', 'Klasemen juara umum'));
        $this->assertSame([['label' => 'Juri dan wasit']], $this->jejakDiAlamat('admin/juri', 'Lembar juri'));
        // Halaman butir menu itu sendiri memakai label menu atau pil (K174 butir 2).
        $this->assertSame([['label' => 'Pendaftaran']], $this->jejakDiAlamat('admin/pendaftaran', 'Daftar pendaftaran'));
        $this->assertSame([['label' => 'Videotron']], $this->jejakDiAlamat('admin/pengaturan/videotron', 'Pengaturan videotron'));
        $this->assertSame([['label' => 'Konten halaman publik', 'alamat' => 'admin/pengaturan/halaman-depan'], ['label' => 'Galeri', 'alamat' => 'admin/pengaturan/galeri'], ['label' => 'Ubah album']], $this->jejakDiAlamat('admin/pengaturan/galeri/3/ubah', 'Ubah album'));
    }

    /**
     * @return list<array{label: string, alamat?: string}>
     */
    private function jejakDiAlamat(string $alamat, string $judul): array
    {
        Services::injectMock('request', new IncomingRequest(config('App'), new SiteURI(config('App'), $alamat), null, new UserAgent()));

        try {
            return \App\Libraries\Panel\MenuAdmin::jejak($judul);
        } finally {
            Services::resetSingle('request');
        }
    }

    /**
     * Label jejak navigasi lengkap (layar lebar): Dasbor, lalu butirnya.
     *
     * @return list<string>
     */
    private function labelJejak(DOMXPath $xpath): array
    {
        $label = [];

        foreach ($xpath->query('//nav[@data-jejak]//ol/li') as $butir) {
            $ikon    = $xpath->query('.//*[@aria-label]', $butir)->item(0);
            $teks    = $this->teks($butir);
            $label[] = $teks === '' && $ikon !== null ? $ikon->getAttribute('aria-label') : $teks;
        }

        return $label;
    }

    public function testJudulKepalaAdminMemakaiJudulBilaJudulHalamanKosong(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;
        $xpath    = $this->xpath(view('Tests\Support\Views\contoh_admin'));

        $this->assertSame('Judul Contoh admin', $this->teks($xpath->query('//header//h1')->item(0)));
    }

    public function testSkripKemajuanDimuatSebelumSkripHalaman(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;
        $html     = view('Tests\Support\Views\contoh_admin');

        $posisiFlowbite = strpos($html, aset('vendor/flowbite/flowbite.min.js'));
        $posisiKemajuan = strpos($html, aset('js/kemajuan.js'));
        $posisiSkrip    = strpos($html, '<script id="skrip-contoh">');

        $this->assertNotFalse($posisiFlowbite);
        $this->assertNotFalse($posisiKemajuan);
        $this->assertGreaterThan($posisiKemajuan, $posisiSkrip);
        $this->assertGreaterThan($posisiFlowbite, $posisiSkrip);

        $js = (string) file_get_contents(FCPATH . 'aset/js/kemajuan.js');
        $this->assertStringContainsString('window.Kemajuan', $js);
        $this->assertStringContainsString('mulai', $js);
        $this->assertStringContainsString('selesai', $js);
        $this->assertStringContainsString('prefers-reduced-motion', $js);
    }

    /**
     * Unggah dan unduh di latar (K374): `proses-berkas.js` dimuat tata letak
     * admin dan publik, sebelum `kemajuan.js` (admin: di tata letak; publik:
     * di skrip halaman), supaya kiriman dan klik yang diurusnya sudah
     * dibatalkan saat bilah tipis memeriksanya.
     */
    public function testSkripProsesBerkasDimuatSebelumKemajuan(): void
    {
        $this->isiDataAcara();
        $_SESSION = UjiHalaman::SESI_ADMIN;
        $admin    = view('Tests\Support\Views\contoh_admin');
        $_SESSION = [];
        $publik   = $this->renderDiAlamat('unduhan', 'Tests\Support\Views\contoh_publik');

        $proses = '"' . aset('js/proses-berkas.js') . '"';

        $this->assertNotFalse(strpos($admin, $proses), 'proses-berkas.js dimuat di tata letak admin.');
        $this->assertLessThan(strpos($admin, '"' . aset('js/kemajuan.js') . '"'), strpos($admin, $proses), 'proses-berkas.js sebelum kemajuan.js.');

        $this->assertNotFalse(strpos($publik, $proses), 'proses-berkas.js dimuat di tata letak publik.');
        $this->assertLessThan(strpos($publik, '<script id="skrip-contoh">'), strpos($publik, $proses), 'proses-berkas.js sebelum skrip halaman.');

        $js = (string) file_get_contents(FCPATH . 'aset/js/proses-berkas.js');
        $this->assertStringContainsString("'" . ProsesBerkasFilter::KEPALA . "'", $js);
        $this->assertStringContainsString('window.ProsesBerkas', $js);
        $this->assertStringContainsString('data-tanpa-proses', $js);
        $this->assertStringContainsString('aria-valuenow', $js);
    }

    /**
     * Bilah simpan menempel (F18-06, K391 butir 1): `bilah-simpan.js` dimuat
     * tata letak admin sebelum skrip halaman dengan nama token CSRF; formulir
     * Pengaturan contoh bertanda `data-formulir-simpan` dan punya satu bilah.
     */
    public function testBilahSimpanDiFormulirPengaturan(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;
        $contoh   = view('Tests\Support\Views\contoh_admin');
        $skrip    = '"' . aset('js/bilah-simpan.js') . '"';

        $this->assertNotFalse(strpos($contoh, $skrip));
        $this->assertLessThan(strpos($contoh, '<script id="skrip-contoh">'), strpos($contoh, $skrip), 'bilah-simpan.js sebelum skrip halaman.');
        $this->assertSame(1, $this->xpath($contoh)->query('//body/script[@src=' . $skrip . '][@data-csrf-nama="' . csrf_token() . '"]')->length);

        foreach (['admin/pengaturan/acara', 'admin/pengaturan/pendaftaran', 'admin/pengaturan/hasil', 'admin/pengaturan/pembayaran', 'admin/pengaturan/istilah'] as $alamat) {
            $xpath = $this->xpath((string) $this->withSession(UjiHalaman::SESI_ADMIN)->get($alamat)->getBody());
            $this->assertSame(1, $xpath->query('//main//form[@method="post"][@data-formulir-simpan]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//main//div[@data-bilah-simpan][@hidden]')->length, $alamat);
            $this->assertSame(0, $xpath->query('//form//*[@data-bilah-simpan]')->length, $alamat . ': bilah di luar formulir.');
        }

        // Aturan klasemen: penanda "Diubah" di judul setiap bagian, seperti contoh F18-04.
        $xpath = $this->xpath((string) $this->withSession(UjiHalaman::SESI_ADMIN)->get('admin/pengaturan/hasil')->getBody());
        $bagian = $xpath->query('//form[@data-formulir-simpan]//section[@data-bagian-formulir]');
        $this->assertGreaterThan(1, $bagian->length);
        foreach ($bagian as $b) {
            $this->assertSame(1, $xpath->query('.//*[@data-tanda-diubah][@hidden]', $b)->length);
        }

        $js = (string) file_get_contents(FCPATH . 'aset/js/bilah-simpan.js');
        $this->assertStringContainsString('beforeunload', $js);
        $this->assertStringContainsString('requestSubmit', $js);
        $this->assertStringContainsString('bilah-simpan:tersimpan', $js);
    }

    // ---------- Polos ----------

    public function testTataLetakPolosMembungkusIsiDalamKartu(): void
    {
        $this->isiDataAcara();

        $xpath = $this->xpath(view('Tests\Support\Views\tata_letak_polos_formulir'));

        // Nama acara di atas kartu, bukan heading.
        $merek = $xpath->query('//main[@id="isi"]//*[@data-polos-merek]')->item(0);
        $this->assertNotNull($merek);
        $this->assertSame('p', $merek->nodeName);
        $this->assertSame('MilkLife Athletics Challenge', $this->teks($merek));

        // Isi halaman (formulir) berada di dalam kartu.
        $this->assertSame(1, $xpath->query('//main[@id="isi"]//*[@data-polos-kartu]//form[@id="formulir-contoh"]')->length);
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertSame(0, $xpath->query('//link[contains(@href, "bootstrap")]')->length);
    }

    // ---------- Komponen tanpa gambar ----------

    public function testKomponenTanpaGambarTailwind(): void
    {
        $html  = view('tata_letak/_tanpa_gambar_tw', ['rasio' => '1x1', 'label' => 'Logo <persegi>', 'kelas' => 'w-full'], ['saveData' => false]);
        $xpath = $this->xpath($html);

        $kotak = $xpath->query('//div[@data-tanpa-gambar]')->item(0);
        $this->assertNotNull($kotak);
        $this->assertStringContainsString('aspect-square', $kotak->getAttribute('class'));
        $this->assertSame('1x1', $kotak->getAttribute('data-tanpa-gambar'));
        $this->assertStringContainsString(' w-full', $kotak->getAttribute('class'));
        $this->assertSame('img', $kotak->getAttribute('role'));
        $this->assertSame('Belum ada gambar: Logo <persegi>', $kotak->getAttribute('aria-label'));
        $this->assertStringContainsString('Logo &lt;persegi&gt;', $html);
        $this->assertSame(1, $xpath->query('//svg')->length, 'Ikon Lucide, bukan Bootstrap Icons.');
        $this->assertSame(0, $xpath->query('//img|//i')->length, 'Bukan gambar tiruan.');

        $bawaan = view('tata_letak/_tanpa_gambar_tw', ['rasio' => 'sembarang'], ['saveData' => false]);
        $this->assertStringContainsString('aspect-video', $bawaan);
        $this->assertSame('Belum ada gambar', $this->xpath($bawaan)->query('//div[@role="img"]')->item(0)?->getAttribute('aria-label'));
    }

    // ---------- Tanpa alamat luar ----------

    public function testHalamanTanpaAlamatLuar(): void
    {
        $halaman = [
            $this->get('/')->getBody(),
            $this->withSession(UjiHalaman::SESI_ADMIN)->get('admin/dasbor')->getBody(),
            view('Tests\Support\Views\tata_letak_polos_formulir'),
            view('tata_letak/_tanpa_gambar_tw', [], ['saveData' => false]),
        ];

        foreach ($halaman as $html) {
            $this->assertTanpaAlamatLuar($html);
        }
    }

    // ---------- Bantuan ----------

    /**
     * Nama acara dan lainnya diambil dari pengaturan (F2-02); isi seperti
     * flyer Seri 2. Tampilan saat belum diisi diuji di `PengaturanAcaraTest`.
     */
    private function isiDataAcara(): void
    {
        setting('Acara.nama', 'MilkLife Athletics Challenge');
        setting('Acara.seri', 2);
        setting('Acara.tahun', 2026);
        setting('Acara.tempat', 'Supersoccer Arena, Kudus');
        setting('Acara.tanggal_mulai', '2026-12-09');
        setting('Acara.tanggal_selesai', '2026-12-12');
    }

    /**
     * Merender view seolah-olah permintaan sedang membuka `$alamat`.
     */
    private function renderDiAlamat(string $alamat, string $namaView): string
    {
        $permintaan = new IncomingRequest(config('App'), new SiteURI(config('App'), $alamat), null, new UserAgent());
        Services::injectMock('request', $permintaan);

        try {
            return view($namaView);
        } finally {
            Services::resetSingle('request');
        }
    }

    /**
     * @return list<string>
     */
    private function kolomKaki(DOMXPath $xpath): array
    {
        return array_map(
            static fn (DOMElement $kolom): string => $kolom->getAttribute('data-kaki-kolom'),
            iterator_to_array($xpath->query('//footer//*[@data-kaki-kisi]/*[@data-kaki-kolom]')),
        );
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8">' . $html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }

    private function teks(?DOMNode $simpul): string
    {
        $this->assertNotNull($simpul);

        return trim((string) preg_replace('/\s+/u', ' ', $simpul->textContent));
    }

    /**
     * @return list<array{string, string, string}> label, alamat, aria-current
     */
    private function daftarMenu(DOMXPath $xpath, DOMNode $menu): array
    {
        $daftar = [];

        foreach ($xpath->query('.//a[@data-menu-tautan]', $menu) as $tautan) {
            $daftar[] = [$this->teks($tautan), $tautan->getAttribute('href'), $tautan->getAttribute('aria-current')];
        }

        return $daftar;
    }

    /**
     * @return array<string, list<string>> nama kelompok => label butir
     */
    private function kelompokMenu(DOMXPath $xpath, DOMNode $menu): array
    {
        $hasil = [];

        foreach ($xpath->query('.//*[@data-menu-kelompok]', $menu) as $kelompok) {
            foreach ($xpath->query('.//a[@data-menu-tautan][not(@data-menu-anak)]', $kelompok) as $tautan) {
                $hasil[$kelompok->getAttribute('data-menu-kelompok')][] = $this->teks($tautan);
            }
        }

        return $hasil;
    }

    private function assertFormulirKeluarBerCsrf(DOMXPath $xpath): void
    {
        $namaToken = config('Security')->tokenName;
        $ditemukan = false;

        foreach ($xpath->query('//form[@method="post"]') as $formulir) {
            if (rtrim((string) parse_url($formulir->getAttribute('action'), PHP_URL_PATH), '/') !== '/admin/keluar') {
                continue;
            }

            $token = $xpath->query('.//input[@type="hidden"][@name="' . $namaToken . '"]', $formulir)->item(0);
            $ditemukan = $token instanceof DOMElement && $token->getAttribute('value') !== '';
        }

        $this->assertTrue($ditemukan, 'Formulir POST ke /admin/keluar dengan token CSRF tidak ditemukan.');
    }

    /**
     * Setiap aset yang dimuat peramban (`src`, `<link href>`, `url()` di CSS
     * sebaris) harus menuju host aplikasi sendiri: tanpa CDN. Tautan biasa
     * (`<a href>`, misalnya tombol bagikan ke WA sejak F3-03) tidak dihitung.
     */
    private function assertTanpaAlamatLuar(string $html): void
    {
        $hostSendiri = parse_url(base_url(), PHP_URL_HOST);
        $alamat      = '((?:https?:)?//[^\s"\'<>]+)';

        preg_match_all('#\ssrc\s*=\s*["\']?' . $alamat . '#i', $html, $src);
        preg_match_all('#<link\b[^>]*\shref\s*=\s*["\']?' . $alamat . '#i', $html, $link);
        preg_match_all('#url\(\s*["\']?' . $alamat . '#i', $html, $url);

        $aset = array_merge($src[1], $link[1], $url[1]);

        foreach ($aset as $alamatAset) {
            $host = (string) parse_url(str_starts_with($alamatAset, '//') ? 'http:' . $alamatAset : $alamatAset, PHP_URL_HOST);
            $host = strtolower((string) preg_replace('/:\d+$/', '', $host));
            $this->assertSame($hostSendiri, $host, 'Ada alamat ke host luar: ' . $host);
        }
    }
}
