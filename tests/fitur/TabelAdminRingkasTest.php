<?php

use App\Libraries\KelasTombol;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Tabel panel ringkas (F16-08, K324): ukuran tombol `ringkas` untuk sel tabel
 * dan baris daftar, kolom pendek selebar isinya, tombol saringan di sel
 * terakhir kisi saringan, bilah atas tabel satu baris, dan tabel atau daftar
 * lebih dari 25 baris berhalaman. Tata letak di peramban diperiksa lewat
 * tangkapan layar; uji ini menjaga markah dan kelasnya.
 *
 * @internal
 */
final class TabelAdminRingkasTest extends UjiBasisData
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

    public function testUkuranTombolRingkas(): void
    {
        // 44 px di layar sentuh, 36 px mulai `lg` dengan tetikus; tidak berganti baris.
        foreach ([KelasTombol::UKURAN_PANEL['ringkas'], KelasTombol::UKURAN['ringkas']] as $kelas) {
            $this->assertMatchesRegularExpression('/(^| )min-h-11( |$)/', $kelas);
            $this->assertStringContainsString('lg:pointer-fine:min-h-9', $kelas);
            $this->assertStringContainsString('whitespace-nowrap', $kelas);
        }

        $tombol = komponen('tombol', ['label' => 'Ubah', 'ukuran' => 'ringkas', 'varian' => 'kedua', 'panel' => true]);
        $this->assertStringContainsString(KelasTombol::RINGKAS, $tombol);
        $this->assertStringContainsString('rounded-lg', $tombol);

        // Ukuran lama tidak berubah (dipakai banyak halaman).
        $this->assertStringContainsString('lg:min-h-8', KelasTombol::UKURAN_PANEL['kecil']);
        $this->assertSame('min-h-11 px-3 py-1.5 text-sm', KelasTombol::KECIL);
    }

    public function testTombolSaringanDiSelTerakhirKisi(): void
    {
        foreach (['admin/atlet', 'admin/pendaftaran', 'admin/sekolah', 'admin/daftar-ulang/rekap', 'admin/daftar-ulang/rekap/atlet', 'admin/riwayat'] as $alamat) {
            $xpath  = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
            $tombol = $xpath->query('//form[@data-saringan-tabel]/*[@data-tombol-aksi]');
            $this->assertSame(1, $tombol->length, $alamat);
            $this->assertStringNotContainsString('col-span', $tombol->item(0)->getAttribute('class'), $alamat . ': tombol tidak di baris sendiri.');
            $this->assertSame(0, $xpath->query('//form[@data-saringan-tabel]/*[@data-tombol-aksi]/following-sibling::*')->length, $alamat . ': sel terakhir.');
        }
    }

    public function testKolomPendekSelebarIsinya(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/atlet'));
        $this->assertStringContainsString('w-px whitespace-nowrap', $xpath->query('//table[@id="tabel-atlet"]//th[@data-kolom="nomor_dada"]')->item(0)->getAttribute('class'));
        $this->assertStringNotContainsString('w-px', $xpath->query('//table[@id="tabel-atlet"]//th[@data-kolom="nama"]')->item(0)->getAttribute('class'));

        // tabel-admin.js memasang kelas lebar dari judul ke sel tabel sisi server.
        $js = (string) file_get_contents(FCPATH . 'aset/js/tabel-admin.js');
        $this->assertStringContainsString("k === 'w-px'", $js);
        $this->assertStringContainsString("'w-px whitespace-nowrap text-end text-gray-500'", $js);
    }

    public function testBilahAtasTabelSatuBaris(): void
    {
        $js = (string) file_get_contents(FCPATH . 'aset/js/tabel-admin.js');

        // Cari di kanan, lebar tetap mulai `sm`; saringan kolom sebaris dengan jumlah baris di kiri.
        $this->assertStringContainsString("end: 'dt-layout-end w-full sm:ms-auto sm:w-auto'", $js);
        $this->assertStringContainsString('sm:w-60 sm:flex-none', $js);
        $this->assertStringContainsString("kiri.push('pageLength')", $js);
        $this->assertStringNotContainsString('tata.top2', $js);
    }

    public function testNomorLombaBerhalamanBawaan(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba'));
        $tabel = $xpath->query('//table[@id="tabel-nomor-lomba"][@data-tabel-klien]');
        $this->assertSame(1, $tabel->length);
        $this->assertFalse($tabel->item(0)->hasAttribute('data-panjang'), 'Bawaan 25 baris per halaman (K324 butir 3).');

        // Kotak centang dan bilah tindakan F16-11 tetap ada.
        $this->assertGreaterThan(0, $xpath->query('//table[@id="tabel-nomor-lomba"]//input[@name="nomor[]"]')->length);
        $this->assertSame(1, $xpath->query('//form[@id="ubah-cara-start-massal"]')->length);
        $this->assertGreaterThan(0, $xpath->query('//table[@id="tabel-nomor-lomba"]//a[contains(@class, "lg:pointer-fine:min-h-9")]')->length, 'Tombol Ubah ringkas.');
    }

    public function testDaftarTanpaTabelBerhalamanTanpaDataTables(): void
    {
        $this->db->table('teks_berjalan')->insert(['teks' => 'Teks karangan', 'urutan' => 1, 'aktif' => 1]);

        $hasil = $this->bukaSebagaiAdmin('admin/pengaturan/teks-berjalan');
        $hasil->assertOK();
        $html = (string) $hasil->getBody();
        $this->assertSame(1, $this->xpathDari($hasil)->query('//ol[@data-daftar-berhalaman]/li[@data-butir-teks]')->length);
        $this->assertStringContainsString('aset/js/tabel-admin.js', $html);
        $this->assertStringNotContainsString('dataTables.min.js', $html);
    }
}
