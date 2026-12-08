<?php

use App\Controllers\PesertaController;
use App\Libraries\Istilah;
use App\Libraries\MenuPublik;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\PesertaPublik;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman Peserta publik (`/peserta`, F9-12): hanya Lunas, tanpa NISN,
 * tanggal lahir, foto, data official, dan avatar (K244), sakelar bawaan mati.
 * Permintaan skrip (`X-Requested-With`) ke alamat yang sama mendapat potongan
 * hasil saja (F14-05). Istilah paket Internasional di judul kolom dan isi (F15-13).
 *
 * @internal
 */
final class PesertaPublikTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    /**
     * Dua sekolah Lunas (satu dengan dua regu Kanga's Escape) dan satu Menunggu.
     *
     * @return array{lunas: array<string, mixed>, lain: array<string, mixed>, menunggu: array<string, mixed>}
     */
    private function siapkanPeserta(): array
    {
        $status = new StatusPembayaran();

        $lunas = $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KARANGAN MAJU', 'npsn' => '99999911'],
            'foto'    => true,
            'atlet'   => [
                $this->atletPanel(['nama' => 'Budi Karangan', 'nisn' => '9911100001', 'tanggal_lahir' => '2017-04-12', 'nomor' => ['lari60putra', 'frog']]),
                $this->atletPanel(['nama' => 'Siti Karangan', 'nisn' => '9911100002', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor' => ['lari60putri']]),
                ...$this->timPanel('kanga', 4),
                ...array_map(fn (array $a): array => $a + ['regu' => ['kanga' => ['regu' => 'B', 'peran' => 'inti']]], $this->timPanel('kanga', 4)),
            ],
            'penanggung_jawab' => [['nama' => 'Ibu Official Rahasia', 'nomor_wa' => '6281299990001']],
        ]);
        $lain = $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KARANGAN LAIN', 'npsn' => '99999913'],
            'atlet'   => [
                $this->atletPanel(['nama' => 'Dewi Karangan', 'nisn' => '9911100003', 'ku' => 'ku12', 'tanggal_lahir' => '2015-03-01', 'nomor' => ['lari60putraKu12']]),
                ...$this->timPanel('kanga', 4),
            ],
        ]);
        $menunggu = $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KARANGAN MENUNGGU', 'npsn' => '99999914'],
            'atlet'   => [$this->atletPanel(['nama' => 'Tono Belum Lunas', 'nisn' => '9911100004'])],
        ]);

        $status->tandaiLunas($lunas['id']);
        $status->tandaiLunas($lain['id']);

        return ['lunas' => $lunas, 'lain' => $lain, 'menunggu' => $menunggu];
    }

    public function testIstilahInternasionalDiJudulKolomSaringanDanIsi(): void
    {
        $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);
        Istilah::lupakan();

        $indonesia = (string) $this->get('peserta')->getBody();
        $this->assertStringContainsString('>Putra/putri</label>', $indonesia);
        $this->assertStringContainsString('Lari 60 m putra', $indonesia);

        Istilah::pakaiPaket('internasional');
        $xpath = $this->xpathDari($this->get('peserta'));
        $kepala = array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('//table//thead//th')));
        $this->assertSame(['COMP', 'Nama', 'Team', 'Age Group', 'Nomor lomba'], $kepala);
        $this->assertSame('Boys/Girls', trim((string) $xpath->query('//label[@for="saring-jk"]')->item(0)?->textContent));
        $this->assertSame(['Boys', 'Girls'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('//select[@id="saring-jk"]/option[@value!=""]'))));
        $this->assertSame(1, $xpath->query('//select[@id="saring-ku"]/option[.="AG 10"]')->length);
        $this->assertSame(1, $xpath->query('//select[@id="saring-nomor"]/optgroup[@label="AG 10"]/option[.="Lari 60 m Boys"]')->length);

        $budi = $xpath->query('//tbody[@data-daftar-baris]/tr[@data-peserta][th[.="Budi Karangan"]]')->item(0);
        $this->assertNotNull($budi);
        $this->assertSame('AG 10', trim((string) $xpath->query('.//*[@data-isi="kelompok_umur"]', $budi)->item(0)?->textContent));
        $this->assertSame('Boys', trim((string) $xpath->query('.//*[@data-isi="jenis_kelamin"]', $budi)->item(0)?->textContent));
        $this->assertStringContainsString('Lari 60 m Boys', (string) $xpath->query('.//*[@data-isi="nomor"]', $budi)->item(0)?->textContent);
        $this->assertGreaterThan(0, $xpath->query('//*[@data-isi="nomor"]//*[contains(., "Kanga\'s Escape Boys Regu B")]')->length);
    }

    public function testSakelarBawaanMatiMenjawab404DanMenuTersembunyi(): void
    {
        $this->assertFalse(PesertaController::tampil());

        foreach ([false, true] as $potongan) {
            try {
                $potongan ? $this->potongan('') : $this->get('peserta');
                $this->fail('Halaman Peserta seharusnya 404 selama sakelar mati.');
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertNotContains('Peserta', array_column(MenuPublik::butir(), 'label'));

        setting('HalamanDepan.tampil_peserta', true);
        $this->assertContains('Peserta', array_column(MenuPublik::butir(), 'label'));
        $this->get('peserta')->assertOK();
    }

    public function testHalamanHanyaLunasTanpaDataPribadi(): void
    {
        $data = $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);

        $hasil = $this->get('peserta');
        $hasil->assertOK();
        $hasil->assertHeader('X-Robots-Tag', 'noindex');
        $html = (string) $hasil->getBody();

        $this->assertStringContainsString('Budi Karangan', $html);
        $this->assertStringContainsString('Dewi Karangan', $html);
        $this->assertStringNotContainsString('Tono Belum Lunas', $html);
        $this->assertStringNotContainsString('SD KARANGAN MENUNGGU', $html);
        $this->assertDataPribadiTidakAda($html);

        $xpath = $this->xpathDari($hasil);
        $this->assertSame('Peserta', trim($xpath->query('//main//h1')->item(0)->textContent));
        // Kartu (ponsel) dan baris tabel (layar lebar), di luar templat JS.
        $total = 2 + 8 + 1 + 4;
        $this->assertSame($total, $xpath->query('//ul[@data-daftar-kartu]/li[@data-peserta]')->length);
        $this->assertSame($total, $xpath->query('//tbody[@data-daftar-baris]/tr[@data-peserta]')->length);
        $this->assertSame(1, $xpath->query('//meta[@name="robots"][@content="noindex"]')->length);
        $hasil->assertSee(aset('js/peserta.js'));

        // Tanpa avatar di halaman Peserta (K244) dan tanpa templat untuk skrip.
        $this->assertSame(0, $xpath->query('//*[@data-avatar]|//*[@data-daftar-peserta]//template')->length);
        $hasil->assertSee('Menampilkan 1–15 dari 15 atlet');
        $this->assertSame('Menampilkan 1–15 dari 15 atlet', $xpath->query('//*[@data-keterangan-peserta][@aria-live="polite"]')->item(0)?->textContent);
        // Tanpa saringan: tombol Hapus saringan tersembunyi (tetap ada untuk skrip).
        $this->assertSame(1, $xpath->query('//a[@data-hapus-saringan][@hidden][@href="' . site_url('peserta') . '"]')->length);
        $this->assertSame(1, $xpath->query('//header//a[@href="' . site_url('peserta') . '"][@aria-current="page"]')->length);

        // Atlet Menunggu juga tidak ada di daftar pilihan nomor (KU 15 tanpa peserta Lunas).
        $this->assertSame(0, $xpath->query('//select[@id="saring-ku"]/option[.="KU 15"]')->length);
        $this->assertSame(1, $xpath->query('//select[@id="saring-ku"]/option[.="KU 12"]')->length);
        $this->assertNotEmpty($data['menunggu']['atlet']);
    }

    public function testPotonganHanyaHasilTanpaDataPribadi(): void
    {
        $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);

        $hasil = $this->potongan('');
        $hasil->assertOK();
        $hasil->assertHeader('X-Robots-Tag', 'noindex');
        $hasil->assertHeader('Vary', 'X-Requested-With');
        $html = (string) $hasil->getBody();
        $this->assertDataPribadiTidakAda($html);
        $this->assertStringNotContainsString('<header', $html);
        $this->assertStringNotContainsString('<form', $html);

        $xpath = $this->xpathDari($hasil);
        $akar  = $xpath->query('//*[@data-hasil-peserta]');
        $this->assertSame(1, $akar->length);
        $this->assertSame('Menampilkan 1–15 dari 15 atlet', $akar->item(0)->getAttribute('data-keterangan'));
        $this->assertSame(15, $xpath->query('//tbody[@data-daftar-baris]/tr[@data-peserta]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-avatar]')->length);

        // Halaman utuh berisi potongan yang sama di wadahnya.
        $utuh = $this->xpathDari($this->get('peserta'));
        $this->assertSame(1, $utuh->query('//*[@data-daftar-peserta]/*[@data-hasil-peserta]')->length);
    }

    public function testBarisHanyaKunciAmanDanReguK108(): void
    {
        $this->siapkanPeserta();

        $hasil = (new PesertaPublik())->cari(PesertaPublik::saringan([]));
        $this->assertSame(['baris', 'total', 'halaman', 'jumlah_halaman', 'per_halaman'], array_keys($hasil));
        $this->assertSame(15, $hasil['total']);

        foreach ($hasil['baris'] as $baris) {
            $this->assertSame(PesertaPublik::KUNCI_BARIS, array_keys($baris));
        }

        $peta = [];
        foreach ($hasil['baris'] as $b) {
            $peta[$b['sekolah']][] = $b;
        }

        // Nomor atlet urut per sekolah (sekolah Lunas lebih dulu mendapat nomor lebih kecil).
        $nomorAtlet = array_column($hasil['baris'], 'nomor_atlet');
        $urut       = $nomorAtlet;
        sort($urut);
        $this->assertSame($urut, $nomorAtlet);
        $this->assertNotContains(null, $nomorAtlet);

        $budi = array_values(array_filter($hasil['baris'], static fn (array $b): bool => $b['nama'] === 'Budi Karangan'))[0];
        $this->assertSame([['nama' => 'Lari 60 m putra', 'alamat' => null], ['nama' => 'Frog Jump putra', 'alamat' => null]], $budi['nomor']);
        $this->assertSame('KU 10', $budi['kelompok_umur']);
        $this->assertSame('Putra', $budi['jenis_kelamin']);

        // K108: sekolah dengan dua regu menulis nama regunya; regu tunggal tanpa nama regu.
        $nomorMaju = array_column(array_merge(...array_column($peta['SD KARANGAN MAJU'], 'nomor')), 'nama');
        $this->assertContains("Kanga's Escape putra Regu A", $nomorMaju);
        $this->assertContains("Kanga's Escape putra Regu B", $nomorMaju);
        $nomorLain = array_column(array_merge(...array_column($peta['SD KARANGAN LAIN'], 'nomor')), 'nama');
        $this->assertContains("Kanga's Escape putra", $nomorLain);
        $this->assertNotContains("Kanga's Escape putra Regu A", $nomorLain);
    }

    public function testCariDanSaringan(): void
    {
        $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);

        $nama = function (string $kueri): array {
            $nama = [];
            foreach ($this->xpathDari($this->potongan($kueri))->query('//tbody[@data-daftar-baris]//*[@data-isi="nama"]') as $el) {
                $nama[] = trim($el->textContent);
            }

            return $nama;
        };

        $this->assertSame(['Budi Karangan'], $nama('q=budi'));
        $this->assertSame(['Budi Karangan'], $nama('q=' . rawurlencode('karangan  BUDI')), 'Semua kata harus cocok, huruf besar tidak dibedakan.');
        $this->assertCount(5, $nama('q=' . rawurlencode('karangan lain')), 'Nama sekolah ikut dicari.');
        $this->assertSame([], $nama('q=tono'), 'Atlet Menunggu tidak pernah tampil.');
        $this->assertSame([], $nama('q=9911100001'), 'NISN tidak bisa dipakai mencari.');

        $budi = trim($this->xpathDari($this->potongan('q=budi'))->query('//tbody[@data-daftar-baris]//*[@data-isi="nomor_atlet"]')->item(0)->textContent);
        $this->assertSame(['Budi Karangan'], $nama('q=' . $budi), 'Nomor atlet bisa dicari.');

        $this->assertSame(['Dewi Karangan'], $nama('ku=' . $this->idInduk['ku12']));
        $this->assertSame(['Siti Karangan'], $nama('jk=P'));
        $this->assertSame(['Budi Karangan'], $nama('nomor=' . $this->idInduk['frog']));
        $this->assertCount(12, $nama('nomor=' . $this->idInduk['kanga']));
        $this->assertCount(15, $nama('jk=X&ku=abc&nomor=-1'), 'Saringan tidak sah diabaikan.');

        // Halaman utuh bersaringan (tanpa skrip): tombol Hapus saringan tampil, isian terisi.
        $xpath = $this->xpathDari($this->get('peserta/putra?cari=budi'));
        $this->assertSame(1, $xpath->query('//a[@data-hapus-saringan][not(@hidden)]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="cari"][@value="budi"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="jk"]/option[@value="L"][@selected]')->length);
    }

    public function testAlamatBersihDanPengalihanKueriLama(): void
    {
        $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);

        $alih = function (string $alamat): string {
            $hasil = $this->get($alamat);
            $hasil->assertStatus(301);

            return (string) $hasil->getRedirectUrl();
        };

        // Formulir tanpa skrip dan alamat lama (WhatsApp): parameter kosong tidak pernah tersisa.
        $this->assertSame(site_url('peserta'), $alih('peserta?q=&ku=&jk=&nomor='));
        $this->assertSame(site_url('peserta'), $alih('peserta?cari=&ku=&jk=&nomor='));
        $this->assertSame(site_url('peserta'), $alih('peserta?halaman=1'));
        $this->assertSame(site_url('peserta/2'), $alih('peserta?halaman=2'));
        $this->assertSame(site_url('peserta/ku-12/putri/2') . '?cari=budi', $alih('peserta?q=budi&ku=' . $this->idInduk['ku12'] . '&jk=P&nomor=&halaman=2'));
        $this->assertSame(site_url('peserta/putra') . '?cari=budi', $alih('peserta?cari=++budi+&jk=L'));
        $this->assertMatchesRegularExpression('#/peserta/ku-[a-z0-9-]+/frog-jump-putra$#', $alih('peserta?nomor=' . $this->idInduk['frog']));
        $this->assertMatchesRegularExpression('#/peserta/ku-[a-z0-9-]+/kangas-escape-putra/putra$#', $alih('peserta?nomor=' . $this->idInduk['kanga'] . '&jk=L'));
        $this->assertSame(site_url('peserta'), $alih('peserta?ku=999999&jk=X'), 'Saringan tidak sah dibuang.');

        // Bentuk lain dari alamat bersih dialihkan ke bentuk bakunya.
        $this->assertSame(site_url('peserta/ku-12'), $alih('peserta/KU-12'));
        $this->assertSame(site_url('peserta/putri'), $alih('peserta/putri/1'));

        // Alamat bersih langsung dibuka, saringan terisi dari jalur, canonical tanpa kueri.
        $ku12 = $this->get('peserta/ku-12');
        $ku12->assertOK();
        $xpath = $this->xpathDari($ku12);
        $this->assertSame(['Dewi Karangan'], array_map(static fn (DOMElement $el): string => trim($el->textContent), iterator_to_array($xpath->query('//tbody[@data-daftar-baris]//*[@data-isi="nama"]'))));
        $this->assertSame(1, $xpath->query('//select[@name="ku"]/option[@value="' . $this->idInduk['ku12'] . '"][@selected][@data-penggal="ku-12"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="jk"]/option[@value="P"][@data-penggal="putri"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="nomor"]//option[@value="' . $this->idInduk['frog'] . '"][@data-penggal="frog-jump-putra"]')->length);
        $this->assertSame(site_url('peserta/ku-12'), $xpath->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href'));

        $siti = $this->xpathDari($this->get('peserta/putri?cari=siti'));
        $this->assertSame(['Siti Karangan'], array_map(static fn (DOMElement $el): string => trim($el->textContent), iterator_to_array($siti->query('//tbody[@data-daftar-baris]//*[@data-isi="nama"]'))));
        $this->assertSame(site_url('peserta/putri'), $siti->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href'));

        // Bagikan (K230) memakai jalur bersih tanpa kueri.
        $this->assertSame(site_url('peserta/putri'), $siti->query('//*[@data-jendela-bagikan]')->item(0)?->getAttribute('data-alamat'));

        // Segmen yang tidak dikenal atau urutan salah: 404.
        foreach (['peserta/tidak-ada', 'peserta/putri/ku-12', 'peserta/ku-12/2/putri', 'peserta/frog-jump-putra'] as $salah) {
            try {
                $this->get($salah);
                $this->fail('Seharusnya 404: ' . $salah);
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        // Permintaan skrip berkueri lama tetap dilayani tanpa pengalihan.
        $this->potongan('q=budi&ku=&jk=')->assertOK();
    }

    public function testKalimatKueriDanTandaSaringan(): void
    {
        $saring = PesertaPublik::saringan(['q' => ' budi ', 'ku' => '', 'jk' => 'L', 'halaman' => '1']);

        $this->assertTrue(PesertaPublik::disaring($saring));
        $this->assertFalse(PesertaPublik::disaring(PesertaPublik::saringan(['halaman' => '3'])));
        $this->assertSame('budi', PesertaPublik::saringan(['cari' => 'budi', 'q' => 'lama'])['q'], '`cari` menggantikan `q`.');
        $this->assertSame('peserta/putra', PesertaPublik::jalur($saring, ['ku' => [], 'nomor' => []], 1));
        $this->assertSame(site_url('peserta/putra/2') . '?cari=budi', PesertaPublik::alamat($saring, ['ku' => [], 'nomor' => []], 2));

        $hasil = ['baris' => array_fill(0, 5, []), 'total' => 1045, 'halaman' => 53, 'per_halaman' => 20];
        $this->assertSame('Menampilkan 1.041–1.045 dari 1.045 atlet', PesertaPublik::keterangan($hasil, false));
        $this->assertSame('Tidak ada atlet yang cocok.', PesertaPublik::keterangan(['baris' => [], 'total' => 0, 'halaman' => 1, 'per_halaman' => 20], true));
        $this->assertSame('Belum ada atlet.', PesertaPublik::keterangan(['baris' => [], 'total' => 0, 'halaman' => 1, 'per_halaman' => 20], false));
        $this->assertSame('', PesertaPublik::keterangan(null, true));
    }

    public function testIlustrasiNomorLombaHanyaBilaBerkasnyaAda(): void
    {
        $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);

        // Belum ada berkas G9-05: tanpa gambar sama sekali (K41).
        $tanpa = $this->xpathDari($this->ikuti('peserta?nomor=' . $this->idInduk['frog']));
        $this->assertSame(0, $tanpa->query('//*[@data-ilustrasi-nomor]|//option[@data-gambar]')->length);

        $this->taruhGambarUji('nomor/frog-jump.webp');

        $alamat = base_url('aset/gambar/nomor/frog-jump.webp');

        // Saringan Frog Jump dipilih: gambar dan namanya tampil dari server.
        $xpath = $this->xpathDari($this->ikuti('peserta?nomor=' . $this->idInduk['frog']));
        $this->assertSame(1, $xpath->query('//option[@value="' . $this->idInduk['frog'] . '"][starts-with(@data-gambar, "' . $alamat . '")]')->length);
        $this->assertSame(0, $xpath->query('//option[@value="' . $this->idInduk['lari60putra'] . '"][@data-gambar]')->length, 'Nomor tanpa berkas tidak diberi gambar.');
        $kotak = $xpath->query('//*[@data-ilustrasi-nomor]')->item(0);
        $this->assertNotNull($kotak);
        $this->assertStringNotContainsString('hidden', $kotak->getAttribute('class'));
        $this->assertStringStartsWith($alamat, $xpath->query('.//img[@data-gambar-nomor]', $kotak)->item(0)?->getAttribute('src'));
        $this->assertStringContainsString('Frog Jump', $xpath->query('.//*[@data-nama-nomor]', $kotak)->item(0)?->textContent);

        // Tanpa saringan nomor: kotak tersembunyi, diisi skrip saat nomor dipilih.
        $semua = $this->xpathDari($this->get('peserta'))->query('//*[@data-ilustrasi-nomor]')->item(0);
        $this->assertStringContainsString('hidden', $semua?->getAttribute('class'));
    }

    public function testIlustrasiNomorSesuaiPutraPutri(): void
    {
        $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);

        $this->assertSame('putra', (new PesertaPublik())->pilihan()[0]['nomor'][0]['kategori']);

        // Gambar putra G14-01 ada untuk lari, putri belum: putri memakai gambar lama (K243).
        $this->taruhGambarUji('nomor/lari-pendek.webp');
        $this->taruhGambarUji('nomor/lari-pendek-putra.webp');

        $xpath  = $this->xpathDari($this->ikuti('peserta?nomor=' . $this->idInduk['lari60putra']));
        $gambar = fn (string $kunci): string => basename((string) parse_url((string) $xpath->query('//select[@id="saring-nomor"]//option[@value="' . $this->idInduk[$kunci] . '"]')->item(0)?->getAttribute('data-gambar'), PHP_URL_PATH));

        $this->assertSame('lari-pendek-putra.webp', $gambar('lari60putra'));
        $this->assertSame('lari-pendek.webp', $gambar('lari60putri'));
        $this->assertStringContainsString('lari-pendek-putra.webp', $xpath->query('//img[@data-gambar-nomor]')->item(0)?->getAttribute('src'));
    }

    public function testPaginasiServerTanpaJavaScript(): void
    {
        $besar = $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KARANGAN BESAR', 'npsn' => '99999915'],
            'atlet'   => array_map(fn (int $i): array => $this->atletPanel(['nama' => sprintf('Atlet Urut %02d', $i)]), range(1, 45)),
        ]);
        (new StatusPembayaran())->tandaiLunas($besar['id']);
        setting('HalamanDepan.tampil_peserta', true);

        $hasil = $this->get('peserta/3');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(5, $xpath->query('//ul[@data-daftar-kartu]/li')->length);
        $hasil->assertSee('Halaman 3 dari 3');
        $hasil->assertSee('Menampilkan 41–45 dari 45 atlet');
        $this->assertSame(1, $xpath->query('//a[@data-ke-halaman="sebelum"][@href="' . site_url('peserta/2') . '"]')->length);
        $this->assertSame(1, $xpath->query('//a[@data-ke-halaman="berikut"][@aria-disabled="true"]')->length);

        // Halaman di luar jangkauan dijepit ke halaman terakhir.
        $this->potongan('halaman=99')->assertSee('Halaman 3 dari 3');

        // Saringan ikut di tautan halaman.
        $saring = $this->xpathDari($this->get('peserta/putra?cari=urut'));
        $this->assertSame(1, $saring->query('//a[@data-ke-halaman="berikut"][@href="' . site_url('peserta/putra/2') . '?cari=urut"]')->length);
        $this->assertSame(0, $saring->query('//a[contains(@href, "=&") or contains(@href, "halaman=") or contains(@href, "ku=") or contains(@href, "jk=")]')->length, 'Tanpa parameter kosong atau bentuk lama.');
    }

    public function testPaginasiBernomorDenganElipsis(): void
    {
        $this->assertSame([1], PesertaPublik::halamanTombol(1, 1));
        $this->assertSame([1, 2, null, 83], PesertaPublik::halamanTombol(1, 83));
        $this->assertSame([1, 2, 3, 4, null, 83], PesertaPublik::halamanTombol(3, 83));
        $this->assertSame([1, null, 4, 5, 6, null, 83], PesertaPublik::halamanTombol(5, 83));
        $this->assertSame([1, null, 82, 83], PesertaPublik::halamanTombol(83, 83));
        $this->assertSame([1, 2, 3, 4, 5], PesertaPublik::halamanTombol(3, 5));
        $this->assertSame([1, null, 82, 83], PesertaPublik::halamanTombol(99, 83), 'Halaman di luar jangkauan dijepit.');

        $besar = $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KARANGAN BESAR', 'npsn' => '99999915'],
            'atlet'   => array_map(fn (int $i): array => $this->atletPanel(['nama' => sprintf('Atlet Urut %03d', $i)]), range(1, 101)),
        ]);
        (new StatusPembayaran())->tandaiLunas($besar['id']);
        setting('HalamanDepan.tampil_peserta', true);

        // 101 atlet = 6 halaman; halaman 5: 1 … 4 5 6, Sebelumnya dan Berikutnya, saringan ikut.
        $xpath = $this->xpathDari($this->get('peserta/5?cari=urut'));
        $nomor = $xpath->query('//nav[@data-halaman-peserta]//ol[@data-nomor-halaman]/li');
        $this->assertSame(['1', '…', '4', '5', '6'], array_map(static fn (DOMElement $li): string => trim($li->textContent), iterator_to_array($nomor)));
        $this->assertSame(1, $xpath->query('//li[@data-elipsis][@aria-hidden="true"]')->length);
        $aktif = $xpath->query('//ol[@data-nomor-halaman]//a[@aria-current="page"]');
        $this->assertSame(1, $aktif->length);
        $this->assertSame('5', trim($aktif->item(0)->textContent));
        $this->assertSame(site_url('peserta/4') . '?cari=urut', $xpath->query('//ol[@data-nomor-halaman]//a[@data-ke-halaman="4"]')->item(0)->getAttribute('href'));
        $this->assertSame(site_url('peserta') . '?cari=urut', $xpath->query('//ol[@data-nomor-halaman]//a[@data-ke-halaman="1"]')->item(0)->getAttribute('href'));
        $this->assertSame(1, $xpath->query('//a[@data-ke-halaman="sebelum"][@href="' . site_url('peserta/4') . '?cari=urut"]')->length);
        $this->assertSame(1, $xpath->query('//a[@data-ke-halaman="berikut"][@href="' . site_url('peserta/6') . '?cari=urut"]')->length);

        // Potongan untuk skrip membawa paginasi yang sama.
        $potongan = $this->xpathDari($this->potongan('q=urut&halaman=6'));
        $this->assertSame('6', trim($potongan->query('//a[@aria-current="page"]')->item(0)->textContent));
    }

    public function testLencanaNomorLombaBertautanKeBabakAtauHasil(): void
    {
        $this->siapkanPeserta();
        setting('HalamanDepan.tampil_peserta', true);
        $hasil = new App\Libraries\Hasil\HasilLomba();
        $seri  = new App\Libraries\Hasil\SeriLintasan();

        // Belum ada babak dikunci dan belum ada hasil: lencana biasa tanpa tautan.
        $xpath = $this->xpathDari($this->get('peserta?cari=Budi'));
        $this->assertSame(0, $xpath->query('//a[@data-tautan-nomor]')->length);
        $this->assertSame(2, $xpath->query('//ul[@data-isi="nomor"]/li[normalize-space()="Lari 60 m putra"]')->length);

        // K313: petunjuk cari dan tautan nomor lomba terlipat di <details> yang tertutup.
        $this->assertSame(1, $xpath->query('//details[@data-keterangan][not(@open)]//p[contains(., "Ketuk nomor lomba")]')->length);
        $this->assertSame(0, $xpath->query('//p[contains(., "Ketuk nomor lomba")][not(ancestor::details)]')->length);

        // Lari 60 m: Penyisihan dan Final dikunci, tautan ke babak terakhir yang dikunci.
        $penyisihan = $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan', false, 'semua')['id'];
        $final      = $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'semua')['id'];
        $seri->bagiOtomatis($penyisihan);
        $this->assertNull($seri->kunci($penyisihan, true));
        setting('HalamanDepan.tampil_seri', true);

        $xpath = $this->xpathDari($this->get('peserta?cari=Budi'));
        $this->assertSame(2, $xpath->query('//a[@data-tautan-nomor][@href="' . site_url('jadwal/' . $penyisihan) . '"][normalize-space()="Lari 60 m putra"]')->length, 'Kartu dan baris tabel.');

        $seri->bagiOtomatis($final);
        $this->assertNull($seri->kunci($final, true));
        $xpath = $this->xpathDari($this->get('peserta?cari=Budi'));
        $this->assertSame(2, $xpath->query('//a[@data-tautan-nomor][@href="' . site_url('jadwal/' . $final) . '"]')->length);

        // Frog Jump sudah terbit: tautan ke hasil nomor, walau halaman heat mati.
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['hasil_terbit_pada' => '2026-12-09 10:00:00']);
        setting('HalamanDepan.tampil_seri', false);
        $xpath = $this->xpathDari($this->potongan('q=Budi'));
        $this->assertSame(2, $xpath->query('//a[@data-tautan-nomor][@href="' . site_url('hasil/' . $this->idInduk['frog']) . '"][normalize-space()="Frog Jump putra"]')->length);
        $this->assertSame(0, $xpath->query('//a[@data-tautan-nomor][contains(@href, "/jadwal/")]')->length, 'Halaman heat mati: tanpa tautan babak.');

        $budi = array_values(array_filter((new PesertaPublik())->cari(PesertaPublik::saringan(['q' => 'Budi']))['baris'], static fn (array $b): bool => $b['nama'] === 'Budi Karangan'))[0];
        $this->assertSame([['nama' => 'Lari 60 m putra', 'alamat' => null], ['nama' => 'Frog Jump putra', 'alamat' => site_url('hasil/' . $this->idInduk['frog'])]], $budi['nomor']);
    }

    public function testKeadaanKosong(): void
    {
        setting('HalamanDepan.tampil_peserta', true);

        $hasil = $this->get('peserta');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(1, $xpath->query('//div[@data-kosong-semua]')->length);
        $this->assertSame(0, $xpath->query('//div[@data-kosong-cari]|//*[@data-wadah-peserta]|//nav[@data-halaman-peserta]')->length);
        $hasil->assertSee('Belum ada peserta');

        $cari = $this->xpathDari($this->potongan('q=tidakada'));
        $this->assertSame(1, $cari->query('//div[@data-kosong-cari]')->length);
        $this->assertSame('Tidak ada atlet yang cocok.', $cari->query('//*[@data-hasil-peserta]')->item(0)->getAttribute('data-keterangan'));
    }

    public function testDibatasiThrottler(): void
    {
        setting('HalamanDepan.tampil_peserta', true);
        service('throttler')->setTestTime(time());

        for ($ke = 1; $ke <= PesertaController::BATAS_PERMINTAAN; $ke++) {
            ($ke % 2 === 0 ? $this->potongan('') : $this->get('peserta'))->assertStatus(200);
        }

        // Potongan 429 tetap berisi pesan, supaya skrip cukup menukar potongannya.
        $potongan = $this->potongan('q=budi');
        $potongan->assertStatus(429);
        $potongan->assertSee(PesertaController::PESAN_BATAS);
        $this->assertSame(1, $this->xpathDari($potongan)->query('//*[@data-hasil-peserta][@data-keterangan=""]')->length);

        $halaman = $this->get('peserta');
        $halaman->assertStatus(429);
        $halaman->assertSee(PesertaController::PESAN_BATAS);
    }

    public function testSakelarDiPengaturanHalamanDepan(): void
    {
        $this->assertBelumMasukDialihkan('admin/pengaturan/halaman-depan/peserta', 'post');
        $this->assertTokenCsrfWajib('admin/pengaturan/halaman-depan/peserta', ['tampil_peserta' => '1']);

        $halaman = $this->bukaSebagaiAdmin('admin/pengaturan/halaman-depan?tab=halaman');
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//form[@action="' . site_url('admin/pengaturan/halaman-depan/peserta') . '"]//input[@name="tampil_peserta"][not(@checked)]')->length);

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/halaman-depan/peserta', ['tampil_peserta' => '1']);
        $hasil->assertRedirect();
        $this->assertTrue(PesertaController::tampil());
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/halaman-depan?tab=halaman'))->query('//input[@name="tampil_peserta"][@checked]')->length);

        // Kotak tidak dicentang = mati lagi.
        $this->kirimSebagaiAdmin('admin/pengaturan/halaman-depan/peserta', []);
        $this->assertFalse(PesertaController::tampil());
    }

    /**
     * Buka alamat lama berkueri: harus dialihkan permanen (301) ke alamat
     * bersih, lalu halaman bersihnya dibuka.
     */
    private function ikuti(string $alamat): TestResponse
    {
        $lama = $this->get($alamat);
        $lama->assertStatus(301);
        $tujuan = $lama->getRedirectUrl();
        $this->assertNotNull($tujuan);
        $this->assertStringStartsWith(site_url('peserta'), $tujuan);

        return $this->get(substr($tujuan, strlen(site_url('/'))));
    }

    /**
     * Potongan hasil seperti yang diminta `aset/js/peserta.js`.
     */
    private function potongan(string $kueri): TestResponse
    {
        $hasil = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('peserta' . ($kueri === '' ? '' : '?' . $kueri));
        $this->withHeaders([]);

        return $hasil;
    }

    private function assertDataPribadiTidakAda(string $keluaran): void
    {
        foreach (['9911100001', '9911100002', '9911100003', '2017-04-12', '2016-08-30', '2015-03-01', '12-04-2017', '12 April 2017', 'Ibu Official Rahasia', '6281299990001', 'unggahan/'] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $keluaran, 'Data pribadi tidak boleh keluar: ' . $rahasia);
        }

        // Semua NISN atlet di basis data (termasuk tim karangan) tidak pernah keluar.
        foreach (db_connect()->table('atlet')->select('nisn, tanggal_lahir')->get()->getResultArray() as $a) {
            $this->assertStringNotContainsString((string) $a['nisn'], $keluaran);
            $this->assertStringNotContainsString((string) $a['tanggal_lahir'], $keluaran);
        }
    }
}
