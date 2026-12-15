<?php

use App\Libraries\Hasil\BukuLomba;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Istilah;
use App\Libraries\Unggahan;
use Tests\Support\HasilBukuContoh;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Buku Lomba (F17-32, K358): hasil per hari, satu atau beberapa hari dalam
 * satu PDF, termasuk babak belum terbit dengan catatan, tanpa tanda CR,
 * perolehan medali sampai hari terakhir yang dipilih, peringatan babak yang
 * belum siap di halaman menu, dan pilihan Hanya hasil terbaik (F17-31).
 * Semua nama dan NISN karangan.
 *
 * @internal
 */
final class BukuLombaTest extends UjiBasisData
{
    use HasilBukuContoh;
    use KirimFormulir;
    use PanelDataContoh;

    private string $folder = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->folder = WRITEPATH . 'uji-buku-lomba-' . bin2hex(random_bytes(4));
        mkdir($this->folder . '/buku', 0755, true);
        Unggahan::gantiFolderDasar($this->folder);
        Istilah::lupakan();
        helper('filesystem');
        delete_files(BukuLomba::FOLDER_TEMBOLOK);
    }

    protected function tearDown(): void
    {
        Unggahan::gantiFolderDasar(null);

        if ($this->folder !== '') {
            delete_files($this->folder, true);
            @rmdir($this->folder);
        }

        delete_files(BukuLomba::FOLDER_TEMBOLOK);
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testDataPerHariCatatanMedaliDanTanpaCr(): void
    {
        $this->siapkanBelumSiap();
        $buku = new BukuLomba();

        $this->assertSame([self::RABU, self::KAMIS], $buku->hari());
        $this->assertSame([self::RABU, self::KAMIS], BukuLomba::pilihHari([self::KAMIS, self::RABU, self::KAMIS], $buku->hari()));
        $this->assertNull(BukuLomba::pilihHari(['2027-01-01'], $buku->hari()));
        $this->assertSame([self::RABU], BukuLomba::pilihHari(self::RABU, $buku->hari()));

        $rabu = $buku->data([self::RABU]);
        $this->assertSame(self::RABU, $rabu['tanggal']);
        $this->assertSame('HASIL LOMBA', $rabu['dokumen']);
        $this->assertSame([self::RABU], array_values(array_unique(array_column($rabu['event'], 'hari'))));
        $this->assertStringStartsWith('h20261209-nomor-', $rabu['event'][0]['kunci']);

        // Lari 60 m putra punya Penyisihan Rabu dan Final Kamis: dua bagian hari dengan kunci berbeda.
        $dua   = $buku->data([self::RABU, self::KAMIS]);
        $lari  = array_values(array_filter($dua['event'], fn (array $e): bool => $e['id'] === $this->idInduk['lari60putra']));
        $this->assertSame([self::RABU, self::KAMIS], array_column($lari, 'hari'));
        $this->assertSame(['Penyisihan'], array_column($lari[0]['babak'], 'nama'));
        $this->assertSame(['Final'], array_column($lari[1]['babak'], 'nama'));
        // Tanda CR tidak dicetak (Final Kamis memecahkan rekor di Buku Hasil).
        $this->assertSame(['', '', '', '', ''], array_column($lari[1]['babak'][0]['baris'], 'rekor'));

        // Babak belum terbit tetap tercetak dengan catatan; peringkat kosong dicatat.
        $event = array_column($dua['event'], null, 'id');
        $this->assertSame('Belum terbit', $event[$this->idInduk['lari80putri']]['babak'][0]['catatan']);
        $this->assertSame('1 peserta belum berperingkat', $event[$this->idInduk['lari60putri']]['babak'][0]['catatan']);

        // Peringatan per hari: babak tanpa hasil, peringkat belum lengkap, belum terbit.
        $rabuCek = array_column($dua['peringatan'][self::RABU], 'catatan', 'id');
        $this->assertSame(['1 peserta belum berperingkat'], $rabuCek[$this->babak['putri']]);
        $this->assertSame(['Belum ada hasil'], $rabuCek[$this->babak['kanga_semi']]);
        $this->assertSame(['Belum terbit'], array_column($dua['peringatan'][self::KAMIS], 'catatan', 'id')[$this->babak['belum']]);
        $this->assertSame(3, BukuLomba::jumlahPeringatan($dua));

        // Medali sampai hari terakhir yang dipilih: Rabu tanpa Final Kamis.
        $emas = static fn (array $data): int => array_sum(array_map(static fn (array $ku): int => array_sum(array_column($ku['baris'], 'emas')), $data['medali']));
        $this->assertSame(self::RABU, $rabu['medali_sampai']);
        $this->assertSame(3, $emas($rabu));
        $this->assertSame(7, $emas($dua));

        // Hanya hasil terbaik (F17-31): tanpa seri percobaan.
        $lj = array_column($buku->data([self::RABU], true)['event'], null, 'id')[$this->idInduk['frog']]['babak'][0];
        $this->assertSame(0, $lj['percobaan']);
    }

    public function testHalamanPeringatanDanUnduhan(): void
    {
        $this->siapkanBelumSiap();

        $this->assertBelumMasukDialihkan('admin/buku-lomba');
        $this->assertBelumMasukDialihkan('admin/buku-lomba/pdf?hari[]=' . self::RABU);

        $halaman = $this->bukaSebagaiAdmin('admin/buku-lomba');
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame([self::RABU, self::KAMIS], array_map(static fn (DOMElement $li): string => $li->getAttribute('data-hari-buku'), iterator_to_array($xpath->query('//*[@id="hari-buku-lomba"]/li'))));
        $this->assertSame(2, $xpath->query('//*[@id="pilih-buku-lomba"]//input[@type="checkbox"][@name="hari[]"][@checked]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="isi"]/option[@value="terbaik"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="kertas"]/option[@value="a4"][@selected]')->length);
        $this->assertSame(site_url('admin/hasil/babak/' . $this->babak['kanga_semi']), $xpath->query('//*[@id="peringatan-hari-' . self::RABU . '"]//li[@data-cek-babak="' . $this->babak['kanga_semi'] . '"]/a')->item(0)?->getAttribute('href'));
        $this->assertStringContainsString('Belum terbit', (string) $xpath->query('//*[@id="peringatan-hari-' . self::KAMIS . '"]')->item(0)?->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-buku-lomba-lengkap]')->length);
        // Kartu hari dalam kisi dua kolom di layar lebar, daftar ringkas lewat skrip; tanpa skrip semua butir tampil (F17-50, K378).
        $this->assertSame(2, $xpath->query('//*[@id="peringatan-buku-lomba"]/div[@data-kisi-peringatan][contains(@class, "grid")][contains(@class, "lg:grid-cols-2")]/*[@data-peringatan-hari]')->length);
        foreach ([self::RABU, self::KAMIS] as $hari) {
            $this->assertSame(1, $xpath->query('//*[@id="peringatan-hari-' . $hari . '"]//ul[@id="daftar-cek-' . $hari . '"][@data-daftar-ringkas="5"]')->length, $hari);
        }
        $this->assertSame(0, $xpath->query('//ul[@data-daftar-ringkas]/li[@hidden] | //*[@data-daftar-ringkas-tombol]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "daftar-ringkas.js")]')->length);
        // Satu baris peringatan per hari yang perlu diperiksa, sebelum tombol unduh (K390 butir 3).
        $baris = $xpath->query('//*[@id="pilih-buku-lomba"]//*[@data-peringatan-unduh]');
        $this->assertSame([self::RABU, self::KAMIS], array_map(static fn (DOMElement $li): string => $li->getAttribute('data-peringatan-unduh'), iterator_to_array($baris)));
        $this->assertMatchesRegularExpression('/^Rabu: \d+ dari \d+ babak perlu diperiksa, dicetak dengan catatan$/', trim((string) $baris->item(0)?->textContent));
        $this->assertSame(1, $xpath->query('//script[contains(@src, "admin-buku-lomba.js")]')->length);
        // Menu panel.
        $this->assertSame(1, $xpath->query('//nav//a[@href="' . site_url('admin/buku-lomba') . '"]')->length);

        $unduh = $this->bukaSebagaiAdmin('admin/buku-lomba/pdf?hari[]=' . self::KAMIS . '&hari[]=' . self::RABU . '&kertas=f4&isi=terbaik');
        $unduh->assertOK();
        $this->assertStringStartsWith('application/pdf', $unduh->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('BukuLomba_HasilTerbaik_20261209-20261210', $unduh->response()->getHeaderLine('Content-Disposition'));
        $pdf = (string) $unduh->response()->getBody();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertNotSame([], glob(BukuLomba::FOLDER_TEMBOLOK . 'buku-lomba-terbaik_20261209-20261210_f4_*.pdf') ?: []);

        $teks = $this->teksPdf($pdf);
        $semua = implode("\n", $teks);
        $this->assertStringContainsString('HASIL LOMBA', $semua);
        $this->assertStringContainsString('belum ada hasil', $semua);
        $this->assertStringContainsString('Catatan: Belum terbit', $semua);
        $this->assertStringContainsString('Sampai Kamis', $semua);
        $this->assertDoesNotMatchRegularExpression('/\bCR\b/', $semua);
        // Hari Kamis mulai di halaman baru dengan judul hari.
        $kamis = array_values(array_filter($teks, static fn (string $h): bool => str_contains($h, 'KAMIS, 10 DESEMBER 2026')));
        $this->assertNotSame([], $kamis);
        $this->assertDoesNotMatchRegularExpression('/RABU, 9 DESEMBER 2026/', $kamis[0]);

        // Tanpa hari: kembali dengan pesan.
        $tanpa = $this->bukaSebagaiAdmin('admin/buku-lomba/pdf');
        $tanpa->assertRedirectTo(site_url('admin/buku-lomba'));
        $this->assertSame('Pilih minimal satu hari.', session('pesan_galat'));
        $salah = $this->bukaSebagaiAdmin('admin/buku-lomba/pdf?hari[]=2027-01-01');
        $salah->assertRedirectTo(site_url('admin/buku-lomba'));
    }

    public function testSampulSendiriAtauSampulBukuHasil(): void
    {
        $this->assertNull(BukuLomba::sampul());
        $hasil = str_repeat('a', 32) . '.jpg';
        $lomba = str_repeat('b', 32) . '.jpg';
        file_put_contents($this->folder . '/buku/' . $hasil, 'JPG');
        file_put_contents($this->folder . '/buku/' . $lomba, 'JPG');

        setting('Buku.sampul_hasil', 'unggahan/buku/' . $hasil);
        $this->assertStringEndsWith($hasil, (string) BukuLomba::sampul());

        setting('Buku.sampul_lomba', 'unggahan/buku/' . $lomba);
        $this->assertStringEndsWith($lomba, (string) BukuLomba::sampul());

        $this->bukaSebagaiAdmin('admin/pengaturan/buku')->assertSee('Sampul Buku Lomba');
    }

    /**
     * Data contoh Buku Hasil ditambah: Lari 60 m putri satu peserta tanpa
     * peringkat, dan babak Semi final Kanga's Escape Rabu tanpa hasil.
     */
    private function siapkanBelumSiap(): void
    {
        $this->siapkanHasil();
        $this->db->table('hasil')->where('babak_id', $this->babak['putri'])->where('atlet_id', $this->atlet['Atlet Putri 2'])->update(['peringkat' => null]);
        $id = (new HasilLomba())->tambahBabak($this->idInduk['kanga'], 'Semi final', false, 'kosong')['id'];
        $this->db->table('babak')->where('id', $id)->update(['tanggal' => self::RABU, 'jam_mulai' => '07:00:00']);
        $this->babak['kanga_semi'] = $id;
    }

    /**
     * Teks per halaman PDF (pdftotext), atau lewati uji bila alatnya tidak ada.
     *
     * @return list<string>
     */
    private function teksPdf(string $pdf): array
    {
        if (trim((string) shell_exec('command -v pdftotext')) === '') {
            $this->markTestSkipped('pdftotext tidak terpasang.');
        }

        $berkas = $this->folder . '/buku-lomba.pdf';
        file_put_contents($berkas, $pdf);

        // Simpan untuk diperiksa mata: BUKU_SIMPAN=/folder vendor/bin/phpunit --filter BukuLomba
        if (is_string(getenv('BUKU_SIMPAN')) && getenv('BUKU_SIMPAN') !== '') {
            copy($berkas, rtrim((string) getenv('BUKU_SIMPAN'), '/') . '/' . $this->name() . '.pdf');
        }

        return explode("\f", (string) shell_exec('pdftotext -layout ' . escapeshellarg($berkas) . ' -'));
    }
}
