<?php

use App\Libraries\GelembungAtlet;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Cache\Handlers\DummyHandler;
use CodeIgniter\Config\Services;
use CodeIgniter\I18n\Time;
use Tests\Support\CekDataPendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman publik F13-09 (K225–K229): "Our Athletes" (kartu mendatar dua
 * baris sejak F14-06, K245), istilah
 * "Terverifikasi" pengganti "Lunas", jendela keputusan sekali per jam, banner
 * dan kartu ajakan pasang aplikasi. Nama, NISN, dan NPSN karangan.
 *
 * @internal
 */
final class HalamanDepanAtletAplikasiTest extends UjiBasisData
{
    use CekDataPendaftaran;
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();

        Time::setTestNow('2026-12-02 10:00:00', 'Asia/Jakarta');
        Services::resetSingle('throttler');
    }

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    /**
     * Satu sekolah terverifikasi (tiga atlet, satu Tidak ikut) dan satu Menunggu.
     */
    private function siapkanAtlet(): void
    {
        $lunas = $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KARANGAN GELEMBUNG', 'npsn' => '99999921'],
            'atlet'   => [
                $this->atletPanel(['nama' => 'Budi Gelembung', 'nisn' => '9921100001', 'nomor' => ['lari60putra', 'frog']]),
                $this->atletPanel(['nama' => 'Siti Gelembung', 'nisn' => '9921100002', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor' => ['lari60putri']]),
                $this->atletPanel(['nama' => 'Tono Tidak Ikut', 'nisn' => '9921100003']),
            ],
        ]);
        $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KARANGAN MENUNGGU', 'npsn' => '99999922'],
            'atlet'   => [$this->atletPanel(['nama' => 'Rudi Belum Verifikasi', 'nisn' => '9921100004'])],
        ]);

        (new StatusPembayaran())->tandaiLunas($lunas['id']);
        $this->db->table('atlet')->where('nama', 'Tono Tidak Ikut')->update(['ikut' => 0]);
    }

    public function testOurAthletesHanyaAtletTerverifikasiYangIkut(): void
    {
        $this->siapkanAtlet();

        $data = (new GelembungAtlet(null, false))->data();
        $this->assertNotNull($data);

        $nama = array_column($data['atlet'], 'nama');
        sort($nama);
        $this->assertSame(['Budi Gelembung', 'Siti Gelembung'], $nama);

        foreach ($data['atlet'] as $a) {
            $this->assertSame(GelembungAtlet::KUNCI_GELEMBUNG, array_keys($a), 'Tanpa NISN, tanggal lahir, atau data lain.');
            $this->assertSame('SD KARANGAN GELEMBUNG', $a['sekolah']);
            $this->assertSame('KU 10', $a['kelompok_umur']);
        }

        // Nomor perorangan; Budi ikut dua nomor, salah satunya dipilih.
        $nomor = array_column($data['atlet'], 'nomor', 'nama');
        $this->assertSame('Lari 60 m putri', $nomor['Siti Gelembung']);
        $this->assertContains($nomor['Budi Gelembung'], ['Lari 60 m putra', 'Frog Jump putra']);

        // Angka sama dengan bagian angka acara: semua atlet terverifikasi.
        $this->assertSame(['atlet' => 3, 'sekolah' => 1, 'nomor' => 3], $data['jumlah']);
    }

    /**
     * Sekolah tambahan berisi `$banyak` atlet terverifikasi karangan.
     */
    private function tambahAtletBanyak(int $banyak): void
    {
        $tambahan = array_map(fn (int $i): array => $this->atletPanel(['nama' => 'Atlet Banyak ' . $i, 'nisn' => (string) (9921200000 + $i)]), range(1, $banyak));
        $sekolah  = $this->buatPendaftaranPanel(['sekolah' => ['nama' => 'SD KARANGAN BANYAK', 'npsn' => '99999923'], 'atlet' => $tambahan]);
        (new StatusPembayaran())->tandaiLunas($sekolah['id']);
    }

    public function testOurAthletesPalingBanyakEmpatPuluhDanTembolok(): void
    {
        $this->siapkanAtlet();
        $this->tambahAtletBanyak(GelembungAtlet::JUMLAH + 1);

        $data = (new GelembungAtlet(null, false))->data();
        $this->assertCount(GelembungAtlet::JUMLAH, $data['atlet']);
        $this->assertSame(GelembungAtlet::JUMLAH + 4, $data['jumlah']['atlet']);

        // Kumpulan disimpan di tembolok: atlet yang baru Tidak ikut masih ada sampai tembolok habis.
        $tembolok = new class () extends DummyHandler {
            /** @var array<string, mixed> */
            public array $isi = [];

            public function get(string $key): mixed
            {
                return $this->isi[$key] ?? null;
            }

            public function save(string $key, $value, int $ttl = 60): bool
            {
                $this->isi[$key] = $value;

                return true;
            }
        };

        (new GelembungAtlet(null, $tembolok))->data();
        $this->assertArrayHasKey(GelembungAtlet::KUNCI_TEMBOLOK, $tembolok->isi);
        $this->db->table('atlet')->update(['ikut' => 0]);
        $this->assertNotNull((new GelembungAtlet(null, $tembolok))->data());
        $this->assertSame([], (new GelembungAtlet(null, false))->data()['atlet'], 'Tanpa tembolok: semua Tidak ikut, tidak ada kartu.');
    }

    public function testHalamanDepanMenampilkanKartuAtletSelamaPesertaMenyala(): void
    {
        $this->siapkanAtlet();

        // Halaman Peserta mati (bawaan): angka ringkas tanpa nama dan tanpa tautan.
        $xpath  = $this->xpathDari($this->get('/'));
        $bagian = $xpath->query('//section[@id="atlet"]')->item(0);
        $this->assertNotNull($bagian, 'Bagian tampil walau art tokoh belum ada.');
        $this->assertSame(0, $xpath->query('.//*[@data-atlet-berjalan]', $bagian)->length);
        $this->assertSame('3', trim($xpath->query('.//*[@data-ringkas="atlet"]', $bagian)->item(0)->textContent));
        $this->assertSame(0, $xpath->query('.//*[@data-tautan-peserta]', $bagian)->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/atlet-berjalan")]')->length);

        // Dua atlet (kurang dari 6): satu baris diam, tanpa salinan dan tanpa skrip gerak.
        setting('HalamanDepan.tampil_peserta', true);
        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        $kartu = $xpath->query('//section[@id="atlet"]//*[@data-atlet-diam]//ul/li[@data-kartu-atlet]');
        $this->assertSame(2, $kartu->length);
        $this->assertSame(0, $xpath->query('//*[@data-atlet-berjalan-baris]')->length);
        $this->assertSame(2, $xpath->query('//li[@data-kartu-atlet]//*[@data-avatar][@aria-hidden="true"]')->length);
        $siti = $xpath->query('//li[@data-kartu-atlet][.//*[@data-kartu-nama][normalize-space()="Siti Gelembung"]]')->item(0);
        $this->assertNotNull($siti);
        $this->assertSame('SD KARANGAN GELEMBUNG', trim($xpath->query('.//*[@data-kartu-sekolah]', $siti)->item(0)->textContent));
        $this->assertSame('KU 10', trim($xpath->query('.//*[@data-kartu-ku]', $siti)->item(0)->textContent));
        $this->assertSame('Lari 60 m putri', trim($xpath->query('.//*[@data-kartu-nomor]', $siti)->item(0)->textContent));
        // Kartu menaut ke Peserta dengan pencarian nama atlet itu.
        $this->assertStringEndsWith('/peserta?cari=Siti+Gelembung', $xpath->query('.//a', $siti)->item(0)->getAttribute('href'));
        $this->assertSame(1, $xpath->query('//*[@data-ringkas-atlet]//a[@data-tautan-peserta][contains(@href, "peserta")]')->length);
        // Tanpa tombol Jeda dan teks di atas kartu (K230).
        $this->assertSame(0, $xpath->query('//section[@id="atlet"]//button')->length);
        $this->assertStringNotContainsString('dipilih acak', $xpath->query('//section[@id="atlet"]')->item(0)->textContent);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/atlet-berjalan")]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/gelembung-atlet")]')->length);

        $html = (string) $hasil->response()->getBody();
        $this->assertStringNotContainsString('Tono Tidak Ikut', $html);
        $this->assertStringNotContainsString('Rudi Belum Verifikasi', $html);
        $this->assertStringNotContainsString('9921100001', $html, 'NISN tidak pernah tampil.');
    }

    public function testKartuAtletDuaBarisBergeserBerlawananArah(): void
    {
        $this->siapkanAtlet();
        $this->tambahAtletBanyak(GelembungAtlet::JUMLAH);
        setting('HalamanDepan.tampil_peserta', true);

        $xpath = $this->xpathDari($this->get('/'));
        $baris = $xpath->query('//section[@id="atlet"]//*[@data-atlet-berjalan]/*[@data-atlet-berjalan-baris]');
        $this->assertSame(2, $baris->length);
        $this->assertSame(['kiri', 'kanan'], [$baris->item(0)->getAttribute('data-arah'), $baris->item(1)->getAttribute('data-arah')]);

        $nama = [];

        foreach ($baris as $satu) {
            $asli    = $xpath->query('.//ul[@data-atlet-berjalan-asli]', $satu);
            $salinan = $xpath->query('.//ul[@data-atlet-berjalan-salinan]', $satu);
            $this->assertSame(1, $asli->length);
            $this->assertSame(1, $salinan->length);
            $this->assertNotSame('', $asli->item(0)->getAttribute('aria-label'));
            $this->assertFalse($asli->item(0)->hasAttribute('aria-hidden'));

            // Salinan kedua sama persis, tersembunyi dari pembaca layar dan tidak bisa difokus.
            $this->assertSame('true', $salinan->item(0)->getAttribute('aria-hidden'));
            $this->assertTrue($salinan->item(0)->hasAttribute('inert'));
            $this->assertSame(GelembungAtlet::PER_BARIS, $xpath->query('./li[@data-kartu-atlet]', $asli->item(0))->length);
            $this->assertSame($asli->item(0)->textContent, $salinan->item(0)->textContent);

            foreach ($xpath->query('./li//*[@data-kartu-nama]', $asli->item(0)) as $n) {
                $nama[] = trim($n->textContent);
            }
        }

        $this->assertCount(GelembungAtlet::JUMLAH, array_unique($nama), 'Dua baris berisi 40 atlet berbeda.');
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/ketuk-jeda.js")][following::script[contains(@src, "js/atlet-berjalan.js")]]')->length);
    }

    public function testTanpaAtletDanTanpaArtBagianTidakDitulis(): void
    {
        $this->assertSame(0, $this->xpathDari($this->get('/'))->query('//section[@id="atlet"]')->length);
    }

    public function testLunasTidakTampilDiHalamanPublikUmum(): void
    {
        $this->siapkanAtlet();
        setting('HalamanDepan.tampil_peserta', true);

        foreach (['/', 'peserta', 'pendaftaran', 'hasil'] as $alamat) {
            $teks = $this->teksTerlihat($this->get($alamat));
            $this->assertDoesNotMatchRegularExpression('/\blunas\b/iu', $teks, 'Halaman ' . $alamat . ' tidak memakai istilah Lunas (K225).');
        }

        $this->assertStringContainsString('sudah terverifikasi', $this->teksTerlihat($this->get('/')));
        // Keterangan angka terlipat (K313) di kotak Our Athletes bergradasi (K311).
        $beranda = $this->xpathDari($this->get('/'));
        $this->assertSame(1, $beranda->query('//*[@data-ringkas-atlet][contains(@class, "latar-gradasi-biru")]//details[@data-keterangan][not(@open)][contains(., "sudah terverifikasi")]')->length);
        $this->assertStringContainsString('sudah terverifikasi', $this->teksTerlihat($this->get('peserta')));

        // Cek Pendaftaran tetap memakai Lunas, tanpa avatar atlet (K229).
        $hasil = $this->get('cek-pendaftaran?kode=99999921');
        $this->assertMatchesRegularExpression('/\bLunas\b/u', $this->teksTerlihat($hasil));
        $this->assertSame(0, $this->xpathDari($hasil)->query('//main//*[@data-avatar]')->length);
    }

    public function testBannerDanKartuAjakanPasangAplikasi(): void
    {
        $this->lengkapiPengaturanCek();

        $xpath  = $this->xpathDari($this->get('/'));
        $banner = $xpath->query('//*[@data-banner-aplikasi][@hidden][@role="region"]')->item(0);
        $this->assertNotNull($banner, 'Banner tersembunyi sampai skrip memastikan peramban bisa memasang.');
        $this->assertSame(1, $xpath->query('.//button[@data-pasang-aplikasi][@data-banner-pasang][normalize-space()="Pasang"]', $banner)->length);
        $this->assertSame(1, $xpath->query('.//button[@data-banner-nanti][normalize-space()="Nanti"]', $banner)->length);

        // Tombol banner berwarna padat: tidak memakai latar kuas (kuas hanya di pembuka, K300 butir 1).
        $this->assertSame(0, $xpath->query('//*[@data-banner-aplikasi]//*[contains(@class, "tombol-kuas")]')->length);

        // Kartu ajakan tidak lagi di halaman depan (K300 butir 3); banner di atas tetap.
        $this->assertSame(0, $xpath->query('//aside[@data-ajakan-aplikasi]')->length);

        // Kartu ajakan juga tidak lagi di halaman Hasil (K300 butir 3, F15-32); banner tetap.
        $xpath = $this->xpathDari($this->get('hasil'));
        $this->assertSame(0, $xpath->query('//aside[@data-ajakan-aplikasi]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-banner-aplikasi]')->length);

        setting('HalamanDepan.tampil_jadwal', true);
        $xpath = $this->xpathDari($this->get('jadwal'));
        $this->assertSame(0, $xpath->query('//aside[@data-ajakan-aplikasi]')->length, 'Kartu ajakan tidak lagi di Jadwal (K300 butir 3).');

        // Wizard yang sedang dibuka tanpa menu bawah: tanpa banner supaya tombol langkah tidak tertutup.
        setting('Pendaftaran.mulai', '2026-11-01 00:00:00');
        setting('Pendaftaran.akhir', '2026-12-30 23:59:00');
        $xpath = $this->xpathDari($this->get('pendaftaran'));
        $this->assertSame(1, $xpath->query('//*[@id="data-pendaftaran"]')->length, 'Wizard terbuka.');
        $this->assertSame(0, $xpath->query('//*[@data-banner-aplikasi]')->length);
    }

    public function testJendelaKeputusanSekaliPerJamDanTombolKontras(): void
    {
        $js = (string) file_get_contents(FCPATH . 'aset/js/jendela-keputusan.js');
        $this->assertStringContainsString('60 * 60 * 1000', $js);
        $this->assertStringContainsString('String(Date.now())', $js);

        $aplikasi = (string) file_get_contents(FCPATH . 'aset/js/aplikasi.js');
        $this->assertStringContainsString('3 * 24 * 60 * 60 * 1000', $aplikasi);
        $this->assertStringContainsString('display-mode: standalone', $aplikasi);

        // Tombol kuas: lapisan warna padat setinggi satu baris teks di bawah gambar kuas (K226).
        $css = (string) file_get_contents(FCPATH . 'aset/css/tw.css');
        $this->assertMatchesRegularExpression('#\.ada-kuas-tombol-oranye \.tombol-utama-berart\.tombol-kuas\.tombol-berart-oranye\s*\{[^}]*kuas-tombol-oranye\.webp"\),\s*linear-gradient\(var\(--warna-inti-kuas\)#', $css);
        $this->assertMatchesRegularExpression('#background-size:\s*100% 100%,\s*calc\(100% - 2rem\) 1\.5rem#', $css);
    }

    /**
     * Teks yang terlihat pengunjung: isi `<body>` tanpa skrip dan `<template>`.
     */
    private function teksTerlihat(CodeIgniter\Test\TestResponse $hasil): string
    {
        $xpath = $this->xpathDari($hasil);

        foreach (iterator_to_array($xpath->query('//script | //template | //style')) as $buang) {
            $buang->parentNode->removeChild($buang);
        }

        return (string) preg_replace('/\s+/u', ' ', (string) $xpath->query('//body')->item(0)?->textContent);
    }
}
