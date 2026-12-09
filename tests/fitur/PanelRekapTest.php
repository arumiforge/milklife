<?php

use App\Controllers\Admin\DasborController;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RekapPdf;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Rekap panitia dan angka dasbor (F6-06): `admin/rekap/<jenis>` beserta
 * JSON, Excel, dan PDF-nya, dengan saringan status (K60). Semua nama, NISN,
 * dan NPSN karangan.
 *
 * @internal
 */
final class PanelRekapTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    /**
     * @var list<string>
     */
    private array $berkasSementara = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();

        foreach ($this->berkasSementara as $berkas) {
            if (is_file($berkas)) {
                unlink($berkas);
            }
        }

        parent::tearDown();
    }

    /**
     * Empat pendaftaran karangan dari dua sekolah:
     * - A (SD MAJU, Menunggu): Budi putra KU 10 (Lari 60 m, Frog Jump), Siti putri KU 10 (Lari 60 m);
     * - B (SMP JAYA, Lunas): Dewi putri KU 15 bernomor dada 4001;
     * - C (SD MAJU susulan, Lunas): tim Kanga's Escape 4 putra;
     * - D (SD MAJU susulan, Menunggu): 1 putra tambahan tim Kanga's Escape tanpa biaya tim.
     *
     * @return array<string, array<string, mixed>>
     */
    private function isiContoh(): array
    {
        return [
            'a' => $this->buatPendaftaranPanel([
                'atlet' => [
                    $this->atletPanel(['nama' => 'Budi Karangan', 'nomor' => ['lari60putra', 'frog']]),
                    $this->atletPanel(['nama' => 'Siti Karangan', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor' => ['lari60putri']]),
                ],
            ]),
            'b' => $this->buatPendaftaranPanel([
                'sekolah' => ['nama' => 'SMP KARANGAN JAYA', 'npsn' => '99999913', 'jenjang' => 'B', 'kabupaten' => 'Jepara'],
                'status'  => 'lunas',
                'atlet'   => [$this->atletPanel(['nama' => 'Dewi Karangan', 'ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor' => ['lari80putri'], 'nomor_dada' => '4001'])],
            ]),
            'c' => $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => $this->timPanel('kanga', 4)]),
            'd' => $this->buatPendaftaranPanel(['atlet' => $this->timPanel('kanga', 1), 'susulan' => ['kanga']]),
        ];
    }

    /**
     * @return array{kolom: array<string, mixed>, baris: list<array<string, mixed>>, jumlah: array<string, mixed>|null}
     */
    private function data(string $jenis, string $status = ''): array
    {
        $hasil = $this->bukaSebagaiAdmin("admin/rekap/{$jenis}/data" . ($status === '' ? '' : '?status=' . $status));
        $hasil->assertOK();

        return json_decode($hasil->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * JSON tabel halaman rekap (F12-07): bentuk DataTables ditambah `jumlah`.
     *
     * @param array<string, mixed> $kueri
     *
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>, jumlah: array<string, mixed>|null}
     */
    private function tabel(string $jenis, array $kueri = []): array
    {
        $hasil = $this->bukaSebagaiAdmin("admin/rekap/{$jenis}/tabel/data?" . http_build_query($kueri + ['draw' => 1]));
        $hasil->assertOK();

        return json_decode($hasil->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Isi lembar Excel sebagai larik baris (baris pertama judul).
     *
     * @return list<list<mixed>>
     */
    private function bacaExcel(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);

        ob_start();
        $tanggapan->sendBody();
        $isi = (string) ob_get_clean();

        $berkas = tempnam(sys_get_temp_dir(), 'milklife-rekap-') . '.xlsx';
        file_put_contents($berkas, $isi);
        $this->berkasSementara[] = $berkas;

        $buku = IOFactory::load($berkas);

        try {
            return $buku->getActiveSheet()->toArray(null, false, false, false);
        } finally {
            $buku->disconnectWorksheets();
        }
    }

    // ---------------------------------------------------------------
    // Angka tiap rekap
    // ---------------------------------------------------------------

    public function testPesertaPerNomorLombaDenganSaringanStatus(): void
    {
        $this->isiContoh();

        $semua = $this->data('nomor-lomba');
        $this->assertSame(['kelompok_umur', 'nomor_lomba', 'nomor_dada', 'nama', 'nisn', 'nama_sekolah', 'kabupaten', 'status'], array_keys($semua['kolom']));
        $this->assertCount(9, $semua['baris']);
        $this->assertNull($semua['jumlah']);

        // Urut kelompok umur lalu nomor: KU 15 paling akhir.
        $dewi = end($semua['baris']);
        $this->assertSame(['KU 15', 'Lari 80 m putri', '4001', 'Dewi Karangan', 'SMP KARANGAN JAYA', 'Jepara', 'Lunas'], [
            $dewi['kelompok_umur'], $dewi['nomor_lomba'], $dewi['nomor_dada'], $dewi['nama'], $dewi['nama_sekolah'], $dewi['kabupaten'], $dewi['status'],
        ]);

        $this->assertCount(5, $this->data('nomor-lomba', 'lunas')['baris']);
        $this->assertCount(4, $this->data('nomor-lomba', 'menunggu')['baris']);
        $this->assertSame(['Menunggu'], array_values(array_unique(array_column($this->data('nomor-lomba', 'menunggu')['baris'], 'status'))));

        // Status lain berarti semua.
        $this->assertCount(9, $this->data('nomor-lomba', 'lain')['baris']);
    }

    public function testTimBereguMenggabungAnggotaSusulanSekolahYangSama(): void
    {
        $this->isiContoh();

        $semua = $this->data('tim-beregu')['baris'];
        $this->assertCount(1, $semua);
        $this->assertSame('SD KARANGAN MAJU', $semua[0]['nama_sekolah']);
        $this->assertSame("Kanga's Escape putra", $semua[0]['nomor_lomba']);
        $this->assertSame(5, (int) $semua[0]['jumlah_anggota']);

        $this->assertSame(4, (int) $this->data('tim-beregu', 'lunas')['baris'][0]['jumlah_anggota']);
        $this->assertSame(1, (int) $this->data('tim-beregu', 'menunggu')['baris'][0]['jumlah_anggota']);
    }

    public function testPerSekolah(): void
    {
        $c = $this->isiContoh();

        $rekap = $this->data('sekolah');
        $baris = array_column($rekap['baris'], null, 'nama_sekolah');

        $this->assertSame(['SD KARANGAN MAJU', 'SMP KARANGAN JAYA'], array_keys($baris));
        $maju = $baris['SD KARANGAN MAJU'];
        $this->assertSame(['99999911', 'SD/MI', 3, 7, 1, $c['a']['total'] + $c['c']['total'] + $c['d']['total']], [
            $maju['npsn'], $maju['jenjang'], (int) $maju['jumlah_pendaftaran'], (int) $maju['jumlah_atlet'], $maju['jumlah_tim'], (int) $maju['tagihan'],
        ]);
        $this->assertSame(0, $baris['SMP KARANGAN JAYA']['jumlah_tim']);

        $total = $c['a']['total'] + $c['b']['total'] + $c['c']['total'] + $c['d']['total'];
        $this->assertSame(['npsn' => 'Jumlah', 'jumlah_pendaftaran' => 4, 'jumlah_atlet' => 8, 'jumlah_tim' => 1, 'tagihan' => $total], $rekap['jumlah']);

        $lunas = $this->data('sekolah', 'lunas');
        $this->assertSame(['jumlah_pendaftaran' => 2, 'jumlah_atlet' => 5, 'jumlah_tim' => 1, 'tagihan' => $c['b']['total'] + $c['c']['total']], array_slice($lunas['jumlah'], 1));
    }

    public function testPerKelompokUmur(): void
    {
        $this->isiContoh();

        $rekap = $this->data('kelompok-umur');
        $angka = static fn (array $rekap): array => array_map(
            static fn (array $b): array => [(int) $b['putra'], (int) $b['putri'], $b['jumlah_atlet'], (int) $b['tim']],
            array_column($rekap['baris'], null, 'nama'),
        );

        $this->assertSame(['KU 10' => [6, 1, 7, 1], 'KU 12' => [0, 0, 0, 0], 'KU 15' => [0, 1, 1, 0]], $angka($rekap));
        // Entri nomor lomba (F12-07): Budi 2 nomor, Siti 1, Dewi 1, lima anggota Kanga's Escape 1.
        $this->assertSame(['KU 10' => 8, 'KU 12' => 0, 'KU 15' => 1], array_map(static fn (array $b): int => (int) $b['entri_nomor'], array_column($rekap['baris'], null, 'nama')));
        $this->assertSame(['nama' => 'Jumlah', 'putra' => 6, 'putri' => 2, 'jumlah_atlet' => 8, 'entri_nomor' => 9, 'tim' => 1], $rekap['jumlah']);
        $this->assertSame(['KU 10' => [4, 0, 4, 1], 'KU 12' => [0, 0, 0, 0], 'KU 15' => [0, 1, 1, 0]], $angka($this->data('kelompok-umur', 'lunas')));
        $this->assertSame(['KU 10' => [2, 1, 3, 1], 'KU 12' => [0, 0, 0, 0], 'KU 15' => [0, 0, 0, 0]], $angka($this->data('kelompok-umur', 'menunggu')));
    }

    public function testKeuanganSelaluMemuatKeduaStatus(): void
    {
        $c = $this->isiContoh();

        $rekap = $this->data('keuangan');
        $this->assertSame([$c['a']['id_pendaftaran'], $c['b']['id_pendaftaran'], $c['c']['id_pendaftaran'], $c['d']['id_pendaftaran']], array_column($rekap['baris'], 'id_pendaftaran'));

        $lunas = $c['b']['total'] + $c['c']['total'];
        $belum = $c['a']['total'] + $c['d']['total'];
        $this->assertSame($lunas + $belum, $rekap['jumlah']['total']);
        $this->assertSame($lunas, $rekap['jumlah']['lunas']);
        $this->assertSame($belum, $rekap['jumlah']['belum']);
        $this->assertSame(['Menunggu', 'Lunas', 'Lunas', 'Menunggu'], array_column($rekap['baris'], 'status'));

        // Saringan status tidak berlaku untuk keuangan.
        $this->assertSame($rekap, $this->data('keuangan', 'lunas'));
    }

    public function testAtletUnikPerSekolahMenghitungSatuAtletSekali(): void
    {
        $this->isiContoh();
        $ku10 = 'ku_' . $this->idInduk['ku10'];
        $ku15 = 'ku_' . $this->idInduk['ku15'];

        $rekap = $this->data('atlet-unik');
        $this->assertSame(['npsn', 'nama_sekolah', 'jenjang', 'kabupaten', 'atlet', 'putra', 'putri'], array_slice(array_keys($rekap['kolom']), 0, 7));
        $this->assertSame('entri_nomor', array_key_last($rekap['kolom']));
        $this->assertSame(Rekap::CATATAN_ATLET_UNIK, $rekap['catatan']);

        // Budi ikut dua nomor tetapi dihitung satu atlet; entri nomornya tetap dua.
        $baris = array_column($rekap['baris'], null, 'nama_sekolah');
        $maju  = $baris['SD KARANGAN MAJU'];
        $this->assertSame([7, 6, 1, 7, 0, 8], [$maju['atlet'], $maju['putra'], $maju['putri'], $maju[$ku10], $maju[$ku15], $maju['entri_nomor']]);
        $this->assertSame('SD/MI', $maju['jenjang']);
        $jaya = $baris['SMP KARANGAN JAYA'];
        $this->assertSame([1, 0, 1, 1, 1], [$jaya['atlet'], $jaya['putra'], $jaya['putri'], $jaya[$ku15], $jaya['entri_nomor']]);
        $this->assertSame(['npsn' => 'Jumlah', 'atlet' => 8, 'putra' => 6, 'putri' => 2], array_slice($rekap['jumlah'], 0, 4));
        $this->assertSame(9, $rekap['jumlah']['entri_nomor']);

        // Saringan status dan saringan lain.
        $this->assertSame([4, 1], array_column($this->data('atlet-unik', 'lunas')['baris'], 'atlet'));
        $putri = $this->bukaSebagaiAdmin('admin/rekap/atlet-unik/data?jenis_kelamin=P')->getJSON();
        $this->assertSame([1, 1], array_column(json_decode($putri, true)['baris'], 'atlet'));
        $jepara = json_decode($this->bukaSebagaiAdmin('admin/rekap/atlet-unik/data?kabupaten=Jepara')->getJSON(), true);
        $this->assertSame(['SMP KARANGAN JAYA'], array_column($jepara['baris'], 'nama_sekolah'));
        $ku = json_decode($this->bukaSebagaiAdmin('admin/rekap/atlet-unik/data?ku=' . $this->idInduk['ku15'])->getJSON(), true);
        $this->assertSame(['SMP KARANGAN JAYA'], array_column($ku['baris'], 'nama_sekolah'));

        // Saringan yang tidak sah diabaikan.
        $this->assertCount(2, json_decode($this->bukaSebagaiAdmin('admin/rekap/atlet-unik/data?jenis_kelamin=X&ku=abc&jenjang=Z')->getJSON(), true)['baris']);
    }

    public function testRingkasanAtletUnikMembedakanEntriNomor(): void
    {
        $this->isiContoh();

        $semua = (new Rekap())->ringkasanAtlet();
        $this->assertSame([8, 6, 2, 9], [$semua['atlet'], $semua['putra'], $semua['putri'], $semua['entri']]);
        $perKu = array_column($semua['per_ku'], null, 'nama');
        $this->assertSame(['nama' => 'KU 10', 'putra' => 6, 'putri' => 1, 'atlet' => 7, 'entri' => 8], $perKu['KU 10']);
        $this->assertSame(1, $perKu['KU 15']['atlet']);

        $lunas = (new Rekap())->ringkasanAtlet('lunas');
        $this->assertSame([5, 4, 1, 5], [$lunas['atlet'], $lunas['putra'], $lunas['putri'], $lunas['entri']]);

        // Halaman rekap menampilkan kartunya menurut saringan status.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap/sekolah?status=lunas'));
        $this->assertSame('5', trim($xpath->query('//*[@id="ringkasan-atlet"]//*[@data-atlet-unik="atlet"]//*[@data-nilai]')->item(0)->textContent));
        $this->assertSame('5', trim($xpath->query('//*[@id="ringkasan-atlet"]//*[@data-atlet-unik="entri"]//*[@data-nilai]')->item(0)->textContent));
        $this->assertSame(1, $xpath->query('//ul[@id="jenis-rekap"]//a[contains(., "Atlet Unik")]')->length);
    }

    public function testTabelRekapBerhalamanDicariDiurutkanDanBerjumlah(): void
    {
        $this->isiContoh();

        // Halaman: 4 baris pertama dari 9; nomor kolom DataTables dipetakan lewat columns[n][data].
        $halaman = $this->tabel('nomor-lomba', ['start' => 0, 'length' => 4]);
        $this->assertSame([1, 9, 9], [$halaman['draw'], $halaman['recordsTotal'], $halaman['recordsFiltered']]);
        $this->assertCount(4, $halaman['data']);
        $this->assertNull($halaman['jumlah']);
        $this->assertCount(1, $this->tabel('nomor-lomba', ['start' => 8, 'length' => 4])['data']);

        // Pencarian di kolom teks.
        $dewi = $this->tabel('nomor-lomba', ['search' => ['value' => 'dewi']]);
        $this->assertSame([9, 1], [$dewi['recordsTotal'], $dewi['recordsFiltered']]);
        $this->assertSame('Dewi Karangan', $dewi['data'][0]['nama']);

        // Urut per kolom: teks alami, angka sebagai bilangan, nilai kosong di belakang.
        $urut = static fn (string $kolom, string $arah): array => ['order' => [['column' => 1, 'dir' => $arah]], 'columns' => [['data' => null], ['data' => $kolom]]];
        $this->assertSame(['SD KARANGAN MAJU', 'SMP KARANGAN JAYA'], array_column($this->tabel('sekolah', $urut('nama_sekolah', 'asc'))['data'], 'nama_sekolah'));
        $this->assertSame(['SD KARANGAN MAJU', 'SMP KARANGAN JAYA'], array_column($this->tabel('sekolah', $urut('jumlah_atlet', 'desc'))['data'], 'nama_sekolah'));
        $this->assertSame(['SMP KARANGAN JAYA', 'SD KARANGAN MAJU'], array_column($this->tabel('sekolah', $urut('jumlah_atlet', 'asc'))['data'], 'nama_sekolah'));
        $nomorDada = array_column($this->tabel('nomor-lomba', $urut('nomor_dada', 'desc'))['data'], 'nomor_dada');
        $this->assertSame('4001', $nomorDada[0]);
        // Kunci urut yang tidak dikenal diabaikan: urutan asli rekap.
        $this->assertSame(['SD KARANGAN MAJU', 'SMP KARANGAN JAYA'], array_column($this->tabel('sekolah', $urut('tidak_ada', 'desc'))['data'], 'nama_sekolah'));

        // Baris jumlah mengikuti pencarian dan saringan, bukan hanya halaman ini.
        $jaya = $this->tabel('sekolah', ['search' => ['value' => 'jaya']]);
        $this->assertSame(['npsn' => 'Jumlah', 'jumlah_pendaftaran' => 1, 'jumlah_atlet' => 1, 'jumlah_tim' => 0], array_slice($jaya['jumlah'], 0, 4));
        $this->assertSame(8, $this->tabel('sekolah', ['length' => 1])['jumlah']['jumlah_atlet']);
        $this->assertSame(1, $this->tabel('atlet-unik', ['kabupaten' => 'Jepara'])['jumlah']['atlet']);
        $this->assertNull($this->tabel('sekolah', ['search' => ['value' => 'tidak ada sekolah ini']])['jumlah']);
    }

    public function testExcelDanPdfMengikutiSaringanPencarianDanUrutan(): void
    {
        $this->isiContoh();

        // Excel: saringan kabupaten, lalu baris jumlah dihitung ulang dari baris yang tersisa.
        $baris = $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap/atlet-unik/excel?kabupaten=Jepara'));
        $this->assertCount(3, $baris);
        $this->assertSame(['SMP KARANGAN JAYA', 'Jumlah'], [$baris[1][1], $baris[2][0]]);
        $this->assertSame(1, (int) $baris[2][4]);

        // Excel: pencarian dan urutan bentuk pendek, tanpa batas halaman.
        $baris = $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap/nomor-lomba/excel?cari=karangan&urut=nama&arah=desc'));
        $this->assertCount(10, $baris);
        $this->assertSame('Siti Karangan', $baris[1][3]);
        $this->assertCount(2, $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap/nomor-lomba/excel?cari=Dewi')));

        // PDF: tetap PDF dengan saringan; kepala menyebut saringan dan pencarian.
        $tanggapan = $this->bukaSebagaiAdmin('admin/rekap/atlet-unik/pdf?kabupaten=Jepara&cari=JAYA')->response();
        $this->assertStringStartsWith('%PDF', (string) $tanggapan->getBody());

        $html = (new RekapPdf('atlet-unik', null, (new Rekap())->susun('atlet-unik'), ['Kabupaten: Jepara', 'Pencarian: "JAYA"']))->html(false);
        $this->assertStringContainsString('Rekap Atlet Unik', $html);
        $this->assertStringContainsString('Status: Semua status · Kabupaten: Jepara · Pencarian: &quot;JAYA&quot; · Dicetak', $html);
        $this->assertStringContainsString(esc(Rekap::CATATAN_ATLET_UNIK), $html);
        $this->assertStringContainsString('Entri nomor lomba', $html);
    }

    // ---------------------------------------------------------------
    // Halaman, Excel, PDF
    // ---------------------------------------------------------------

    public function testHalamanMenampilkanTabSaringanTabelDanUnduhan(): void
    {
        $this->isiContoh();

        $hasil = $this->bukaSebagaiAdmin('admin/rekap?status=lunas');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        // Tanpa jenis: rekap peserta per nomor lomba. Baris tabel diambil peramban dari JSON sisi server (F12-07).
        $this->assertSame('Peserta per Nomor Lomba', trim($xpath->query('//ul[@id="jenis-rekap"]//a[@aria-current="page"]')->item(0)->textContent));
        $tabel = $xpath->query('//table[@id="tabel-rekap"][@data-tabel-admin]')->item(0);
        $this->assertSame(site_url('admin/rekap/nomor-lomba/tabel/data'), $tabel?->getAttribute('data-alamat'));
        $this->assertSame('lunas', $xpath->query('//form[@id="saringan-rekap"]//input[@type="hidden"][@name="status"]')->item(0)?->getAttribute('value'));
        $this->assertSame(['kabupaten', 'jenjang', 'ku', 'nomor', 'jenis_kelamin'], array_map(
            static fn (DOMNode $s): string => $s->getAttribute('name'),
            iterator_to_array($xpath->query('//form[@id="saringan-rekap"]//select')),
        ));
        $this->assertSame(5, $this->tabel('nomor-lomba', ['status' => 'lunas'])['recordsTotal']);
        $this->assertSame('Lunas', trim($xpath->query('//nav[@id="saringan-status"]//a[@aria-current="page"]')->item(0)->textContent));
        $this->assertSame(site_url('admin/rekap/nomor-lomba/excel') . '?status=lunas', $xpath->query('//a[@id="excel-rekap"]')->item(0)->getAttribute('href'));
        $this->assertSame(site_url('admin/rekap/nomor-lomba/pdf') . '?status=lunas', $xpath->query('//a[@id="pdf-rekap"]')->item(0)->getAttribute('href'));
        $this->assertSame(site_url('admin/rekap/sekolah') . '?status=lunas', $xpath->query('//ul[@id="jenis-rekap"]//a[contains(., "Per Sekolah")]')->item(0)->getAttribute('href'));

        // Keuangan: tanpa saringan, dengan baris jumlah.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap/keuangan?status=lunas'));
        $this->assertSame(0, $xpath->query('//nav[@id="saringan-status"]')->length);
        $this->assertSame(1, $xpath->query('//p[@id="keterangan-status"]')->length);
        $this->assertSame(1, $xpath->query('//table[@id="tabel-rekap"]/tfoot[@data-jumlah]/tr/td[@data-kolom="total"][@data-bentuk="rupiah"]')->length);
        $keuangan = $this->tabel('keuangan', ['status' => 'lunas']);
        $this->assertSame(4, $keuangan['recordsTotal']);
        $this->assertSame('Jumlah', $keuangan['jumlah']['id_pendaftaran']);
        $this->assertSame(site_url('admin/rekap/keuangan/excel'), $xpath->query('//a[@id="excel-rekap"]')->item(0)->getAttribute('href'));
    }

    public function testExcelMengikutiSaringanDanTerbacaUlang(): void
    {
        $c = $this->isiContoh();

        $hasil = $this->bukaSebagaiAdmin('admin/rekap/nomor-lomba/excel?status=lunas');
        $unduhan = $hasil->response();
        $unduhan->buildHeaders();
        $this->assertStringContainsString('filename="RekapNomorLombaLunas_', $unduhan->getHeaderLine('Content-Disposition'));
        $baris = $this->bacaExcel($hasil);
        $this->assertSame(['Kelompok umur', 'Nomor lomba', 'BIB', 'Nama', 'NISN', 'Sekolah', 'Kabupaten', 'Status'], $baris[0]);
        $this->assertCount(6, $baris);

        // Baris jumlah ikut di akhir, rupiah tetap angka.
        $baris = $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap/sekolah/excel'));
        $this->assertCount(4, $baris);
        $this->assertSame('Jumlah', end($baris)[0]);
        $this->assertSame($c['a']['total'] + $c['b']['total'] + $c['c']['total'] + $c['d']['total'], (int) end($baris)[7]);
    }

    public function testRekapGabunganSatuBerkasBanyakSheet(): void
    {
        $this->isiContoh();

        $hasil   = $this->bukaSebagaiAdmin('admin/rekap/gabungan/excel');
        $unduhan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $unduhan);
        $unduhan->buildHeaders();
        $this->assertStringContainsString('filename="Rekap_Gabungan_', $unduhan->getHeaderLine('Content-Disposition'));

        ob_start();
        $unduhan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-rekap-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());
        $this->berkasSementara[] = $berkas;

        $buku = IOFactory::load($berkas);
        $this->assertSame(
            ['Pendaftaran', 'Atlet', 'Peserta per Nomor Lomba', 'Atlet Unik', 'Tim Beregu', 'Per Sekolah', 'Per Kelompok Umur', 'Keuangan', 'Tim Tanpa Pembayar'],
            $buku->getSheetNames(),
        );
        // Lembar pendaftaran berisi semua pendaftaran contoh (judul + 4 baris), tanpa saringan status.
        $this->assertSame(5, $buku->getSheetByName('Pendaftaran')->getHighestRow());
        $buku->disconnectWorksheets();

        // Halaman rekap menautkannya.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap'));
        $this->assertSame(site_url('admin/rekap/gabungan/excel'), $xpath->query('//a[@id="excel-gabungan"]')->item(0)?->getAttribute('href'));
    }

    public function testPdfSetiapRekap(): void
    {
        $this->isiContoh();
        setting('Acara.nama', 'MilkLife Athletics Challenge');
        setting('Acara.tahun', '2026');

        foreach (array_keys(Rekap::JENIS) as $jenis) {
            $tanggapan = $this->bukaSebagaiAdmin("admin/rekap/{$jenis}/pdf?status=menunggu")->response();

            $this->assertSame('application/pdf', explode(';', $tanggapan->getHeaderLine('Content-Type'))[0], $jenis);
            $this->assertStringStartsWith('%PDF', (string) $tanggapan->getBody(), $jenis);
        }

        $this->assertStringContainsString(
            'filename="RekapKelompokUmur_MilkLifeAthleticsChallenge_2026.pdf"',
            $this->bukaSebagaiAdmin('admin/rekap/kelompok-umur/pdf')->response()->getHeaderLine('Content-Disposition'),
        );
    }

    public function testKeadaanKosong(): void
    {
        $hasil = $this->bukaSebagaiAdmin('admin/rekap/nomor-lomba');
        $hasil->assertOK();
        $hasil->assertSee('Belum ada pendaftaran. Rekap terisi setelah sekolah mendaftar lewat halaman Pendaftaran.');

        $this->bukaSebagaiAdmin('admin/rekap/sekolah?status=lunas')->assertSee('Belum ada data berstatus Lunas. Pilih Semua untuk melihat seluruh pendaftaran.');

        $this->assertSame([], $this->data('keuangan')['baris']);
        $this->assertNull($this->data('keuangan')['jumlah']);
        $this->assertCount(1, $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap/tim-beregu/excel')));
        $this->assertStringStartsWith('%PDF', (string) $this->bukaSebagaiAdmin('admin/rekap/keuangan/pdf')->response()->getBody());
    }

    // ---------------------------------------------------------------
    // Dasbor
    // ---------------------------------------------------------------

    public function testDasborMenampilkanAngka(): void
    {
        $c = $this->isiContoh();

        $hasil = $this->bukaSebagaiAdmin('admin/dasbor');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $angka = [];

        foreach ($xpath->query('//*[@id="angka-pendaftaran"]//*[@data-angka]') as $kartu) {
            $angka[$kartu->getAttribute('data-angka')] = trim($xpath->query('.//*[@data-nilai]', $kartu)->item(0)->textContent);
        }

        $lunas = $c['b']['total'] + $c['c']['total'];
        $belum = $c['a']['total'] + $c['d']['total'];
        $this->assertSame([
            'pendaftaran' => '4',
            'atlet'       => '8',
            'sekolah'     => '2',
            'tim'         => '1',
            'tagihan'     => rupiah($lunas + $belum),
            'lunas'       => rupiah($lunas),
            'belum'       => rupiah($belum),
        ], $angka);

        // Keadaan kosong pendaftaran hanya bila belum ada pendaftaran.
        $hasil->assertDontSee('Belum ada pendaftaran');

        // Kartu tambahan (K102).
        $tambahan = [];

        foreach ($xpath->query('//*[@id="angka-tambahan"]//*[@data-tambahan]') as $kartu) {
            $tambahan[$kartu->getAttribute('data-tambahan')] = trim($xpath->query('.//*[@data-nilai]', $kartu)->item(0)->textContent);
        }
        $this->assertSame('2', $tambahan['pendaftaran_lunas']);
        $this->assertSame('2', $tambahan['pendaftaran_menunggu']);
        // F13-07: atlet putra/putri dan BIB terbit tidak diulang di Angka lain (ada di Atlet unik dan Persiapan lomba).
        $this->assertArrayNotHasKey('atlet_putra', $tambahan);
        $this->assertArrayNotHasKey('nomor_dada', $tambahan);
        $this->assertSame(0, $xpath->query('//details[@id="angka-tambahan"][@open]')->length, 'Angka lain terlipat bila tidak ada bukti bayar yang perlu diperiksa.');

        // F13-13: grafik pindah ke Analitik; dasbor hanya kartu ringkasan dan tautan Lihat analitik.
        $this->assertSame(0, $xpath->query('//*[@id="grafik-dasbor"] | //*[@id="data-grafik-dasbor"] | //*[@data-grafik]')->length);
        $this->assertStringNotContainsString('apexcharts', $hasil->getBody());
        $this->assertSame(site_url('admin/analitik'), $xpath->query('//a[@id="tautan-analitik"]')->item(0)?->getAttribute('href'));
    }

    public function testDasborAtletUnikDanPersiapanLomba(): void
    {
        $this->isiContoh();

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        $nilai = static fn (string $jalur): string => trim((string) $xpath->query($jalur)->item(0)?->textContent);

        // Atlet unik dibedakan dari entri nomor lomba (K203), semua dan Lunas.
        $this->assertSame('8', $nilai('//*[@id="atlet-unik"]//*[@data-atlet-unik="atlet"]//*[@data-nilai]'));
        $this->assertSame('5 dari pendaftaran Lunas', $nilai('//*[@id="atlet-unik"]//*[@data-atlet-unik="atlet"]//*[@data-lunas]'));
        $this->assertSame('9', $nilai('//*[@id="atlet-unik"]//*[@data-atlet-unik="entri"]//*[@data-nilai]'));
        $this->assertSame('Atlet unik', $nilai('//*[@data-angka="atlet"]/div/p[1]'));
        $this->assertSame('9 entri nomor lomba', $nilai('//*[@data-angka="atlet"]/p[not(@data-nilai)]'));
        // Kelompok umur aktif tetap tampil walau belum ada atletnya.
        $this->assertSame(['KU 10', 'KU 12', 'KU 15'], array_map(
            static fn (DOMNode $tr): string => $tr->getAttribute('data-ku'),
            iterator_to_array($xpath->query('//table[@id="tabel-atlet-unik-ku"]/tbody/tr')),
        ));
        $this->assertSame(site_url('admin/rekap/atlet-unik'), $xpath->query('//*[@id="atlet-unik"]//a[contains(@href, "atlet-unik")]')->item(0)?->getAttribute('href'));

        // Angka persiapan lomba.
        $this->assertSame('2', $nilai('//*[@data-persiapan="sekolah_lunas"]//*[@data-nilai]'));
        $this->assertSame('1', $nilai('//*[@data-persiapan="bib_lunas"]//*[@data-nilai]'));
        $this->assertSame('dari 5 atlet Lunas', $nilai('//*[@data-persiapan="bib_lunas"]//*[@data-keterangan]'));
        // F13-07: Atlet Lunas dan Entri nomor lomba hanya di Atlet unik, tidak diulang di Persiapan lomba.
        $this->assertSame(0, $xpath->query('//*[@data-persiapan="atlet_lunas"] | //*[@data-persiapan="entri"]')->length);

        // Pendaftaran masih terbuka: belum ada kartu Tahap berikutnya dan Hari ini; susunan tetap (F15-35).
        $this->assertSame(0, $xpath->query('//*[@id="tahap-berikutnya"] | //*[@id="hari-ini"]')->length);
        $this->assertSame(['angka-pendaftaran', 'atlet-unik', 'angka-persiapan', 'angka-tambahan'], array_map(
            static fn (DOMNode $n): string => $n->getAttribute('id'),
            iterator_to_array($xpath->query('//*[@id="angka-pendaftaran" or @id="atlet-unik" or @id="angka-persiapan" or @id="angka-tambahan"]')),
        ));
    }

    public function testDasborTahapBerikutnyaSetelahPendaftaranTutup(): void
    {
        $this->isiContoh();
        setting('Pendaftaran.akhir', '2026-01-02 00:00:00');

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        $this->assertSame('ditutup', $xpath->query('//*[@data-keadaan]')->item(0)?->getAttribute('data-keadaan'));

        $langkah = [];

        foreach ($xpath->query('//*[@id="tahap-berikutnya"]//li[@data-langkah]') as $li) {
            $langkah[$li->getAttribute('data-langkah')] = array_map(
                static fn (DOMNode $a): string => $a->getAttribute('href'),
                iterator_to_array($xpath->query('.//a', $li)),
            );
        }

        $this->assertSame(['bukti', 'bib', 'teknik', 'daftar_ulang', 'seri', 'juri', 'hasil', 'klasemen'], array_keys($langkah));
        $this->assertSame([site_url('admin/daftar-ulang')], $langkah['daftar_ulang']);
        $this->assertSame([site_url('admin/atlet/nomor-dada'), site_url('admin/nomor-atlet/cetak')], $langkah['bib']);
        $this->assertSame([site_url('admin/seri'), site_url('admin/jadwal-pertandingan')], $langkah['seri']);
        $this->assertSame([site_url('admin/hasil')], $langkah['hasil']);

        // Setiap tautan langkah membuka halaman yang ada.
        foreach (array_merge(...array_values($langkah)) as $alamat) {
            $this->bukaSebagaiAdmin(ltrim(substr($alamat, strlen(rtrim(site_url(), '/'))), '/'))->assertOK();
        }

        $this->assertSame('1 dari 5 atlet Lunas sudah punya BIB.', trim($xpath->query('//li[@data-langkah="bib"]//*[@data-keadaan-langkah]')->item(0)?->textContent ?? ''));
        $this->assertSame('Semua bukti bayar sudah diperiksa.', trim($xpath->query('//li[@data-langkah="bukti"]//*[@data-keadaan-langkah]')->item(0)?->textContent ?? ''));
        $this->assertSame(1, $xpath->query('//li[@data-langkah="bukti"][@data-selesai]')->length);
    }

    public function testDasborSusunanSetelahPendaftaranTutupDanKartuHariIni(): void
    {
        $this->isiContoh();
        setting('Pendaftaran.akhir', '2026-01-02 00:00:00');
        Time::setTestNow('2026-12-09 08:00:00', 'Asia/Jakarta');

        try {
            $atlet = (int) $this->db->table('atlet')->select('id')->get()->getRow('id');
            $babak = function (string $nomor, string $tanggal): int {
                $this->db->table('babak')->insert(['nomor_lomba_id' => $this->idInduk[$nomor], 'nama' => 'Final', 'final' => 1, 'urutan' => 1, 'tanggal' => $tanggal]);

                return (int) $this->db->insertID();
            };
            // Hari ini: satu belum diisi, satu diisi belum terbit, satu terbit; besok tidak dihitung.
            $babak('lari60putra', '2026-12-09');
            $diisi = $babak('lari60putri', '2026-12-09');
            $babak('frog', '2026-12-09');
            $babak('kanga', '2026-12-10');
            $this->db->table('hasil')->insert(['babak_id' => $diisi, 'atlet_id' => $atlet, 'prestasi' => 1000]);
            $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['hasil_terbit_pada' => '2026-12-09 07:30:00']);

            $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));

            // F15-35 (K304 butir 4): pekerjaan lomba di atas, pendaftaran dan uang di bawah.
            $urutan = array_map(
                static fn (DOMNode $n): string => $n->getAttribute('id') !== '' ? $n->getAttribute('id') : 'keadaan',
                iterator_to_array($xpath->query('//*[@id="tahap-berikutnya" or @id="angka-persiapan" or @id="hari-ini" or @aria-label="Keadaan pendaftaran" or @id="angka-pendaftaran" or @id="atlet-unik" or @id="angka-tambahan"]')),
            );
            $this->assertSame(['tahap-berikutnya', 'angka-persiapan', 'hari-ini', 'keadaan', 'angka-pendaftaran', 'atlet-unik', 'angka-tambahan'], $urutan);

            $kartu = [];

            foreach ($xpath->query('//*[@id="hari-ini"]//*[@data-hari-ini]') as $div) {
                $kartu[$div->getAttribute('data-hari-ini')] = [
                    trim($xpath->query('.//*[@data-nilai]', $div)->item(0)->textContent),
                    $xpath->query('.//a', $div)->item(0)->getAttribute('href'),
                ];
            }

            $hasil = site_url('admin/hasil') . '?hari=2026-12-09';
            $this->assertSame([
                'babak'  => ['3', $hasil],
                'belum'  => ['1', $hasil . '&keadaan=belum'],
                'diisi'  => ['1', $hasil . '&keadaan=diisi'],
                'terbit' => ['1', $hasil . '&keadaan=terbit'],
            ], $kartu);
            $this->bukaSebagaiAdmin('admin/hasil?hari=2026-12-09&keadaan=belum')->assertOK();

            // F17-30 (K355): babak berprestasi tanpa peringkat diingatkan, dengan tautan ke babaknya dan ke Hasil lomba tersaring.
            $tanpa = $xpath->query('//*[@id="hari-ini-tanpa-peringkat"]//li[@data-babak-tanpa-peringkat]');
            $this->assertSame(1, $tanpa->length);
            $this->assertSame((string) $diisi, $tanpa->item(0)?->getAttribute('data-babak-tanpa-peringkat'));
            $this->assertSame(site_url('admin/hasil/babak/' . $diisi), $xpath->query('.//a', $tanpa->item(0))->item(0)?->getAttribute('href'));
            $this->assertStringContainsString('1 peserta belum berperingkat', (string) $tanpa->item(0)?->textContent);
            $this->assertSame($hasil . '&keadaan=peringkat', $xpath->query('//*[@id="hari-ini-tanpa-peringkat"]//*[@data-peringatan-aksi]//a')->item(0)?->getAttribute('href'));

            $daftar = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil?hari=2026-12-09&keadaan=peringkat'));
            $this->assertSame('1', trim((string) $daftar->query('//*[@data-keadaan="peringkat"]//*[@data-jumlah-keadaan]')->item(0)?->textContent));
            $this->assertSame([site_url('admin/hasil/nomor/' . $this->idInduk['lari60putri'])], array_map(
                static fn (DOMElement $a): string => $a->getAttribute('href'),
                iterator_to_array($daftar->query('//a[contains(@href, "admin/hasil/nomor/")]')),
            ));
            $this->assertSame(1, $daftar->query('//*[@data-lencana-tanpa-peringkat]')->length);

            // Peringkat terisi, atau DNS (memang tanpa peringkat): pengingat hilang; r tetap diingatkan.
            foreach ([['peringkat' => 1], ['peringkat' => null, 'keterangan' => 'DNS'], ['peringkat' => null, 'keterangan' => 'r']] as $ubah) {
                $this->db->table('hasil')->where('babak_id', $diisi)->update($ubah);
                $jumlah = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'))->query('//*[@id="hari-ini-tanpa-peringkat"]')->length;
                $this->assertSame(($ubah['keterangan'] ?? '') === 'r' ? 1 : 0, $jumlah, json_encode($ubah));
            }

            // Hari tanpa babak: keterangan, tanpa angka.
            Time::setTestNow('2026-12-11 08:00:00', 'Asia/Jakarta');
            $kosong = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
            $this->assertSame(1, $kosong->query('//*[@id="hari-ini"]//*[@data-hari-ini-kosong]')->length);
            $this->assertSame(0, $kosong->query('//*[@data-hari-ini]')->length);
        } finally {
            Time::setTestNow();
        }
    }

    public function testDasborHariIniMurni(): void
    {
        $babak = [
            ['tanggal' => '2026-12-09', 'terbit' => false, 'ada_hasil' => false],
            ['tanggal' => '2026-12-09', 'terbit' => false, 'ada_hasil' => true],
            ['tanggal' => '2026-12-09', 'terbit' => true, 'ada_hasil' => true],
            ['tanggal' => '2026-12-09', 'terbit' => true, 'ada_hasil' => false],
            ['tanggal' => '2026-12-10', 'terbit' => false, 'ada_hasil' => false],
            ['tanggal' => null, 'terbit' => false, 'ada_hasil' => false],
        ];

        $this->assertSame(['tanggal' => '2026-12-09', 'babak' => 4, 'belum' => 1, 'diisi' => 1, 'terbit' => 2, 'tanpa_peringkat' => []], DasborController::hariIni($babak, '2026-12-09'));
        $this->assertSame(['tanggal' => '2026-12-12', 'babak' => 0, 'belum' => 0, 'diisi' => 0, 'terbit' => 0, 'tanpa_peringkat' => []], DasborController::hariIni($babak, '2026-12-12'));

        // F17-30 (K355): babak hari ini berprestasi tanpa peringkat, terbit atau belum; hari lain tidak.
        $babak[1] += ['id' => 7, 'nomor_lengkap' => 'Lari 60 m putri', 'kelompok_umur' => 'KU 10', 'babak' => 'Final', 'jam' => '08:30', 'tanpa_peringkat' => 2];
        $babak[4] += ['id' => 9, 'nomor_lengkap' => 'Lari 60 m putra', 'kelompok_umur' => 'KU 10', 'babak' => 'Final', 'jam' => null, 'tanpa_peringkat' => 1];
        $this->assertSame([['id' => 7, 'nomor' => 'Lari 60 m putri KU 10', 'babak' => 'Final', 'jam' => '08:30', 'baris' => 2]], DasborController::hariIni($babak, '2026-12-09')['tanpa_peringkat']);
    }

    public function testDasborKosongMenampilkanNol(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));

        $this->assertSame('0', trim($xpath->query('//*[@data-angka="pendaftaran"]//*[@data-nilai]')->item(0)->textContent));
        $this->assertSame(rupiah(0), trim($xpath->query('//*[@data-angka="tagihan"]//*[@data-nilai]')->item(0)->textContent));
        $this->assertSame(1, $xpath->query('//*[@id="judul-kosong"]')->length);
    }
}
