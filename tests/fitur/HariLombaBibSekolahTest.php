<?php

use App\Libraries\HariLomba\CetakBib;
use App\Libraries\HariLomba\GambarBib;
use App\Libraries\HariLomba\TampilanBib;
use App\Libraries\HariLomba\UnduhanZipAlir;
use App\Libraries\HariLomba\ZipAlir;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Cetak BIB per sekolah, gambar JPG, latar unggahan atau BIB polos, tabel
 * sekolah (JSON), dan unduhan semua sekolah terpisah: ZIP gambar dan ZIP PDF
 * (K137, K198, K205, K206, K216).
 *
 * @internal
 */
final class HariLombaBibSekolahTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;
    use UnggahanSementara;

    private const ALAMAT = 'admin/nomor-atlet/cetak';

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

    public function testHalamanHanyaUntukAdmin(): void
    {
        foreach ([self::ALAMAT . '/contoh', self::ALAMAT . '/data', self::ALAMAT . '/semua/gambar', self::ALAMAT . '/semua/pdf', self::ALAMAT . '/sekolah/99999911/pdf', self::ALAMAT . '/sekolah/99999911/zip'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        $this->assertBelumMasukDialihkan(self::ALAMAT . '/tampilan', 'post');
        $this->assertTokenCsrfWajib(self::ALAMAT . '/tampilan', ['hapus_latar' => '1']);
    }

    public function testSekolahPerNpsnDanTanpaNpsnHanyaLunas(): void
    {
        $this->siapkanTigaSekolah();
        $bib     = new CetakBib();
        $sekolah = $bib->sekolah();

        $this->assertSame(['SD KARANGAN LAIN', 'SD KARANGAN MAJU', 'SD KARANGAN TANPA NPSN'], array_column($sekolah, 'nama'));
        $this->assertSame(['99999913', '99999911'], array_slice(array_column($sekolah, 'kunci'), 0, 2));
        $this->assertMatchesRegularExpression('/^p\d+$/', $sekolah[2]['kunci']);
        $this->assertSame('', $sekolah[2]['npsn']);
        $this->assertSame([1, 2, 1], array_column($sekolah, 'atlet'));

        $this->assertSame(['2001', '2002'], array_column($bib->atletSekolah('99999911'), 'nomor_dada'));
        $this->assertSame([], $bib->atletSekolah('99999914'), 'Sekolah Menunggu tidak dicetak.');
        $this->assertSame([], $bib->atletSekolah('bukan kunci'));
        $this->assertCount(1, $bib->atletSekolah($sekolah[2]['kunci']));

        $this->assertSame(['Kudus', 'Kudus', 'Kudus'], array_column($sekolah, 'kabupaten'));
        $this->assertSame([[['id' => $this->idInduk['ku12'], 'nama' => 'KU 12', 'atlet' => 1]]], [$sekolah[0]['kelompok_umur']]);
        $this->assertSame(['KU 10'], array_column($sekolah[1]['kelompok_umur'], 'nama'));
        $this->assertSame('SD KARANGAN MAJU', $bib->satuSekolah('99999911')['nama'] ?? null);
        $this->assertNull($bib->satuSekolah('99999914'));

        // Halaman: tabel admin dari JSON, saringan, dan dua unduhan semua yang terpisah (K216).
        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(site_url(self::ALAMAT . '/semua/gambar'), $xpath->query('//a[@id="unduh-semua-gambar"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url(self::ALAMAT . '/semua/pdf'), $xpath->query('//a[@id="unduh-semua-pdf"]')->item(0)?->getAttribute('href'));
        $this->assertSame(0, $xpath->query('//a[contains(@href, "/cetak/zip")]')->length, 'Tidak ada lagi ZIP campuran.');
        $this->assertStringContainsString('Semua gambar (ZIP JPG)', (string) $xpath->query('//a[@id="unduh-semua-gambar"]')->item(0)?->textContent);
        $this->assertStringContainsString('Semua PDF', (string) $xpath->query('//a[@id="unduh-semua-pdf"]')->item(0)?->textContent);
        $this->assertMatchesRegularExpression('/\d+ MB.*\d+ menit/s', (string) $xpath->query('//*[@id="keterangan-unduh-semua"]')->item(0)?->textContent, 'Keterangan ukuran dan lama unduh.');

        $tabel = $xpath->query('//table[@id="tabel-bib-sekolah"][@data-tabel-admin]')->item(0);
        $this->assertNotNull($tabel);
        $this->assertSame(site_url(self::ALAMAT . '/data'), $tabel->getAttribute('data-alamat'));
        $this->assertSame(['nomor', 'nama', 'npsn', 'kabupaten', 'ku', 'atlet', 'kunci'], array_map(static fn (DOMElement $th): string => $th->getAttribute('data-kolom') ?: $th->getAttribute('data-bentuk'), iterator_to_array($xpath->query('//table[@id="tabel-bib-sekolah"]//th'))));
        $this->assertSame(['', (string) $this->idInduk['ku10'], (string) $this->idInduk['ku12']], array_map(static fn (DOMElement $o): string => $o->getAttribute('value'), iterator_to_array($xpath->query('//select[@id="saring-ku"]/option'))), 'Hanya kelompok umur yang punya atlet ber-BIB.');
        $this->assertSame(['', 'Kudus'], array_map(static fn (DOMElement $o): string => $o->getAttribute('value'), iterator_to_array($xpath->query('//select[@id="saring-kabupaten"]/option'))));

        // Dua tombol unduh ikon saja per sekolah dari templat (K247); kunci dan nama diisi cetak-bib.js.
        $tautan = $xpath->query('//template[@id="templat-unduh-bib"]//a');
        $this->assertSame(2, $tautan->length);
        $this->assertSame([site_url(self::ALAMAT . '/sekolah/__KUNCI__/zip'), site_url(self::ALAMAT . '/sekolah/__KUNCI__/pdf')], [$tautan->item(0)->getAttribute('href'), $tautan->item(1)->getAttribute('href')]);
        $this->assertSame(['Gambar (ZIP JPG) BIB __NAMA__', 'PDF BIB __NAMA__'], [$tautan->item(0)->getAttribute('aria-label'), $tautan->item(1)->getAttribute('aria-label')]);
        $this->assertSame(['zip', 'pdf'], [$tautan->item(0)->getAttribute('data-tombol-unduh'), $tautan->item(1)->getAttribute('data-tombol-unduh')]);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/cetak-bib.js")]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/tabel-admin.js")]')->length);
    }

    /**
     * JSON tabel sekolah (K216): halaman, cari, urut per kolom, saringan
     * kelompok umur dan kabupaten; tanpa urut pilihan, nama urut alami.
     */
    public function testDataTabelSekolah(): void
    {
        $this->siapkanTigaSekolah();
        $this->buatLunas(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN 10', 'kabupaten' => 'Pati']]);
        $this->buatLunas(['sekolah' => ['npsn' => '99999916', 'nama' => 'SD KARANGAN 2', 'kabupaten' => 'Pati']]);
        $semua = count((new CetakBib())->sekolah());

        $data = $this->jsonData();
        $this->assertSame(['draw', 'recordsTotal', 'recordsFiltered', 'data'], array_keys($data));
        $this->assertSame($semua, $data['recordsTotal']);
        $this->assertSame($semua, $data['recordsFiltered']);
        $this->assertSame(['SD KARANGAN 2', 'SD KARANGAN 10', 'SD KARANGAN LAIN'], array_slice(array_column($data['data'], 'nama'), 0, 3), 'Urut nama alami.');
        $this->assertSame(['kunci' => '99999916', 'nama' => 'SD KARANGAN 2', 'npsn' => '99999916', 'kabupaten' => 'Pati', 'ku' => 'KU 10 (1)', 'atlet' => 1], $data['data'][0]);

        // Urut per kolom: nama menurun (alami), jumlah atlet sebagai bilangan.
        $turun = $this->jsonData(['order' => [['column' => 1, 'dir' => 'desc']], 'columns' => [1 => ['data' => 'nama']]]);
        $this->assertSame(['SD KARANGAN 10', 'SD KARANGAN 2'], array_slice(array_column($turun['data'], 'nama'), -2));
        $atlet = array_column($this->jsonData(['urut' => 'atlet', 'arah' => 'desc'])['data'], 'atlet');
        $urut  = $atlet;
        rsort($urut);
        $this->assertSame($urut, $atlet);

        // Halaman.
        $halaman = $this->jsonData(['start' => 1, 'length' => 2]);
        $this->assertSame(['SD KARANGAN 10', 'SD KARANGAN LAIN'], array_column($halaman['data'], 'nama'));
        $this->assertSame($semua, $halaman['recordsFiltered']);

        // Saringan dan pencarian.
        $this->assertSame(['SD KARANGAN 2', 'SD KARANGAN 10'], array_column($this->jsonData(['kabupaten' => 'Pati'])['data'], 'nama'));
        $ku12 = $this->jsonData(['ku' => (string) $this->idInduk['ku12']]);
        $this->assertSame(['SD KARANGAN LAIN'], array_column($ku12['data'], 'nama'));
        $this->assertSame(1, $ku12['recordsFiltered']);
        $this->assertSame($semua, $ku12['recordsTotal']);
        $this->assertSame(['SD KARANGAN MAJU'], array_column($this->jsonData(['search' => ['value' => '99999911']])['data'], 'nama'));
        $this->assertSame(['SD KARANGAN 10'], array_column($this->jsonData(['cari' => 'karangan 1'])['data'], 'nama'));
        $this->assertSame([], $this->jsonData(['kabupaten' => 'Tidak Ada'])['data']);
        $this->assertSame($semua, $this->jsonData(['ku' => 'bukan angka', 'urut' => 'nama); DROP', 'arah' => 'x'])['recordsFiltered'], 'Masukan aneh diabaikan.');
    }

    /**
     * Perkiraan ukuran dan lama unduhan naik bersama banyak atlet; paling sedikit 1 MB dan 1 menit.
     */
    public function testPerkiraanUnduhan(): void
    {
        $this->assertSame(['gambar_mb' => 1, 'gambar_menit' => 1, 'pdf_mb' => 1, 'pdf_menit' => 1], CetakBib::perkiraanUnduhan(0, 0));
        $besar = CetakBib::perkiraanUnduhan(1500, 300);
        $kecil = CetakBib::perkiraanUnduhan(150, 30);
        $this->assertGreaterThan($kecil['gambar_mb'], $besar['gambar_mb']);
        $this->assertGreaterThan($besar['pdf_mb'], $besar['gambar_mb'], 'ZIP gambar lebih besar dari ZIP PDF.');
        $this->assertGreaterThanOrEqual($besar['pdf_menit'], $besar['gambar_menit']);
    }

    public function testUnduhPdfDanZipPerSekolah(): void
    {
        $this->siapkanTigaSekolah();

        $pdf = $this->bukaSebagaiAdmin(self::ALAMAT . '/sekolah/99999911/pdf');
        $pdf->assertOK();
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());
        $this->assertStringContainsString('BIB_SDKARANGANMAJU', $pdf->response()->getHeaderLine('Content-Disposition'));

        $zip = $this->bukaSebagaiAdmin(self::ALAMAT . '/sekolah/99999911/zip');
        $this->assertStringContainsString('filename="BIB_SDKARANGANMAJU_Gambar', $zip->response()->getHeaderLine('Content-Disposition'));
        $isi = $this->bacaZip($zip);
        // Gambar JPG saja, tanpa PDF (K216).
        $this->assertSame(['2001 - ', '2002 - '], array_map(static fn (string $n): string => substr($n, 0, 7), array_keys($isi)));
        $this->assertSame(['.jpg'], array_values(array_unique(array_map(static fn (string $n): string => substr($n, -4), array_keys($isi)))));

        $jpg = reset($isi);
        $this->assertSame([TampilanBib::LEBAR, TampilanBib::TINGGI, IMAGETYPE_JPEG], array_slice(getimagesizefromstring($jpg) ?: [], 0, 3));
        // Kepala JFIF: satuan 1 (dpi), kerapatan 300 × 300.
        $jfif = strpos($jpg, "JFIF\0");
        $this->assertNotFalse($jfif);
        $this->assertSame(['satuan' => 1, 'x' => 300, 'y' => 300], unpack('Csatuan/nx/ny', $jpg, $jfif + 7));

        $this->expectException(PageNotFoundException::class);
        $this->bukaSebagaiAdmin(self::ALAMAT . '/sekolah/99999914/zip');
    }

    public function testZipSemuaGambarSatuFolderPerSekolahJpgSaja(): void
    {
        $tanpaNpsn = $this->siapkanTigaSekolah();

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '/semua/gambar');
        $this->assertStringContainsString('filename="BIB_SemuaSekolah_Gambar', $hasil->response()->getHeaderLine('Content-Disposition'));
        $isi    = $this->bacaZip($hasil);
        $folder = array_values(array_unique(array_map(static fn (string $n): string => dirname($n), array_keys($isi))));

        $this->assertSame(['SD KARANGAN LAIN - 99999913', 'SD KARANGAN MAJU - 99999911', 'SD KARANGAN TANPA NPSN'], $folder);
        $this->assertCount(4, $isi, 'Empat gambar atlet, tanpa PDF.');

        foreach ($isi as $nama => $jpg) {
            $this->assertStringEndsWith('.jpg', $nama);
            $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($jpg)[2] ?? null, $nama);
        }

        $this->assertNotSame('', $tanpaNpsn);
    }

    public function testZipSemuaPdfSatuPdfPerSekolah(): void
    {
        $this->siapkanTigaSekolah();
        // Dua sekolah tanpa NPSN bernama sama: nama berkas kedua diberi akhiran.
        $this->buatLunas(['sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN TANPA NPSN']]);

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '/semua/pdf');
        $this->assertStringContainsString('filename="BIB_SemuaSekolah_PDF', $hasil->response()->getHeaderLine('Content-Disposition'));
        $isi = $this->bacaZip($hasil);

        $this->assertSame(['SD KARANGAN LAIN - 99999913.pdf', 'SD KARANGAN MAJU - 99999911.pdf', 'SD KARANGAN TANPA NPSN (2).pdf', 'SD KARANGAN TANPA NPSN.pdf'], array_keys($isi));

        foreach ($isi as $pdf) {
            $this->assertStringStartsWith('%PDF', $pdf);
        }

        $this->assertSame(1, self::jumlahHalamanPdf($isi['SD KARANGAN MAJU - 99999911.pdf']), 'Dua BIB, satu halaman.');
    }

    /**
     * Urutan nama alami (K216) juga dipakai isi ZIP: KARANGAN 2 sebelum KARANGAN 10.
     */
    public function testUrutNamaAlami(): void
    {
        foreach (['99999920' => 'SD KARANGAN 10', '99999921' => 'sd karangan 2', '99999922' => 'SD KARANGAN 1', '99999923' => 'SD KARANGAN 2'] as $npsn => $nama) {
            $this->buatLunas(['sekolah' => ['npsn' => (string) $npsn, 'nama' => $nama]]);
        }

        $this->assertSame(['SD KARANGAN 1', 'sd karangan 2', 'SD KARANGAN 2', 'SD KARANGAN 10'], array_column((new CetakBib())->sekolah(), 'nama'), 'Huruf besar-kecil tidak dibedakan; nama sama urut kunci.');

        $data = '';
        $zip  = new ZipAlir(static function (string $bita) use (&$data): void {
            $data .= $bita;
        });
        $this->assertSame(['sekolah' => 4, 'atlet' => 4], (new CetakBib())->isiZip($zip, null, CetakBib::ZIP_PDF));
        $zip->selesai();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-bib-');
        file_put_contents($berkas, $data);
        $arsip = new ZipArchive();
        $this->assertTrue($arsip->open($berkas));
        $urutan = array_map(static fn (int $i): string => (string) $arsip->getNameIndex($i), range(0, $arsip->numFiles - 1));
        $arsip->close();
        @unlink($berkas);
        $this->assertSame(['SD KARANGAN 1 - 99999922.pdf', 'sd karangan 2 - 99999921.pdf', 'SD KARANGAN 2 - 99999923.pdf', 'SD KARANGAN 10 - 99999920.pdf'], $urutan);
    }

    public function testZipKosongDanNamaBerkasAman(): void
    {
        $data = '';
        $zip  = new ZipAlir(static function (string $bita) use (&$data): void {
            $data .= $bita;
        });
        $this->assertSame(['sekolah' => 0, 'atlet' => 0], (new CetakBib())->isiZip($zip));
        $zip->selesai();
        $this->assertSame(['BACA.txt'], array_keys($this->bukaZip($data)));

        $this->assertSame('MI MAARIF NU 01 (KUDUS)', CetakBib::namaFolder("MI MA'ARIF NU 01 / (KUDUS)"));
        $this->assertSame('Tanpa nama', CetakBib::namaFolder('../..'));
    }

    public function testLatarDisimpanDipotongDanDipakaiPdfSertaGambar(): void
    {
        $this->siapkanTigaSekolah();
        $this->siapkanBerkas('latar', 'latar.png', self::gambarPng(400, 200));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/tampilan', []);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);

        $latar = (string) setting('Bib.latar');
        $this->assertMatchesRegularExpression('#^unggahan/bib/[a-f0-9]{32}\.jpg$#', $latar);
        $this->assertSame([TampilanBib::LEBAR, TampilanBib::TINGGI], array_slice(getimagesize($this->jalurUnggahan($latar)) ?: [], 0, 2));

        $tampilan = TampilanBib::dariPengaturan();
        $this->assertTrue($tampilan->unggahan());
        $this->assertNotNull($tampilan->latarJpg());

        $pdf = $this->bukaSebagaiAdmin(self::ALAMAT . '/pdf?ku=semua')->response()->getBody();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, self::jumlahHalamanPdf($pdf), 'Empat BIB, dua per halaman.');

        $contoh = $this->bukaSebagaiAdmin(self::ALAMAT . '/contoh');
        $contoh->assertOK();
        $this->assertStringContainsString('image/jpeg', $contoh->response()->getHeaderLine('Content-Type'));
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($contoh->response()->getBody())[2] ?? null);
        // Latar unggahan dipakai apa adanya: tanpa pita atau kotak tambahan (K206).
        $gambar = imagecreatefromstring($contoh->response()->getBody());
        $this->assertNotFalse($gambar);

        foreach ([[60, 700], [60, 1300], [2420, 1000], [1240, 1740]] as [$x, $y]) {
            $this->assertWarnaMirip([10, 40, 120], $gambar, $x, $y);
        }

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT);
        $halaman->assertSeeElement('#hapus_latar');
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//input[@id="hapus_latar"][@data-konfirmasi-centang]')->length, 'Centang hapus latar meminta konfirmasi.');
        $this->assertSame('1', $xpath->query('//*[@id="keadaan-latar"]')->item(0)?->getAttribute('data-ada-latar'));
        $this->assertSame(0, $xpath->query('//input[@name="tampilkan_kepala" or @name="warna_teks" or @name="latar_bawaan"]')->length, 'Tanpa pilihan kepala, warna tulisan, atau latar bawaan (K198, K206).');

        // Latar baru menggantikan yang lama; berkas lama dihapus.
        $this->siapkanBerkas('latar', 'latar.jpg', self::gambarPng(100, 300));
        $this->kirimSebagaiAdmin(self::ALAMAT . '/tampilan', []);
        $baru = (string) setting('Bib.latar');
        $this->assertNotSame($latar, $baru);
        $this->assertSame([$baru], $this->isiFolderUnggahan());

        // Simpan tanpa perubahan: latar tetap.
        service('superglobals')->setFilesArray([]);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/tampilan', ['latar_bawaan' => 'latar-panitia-seri-2']);
        $this->assertSame($baru, setting('Bib.latar'), 'Pilihan latar bawaan lama diabaikan.');

        // Hapus latar unggahan: kembali ke BIB polos.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/tampilan', ['hapus_latar' => '1']);
        $this->assertSame('', setting('Bib.latar'));
        $this->assertSame([], $this->isiFolderUnggahan());
        $this->assertNull(TampilanBib::dariPengaturan()->latar);
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//input[@id="hapus_latar"]')->length);
    }

    public function testLatarSalahDitolak(): void
    {
        $this->siapkanBerkas('latar', 'latar.png', '<?php echo 1;');
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/tampilan', []);
        $this->assertGagalDialihkan($hasil, self::ALAMAT);
        $this->assertSame('', setting('Bib.latar'));
        $this->assertSame([], $this->isiFolderUnggahan());
    }

    /**
     * Tanpa latar unggahan, BIB polos (K206): hitam di atas tepi atas kotak,
     * putih di bawahnya. Nilai lama `bawaan:…` (latar bawaan yang sudah
     * dihapus) dan latar unggahan yang berkasnya hilang sama dengan tanpa latar.
     */
    public function testTanpaLatarBibPolosHitamPutih(): void
    {
        $this->siapkanTigaSekolah();
        $this->assertFileDoesNotExist(FCPATH . 'aset/gambar/bib/latar-panitia-seri-2.jpg', 'Tidak ada latar bawaan.');
        $this->assertFileExists(ROOTPATH . 'data/bib/latar-bib-panitia-seri-2.jpg', 'Latar panitia tetap tersedia untuk diunggah admin.');

        foreach (['', 'bawaan:latar-gelap-1', 'bawaan:latar-panitia-seri-2', 'unggahan/bib/' . str_repeat('a', 32) . '.jpg'] as $nilai) {
            setting('Bib.latar', $nilai);
            $tampilan = TampilanBib::dariPengaturan();
            $this->assertNull($tampilan->latar, $nilai);
            $this->assertNull($tampilan->latarJpg(), $nilai);
            $this->assertFalse($tampilan->unggahan(), $nilai);
        }

        $gambar = imagecreatefromstring($this->bukaSebagaiAdmin(self::ALAMAT . '/contoh')->response()->getBody());
        $this->assertNotFalse($gambar);
        // Batas hitam-putih di tepi atas kotak (KOTAK[1] = 37,8 mm = piksel 446).
        $this->assertWarnaMirip([0, 0, 0], $gambar, 20, 20);
        $this->assertWarnaMirip([0, 0, 0], $gambar, 2460, (int) (GambarBib::KOTAK[1] * 300 / 25.4) - 12);
        $this->assertWarnaMirip([255, 255, 255], $gambar, 20, (int) (GambarBib::KOTAK[1] * 300 / 25.4) + 12);
        $this->assertWarnaMirip([255, 255, 255], $gambar, 2460, 1740);

        $pdf = $this->bukaSebagaiAdmin(self::ALAMAT . '/pdf?ku=semua')->response()->getBody();
        $this->assertStringStartsWith('%PDF', $pdf);

        $halaman = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame(0, $halaman->query('//*[@data-latar-bawaan] | //input[@name="latar_bawaan"] | //input[@id="hapus_latar"]')->length);
        $this->assertSame('0', $halaman->query('//*[@id="keadaan-latar"]')->item(0)?->getAttribute('data-ada-latar'));
        $this->assertStringContainsString('latar-bib-panitia-seri-2.jpg', (string) $halaman->query('//*[@id="latar-bantuan"]')->item(0)?->textContent, 'Petunjuk mengunggah latar panitia.');

        // Menghapus latar saat pengaturan masih bernilai lama: tidak ada berkas yang dihapus.
        setting('Bib.latar', 'bawaan:latar-panitia-seri-2');
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/tampilan', ['hapus_latar' => '1']), self::ALAMAT);
        $this->assertSame('', setting('Bib.latar'));
    }

    /**
     * Berkas logo BIB hilang: BIB tetap jadi dengan logo cadangan (atau tanpa logo).
     */
    public function testTanpaBerkasLogo(): void
    {
        $folder = sys_get_temp_dir() . '/milklife-logo-bib-' . bin2hex(random_bytes(4)) . '/';
        mkdir($folder);
        TampilanBib::$folderLogo = $folder;

        try {
            $this->assertSame([TampilanBib::LEBAR, TampilanBib::TINGGI], array_slice(getimagesizefromstring($this->bukaSebagaiAdmin(self::ALAMAT . '/contoh')->response()->getBody()) ?: [], 0, 2));
        } finally {
            TampilanBib::$folderLogo = null;
            @rmdir($folder);
        }
    }

    /**
     * Isi BIB (K206): logo di sudut kiri atas dan kanan atas, kelompok umur di
     * antara keduanya di atas kotak; di dalam kotak nomor sebesar mungkin, lalu
     * nama dan sekolah (seukuran, putih bergaris tepi, sekolah paling banyak
     * dua baris). Tulisan panjang dikecilkan supaya tidak menabrak logo dan
     * tidak keluar dari kotak.
     */
    public function testTataLetakBibMuat(): void
    {
        $huruf = GambarBib::huruf();
        $this->assertStringEndsWith('barlow-condensed-latin-800-normal.ttf', $huruf, 'Huruf tampilan dari npm run vendor.');
        // Nomor atlet memakai huruf tanpa kait (K205): nama PostScript di tabel nama TTF (UTF-16BE).
        $this->assertStringContainsString(mb_convert_encoding('BarlowCondensed-ExtraBold', 'UTF-16BE', 'UTF-8'), (string) file_get_contents($huruf));
        // Bila Barlow tidak ada, hanya DejaVu Sans Bold (juga tanpa kait).
        $this->assertStringEndsWith('/ttfonts/DejaVuSans-Bold.ttf', GambarBib::huruf(WRITEPATH . 'tidak-ada.ttf'));
        $logo = GambarBib::ukuranLogo(657, 682);
        [$isiKiri, $isiAtas, $isiKanan, $isiBawah] = GambarBib::KOTAK;

        $contoh = [
            ['2001', 'KU 10', 'Ayu Lestari', 'SD Negeri 2 Jepang'],
            ['1234', 'KU 12 Putra', 'Muhammad Rafi Alfarizqi Pratama', 'SD Negeri 2 Karangmalang Kidul'],
            ['88888', 'KU 8 (Seneng Playon)', 'Muhammad Rafi Alfarizqi Pratama Wijaya', 'SD Islam Terpadu Al Mubarok Karangbener Bae Kudus'],
            ['WWWWW', 'KELOMPOK UMUR 18 TAHUN PUTRA DAN PUTRI', 'Raden Ajeng Kusumawardhani Putri Ayuningtyas Prameswari Wijayakusuma', str_repeat('Madrasah Ibtidaiyah Nahdlatul Ulama Kecamatan Kaliwungu ', 4)],
        ];

        foreach ($contoh as [$nomor, $ku, $nama, $namaSekolah]) {
            $letak = GambarBib::tataLetak(['nomor_dada' => $nomor, 'kelompok_umur' => $ku, 'nama' => $nama, 'sekolah' => $namaSekolah], $logo, $huruf);
            [$logoKiri, $logoKanan] = $letak['logo'];
            $this->assertSame($nomor, $letak['nomor']['teks']);
            $this->assertSame(mb_strtoupper($nama), $letak['nama']['teks'], 'Nama atlet dicetak berhuruf besar.');
            $this->assertSame(mb_strtoupper((string) preg_replace('/\s+/', ' ', trim($namaSekolah))), implode(' ', array_column($letak['sekolah'], 'teks')), 'Sekolah dicetak utuh, berhuruf besar.');
            $this->assertLessThanOrEqual(2, count($letak['sekolah']));

            // Logo di sudut atas, di bidang gelap di atas kotak, sama besar.
            $this->assertLessThan(15, $logoKiri[0]);
            $this->assertLessThan(15, $logoKiri[1]);
            $this->assertEqualsWithDelta(GambarBib::LEBAR_MM, $logoKanan[0] + $logoKanan[2] + $logoKiri[0], 0.01);
            $this->assertLessThan($isiAtas, $logoKiri[1] + $logoKiri[3]);
            $this->assertSame([$logoKiri[2], $logoKiri[3]], [$logoKanan[2], $logoKanan[3]]);

            // Kelompok umur di antara logo, di atas kotak.
            $lebarKu = self::lebarMm($ku, $huruf, $letak['ku']['pt']);
            $this->assertGreaterThan($logoKiri[0] + $logoKiri[2], $letak['ku']['x'] - $lebarKu / 2, $ku . ' tidak menabrak logo kiri.');
            $this->assertLessThan($logoKanan[0], $letak['ku']['x'] + $lebarKu / 2, $ku . ' tidak menabrak logo kanan.');
            $this->assertLessThan($isiAtas, $letak['ku']['dasar'], 'Kelompok umur di atas kotak.');

            // Nomor, nama, dan sekolah di dalam kotak, urut dari atas ke bawah.
            $dasar = $isiAtas;

            foreach ([['nomor', $letak['nomor']], ['nama', $letak['nama']], ...array_map(static fn (array $b): array => ['sekolah', $b], $letak['sekolah'])] as [$bagian, $b]) {
                $lebar = self::lebarMm($b['teks'], $huruf, $b['pt']);
                $this->assertGreaterThan($isiKiri, $b['x'] - $lebar / 2, $bagian . ' tidak keluar kiri kotak.');
                $this->assertLessThan($isiKanan, $b['x'] + $lebar / 2, $bagian . ' tidak keluar kanan kotak.');
                $this->assertGreaterThan($dasar, $b['dasar'], $bagian . ' di bawah bagian sebelumnya.');
                $dasar = $b['dasar'];
            }

            // Nomor sebesar mungkin: nomor 4 angka setinggi paling sedikit 55 mm.
            if (strlen($nomor) === 4) {
                $this->assertGreaterThan(55, $letak['nomor']['pt'] * 25.4 / 72 * 0.7);
            }

            // Baris terakhir dekat tepi bawah kotak, tetapi menyisakan ruang untuk kaki huruf (g, j, p, y).
            $this->assertGreaterThan($isiBawah - 4, $dasar, 'Nama dan sekolah di dekat tepi bawah kotak.');
            $this->assertLessThan($isiBawah - 2, $dasar, 'Sekolah tidak keluar bawah kotak.');
            $this->assertGreaterThan($letak['ku']['pt'], $letak['nomor']['pt'], 'Nomor lebih besar dari kelompok umur.');
            $this->assertGreaterThan($letak['nama']['pt'], $letak['nomor']['pt'], 'Nomor lebih besar dari nama.');
            $this->assertSame([$letak['nama']['pt']], array_values(array_unique(array_column($letak['sekolah'], 'pt'))), 'Nama dan sekolah seukuran.');
            $this->assertLessThan($letak['nomor']['pt'] / 8, $letak['nama']['pt'], 'Nama dan sekolah hanya hiasan kecil.');
            $this->assertCount(3 + count($letak['sekolah']), $letak['tulisan']);
            // Hanya nama dan sekolah yang putih bergaris tepi hitam.
            $this->assertSame([false, false, true, ...array_fill(0, count($letak['sekolah']), true)], array_column($letak['tulisan'], 'garis'));
            $this->assertSame([GambarBib::WARNA_KU, GambarBib::WARNA_NOMOR, GambarBib::WARNA_HIASAN], array_slice(array_column($letak['tulisan'], 'warna'), 0, 3));
        }

        // Tanpa logo, nama, dan sekolah: tidak ada baris kosong, nomor tetap di dalam kotak.
        $letak = GambarBib::tataLetak(['nomor_dada' => '2001', 'kelompok_umur' => 'KU 10'], null, $huruf);
        $this->assertSame([], $letak['logo']);
        $this->assertLessThan($isiBawah, $letak['nomor']['dasar']);
        $this->assertSame([], $letak['sekolah']);
        $this->assertSame(['KU 10', '2001'], array_column($letak['tulisan'], 'teks'));
    }

    /**
     * Logo BIB cukup tajam untuk cetak (lebar paling sedikit 600 piksel) dan dibaca sebagai PNG.
     */
    public function testBerkasLogoBibCukupTajam(): void
    {
        $logo = getimagesize(FCPATH . 'aset/gambar/bib/' . TampilanBib::LOGO) ?: [];
        $this->assertGreaterThanOrEqual(600, $logo[0] ?? 0);
        $png = TampilanBib::logoPng();
        $this->assertNotNull($png);
        $this->assertSame(IMAGETYPE_PNG, getimagesizefromstring($png)[2] ?? null);
    }

    public function testContohTanpaAtlet(): void
    {
        $contoh = $this->bukaSebagaiAdmin(self::ALAMAT . '/contoh');
        $contoh->assertOK();
        $this->assertSame([TampilanBib::LEBAR, TampilanBib::TINGGI], array_slice(getimagesizefromstring($contoh->response()->getBody()) ?: [], 0, 2));
        $this->bukaSebagaiAdmin(self::ALAMAT)->assertSeeElement('#bib-sekolah-kosong');
    }

    /**
     * Dua sekolah Lunas ber-NPSN, satu Lunas tanpa NPSN, satu Menunggu.
     *
     * @return string kunci sekolah tanpa NPSN
     */
    private function siapkanTigaSekolah(): string
    {
        $status = new StatusPembayaran();
        $a      = $this->buatPendaftaranPanel();
        $b      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999913', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-03-01', 'nomor' => ['lari60putraKu12']])]]);
        $c      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN TANPA NPSN'], 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra']])]]);
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999914', 'nama' => 'SD KARANGAN MENUNGGU']]);

        foreach ([$a, $b, $c] as $p) {
            $status->tandaiLunas($p['id']);
        }

        return 'p' . $c['id'];
    }

    /**
     * Satu pendaftaran Lunas berisi satu atlet KU 10 (nomor atlet dari `tandaiLunas`).
     *
     * @param array<string, mixed> $data untuk `buatPendaftaranPanel()`
     */
    private function buatLunas(array $data): void
    {
        $p = $this->buatPendaftaranPanel($data + ['atlet' => [$this->atletPanel(['nomor' => ['lari60putra']])]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);
    }

    /**
     * JSON tabel sekolah sebagai admin.
     *
     * @param array<string, mixed> $kueri
     *
     * @return array<string, mixed>
     */
    private function jsonData(array $kueri = []): array
    {
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '/data?' . http_build_query($kueri + ['draw' => 1, 'length' => 100]));
        $hasil->assertOK();
        $this->assertStringContainsString('application/json', $hasil->response()->getHeaderLine('Content-Type'));

        return json_decode((string) $hasil->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Isi ZIP unduhan: nama berkas => isi, urut nama. Berkas sementara dihapus.
     *
     * @return array<string, string>
     */
    private function bacaZip(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(UnduhanZipAlir::class, $tanggapan);
        $this->assertStringContainsString('application/zip', $tanggapan->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('attachment; filename="BIB_', $tanggapan->getHeaderLine('Content-Disposition'));

        ob_start();
        $tanggapan->sendBody();

        return $this->bukaZip((string) ob_get_clean());
    }

    /**
     * Isi ZIP dibaca ZipArchive (memastikan ZipAlir menulis ZIP yang sah).
     *
     * @return array<string, string>
     */
    private function bukaZip(string $data): array
    {
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-bib-');
        file_put_contents($berkas, $data);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($berkas, ZipArchive::CHECKCONS));
        $isi = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama       = (string) $zip->getNameIndex($i);
            $isi[$nama] = (string) $zip->getFromIndex($i);
        }

        $zip->close();
        @unlink($berkas);
        ksort($isi);

        return $isi;
    }

    /**
     * Banyak halaman PDF dari kamus objek `/Type /Page`.
     */
    private static function jumlahHalamanPdf(string $pdf): int
    {
        return (int) preg_match_all('#/Type\s*/Page[^s]#', $pdf);
    }

    /**
     * Lebar tulisan (mm) pada ukuran `$pt`, cara ukur sama dengan `GambarBib`.
     */
    private static function lebarMm(string $teks, string $huruf, float $pt): float
    {
        $kotak = imagettfbbox($pt, 0, $huruf, $teks) ?: [0, 0, 0];

        return ($kotak[2] - $kotak[0]) * 25.4 / 96;
    }

    /**
     * Warna piksel (x, y) mirip `$rgb` (selisih tiap kanal paling banyak 12, karena JPG).
     *
     * @param array{0: int, 1: int, 2: int} $rgb
     */
    private function assertWarnaMirip(array $rgb, \GdImage $gambar, int $x, int $y): void
    {
        $warna = imagecolorat($gambar, $x, $y);
        $nyata = [($warna >> 16) & 0xFF, ($warna >> 8) & 0xFF, $warna & 0xFF];

        foreach ($rgb as $i => $kanal) {
            $this->assertEqualsWithDelta($kanal, $nyata[$i], 12, sprintf('Warna piksel (%d, %d): %s', $x, $y, implode(', ', $nyata)));
        }
    }

    private static function gambarPng(int $lebar, int $tinggi): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, (int) imagecolorallocate($gambar, 10, 40, 120));
        ob_start();
        imagepng($gambar);

        return (string) ob_get_clean();
    }
}
