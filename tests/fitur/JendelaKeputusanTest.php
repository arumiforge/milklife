<?php

use App\Libraries\InfoPeserta;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Pengumuman\JendelaKeputusan;
use App\Libraries\Pengumuman\JendelaPengumuman;
use CodeIgniter\Config\Services;
use CodeIgniter\I18n\Time;
use Tests\Support\CekDataPendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Jendela "Keputusan resmi panitia" diatur admin dan daftar jendela pengunjung
 * (F13-14, K235): bawaan dari `InfoPeserta` tanpa data apa pun, ubah judul,
 * isi, dan tombol, sakelar Aktif/Nonaktif kedua jendela, Riwayat, dan isi
 * yang sama di jendela, Cek Pendaftaran, dan Bantuan. Isi karangan.
 *
 * @internal
 */
final class JendelaKeputusanTest extends UjiBasisData
{
    use CekDataPendaftaran;
    use KirimFormulir;

    private const ALAMAT = 'admin/pengaturan/pengumuman/keputusan';

    private const DAFTAR = 'admin/pengaturan/pengumuman?tab=jendela';

    /**
     * @var array<string, string>
     */
    private const ISIAN = [
        'judul'    => 'Pengumuman panitia karangan',
        'isi_teks' => "Biaya karangan tidak dikembalikan.\r\n\r\n  Atlet karangan boleh diganti.  \nHubungi panitia karangan.",
        'tombol'   => 'Baik, paham',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Time::setTestNow('2026-12-02 10:00:00', 'Asia/Jakarta');
        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    // ---------- Bawaan ----------

    public function testBawaanSamaDenganTeksLamaTanpaDataApaPun(): void
    {
        $this->assertSame(0, $this->db->table('settings')->where('class', 'Config\KeputusanPanitia')->countAllResults());
        $this->assertTrue(JendelaKeputusan::aktif());

        $isi = JendelaKeputusan::isi();
        $this->assertSame(InfoPeserta::KEPUTUSAN_JUDUL, $isi['judul']);
        $this->assertSame(InfoPeserta::KEPUTUSAN, $isi['paragraf']);
        $this->assertSame(implode(' ', InfoPeserta::KEPUTUSAN), $isi['ringkas']);
        $this->assertSame('Saya mengerti', $isi['tombol']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $isi['versi']);
        $this->assertFalse(JendelaKeputusan::pengaturan()['disunting']);

        // Nilai kosong yang tersimpan kembali ke bawaan.
        setting('KeputusanPanitia.judul', '   ');
        $this->assertSame(InfoPeserta::KEPUTUSAN_JUDUL, JendelaKeputusan::isi()['judul']);
    }

    public function testHalamanDepanMemakaiBawaan(): void
    {
        $this->lengkapiPengaturanCek();

        $xpath   = $this->xpathDari($this->get('/'));
        $jendela = $xpath->query('//*[@data-jendela-keputusan="jam"]')->item(0);
        $this->assertNotNull($jendela);
        $this->assertSame(JendelaKeputusan::isi()['versi'], $jendela->getAttribute('data-jendela-keputusan-versi'));
        $this->assertSame(InfoPeserta::KEPUTUSAN_JUDUL, trim($xpath->query('//h2[@id="jendela-keputusan-judul"]')->item(0)?->textContent ?? ''));
        $paragraf = $xpath->query('//*[@id="jendela-keputusan-isi"]/p');
        $this->assertSame(count(InfoPeserta::KEPUTUSAN), $paragraf->length);
        $this->assertSame(InfoPeserta::KEPUTUSAN[0], trim($paragraf->item(0)->textContent));
        $this->assertStringContainsString('font-semibold', $paragraf->item(0)->getAttribute('class'));
        $this->assertSame('Saya mengerti', trim($xpath->query('//*[@data-jendela-keputusan-utama]')->item(0)?->textContent ?? ''));
    }

    // ---------- Ubah isi ----------

    public function testHalamanUbah(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/tampil', 'post');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/bawaan', 'post');
        $this->assertBelumMasukDialihkan('admin/pengaturan/pengumuman/tampil', 'post');

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(InfoPeserta::KEPUTUSAN_JUDUL, $xpath->query('//input[@name="judul"]')->item(0)?->getAttribute('value'));
        $this->assertSame(implode("\n", InfoPeserta::KEPUTUSAN), $xpath->query('//textarea[@name="isi_teks"]')->item(0)?->textContent);
        $this->assertSame('Saya mengerti', $xpath->query('//input[@name="tombol"]')->item(0)?->getAttribute('value'));
        // Belum disunting: tanpa tombol kembali ke bawaan.
        $this->assertSame(0, $xpath->query('//*[@data-keputusan-bawaan]')->length);
    }

    public function testSimpanTampilDiSemuaTempatDanVersiBerubah(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();
        $versiLama = JendelaKeputusan::isi()['versi'];

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT, self::ISIAN),
            self::DAFTAR,
            'Keputusan resmi panitia tersimpan. Teks di Cek Pendaftaran dan Bantuan ikut berubah. Pengunjung halaman depan melihat jendelanya lagi.',
        );

        $isi = JendelaKeputusan::isi();
        $this->assertSame('Pengumuman panitia karangan', $isi['judul']);
        $this->assertSame(['Biaya karangan tidak dikembalikan.', 'Atlet karangan boleh diganti.', 'Hubungi panitia karangan.'], $isi['paragraf']);
        $this->assertSame('Baik, paham', $isi['tombol']);
        $this->assertNotSame($versiLama, $isi['versi']);
        $this->assertTrue(JendelaKeputusan::pengaturan()['disunting']);

        // Halaman depan.
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame('Pengumuman panitia karangan', trim($xpath->query('//h2[@id="jendela-keputusan-judul"]')->item(0)?->textContent ?? ''));
        $this->assertSame(3, $xpath->query('//*[@id="jendela-keputusan-isi"]/p')->length);
        $this->assertSame('Baik, paham', trim($xpath->query('//*[@data-jendela-keputusan-utama]')->item(0)?->textContent ?? ''));
        $this->assertSame($isi['versi'], $xpath->query('//*[@data-jendela-keputusan]')->item(0)?->getAttribute('data-jendela-keputusan-versi'));
        $this->assertStringNotContainsString('tidak bisa dikembalikan (refund)', (string) $xpath->query('//*[@data-jendela-keputusan]')->item(0)?->textContent);

        // Cek Pendaftaran: teks tetap dan jendela.
        $xpath = $this->xpathDari($this->get('cek-pendaftaran?kode=20300001'));
        $tetap = $xpath->query('//*[@data-keputusan-tetap]')->item(0);
        $this->assertNotNull($tetap);
        $this->assertStringContainsString('Pengumuman panitia karangan', $tetap->textContent);
        $this->assertStringContainsString('Biaya karangan tidak dikembalikan. Atlet karangan boleh diganti.', $tetap->textContent);
        $this->assertSame('Pengumuman panitia karangan', trim($xpath->query('//h2[@id="jendela-keputusan-judul"]')->item(0)?->textContent ?? ''));

        // Bantuan.
        $tetap = $this->xpathDari($this->get('bantuan'))->query('//*[@data-keputusan-tetap]')->item(0);
        $this->assertNotNull($tetap);
        $this->assertStringContainsString('Pengumuman panitia karangan', $tetap->textContent);
        $this->assertStringContainsString('Hubungi panitia karangan.', $tetap->textContent);

        // Riwayat.
        $riwayat = (new RiwayatAdmin())->untukJendela();
        $this->assertSame(RiwayatAdmin::JENDELA_UBAH, $riwayat[0]['tindakan'] ?? null);
        $this->assertStringContainsString('diubah: judul, isi, tulisan tombol', $riwayat[0]['ringkasan']);

        // Hanya tulisan tombol yang berubah: versi tetap.
        $this->kirimSebagaiAdmin(self::ALAMAT, ['tombol' => 'Tutup'] + self::ISIAN);
        $this->assertSame($isi['versi'], JendelaKeputusan::isi()['versi']);
    }

    public function testIsiDiEscape(): void
    {
        $this->lengkapiPengaturanCek();
        $this->kirimSebagaiAdmin(self::ALAMAT, ['judul' => 'Judul <b>karangan</b>', 'isi_teks' => '<script>alert(1)</script> isi karangan'] + self::ISIAN);

        $body = (string) $this->get('/')->getBody();
        $this->assertStringContainsString('Judul &lt;b&gt;karangan&lt;/b&gt;', $body);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
    }

    public function testIsianSalahDitolak(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['judul' => '', 'isi_teks' => " \n ", 'tombol' => '']);
        $this->assertIsianSalahDitampilkanUlang($hasil, ['judul', 'isi_teks', 'tombol']);

        $panjang = JendelaKeputusan::PANJANG;
        $hasil   = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'judul'    => str_repeat('a', $panjang['judul'] + 1),
            'isi_teks' => str_repeat('b', $panjang['isi'] + 1),
            'tombol'   => str_repeat('c', $panjang['tombol'] + 1),
        ]);
        $this->assertIsianSalahDitampilkanUlang($hasil, ['judul', 'isi_teks', 'tombol']);

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['isi_teks' => implode("\n", array_fill(0, JendelaKeputusan::PARAGRAF_MAKS + 1, 'baris'))] + self::ISIAN);
        $this->assertIsianSalahDitampilkanUlang($hasil, ['isi_teks']);

        // Tidak ada yang tersimpan.
        $this->assertSame(InfoPeserta::KEPUTUSAN_JUDUL, JendelaKeputusan::isi()['judul']);
        $this->assertSame([], (new RiwayatAdmin())->untukJendela());
    }

    public function testKembaliKeBawaan(): void
    {
        $this->kirimSebagaiAdmin(self::ALAMAT, self::ISIAN);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//form[@data-konfirmasi]//*[@data-keputusan-bawaan]')->length);

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/bawaan'), self::DAFTAR, 'Keputusan resmi panitia kembali ke teks bawaan.');
        $this->assertSame(InfoPeserta::KEPUTUSAN, JendelaKeputusan::isi()['paragraf']);
        $this->assertFalse(JendelaKeputusan::pengaturan()['disunting']);
        $this->assertStringContainsString('teks bawaan', (new RiwayatAdmin())->untukJendela()[0]['ringkasan'] ?? '');
    }

    public function testTokenCsrfWajib(): void
    {
        $this->assertTokenCsrfWajib(self::ALAMAT, self::ISIAN);
        $this->assertTokenCsrfWajib(self::ALAMAT . '/tampil', ['tampil' => '0']);
    }

    // ---------- Daftar jendela dan sakelar ----------

    public function testDaftarJendelaDiHalamanPengumuman(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/pengumuman'));

        $keputusan = '//section[@id="jendela-pengunjung"]//li[@data-jendela-pengunjung="keputusan"]';
        $this->assertSame(1, $xpath->query($keputusan . '//*[@data-status-jendela="aktif"]')->length);
        $this->assertSame(1, $xpath->query($keputusan . '//a[@data-ubah-jendela][@href="' . site_url(self::ALAMAT) . '"]')->length);
        $this->assertSame(1, $xpath->query($keputusan . '//form[@data-konfirmasi][@action="' . site_url(self::ALAMAT . '/tampil') . '"]//input[@name="tampil"][@value="0"]')->length);

        // Pengumuman tanpa judul: nonaktif dan belum bisa diaktifkan.
        $pengumuman = '//section[@id="jendela-pengunjung"]//li[@data-jendela-pengunjung="pengumuman"]';
        $this->assertSame(1, $xpath->query($pengumuman . '//*[@data-status-jendela="nonaktif"]')->length);
        $this->assertSame(0, $xpath->query($pengumuman . '//form')->length);
        $this->assertSame(1, $xpath->query($pengumuman . '//a[@href="' . site_url('admin/pengaturan/pengumuman') . '?tab=pengumuman"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="formulir-pengumuman"]')->length, 'Formulir ada di pil Jendela pengumuman.');
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/pengumuman?tab=pengumuman'))->query('//*[@id="formulir-pengumuman"]')->length);
    }

    public function testNonaktifkanKeputusanMenyembunyikanJendelaSajaLaluAktifkanLagi(): void
    {
        $this->lengkapiPengaturanCek();
        $this->isiDataCek();

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/tampil', ['tampil' => '0']),
            self::DAFTAR,
            'Jendela keputusan panitia dinonaktifkan. Teks tetapnya masih tampil di Cek Pendaftaran dan Bantuan.',
        );
        $this->assertFalse(JendelaKeputusan::aktif());

        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(0, $xpath->query('//*[@data-jendela-keputusan]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/jendela-keputusan")]')->length);

        $xpath = $this->xpathDari($this->get('cek-pendaftaran?kode=20300001'));
        $this->assertSame(0, $xpath->query('//*[@data-jendela-keputusan]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/jendela-keputusan")]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-keputusan-tetap]')->length, 'Teks tetap Cek Pendaftaran tetap ada.');
        $this->assertSame(1, $this->xpathDari($this->get('bantuan'))->query('//*[@data-keputusan-tetap]')->length);

        $daftar = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/pengumuman'));
        $this->assertSame(1, $daftar->query('//li[@data-jendela-pengunjung="keputusan"]//*[@data-status-jendela="nonaktif"]')->length);
        $this->assertSame(1, $daftar->query('//*[@data-riwayat-jendela]')->length);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//*[@data-keputusan-nonaktif]')->length);

        // Kirim ulang keadaan yang sama: tanpa catatan Riwayat baru.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/tampil', ['tampil' => '0']);
        $this->assertCount(1, (new RiwayatAdmin())->untukJendela());

        $this->kirimSebagaiAdmin(self::ALAMAT . '/tampil', ['tampil' => '1']);
        $this->assertTrue(JendelaKeputusan::aktif());
        $this->assertSame(1, $this->xpathDari($this->get('/'))->query('//*[@data-jendela-keputusan="jam"]')->length);

        $riwayat = (new RiwayatAdmin())->untukJendela();
        $this->assertSame([RiwayatAdmin::JENDELA_TAMPIL, RiwayatAdmin::JENDELA_TAMPIL], array_column($riwayat, 'tindakan'));
        $this->assertSame('Jendela "Keputusan resmi panitia" diaktifkan.', $riwayat[0]['ringkasan']);
    }

    public function testSakelarPengumuman(): void
    {
        // Tanpa judul tidak bisa diaktifkan.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/pengaturan/pengumuman/tampil', ['tampil' => '1']), 'admin/pengaturan/pengumuman?tab=pengumuman#judul');
        $this->assertFalse((bool) setting('Pengumuman.tampil'));

        setting('Pengumuman.judul', 'Pengumuman karangan');
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin('admin/pengaturan/pengumuman/tampil', ['tampil' => '1']),
            self::DAFTAR,
        );
        $this->assertTrue((bool) setting('Pengumuman.tampil'));
        $this->assertNotNull(JendelaPengumuman::data());

        $this->kirimSebagaiAdmin('admin/pengaturan/pengumuman/tampil', ['tampil' => '0']);
        $this->assertNull(JendelaPengumuman::data());

        $riwayat = (new RiwayatAdmin())->untukJendela();
        $this->assertSame('Jendela pengumuman "Pengumuman karangan" dinonaktifkan.', $riwayat[0]['ringkasan'] ?? null);
        $this->assertSame('Jendela pengumuman "Pengumuman karangan" diaktifkan.', $riwayat[1]['ringkasan'] ?? null);
    }

    public function testSimpanFormulirPengumumanDicatat(): void
    {
        $this->kirimSebagaiAdmin('admin/pengaturan/pengumuman', ['tampil' => '1', 'halaman' => 'semua', 'judul' => 'Jadwal karangan', 'isi_teks' => '', 'media' => 'tanpa']);

        $riwayat = (new RiwayatAdmin())->untukJendela();
        $this->assertSame(RiwayatAdmin::JENDELA_UBAH, $riwayat[0]['tindakan'] ?? null);
        $this->assertSame('Jendela pengumuman "Jadwal karangan" disimpan, aktif (diaktifkan).', $riwayat[0]['ringkasan']);
    }

    // ---------- Skrip ----------

    public function testSkripMenyimpanVersi(): void
    {
        $js = (string) file_get_contents(FCPATH . 'aset/js/jendela-keputusan.js');
        $this->assertStringContainsString("getAttribute('data-jendela-keputusan-versi')", $js);
        $this->assertStringContainsString("'|' + versi", $js);
        $this->assertStringContainsString('focus({ focusVisible: false })', $js);
    }
}
