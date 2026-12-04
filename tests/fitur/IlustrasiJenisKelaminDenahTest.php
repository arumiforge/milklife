<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Ilustrasi nomor lomba per jenis kelamin (K243, F14-08) di Jadwal publik dan
 * halaman depan, dengan gambar lama sebagai cadangan; denah venue diperbesar
 * di halaman yang sama (K246).
 *
 * Gambar tiruan ditaruh di folder gambar uji (`GambarCodexKosong`), jadi uji
 * tidak bergantung pada berkas Codex G14-01 yang sudah atau belum ada.
 *
 * @internal
 */
final class IlustrasiJenisKelaminDenahTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const HARI1 = '2026-12-09';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
        setting('HalamanDepan.tampil_jadwal', true);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testJadwalMemakaiGambarPutraPutriDanCadangan(): void
    {
        $hasil = new HasilLomba();
        $babak = [
            'putra'   => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'],
            'putri'   => $hasil->tambahBabak($this->idInduk['lari60putri'], 'Final', true, 'kosong')['id'],
            'estafet' => $hasil->tambahBabak($this->idInduk['estafet'], 'Final', true, 'kosong')['id'],
        ];

        foreach (array_values($babak) as $i => $id) {
            (new JadwalPertandingan())->simpan($id, ['tanggal' => self::HARI1, 'jam_mulai' => sprintf('%02d:00', 8 + $i)]);
        }

        // Sebelum gambar G14-01: semua babak memakai gambar lama.
        $this->taruhGambarUji('nomor/lari-pendek.webp');
        $this->taruhGambarUji('nomor/estafet.webp');
        $this->taruhGambarUji('nomor/estafet-putra.webp');

        $lama = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI1)));
        $this->assertGambarBabak($lama, $babak['putra'], 'lari-pendek.webp');
        $this->assertGambarBabak($lama, $babak['putri'], 'lari-pendek.webp');

        // Gambar putra tiba: babak putra memakainya, babak putri tetap gambar lama sampai berkasnya ada.
        $this->taruhGambarUji('nomor/lari-pendek-putra.webp');
        $xpath = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI1)));
        $this->assertGambarBabak($xpath, $babak['putra'], 'lari-pendek-putra.webp');
        $this->assertGambarBabak($xpath, $babak['putri'], 'lari-pendek.webp');
        $this->assertGambarBabak($xpath, $babak['estafet'], 'estafet.webp', 'Nomor mixed memakai gambar lama walaupun ada gambar putra.');

        $this->taruhGambarUji('nomor/lari-pendek-putri.webp');
        $this->assertGambarBabak($this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI1))), $babak['putri'], 'lari-pendek-putri.webp');
    }

    public function testHalamanDepanKolomPutraPutriDanBarisGabungan(): void
    {
        foreach (['lari-pendek', 'lari-pendek-putra', 'estafet', 'estafet-putra', 'estafet-putri', 'kangas-escape-putra'] as $berkas) {
            $this->taruhGambarUji('nomor/' . $berkas . '.webp');
        }

        $xpath = $this->xpathDari($this->get('/'));
        $ku    = '//article[@id="lomba-ku-' . $this->idInduk['ku10'] . '"]';
        $src   = fn (string $jalur): array => array_map(
            static fn (DOMElement $img): string => basename((string) parse_url($img->getAttribute('src'), PHP_URL_PATH)),
            iterator_to_array($xpath->query($ku . $jalur)),
        );

        $this->assertContains('lari-pendek-putra.webp', $src('//*[@data-lomba-kolom="putra"]//li//img'));
        $this->assertSame(['lari-pendek.webp'], $src('//*[@data-lomba-kolom="putri"]//li//img'), 'Gambar putri belum ada: memakai gambar lama.');

        $beregu = $src('//li[.//*[@data-lomba-beregu-kepala]]//img');
        $this->assertContains('kangas-escape-putra.webp', $beregu, 'Beregu putra memakai gambar putra.');
        $this->assertContains('estafet.webp', $beregu, 'Estafet mixed memakai gambar lama.');
        $this->assertNotContains('estafet-putra.webp', $beregu);
    }

    public function testDenahDiperbesarDiHalamanYangSama(): void
    {
        $xpath = $this->xpathDari($this->get('jadwal'));

        $tautan = $xpath->query('//section[@data-denah]//a[@data-perbesar-denah]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $tautan);
        $this->assertFalse($tautan->hasAttribute('target'), 'Denah tidak membuka tab baru (K246).');
        $this->assertStringContainsString('aset/gambar/jadwal/denah-venue-seri-2.webp', $tautan->getAttribute('href'), 'Tanpa JavaScript tautan tetap membuka gambar.');
        $this->assertSame('dialog', $tautan->getAttribute('aria-haspopup'));
        $this->assertStringContainsString('Perbesar denah', $tautan->textContent);
        $this->assertSame(0, $xpath->query('//*[@target="_blank"][contains(@href, "denah")]')->length);

        $jendela = '//dialog[@data-penampil-denah][@aria-labelledby="judul-penampil-denah"]';
        $this->assertSame(1, $xpath->query($jendela . '//*[@id="judul-penampil-denah"]')->length);
        $this->assertStringContainsString('denah-venue-seri-2.webp', $xpath->query($jendela . '//img[@data-denah-gambar]')->item(0)?->getAttribute('src'));

        foreach (['kecil' => 'Perkecil denah', 'besar' => 'Perbesar denah', 'awal' => 'Ukuran awal', 'tutup' => 'Tutup'] as $aksi => $nama) {
            $tombol = $xpath->query($jendela . '//button[@type="button"][@data-denah-aksi="' . $aksi . '"]')->item(0);
            $this->assertInstanceOf(DOMElement::class, $tombol, $aksi);
            $this->assertStringContainsString($nama, $tombol->getAttribute('aria-label') . $tombol->textContent, $aksi);
        }

        $this->assertSame(1, $xpath->query('//script[contains(@src, "aset/js/denah.js")]')->length);
        $this->assertFileExists(FCPATH . 'aset/js/denah.js');
    }

    private function assertGambarBabak(DOMXPath $xpath, int $babak, string $berkas, string $pesan = ''): void
    {
        $gambar = $xpath->query('//*[@data-babak="' . $babak . '"]//img');
        $this->assertSame(2, $gambar->length, 'Kartu ponsel dan baris tabel. ' . $pesan);

        foreach ($gambar as $img) {
            $this->assertSame($berkas, basename((string) parse_url($img->getAttribute('src'), PHP_URL_PATH)), $pesan);
        }
    }
}
