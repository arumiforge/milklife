<?php

use App\Libraries\Hasil\HasilLomba;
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
 * di `admin/wasit/babak/<id>` (kartu ringkas per atlet, foto lembar juri
 * heat itu hanya dilihat), simpanan bertransaksi dengan pesan galat yang
 * menyebut barisnya, versi baris menolak bentrok, dan simpanan yang mengubah
 * baris tercatat di riwayat. Nama dan NISN karangan.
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

    public function testHalamanWasitKartuDanFotoHanyaDilihat(): void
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
        $this->assertSame(0, $x->query('//details[@id="seri-5"]//form')->length);

        // Kartu bernomor urut (F13-12): 1 per baris di ponsel, 3 di layar lebar; isian lengkap per atlet.
        $this->assertSame(2, $x->query('//ol[contains(@class, "grid-cols-1")][contains(@class, "lg:grid-cols-3")]')->length);
        $this->assertSame('1.', trim($x->query('//li[@data-kartu-wasit]//*[@data-nomor-urut]')->item(0)?->textContent ?? ''));
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]')->length);
        foreach (['lintasan', 'peringkat', 'urutan_tiba', 'prestasi', 'keterangan', 'pasal', 'versi'] as $kotak) {
            $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//*[contains(@name, "[' . $kotak . ']")]')->length, $kotak);
        }

        // Foto lembar juri: hanya dilihat (tanpa Ganti, Hapus, atau Unggah).
        $this->assertSame(1, $x->query('//details[@id="seri-1"]//a[@data-foto-juri][@href="' . site_url('admin/juri/foto/1') . '"]')->length);
        $this->assertSame(0, $x->query('//form[contains(@action, "admin/juri/")] | //input[@type="file"]')->length);
        $this->assertSame(1, $x->query('//dialog[@data-penampil-foto]')->length);

        // Tanpa tautan admin (Hasil lomba, Lembar juri) untuk wasit; tanpa skrip sebaris.
        $this->assertSame(0, $x->query('//main//a[contains(@href, "admin/hasil") or contains(@href, "admin/juri/babak")]')->length);
        $this->assertSame(0, $x->query('//script[not(@src)] | //*[@style]')->length);
        $this->assertSame(1, $x->query('//script[contains(@src, "admin-wasit.js")]')->length);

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
     * Babak Lari 60 m putra dengan `$jumlah` atlet Lunas, dibagi ke `$seri` seri.
     */
    private function babak(int $jumlah, int $seri): int
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => ['lari60putra']]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'semua')['id'];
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
