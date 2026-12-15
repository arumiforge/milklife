<?php

use App\Controllers\Admin\CadanganPenggantiController;
use App\Libraries\HariLomba\CetakBib;
use App\Libraries\HariLomba\GambarBib;
use App\Libraries\HariLomba\UnduhanZipAlir;
use App\Libraries\Panel\BibCadangan;
use App\Libraries\Panel\GantiAtlet;
use App\Libraries\Panel\MenuAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Halaman Cadangan dan pengganti (F14-17, K256): menu, tiga tab, pesan dan
 * lepas BIB cadangan, unduhan Excel, cetak PDF/ZIP BIB cadangan, dan hanya
 * untuk admin. Semua nama dan NISN karangan.
 *
 * @internal
 */
final class CadanganPenggantiHalamanTest extends UjiBasisData
{
    use FeatureTestTrait;
    use KirimFormulir;
    use PanelDataContoh;

    private const ALAMAT = 'admin/cadangan-pengganti';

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

    public function testMenuTabDanKeadaanKosong(): void
    {
        // Tab Cadangan dan pengganti di butir BIB (F15-37).
        $this->assertSame('BIB', MenuAdmin::butirAktif(self::ALAMAT)['label'] ?? null);

        foreach (['' => 'bib', '/regu' => 'regu', '/ganti-atlet' => 'ganti-atlet'] as $akhir => $tab) {
            $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . $akhir);
            $hasil->assertOK();
            $xpath = $this->xpathDari($hasil);

            $this->assertSame(1, $xpath->query('//nav[@data-menu-admin="samping"]//a[@aria-current="page"][@data-menu-tautan="admin/nomor-atlet/cetak"]')->length, "Menu menyala di tab {$tab}.");
            $this->assertSame(1, $xpath->query('//nav[@data-tab-menu]//a[@aria-current="page"][@href="' . site_url(self::ALAMAT) . '"]')->length, "Tab menu di tab {$tab}.");
            $this->assertSame(3, $xpath->query('//nav[@data-tab-cadangan]//a[@data-tab]')->length);
            $this->assertSame(1, $xpath->query('//nav[@data-tab-cadangan]//a[@aria-current="page"][@data-tab="' . $tab . '"]')->length);
        }

        $bib = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame(1, $bib->query('//main//h2[normalize-space()="Belum ada BIB cadangan"]')->length);
        $this->assertSame(3, $bib->query('//section[@data-ku-cadangan]')->length, 'Satu kartu per KU.');
        $this->assertSame('2001', $this->teks($bib, '//section[@id="ku-' . $this->idInduk['ku10'] . '"]//*[@data-berikutnya]/span'));
        $this->assertSame(0, $bib->query('//table[@id="tabel-bib-cadangan"]')->length);

        $regu = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/regu'));
        $this->assertSame(1, $regu->query('//main//h2[normalize-space()="Belum ada cadangan regu"]')->length);
        $this->assertSame(0, $regu->query('//*[@id="excel-cadangan-regu"]')->length);

        $ganti = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/ganti-atlet'));
        $this->assertSame(1, $ganti->query('//main//h2[normalize-space()="Belum ada atlet yang diganti"]')->length);
        $this->assertSame(0, $ganti->query('//*[@id="excel-ganti-atlet"]')->length);
    }

    public function testPesanDanLepasLewatFormulir(): void
    {
        $ku = $this->idInduk['ku10'];

        $pesan = $this->kirimSebagaiAdmin(self::ALAMAT . '/bib/tambah', ['ku' => $ku, 'jumlah' => '3']);
        $pesan->assertRedirectTo(site_url(self::ALAMAT . '#ku-' . $ku));
        $pesan->assertSessionHas('pesan_sukses', '3 BIB cadangan KU 10 dipesan: 2001–2003.');

        $this->kirimSebagaiAdmin(self::ALAMAT . '/bib/tambah', ['ku' => $ku, 'jumlah' => 'dua'])
            ->assertSessionHas('pesan_galat');

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $kartu = '//section[@id="ku-' . $ku . '"]';
        $this->assertSame('3', $this->teks($xpath, $kartu . '//*[@data-angka="dipesan"]//*[@data-nilai]'));
        $this->assertSame('3', $this->teks($xpath, $kartu . '//*[@data-angka="sisa"]//*[@data-nilai]'));
        $this->assertSame(['2001', '2002', '2003'], $this->kolomBib($xpath));
        $this->assertSame(1, $xpath->query('//table[@id="tabel-bib-cadangan"][@data-tabel-klien]')->length);
        $this->assertSame(1, $xpath->query($kartu . '//form[@data-form-lepas][@data-konfirmasi]')->length);
        $this->assertSame(1, $xpath->query('//a[@id="pdf-cadangan-semua"]')->length);

        $this->kirimSebagaiAdmin(self::ALAMAT . '/bib/lepas', ['ku' => $ku, 'jumlah' => '1'])
            ->assertSessionHas('pesan_sukses');
        $this->assertSame(['2001', '2002'], $this->kolomBib($this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))));
        $this->assertSame(2, (int) $this->db->table('awalan_nomor_dada')->where('awalan', '2')->get()->getRow()->nomor_terakhir);
    }

    public function testTabelDanExcelKetigaTab(): void
    {
        $this->isiContoh();

        // BIB cadangan: satu dipakai pengganti, satu belum.
        $bib = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame(['2002', '2003'], $this->kolomBib($bib));
        $this->assertSame('dipakai', $bib->query('//tr[@data-bib="2002"]')->item(0)?->getAttribute('data-keadaan'));
        $this->assertStringContainsStringIgnoringCase('Dewi Karangan', $this->teks($bib, '//tr[@data-bib="2002"]'));
        $this->assertSame('belum', $bib->query('//tr[@data-bib="2003"]')->item(0)?->getAttribute('data-keadaan'));

        $lembar = $this->baca($this->bukaSebagaiAdmin(self::ALAMAT . '/bib/excel'))->getActiveSheet();
        $this->assertSame('No', $lembar->getCell('A1')->getValue());
        $this->assertSame(1, $lembar->getCell('A2')->getValue());
        $this->assertSame('2002', (string) $lembar->getCell('B2')->getValue());
        $this->assertSame(3, $lembar->getHighestRow());

        // Cadangan regu: anggota kelima Kangaroo Jump.
        $regu = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/regu'));
        $baris = $regu->query('//table[@id="tabel-cadangan-regu"][@data-tabel-klien]/tbody/tr');
        $this->assertSame(1, $baris->length);
        $this->assertStringContainsStringIgnoringCase('Kanga Karangan 5', (string) $baris->item(0)?->textContent);
        $this->assertSame(1, $regu->query('//*[@id="excel-cadangan-regu"]')->length);
        $this->assertSame(2, $this->baca($this->bukaSebagaiAdmin(self::ALAMAT . '/regu/excel'))->getActiveSheet()->getHighestRow());

        // Ganti atlet: tanda BIB dari cadangan.
        $ganti = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/ganti-atlet'));
        $baris = $ganti->query('//table[@id="tabel-ganti-atlet"][@data-tabel-klien]/tbody/tr');
        $this->assertSame(1, $baris->length);
        $this->assertStringContainsStringIgnoringCase('Dewi Karangan', (string) $baris->item(0)?->textContent);
        $this->assertSame(1, $ganti->query('//table[@id="tabel-ganti-atlet"]//td[@data-saring="Cadangan"]')->length);
        $lembar = $this->baca($this->bukaSebagaiAdmin(self::ALAMAT . '/ganti-atlet/excel'))->getActiveSheet();
        $this->assertSame(2, $lembar->getHighestRow());
        $this->assertContains('Ya', array_map('strval', $lembar->rangeToArray('A2:' . $lembar->getHighestColumn() . '2')[0]));
    }

    public function testCetakPdfDanZipHanyaYangBelumDipakai(): void
    {
        $this->isiContoh();
        (new BibCadangan())->tambah($this->idInduk['ku12'], 2);   // 3001, 3002

        $pdf = $this->bukaSebagaiAdmin(self::ALAMAT . '/bib/pdf?ku=' . $this->idInduk['ku10']);
        $pdf->assertOK();
        $this->assertStringStartsWith('attachment; filename="BIB_Cadangan_KU10', $pdf->response()->getHeaderLine('Content-Disposition'));
        $isi = (string) $pdf->response()->getBody();
        $this->assertStringStartsWith('%PDF', $isi);
        $this->assertSame(1, (int) preg_match_all('#/Type\s*/Page[^s]#', $isi), 'Satu BIB cadangan belum dipakai: satu halaman.');

        $semua = $this->bukaSebagaiAdmin(self::ALAMAT . '/bib/pdf?ku=semua');
        $this->assertStringStartsWith('attachment; filename="BIB_Cadangan_Semua', $semua->response()->getHeaderLine('Content-Disposition'));
        $this->assertSame(2, (int) preg_match_all('#/Type\s*/Page[^s]#', (string) $semua->response()->getBody()), 'Tiga BIB, dua per halaman.');

        $zip = $this->bacaZip($this->bukaSebagaiAdmin(self::ALAMAT . '/bib/zip?ku=semua'), 'BIB_Cadangan_Semua');
        $this->assertSame(['KU 10/2003.jpg', 'KU 12/3001.jpg', 'KU 12/3002.jpg'], array_keys($zip));
        $this->assertSame("\xFF\xD8", substr($zip['KU 10/2003.jpg'], 0, 2));

        $satu = $this->bacaZip($this->bukaSebagaiAdmin(self::ALAMAT . '/bib/zip?ku=' . $this->idInduk['ku12']), 'BIB_Cadangan_KU12');
        $this->assertSame(['3001.jpg', '3002.jpg'], array_keys($satu));

        $kosong = $this->bacaZip($this->bukaSebagaiAdmin(self::ALAMAT . '/bib/zip?ku=' . $this->idInduk['ku15']), 'BIB_Cadangan_KU15');
        $this->assertSame(['BACA.txt'], array_keys($kosong));

        $this->bukaSebagaiAdmin(self::ALAMAT . '/bib/contoh')->assertHeader('Content-Type', 'image/jpeg; charset=UTF-8');

        $this->expectException(PageNotFoundException::class);
        $this->bukaSebagaiAdmin(self::ALAMAT . '/bib/pdf?ku=99999');
    }

    public function testContohBibCadanganKecilDanDisimpanSementara(): void
    {
        $pola = WRITEPATH . 'cache/' . CadanganPenggantiController::BERKAS_CONTOH . '*.jpg';
        array_map('unlink', glob($pola) ?: []);

        try {
            // Halaman: gambar kecil dengan penanda memuat di belakangnya (K398 butir 7).
            $halaman = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
            $gambar  = $halaman->query('//img[@id="contoh-bib-cadangan"]')->item(0);
            $this->assertSame((string) CadanganPenggantiController::LEBAR_CONTOH, $gambar?->getAttribute('width'));
            $this->assertSame(1, $halaman->query('//*[@id="memuat-contoh-bib-cadangan"]')->length);

            $pertama = (string) $this->bukaSebagaiAdmin(self::ALAMAT . '/bib/contoh')->response()->getBody();
            $ukuran  = getimagesizefromstring($pertama);
            $this->assertSame([CadanganPenggantiController::LEBAR_CONTOH, IMAGETYPE_JPEG], [$ukuran[0] ?? null, $ukuran[2] ?? null]);

            $berkas = glob($pola) ?: [];
            $this->assertCount(1, $berkas, 'Contoh disimpan sementara di writable/cache.');
            $this->assertSame($pertama, (string) $this->bukaSebagaiAdmin(self::ALAMAT . '/bib/contoh')->response()->getBody());

            // Nomor contoh berubah (BIB cadangan pertama): berkas baru menggantikan yang lama.
            (new BibCadangan())->tambah($this->idInduk['ku10'], 1);
            $this->bukaSebagaiAdmin(self::ALAMAT . '/bib/contoh')->assertOK();
            $baru = glob($pola) ?: [];
            $this->assertCount(1, $baru);
            $this->assertNotSame($berkas, $baru);
        } finally {
            array_map('unlink', glob($pola) ?: []);
        }
    }

    public function testTataLetakCadanganTitikIsianTanpaNamaDanLabel(): void
    {
        $letak = GambarBib::tataLetak(['nomor_dada' => '2003', 'kelompok_umur' => 'KU 10', 'cadangan' => true], GambarBib::ukuranLogo(657, 682), GambarBib::huruf());

        $this->assertSame('2003', $letak['nomor']['teks']);
        $this->assertSame('', $letak['nama']['teks']);
        $this->assertSame([], $letak['sekolah']);
        $this->assertSame(['Nama', 'Sekolah'], array_column($letak['isian'], 'label'));
        [$nama, $sekolah] = $letak['isian'];
        $this->assertLessThan($sekolah['y'], $nama['y']);
        $this->assertGreaterThan($nama['x1'] + 50, $nama['x2'], 'Garis cukup panjang untuk ditulis tangan.');
        $this->assertLessThanOrEqual(GambarBib::KOTAK[2], $nama['x2']);
        $this->assertGreaterThan($letak['nomor']['dasar'], $nama['y'], 'Garis di bawah nomor.');
        $this->assertSame(['KU 10', '2003'], array_column($letak['tulisan'], 'teks'), 'Tanpa label Nama dan Sekolah.');
        $this->assertEqualsWithDelta(GambarBib::LEBAR_MM / 2, ($nama['x1'] + $nama['x2']) / 2, 0.01, 'Titik-titik rata tengah.');
        $titik = GambarBib::titikIsian($nama);
        $this->assertEqualsWithDelta($nama['x1'], $titik[0], 0.001);
        $this->assertEqualsWithDelta($nama['x2'], $titik[array_key_last($titik)], 0.001);
        $this->assertEqualsWithDelta(GambarBib::ISIAN_SELA, $titik[1] - $titik[0], 0.05);

        $biasa = GambarBib::tataLetak(['nomor_dada' => '2003', 'kelompok_umur' => 'KU 10', 'nama' => 'Ayu Karangan', 'sekolah' => 'SD Karangan'], GambarBib::ukuranLogo(657, 682), GambarBib::huruf());
        $this->assertSame([], $biasa['isian']);
        $this->assertSame('BIB_Cadangan_KU10.pdf', preg_replace('/_KU10_.*\.pdf$/', '_KU10.pdf', CetakBib::namaBerkasCadangan('KU 10', 'pdf')));
    }

    public function testHanyaUntukAdmin(): void
    {
        $get = [self::ALAMAT, self::ALAMAT . '/regu', self::ALAMAT . '/ganti-atlet', self::ALAMAT . '/bib/excel', self::ALAMAT . '/regu/excel', self::ALAMAT . '/ganti-atlet/excel', self::ALAMAT . '/bib/pdf', self::ALAMAT . '/bib/zip', self::ALAMAT . '/bib/contoh'];

        foreach ($get as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
            $this->bukaSebagaiAdmin($alamat, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
            $this->bukaSebagaiAdmin($alamat, UjiHalaman::SESI_WASIT)->assertRedirectTo(site_url('admin/wasit'));
        }

        foreach ([self::ALAMAT . '/bib/tambah', self::ALAMAT . '/bib/lepas'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat, 'post');
            $this->kirimSebagaiAdmin($alamat, ['ku' => $this->idInduk['ku10'], 'jumlah' => '1'], UjiHalaman::SESI_JURI)->assertStatus(403);
            $this->kirimSebagaiAdmin($alamat, ['ku' => $this->idInduk['ku10'], 'jumlah' => '1'], UjiHalaman::SESI_WASIT)->assertStatus(403);
            $this->assertTokenCsrfWajib($alamat, ['ku' => $this->idInduk['ku10'], 'jumlah' => '1']);
        }

        $this->assertSame(0, $this->db->table('bib_cadangan')->countAllResults());
    }

    /**
     * KU 10: atlet 2001 Lunas, cadangan 2002–2003, atlet 2001 diganti Dewi
     * (memakai 2002). Satu regu Kangaroo Jump lima orang (satu cadangan).
     */
    private function isiContoh(): void
    {
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nama' => 'Bima Karangan'])]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);
        (new BibCadangan())->tambah($this->idInduk['ku10'], 2);
        (new GantiAtlet())->ganti($p['id'], $p['atlet'][0], ['nama' => 'Dewi Karangan', 'nisn' => '9900199001', 'tanggal_lahir' => '2017-09-09'], 'Cedera lutut', 'Admin Uji', '2026-12-01');

        $tim = $this->timPanel('kanga', 5);
        foreach ($tim as $i => &$anggota) {
            $anggota['nama'] = 'Kanga Karangan ' . ($i + 1);
        }
        unset($anggota);
        $this->buatPendaftaranPanel(['status' => 'lunas', 'sekolah' => ['npsn' => '99999912', 'nama' => 'SD KARANGAN B'], 'atlet' => $tim]);
    }

    /**
     * @return list<string>
     */
    private function kolomBib(DOMXPath $xpath): array
    {
        $nomor = [];
        foreach ($xpath->query('//table[@id="tabel-bib-cadangan"]/tbody/tr') as $tr) {
            $nomor[] = $tr instanceof DOMElement ? $tr->getAttribute('data-bib') : '';
        }

        return $nomor;
    }

    private function teks(DOMXPath $xpath, string $kueri): string
    {
        return trim((string) $xpath->query($kueri)->item(0)?->textContent);
    }

    private function baca(TestResponse $hasil): Spreadsheet
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'cadangan') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            return IOFactory::load($berkas);
        } finally {
            @unlink($berkas);
        }
    }

    /**
     * @return array<string, string>
     */
    private function bacaZip(TestResponse $hasil, string $awalNama): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(UnduhanZipAlir::class, $tanggapan);
        $this->assertStringStartsWith('attachment; filename="' . $awalNama, $tanggapan->getHeaderLine('Content-Disposition'));
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'cadangan-zip');
        file_put_contents($berkas, (string) ob_get_clean());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($berkas, ZipArchive::CHECKCONS));
        $isi = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $isi[(string) $zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
        }

        $zip->close();
        @unlink($berkas);
        ksort($isi);

        return $isi;
    }
}
