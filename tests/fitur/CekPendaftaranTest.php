<?php

use App\Controllers\CekPendaftaranController;
use CodeIgniter\Config\Services;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\CekDataPendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\PulihkanServer;
use Tests\Support\TiruanSiteverify;
use Tests\Support\TurnstileUji;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Halaman cek pendaftaran (F5-02, rancangan 8).
 *
 * @internal
 */
final class CekPendaftaranTest extends UjiBasisData
{
    use CekDataPendaftaran;
    use KirimFormulir;
    use PulihkanServer;
    use TurnstileUji;
    use StreamFilterTrait;
    use UnggahanSementara;

    protected function setUp(): void
    {
        parent::setUp();
        // Beberapa uji mengganti REMOTE_ADDR; dipulihkan di tearDown supaya tidak bocor ke uji lain.
        $this->simpanServer();

        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');
        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->matikanTurnstile();
        Time::setTestNow();
        $this->pulihkanServer();

        parent::tearDown();
    }

    public function testBelumLengkapTanpaFormulir(): void
    {
        $this->isiDataCek();

        $hasil = $this->get('cek-pendaftaran?kode=20300001');
        $hasil->assertOK();
        $hasil->assertSee('Cek pendaftaran belum bisa dipakai');
        $hasil->assertDontSee('SD NEGERI CONTOH 1');
        $this->assertSame(0, $this->xpathDari($hasil)->query('//form[@role="search"]')->length);

        // Tombol di halaman depan nonaktif (menu tidak memuat Cek Pendaftaran, K81).
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame('true', $xpath->query('//*[@data-tombol="cek"]')->item(0)->getAttribute('aria-disabled'));
    }

    public function testFormulirKosongDanTombolAktif(): void
    {
        $this->lengkapiPengaturanCek();

        $hasil = $this->get('cek-pendaftaran');
        $hasil->assertOK();
        $hasil->assertSee('NPSN atau ID pendaftaran');
        $this->assertSame(0, $this->xpathDari($hasil)->query('//*[@id="kode-galat"]')->length);
        // Contoh ID di keterangan bukan ID sungguhan, jadi tidak dibuat tombol salin (F10-08).
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@id="kode-keterangan"][@data-tanpa-salin]')->length);

        $tombol = $this->xpathDari($this->get('/'))->query('//*[@data-tombol="cek"]')->item(0);
        $this->assertSame(site_url('cek-pendaftaran'), $tombol->getAttribute('href'));
    }

    public function testNpsnMenampilkanSemuaPendaftaranBerurutan(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();

        $hasil = $this->get('cek-pendaftaran?kode=+2030 0001+');
        $hasil->assertOK();
        // Data siswa tidak boleh disimpan tembolok.
        $this->assertStringContainsString('no-store', $hasil->response()->getHeaderLine('Cache-Control'));
        $xpath = $this->xpathDari($hasil);

        $this->assertSame('SD NEGERI CONTOH 1', trim($xpath->query('//h2[@id="cek-sekolah"]')->item(0)->textContent));
        $kartu = $xpath->query('//article[contains(@class, "cek-kartu")]');
        $this->assertSame(2, $kartu->length);
        $this->assertStringContainsString('MAC2A0000126', $kartu->item(0)->textContent);
        $this->assertStringContainsString('MAC2A0000226', $kartu->item(1)->textContent);

        // Data, nilai tersimpan, status.
        $hasil->assertSee('9900000002');
        $hasil->assertSee('Lompat Jauh');
        $hasil->assertSee('Rp 650.000');
        $hasil->assertSee('Menunggu Konfirmasi Pembayaran');
        $hasil->assertSee('Lunas');
        $hasil->assertSee('Tanpa biaya, regu sudah terdaftar');
        $hasil->assertSee('Ibu Karangan');
        $this->assertStringContainsString('Rp 650.000', $xpath->query('//*[contains(@class, "cek-total-semua")]')->item(0)->textContent);
        $this->assertSame(site_url('bukti/' . (string) db_connect()->table('pendaftaran')->where('id_pendaftaran', 'MAC2A0000226')->get()->getRow()->kode_bukti . '/MAC2A0000226'), $xpath->query('//a[contains(., "Cetak bukti")]')->item(1)->getAttribute('href'));

        // Tanggal lahir tidak tampil (K52). Nomor dada tampil setelah Lunas,
        // anggota tim satu nama per baris (K88).
        $hasil->assertDontSee('1 Mei 2016');
        $tim = $xpath->query('.//table[contains(@class, "cek-tim-anggota")]//tbody/tr', $kartu->item(1));
        $this->assertSame(1, $tim->length);
        $this->assertStringContainsString('FAJAR REKAAN', $tim->item(0)->textContent);
        $this->assertStringContainsString('1001', $tim->item(0)->textContent);
        $this->assertSame(4, $xpath->query('.//table[contains(@class, "cek-tim-anggota")]//tbody/tr', $kartu->item(0))->length, 'Empat anggota estafet, satu per baris.');
        $this->assertStringNotContainsString('1001', $kartu->item(0)->textContent, 'Pendaftaran Menunggu tanpa nomor atlet (BIB).');

        // Foto penanggung jawab tidak pernah tampil, dan Cek Pendaftaran tidak
        // memakai avatar atlet (K229, mengubah F12-09).
        $hasil->assertDontSee('foto-penanggung-jawab');
        $this->assertSame(0, $xpath->query('//main//img')->length);
        $barisAtlet = $xpath->query('.//table[contains(@class, "cek-tabel")]/tbody/tr', $kartu->item(0));
        $this->assertGreaterThan(0, $barisAtlet->length);
        $this->assertSame(0, $xpath->query('//main//*[@data-avatar]')->length);
    }

    public function testIdMenampilkanSatuPendaftaranDanDiEscape(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();

        $hasil = $this->get('cek-pendaftaran?kode=mac2b0000326');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(1, $xpath->query('//article[contains(@class, "cek-kartu")]')->length);
        $this->assertSame(0, $xpath->query('//*[contains(@class, "cek-total-semua")]')->length);
        $hasil->assertSee('Tanpa NPSN');
        $hasil->assertSee('SMP &lt;b&gt;Contoh&lt;/b&gt; &amp; Mandiri', null, false);
        $hasil->assertSee('GILANG &lt;SCRIPT&gt;', null, false);
        $hasil->assertDontSee('<SCRIPT>', null, false);
        $this->assertSame('MAC2B0000326', $xpath->query('//input[@name="kode"]')->item(0)->getAttribute('value'));
    }

    public function testPesanUntukMasukanKosongKeliruDanTidakDitemukan(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();

        $this->get('cek-pendaftaran?kode=')->assertSee('NPSN atau ID pendaftaran belum diisi');
        $this->get('cek-pendaftaran?kode=12345')->assertSee('Tulis 8 angka NPSN sekolah (contoh 20300001)');
        $this->get('cek-pendaftaran?kode=20399999')->assertSee('Belum ada pendaftaran dengan NPSN 20399999');
        $this->get('cek-pendaftaran?kode=MAC2A9999926')->assertSee('Pendaftaran dengan ID MAC2A9999926 tidak ditemukan');
    }

    public function testPembatasanLaju(): void
    {
        $this->lengkapiPengaturanCek();
        service('throttler')->setTestTime(time());

        for ($ke = 1; $ke <= CekPendaftaranController::BATAS_PENCARIAN; $ke++) {
            $this->get('cek-pendaftaran?kode=20399999')->assertStatus(200);
        }

        // Membuka formulir saja tidak dihitung.
        $this->get('cek-pendaftaran')->assertStatus(200);

        $hasil = $this->get('cek-pendaftaran?kode=20300001');
        $hasil->assertStatus(429);
        $hasil->assertSee('Terlalu banyak pencarian dalam waktu singkat. Tunggu 6 detik, lalu cari lagi');
        $hasil->assertHeader('Retry-After', '6');
    }

    public function testTurnstileWajibSebelumMencari(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();
        $tiruan = $this->nyalakanTurnstile(TiruanSiteverify::RAHASIA_LOLOS, 'cek_pendaftaran');

        $halaman = $this->get('cek-pendaftaran');
        $halaman->assertOK();
        $halaman->assertSee('class="cf-turnstile mt-3" data-sitekey="' . TiruanSiteverify::SITUS_LOLOS . '" data-action="cek_pendaftaran"');
        $halaman->assertSee('<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>');

        // Tanpa token: 403 dan tanpa data.
        $tanpa = $this->get('cek-pendaftaran?kode=20300001');
        $tanpa->assertStatus(403);
        $tanpa->assertSee('Pemeriksaan keamanan belum selesai');
        $tanpa->assertDontSee('SD NEGERI CONTOH 1');
        $this->assertSame([], $tiruan->kiriman);

        // Dengan token: hasil tampil, widget tidak tampil lagi.
        $dengan = $this->get('cek-pendaftaran?kode=20300001&cf-turnstile-response=' . rawurlencode(TiruanSiteverify::TOKEN));
        $dengan->assertOK();
        $dengan->assertSee('SD NEGERI CONTOH 1');
        $dengan->assertDontSee('cf-turnstile');
        $this->assertCount(1, $tiruan->kiriman);
        $izin = $_SESSION[CekPendaftaranController::KUNCI_LOLOS];
        $this->assertGreaterThan(time() + CekPendaftaranController::LAMA_LOLOS - 5, $izin['sampai']);
        $this->assertSame(1, $izin['pencarian']);

        // Sudah lolos: alamat ?kode= (misalnya setelah unggah bukti bayar) terbuka tanpa token baru.
        $lagi = $this->withSession([CekPendaftaranController::KUNCI_LOLOS => $izin])->get('cek-pendaftaran?kode=20300001');
        $lagi->assertOK();
        $lagi->assertSee('SD NEGERI CONTOH 1');
        $this->assertCount(1, $tiruan->kiriman);
        $this->assertSame(2, $_SESSION[CekPendaftaranController::KUNCI_LOLOS]['pencarian']);

        // Masa lolos habis: diperiksa lagi.
        $this->withSession([CekPendaftaranController::KUNCI_LOLOS => ['sampai' => time() - 1] + $izin])->get('cek-pendaftaran?kode=20300001')->assertStatus(403);

        // Izin bentuk lama (hanya waktu, sebelum K236) tidak berlaku lagi.
        $this->withSession([CekPendaftaranController::KUNCI_LOLOS => time() + 600])->get('cek-pendaftaran?kode=20300001')->assertStatus(403);
    }

    /**
     * Izin Turnstile terikat alamat IP saat lolos (K236): alamat lain diperiksa lagi.
     */
    public function testIzinTurnstileDenganAlamatIpLainDitolak(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();
        $tiruan = $this->nyalakanTurnstile(TiruanSiteverify::RAHASIA_LOLOS, 'cek_pendaftaran');

        service('superglobals')->setServer('REMOTE_ADDR', '198.51.100.7');
        $this->get('cek-pendaftaran?kode=20300001&cf-turnstile-response=' . rawurlencode(TiruanSiteverify::TOKEN))->assertOK();
        $izin = $_SESSION[CekPendaftaranController::KUNCI_LOLOS];
        $this->assertSame('198.51.100.7', $izin['ip']);

        // Alamat sama: tetap lolos.
        $this->withSession([CekPendaftaranController::KUNCI_LOLOS => $izin])->get('cek-pendaftaran?kode=20300001')->assertOK();

        // Izin dibawa ke alamat lain (misalnya kuki sesi dicuri): diperiksa lagi.
        service('superglobals')->setServer('REMOTE_ADDR', '203.0.113.9');
        $lain = $this->withSession([CekPendaftaranController::KUNCI_LOLOS => $izin])->get('cek-pendaftaran?kode=20300001');
        $lain->assertStatus(403);
        $lain->assertSee('Pemeriksaan keamanan belum selesai');
        $lain->assertSee('data-action="cek_pendaftaran"');
        $lain->assertDontSee('SD NEGERI CONTOH 1');
        $this->assertCount(1, $tiruan->kiriman);
    }

    /**
     * Satu izin Turnstile paling banyak `BATAS_PENCARIAN_IZIN` pencarian (K236).
     */
    public function testIzinTurnstileBerlakuPalingBanyak30Pencarian(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();
        $this->nyalakanTurnstile(TiruanSiteverify::RAHASIA_LOLOS, 'cek_pendaftaran');
        $this->assertSame(30, CekPendaftaranController::BATAS_PENCARIAN_IZIN);

        service('superglobals')->setServer('REMOTE_ADDR', '198.51.100.7');
        $izin = ['sampai' => time() + 600, 'ip' => '198.51.100.7', 'pencarian' => CekPendaftaranController::BATAS_PENCARIAN_IZIN - 1];

        // Pencarian ke-30 masih lolos; formulir di hasilnya sudah memuat pemeriksaan lagi.
        $terakhir = $this->withSession([CekPendaftaranController::KUNCI_LOLOS => $izin])->get('cek-pendaftaran?kode=20300001');
        $terakhir->assertOK();
        $terakhir->assertSee('SD NEGERI CONTOH 1');
        $terakhir->assertSee('data-action="cek_pendaftaran"');
        $izin = $_SESSION[CekPendaftaranController::KUNCI_LOLOS];
        $this->assertSame(CekPendaftaranController::BATAS_PENCARIAN_IZIN, $izin['pencarian']);

        // Pencarian ke-31 tanpa token baru ditolak.
        $lewat = $this->withSession([CekPendaftaranController::KUNCI_LOLOS => $izin])->get('cek-pendaftaran?kode=20300001');
        $lewat->assertStatus(403);
        $lewat->assertDontSee('SD NEGERI CONTOH 1');

        // Dengan token baru: izin baru mulai dari satu pencarian.
        $baru = $this->withSession([CekPendaftaranController::KUNCI_LOLOS => $izin])->get('cek-pendaftaran?kode=20300001&cf-turnstile-response=' . rawurlencode(TiruanSiteverify::TOKEN));
        $baru->assertOK();
        $this->assertSame(1, $_SESSION[CekPendaftaranController::KUNCI_LOLOS]['pencarian']);

        // Membuka formulir tanpa mencari tidak dihitung.
        $this->withSession([CekPendaftaranController::KUNCI_LOLOS => $_SESSION[CekPendaftaranController::KUNCI_LOLOS]])->get('cek-pendaftaran')->assertOK();
        $this->assertSame(1, $_SESSION[CekPendaftaranController::KUNCI_LOLOS]['pencarian']);
    }

    /**
     * Turnstile mati (kunci kosong): tanpa izin di sesi, hanya batas per alamat IP.
     */
    public function testTurnstileMatiTanpaIzinSesi(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();

        $this->get('cek-pendaftaran?kode=20300001')->assertSee('SD NEGERI CONTOH 1');
        $this->assertArrayNotHasKey(CekPendaftaranController::KUNCI_LOLOS, $_SESSION ?? []);
    }

    /**
     * Kolom pencarian (K237 butir 7): huruf besar otomatis, tanpa periksa
     * ejaan, dan bertanda salah serta tertaut ke pesan galat saat galat.
     */
    public function testKolomPencarianAksesibel(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();

        $kolom = $this->xpathDari($this->get('cek-pendaftaran'))->query('//input[@id="kode"]')->item(0);
        $this->assertSame('characters', $kolom->getAttribute('autocapitalize'));
        $this->assertSame('false', $kolom->getAttribute('spellcheck'));
        $this->assertFalse($kolom->hasAttribute('aria-invalid'));
        $this->assertSame('kode-keterangan', $kolom->getAttribute('aria-describedby'));

        $xpath = $this->xpathDari($this->get('cek-pendaftaran?kode=12345'));
        $kolom = $xpath->query('//input[@id="kode"]')->item(0);
        $this->assertSame('true', $kolom->getAttribute('aria-invalid'));
        $this->assertSame('kode-keterangan kode-galat', $kolom->getAttribute('aria-describedby'));
        $this->assertSame(1, $xpath->query('//*[@id="kode-galat"][@role="alert"]')->length);

        // Hasil yang ditemukan tidak bertanda salah.
        $this->assertFalse($this->xpathDari($this->get('cek-pendaftaran?kode=20300001'))->query('//input[@id="kode"]')->item(0)->hasAttribute('aria-invalid'));
    }

    /**
     * Bentuk izin di sesi (K236): hanya izin lengkap, belum lewat, alamat IP
     * sama, dan belum habis yang berlaku.
     */
    public function testIzinBerlaku(): void
    {
        $izin = ['sampai' => time() + 60, 'ip' => '198.51.100.7', 'pencarian' => 3];

        $this->assertSame($izin, CekPendaftaranController::izinBerlaku($izin, '198.51.100.7'));
        $this->assertNull(CekPendaftaranController::izinBerlaku($izin, '198.51.100.8'));
        $this->assertNull(CekPendaftaranController::izinBerlaku(['sampai' => time()] + $izin, '198.51.100.7'));
        $this->assertNull(CekPendaftaranController::izinBerlaku(['pencarian' => CekPendaftaranController::BATAS_PENCARIAN_IZIN] + $izin, '198.51.100.7'));
        $this->assertNull(CekPendaftaranController::izinBerlaku(time() + 60, '198.51.100.7'));
        $this->assertNull(CekPendaftaranController::izinBerlaku(['sampai' => time() + 60], '198.51.100.7'));
        $this->assertNull(CekPendaftaranController::izinBerlaku(null, '198.51.100.7'));
    }

    public function testTurnstileGagalDiCekPendaftaran(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();
        $this->nyalakanTurnstile(TiruanSiteverify::RAHASIA_GAGAL, 'cek_pendaftaran');

        $hasil = $this->get('cek-pendaftaran?kode=20300001&cf-turnstile-response=' . rawurlencode(TiruanSiteverify::TOKEN));

        $hasil->assertStatus(403);
        $hasil->assertSee('Pemeriksaan keamanan gagal');
        $hasil->assertDontSee('SD NEGERI CONTOH 1');
        $this->assertArrayNotHasKey(CekPendaftaranController::KUNCI_LOLOS, $_SESSION ?? []);
    }
}
