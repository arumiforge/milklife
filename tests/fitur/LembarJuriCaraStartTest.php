<?php

use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Istilah;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Lembar juri dan isian wasit menurut cara start (F15-10, K272 butir 5):
 * Start bersama satu lembar per kelompok tanpa lintasan dengan urutan tiba
 * dan waktu, Lapangan satu daftar dengan kolom percobaan, Heat dan lintasan
 * per heat; lembar resmi hemat kertas (K286): kepala satu baris, kolom Ket.,
 * tanda tangan juri, tanpa catatan tambahan; isian wasit tanpa kotak
 * lintasan untuk start bersama dan lapangan, sebutan pembungkus Heat n,
 * Kelompok n, atau tanpa judul, dan catatan peringkat gabungan untuk Final
 * beberapa heat. Istilah paket Internasional (F15-22): lembar juri, isian
 * wasit, dan Lembar juri panel memakai Lane, COMP, Team, dan seterusnya;
 * paket Indonesia seperti sebelumnya. Nama dan BIB karangan.
 *
 * @internal
 */
final class LembarJuriCaraStartTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');
        service('cache')->clean();
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        Istilah::pakaiPaket('indonesia');
        Istilah::lupakan();
        parent::tearDown();
    }

    public function testStartBersamaLembarJuriSatuDaftarTanpaLintasan(): void
    {
        $babak = $this->babak('lari60putra', 'bersama', 40);
        $x     = $this->xpathHtml(LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]));

        // Satu daftar 40 atlet: tanpa lintasan dan tanpa judul heat, berkolom urutan tiba dan waktu.
        $this->assertSame(1, $x->query('//table[@data-cara-start="bersama"]')->length);
        $this->assertSame(['No', Istilah::laporan('bib'), 'Nama', Istilah::laporan('sekolah'), 'Tiba', Istilah::laporan('waktu'), 'Ket.'], $this->judulKolom($x));
        $this->assertSame(40, $x->query('//table[@data-cara-start]/tbody/tr')->length);
        $this->assertSame(0, $x->query('//td[@class="seri"]')->length, 'Satu daftar tanpa judul pembungkus.');
        $teks = (string) $x->query('//body')->item(0)?->textContent;
        $this->assertStringNotContainsString('Lintasan', $teks);
        $this->assertStringNotContainsString('Heat', $teks);
        // Tabel panjang boleh berlanjut ke halaman berikut, kepala tabel diulang.
        $this->assertSame(0, $x->query('//table[contains(@class, "utuh")]')->length);
        $this->assertSame(1, $x->query('//table[@data-cara-start]/thead[.//th[.="BIB"]]')->length);

        // BIB urut seperti urutan start.
        $this->assertSame(array_map(static fn (int $i): string => sprintf('5%03d', $i), range(1, 40)), array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//table[@data-cara-start]/tbody/tr/td[2]'))));

        // PDF dari panel: 30 baris muat satu halaman A4, 40 baris berlanjut ke halaman kedua.
        $pdf = $this->bukaSebagaiAdmin('admin/juri/babak/' . $babak . '/pdf');
        $pdf->assertOK();
        $this->assertStringStartsWith('application/pdf', $pdf->response()->getHeaderLine('Content-Type'));
        $this->assertGreaterThanOrEqual(2, preg_match_all('#/Type\s*/Page[^s]#', (string) $pdf->response()->getBody()));

        // Huruf resmi Courier New dari font/ tertanam, Courier Prime tidak lagi (K290).
        $this->assertMatchesRegularExpression('#/BaseFont\s*/[A-Z]{6}\+CourierNewPSMT\b#', (string) $pdf->response()->getBody());
        $this->assertMatchesRegularExpression('#/BaseFont\s*/[A-Z]{6}\+CourierNewPS-BoldMT\b#', (string) $pdf->response()->getBody(), 'Kepala tebal memakai Courier New Bold.');
        $this->assertStringNotContainsString('CourierPrime', (string) $pdf->response()->getBody());
    }

    public function testStartBersamaBeberapaKelompokSatuLembarPerKelompok(): void
    {
        $babak = $this->babak('lari60putra', 'bersama', 12, 2);
        $html  = LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]);
        $x     = $this->xpathHtml($html);

        $this->assertSame(['Kelompok 1', 'Kelompok 2'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//td[@class="seri"]'))));
        // Satu lembar per kelompok, masing-masing dengan tanda tangan juri.
        $this->assertSame(1, substr_count($html, '<pagebreak'));
        $this->assertSame(2, $x->query('//table[@class="ttd"]')->length);
    }

    public function testLapanganLembarJuriSatuDaftarDenganPercobaan(): void
    {
        $babak = $this->babak('frog', 'lapangan', 9, null, JenisHasil::JARAK);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['jumlah_percobaan' => 3]);
        $x = $this->xpathHtml(LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]));

        $this->assertSame(['Urut', 'BIB', 'Nama / Sekolah', '1', '2', '3', 'Terbaik', 'Ket.'], $this->judulKolom($x));
        $this->assertSame(9, $x->query('//table[@data-cara-start]/tbody/tr')->length);
        $this->assertSame(0, $x->query('//td[@class="seri"]')->length);
        $this->assertStringNotContainsString('Heat', (string) $x->query('//body')->item(0)?->textContent);
        $this->assertStringNotContainsString('Kelompok', (string) $x->query('//body')->item(0)?->textContent);
    }

    public function testLompatTinggiLembarJuriKolomKetinggian(): void
    {
        // F17-49 (K377): kelompok kolom per ketinggian dengan kotak percobaan, lalu Terbaik dan Peringkat.
        $babak = $this->babak('frog', 'lapangan', 3, null, JenisHasil::JARAK);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['nama' => 'Lompat Tinggi', 'jumlah_ketinggian' => 6, 'percobaan_ketinggian' => 3]);
        $this->db->table('babak')->where('id', $babak)->update(['ketinggian' => json_encode([100, 105])]);
        $pertama = $this->db->table('hasil')->where('babak_id', $babak)->orderBy('lintasan')->get()->getFirstRow();
        $this->db->table('hasil')->where('id', $pertama->id)->update(['ketinggian' => json_encode(['100' => 'XO']), 'prestasi' => 100, 'peringkat' => 1, 'tanding_ulang' => 1]);

        $x     = $this->xpathHtml(LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]));
        $teks  = static fn (DOMNodeList $n): array => array_map(static fn (DOMNode $d): string => trim($d->textContent), iterator_to_array($n));
        $tabel = $x->query('//table[@data-lompat-tinggi]');

        // Kotak 6 mm: 4 ketinggian × 3 percobaan muat sebaris A4 tegak; sisanya tabel kedua.
        $this->assertSame(2, $tabel->length);
        $this->assertSame(['Ketinggian 1–4', 'Ketinggian 5–6'], $teks($x->query('//table[@data-lompat-tinggi]//td[@class="seri"]')));
        $this->assertSame(['100', '105', '', ''], $teks($x->query('(//table[@data-lompat-tinggi])[1]//th[@data-kepala-tinggi]')));
        $this->assertSame(['', ''], $teks($x->query('(//table[@data-lompat-tinggi])[2]//th[@data-kepala-tinggi]')));
        $this->assertSame(['Urut', 'BIB', 'Nama / Sekolah', '100', '105', '', ''], $teks($x->query('(//table[@data-lompat-tinggi])[1]/thead/tr[2]/th')));
        $this->assertSame(['1', '2', '3'], array_slice($teks($x->query('(//table[@data-lompat-tinggi])[1]/thead/tr[3]/th')), 0, 3));
        $this->assertSame(['Urut', 'BIB', 'Nama / Sekolah', '', '', 'Terbaik', 'TU', Istilah::laporan('peringkat'), 'Ket.'], $teks($x->query('(//table[@data-lompat-tinggi])[2]/thead/tr[2]/th')));
        $this->assertSame(0, $x->query('//th[.="Terbaik"][ancestor::table[@data-lompat-tinggi="0"]]')->length);
        $this->assertSame(36, $x->query('(//table[@data-lompat-tinggi])[1]//td[@data-kotak-tinggi]')->length);
        $this->assertSame(18, $x->query('(//table[@data-lompat-tinggi])[2]//td[@data-kotak-tinggi]')->length);

        // Tanda yang sudah tersimpan ikut tercetak, juga Terbaik, tanding ulang (TU, K400), dan peringkatnya.
        $this->assertSame(['X', 'O', '', '', '', ''], array_slice($teks($x->query('(//table[@data-lompat-tinggi])[1]/tbody/tr[1]/td[@data-kotak-tinggi]')), 0, 6));
        $baris = $teks($x->query('(//table[@data-lompat-tinggi])[2]/tbody/tr[1]/td'));
        $this->assertSame(['1,00', '1', '1', ''], array_slice($baris, -4));
        $this->assertSame(1, $x->query('//p[@data-catatan-tanding-ulang]')->length);
        $this->assertSame(0, $x->query('//th[.="Terbaik"][not(ancestor::table[@data-lompat-tinggi])]')->length);

        // K382: lembar Lompat Tinggi dicetak mendatar; 277 mm di A4 memuat 6 (dan 8) ketinggian × 3 percobaan dalam satu tabel.
        $daftar = (new SeriLintasan())->untukUnduhan([$babak])[0];
        $this->assertTrue(LembarJuri::mendatar($daftar['babak']));
        $this->assertSame([190, 277, 310], [LembarJuri::lebarIsi('a4'), LembarJuri::lebarIsi('a4', true), LembarJuri::lebarIsi('f4', true)]);
        $datar = $this->xpathHtml(LembarJuri::html($daftar, LembarJuri::lebarIsi('a4', true)));
        $this->assertSame(1, $datar->query('//table[@data-lompat-tinggi]')->length);
        $this->assertSame(54, $datar->query('//table[@data-lompat-tinggi]//td[@data-kotak-tinggi]')->length);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['jumlah_ketinggian' => 8]);
        $daftar = (new SeriLintasan())->untukUnduhan([$babak])[0];
        $this->assertSame(1, $this->xpathHtml(LembarJuri::html($daftar, LembarJuri::lebarIsi('a4', true)))->query('//table[@data-lompat-tinggi]')->length);
        $pdf = LembarJuri::pdf($daftar);
        $this->assertMatchesRegularExpression('#/MediaBox \[0 0 841\.\d+ 595\.\d+\]#', $pdf, 'A4 mendatar');
        $this->assertFalse(LembarJuri::mendatar((new SeriLintasan())->untukUnduhan([$this->babak('lari60putra', 'lintasan', 4, 1, null, false)])[0]['babak']));

        // Format lain: 3 ketinggian × 2 percobaan muat satu tabel.
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['jumlah_ketinggian' => 3, 'percobaan_ketinggian' => 2]);
        $x = $this->xpathHtml(LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]));
        $this->assertSame(1, $x->query('//table[@data-lompat-tinggi]')->length);
        $this->assertSame(0, $x->query('//td[@class="seri"]')->length);
        $this->assertSame(6, $x->query('//table[@data-lompat-tinggi]/tbody/tr[1]/td[@data-kotak-tinggi]')->length);
        $this->assertSame(1, $x->query('//table[@class="ttd"]')->length);
        $this->assertStringStartsWith('%PDF', LembarJuri::pdf((new SeriLintasan())->untukUnduhan([$babak])[0]));
    }

    public function testHeatDanLintasanLembarJuriTidakBerubah(): void
    {
        // Penyisihan 60 m dua heat seperti sebelum F15-10.
        $babak = $this->babak('lari60putra', 'lintasan', 10, 2, null, false);
        $x     = $this->xpathHtml(LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]));

        $this->assertSame(['Lint.', Istilah::laporan('bib'), 'Nama', Istilah::laporan('sekolah'), Istilah::laporan('prestasi'), 'Ket.'], $this->judulKolom($x));
        $this->assertSame(['Heat 1', 'Heat 2'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//td[@class="seri"]'))));
        // Tiap heat satu tabel utuh (tidak terpotong halaman); judul kolom hanya sekali; tanpa pindah halaman paksa.
        $this->assertSame(2, $x->query('//table[contains(@class, "utuh")]')->length);
        $this->assertSame(1, $x->query('//th[.="BIB"]')->length);
        $this->assertSame(0, $x->query('//pagebreak')->length);
        $this->assertSame(1, $x->query('//table[@class="ttd"]')->length);

        // Kepala satu baris tanpa catatan, logo, atau jumlah atlet.
        $kepala = trim((string) $x->query('//htmlpageheader')->item(0)?->textContent);
        $this->assertStringStartsWith('Lari 60 m putra KU 10 · Penyisihan', $kepala);
        $teks = (string) $x->query('//body')->item(0)?->textContent;
        foreach (['LEMBAR JURI', 'atlet)', 'Q berarti', 'Belum dikunci', 'MILKLIFE'] as $hilang) {
            $this->assertStringNotContainsString($hilang, $teks, $hilang);
        }
        $this->assertSame(0, $x->query('//img')->length);
    }

    public function testIsianWasitStartBersamaTanpaLintasanDanTanpaJudul(): void
    {
        $babak = $this->babak('lari60putra', 'bersama', 6);

        $halaman = $this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);

        $this->assertSame(1, $x->query('//details[@data-blok-seri]')->length);
        $this->assertSame(1, $x->query('//details[@data-blok-seri]//*[@data-judul-blok=""]')->length, 'Satu daftar tanpa judul pembungkus.');
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[lintasan]")]')->length);
        $this->assertSame(6, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[peringkat]")]')->length);
        $this->assertSame(6, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[urutan_tiba]")]')->length);
        $this->assertSame(1, $x->query('//button[@data-tombol-simpan-seri][normalize-space(.)="Simpan isian"]')->length);
        $this->assertStringNotContainsString('heat', mb_strtolower((string) $x->query('//main')->item(0)?->textContent));
        $this->assertSame(0, $x->query('//*[@data-peringkat-gabungan]')->length);

        // Lintasan (urutan start) tidak dibaca dari kiriman.
        $baris = $this->db->table('hasil')->where('babak_id', $babak)->orderBy('lintasan')->get()->getRowArray();
        $jawab = $this->simpan($babak, 1, [$baris['id'] => ['peringkat' => '1', 'urutan_tiba' => '1', 'lintasan' => '9', 'prestasi' => '3:05,20', 'keterangan' => '', 'versi' => '0']]);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame('Isian tersimpan. 1 baris berubah.', $jawab['pesan']);
        $simpan = $this->db->table('hasil')->where('id', $baris['id'])->get()->getRowArray();
        $this->assertSame([(string) $baris['lintasan'], '1', '1'], [(string) $simpan['lintasan'], (string) $simpan['peringkat'], (string) $simpan['urutan_tiba']]);
        $this->assertStringEndsWith('· Urutan start, 1 baris berubah.', (string) $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISIAN_WASIT)->get()->getRowArray()['ringkasan']);
    }

    public function testIsianWasitStartBersamaBeberapaKelompok(): void
    {
        $babak = $this->babak('lari60putra', 'bersama', 10, 2);
        $x     = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));

        $this->assertSame(['Kelompok 1', 'Kelompok 2'], array_map(static fn (DOMNode $n): string => $n->getAttribute('data-judul-blok'), iterator_to_array($x->query('//*[@data-judul-blok]'))));
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[lintasan]")]')->length);
        $this->assertStringContainsString('Peringkat gabungan semua kelompok', (string) $x->query('//*[@data-peringkat-gabungan]')->item(0)?->textContent);

        $baris = $this->db->table('hasil')->where('babak_id', $babak)->where('seri', 2)->get()->getRowArray();
        $jawab = $this->simpan($babak, 2, [$baris['id'] => ['peringkat' => 'satu', 'prestasi' => '3:05,20', 'keterangan' => '', 'versi' => '0']]);
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringEndsWith('Tidak ada yang tersimpan di kelompok ini.', $jawab['pesan']);
    }

    public function testFinalBeberapaHeatCatatanPeringkatGabungan(): void
    {
        $babak = $this->babak('lari60putra', 'lintasan', 12, 2);
        $x     = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));

        $this->assertSame(['Heat 1', 'Heat 2'], array_map(static fn (DOMNode $n): string => $n->getAttribute('data-judul-blok'), iterator_to_array($x->query('//*[@data-judul-blok]'))));
        $this->assertSame(12, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[lintasan]")]')->length, 'Heat dan lintasan tetap berkotak lintasan.');
        $catatan = (string) $x->query('//*[@data-peringkat-gabungan]')->item(0)?->textContent;
        $this->assertStringContainsString('Peringkat gabungan semua heat', $catatan);
        $this->assertStringContainsString('dibagi 2 heat', $catatan);

        // Satu heat saja: tanpa catatan gabungan.
        (new SeriLintasan())->bagiOtomatis($babak, ['jumlah_seri' => 1]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->update(['tempat_per_seri' => 12]);
        (new SeriLintasan())->bagiOtomatis($babak, ['jumlah_seri' => 1]);
        $satu = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(0, $satu->query('//*[@data-peringkat-gabungan]')->length);
    }

    public function testLembarJuriLapanganSatuDaftarDanFoto(): void
    {
        $babak = $this->babak('frog', 'lapangan', 5, null, JenisHasil::JARAK);

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $babak));
        $this->assertSame(1, $x->query('//details[@data-blok-seri="1"]')->length);
        $this->assertSame(1, $x->query('//*[@data-judul-blok=""]')->length);
        $this->assertStringNotContainsString('heat', mb_strtolower((string) $x->query('//*[@data-petunjuk-juri]')->item(0)?->textContent));
        $this->assertSame(1, $x->query('//form[@data-unggah-foto]//input[@name="seri"][@value="1"]')->length, 'Foto lapangan satu daftar (seri 1).');

        $this->assertStringEndsWith('· Final · Urutan tampil', (new FotoLembarJuri())->namaHeat($babak, 1));
        $this->assertSame('Urutan tampil', LembarJuri::namaSeri((new HasilLomba())->babak($babak), 1));

        // Start bersama beberapa kelompok: blok per kelompok.
        $kelompok = $this->babak('lari60putra', 'bersama', 8, 2);
        $y        = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $kelompok));
        $this->assertSame(['Kelompok 1', 'Kelompok 2'], array_map(static fn (DOMNode $n): string => $n->getAttribute('data-judul-blok'), iterator_to_array($y->query('//*[@data-judul-blok]'))));
        $this->assertStringEndsWith('· Kelompok 2', (new FotoLembarJuri())->namaHeat($kelompok, 2));
    }

    public function testKotakLapanganMenurutCaraStart(): void
    {
        $this->assertSame(['lintasan', 'peringkat', 'urutan_tiba'], IsianWasit::kotakLapangan(JenisHasil::WAKTU, 'lintasan'));
        $this->assertSame(['lintasan', 'peringkat', 'urutan_tiba'], IsianWasit::kotakLapangan(JenisHasil::WAKTU, null), 'Belum diatur: seperti dulu.');
        $this->assertSame(['peringkat', 'urutan_tiba'], IsianWasit::kotakLapangan(JenisHasil::WAKTU, 'bersama'));
        $this->assertSame(['peringkat', 'urutan_tiba'], IsianWasit::kotakLapangan(JenisHasil::WAKTU, 'lapangan'));
        $this->assertSame(['peringkat'], IsianWasit::kotakLapangan(JenisHasil::JARAK, 'lapangan'));
        $this->assertSame(['peringkat'], IsianWasit::kotakLapangan(JenisHasil::MULTI, 'lintasan'));
    }

    public function testPaketInternasionalLembarJuriIsianWasitDanPanelJuri(): void
    {
        $babak  = $this->babak('lari60putra', 'lintasan', 10, 2, null, false);
        $daftar = static fn (): array => (new SeriLintasan())->untukUnduhan([$babak])[0];

        // Paket Indonesia: seperti sebelum F15-22.
        Istilah::pakaiPaket('indonesia');
        $x = $this->xpathHtml(LembarJuri::html($daftar()));
        $this->assertSame(['Lint.', 'BIB', 'Nama', 'Sekolah', 'Prestasi', 'Ket.'], $this->judulKolom($x));
        $this->assertStringStartsWith('Lari 60 m putra KU 10 · Penyisihan', trim((string) $x->query('//htmlpageheader')->item(0)?->textContent));

        // Paket Internasional: Lane, COMP, Team, Mark, Boys, AG, Preliminaries.
        Istilah::pakaiPaket('internasional');
        $x = $this->xpathHtml(LembarJuri::html($daftar()));
        $this->assertSame(['Lane', 'COMP', 'Nama', 'Team', 'Mark', 'Ket.'], $this->judulKolom($x));
        $this->assertSame(['Heat 1', 'Heat 2'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//td[@class="seri"]'))));
        $this->assertStringStartsWith('Lari 60 m Boys AG 10 · Preliminaries', trim((string) $x->query('//htmlpageheader')->item(0)?->textContent));

        // Start bersama: kolom Time.
        $bersama = $this->babak('frog', 'bersama', 4, null, JenisHasil::WAKTU);
        $this->assertSame(['No', 'COMP', 'Nama', 'Team', 'Tiba', 'Time', 'Ket.'], $this->judulKolom($this->xpathHtml(LembarJuri::html((new SeriLintasan())->untukUnduhan([$bersama])[0]))));

        // Isian wasit: judul, kotak Lane dan Rank, tulisan COMP.
        $wasit = $this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT);
        $wasit->assertOK();
        $w = $this->xpathDari($wasit);
        $this->assertStringContainsString('Lari 60 m Boys AG 10 · Preliminaries', (string) $w->query('//h2[@id="judul-babak-wasit"]')->item(0)?->textContent);
        $this->assertGreaterThan(0, $w->query('//li[@data-kartu-wasit]//label[normalize-space(.)="Lane"]')->length);
        $this->assertGreaterThan(0, $w->query('//li[@data-kartu-wasit]//label[normalize-space(.)="Rank"]')->length);
        $this->assertGreaterThan(0, $w->query('//li[@data-kartu-wasit]//span[normalize-space(.)="COMP"]')->length);

        // Lembar juri panel: kepala dan Lint. menjadi Lane.
        $juri = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $babak));
        $this->assertStringContainsString('Lari 60 m Boys AG 10 · Preliminaries', (string) $juri->query('//h2[@id="judul-babak-juri"]')->item(0)?->textContent);
        $this->assertGreaterThan(0, $juri->query('//span[normalize-space(.)="Lane"]')->length);
        $this->assertSame(0, $juri->query('//span[normalize-space(.)="Lint."]')->length);
    }

    /**
     * Babak Final berpeserta `$jumlah` atlet Lunas (BIB 5001, 5002, …) yang
     * sudah dibagi menurut cara start `$cara`.
     */
    private function babak(string $nomor, string $cara, int $jumlah, ?int $seri = null, ?string $jenisHasil = null, bool $final = true): int
    {
        $ubah = ['cara_start' => $cara] + ($jenisHasil === null ? [] : ['jenis_hasil' => $jenisHasil]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk[$nomor])->update($ubah);

        $awal  = $nomor === 'frog' ? 7000 : 5000;
        $atlet = array_map(fn (int $i): array => $this->atletPanel(['nomor' => [$nomor], 'nomor_dada' => (string) ($awal + $i)]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk[$nomor], $final ? 'Final' : 'Penyisihan', $final, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, $seri === null ? [] : ['jumlah_seri' => $seri]);

        return $id;
    }

    /**
     * Simpan satu bagian sebagai wasit seperti `admin-wasit.js`.
     *
     * @param array<int|string, array<string, mixed>> $isian
     *
     * @return array<string, mixed>
     */
    private function simpan(int $babak, int $seri, array $isian): array
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $jawaban = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => (string) $seri, 'hasil' => $isian], UjiHalaman::SESI_WASIT);
        $this->withHeaders([]);
        $jawaban->assertStatus(200);

        return (array) json_decode((string) $jawaban->getJSON(), true);
    }

    private function xpathHtml(string $html): DOMXPath
    {
        $dok = new DOMDocument();
        @$dok->loadHTML('<?xml encoding="utf-8"?>' . $html);

        return new DOMXPath($dok);
    }

    /**
     * @return list<string>
     */
    private function judulKolom(DOMXPath $x): array
    {
        return array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('(//table[@data-cara-start])[1]/thead/tr/th')));
    }
}
