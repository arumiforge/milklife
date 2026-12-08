<?php

use App\Controllers\Admin\PendaftaranSusulanController;
use App\Libraries\BuktiPendaftaran;
use App\Libraries\DataPendaftaran;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Pendaftaran\SimpanPendaftaran;
use App\Libraries\SesiAdmin;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Halaman pendaftaran susulan (F14-18, K258): menu khusus admin, daftar,
 * formulir (halaman Ubah dalam mode baru), pratinjau JSON, simpan, galat,
 * lencana Susulan di panel, keterangan biaya di rincian dan bukti PDF, dan
 * halaman publik tanpa tanda susulan.
 *
 * Semua nama dan NISN karangan.
 *
 * @internal
 */
final class PendaftaranSusulanHalamanTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const ALAMAT = PendaftaranSusulanController::ALAMAT;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->pakaiFolderFotoSementara();
    }

    protected function tearDown(): void
    {
        unset($_SESSION[SesiAdmin::KUNCI_ID], $_SESSION[SesiAdmin::KUNCI_NAMA]);
        $this->bersihkanBerkasPanel();
        $this->hapusFolderFotoSementara();
        parent::tearDown();
    }

    /**
     * Isian formulir seperti yang dikirim peramban: SD KARANGAN MAJU, satu
     * ofisial berfoto, satu atlet KU 10 di Lari 60 m putra.
     *
     * @return array<string, mixed>
     */
    private function isian(string $nisn = '9956000001'): array
    {
        return [
            'kunci_kirim'      => bin2hex(random_bytes(16)),
            'sekolah'          => ['jenjang' => 'A', 'kabupaten' => 'Kudus', 'npsn' => '99999911', 'nama' => ''],
            'penanggung_jawab' => [['id' => '', 'nama' => 'Ibu Karangan', 'nomor_wa' => '0812-0000-0001', 'foto' => self::fotoContoh()]],
            'atlet'            => [[
                'id' => '', 'nama' => 'Budi Karangan', 'nisn' => $nisn, 'tanggal_lahir' => '2017-04-12', 'jenis_kelamin' => 'L',
                'nomor' => [(string) $this->idInduk['lari60putra']], 'regu' => [],
            ]],
        ];
    }

    /**
     * Pendaftaran susulan langsung lewat pustaka (pelaku "Admin Karangan").
     *
     * @return array{id: int, id_pendaftaran: string}
     */
    private function buatSusulan(string $nisn = '9956000101'): array
    {
        $_SESSION[SesiAdmin::KUNCI_ID]   = 1;
        $_SESSION[SesiAdmin::KUNCI_NAMA] = 'Admin Karangan';

        $kiriman = self::kirimanUntukBasisData([
            'sekolah'          => ['jenjang' => 'A', 'kabupaten' => 'Kudus', 'npsn' => '99999911', 'nama' => ''],
            'penanggung_jawab' => [['nama' => 'Ibu Karangan', 'nomor_wa' => '0812-0000-0001', 'foto' => self::fotoContoh()]],
            'atlet'            => [self::atletContoh($nisn, [10])],
        ], $this->idInduk);

        $hasil = (new SimpanPendaftaran())->simpanSusulan($kiriman, '2026-12-07');
        unset($_SESSION[SesiAdmin::KUNCI_ID], $_SESSION[SesiAdmin::KUNCI_NAMA]);
        $this->assertSame([], $hasil['galat']);

        return $hasil['pendaftaran'];
    }

    /**
     * @return array<string, mixed>
     */
    private function json(TestResponse $hasil): array
    {
        return json_decode((string) $hasil->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    // Akses

    public function testHanyaUntukAdmin(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/buat');
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
        $this->assertTokenCsrfWajib(self::ALAMAT, $this->isian());

        foreach ([self::ALAMAT, self::ALAMAT . '/buat'] as $alamat) {
            $this->bukaSebagaiAdmin($alamat, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
        }

        $this->kirimSebagaiAdmin(self::ALAMAT, $this->isian(), UjiHalaman::SESI_JURI)->assertStatus(403);
        $this->assertSame(0, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testMenuDanDaftarKosong(): void
    {
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);

        $hasil->assertOK();
        $hasil->assertSee(PendaftaranSusulanController::PESAN_KOSONG);

        $xpath = $this->xpathDari($hasil);
        $this->assertSame(site_url(self::ALAMAT . '/buat'), $xpath->query('//a[@id="tombol-buat-susulan"]')->item(0)->getAttribute('href'));
        // Tab Susulan di butir Pendaftaran (F15-37).
        $this->assertSame(1, $xpath->query('//nav[@data-tab-menu="admin/pendaftaran"]//a[@aria-current="page"][@href="' . site_url(self::ALAMAT) . '"][contains(., "Susulan")]')->length, 'Menu panel punya Pendaftaran susulan.');
    }

    // Formulir dan simpan

    public function testFormulirBaruDenganDataSekolahDariPendaftaranLain(): void
    {
        $p     = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '/buat?dari=' . $p['id']);

        $hasil->assertOK();
        $hasil->assertSee('Buat pendaftaran susulan');
        $hasil->assertSee('Simpan pendaftaran susulan');

        $xpath = $this->xpathDari($hasil);
        $this->assertSame('99999911', $xpath->query('//input[@name="sekolah[npsn]"]')->item(0)->getAttribute('value'));
        $this->assertSame(site_url(self::ALAMAT), $xpath->query('//form[@id="formulir-ubah"]')->item(0)->getAttribute('action'));
        $this->assertSame(32, strlen($xpath->query('//input[@name="kunci_kirim"]')->item(0)->getAttribute('value')));
        $this->assertSame('', $xpath->query('//input[@name="atlet[0][id]"]')->item(0)->getAttribute('value'));

        // Rincian pendaftaran Lunas biasa punya tombol menuju formulir ini.
        $tombol = $this->xpathDari($this->bukaSebagaiAdmin('admin/pendaftaran/' . $p['id']))->query('//a[@id="tombol-susulan"]');
        $this->assertSame(site_url(self::ALAMAT . '/buat?dari=' . $p['id']), $tombol->item(0)->getAttribute('href'));
    }

    public function testPratinjauTidakMenulis(): void
    {
        $isi = $this->json($this->kirimSebagaiAdmin(self::ALAMAT, $this->isian() + ['pratinjau' => '1']));

        $this->assertSame([], $isi['galat']);
        $this->assertFalse($isi['kembali_menunggu']);
        $this->assertSame('Simpan pendaftaran susulan', $isi['tombol']);
        $this->assertStringContainsString('status Lunas tanpa biaya', $isi['kalimat']);
        $this->assertNotEmpty($isi['csrf']);
        $this->assertSame(0, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testSimpanMembukaRincianDenganPesanNomorAtlet(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, $this->isian());

        $p = $this->db->table('pendaftaran')->get()->getRowArray();
        $this->assertNotNull($p);
        $this->assertBerhasilDialihkan(
            $hasil,
            'admin/pendaftaran/' . $p['id'] . '?dari=susulan',
            'Pendaftaran susulan ' . $p['id_pendaftaran'] . ' tersimpan dengan status Lunas. 1 atlet mendapat nomor atlet (BIB): 2001.',
        );
        $this->assertSame('lunas', $p['status']);
        $this->assertSame(1, (int) $p['susulan']);
        $this->assertSame('Admin Uji', $p['dibuat_oleh']);

        // Daftar pendaftaran susulan.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $baris = $xpath->query('//table[@data-daftar-susulan]/tbody/tr');
        $this->assertSame(1, $baris->length);
        $teks = preg_replace('/\s+/', ' ', $baris->item(0)->textContent);
        $this->assertStringContainsString($p['id_pendaftaran'], $teks);
        $this->assertStringContainsString('SD KARANGAN MAJU', $teks);
        $this->assertStringContainsString('99999911', $teks);
        $this->assertStringContainsString('Admin Uji', $teks);
    }

    public function testIsianSalahDitampilkanUlang(): void
    {
        $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nisn' => '9956000201'])]]);

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, $this->isian('9956000201'));

        $this->assertIsianSalahDitampilkanUlang($hasil, ['atlet[0][nisn]']);
        $hasil->assertSee('sudah terdaftar');
        $hasil->assertSee('Buat pendaftaran susulan');
        $this->assertSame(1, $this->db->table('pendaftaran')->countAllResults());
    }

    // Kiriman JSON (F15-07)

    public function testPratinjauDanSimpanJsonPindahKeRincian(): void
    {
        $isian = $this->isian();

        $pratinjau = $this->json($this->kirimJsonSebagaiAdmin(self::ALAMAT, $isian + ['pratinjau' => true, 'setuju_menunggu' => false]));
        $this->assertSame([], $pratinjau['galat']);
        $this->assertSame('Simpan pendaftaran susulan', $pratinjau['tombol']);
        $this->assertSame(0, $this->db->table('pendaftaran')->countAllResults());

        $jawaban = $this->kirimJsonSebagaiAdmin(self::ALAMAT, $isian + ['pratinjau' => false, 'setuju_menunggu' => false]);

        $p = $this->db->table('pendaftaran')->get()->getRowArray();
        $this->assertNotNull($p);
        $jawaban->assertStatus(200);
        $this->assertSame(['alamat' => site_url('admin/pendaftaran/' . $p['id'] . '?dari=susulan')], $this->json($jawaban));
        $this->assertSame('Pendaftaran susulan ' . $p['id_pendaftaran'] . ' tersimpan dengan status Lunas. 1 atlet mendapat nomor atlet (BIB): 2001.', $_SESSION['pesan_jendela']['isi']);
        $this->assertSame(1, (int) $p['susulan']);

        // Kiriman ulang dengan kunci yang sama tidak membuat pendaftaran kedua.
        $ulang = $this->kirimJsonSebagaiAdmin(self::ALAMAT, $isian + ['pratinjau' => false]);
        $this->assertSame(site_url('admin/pendaftaran/' . $p['id'] . '?dari=susulan'), $this->json($ulang)['alamat']);
        $this->assertSame(1, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testSimpanJsonGagalMenjawabGalat(): void
    {
        $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nisn' => '9956000201'])]]);

        $jawaban = $this->kirimJsonSebagaiAdmin(self::ALAMAT, $this->isian('9956000201') + ['pratinjau' => false]);

        $jawaban->assertStatus(422);
        $isi = $this->json($jawaban);
        $this->assertSame(['atlet.0.nisn'], array_column($isi['galat'], 'jalur'));
        $this->assertNotEmpty($isi['csrf']);
        $this->assertSame(1, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testJsonTanpaTokenCsrfDitolak(): void
    {
        try {
            $this->kirimJsonSebagaiAdmin(self::ALAMAT, $this->isian() + ['pratinjau' => false], false);
            $this->fail('Kiriman JSON tanpa token CSRF seharusnya ditolak.');
        } catch (SecurityException $e) {
            $this->assertSame(403, $e->getCode());
        }

        $this->assertSame(0, $this->db->table('pendaftaran')->countAllResults());
    }

    // Tanda Susulan dan biaya

    public function testRincianDanDaftarPanelMenandaiSusulan(): void
    {
        $biasa   = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2050'])]]);
        $susulan = $this->buatSusulan();

        $hasil = $this->bukaSebagaiAdmin('admin/pendaftaran/' . $susulan['id'] . '?dari=susulan');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(1, $xpath->query('//*[@data-susulan]')->length);
        $this->assertSame(DataPendaftaran::KETERANGAN_SUSULAN, trim($xpath->query('//*[@id="biaya-pendaftaran"]')->item(0)->textContent));
        $this->assertStringContainsString('Admin Karangan', $xpath->query('//*[@id="dibuat-oleh"]')->item(0)->textContent);
        $this->assertSame(0, $xpath->query('//form[contains(@action, "/menunggu")]')->length, 'Tanpa Kembalikan ke Menunggu.');

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pendaftaran/' . $biasa['id']));
        $this->assertSame(0, $xpath->query('//*[@data-susulan]')->length);

        // Data tabel panel: tanda dan saringan jenis.
        $data = function (array $parameter): array {
            $hasil = $this->withSession(UjiHalaman::SESI_ADMIN)->get('admin/pendaftaran/data', $parameter);
            $hasil->assertOK();

            return $this->json($hasil)['data'];
        };

        $semua = array_column($data([]), 'susulan', 'id');
        $this->assertSame([true, false], [$semua[$susulan['id']], $semua[$biasa['id']]]);
        $this->assertSame([$susulan['id']], array_column($data(['jenis' => 'susulan']), 'id'));
        $this->assertSame([$biasa['id']], array_column($data(['jenis' => 'biasa']), 'id'));

        $this->assertStringContainsString('name="jenis"', (string) $this->bukaSebagaiAdmin('admin/pendaftaran')->getBody());
    }

    public function testBuktiPdfMemuatKeterangan(): void
    {
        $susulan = $this->buatSusulan();

        $html = (new BuktiPendaftaran((new DataPendaftaran())->cariId($susulan['id_pendaftaran'])))->html();

        $this->assertStringContainsString('BUKTI PENDAFTARAN SUSULAN', $html);
        $this->assertStringContainsString(DataPendaftaran::KETERANGAN_SUSULAN, $html);
        $this->assertStringNotContainsString('Rp 150.000', $html);
        $this->assertStringNotContainsString('Rp 0', $html);
        $this->assertStringStartsWith('%PDF', (new BuktiPendaftaran((new DataPendaftaran())->cariId($susulan['id_pendaftaran'])))->pdf());
    }

    public function testHalamanPublikTanpaTandaSusulan(): void
    {
        $susulan = $this->buatSusulan();

        $hasil = $this->get('cek-pendaftaran?kode=' . $susulan['id_pendaftaran']);
        $hasil->assertOK();
        $isi = (string) $hasil->getBody();

        $this->assertStringContainsString($susulan['id_pendaftaran'], $isi);
        $this->assertStringNotContainsStringIgnoringCase('susulan', $isi);
        $this->assertStringNotContainsString('Admin Karangan', $isi);
    }

    public function testKembaliMenungguDitolakDariPanel(): void
    {
        $susulan = $this->buatSusulan();

        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/' . $susulan['id'] . '/menunggu');

        $hasil->assertRedirect();
        $this->assertSame(StatusPembayaran::PESAN_SUSULAN_LUNAS, session('pesan_galat'));
        $this->assertSame('lunas', $this->db->table('pendaftaran')->where('id', $susulan['id'])->get()->getRow()->status);
    }
}
