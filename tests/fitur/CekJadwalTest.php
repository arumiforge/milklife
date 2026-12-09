<?php

use App\Controllers\CekJadwalController;
use App\Libraries\Istilah;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\CekJadwalContoh;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman publik Cek Jadwal (`/cek-jadwal`, F16-03, K319 butir 1): cari nama,
 * BIB, atau sekolah; regu lewat anggota inti dan cadangan; atlet Tidak ikut
 * tidak tampil; "Heat belum dibagi" sebelum heat dikunci; 404 selama Jadwal
 * mati; alamat `?cari=` bersih; batas permintaan per IP; tautan dari halaman
 * Jadwal. Semua nama dan NISN karangan.
 *
 * @internal
 */
final class CekJadwalTest extends UjiBasisData
{
    use CekJadwalContoh;
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');
        service('cache')->clean();
        Istilah::lupakan();
        $this->siapkanCekJadwal();
        setting('HalamanDepan.tampil_jadwal', true);
        setting('HalamanDepan.tampil_seri', true);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        Istilah::lupakan();
        parent::tearDown();
    }

    public function testRuteTerdaftar(): void
    {
        $rute = service('routes')->loadRoutes()->getRoutes('GET');

        $this->assertSame('\App\Controllers\CekJadwalController::index', $rute['cek-jadwal'] ?? null);
    }

    public function testHalamanAwalDenganPitaJudulDanKotakCari(): void
    {
        $hasil = $this->get('cek-jadwal');
        $hasil->assertOK();
        $this->assertSame('noindex', $hasil->response()->getHeaderLine('X-Robots-Tag'));

        $xpath = $this->xpathDari($hasil);
        $this->assertSame(1, $xpath->query('//main//*[@data-pita-judul]//h1[contains(., "Cek Jadwal")]')->length);
        $this->assertSame(1, $xpath->query('//nav[@data-jejak-publik]//a[@href="' . site_url('jadwal') . '"]')->length);
        $formulir = $xpath->query('//form[@data-cari-jadwal][@method="get"][@action="' . site_url('cek-jadwal') . '"]');
        $this->assertSame(1, $formulir->length);
        $this->assertSame(1, $xpath->query('.//input[@name="cari"][@type="search"]', $formulir->item(0))->length);
        $this->assertSame(1, $xpath->query('.//button[@type="submit"][contains(., "Cari")]', $formulir->item(0))->length);
        $this->assertSame(0, $xpath->query('//*[@data-atlet]')->length);
    }

    public function testCariNamaMenampilkanKartuDanTabel(): void
    {
        $hasil = $this->get('cek-jadwal?cari=budi');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $kartu = $xpath->query('//article[@data-atlet]');
        $this->assertSame(1, $kartu->length);
        $budi = $kartu->item(0);
        $this->assertSame('Budi Pelari', trim($xpath->query('.//*[@data-nama-atlet]', $budi)->item(0)->textContent));
        $this->assertStringContainsString('2001', $xpath->query('.//*[@data-bib]', $budi)->item(0)->textContent);
        $this->assertSame('SD KARANGAN MAJU', trim($xpath->query('.//*[@data-sekolah]', $budi)->item(0)->textContent));

        // Ponsel dan tabel: Penyisihan (heat dikunci) lalu Frog Jump (belum dibagi).
        $kunci = static fn (string $jalur): array => array_map(static fn (DOMElement $e): string => $e->getAttribute('data-acara'), iterator_to_array($xpath->query($jalur, $budi)));
        $harap = ['babak-' . $this->babakCek['penyisihan'], 'babak-' . $this->babakCek['frog']];
        $this->assertSame($harap, $kunci('.//ol[@data-daftar-acara]/li'));
        $this->assertSame($harap, $kunci('.//table[@data-tabel-acara]//tr[@data-acara]'));
        $this->assertSame(1, $xpath->query('.//div[contains(@class, "tabel-publik")]//thead[contains(@class, "kepala-tabel-publik")]', $budi)->length);

        $tempat = $this->tempatAtlet('Budi Pelari', 'penyisihan');
        $baris  = $xpath->query('.//table[@data-tabel-acara]//tr[@data-acara="babak-' . $this->babakCek['penyisihan'] . '"]', $budi)->item(0);
        $this->assertSame('Heat ' . $tempat['seri'] . ' · Lintasan ' . $tempat['lintasan'], trim($xpath->query('.//*[@data-tempat]', $baris)->item(0)->textContent));
        $this->assertSame(1, $xpath->query('.//a[@data-tautan-heat][@href="' . site_url('jadwal/' . $this->babakCek['penyisihan']) . '"]', $baris)->length);
        $this->assertStringContainsString('Kode 101', $xpath->query('.//ol[@data-daftar-acara]/li[1]//*[@data-kode]', $budi)->item(0)->textContent);

        $frog = $xpath->query('.//table[@data-tabel-acara]//tr[@data-acara="babak-' . $this->babakCek['frog'] . '"]', $budi)->item(0);
        $this->assertSame('Heat belum dibagi', trim($xpath->query('.//*[@data-heat-belum]', $frog)->item(0)->textContent));
        $this->assertSame(0, $xpath->query('.//a[@data-tautan-heat]', $frog)->length);

        // Tanpa NISN, tanggal lahir, dan kata Lunas (K225).
        $body = (string) $hasil->getBody();
        $this->assertStringNotContainsString('9900100', $body);
        $this->assertStringNotContainsString('2017-04-12', $body);
        $this->assertStringNotContainsString('12 April 2017', $body);
        $this->assertDoesNotMatchRegularExpression('/\blunas\b/i', strip_tags($body));
    }

    public function testCariBibDanSekolah(): void
    {
        $nama = fn (string $alamat): array => array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($this->xpathDari($this->get($alamat))->query('//*[@data-nama-atlet]')));

        $this->assertSame(['Andi Pelari'], $nama('cek-jadwal?cari=2002'));
        $this->assertSame(['Citra Lain', 'Dodi Lain'], $nama('cek-jadwal?cari=karangan+lain'));
    }

    public function testReguTampilLewatAnggotaIntiDanCadangan(): void
    {
        $xpath = $this->xpathDari($this->get('cek-jadwal?cari=kanga+maju'));
        $kanga = 'babak-' . $this->babakCek['kanga'];

        $this->assertSame(5, $xpath->query('//article[@data-atlet]')->length);
        $this->assertSame(5, $xpath->query('//article[@data-atlet]//table//tr[@data-acara="' . $kanga . '"]')->length);
        $this->assertSame(5, $xpath->query('//article[@data-atlet]//table//tr[@data-acara="' . $kanga . '"]//*[@data-regu][contains(., "Regu A")]')->length);
        // Satu cadangan: Kanga Maju 5.
        $cadangan = $xpath->query('//article[@data-atlet][.//table//*[@data-cadangan]]');
        $this->assertSame(1, $cadangan->length);
        $this->assertSame('Kanga Maju 5', trim($xpath->query('.//*[@data-nama-atlet]', $cadangan->item(0))->item(0)->textContent));
        $this->assertSame(5, $xpath->query('//article[@data-atlet]//table//tr[@data-acara="' . $kanga . '"]//*[@data-tempat]')->length);
    }

    public function testTidakIkutDanBelumLunasTidakTampil(): void
    {
        foreach (['tomo', '2099', 'belum+lunas'] as $cari) {
            $xpath = $this->xpathDari($this->get('cek-jadwal?cari=' . $cari));
            $this->assertSame(0, $xpath->query('//article[@data-atlet]')->length, $cari);
            $this->assertSame(1, $xpath->query('//*[@data-cari-kosong]')->length, $cari);
        }

        // Keadaan kosong cukup judul, tanpa saran (penjelasannya di Bantuan).
        $kosong = $this->get('cek-jadwal?cari=tomo');
        $kosong->assertSee('Atlet tidak ditemukan');
        $kosong->assertDontSee('Periksa ejaan nama');
    }

    public function testHeatBelumDikunci(): void
    {
        $xpath = $this->xpathDari($this->get('cek-jadwal?cari=citra'));
        $baris = $xpath->query('//table[@data-tabel-acara]//tr[@data-acara="babak-' . $this->babakCek['putri'] . '"]');

        $this->assertSame(1, $baris->length);
        $this->assertSame('Heat belum dibagi', trim($xpath->query('.//*[@data-heat-belum]', $baris->item(0))->item(0)->textContent));
        $this->assertSame(0, $xpath->query('.//*[@data-tempat]', $baris->item(0))->length);
        $this->assertSame(1, $xpath->query('//ol[@data-daftar-acara]/li//*[@data-heat-belum]')->length);
    }

    public function testTeksPendekMemintaTigaHuruf(): void
    {
        $hasil = $this->get('cek-jadwal?cari=bu');
        $hasil->assertOK();
        $hasil->assertSee(CekJadwalController::PESAN_PENDEK);
        $this->assertSame(0, $this->xpathDari($hasil)->query('//article[@data-atlet]')->length);
    }

    public function testAlamatCariBersih(): void
    {
        $alih = function (string $cari): string {
            $hasil = $this->get('cek-jadwal', ['cari' => $cari]);
            $hasil->assertStatus(301);

            return (string) $hasil->getRedirectUrl();
        };

        $this->assertSame(site_url('cek-jadwal'), $alih('   '));
        $this->assertSame(site_url('cek-jadwal') . '?cari=budi%20pelari', $alih(' budi  pelari '));
        $this->assertSame(site_url('cek-jadwal'), $alih(''));
        $this->get('cek-jadwal', ['cari' => 'budi pelari'])->assertOK();
    }

    public function testJadwalMatiMenjawab404(): void
    {
        setting('HalamanDepan.tampil_jadwal', false);

        foreach (['cek-jadwal', 'cek-jadwal?cari=budi'] as $alamat) {
            try {
                $this->get($alamat);
                $this->fail('Cek Jadwal seharusnya 404 selama halaman Jadwal mati.');
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testDibatasiThrottler(): void
    {
        service('throttler')->setTestTime(time());

        for ($ke = 1; $ke <= CekJadwalController::BATAS_PENCARIAN; $ke++) {
            $this->get('cek-jadwal?cari=' . ($ke % 2 === 0 ? 'budi' : '2002'))->assertStatus(200);
        }

        $ditolak = $this->get('cek-jadwal?cari=budi');
        $ditolak->assertStatus(429);
        $ditolak->assertSee(CekJadwalController::PESAN_BATAS);
        $this->assertSame(0, $this->xpathDari($ditolak)->query('//article[@data-atlet]')->length);

        // Halaman tanpa pencarian tidak dihitung.
        $this->get('cek-jadwal')->assertOK();
    }

    public function testTautanDariHalamanJadwal(): void
    {
        $xpath = $this->xpathDari($this->get('jadwal'));

        $this->assertSame(1, $xpath->query('//*[@data-pita-judul]//a[@data-tautan-cek-jadwal][@href="' . site_url('cek-jadwal') . '"][contains(., "Cek Jadwal")]')->length);
    }
}
