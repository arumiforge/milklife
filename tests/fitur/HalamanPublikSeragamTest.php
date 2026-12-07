<?php

use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman publik seragam (F14-10, K247 butir 3, K248): pita judul bersama,
 * jejak di subhalaman, tabel berbingkai dan berkepala gradasi yang sama,
 * judul kolom nomor atlet "BIB", dan satu peta warna medali.
 *
 * @internal
 */
final class HalamanPublikSeragamTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private int $babak = 0;
    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');
        service('cache')->clean();

        foreach (['HalamanDepan.tampil_jadwal', 'HalamanDepan.tampil_peserta', 'HalamanDepan.tampil_seri', 'Rekor.tampil', 'Videotron.tampil'] as $kunci) {
            service('settings')->set($kunci, true);
        }

        $atlet = [];

        for ($i = 0; $i < 3; $i++) {
            $atlet[] = $this->atletPanel(['nomor_dada' => (string) (2001 + $i)]);
        }
        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => $atlet]);

        // Final Lari 60 m putra: hasil terbit, berjadwal, heat dikunci.
        $this->nomor = $this->idInduk['lari60putra'];
        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $this->nomor . '/babak', ['nama' => 'Final', 'final' => '1', 'isi' => 'semua']);
        $this->babak = (int) $this->db->table('babak')->where('nomor_lomba_id', $this->nomor)->get()->getRow()->id;
        $isi         = [];

        foreach ($this->db->table('hasil')->where('babak_id', $this->babak)->orderBy('id')->get()->getResultArray() as $i => $h) {
            $isi[$h['id']] = ['prestasi' => '9,' . (5 + $i) . '0', 'keterangan' => '', 'peringkat' => (string) ($i + 1), 'lintasan' => (string) ($i + 1)];
            $this->db->table('hasil')->where('id', $h['id'])->update(['seri' => 1]);
        }
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $this->babak, ['hasil' => $isi]);
        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $this->nomor . '/terbitkan');
        $this->db->table('babak')->where('id', $this->babak)->update(['tanggal' => '2099-12-05', 'jam_mulai' => '08:00:00', 'seri_dikunci_pada' => '2026-12-01 08:00:00']);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testSemuaHalamanPublikMemakaiPitaJudulBersama(): void
    {
        $halaman = ['jadwal', 'jadwal/' . $this->babak, 'peserta', 'bantuan', 'hasil', 'hasil/' . $this->nomor, 'hasil/klasemen', 'rekor', 'unduhan', 'cek-pendaftaran', 'layar'];

        foreach ($halaman as $alamat) {
            $hasil = $this->get($alamat);
            $hasil->assertOK();
            $xpath = $this->xpathDari($hasil);
            $this->assertSame(1, $xpath->query('//main//*[@data-pita-judul]')->length, $alamat . ': satu pita judul bersama.');
            $this->assertSame(1, $xpath->query('//main//*[@data-pita-judul]//h1')->length, $alamat . ': h1 di dalam pita.');
            $this->assertSame(1, $xpath->query('//main//h1')->length, $alamat . ': satu h1.');
        }
    }

    public function testSubhalamanMemakaiJejakTanpaTautanKembali(): void
    {
        foreach (['jadwal/' . $this->babak, 'hasil/' . $this->nomor, 'hasil/klasemen', 'rekor'] as $alamat) {
            $xpath = $this->xpathDari($this->get($alamat));
            $this->assertSame(1, $xpath->query('//nav[@data-jejak-publik]')->length, $alamat . ': jejak tampil.');
            $this->assertSame(0, $xpath->query('//*[@data-tautan-kembali]')->length, $alamat . ': tanpa tautan kembali.');
            $this->assertSame(site_url('/'), $xpath->query('//nav[@data-jejak-publik]//a')->item(0)->getAttribute('href'));
        }

        // Daftar heat: jejak ke Jadwal hari babak, tanpa alis oranye di atas judul (K164).
        $xpath = $this->xpathDari($this->get('jadwal/' . $this->babak));
        $this->assertSame(1, $xpath->query('//nav[@data-jejak-publik]//a[@href="' . site_url('jadwal/sabtu-5-des') . '"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-pita-judul]//p[contains(@class, "text-oranye-700")]')->length);
        $this->assertStringContainsString('Lari 60 m putra', $xpath->query('//h1')->item(0)->textContent);
    }

    public function testTabelPublikBerkepalaGradasiDanBingkaiSama(): void
    {
        $halaman = ['jadwal', 'hasil/' . $this->nomor, 'hasil/klasemen', 'rekor', 'peserta', 'cek-pendaftaran?kode=MAC2A0000126'];

        foreach ($halaman as $alamat) {
            $hasil = $this->get($alamat);
            $hasil->assertOK();
            $xpath = $this->xpathDari($hasil);
            // Lembar resmi (F15-16) bergaya Buku Hasil hitam-putih, tetap di bingkai bersama.
            $tabel = $xpath->query('//main//table[not(ancestor::*[@data-lembar-resmi])]');
            $this->assertGreaterThan(0, $tabel->length, $alamat . ': ada tabel.');

            foreach ($xpath->query('//main//*[@data-lembar-resmi]') as $lembar) {
                $this->assertSame(1, $xpath->query('./parent::div[contains(concat(" ", normalize-space(@class), " "), " tabel-publik-gulir ")]/parent::div[contains(concat(" ", normalize-space(@class), " "), " tabel-publik ")]', $lembar)->length, $alamat . ': lembar resmi di bingkai bersama.');
            }

            foreach ($tabel as $t) {
                $this->assertStringContainsString('kepala-tabel-publik', $xpath->query('./thead', $t)->item(0)->getAttribute('class'), $alamat . ': kepala gradasi.');
                $this->assertSame(1, $xpath->query('./ancestor::div[contains(concat(" ", normalize-space(@class), " "), " tabel-publik-gulir ")]/parent::div[contains(concat(" ", normalize-space(@class), " "), " tabel-publik ")]', $t)->length, $alamat . ': bingkai bersama.');
            }
        }

        // Panel admin tetap berkepala abu-abu (K247).
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->nomor));
        $this->assertSame(0, $admin->query('//*[contains(@class, "kepala-tabel-publik")]')->length);
    }

    public function testJudulKolomNomorAtletBib(): void
    {
        foreach (['hasil/' . $this->nomor, 'peserta', 'cek-pendaftaran?kode=MAC2A0000126'] as $alamat) {
            $hasil = $this->get($alamat);
            $xpath = $this->xpathDari($hasil);
            $this->assertGreaterThan(0, $xpath->query('//main//th[normalize-space()="BIB"]')->length, $alamat . ': kolom BIB.');
            $this->assertDoesNotMatchRegularExpression('/No\. ?[Aa]tlet/', $hasil->getBody(), $alamat);
        }

        $this->assertStringContainsString('BIB 2001', $this->get('jadwal/' . $this->babak)->getBody());
    }

    public function testWarnaMedaliSatuPeta(): void
    {
        $xpath = $this->xpathDari($this->get('hasil'));
        $this->assertStringContainsString('bg-yellow-100', $xpath->query('//*[@data-hasil-nomor]//span[normalize-space()="Juara I"]')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('bg-gray-200', $xpath->query('//*[@data-hasil-nomor]//span[normalize-space()="Juara II"]')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('bg-oranye-100', $xpath->query('//*[@data-hasil-nomor]//span[normalize-space()="Juara III"]')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('rounded-md', $xpath->query('//*[@data-hasil-nomor]//span[normalize-space()="Juara I"]')->item(0)->getAttribute('class'));

        $beranda = $this->xpathDari($this->get('/'));
        $this->assertStringContainsString('bg-yellow-100', $beranda->query('//*[@data-hasil-terbaru]//span[normalize-space()="Juara I"]')->item(0)->getAttribute('class'));

        $klasemen = $this->xpathDari($this->get('hasil/klasemen'));
        $this->assertStringContainsString('bg-yellow-100', $klasemen->query('//*[@data-juara-umum="1"]//span[normalize-space()="Juara umum I"]')->item(0)->getAttribute('class'));
    }
}
