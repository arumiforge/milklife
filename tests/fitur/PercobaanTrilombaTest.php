<?php

use App\Libraries\Hasil\GantiCaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\Percobaan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\TabelSkor;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Percobaan komponen Trilomba jarak (F17-11): nomor komponen Lompat Jauh
 * (multi-lomba satu komponen jarak) diisi per percobaan di Isian wasit,
 * jarak sah terbaik menjadi prestasi komponen dan poinnya dari tabel skor;
 * lembar juri berkolom percobaan; banyak percobaan bisa diatur untuk banyak
 * nomor sekaligus. Nama dan NISN karangan.
 *
 * @internal
 */
final class PercobaanTrilombaTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    /**
     * Id nomor komponen Trilomba - Lompat Jauh (dari nomor uji `turbo`).
     */
    private int $nomorLj = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');
        service('cache')->clean();

        $sekarang = date('Y-m-d H:i:s');
        $this->db->table('tabel_skor')->insert(['kode' => 'trilomba-karangan', 'nama' => 'Trilomba Karangan', 'komponen' => json_encode([
            ['kode' => 'lari-60', 'nama' => 'Lari 60 m', 'jenis' => 'waktu'],
            ['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh', 'jenis' => 'jarak'],
        ]), 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        $tabel = (int) $this->db->insertID();

        foreach ([['lompat-jauh', 400, 600], ['lompat-jauh', 350, 500], ['lompat-jauh', 300, 400]] as [$k, $prestasi, $poin]) {
            $this->db->table('tabel_skor_baris')->insert(['tabel_skor_id' => $tabel, 'komponen' => $k, 'kategori' => 'putra', 'prestasi' => $prestasi, 'poin' => $poin]);
        }

        $this->nomorLj = $this->idInduk['turbo'];
        $this->db->table('nomor_lomba')->where('id', $this->nomorLj)->update([
            'nama' => 'Trilomba - Lompat Jauh', 'jenis_hasil' => 'multi', 'tabel_skor_id' => $tabel, 'komponen_skor' => 'lompat-jauh',
            'cara_start' => 'lapangan', 'jumlah_percobaan' => 2,
        ]);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testWasitMengisiPercobaanKomponenLompatJauh(): void
    {
        $babak = $this->babak(3);
        [$a, $b, $c] = array_keys($this->baris($babak));

        // Kartu: dua kotak percobaan bertombol X, baris poin, tanpa kotak komponen; NM bisa dipilih.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(2, $x->query('//li[@data-kartu-wasit="' . $a . '"]//input[@data-percobaan][@name="hasil[' . $a . '][percobaan][]"]')->length);
        $this->assertSame(2, $x->query('//li[@data-kartu-wasit="' . $a . '"]//button[@data-tombol-gagal]')->length);
        $this->assertSame(1, $x->query('//li[@data-kartu-wasit="' . $a . '"]//*[@data-poin-komponen="0"]')->length);
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//input[@data-isian-wasit="komponen"]')->length);
        $this->assertSame(1, $x->query('//li[@data-kartu-wasit="' . $a . '"]//select[contains(@name, "[keterangan]")]/option[@value="NM"]')->length);
        $this->assertStringContainsString('tiap percobaan dan peringkat', (string) $x->query('//section[@aria-labelledby="judul-babak-wasit"]')->item(0)?->textContent);

        // Terbaik 3,55 = 500 poin; semua X = NM; 3,10 di antara dua baris = 400 poin.
        $jawab = $this->simpan($babak, [
            $a => ['peringkat' => '1', 'percobaan' => ['3,20', '3,55'], 'keterangan' => '', 'versi' => '0'],
            $b => ['percobaan' => ['X', 'x'], 'keterangan' => '', 'versi' => '0'],
            $c => ['peringkat' => '2', 'percobaan' => ['3,10', ''], 'keterangan' => '', 'versi' => '0'],
        ]);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame(['3,20', '3,55'], $jawab['baris'][$a]['percobaan']);

        $baris = $this->baris($babak);
        $this->assertSame(['500', '[320,355]', null], [(string) $baris[$a]['prestasi'], $baris[$a]['percobaan'], $baris[$a]['keterangan']]);
        $this->assertSame(355, TabelSkor::bacaRincian($baris[$a]['rincian'])['lompat-jauh']['prestasi'], 'Prestasi komponen untuk nomor gabungan.');
        $this->assertSame([null, '["X","X"]', 'NM', null], [$baris[$b]['prestasi'], $baris[$b]['percobaan'], $baris[$b]['keterangan'], $baris[$b]['peringkat']]);
        $this->assertSame(['400', 310], [(string) $baris[$c]['prestasi'], TabelSkor::bacaRincian($baris[$c]['rincian'])['lompat-jauh']['prestasi']]);

        // Halaman hasil admin menampilkan percobaannya.
        $hasil = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak));
        $this->assertStringContainsString('3,20 / 3,55', (string) $hasil->query('//tr[.//input[@name="hasil[' . $a . '][versi]"]]//*[@data-percobaan]')->item(0)?->textContent);

        // Disimpan dari halaman hasil tanpa percobaan dan prestasi komponen sama: percobaan tetap.
        $lomba = new HasilLomba();
        $this->assertSame([], $lomba->simpanHasil($babak, [$a => ['komponen' => ['lompat-jauh' => '3,55'], 'keterangan' => '', 'peringkat' => '1']]));
        $this->assertSame('[320,355]', $this->baris($babak)[$a]['percobaan']);

        // Prestasi komponen diubah di halaman hasil: percobaan lama dibuang.
        $this->assertSame([], $lomba->simpanHasil($babak, [$a => ['komponen' => ['lompat-jauh' => '3,60'], 'keterangan' => '', 'peringkat' => '1']]));
        $this->assertSame([null, 360], [$this->baris($babak)[$a]['percobaan'], TabelSkor::bacaRincian($this->baris($babak)[$a]['rincian'])['lompat-jauh']['prestasi']]);

        // Isian tanpa percobaan (kotak komponen) masih bisa; NM dengan prestasi ditolak, NM tanpa prestasi boleh.
        $this->assertSame([], $lomba->simpanHasil($babak, [$c => ['komponen' => ['lompat-jauh' => '3,00'], 'keterangan' => '']]));
        $this->assertSame('400', (string) $this->baris($babak)[$c]['prestasi']);
        $this->assertNotSame([], $lomba->simpanHasil($babak, [$c => ['komponen' => ['lompat-jauh' => '3,00'], 'keterangan' => 'NM']]));
        $this->assertSame([], $lomba->simpanHasil($babak, [$c => ['komponen' => ['lompat-jauh' => ''], 'keterangan' => 'NM']]));

        // Kartu yang prestasi komponennya tanpa percobaan: kotak komponen tampil di bawah percobaan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(1, $x->query('//li[@data-kartu-wasit="' . $a . '"]//input[@data-isian-wasit="komponen"][@name="hasil[' . $a . '][komponen][lompat-jauh]"][@value="3,60"]')->length);
    }

    public function testLembarJuriBerkolomPercobaan(): void
    {
        $babak = $this->babak(2);
        [$a] = array_keys($this->baris($babak));
        $this->assertSame([], (new HasilLomba())->simpanHasil($babak, [$a => ['percobaan' => ['3,40', 'X'], 'keterangan' => '']]));

        $dok = new DOMDocument();
        @$dok->loadHTML('<?xml encoding="utf-8"?>' . LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]));
        $x = new DOMXPath($dok);

        $judul = array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('(//table[@data-cara-start])[1]/thead/tr/th')));
        $this->assertSame(['Urut', 'BIB', 'Nama / Sekolah', '1', '2', 'Terbaik', 'Ket.'], $judul);

        // Terbaik berisi jarak komponen, bukan poin.
        $sel = array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//table[@data-cara-start]/tbody/tr[td[contains(., "3,40")]]/td')));
        $this->assertSame(['3,40', 'X', '3,40'], array_slice($sel, 3, 3));
    }

    public function testBanyakPercobaanBanyakNomorSekaligus(): void
    {
        $alamat = 'admin/pengaturan/nomor-lomba/cara-start';
        $lj     = $this->idInduk['frog'];
        $lari   = $this->idInduk['lari60putra'];
        $this->db->table('nomor_lomba')->where('id', $lj)->update(['jenis_hasil' => 'jarak']);
        $this->db->table('nomor_lomba')->whereIn('id', [$lj, $lari, $this->nomorLj])->update(['cara_start' => 'lapangan', 'jumlah_percobaan' => null]);
        $coba = fn (int $id): ?string => $this->db->table('nomor_lomba')->select('jumlah_percobaan')->where('id', $id)->get()->getRow()->jumlah_percobaan;

        // Isian di bilah tindakan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba'));
        $this->assertSame(1, $x->query('//form[@id="ubah-cara-start-massal"]//input[@type="number"][@name="jumlah_percobaan"][@max="' . Percobaan::MAKSIMAL . '"]')->length);

        // Isian salah ditolak.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $lj], 'cara_start' => 'lapangan', 'jumlah_percobaan' => '11']), 'admin/pengaturan/nomor-lomba#daftar-nomor-lomba');
        $this->assertNull($coba($lj));

        // Lompat Jauh individu 4; nomor waktu dilewati dan dihitung.
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $lj, (string) $lari], 'cara_start' => 'lapangan', 'jumlah_percobaan' => '4']);
        $hasil = session('ringkasan_cara_start');
        $this->assertSame([4, 1, 1], [$hasil['percobaan'], $hasil['percobaan_diubah'], $hasil['percobaan_dilewati']]);
        $this->assertSame(['4', null], [$coba($lj), $coba($lari)]);
        $this->assertStringContainsString('Banyak percobaan 1 nomor menjadi 4. 1 nomor tidak memakai percobaan', GantiCaraStart::teksRingkasan($hasil));

        // Komponen Trilomba jarak 2.
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $this->nomorLj], 'cara_start' => 'lapangan', 'jumlah_percobaan' => '2']);
        $this->assertSame([1, 0], [session('ringkasan_cara_start')['percobaan_diubah'], session('ringkasan_cara_start')['percobaan_dilewati']]);
        $this->assertSame('2', $coba($this->nomorLj));
        $this->assertSame(2, (new HasilLomba())->nomor($this->nomorLj)['jumlah_percobaan']);

        // Dikirim lagi dengan nilai sama: tidak berubah.
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $this->nomorLj], 'cara_start' => 'lapangan', 'jumlah_percobaan' => '2']);
        $this->assertSame(0, session('ringkasan_cara_start')['percobaan_diubah']);
        $this->assertSame(2, $this->db->table('riwayat_admin')->like('ringkasan', 'Banyak percobaan')->countAllResults());
    }

    public function testBanyakPercobaanBawaanMenurutNomor(): void
    {
        // Kolom kosong (K376): komponen Trilomba jarak 3, Lompat Jauh individu 4.
        $lj = $this->idInduk['frog'];
        $this->db->table('nomor_lomba')->where('id', $lj)->update(['nama' => 'Lompat Jauh', 'jenis_hasil' => 'jarak', 'cara_start' => 'lapangan', 'jumlah_percobaan' => null]);
        $this->db->table('nomor_lomba')->where('id', $this->nomorLj)->update(['jumlah_percobaan' => null]);
        $lomba = new HasilLomba();
        $this->assertSame([3, 4], [$lomba->nomor($this->nomorLj)['jumlah_percobaan'], $lomba->nomor($lj)['jumlah_percobaan']]);
        $this->assertSame(3, Percobaan::jumlahUntuk($lomba->nomor($this->nomorLj)));

        // Kartu wasit: tiga kotak percobaan untuk komponen Trilomba.
        $babak = $this->babak(1);
        [$a] = array_keys($this->baris($babak));
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(3, $x->query('//li[@data-kartu-wasit="' . $a . '"]//input[@data-percobaan]')->length);

        // Sampai 10 percobaan: kartu, simpan, dan lembar juri.
        $this->db->table('nomor_lomba')->where('id', $this->nomorLj)->update(['jumlah_percobaan' => 10]);
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(10, $x->query('//li[@data-kartu-wasit="' . $a . '"]//input[@data-percobaan]')->length);
        $coba = ['X', 'X', 'X', 'X', 'X', 'X', 'X', 'X', 'X', '3,05'];
        $jawab = $this->simpan($babak, [$a => ['percobaan' => $coba, 'keterangan' => '', 'versi' => '0']]);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame('["X","X","X","X","X","X","X","X","X",305]', $this->baris($babak)[$a]['percobaan']);
        $this->assertSame('3,05', $lomba->hasilBabak($babak, $lomba->nomor($this->nomorLj))[0]['percobaan_teks'][9]);

        $dok = new DOMDocument();
        @$dok->loadHTML('<?xml encoding="utf-8"?>' . LembarJuri::html((new SeriLintasan())->untukUnduhan([$babak])[0]));
        $judul = array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array((new DOMXPath($dok))->query('(//table[@data-cara-start])[1]/thead/tr/th')));
        $this->assertSame(['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'Terbaik'], array_slice($judul, 3, 11));
    }

    public function testMigrasiMengubahKomponenTrilombaDuaMenjadiTiga(): void
    {
        // Komponen Trilomba jarak 2 => 3; komponen waktu, nomor jarak, dan angka lain tetap.
        $waktu = $this->idInduk['frog'];
        $jarak = $this->idInduk['lari60putra'];
        $tabel = (int) $this->db->table('tabel_skor')->get()->getRow()->id;
        $this->db->table('nomor_lomba')->where('id', $waktu)->update(['jenis_hasil' => 'multi', 'tabel_skor_id' => $tabel, 'komponen_skor' => 'lari-60', 'jumlah_percobaan' => 2]);
        $this->db->table('nomor_lomba')->where('id', $jarak)->update(['jenis_hasil' => 'jarak', 'jumlah_percobaan' => 2]);
        $coba = fn (int $id): ?string => $this->db->table('nomor_lomba')->select('jumlah_percobaan')->where('id', $id)->get()->getRow()->jumlah_percobaan;

        $migrasi = new App\Database\Migrations\UbahPercobaanTrilomba(Config\Database::forge($this->DBGroup));
        $migrasi->up();
        $this->assertSame(['3', '2', '2'], [$coba($this->nomorLj), $coba($waktu), $coba($jarak)]);

        // Diulang: tidak berubah lagi; angka 5 tidak disentuh.
        $this->db->table('nomor_lomba')->where('id', $this->nomorLj)->update(['jumlah_percobaan' => 5]);
        $migrasi->up();
        $this->assertSame('5', $coba($this->nomorLj));
    }

    public function testFormulirNomorMenyimpanPercobaanKomponen(): void
    {
        // Formulir ubah nomor: bagian percobaan tampil untuk komponen Trilomba jarak dan tersimpan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $this->nomorLj . '/ubah'));
        $this->assertSame(1, $x->query('//fieldset[@id="bagian-percobaan"][not(@hidden)]')->length);
        $this->assertSame(1, $x->query('//input[@name="komponen_skor[' . $this->db->table('tabel_skor')->get()->getRow()->id . '][]"][@value="lompat-jauh"][@data-jenis="jarak"]')->length);

        $this->db->table('nomor_lomba')->where('id', $this->nomorLj)->update(['komponen_skor' => 'lari-60']);
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $this->nomorLj . '/ubah'));
        $this->assertSame(1, $x->query('//fieldset[@id="bagian-percobaan"][@hidden]')->length, 'Komponen waktu: tanpa percobaan.');
    }

    /**
     * Babak Final nomor komponen Lompat Jauh dengan `$jumlah` atlet Lunas, satu daftar lapangan.
     */
    private function babak(int $jumlah): int
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => ['turbo']]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->nomorLj, 'Final', true, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => 1]);

        return $id;
    }

    /**
     * Baris hasil babak, urut id.
     *
     * @return array<int, array<string, mixed>> id => baris
     */
    private function baris(int $babak): array
    {
        $hasil = [];

        foreach ($this->db->table('hasil')->where('babak_id', $babak)->orderBy('id')->get()->getResultArray() as $h) {
            $hasil[(int) $h['id']] = $h;
        }

        return $hasil;
    }

    /**
     * Simpan satu daftar sebagai wasit seperti `admin-wasit.js`.
     *
     * @param array<int, array<string, mixed>> $isian
     *
     * @return array<string, mixed>
     */
    private function simpan(int $babak, array $isian): array
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $jawaban = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => '1', 'hasil' => $isian], UjiHalaman::SESI_WASIT);
        $this->withHeaders([]);
        $jawaban->assertStatus(200);

        return (array) json_decode((string) $jawaban->getJSON(), true);
    }
}
