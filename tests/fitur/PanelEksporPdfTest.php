<?php

use App\Controllers\Admin\AtletController;
use App\Libraries\Panel\EksporPdf;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Tabel admin yang dilengkapi di F12-08 (K203 butir 4 dan 5): PDF daftar
 * atlet, atlet ditolak, pendaftaran, dan sekolah yang mengikuti saringan yang sama
 * dengan Excel, saringan kabupaten/kota di daftar atlet, dan saringan jenis
 * kelamin, kelompok umur, serta urut keadaan di daftar atlet ditolak. Semua
 * nama dan NISN karangan.
 *
 * @internal
 */
final class PanelEksporPdfTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    /**
     * Dua pendaftaran: SD Kudus (Budi dan Siti, Menunggu) dan SMP Jepara (Dewi, Lunas).
     */
    private function isiContoh(): void
    {
        $this->buatPendaftaranPanel([
            'atlet' => [
                $this->atletPanel(['nama' => 'Budi Karangan', 'nisn' => '9900300001']),
                $this->atletPanel(['nama' => 'Siti Karangan', 'nisn' => '9900300002', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor' => ['lari60putri']]),
            ],
        ]);
        $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SMP KARANGAN JAYA', 'npsn' => '99999913', 'jenjang' => 'B', 'kabupaten' => 'Jepara'],
            'status'  => 'lunas',
            'atlet'   => [$this->atletPanel(['nama' => 'Dewi Karangan', 'nisn' => '9900300003', 'ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor' => ['lari80putri'], 'nomor_dada' => '4001'])],
        ]);
    }

    /**
     * @param array<string, string> $kueri
     *
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>}
     */
    private function json(string $alamat, array $kueri = []): array
    {
        $hasil = $this->bukaSebagaiAdmin($alamat . '?' . http_build_query($kueri + ['draw' => '1', 'length' => '100']));
        $hasil->assertOK();

        return json_decode($hasil->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function assertPdf(string $alamat, string $awalanBerkas): void
    {
        $tanggapan = $this->bukaSebagaiAdmin($alamat)->response();

        $this->assertSame(200, $tanggapan->getStatusCode(), $alamat);
        $this->assertSame('application/pdf', explode(';', $tanggapan->getHeaderLine('Content-Type'))[0], $alamat);
        $this->assertStringStartsWith('%PDF', (string) $tanggapan->getBody(), $alamat);
        $this->assertMatchesRegularExpression('/attachment; filename="' . preg_quote($awalanBerkas, '/') . '\d{8}(_\d{6})?\.pdf"/', $tanggapan->getHeaderLine('Content-Disposition'), $alamat);
    }

    public function testPdfHanyaUntukAdmin(): void
    {
        foreach (['admin/atlet/pdf', 'admin/atlet-ditolak/pdf', 'admin/pendaftaran/pdf', 'admin/sekolah/pdf'] as $alamat) {
            $hasil = $this->get($alamat);
            $hasil->assertRedirect();
            $this->assertStringNotContainsString('%PDF', (string) $hasil->response()->getBody(), $alamat);
        }
    }

    public function testTombolPdfMengikutiTabel(): void
    {
        foreach (['atlet' => 'atlet', 'atlet-ditolak' => 'atlet-ditolak', 'pendaftaran' => 'pendaftaran', 'sekolah' => 'sekolah'] as $alamat => $id) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/' . $alamat));
            $tabel = $xpath->query('//table[@id="tabel-' . $id . '"][@data-tabel-admin]')->item(0);
            $this->assertNotNull($tabel, $alamat);
            $this->assertSame('#pdf-' . $id, $tabel->getAttribute('data-pdf'), $alamat);
            $this->assertSame(site_url('admin/' . $alamat . '/pdf'), $xpath->query('//a[@id="pdf-' . $id . '"]')->item(0)?->getAttribute('href'), $alamat);
        }
    }

    public function testPdfSetiapTabelTerunduh(): void
    {
        $this->isiContoh();

        $this->assertPdf('admin/atlet/pdf?kabupaten=Jepara&status=lunas&cari=Dewi&urut=nama&arah=desc', 'Atlet_');
        $this->assertPdf('admin/atlet-ditolak/pdf?keadaan=belum', 'AtletDitolak_');
        $this->assertPdf('admin/pendaftaran/pdf?status=menunggu&jenjang=A', 'Pendaftaran_');
        $this->assertPdf('admin/sekolah/pdf?daftar=tidak&urut=pendaftaran&arah=desc', 'Sekolah_');
        // Tanpa baris yang cocok tetap menjadi PDF.
        $this->assertPdf('admin/atlet/pdf?cari=TidakAdaNamaIni', 'Atlet_');
    }

    public function testSaringanKabupatenDaftarAtlet(): void
    {
        $this->isiContoh();

        $this->assertSame(['Dewi Karangan'], array_column($this->json('admin/atlet/data', ['kabupaten' => 'Jepara'])['data'], 'nama'));
        $kudus = array_column($this->json('admin/atlet/data', ['kabupaten' => 'Kudus'])['data'], 'nama');
        sort($kudus);
        $this->assertSame(['Budi Karangan', 'Siti Karangan'], $kudus);
        // Nilai di luar daftar kabupaten diabaikan.
        $this->assertSame(3, $this->json('admin/atlet/data', ['kabupaten' => 'Kota Karangan'])['recordsFiltered']);

        $pilihan = [];

        foreach ($this->xpathDari($this->bukaSebagaiAdmin('admin/atlet'))->query('//select[@name="kabupaten"]/option') as $opsi) {
            $pilihan[] = $opsi->getAttribute('value');
        }

        $this->assertSame('', $pilihan[0]);
        $this->assertContains('Jepara', $pilihan);
        $this->assertContains('Kudus', $pilihan);
    }

    public function testIsiPdfAtletSamaDenganSaringan(): void
    {
        $this->isiContoh();
        $masukan = ['kabupaten' => 'Jepara', 'jenis_kelamin' => 'P', 'cari' => 'Karangan'];

        $html = EksporPdf::dariExcel(
            AtletController::lembarExcel($masukan),
            'Daftar Atlet',
            EksporPdf::teksSaringan(AtletController::tabel()->parameter($masukan), [
                'jenis_kelamin' => ['Jenis kelamin', ['L' => 'Putra', 'P' => 'Putri']],
                'kabupaten'     => ['Kabupaten/kota', null],
            ]),
        )->html(false);

        $this->assertStringContainsString('Dewi Karangan', $html);
        $this->assertStringNotContainsString('Siti Karangan', $html);
        $this->assertStringNotContainsString('Budi Karangan', $html);
        $this->assertStringContainsString('Saringan: Jenis kelamin Putri, Kabupaten/kota Jepara', $html);
        $this->assertStringContainsString('Pencarian: &quot;Karangan&quot;', $html);
        $this->assertStringContainsString('1 baris', $html);
    }

    public function testSaringanDanUrutAtletDitolak(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [
            $this->atletPanel(),
            $this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2016-05-01', 'nomor' => ['lari60putraKu12']]),
        ]]);
        $salah = (string) $p['atlet'][1];
        $this->kirimSebagaiAdmin('admin/pendaftaran/' . $p['id'] . '/tolak-atlet', ['atlet' => [$salah], 'alasan' => 'Tahun lahir 2016 masuk KU 10.']);

        $baris = $this->json('admin/atlet-ditolak/data')['data'];
        $this->assertCount(1, $baris);
        $ku = (string) $baris[0]['kelompok_umur'];

        $this->assertSame(1, $this->json('admin/atlet-ditolak/data', ['jenis_kelamin' => 'L'])['recordsFiltered']);
        $this->assertSame(0, $this->json('admin/atlet-ditolak/data', ['jenis_kelamin' => 'P'])['recordsFiltered']);
        $this->assertSame(1, $this->json('admin/atlet-ditolak/data', ['kelompok_umur' => $ku])['recordsFiltered']);
        $this->assertSame(0, $this->json('admin/atlet-ditolak/data', ['kelompok_umur' => 'KU Karangan'])['recordsFiltered']);

        // Kolom Keadaan kini bisa diurutkan; kunci urut yang tidak terdaftar diabaikan.
        $this->assertCount(1, $this->json('admin/atlet-ditolak/data', ['order' => [['column' => '0', 'dir' => 'desc']], 'columns' => [['data' => 'keadaan']]])['data']);
        $this->assertCount(1, $this->json('admin/atlet-ditolak/data', ['urut' => 'a.id; DROP TABLE atlet', 'arah' => 'desc'])['data']);

        $pilihan = [];

        foreach ($this->xpathDari($this->bukaSebagaiAdmin('admin/atlet-ditolak'))->query('//form[@id="saringan-atlet-ditolak"]//select') as $select) {
            $pilihan[] = $select->getAttribute('name');
        }

        $this->assertSame(['keadaan', 'jenis_kelamin', 'kelompok_umur'], $pilihan);
    }

    public function testHtmlPdfMenulisJenisKolomDanAmanDariHtml(): void
    {
        $kolom = [
            'nama'   => ['judul' => 'Nama', 'jenis' => 'teks'],
            'jumlah' => ['judul' => 'Jumlah', 'jenis' => 'angka'],
            'total'  => ['judul' => 'Total', 'jenis' => 'rupiah'],
        ];
        $html = (new EksporPdf('Daftar <Karangan>', $kolom, [
            ['nama' => 'SD <b>KARANGAN</b>', 'jumlah' => 1234, 'total' => 150000],
            ['nama' => 'SD KARANGAN DUA', 'jumlah' => null, 'total' => ''],
        ], ['Saringan: semua data']))->html(false);

        $this->assertStringContainsString('SD &lt;b&gt;KARANGAN&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>KARANGAN', $html);
        $this->assertStringContainsString('Daftar &lt;Karangan&gt;', $html);
        $this->assertStringContainsString('>1.234<', $html);
        $this->assertStringContainsString('Rp 150.000', $html);
        $this->assertStringContainsString('2 baris', $html);
        $this->assertStringNotContainsString('var:logo', $html);

        $kosong = (new EksporPdf('Daftar Karangan', $kolom, []))->html(true);
        $this->assertStringContainsString('Tidak ada data yang cocok dengan saringan ini.', $kosong);
        $this->assertStringContainsString('var:logo', $kosong);
    }

    public function testTabelPanjangDitulisPerPotongan(): void
    {
        // HTML lebih dari 1 MB melewati pcre.backtrack_limit mPDF bila ditulis sekaligus.
        $baris = [];

        for ($i = 1; $i <= EksporPdf::BARIS_PER_POTONGAN * 2 + 50; $i++) {
            $baris[] = ['npsn' => sprintf('99%06d', $i), 'nama' => 'SD KARANGAN NOMOR ' . $i . ' ' . str_repeat('PANJANG ', 200)];
        }

        $pdf = (new EksporPdf('Daftar Sekolah', [
            'npsn' => ['judul' => 'NPSN', 'jenis' => 'teks'],
            'nama' => ['judul' => 'Nama', 'jenis' => 'teks'],
        ], $baris))->pdf();

        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function testKeteranganSaringanDanNamaBerkas(): void
    {
        $label = [
            'status'    => ['Status', ['lunas' => 'Lunas']],
            'ku'        => ['Kelompok umur', static fn (string $id): string => 'KU ' . $id],
            'kabupaten' => ['Kabupaten/kota', null],
        ];

        $this->assertSame(['Saringan: semua data'], EksporPdf::teksSaringan(['cari' => '', 'saringan' => []], $label));
        $this->assertSame(
            ['Saringan: Status Lunas, Kelompok umur KU 10, Kabupaten/kota Kudus', 'Pencarian: "budi"'],
            EksporPdf::teksSaringan(['cari' => 'budi', 'saringan' => ['status' => 'lunas', 'ku' => '10', 'kabupaten' => 'Kudus', 'lain' => 'x']], $label),
        );

        $this->assertSame('Atlet_20261201.pdf', EksporPdf::namaBerkasSah('Atlet_20261201'));
        $this->assertSame('Atlet_20261201.pdf', EksporPdf::namaBerkasSah('Atlet_20261201.PDF'));
        $this->assertSame('Rekap_Atlet.pdf', EksporPdf::namaBerkasSah('Rekap "Atlet"/'));
        $this->assertSame('Data.pdf', EksporPdf::namaBerkasSah('  '));
    }
}
