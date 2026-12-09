<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Panel\Analitik;
use App\Libraries\Panel\AnalitikSaringan;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\GrafikSvg;
use App\Libraries\Panel\LaporanAkhirPdf;
use App\Libraries\Panel\MenuAdmin;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RingkasanSeri;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Laporan akhir panitia (F15-02, K260 butir 3): menu dan halaman admin,
 * angka sama dengan Rekap dan Analitik, susulan dihitung sebagai atlet tanpa
 * uang, juara dan klasemen hanya dari nomor terbit, PDF dan Excel, dan
 * hanya untuk admin.
 *
 * @internal
 */
final class LaporanAkhirTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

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

    public function testHalamanMenuDanTombolUnduh(): void
    {
        $hasil = $this->bukaSebagaiAdmin('admin/laporan-akhir');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $this->assertContains('admin/laporan-akhir', array_column(array_merge(...array_values(MenuAdmin::kelompok())), 'alamat'));
        $this->assertSame(1, $xpath->query('//nav[@data-menu-admin="samping"]//a[@aria-current="page"][@data-menu-tautan="admin/laporan-akhir"]')->length);
        $this->assertSame(site_url('admin/laporan-akhir/pdf'), $xpath->query('//*[@id="pdf-laporan-akhir"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/laporan-akhir/excel'), $xpath->query('//*[@id="excel-laporan-akhir"]')->item(0)?->getAttribute('href'));

        $bagian = $xpath->query('//section[@data-bagian="laporan"]')->item(0);
        $this->assertNotNull($bagian);
        $this->assertSame(site_url('admin/laporan-akhir/data'), $bagian->getAttribute('data-alamat'));
        $this->assertSame(0, $xpath->query('//*[@role="tablist"]')->length, 'Satu bagian, tanpa tab.');

        // Sakelar halaman Ringkasan mati secara bawaan; tautan Hasil Lengkap hanya bila ada hasil terbit.
        $this->assertSame(0, $xpath->query('//form[@action="' . site_url('admin/laporan-akhir/ringkasan') . '"]//input[@name="tampil_ringkasan"][@checked]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="tautan-hasil-lengkap"]')->length);

        $html = $hasil->getBody();
        $this->assertStringContainsString(aset('js/analitik.js'), $html);
        $this->assertSame(0, preg_match('/<[^>]+\son[a-z]+=|<[^>]+\sstyle=/i', (string) preg_replace('#<svg.*?</svg>#s', '', $html)), 'Tanpa atribut on…= atau style (CSP).');

        $this->siapkanJuara();
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/laporan-akhir'));
        $tautan = array_map(static fn ($a) => $a->nodeValue, iterator_to_array($xpath->query('//*[@id="tautan-hasil-lengkap"]//a/@href')));
        $this->assertContains(site_url('admin/hasil/buku/pdf'), $tautan, 'Buku Hasil PDF (F15-16).');
        $this->assertContains(site_url('hasil/lengkap'), $tautan, 'Halaman Hasil Lengkap (F15-15).');
    }

    public function testAngkaSamaDenganRekapDanAnalitik(): void
    {
        // Data uji memuat nomor yang belum selesai: klasemen difinalkan admin supaya juara umum tampil (F17-10, K337).
        setting('Klasemen.status', 'final');
        $this->siapkanJuara();
        // Menunggu: tidak dihitung.
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999917', 'nama' => 'SD KARANGAN MENUNGGU']]);

        $data = json_decode($this->bukaSebagaiAdmin('admin/laporan-akhir/data')->getJSON(), true);
        $this->assertSame('laporan', $data['bagian']);
        $r = $data['ringkas'];

        $rekap = new Rekap(db_connect());
        $atlet = $rekap->ringkasanAtlet('lunas');
        $this->assertSame($atlet['atlet'], $r['atlet']);
        $this->assertSame($atlet['putra'], $r['putra']);
        $this->assertSame($atlet['putri'], $r['putri']);
        $this->assertSame($atlet['entri'], $r['entri']);
        $this->assertSame(count($rekap->susun('sekolah', 'lunas')['baris']), $r['sekolah']);
        $this->assertSame(2, $r['pendaftaran'], 'Pendaftaran Menunggu tidak dihitung.');
        $this->assertSame(2, $r['sekolah']);

        $analitik = new Analitik(db_connect(), false);
        $hadir    = $analitik->data('kehadiran', new AnalitikSaringan())['tabel']['per_ku']['jumlah'];
        $this->assertSame((int) $hadir['ikut'], $r['hadir']);
        $this->assertSame(2, $r['hadir']);

        // Hanya Lari 60 m putra terbit; Frog Jump belum.
        $this->assertSame(1, $r['nomor_terbit']);
        $juara = $data['tabel']['juara']['baris'];
        $this->assertCount(count((new HasilLomba())->juara(true)), $juara);
        $this->assertCount(2, $juara);
        $this->assertSame([1], array_values(array_unique(array_map(static fn (array $b): int => (int) preg_match('/^Lari 60/', $b['nomor']), $juara))), 'Hanya nomor terbit.');
        $this->assertSame(['I', 'II'], array_column($juara, 'juara'));
        $this->assertSame(['SD KARANGAN MAJU', 'SD KARANGAN LAIN'], array_column($juara, 'sekolah'));
        $this->assertSame(2, $r['juara']);

        $klasemen = $data['tabel']['klasemen']['baris'];
        $this->assertSame('SD KARANGAN MAJU', $klasemen[0]['sekolah']);
        $this->assertSame(1, $klasemen[0]['emas']);
        $this->assertSame('SD KARANGAN MAJU', $data['juara_umum'][0]['juara'][0]['sekolah']);
        $this->assertSame(1, $data['juara_umum'][0]['juara'][0]['juara_umum']);

        // Semua grafik berjenis yang digambar analitik.js dan berjudul.
        foreach ($data['grafik'] as $kunci => $g) {
            $this->assertContains($g['jenis'], ['kolom', 'batang', 'donat', 'garis'], $kunci);
            $this->assertNotSame('', $g['judul'], $kunci);
        }
    }

    public function testSusulanDihitungSebagaiAtletTanpaUang(): void
    {
        $biasa = $this->buatPendaftaranPanel(['status' => 'lunas']);
        $this->buatPendaftaranPanel(['status' => 'lunas', 'sekolah' => ['npsn' => '99999916', 'nama' => 'SD KARANGAN SUSULAN'], 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra']])]]);
        $susulanId = (int) db_connect()->table('pendaftaran')->where('npsn', '99999916')->get()->getRow()->id;
        db_connect()->table('pendaftaran')->where('id', $susulanId)->update(['susulan' => 1]);

        $laporan = (new RingkasanSeri(db_connect(), false))->laporan(true);
        $r       = $laporan['ringkas'];

        $this->assertSame(1, $r['susulan']);
        $this->assertSame(2, $r['pendaftaran']);
        $this->assertSame(3, $r['atlet'], 'Atlet susulan ikut dihitung.');
        $this->assertSame($biasa['total'], $r['lunas'], 'Uang tanpa pendaftaran susulan.');
        $this->assertSame((new Rekap(db_connect()))->susun('keuangan')['jumlah']['lunas'] ?? $biasa['total'], $r['lunas']);
        $this->assertStringContainsString('1 pendaftaran susulan', array_column($laporan['angka'], 'keterangan', 'label')['Pendaftaran Lunas']);
    }

    public function testUnduhPdfDanExcel(): void
    {
        $this->siapkanJuara();

        $pdf = $this->bukaSebagaiAdmin('admin/laporan-akhir/pdf?kertas=f4');
        $pdf->assertOK();
        $this->assertSame('application/pdf', explode(';', $pdf->response()->getHeaderLine('Content-Type'))[0]);
        $this->assertStringContainsString('filename="LaporanAkhir', $pdf->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $pdf->response()->getBody());

        // HTML PDF memuat bagian utama dan grafik SVG untuk setiap grafik berdata.
        $laporan = (new RingkasanSeri(db_connect(), false))->laporan(true);
        $cetak   = new LaporanAkhirPdf($laporan);
        $html    = $cetak->html(false);
        foreach (['LAPORAN AKHIR', 'Juara per nomor', 'Juara umum', 'Keuangan', 'SD KARANGAN MAJU'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringNotContainsString('9900100', $html, 'Tanpa NISN.');
        foreach ($cetak->gambar() as $nama => $svg) {
            $this->assertStringStartsWith('<svg', $svg, $nama);
            $this->assertStringContainsString('var:' . $nama, $html);
        }
        $this->assertArrayHasKey('grafik_atlet_ku', $cetak->gambar());

        $excel = $this->bukaSebagaiAdmin('admin/laporan-akhir/excel');
        $excel->response()->buildHeaders();
        $this->assertStringStartsWith(EksporExcel::MIME, $excel->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('filename="Laporan_Akhir_', $excel->response()->getHeaderLine('Content-Disposition'));
        $buku = $this->baca($excel);
        $this->assertCount(count($laporan['tabel']), $buku->getSheetNames(), 'Satu sheet per tabel.');
        foreach (['Sekolah', 'Atlet per kelompok umur', 'Juara per nomor lomba', 'Klasemen juara umum'] as $lembar) {
            $this->assertContains($lembar, $buku->getSheetNames());
        }

        $satu = $this->baca($this->bukaSebagaiAdmin('admin/laporan-akhir/excel?tabel=juara'));
        $this->assertSame(['Juara per nomor lomba'], $satu->getSheetNames());

        $this->expectException(PageNotFoundException::class);
        $this->bukaSebagaiAdmin('admin/laporan-akhir/excel?tabel=tidak_ada');
    }

    public function testGrafikSvgKosongDanBerdata(): void
    {
        $this->assertNull(GrafikSvg::svg(['jenis' => 'kolom', 'judul' => 'X', 'kategori' => ['A'], 'seri' => [['nama' => 'A', 'data' => [0]]]]));

        foreach (['kolom', 'batang', 'donat', 'garis'] as $jenis) {
            $svg = GrafikSvg::svg(['jenis' => $jenis, 'judul' => 'X', 'kategori' => ['A <b>', 'B'], 'seri' => [['nama' => 'Putra', 'data' => [3, 5], 'warna' => 'biru']]]);
            $this->assertIsString($svg, $jenis);
            $this->assertNotFalse(simplexml_load_string($svg), $jenis . ': SVG sah.');
            $this->assertStringNotContainsString('<b>', $svg, 'Label di-escape.');
        }
    }

    public function testSakelarRingkasan(): void
    {
        $this->assertBelumMasukDialihkan('admin/laporan-akhir/ringkasan', 'post');

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/laporan-akhir/ringkasan', ['tampil_ringkasan' => '1']), 'admin/laporan-akhir#sakelar-ringkasan', 'Halaman Ringkasan sekarang tampil untuk umum.');
        $this->assertTrue((bool) setting('Ringkasan.tampil'));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/laporan-akhir'))->query('//*[@id="buka-ringkasan"]')->length);

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/laporan-akhir/ringkasan', []), 'admin/laporan-akhir#sakelar-ringkasan', 'Halaman Ringkasan disembunyikan.');
        $this->assertFalse((bool) setting('Ringkasan.tampil'));
    }

    public function testHanyaAdmin(): void
    {
        $alamat = ['admin/laporan-akhir', 'admin/laporan-akhir/data', 'admin/laporan-akhir/pdf', 'admin/laporan-akhir/excel'];

        foreach ($alamat as $satu) {
            $this->assertBelumMasukDialihkan($satu);
            $this->bukaSebagaiAdmin($satu, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
        }
    }

    /**
     * Dua sekolah SD Lunas; Final Lari 60 m putra (terbit) dan Frog Jump
     * putra (belum terbit). Kedua atlet putra ditandai Ikut.
     */
    private function siapkanJuara(): void
    {
        $a = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog']])]]);
        $b = $this->buatPendaftaranPanel(['status' => 'lunas', 'sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog']])]]);
        $this->db->table('atlet')->whereIn('id', [$a['atlet'][0], $b['atlet'][0]])->update(['ikut' => 1]);

        $hasil = new HasilLomba();

        foreach (['lari60putra' => ['9,50', '9,80'], 'frog' => ['5,00', '4,00']] as $kunci => [$pa, $pb]) {
            $babak = $hasil->tambahBabak($this->idInduk[$kunci], 'Final', true, 'semua')['id'];
            $id    = array_column($this->db->table('hasil')->where('babak_id', $babak)->get()->getResultArray(), 'id', 'atlet_id');
            $this->assertSame([], $hasil->simpanHasil($babak, [$id[$a['atlet'][0]] => ['prestasi' => $pa, 'peringkat' => '1'], $id[$b['atlet'][0]] => ['prestasi' => $pb, 'peringkat' => '2']]));
        }

        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['jenis_hasil' => 'jarak']);
        $hasil->terbitkan($this->idInduk['lari60putra'], true);
    }

    private function baca(TestResponse $hasil): Spreadsheet
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'laporan') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            return IOFactory::load($berkas);
        } finally {
            @unlink($berkas);
        }
    }
}
