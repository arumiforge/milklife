<?php

use App\Filters\AdminFilter;
use App\Libraries\BuktiPendaftaran;
use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\HariLomba\DaftarPeserta;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\StatusNomor;
use App\Libraries\Panel\GabungPendaftaran;
use App\Libraries\Panel\PaketPendaftaran;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\RingkasanDasbor;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Menu Daftar ulang seperti daftar hadir (F8-03, F12-01; K129, K195): cari
 * lewat ID atau isi kode QR, ofisial hadir dan BIB diambil, verifikasi atlet
 * Ikut/Tidak ikut, batal, kode QR gabungan (K109), izin admin/juri, CSRF,
 * riwayat, rekap kehadiran (JSON, Excel, PDF, daftar hadir), daftar peserta
 * tanpa atlet Tidak ikut, serta ekspor/impor yang membawa datanya.
 *
 * @internal
 */
final class HariLombaDaftarUlangTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const ALAMAT = 'admin/daftar-ulang';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        unset($_COOKIE[config('Session')->cookieName]);
        service('superglobals')->unsetCookie(config('Session')->cookieName);
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    // ---------- Izin dan menu ----------

    public function testHalamanDanTindakanHanyaUntukAdmin(): void
    {
        foreach ([self::ALAMAT, self::ALAMAT . '/rekap', self::ALAMAT . '/rekap/atlet', self::ALAMAT . '/rekap/sekolah/data', self::ALAMAT . '/rekap/atlet/excel', self::ALAMAT . '/daftar-hadir/pdf'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        foreach (['bib', 'batal-bib', 'ikut', 'batal-ikut'] as $tindakan) {
            $this->assertBelumMasukDialihkan(self::ALAMAT . '/1/' . $tindakan, 'post');
        }
    }

    public function testJuriDitolak(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas']);

        foreach ([self::ALAMAT, self::ALAMAT . '/rekap', self::ALAMAT . '/rekap/sekolah/data'] as $alamat) {
            $hasil = $this->withSession(UjiHalaman::SESI_JURI)->get($alamat);
            $hasil->assertRedirectTo(site_url('admin/juri'));
            $hasil->assertSessionHas('pesan_galat', AdminFilter::PESAN_JURI);
        }

        // Kiriman juri ditolak dengan 403 (AdminFilter, F11-16).
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib', [], UjiHalaman::SESI_JURI)->assertStatus(403);
        $this->assertSame(0, $this->db->table('daftar_ulang')->countAllResults());
    }

    public function testTindakanWajibTokenCsrf(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas']);

        $this->assertTokenCsrfWajib(self::ALAMAT . '/' . $p['id'] . '/bib');
        $this->assertTokenCsrfWajib(self::ALAMAT . '/' . $p['id'] . '/ikut', ['semua' => '1', 'nilai' => 'ikut']);
        $this->assertSame(0, $this->db->table('daftar_ulang')->countAllResults());
    }

    public function testHalamanKosongPunyaPemindaiDanMenuSendiri(): void
    {
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);

        $hasil->assertOK();
        $hasil->assertSeeElement('#pemindai');
        $hasil->assertSeeElement('#isian-id');
        $hasil->assertSeeElement('#lapisan-kamera');
        $hasil->assertSee('js/daftar-ulang.js');
        $hasil->assertDontSeeElement('#hasil-daftar-ulang');

        $xpath = $this->xpathDari($hasil);
        $this->assertSame(1, $xpath->query('//input[@id="isian-id"][@data-isian-pindai]')->length);
        // jsQR lokal, tanpa CDN (K195).
        $this->assertStringContainsString('aset/vendor/jsqr/jsQR.js', $xpath->query('//*[@id="lapisan-kamera"]')->item(0)->getAttribute('data-jsqr'));
        $this->assertFileExists(FCPATH . 'aset/vendor/jsqr/jsQR.js');

        // Butir "Daftar ulang" di kelompok Hari lomba (F15-37): pindai dan rekap menandai butirnya dan tabnya.
        foreach ([self::ALAMAT => self::ALAMAT, self::ALAMAT . '/rekap' => self::ALAMAT . '/rekap', self::ALAMAT . '/rekap/atlet' => self::ALAMAT . '/rekap'] as $alamat => $tab) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
            $aktif = $xpath->query('//*[@data-menu-kelompok="Hari lomba"]//a[@data-menu-tautan][@aria-current="page"]');
            $this->assertSame(1, $aktif->length, $alamat);
            $this->assertSame(site_url(self::ALAMAT), $aktif->item(0)?->getAttribute('href'), $alamat);
            $this->assertSame(site_url($tab), $xpath->query('//nav[@data-tab-menu="' . self::ALAMAT . '"]//a[@aria-current="page"]')->item(0)?->getAttribute('href'), $alamat);
        }
    }

    // ---------- Cari ----------

    public function testCariLewatIdDanAlamatKodeQr(): void
    {
        $p = $this->buatPendaftaranPanel();
        (new StatusPembayaran())->tandaiLunas($p['id']);

        foreach ([strtolower($p['id_pendaftaran']), BuktiPendaftaran::alamat(['id' => $p['id'], 'id_pendaftaran' => $p['id_pendaftaran']])] as $isian) {
            $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . rawurlencode($isian));
            $hasil->assertOK();
            $hasil->assertSee('SD KARANGAN MAJU');
            $hasil->assertSee('Lunas');
            $hasil->assertSee('BIB belum diambil');
            $hasil->assertSeeElement('#formulir-bib');
            $hasil->assertSeeElement('#formulir-ikut-semua');
            $hasil->assertDontSeeElement('#keterangan-gabung');
            // Nomor atlet (BIB), putra/putri, nomor lomba, dan jumlah.
            $hasil->assertSee('2001');
            $hasil->assertSee('Putri');
            $hasil->assertSee('Lari 60 m putra');
            $xpath = $this->xpathDari($hasil);
            $this->assertSame('2', trim($xpath->query('//*[@data-jumlah="atlet"]//*[@data-nilai]')->item(0)->textContent));
            $this->assertSame('2', trim($xpath->query('//*[@data-jumlah="belum"]//*[@data-nilai]')->item(0)->textContent));
            $this->assertSame(2, $xpath->query('//li[@data-keadaan="belum"]//button[@data-tombol-ikut="ikut"]')->length);
            // Nama ofisial ditawarkan untuk isian pengambil.
            $this->assertSame('Ibu Karangan', $xpath->query('//datalist[@id="daftar-ofisial"]/option')->item(0)?->getAttribute('value'));
        }
    }

    public function testIsianSalahDanTidakDitemukan(): void
    {
        // Kurang dari 3 huruf: bukan ID dan terlalu pendek untuk nama sekolah (F15-35).
        $salah = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=ha');
        $salah->assertSeeElement('#galat-cari');
        $salah->assertSee('Ketik paling sedikit 3 huruf nama sekolah');

        $tidakAda = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=MAC2A9999926');
        $tidakAda->assertSee('Pendaftaran MAC2A9999926 tidak ditemukan.');
        $tidakAda->assertDontSeeElement('#hasil-daftar-ulang');
    }

    public function testCariNamaSekolah(): void
    {
        $maju  = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $jaya1 = $this->buatPendaftaranPanel(['status' => 'lunas', 'sekolah' => ['nama' => 'SD KARANGAN JAYA', 'npsn' => '99999912'], 'atlet' => [$this->atletPanel(['nisn' => '9900300001', 'nama' => 'Andi Jaya'])]]);
        $jaya2 = $this->buatPendaftaranPanel(['sekolah' => ['nama' => 'SMP KARANGAN JAYA', 'npsn' => '99999913'], 'atlet' => [$this->atletPanel(['nisn' => '9900300002', 'nama' => 'Bima Jaya'])]]);
        (new \App\Libraries\HariLomba\DaftarUlang())->ambilBib($jaya1['id'], 'Admin Uji', null, null);

        // Satu cocok: langsung terbuka.
        $satu = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . rawurlencode('karangan maju'));
        $satu->assertOK();
        $this->assertSame($maju['id_pendaftaran'], $this->xpathDari($satu)->query('//*[@id="hasil-daftar-ulang"]')->item(0)?->getAttribute('data-pendaftaran'));
        $satu->assertDontSeeElement('#pilihan-sekolah');

        // Banyak cocok: daftar pilihan dengan sekolah, ID, jumlah atlet, dan keadaan daftar ulang.
        $banyak = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . rawurlencode('jaya'));
        $banyak->assertOK();
        $banyak->assertDontSeeElement('#hasil-daftar-ulang');
        $xpath   = $this->xpathDari($banyak);
        $pilihan = [];

        foreach ($xpath->query('//*[@id="pilihan-sekolah"]//li[@data-pilihan]') as $li) {
            $pilihan[$li->getAttribute('data-pilihan')] = [
                trim($xpath->query('.//a', $li)->item(0)->textContent),
                $xpath->query('.//a', $li)->item(0)->getAttribute('href'),
                trim($xpath->query('.//*[@data-jumlah-atlet]', $li)->item(0)->textContent),
                $li->getAttribute('data-keadaan-pilihan'),
            ];
        }

        $this->assertSame([
            $jaya1['id_pendaftaran'] => ['SD KARANGAN JAYA', site_url(self::ALAMAT) . '?id=' . $jaya1['id_pendaftaran'], '1 atlet', 'sudah'],
            $jaya2['id_pendaftaran'] => ['SMP KARANGAN JAYA', site_url(self::ALAMAT) . '?id=' . $jaya2['id_pendaftaran'], '1 atlet', 'menunggu'],
        ], $pilihan);
        $banyak->assertSee('Sudah daftar ulang');
        $banyak->assertSee('Belum Lunas');
        $banyak->assertSee('2 pendaftaran cocok dengan');

        // Setiap kata harus ada; huruf besar kecil tidak dibedakan.
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . rawurlencode('smp jaya')))->query('//*[@id="hasil-daftar-ulang"]')->length);

        // Tidak ketemu.
        $kosong = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . rawurlencode('Sekolah Khayalan'));
        $kosong->assertSeeElement('#galat-cari');
        $kosong->assertSee('Tidak ada pendaftaran dengan nama sekolah');
        $kosong->assertDontSeeElement('#pilihan-sekolah');
        $kosong->assertDontSeeElement('#hasil-daftar-ulang');

        // Tanda persen tidak menjadi karakter pengganti.
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . rawurlencode('%%%')))->query('//li[@data-pilihan]')->length);
    }

    public function testPlaceholderSingkat(): void
    {
        $p     = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . $p['id_pendaftaran']));

        // K308: placeholder singkat, muat di kolom sempit.
        $this->assertSame('ID atau nama sekolah', $xpath->query('//input[@id="isian-id"]')->item(0)?->getAttribute('placeholder'));
        $this->assertSame('Diwakili guru', $xpath->query('//input[@id="catatan-bib"]')->item(0)?->getAttribute('placeholder'));
    }

    public function testMenungguTampilTetapiTidakBisaDitandai(): void
    {
        $p       = $this->buatPendaftaranPanel();
        $kembali = self::ALAMAT . '?id=' . $p['id_pendaftaran'];
        $pesan   = 'Pendaftaran ' . $p['id_pendaftaran'] . ' belum Lunas. Daftar ulang belum bisa dicatat. Periksa pembayarannya dulu di menu Pendaftaran.';

        $hasil = $this->bukaSebagaiAdmin($kembali);
        $hasil->assertSee('Menunggu');
        $hasil->assertSeeElement('#peringatan-menunggu');
        $hasil->assertDontSeeElement('#formulir-bib');
        $hasil->assertDontSeeElement('#formulir-ikut-semua');
        $this->assertSame(0, $this->xpathDari($hasil)->query('//button[@data-tombol-ikut]')->length);

        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib'), $kembali . '#kartu-bib', $pesan);
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['semua' => '1', 'nilai' => 'ikut']), $kembali . '#daftar-atlet', $pesan);
        $this->assertSame(0, $this->db->table('daftar_ulang')->countAllResults());
        $this->assertSame(0, $this->db->table('atlet')->where('ikut IS NOT NULL', null, false)->countAllResults());
    }

    public function testSemuaAtletDitolakTampilDenganStatusnya(): void
    {
        $p = $this->buatPendaftaranPanel(['atlet' => []]);

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . $p['id_pendaftaran']);
        $hasil->assertOK();
        $hasil->assertSee('Pendaftaran ini tidak punya atlet.');
    }

    // ---------- Ofisial hadir, BIB diambil ----------

    public function testBibDiambilLaluBatal(): void
    {
        $p       = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $kembali = self::ALAMAT . '?id=' . $p['id_pendaftaran'] . '#kartu-bib';

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib', ['nama_pengambil' => '  Ibu   Karangan ', 'catatan' => 'Diwakili guru']),
            $kembali,
            'Ofisial hadir dan BIB diambil sudah dicatat. Lanjutkan verifikasi atlet di bawah.',
        );
        $baris = $this->db->table('daftar_ulang')->where('pendaftaran_id', $p['id'])->get()->getRowArray();
        $this->assertSame('Admin Uji', $baris['petugas']);
        $this->assertSame('Ibu Karangan', $baris['nama_pengambil']);
        $this->assertSame('Diwakili guru', $baris['catatan']);
        $this->assertNotNull($baris['bib_diambil_pada']);
        $this->seeInDatabase('riwayat_admin', ['pendaftaran_id' => $p['id'], 'tindakan' => RiwayatAdmin::DAFTAR_ULANG, 'nama_admin' => 'Admin Uji']);

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . $p['id_pendaftaran']);
        $halaman->assertSee('BIB sudah diambil');
        $halaman->assertSeeElement('#bib-tercatat');
        $this->assertStringContainsString('Pengambil: <strong>Ibu Karangan</strong>', (string) $halaman->response()->getBody());
        $halaman->assertDontSeeElement('#formulir-bib');

        // Kedua kali tidak mengubah catatan; nama pengambil boleh kosong.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib', ['nama_pengambil' => 'Lain']), $kembali);
        $this->seeInDatabase('daftar_ulang', ['pendaftaran_id' => $p['id'], 'nama_pengambil' => 'Ibu Karangan']);

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-bib'), $kembali, 'Catatan BIB diambil dibatalkan.');
        $this->assertSame(0, $this->db->table('daftar_ulang')->countAllResults());
        $this->seeInDatabase('riwayat_admin', ['pendaftaran_id' => $p['id'], 'tindakan' => RiwayatAdmin::BATAL_DAFTAR_ULANG]);
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-bib'), $kembali, 'BIB sekolah ini belum tercatat diambil.');

        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib', ['nama_pengambil' => '   ']);
        $this->seeInDatabase('daftar_ulang', ['pendaftaran_id' => $p['id'], 'nama_pengambil' => null, 'catatan' => null]);

        // Pendaftaran yang tidak ada.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/99999/bib'), self::ALAMAT);
    }

    // ---------- Verifikasi atlet ----------

    public function testIkutTidakIkutSemuaLaluBatal(): void
    {
        $p = $this->buatPendaftaranPanel();
        (new StatusPembayaran())->tandaiLunas($p['id']);
        $dasar = self::ALAMAT . '?id=' . $p['id_pendaftaran'] . '#';
        [$satu, $dua] = $p['atlet'];
        $ikut = self::ALAMAT . '/' . $p['id'] . '/ikut';

        // Satu atlet Tidak ikut: tanda hadir lama kosong.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($ikut, ['atlet' => [$satu], 'nilai' => 'tidak']), $dasar . 'atlet-' . $satu, '1 atlet ditandai Tidak ikut.');
        $this->seeInDatabase('atlet', ['id' => $satu, 'ikut' => 0, 'ikut_oleh' => 'Admin Uji', 'hadir_pada' => null]);

        // Semua (yang belum diverifikasi) ikut: atlet Tidak ikut tetap.
        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . $p['id_pendaftaran']);
        $halaman->assertSee('Sisanya ikut (1 atlet)');
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($ikut, ['semua' => '1', 'nilai' => 'ikut']), $dasar . 'daftar-atlet', '1 atlet ditandai Ikut.');
        $this->seeInDatabase('atlet', ['id' => $satu, 'ikut' => 0]);
        $baris = $this->db->table('atlet')->where('id', $dua)->get()->getRowArray();
        $this->assertSame('1', (string) $baris['ikut']);
        $this->assertNotNull($baris['hadir_pada'], 'Ikut mengisi tanda hadir lama (K176).');
        $this->assertSame('Admin Uji', $baris['hadir_oleh']);
        $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . $p['id_pendaftaran'])->assertDontSeeElement('#formulir-ikut-semua');
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($ikut, ['atlet' => [$dua], 'nilai' => 'ikut']), $dasar . 'atlet-' . $dua, 'Atlet yang dipilih sudah bertanda Ikut sebelumnya.');

        // Ubah langsung dari Tidak ikut ke Ikut.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($ikut, ['atlet' => [$satu], 'nilai' => 'ikut']), $dasar . 'atlet-' . $satu, '1 atlet ditandai Ikut.');
        $this->assertNotNull($this->db->table('atlet')->where('id', $satu)->get()->getRow()->hadir_pada);

        // Batal: kembali belum diverifikasi, tanda hadir kosong.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-ikut', ['atlet' => $dua]), $dasar . 'atlet-' . $dua, 'Verifikasi atlet dibatalkan. Atlet kembali belum diverifikasi.');
        $this->seeInDatabase('atlet', ['id' => $dua, 'ikut' => null, 'ikut_pada' => null, 'hadir_pada' => null, 'hadir_oleh' => null]);
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-ikut', ['atlet' => $dua]), $dasar . 'atlet-' . $dua, 'Atlet itu belum diverifikasi.');

        // Isian salah.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($ikut, ['atlet' => [$dua], 'nilai' => 'mungkin']), $dasar . 'atlet-' . $dua, 'Pilih Ikut atau Tidak ikut.');
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($ikut, ['semua' => '1', 'nilai' => 'tidak']), $dasar . 'daftar-atlet', 'Pilih Ikut atau Tidak ikut.');
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($ikut, ['nilai' => 'ikut']), $dasar . 'daftar-atlet', 'Belum ada atlet yang dipilih.');
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/99999/ikut', ['semua' => '1', 'nilai' => 'ikut']), self::ALAMAT);

        // Tercatat di riwayat dengan nama dan nomor atlet.
        $ringkasan = array_column($this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::VERIFIKASI_ATLET)->orderBy('id')->get()->getResultArray(), 'ringkasan');
        $this->assertCount(4, $ringkasan);
        $this->assertStringStartsWith('Tidak ikut: Atlet Karangan', $ringkasan[0]);
        $this->assertStringStartsWith('Verifikasi dibatalkan: Siti Karangan (', $ringkasan[3]);
    }

    public function testTanpaAvatarDanAngkaDaftarUlangDiDasbor(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas']);
        [$satu, $dua] = $p['atlet'];

        // Tanpa avatar atlet di panel (K262).
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . $p['id_pendaftaran']));
        $this->assertSame(1, $xpath->query('//li[@id="atlet-' . $satu . '"]')->length);
        $this->assertSame(0, $xpath->query('//li[@id="atlet-' . $satu . '"]//*[@data-avatar]')->length);
        $this->assertSame(0, $xpath->query('//li[@id="atlet-' . $dua . '"]//*[@data-avatar]')->length);

        $kosong = (new RingkasanDasbor($this->db))->persiapan();
        $this->assertSame([0, 0, 0], [$kosong['daftar_ulang'], $kosong['atlet_ikut'], $kosong['atlet_tidak_ikut']]);

        // BIB diambil, satu atlet Ikut, satu Tidak ikut.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib', []);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['atlet' => [$satu], 'nilai' => 'ikut']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['atlet' => [$dua], 'nilai' => 'tidak']);

        $angka = (new RingkasanDasbor($this->db))->persiapan();
        $this->assertSame([1, 1, 1], [$angka['daftar_ulang'], $angka['atlet_ikut'], $angka['atlet_tidak_ikut']]);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        foreach (['daftar_ulang', 'atlet_ikut', 'atlet_tidak_ikut'] as $kunci) {
            $this->assertSame('1', trim($xpath->query('//*[@data-persiapan="' . $kunci . '"]//*[@data-nilai]')->item(0)?->textContent ?? ''), $kunci);
        }
    }

    public function testAtletPendaftaranLainTidakIkutDitandai(): void
    {
        $a = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $b = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999913', 'nama' => 'SD KARANGAN LAIN'], 'status' => 'lunas', 'atlet' => [$this->atletPanel()]]);

        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a['id'] . '/ikut', ['atlet' => [$b['atlet'][0]], 'nilai' => 'tidak']);
        $this->db->table('atlet')->where('id', $b['atlet'][0])->update(['ikut' => 1]);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a['id'] . '/batal-ikut', ['atlet' => $b['atlet'][0]]);

        $this->seeInDatabase('atlet', ['id' => $b['atlet'][0], 'ikut' => 1]);
    }

    public function testAtletTidakIkutKeluarDariDaftarPeserta(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['atlet' => [$p['atlet'][0]], 'nilai' => 'tidak']);

        $daftar = (new DaftarPeserta())->susun($this->idInduk['lari60putra']);
        $this->assertSame([], $daftar['peserta']);

        $jumlah = [];

        foreach ((new DaftarPeserta())->kelompokUmur() as $ku) {
            foreach ($ku['nomor'] as $n) {
                $jumlah[$n['id']] = $n['peserta'];
            }
        }

        $this->assertSame(0, $jumlah[$this->idInduk['lari60putra']]);
        $this->assertSame(1, $jumlah[$this->idInduk['lari60putri']]);
    }

    public function testAtletTidakIkutKeluarDariPembagianSeri(): void
    {
        $a     = $this->buatPendaftaranPanel(['status' => 'lunas', 'sekolah' => ['npsn' => '10000001', 'nama' => 'SD KARANGAN SATU'], 'atlet' => [$this->atletPanel(), $this->atletPanel(), $this->atletPanel()]]);
        $b     = $this->buatPendaftaranPanel(['status' => 'lunas', 'sekolah' => ['npsn' => '10000002', 'nama' => 'SD KARANGAN DUA'], 'atlet' => [$this->atletPanel(), $this->atletPanel()]]);
        $babak = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'];
        $seri  = new SeriLintasan();
        $isi   = fn (): array => array_map('intval', array_column($this->db->table('hasil')->where('babak_id', $babak)->orderBy('atlet_id')->get()->getResultArray(), 'atlet_id'));

        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a['id'] . '/ikut', ['atlet' => [$a['atlet'][0]], 'nilai' => 'tidak']);
        $this->assertArrayNotHasKey('galat', $seri->bagiOtomatis($babak));
        $this->assertSame([$a['atlet'][1], $a['atlet'][2], ...$b['atlet']], $isi(), 'Atlet Tidak ikut keluar; yang belum diverifikasi tetap ikut.');

        // Hanya yang sudah hadir: atlet Ikut saja.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $b['id'] . '/ikut', ['semua' => '1', 'nilai' => 'ikut']);
        $seri->bagiOtomatis($babak, ['hanya_hadir' => true]);
        $this->assertSame($b['atlet'], $isi());

        // Batal: kembali ikut dibagi.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a['id'] . '/batal-ikut', ['atlet' => $a['atlet'][0]]);
        $seri->bagiOtomatis($babak);
        $this->assertSame([...$a['atlet'], ...$b['atlet']], $isi());
    }

    public function testReguKeluarBilaSemuaAnggotanyaTidakIkut(): void
    {
        $p     = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => $this->timPanel('kanga', 4)]);
        $nomor = ['id' => $this->idInduk['kanga'], 'jenis' => 'beregu'];
        $kunci = 'r:' . $p['id'] . ':A';
        $ikut  = self::ALAMAT . '/' . $p['id'] . '/ikut';

        $this->kirimSebagaiAdmin($ikut, ['atlet' => array_slice($p['atlet'], 0, 3), 'nilai' => 'tidak']);
        $this->assertSame([], AtletIkut::kunciTidakIkut($this->db, $nomor), 'Regu dengan satu anggota belum diverifikasi tetap ikut.');
        $this->assertCount(1, (new DaftarPeserta())->susun($this->idInduk['kanga'])['regu'], 'Regu tetap di daftar peserta dengan satu anggota.');
        $this->assertCount(1, (new DaftarPeserta())->susun($this->idInduk['kanga'])['regu'][0]['anggota']);

        $this->kirimSebagaiAdmin($ikut, ['atlet' => [$p['atlet'][3]], 'nilai' => 'tidak']);
        $this->assertSame([$kunci => true], AtletIkut::kunciTidakIkut($this->db, $nomor));
        $this->assertSame([], (new DaftarPeserta())->susun($this->idInduk['kanga'])['regu']);
        $this->assertArrayNotHasKey($kunci, array_diff_key((new HasilLomba())->calon($nomor), AtletIkut::kunciTidakIkut($this->db, $nomor)));
    }

    public function testTandaIkutMenghitungPesertaHadirUntukBatasPeserta(): void
    {
        // K176: peserta hadir dihitung setelah ada atlet ditandai hadir; sebelumnya peserta Lunas.
        $p     = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(), $this->atletPanel(), $this->atletPanel()]]);
        $nomor = $this->idInduk['lari60putra'];
        $this->db->table('nomor_lomba')->where('id', $nomor)->update(['peserta_minimal' => 3]);

        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor))->query('//*[@data-status-nomor]')->length);

        // Tidak ikut saja belum berarti daftar ulang dipakai.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['atlet' => [$p['atlet'][2]], 'nilai' => 'tidak']);
        $this->assertFalse((new SeriLintasan())->daftarUlangDipakai());

        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['atlet' => [$p['atlet'][0]], 'nilai' => 'ikut']);
        $this->assertTrue((new SeriLintasan())->daftarUlangDipakai());
        $this->assertSame(['lunas' => 3, 'hadir' => 1], (new StatusNomor())->jumlahPeserta()[$nomor]);
        $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor)->assertSee('Peserta hadir baru 1 atlet, kurang dari batas 3 atlet.');

        // Batal: kembali memakai peserta Lunas.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-ikut', ['atlet' => $p['atlet'][0]]);
        $this->assertFalse((new SeriLintasan())->daftarUlangDipakai());
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor))->query('//*[@data-status-nomor]')->length);
    }

    // ---------- Gabungan (K109) ----------

    public function testKodeQrLamaYangSudahDigabungMembukaPendaftaranGabungan(): void
    {
        $status = new StatusPembayaran();
        $awal   = $this->buatPendaftaranPanel();
        $status->tandaiLunas($awal['id']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $awal['id'] . '/ikut', ['atlet' => [$awal['atlet'][0]], 'nilai' => 'ikut']);

        $susul = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel()]]);
        $lama  = BuktiPendaftaran::alamat(['id' => $susul['id'], 'id_pendaftaran' => $susul['id_pendaftaran']]);
        $status->tandaiLunas($susul['id']);

        // Tanda Ikut ikut pendaftaran gabungan (barisnya pindah, K109).
        $this->seeInDatabase('atlet', ['id' => $awal['atlet'][0], 'ikut' => 1, 'pendaftaran_id' => $awal['id']]);

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?id=' . rawurlencode($lama));
        $hasil->assertSeeElement('#keterangan-gabung');
        $hasil->assertSee('ID ' . $susul['id_pendaftaran'] . ' sudah digabung ke ' . $awal['id_pendaftaran']);
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('3', trim($xpath->query('//*[@data-jumlah="atlet"]//*[@data-nilai]')->item(0)->textContent));
        $this->assertSame('1', trim($xpath->query('//*[@data-jumlah="ikut"]//*[@data-nilai]')->item(0)->textContent));

        // Tindakan dari ID lama memakai pendaftaran gabungan.
        $this->assertStringEndsWith('/' . $awal['id'] . '/bib', $xpath->query('//form[@id="formulir-bib"]')->item(0)->getAttribute('action'));
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $awal['id'] . '/bib');
        $this->seeInDatabase('daftar_ulang', ['pendaftaran_id' => $awal['id']]);
    }

    public function testCatatanDaftarUlangPindahSaatDigabung(): void
    {
        $awal   = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $susul  = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999977', 'nama' => 'SD KARANGAN SUSUL'], 'status' => 'lunas', 'atlet' => [$this->atletPanel()]]);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $susul['id'] . '/bib', ['nama_pengambil' => 'Pak Susul']);

        // NPSN susulan diganti sama dengan sekolah awal lewat basis data, lalu digabung (K109).
        $this->db->table('pendaftaran')->where('id', $susul['id'])->update(['npsn' => '99999911']);
        (new GabungPendaftaran())->gabungNpsn('99999911');

        $this->assertSame(0, $this->db->table('pendaftaran')->where('id', $susul['id'])->countAllResults());
        $this->seeInDatabase('daftar_ulang', ['pendaftaran_id' => $awal['id'], 'nama_pengambil' => 'Pak Susul']);
        $this->assertSame(1, $this->db->table('daftar_ulang')->countAllResults());
    }

    public function testHalamanBuktiUntukAdminMenautkanDaftarUlang(): void
    {
        $p      = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $alamat = substr(BuktiPendaftaran::alamat(['id' => $p['id'], 'id_pendaftaran' => $p['id_pendaftaran']]), strlen(site_url('/')));

        // Pengunjung biasa langsung mendapat PDF.
        $publik = $this->get($alamat);
        $this->assertStringStartsWith('application/pdf', $publik->response()->getHeaderLine('Content-Type'));

        // Admin yang sedang masuk mendapat pilihan.
        $_COOKIE[config('Session')->cookieName] = 'sesi-uji';
        service('superglobals')->setCookie(config('Session')->cookieName, 'sesi-uji');
        $admin = $this->bukaSebagaiAdmin($alamat);
        $admin->assertOK();
        $xpath = $this->xpathDari($admin);
        $this->assertSame(site_url(self::ALAMAT) . '?id=' . $p['id_pendaftaran'], $xpath->query('//a[@id="tautan-daftar-ulang"]')->item(0)->getAttribute('href'));
        $this->assertStringEndsWith('/' . $p['id_pendaftaran'] . '?pdf=1', $xpath->query('//a[@id="tautan-bukti-pdf"]')->item(0)->getAttribute('href'));

        // Bukti PDF tetap bisa dibuka admin.
        Services::resetSingle('throttler');
        $pdf = $this->bukaSebagaiAdmin($alamat . '?pdf=1');
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());
    }

    // ---------- Rekap kehadiran ----------

    public function testRekapKartuTabelSaringanDanUnduhan(): void
    {
        $a = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $b = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999913', 'nama' => 'SD KARANGAN LAIN', 'kabupaten' => 'Pati'], 'status' => 'lunas', 'atlet' => [$this->atletPanel()]]);
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999914', 'nama' => 'SD KARANGAN MENUNGGU'], 'atlet' => [$this->atletPanel()]]);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a['id'] . '/bib', ['nama_pengambil' => 'Ibu Karangan']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a['id'] . '/ikut', ['atlet' => [$a['atlet'][0]], 'nilai' => 'ikut']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a['id'] . '/ikut', ['atlet' => [$a['atlet'][1]], 'nilai' => 'tidak']);

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT . '/rekap');
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $angka = static fn (string $kunci): string => trim($xpath->query('//*[@data-angka="' . $kunci . '"]//*[@data-nilai]')->item(0)->textContent);
        $this->assertSame(['2', '1', '1', '1', '1', '1'], array_map($angka, ['sekolah', 'sudah', 'belum', 'ikut', 'tidak', 'belum_atlet']));
        $this->assertSame(1, $xpath->query('//table[@data-tabel-admin][@data-alamat="' . site_url(self::ALAMAT . '/rekap/sekolah/data') . '"]')->length);
        $this->assertSame(1, $xpath->query('//a[@id="pdf-daftar-hadir"]')->length);
        $this->bukaSebagaiAdmin(self::ALAMAT . '/rekap/atlet')->assertSeeElement('#saring-ikut');

        // Per sekolah: Menunggu tidak ikut; saringan status dan kabupaten; pencarian NPSN.
        $data = $this->json(self::ALAMAT . '/rekap/sekolah/data');
        $this->assertSame(2, $data['recordsTotal']);
        $this->assertSame(['SD KARANGAN LAIN', 'SD KARANGAN MAJU'], array_column($data['data'], 'nama_sekolah'));
        $maju = $data['data'][1];
        $this->assertSame([2, 1, 1, 0, 'sudah', 'Ibu Karangan'], [$maju['jumlah_atlet'], $maju['jumlah_ikut'], $maju['jumlah_tidak'], $maju['jumlah_belum'], $maju['status'], $maju['nama_pengambil']]);
        $this->assertSame(site_url(self::ALAMAT) . '?id=' . $a['id_pendaftaran'], $maju['id_pendaftaran']['alamat']);
        $this->assertSame(['SD KARANGAN LAIN'], array_column($this->json(self::ALAMAT . '/rekap/sekolah/data?status=belum')['data'], 'nama_sekolah'));
        $this->assertSame(['SD KARANGAN LAIN'], array_column($this->json(self::ALAMAT . '/rekap/sekolah/data?kabupaten=Pati')['data'], 'nama_sekolah'));
        $this->assertSame(['SD KARANGAN MAJU'], array_column($this->json(self::ALAMAT . '/rekap/sekolah/data?search[value]=99999911')['data'], 'nama_sekolah'));
        // Urut kolom jumlah atlet menurun.
        $urut = $this->json(self::ALAMAT . '/rekap/sekolah/data?order[0][column]=5&order[0][dir]=desc&columns[5][data]=jumlah_atlet');
        $this->assertSame([2, 1], array_column($urut['data'], 'jumlah_atlet'));

        // Per atlet: saringan keadaan dan kelompok umur.
        $this->assertSame(3, $this->json(self::ALAMAT . '/rekap/atlet/data')['recordsTotal']);
        $this->assertSame(['tidak'], array_column($this->json(self::ALAMAT . '/rekap/atlet/data?ikut=tidak')['data'], 'keadaan'));
        $this->assertSame([(string) $b['atlet'][0]], array_map('strval', array_column($this->json(self::ALAMAT . '/rekap/atlet/data?ikut=belum')['data'], 'id')));
        $this->assertSame(0, $this->json(self::ALAMAT . '/rekap/atlet/data?kelompok_umur=999999')['recordsFiltered']);

        // Unduhan.
        foreach (['rekap/sekolah/excel', 'rekap/atlet/excel'] as $alamat) {
            $excel = $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $alamat . '?status=sudah');
            $this->assertSame(200, $excel->response()->getStatusCode(), $alamat);
            $this->assertStringContainsString('spreadsheetml', $excel->response()->getHeaderLine('Content-Type'), $alamat);
        }

        foreach (['rekap/sekolah/pdf', 'rekap/atlet/pdf?ikut=tidak', 'daftar-hadir/pdf?kabupaten=Kudus'] as $alamat) {
            $pdf = $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $alamat);
            $this->assertStringStartsWith('%PDF', (string) $pdf->response()->getBody(), $alamat);
            $this->assertStringContainsString('.pdf', $pdf->response()->getHeaderLine('Content-Disposition'), $alamat);
        }
    }

    // ---------- Batal dari Rekap kehadiran (F13-06, K224 butir 1) ----------

    public function testHalamanRekapPunyaTombolBatalDanBentuknyaTerdaftar(): void
    {
        $js      = (string) file_get_contents(FCPATH . 'aset/js/daftar-ulang-rekap.js');
        $bawaan  = preg_match_all('/^ {8}(\w+): function/m', (string) file_get_contents(FCPATH . 'aset/js/tabel-admin.js'), $cocok) > 0 ? $cocok[1] : [];
        $bawaan[] = 'nomor';

        foreach (['rekap' => 'sekolah', 'rekap/atlet' => 'atlet'] as $alamat => $jenis) {
            $halaman = $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $alamat);
            $halaman->assertOK();
            $xpath = $this->xpathDari($halaman);
            $tabel = $xpath->query('//table[@id="tabel-daftar-ulang"]')->item(0);
            $this->assertSame($jenis, $tabel->getAttribute('data-rekap'), $alamat);
            $this->assertSame(config('Security')->tokenName, $tabel->getAttribute('data-csrf-nama'), $alamat);
            $this->assertNotSame('', $tabel->getAttribute('data-csrf-nilai'), $alamat);
            $this->assertSame(1, $xpath->query('//template[@data-ikon-batal]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//script[contains(@src, "js/konfirmasi.js")]')->length, $alamat);

            // Setiap bentuk kolom yang bukan bawaan tabel-admin.js didaftarkan JS halaman.
            foreach ($xpath->query('//table[@id="tabel-daftar-ulang"]//th[@data-bentuk]') as $th) {
                $bentuk = $th->getAttribute('data-bentuk');

                if (! in_array($bentuk, $bawaan, true)) {
                    $this->assertStringContainsString('TabelAdmin.bentuk.' . $bentuk . ' = function', $js, $alamat . ': ' . $bentuk);
                }
            }

            $this->assertSame(1, $xpath->query('//th[@data-bentuk="' . ($jenis === 'atlet' ? 'verifikasiRekap' : 'bibRekap') . '"]')->length, $alamat);
        }
    }

    public function testBatalBibDariRekapKembaliKeRekapYangSama(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib', ['nama_pengambil' => 'Ibu Karangan']);

        // JSON rekap membawa tombol batal dan kunci yang dipakai bentuk kolom.
        $baris = $this->json(self::ALAMAT . '/rekap/sekolah/data')['data'][0];

        foreach (['pendaftaran_id', 'nama_sekolah', 'npsn', 'kabupaten', 'id_pendaftaran', 'status', 'bib_diambil_pada', 'nama_pengambil', 'batal'] as $kunci) {
            $this->assertArrayHasKey($kunci, $baris, $kunci);
        }

        $this->assertSame(site_url(self::ALAMAT . '/' . $p['id'] . '/batal-bib'), $baris['batal']['alamat']);
        $this->assertSame(['Batalkan BIB diambil', 'Batalkan BIB diambil?', null], [$baris['batal']['label'], $baris['batal']['judul'], $baris['batal']['atlet']]);
        $this->assertStringContainsString('SD KARANGAN MAJU', $baris['batal']['pesan']);
        $this->assertStringContainsString('belum daftar ulang', $baris['batal']['pesan']);

        // Kueri yang dikenal ikut kembali; yang lain dibuang. Jangkar ke baris sekolah.
        $kembali = self::ALAMAT . '/rekap?status=sudah&cari=sd+karangan&urut=nama_sekolah&arah=desc&halaman=2#sekolah-' . $p['id'];
        $isian   = ['rekap' => 'sekolah', 'kueri' => '?status=sudah&cari=sd+karangan&urut=nama_sekolah&arah=desc&halaman=2&jahat=1&kabupaten[]=Kudus'];
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-bib', $isian),
            $kembali,
            'Catatan BIB diambil untuk SD KARANGAN MAJU dibatalkan. Sekolah ini kembali belum daftar ulang.',
        );
        $this->assertSame(0, $this->db->table('daftar_ulang')->countAllResults());
        $this->seeInDatabase('riwayat_admin', ['pendaftaran_id' => $p['id'], 'tindakan' => RiwayatAdmin::BATAL_DAFTAR_ULANG, 'nama_admin' => 'Admin Uji']);
        $this->assertNull($this->json(self::ALAMAT . '/rekap/sekolah/data')['data'][0]['batal']);

        // Sudah dibatalkan (misalnya oleh admin lain): tetap kembali ke rekap.
        $this->assertGagalDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-bib', $isian),
            $kembali,
            'BIB SD KARANGAN MAJU belum tercatat diambil. Mungkin sudah dibatalkan sebelumnya.',
        );

        // Tanpa kueri; nilai `rekap` lain berarti halaman pindai seperti biasa.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib');
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-bib', ['rekap' => 'sekolah']), self::ALAMAT . '/rekap#sekolah-' . $p['id']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/bib');
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-bib', ['rekap' => 'https://contoh.test/', 'kueri' => 'status=sudah']),
            self::ALAMAT . '?id=' . $p['id_pendaftaran'] . '#kartu-bib',
            'Catatan BIB diambil dibatalkan.',
        );

        // Pendaftaran yang tidak ada: kembali ke rekap juga.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/99999/batal-bib', ['rekap' => 'sekolah', 'kueri' => 'halaman=3']), self::ALAMAT . '/rekap?halaman=3#tabel-daftar-ulang');
    }

    public function testBatalIkutDanTidakIkutDariRekapPerAtlet(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas']);
        [$satu, $dua] = $p['atlet'];
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['atlet' => [$satu], 'nilai' => 'ikut']);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/ikut', ['atlet' => [$dua], 'nilai' => 'tidak']);
        $nama = array_column($this->db->table('atlet')->select('id, nama')->get()->getResultArray(), 'nama', 'id');

        $data = array_column($this->json(self::ALAMAT . '/rekap/atlet/data')['data'], null, 'id');

        foreach (['id', 'nama', 'nomor_dada', 'kelompok_umur', 'jenis_kelamin', 'nama_sekolah', 'id_pendaftaran', 'keadaan', 'ikut_pada', 'ikut_oleh', 'status', 'batal'] as $kunci) {
            $this->assertArrayHasKey($kunci, $data[$satu], $kunci);
        }

        $this->assertSame(site_url(self::ALAMAT . '/' . $p['id'] . '/batal-ikut'), $data[$satu]['batal']['alamat']);
        $this->assertSame(['Batalkan Ikut', $satu], [$data[$satu]['batal']['label'], $data[$satu]['batal']['atlet']]);
        $this->assertSame(['Batalkan Tidak ikut', $dua], [$data[$dua]['batal']['label'], $data[$dua]['batal']['atlet']]);
        $this->assertStringContainsString($nama[$dua] . ' (', $data[$dua]['batal']['pesan']);
        $this->assertStringContainsString('SD KARANGAN MAJU', $data[$dua]['batal']['pesan']);
        $this->assertStringContainsString('pembagian heat', $data[$dua]['batal']['pesan']);

        // Batal Tidak ikut: kembali ke rekap per atlet dengan saringan dan baris yang sama.
        $kembali = self::ALAMAT . '/rekap/atlet?ikut=tidak&jenis_kelamin=P&baris=50#atlet-' . $dua;
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-ikut', ['atlet' => $dua, 'rekap' => 'atlet', 'kueri' => '?ikut=tidak&jenis_kelamin=P&baris=50']),
            $kembali,
            'Verifikasi ' . $nama[$dua] . ' dibatalkan. Atlet kembali belum diverifikasi.',
        );
        $this->seeInDatabase('atlet', ['id' => $dua, 'ikut' => null, 'ikut_pada' => null]);
        $this->seeInDatabase('riwayat_admin', ['pendaftaran_id' => $p['id'], 'tindakan' => RiwayatAdmin::VERIFIKASI_ATLET, 'ringkasan' => 'Verifikasi dibatalkan: ' . $nama[$dua] . '.']);
        $this->assertGagalDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-ikut', ['atlet' => $dua, 'rekap' => 'atlet', 'kueri' => '?ikut=tidak&jenis_kelamin=P&baris=50']),
            $kembali,
            $nama[$dua] . ' belum diverifikasi. Mungkin sudah dibatalkan sebelumnya.',
        );

        // Batal Ikut: tanda hadir ikut kosong.
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $p['id'] . '/batal-ikut', ['atlet' => $satu, 'rekap' => 'atlet']),
            self::ALAMAT . '/rekap/atlet#atlet-' . $satu,
        );
        $this->seeInDatabase('atlet', ['id' => $satu, 'ikut' => null, 'hadir_pada' => null]);
        $this->assertSame([null, null], array_column($this->json(self::ALAMAT . '/rekap/atlet/data')['data'], 'batal'));
    }

    // ---------- Ekspor/impor ----------

    public function testEksporImporMembawaTandaIkutDanDaftarUlang(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $this->db->table('atlet')->where('id', $p['atlet'][0])->update(['hadir_pada' => '2026-12-08 07:15:00', 'hadir_oleh' => 'Admin Gerbang', 'ikut' => 1, 'ikut_pada' => '2026-12-08 07:15:00', 'ikut_oleh' => 'Admin Gerbang']);
        $this->db->table('atlet')->where('id', $p['atlet'][1])->update(['ikut' => 0, 'ikut_pada' => '2026-12-08 07:16:00', 'ikut_oleh' => 'Admin Gerbang']);
        $this->db->table('daftar_ulang')->insert(['pendaftaran_id' => $p['id'], 'bib_diambil_pada' => '2026-12-08 07:10:00', 'petugas' => 'Admin Gerbang', 'nama_pengambil' => 'Ibu Karangan']);
        $zip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'milklife-hadir-' . bin2hex(random_bytes(6)) . '.zip';

        try {
            (new PaketPendaftaran())->ekspor($zip);
            $this->db->query('DELETE FROM pendaftaran');
            (new PaketPendaftaran())->impor($zip);
        } finally {
            @unlink($zip);
        }

        $this->seeInDatabase('atlet', ['hadir_oleh' => 'Admin Gerbang', 'hadir_pada' => '2026-12-08 07:15:00', 'ikut' => 1]);
        $this->seeInDatabase('atlet', ['ikut' => 0, 'ikut_pada' => '2026-12-08 07:16:00']);
        $this->seeInDatabase('daftar_ulang', ['bib_diambil_pada' => '2026-12-08 07:10:00', 'petugas' => 'Admin Gerbang', 'nama_pengambil' => 'Ibu Karangan']);
        $this->assertSame(1, $this->db->table('atlet')->where('hadir_pada IS NOT NULL', null, false)->countAllResults());
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $alamat): array
    {
        $hasil = $this->bukaSebagaiAdmin($alamat);
        $hasil->assertOK();

        return json_decode((string) $hasil->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
