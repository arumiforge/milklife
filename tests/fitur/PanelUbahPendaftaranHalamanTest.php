<?php

use App\Libraries\Panel\KirimanUbah;
use App\Libraries\Panel\UbahPendaftaran;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman ubah pendaftaran di panel (F6-04): tombol Ubah di rincian,
 * formulir `admin/pendaftaran/<id>/ubah`, pratinjau JSON untuk jendela
 * konfirmasi, simpan `POST admin/pendaftaran/<id>`, dan formulir yang
 * ditampilkan ulang dengan galat.
 *
 * @internal
 */
final class PanelUbahPendaftaranHalamanTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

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

    public function testRincianPunyaTombolUbah(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pendaftaran/' . $p['id']));
        $tombol = $xpath->query('//a[@id="tombol-ubah"]');

        $this->assertSame(1, $tombol->length);
        $this->assertSame(site_url('admin/pendaftaran/' . $p['id'] . '/ubah'), $tombol->item(0)->getAttribute('href'));
    }

    public function testFormulirTerisiDataTersimpan(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas']);
        $hasil = $this->bukaSebagaiAdmin('admin/pendaftaran/' . $p['id'] . '/ubah');

        $hasil->assertOK();
        $hasil->assertSee('Ubah pendaftaran');
        $hasil->assertSee('status kembali menjadi Menunggu Konfirmasi Pembayaran');
        $this->assertStringContainsString(aset('js/admin-ubah-pendaftaran.js'), (string) $hasil->getBody());
        $this->assertFileExists(FCPATH . 'aset/js/admin-ubah-pendaftaran.js');

        $xpath = $this->xpathDari($hasil);
        $this->assertSame('99999911', $xpath->query('//input[@name="sekolah[npsn]"]')->item(0)->getAttribute('value'));
        $this->assertSame((string) $p['atlet'][0], $xpath->query('//input[@name="atlet[0][id]"]')->item(0)->getAttribute('value'));
        $this->assertSame((string) $p['penanggung_jawab'][0], $xpath->query('//input[@name="penanggung_jawab[0][id]"]')->item(0)->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//input[@name="atlet[0][nomor][]" and @value="' . $this->idInduk['frog'] . '" and @checked]')->length);
        $this->assertSame(0, $xpath->query('//input[@name="atlet[0][nomor][]" and @value="' . $this->idInduk['turbo'] . '" and @checked]')->length);
        $this->assertSame(1, $xpath->query('//template[@id="templat-atlet"]')->length);
        $this->assertSame(1, $xpath->query('//form[@id="formulir-ubah"]//input[@name="' . config('Security')->tokenName . '"]')->length);
        // Bilah simpan menempel (F18-06): formulir bertanda, satu bilah di luarnya.
        $this->assertSame(1, $xpath->query('//form[@id="formulir-ubah"][@data-formulir-simpan]')->length);
        $this->assertSame(1, $xpath->query('//div[@data-bilah-simpan][@hidden][not(ancestor::form)]')->length);
        $this->assertStringContainsString('bilah-simpan:tersimpan', (string) file_get_contents(FCPATH . 'aset/js/admin-ubah-pendaftaran.js'));
    }

    public function testNomorDanKelompokUmurYangSudahDitutupTetapTampilBernama(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);
        $this->db->table('kelompok_umur')->where('id', $this->idInduk['ku10'])->update(['aktif' => 0]);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pendaftaran/' . $p['id'] . '/ubah'));

        // K98: nomor tetap tercentang dengan nama dan tanda Sudah ditutup.
        $kotak = $xpath->query('//input[@name="atlet[0][nomor][]" and @value="' . $this->idInduk['frog'] . '" and @checked]')->item(0);
        $this->assertNotNull($kotak);
        $label = trim((string) preg_replace('/\s+/', ' ', $xpath->query('//label[@for="' . $kotak->getAttribute('id') . '"]')->item(0)->textContent));
        $this->assertStringContainsString('Frog Jump', $label);
        $this->assertStringContainsString('Sudah ditutup', $label);
        $this->assertSame((string) $this->idInduk['ku10'], $xpath->query('//li[contains(@class, "kartu-atlet")]')->item(0)->getAttribute('data-ku-lama'));
    }

    public function testPendaftaranYangTidakAda(): void
    {
        try {
            $this->bukaSebagaiAdmin('admin/pendaftaran/999/ubah');
            $this->fail('Formulir pendaftaran yang tidak ada seharusnya tidak ditemukan.');
        } catch (PageNotFoundException $e) {
            $this->assertSame(404, $e->getCode());
        }

        $this->assertGagalDialihkan(
            $this->kirimSebagaiAdmin('admin/pendaftaran/999', ['sekolah' => []]),
            'admin/pendaftaran',
            'Pendaftaran ini tidak ditemukan. Mungkin sudah dihapus.',
        );
    }

    public function testHanyaUntukAdminDanWajibCsrf(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);

        $this->assertBelumMasukDialihkan('admin/pendaftaran/' . $p['id'] . '/ubah');
        $this->assertBelumMasukDialihkan('admin/pendaftaran/' . $p['id'], 'post');
        $this->assertTokenCsrfWajib('admin/pendaftaran/' . $p['id'], $this->isianDari($p['id']));
    }

    public function testSimpanBerhasilKembaliKeRincian(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true]);
        $isian = $this->isianDari($p['id']);
        $isian['atlet'][1]['nama'] = 'siti karangan baru';

        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian);

        $this->assertBerhasilDialihkan($hasil, 'admin/pendaftaran/' . $p['id'], 'Perubahan pendaftaran ' . $p['id_pendaftaran'] . ' tersimpan. Total sekarang Rp 450.000.');
        $this->assertSame('SITI KARANGAN BARU', $this->db->table('atlet')->where('id', $p['atlet'][1])->get()->getRow()->nama);
    }

    public function testIsianSalahDitampilkanUlang(): void
    {
        $a = $this->buatPendaftaranPanel(['foto' => true]);
        $b = $this->buatPendaftaranPanel(['foto' => true, 'sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN LAIN']]);

        $isian = $this->isianDari($b['id']);
        $isian['atlet'][0]['nisn'] = (string) $this->db->table('atlet')->where('id', $a['atlet'][0])->get()->getRow()->nisn;
        $isian['atlet'][1]['nama'] = '';

        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $b['id'], $isian);

        $this->assertIsianSalahDitampilkanUlang($hasil, ['atlet[0][nisn]', 'atlet[1][nama]']);
        $hasil->assertSee('sudah terdaftar');

        // Isian yang dikirim tetap tampil, termasuk id baris tersimpan.
        $xpath = $this->xpathDari($hasil);
        $this->assertSame($isian['atlet'][0]['nisn'], $xpath->query('//input[@name="atlet[0][nisn]"]')->item(0)->getAttribute('value'));
        $this->assertSame((string) $b['atlet'][0], $xpath->query('//input[@name="atlet[0][id]"]')->item(0)->getAttribute('value'));
    }

    public function testPratinjauK32TidakMenulisDanMenyebutAkibatnya(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas']);
        $isian = $this->isianDari($p['id']);
        $isian['atlet'][1]['nomor'] = [];   // atlet putri tanpa nomor → galat dulu

        $galat = $this->json($this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian + ['pratinjau' => '1']));
        $this->assertSame(['atlet.1.nomor'], array_column($galat['galat'], 'jalur'));
        $this->assertNotEmpty($galat['csrf']);

        $isian = $this->isianDari($p['id']);
        $isian['hapus_atlet'] = [$isian['atlet'][1]['id']];   // total turun
        unset($isian['atlet'][1]);
        $isian['atlet'] = array_values($isian['atlet']);

        $jawaban = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian + ['pratinjau' => '1']);
        $isi     = $this->json($jawaban);

        $this->assertFalse($jawaban->isRedirect());
        $this->assertSame([], $isi['galat']);
        $this->assertTrue($isi['kembali_menunggu']);
        $this->assertSame([450000, 300000], [$isi['total_lama'], $isi['total']]);
        $this->assertStringContainsString('status kembali menjadi Menunggu Konfirmasi Pembayaran', $isi['kalimat']);
        $this->assertSame(2, $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->countAllResults());
    }

    public function testK32TanpaPersetujuanDitampilkanUlangLaluTersimpanSetelahDisetujui(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas']);
        $isian = $this->isianDari($p['id']);
        $baru             = $this->atletPanel();
        $isian['atlet'][] = [
            'id' => '', 'nama' => $baru['nama'], 'nisn' => $baru['nisn'], 'tanggal_lahir' => $baru['tanggal_lahir'],
            'jenis_kelamin' => 'L', 'nomor' => [(string) $this->idInduk['lari60putra']],
        ];

        $tolak = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian + ['setuju_menunggu' => '0']);
        $tolak->assertStatus(200);
        $tolak->assertSee('Tekan Simpan perubahan lagi');
        $this->assertSame('lunas', $this->db->table('pendaftaran')->where('id', $p['id'])->get()->getRow()->status);

        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian + ['setuju_menunggu' => '1']);

        $this->assertBerhasilDialihkan(
            $hasil,
            'admin/pendaftaran/' . $p['id'],
            'Perubahan pendaftaran ' . $p['id_pendaftaran'] . ' tersimpan. Total sekarang Rp 600.000. '
            . 'Status kembali menjadi Menunggu Konfirmasi Pembayaran. Tandai Lunas lagi setelah selisihnya diurus.',
        );
        $this->assertSame('menunggu', $this->db->table('pendaftaran')->where('id', $p['id'])->get()->getRow()->status);
    }

    public function testK59PesanMenyebutNomorDadaBaru(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas', 'atlet' => $this->timPanel('kanga', 4, ['nomor_dada' => null])]);
        $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->set('nomor_dada', "CONCAT('2', LPAD(id, 3, '0'))", false)->update();

        $isian            = $this->isianDari($p['id']);
        $baru             = $this->atletPanel(['nomor' => ['kanga']]);
        $isian['atlet'][] = [
            'id' => '', 'nama' => $baru['nama'], 'nisn' => $baru['nisn'], 'tanggal_lahir' => $baru['tanggal_lahir'],
            'jenis_kelamin' => 'L', 'nomor' => [(string) $this->idInduk['kanga']],
            'regu' => [$this->idInduk['kanga'] => ['regu' => 'A', 'peran' => 'cadangan']],
        ];

        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian);

        $this->assertBerhasilDialihkan(
            $hasil,
            'admin/pendaftaran/' . $p['id'],
            'Perubahan pendaftaran ' . $p['id_pendaftaran'] . ' tersimpan. Total sekarang Rp 100.000. 1 atlet baru mendapat nomor atlet (BIB).',
        );
        $this->assertSame(0, $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->where('nomor_dada', null)->countAllResults());
    }

    public function testKartuTersimpanPunyaBarisHapusDanReguNomorTakDicentangMati(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel(), ...$this->timPanel('kanga', 4)]]);
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pendaftaran/' . $p['id'] . '/ubah'));

        // F15-05: baris hapus tersembunyi dengan id yang belum ikut terkirim.
        $hapus = $xpath->query('//li[@data-kunci="0"]//div[contains(@class, "baris-hapus") and @hidden]//input[@name="hapus_atlet[]"]');
        $this->assertSame(1, $hapus->length);
        $this->assertSame((string) $p['atlet'][0], $hapus->item(0)->getAttribute('value'));
        $this->assertTrue($hapus->item(0)->hasAttribute('disabled'));
        $this->assertSame(1, $xpath->query('//li[contains(@class, "kartu-pj")]//input[@name="hapus_pj[]" and @disabled]')->length);
        $this->assertSame(0, $xpath->query('//template//div[contains(@class, "baris-hapus")]')->length, 'Kartu baru langsung dibuang.');
        $this->assertSame(0, $xpath->query('//form//fieldset[contains(@class, "isi-kartu") and @disabled]')->length);

        // Kiriman ramping: pilihan regu nomor beregu yang tidak dicentang mati, yang dicentang hidup.
        $kanga = $this->idInduk['kanga'];
        $this->assertSame(2, $xpath->query('//select[@name="atlet[0][regu][' . $kanga . '][regu]" or @name="atlet[0][regu][' . $kanga . '][peran]"][@disabled]')->length);
        $this->assertSame(0, $xpath->query('//select[@name="atlet[1][regu][' . $kanga . '][regu]" or @name="atlet[1][regu][' . $kanga . '][peran]"][@disabled]')->length);
    }

    public function testTampilanUlangMembawaKartuDihapusDanMengembalikanBarisTakTerkirim(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel(), $this->atletPanel(['nama' => 'SITI KARANGAN']), $this->atletPanel(['nama' => 'BUDI CONTOH'])]]);
        $isian = $this->isianDari($p['id']);
        $isian['atlet'][0]['nisn'] = '12';                     // galat isian
        $isian['hapus_atlet']      = [(string) $p['atlet'][1]];
        $isian['atlet']            = [$isian['atlet'][0]];      // atlet ketiga tidak ikut terkirim

        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian);

        $hasil->assertOK();
        $hasil->assertSee('Data BUDI CONTOH tidak ikut terkirim. Muat ulang halaman, lalu ubah lagi.');
        $this->assertSame(3, $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->countAllResults());

        $xpath = $this->xpathDari($hasil);
        $kartu = $xpath->query('//ol[@id="daftar-atlet"]/li');
        $this->assertSame(3, $kartu->length);
        // Urutan: baris kiriman, yang tidak terkirim (tampil biasa), lalu yang ditekan Hapus (diciutkan).
        $this->assertSame([(string) $p['atlet'][0], (string) $p['atlet'][2], (string) $p['atlet'][1]], array_map(
            static fn (int $i): string => $xpath->query('.//input[contains(@name, "[id]")]', $kartu->item($i))->item(0)->getAttribute('value'),
            [0, 1, 2],
        ));
        $this->assertFalse($kartu->item(1)->hasAttribute('data-dihapus'));
        $this->assertSame('1', $kartu->item(2)->getAttribute('data-dihapus'));
        $this->assertSame(1, $xpath->query('.//fieldset[contains(@class, "isi-kartu") and @disabled and @hidden]', $kartu->item(2))->length);
        $baris = $xpath->query('.//div[contains(@class, "baris-hapus") and not(@hidden)]', $kartu->item(2));
        $this->assertSame(1, $baris->length);
        $this->assertSame('Atlet SITI KARANGAN akan dihapus saat disimpan.', trim($xpath->query('.//p', $baris->item(0))->item(0)->textContent));
        $this->assertFalse($xpath->query('.//input[@name="hapus_atlet[]"]', $baris->item(0))->item(0)->hasAttribute('disabled'));
    }

    public function testPratinjauMenyebutAtletYangDihapusLaluSimpanMenghapusnya(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel(), $this->atletPanel(['nama' => 'SITI KARANGAN'])]]);
        $isian = $this->isianDari($p['id']);
        $isian['hapus_atlet'] = [(string) $p['atlet'][1]];
        $isian['atlet']       = [$isian['atlet'][0]];

        $isi = $this->json($this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian + ['pratinjau' => '1']));

        $this->assertSame([], $isi['galat']);
        $this->assertStringStartsWith('1 atlet akan dihapus: SITI KARANGAN. Perubahan pendaftaran', $isi['kalimat']);

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isian), 'admin/pendaftaran/' . $p['id']);
        $this->assertSame([$p['atlet'][0]], array_map('intval', array_column($this->db->table('atlet')->select('id')->where('pendaftaran_id', $p['id'])->get()->getResultArray(), 'id')));
    }

    public function testDuaTabYangKeduaDitolakDanPerubahanPertamaTetapAda(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);

        // F15-06: halaman membawa sidik data tersimpan.
        $versi = $this->xpathDari($this->bukaSebagaiAdmin('admin/pendaftaran/' . $p['id'] . '/ubah'))
            ->query('//form[@id="formulir-ubah"]//input[@type="hidden" and @name="versi"]')->item(0)->getAttribute('value');
        $this->assertSame((new UbahPendaftaran())->isian($p['id'])['versi'], $versi);

        $tab1 = $this->isianDari($p['id']);
        $tab2 = $tab1;
        $tab1['atlet'][1]['nama'] = 'Nama Dari Tab Pertama';
        $tab2['atlet'][1]['nama'] = 'Nama Dari Tab Kedua';

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $tab1), 'admin/pendaftaran/' . $p['id']);
        $admin = (string) $this->db->table('riwayat_admin')->where('pendaftaran_id', $p['id'])->get()->getRow()->nama_admin;
        $pesan = 'Pendaftaran ini sudah diubah sejak halaman ini dibuka (oleh ' . $admin . ' pukul ';

        // Pratinjau tab kedua: galat biasa, jendela konfirmasi tidak muncul.
        $pratinjau = $this->json($this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $tab2 + ['pratinjau' => '1']));
        $this->assertSame('simpan', $pratinjau['galat'][0]['jalur']);
        $this->assertStringStartsWith($pesan, $pratinjau['galat'][0]['pesan']);
        $this->assertNull($pratinjau['kalimat']);

        // Simpan tab kedua: formulir tampil ulang dengan pesan, versi lama tetap dibawa.
        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $tab2);
        $hasil->assertOK();
        $hasil->assertSee($pesan);
        $hasil->assertSee('Muat ulang halaman untuk melihat data terbaru, lalu ubah lagi.');
        $this->assertSame($versi, $this->xpathDari($hasil)->query('//input[@name="versi"]')->item(0)->getAttribute('value'));
        $this->assertSame('NAMA DARI TAB PERTAMA', $this->db->table('atlet')->where('id', $p['atlet'][1])->get()->getRow()->nama);

        // Tanpa isian versi (tab yang dibuka sebelum F15-06) juga ditolak.
        unset($tab2['versi']);
        $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'], $tab2)->assertSee('Pendaftaran ini sudah diubah sejak halaman ini dibuka');
        $this->assertSame('NAMA DARI TAB PERTAMA', $this->db->table('atlet')->where('id', $p['atlet'][1])->get()->getRow()->nama);
    }

    public function testFormulirPendaftaranSusulanTanpaVersi(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pendaftaran-susulan/buat'));

        $this->assertSame(1, $xpath->query('//form[@id="formulir-ubah"]//input[@name="kunci_kirim"]')->length);
        $this->assertSame(0, $xpath->query('//input[@name="versi"]')->length);
    }

    // ---------- Kiriman JSON (F15-07) ----------

    public function testPratinjauDanSimpanJsonPindahKeRincian(): void
    {
        $p   = $this->buatPendaftaranPanel(['foto' => true]);
        $isi = $this->isianDari($p['id']) + ['bebankan_tim' => [], 'hapus_atlet' => [], 'hapus_pj' => [], 'setuju_menunggu' => false];
        $isi['atlet'][1]['nama'] = 'siti karangan json';

        $jawaban = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => true]);
        $jawaban->assertStatus(200);
        $pratinjau = $this->json($jawaban);
        $this->assertSame([], $pratinjau['galat']);
        $this->assertNotEmpty($pratinjau['kalimat']);
        $this->assertSame('Siti Karangan', $this->db->table('atlet')->where('id', $p['atlet'][1])->get()->getRow()->nama);

        $jawaban = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => false]);

        $jawaban->assertStatus(200);
        $this->assertFalse($jawaban->isRedirect());
        $this->assertSame(['alamat' => site_url('admin/pendaftaran/' . $p['id'])], $this->json($jawaban));
        $this->assertSame('Perubahan pendaftaran ' . $p['id_pendaftaran'] . ' tersimpan. Total sekarang Rp 450.000.', $_SESSION['pesan_jendela']['isi']);
        $this->assertSame('SITI KARANGAN JSON', $this->db->table('atlet')->where('id', $p['atlet'][1])->get()->getRow()->nama);
    }

    public function testSimpanJsonGagalMenjawabGalatTanpaMenyimpan(): void
    {
        $p   = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas']);
        $isi = $this->isianDari($p['id']);
        $isi['atlet'][0]['nama'] = 'Nama Baru Karangan';
        $isi['atlet'][1]['nama'] = '';

        $jawaban = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => false]);

        $jawaban->assertStatus(422);
        $galat = $this->json($jawaban);
        $this->assertSame(['atlet.1.nama'], array_column($galat['galat'], 'jalur'));
        $this->assertNotEmpty($galat['csrf']);
        $this->assertArrayNotHasKey('pesan_sukses', $_SESSION);
        $this->assertNotSame('NAMA BARU KARANGAN', $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRow()->nama);

        // K32 tanpa persetujuan juga dijawab galat, lalu tersimpan setelah disetujui.
        $isi                 = $this->isianDari($p['id']);
        $isi['hapus_atlet']  = [$isi['atlet'][1]['id']];
        $isi['atlet']        = [$isi['atlet'][0]];
        $tolak               = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => false, 'setuju_menunggu' => false]);
        $tolak->assertStatus(422);
        $this->assertStringContainsString('Tekan Simpan perubahan lagi', $this->json($tolak)['galat'][0]['pesan']);

        $setuju = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => false, 'setuju_menunggu' => true]);
        $setuju->assertStatus(200);
        $this->assertSame(site_url('admin/pendaftaran/' . $p['id']), $this->json($setuju)['alamat']);
        $this->assertSame('menunggu', $this->db->table('pendaftaran')->where('id', $p['id'])->get()->getRow()->status);
    }

    public function testJsonTanpaTokenCsrfDitolak(): void
    {
        $p   = $this->buatPendaftaranPanel(['foto' => true]);
        $isi = $this->isianDari($p['id']);
        $isi['atlet'][1]['nama'] = 'Nama Tanpa Token';

        // Tanpa kepala X-CSRF-TOKEN (dan tanpa token di badan): ditolak sebelum sampai ke pengendali.
        try {
            $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => false], false);
            $this->fail('Kiriman JSON tanpa token CSRF seharusnya ditolak.');
        } catch (SecurityException $e) {
            $this->assertSame(403, $e->getCode());
        }

        // Di produksi (Config\Security::$redirect): JSON 403 `kedaluwarsa` dengan token baru untuk diulang sekali.
        $alihkan = config('Security')->redirect;
        config('Security')->redirect = true;

        try {
            $jawaban = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => true], false);
        } finally {
            config('Security')->redirect = $alihkan;
            Services::resetSingle('security');
        }

        $jawaban->assertStatus(403);
        $isiJawaban = $this->json($jawaban);
        $this->assertSame('kedaluwarsa', $isiJawaban['status']);
        $this->assertNotEmpty($isiJawaban['csrf']);
        $this->assertSame('Siti Karangan', $this->db->table('atlet')->where('id', $p['atlet'][1])->get()->getRow()->nama);
    }

    public function testJsonTidakTerbacaDitolakDenganPesan(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);

        $jawaban = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], ['bukan', 'objek']);

        $jawaban->assertStatus(400);
        $this->assertSame(['status' => 'tidak_sah', 'pesan' => KirimanUbah::PESAN_TIDAK_TERBACA], $this->json($jawaban));
    }

    public function testJsonLebihDariSeribuNilaiDiprosesUtuh(): void
    {
        // Kuota per nomor dimatikan supaya 180 atlet satu sekolah boleh di Lari 60 m.
        setting('Pendaftaran.atlet_per_nomor_maksimal', 0);
        $atlet = [];

        for ($i = 0; $i < 180; $i++) {
            $atlet[] = $this->atletPanel(['nisn' => (string) (9957000000 + $i), 'nama' => 'Atlet Karangan ' . $i]);
        }

        $p   = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $atlet]);
        $isi = $this->isianDari($p['id']) + ['bebankan_tim' => [], 'hapus_atlet' => [], 'hapus_pj' => []];
        $isi['atlet'][179]['nama'] = 'Atlet Terakhir Karangan';

        $jumlah = 0;
        array_walk_recursive($isi, static function () use (&$jumlah): void {
            $jumlah++;
        });
        $this->assertGreaterThan(1000, $jumlah, 'Kiriman uji harus lebih dari 1.000 nilai (batas bawaan max_input_vars).');

        $pratinjau = $this->json($this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => true]));
        $this->assertSame([], $pratinjau['galat']);

        $jawaban = $this->kirimJsonSebagaiAdmin('admin/pendaftaran/' . $p['id'], $isi + ['pratinjau' => false]);

        $this->assertSame(site_url('admin/pendaftaran/' . $p['id']), $this->json($jawaban)['alamat']);
        $this->assertSame(180, $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->countAllResults());
        $this->assertSame('ATLET TERAKHIR KARANGAN', $this->db->table('atlet')->where('id', $p['atlet'][179])->get()->getRow()->nama);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(TestResponse $hasil): array
    {
        return json_decode((string) $hasil->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Isian formulir seperti yang dikirim peramban (semua nilai teks).
     *
     * @return array<string, mixed>
     */
    private function isianDari(int $id): array
    {
        $isian = (new UbahPendaftaran())->isian($id);

        return [
            'sekolah'          => $isian['sekolah'],
            'penanggung_jawab' => array_map(static fn (array $o): array => [
                'id' => (string) $o['id'], 'nama' => $o['nama'], 'nomor_wa' => $o['nomor_wa'], 'foto' => '',
            ], $isian['penanggung_jawab']),
            'atlet' => array_map(static fn (array $a): array => [
                'id'            => (string) $a['id'],
                'nama'          => $a['nama'],
                'nisn'          => $a['nisn'],
                'tanggal_lahir' => $a['tanggal_lahir'],
                'jenis_kelamin' => $a['jenis_kelamin'],
                'nomor'         => array_map('strval', $a['nomor']),
                'regu'          => $a['regu'],
            ], $isian['atlet']),
            // F15-06: penjaga versi dari isian tersembunyi.
            'versi' => $isian['versi'],
        ];
    }
}
