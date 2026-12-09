<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\MenuPublik;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RingkasanSeri;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Halaman Ringkasan seri publik `/ringkasan` (F15-02, K260 butir 3): 404
 * selama sakelar mati, angka sama dengan Rekap, hanya nomor terbit, juara
 * umum, tautan Hasil/Klasemen/Galeri, dan tanpa uang, NISN, atau nama atlet.
 *
 * @internal
 */
final class RingkasanPublikTest extends UjiBasisData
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

    public function testMatiSecaraBawaan404DanTanpaMenu(): void
    {
        $this->assertFalse((bool) setting('Ringkasan.tampil'));
        $this->assertNotContains('ringkasan', array_column(MenuPublik::bilahAtas(), 'kunci'));

        try {
            $this->get('ringkasan');
            $this->fail('/ringkasan seharusnya 404 selama sakelar mati.');
        } catch (PageNotFoundException $e) {
            $this->assertSame(404, $e->getCode());
        }
    }

    public function testAngkaJuaraUmumDanTautan(): void
    {
        // Data uji memuat nomor yang belum selesai: klasemen difinalkan admin supaya juara umum tampil (F17-10, K337).
        setting('Klasemen.status', 'final');
        setting('Ringkasan.tampil', true);
        $this->siapkanJuara();
        // Menunggu: tidak dihitung.
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999917', 'nama' => 'SD KARANGAN MENUNGGU', 'kabupaten' => 'Pati']]);

        $hasil = $this->get('ringkasan');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $angka = static fn (string $kunci): string => trim((string) $xpath->query('//*[@id="angka-ringkasan"]/li[@data-angka="' . $kunci . '"]/p[2]')->item(0)?->textContent);
        $rekap = (new Rekap(db_connect()))->ringkasanAtlet('lunas');
        $this->assertSame((string) $rekap['atlet'], $angka('atlet'));
        $this->assertSame('2', $angka('sekolah'));
        $this->assertSame('1', $angka('nomor'), 'Hanya nomor yang hasilnya terbit.');
        $this->assertSame(count((new HasilLomba())->daftarNomor(true)), (int) $angka('nomor'));
        $this->assertSame('2', $angka('hadir'));

        // Juara umum dari nomor terbit saja: SD KARANGAN MAJU juara umum I.
        $this->assertSame('SD KARANGAN MAJU', trim((string) $xpath->query('//*[@id="juara-umum-ringkasan"]//li[@data-juara-umum="1"]//span/span[1]')->item(0)?->textContent));
        $this->assertSame(1, $xpath->query('//*[@data-klasemen-ringkasan]')->length);

        $tautan = [];
        foreach ($xpath->query('//*[@id="tautan-ringkasan"]//a[@data-tautan]') as $a) {
            $tautan[$a->getAttribute('data-tautan')] = $a->getAttribute('href');
        }
        $this->assertSame(['hasil' => site_url('hasil'), 'hasil-lengkap' => site_url('hasil/lengkap'), 'klasemen' => site_url('hasil/klasemen')], $tautan, 'Galeri hanya bila halamannya menyala.');

        setting('Galeri.tampil', true);
        $xpath = $this->xpathDari($this->get('ringkasan'));
        $this->assertSame(1, $xpath->query('//*[@id="tautan-ringkasan"]//a[@data-tautan="galeri"][@href="' . site_url('galeri') . '"]')->length);

        // Butir menu Ringkasan di bilah atas.
        $this->assertContains('ringkasan', array_column(MenuPublik::bilahAtas(), 'kunci'));
        $this->assertGreaterThan(0, $xpath->query('//nav//a[@href="' . site_url('ringkasan') . '"]')->length);
    }

    public function testTanpaUangNisnAtauNamaAtlet(): void
    {
        setting('Ringkasan.tampil', true);
        $this->siapkanJuara();

        $html = $this->get('ringkasan')->getBody();
        $teks = (string) preg_replace('/\s+/', ' ', strip_tags((string) preg_replace('#<(script|style|svg)\b.*?</\1>#s', '', $html)));

        $this->assertStringNotContainsString('Rp', $teks);
        $this->assertStringNotContainsStringIgnoringCase('tagihan', $teks);
        $this->assertStringNotContainsStringIgnoringCase('lunas', $teks);
        $this->assertStringNotContainsString('9900100', $html, 'Tanpa NISN.');
        $this->assertStringNotContainsString('Atlet Karangan', $teks, 'Tanpa nama atlet.');

        $data = (new RingkasanSeri(db_connect(), false))->publik(true);
        $this->assertSame(['angka', 'juara_umum', 'ada_terbit'], array_keys($data));
        $this->assertSame([], array_intersect(['tagihan', 'lunas', 'belum', 'nisn', 'nama'], array_keys($data['angka'])));
        $this->assertSame(0, preg_match('/<[^>]+\son[a-z]+=|<[^>]+\sstyle=/i', (string) preg_replace('#<svg.*?</svg>#s', '', $html)), 'Tanpa atribut on…= atau style (CSP).');
    }

    public function testBelumAdaHasilTerbit(): void
    {
        setting('Ringkasan.tampil', true);
        $this->buatPendaftaranPanel(['status' => 'lunas']);

        $hasil = $this->get('ringkasan');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('0', trim((string) $xpath->query('//li[@data-angka="nomor"]/p[2]')->item(0)?->textContent));
        $this->assertSame(0, $xpath->query('//li[@data-angka="hadir"]')->length, 'Kartu hadir hanya setelah daftar ulang.');
        $this->assertSame(0, $xpath->query('//*[@data-klasemen-ringkasan]')->length);
        $hasil->assertSee('Juara umum belum ada');
        $this->assertSame(0, $xpath->query('//a[@data-tautan="hasil-lengkap"]')->length);
    }

    /**
     * Dua sekolah SD Lunas; Final Lari 60 m putra (terbit) dan Frog Jump
     * putra (belum terbit, SD KARANGAN LAIN juara I). Kedua atlet ditandai Ikut.
     */
    private function siapkanJuara(): void
    {
        $a = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog']])]]);
        $b = $this->buatPendaftaranPanel(['status' => 'lunas', 'sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog']])]]);
        $this->db->table('atlet')->whereIn('id', [$a['atlet'][0], $b['atlet'][0]])->update(['ikut' => 1]);

        $hasil = new HasilLomba();

        foreach (['lari60putra' => ['9,50', '9,80', '1', '2'], 'frog' => ['4,00', '5,00', '2', '1']] as $kunci => [$pa, $pb, $ra, $rb]) {
            $babak = $hasil->tambahBabak($this->idInduk[$kunci], 'Final', true, 'semua')['id'];
            $id    = array_column($this->db->table('hasil')->where('babak_id', $babak)->get()->getResultArray(), 'id', 'atlet_id');
            $this->assertSame([], $hasil->simpanHasil($babak, [$id[$a['atlet'][0]] => ['prestasi' => $pa, 'peringkat' => $ra], $id[$b['atlet'][0]] => ['prestasi' => $pb, 'peringkat' => $rb]]));
        }

        $hasil->terbitkan($this->idInduk['lari60putra'], true);
    }
}
