<?php

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\BukuLomba;
use App\Libraries\Hasil\TampilanHasil;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Istilah;
use App\Libraries\Unggahan;
use Tests\Support\HasilBukuContoh;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Pilihan tampilan unduhan hasil (F17-35, K361): Final saja, Gabungan saja,
 * 8 besar, Juara 1–3, dan tanpa tanda lolos di Buku Hasil (panel dan
 * publik), Buku Lomba, dan unduhan nomor publik. Semua nama karangan.
 *
 * @internal
 */
final class TampilanHasilTest extends UjiBasisData
{
    use HasilBukuContoh;
    use KirimFormulir;
    use PanelDataContoh;

    private string $folder = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->folder = WRITEPATH . 'uji-tampilan-hasil-' . bin2hex(random_bytes(4));
        mkdir($this->folder . '/buku', 0755, true);
        Unggahan::gantiFolderDasar($this->folder);
        Istilah::lupakan();
        helper('filesystem');
        delete_files(BukuHasil::FOLDER_TEMBOLOK);
        delete_files(BukuLomba::FOLDER_TEMBOLOK);
    }

    protected function tearDown(): void
    {
        Unggahan::gantiFolderDasar(null);

        if ($this->folder !== '') {
            delete_files($this->folder, true);
            @rmdir($this->folder);
        }

        delete_files(BukuHasil::FOLDER_TEMBOLOK);
        delete_files(BukuLomba::FOLDER_TEMBOLOK);
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testPilihanDariIsianDanNamaBerkas(): void
    {
        $this->assertTrue(TampilanHasil::dari([])->lengkap());
        $this->assertTrue(TampilanHasil::dari(['tahap' => 'semi', 'heat' => 'x', 'baris' => '5', 'lolos' => 'ya'])->lengkap(), 'Nilai tak dikenal diabaikan.');

        // Juara 1–3 berarti final dan gabungan saja; 8 besar berarti gabungan saja.
        $juara = TampilanHasil::dari(['baris' => '3']);
        $this->assertTrue($juara->finalSaja);
        $this->assertTrue($juara->gabunganSaja);
        $this->assertSame(['juara'], $juara->bagian());
        $delapan = TampilanHasil::dari(['tahap' => 'final', 'baris' => '8', 'lolos' => 'tanpa']);
        $this->assertFalse(TampilanHasil::dari(['baris' => '8'])->finalSaja);
        $this->assertSame(['final', '8besar', 'tanpa_lolos'], $delapan->bagian());
        $this->assertSame('Final saja, 8 besar, tanpa tanda lolos', $delapan->uraian());
        $this->assertStringStartsWith('BukuHasil_FinalSaja_8Besar_TanpaTandaLolos_20261209_', BukuHasil::namaBerkas(self::RABU, false, $delapan));
        $this->assertStringStartsWith('BukuLomba_HasilTerbaik_Juara1-3_20261209_', BukuLomba::namaBerkas([self::RABU], true, $juara));
        $this->assertStringStartsWith('Hasil_juara_KU10Lari60mputra_', UnduhanHasil::namaBerkas(['kelompok_umur' => 'KU 10', 'nama' => 'Lari 60 m putra'], 'xlsx', false, false, null, false, $juara));
        $this->assertStringStartsWith('BukuHasil_MilkLife', BukuHasil::namaBerkas(null, false, new TampilanHasil()));
    }

    public function testGabunganSajaFinalSajaBatasDanTanpaLolos(): void
    {
        $this->siapkanHasil();
        $data = (new BukuHasil())->data();
        $lari = 'nomor-' . $this->idInduk['lari60putra'];

        // Gabungan saja: tabel per heat dibuang, tabel gabungan dengan Q/q tetap.
        [$pen, $fin] = $this->event((new TampilanHasil(false, true))->terapkan($data))[$lari]['babak'];
        $this->assertSame([], $pen['heat']);
        $this->assertSame([1, 2, 3, 4, 5, null], array_column($pen['baris'], 'pl'));
        $this->assertNotSame('', $pen['aturan']);
        $this->assertContains('Q', array_column($pen['baris'], 'tanda'));
        $this->assertStringNotContainsString('data-heat', $this->htmlBabak($pen));
        $this->assertStringContainsString('data-gabungan', $this->htmlBabak($pen));
        $this->assertSame('Final', $fin['nama']);

        // Tanpa tanda lolos: kalimat aturan dan Q/q hilang, juga di tabel heat.
        [$pen] = $this->event((new TampilanHasil(false, false, null, true))->terapkan($data))[$lari]['babak'];
        $this->assertSame('', $pen['aturan']);
        $this->assertSame([''], array_values(array_unique(array_column($pen['baris'], 'tanda'))));
        $this->assertSame([''], array_values(array_unique(array_column($pen['heat'][0]['baris'], 'tanda'))));
        $this->assertStringNotContainsString('data-aturan-lolos', $this->htmlBabak($pen));

        // Final saja: babak lain tidak dicetak; nomor satu babak tetap.
        $final = $this->event((new TampilanHasil(true))->terapkan($data));
        $this->assertSame(['Final'], array_column($final[$lari]['babak'], 'nama'));
        $this->assertCount(1, $final['nomor-' . $this->idInduk['frog']]['babak']);
        $this->assertSame('Final saja', (new TampilanHasil(true))->terapkan($data)['tampilan']);

        // Buku satu hari: final di hari lain dilewati.
        $rabu = $this->event((new TampilanHasil(true))->terapkan((new BukuHasil())->data(self::RABU)));
        $this->assertArrayNotHasKey($lari, $rabu);
        $this->assertArrayHasKey('nomor-' . $this->idInduk['kanga'], $rabu);

        // 8 besar: peserta tanpa peringkat (DNS) tidak dicetak, gabungan saja.
        [$pen] = $this->event((new TampilanHasil(false, false, 8))->terapkan($data))[$lari]['babak'];
        $this->assertSame([], $pen['heat']);
        $this->assertSame([1, 2, 3, 4, 5], array_column($pen['baris'], 'pl'));

        // Juara 1–3: hanya final, tiga teratas; NM tidak dicetak; komponen Trilomba ikut tersaring.
        $juara = $this->event((new TampilanHasil(false, false, 3))->terapkan($data));
        $this->assertSame(['Final'], array_column($juara[$lari]['babak'], 'nama'));
        $this->assertSame([1, 2, 3], array_column($juara[$lari]['babak'][0]['baris'], 'pl'));
        $this->assertSame([1, 2], array_column($juara['nomor-' . $this->idInduk['frog']]['babak'][0]['baris'], 'pl'));
        $this->assertSame('final ' . BukuHasil::BELUM_TERBIT, $juara['nomor-' . $this->idInduk['lari80putri']]['keterangan'], 'Nomor belum terbit tetap ditandai.');
    }

    public function testFinalBelumAdaHasilDiDaftarIsi(): void
    {
        $this->siapkanHasil();
        $lari  = 'nomor-' . $this->idInduk['lari60putra'];
        $final = new TampilanHasil(true);

        // Final ada tetapi belum berisi hasil.
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->delete();
        $e = $this->event($final->terapkan((new BukuHasil())->data()))[$lari];
        $this->assertSame([], $e['babak']);
        $this->assertSame('final ' . BukuHasil::BELUM_TERBIT, $e['keterangan']);
        $this->assertStringContainsString('(final belum ada hasil)', $this->daftarIsi($final->terapkan((new BukuLomba())->data([self::RABU, self::KAMIS]))));

        // Final belum dibuat.
        $this->db->table('babak')->where('id', $this->babak['final'])->delete();
        $data = $final->terapkan((new BukuHasil())->data());
        $this->assertSame(TampilanHasil::FINAL_BELUM_ADA, $this->event($data)[$lari]['keterangan']);
        $isi = $this->daftarIsi($data);
        $this->assertStringContainsString('(' . TampilanHasil::FINAL_BELUM_ADA . ')', $isi);
        $this->assertStringContainsString('data-tampilan-buku>Final saja<', $isi);
    }

    public function testUnduhanBukuDanNomor(): void
    {
        $this->siapkanHasil();

        // Buku Hasil panel.
        $panel = $this->bukaSebagaiAdmin('admin/hasil/buku/pdf?tahap=final&baris=8&lolos=tanpa');
        $panel->assertOK();
        $this->assertStringContainsString('BukuHasil_FinalSaja_8Besar_TanpaTandaLolos_', $panel->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $panel->response()->getBody());
        $this->assertNotSame([], glob(BukuHasil::FOLDER_TEMBOLOK . 'buku-hasil-final-8besar-tanpa_lolos_semua_*.pdf') ?: []);
        $this->simpan('buku-hasil-final-8besar', (string) $panel->response()->getBody());

        // Hasil Lengkap publik.
        $publik = $this->get('hasil/lengkap/pdf?baris=3');
        $publik->assertOK();
        $this->assertStringContainsString('BukuHasil_Juara1-3_', $publik->response()->getHeaderLine('Content-Disposition'));

        // Buku Lomba; pilihan tanpa hasil sama sekali kembali dengan pesan.
        $lomba = $this->bukaSebagaiAdmin('admin/buku-lomba/pdf?hari[]=' . self::RABU . '&heat=gabungan');
        $lomba->assertOK();
        $this->simpan('buku-lomba-gabungan', (string) $lomba->response()->getBody());
        $this->assertStringContainsString('BukuLomba_GabunganSaja_20261209', $lomba->response()->getHeaderLine('Content-Disposition'));
        $this->db->table('hasil')->whereIn('babak_id', [$this->babak['putri'], $this->babak['lj'], $this->babak['kanga']])->update(['peringkat' => null]);
        $kosong = $this->bukaSebagaiAdmin('admin/buku-lomba/pdf?hari[]=' . self::RABU . '&baris=3');
        $kosong->assertRedirectTo(site_url('admin/buku-lomba'));
        $this->assertStringContainsString('juara 1–3', (string) session('pesan_galat'));

        // Unduhan nomor publik: gabungan saja dan Juara 1–3 (hanya final) untuk PDF dan Excel.
        $id  = $this->idInduk['lari60putra'];
        $pdf = $this->get('hasil/' . $id . '/pdf?heat=gabungan&lolos=tanpa');
        $pdf->assertOK();
        $this->simpan('nomor-gabungan', (string) $pdf->response()->getBody());
        $this->assertStringContainsString('Hasil_gabungan_tanpa_lolos_', $pdf->response()->getHeaderLine('Content-Disposition'));
        $excel = $this->get('hasil/' . $id . '/excel?baris=3');
        $excel->assertStatus(200);
        $lembar = $this->lembarExcel($excel);
        $this->assertSame(['Final'], array_keys($lembar));
        $this->assertSame(3, $lembar['Final']);
    }

    public function testKotakPilihanDiHalaman(): void
    {
        $this->siapkanHasil();

        $panel = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil'));
        foreach (['tahap', 'heat', 'baris'] as $p) {
            $this->assertSame(1, $panel->query('//*[@id="unduh-buku-hasil"]//select[@data-pilih-tampilan="' . $p . '"][@data-pilih-babak-unduh="unduh-buku-hasil"]')->length, $p);
        }
        $this->assertSame(['', '8', '3'], array_map(static fn (DOMElement $o): string => $o->getAttribute('value'), iterator_to_array($panel->query('//select[@id="tampilan-buku-baris"]/option'))));
        $this->assertSame(1, $panel->query('//input[@id="tampilan-buku-lolos"][@type="checkbox"][@value="tanpa"]')->length);

        $lomba = $this->xpathDari($this->bukaSebagaiAdmin('admin/buku-lomba'));
        $this->assertSame(1, $lomba->query('//form[@id="pilih-buku-lomba"]//select[@name="tahap"][@data-pilih-babak-unduh="hari-buku-lomba"]')->length);
        $this->assertSame(1, $lomba->query('//form[@id="pilih-buku-lomba"]//input[@name="lolos"][@type="checkbox"]')->length);

        $lengkap = $this->xpathDari($this->get('hasil/lengkap'));
        $this->assertSame(1, $lengkap->query('//details[@data-pilih-tampilan-wadah]//select[@data-pilih-tampilan="tahap"][@data-pilih-babak-unduh="unduh-buku-publik unduh-buku-hari"]')->length);
        // Web publik (K359): tombol tanpa ikon selain panah, panel tanpa kalimat keterangan; panel admin tetap berketerangan.
        $this->assertSame(1, $lengkap->query('//details[@data-pilih-tampilan-wadah]/summary/svg')->length);
        $this->assertSame(0, $lengkap->query('//*[@data-pilih-tampilan-wadah]//p')->length);
        $this->assertSame(1, $panel->query('//*[@id="unduh-buku-hasil"]//*[@data-pilih-tampilan-wadah]/p')->length);

        // Nomor publik: tanpa kotak Babak (sudah ada pilihan babak), dengan Heat karena penyisihan dua heat.
        $nomor = $this->xpathDari($this->get('hasil/' . $this->idInduk['lari60putra']));
        $this->assertSame(0, $nomor->query('//select[@data-pilih-tampilan="tahap"]')->length);
        $this->assertSame('pdf|excel', $nomor->query('//select[@data-pilih-tampilan="heat"]')->item(0)?->getAttribute('data-pilih-akhir'));
        $this->assertSame(1, $nomor->query('//input[@data-pilih-tampilan="lolos"]')->length);
        // Nomor satu babak satu heat: tanpa Heat dan tanpa tanda lolos.
        $lj = $this->xpathDari($this->get('hasil/' . $this->idInduk['frog']));
        $this->assertSame(0, $lj->query('//select[@data-pilih-tampilan="heat"]')->length);
        $this->assertSame(0, $lj->query('//input[@data-pilih-tampilan="lolos"]')->length);
        $this->assertSame(1, $lj->query('//select[@data-pilih-tampilan="baris"]')->length);
    }

    /**
     * Simpan PDF untuk diperiksa mata: BUKU_SIMPAN=/folder vendor/bin/phpunit --filter TampilanHasil
     */
    private function simpan(string $nama, string $pdf): void
    {
        $folder = getenv('BUKU_SIMPAN');

        if (is_string($folder) && $folder !== '') {
            file_put_contents(rtrim($folder, '/') . '/' . $nama . '.pdf', $pdf);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, array<string, mixed>>
     */
    private function event(array $data): array
    {
        return array_column($data['event'], null, 'kunci');
    }

    /**
     * @param array<string, mixed> $babak
     */
    private function htmlBabak(array $babak): string
    {
        return view('hasil/buku_hasil_pdf', ['b' => $babak, 'perBaris' => BukuHasil::TINGGI_PER_BARIS], ['saveData' => false, 'debug' => false]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function daftarIsi(array $data): string
    {
        return view('hasil/buku_hasil_pdf/_daftar_isi', ['event' => $data['event'], 'hal' => [], 'medali' => false, 'tanggal' => null, 'labelBelum' => (string) ($data['label_belum'] ?? BukuHasil::BELUM_TERBIT), 'tampilan' => (string) ($data['tampilan'] ?? '')], ['saveData' => false, 'debug' => false]);
    }

    /**
     * Nama lembar => banyak baris data (tanpa judul).
     *
     * @return array<string, int>
     */
    private function lembarExcel(CodeIgniter\Test\TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(CodeIgniter\HTTP\DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'hasil') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            $hasil = [];

            foreach (PhpOffice\PhpSpreadsheet\IOFactory::load($berkas)->getAllSheets() as $lembar) {
                $hasil[$lembar->getTitle()] = $lembar->getHighestDataRow() - 1;
            }

            return $hasil;
        } finally {
            unlink($berkas);
        }
    }
}
