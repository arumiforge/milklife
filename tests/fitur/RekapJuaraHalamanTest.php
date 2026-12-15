<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\UnduhanRekapJuara;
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
 * Rekap juara per kelompok (F17-47, K375): menu admin di kelompok Hasil,
 * halaman admin semua nomor ber-Final (termasuk belum terbit), ubah nama
 * kelompok, unduh PDF dan Excel semua atau satu kelompok, halaman publik
 * hanya nomor terbit, juara sama dengan medali klasemen.
 *
 * @internal
 */
final class RekapJuaraHalamanTest extends UjiBasisData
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

    public function testHanyaUntukAdminDanAdaDiMenuHasil(): void
    {
        foreach (['admin/rekap-juara', 'admin/rekap-juara/pdf', 'admin/rekap-juara/excel'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        $this->assertBelumMasukDialihkan('admin/rekap-juara/nama', 'post');

        $this->assertContains('admin/rekap-juara', array_column(MenuAdmin::kelompok()['Hasil'], 'alamat'));
        $this->assertSame('Rekap juara', MenuAdmin::butirAktif('admin/rekap-juara')['label'] ?? null);
        $this->assertGreaterThanOrEqual(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-juara'))->query('//nav//a[@href="' . site_url('admin/rekap-juara') . '"]')->length);
    }

    public function testKosongSebelumAdaJuara(): void
    {
        $admin = $this->bukaSebagaiAdmin('admin/rekap-juara');
        $admin->assertOK();
        $admin->assertSeeElement('#rekap-juara-kosong');
        // Semua kelompok tetap tampil supaya namanya bisa diubah.
        $this->assertSame(count((new RekapJuara())->data()), $this->xpathDari($admin)->query('//section[@data-rekap-kelompok]')->length);

        $publik = $this->get('hasil/rekap-juara');
        $publik->assertOK();
        $publik->assertSeeElement('#rekap-juara-kosong');
        $publik->assertSee('Belum ada juara');
        $this->assertSame(0, $this->xpathDari($publik)->query('//section[@data-rekap-kelompok]')->length);
        $this->assertTidakDitemukan(fn () => $this->get('hasil/rekap-juara/pdf'));
    }

    public function testAdminSemuaNomorPublikHanyaTerbit(): void
    {
        setting('Klasemen.gabungan', (string) json_encode([[$this->idInduk['ku10'], $this->idInduk['ku12']]]));
        $this->siapkanJuara();
        $kunci = 'ku-' . $this->idInduk['ku10'] . '-' . $this->idInduk['ku12'];

        $admin = $this->bukaSebagaiAdmin('admin/rekap-juara');
        $admin->assertOK();
        $xpath  = $this->xpathDari($admin);
        $bagian = '//section[@data-rekap-kelompok="' . $kunci . '"]';
        $this->assertSame('KU 10 dan KU 12', trim($xpath->query($bagian . '//h2')->item(0)->textContent));
        $this->assertSame(3, $xpath->query($bagian . '//*[@data-rekap-nomor]')->length, 'Lari 60 m, Frog Jump (belum terbit), dan Kanga\'s Escape.');
        $admin->assertSee('belum terbit');
        $admin->assertSee('2001');
        // Nomor beregu (K381): hanya kolom Sekolah, sekolah dengan dua regu ditulis nama regunya; tanpa kolom BIB dan Nama.
        $regu = '//*[@data-rekap-nomor="' . $this->idInduk['kanga'] . '"]//tr[@data-juara]';
        $this->assertSame(['SD KARANGAN MAJU – Regu B', 'SD KARANGAN LAIN'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($regu . '/td[@data-sekolah]'))));
        $this->assertSame(0, $xpath->query($regu . '/td[@data-nama]')->length);
        $this->assertSame(0, $xpath->query($regu . '/td[@data-bib]')->length);
        $this->assertSame(['No', 'Sekolah', 'Prestasi', 'Juara'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('//*[@data-rekap-nomor="' . $this->idInduk['kanga'] . '"]//thead//th'))));
        $this->assertSame(['44,90', '46,00'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query($regu . '/td[@data-prestasi]'))));

        // Juara rekap sama dengan medali klasemen.
        $klasemen = (new HasilLomba())->klasemen()[$kunci]['baris'];
        $rekap    = array_merge(...array_column((new RekapJuara())->data()[0]['nomor'], 'baris'));
        $this->assertSame(array_sum(array_column($klasemen, 'emas')), count(array_filter($rekap, static fn (array $b): bool => $b['juara'] === 1)));
        $this->assertSame(array_sum(array_column($klasemen, 'perak')), count(array_filter($rekap, static fn (array $b): bool => $b['juara'] === 2)));

        // Publik: hanya Lari 60 m putra yang terbit.
        $publik = $this->get('hasil/rekap-juara');
        $publik->assertOK();
        $xpath = $this->xpathDari($publik);
        $this->assertSame([(string) $this->idInduk['lari60putra']], array_map(static fn (DOMElement $n): string => $n->getAttribute('data-rekap-nomor'), iterator_to_array($xpath->query('//*[@data-rekap-nomor]'))));
        $publik->assertDontSee('belum terbit');
        $publik->assertDontSee('Frog Jump');
        $publik->assertSee('Lari 60 m');
        $this->assertSame(1, $xpath->query('//table[ancestor::*[contains(concat(" ", normalize-space(@class), " "), " tabel-publik ")]]')->length);

        // Tautan dari halaman Hasil.
        $this->assertSame(site_url('hasil/rekap-juara'), $this->xpathDari($this->get('hasil'))->query('//a[@data-tautan-rekap-juara]')->item(0)?->getAttribute('href'));
    }

    public function testUbahNamaKelompok(): void
    {
        $this->siapkanJuara();
        $kunci = 'ku-' . $this->idInduk['ku10'];

        $simpan = $this->kirimSebagaiAdmin('admin/rekap-juara/nama', ['nama' => [$kunci => '  Kelompok   Muda ']]);
        $simpan->assertRedirectTo(site_url('admin/rekap-juara'));
        $simpan->assertSessionHas('pesan_sukses');
        $this->assertSame([(string) $this->idInduk['ku10'] => 'Kelompok Muda'], json_decode((string) setting('RekapJuara.nama'), true));

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-juara'));
        $this->assertSame('Kelompok Muda', trim($xpath->query('//section[@data-rekap-kelompok="' . $kunci . '"]//h2')->item(0)->textContent));
        $this->assertSame('Kelompok Muda', $xpath->query('//input[@name="nama[' . $kunci . ']"]')->item(0)->getAttribute('value'));
        // Judul dengan ikon pensil yang membuka isian di tempat (K394); tanpa skrip pensil dan Batal tersembunyi, formulir tetap tampil.
        $bagian = '//section[@data-rekap-kelompok="' . $kunci . '"]';
        $this->assertSame('ubah-nama-' . $kunci, $xpath->query($bagian . '//*[@data-judul-rekap]//button[@data-ubah-nama-buka][@hidden]')->item(0)?->getAttribute('aria-controls'));
        $this->assertSame(1, $xpath->query($bagian . '//form[@id="ubah-nama-' . $kunci . '"][not(@hidden)]//button[@data-ubah-nama-batal][@hidden]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "admin-rekap-juara.js")]')->length);
        $this->get('hasil/rekap-juara')->assertSee('Kelompok Muda');
        $this->assertStringContainsString('Kelompok Muda', (new UnduhanRekapJuara((new RekapJuara())->data(), false))->html());

        // Terlalu panjang: ditolak, nama lama tetap.
        $tolak = $this->kirimSebagaiAdmin('admin/rekap-juara/nama', ['nama' => [$kunci => str_repeat('a', RekapJuara::NAMA_MAKSIMAL + 1)]]);
        $tolak->assertRedirectTo(site_url('admin/rekap-juara'));
        $tolak->assertSessionHas('pesan_galat');
        $this->assertSame('Kelompok Muda', RekapJuara::namaTersimpan()[(string) $this->idInduk['ku10']]);

        // Kosong: kembali ke nama kelompok umur.
        $this->kirimSebagaiAdmin('admin/rekap-juara/nama', ['nama' => [$kunci => '']])->assertRedirectTo(site_url('admin/rekap-juara'));
        $this->assertSame([], RekapJuara::namaTersimpan());
        $this->assertSame('KU 10', RekapJuara::judul((new RekapJuara())->data()[0]));
    }

    public function testUnduhPdfDanExcel(): void
    {
        $this->siapkanJuara();
        $kunci = 'ku-' . $this->idInduk['ku10'];

        foreach (['admin/rekap-juara/pdf', 'admin/rekap-juara/pdf?kelompok=' . $kunci . '&kertas=f4', 'hasil/rekap-juara/pdf', 'hasil/rekap-juara/pdf?kelompok=' . $kunci] as $alamat) {
            $pdf = str_starts_with($alamat, 'admin/') ? $this->bukaSebagaiAdmin($alamat) : $this->get($alamat);
            $pdf->assertOK();
            $this->assertStringStartsWith('application/pdf', $pdf->response()->getHeaderLine('Content-Type'), $alamat);
            $this->assertStringStartsWith('%PDF', $pdf->response()->getBody(), $alamat);
        }

        $this->assertStringContainsString('RekapJuara_KU10_', $this->bukaSebagaiAdmin('admin/rekap-juara/pdf?kelompok=' . $kunci)->response()->getHeaderLine('Content-Disposition'));
        $this->assertTidakDitemukan(fn () => $this->bukaSebagaiAdmin('admin/rekap-juara/pdf?kelompok=ku-999'));
        $this->assertTidakDitemukan(fn () => $this->get('hasil/rekap-juara/excel?kelompok=ku-999'));

        // PDF admin memuat nomor belum terbit; PDF publik tidak.
        $html = (new UnduhanRekapJuara((new RekapJuara())->data(), false))->html();
        $this->assertStringContainsString('REKAP JUARA', $html);
        $this->assertStringContainsString('Frog Jump', $html);
        // K381: dokumen tidak menyebut keadaan terbit; kolom Prestasi.
        $this->assertStringNotContainsString('belum diterbitkan', $html);
        $this->assertStringNotContainsString('belum terbit', $html);
        $this->assertStringContainsString('>Prestasi<', $html);
        $this->assertStringNotContainsString('Hasil akhir terbaik', $html);
        $this->assertStringNotContainsString('Frog Jump', (new UnduhanRekapJuara(RekapJuara::berisi((new RekapJuara())->data(true)), true))->html());

        $lembar = $this->bacaExcel($this->bukaSebagaiAdmin('admin/rekap-juara/excel'));
        $this->assertSame(array_values(['nomor' => 'Nomor lomba'] + UnduhanRekapJuara::kolom()), $lembar[0]);
        $this->assertContains('SD KARANGAN MAJU – Regu B', array_column($lembar, 4), 'Regu di kolom Sekolah, Nama kosong (K381).');
        $this->assertNotContains('SD KARANGAN MAJU – Regu B', array_column($lembar, 3));

        $publik = $this->bacaExcel($this->get('hasil/rekap-juara/excel?kelompok=' . $kunci));
        $this->assertSame(['Lari 60 m putra – KU 10', 1, '2001', 1], [$publik[1][0], (int) $publik[1][1], (string) $publik[1][2], (int) $publik[1][6]]);
        $this->assertCount(3, $publik, 'Judul dan dua juara Lari 60 m putra.');
    }

    /**
     * Dua sekolah: Final Lari 60 m putra (terbit) dan Frog Jump putra (belum
     * terbit); Kanga's Escape (belum terbit) dengan dua regu dari satu sekolah.
     */
    private function siapkanJuara(): void
    {
        $status = new StatusPembayaran();
        $reguB  = $this->timPanel('kanga', 4, ['regu' => ['kanga' => ['regu' => 'B', 'peran' => 'inti']]]);
        $a      = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog'], 'nomor_dada' => '2001']), ...$this->timPanel('kanga', 4), ...$reguB]]);
        $b      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog'], 'nomor_dada' => '2002']), ...$this->timPanel('kanga', 4)]]);
        $status->tandaiLunas($a['id']);
        $status->tandaiLunas($b['id']);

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
     * @return list<list<mixed>>
     */
    private function bacaExcel(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        $this->assertStringStartsWith(EksporExcel::MIME, $tanggapan->getHeaderLine('Content-Type'));

        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-rekap-juara-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            return IOFactory::load($berkas)->getSheet(0)->toArray();
        } finally {
            @unlink($berkas);
        }
    }
}
