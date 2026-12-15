<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Isian wasit (F13-02, K223): akun wasit mengisi hasil satu heat sekaligus
 * di `admin/wasit/babak/<id>` (kartu ringkas per atlet, foto lembar hasil
 * heat itu: foto juri dilihat, unggah sendiri, F17-45), simpanan bertransaksi dengan pesan galat yang
 * menyebut barisnya, versi baris menolak bentrok, dan simpanan yang mengubah
 * baris tercatat di riwayat. Isian dirapikan (F14-01, K239): kotak sesuai
 * jenis nomor, "Kedatangan", tanpa pasal DQ, BIB di kanan, salinan isian di
 * peramban (K237 butir 1). Nama dan NISN karangan.
 *
 * @internal
 */
final class WasitTest extends UjiBasisData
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

    public function testHalamanWasitKartuDanFotoLembarHasil(): void
    {
        $babak = $this->babak(4, 2);
        $this->db->table('foto_lembar_juri')->insert([
            'babak_id' => $babak, 'seri' => 1, 'berkas' => 'lembar-juri/' . str_repeat('a', 32) . '.jpg', 'ukuran' => 1000,
            'lebar' => 600, 'tinggi' => 800, 'admin_id' => 2, 'nama_pengunggah' => 'Juri Uji', 'diunggah_pada' => date('Y-m-d H:i:s'),
        ]);
        // Heat yang tidak punya peserta lagi tetapi punya foto tetap tampil.
        $this->db->table('foto_lembar_juri')->insert([
            'babak_id' => $babak, 'seri' => 5, 'berkas' => 'lembar-juri/' . str_repeat('b', 32) . '.jpg', 'ukuran' => 1000,
            'lebar' => 600, 'tinggi' => 800, 'admin_id' => 2, 'nama_pengunggah' => 'Juri Uji', 'diunggah_pada' => date('Y-m-d H:i:s'),
        ]);

        $halaman = $this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);

        $this->assertSame(3, $x->query('//details[@data-blok-seri]')->length);
        // Heat pertama yang belum terisi terbuka.
        $this->assertSame(1, $x->query('//details[@id="seri-1"][@open]')->length);
        $this->assertSame(1, $x->query('//details[@id="seri-5"]//p[contains(., "tidak punya peserta lagi")]')->length);
        // Heat tanpa peserta: hanya unggah foto lembar hasil, tanpa isian.
        $this->assertSame(0, $x->query('//details[@id="seri-5"]//form[not(@data-unggah-foto)]')->length);

        // Kartu bernomor urut (F13-12): 1 per baris di ponsel, tabel di layar lebar (F17-34); isian lengkap per atlet.
        $this->assertSame(2, $x->query('//div[@data-tabel-wasit]//ol[contains(@class, "grid-cols-1")][contains(@class, "lg:block")]')->length);
        // Kepala tabel laptop: No, Lintasan, BIB, Nama, Peringkat, Kedatangan, Waktu, Keterangan; kolom isian bertanda untuk panah.
        $kepala = $x->query('//details[@id="seri-1"]//div[@data-kepala-tabel][@aria-hidden="true"]/span');
        $this->assertSame(8, $kepala->length);
        $this->assertSame(['lintasan', 'peringkat', 'urutan_tiba', 'prestasi', 'keterangan'], array_values(array_filter(array_map(static fn (DOMElement $e): string => $e->getAttribute('data-kolom-judul'), iterator_to_array($kepala)))));
        foreach (['lintasan', 'peringkat', 'urutan_tiba', 'prestasi', 'keterangan'] as $kolom) {
            $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//*[@data-kolom="' . $kolom . '"]')->length, $kolom);
        }
        // Ponsel: tombol Berikutnya di papan ketik, kotak terakhir diatur skrip.
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//input[@data-kolom="prestasi"][@enterkeyhint="next"]')->length);
        $this->assertSame('1.', trim($x->query('//li[@data-kartu-wasit]//*[@data-nomor-urut]')->item(0)?->textContent ?? ''));
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]')->length);
        foreach (['lintasan', 'peringkat', 'urutan_tiba', 'prestasi', 'keterangan', 'versi'] as $kotak) {
            $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//*[contains(@name, "[' . $kotak . ']")]')->length, $kotak);
        }

        // K239: "Kedatangan" (bukan "Tiba ke-"), tanpa pasal DQ, nama dan sekolah di kiri dan BIB di kanan.
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//label[normalize-space(.)="Kedatangan"]')->length);
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//*[contains(@name, "[pasal]")]')->length);
        $body = (string) $halaman->getBody();
        $this->assertStringNotContainsString('Tiba ke-', $body);
        $this->assertStringNotContainsString('pasal', mb_strtolower((string) $x->query('//aside[@id="kolom-kanan"]//*[@data-panduan]')->item(0)?->textContent));
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]/div[@data-baris-tabel]/div[1][div/p[contains(@id, "-nama")]/following-sibling::p][p[last()]//*[@data-bib]]')->length);
        // Waktu dan keterangan satu baris.
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//div[contains(@class, "grid-cols-2")][.//input[contains(@name, "[prestasi]")]][.//select[contains(@name, "[keterangan]")]]')->length);
        // Kotak pulihkan isian per heat, tersembunyi sampai skrip menemukan salinan.
        $this->assertSame(2, $x->query('//form[@data-form-seri][@data-babak="' . $babak . '"]/div[@data-draf-seri][@hidden][.//button[@data-draf-pulihkan]][.//button[@data-draf-buang]]')->length);

        // Foto lembar hasil (F17-45, K373): foto juri hanya dilihat (tanpa Ganti atau Hapus), unggah per heat ke rute wasit.
        $this->assertSame(1, $x->query('//details[@id="seri-1"]//section[@data-foto-hasil-seri="1"]//a[@data-foto-juri][@href="' . site_url('admin/juri/foto/1') . '"]')->length);
        $this->assertSame(0, $x->query('//li[@data-foto-id]//form')->length);
        $this->assertSame(0, $x->query('//form[contains(@action, "admin/juri/")]')->length);
        foreach ([1, 2, 5] as $n) {
            $this->assertSame(1, $x->query('//details[@id="seri-' . $n . '"]//section[@data-foto-hasil-seri="' . $n . '"]//form[@data-unggah-foto][@enctype="multipart/form-data"][@action="' . site_url('admin/wasit/babak/' . $babak . '/foto') . '"][input[@name="seri"][@value="' . $n . '"]][.//input[@type="file"][@name="foto[]"][@multiple]][.//input[@type="file"][@capture="environment"]]')->length, 'heat ' . $n);
        }
        $this->assertSame(1, $x->query('//script[contains(@src, "admin-juri.js")]')->length);
        $this->assertSame(1, $x->query('//script[contains(@src, "konfirmasi.js")]')->length);
        $this->assertSame(1, $x->query('//dialog[@data-penampil-foto]')->length);

        // Tanpa tautan admin (Hasil lomba, Lembar juri) untuk wasit; tanpa skrip sebaris.
        $this->assertSame(0, $x->query('//main//a[contains(@href, "admin/hasil") or contains(@href, "admin/juri/babak")]')->length);
        $this->assertSame(0, $x->query('//script[not(@src)] | //*[@style]')->length);
        $this->assertSame(1, $x->query('//script[contains(@src, "admin-wasit.js")]')->length);

        // K382: Cetak lembar juri langsung dari halaman babak wasit, bermenu kertas A4 atau F4.
        $cetak = $x->query('//section[@aria-labelledby="judul-babak-wasit"]//*[@data-tombol-pdf]//a[@data-cetak-lembar]');
        $this->assertSame(1, $cetak->length);
        $this->assertSame(site_url('admin/wasit/babak/' . $babak . '/pdf'), $cetak->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/wasit/babak/' . $babak . '/pdf') . '?kertas=f4', $x->query('//section[@aria-labelledby="judul-babak-wasit"]//*[@data-tombol-pdf]//a[@data-kertas="f4"]')->item(0)?->getAttribute('href'));
        $pdf = $this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak . '/pdf?kertas=f4', UjiHalaman::SESI_WASIT);
        $pdf->assertOK();
        $this->assertStringStartsWith('application/pdf', $pdf->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('Lembar_Juri_', $pdf->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $pdf->response()->getBody());

        // Daftar babak wasit.
        $daftar = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit', UjiHalaman::SESI_WASIT));
        $this->assertSame(1, $daftar->query('//a[@data-babak-juri="' . $babak . '"][@href="' . site_url('admin/wasit/babak/' . $babak) . '"]')->length);
        $this->assertSame(0, $daftar->query('//main//a[contains(@href, "admin/hasil")]')->length);
    }

    public function testWasitMenyimpanSatuHeatDanTercatat(): void
    {
        $babak = $this->babak(4, 2);
        $seri1 = $this->baris($babak, 1);
        $isian = [];

        foreach (array_values($seri1) as $i => $h) {
            $isian[$h['id']] = ['peringkat' => (string) ($i + 1), 'urutan_tiba' => (string) ($i + 1), 'lintasan' => (string) $h['lintasan'], 'prestasi' => '9,8' . $i, 'keterangan' => '', 'pasal' => '', 'versi' => '0'];
        }

        $jawab = $this->simpan($babak, 1, $isian);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame('Heat 1 tersimpan. 2 baris berubah.', $jawab['pesan']);
        $this->assertSame(2, $jawab['berubah']);
        $this->assertEqualsCanonicalizing(array_keys($isian), array_map('intval', array_keys($jawab['baris'])));
        $this->assertNotEmpty($jawab['csrf']);

        $tersimpan = $this->baris($babak, 1);
        $this->assertSame(['980', '1', '1'], [(string) reset($tersimpan)['prestasi'], (string) reset($tersimpan)['peringkat'], (string) reset($tersimpan)['versi']]);
        // Seri lain tidak tersentuh.
        $this->assertSame([null, null], array_column(array_values($this->baris($babak, 2)), 'prestasi'));

        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISIAN_WASIT)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame([RiwayatAdmin::TANPA_ID, 'Wasit Uji'], [$riwayat[0]['id_pendaftaran'], $riwayat[0]['nama_admin']]);
        $this->assertStringContainsString('Heat 1, 2 baris berubah', $riwayat[0]['ringkasan']);

        // Simpan lagi tanpa perubahan: tidak ada baris berubah, tidak ada riwayat baru.
        foreach ($isian as &$baris) {
            $baris['versi'] = '1';
        }
        unset($baris);
        $lagi = $this->simpan($babak, 1, $isian);
        $this->assertSame(['tersimpan', 'Heat 1 tersimpan. Tidak ada yang berubah.'], [$lagi['status'], $lagi['pesan']]);
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISIAN_WASIT)->countAllResults());

        // Daftar babak menghitung yang terisi.
        $this->assertStringContainsString('2/4 terisi', (string) $this->bukaSebagaiAdmin('admin/wasit', UjiHalaman::SESI_WASIT)->getBody());
    }

    public function testGalatMenyebutBarisDanTidakAdaYangTersimpan(): void
    {
        $babak = $this->babak(2, 1);
        [$a, $b] = array_values($this->baris($babak, 1));

        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['prestasi' => '9,87', 'versi' => '0'],
            $b['id'] => ['prestasi' => 'sembilan', 'peringkat' => '1', 'versi' => '0'],
        ]);

        $this->assertSame('galat', $jawab['status']);
        $this->assertSame([$b['id']], array_map('intval', array_keys($jawab['galat'])));
        $this->assertMatchesRegularExpression('/^(BIB \d+ )?' . preg_quote($b['nama'], '/') . ': Prestasi "sembilan"/', $jawab['galat'][$b['id']]);
        $this->assertStringContainsString($b['nama'], $jawab['pesan']);
        $this->assertStringEndsWith('Tidak ada yang tersimpan di heat ini.', $jawab['pesan']);
        $this->assertSame([null, null], array_column(array_values($this->baris($babak, 1)), 'prestasi'));
        $this->assertSame(0, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISIAN_WASIT)->countAllResults());

        // Peserta yang sudah dikeluarkan dari babak: tidak ada yang tersimpan.
        $hilang = $this->simpan($babak, 1, [$a['id'] => ['prestasi' => '9,87', 'versi' => '0'], 999999 => ['prestasi' => '9,00']]);
        $this->assertSame('hilang', $hilang['status']);
        $this->assertNull($this->baris($babak, 1)[$a['id']]['prestasi']);

        // Babak yang sudah dihapus.
        $this->assertSame('hilang', $this->simpan(999999, 1, [$a['id'] => ['prestasi' => '9,87']])['status']);
    }

    public function testWaktuFormatLamaDanGayaPanitiaDiterima(): void
    {
        // F15-24, K296 butir 8: isian menerima 3:38,25 dan 03'38"25 (juga petik ponsel); tampil gaya panitia.
        $babak = $this->babak(3, 1);
        [$a, $b, $c] = array_values($this->baris($babak, 1));

        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['prestasi' => '3:38,25', 'versi' => '0'],
            $b['id'] => ['prestasi' => '03\'38"26', 'versi' => '0'],
            $c['id'] => ['prestasi' => '3’38”27', 'versi' => '0'],
        ]);
        $this->assertSame('tersimpan', $jawab['status']);
        $tersimpan = $this->baris($babak, 1);
        $this->assertSame(['21825', '21826', '21827'], [(string) $tersimpan[$a['id']]['prestasi'], (string) $tersimpan[$b['id']]['prestasi'], (string) $tersimpan[$c['id']]['prestasi']]);
        $this->assertSame('03\'38"25', $jawab['baris'][$a['id']]['prestasi']);
        $this->assertSame('03\'38"25', $jawab['baris'][$a['id']]['isian']);

        // Halaman isian menulis gaya panitia dan contoh yang menyebutnya.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame('03\'38"25', $x->query('//input[@name="hasil[' . $a['id'] . '][prestasi]"]')->item(0)->getAttribute('value'));
        $this->assertStringContainsString('01\'05"10', $x->document->textContent);
    }

    public function testVersiBarisMenolakIsianLama(): void
    {
        $babak = $this->babak(2, 1);
        [$a, $b] = array_values($this->baris($babak, 1));

        (new HasilLomba())->simpanHasil($babak, [$a['id'] => ['prestasi' => '9,50']]);

        // Wasit membuka halaman sebelum admin menyimpan (versi 0).
        $jawab = $this->simpan($babak, 1, [$a['id'] => ['prestasi' => '9,87', 'versi' => '0'], $b['id'] => ['prestasi' => '9,90', 'versi' => '0']]);
        $this->assertSame('bentrok', $jawab['status']);
        $this->assertStringContainsString(HasilLomba::PESAN_BENTROK, $jawab['galat'][$a['id']]);
        $this->assertSame(['950', null], [(string) $this->baris($babak, 1)[$a['id']]['prestasi'], $this->baris($babak, 1)[$b['id']]['prestasi']]);
    }

    public function testGalatKedatanganDanKotakSesuaiJenis(): void
    {
        $babak = $this->babak(2, 1);
        [$a] = array_values($this->baris($babak, 1));

        $jawab = $this->simpan($babak, 1, [$a['id'] => ['urutan_tiba' => 'dua', 'prestasi' => '9,87', 'versi' => '0']]);
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringContainsString('Kedatangan "dua" belum benar', $jawab['galat'][$a['id']]);
        $this->assertStringNotContainsString('Urutan tiba', $jawab['pesan']);

        $this->assertSame(['lintasan', 'peringkat', 'urutan_tiba'], IsianWasit::kotakLapangan(JenisHasil::WAKTU));

        foreach ([JenisHasil::JARAK, JenisHasil::POIN, JenisHasil::MULTI] as $jenis) {
            $this->assertSame(['peringkat'], IsianWasit::kotakLapangan($jenis), $jenis);
        }
    }

    public function testNomorJarakTanpaKedatanganDanLintasan(): void
    {
        $babak = $this->babak(2, 1, 'turbo', JenisHasil::JARAK);
        [$a, $b] = array_values($this->baris($babak, 1));

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[urutan_tiba]") or contains(@name, "[lintasan]") or contains(@name, "[pasal]")]')->length);
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//label[normalize-space(.)="Kedatangan"]')->length);
        // Percobaan di atas, lalu peringkat, terbaik, dan keterangan satu baris; tombol X tidak ikut Tab (F17-34).
        $this->assertSame(2, $x->query('//li[@data-kartu-wasit]//div[@role="group"][.//input[@data-percobaan]]/following-sibling::div[1][.//input[contains(@name, "[peringkat]")]][.//*[@data-terbaik]][.//select[contains(@name, "[keterangan]")]]')->length);
        $this->assertSame(8, $x->query('//li[@data-kartu-wasit]//button[@data-tombol-gagal][@tabindex="-1"]')->length);
        // Kepala tabel: P1–P4 (bawaan 4, K376), Peringkat, Terbaik, Keterangan, tanpa Lintasan dan Kedatangan.
        $this->assertSame(['p0', 'p1', 'p2', 'p3', 'peringkat', 'prestasi', 'keterangan'], array_values(array_filter(array_map(static fn (DOMElement $e): string => $e->getAttribute('data-kolom-judul'), iterator_to_array($x->query('//details[@id="seri-1"]//div[@data-kepala-tabel]/span'))))));
        $this->assertStringContainsString('tiap percobaan dan peringkat', (string) $x->query('//aside[@id="kolom-kanan"]//*[@data-panduan]')->item(0)?->textContent);
        // Teks bantuan di Panduan kolom kanan, terlipat bawaan karena tabel isian lebar (F18-05, K388 butir 5).
        $this->assertSame(1, $x->query('//html[@data-kanan-bawaan="lipat"]')->length);
        $this->assertSame(0, $x->query('//main//section[@aria-labelledby="judul-babak-wasit"]//p[contains(., "lembar wasit")]')->length);

        // Kotak yang tidak tampil tidak dibaca dari kiriman: lintasan (urutan tampil) dan kedatangan tetap.
        $lintasan = $this->baris($babak, 1)[$a['id']]['lintasan'];
        $jawab    = $this->simpan($babak, 1, [$a['id'] => ['peringkat' => '1', 'percobaan' => ['5,10', 'X', ''], 'lintasan' => '7', 'urutan_tiba' => '3', 'keterangan' => '', 'versi' => '0']]);
        $this->assertSame('tersimpan', $jawab['status']);
        $tersimpan = $this->baris($babak, 1)[$a['id']];
        $this->assertSame([(string) $lintasan, null, '1', '510'], [(string) $tersimpan['lintasan'], $tersimpan['urutan_tiba'], (string) $tersimpan['peringkat'], (string) $tersimpan['prestasi']]);
    }

    public function testPasalDqTidakDibacaDanTetapTersimpan(): void
    {
        $babak = $this->babak(2, 1);
        [$a, $b] = array_values($this->baris($babak, 1));

        // Pasal diisi admin di halaman hasil.
        $this->assertSame([], (new HasilLomba())->simpanHasil($babak, [$a['id'] => ['prestasi' => '', 'keterangan' => 'DQ', 'pasal' => 'TR16.8']]));

        // Wasit menyimpan DQ lagi dengan pasal lain: pasal kiriman diabaikan, pasal lama tetap.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '', 'urutan_tiba' => '2', 'prestasi' => '', 'keterangan' => 'DQ', 'pasal' => 'TR99', 'versi' => '1'],
            $b['id'] => ['prestasi' => '9,90', 'keterangan' => 'DQ', 'pasal' => 'TR17.3', 'versi' => '0'],
        ]);
        $this->assertSame('tersimpan', $jawab['status']);
        $baris = $this->baris($babak, 1);
        $this->assertSame(['DQ', 'TR16.8', '2'], [$baris[$a['id']]['keterangan'], $baris[$a['id']]['pasal'], (string) $baris[$a['id']]['urutan_tiba']]);
        $this->assertSame(['DQ', null], [$baris[$b['id']]['keterangan'], $baris[$b['id']]['pasal']]);
        $this->assertSame('Diskualifikasi (TR16.8)', $jawab['baris'][$a['id']]['ringkasan']);

        // Keterangan diganti: pasal ikut kosong seperti sebelumnya (pasal hanya untuk DQ).
        $this->simpan($babak, 1, [$a['id'] => ['prestasi' => '', 'keterangan' => 'DNS', 'versi' => '2']]);
        $this->assertNull($this->baris($babak, 1)[$a['id']]['pasal']);
    }

    public function testKepalaKartuRegu(): void
    {
        $p = $this->buatPendaftaranPanel(['sekolah' => ['nama' => 'SD KARANGAN REGU'], 'atlet' => $this->timPanel('kanga', 4)]);
        (new StatusPembayaran())->tandaiLunas($p['id']);
        $babak = (new HasilLomba())->tambahBabak($this->idInduk['kanga'], 'Final', true, 'semua')['id'];

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(1, $x->query('//li[@data-kartu-wasit]//p[contains(@id, "-nama")][normalize-space(.)="Regu A"]/following-sibling::p[normalize-space(.)="SD KARANGAN REGU"]')->length);
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//*[@data-bib]')->length);
    }

    public function testPrestasiJarakTanpaPercobaanTidakTerhapus(): void
    {
        $nomor = ['jenis_hasil' => JenisHasil::JARAK, 'jumlah_percobaan' => 3];

        // Isian dari kartu yang punya kotak prestasi (baris tanpa percobaan) dan percobaan kosong: prestasi dipakai.
        $baris = LembarJuri::isianBaris($nomor, ['prestasi' => '5,10', 'percobaan' => ['', '', ''], 'versi' => '1']);
        $this->assertSame('5,10', $baris['prestasi']);
        $this->assertArrayNotHasKey('percobaan', $baris);

        // Percobaan diisi: prestasi dihitung dari percobaan.
        $baris = LembarJuri::isianBaris($nomor, ['prestasi' => '5,10', 'percobaan' => ['5,20', 'X', '']]);
        $this->assertSame(['5,20', 'X', ''], $baris['percobaan']);
        $this->assertArrayNotHasKey('prestasi', $baris);

        // Baris yang sudah punya percobaan tersimpan: selalu percobaan (mengosongkan semuanya menghapus prestasi).
        $baris = LembarJuri::isianBaris($nomor, ['prestasi' => '5,10', 'percobaan' => ['', '', '']], true);
        $this->assertSame(['', '', ''], $baris['percobaan']);
    }

    public function testTanpaSkripIsianDikembalikanKeHeat(): void
    {
        $babak = $this->babak(2, 2);
        $baris = $this->baris($babak, 2);
        $id    = (int) array_key_first($baris);

        $hasil = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => '2', 'hasil' => [$id => ['prestasi' => 'salah', 'versi' => '0']]], UjiHalaman::SESI_WASIT);
        $this->assertGagalDialihkan($hasil, 'admin/wasit/babak/' . $babak . '?seri=2#seri-2');
        $hasil->assertSessionHas('isian_wasit');

        $hasil = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => '2', 'hasil' => [$id => ['prestasi' => '10,10', 'versi' => '0']]], UjiHalaman::SESI_WASIT);
        $this->assertBerhasilDialihkan($hasil, 'admin/wasit/babak/' . $babak . '?seri=2#seri-2', 'Heat 2 tersimpan. 1 baris berubah.');
    }

    // ---------- Pembantu ----------

    /**
     * Babak satu nomor (bawaan Lari 60 m putra) dengan `$jumlah` atlet Lunas, dibagi ke `$seri` seri.
     */
    private function babak(int $jumlah, int $seri, string $nomor = 'lari60putra', ?string $jenisHasil = null): int
    {
        if ($jenisHasil !== null) {
            $this->db->table('nomor_lomba')->where('id', $this->idInduk[$nomor])->update(['jenis_hasil' => $jenisHasil]);
        }

        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => [$nomor]]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk[$nomor], 'Final', true, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => $seri]);

        return $id;
    }

    /**
     * Baris hasil satu seri beserta nama peserta, urut id.
     *
     * @return array<int, array<string, mixed>> id => baris
     */
    private function baris(int $babak, int $seri): array
    {
        $nama = [];

        foreach ((new HasilLomba())->hasilBabak($babak, (new HasilLomba())->babak($babak)['nomor']) as $h) {
            $nama[$h['id']] = $h['nama'];
        }

        $hasil = [];

        foreach ($this->db->table('hasil')->where('babak_id', $babak)->where('seri', $seri)->orderBy('id')->get()->getResultArray() as $h) {
            $hasil[(int) $h['id']] = ['id' => (int) $h['id'], 'nama' => $nama[(int) $h['id']] ?? ''] + $h;
        }

        return $hasil;
    }

    /**
     * Simpan satu heat sebagai wasit seperti `admin-wasit.js`.
     *
     * @param array<int, array<string, mixed>> $isian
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
}
