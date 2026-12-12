<?php

use App\Libraries\Hasil\AturanBagi;
use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\DokumenHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SemuaHasilBabak;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Istilah;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\HasilBukuContoh;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Aturan yang bisa dinyalakan dan dimatikan (F17-60, K409): centang Aktif
 * tiap aturan lolos dan aturan bagi babak, sakelar utama Pakai aturan lolos,
 * sakelar dokumen tanda lolos Q/q, dan kolom Q/q di halaman serta PDF Semua
 * hasil babak. Contoh: Lari 60 m KU 10 Putra, Penyisihan dua heat ke Final.
 * Semua nama dan NISN karangan.
 *
 * @internal
 */
final class SakelarAturanLolosTest extends UjiBasisData
{
    use HasilBukuContoh;
    use KirimFormulir;
    use PanelDataContoh;

    private const LOLOS = 'admin/pengaturan/aturan-lolos';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testAturanLolosAktifDanSakelarUtama(): void
    {
        $this->siapkanHasil();
        // Aturan 2 heat 1 + 4 supaya Q dan q sama-sama muncul.
        $isian = array_map(AturanLolos::keIsian(...), AturanLolos::BAWAAN);
        $isian[0]['juara'] = '1';
        $isian[0]['waktu'] = '4';
        $this->kirimSebagaiAdmin(self::LOLOS, ['aturan' => $isian, 'pakai' => '1'])->assertRedirectTo(site_url(self::LOLOS));
        $this->assertSame(['Q', 'Q', 'q', 'q', 'q', ''], $this->tandaPdf());

        // Halaman: sakelar utama dan centang Aktif tiap aturan tercentang, tanpa lencana Tidak aktif.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::LOLOS));
        $this->assertSame('checked', $xpath->query('//input[@name="pakai"][@type="checkbox"]')->item(0)?->getAttribute('checked'));
        $this->assertSame(6, $xpath->query('//input[@data-aturan-aktif][@checked]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-aturan-mati]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-aturan-lolos-mati]')->length);

        // Aturan 1 dimatikan: tetap tersimpan, dilewati; Final dari 2 heat kembali ke waktu gabungan (K371).
        $isian[0]['aktif'] = '0';
        $this->kirimSebagaiAdmin(self::LOLOS, ['aturan' => $isian, 'pakai' => '1'])->assertRedirectTo(site_url(self::LOLOS));
        $this->assertFalse(AturanLolos::semua()[0]['aktif']);
        $this->assertCount(5, AturanLolos::semua());
        $this->assertSame(['q', 'q', 'q', 'q', 'q', ''], $this->tandaPdf());
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::LOLOS));
        $this->assertSame(1, $xpath->query('//*[@data-aturan-baris="1"]//*[@data-aturan-mati]')->length);
        $this->assertNull($xpath->query('//input[@name="aturan[0][aktif]"][@type="checkbox"]')->item(0)?->getAttribute('checked') ?: null);

        // Nyala lagi, lalu sakelar utama dimatikan: semua aturan dilewati, aturannya tetap.
        $isian[0]['aktif'] = '1';
        $this->kirimSebagaiAdmin(self::LOLOS, ['aturan' => $isian, 'pakai' => '0'])->assertRedirectTo(site_url(self::LOLOS));
        $this->assertFalse(AturanLolos::aktif());
        $this->assertTrue(AturanLolos::semua()[0]['aktif']);
        $this->assertNull(AturanLolos::pilih(['nama' => 'Lari 60 m', 'jenis_hasil' => 'waktu'], 'Final', 2));
        $this->assertSame(['q', 'q', 'q', 'q', 'q', ''], $this->tandaPdf());
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::LOLOS));
        $this->assertSame(1, $xpath->query('//*[@data-aturan-lolos-mati]')->length);
        $this->assertSame('', (string) $xpath->query('//input[@name="pakai"][@type="checkbox"]')->item(0)?->getAttribute('checked'));

        // Kiriman tanpa sakelar utama tidak mengubahnya; dinyalakan lagi.
        $this->kirimSebagaiAdmin(self::LOLOS, ['aturan' => $isian]);
        $this->assertFalse(AturanLolos::aktif());
        $this->kirimSebagaiAdmin(self::LOLOS, ['aturan' => $isian, 'pakai' => '1']);
        $this->assertTrue(AturanLolos::aktif());
        $this->assertSame(['Q', 'Q', 'q', 'q', 'q', ''], $this->tandaPdf());
    }

    public function testAturanBagiBabakAktif(): void
    {
        $alamat = 'admin/pengaturan/aturan-bagi';
        $isian  = array_map(static fn (array $a): array => array_map(static fn (mixed $v): string => $v === null ? '' : (is_bool($v) ? ($v ? '1' : '0') : (string) $v), $a), AturanBagi::BAWAAN);
        $isian[0]['aktif'] = '0';
        $this->kirimSebagaiAdmin($alamat, ['aturan' => $isian])->assertRedirectTo(site_url($alamat));

        $this->assertSame([false, true], array_column(AturanBagi::semua(), 'aktif'));
        // Final satu heat lari tidak lagi lintasan tetap 4, 5, 3, …: aturan berikutnya (diacak) dipakai.
        $this->assertSame('acak', AturanBagi::pilih(['nama' => 'Lari 60 m'], 'Final', true, 1)['lintasan'] ?? null);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame(1, $xpath->query('//*[@data-aturan-baris="1"]//*[@data-aturan-mati]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-aturan-baris="2"]//*[@data-aturan-mati]')->length);
        $this->assertSame(2, $xpath->query('//input[@data-aturan-aktif][@checked]')->length, 'Aturan 2 dan baris baru tercentang.');
    }

    public function testSemuaHasilBabakBertandaLolosDanSakelarDokumen(): void
    {
        $this->siapkanHasil();
        $penyisihan = $this->babak['penyisihan'];

        // Halaman panel dan PDF Semua hasil: kolom Lolos urut waktu gabungan, dengan kalimat aturan.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $penyisihan . '/semua'));
        $this->assertSame(['Q', 'Q', 'Q', 'Q', 'Q', ''], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('//table[@data-tabel-semua-hasil]//td[@data-tanda-lolos]'))));
        $this->assertStringContainsString('Lolos ke babak berikutnya', (string) $xpath->query('//*[@data-aturan-lolos]')->item(0)?->textContent);
        $pdf = SemuaHasilBabak::dari($penyisihan)->html();
        $this->assertStringContainsString('data-aturan-lolos', $pdf);
        // Final tanpa babak sesudahnya: tanpa kolom Lolos.
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $this->babak['final'] . '/semua'))->query('//td[@data-tanda-lolos]')->length);

        // Sakelar dokumen: tanda lolos dimatikan, CR dan teks gabungan tetap.
        $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'dokumen' => '1', 'tanda_rekor' => '1', 'teks_gabungan' => '1']);
        $this->assertFalse(DokumenHasil::tandaLolos());
        $this->assertTrue(DokumenHasil::tandaRekor());
        $this->assertSame([], $this->tandaPdf(), 'PDF hasil nomor tanpa kolom Q/q.');
        $this->assertStringNotContainsString('Lolos ke babak berikutnya', $this->htmlNomor());
        $this->assertStringNotContainsString('data-aturan-lolos', SemuaHasilBabak::dari($penyisihan)->html());
        $this->assertNotContains('Lolos', $this->judulExcel($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->idInduk['lari60putra'] . '/excel')));
        $this->assertNotContains('Lolos', $this->judulExcel($this->bukaSebagaiAdmin('admin/hasil/babak/' . $penyisihan . '/semua/excel')));

        // Web dan halaman panel tetap menampilkannya.
        $this->assertSame(5, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $penyisihan . '/semua'))->query('//td[@data-tanda-lolos][normalize-space()="Q"]')->length);
        $web = $this->xpathDari($this->get('hasil/' . $this->idInduk['lari60putra']));
        $this->assertSame(['Q', 'Q', 'Q'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($web->query('(//*[@data-tampilan="resmi"]//table[@data-tabel-hasil])[1]//tr[@data-baris]/td[last()]'))));

        // Halaman pengaturan menyimpan pilihannya.
        $this->assertSame(2, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/hasil'))->query('//*[@data-dokumen-hasil]//input[@type="checkbox"][@checked]')->length);
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/hasil'))->query('//input[@id="tanda_lolos"][@checked]')->length);
    }

    private function htmlNomor(): string
    {
        $hasil = new HasilLomba();
        $nomor = $hasil->nomor($this->idInduk['lari60putra']);

        return (new UnduhanHasil($nomor, $hasil->semuaBabak($nomor)))->html();
    }

    /**
     * Kolom Q/q tabel gabungan Penyisihan di PDF hasil nomor (tabel ke-4:
     * kop, heat 1, heat 2, gabungan), urut baris; kosong bila tanpa kolom
     * (judul kolom terakhir bukan kosong).
     *
     * @return list<string>
     */
    private function tandaPdf(): array
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8">' . $this->htmlNomor());
        $xpath = new DOMXPath($dom);
        $tabel = $xpath->query('//table')->item(3);
        $judul = $xpath->query('.//th', $tabel);

        if ($judul->length === 0 || trim((string) $judul->item($judul->length - 1)?->textContent) !== '') {
            return [];
        }

        return array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('.//tr[td]/td[last()]', $tabel)));
    }

    /**
     * @return list<string> judul kolom lembar pertama
     */
    private function judulExcel(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);

        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-sakelar-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            return array_map('strval', IOFactory::load($berkas)->getSheet(0)->toArray()[0]);
        } finally {
            @unlink($berkas);
        }
    }
}
