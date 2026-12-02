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
 * Cetak BIB per sekolah, gambar JPG, latar unggahan atau BIB polos, dan ZIP
 * semua sekolah (K137, K198, K205, K206).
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
        foreach ([self::ALAMAT . '/contoh', self::ALAMAT . '/zip', self::ALAMAT . '/sekolah/99999911/pdf', self::ALAMAT . '/sekolah/99999911/zip'] as $alamat) {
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

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT);
        $halaman->assertOK();
        $halaman->assertSeeElement('#unduh-zip-semua');
        $tautan = $this->xpathDari($halaman)->query('//*[@id="daftar-bib-sekolah"]//a');
        $this->assertSame(6, $tautan->length);
        $this->assertSame(site_url(self::ALAMAT . '/sekolah/99999913/pdf'), $tautan->item(0)->getAttribute('href'));
        $this->assertSame(site_url(self::ALAMAT . '/sekolah/99999913/zip'), $tautan->item(1)->getAttribute('href'));
    }

    public function testUnduhPdfDanZipPerSekolah(): void
    {
        $this->siapkanTigaSekolah();

        $pdf = $this->bukaSebagaiAdmin(self::ALAMAT . '/sekolah/99999911/pdf');
        $pdf->assertOK();
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());
        $this->assertStringContainsString('BIB_SDKARANGANMAJU', $pdf->response()->getHeaderLine('Content-Disposition'));

        $isi = $this->bacaZip($this->bukaSebagaiAdmin(self::ALAMAT . '/sekolah/99999911/zip'));
        $this->assertSame(['2001 - ', '2002 - ', 'BIB_SDKARANGANMAJU'], array_map(static fn (string $n): string => substr($n, 0, $n[0] === 'B' ? 18 : 7), array_keys($isi)));
        $this->assertStringStartsWith('%PDF', end($isi));

        $jpg = reset($isi);
        $this->assertSame([TampilanBib::LEBAR, TampilanBib::TINGGI, IMAGETYPE_JPEG], array_slice(getimagesizefromstring($jpg) ?: [], 0, 3));
        // Kepala JFIF: satuan 1 (dpi), kerapatan 300 × 300.
        $jfif = strpos($jpg, "JFIF\0");
        $this->assertNotFalse($jfif);
        $this->assertSame(['satuan' => 1, 'x' => 300, 'y' => 300], unpack('Csatuan/nx/ny', $jpg, $jfif + 7));

        $this->expectException(PageNotFoundException::class);
        $this->bukaSebagaiAdmin(self::ALAMAT . '/sekolah/99999914/zip');
    }

    public function testZipSemuaSekolahSatuFolderPerSekolah(): void
    {
        $tanpaNpsn = $this->siapkanTigaSekolah();

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '/zip');
        $this->assertStringContainsString('BIB_SemuaSekolah', $hasil->response()->getHeaderLine('Content-Disposition'));
        $isi    = $this->bacaZip($hasil);
        $folder = array_values(array_unique(array_map(static fn (string $n): string => dirname($n), array_keys($isi))));

        $this->assertSame(['SD KARANGAN LAIN - 99999913', 'SD KARANGAN MAJU - 99999911', 'SD KARANGAN TANPA NPSN'], $folder);
        $this->assertCount(4 + 3, $isi, 'Empat gambar atlet dan tiga PDF sekolah.');
        $this->assertArrayHasKey('SD KARANGAN TANPA NPSN/' . CetakBib::namaBerkasSekolah('SD KARANGAN TANPA NPSN', 'pdf'), $isi);
        $this->assertNotSame('', $tanpaNpsn);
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
