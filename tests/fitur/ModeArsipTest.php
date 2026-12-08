<?php

use App\Controllers\Admin\DaftarUlangController;
use App\Libraries\Asisten\IndeksKonten;
use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\BuktiPendaftaran;
use App\Libraries\DataPendaftaran;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\ModeArsip;
use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\Config\Services;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\StreamFilterTrait;
use CodeIgniter\Test\TestResponse;
use Tests\Support\CekDataPendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Mode arsip Seri 2 (F15-03, K260 butir 4): sakelar di Pengaturan > Data
 * acara (bawaan mati, tercatat di Riwayat), wizard pendaftaran dan daftar
 * ulang tertutup lewat `BukaTutupPendaftaran`, Cek Pendaftaran dan bukti
 * tetap terbuka, halaman depan arsip, Sobat mengikuti, dan web kembali
 * persis seperti semula saat sakelar dimatikan. Data karangan.
 *
 * @internal
 */
final class ModeArsipTest extends UjiBasisData
{
    use CekDataPendaftaran;
    use KirimFormulir;
    use StreamFilterTrait;
    use UnggahanSementara;

    private const ALAMAT = 'admin/pengaturan/acara';

    protected function setUp(): void
    {
        parent::setUp();

        // Hari ketiga lomba: tahap "Pelaksanaan lomba" masih berlangsung.
        Time::setTestNow('2026-12-11 10:00:00', 'Asia/Jakarta');
        Services::resetSingle('throttler');
        service('cache')->clean();
        $this->lengkapiPengaturanCek();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        unset($_COOKIE[config('Session')->cookieName]);
        service('superglobals')->unsetCookie(config('Session')->cookieName);

        parent::tearDown();
    }

    // ---------- Pengaturan ----------

    public function testSakelarHanyaUntukAdmin(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/arsip', 'post');
        $this->assertTokenCsrfWajib(self::ALAMAT . '/arsip', ['arsip_aktif' => '1']);
        $this->assertFalse(ModeArsip::aktif());
    }

    public function testSakelarBawaanMatiPratinjauLaluSimpanTercatatDiRiwayat(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame(1, $xpath->query('//section[@id="mode-arsip"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-keadaan-arsip="mati"]')->length);
        $sakelar = $xpath->query('//form[contains(@action, "acara/arsip")]//input[@type="checkbox"][@name="arsip_aktif"]')->item(0);
        $this->assertNotNull($sakelar);
        $this->assertFalse($sakelar->hasAttribute('checked'));
        // Pratinjau awal memakai ucapan bawaan dengan nama acara dan seri.
        $pratinjau = $xpath->query('//*[@data-pratinjau-arsip]')->item(0);
        $this->assertStringContainsString('Seri 2 sudah selesai', $pratinjau->textContent);
        $this->assertStringContainsString('MilkLife Athletics Challenge Seri 2 – 2026', $pratinjau->textContent);

        // Pratinjau tidak menyimpan apa pun.
        $ucapan = "**Terima kasih** semua sekolah!\n\nLihat [hasil lomba](/hasil).";
        $hasil  = $this->kirimSebagaiAdmin(self::ALAMAT . '/arsip', ['arsip_aktif' => '1', 'ucapan' => $ucapan, 'aksi' => 'pratinjau']);
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(1, $xpath->query('//*[@data-pratinjau-belum-disimpan]')->length);
        $this->assertSame('Terima kasih', trim($xpath->query('//*[@data-pratinjau-arsip]//strong')->item(0)->textContent));
        $this->assertSame(site_url('hasil'), $xpath->query('//*[@data-pratinjau-arsip]//a')->item(0)->getAttribute('href'));
        $this->assertSame($ucapan, $xpath->query('//textarea[@name="ucapan"]')->item(0)->textContent);
        $this->assertFalse(ModeArsip::aktif());
        $this->assertSame('', ModeArsip::ucapanTersimpan());
        $this->assertSame(0, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::MODE_ARSIP)->countAllResults());

        // Simpan: menyala, tercatat sekali di Riwayat.
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/arsip', ['arsip_aktif' => '1', 'ucapan' => $ucapan, 'aksi' => 'simpan']),
            self::ALAMAT . '#mode-arsip',
            'Mode arsip menyala. Pendaftaran dan daftar ulang tertutup, dan halaman depan menampilkan ucapan terima kasih, juara umum, dan tautan hasil.',
        );
        $this->assertTrue(ModeArsip::aktif());
        $this->assertSame($ucapan, ModeArsip::ucapanTersimpan());
        $this->seeInDatabase('riwayat_admin', ['tindakan' => RiwayatAdmin::MODE_ARSIP, 'ringkasan' => 'Mode arsip dinyalakan, ucapan terima kasih diubah.', 'nama_admin' => 'Admin Uji']);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//*[@data-keadaan-arsip="menyala"]')->length);

        // Simpan tanpa perubahan tidak menambah Riwayat.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/arsip', ['arsip_aktif' => '1', 'ucapan' => $ucapan, 'aksi' => 'simpan']);
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::MODE_ARSIP)->countAllResults());

        // Ucapan terlalu panjang ditolak tanpa mengubah apa pun.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/arsip', ['arsip_aktif' => '0', 'ucapan' => str_repeat('a', ModeArsip::PANJANG_UCAPAN + 1), 'aksi' => 'simpan']);
        $hasil->assertOK();
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@id="ucapan-galat"]')->length);
        $this->assertTrue(ModeArsip::aktif());

        // Mematikan dan mengosongkan ucapan tercatat.
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/arsip', ['arsip_aktif' => '0', 'ucapan' => '', 'aksi' => 'simpan']),
            self::ALAMAT . '#mode-arsip',
            'Mode arsip dimatikan. Web kembali seperti sebelumnya.',
        );
        $this->assertFalse(ModeArsip::aktif());
        $this->seeInDatabase('riwayat_admin', ['tindakan' => RiwayatAdmin::MODE_ARSIP, 'ringkasan' => 'Mode arsip dimatikan, ucapan terima kasih kembali ke bawaan.']);
        $this->assertArrayHasKey(RiwayatAdmin::MODE_ARSIP, RiwayatAdmin::LABEL);
    }

    // ---------- Halaman depan ----------

    public function testHalamanDepanArsipLaluKembaliPersisSaatDimatikan(): void
    {
        setting('HalamanDepan.tampilkan_biaya', true);
        setting('Galeri.tampil', true);
        $this->buatJuara();

        $halaman = $this->get('/');
        // Diambil sekarang: objek respons dipakai ulang oleh permintaan berikutnya.
        $sebelum = self::bakukanHtml($halaman);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame(['cek', 'tahap'], $this->kunciTombol($xpath));
        // Tahap dan Agenda satu bagian (K302 butir 2): jangkar lama `#jadwal` ada di dalamnya.
        $this->assertSame(1, $xpath->query('//section[@id="tahap-berikutnya"]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="tahap-berikutnya"]//*[@id="jadwal"]')->length);
        $this->assertSame(0, $xpath->query('//section[@id="jadwal"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-jendela-keputusan]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-sorot-arsip]')->length);
        // Setelah ditutup tanpa biaya walau sakelar biaya menyala, isi nomor tertutup (K302 butir 1).
        $this->assertStringNotContainsString('Biaya', $xpath->query('//section[@id="lomba"]')->item(0)->textContent);
        $this->assertSame(0, $xpath->query('//details[@data-lomba-nomor][@open]')->length);

        setting('Arsip.aktif', true);
        $hasil = $this->get('/');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        // Hero: ucapan bawaan dan tautan besar, tanpa lencana tutup atau ajakan mendaftar.
        $sorot = $xpath->query('//section[@id="pembuka"]//*[@data-sorot-arsip]')->item(0);
        $this->assertNotNull($sorot);
        $this->assertStringContainsString('Seri 2 sudah selesai', $sorot->textContent);
        $this->assertSame('Terima kasih', trim($xpath->query('.//*[@data-ucapan-arsip]//strong', $sorot)->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//*[@data-sorot-tutup="pembuka"]')->length);
        $this->assertSame(['hasil', 'klasemen', 'galeri'], $this->kunciTombol($xpath));
        $this->assertSame(site_url('hasil/klasemen'), $xpath->query('//a[@data-tombol="klasemen"]')->item(0)->getAttribute('href'));
        $this->assertSame('Selesai', trim($xpath->query('//*[@data-keadaan-ringkas]/p[2]')->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//a[@href="' . site_url('pendaftaran') . '"]')->length);
        // Lencana hanya di laci ponsel; kepala tanpa lencana (K310 butir 4).
        $this->assertSame(1, $xpath->query('//*[@data-laci-publik]//*[@data-lencana-tutup][contains(., "Lomba selesai")]')->length);
        $this->assertSame(0, $xpath->query('//header//*[@data-lencana-tutup]')->length);

        // Juara umum per jenjang tepat di bawah pembuka; jadwal, tahap, biaya, dan jendela keputusan disembunyikan.
        $urutan = array_map(static fn (DOMElement $s): string => $s->getAttribute('id'), iterator_to_array($xpath->query('//main/section')));
        $this->assertSame(['pembuka', 'hasil'], array_slice($urutan, 0, 2));
        $this->assertNotContains('tahap-berikutnya', $urutan);
        $this->assertNotContains('jadwal', $urutan);
        $this->assertSame(1, $xpath->query('//section[@data-hasil-arsip]//*[@data-hasil-juara-umum]/article')->length);
        $this->assertStringContainsString('SD KARANGAN SATU', $xpath->query('//*[@data-hasil-juara-umum]')->item(0)->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-hasil-terbaru]')->length);
        $this->assertStringNotContainsString('Biaya', $xpath->query('//section[@id="lomba"]')->item(0)->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-sorot-tutup="lomba"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-jendela-keputusan]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/jendela-keputusan")]')->length);
        // Kartu ajakan pasang aplikasi tidak lagi di halaman depan (K300 butir 3).
        $this->assertSame(0, $xpath->query('//*[@data-ajakan-aplikasi]')->length);
        $this->assertSame(0, $xpath->query('//details[@data-lomba-nomor][@open]')->length);
        $this->assertSame([], (new IsiHalamanDepan())->tahapBerikutnya());

        // Ringkasan (F15-02) ditautkan bila sakelarnya menyala.
        setting('Ringkasan.tampil', true);
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(['hasil', 'klasemen', 'galeri', 'ringkasan'], $this->kunciTombol($xpath));
        $this->assertSame(site_url('ringkasan'), $xpath->query('//a[@data-tombol="ringkasan"]')->item(0)->getAttribute('href'));
        setting('Ringkasan.tampil', false);

        // Ucapan isian admin dipakai.
        setting('Arsip.ucapan', 'Sampai jumpa di **Seri 3**!');
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame('Seri 3', trim($xpath->query('//*[@data-ucapan-arsip]//strong')->item(0)->textContent));

        // Dimatikan: halaman depan kembali persis seperti sebelumnya.
        setting('Arsip.aktif', false);
        setting('Arsip.ucapan', '');
        $this->assertSame($sebelum, self::bakukanHtml($this->get('/')));
    }

    // ---------- Pendaftaran, daftar ulang, cek, dan bukti ----------

    public function testWizardDanDaftarUlangTertutupCekDanBuktiTetapTerbuka(): void
    {
        $this->isiDataCek();
        // Buka manual menyala: tanpa mode arsip wizard terbuka.
        setting('Pendaftaran.buka_manual', true);
        setting('Pendaftaran.buka_manual_sampai', '2026-12-31 23:59:00');
        $lunas = $this->db->table('pendaftaran')->where('id_pendaftaran', 'MAC2A0000226')->get()->getRowArray();

        $this->assertSame(0, $this->xpathDari($this->get('pendaftaran'))->query('//*[@data-pendaftaran-tertutup]')->length);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/daftar-ulang'))->query('//*[@id="kotak-pindai"]')->length);

        setting('Arsip.aktif', true);

        // Wizard: panel arsip, tanpa formulir; kiriman ditolak.
        $xpath = $this->xpathDari($this->get('pendaftaran'));
        $sorot = $xpath->query('//*[@data-sorot-arsip="pendaftaran"]')->item(0);
        $this->assertNotNull($sorot);
        $this->assertStringContainsString('Seri 2 sudah selesai', $sorot->textContent);
        $this->assertSame(1, $xpath->query('.//a[@href="' . site_url('hasil') . '"]', $sorot)->length);
        $this->assertSame(0, $xpath->query('.//a[contains(@href, "#tahap-berikutnya")]', $sorot)->length);
        $this->assertSame(0, $xpath->query('//form[@id="formulir-atlet"]')->length);
        $tolak = $this->kirimJson('pendaftaran/periksa', []);
        $tolak->assertStatus(409);
        $this->assertStringContainsString('Lomba sudah selesai', (string) $tolak->getJSON());

        // Bantuan menyebut lomba selesai dan menautkan hasil.
        $xpath = $this->xpathDari($this->get('bantuan'));
        $this->assertStringContainsString('Seri 2 sudah selesai', $xpath->query('//*[@data-sorot-tutup="bantuan"]')->item(0)->textContent);
        $this->assertSame(1, $xpath->query('//*[@data-sorot-tutup="bantuan"]//a[@data-tautan-arsip]')->length);

        // Cek Pendaftaran dan bukti PDF tetap bisa dibuka.
        $cek = $this->get('cek-pendaftaran?kode=20300001');
        $cek->assertOK();
        $cek->assertSee('MAC2A0000226');
        $bukti = $this->get(substr(BuktiPendaftaran::alamat((new DataPendaftaran())->cariId('MAC2A0000226')), strlen(rtrim(site_url('/'), '/')) + 1));
        $bukti->assertOK();
        $this->assertStringStartsWith('application/pdf', $bukti->response()->getHeaderLine('Content-Type'));

        // Daftar ulang: halaman pindai diganti keterangan, tindakan ditolak, rekap tetap terbuka.
        foreach (['admin/daftar-ulang', 'admin/daftar-ulang?id=MAC2A0000226'] as $alamat) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
            $this->assertSame(1, $xpath->query('//*[@data-daftar-ulang-tertutup]')->length, $alamat);
            $this->assertSame(0, $xpath->query('//*[@id="kotak-pindai"]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//*[@data-daftar-ulang-tertutup]//a[@href="' . site_url('admin/daftar-ulang/rekap') . '"]')->length, $alamat);
        }

        foreach (['bib', 'batal-bib', 'ikut', 'batal-ikut'] as $tindakan) {
            $this->assertGagalDialihkan(
                $this->kirimSebagaiAdmin('admin/daftar-ulang/' . $lunas['id'] . '/' . $tindakan, ['nilai' => 'ikut', 'semua' => '1']),
                'admin/daftar-ulang',
                DaftarUlangController::PESAN_ARSIP,
            );
        }

        $this->assertSame(0, $this->db->table('daftar_ulang')->countAllResults());
        $this->assertSame(0, $this->db->table('atlet')->where('ikut IS NOT NULL', null, false)->countAllResults());
        $this->bukaSebagaiAdmin('admin/daftar-ulang/rekap')->assertOK();

        // Dimatikan: wizard dan daftar ulang terbuka lagi.
        setting('Arsip.aktif', false);
        $this->assertSame(0, $this->xpathDari($this->get('pendaftaran'))->query('//*[@data-pendaftaran-tertutup]')->length);
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin('admin/daftar-ulang/' . $lunas['id'] . '/bib'),
            'admin/daftar-ulang?id=MAC2A0000226#kartu-bib',
        );
        $this->assertSame(1, $this->db->table('daftar_ulang')->countAllResults());
    }

    // ---------- Sobat MilkLife ----------

    public function testSobatMengikutiKontenYangTampil(): void
    {
        $judul = static function (): array {
            IndeksKonten::lupakan();

            return array_column((new IndeksKonten())->potongan(), 'judul');
        };

        $biasa = $judul();
        $this->assertContains('Pendaftaran dibuka dan ditutup', $biasa);
        $this->assertNotEmpty(preg_grep('/^Agenda: /', $biasa));
        $this->assertSame(PengaturanAsisten::SARAN_BAWAAN, PengaturanAsisten::semua()['saran']);

        setting('Arsip.aktif', true);
        $arsip = $judul();
        $this->assertContains('Ucapan terima kasih panitia', $arsip);
        $this->assertContains('Lomba sudah selesai, pendaftaran ditutup', $arsip);
        $this->assertNotContains('Pendaftaran dibuka dan ditutup', $arsip);
        $this->assertEmpty(preg_grep('/^Agenda: /', $arsip));
        $this->assertSame(PengaturanAsisten::SARAN_ARSIP, PengaturanAsisten::semua()['saran']);
        $this->assertSame(PengaturanAsisten::SAPAAN_ARSIP, PengaturanAsisten::semua()['sapaan']);

        // Saran isian admin tetap dipakai.
        setting('Asisten.saran', "Satu?\nDua?\nTiga?");
        $this->assertSame(['Satu?', 'Dua?', 'Tiga?'], PengaturanAsisten::semua()['saran']);

        setting('Arsip.aktif', false);
        $this->assertSame($biasa, $judul());
    }

    // ---------- Bantuan ----------

    /**
     * @return list<string>
     */
    private function kunciTombol(DOMXPath $xpath): array
    {
        return array_map(
            static fn (DOMElement $a): string => $a->getAttribute('data-tombol'),
            iterator_to_array($xpath->query('//*[@data-tombol-utama]//a[@data-tombol]')),
        );
    }

    /**
     * HTML halaman tanpa bagian yang berubah tiap permintaan (nonce CSP, token
     * CSRF, dan nomor urut komentar DEBUG-VIEW di lingkungan uji).
     */
    private static function bakukanHtml(TestResponse $hasil): string
    {
        $html = (string) preg_replace('/<!-- DEBUG-VIEW (START|ENDED) \d+ /', '<!-- DEBUG-VIEW $1 ', (string) $hasil->response()->getBody());
        $html = (string) preg_replace('/\bnonce="[^"]*"/', 'nonce=""', $html);

        return (string) preg_replace('/(name="' . preg_quote(csrf_token(), '/') . '"\s+value=")[^"]*"/', '$1"', $html);
    }

    /**
     * Satu pendaftaran Lunas KU 10 dengan dua atlet, juara I dan II nomor
     * individu pertama yang hasilnya terbit.
     */
    private function buatJuara(): void
    {
        $waktu = '2026-11-10 10:00:00';
        $ku    = (int) $this->db->table('kelompok_umur')->select('id')->where('nama', 'KU 10')->get()->getRow()->id;
        $this->db->table('pendaftaran')->insert([
            'id_pendaftaran' => 'MAC2A0099926', 'jenjang' => 'A', 'npsn' => '99990001', 'nama_sekolah' => 'SD KARANGAN SATU', 'kabupaten' => 'Kudus',
            'subtotal_individu' => 0, 'subtotal_beregu' => 0, 'total' => 0, 'status' => 'lunas',
            'waktu_lunas' => $waktu, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);
        $pendaftaran = (int) $this->db->insertID();
        $atlet       = [];

        foreach (['Atlet Karangan Satu', 'Atlet Karangan Dua'] as $i => $nama) {
            $this->db->table('atlet')->insert([
                'pendaftaran_id' => $pendaftaran, 'nama' => $nama, 'nisn' => '980000000' . $i, 'tanggal_lahir' => '2016-01-01',
                'jenis_kelamin' => 'L', 'kelompok_umur_id' => $ku, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
            ]);
            $atlet[] = (int) $this->db->insertID();
        }

        $nomor = (int) $this->db->table('nomor_lomba')->select('id')->where('kelompok_umur_id', $ku)->where('jenis', 'individu')->orderBy('id')->limit(1)->get()->getRow()->id;
        $this->db->table('babak')->insert(['nomor_lomba_id' => $nomor, 'nama' => 'Final', 'final' => 1, 'urutan' => 1]);
        $babak = (int) $this->db->insertID();

        foreach ($atlet as $i => $a) {
            $this->db->table('hasil')->insert(['babak_id' => $babak, 'atlet_id' => $a, 'prestasi' => 1000 + $i, 'peringkat' => $i + 1]);
        }

        $this->db->table('nomor_lomba')->where('id', $nomor)->update(['hasil_terbit_pada' => '2026-12-10 09:00:00']);
    }

    private function kirimJson(string $alamat, array $kiriman): TestResponse
    {
        $token = bin2hex(random_bytes(32));
        Services::resetSingle('security');

        return $this->withSession([config('Security')->tokenName => $token])
            ->withHeaders(['X-CSRF-TOKEN' => $token, 'Content-Type' => 'application/json'])
            ->withBodyFormat('json')->post($alamat, $kiriman);
    }
}
