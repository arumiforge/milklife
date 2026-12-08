<?php

use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Hasil\UnduhanJadwal;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Jadwal pertandingan F13-04: sesi bernomor lintas hari (K219), UPP dan
 * ISHOMA sebagai butir sendiri (K220), komponen Trilomba (K221), hari lomba
 * dari Pengaturan > Acara, tanda "jam tidak urut", nomor acara Pa/Pi, dan
 * denah venue (K222).
 *
 * Hari lomba dari `PanelDataContoh`: 9 sampai 12 Desember 2026.
 *
 * @internal
 */
final class JadwalSesiButirTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;
    use UnggahanSementara;

    private const HARI1 = '2026-12-09';
    private const HARI2 = '2026-12-10';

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

    // ---------- Sesi ----------

    public function testSesiBernomorLintasHariDanBisaDiubahDihapus(): void
    {
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi', ['tanggal' => self::HARI2, 'keterangan' => 'Pagi', 'jam_mulai' => '07.00']), 'admin/jadwal-pertandingan#sesi-lomba');
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi', ['tanggal' => self::HARI1, 'keterangan' => 'Sore', 'jam_mulai' => '13.30']);
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi', ['tanggal' => self::HARI1, 'keterangan' => 'Pagi', 'jam_mulai' => '0700']);

        $sesi = (new SesiLomba())->semua();
        $this->assertSame(
            [[self::HARI1, '07:00', 'Pagi', 1], [self::HARI1, '13:30', 'Sore', 2], [self::HARI2, '07:00', 'Pagi', 3]],
            array_map(static fn (array $s): array => [$s['tanggal'], $s['jam'], $s['keterangan'], $s['nomor']], $sesi),
            'Nomor sesi berlanjut dari hari pertama ke hari berikutnya.',
        );

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertSame(4, $xpath->query('//*[@id="sesi-lomba"]//li[@data-sesi-baris]')->length, 'Tiga sesi ditambah baris sesi baru.');
        $this->assertStringContainsString('Sesi 3', $xpath->query('//li[@data-sesi-baris="' . $sesi[2]['id'] . '"]')->item(0)->textContent);
        $this->assertSame(1, $xpath->query('//select[@id="sesi-baru-tanggal"][@name="tanggal"]')->length, 'Hari sesi dipilih dari hari lomba.');
        $this->assertSame(0, $xpath->query('//input[@type="time"]')->length);

        // Jam kembar di hari yang sama ditolak; hari di luar hari lomba ditolak.
        $kembar = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi', ['tanggal' => self::HARI1, 'keterangan' => '', 'jam_mulai' => '07.00']);
        $kembar->assertRedirectTo(site_url('admin/jadwal-pertandingan') . '#sesi-baru');
        $this->assertStringContainsString('Sudah ada sesi lain di Rabu, 9 Desember 2026 yang mulai pukul 07.00.', $_SESSION['galat_sesi']['baru']['jam_mulai']);

        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi', ['tanggal' => '2026-12-20', 'keterangan' => '', 'jam_mulai' => '08.00']);
        $this->assertArrayHasKey('tanggal', $_SESSION['galat_sesi']['baru']);

        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi', ['tanggal' => self::HARI1, 'keterangan' => '', 'jam_mulai' => '25.00']);
        $this->assertArrayHasKey('jam_mulai', $_SESSION['galat_sesi']['baru']);
        $this->assertCount(3, (new SesiLomba())->semua(), 'Isian salah tidak tersimpan.');

        // Ubah sesi hari kedua menjadi lebih awal dari sesi Sore hari pertama: nomor tetap urut hari lalu jam.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi/' . $sesi[2]['id'], ['tanggal' => self::HARI2, 'keterangan' => 'Pagi sekali', 'jam_mulai' => '06.30']), 'admin/jadwal-pertandingan#sesi-lomba', 'Sesi tersimpan.');
        $this->assertSame(['Pagi sekali', '06:30', 3], [(new SesiLomba())->semua()[2]['keterangan'], (new SesiLomba())->semua()[2]['jam'], (new SesiLomba())->semua()[2]['nomor']]);

        // Hapus sesi pertama: nomor sesi lain ikut maju.
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/sesi/' . $sesi[0]['id'] . '/hapus');
        $this->assertSame([1, 2], array_column((new SesiLomba())->semua(), 'nomor'));
        $this->assertSame(['Sore', 'Pagi sekali'], array_column((new SesiLomba())->semua(), 'keterangan'));
    }

    // ---------- UPP dan ISHOMA ----------

    public function testUppDanIshomaDitambahDiubahDihapus(): void
    {
        $formulir = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan/butir/tambah?jenis=upp'));
        $this->assertSame(1, $formulir->query('//form[@data-formulir-butir]')->length);
        $this->assertSame(1, $formulir->query('//input[@name="nomor[]"][@value="' . $this->idInduk['lari60putri'] . '"]')->length, 'Nomor lomba dicentang untuk UPP.');
        $this->assertSame(0, $formulir->query('//input[@type="time"]')->length);

        // UPP kosong ditolak dan formulir tampil lagi dengan pesannya.
        $kosong = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '11.30']);
        $kosong->assertOK();
        $this->assertStringContainsString('UPP belum berisi.', $kosong->getBody());
        $this->assertSame(0, $this->db->table('butir_jadwal')->countAllResults());

        $jamSalah = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => 'jam 11', 'teks' => 'Juara umum']);
        $jamSalah->assertOK();
        $this->assertSame(0, $this->db->table('butir_jadwal')->countAllResults());

        $diLuar = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', ['jenis' => 'upp', 'tanggal' => '2026-12-20', 'jam' => '11.30', 'teks' => 'Juara umum']);
        $diLuar->assertOK();
        $this->assertSame(0, $this->db->table('butir_jadwal')->countAllResults(), 'Hari di luar hari lomba ditolak.');

        $hasil = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', [
            'jenis'   => 'upp',
            'tanggal' => self::HARI1,
            'jam'     => '11.30',
            'nomor'   => [(string) $this->idInduk['lari60putra'], (string) $this->idInduk['lari60putri']],
            'teks'    => '',
        ]);
        $upp = (new ButirJadwal())->semua()[0];
        $this->assertBerhasilDialihkan($hasil, 'admin/jadwal-pertandingan?hari=' . self::HARI1 . '#jadwal-butir-' . $upp['id'], 'UPP (upacara penyerahan piala) tersimpan di Rabu, 9 Desember 2026.');
        $this->assertSame(['upp', self::HARI1, '11:30', 'Lari 60 m Putra dan Putri KU 10'], [$upp['jenis'], $upp['tanggal'], $upp['jam'], $upp['isi']]);

        // ISHOMA boleh tanpa jam.
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', ['jenis' => 'ishoma', 'tanggal' => self::HARI1, 'jam' => '']);
        $ishoma = array_values(array_filter((new ButirJadwal())->semua(), static fn (array $b): bool => $b['jenis'] === 'ishoma'));
        $this->assertCount(1, $ishoma);
        $this->assertNull($ishoma[0]['jam']);

        // Ubah: GET menampilkan formulir terisi, POST menyimpan.
        $ubah = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan/butir/' . $upp['id']));
        $this->assertSame(1, $ubah->query('//input[@name="nomor[]"][@value="' . $this->idInduk['lari60putra'] . '"][@checked]')->length);
        $this->assertSame('11.30', $ubah->query('//input[@name="jam"]')->item(0)->getAttribute('value'));

        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir/' . $upp['id'], ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '12.00', 'teks' => 'Juara umum KU 10']);
        $upp = (new ButirJadwal())->satu($upp['id']);
        $this->assertSame(['12:00', 'Juara umum KU 10'], [$upp['jam'], $upp['isi']]);

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir/' . $upp['id'] . '/hapus'), 'admin/jadwal-pertandingan#butir-jadwal', 'Butir jadwal dihapus.');
        $this->assertNull((new ButirJadwal())->satu($upp['id']));
    }

    public function testSesiDanButirTampilDiPublikPdfDanAdmin(): void
    {
        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['putra'], ['tanggal' => self::HARI1, 'jam_mulai' => '08:00']);
        (new JadwalPertandingan())->simpan($babak['frog'], ['tanggal' => self::HARI1, 'jam_mulai' => '13:30']);
        (new SesiLomba())->simpan(null, ['tanggal' => self::HARI1, 'keterangan' => 'Pagi', 'jam_mulai' => '07.00']);
        (new SesiLomba())->simpan(null, ['tanggal' => self::HARI1, 'keterangan' => 'Sore', 'jam_mulai' => '13.00']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '11.30', 'nomor' => [$this->idInduk['lari60putra']], 'teks' => '']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'ishoma', 'tanggal' => self::HARI1, 'jam' => '']);
        setting('HalamanDepan.tampil_jadwal', true);

        $publik = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI1)));
        $this->assertGreaterThan(0, $publik->query('//section[@data-sesi="sesi-1"]//*[@data-butir="upp"]')->length, 'UPP 11.30 di Sesi 1.');
        $this->assertGreaterThan(0, $publik->query('//section[@data-sesi="sesi-1"]//*[@data-butir="ishoma"]')->length, 'ISHOMA tanpa jam di akhir sesi pertama.');
        $this->assertGreaterThan(0, $publik->query('//section[@data-sesi="sesi-2"]//*[@data-babak="' . $babak['frog'] . '"]')->length);
        $this->assertStringContainsString('Lari 60 m Putra KU 10', $publik->query('//*[@data-butir="upp"]')->item(0)->textContent);
        $this->assertStringNotContainsString('WIB', $publik->document->textContent);

        $html = (new UnduhanJadwal(self::HARI1, (new JadwalPertandingan())->perHari()[self::HARI1]))->html();
        $this->assertStringContainsString('Sesi 1 (Pagi) · mulai 07.00', $html);
        $this->assertStringContainsString('UPP', $html);
        $this->assertStringContainsString('ISHOMA', $html);

        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertSame(1, $admin->query('//li[@data-jenis="upp"]')->length);
        $this->assertSame(1, $admin->query('//li[@data-jenis="ishoma"]')->length);
        $this->assertSame(1, $admin->query('//*[@data-kelompok-sesi="sesi-2"]//li[@data-baris-jadwal="' . $babak['frog'] . '"]')->length);
        $this->assertSame(1, $admin->query('//*[@data-unduh-hari]//a[@href="' . site_url('admin/jadwal-pertandingan/' . self::HARI1 . '/pdf') . '"][contains(., "PDF Rabu, 9 Des")]')->length, 'Tombol PDF menyebut harinya.');
        $this->assertSame(1, $admin->query('//*[@data-isi-berurutan][@hidden]//button[@data-tombol-isi-berurutan][@disabled]//*[@data-jumlah-centang]')->length);
        $this->assertSame(2, $admin->query('//input[@data-centang-babak]')->length, 'Kotak centang hanya untuk babak hari yang tampil, bukan UPP dan ISHOMA.');
    }

    public function testBarisUppDanIshomaTanpaIkonDenganSelGabungan(): void
    {
        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['putra'], ['tanggal' => self::HARI1, 'jam_mulai' => '08:00', 'nomor_acara' => '101']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '11.30', 'teks' => 'Juara umum KU 10']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'ishoma', 'tanggal' => self::HARI1, 'jam' => '12.00']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'ishoma', 'tanggal' => self::HARI1, 'jam' => '']);
        setting('HalamanDepan.tampil_jadwal', true);

        $label  = 'ISHOMA — Istirahat, Sholat, dan Makan';
        $publik = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI1)));
        $this->assertSame(0, $publik->query('//*[@data-butir]//*[local-name()="svg"]')->length, 'UPP dan ISHOMA tanpa ikon (K252).');
        $this->assertStringNotContainsString('salat', $publik->document->textContent);

        // Tabel layar lebar: UPP menggabung Kode dan Waktu; ISHOMA satu sel selebar 8 kolom, rata tengah.
        $upp = $publik->query('//table[@data-tabel-jadwal]//tr[@data-butir="upp"]')->item(0);
        $this->assertStringContainsString('bg-oranye-50', $upp->getAttribute('class'));
        $this->assertSame(['2', '6'], array_map(static fn (DOMElement $td): string => $td->getAttribute('colspan'), iterator_to_array($publik->query('td', $upp))));
        $this->assertSame('11.30', trim($publik->query('td', $upp)->item(0)->textContent));

        $ishoma = $publik->query('//table[@data-tabel-jadwal]//tr[@data-butir="ishoma"]');
        $this->assertSame(2, $ishoma->length);

        foreach ($ishoma as $tr) {
            $this->assertStringContainsString('bg-green-50', $tr->getAttribute('class'));
            $sel = $publik->query('td', $tr);
            $this->assertSame(1, $sel->length);
            $this->assertSame('8', $sel->item(0)->getAttribute('colspan'));
            $this->assertStringContainsString('text-center', $sel->item(0)->getAttribute('class'));
            $this->assertStringContainsString($label, $sel->item(0)->textContent);
        }

        $this->assertSame('12.00', trim($publik->query('.//*[@data-jam-butir]', $ishoma->item(0))->item(0)->textContent));
        $this->assertSame(0, $publik->query('.//*[@data-jam-butir]', $ishoma->item(1))->length, 'ISHOMA tanpa jam tetap tampil, tanpa jam.');

        // Kartu ponsel: warna dan tata yang sama.
        $kartu = $publik->query('//ol[@data-daftar-kartu-jadwal]/li[@data-butir="ishoma"]');
        $this->assertSame(2, $kartu->length);
        $this->assertStringContainsString('bg-green-50', $kartu->item(0)->getAttribute('class'));
        $this->assertStringContainsString('text-center', $kartu->item(0)->getAttribute('class'));
        $this->assertStringContainsString($label, $kartu->item(1)->textContent);
        $this->assertStringContainsString('bg-oranye-50', $publik->query('//ol[@data-daftar-kartu-jadwal]/li[@data-butir="upp"]')->item(0)->getAttribute('class'));

        // PDF: Kode dan Waktu digabung untuk UPP, ISHOMA selebar 6 kolom (Kode, Waktu, Nomor, Putra/Putri, KU, Babak).
        $html = (new UnduhanJadwal(self::HARI1, (new JadwalPertandingan())->perHari()[self::HARI1]))->html();
        $pdf  = new DOMDocument();
        @$pdf->loadHTML('<?xml encoding="utf-8">' . $html);
        $pdf = new DOMXPath($pdf);
        $this->assertSame(['2', '4'], array_map(static fn (DOMElement $td): string => $td->getAttribute('colspan'), iterator_to_array($pdf->query('//tr[@class="upp"]/td'))));
        $this->assertSame(['6', '6'], array_map(static fn (DOMElement $td): string => $td->getAttribute('colspan'), iterator_to_array($pdf->query('//tr[@class="ishoma"]/td'))));
        $this->assertStringContainsString($label, $pdf->query('//tr[@class="ishoma"]')->item(1)->textContent);
        // Gaya mono resmi (F15-26, K298): tanpa warna latar.
        $this->assertStringNotContainsString('background', $html);
        $this->assertStringNotContainsString('salat', $html);

        // Admin: tanpa ikon, berlatar abu-abu muda (F15-38, K305 butir 4).
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertSame(2, $admin->query('//li[@data-jenis="ishoma"][contains(@class, "bg-gray-50")]')->length);
        $this->assertSame(1, $admin->query('//li[@data-jenis="upp"][contains(@class, "bg-gray-50")]')->length);
        $this->assertSame(0, $admin->query('//li[@data-jenis="ishoma" or @data-jenis="upp"]//p[contains(@class, "font-bold")]//*[local-name()="svg"]')->length);
        $this->assertStringContainsString($label, $admin->query('//li[@data-jenis="ishoma"]')->item(0)->textContent);
    }

    public function testJamButirDisimpanLewatTabelJadwal(): void
    {
        $this->babakContoh();
        $hasil = (new ButirJadwal())->simpan(null, ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '11.30', 'teks' => 'Juara umum']);

        $simpan = $this->simpanTab(self::HARI1, ['butir' => [$hasil['id'] => ['tanggal' => self::HARI2, 'jam' => '15.45']]]);
        $this->assertBerhasilDialihkan($simpan, 'admin/jadwal-pertandingan?hari=' . self::HARI1, 'Jadwal pertandingan tersimpan.');
        $butir = (new ButirJadwal())->satu($hasil['id']);
        $this->assertSame([self::HARI2, '15:45'], [$butir['tanggal'], $butir['jam']]);

        $salah = $this->simpanTab(self::HARI2, ['butir' => [$hasil['id'] => ['tanggal' => self::HARI2, 'jam' => '']]]);
        $salah->assertRedirectTo(JadwalPertandingan::tautanTab(self::HARI2, 'jadwal-butir-' . $hasil['id']));
        $this->assertArrayHasKey('jam', $_SESSION['galat_butir'][$hasil['id']], 'Jam UPP wajib.');
    }

    // ---------- Tanda dan nomor acara ----------

    public function testJamTidakUrutDitandaiDiBarisDanLangkahBerikutnya(): void
    {
        $babak  = $this->babakContoh();
        $jadwal = new JadwalPertandingan();
        $jadwal->simpan($babak['putra'], ['tanggal' => self::HARI1, 'jam_mulai' => '09:00', 'nomor_acara' => '101']);
        $jadwal->simpan($babak['frog'], ['tanggal' => self::HARI1, 'jam_mulai' => '08:00', 'nomor_acara' => '102']);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $tanda = $xpath->query('//li[@data-baris-jadwal="' . $babak['frog'] . '"]//*[@data-tanda-baris]');
        $this->assertSame(1, $tanda->length);
        $this->assertStringContainsString('Jam tidak urut: lebih awal dari Kode 101 pukul 09.00.', $tanda->item(0)->textContent);
        $this->assertStringContainsString('Jam tidak urut di Rabu, 9 Desember 2026: Kode 102 pukul 08.00', $xpath->query('//*[@data-langkah-berikutnya]')->item(0)->textContent);

        // Jam diurutkan: tanda hilang.
        $jadwal->simpan($babak['frog'], ['tanggal' => self::HARI1, 'jam_mulai' => '10:00', 'nomor_acara' => '102']);
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertSame(0, $xpath->query('//*[@data-tanda-baris][contains(., "Jam tidak urut")]')->length);
    }

    public function testPaPiBolehBernomorSamaHanyaBilaJamSama(): void
    {
        $babak = $this->babakContoh();

        $sama = $this->simpanTab(JadwalPertandingan::HARI_BELUM, ['babak' => [
            $babak['putra'] => ['tanggal' => self::HARI1, 'jam_mulai' => '08.00', 'lokasi' => '', 'nomor_acara' => '120'],
            $babak['putri'] => ['tanggal' => self::HARI1, 'jam_mulai' => '08.00', 'lokasi' => '', 'nomor_acara' => '120'],
        ]]);
        $this->assertBerhasilDialihkan($sama, 'admin/jadwal-pertandingan?hari=belum', 'Jadwal pertandingan tersimpan.');
        $this->assertSame([120, 120], [$this->acaraDb($babak['putra']), $this->acaraDb($babak['putri'])]);

        $beda = $this->simpanTab(self::HARI1, ['babak' => [
            $babak['putri'] => ['tanggal' => self::HARI1, 'jam_mulai' => '08.15', 'lokasi' => '', 'nomor_acara' => '120'],
        ]]);
        $beda->assertSessionHas('pesan_galat');
        $this->assertStringContainsString('Babak putra dan putri boleh berkode sama hanya bila hari dan jamnya sama.', $_SESSION['galat_jadwal'][$babak['putri']]['nomor_acara']);

        // Nomor sama untuk dua nomor lomba yang berbeda tetap ditolak.
        $this->simpanTab(JadwalPertandingan::HARI_BELUM, ['babak' => [
            $babak['frog'] => ['tanggal' => self::HARI1, 'jam_mulai' => '08.00', 'lokasi' => '', 'nomor_acara' => '120'],
        ]]);
        $this->assertStringEndsWith('Pilih kode lain.', $_SESSION['galat_jadwal'][$babak['frog']]['nomor_acara']);
        $this->assertNull($this->acaraDb($babak['frog']));
    }

    public function testKomponenTrilombaDanNomorAcaranya(): void
    {
        $babak    = $this->babakContoh();
        $trilomba = $this->babakTrilomba();
        $jadwal   = new JadwalPertandingan();
        $jadwal->simpan($babak['putra'], ['tanggal' => self::HARI1, 'jam_mulai' => '07:00']);
        $jadwal->simpan($trilomba, ['tanggal' => self::HARI1, 'jam_mulai' => '08:00']);

        $formulir = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan/butir/tambah?jenis=komponen'));
        $this->assertSame(1, $formulir->query('//select[@name="babak_id"]/option[@value="' . $trilomba . '"]')->length, 'Hanya babak multi-lomba yang bisa dipilih.');
        $this->assertSame(0, $formulir->query('//select[@name="babak_id"]/option[@value="' . $babak['putra'] . '"]')->length);

        $komponen = ['jenis' => 'komponen', 'tanggal' => self::HARI1, 'babak_id' => (string) $trilomba];
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', $komponen + ['jam' => '08.00', 'komponen' => '60 m', 'nomor_acara' => '105']);
        $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', $komponen + ['jam' => '09.00', 'komponen' => 'Lompat Jauh', 'nomor_acara' => '106']);
        $this->assertSame(['60 m', 'Lompat Jauh'], array_column((new ButirJadwal())->semua(), 'komponen'));

        // Babak bukan multi-lomba dan nomor acara milik babak lain ditolak.
        $bukanMulti = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', ['babak_id' => (string) $babak['putra']] + $komponen + ['jam' => '10.00', 'komponen' => 'Tolak Peluru', 'nomor_acara' => '107']);
        $this->assertStringContainsString('Pilih babak Trilomba pemilik komponen ini.', $bukanMulti->getBody());
        $jadwal->simpan($babak['putra'], ['tanggal' => self::HARI1, 'jam_mulai' => '07:00', 'nomor_acara' => '107']);
        $dipakai = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', $komponen + ['jam' => '10.00', 'komponen' => 'Tolak Peluru', 'nomor_acara' => '107']);
        $this->assertStringContainsString('Kode 107 sudah dipakai Lari 60 m putra KU 10 Final.', $dipakai->getBody());
        $this->assertCount(2, (new ButirJadwal())->semua());

        // Publik: babak Trilomba diganti dua baris komponennya.
        setting('HalamanDepan.tampil_jadwal', true);
        $publik = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI1)));
        $this->assertSame(2, $publik->query('//table//tr[@data-babak="' . $trilomba . '"][@data-komponen]')->length);
        $this->assertSame(0, $publik->query('//table//tr[@data-babak="' . $trilomba . '"][not(@data-komponen)]')->length);
        $this->assertStringContainsString('Trilomba (Lompat Jauh)', $publik->query('//table')->item(0)->textContent);

        // Beri nomor acara: babak biasa, lalu tiap komponen; babak Trilomba ikut nomor komponen pertama.
        $beri = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/nomor-acara', ['awal' => '201']);
        $this->assertBerhasilDialihkan($beri, 'admin/jadwal-pertandingan#nomor-acara', 'Kode 201 sampai 203 diberikan berurutan menurut jadwal (3 kode).');
        $this->assertSame([201, 202], [$this->acaraDb($babak['putra']), $this->acaraDb($trilomba)]);
        $this->assertSame([202, 203], array_column((new ButirJadwal())->semua(), 'nomor_acara'));
    }

    // ---------- Hari lomba ----------

    public function testHariDipilihDariHariLombaDanHariBaruDiLuarnyaDitolak(): void
    {
        $babak = $this->babakContoh();
        // Babak lama di luar hari lomba (misalnya sebelum tanggal acara diubah).
        (new JadwalPertandingan())->simpan($babak['frog'], ['tanggal' => '2026-11-30', 'jam_mulai' => '08:00']);

        $xpath  = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=belum'));
        $pilih  = $xpath->query('//select[@name="babak[' . $babak['putra'] . '][tanggal]"]/option/@value');
        $this->assertSame(['', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12'], array_map(static fn (DOMNode $n): string => $n->nodeValue, iterator_to_array($pilih)));
        // Tanpa ?hari: hari pertama (di luar hari lomba di sini) terbuka.
        $xpath  = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertStringContainsString('Di luar hari lomba.', $xpath->query('//li[@data-baris-jadwal="' . $babak['frog'] . '"]')->item(0)->textContent);
        $this->assertSame(1, $xpath->query('//select[@name="babak[' . $babak['frog'] . '][tanggal]"]/option[@value="2026-11-30"][@selected]')->length, 'Hari lama tetap terpilih.');

        $diLuar = $this->simpanTab(JadwalPertandingan::HARI_BELUM, ['babak' => [$babak['putra'] => ['tanggal' => '2026-12-20', 'jam_mulai' => '08.00', 'lokasi' => '']]]);
        $diLuar->assertSessionHas('pesan_galat');
        $this->assertArrayHasKey('tanggal', $_SESSION['galat_jadwal'][$babak['putra']]);

        // Hari lama yang tidak diubah tidak menghalangi perubahan jam.
        $jam = $this->simpanTab('2026-11-30', ['babak' => [$babak['frog'] => ['tanggal' => '2026-11-30', 'jam_mulai' => '09.00', 'lokasi' => '']]]);
        $this->assertBerhasilDialihkan($jam, 'admin/jadwal-pertandingan?hari=2026-11-30', 'Jadwal pertandingan tersimpan.');
    }

    // ---------- Lembar juri dan Isian wasit ----------

    public function testSaringanSesiLembarJuriDanIsianWasitMemakaiSesiLintasHari(): void
    {
        $babak  = $this->babakContoh();
        $jadwal = new JadwalPertandingan();
        $jadwal->simpan($babak['putra'], ['tanggal' => self::HARI1, 'jam_mulai' => '08:00']);
        $jadwal->simpan($babak['putri'], ['tanggal' => self::HARI2, 'jam_mulai' => '14:30']);
        $jadwal->simpan($babak['frog'], ['tanggal' => self::HARI2, 'jam_mulai' => '']);
        (new SesiLomba())->simpan(null, ['tanggal' => self::HARI1, 'keterangan' => 'Pagi', 'jam_mulai' => '07.00']);
        (new SesiLomba())->simpan(null, ['tanggal' => self::HARI2, 'keterangan' => 'Pagi', 'jam_mulai' => '07.00']);
        (new SesiLomba())->simpan(null, ['tanggal' => self::HARI2, 'keterangan' => 'Sore', 'jam_mulai' => '14.00']);

        $daftar = (new LembarJuri())->daftar(new DateTimeImmutable('2026-12-01'));
        $kunci  = [];

        foreach ($daftar['hari'] as $baris) {
            foreach ($baris as $b) {
                $kunci[$b['id']] = $b['sesi'];
            }
        }

        $this->assertSame(['sesi-1', 'sesi-3', 'tanpa-jam'], [$kunci[$babak['putra']], $kunci[$babak['putri']], $kunci[$babak['frog']]]);
        $this->assertSame('tanpa-sesi', SesiLomba::kunciBaris('2026-12-11', '08:00', (new SesiLomba())->perHari()), 'Hari tanpa sesi.');

        foreach (['admin/juri', 'admin/wasit'] as $alamat) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat . '?sesi=sesi-3'));
            $this->assertSame(['', 'sesi-1', 'sesi-2', 'sesi-3', 'tanpa-jam'], array_map(static fn (DOMNode $n): string => $n->nodeValue, iterator_to_array($xpath->query('//select[@name="sesi"]/option/@value'))), $alamat);
            $this->assertStringContainsString('Sesi 3 Sore · Kamis, 10 Desember 2026, mulai 14.00', $xpath->query('//select[@name="sesi"]/option[@selected]')->item(0)->textContent);
            $this->assertSame([(string) $babak['putri']], array_map(static fn (DOMNode $n): string => $n->nodeValue, iterator_to_array($xpath->query('//a/@data-babak-juri'))), $alamat . ': hanya babak Sesi 3.');
        }
    }

    // ---------- Denah ----------

    public function testDenahBawaanTampilDanBisaDiganti(): void
    {
        setting('HalamanDepan.tampil_jadwal', true);
        $img = $this->xpathDari($this->get('jadwal'))->query('//section[@data-denah]//img');
        $this->assertSame(1, $img->length);
        $this->assertStringContainsString('aset/gambar/jadwal/denah-venue-seri-2.webp', $img->item(0)->getAttribute('src'));

        $pengaturan = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/halaman-depan?tab=halaman'));
        $this->assertSame(1, $pengaturan->query('//form[@action="' . site_url('admin/pengaturan/halaman-depan/jadwal/denah') . '"][@enctype="multipart/form-data"]//input[@type="file"][@name="denah"]')->length);

        $this->siapkanBerkas('denah', 'denah.png', self::isiPng());
        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/halaman-depan/jadwal/denah');
        service('superglobals')->setFilesArray([]);
        $this->assertBerhasilDialihkan($hasil, 'admin/pengaturan/halaman-depan?tab=halaman#halaman-jadwal', 'Denah baru tersimpan dan tampil di halaman Jadwal.');

        $jalur = (string) setting('Denah.gambar');
        $this->assertMatchesRegularExpression('#^unggahan/halaman-depan/[a-f0-9]{32}\.webp$#', $jalur);
        $this->assertFileExists($this->jalurUnggahan($jalur));
        $this->assertStringContainsString($jalur, $this->xpathDari($this->get('jadwal'))->query('//section[@data-denah]//img')->item(0)->getAttribute('src'));

        $this->siapkanBerkas('denah', 'denah.pdf', self::isiPdf());
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/pengaturan/halaman-depan/jadwal/denah'), 'admin/pengaturan/halaman-depan?tab=halaman#halaman-jadwal');
        service('superglobals')->setFilesArray([]);
        $this->assertSame($jalur, setting('Denah.gambar'), 'Berkas bukan gambar tidak mengganti denah.');

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/pengaturan/halaman-depan/jadwal/denah', ['hapus_denah' => '1']), 'admin/pengaturan/halaman-depan?tab=halaman#halaman-jadwal', 'Denah bawaan dipakai lagi di halaman Jadwal.');
        $this->assertSame('', setting('Denah.gambar'));
        $this->assertSame([], $this->isiFolderUnggahan(), 'Berkas denah unggahan dihapus.');
    }

    // ---------- Bantuan ----------

    public function testNomorDiDuaUppDitolakDanDitandai(): void
    {
        // K293: satu nomor lomba hanya di satu UPP.
        $putra = $this->idInduk['lari60putra'];
        (new JadwalPertandingan())->simpan($this->babakContoh()['putra'], ['tanggal' => self::HARI1, 'jam_mulai' => '08:00']);
        $pagi  = (new ButirJadwal())->simpan(null, ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '11.30', 'teks' => '', 'nomor' => [$putra]]);
        $this->assertSame([], $pagi['galat']);
        $sore = ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '16.00', 'teks' => ''];

        // Formulir UPP baru memberi keterangan pada nomor yang sudah masuk UPP lain.
        $formulir = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan/butir/tambah?jenis=upp');
        $formulir->assertOK();
        $label = $this->xpathDari($formulir)->query('//*[@data-upp-lain="' . $pagi['id'] . '"]');
        $this->assertSame(1, $label->length);
        $this->assertStringContainsString('Sudah di UPP Rabu, 9 Desember 2026 pukul 11.30', trim((string) $label->item(0)?->textContent));

        // Menyimpan nomor yang sama di UPP lain ditolak.
        $tolak = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', $sore + ['nomor' => [(string) $putra, (string) $this->idInduk['lari60putri']]]);
        $tolak->assertOK();
        $this->assertStringContainsString('Lari 60 m putra KU 10 sudah masuk UPP Rabu, 9 Desember 2026 pukul 11.30. Satu nomor hanya di satu UPP: hapus dari salah satunya.', html_entity_decode((string) $tolak->getBody()));
        $this->assertSame(1, $this->db->table('butir_jadwal')->where('jenis', 'upp')->countAllResults());

        // UPP itu sendiri boleh disimpan ulang dengan nomor yang sama.
        $this->assertSame([], (new ButirJadwal())->simpan($pagi['id'], ['jam' => '11.45', 'nomor' => [$putra]] + $sore)['galat']);

        // Data lama yang ganda ditandai di Langkah berikutnya, di kedua baris UPP, dan di Rekap UPP.
        $this->db->table('butir_jadwal')->insert(['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '16:00:00', 'nomor' => json_encode([$putra]), 'teks' => '']);
        $ganda = (int) $this->db->insertID();
        $admin = html_entity_decode((string) $this->bukaSebagaiAdmin('admin/jadwal-pertandingan')->getBody());
        $this->assertStringContainsString('UPP Rabu, 9 Desember 2026 pukul 16.00: Lari 60 m putra KU 10 sudah masuk UPP Rabu, 9 Desember 2026 pukul 11.45.', $admin);
        $this->assertStringContainsString('Lari 60 m putra KU 10 juga di UPP Rabu, 9 Desember 2026 pukul 16.00.', $admin);
        $this->assertStringContainsString('Lari 60 m putra KU 10 juga di UPP Rabu, 9 Desember 2026 pukul 11.45.', $admin);

        $rekap = $this->bukaSebagaiAdmin('admin/rekap-upp?upp=' . $ganda);
        $tanda = $this->xpathDari($rekap)->query('//*[@data-upp-lain]');
        $this->assertSame(1, $tanda->length);
        $this->assertStringContainsString('Juga ada di UPP Rabu, 9 Desember 2026 pukul 11.45.', preg_replace('/\s+/', ' ', (string) $tanda->item(0)?->textContent));
    }

    /**
     * Final Lari 60 m putra dan putri KU 10 dan Final Frog Jump KU 10, tanpa jadwal.
     *
     * @return array{putra: int, putri: int, frog: int}
     */
    public function testUppSebelumLombaDitolakDanDitandai(): void
    {
        // K289: UPP hanya untuk nomor yang lombanya sudah selesai.
        $babak    = $this->babakContoh();
        $trilomba = $this->babakTrilomba();
        $jadwal   = new JadwalPertandingan();
        $jadwal->simpan($babak['putra'], ['tanggal' => self::HARI2, 'jam_mulai' => '08:00']);
        $jadwal->simpan($babak['putri'], ['tanggal' => self::HARI1, 'jam_mulai' => '08:00']);
        $jadwal->simpan($trilomba, ['tanggal' => self::HARI1, 'jam_mulai' => '09:00']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'komponen', 'tanggal' => self::HARI1, 'jam' => '14.00', 'babak_id' => (string) $trilomba, 'komponen' => 'Tolak Peluru', 'nomor_acara' => '150']);
        $idTrilomba = (int) $this->db->table('babak')->select('nomor_lomba_id')->where('id', $trilomba)->get()->getRow()->nomor_lomba_id;
        $upp        = ['jenis' => 'upp', 'tanggal' => self::HARI1, 'jam' => '11.30', 'teks' => ''];

        // Lomba di hari berikutnya.
        $besok = $this->kirimSebagaiAdmin('admin/jadwal-pertandingan/butir', $upp + ['nomor' => [(string) $this->idInduk['lari60putra']]]);
        $besok->assertOK();
        $this->assertStringContainsString('UPP Rabu, 9 Desember 2026 pukul 11.30 memuat Lari 60 m putra KU 10, padahal lombanya baru Kamis, 10 Desember 2026 pukul 08.00. Pindahkan nomor itu ke UPP sesudah lombanya, atau ubah jam UPP.', html_entity_decode((string) $besok->getBody()));

        // Lomba di jam yang sama, dan komponen Trilomba terakhir sesudah UPP.
        $samaJam = (new ButirJadwal())->simpan(null, ['jam' => '08.00', 'nomor' => [$this->idInduk['lari60putri']]] + $upp);
        $this->assertStringContainsString('lombanya baru Rabu, 9 Desember 2026 pukul 08.00.', $samaJam['galat']['nomor']);
        $komponen = (new ButirJadwal())->simpan(null, ['nomor' => [$idTrilomba]] + $upp);
        $this->assertStringContainsString('Trilomba putra KU 12, padahal lombanya baru Rabu, 9 Desember 2026 pukul 14.00.', $komponen['galat']['nomor']);
        $this->assertSame(0, $this->db->table('butir_jadwal')->where('jenis', 'upp')->countAllResults(), 'Tidak ada UPP yang tersimpan.');

        // Sesudah lomba boleh.
        $sah = (new ButirJadwal())->simpan(null, ['tanggal' => self::HARI2, 'nomor' => [$this->idInduk['lari60putra'], $this->idInduk['lari60putri'], $idTrilomba]] + $upp);
        $this->assertSame([], $sah['galat']);

        // Babak dipindah sesudah UPP: panel menandainya di Langkah berikutnya.
        $jadwal->simpan($babak['putra'], ['tanggal' => self::HARI2, 'jam_mulai' => '13:00']);
        $admin = html_entity_decode((string) $this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=' . self::HARI2)->getBody());
        $this->assertStringContainsString('UPP Kamis, 10 Desember 2026 pukul 11.30 memuat Lari 60 m putra KU 10, padahal lombanya baru Kamis, 10 Desember 2026 pukul 13.00.', $admin);
        $this->assertStringContainsString('UPP sebelum lomba Lari 60 m putra KU 10.', $admin);
    }

    private function babakContoh(): array
    {
        $hasil = new HasilLomba();

        return [
            'putra' => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'],
            'putri' => $hasil->tambahBabak($this->idInduk['lari60putri'], 'Final', true, 'kosong')['id'],
            'frog'  => $hasil->tambahBabak($this->idInduk['frog'], 'Final', true, 'kosong')['id'],
        ];
    }

    /**
     * Nomor multi-lomba karangan "Trilomba" putra KU 12 dengan satu babak Final.
     */
    private function babakTrilomba(): int
    {
        $this->db->table('nomor_lomba')->insert([
            'kelompok_umur_id' => $this->idInduk['ku12'],
            'nama'             => 'Trilomba',
            'jenis'            => 'individu',
            'kategori'         => 'putra',
            'jenis_hasil'      => 'multi',
            'aktif'            => 1,
        ]);

        return (new HasilLomba())->tambahBabak((int) $this->db->insertID(), 'Final', true, 'kosong')['id'];
    }

    private function acaraDb(int $babak): ?int
    {
        $nomor = $this->db->table('babak')->select('nomor_acara')->where('id', $babak)->get()->getRow()->nomor_acara;

        return $nomor === null ? null : (int) $nomor;
    }

    /**
     * Kirim tabel jadwal satu tab hari (F15-36) dengan versi hari itu sekarang.
     *
     * @param array<string, mixed> $isian
     * @param array<string, mixed> $sesi
     */
    private function simpanTab(string $hari, array $isian, array $sesi = []): TestResponse
    {
        return $this->kirimSebagaiAdmin('admin/jadwal-pertandingan', $isian + ['hari' => $hari, 'versi' => (new JadwalPertandingan())->versiHari($hari)], $sesi);
    }
}
