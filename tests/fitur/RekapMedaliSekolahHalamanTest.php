<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\RekapMedaliSekolah;
use App\Libraries\Hasil\UnduhanRekapMedaliSekolah;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\MenuAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Rekap perolehan medali per sekolah (F17-56, K385): tab Per sekolah di
 * menu Rekap juara (hanya panel), semua sekolah Lunas di kelompok itu urut
 * klasemen termasuk yang tanpa medali, isi lengkap atau ringkasan saja,
 * unduh PDF dan Excel semua atau satu kelompok.
 *
 * @internal
 */
final class RekapMedaliSekolahHalamanTest extends UjiBasisData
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

    public function testHanyaAdminDanJadiTabRekapJuara(): void
    {
        foreach (['admin/rekap-juara/sekolah', 'admin/rekap-juara/sekolah/pdf', 'admin/rekap-juara/sekolah/excel'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        $this->assertSame('Rekap juara', MenuAdmin::butirAktif('admin/rekap-juara/sekolah')['label'] ?? null);
        $this->assertSame(['admin/rekap-juara', 'admin/rekap-juara/sekolah', 'admin/rekap-juara/juara-umum'], array_column(MenuAdmin::butirAktif('admin/rekap-juara')['tab'] ?? [], 'alamat'));

        // Kedua halaman memuat baris tab Per nomor dan Per sekolah.
        foreach (['admin/rekap-juara', 'admin/rekap-juara/sekolah'] as $alamat) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
            $this->assertSame(1, $xpath->query('//main//a[@href="' . site_url('admin/rekap-juara/sekolah') . '"][not(ancestor::nav[@data-isi-rekap])]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//main//a[@href="' . site_url('admin/rekap-juara') . '"]')->length, $alamat);
        }

        $kosong = $this->bukaSebagaiAdmin('admin/rekap-juara/sekolah');
        $kosong->assertOK();
        $kosong->assertSeeElement('#rekap-sekolah-kosong');

        // Hanya panel: tidak ada halaman publik.
        $this->assertTidakDitemukan(fn () => $this->get('hasil/rekap-juara/sekolah'));
    }

    public function testSemuaSekolahUrutKlasemenDenganDaftarAtlet(): void
    {
        $this->siapkanJuara();
        $kunci = 'ku-' . $this->idInduk['ku10'];

        $admin = $this->bukaSebagaiAdmin('admin/rekap-juara/sekolah');
        $admin->assertOK();
        $xpath  = $this->xpathDari($admin);
        $bagian = '//section[@data-rekap-sekolah="' . $kunci . '"]';

        $this->assertSame('KU 10', trim($xpath->query($bagian . '//h2')->item(0)->textContent));
        $baris = $xpath->query($bagian . '//table[@data-ringkasan-sekolah]//tbody/tr');
        $this->assertSame(['SD KARANGAN MAJU', 'SD KARANGAN LAIN', 'SD TANPA MEDALI'], array_map(static fn (DOMElement $tr): string => trim($tr->getElementsByTagName('td')->item(1)->textContent), iterator_to_array($baris)));
        $this->assertSame(['1', '2', '3'], array_map(static fn (DOMElement $tr): string => $tr->getAttribute('data-sekolah-peringkat'), iterator_to_array($baris)));
        $this->assertSame(['3', '0', '0'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($bagian . '//table[@data-ringkasan-sekolah]//td[@data-emas]'))));
        $this->assertSame(['3', '3', '0'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($bagian . '//table[@data-ringkasan-sekolah]//td[@data-jumlah]'))));
        $admin->assertDontSee('SD BELUM LUNAS');
        $this->assertSame(0, $xpath->query('//*[@data-kolom="poin"]')->length, 'Metode Medali tanpa kolom poin (K342).');

        // Medali sama dengan klasemen.
        $klasemen = (new HasilLomba())->klasemen()[$kunci]['baris'];
        $this->assertSame(array_column($klasemen, 'sekolah'), array_column(RekapMedaliSekolah::bermedali(RekapJuara::pilih((new RekapMedaliSekolah())->data(), $kunci)[0]['sekolah']), 'sekolah'));

        // Daftar atlet hanya sekolah bermedali, ditaut dari ringkasan.
        $medali = $xpath->query($bagian . '//*[@data-medali-sekolah]');
        $this->assertSame(2, $medali->length);
        $this->assertSame('#' . $medali->item(0)->getAttribute('id'), $xpath->query($bagian . '//table[@data-ringkasan-sekolah]//td[@data-sekolah]/a')->item(0)->getAttribute('href'));
        $atlet = $bagian . '//*[@data-medali-sekolah][1]//tr[@data-juara]';
        $this->assertSame(['1', '1', '1'], array_map(static fn (DOMElement $tr): string => $tr->getAttribute('data-juara'), iterator_to_array($xpath->query($atlet))));
        $nama = array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($atlet . '/td[@data-nama]')));
        $this->assertSame('Atlet Karangan', substr($nama[0], 0, 14));
        $this->assertStringStartsWith('Regu B: ', $nama[2], 'Regu: nama regu dan anggotanya.');
        $this->assertSame(['2001', '2001', ''], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($atlet . '/td[@data-bib]'))));
        $admin->assertSee('belum terbit');

        // Ringkasan saja: tanpa daftar atlet, tab isi menandai pilihannya.
        $ringkas = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-juara/sekolah?isi=ringkasan'));
        $this->assertSame(0, $ringkas->query('//*[@data-medali-sekolah]')->length);
        $this->assertSame(3, $ringkas->query($bagian . '//table[@data-ringkasan-sekolah]//tbody/tr')->length);
        $this->assertSame('ringkasan', $ringkas->query('//nav[@data-isi-rekap]//a[@aria-current]')->item(0)->getAttribute('data-isi'));
    }

    public function testMetodePoinMenambahKolomPoin(): void
    {
        setting('Klasemen.metode', 'poin');
        $this->siapkanJuara();

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-juara/sekolah'));
        $poin  = '//section[@data-rekap-sekolah="ku-' . $this->idInduk['ku10'] . '"]//td[@data-poin]';
        // 7+7+7, 5+5+5, dan sekolah tanpa medali 0 (Regu A peringkat 4 = 3 poin untuk SD KARANGAN MAJU).
        $this->assertSame(['24', '15', '0'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($poin))));
    }

    public function testUnduhPdfDanExcel(): void
    {
        $this->siapkanJuara();
        $kunci = 'ku-' . $this->idInduk['ku10'];

        foreach (['', '?isi=ringkasan', '?kelompok=' . $kunci . '&kertas=f4', '?kelompok=' . $kunci . '&isi=ringkasan'] as $kueri) {
            $pdf = $this->bukaSebagaiAdmin('admin/rekap-juara/sekolah/pdf' . $kueri);
            $pdf->assertOK();
            $this->assertStringStartsWith('application/pdf', $pdf->response()->getHeaderLine('Content-Type'), $kueri);
            $this->assertStringStartsWith('%PDF', $pdf->response()->getBody(), $kueri);
        }

        $this->assertStringContainsString('RekapMedaliSekolah_KU10_Ringkasan_', $this->bukaSebagaiAdmin('admin/rekap-juara/sekolah/pdf?kelompok=' . $kunci . '&isi=ringkasan')->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringContainsString('filename="RekapMedaliSekolah_MilkLife', $this->bukaSebagaiAdmin('admin/rekap-juara/sekolah/pdf')->response()->getHeaderLine('Content-Disposition'));
        $this->assertTidakDitemukan(fn () => $this->bukaSebagaiAdmin('admin/rekap-juara/sekolah/excel?kelompok=ku-999'));

        $data    = RekapMedaliSekolah::berisi((new RekapMedaliSekolah())->data());
        $lengkap = (new UnduhanRekapMedaliSekolah($data))->html();
        $this->assertStringContainsString('REKAP PEROLEHAN MEDALI', $lengkap);
        $this->assertStringContainsString('SD TANPA MEDALI', $lengkap);
        $this->assertStringContainsString('Frog Jump', $lengkap);
        $this->assertStringNotContainsString('belum terbit', $lengkap);
        $ringkas = (new UnduhanRekapMedaliSekolah($data, 'ringkasan'))->html();
        $this->assertStringContainsString('SD TANPA MEDALI', $ringkas);
        $this->assertStringNotContainsString('Frog Jump', $ringkas);

        // Excel lengkap: lembar ringkasan lalu lembar atlet; ringkasan saja satu lembar.
        $lembar = $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap-juara/sekolah/excel?kelompok=' . $kunci));
        $this->assertCount(2, $lembar);
        $this->assertSame(['SD KARANGAN MAJU', '99999911', 3], [$lembar[0][1][1], (string) $lembar[0][1][2], (int) $lembar[0][1][3]]);
        $this->assertSame('SD TANPA MEDALI', $lembar[0][3][1]);
        $this->assertSame(array_values(UnduhanRekapMedaliSekolah::kolomAtlet()), array_slice($lembar[1][0], 2));
        $this->assertCount(7, $lembar[1], 'Judul dan enam juara.');

        $this->assertCount(1, $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap-juara/sekolah/excel?kelompok=' . $kunci . '&isi=ringkasan')));
    }

    /**
     * Tiga sekolah Lunas KU 10 dan satu belum lunas: Final Lari 60 m putra
     * (terbit) dan Frog Jump putra (belum terbit) dimenangi SD KARANGAN MAJU
     * lalu SD KARANGAN LAIN; Kanga's Escape (belum terbit) dengan dua regu
     * SD KARANGAN MAJU (Regu B juara 1, Regu A peringkat 4). SD TANPA MEDALI
     * ikut Lari 60 m tetapi tidak di Final.
     */
    private function siapkanJuara(): void
    {
        $status = new StatusPembayaran();
        $reguB  = $this->timPanel('kanga', 4, ['regu' => ['kanga' => ['regu' => 'B', 'peran' => 'inti']]]);
        $a      = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog'], 'nomor_dada' => '2001']), ...$this->timPanel('kanga', 4), ...$reguB]]);
        $b      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog'], 'nomor_dada' => '2002']), ...$this->timPanel('kanga', 4)]]);
        $c      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999916', 'nama' => 'SD TANPA MEDALI'], 'atlet' => [$this->atletPanel(['nomor_dada' => '2003'])]]);
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999917', 'nama' => 'SD BELUM LUNAS'], 'atlet' => [$this->atletPanel()]]);

        foreach ([$a, $b, $c] as $p) {
            $status->tandaiLunas($p['id']);
        }

        $hasil = new HasilLomba();

        foreach (['lari60putra' => ['9,50', '9,80'], 'frog' => ['5,00', '4,00']] as $kunci => [$pa, $pb]) {
            $babak = $hasil->tambahBabak($this->idInduk[$kunci], 'Final', true, 'semua')['id'];
            $id    = array_column($this->db->table('hasil')->where('babak_id', $babak)->get()->getResultArray(), 'id', 'atlet_id');
            $this->assertSame([], $hasil->simpanHasil($babak, [$id[$a['atlet'][0]] => ['prestasi' => $pa, 'peringkat' => '1'], $id[$b['atlet'][0]] => ['prestasi' => $pb, 'peringkat' => '2']]));
        }

        $nomor = $hasil->nomor($this->idInduk['kanga']);
        $babak = $hasil->tambahBabak($nomor['id'], 'Final', true, 'semua')['id'];
        $id    = array_column($hasil->hasilBabak($babak, $nomor), 'id', 'nama');
        $this->assertSame([], $hasil->simpanHasil($babak, [
            $id['SD KARANGAN MAJU – Regu B'] => ['prestasi' => '44,90', 'peringkat' => '1'],
            $id['SD KARANGAN LAIN']          => ['prestasi' => '46,00', 'peringkat' => '2'],
            $id['SD KARANGAN MAJU – Regu A'] => ['prestasi' => '47,00', 'peringkat' => '4'],
        ]));

        $hasil->terbitkan($this->idInduk['lari60putra'], true);
    }

    private function assertTidakDitemukan(callable $buka): void
    {
        try {
            $buka();
            $this->fail('Halaman seharusnya tidak ditemukan.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    /**
     * Semua lembar Excel, masing-masing daftar baris.
     *
     * @return list<list<list<mixed>>>
     */
    private function bacaExcel(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        $this->assertStringStartsWith(EksporExcel::MIME, $tanggapan->getHeaderLine('Content-Type'));

        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-rekap-medali-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            return array_map(static fn ($lembar): array => $lembar->toArray(), IOFactory::load($berkas)->getAllSheets());
        } finally {
            @unlink($berkas);
        }
    }
}
