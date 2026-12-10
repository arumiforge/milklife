<?php

use App\Libraries\Cadangan\CadanganLengkap;
use App\Libraries\Panel\TautanMasuk;
use App\Libraries\SesiAdmin;
use App\Models\AdminModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\Mock\MockInputOutput;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Tautan masuk panel (K383): admin membuat tautan sekali ketuk untuk satu
 * akun di Pengaturan > Tautan masuk atau lewat `php spark admin:tautan`.
 * GET hanya menampilkan tombol Masuk (pratinjau tautan tidak menghabiskannya);
 * POST memakai token dan memulai sesi akun itu. Tautan tidak berlaku bila
 * sudah dipakai (sekali pakai), lewat waktu, dicabut, atau kata sandi akunnya
 * diganti. Memakai `SesiAdmin` sungguhan. Nama dan kata sandi karangan.
 *
 * @internal
 */
final class TautanMasukTest extends UjiBasisData
{
    use KirimFormulir;

    private const SANDI = 'kata-sandi-uji-1';

    private int $idAdmin;
    private int $idWasit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pakaiSesiAdminAsli();
        Services::resetSingle('throttler');
        service('cache')->clean();

        $model         = model(AdminModel::class, false);
        $this->idAdmin = (int) $model->insert(['nama' => 'Admin Karangan', 'nama_pengguna' => 'admin.uji', 'sandi' => self::SANDI]);
        $this->idWasit = (int) $model->insert(['nama' => 'Wasit Karangan', 'nama_pengguna' => 'wasit.uji', 'peran' => AdminModel::PERAN_WASIT, 'sandi' => self::SANDI]);
    }

    protected function tearDown(): void
    {
        CLI::resetInputOutput();
        parent::tearDown();
    }

    public function testAdminMembuatTautanDanWasitMasukSekali(): void
    {
        $admin = $this->sesiAdminAsli($this->idAdmin, 'Admin Karangan');

        $halaman = $this->withSession($admin)->get('admin/pengaturan/tautan-masuk');
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);
        $this->assertSame(1, $x->query('//form[@data-buat-tautan]//select[@name="admin_id"]//optgroup[@label="Wasit"]/option[@value="' . $this->idWasit . '"]')->length);
        $this->assertSame((string) TautanMasuk::BERLAKU_BAWAAN, $x->query('//select[@name="berlaku"]/option[@selected]')->item(0)?->getAttribute('value'));
        $this->assertSame(1, $x->query('//input[@name="sekali_pakai"][@checked]')->length);
        $this->assertSame(1, $x->query('//*[@data-tautan-kosong]')->length);

        // Buat: tautan tampil sekali di halaman berikutnya.
        $buat = $this->kirimSebagaiAdmin('admin/pengaturan/tautan-masuk', ['admin_id' => (string) $this->idWasit, 'berlaku' => '60', 'sekali_pakai' => '1'], $admin);
        $buat->assertRedirectTo(site_url('admin/pengaturan/tautan-masuk'));
        $baru = $_SESSION['tautan_baru'] ?? null;
        $this->assertIsArray($baru);
        $this->assertMatchesRegularExpression('#/admin/masuk/tautan/[a-f0-9]{48}$#', $baru['alamat']);
        $token = substr($baru['alamat'], -48);

        $baris = $this->db->table(TautanMasuk::TABEL)->get()->getRowArray();
        $this->assertSame(hash('sha256', $token), $baris['token_hash'], 'Hanya hash token yang tersimpan.');
        $this->assertStringNotContainsString($token, (string) json_encode($baris));
        $this->assertSame('Admin Karangan', $baris['dibuat_oleh']);

        $tampil = $this->withSession($admin + ['tautan_baru' => $baru, '__ci_vars' => ['tautan_baru' => 'new']])->get('admin/pengaturan/tautan-masuk');
        $x      = $this->xpathDari($tampil);
        $this->assertSame($baru['alamat'], $x->query('//section[@data-tautan-baru]//input[@id="tautan-baru"]')->item(0)?->getAttribute('value'));
        $this->assertSame(1, $x->query('//section[@data-tautan-baru]//button[@data-salin-tautan="tautan-baru"][@hidden]')->length);
        $this->assertStringStartsWith('https://wa.me/?text=', (string) $x->query('//section[@data-tautan-baru]//a[contains(@href, "wa.me")]')->item(0)?->getAttribute('href'));
        $this->assertSame(TautanMasuk::AKTIF, $x->query('//tr[@data-tautan]')->item(0)?->getAttribute('data-status'));
        $this->assertSame(1, $x->query('//tr[@data-tautan]//form[contains(@action, "/cabut")]')->length);

        // GET tanpa sesi: hanya tombol Masuk, token belum terpakai (pratinjau aplikasi pesan aman).
        $_SESSION = [];
        $buka = $this->get('admin/masuk/tautan/' . $token);
        $buka->assertOK();
        $buka->assertSee('Wasit Karangan');
        $this->assertSame('no-store, no-cache, must-revalidate, max-age=0', $buka->response()->getHeaderLine('Cache-Control'));
        $this->assertSame(1, $this->xpathDari($buka)->query('//form[@action="' . site_url('admin/masuk/tautan/' . $token) . '"][@method="post"]')->length);
        $this->assertSame(0, (int) $this->db->table(TautanMasuk::TABEL)->get()->getRow()->jumlah_pakai);

        // POST: masuk sebagai wasit, langsung ke Isian wasit.
        $masuk = $this->pakaiTautan($token);
        $masuk->assertRedirectTo(site_url('admin/wasit'));
        $this->assertSame($this->idWasit, $_SESSION[SesiAdmin::KUNCI_ID] ?? null);
        $this->assertSame(AdminModel::PERAN_WASIT, $_SESSION[SesiAdmin::KUNCI_PERAN] ?? null);
        $this->assertSame((new SesiAdmin())->sidikTersimpan($this->idWasit), $_SESSION[SesiAdmin::KUNCI_SIDIK] ?? null);
        $this->assertSame(1, (int) $this->db->table(TautanMasuk::TABEL)->get()->getRow()->jumlah_pakai);

        // Sekali pakai: kedua kalinya ditolak, GET dan POST.
        $_SESSION = [];
        $this->get('admin/masuk/tautan/' . $token)->assertStatus(404);
        $tolak = $this->pakaiTautan($token);
        $tolak->assertStatus(404);
        $tolak->assertSee('tidak berlaku lagi');
        $this->assertArrayNotHasKey(SesiAdmin::KUNCI_ID, $_SESSION);

        $daftar = (new TautanMasuk())->daftar();
        $this->assertSame(TautanMasuk::DIPAKAI, $daftar[0]['status']);
        $this->assertArrayNotHasKey('token_hash', $daftar[0]);
        $this->assertArrayNotHasKey('sandi', $daftar[0]);
    }

    public function testTautanBerulangLewatWaktuDicabutDanSandiDiganti(): void
    {
        $tautan = new TautanMasuk();
        $kini   = new DateTimeImmutable('2026-12-10 08:00:00');

        // Pilihan berlaku dan akun harus sah.
        $this->assertNull($tautan->buat($this->idWasit, 7, true, ['id' => null, 'nama' => '']));
        $this->assertNull($tautan->buat(9999, 60, true, ['id' => null, 'nama' => '']));
        $this->assertSame(TautanMasuk::BERLAKU_BAWAAN, TautanMasuk::menit('7'));
        $this->assertSame(60, TautanMasuk::menit('60'));
        $this->assertFalse(TautanMasuk::tokenSah('../admin'));

        // Berulang: boleh dipakai lebih dari sekali selama berlaku.
        $ulang = $tautan->buat($this->idAdmin, 60, false, ['id' => $this->idAdmin, 'nama' => 'Admin Karangan'], $kini);
        $this->assertSame('2026-12-10 09:00:00', $ulang['berlaku_sampai']);
        $sah = $tautan->periksa($ulang['token'], $kini->modify('+30 minutes'));
        $this->assertNotNull($sah);
        $this->assertTrue($tautan->pakai($sah, '127.0.0.1', $kini));
        $this->assertTrue($tautan->pakai($sah, '127.0.0.1', $kini));
        $this->assertNull($tautan->periksa($ulang['token'], $kini->modify('+60 minutes')), 'Lewat waktu.');

        // Sekali pakai: dua pemakaian bersamaan hanya satu yang berhasil.
        $sekali = $tautan->buat($this->idAdmin, 60, true, ['id' => null, 'nama' => ''], $kini);
        $sah    = $tautan->periksa($sekali['token'], $kini);
        $this->assertTrue($tautan->pakai($sah, '127.0.0.1', $kini));
        $this->assertFalse($tautan->pakai($sah, '127.0.0.1', $kini));

        // Dicabut.
        $cabut = $tautan->buat($this->idWasit, 1440, true, ['id' => null, 'nama' => ''], $kini);
        $this->assertTrue($tautan->cabut($cabut['id'], $kini));
        $this->assertFalse($tautan->cabut($cabut['id'], $kini));
        $this->assertNull($tautan->periksa($cabut['token'], $kini));

        // Kata sandi akun diganti: tautan lama batal.
        $sandi = $tautan->buat($this->idWasit, 1440, true, ['id' => null, 'nama' => ''], $kini);
        $this->assertNotNull($tautan->periksa($sandi['token'], $kini));
        model(AdminModel::class, false)->simpanSandi($this->idWasit, 'kata-sandi-baru-2');
        $this->assertNull($tautan->periksa($sandi['token'], $kini));

        $status = array_column($tautan->daftar($kini), 'status', 'id');
        $this->assertSame(TautanMasuk::DICABUT, $status[$cabut['id']]);
        $this->assertSame(TautanMasuk::SANDI_BARU, $status[$sandi['id']]);
        $this->assertSame(TautanMasuk::DIPAKAI, $status[$sekali['id']]);
        $this->assertSame(TautanMasuk::AKTIF, $status[$ulang['id']]);

        // Lewat waktu lebih dari SIMPAN_HARI hari: dihapus dari daftar.
        $this->assertSame([], $tautan->daftar($kini->modify('+' . (TautanMasuk::SIMPAN_HARI + 8) . ' days')));

        // Akun dihapus: tautannya ikut terhapus.
        $hapus = $tautan->buat($this->idWasit, 60, true, ['id' => null, 'nama' => ''], $kini);
        model(AdminModel::class, false)->delete($this->idWasit);
        $this->assertNull($tautan->periksa($hapus['token'], $kini));
        $this->assertSame(0, $this->db->table(TautanMasuk::TABEL)->where('id', $hapus['id'])->countAllResults());

        // Tidak ikut cadangan lengkap, sama dengan tabel admin.
        $this->assertContains(TautanMasuk::TABEL, CadanganLengkap::TABEL_DILEWATI);
    }

    public function testCabutDariPanelDanHanyaUntukAdmin(): void
    {
        $admin = $this->sesiAdminAsli($this->idAdmin, 'Admin Karangan');
        $baru  = (new TautanMasuk())->buat($this->idWasit, 60, true, ['id' => $this->idAdmin, 'nama' => 'Admin Karangan']);

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/pengaturan/tautan-masuk/' . $baru['id'] . '/cabut', [], $admin), 'admin/pengaturan/tautan-masuk', 'Tautan dicabut');
        $this->assertNull((new TautanMasuk())->periksa($baru['token']));
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/pengaturan/tautan-masuk/' . $baru['id'] . '/cabut', [], $admin), 'admin/pengaturan/tautan-masuk', 'Tautan tidak ditemukan');

        // Tanpa akun: ditolak.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/pengaturan/tautan-masuk', ['admin_id' => '', 'berlaku' => '60'], $admin), 'admin/pengaturan/tautan-masuk', 'Tautan belum dibuat');

        // Akun wasit tidak bisa membuka halaman ini.
        $wasit = $this->sesiAdminAsli($this->idWasit, 'Wasit Karangan');
        $this->withSession($wasit)->get('admin/pengaturan/tautan-masuk')->assertRedirectTo(site_url('admin/wasit'));
        $this->kirimSebagaiAdmin('admin/pengaturan/tautan-masuk', ['admin_id' => (string) $this->idWasit, 'berlaku' => '60'], $wasit)->assertStatus(403);

        // Token berbentuk salah: halaman tidak ditemukan; token tidak dikenal: tidak berlaku.
        $this->get('admin/masuk/tautan/' . str_repeat('0', 48))->assertStatus(404);
        $this->assertSame(1, $this->db->table(TautanMasuk::TABEL)->countAllResults());
    }

    public function testMenggantiSesiAkunLain(): void
    {
        $baru  = (new TautanMasuk())->buat($this->idAdmin, 60, true, ['id' => null, 'nama' => '']);
        $wasit = $this->sesiAdminAsli($this->idWasit, 'Wasit Karangan');

        $buka = $this->withSession($wasit)->get('admin/masuk/tautan/' . $baru['token']);
        $buka->assertOK();
        $this->assertSame(1, $this->xpathDari($buka)->query('//*[@data-sedang-masuk][contains(., "Wasit Karangan")]')->length);

        $this->pakaiTautan($baru['token'], $wasit)->assertRedirectTo(site_url('admin/dasbor'));
        $this->assertSame($this->idAdmin, $_SESSION[SesiAdmin::KUNCI_ID] ?? null);
        $this->assertSame(AdminModel::PERAN_ADMIN, $_SESSION[SesiAdmin::KUNCI_PERAN] ?? null);
    }

    public function testPerintahSpark(): void
    {
        $io = new MockInputOutput();
        CLI::setInputOutput($io);

        command('admin:tautan wasit.uji');
        $this->assertMatchesRegularExpression('#admin/masuk/tautan/[a-f0-9]{48}#', $io->getOutput());
        $baris = $this->db->table(TautanMasuk::TABEL)->get()->getRow();
        $this->assertSame(1, (int) $baris->sekali_pakai);
        $this->assertSame('', $baris->dibuat_oleh);

        command('admin:tautan admin.uji --berlaku 1440 --berulang');
        $this->assertSame(0, (int) $this->db->table(TautanMasuk::TABEL)->where('admin_id', $this->idAdmin)->get()->getRow()->sekali_pakai);

        command('admin:tautan tidak.ada');
        $this->assertStringContainsString('tidak ditemukan', $io->getOutput());
        command('admin:tautan wasit.uji --berlaku 5');
        $this->assertSame(2, $this->db->table(TautanMasuk::TABEL)->countAllResults());
    }

    /**
     * @param array<string, mixed> $sesi
     */
    private function pakaiTautan(string $token, array $sesi = []): TestResponse
    {
        $namaToken = config('Security')->tokenName;
        $csrf      = bin2hex(random_bytes(32));
        Services::resetSingle('security');
        Services::resetSingle('throttler');

        return $this->withSession([$namaToken => $csrf] + $sesi)->post('admin/masuk/tautan/' . $token, [$namaToken => $csrf]);
    }
}
