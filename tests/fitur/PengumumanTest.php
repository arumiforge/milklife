<?php

use App\Libraries\Cadangan\CadanganLengkap;
use App\Libraries\Pengumuman\JendelaPengumuman;
use App\Libraries\Unggahan;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Jendela pengumuman di tengah halaman publik (F12-06, K202): sakelar bawaan
 * mati, Pengaturan > Pengumuman (teks, gambar, berkas, video unggahan, atau
 * sematan YouTube/Vimeo `https://` saja), sekali per versi, dan tempat tampil.
 * Isi karangan.
 *
 * @internal
 */
final class PengumumanTest extends UjiBasisData
{
    use KirimFormulir;
    use UnggahanSementara;

    private const ALAMAT = 'admin/pengaturan/pengumuman';

    private const JENDELA = '//dialog[@data-jendela-pengumuman]';

    /**
     * Isian dasar formulir yang sah.
     *
     * @var array<string, string>
     */
    private const ISIAN = [
        'tampil'        => '1',
        'halaman'       => 'semua',
        'judul'         => 'Jadwal pengambilan BIB',
        'isi_teks'      => "Ambil nomor atlet hari **Jumat**.\n\nBawa bukti cetak.",
        'media'         => 'tanpa',
        'tombol_teks'   => '',
        'tombol_tautan' => '',
    ];

    // ---------- Halaman publik ----------

    public function testMatiSecaraBawaan(): void
    {
        $this->assertFalse((bool) setting('Pengumuman.tampil'));
        setting('Pengumuman.judul', 'Pengumuman karangan');

        $xpath = $this->xpathDari($this->get('unduhan'));
        $this->assertSame(0, $xpath->query(self::JENDELA)->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "jendela-pengumuman")]')->length);
        $this->assertNull(JendelaPengumuman::data());
    }

    public function testTeksTampilDiSemuaHalamanPublikDenganVersi(): void
    {
        $this->simpan(['tombol_teks' => 'Lihat jadwal', 'tombol_tautan' => '/jadwal'] + self::ISIAN);

        $hasil = $this->get('unduhan');
        $hasil->assertOK();
        $xpath   = $this->xpathDari($hasil);
        $jendela = $xpath->query(self::JENDELA)->item(0);
        $this->assertNotNull($jendela);
        $this->assertSame('jendela-pengumuman-judul', $jendela->getAttribute('aria-labelledby'));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $jendela->getAttribute('data-versi'));
        $this->assertSame(JendelaPengumuman::KUNCI_PENYIMPANAN, $jendela->getAttribute('data-kunci'));
        $this->assertFalse($jendela->hasAttribute('open'), 'Jendela dibuka skrip, bukan terbuka sejak awal.');
        $this->assertFalse($jendela->hasAttribute('data-pratinjau'));
        $this->assertSame('Jadwal pengambilan BIB', trim($xpath->query('//h2[@id="jendela-pengumuman-judul"]')->item(0)?->textContent ?? ''));
        $this->assertSame(1, $xpath->query(self::JENDELA . '//*[@data-jendela-teks]//strong[.="Jumat"]')->length);
        $this->assertSame(1, $xpath->query(self::JENDELA . '//a[@data-jendela-tindakan][@href="' . site_url('jadwal') . '"]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/jendela-pengumuman.js")]')->length);

        // Juga di halaman lain.
        $this->assertSame(1, $this->xpathDari($this->get('bantuan'))->query(self::JENDELA)->length);
    }

    public function testHanyaHalamanDepan(): void
    {
        $this->simpan(['halaman' => 'depan'] + self::ISIAN);

        $this->assertSame(0, $this->xpathDari($this->get('unduhan'))->query(self::JENDELA)->length);
        $this->assertSame(1, $this->xpathDari($this->get('/'))->query(self::JENDELA)->length);
    }

    public function testVersiBerubahBilaIsiDiubahAtauDitampilkanLagi(): void
    {
        $this->simpan(self::ISIAN);
        $versi = JendelaPengumuman::data()['versi'] ?? '';

        // Sakelar dan tempat tampil tidak mengubah versi.
        $this->simpan(['halaman' => 'depan'] + self::ISIAN);
        $this->assertSame($versi, JendelaPengumuman::data()['versi'] ?? '');

        $this->simpan(['judul' => 'Jadwal baru'] + self::ISIAN);
        $kedua = JendelaPengumuman::data()['versi'] ?? '';
        $this->assertNotSame($versi, $kedua);

        $this->simpan(['judul' => 'Jadwal baru', 'tampilkan_lagi' => '1'] + self::ISIAN);
        $this->assertNotSame($kedua, JendelaPengumuman::data()['versi'] ?? '');
    }

    // ---------- Pengaturan > Pengumuman ----------

    public function testHalamanPengaturan(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?tab=pengumuman');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('Pengumuman', trim($xpath->query('//header//h1')->item(0)?->textContent ?? ''));
        $this->assertSame(1, $xpath->query('//form[@data-formulir-pengumuman][@enctype="multipart/form-data"]//input[@type="file"][@name="berkas_media"]')->length);
        $this->assertSame(1, $xpath->query('//input[@type="checkbox"][@name="tampil"][not(@checked)]')->length);
        $this->assertSame(5, $xpath->query('//input[@type="radio"][@name="media"]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="media"][@value="tanpa"][@checked]')->length);
        // Belum ada judul: belum ada pratinjau.
        $this->assertSame(0, $xpath->query(self::JENDELA)->length);

        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan'))->query('//a[@data-kunci="pengumuman"][@href="' . site_url(self::ALAMAT) . '"]')->length);
    }

    public function testPilMembukaSatuBagian(): void
    {
        $penanda = [
            'jendela'    => '//section[@id="jendela-pengunjung"]',
            'pengumuman' => '//*[@id="formulir-pengumuman"]',
            'pratinjau'  => '//*[@id="pratinjau-pengumuman"]',
        ];

        foreach (array_keys(App\Controllers\Admin\Pengaturan\PengumumanController::PIL) as $kunci) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=' . $kunci));
            $this->assertSame($kunci, $xpath->query('//nav[@aria-label="Bagian pengaturan pengumuman"]//a[@aria-current="true"]')->item(0)?->getAttribute('data-pil'));

            foreach ($penanda as $pil => $bagian) {
                $this->assertSame($pil === $kunci, $xpath->query($bagian)->length > 0, "Pil {$kunci}: bagian {$pil}.");
            }
        }

        // Tautan lama `#formulir-pengumuman` diarahkan ke pil yang memuatnya.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame('jendela', $xpath->query('//*[@data-pil-pengaturan]')->item(0)?->getAttribute('data-pil-pengaturan'));
        $this->assertStringContainsString('formulir-pengumuman', (string) $xpath->query('//a[@data-pil="pengumuman"]')->item(0)?->getAttribute('data-jangkar-pil'));

        // Isian salah membuka pil Jendela pengumuman.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'pengumuman', 'judul' => ''] + self::ISIAN);
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan="pengumuman"]')->length);
    }

    public function testSimpanDanPratinjauSaatSakelarMati(): void
    {
        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT, ['tampil' => ''] + self::ISIAN),
            self::ALAMAT . '?tab=pengumuman',
            'Pengumuman tersimpan. Jendela belum tampil untuk umum sampai sakelarnya dinyalakan.',
        );
        $this->assertFalse((bool) setting('Pengumuman.tampil'));
        $this->assertSame('Jadwal pengambilan BIB', setting('Pengumuman.judul'));
        $this->assertSame(0, $this->xpathDari($this->get('unduhan'))->query(self::JENDELA)->length);

        // Pratinjau di panel tetap ada, tanpa menandai versi terlihat.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=pratinjau'));
        $this->assertSame(1, $xpath->query(self::JENDELA . '[@data-pratinjau]')->length);
        $this->assertSame(1, $xpath->query('//button[@data-buka-pratinjau-pengumuman][@hidden]')->length);

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT, self::ISIAN),
            self::ALAMAT . '?tab=pengumuman',
            'Pengumuman tersimpan dan tampil di semua halaman publik. Setiap pengunjung melihatnya sekali.',
        );
    }

    public function testIsianSalahDitolak(): void
    {
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['judul' => ''] + self::ISIAN), ['judul']);
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['isi_teks' => str_repeat('a', 3001)] + self::ISIAN), ['isi_teks']);
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['tombol_teks' => 'Lihat'] + self::ISIAN), ['tombol_tautan']);
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['tombol_teks' => 'Lihat', 'tombol_tautan' => 'javascript:alert(1)'] + self::ISIAN), ['tombol_tautan']);
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['tombol_tautan' => '/jadwal'] + self::ISIAN), ['tombol_teks']);

        // Media berkas tanpa berkas dipilih.
        foreach (['gambar', 'berkas', 'video'] as $media) {
            $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['media' => $media] + self::ISIAN), ['berkas_media']);
        }

        $this->assertSame('', (string) setting('Pengumuman.judul'));
    }

    public function testSematanHanyaYoutubeAtauVimeoHttps(): void
    {
        foreach ([
            'http://www.youtube.com/watch?v=abcdefghijk',
            'https://www.youtube.com.contoh.example/watch?v=abcdefghijk',
            'https://contoh.example/video.mp4',
            'javascript:alert(1)',
            'https://www.youtube.com/watch?v=pendek',
            '<iframe src="https://evil.example/embed/abcdefghijk"></iframe>',
            '',
        ] as $alamat) {
            $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['media' => 'sematan', 'sematan' => $alamat] + self::ISIAN), ['sematan']);
        }

        // Kode <iframe> utuh: hanya alamatnya yang dipakai, dibangun ulang.
        $this->simpan(['media' => 'sematan', 'sematan' => '<iframe width="560" src="https://www.youtube.com/embed/abcdefghijk?autoplay=1" onload="alert(1)"></iframe>'] + self::ISIAN);
        $this->assertSame('https://www.youtube-nocookie.com/embed/abcdefghijk', setting('Pengumuman.sematan'));

        $xpath  = $this->xpathDari($this->get('unduhan'));
        $bingkai = $xpath->query(self::JENDELA . '//iframe[@data-jendela-sematan]')->item(0);
        $this->assertNotNull($bingkai);
        $this->assertFalse($bingkai->hasAttribute('src'), 'Video baru dimuat saat jendela terbuka.');
        $this->assertSame('https://www.youtube-nocookie.com/embed/abcdefghijk', $bingkai->getAttribute('data-src'));
        $this->assertStringStartsWith('Video YouTube', $bingkai->getAttribute('title'));
        $this->assertStringNotContainsString('onload', (string) $this->get('unduhan')->getBody());

        $this->simpan(['media' => 'sematan', 'sematan' => 'https://vimeo.com/76979871'] + self::ISIAN);
        $this->assertSame('https://player.vimeo.com/video/76979871', setting('Pengumuman.sematan'));
    }

    public function testGambarDisimpanSebagaiWebp(): void
    {
        $this->siapkanBerkas('berkas_media', 'poster.png', self::isiPng());
        $this->simpan(['media' => 'gambar', 'keterangan_media' => 'Poster jadwal karangan'] + self::ISIAN);

        $jalur = (string) setting('Pengumuman.jalur');
        $this->assertMatchesRegularExpression('#^unggahan/pengumuman/[a-f0-9]{32}\.webp$#', $jalur);
        $this->assertFileExists($this->jalurUnggahan($jalur));

        $xpath = $this->xpathDari($this->get('unduhan'));
        $this->assertSame(1, $xpath->query(self::JENDELA . '//img[@src="' . base_url($jalur) . '"][@alt="Poster jadwal karangan"]')->length);

        // Simpan lagi tanpa memilih berkas: gambar lama tetap.
        $this->simpan(['media' => 'gambar', 'keterangan_media' => 'Poster'] + self::ISIAN);
        $this->assertSame($jalur, setting('Pengumuman.jalur'));

        // Ganti ke tanpa media: berkas lama dihapus.
        $this->simpan(self::ISIAN);
        $this->assertSame('', setting('Pengumuman.jalur'));
        $this->assertFileDoesNotExist($this->jalurUnggahan($jalur));
    }

    public function testBerkasUnduhanPdf(): void
    {
        $this->siapkanBerkas('berkas_media', 'juknis.pdf', self::isiPdf());
        $this->simpan(['media' => 'berkas', 'keterangan_media' => 'Juknis Seri 2'] + self::ISIAN);

        $jalur = (string) setting('Pengumuman.jalur');
        $this->assertMatchesRegularExpression('#^unggahan/pengumuman/[a-f0-9]{32}\.pdf$#', $jalur);

        $xpath = $this->xpathDari($this->get('unduhan'));
        $unduh = $xpath->query(self::JENDELA . '//*[@data-jendela-berkas]//a[@download]')->item(0);
        $this->assertNotNull($unduh);
        $this->assertSame(base_url($jalur), $unduh->getAttribute('href'));
        $this->assertSame('juknis-seri-2.pdf', $unduh->getAttribute('download'));
    }

    public function testVideoUnggahanMp4(): void
    {
        $this->siapkanBerkas('berkas_media', 'cuplikan.mp4', self::isiMp4());
        $this->simpan(['media' => 'video'] + self::ISIAN);

        $jalur = (string) setting('Pengumuman.jalur');
        $this->assertMatchesRegularExpression('#^unggahan/pengumuman/[a-f0-9]{32}\.mp4$#', $jalur);

        $xpath = $this->xpathDari($this->get('unduhan'));
        $this->assertSame(1, $xpath->query(self::JENDELA . '//video[@controls][@preload="none"]/source[@src="' . base_url($jalur) . '"][@type="video/mp4"]')->length);
        $this->assertSame(0, $xpath->query(self::JENDELA . '//video[@autoplay]')->length);

        // Berkas yang hilang dari disk: jendela tetap tampil tanpa media.
        unlink($this->jalurUnggahan($jalur));
        $xpath = $this->xpathDari($this->get('unduhan'));
        $this->assertSame(1, $xpath->query(self::JENDELA)->length);
        $this->assertSame(0, $xpath->query(self::JENDELA . '//video')->length);
    }

    public function testJenisBerkasDiperiksaDariIsinya(): void
    {
        // Bukan video walau bernama .mp4; bukan gambar walau bernama .png; PHP bernama .pdf.
        foreach ([
            ['video', 'cuplikan.mp4', self::isiPdf()],
            ['gambar', 'poster.png', self::isiPdf()],
            ['berkas', 'juknis.pdf', '<?php echo 1;'],
            ['berkas', 'cuplikan.pdf', self::isiMp4()],
        ] as [$media, $nama, $isi]) {
            $this->siapkanBerkas('berkas_media', $nama, $isi);
            $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['media' => $media] + self::ISIAN), ['berkas_media']);
        }

        $this->assertSame([], $this->isiFolderUnggahan());
        $this->assertSame('', (string) setting('Pengumuman.jalur'));
    }

    public function testBerkasSahTidakTersimpanBilaIsianLainSalah(): void
    {
        $this->siapkanBerkas('berkas_media', 'poster.png', self::isiPng());
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['media' => 'gambar', 'judul' => ''] + self::ISIAN);

        $this->assertIsianSalahDitampilkanUlang($hasil, ['judul']);
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@data-pilih-ulang]')->length);
        $this->assertSame([], $this->isiFolderUnggahan());
    }

    public function testFolderVideoIkutCadangan(): void
    {
        $this->assertContains(JendelaPengumuman::FOLDER, Unggahan::FOLDER);
        $this->assertTrue(CadanganLengkap::namaBerkasSah(str_repeat('a', 32) . '.mp4'));
        $this->assertTrue(CadanganLengkap::namaBerkasSah(str_repeat('a', 32) . '.webm'));
        $this->assertFalse(CadanganLengkap::namaBerkasSah(str_repeat('a', 32) . '.php'));
    }

    public function testTokenCsrfWajib(): void
    {
        $this->assertTokenCsrfWajib(self::ALAMAT, self::ISIAN);
    }

    /**
     * Kirim formulir yang sah dan pastikan tersimpan.
     *
     * @param array<string, string> $isian
     */
    private function simpan(array $isian): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, $isian);
        $hasil->assertRedirectTo(site_url(self::ALAMAT . '?tab=pengumuman'));
        $hasil->assertSessionHas('pesan_jendela');
        service('superglobals')->setFilesArray([]);
    }

    /**
     * Kepala berkas MP4 kecil (kotak `ftyp`), cukup dikenali sebagai video/mp4.
     */
    private static function isiMp4(): string
    {
        return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom" . str_repeat("\x00", 64);
    }
}
