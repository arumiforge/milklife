<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\RekapJuaraUmum;
use App\Libraries\Hasil\UnduhanRekapJuaraUmum;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\MenuAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Rekap juara umum (K405): tab Juara umum di menu Rekap juara (hanya
 * panel), tiga besar tiap klasemen sama dengan klasemen panel, tanda
 * sementara dan belum terbit, unduh PDF dan Excel semua atau satu klasemen.
 *
 * @internal
 */
final class RekapJuaraUmumHalamanTest extends UjiBasisData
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
        foreach (['admin/rekap-juara/juara-umum', 'admin/rekap-juara/juara-umum/pdf', 'admin/rekap-juara/juara-umum/excel'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        $this->assertSame('Rekap juara', MenuAdmin::butirAktif('admin/rekap-juara/juara-umum')['label'] ?? null);
        $this->assertContains('admin/rekap-juara/juara-umum', array_column(MenuAdmin::butirAktif('admin/rekap-juara')['tab'] ?? [], 'alamat'));

        $kosong = $this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum');
        $kosong->assertOK();
        $kosong->assertSeeElement('#juara-umum-kosong');
        $this->assertSame(1, $this->xpathDari($kosong)->query('//main//a[@href="' . site_url('admin/rekap-juara') . '"]')->length, 'Baris tab tampil.');

        try {
            $this->get('hasil/rekap-juara/juara-umum');
            $this->fail('Tidak ada halaman publik.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    public function testTigaBesarSamaDenganKlasemen(): void
    {
        $this->siapkanJuara();
        $kunci  = 'ku-' . $this->idInduk['ku10'];
        $admin  = $this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum');
        $admin->assertOK();
        $xpath  = $this->xpathDari($admin);
        $bagian = '//section[@data-juara-umum="' . $kunci . '"]';

        $baris = iterator_to_array($xpath->query($bagian . '//table[@data-tiga-besar]//tbody/tr'));
        $this->assertSame(['SD KARANGAN MAJU', 'SD ALFA', 'SD GAMMA'], array_map(static fn (DOMElement $tr): string => trim($tr->getElementsByTagName('td')->item(1)->firstChild->textContent), $baris));
        $this->assertSame(['1', '2', '2'], array_map(static fn (DOMElement $tr): string => $tr->getAttribute('data-peringkat'), $baris));
        $admin->assertDontSee('SD BETA');
        $this->assertSame(['2', '1', '1'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($bagian . '//td[@data-jumlah]'))));
        $this->assertSame(0, $xpath->query('//*[@data-kolom="poin"]')->length, 'Metode Medali tanpa kolom poin (K342).');

        // Frog Jump belum terbit: klasemen sementara dan tanda belum terbit.
        $this->assertSame(1, $xpath->query($bagian . '//h2//*[@data-sementara]')->length);
        $admin->assertSee('1 nomor belum selesai');
        $admin->assertSee('1 juara belum terbit');

        // Sama dengan klasemen panel.
        $klasemen = array_values(array_filter((new HasilLomba())->klasemen()[$kunci]['baris'], static fn (array $b): bool => $b['peringkat'] <= 3));
        $this->assertSame(array_column($klasemen, 'sekolah'), array_column(RekapJuaraUmum::berisi((new RekapJuaraUmum())->data())[0]['sekolah'], 'sekolah'));

        // Setelah semua terbit: tanpa tanda sementara.
        (new HasilLomba())->terbitkan($this->idInduk['frog'], true);
        $final = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum'));
        $this->assertSame(0, $final->query('//*[@data-sementara]')->length);
    }

    public function testMetodePoinMenambahKolomPoin(): void
    {
        setting('Klasemen.metode', 'poin');
        $this->siapkanJuara();

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum'));
        // MAJU 7+7, GAMMA 3+5, ALFA 5, BETA 4 di luar tiga besar.
        $this->assertSame(['14', '8', '5'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('//section[@data-juara-umum]//td[@data-poin]'))));
    }

    public function testUnduhPdfDanExcel(): void
    {
        $this->siapkanJuara();
        $kunci = 'ku-' . $this->idInduk['ku10'];

        foreach (['', '?kertas=f4', '?kelompok=' . $kunci] as $kueri) {
            $pdf = $this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum/pdf' . $kueri);
            $pdf->assertOK();
            $this->assertStringStartsWith('%PDF', $pdf->response()->getBody(), $kueri);
        }

        $this->assertStringContainsString('RekapJuaraUmum_KU10_', $this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum/pdf?kelompok=' . $kunci)->response()->getHeaderLine('Content-Disposition'));

        try {
            $this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum/excel?kelompok=ku-999');
            $this->fail('Klasemen tidak dikenal seharusnya 404.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }

        $html = (new UnduhanRekapJuaraUmum(RekapJuaraUmum::berisi((new RekapJuaraUmum())->data())))->html();
        $this->assertStringContainsString('REKAP JUARA UMUM', $html);
        $this->assertStringContainsString('SD GAMMA', $html);
        $this->assertStringNotContainsString('SD BETA', $html);
        $this->assertStringNotContainsString('belum terbit', $html);
        $this->assertStringContainsString('Klasemen sementara', $html);

        $tanggapan = $this->bukaSebagaiAdmin('admin/rekap-juara/juara-umum/excel')->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        $this->assertStringStartsWith(EksporExcel::MIME, $tanggapan->getHeaderLine('Content-Type'));
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-juara-umum-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            $lembar = IOFactory::load($berkas)->getActiveSheet()->toArray();
        } finally {
            @unlink($berkas);
        }

        $this->assertCount(4, $lembar, 'Judul dan tiga sekolah.');
        $this->assertSame(['KU 10', 1, 'SD KARANGAN MAJU', '99999911'], [$lembar[1][0], (int) $lembar[1][1], $lembar[1][2], (string) $lembar[1][3]]);
        $this->assertSame('Sementara', end($lembar[1]));
    }

    /**
     * Empat sekolah Lunas KU 10: Final Lari 60 m putra (terbit) MAJU 1,
     * ALFA 2, BETA 3, GAMMA 4; Frog Jump putra (belum terbit) MAJU 1,
     * GAMMA 2. Klasemen medali: MAJU (2-0-0), ALFA dan GAMMA sama di
     * peringkat 2 (0-1-0), BETA (0-0-1) di luar tiga besar.
     */
    private function siapkanJuara(): void
    {
        $status  = new StatusPembayaran();
        $daftar  = [];
        $sekolah = [null, ['npsn' => '99999921', 'nama' => 'SD ALFA'], ['npsn' => '99999922', 'nama' => 'SD BETA'], ['npsn' => '99999923', 'nama' => 'SD GAMMA']];

        foreach ($sekolah as $i => $s) {
            $isian    = ['atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog'], 'nomor_dada' => (string) (2001 + $i)])]];
            $p        = $this->buatPendaftaranPanel($s === null ? $isian : $isian + ['sekolah' => $s]);
            $daftar[] = $p;
            $status->tandaiLunas($p['id']);
        }

        $hasil = new HasilLomba();

        foreach (['lari60putra' => [0 => '1', 1 => '2', 2 => '3', 3 => '4'], 'frog' => [0 => '1', 3 => '2']] as $nomor => $peringkat) {
            $babak = $hasil->tambahBabak($this->idInduk[$nomor], 'Final', true, 'semua')['id'];
            $id    = array_column($this->db->table('hasil')->where('babak_id', $babak)->get()->getResultArray(), 'id', 'atlet_id');
            $isi   = [];

            foreach ($peringkat as $i => $p) {
                $isi[$id[$daftar[$i]['atlet'][0]]] = ['prestasi' => (string) (9 + (int) $p) . ',00', 'peringkat' => $p];
            }

            $this->assertSame([], $hasil->simpanHasil($babak, $isi));
        }

        $hasil->terbitkan($this->idInduk['lari60putra'], true);
    }
}
