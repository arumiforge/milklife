<?php

use App\Controllers\JadwalController;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\MenuPublik;
use App\Libraries\Panel\PaketPendaftaran;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Jadwal pertandingan (F9-07): tanggal, jam mulai, dan lokasi per babak,
 * halaman admin (isi semua babak sekaligus dan dari halaman babak), halaman
 * publik `/jadwal` bersakelar bawaan mati, status otomatis, unduhan PDF per
 * hari, paket pindah server, transaksi yang tidak terganggu status gagal
 * yang tertinggal di koneksi, serta tab hari dan penjaga versi per hari
 * (F15-36, K304 butir 5).
 *
 * @internal
 */
final class JadwalPertandinganTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const HARI_LALU   = '2020-07-15';
    private const HARI_NANTI  = '2099-12-05';
    private const HARI_NANTI2 = '2099-12-06';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        // Tanpa tanggal acara: isian hari berupa pilihan tanggal bebas. Hari lomba diuji di JadwalSesiButirTest.
        setting()->forget('Acara.tanggal_mulai');
        setting()->forget('Acara.tanggal_selesai');

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    // ---------- Sakelar dan hak akses ----------

    public function testSakelarBawaanMatiMenjawab404DanMenuTersembunyi(): void
    {
        $this->assertFalse(JadwalController::tampil());
        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '07:00']);

        foreach (['jadwal', 'jadwal/' . self::HARI_NANTI . '/pdf'] as $alamat) {
            try {
                $this->get($alamat);
                $this->fail('Alamat ' . $alamat . ' seharusnya 404 selama sakelar mati.');
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertNotContains('Jadwal', array_column(MenuPublik::butir(), 'label'));

        setting('HalamanDepan.tampil_jadwal', true);
        $this->assertContains('Jadwal', array_column(MenuPublik::butir(), 'label'));
        $this->get('jadwal')->assertOK();
    }

    public function testHalamanAdminHanyaUntukAdmin(): void
    {
        foreach (['admin/jadwal-pertandingan', 'admin/jadwal-pertandingan/' . self::HARI_NANTI . '/pdf'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        foreach (['admin/jadwal-pertandingan', 'admin/hasil/babak/1/jadwal', 'admin/pengaturan/halaman-depan/jadwal'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat, 'post');
        }

        $this->assertTokenCsrfWajib('admin/jadwal-pertandingan', ['babak' => []]);
    }

    public function testSakelarDariPengaturanDanHalamanJadwal(): void
    {
        $this->assertTokenCsrfWajib('admin/pengaturan/halaman-depan/jadwal', ['tampil_jadwal' => '1']);

        $pengaturan = $this->bukaSebagaiAdmin('admin/pengaturan/halaman-depan?tab=halaman');
        $pengaturan->assertOK();
        $this->assertSame(1, $this->xpathDari($pengaturan)->query('//form[@action="' . site_url('admin/pengaturan/halaman-depan/jadwal') . '"]//input[@name="tampil_jadwal"][not(@checked)]')->length);

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/halaman-depan/jadwal', ['tampil_jadwal' => '1']);
        $hasil->assertRedirectTo(site_url('admin/pengaturan/halaman-depan') . '?tab=halaman#halaman-jadwal');
        $this->assertTrue(JadwalController::tampil());

        // Dari halaman Jadwal pertandingan: sakelar komponen mengirim 0 lalu 1 (atau 0 saja).
        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/halaman-depan/jadwal', ['tampil_jadwal' => '0', 'kembali' => 'jadwal-pertandingan']);
        $hasil->assertRedirectTo(site_url('admin/jadwal-pertandingan') . '#sakelar-jadwal');
        $this->assertFalse(JadwalController::tampil());

        $halaman = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan');
        $halaman->assertOK();
        $this->assertSame(1, $this->xpathDari($halaman)->query('//section[@id="sakelar-jadwal"]//input[@type="checkbox"][@name="tampil_jadwal"][not(@checked)]')->length);
    }

    // ---------- Isi jadwal ----------

    public function testIsiSemuaBabakSekaligusLaluTampilDiHalamanPublik(): void
    {
        $babak = $this->babakContoh();

        $halaman = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan');
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(3, $xpath->query('//li[@data-baris-jadwal]')->length);
        // Satu gaya pemilih tanggal di semua halaman admin (K89, F9-17).
        $this->assertSame(3, $xpath->query('//input[@type="date"][starts-with(@name, "babak[")]')->length);
        $this->assertSame(1, $xpath->query('//input[@type="date"][@id="urut-tanggal"]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/pilih-tanggal")]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-pemilih-tanggal]|//script[contains(@src, "pemilih-tanggal-tw")]')->length);

        $simpan = $this->simpanTab(JadwalPertandingan::HARI_BELUM, ['babak' => [
            $babak['penyisihan'] => ['tanggal' => '05/12/2099', 'jam_mulai' => '7.30', 'lokasi' => '  Lintasan   utama '],
            $babak['final']      => ['tanggal' => '5-12-2099', 'jam_mulai' => '10:00', 'lokasi' => ''],
            $babak['putri']      => ['tanggal' => '06/12/2099', 'jam_mulai' => '', 'lokasi' => 'Lapangan B'],
        ]]);
        $this->assertBerhasilDialihkan($simpan, 'admin/jadwal-pertandingan?hari=belum', 'Jadwal pertandingan disimpan');

        $this->assertSame([self::HARI_NANTI, '07:30:00', 'Lintasan utama'], $this->jadwalDb($babak['penyisihan']));
        $this->assertSame([self::HARI_NANTI, '10:00:00', null], $this->jadwalDb($babak['final']));
        $this->assertSame([self::HARI_NANTI2, null, 'Lapangan B'], $this->jadwalDb($babak['putri']));

        // Isian tanggal baku `YYYY-MM-DD`, ditampilkan pilih-tanggal.js sebagai Tanggal, Bulan, Tahun (K89).
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertSame(self::HARI_NANTI, $xpath->query('//input[@name="babak[' . $babak['penyisihan'] . '][tanggal]"]')->item(0)->getAttribute('value'));
        // Jam di isian jam 24 jam (K217): teks bertitik, bukan `<input type="time">`.
        $jam = $xpath->query('//input[@name="babak[' . $babak['penyisihan'] . '][jam_mulai]"]')->item(0);
        $this->assertSame('07.30', $jam->getAttribute('value'));
        $this->assertSame('text', $jam->getAttribute('type'));
        $this->assertSame('jam', $jam->getAttribute('data-kotak'));
        $this->assertSame(0, $xpath->query('//input[@type="time" or @type="datetime-local"]')->length);
        $this->assertSame('07.00', $xpath->query('//input[@id="urut-jam"]')->item(0)->getAttribute('value'));
        $this->assertSame('', $xpath->query('//input[@name="jam_mulai"][@id="sesi-baru-jam_mulai"]')->item(0)->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/isian-jam")]/following-sibling::script[contains(@src, "js/admin-jadwal-pertandingan")]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-unduh-hari]//a[@data-menu-unduh-jenis="pdf"]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-unduh-hari]//a[@data-flyer-jpg="jadwal"]')->length);

        setting('HalamanDepan.tampil_jadwal', true);

        // Tanpa ?hari: hari terdekat berikutnya, urut jam.
        $publik = $this->get('jadwal');
        $publik->assertOK();
        $xpath = $this->xpathDari($publik);
        $this->assertSame([self::HARI_NANTI, self::HARI_NANTI2], array_map(static fn (DOMElement $a): string => $a->getAttribute('data-hari'), iterator_to_array($xpath->query('//nav[@data-tab-hari]//a'))));
        $this->assertSame(self::HARI_NANTI, $xpath->query('//nav[@data-tab-hari]//a[@aria-current="page"]')->item(0)->getAttribute('data-hari'));
        $this->assertSame('Sabtu, 5 Desember 2099', trim($xpath->query('//*[@data-judul-hari]')->item(0)->textContent));

        $baris = $xpath->query('//table[@data-tabel-jadwal]/tbody/tr');
        $this->assertSame(2, $baris->length);
        $this->assertSame([(string) $babak['penyisihan'], (string) $babak['final']], [$baris->item(0)->getAttribute('data-babak'), $baris->item(1)->getAttribute('data-babak')]);
        $this->assertStringContainsString('07.30', $baris->item(0)->textContent);
        $this->assertStringNotContainsString('WIB', (string) $publik->getBody(), 'K217: jam tanpa WIB.');
        $this->assertStringContainsString('Lari 60 m', $baris->item(0)->textContent);
        $this->assertStringContainsString('Putra', $baris->item(0)->textContent);
        $this->assertStringContainsString('KU 10', $baris->item(0)->textContent);
        $this->assertStringContainsString('Penyisihan', $baris->item(0)->textContent);
        $this->assertStringContainsString('Lintasan utama', $baris->item(0)->textContent);
        $this->assertSame(['belum', 'belum'], [$baris->item(0)->getAttribute('data-status'), $baris->item(1)->getAttribute('data-status')]);
        $this->assertSame(2, $xpath->query('//ol[@data-daftar-kartu-jadwal]/li')->length);
        $this->assertSame(site_url('jadwal/' . self::HARI_NANTI . '/pdf'), $xpath->query('//a[@data-unduh-jadwal]')->item(0)->getAttribute('href'));

        // Hari lain lewat tab; tanggal yang tidak ada kembali ke bawaan.
        $kedua = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI_NANTI2)));
        $this->assertSame([(string) $babak['putri']], array_map(static fn (DOMElement $tr): string => $tr->getAttribute('data-babak'), iterator_to_array($kedua->query('//table[@data-tabel-jadwal]/tbody/tr'))));
        $this->assertStringContainsString('Menyusul', $kedua->query('//table[@data-tabel-jadwal]/tbody/tr')->item(0)->textContent);
        // Alamat bersih per hari (K266): alamat ?hari= lama dialihkan permanen, penggal tak dikenal 404.
        $lama = $this->get('jadwal?hari=' . self::HARI_NANTI2);
        $lama->assertStatus(301);
        $this->assertSame(site_url('jadwal/' . JadwalPertandingan::penggalHari(self::HARI_NANTI2)), $lama->response()->getHeaderLine('Location'));
        $this->assertSame(1, $kedua->query('//nav[@data-tab-hari]//a[@href="' . site_url('jadwal/' . JadwalPertandingan::penggalHari(self::HARI_NANTI2)) . '"]')->length);
        $this->assertSame('rabu-9-des', JadwalPertandingan::penggalHari('2026-12-09'));
        try {
            $this->get('jadwal/senin-1-jan');
            $this->fail('Penggal hari yang tidak ada di jadwal seharusnya 404.');
        } catch (\CodeIgniter\Exceptions\PageNotFoundException) {
        }
        $this->assertSame(self::HARI_NANTI, $this->xpathDari($this->get('jadwal?hari=2001-01-01'))->query('//nav[@data-tab-hari]//a[@aria-current="page"]')->item(0)->getAttribute('data-hari'));
    }

    public function testBabakTanpaTanggalTidakTampilDanKeadaanKosong(): void
    {
        $this->babakContoh();
        setting('HalamanDepan.tampil_jadwal', true);

        $halaman = $this->get('jadwal');
        $halaman->assertOK();
        $halaman->assertSee('Jadwal belum diumumkan');
        $this->assertSame(0, $this->xpathDari($halaman)->query('//table[@data-tabel-jadwal]')->length);
    }

    public function testIsianSalahTidakAdaYangTersimpan(): void
    {
        $babak = $this->babakContoh();

        $hasil = $this->simpanTab(JadwalPertandingan::HARI_BELUM, ['babak' => [
            $babak['penyisihan'] => ['tanggal' => '05/12/2099', 'jam_mulai' => '07:30', 'lokasi' => ''],
            $babak['final']      => ['tanggal' => '31/02/2099', 'jam_mulai' => '7.5', 'lokasi' => str_repeat('L', JadwalPertandingan::LOKASI_MAKSIMAL + 1)],
            $babak['putri']      => ['tanggal' => '', 'jam_mulai' => '08:00', 'lokasi' => ''],
        ]]);
        $hasil->assertRedirectTo(JadwalPertandingan::tautanTab(JadwalPertandingan::HARI_BELUM, 'jadwal-babak-' . $babak['final']));
        $hasil->assertSessionHas('pesan_galat');

        $galat = session('galat_jadwal');
        $this->assertSame(['tanggal', 'jam_mulai', 'lokasi'], array_keys($galat[$babak['final']]));
        $this->assertStringContainsString('Isi tanggalnya juga', $galat[$babak['putri']]['tanggal']);
        $this->assertSame([null, null, null], $this->jadwalDb($babak['penyisihan']));

        $halaman = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan', ['galat_jadwal' => $galat, 'isian_jadwal' => [$babak['final'] => ['tanggal' => '31/02/2099', 'jam_mulai' => '7.5']]]);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame('31/02/2099', $xpath->query('//input[@name="babak[' . $babak['final'] . '][tanggal]"]')->item(0)->getAttribute('value'));
        $jam = $xpath->query('//input[@name="babak[' . $babak['final'] . '][jam_mulai]"]')->item(0);
        $this->assertSame('true', $jam->getAttribute('aria-invalid'));
        $this->assertSame('7.5', $jam->getAttribute('value'), 'Isian yang tidak terbaca tampil apa adanya.');
        $this->assertSame('babak-' . $babak['final'] . '-jam-galat', $jam->getAttribute('aria-describedby'));
        $this->assertStringContainsString('Jam mulai "7.5" belum benar. Tulis jam dan menit dengan 4 angka, misalnya 07.00 atau 13.30.', (string) $halaman->getBody());
    }

    public function testJadwalDariHalamanBabak(): void
    {
        $babak = $this->babakContoh();
        $id    = $babak['final'];

        $halaman = $this->bukaSebagaiAdmin('admin/hasil/babak/' . $id);
        $halaman->assertOK();
        $this->assertSame(1, $this->xpathDari($halaman)->query('//section[@id="jadwal-babak"]//form[@action="' . site_url('admin/hasil/babak/' . $id . '/jadwal') . '"]//input[@type="date"][@name="tanggal"]')->length);

        $simpan = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $id . '/jadwal', ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '09:15', 'lokasi' => 'Lintasan utama']);
        $simpan->assertRedirectTo(site_url('admin/hasil/babak/' . $id) . '#jadwal-babak');
        $simpan->assertSessionHas('pesan_sukses', 'Jadwal babak tersimpan.');
        $this->assertSame([self::HARI_NANTI, '09:15:00', 'Lintasan utama'], $this->jadwalDb($id));

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $id));
        $this->assertSame(self::HARI_NANTI, $xpath->query('//input[@name="tanggal"]')->item(0)->getAttribute('value'));
        $this->assertSame('09.15', $xpath->query('//input[@name="jam_mulai"]')->item(0)->getAttribute('value'));
        $this->assertSame('text', $xpath->query('//input[@name="jam_mulai"]')->item(0)->getAttribute('type'));

        $salah = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $id . '/jadwal', ['tanggal' => self::HARI_NANTI, 'jam_mulai' => 'pagi', 'lokasi' => '']);
        $salah->assertRedirectTo(site_url('admin/hasil/babak/' . $id) . '#jadwal-babak');
        $salah->assertSessionHas('galat_jadwal_babak');
        $this->assertSame([self::HARI_NANTI, '09:15:00', 'Lintasan utama'], $this->jadwalDb($id));

        // Mengosongkan semua = belum dijadwalkan.
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $id . '/jadwal', ['tanggal' => '', 'jam_mulai' => '', 'lokasi' => '']);
        $this->assertSame([null, null, null], $this->jadwalDb($id));

        $this->expectException(PageNotFoundException::class);
        $this->kirimSebagaiAdmin('admin/hasil/babak/999999/jadwal', ['tanggal' => self::HARI_NANTI]);
    }

    // ---------- Nomor acara (F11-07) ----------

    public function testNomorAcaraOtomatisDariUrutanJadwal(): void
    {
        $babak  = $this->babakContoh();
        $jadwal = new JadwalPertandingan();
        // Final disimpan lebih dulu, tetapi Penyisihan lebih pagi, jadi Penyisihan nomor pertama.
        $jadwal->simpan($babak['final'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10:00']);
        $jadwal->simpan($babak['penyisihan'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '07:30']);
        $tambahan = (new HasilLomba())->tambahBabak($this->idInduk['lari60putri'], 'Penyisihan', false, 'kosong')['id'];

        // Sebelum diberi nomor: babak tampil wajar tanpa kolom Kode (K139).
        setting('HalamanDepan.tampil_jadwal', true);
        $xpath = $this->xpathDari($this->get('jadwal'));
        $this->assertSame(0, $xpath->query('//table[@data-tabel-jadwal]//th[normalize-space()="Kode"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-nomor-acara]')->length);

        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertSame('101', $admin->query('//form[@action="' . site_url('admin/jadwal-pertandingan/nomor-acara') . '"]//input[@name="awal"]')->item(0)->getAttribute('value'));

        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak['putri'] . '/jadwal', ['tanggal' => self::HARI_NANTI2, 'jam_mulai' => '', 'lokasi' => '']);

        $beri = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/nomor-acara', ['awal' => '201']);
        $beri->assertRedirectTo(site_url('admin/jadwal-pertandingan') . '#nomor-acara');
        $this->assertSame('Kode 201 sampai 203 diberikan berurutan menurut jadwal (3 kode).', $_SESSION['pesan_jendela']['isi']);

        $this->assertSame(201, $this->acaraDb($babak['penyisihan']));
        $this->assertSame(202, $this->acaraDb($babak['final']));
        $this->assertSame(203, $this->acaraDb($babak['putri']));
        $this->assertNull($this->acaraDb($tambahan));
        $this->assertSame(201, (int) setting('NomorAcara.awal'));

        // Tampil di jadwal publik (tabel dan kartu), PDF jadwal, lembar juri, dan isian admin.
        $xpath = $this->xpathDari($this->get('jadwal'));
        $this->assertSame(1, $xpath->query('//table[@data-tabel-jadwal]//th[normalize-space()="Kode"]')->length);
        $this->assertSame('201', trim($xpath->query('//table[@data-tabel-jadwal]/tbody/tr[@data-babak="' . $babak['penyisihan'] . '"]/td[1]')->item(0)->textContent));
        $this->assertSame('Kode 202', trim($xpath->query('//li[@data-babak="' . $babak['final'] . '"]//*[@data-nomor-acara]')->item(0)->textContent));

        $html = (new App\Libraries\Hasil\UnduhanJadwal(self::HARI_NANTI, (new JadwalPertandingan())->perHari()[self::HARI_NANTI]))->html();
        $this->assertStringContainsString('<th width="13mm">Kode</th>', $html);

        $juri = $this->bukaSebagaiAdmin('admin/juri');
        $this->assertStringContainsString('Kode 201 · Penyisihan', html_entity_decode((string) $juri->getBody()));
        $this->assertStringContainsString('Kode 202 · ', html_entity_decode((string) $this->bukaSebagaiAdmin('admin/juri/babak/' . $babak['final'])->getBody()));

        // Satu tab hari per halaman (F15-36): Final putri di hari kedua, babak tambahan di Belum dijadwalkan.
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=' . self::HARI_NANTI2));
        $this->assertSame('203', $admin->query('//input[@name="babak[' . $babak['putri'] . '][nomor_acara]"]')->item(0)->getAttribute('value'));
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=belum'));
        $this->assertSame('', $admin->query('//input[@name="babak[' . $tambahan . '][nomor_acara]"]')->item(0)->getAttribute('value'));
        $this->assertSame('201', $admin->query('//input[@name="awal"]')->item(0)->getAttribute('value'));

        // Diberi ulang: nomor lama diganti, tidak bertabrakan.
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/nomor-acara', ['awal' => '202']);
        $this->assertSame([202, 203, 204], [$this->acaraDb($babak['penyisihan']), $this->acaraDb($babak['final']), $this->acaraDb($babak['putri'])]);
    }

    public function testNomorAcaraDiubahPerBabakDanTidakBolehKembar(): void
    {
        $babak = $this->babakContoh();
        $isi   = static fn (string $acara): array => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '', 'lokasi' => '', 'nomor_acara' => $acara];

        $simpan = $this->simpanTab(JadwalPertandingan::HARI_BELUM, ['babak' => [
            $babak['penyisihan'] => $isi('105'),
            $babak['final']      => $isi(' 110 '),
            $babak['putri']      => $isi(''),
        ]]);
        $this->assertBerhasilDialihkan($simpan, 'admin/jadwal-pertandingan?hari=belum', 'Jadwal pertandingan disimpan');
        $this->assertSame([105, 110, null], [$this->acaraDb($babak['penyisihan']), $this->acaraDb($babak['final']), $this->acaraDb($babak['putri'])]);

        // Kembar dengan babak lain atau bukan angka: tidak ada yang tersimpan.
        $kembar = $this->simpanTab(self::HARI_NANTI, ['babak' => [
            $babak['putri'] => $isi('110'),
        ]]);
        $kembar->assertSessionHas('galat_jadwal');
        $this->assertStringContainsString('Kode 110 sudah dipakai Lari 60 m putra KU 10 Final', session('galat_jadwal')[$babak['putri']]['nomor_acara']);
        $this->assertNull($this->acaraDb($babak['putri']));

        $this->assertArrayHasKey('nomor_acara', (new JadwalPertandingan())->simpanBanyak([$babak['putri'] => $isi('A1')])[$babak['putri']]);
        $this->assertArrayHasKey('nomor_acara', (new JadwalPertandingan())->simpanBanyak([$babak['putri'] => $isi('0')])[$babak['putri']]);

        // Bertukar nomor dalam satu simpanan boleh.
        $this->assertSame([], (new JadwalPertandingan())->simpanBanyak([$babak['penyisihan'] => $isi('110'), $babak['final'] => $isi('105')]));
        $this->assertSame([110, 105], [$this->acaraDb($babak['penyisihan']), $this->acaraDb($babak['final'])]);

        // Dari halaman babak; formulir tanpa kotak nomor acara tidak mengubahnya.
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak['putri'] . '/jadwal', ['tanggal' => self::HARI_NANTI2, 'jam_mulai' => '', 'lokasi' => '', 'nomor_acara' => '120']);
        $this->assertSame(120, $this->acaraDb($babak['putri']));
        $this->assertSame('120', $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak['putri']))->query('//input[@name="nomor_acara"]')->item(0)->getAttribute('value'));
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak['putri'] . '/jadwal', ['tanggal' => self::HARI_NANTI2, 'jam_mulai' => '08:00', 'lokasi' => '']);
        $this->assertSame(120, $this->acaraDb($babak['putri']));

        // Nomor awal salah atau belum ada babak terjadwal.
        $salah = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/nomor-acara', ['awal' => 'seratus']);
        $salah->assertSessionHas('pesan_galat');
        $this->assertSame(['awal' => null, 'galat' => 'Kode awal terlalu besar untuk 3 babak. Kode paling besar 9999.'], JadwalPertandingan::periksaAwal('9998', 3));
        $this->assertSame(['awal' => 9997, 'galat' => null], JadwalPertandingan::periksaAwal('9997', 3));
        $this->assertSame(110, $this->acaraDb($babak['penyisihan']));
    }

    public function testNomorAcaraDiHasilDaftarSeriDanUnduhan(): void
    {
        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['final'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10:00', 'lokasi' => '', 'nomor_acara' => '107']);

        $hasil = new HasilLomba();
        $nomor = $hasil->nomor($this->idInduk['lari60putra']);
        $semua = $hasil->semuaBabak($nomor);
        $this->assertSame([null, 107], array_column($semua, 'nomor_acara'));
        $this->assertSame(107, $hasil->babak($babak['final'])['nomor_acara']);

        // Halaman hasil admin dan PDF hasil.
        $this->assertStringContainsString('Kode 107', (string) $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->idInduk['lari60putra'])->getBody());
        // PDF hasil = Buku Hasil satu nomor (F15-26): babak tanpa hasil belum dicetak; kode di judul babak diuji di BukuHasilTest.
        $this->assertStringContainsString(App\Libraries\Hasil\BukuHasil::KOSONG_NOMOR, (new App\Libraries\Hasil\UnduhanHasil($nomor, $semua))->html());

        // Excel hasil: kolom Kode hanya bila ada babak bernomor.
        $lembar = (new App\Libraries\Hasil\UnduhanHasil($nomor, $semua))->excel()->lembar();
        $this->assertSame('Kode', $lembar->getSheet(1)->getCell('A1')->getValue());
        $this->assertSame(107, (int) $lembar->getSheet(1)->getCell('A2')->getValue());
        $tanpa = (new App\Libraries\Hasil\UnduhanHasil($nomor, [$semua[0]]))->excel()->lembar();
        $this->assertSame(App\Libraries\Istilah::laporan('peringkat'), $tanpa->getSheet(0)->getCell('A1')->getValue());

        // Daftar seri: bagan, halaman admin, PDF, dan Excel.
        $seri = new App\Libraries\Hasil\SeriLintasan();
        $this->assertSame(107, $seri->babak($babak['final'])['nomor_acara']);
        $this->assertSame([null, 107], array_column($seri->bagan($this->idInduk['lari60putra'], false), 'nomor_acara'));
        $this->assertStringContainsString('Kode 107 · Final', html_entity_decode((string) $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['final'])->getBody()));
        $daftar = [['babak' => $seri->babak($babak['final']), 'seri' => [0 => []], 'lolos' => '']];
        $this->assertStringContainsString('Kode 107 · Lari 60 m', (new App\Libraries\Hasil\UnduhanSeri('Lari 60 m', $daftar))->html());
    }

    // ---------- Status ----------

    public function testStatusOtomatisDanPilihHari(): void
    {
        $kini  = new DateTimeImmutable('2026-12-05 08:00');
        $babak = static fn (?string $tanggal, ?string $jam, bool $terbit = false, bool $adaHasil = false): array => ['tanggal' => $tanggal, 'jam' => $jam, 'terbit' => $terbit, 'ada_hasil' => $adaHasil];

        $this->assertSame('belum', JadwalPertandingan::status($babak(null, null), $kini));
        $this->assertSame('belum', JadwalPertandingan::status($babak('2026-12-05', '08:01'), $kini));
        $this->assertSame('berlangsung', JadwalPertandingan::status($babak('2026-12-05', '08:00'), $kini));
        $this->assertSame('berlangsung', JadwalPertandingan::status($babak('2026-12-05', null), $kini));
        $this->assertSame('berlangsung', JadwalPertandingan::status($babak('2026-12-04', '15:00', true, false), $kini));
        $this->assertSame('belum', JadwalPertandingan::status($babak('2026-12-06', '07:00', false, true), $kini));
        $this->assertSame('selesai', JadwalPertandingan::status($babak('2026-12-05', '07:00', true, true), $kini));

        $hari = ['2026-12-04', '2026-12-06', '2026-12-07'];
        $this->assertNull(JadwalPertandingan::pilihHari([], null, $kini));
        $this->assertSame('2026-12-06', JadwalPertandingan::pilihHari($hari, null, $kini));
        $this->assertSame('2026-12-04', JadwalPertandingan::pilihHari($hari, '2026-12-04', $kini));
        $this->assertSame('2026-12-06', JadwalPertandingan::pilihHari($hari, 'bukan-tanggal', $kini));
        $this->assertSame('2026-12-07', JadwalPertandingan::pilihHari($hari, null, new DateTimeImmutable('2027-01-01')));

        $this->assertSame('Rabu, 15 Juli 2026', JadwalPertandingan::namaHari('2026-07-15'));
        $this->assertSame(' min="2025-01-01" max="2028-12-31"', JadwalPertandingan::rentangIsian(new DateTimeImmutable('2026-07-15')));

        foreach (['05/12/2026', '5-12-2026', '2026-12-05', '5.12.2026'] as $teks) {
            $this->assertSame('2026-12-05', JadwalPertandingan::periksa(['tanggal' => $teks])['data']['tanggal'], $teks);
        }

        foreach (['7.30' => '07:30:00', '07:30' => '07:30:00', '07.30' => '07:30:00', '0730' => '07:30:00', '23:59' => '23:59:00', '07:30:00' => '07:30:00'] as $teks => $jam) {
            $this->assertSame($jam, JadwalPertandingan::periksa(['tanggal' => '05/12/2026', 'jam_mulai' => $teks])['data']['jam_mulai'], $teks);
        }

        foreach (['7.5', '24.00', '7 PM', '07.30 WIB'] as $teks) {
            $this->assertArrayHasKey('jam_mulai', JadwalPertandingan::periksa(['tanggal' => '05/12/2026', 'jam_mulai' => $teks])['galat'], $teks);
        }

        $this->assertSame(['tanggal' => null, 'jam_mulai' => null, 'lokasi' => null], JadwalPertandingan::periksa([])['data']);
        $this->assertArrayHasKey('tanggal', JadwalPertandingan::periksa(['tanggal' => '1999-12-05'])['galat']);
    }

    public function testStatusDiHalamanPublikDanTautanHasil(): void
    {
        $babak = $this->babakContoh();
        $hasil = new HasilLomba();
        $jadwal = new JadwalPertandingan();
        $jadwal->simpanBanyak([
            $babak['penyisihan'] => ['tanggal' => self::HARI_LALU, 'jam_mulai' => '07:00'],
            $babak['final']      => ['tanggal' => self::HARI_LALU, 'jam_mulai' => '09:00'],
        ]);

        // Final diisi lalu nomornya terbit: Final Selesai, Penyisihan (tanpa prestasi) Berlangsung.
        $isian = [];
        foreach ($this->db->table('hasil')->where('babak_id', $babak['final'])->get()->getResultArray() as $i => $h) {
            $isian[(int) $h['id']] = ['prestasi' => (9 + $i) . ',50', 'keterangan' => ''];
        }
        $this->assertSame([], $hasil->simpanHasil($babak['final'], $isian));

        setting('HalamanDepan.tampil_jadwal', true);
        $xpath = $this->xpathDari($this->get('jadwal'));
        $this->assertSame('berlangsung', $xpath->query('//tr[@data-babak="' . $babak['final'] . '"]')->item(0)->getAttribute('data-status'));
        $this->assertSame(0, $xpath->query('//a[@data-tautan-hasil]')->length);

        $hasil->terbitkan($this->idInduk['lari60putra'], true);
        $xpath = $this->xpathDari($this->get('jadwal'));
        $this->assertSame('selesai', $xpath->query('//tr[@data-babak="' . $babak['final'] . '"]')->item(0)->getAttribute('data-status'));
        $this->assertSame('berlangsung', $xpath->query('//tr[@data-babak="' . $babak['penyisihan'] . '"]')->item(0)->getAttribute('data-status'));
        $this->assertStringContainsString('Selesai', $xpath->query('//tr[@data-babak="' . $babak['final'] . '"]')->item(0)->textContent);
        $this->assertSame(site_url('hasil/' . $this->idInduk['lari60putra']), $xpath->query('//tr[@data-babak="' . $babak['final'] . '"]//a[@data-tautan-hasil]')->item(0)->getAttribute('href'));
        // Kolom Hasil sendiri; tanpa daftar heat publik, kolom Daftar heat tidak ada (F17-13).
        $this->assertSame(1, $xpath->query('//table[@data-tabel-jadwal]//tr[@data-babak="' . $babak['final'] . '"]/td[@data-sel-hasil]/a[@data-tautan-hasil]')->length);
        $this->assertSame(0, $xpath->query('//table[@data-tabel-jadwal]//*[@data-kolom-seri or @data-sel-seri]')->length);
    }

    public function testTombolSekarangChipKuDanTanpaKartuAjakan(): void
    {
        $babak = $this->babakContoh();
        $ku12  = (new HasilLomba())->tambahBabak($this->idInduk['lari60putraKu12'], 'Final', true, 'kosong')['id'];
        (new JadwalPertandingan())->simpanBanyak([
            $babak['penyisihan'] => ['tanggal' => self::HARI_LALU, 'jam_mulai' => '07:00'],
            $ku12                => ['tanggal' => self::HARI_LALU, 'jam_mulai' => '08:00'],
            $babak['final']      => ['tanggal' => self::HARI_LALU, 'jam_mulai' => '09:00'],
        ]);
        setting('HalamanDepan.tampil_jadwal', true);

        $xpath = $this->xpathDari($this->get('jadwal'));

        // Alat tersembunyi tanpa skrip; Sekarang hanya dimunculkan skrip pada hari lomba.
        $this->assertSame(1, $xpath->query('//*[@data-alat-jadwal][@hidden][@data-jadwal-hari="' . self::HARI_LALU . '"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-alat-jadwal]//button[@data-sekarang][@hidden][normalize-space()="Sekarang"]')->length);
        $chip = $xpath->query('//*[@data-alat-jadwal]//*[@data-saring-ku]/button[@data-ku-pilih]');
        $this->assertSame(['', 'ku-10', 'ku-12'], array_map(static fn (DOMElement $c): string => $c->getAttribute('data-ku-pilih'), iterator_to_array($chip)));
        $this->assertSame(['true', 'false', 'false'], array_map(static fn (DOMElement $c): string => $c->getAttribute('aria-pressed'), iterator_to_array($chip)));
        $this->assertSame('Semua', trim($chip->item(0)->textContent));

        // Kartu ponsel dan baris tabel satu acara berpasangan lewat kunci, jam, dan KU.
        foreach (['li', 'tr'] as $tag) {
            $acara = $xpath->query('//' . $tag . '[@data-babak="' . $ku12 . '"]')->item(0);
            $this->assertSame('babak-' . $ku12, $acara->getAttribute('data-kunci-acara'), $tag);
            $this->assertSame('08:00', $acara->getAttribute('data-jam'), $tag);
            $this->assertSame('ku-12', $acara->getAttribute('data-ku'), $tag);
            $this->assertStringContainsString('acara-jadwal', $acara->getAttribute('class'), $tag);
        }

        // Kartu ponsel acara Berlangsung disorot seperti barisnya.
        $this->assertSame('berlangsung', $xpath->query('//li[@data-babak="' . $babak['final'] . '"]')->item(0)->getAttribute('data-status'));
        $this->assertStringContainsString('bg-oranye-50', $xpath->query('//li[@data-babak="' . $babak['final'] . '"]')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('bg-oranye-50', $xpath->query('//tr[@data-babak="' . $babak['final'] . '"]')->item(0)->getAttribute('class'));

        // Kartu ajakan pasang aplikasi dihapus dari Jadwal (K300 butir 3).
        $this->assertSame(0, $xpath->query('//aside[@data-ajakan-aplikasi]')->length);

        // K313: penjelasan terlipat di <details> yang tertutup, bukan teks terbuka.
        $this->assertSame(1, $xpath->query('//details[@data-keterangan][not(@open)][summary[contains(., "Keterangan")]]//p[contains(., "Jam bisa bergeser")]')->length);
        $this->assertSame(1, $xpath->query('//details[@data-keterangan][not(@open)]//p[contains(., "Tombol Sekarang")]')->length);
        $this->assertSame(0, $xpath->query('//p[contains(., "Jam bisa bergeser")][not(ancestor::details)]')->length);

        $this->assertSame('ku-10', JadwalController::kunciKu('KU 10'));
        $this->assertSame('ku', JadwalController::kunciKu('—'));
    }

    // ---------- Unduhan ----------

    // ---------- Tab hari dan penjaga versi (F15-36, K304 butir 5) ----------

    public function testTabHariDanSimpanSatuHariTidakMenyentuhHariLain(): void
    {
        $babak  = $this->babakContoh();
        $jadwal = new JadwalPertandingan();
        $jadwal->simpan($babak['penyisihan'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '07:30']);
        $jadwal->simpan($babak['final'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10:00']);
        $jadwal->simpan($babak['putri'], ['tanggal' => self::HARI_NANTI2, 'jam_mulai' => '08:00', 'lokasi' => 'Lapangan B']);
        $tambahan = (new HasilLomba())->tambahBabak($this->idInduk['lari60putri'], 'Penyisihan', false, 'kosong')['id'];

        // Tanpa ?hari: hari pertama (hari ini bukan hari lomba); tab ada di alamat, ditambah Belum dijadwalkan.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $tab   = $xpath->query('//nav[@data-tab-hari-jadwal]//a');
        $this->assertSame([self::HARI_NANTI, self::HARI_NANTI2, JadwalPertandingan::HARI_BELUM], array_map(static fn (DOMElement $a): string => $a->getAttribute('data-hari'), iterator_to_array($tab)));
        $this->assertSame(JadwalPertandingan::tautanTab(self::HARI_NANTI2), $tab->item(1)->getAttribute('href'));
        $this->assertSame(self::HARI_NANTI, $xpath->query('//nav[@data-tab-hari-jadwal]//a[@aria-current="page"]')->item(0)->getAttribute('data-hari'));
        $this->assertSame([(string) $babak['penyisihan'], (string) $babak['final']], array_map(static fn (DOMElement $li): string => $li->getAttribute('data-baris-jadwal'), iterator_to_array($xpath->query('//form[@data-formulir-jadwal]//li[@data-baris-jadwal]'))));
        $this->assertSame(self::HARI_NANTI, $xpath->query('//form[@data-formulir-jadwal]//input[@type="hidden"][@name="hari"]')->item(0)->getAttribute('value'));
        $this->assertSame($jadwal->versiHari(self::HARI_NANTI), $xpath->query('//form[@data-formulir-jadwal]//input[@name="versi"]')->item(0)->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//form[@data-formulir-jadwal]//button[@data-simpan-jadwal]')->length, 'Satu tombol Simpan untuk hari yang tampil.');
        // Bagian sesi, UPP, unduhan, dan sakelar tetap ada di setiap tab.
        $this->assertSame(1, $xpath->query('//section[@id="sesi-lomba"]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="butir-jadwal"]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-unduh-hari]//a[@data-menu-unduh-jenis="pdf"]')->length);
        $this->assertGreaterThan(0, $xpath->query('//section[@id="sakelar-jadwal"]//input[@name="tampil_jadwal"]')->length);

        $kedua = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=' . self::HARI_NANTI2));
        $this->assertSame([(string) $babak['putri']], array_map(static fn (DOMElement $li): string => $li->getAttribute('data-baris-jadwal'), iterator_to_array($kedua->query('//li[@data-baris-jadwal]'))));
        $belum = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=belum'));
        $this->assertSame([(string) $tambahan], array_map(static fn (DOMElement $li): string => $li->getAttribute('data-baris-jadwal'), iterator_to_array($belum->query('//li[@data-baris-jadwal]'))));
        $this->assertSame(self::HARI_NANTI, $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=2001-01-01'))->query('//nav[@data-tab-hari-jadwal]//a[@aria-current="page"]')->item(0)->getAttribute('data-hari'));

        // Selama lomba: hari ini.
        $this->assertSame(self::HARI_NANTI2, JadwalPertandingan::tabHari([self::HARI_NANTI, self::HARI_NANTI2], true, null, new DateTimeImmutable(self::HARI_NANTI2 . ' 09:00')));
        $this->assertSame(self::HARI_NANTI, JadwalPertandingan::tabHari([self::HARI_NANTI, self::HARI_NANTI2], true, 'salah', new DateTimeImmutable('2099-12-20')));
        $this->assertSame(JadwalPertandingan::HARI_BELUM, JadwalPertandingan::tabHari([], true, null, new DateTimeImmutable()));
        $this->assertNull(JadwalPertandingan::tabHari([], false, JadwalPertandingan::HARI_BELUM, new DateTimeImmutable()));

        // Kiriman hari pertama yang ikut membawa baris hari lain dan babak tanpa hari: hanya baris hari itu yang berubah.
        $versiKedua = $jadwal->versiHari(self::HARI_NANTI2);
        $simpan     = $this->simpanTab(self::HARI_NANTI, ['babak' => [
            $babak['penyisihan'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '07.45', 'lokasi' => 'Lintasan utama'],
            $babak['final']      => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10.00', 'lokasi' => ''],
            $babak['putri']      => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '12.00', 'lokasi' => ''],
            $tambahan            => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '13.00', 'lokasi' => ''],
        ]]);
        $this->assertBerhasilDialihkan($simpan, 'admin/jadwal-pertandingan?hari=' . self::HARI_NANTI, 'Jadwal pertandingan disimpan');
        $this->assertSame([self::HARI_NANTI, '07:45:00', 'Lintasan utama'], $this->jadwalDb($babak['penyisihan']));
        $this->assertSame([self::HARI_NANTI2, '08:00:00', 'Lapangan B'], $this->jadwalDb($babak['putri']), 'Baris hari lain tidak berubah.');
        $this->assertSame([null, null, null], $this->jadwalDb($tambahan));
        $this->assertSame($versiKedua, $jadwal->versiHari(self::HARI_NANTI2));

        // Riwayat admin mencatat simpanannya.
        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UBAH_JADWAL)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame(['Admin Uji', 'Jadwal Sabtu, 5 Desember 2099: 1 babak diubah.'], [$riwayat[0]['nama_admin'], $riwayat[0]['ringkasan']]);

        // Simpan tanpa perubahan tidak menambah Riwayat; baris yang dipindah hari ikut disebut.
        $this->simpanTab(self::HARI_NANTI, ['babak' => [$babak['final'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10.00', 'lokasi' => '']]]);
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UBAH_JADWAL)->countAllResults());
        $this->simpanTab(self::HARI_NANTI, ['babak' => [$babak['final'] => ['tanggal' => self::HARI_NANTI2, 'jam_mulai' => '10.00', 'lokasi' => '']]]);
        $this->assertSame('Jadwal Sabtu, 5 Desember 2099: 1 babak diubah. Pindah hari: 1 baris ke Minggu, 6 Desember 2099.', $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UBAH_JADWAL)->orderBy('id', 'DESC')->get()->getRow()->ringkasan);
        $this->assertSame([self::HARI_NANTI2, '10:00:00', null], $this->jadwalDb($babak['final']));
    }

    public function testDuaTabTabKeduaDitolakDanPerubahanTabPertamaTetap(): void
    {
        $babak  = $this->babakContoh();
        $jadwal = new JadwalPertandingan();
        $jadwal->simpan($babak['penyisihan'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '07:30']);
        $jadwal->simpan($babak['putri'], ['tanggal' => self::HARI_NANTI2, 'jam_mulai' => '08:00']);

        // Dua tab dibuka sebelum ada yang menyimpan.
        $halaman = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=' . self::HARI_NANTI));
        $kiriman = [
            'hari'   => self::HARI_NANTI,
            'versi'  => $halaman->query('//input[@name="versi"]')->item(0)->getAttribute('value'),
            'dibuka' => $halaman->query('//input[@name="dibuka"]')->item(0)->getAttribute('value'),
        ];
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $kiriman['dibuka']);

        $pertama = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan', $kiriman + ['babak' => [$babak['penyisihan'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '08.00', 'lokasi' => '']]], ['admin_nama' => 'Admin Satu']);
        $this->assertBerhasilDialihkan($pertama, 'admin/jadwal-pertandingan?hari=' . self::HARI_NANTI, 'Jadwal pertandingan disimpan');

        $kedua = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan', $kiriman + ['babak' => [$babak['penyisihan'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '09.00', 'lokasi' => 'Lapangan A']]]);
        $jam   = jam_id((string) $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UBAH_JADWAL)->get()->getRow()->dibuat_pada);
        $this->assertGagalDialihkan($kedua, 'admin/jadwal-pertandingan?hari=' . self::HARI_NANTI, 'Jadwal hari ini sudah diubah sejak halaman ini dibuka (oleh Admin Satu pukul ' . $jam . ' WIB). Muat ulang halaman, lalu ubah lagi.');
        $this->assertSame([self::HARI_NANTI, '08:00:00', null], $this->jadwalDb($babak['penyisihan']), 'Perubahan tab pertama tetap.');
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UBAH_JADWAL)->countAllResults());

        // Tampilan ulang setelah ditolak: isian tab kedua dengan versi lama, jadi tetap ditolak sampai dimuat ulang.
        $ulang = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=' . self::HARI_NANTI, [
            'hari_jadwal'  => self::HARI_NANTI, 'versi_jadwal' => $kiriman['versi'], 'dibuka_jadwal' => $kiriman['dibuka'],
            'isian_jadwal' => [$babak['penyisihan'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '09.00', 'lokasi' => 'Lapangan A']],
        ]));
        $this->assertSame($kiriman['versi'], $ulang->query('//input[@name="versi"]')->item(0)->getAttribute('value'));
        $this->assertSame('Lapangan A', $ulang->query('//input[@name="babak[' . $babak['penyisihan'] . '][lokasi]"]')->item(0)->getAttribute('value'));
        $muatUlang = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=' . self::HARI_NANTI));
        $this->assertSame($jadwal->versiHari(self::HARI_NANTI), $muatUlang->query('//input[@name="versi"]')->item(0)->getAttribute('value'));
        $this->assertNotSame($kiriman['versi'], $jadwal->versiHari(self::HARI_NANTI));

        // Hari lain tidak ikut tertolak.
        $hariLain = $this->simpanTab(self::HARI_NANTI2, ['babak' => [$babak['putri'] => ['tanggal' => self::HARI_NANTI2, 'jam_mulai' => '08.30', 'lokasi' => '']]]);
        $this->assertBerhasilDialihkan($hariLain, 'admin/jadwal-pertandingan?hari=' . self::HARI_NANTI2, 'Jadwal pertandingan disimpan');

        // Perubahan dari halaman babak (tanpa Riwayat jadwal) juga mengubah versi; pesannya tanpa nama admin.
        $versi  = $jadwal->versiHari(self::HARI_NANTI);
        $dibuka = $kiriman['dibuka'];
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak['penyisihan'] . '/jadwal', ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '08:15', 'lokasi' => '']);
        $this->assertNotSame($versi, $jadwal->versiHari(self::HARI_NANTI));
        $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UBAH_JADWAL)->update(['dibuat_pada' => '2001-01-01 08:00:00']);
        $lama = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan', ['hari' => self::HARI_NANTI, 'versi' => $versi, 'dibuka' => $dibuka, 'babak' => [$babak['penyisihan'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10.00', 'lokasi' => '']]]);
        $this->assertGagalDialihkan($lama, 'admin/jadwal-pertandingan?hari=' . self::HARI_NANTI, 'Jadwal hari ini sudah diubah sejak halaman ini dibuka. Muat ulang halaman, lalu ubah lagi.');
        $this->assertSame([self::HARI_NANTI, '08:15:00', null], $this->jadwalDb($babak['penyisihan']));

        // Tab yang dibuka sebelum F15-36 (tanpa hari dan versi) ditolak sekali.
        $tabLama = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan', ['babak' => [$babak['penyisihan'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '11.00', 'lokasi' => '']]]);
        $this->assertGagalDialihkan($tabLama, 'admin/jadwal-pertandingan', 'Jadwal hari ini sudah diubah sejak halaman ini dibuka. Muat ulang halaman, lalu ubah lagi.');
        $tanpaVersi = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan', ['hari' => self::HARI_NANTI, 'babak' => [$babak['penyisihan'] => ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '11.00', 'lokasi' => '']]]);
        $tanpaVersi->assertSessionHas('pesan_galat');
        $this->assertSame([self::HARI_NANTI, '08:15:00', null], $this->jadwalDb($babak['penyisihan']));

        // Beri kode mengubah versi semua hari yang kodenya berubah.
        $versi = $jadwal->versiHari(self::HARI_NANTI2);
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/nomor-acara', ['awal' => '301']);
        $this->assertNotSame($versi, $jadwal->versiHari(self::HARI_NANTI2));
    }

    public function testUnduhPdfPerHari(): void
    {
        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '07:30', 'lokasi' => 'Lintasan utama']);

        // Admin bisa mengunduh walau halaman publik belum dibuka.
        $admin = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan/' . self::HARI_NANTI . '/pdf');
        $admin->assertOK();
        $this->assertStringStartsWith('application/pdf', $admin->response()->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('%PDF', $admin->response()->getBody());
        $this->assertStringContainsString('filename="Jadwal_20991205', $admin->response()->getHeaderLine('Content-Disposition'));

        setting('HalamanDepan.tampil_jadwal', true);
        $publik = $this->get('jadwal/' . self::HARI_NANTI . '/pdf');
        $publik->assertOK();
        $this->assertStringStartsWith('%PDF', $publik->response()->getBody());

        $html = (new App\Libraries\Hasil\UnduhanJadwal(self::HARI_NANTI, (new JadwalPertandingan())->perHari()[self::HARI_NANTI]))->html();
        $this->assertStringContainsString('Sabtu, 5 Desember 2099', $html);
        $this->assertStringContainsString('07.30', $html);
        $this->assertStringNotContainsString('07:30', $html);
        $this->assertStringNotContainsString('WIB', $html);
        $this->assertStringContainsString('Lintasan utama', $html);

        $this->expectException(PageNotFoundException::class);
        $this->get('jadwal/' . self::HARI_NANTI2 . '/pdf');
    }

    // ---------- Pindah server dan transaksi ----------

    public function testPaketPindahServerMembawaJadwal(): void
    {
        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['final'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10:00', 'lokasi' => 'Lintasan utama', 'nomor_acara' => '112']);
        $zip = tempnam(sys_get_temp_dir(), 'milklife-paket-') . '.zip';

        try {
            (new PaketPendaftaran())->ekspor($zip);

            foreach (['hasil', 'babak', 'atlet_nomor', 'atlet', 'penanggung_jawab', 'pendaftaran'] as $tabel) {
                $this->db->table($tabel)->where('id >', 0)->delete();
            }

            (new PaketPendaftaran())->impor($zip);
        } finally {
            @unlink($zip);
        }

        $baru = $this->db->table('babak')->where('nama', 'Final')->where('nomor_lomba_id', $this->idInduk['lari60putra'])->get()->getRow();
        $this->assertSame([self::HARI_NANTI, '10:00:00', 'Lintasan utama'], [$baru->tanggal, $baru->jam_mulai, $baru->lokasi]);
        // Nomor acara (F11-07) ikut paket.
        $this->assertSame('112', (string) $baru->nomor_acara);
        $this->assertSame(1, $this->db->table('babak')->where('tanggal IS NULL', null, false)->where('nama', 'Penyisihan')->countAllResults());
    }

    public function testTetapTersimpanWalauKoneksiPernahMenggagalkanTransaksi(): void
    {
        $babak = $this->babakContoh();
        $this->tinggalkanStatusTransaksiGagal();

        $this->assertSame([], (new JadwalPertandingan())->simpan($babak['final'], ['tanggal' => self::HARI_NANTI, 'jam_mulai' => '10:00']));
        $this->assertSame([self::HARI_NANTI, '10:00:00', null], $this->jadwalDb($babak['final']));

        // Penyimpanan babak di HasilLomba memakai pola yang sama.
        $this->tinggalkanStatusTransaksiGagal();
        $this->assertSame([], (new HasilLomba())->ubahBabak($babak['penyisihan'], 'Penyisihan seri 1', false));
        $this->assertSame('Penyisihan seri 1', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->nama);

        $this->tinggalkanStatusTransaksiGagal();
        $baru = (new HasilLomba())->tambahBabak($this->idInduk['lari60putri'], 'Semifinal', false, 'kosong');
        $this->assertArrayHasKey('id', $baru);
        $this->assertSame(1, $this->db->table('babak')->where('id', $baru['id'])->countAllResults());
    }

    // ---------- Pembantu ----------

    /**
     * Penyisihan dan Final Lari 60 m putra (tiga atlet Lunas, semua ikut) dan
     * Final Lari 60 m putri (kosong), belum dijadwalkan.
     *
     * @return array{penyisihan: int, final: int, putri: int}
     */
    private function babakContoh(): array
    {
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(), $this->atletPanel(), $this->atletPanel()]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $hasil = new HasilLomba();

        return [
            'penyisihan' => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan', false, 'semua')['id'],
            'final'      => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'semua')['id'],
            'putri'      => $hasil->tambahBabak($this->idInduk['lari60putri'], 'Final', true, 'kosong')['id'],
        ];
    }

    private function acaraDb(int $babak): ?int
    {
        $nomor = $this->db->table('babak')->select('nomor_acara')->where('id', $babak)->get()->getRow()->nomor_acara;

        return $nomor === null ? null : (int) $nomor;
    }

    /**
     * @return array{0: string|null, 1: string|null, 2: string|null} tanggal, jam_mulai, lokasi
     */
    private function jadwalDb(int $babak): array
    {
        $b = $this->db->table('babak')->select('tanggal, jam_mulai, lokasi')->where('id', $babak)->get()->getRow();

        return [$b->tanggal, $b->jam_mulai, $b->lokasi];
    }

    /**
     * Kirim tabel jadwal satu tab hari (F15-36) dengan versi hari itu sekarang.
     *
     * @param array<string, mixed> $isian
     * @param array<string, mixed> $sesi
     */
    private function simpanTab(string $hari, array $isian, array $sesi = []): TestResponse
    {
        return $this->kirimSebagaiAdmin('admin/jadwal-pertandingan', $isian + ['hari' => $hari, 'versi' => (new JadwalPertandingan())->versiHari($hari)], $sesi);
    }
}
