<?php

use App\Controllers\Admin\AkunController;
use App\Filters\AdminFilter;
use App\Libraries\SesiAdmin;
use App\Models\AdminModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\Mock\MockInputOutput;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Peran juri (F11-16, K181) dan wasit (F13-02, K223): akun juri hanya bisa
 * membuka Lembar juri dan Akun miliknya; akun wasit hanya Isian wasit, foto
 * lembar juri, dan Akun. Admin membuat keduanya di Pengaturan > Akun juri
 * dan wasit atau dengan `php spark admin:buat --peran juri|wasit`.
 *
 * Memakai `SesiAdmin` sungguhan, jadi peran dibaca dari tabel `admin` uji,
 * bukan dari isi sesi. Nama dan kata sandi karangan.
 *
 * @internal
 */
final class PeranJuriTest extends UjiBasisData
{
    use KirimFormulir;

    private const SANDI = 'kata-sandi-uji-1';

    private int $idAdmin;
    private int $idJuri;
    private int $idWasit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pakaiSesiAdminAsli();
        Services::resetSingle('throttler');
        service('cache')->clean();

        $model         = model(AdminModel::class, false);
        $this->idAdmin = (int) $model->insert(['nama' => 'Admin Karangan', 'nama_pengguna' => 'admin.uji', 'sandi' => self::SANDI]);
        $this->idJuri  = (int) $model->insert(['nama' => 'Juri Karangan', 'nama_pengguna' => 'juri.uji', 'peran' => AdminModel::PERAN_JURI, 'sandi' => self::SANDI]);
        $this->idWasit = (int) $model->insert(['nama' => 'Wasit Karangan', 'nama_pengguna' => 'wasit.uji', 'peran' => AdminModel::PERAN_WASIT, 'sandi' => self::SANDI]);
    }

    protected function tearDown(): void
    {
        CLI::resetInputOutput();
        parent::tearDown();
    }

    public function testAkunLamaDanAkunBaruBerperanAdmin(): void
    {
        $this->assertSame(AdminModel::PERAN_ADMIN, $this->baris($this->idAdmin)['peran']);
        $this->assertSame(AdminModel::PERAN_JURI, $this->baris($this->idJuri)['peran']);
        $this->assertNotSame([], model(AdminModel::class, false)->periksaIsian(['peran' => 'pengawas']));
    }

    public function testJuriMasukLangsungKeLembarJuri(): void
    {
        $this->masuk('juri.uji')->assertRedirectTo(site_url('admin/juri'));
        $this->assertSame(AdminModel::PERAN_JURI, $_SESSION[SesiAdmin::KUNCI_PERAN] ?? null);

        // Alamat tujuan yang tidak boleh dibuka juri diabaikan.
        $this->masuk('juri.uji', [AdminFilter::KUNCI_TUJUAN => 'admin/pendaftaran'])->assertRedirectTo(site_url('admin/juri'));
        $this->masuk('juri.uji', [AdminFilter::KUNCI_TUJUAN => 'admin/juri/babak/3'])->assertRedirectTo(site_url('admin/juri/babak/3'));

        $this->masuk('admin.uji')->assertRedirectTo(site_url('admin/dasbor'));
        $this->assertSame(AdminModel::PERAN_ADMIN, $_SESSION[SesiAdmin::KUNCI_PERAN] ?? null);
    }

    public function testJuriHanyaMembukaLembarJuriDanAkun(): void
    {
        $this->bukaSebagaiJuri('admin/juri')->assertOK();
        $this->bukaSebagaiJuri('admin/akun')->assertOK();

        foreach (['admin', 'admin/dasbor', 'admin/masuk'] as $alamat) {
            $hasil = $this->bukaSebagaiJuri($alamat);
            $hasil->assertRedirectTo(site_url('admin/juri'));
            $this->assertArrayNotHasKey('pesan_galat', $_SESSION ?? [], $alamat);
        }

        foreach (['admin/pendaftaran', 'admin/hasil', 'admin/pengaturan', 'admin/pengaturan/akun-juri', 'admin/pengaturan/cadangan', 'admin/rekap'] as $alamat) {
            $hasil = $this->bukaSebagaiJuri($alamat);
            $hasil->assertRedirectTo(site_url('admin/juri'));
            $hasil->assertSessionHas('pesan_galat', AdminFilter::PESAN_JURI);
        }
    }

    public function testKirimanJuriKeHalamanAdminDitolak(): void
    {
        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/akun-juri', [
            'nama'          => 'Juri Siluman',
            'nama_pengguna' => 'juri.siluman',
            'sandi'         => self::SANDI,
            'ulangi_sandi'  => self::SANDI,
        ], $this->sesiAdminAsli($this->idJuri, 'Juri Karangan'));

        $hasil->assertStatus(403);
        $this->assertSame(AdminFilter::PESAN_JURI, $hasil->response()->getBody());
        $this->assertNull(model(AdminModel::class, false)->cariNamaPengguna('juri.siluman'));

        // Simpan hasil di Lembar juri lama sampai ke pengendalinya, lalu ditolak dengan pesan (K223).
        $simpan = $this->kirimSebagaiAdmin('admin/juri/babak/999/1', ['prestasi' => '9,5'], $this->sesiAdminAsli($this->idJuri, 'Juri Karangan'));
        $simpan->assertSessionHas('pesan_galat', App\Controllers\Admin\JuriController::PESAN_ISIAN_DITUTUP);

        // Juri tidak bisa mengisi hasil lewat Isian wasit.
        $wasit = $this->kirimSebagaiAdmin('admin/wasit/babak/999', ['seri' => '0', 'hasil' => [1 => ['prestasi' => '9,5']]], $this->sesiAdminAsli($this->idJuri, 'Juri Karangan'));
        $wasit->assertStatus(403);
        $this->assertSame(AdminFilter::PESAN_JURI, $wasit->response()->getBody());
    }

    public function testAkunJuriHanyaMenampilkanNamaDanKataSandi(): void
    {
        $halaman = $this->bukaSebagaiJuri('admin/akun');

        $isi     = (string) $halaman->response()->getBody();

        $halaman->assertSee('juri.uji');
        $halaman->assertSee('Minta admin panitia bila nama pengguna perlu diganti.');
        $this->assertStringNotContainsString('name="nama_pengguna"', $isi);
        $this->assertStringNotContainsString('name="sandi_akun"', $isi);
        $this->assertStringContainsString('name="sandi_baru"', $isi);

        $this->assertStringContainsString('name="nama_pengguna"', (string) $this->bukaAdmin('admin/akun')->response()->getBody());
    }

    public function testJuriMenggantiNamaTanpaMenggantiNamaPengguna(): void
    {
        // Formulir buatan yang mengirim nama pengguna baru tetap tidak
        // mengganti nama pengguna juri (K181).
        $hasil = $this->kirimSebagaiAdmin('admin/akun', [
            'nama'          => 'Juri Nama Baru',
            'nama_pengguna' => 'juri.lain',
            'sandi_akun'    => self::SANDI,
        ], $this->sesiAdminAsli($this->idJuri, 'Juri Karangan'));

        $this->assertBerhasilDialihkan($hasil, 'admin/akun', 'Nama tersimpan.');
        $this->assertSame('Juri Nama Baru', $this->baris($this->idJuri)['nama']);
        $this->assertSame('juri.uji', $this->baris($this->idJuri)['nama_pengguna']);
        $this->assertSame('Juri Nama Baru', $_SESSION[SesiAdmin::KUNCI_NAMA] ?? null);
    }

    public function testJuriMenggantiKataSandiSendiri(): void
    {
        $hasil = $this->kirimSebagaiAdmin('admin/akun/sandi', [
            'sandi_saat_ini' => self::SANDI,
            'sandi_baru'     => 'sandi-juri-baru-2',
            'ulangi_sandi'   => 'sandi-juri-baru-2',
        ], $this->sesiAdminAsli($this->idJuri, 'Juri Karangan'));

        $this->assertBerhasilDialihkan($hasil, 'admin/akun', AkunController::PESAN_SANDI_DIGANTI);
        $this->assertTrue(password_verify('sandi-juri-baru-2', (string) $this->baris($this->idJuri)['sandi']));
    }

    public function testPeranMengikutiBasisDataBukanIsiSesi(): void
    {
        // Sesi lama mengaku admin, tetapi akunnya juri.
        $hasil = $this->withSession($this->sesiAdminAsli($this->idJuri) + [SesiAdmin::KUNCI_PERAN => AdminModel::PERAN_ADMIN])->get('admin/pendaftaran');

        $hasil->assertRedirectTo(site_url('admin/juri'));
        $this->assertSame(AdminModel::PERAN_JURI, $_SESSION[SesiAdmin::KUNCI_PERAN] ?? null);
    }

    public function testMenuJuriHanyaLembarJuriDanAkun(): void
    {
        $xpath  = $this->xpathDari($this->bukaSebagaiJuri('admin/juri'));
        $tautan = static fn (string $tempat): array => array_values(array_unique(array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-menu-tautan'),
            iterator_to_array($xpath->query('//nav[@data-menu-admin="' . $tempat . '"]//a[@data-menu-tautan]')),
        )));

        $this->assertSame(['admin/juri', 'admin/akun'], $tautan('samping'));
        $this->assertSame(['admin/juri', 'admin/akun'], $tautan('bawah'));
        $this->assertSame(0, $xpath->query('//*[@data-isi-admin]//a[contains(@href, "admin/hasil")]')->length, 'Tanpa tautan ke Hasil lomba.');
        // Teks bantuan di Panduan kolom kanan, tanpa slot Tautan untuk juri (F18-05, K388 butir 5).
        $this->assertSame(1, $xpath->query('//aside[@id="kolom-kanan"]//*[@data-panduan][contains(., "Hasil resmi diisi wasit")]')->length);
        $this->assertSame(0, $xpath->query('//aside[@id="kolom-kanan"]//*[@data-slot-kanan="tautan"]')->length);
        $this->assertSame('Panel juri', trim($xpath->query('//*[@data-merek-admin]//span[contains(@class, "text-xs")]')->item(0)->textContent));

        // Akun juri: tanpa pil Pengaturan, jejak dimulai Lembar juri.
        $akun  = $this->xpathDari($this->bukaSebagaiJuri('admin/akun'));
        $jejak = array_map(static fn (DOMNode $li): string => trim($li->textContent), iterator_to_array($akun->query('//nav[@data-jejak]//ol/li')));
        $this->assertSame(0, $akun->query('//nav[@aria-label="Navigasi pengaturan"]')->length);
        $this->assertSame(['Lembar juri', 'Akun'], $jejak);

        // Admin tetap melihat menu lengkap.
        $admin = $this->xpathDari($this->withSession($this->sesiAdminAsli($this->idAdmin))->get('admin/juri'));
        $this->assertGreaterThan(10, $admin->query('//nav[@data-menu-admin="samping"]//a[@data-menu-tautan]')->length);
        $this->assertSame(1, $admin->query('//aside[@id="kolom-kanan"]//*[@data-slot-kanan="tautan"]//a[@href="' . site_url('admin/wasit') . '"]')->length);
    }

    public function testAdminMembuatAkunJuri(): void
    {
        $this->bukaAdmin('admin/pengaturan/akun-juri')->assertSee('juri.uji');

        $hasil = $this->kirimAdmin('admin/pengaturan/akun-juri', [
            'nama'          => 'Pak Juri Karangan',
            'nama_pengguna' => 'Juri.Lompat',
            'peran'         => AdminModel::PERAN_JURI,
            'sandi'         => self::SANDI,
            'ulangi_sandi'  => self::SANDI,
        ]);

        $this->assertBerhasilDialihkan($hasil, 'admin/pengaturan/akun-juri', 'Akun juri "juri.lompat" sudah dibuat. Berikan nama pengguna dan kata sandinya kepada Pak Juri Karangan.');
        $baru = model(AdminModel::class, false)->cariNamaPengguna('juri.lompat');
        $this->assertNotNull($baru);
        $this->assertSame(AdminModel::PERAN_JURI, $baru['peran']);
        $this->assertTrue(password_verify(self::SANDI, (string) $baru['sandi']));

        $daftar = $this->bukaAdmin('admin/pengaturan/akun-juri');
        $daftar->assertSee('juri.lompat');
        // Akun admin tidak tampil di daftar juri dan wasit.
        $daftar->assertDontSee('admin.uji');
        $daftar->assertSee('wasit.uji');
    }

    public function testAdminMembuatAkunWasit(): void
    {
        $x = $this->xpathDari($this->bukaAdmin('admin/pengaturan/akun-juri/tambah?peran=wasit'));
        $this->assertSame(1, $x->query('//input[@type="radio"][@name="peran"][@value="wasit"][@checked]')->length);
        $this->assertSame(1, $x->query('//input[@type="radio"][@name="peran"][@value="juri"]')->length);
        $this->assertSame(0, $x->query('//input[@type="radio"][@name="peran"][@value="admin"]')->length);

        $hasil = $this->kirimAdmin('admin/pengaturan/akun-juri', [
            'nama'          => 'Bu Wasit Karangan',
            'nama_pengguna' => 'wasit.lari',
            'peran'         => AdminModel::PERAN_WASIT,
            'sandi'         => self::SANDI,
            'ulangi_sandi'  => self::SANDI,
        ]);

        $this->assertBerhasilDialihkan($hasil, 'admin/pengaturan/akun-juri', 'Akun wasit "wasit.lari" sudah dibuat. Berikan nama pengguna dan kata sandinya kepada Bu Wasit Karangan.');
        $this->assertSame(AdminModel::PERAN_WASIT, model(AdminModel::class, false)->cariNamaPengguna('wasit.lari')['peran'] ?? null);

        // Peran admin atau tanpa peran ditolak: akun admin tidak dibuat dari halaman ini.
        foreach (['', AdminModel::PERAN_ADMIN] as $peran) {
            $tolak = $this->kirimAdmin('admin/pengaturan/akun-juri', ['nama' => 'Siluman', 'nama_pengguna' => 'siluman.' . ($peran ?: 'kosong'), 'peran' => $peran, 'sandi' => self::SANDI, 'ulangi_sandi' => self::SANDI]);
            $tolak->assertSee('Pilih peran akun: Juri atau Wasit.');
            $this->assertNull(model(AdminModel::class, false)->cariNamaPengguna('siluman.' . ($peran ?: 'kosong')));
        }

        // Ubah akun wasit: peran tetap wasit walau formulir buatan mengirim admin.
        $this->kirimAdmin('admin/pengaturan/akun-juri/' . $this->idWasit, ['nama' => 'Wasit Ganti', 'nama_pengguna' => 'wasit.uji', 'peran' => AdminModel::PERAN_ADMIN, 'sandi' => '', 'ulangi_sandi' => '']);
        $this->assertSame([AdminModel::PERAN_WASIT, 'Wasit Ganti'], [$this->baris($this->idWasit)['peran'], $this->baris($this->idWasit)['nama']]);

        $hapus = $this->kirimAdmin('admin/pengaturan/akun-juri/' . $this->idWasit . '/hapus');
        $this->assertBerhasilDialihkan($hapus, 'admin/pengaturan/akun-juri', 'Akun wasit "wasit.uji" sudah dihapus. Hasil yang sudah diisinya tetap tersimpan.');
    }

    public function testWasitMasukLangsungKeIsianWasit(): void
    {
        $this->masuk('wasit.uji')->assertRedirectTo(site_url('admin/wasit'));
        $this->assertSame(AdminModel::PERAN_WASIT, $_SESSION[SesiAdmin::KUNCI_PERAN] ?? null);

        $this->masuk('wasit.uji', [AdminFilter::KUNCI_TUJUAN => 'admin/juri'])->assertRedirectTo(site_url('admin/wasit'));
        $this->masuk('wasit.uji', [AdminFilter::KUNCI_TUJUAN => 'admin/wasit/babak/3'])->assertRedirectTo(site_url('admin/wasit/babak/3'));
    }

    public function testWasitHanyaMembukaIsianWasitFotoDanAkun(): void
    {
        $this->bukaSebagaiWasit('admin/wasit')->assertOK();
        $this->bukaSebagaiWasit('admin/akun')->assertOK();

        // Foto lembar juri: sampai ke pengendalinya (foto tidak ada: 404, bukan dialihkan).
        $this->assertTrue(AdminFilter::bolehUntuk(AdminModel::PERAN_WASIT, 'admin/juri/foto/12'));
        $this->assertFalse(AdminFilter::bolehUntuk(AdminModel::PERAN_WASIT, 'admin/juri/foto/12/hapus'));
        $this->assertFalse(AdminFilter::bolehUntuk(AdminModel::PERAN_JURI, 'admin/wasit'));
        $this->assertTrue(AdminFilter::bolehUntuk(AdminModel::PERAN_JURI, 'admin/juri/foto/12/ganti'));
        // Foto lembar hasil wasit (F17-45, K373): lewat rute wasit, bukan rute juri.
        foreach (['admin/wasit/babak/3/foto', 'admin/wasit/foto/12/ganti', 'admin/wasit/foto/12/hapus'] as $alamat) {
            $this->assertTrue(AdminFilter::bolehUntuk(AdminModel::PERAN_WASIT, $alamat), $alamat);
            $this->assertFalse(AdminFilter::bolehUntuk(AdminModel::PERAN_JURI, $alamat), $alamat);
        }
        $this->assertFalse(AdminFilter::bolehUntuk(AdminModel::PERAN_WASIT, 'admin/juri/babak/3/foto'));
        $this->assertFalse(AdminFilter::bolehUntuk(AdminModel::PERAN_WASIT, 'admin/juri/foto/12/ganti'));

        foreach (['admin', 'admin/dasbor'] as $alamat) {
            $this->bukaSebagaiWasit($alamat)->assertRedirectTo(site_url('admin/wasit'));
        }

        foreach (['admin/juri', 'admin/juri/babak/1', 'admin/juri/babak/1/pdf', 'admin/hasil', 'admin/pendaftaran', 'admin/pengaturan/akun-juri', 'admin/seri'] as $alamat) {
            $hasil = $this->bukaSebagaiWasit($alamat);
            $hasil->assertRedirectTo(site_url('admin/wasit'));
            $hasil->assertSessionHas('pesan_galat', AdminFilter::PESAN_WASIT);
        }

        // Kiriman ke halaman juri (unggah, hapus foto) dan admin ditolak.
        foreach (['admin/juri/babak/1/foto', 'admin/juri/foto/1/hapus', 'admin/hasil/babak/1'] as $alamat) {
            $tolak = $this->kirimSebagaiAdmin($alamat, ['seri' => '0'], $this->sesiAdminAsli($this->idWasit, 'Wasit Karangan'));
            $tolak->assertStatus(403);
            $this->assertSame(AdminFilter::PESAN_WASIT, $tolak->response()->getBody());
        }
    }

    public function testMenuWasitHanyaIsianWasitDanAkun(): void
    {
        $xpath  = $this->xpathDari($this->bukaSebagaiWasit('admin/wasit'));
        $tautan = static fn (string $tempat): array => array_values(array_unique(array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-menu-tautan'),
            iterator_to_array($xpath->query('//nav[@data-menu-admin="' . $tempat . '"]//a[@data-menu-tautan]')),
        )));

        $this->assertSame(['admin/wasit', 'admin/akun'], $tautan('samping'));
        $this->assertSame(['admin/wasit', 'admin/akun'], $tautan('bawah'));
        $this->assertSame(0, $xpath->query('//main//a[contains(@href, "admin/hasil")]')->length, 'Tanpa tautan ke Hasil lomba.');
        $this->assertSame('Panel wasit', trim($xpath->query('//*[@data-merek-admin]//span[contains(@class, "text-xs")]')->item(0)->textContent));

        $akun  = $this->xpathDari($this->bukaSebagaiWasit('admin/akun'));
        $jejak = array_map(static fn (DOMNode $li): string => trim($li->textContent), iterator_to_array($akun->query('//nav[@data-jejak]//ol/li')));
        $this->assertSame(['Isian wasit', 'Akun'], $jejak);

        // Admin: Isian wasit dan Lembar juri di kelompok Hari lomba.
        $admin = $this->xpathDari($this->bukaAdmin('admin/wasit'));
        $this->assertSame(1, $admin->query('//nav[@data-menu-admin="samping"]//a[@data-menu-tautan="admin/wasit"]')->length);
        $this->assertSame(1, $admin->query('//nav[@data-menu-admin="samping"]//a[@data-menu-tautan="admin/juri"]')->length);
    }

    public function testIsianAkunJuriSalahDitampilkanUlang(): void
    {
        $hasil = $this->kirimAdmin('admin/pengaturan/akun-juri', [
            'nama'          => '',
            'nama_pengguna' => 'admin.uji',
            'peran'         => AdminModel::PERAN_JURI,
            'sandi'         => self::SANDI,
            'ulangi_sandi'  => 'sandi-lain-uji-9',
        ]);

        $this->assertIsianSalahDitampilkanUlang($hasil, ['nama', 'nama_pengguna', 'ulangi_sandi']);
        $hasil->assertSee('Nama pengguna ini sudah dipakai.');
        $hasil->assertSee('Kedua kata sandi tidak sama.');
        $this->assertSame(3, $this->db->table('admin')->countAllResults());
    }

    public function testAdminMengubahDanMenghapusAkunJuri(): void
    {
        $hashAwal = (string) $this->baris($this->idJuri)['sandi'];

        $this->bukaAdmin('admin/pengaturan/akun-juri/' . $this->idJuri . '/ubah')->assertOK();

        // Tanpa kata sandi: hanya nama yang berubah.
        $hasil = $this->kirimAdmin('admin/pengaturan/akun-juri/' . $this->idJuri, ['nama' => 'Juri Ganti Nama', 'nama_pengguna' => 'juri.uji', 'sandi' => '', 'ulangi_sandi' => '']);
        $this->assertBerhasilDialihkan($hasil, 'admin/pengaturan/akun-juri', 'Akun juri "juri.uji" sudah diubah.');
        $this->assertSame('Juri Ganti Nama', $this->baris($this->idJuri)['nama']);
        $this->assertSame($hashAwal, $this->baris($this->idJuri)['sandi']);

        // Sesi juri yang sedang masuk dikeluarkan setelah kata sandinya diganti admin.
        $sesiJuri = $this->sesiAdminAsli($this->idJuri);
        $this->kirimAdmin('admin/pengaturan/akun-juri/' . $this->idJuri, ['nama' => 'Juri Ganti Nama', 'nama_pengguna' => 'juri.uji', 'sandi' => 'sandi-baru-uji-2', 'ulangi_sandi' => 'sandi-baru-uji-2']);
        $this->assertTrue(password_verify('sandi-baru-uji-2', (string) $this->baris($this->idJuri)['sandi']));
        $this->withSession($sesiJuri)->get('admin/juri')->assertRedirectTo(site_url('admin/masuk'));

        $hapus = $this->kirimAdmin('admin/pengaturan/akun-juri/' . $this->idJuri . '/hapus');
        $this->assertBerhasilDialihkan($hapus, 'admin/pengaturan/akun-juri', 'Akun juri "juri.uji" sudah dihapus. Foto lembar juri yang sudah diunggahnya tetap tersimpan.');
        $this->assertSame([], $this->baris($this->idJuri));
        $this->bukaAdmin('admin/pengaturan/akun-juri')->assertDontSee('juri.uji');
    }

    public function testAkunAdminTidakBisaDiubahLewatAkunJuri(): void
    {
        $pesan = 'Akun juri atau wasit itu tidak ditemukan, mungkin sudah dihapus. Pilih akun dari daftar di bawah.';

        $this->assertGagalDialihkan($this->bukaAdmin('admin/pengaturan/akun-juri/' . $this->idAdmin . '/ubah'), 'admin/pengaturan/akun-juri', $pesan);
        $this->assertGagalDialihkan($this->kirimAdmin('admin/pengaturan/akun-juri/' . $this->idAdmin, ['nama' => 'Dibajak', 'nama_pengguna' => 'admin.uji', 'sandi' => 'sandi-baru-uji-2', 'ulangi_sandi' => 'sandi-baru-uji-2']), 'admin/pengaturan/akun-juri', $pesan);
        $this->assertGagalDialihkan($this->kirimAdmin('admin/pengaturan/akun-juri/' . $this->idAdmin . '/hapus'), 'admin/pengaturan/akun-juri', $pesan);

        $this->assertSame('Admin Karangan', $this->baris($this->idAdmin)['nama']);
        $this->assertTrue(password_verify(self::SANDI, (string) $this->baris($this->idAdmin)['sandi']));
    }

    public function testPerintahBuatAkunJuri(): void
    {
        $io = new MockInputOutput();
        CLI::setInputOutput($io);
        $io->setInputs([self::SANDI, self::SANDI]);

        command('admin:buat --nama "Juri Lempar" --pengguna juri.lempar --peran juri');

        $this->assertSame(AdminModel::PERAN_JURI, model(AdminModel::class, false)->cariNamaPengguna('juri.lempar')['peran'] ?? null);
        $this->assertStringContainsString('Akun juri "juri.lempar" sudah dibuat.', $io->getOutput());

        $io = new MockInputOutput();
        CLI::setInputOutput($io);
        $io->setInputs([self::SANDI, self::SANDI]);
        command('admin:buat --nama "Wasit Lari" --pengguna wasit.lari --peran wasit');

        $this->assertSame(AdminModel::PERAN_WASIT, model(AdminModel::class, false)->cariNamaPengguna('wasit.lari')['peran'] ?? null);
        $this->assertStringContainsString('Akun wasit "wasit.lari" sudah dibuat.', $io->getOutput());

        $io = new MockInputOutput();
        CLI::setInputOutput($io);
        command('admin:buat --nama "Pengawas" --pengguna pengawas.uji --peran pengawas');

        $this->assertStringContainsString('Peran "pengawas" tidak dikenal.', $io->getOutput());
        $this->assertNull(model(AdminModel::class, false)->cariNamaPengguna('pengawas.uji'));
    }

    private function bukaSebagaiJuri(string $alamat): TestResponse
    {
        return $this->withSession($this->sesiAdminAsli($this->idJuri, 'Juri Karangan'))->get($alamat);
    }

    private function bukaSebagaiWasit(string $alamat): TestResponse
    {
        return $this->withSession($this->sesiAdminAsli($this->idWasit, 'Wasit Karangan'))->get($alamat);
    }

    private function bukaAdmin(string $alamat): TestResponse
    {
        return $this->withSession($this->sesiAdminAsli($this->idAdmin))->get($alamat);
    }

    /**
     * @param array<string, mixed> $isian
     */
    private function kirimAdmin(string $alamat, array $isian = []): TestResponse
    {
        return $this->kirimSebagaiAdmin($alamat, $isian, $this->sesiAdminAsli($this->idAdmin));
    }

    /**
     * @param array<string, mixed> $sesi
     */
    private function masuk(string $namaPengguna, array $sesi = []): TestResponse
    {
        $namaToken = config('Security')->tokenName;
        $token     = bin2hex(random_bytes(32));
        Services::resetSingle('security');
        Services::resetSingle('throttler');

        return $this->withSession([$namaToken => $token] + $sesi)->post('admin/masuk', [
            $namaToken      => $token,
            'nama_pengguna' => $namaPengguna,
            'sandi'         => self::SANDI,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function baris(int $id): array
    {
        return $this->db->table('admin')->where('id', $id)->get()->getRowArray() ?? [];
    }
}
