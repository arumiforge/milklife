<?php

use App\Controllers\HasilController;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Istilah;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\I18n\Time;
use Tests\Support\HasilBukuContoh;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Hasil, Hasil Lengkap, dan Klasemen publik ringkas di ponsel (F15-32,
 * K303 butir 1, 2, 3, 8, 9): Hasil Lengkap per hari dengan alamat bersih
 * dan hari bawaan menurut tanggal (dibekukan), strip Terbaru urut waktu
 * terbit, chip KU dan bagian KU yang bisa dilipat dengan satu tautan per
 * kartu, klasemen 10 baris dengan tombol Lihat semua dan Cari sekolah,
 * serta penjelasan cara menghitung klasemen yang tertutup bawaan (K313).
 * Semua nama dan NISN karangan.
 *
 * @internal
 */
final class HasilPublikRingkasTest extends UjiBasisData
{
    use HasilBukuContoh;
    use KirimFormulir;
    use PanelDataContoh;

    private const JUMAT = '2026-12-11';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testHasilLengkapPerHariDenganAlamatBersih(): void
    {
        $this->siapkanHasil();
        // Jumat hanya berisi babak nomor yang belum terbit: tabnya tetap ada, isinya kosong.
        $this->db->table('babak')->where('id', $this->babak['belum'])->update(['tanggal' => self::JUMAT]);

        $xpath = $this->xpathDari($this->get('hasil/lengkap/rabu-9-des'));

        // Tab hari bergaya Jadwal, alamat bersih, hari aktif aria-current.
        $tab = $xpath->query('//nav[@data-tab-hari]//a[@data-hari]');
        $this->assertSame([self::RABU, self::KAMIS, self::JUMAT], array_map(static fn (DOMElement $a): string => $a->getAttribute('data-hari'), iterator_to_array($tab)));
        $this->assertSame([site_url('hasil/lengkap/rabu-9-des'), site_url('hasil/lengkap/kamis-10-des'), site_url('hasil/lengkap/jumat-11-des')], array_map(static fn (DOMElement $a): string => $a->getAttribute('href'), iterator_to_array($tab)));
        $this->assertSame(self::RABU, $xpath->query('//nav[@data-tab-hari]//a[@aria-current="page"]')->item(0)->getAttribute('data-hari'));
        $this->assertSame(1, $xpath->query('//nav[@data-tab-hari]//a[@data-hari="' . self::JUMAT . '"][@data-hari-kosong]')->length);

        // Hanya babak hari itu: Penyisihan Rabu ada, Final Kamis tidak.
        $this->assertSame(1, $xpath->query('//*[@id="resmi-babak-' . $this->babak['penyisihan'] . '"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="resmi-babak-' . $this->babak['final'] . '"]')->length);
        $this->assertSame('Rabu, 9 Desember 2026', trim($xpath->query('//*[@data-judul-hari]')->item(0)->textContent));

        // Daftar isi dalam <details> (terbuka tanpa skrip, dilipat skrip di ponsel); tiap nomor diakhiri Kembali ke daftar isi.
        $isi = $xpath->query('//details[@id="daftar-isi"][@data-daftar-isi][@open][@data-lipat-ponsel]');
        $this->assertSame(1, $isi->length);
        $this->assertSame(1, $xpath->query('.//summary', $isi->item(0))->length);
        $nomor   = $xpath->query('//*[@data-lembar-resmi]//article[@data-nomor-resmi]');
        $kembali = $xpath->query('//*[@data-lembar-resmi]//a[@data-kembali-isi][@href="#daftar-isi"]');
        $this->assertSame(4, $nomor->length);
        $this->assertSame($nomor->length, $kembali->length);
        $this->assertSame('Kembali ke daftar isi', trim($kembali->item(0)->textContent));

        foreach ($nomor as $article) {
            $this->assertSame('kembali-isi', $xpath->query('following-sibling::*[1]', $article)->item(0)->getAttribute('class'));
        }

        // Unduh Buku Hasil semua hari dan hari ini tetap; skrip halaman dimuat.
        $this->assertSame(1, $xpath->query('//*[@data-pita-judul]//a[@data-unduh-buku-hasil][@href="' . site_url('hasil/lengkap/pdf') . '"]')->length);
        $this->assertSame(site_url('hasil/lengkap/pdf') . '?hari=' . self::RABU, $xpath->query('//main//a[@data-unduh-buku-hari]')->item(0)->getAttribute('href'));
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/hasil-publik.js")]')->length);

        // Hari tanpa hasil terbit: tab tetap, keadaan kosong, tanpa lembar.
        $jumat = $this->get('hasil/lengkap/jumat-11-des');
        $jumat->assertOK();
        $jumat->assertSeeElement('#hasil-hari-kosong');
        $this->assertSame(0, $this->xpathDari($jumat)->query('//*[@data-lembar-resmi] | //*[@data-daftar-isi]')->length);

        // Hari yang tidak ada dan penggal salah: tidak ditemukan.
        foreach (['hasil/lengkap/sabtu-12-des', 'hasil/lengkap/selasa-9-des'] as $alamat) {
            try {
                $this->get($alamat);
                $this->fail('Seharusnya tidak ditemukan: ' . $alamat);
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testHariBawaanHasilLengkapMenurutTanggal(): void
    {
        $this->siapkanHasil();
        $this->db->table('babak')->where('id', $this->babak['belum'])->update(['tanggal' => self::JUMAT]);
        $aktif = fn (): string => $this->xpathDari($this->get('hasil/lengkap'))->query('//nav[@data-tab-hari]//a[@aria-current="page"]')->item(0)->getAttribute('data-hari');

        // Selama lomba: hari ini, termasuk hari yang belum ada hasilnya.
        Time::setTestNow(self::RABU . ' 10:00:00', 'Asia/Jakarta');
        $this->assertSame(self::RABU, $aktif());
        Time::setTestNow(self::JUMAT . ' 07:00:00', 'Asia/Jakarta');
        $this->assertSame(self::JUMAT, $aktif());

        // Sebelum dan sesudah lomba: hari terakhir yang punya hasil terbit (Kamis, bukan Jumat).
        Time::setTestNow('2026-12-20 10:00:00', 'Asia/Jakarta');
        $this->assertSame(self::KAMIS, $aktif());
        Time::setTestNow('2026-12-01 10:00:00', 'Asia/Jakarta');
        $this->assertSame(self::KAMIS, $aktif());

        // Alamat lama tanpa hari tetap jalan (bukan pengalihan) dan berisi hari itu saja.
        $lama = $this->get('hasil/lengkap');
        $lama->assertOK();
        $this->assertSame(0, $this->xpathDari($lama)->query('//*[@id="resmi-babak-' . $this->babak['penyisihan'] . '"]')->length);

        // Fungsi murni.
        $kini = new DateTimeImmutable('2026-12-10 08:00:00');
        $this->assertSame(self::KAMIS, HasilController::hariBawaan([self::RABU, self::KAMIS], [self::RABU], $kini));
        $this->assertSame(self::RABU, HasilController::hariBawaan([self::RABU, self::KAMIS], [self::RABU], new DateTimeImmutable('2026-12-25')));
        $this->assertSame(self::RABU, HasilController::hariBawaan([self::RABU, self::KAMIS], [], new DateTimeImmutable('2026-12-25')));
        $this->assertNull(HasilController::hariBawaan([], [], $kini));

        $event = [['no' => 1, 'babak' => [['id' => 1, 'tanggal' => self::RABU], ['id' => 2, 'tanggal' => self::KAMIS]]], ['no' => 2, 'babak' => [['id' => 3, 'tanggal' => null]]]];
        $this->assertSame([1], array_column(HasilController::eventHari($event, self::RABU)[0]['babak'], 'id'));
        $this->assertCount(1, HasilController::eventHari($event, self::RABU));
        $this->assertSame([1], array_column(HasilController::eventHari($event, self::KAMIS), 'no'));
        $this->assertSame([1, 2], array_column(HasilController::eventHari($event, self::KAMIS, true), 'no'));
        $this->assertSame([self::RABU, self::KAMIS], HasilController::hariTerbit($event));
    }

    public function testHasilTerbaruUrutWaktuTerbitDanKuBisaDilipat(): void
    {
        $this->siapkanHasil();
        Time::setTestNow(self::KAMIS . ' 12:00:00', 'Asia/Jakarta');
        $waktu = [
            'lari60putra'     => self::KAMIS . ' 09:42:00',
            'lari60putri'     => self::RABU . ' 15:10:00',
            'frog'            => self::KAMIS . ' 11:05:00',
            'turbo'           => self::KAMIS . ' 08:30:00',
            'kanga'           => self::RABU . ' 16:00:00',
            'lari60putraKu12' => self::KAMIS . ' 10:15:00',
        ];

        foreach ($waktu as $n => $w) {
            $this->db->table('nomor_lomba')->where('id', $this->idInduk[$n])->update(['hasil_terbit_pada' => $w]);
        }

        $xpath = $this->xpathDari($this->get('hasil'));

        // Strip Terbaru: urut waktu terbit terbaru dulu, dengan jam terbit; hari lain bertanggal.
        $terbaru = $xpath->query('//*[@data-hasil-terbaru]//li[@data-terbaru]');
        $urut    = ['frog', 'lari60putraKu12', 'lari60putra', 'turbo', 'kanga', 'lari60putri'];
        $this->assertSame(array_map(fn (string $n): string => (string) $this->idInduk[$n], $urut), array_map(static fn (DOMElement $li): string => $li->getAttribute('data-terbaru'), iterator_to_array($terbaru)));
        $this->assertSame('terbit 11.05', trim($xpath->query('.//*[@data-waktu-terbit]', $terbaru->item(0))->item(0)->textContent));
        $this->assertSame('terbit 9 Des 15.10', trim($xpath->query('.//*[@data-waktu-terbit]', $terbaru->item(5))->item(0)->textContent));
        $this->assertSame(1, $xpath->query('.//a', $terbaru->item(0))->length);
        $this->assertSame(site_url('hasil/' . $this->idInduk['frog']), $xpath->query('.//a', $terbaru->item(0))->item(0)->getAttribute('href'));

        // Chip KU ke #hasil-ku-<id>; tiap KU <details>, hanya KU pertama tetap terbuka di ponsel.
        $chip = $xpath->query('//nav[@data-chip-ku][contains(@class, "chip-ku-lengket")]//a[@data-chip-ke]');
        $ku   = $xpath->query('//details[@data-hasil-ku][@open]');
        $this->assertSame(2, $ku->length);
        $this->assertSame(array_map(static fn (DOMElement $d): string => '#' . $d->getAttribute('id'), iterator_to_array($ku)), array_map(static fn (DOMElement $a): string => $a->getAttribute('href'), iterator_to_array($chip)));
        $this->assertStringStartsWith('hasil-ku-', $ku->item(0)->getAttribute('id'));
        $this->assertFalse($ku->item(0)->hasAttribute('data-lipat-ponsel'));
        $this->assertTrue($ku->item(1)->hasAttribute('data-lipat-ponsel'));
        $this->assertStringContainsString('sasaran-jangkar', $ku->item(0)->getAttribute('class'));

        // Satu tautan per kartu, juara tidak menjadi tautan kedua.
        foreach ($xpath->query('//li[@data-hasil-nomor]') as $kartu) {
            $this->assertSame(1, $xpath->query('.//a', $kartu)->length, 'Kartu ' . $kartu->getAttribute('data-hasil-nomor'));
        }

        // Kartu ajakan pasang aplikasi tidak lagi di halaman Hasil (K300 butir 3).
        $this->assertSame(0, $xpath->query('//aside[@data-ajakan-aplikasi]')->length);

        // Fungsi murni: paling banyak enam, tanpa nomor yang tidak dilombakan atau belum terbit.
        $ku = [['id' => 1, 'nama' => 'KU 10', 'nomor' => array_map(static fn (int $i): array => ['id' => $i, 'dilombakan' => $i !== 3, 'terbit_pada' => $i === 8 ? null : '2026-12-09 0' . $i . ':00:00'], range(1, 9))]];
        $this->assertSame([9, 7, 6, 5, 4, 2], array_column(HasilLomba::terbaru($ku), 'id'));
        $this->assertSame('KU 10', HasilLomba::terbaru($ku, 1)[0]['kelompok_umur']);
    }

    public function testKlasemenTabSepuluhBarisDanCariSekolah(): void
    {
        // Tabel publik: 10 baris pertama, sisanya `data-baris-lebih`, tombol Lihat semua tersembunyi sampai skrip siap.
        $baris = array_map(static fn (int $i): array => [
            'peringkat' => $i, 'juara_umum' => $i <= 3 ? $i : null, 'sekolah' => 'SD Karangan ' . $i, 'npsn' => null,
            'emas' => 13 - $i, 'perak' => 0, 'perunggu' => 0, 'jumlah' => 13 - $i, 'poin' => 0, 'piala' => [],
        ], range(1, 12));
        $klasemen = [
            'ku-1' => ['kunci' => 'ku-1', 'label' => 'KU 10', 'baris' => $baris],
            'ku-2' => ['kunci' => 'ku-2', 'label' => 'KU 12', 'baris' => array_slice($baris, 0, 4)],
        ];
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div>' . view('hasil/_klasemen_tw', ['klasemen' => $klasemen, 'metode' => Klasemen::MEDALI], ['saveData' => false]) . '</div>');
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $ku10 = $xpath->query('//section[@data-klasemen-jenjang="ku-1"]')->item(0);
        $this->assertSame(10, $xpath->query('.//tr[@data-baris-klasemen][not(@data-baris-lebih)]', $ku10)->length);
        $this->assertSame(2, $xpath->query('.//tr[@data-baris-klasemen][@data-baris-lebih]', $ku10)->length);
        $this->assertSame('sd karangan 11', $xpath->query('.//tr[@data-baris-lebih]', $ku10)->item(0)->getAttribute('data-cari'));
        $tombol = $xpath->query('.//*[@data-alat-lihat-semua][@hidden]//button[@data-lihat-semua="12"][@aria-expanded="false"]', $ku10);
        $this->assertSame(1, $tombol->length);
        $this->assertSame('Lihat semua (12 sekolah)', trim($tombol->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//section[@data-klasemen-jenjang="ku-2"]//button[@data-lihat-semua]')->length);

        // Panel admin tidak berubah: tanpa penanda ringkas.
        $admin = view('hasil/_klasemen_tw', ['klasemen' => $klasemen, 'metode' => Klasemen::MEDALI, 'admin' => true], ['saveData' => false]);
        $this->assertStringNotContainsString('data-baris-lebih', $admin);
        $this->assertStringNotContainsString('data-lihat-semua', $admin);
        $this->assertStringNotContainsString('data-klasemen-jenjang', $admin);

        // Halaman publik: chip per tabel, kotak Cari sekolah (tersembunyi tanpa skrip), skrip dimuat; unduhan tetap.
        $this->siapkanHasil();
        $halaman = $this->xpathDari($this->get('hasil/klasemen'));
        $bagian  = $halaman->query('//*[@data-klasemen-publik]//section[@data-klasemen-jenjang]');
        $chip    = $halaman->query('//nav[@data-chip-klasemen]//a[@data-chip-jenjang]');
        $this->assertGreaterThan(1, $bagian->length);
        $this->assertSame(array_map(static fn (DOMElement $s): string => $s->getAttribute('data-klasemen-jenjang'), iterator_to_array($bagian)), array_map(static fn (DOMElement $a): string => $a->getAttribute('data-chip-jenjang'), iterator_to_array($chip)));
        $this->assertSame('#klasemen-' . $bagian->item(0)->getAttribute('data-klasemen-jenjang'), $chip->item(0)->getAttribute('href'));
        $this->assertSame(1, $halaman->query('//*[@data-alat-cari-sekolah][@hidden]//input[@type="search"][@data-cari-sekolah][@id="cari-sekolah-klasemen"]')->length);
        $this->assertSame('Cari sekolah', trim($halaman->query('//label[@for="cari-sekolah-klasemen"]')->item(0)->textContent));
        $this->assertSame(1, $halaman->query('//*[@data-cari-sekolah-status][@role="status"]')->length);
        $this->assertSame(1, $halaman->query('//script[contains(@src, "js/hasil-publik.js")]')->length);
        $this->assertSame(1, $halaman->query('//a[@href="' . site_url('hasil/klasemen/pdf') . '"]')->length);
        $this->assertSame(1, $halaman->query('//a[@href="' . site_url('hasil/klasemen/excel') . '"]')->length);
        // K313: penjelasan cara menghitung tidak terbuka; ada di <details> tertutup bawaan, bukan di pita judul.
        $keterangan = $halaman->query('//main//details[@data-keterangan-klasemen][not(@open)]');
        $this->assertSame(1, $keterangan->length);
        $this->assertSame('Cara menghitung', trim($halaman->query('./summary', $keterangan->item(0))->item(0)->textContent));
        $this->assertStringContainsString('Klasemen dihitung per kelompok umur.', $halaman->query('.//*[@data-teks-keterangan]', $keterangan->item(0))->item(0)->textContent);
        $this->assertStringNotContainsString('Klasemen dihitung', $halaman->query('//*[@data-pita-judul]')->item(0)->textContent);
    }

    public function testAlamatBersihHasilDanKlasemen(): void
    {
        $this->siapkanHasil();

        // Hasil: chip tetap jangkar tanpa skrip, alamat bersih di data-jalur; hasil/ku-10 menandai tujuannya.
        $hasil = $this->xpathDari($this->get('hasil'));
        $chip  = $hasil->query('//nav[@data-chip-ku]//a[@data-chip-ke]');
        $this->assertGreaterThan(1, $chip->length);
        $this->assertSame(site_url('hasil/ku-10'), $chip->item(0)->getAttribute('data-jalur'));
        $this->assertStringStartsWith('#hasil-ku-', $chip->item(0)->getAttribute('href'));
        $this->assertSame(0, $hasil->query('//details[@data-tujuan-awal]')->length);
        $this->assertSame(site_url('hasil'), $hasil->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href'));

        $ku = $this->xpathDari($this->get(substr($chip->item(1)->getAttribute('data-jalur'), strlen(site_url('/')))));
        $tujuan = $ku->query('//details[@data-tujuan-awal]');
        $this->assertSame(1, $tujuan->length);
        $this->assertSame(substr($chip->item(1)->getAttribute('href'), 1), $tujuan->item(0)->getAttribute('id'));
        $this->assertSame($chip->item(1)->getAttribute('data-jalur'), $ku->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href'));

        // Klasemen: tiap tab punya alamat bersih dari labelnya; alamat itu membuka tab tersebut.
        $klasemen = $this->xpathDari($this->get('hasil/klasemen'));
        $tab      = $klasemen->query('//nav[@data-chip-klasemen]//a[@data-chip-jenjang]');
        $this->assertGreaterThan(1, $tab->length);
        $this->assertSame(0, $klasemen->query('//*[@data-klasemen-awal]')->length);
        $terakhir = $tab->item($tab->length - 1);
        $this->assertMatchesRegularExpression('#/hasil/klasemen/ku-[a-z0-9-]+$#', $terakhir->getAttribute('data-jalur'));
        $buka = $this->xpathDari($this->get(substr($terakhir->getAttribute('data-jalur'), strlen(site_url('/')))));
        $this->assertSame($terakhir->getAttribute('data-chip-jenjang'), $buka->query('//*[@data-klasemen-publik]')->item(0)?->getAttribute('data-klasemen-awal'));
        $this->assertSame($terakhir->getAttribute('data-jalur'), $buka->query('//*[@data-jendela-bagikan]')->item(0)?->getAttribute('data-alamat'), 'Bagikan memakai alamat bersih.');

        foreach (['hasil/ku-99', 'hasil/klasemen/ku-99'] as $salah) {
            try {
                $this->get($salah);
                $this->fail('Seharusnya 404: ' . $salah);
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        // Skrip menulis alamat bersih (tanpa pagar) dan mengganti jangkar lama.
        $skrip = (string) file_get_contents(FCPATH . 'aset/js/hasil-publik.js');
        $this->assertStringContainsString("tulisJalur(c.getAttribute('data-jalur'))", $skrip);
        $this->assertStringNotContainsString("'#klasemen-' + encodeURIComponent(kunci)", $skrip);
    }

    public function testGayaJangkarDanSkrip(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');
        $awal = strpos($css, '/* ===== F15-32');
        $this->assertNotFalse($awal);
        $blok = substr($css, $awal, strpos($css, '/* ===== akhir F15-32') - $awal);
        $this->assertStringContainsString('scroll-margin-top: calc(var(--tinggi-kepala,', $blok);
        $this->assertStringContainsString('position: sticky;', $blok);
        $this->assertFileExists(FCPATH . 'aset/js/hasil-publik.js');
    }
}
