<?php

use App\Libraries\Istilah;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Bagian angka acara dan hasil terbaru halaman depan (F9-03). Angka hanya
 * dari pendaftaran Lunas; hasil hanya dari nomor yang sudah terbit. Nama,
 * NISN, dan NPSN karangan.
 *
 * @internal
 */
final class HalamanDepanAngkaHasilTest extends UjiBasisData
{
    use KirimFormulir;
    use StreamFilterTrait;
    use UnggahanSementara;

    /**
     * @var array<string, int> nama kelompok umur => id
     */
    private array $ku = [];

    protected function setUp(): void
    {
        parent::setUp();

        Time::setTestNow('2026-12-10 10:00:00', 'Asia/Jakarta');
        $this->assertSame(EXIT_SUCCESS, service('commands')->run('data:awal', []));
        $this->ku = array_column($this->db->table('kelompok_umur')->select('id, nama')->get()->getResultArray(), 'id', 'nama');
    }

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    public function testBagianTidakTampilTanpaData(): void
    {
        // Pendaftaran Menunggu tidak dihitung; belum ada hasil yang terbit.
        $this->buatPendaftaran('SD KARANGAN MENUNGGU', '99990009', 'Kudus', 'menunggu', ['KU 10' => 3]);
        $this->buatFinal(false);

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(0, $xpath->query('//section[@id="angka"]')->length);
        $this->assertSame(0, $xpath->query('//section[@id="hasil"]')->length);
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Menu utama"]//a[normalize-space()="Hasil"]')->length);
    }

    public function testAngkaAcaraDariPendaftaranLunas(): void
    {
        $this->buatPendaftaran('SD KARANGAN SATU', '99990001', 'Kudus', 'lunas', ['KU 10' => 3, 'KU 12' => 1]);
        $this->buatPendaftaran('SD KARANGAN DUA', '99990002', 'Jepara', 'lunas', ['KU 10' => 1200]);
        // Tanpa NPSN dihitung sebagai sekolah sendiri; Menunggu tidak dihitung.
        $this->buatPendaftaran('SEKOLAH TANPA NPSN', null, 'Kudus', 'lunas', ['KU 15' => 2]);
        $this->buatPendaftaran('SD KARANGAN MENUNGGU', '99990009', 'Pati', 'menunggu', ['KU 8' => 5]);

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        // Satu baris angka di Our Athletes (K302 butir 3); blok biru tua "Sudah bergabung" tidak ada lagi.
        $this->assertSame(0, $xpath->query('//section[@id="angka"]')->length);
        $hasil->assertDontSee('Sudah bergabung');
        $baris = $xpath->query('//section[@id="atlet"]//*[@data-ringkas-atlet]')->item(0);
        $this->assertNotNull($baris);
        $angka = static fn (string $kunci): string => trim((string) $xpath->query('.//*[@data-ringkas="' . $kunci . '"]', $baris)->item(0)?->textContent);
        $this->assertSame(['1.206', '3', '2'], [$angka('atlet'), $angka('sekolah'), $angka('kabupaten')]);
        $this->assertSame('0', $angka('nomor'), 'Atlet karangan tanpa nomor lomba.');
        $this->assertSame(['atlet', 'sekolah', 'kabupaten', 'nomor'], array_map(static fn (DOMElement $dd): string => $dd->getAttribute('data-ringkas'), iterator_to_array($xpath->query('.//dd[@data-ringkas]', $baris))));
        $this->assertSame(4, $xpath->query('.//dd[@data-ringkas][contains(@class, "tabular-nums")]', $baris)->length);
        $this->assertSame(
            ['KU 10 1.203 atlet', 'KU 12 1 atlet', 'KU 15 2 atlet'],
            array_map($this->teksSimpul(...), iterator_to_array($xpath->query('.//ul[@data-angka-ku]/li', $baris))),
        );

        // Urutan bagian. Hari lomba sesudah pendaftaran ditutup, jadi bagian
        // tahap (What's Next) ada di bawah pembuka dan Agenda tidak ditulis lagi (K302 butir 2).
        // "Our Athletes" (`atlet`, F13-09) tampil karena sudah ada atlet terverifikasi.
        $urutan = array_map(static fn (DOMElement $s): string => $s->getAttribute('id'), iterator_to_array($xpath->query('//main/section')));
        $this->assertContains('atlet', $urutan);
        $this->assertNotContains('jadwal', $urutan);
        $this->assertSame(array_values(array_intersect(['pembuka', 'tahap-berikutnya', 'lomba', 'atlet', 'hasil', 'faq', 'unduhan', 'lokasi', 'kontak'], $urutan)), $urutan);
    }

    public function testHasilTerbaruDanJuaraUmumHanyaYangTerbit(): void
    {
        $sd = $this->buatPendaftaran('SD KARANGAN SATU', '99990001', 'Kudus', 'lunas', ['KU 10' => 2]);
        $sd2 = $this->buatPendaftaran('SD KARANGAN DUA', '99990002', 'Kudus', 'lunas', ['KU 10' => 2]);
        $terbit = $this->buatFinal(true, [$sd[0], $sd2[0], $sd[1]]);
        $belum  = $this->buatFinal(false, [$sd2[1], $sd[0]]);

        $hasil = $this->get('/');
        $xpath = $this->xpathDari($hasil);

        $bagian = $xpath->query('//section[@id="hasil"]')->item(0);
        $this->assertNotNull($bagian);
        $this->assertSame(1, $xpath->query('//section[@id="hasil"]//a[@href="' . site_url('hasil') . '"]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="hasil"]//a[@href="' . site_url('hasil/klasemen') . '"]')->length);

        // Hanya nomor terbit, dengan juara I–III dan sekolahnya.
        $nomor = $xpath->query('//*[@data-hasil-terbaru]/li');
        $this->assertSame(1, $nomor->length);
        $this->assertSame((string) $terbit, $nomor->item(0)->getAttribute('data-hasil-nomor'));
        $teks = $this->teksSimpul($nomor->item(0));
        // Juara berkolom peringkat (angka) | nama | sekolah, tanpa lencana "Juara I" (F17-33, K359).
        $this->assertStringContainsString('1 ' . $this->namaAtlet($sd[0]), $teks);
        $this->assertStringContainsString('3 ' . $this->namaAtlet($sd[1]) . ' SD KARANGAN SATU', $teks);
        $this->assertStringNotContainsString('Juara I', $teks);
        $this->assertSame(3, $xpath->query('.//table[@data-daftar-juara]//tr[@data-juara]', $nomor->item(0))->length);
        $this->assertSame(3, $xpath->query('.//table[@data-daftar-juara]//tr[@data-juara="1"]/td', $nomor->item(0))->length, 'Peringkat, nama, dan sekolah di kolom terpisah.');
        // Kolom peringkat sempit lewat colgroup: table-fixed mengambil lebar dari baris pertama, judul pembaca layar (F17-41, K367).
        $this->assertSame(['w-8', '', ''], array_map(static fn (DOMElement $c): string => $c->getAttribute('class'), iterator_to_array($xpath->query('.//table[@data-daftar-juara]/colgroup/col', $nomor->item(0)))));
        $this->assertSame(0, $xpath->query('//*[@data-hasil-nomor="' . $belum . '"]')->length);

        // Juara umum SD/MI dari nomor terbit saja: SD Karangan Satu (I dan III) di atas Dua (II).
        $umum = array_map($this->teksSimpul(...), iterator_to_array($xpath->query('//*[@data-hasil-juara-umum]//li')));
        $this->assertCount(2, $umum);
        $this->assertStringStartsWith('1. SD KARANGAN SATU 1', $umum[0]);
        $this->assertStringStartsWith('2. SD KARANGAN DUA 0', $umum[1]);
        $this->assertSame(0, $xpath->query('//*[@data-hasil-juara-umum]//img')->length, 'Tanpa berkas G9-06 tanpa gambar.');

        // Dengan berkas G9-06, tetapi masih ada nomor yang belum terbit: klasemen sementara, tanpa sebutan
        // juara umum (F17-10, K337), tanpa piala dan medali (F17-29, K354), satu kartu di tengah.
        foreach (['piala', 'medali-emas', 'medali-perak', 'medali-perunggu'] as $berkas) {
            $this->taruhGambarUji('layar/' . $berkas . '.webp');
        }

        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(0, $xpath->query('//*[@data-hasil-juara-umum]//img')->length);
        $this->assertStringNotContainsString('ditetapkan setelah', (string) $xpath->query('//section[@id="hasil"]')->item(0)?->textContent, 'Tanpa keterangan panjang (F17-33, K359).');
        $this->assertStringContainsString('mx-auto max-w-xl', (string) $xpath->query('//*[@data-hasil-juara-umum]')->item(0)?->getAttribute('class'));
        $umum = array_map($this->teksSimpul(...), iterator_to_array($xpath->query('//*[@data-hasil-juara-umum]//li')));
        $this->assertStringStartsWith('1. SD KARANGAN SATU 1', $umum[0]);
        $this->assertSame('Klasemen KU 10 sementara', preg_replace('/\s+/', ' ', trim((string) $xpath->query('//*[@data-hasil-juara-umum]//h3')->item(0)?->textContent)));
        $this->assertSame('Hasil dan klasemen sementara', trim((string) $xpath->query('//h2[@id="judul-hasil"]')->item(0)?->textContent));
        $this->assertSame(2, $xpath->query('//*[@data-keadaan-judul]')->length);

        // Klasemen difinalkan admin: juara umum, piala di judul dan medali menggantikan kotak peringkat.
        setting('Klasemen.status', 'final');
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertStringStartsWith('Juara umum ', trim((string) $xpath->query('//*[@data-hasil-juara-umum]//h3')->item(0)?->textContent));
        $this->assertSame(1, $xpath->query('//*[@data-hasil-juara-umum]//h3/img[@data-piala-juara-umum][contains(@src, "aset/gambar/layar/piala.webp")]')->length);
        $this->assertStringContainsString('medali-emas.webp', (string) $xpath->query('//*[@data-hasil-juara-umum]//li[1]/img[@data-medali-juara-umum="1"]')->item(0)?->getAttribute('src'));
        $this->assertStringContainsString('medali-perak.webp', (string) $xpath->query('//*[@data-hasil-juara-umum]//li[2]/img[@data-medali-juara-umum="2"]')->item(0)?->getAttribute('src'));
        $this->assertSame(0, $xpath->query('//*[@data-beranda-sementara]')->length);
        // Tanpa kotak "Cara mengurutkan" di kartu juara umum (F17-30, K356).
        $this->assertSame(0, $xpath->query('//*[@data-hasil-juara-umum]//details')->length);
        $this->assertStringNotContainsString('Cara mengurutkan', (string) $xpath->query('//*[@id="hasil"]')->item(0)?->textContent);

        // Istilah paket Internasional (F15-13): judul juara umum dan kelompok umur.
        Istilah::pakaiPaket('internasional');
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertStringStartsWith('Overall Champion ', trim((string) $xpath->query('//*[@data-hasil-juara-umum]//h3')->item(0)?->textContent));
        $this->assertSame('AG 10', trim((string) $xpath->query('//*[@data-hasil-terbaru]/li/p[1]')->item(0)?->textContent));
    }

    public function testSakelarHasilDiAtasSaatHariLomba(): void
    {
        $sd = $this->buatPendaftaran('SD KARANGAN SATU', '99990001', 'Kudus', 'lunas', ['KU 10' => 2]);
        $urutan = fn (): array => array_map(static fn (DOMElement $s): string => $s->getAttribute('id'), iterator_to_array($this->xpathDari($this->get('/'))->query('//main/section')));

        // Belum ada yang terbit: sakelar menyala pun tidak memunculkan bagian hasil.
        setting('HalamanDepan.hasil_di_atas', true);
        $this->assertNotContains('hasil', $urutan());

        // Bawaan mati: hasil sesudah jadwal dan angka acara.
        setting('HalamanDepan.hasil_di_atas', false);
        $this->buatFinal(true, $sd);
        $biasa = $urutan();
        // Hari lomba sesudah pendaftaran ditutup: kartu tahap berikutnya di bawah pembuka (F12-04).
        $this->assertSame(['pembuka', 'tahap-berikutnya', 'lomba', 'atlet', 'hasil'], array_slice($biasa, 0, 5));

        // Menyala: hasil tepat di bawah pembuka, sekali saja.
        setting('HalamanDepan.hasil_di_atas', true);
        $atas = $urutan();
        $this->assertSame(['pembuka', 'hasil', 'tahap-berikutnya', 'lomba'], array_slice($atas, 0, 4));
        $this->assertCount(1, array_keys($atas, 'hasil', true));
        $this->assertSame(count($biasa), count($atas));
    }

    public function testSakelarHasilDiAtasDiPengaturan(): void
    {
        $alamat = 'admin/pengaturan/halaman-depan';
        $sakelar = '//input[@type="checkbox"][@name="hasil_di_atas"]';

        $this->assertFalse((bool) setting('HalamanDepan.hasil_di_atas'), 'Bawaan mati.');
        $this->assertFalse($this->xpathDari($this->bukaSebagaiAdmin($alamat . '?tab=lomba'))->query($sakelar)->item(0)->hasAttribute('checked'));

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin($alamat, ['hasil_di_atas' => '1']), $alamat);
        $this->assertTrue((bool) setting('HalamanDepan.hasil_di_atas'));
        $this->assertTrue($this->xpathDari($this->bukaSebagaiAdmin($alamat . '?tab=lomba'))->query($sakelar)->item(0)->hasAttribute('checked'));

        // Kotak centang yang tidak dicentang tidak terkirim: sakelar mati lagi.
        $this->kirimSebagaiAdmin($alamat, []);
        $this->assertFalse((bool) setting('HalamanDepan.hasil_di_atas'));
    }

    public function testFaqTeratasDariBantuan(): void
    {
        // Data awal memasang tanya-jawab bawaan (F9-04): satu per kategori, paling banyak enam.
        $xpath  = $this->xpathDari($this->get('/'));
        $butir  = $xpath->query('//section[@id="faq"]//details[@data-faq-butir]');
        $jumlah = min(6, $this->db->table('faq')->select('kategori')->where('aktif', 1)->distinct()->countAllResults());

        $this->assertGreaterThan(0, $jumlah);
        $this->assertSame($jumlah, $butir->length);
        $this->assertSame(0, $xpath->query('//section[@id="faq"]//details[@open]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="faq"]//a[@href="' . site_url('bantuan') . '"]')->length);

        // Tanpa tanya-jawab aktif, bagiannya tidak tampil.
        $this->db->table('faq')->update(['aktif' => 0]);
        $this->assertSame(0, $this->xpathDari($this->get('/'))->query('//section[@id="faq"]')->length);
    }

    /**
     * Pendaftaran karangan dengan atlet per kelompok umur; kembalikan id atletnya.
     *
     * @param array<string, int> $atlet nama kelompok umur => jumlah
     *
     * @return list<int>
     */
    private function buatPendaftaran(string $sekolah, ?string $npsn, string $kabupaten, string $status, array $atlet): array
    {
        static $nisn = 0;

        $waktu = '2026-11-10 10:00:00';
        $this->db->table('pendaftaran')->insert([
            'jenjang' => 'A', 'npsn' => $npsn, 'nama_sekolah' => $sekolah, 'kabupaten' => $kabupaten,
            'subtotal_individu' => 0, 'subtotal_beregu' => 0, 'total' => 0, 'status' => $status,
            'waktu_lunas' => $status === 'lunas' ? $waktu : null, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);
        $id    = (int) $this->db->insertID();
        $baris = [];

        foreach ($atlet as $ku => $jumlah) {
            for ($i = 0; $i < $jumlah; $i++) {
                $nisn++;
                $baris[] = [
                    'pendaftaran_id' => $id, 'nama' => 'Atlet Karangan ' . $nisn, 'nisn' => sprintf('98%08d', $nisn),
                    'tanggal_lahir' => '2016-01-01', 'jenis_kelamin' => 'L', 'kelompok_umur_id' => $this->ku[$ku],
                    'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
                ];
            }
        }

        $this->db->table('atlet')->insertBatch($baris);

        return array_map('intval', array_column($this->db->table('atlet')->select('id')->where('pendaftaran_id', $id)->orderBy('id')->get()->getResultArray(), 'id'));
    }

    /**
     * Babak Final nomor individu KU 10 berikutnya dengan peringkat sesuai urutan atlet.
     *
     * @param list<int> $atlet
     */
    private function buatFinal(bool $terbit, array $atlet = []): int
    {
        static $lewati = 0;

        $nomor = (int) $this->db->table('nomor_lomba')->select('id')->where('kelompok_umur_id', $this->ku['KU 10'])->where('jenis', 'individu')
            ->orderBy('id')->limit(1, $lewati++)->get()->getRow()->id;

        $this->db->table('babak')->insert(['nomor_lomba_id' => $nomor, 'nama' => 'Final', 'final' => 1, 'urutan' => 1]);
        $babak = (int) $this->db->insertID();

        foreach ($atlet as $i => $a) {
            $this->db->table('hasil')->insert(['babak_id' => $babak, 'atlet_id' => $a, 'prestasi' => 1000 + $i, 'peringkat' => $i + 1]);
        }

        if ($terbit) {
            $this->db->table('nomor_lomba')->where('id', $nomor)->update(['hasil_terbit_pada' => '2026-12-10 09:00:00']);
        }

        return $nomor;
    }

    private function namaAtlet(int $id): string
    {
        return (string) $this->db->table('atlet')->select('nama')->where('id', $id)->get()->getRow()->nama;
    }

    private function teks(DOMXPath $xpath, string $kueri): string
    {
        $simpul = $xpath->query($kueri)->item(0);
        $this->assertNotNull($simpul, "Tidak ditemukan: {$kueri}");

        return $this->teksSimpul($simpul);
    }

    private function teksSimpul(DOMNode $simpul): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $simpul->textContent));
    }
}
