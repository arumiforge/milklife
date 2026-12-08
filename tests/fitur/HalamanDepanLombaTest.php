<?php

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Bagian lomba halaman depan (F3-02): kelompok umur aktif dengan tahun lahir,
 * jenjang, dan biaya individu; nomor individu dan beregu; nomor dan kelompok
 * umur mati tidak tampil; teks admin di-escape. Nama dan isi karangan.
 *
 * @internal
 */
final class HalamanDepanLombaTest extends UjiBasisData
{
    use KirimFormulir;
    use StreamFilterTrait;

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    // ---------- Bagian kosong ----------

    public function testBagianTidakTampilTanpaKelompokUmurAktif(): void
    {
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(0, $xpath->query('//section[@id="lomba"]')->length, 'Belum ada kelompok umur.');

        $ku = $this->tambahKu(['nama' => 'KU Karangan', 'aktif' => 0]);
        $this->tambahNomor($ku, ['nama' => 'Lari Karangan']);

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(0, $xpath->query('//section[@id="lomba"]')->length, 'Kelompok umur mati saja.');
        $hasil->assertDontSee('Lari Karangan');
    }

    // ---------- Data awal ----------

    public function testDataAwalLimaKelompokUmurDan69Nomor(): void
    {
        // Selama pendaftaran data awal masih buka (1 Oktober–30 November).
        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');
        $this->assertSame(EXIT_SUCCESS, service('commands')->run('data:awal', []));
        setting('HalamanDepan.tampilkan_biaya', true);

        $hasil = $this->get('/');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $bagian = $xpath->query('//section[@id="lomba"]')->item(0);
        $this->assertNotNull($bagian);
        $this->assertSame('judul-lomba', $bagian->getAttribute('aria-labelledby'));
        $this->assertSame(1, $xpath->query('//section[@id="lomba"]//h2[@id="judul-lomba"]')->length);
        $this->assertSame(1, $xpath->query('//h1')->length, 'Bagian lomba tidak menambah h1.');
        $this->assertSame(0, $xpath->query('//section[@id="lomba"]//table')->length, 'Tanpa tabel lebar.');

        $this->assertSame(
            ['KU 8', 'KU 10', 'KU 12', 'KU 15', 'KU 18'],
            $this->daftarTeks($xpath, '//article[@data-lomba-ku]//h3'),
        );
        $this->assertSame(
            ['Lahir 2018–2021', 'Lahir 2016–2017', 'Lahir 2014–2016', 'Lahir 2010–2014', 'Lahir 2008–2012'],
            $this->daftarTeks($xpath, '//*[@data-lomba-tahun-lahir]'),
        );

        // Jenjang dan biaya individu dari data awal (K73).
        $this->assertSame(['SD/MI', 'SD/MI', 'SD/MI', 'SMP/MTs', 'SMA/SMK/MA'], $this->daftarTeks($xpath, '//*[@data-lomba-jenjang]'));
        $this->assertSame(
            ['Rp 25.000 per atlet per nomor', 'Rp 25.000 per atlet per nomor', 'Rp 25.000 per atlet per nomor', 'Rp 35.000 per atlet per nomor', 'Rp 50.000 per atlet per nomor'],
            $this->daftarTeks($xpath, '//*[@data-lomba-biaya-individu]'),
        );

        // Ringkasan jumlah per kelompok umur; totalnya 69 nomor.
        $jumlah = $this->daftarTeks($xpath, '//*[@data-lomba-nomor-jumlah]');
        $this->assertSame(['2 individu', '6 individu · 5 beregu', '10 individu · 1 beregu', '20 individu · 2 beregu', '20 individu · 3 beregu'], $jumlah);
        preg_match_all('/\d+/', implode(' ', $jumlah), $angka);
        $this->assertSame(69, array_sum(array_map(intval(...), $angka[0])));

        // Nomor individu dalam dua kolom berkepala Putra dan Putri, nama tanpa akhiran (K175);
        // pembaca layar tetap mendengar kategorinya.
        $ku10 = '(//article[@data-lomba-ku])[2]';
        $this->assertSame(['putra', 'putri'], array_map(
            static fn (DOMElement $el): string => $el->getAttribute('data-lomba-kolom'),
            iterator_to_array($xpath->query($ku10 . '//*[@data-lomba-kolom]')),
        ));
        $this->assertSame(['Putra', 'Putri'], $this->daftarTeks($xpath, $ku10 . '//*[@data-lomba-kolom]/h4'));
        $this->assertSame(
            ['Lari 60 m putra', 'Frog Jump putra', 'Turbo Throw putra'],
            $this->daftarTeks($xpath, $ku10 . '//*[@data-lomba-kolom="putra"]//li'),
        );
        $this->assertSame(
            ['Lari 60 m putri', 'Frog Jump putri', 'Turbo Throw putri'],
            $this->daftarTeks($xpath, $ku10 . '//*[@data-lomba-kolom="putri"]//li'),
        );
        $this->assertSame(3, $xpath->query($ku10 . '//*[@data-lomba-kolom="putri"]//li//span[@class="sr-only"][normalize-space()="putri"]')->length);
        $this->assertSame(
            ["Kanga's Escape — Putra, Putri", 'Formula 1 — Putra, Putri', 'Estafet 8 × 50 m — Mixed'],
            $this->daftarTeks($xpath, $ku10 . '//*[@data-lomba-beregu-kepala]'),
        );
        $this->assertSame(
            ['Rp 100.000 per regu', 'Rp 100.000 per regu', 'Rp 150.000 per regu'],
            $this->daftarTeks($xpath, $ku10 . '//*[@data-lomba-biaya-beregu]'),
        );
        $this->assertSame(
            ['4 atlet inti per regu', '4 atlet inti per regu', '8 atlet inti per regu'],
            $this->daftarTeks($xpath, $ku10 . '//ul[@data-lomba-beregu-info]/li[1]'),
        );

        // KU 8 tanpa nomor beregu: tanpa judul "Nomor beregu".
        $this->assertSame(0, $xpath->query('(//article[@data-lomba-ku])[1]//ul[@data-lomba-daftar-beregu]')->length);

        // Beregu di bawah kolom, dengan kepala sendiri.
        $this->assertSame('Beregu', $this->teks($xpath, $ku10 . '//ul[@data-lomba-daftar-beregu]/preceding-sibling::h4'));

        // Daftar nomor tampil semua secara bawaan dan bisa disembunyikan seluruhnya (K175).
        $this->assertSame(5, $xpath->query('//article[@data-lomba-ku]/details[@data-lomba-nomor]/summary')->length);
        $this->assertSame(5, $xpath->query('//article[@data-lomba-ku]/details[@open]')->length);
        $this->assertSame(5, $xpath->query('//article[@data-lomba-ku]/*[@data-lomba-ku-kepala]//h3')->length, 'Kepala KU di luar bagian yang disembunyikan.');
    }

    // ---------- Data tersembunyi ----------

    public function testSetelahDitutupNomorTertutupDanTanpaBiaya(): void
    {
        // K302 butir 1: setelah ditutup tiap KU hanya kepalanya; isi nomor bisa dibuka, biaya tidak ditulis.
        Time::setTestNow('2026-12-02 10:00:00', 'Asia/Jakarta');
        $this->assertSame(EXIT_SUCCESS, service('commands')->run('data:awal', []));
        setting('HalamanDepan.tampilkan_biaya', true);

        $xpath  = $this->xpathDari($this->get('/'));
        $bagian = $xpath->query('//section[@id="lomba"]')->item(0);
        $this->assertNotNull($bagian);
        $this->assertSame(5, $xpath->query('//article[@data-lomba-ku]/details[@data-lomba-nomor]')->length);
        $this->assertSame(0, $xpath->query('//article[@data-lomba-ku]/details[@open]')->length);
        $this->assertSame(5, $xpath->query('//details[@data-lomba-nomor]/summary[contains(., "Lihat nomor lomba")]')->length);
        $this->assertSame('6 individu · 5 beregu', trim($xpath->query('(//*[@data-lomba-nomor-jumlah])[2]')->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//*[@data-lomba-biaya-individu or @data-lomba-biaya-beregu]')->length);
        $this->assertStringNotContainsString('Biaya', $bagian->textContent);
        $this->assertStringNotContainsString('Rp ', $bagian->textContent);
        $this->assertSame(1, $xpath->query('//*[@data-sorot-tutup="lomba"]')->length);

        // Selama buka tetap seperti K175: terbuka dan biaya mengikuti sakelar.
        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(5, $xpath->query('//article[@data-lomba-ku]/details[@open]')->length);
        $this->assertSame(5, $xpath->query('//*[@data-lomba-biaya-individu]')->length);
    }

    public function testKelompokUmurDanNomorMatiTidakTampil(): void
    {
        $hidup = $this->tambahKu(['nama' => 'KU Hidup', 'urutan' => 1]);
        $mati  = $this->tambahKu(['nama' => 'KU Tidur', 'urutan' => 2, 'aktif' => 0]);

        $this->tambahNomor($hidup, ['nama' => 'Lari Kancil', 'kategori' => 'putra']);
        $this->tambahNomor($hidup, ['nama' => 'Lari Kancil', 'kategori' => 'putri', 'aktif' => 0]);
        $this->tambahNomor($hidup, ['nama' => 'Lompat Katak', 'kategori' => 'putra', 'aktif' => 0]);
        $this->tambahNomor($hidup, ['nama' => 'Estafet Bangau', 'jenis' => 'beregu', 'kategori' => 'mix', 'jumlah_inti' => 4, 'aktif' => 0]);
        $this->tambahNomor($mati, ['nama' => 'Lari Tupai', 'kategori' => 'putra']);

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(['KU Hidup'], $this->daftarTeks($xpath, '//article[@data-lomba-ku]//h3'));
        $this->assertSame(['Lari Kancil putra'], $this->daftarTeks($xpath, '//ul[@data-lomba-daftar-individu]/li'));
        $this->assertSame(0, $xpath->query('//*[@data-lomba-kolom="putri"]')->length, 'Kolom tanpa nomor tidak ditulis.');
        $this->assertSame(['1 individu'], $this->daftarTeks($xpath, '//*[@data-lomba-nomor-jumlah]'));
        $this->assertSame(0, $xpath->query('//ul[@data-lomba-daftar-beregu]')->length);

        foreach (['KU Tidur', 'Lari Tupai', 'Lompat Katak', 'Estafet Bangau'] as $teks) {
            $hasil->assertDontSee($teks);
        }
    }

    public function testKelompokUmurTanpaNomorAktif(): void
    {
        $ku = $this->tambahKu(['nama' => 'KU Sepi']);
        $this->tambahNomor($ku, ['nama' => 'Lari Senyap', 'aktif' => 0]);

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(['KU Sepi'], $this->daftarTeks($xpath, '//article[@data-lomba-ku]//h3'));
        $this->assertSame('Nomor lomba segera diumumkan.', $this->teks($xpath, '//*[@data-lomba-kosong]'));
        $this->assertSame(0, $xpath->query('//details')->length);
    }

    public function testNomorIndividuCampuranDiBawahKolom(): void
    {
        $ku = $this->tambahKu(['nama' => 'KU Campur']);
        $this->tambahNomor($ku, ['nama' => 'Lari Karangan', 'kategori' => 'putri']);
        $this->tambahNomor($ku, ['nama' => 'Lompat Karangan', 'kategori' => 'mix']);
        $this->tambahNomor($ku, ['nama' => 'Estafet Karangan', 'jenis' => 'beregu', 'kategori' => 'mix', 'jumlah_inti' => 4]);

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(['putri'], array_map(
            static fn (DOMElement $el): string => $el->getAttribute('data-lomba-kolom'),
            iterator_to_array($xpath->query('//*[@data-lomba-kolom]')),
        ));
        $this->assertSame(['Lompat Karangan — Mixed'], $this->daftarTeks($xpath, '//ul[@data-lomba-daftar-campuran]/li'));
        $this->assertSame('Campuran dan beregu', $this->teks($xpath, '//ul[@data-lomba-daftar-campuran]/preceding-sibling::h4'));
        $this->assertSame(['Estafet Karangan — Mixed'], $this->daftarTeks($xpath, '//*[@data-lomba-beregu-kepala]'));
    }

    // ---------- Tahun lahir, jenjang, dan biaya ----------

    public function testTahunLahirJenjangDanBiayaIndividu(): void
    {
        setting('HalamanDepan.tampilkan_biaya', true);
        $belum  = $this->tambahKu(['nama' => 'KU Belum', 'urutan' => 1, 'tahun_lahir_awal' => null, 'tahun_lahir_akhir' => null, 'biaya_individu' => null]);
        $gratis = $this->tambahKu(['nama' => 'KU Gratis', 'urutan' => 2, 'tahun_lahir_awal' => 2016, 'tahun_lahir_akhir' => 2018, 'biaya_individu' => 0]);
        $bayar  = $this->tambahKu(['nama' => 'KU Bayar', 'urutan' => 3, 'tahun_lahir_awal' => 2011, 'tahun_lahir_akhir' => 2014, 'biaya_individu' => 150000]);

        $this->tambahJenjang($gratis, ['A']);
        $this->tambahJenjang($bayar, ['B', 'C']);

        foreach ([$belum, $gratis, $bayar] as $ku) {
            $this->tambahNomor($ku, ['nama' => 'Lari Karangan']);
        }

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(['Tahun lahir segera diumumkan', 'Lahir 2016–2018', 'Lahir 2011–2014'], $this->daftarTeks($xpath, '//*[@data-lomba-tahun-lahir]'));
        $this->assertSame(['Jenjang sekolah segera diumumkan', 'SD/MI', 'SMP/MTs, SMA/SMK/MA'], $this->daftarTeks($xpath, '//*[@data-lomba-jenjang]'));
        $this->assertSame(['Biaya segera diumumkan', 'Gratis', 'Rp 150.000 per atlet per nomor'], $this->daftarTeks($xpath, '//*[@data-lomba-biaya-individu]'));
    }

    // ---------- Nomor beregu ----------

    public function testNomorBereguDanMix(): void
    {
        setting('HalamanDepan.tampilkan_biaya', true);
        $ku = $this->tambahKu(['nama' => 'KU Regu']);

        // Putra dan putri dengan aturan sama digabung; mix dengan jumlah putra/putri.
        $this->tambahNomor($ku, ['nama' => 'Estafet Rusa', 'jenis' => 'beregu', 'kategori' => 'putra', 'jumlah_inti' => 4, 'batas_anggota' => 6, 'biaya_beregu' => 100000]);
        $this->tambahNomor($ku, ['nama' => 'Estafet Rusa', 'jenis' => 'beregu', 'kategori' => 'putri', 'jumlah_inti' => 4, 'batas_anggota' => 6, 'biaya_beregu' => 100000]);
        $this->tambahNomor($ku, ['nama' => 'Estafet Campur', 'jenis' => 'beregu', 'kategori' => 'mix', 'jumlah_inti' => 8, 'batas_anggota' => 10, 'jumlah_putra' => 4, 'jumlah_putri' => 4, 'biaya_beregu' => 150000]);
        // Biaya berbeda: tetap dua baris.
        $this->tambahNomor($ku, ['nama' => 'Tarik Tambang', 'jenis' => 'beregu', 'kategori' => 'putra', 'jumlah_inti' => 5, 'biaya_beregu' => 0]);
        $this->tambahNomor($ku, ['nama' => 'Tarik Tambang', 'jenis' => 'beregu', 'kategori' => 'putri', 'jumlah_inti' => 5, 'batas_anggota' => 5]);
        // Belum diisi sama sekali.
        $this->tambahNomor($ku, ['nama' => 'Estafet Kosong', 'jenis' => 'beregu', 'kategori' => 'mix']);

        $xpath = $this->xpathDari($this->get('/'));
        $baris = $xpath->query('//ul[@data-lomba-daftar-beregu]/li');

        $this->assertSame(5, $baris->length);
        $this->assertSame(['6 beregu'], $this->daftarTeks($xpath, '//*[@data-lomba-nomor-jumlah]'), 'Jumlah menghitung nomor, bukan baris.');
        $this->assertSame(0, $xpath->query('//ul[@data-lomba-daftar-individu]')->length);

        $this->assertSame([
            ['Estafet Rusa — Putra, Putri', '4 atlet inti per regu', 'Rp 100.000 per regu'],
            ['Estafet Campur — Mixed', '8 atlet inti per regu', 'Minimal 4 putra dan 4 putri', 'Rp 150.000 per regu'],
            ['Tarik Tambang — Putra', '5 atlet per regu', 'Gratis'],
            ['Tarik Tambang — Putri', '5 atlet per regu', 'Biaya regu segera diumumkan'],
            ['Estafet Kosong — Mixed', 'Biaya regu segera diumumkan'],
        ], array_map(fn (DOMElement $li): array => [
            $this->teksSimpul($xpath->query('.//*[@data-lomba-beregu-kepala]', $li)->item(0)),
            ...array_map($this->teksSimpul(...), iterator_to_array($xpath->query('.//ul[@data-lomba-beregu-info]/li', $li))),
        ], iterator_to_array($baris)));
    }

    public function testMixDenganSatuJumlahSaja(): void
    {
        setting('HalamanDepan.tampilkan_biaya', true);
        $ku = $this->tambahKu(['nama' => 'KU Mix']);
        $this->tambahNomor($ku, ['nama' => 'Estafet Putra Saja', 'jenis' => 'beregu', 'kategori' => 'mix', 'batas_anggota' => 6, 'jumlah_putra' => 2, 'biaya_beregu' => 50000]);

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(
            ['Minimal 2 putra', 'Rp 50.000 per regu'],
            $this->daftarTeks($xpath, '//ul[@data-lomba-beregu-info]/li'),
        );
    }

    // ---------- Sakelar biaya ----------

    public function testBiayaDisembunyikanLewatPengaturan(): void
    {
        setting('HalamanDepan.tampilkan_biaya', false);

        $ku = $this->tambahKu(['nama' => 'KU Rahasia', 'biaya_individu' => 150000]);
        $this->tambahNomor($ku, ['nama' => 'Lari Karangan']);
        // Hanya biayanya yang berbeda: digabung karena biaya tidak tampil.
        $this->tambahNomor($ku, ['nama' => 'Estafet Rusa', 'jenis' => 'beregu', 'kategori' => 'putra', 'jumlah_inti' => 4, 'biaya_beregu' => 100000]);
        $this->tambahNomor($ku, ['nama' => 'Estafet Rusa', 'jenis' => 'beregu', 'kategori' => 'putri', 'jumlah_inti' => 4, 'biaya_beregu' => 120000]);
        // Tanpa keterangan lain: daftar keterangan tidak dibuat.
        $this->tambahNomor($ku, ['nama' => 'Estafet Kosong', 'jenis' => 'beregu', 'kategori' => 'mix', 'biaya_beregu' => 90000]);

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(['KU Rahasia'], $this->daftarTeks($xpath, '//article[@data-lomba-ku]//h3'));
        $this->assertSame(0, $xpath->query('//*[@data-lomba-biaya-individu or @data-lomba-biaya-beregu]')->length);
        $this->assertSame(['Tahun lahir', 'Jenjang sekolah'], $this->daftarTeks($xpath, '//dl[@data-lomba-ku-info]//dt'));
        $this->assertStringContainsString('Rincian biaya tampil di langkah pembayaran saat Anda mendaftar.', $this->teks($xpath, '//*[@data-lomba-pengantar]'));
        $this->assertSame(['Estafet Rusa — Putra, Putri', 'Estafet Kosong — Mixed'], $this->daftarTeks($xpath, '//*[@data-lomba-beregu-kepala]'));
        $this->assertSame(['4 atlet per regu'], $this->daftarTeks($xpath, '//ul[@data-lomba-beregu-info]/li'));

        foreach (['Rp', 'Gratis', 'Biaya segera diumumkan', 'Biaya tim', 'Biaya individu'] as $teks) {
            $hasil->assertDontSee($teks);
        }
    }

    public function testBiayaDisembunyikanSecaraBawaan(): void
    {
        // K74: rincian biaya halaman depan disembunyikan sampai admin menyalakannya.
        $ku = $this->tambahKu(['nama' => 'KU Terbuka', 'biaya_individu' => 150000]);
        $this->tambahNomor($ku, ['nama' => 'Lari Karangan']);

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        $this->assertSame([], $this->daftarTeks($xpath, '//*[@data-lomba-biaya-individu]'));
        $hasil->assertDontSee('Rp 150.000');
        $this->assertStringContainsString('Rincian biaya tampil di langkah pembayaran', $this->teks($xpath, '//*[@data-lomba-pengantar]'));

        setting('HalamanDepan.tampilkan_biaya', true);
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(['Rp 150.000 per atlet per nomor'], $this->daftarTeks($xpath, '//*[@data-lomba-biaya-individu]'));
        $this->assertStringContainsString('Biaya individu dihitung per atlet', $this->teks($xpath, '//*[@data-lomba-pengantar]'));
    }

    public function testSakelarBiayaDiPanelAdmin(): void
    {
        $alamat  = 'admin/pengaturan/halaman-depan';
        $sakelar = '//input[@type="checkbox" and @name="tampilkan_biaya" and @value="1"]';

        // Bawaan: mati (K74).
        $kotak = $this->xpathDari($this->bukaSebagaiAdmin($alamat . '?tab=lomba'))->query($sakelar)->item(0);
        $this->assertNotNull($kotak);
        $this->assertFalse($kotak->hasAttribute('checked'));

        // Dicentang lalu tidak dicentang: dimatikan.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($alamat, ['tampilkan_biaya' => '1']), $alamat, 'Isi halaman depan tersimpan.');
        $this->assertTrue($this->xpathDari($this->bukaSebagaiAdmin($alamat . '?tab=lomba'))->query($sakelar)->item(0)->hasAttribute('checked'));
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($alamat, []), $alamat, 'Isi halaman depan tersimpan.');
        $this->assertFalse(setting('HalamanDepan.tampilkan_biaya'));
        $this->assertFalse($this->xpathDari($this->bukaSebagaiAdmin($alamat . '?tab=lomba'))->query($sakelar)->item(0)->hasAttribute('checked'));

        // Isian lain salah: tidak tersimpan; formulir dibuka di pil isian yang salah.
        $hasil = $this->kirimSebagaiAdmin($alamat, ['tampilkan_biaya' => '1', 'judul' => str_repeat('a', 151)]);
        $hasil->assertOK();
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan="gambar"]')->length);
        $this->assertFalse(setting('HalamanDepan.tampilkan_biaya'));

        // Dicentang: dinyalakan lagi.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($alamat, ['tampilkan_biaya' => '1']), $alamat, 'Isi halaman depan tersimpan.');
        $this->assertTrue(setting('HalamanDepan.tampilkan_biaya'));
    }

    // ---------- Escape ----------

    public function testTeksAdminDiEscape(): void
    {
        $ku = $this->tambahKu(['nama' => 'KU <b>Tebal</b>']);
        $this->tambahNomor($ku, ['nama' => 'Lari <script>alert(1)</script>']);
        $this->tambahNomor($ku, ['nama' => 'Estafet <i>Miring</i> & "Kutip"', 'jenis' => 'beregu', 'kategori' => 'mix', 'jumlah_inti' => 4]);

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(['KU <b>Tebal</b>'], $this->daftarTeks($xpath, '//article[@data-lomba-ku]//h3'));
        $this->assertSame(['Lari <script>alert(1)</script> putra'], $this->daftarTeks($xpath, '//ul[@data-lomba-daftar-individu]/li'));
        $this->assertSame(['Estafet <i>Miring</i> & "Kutip" — Mixed'], $this->daftarTeks($xpath, '//*[@data-lomba-beregu-kepala]'));

        $hasil->assertDontSee('<b>Tebal</b>');
        $hasil->assertDontSee('<script>alert(1)</script>');
        $hasil->assertDontSee('<i>Miring</i>');
        $this->assertSame(0, $xpath->query('//section[@id="lomba"]//b | //section[@id="lomba"]//script | //section[@id="lomba"]//i')->length);
    }

    // ---------- Bantuan ----------

    /**
     * @param array<string, mixed> $isian
     */
    private function tambahKu(array $isian): int
    {
        $this->db->table('kelompok_umur')->insert($isian + [
            'tahun_lahir_awal'  => 2016,
            'tahun_lahir_akhir' => 2018,
            'biaya_individu'    => null,
            'urutan'            => 1,
            'aktif'             => 1,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * @param array<string, mixed> $isian
     */
    private function tambahNomor(int $kelompokUmur, array $isian): void
    {
        static $urutan = 0;

        $this->db->table('nomor_lomba')->insert($isian + [
            'kelompok_umur_id' => $kelompokUmur,
            'jenis'            => 'individu',
            'kategori'         => 'putra',
            'urutan'           => ++$urutan,
            'aktif'            => 1,
        ]);
    }

    /**
     * @param list<string> $jenjang
     */
    private function tambahJenjang(int $kelompokUmur, array $jenjang): void
    {
        foreach ($jenjang as $kode) {
            $this->db->table('kelompok_umur_jenjang')->insert(['kelompok_umur_id' => $kelompokUmur, 'jenjang' => $kode]);
        }
    }

    /**
     * @return list<string>
     */
    private function daftarTeks(DOMXPath $xpath, string $kueri): array
    {
        return array_map($this->teksSimpul(...), iterator_to_array($xpath->query($kueri)));
    }

    private function teks(DOMXPath $xpath, string $kueri): string
    {
        $simpul = $xpath->query($kueri)->item(0);
        $this->assertNotNull($simpul, "Tidak ditemukan: {$kueri}");

        return $this->teksSimpul($simpul);
    }

    private function teksSimpul(DOMNode $simpul): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $simpul->textContent));
    }
}
