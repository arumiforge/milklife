<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UrutPeringkat;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Bantu urut peringkat (F15-27, K299) di Isian wasit dan isian hasil admin:
 * tombol Isi peringkat dari prestasi (per heat, atau gabungan semua heat
 * untuk Final beberapa heat), tanda prestasi sama, dialog peringkat berbeda,
 * dan simpanan yang tidak pernah ditolak karena peringkat: tanpa skrip,
 * pemberitahuannya tampil sesudah simpan. Nama dan NISN karangan.
 *
 * @internal
 */
final class BantuUrutPeringkatTest extends UjiBasisData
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

    public function testIsianWasitPunyaTombolPerHeatTandaDanDialog(): void
    {
        // Penyisihan dua heat: peringkat per heat.
        $babak   = $this->babak(4, 2, false);
        $halaman = $this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);

        // Satu tombol per heat, tersembunyi sampai skrip jalan; di samping tombol Simpan.
        $this->assertSame(2, $x->query('//form[@data-form-seri]//button[@data-isi-peringkat="heat"][@hidden][@type="button"][normalize-space(.)="Isi peringkat dari prestasi"][following-sibling::button[@data-tombol-simpan-seri]]')->length);
        $this->assertSame(0, $x->query('//*[@data-isi-peringkat="gabungan"]')->length);
        // Tanda prestasi sama di setiap kartu, tersembunyi.
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//*[@data-tanda-sama][@hidden][contains(., "' . UrutPeringkat::TANDA_SAMA . '")]')->length);
        // Dialog Tetap simpan / Periksa lagi.
        $this->assertSame(1, $x->query('//dialog[@data-dialog-peringkat][.//*[@data-daftar-beda]][.//button[@data-jawab-peringkat="simpan"][normalize-space(.)="Tetap simpan"]][.//button[@data-jawab-peringkat="periksa"][normalize-space(.)="Periksa lagi"]]')->length);
        $this->assertSame(1, $x->query('//*[@data-halaman-wasit][@data-jenis-hasil="waktu"][@data-gabungan="0"]')->length);
        // Logika urut dimuat sebelum skrip Isian wasit; tanpa skrip sebaris.
        $this->assertSame(1, $x->query('//script[contains(@src, "urut-peringkat.js")][following-sibling::script[contains(@src, "admin-wasit.js")]]')->length);
        $this->assertSame(0, $x->query('//script[not(@src)] | //*[@style]')->length);

        // Teks baru tanpa "tidak menghitung peringkat".
        $body = (string) $halaman->getBody();
        $this->assertStringNotContainsString('tidak menghitung peringkat', $body);
        $this->assertStringContainsString('peringkat yang disimpan adalah keputusan wasit', $body);
    }

    public function testBabakGabunganBertombolGabungan(): void
    {
        // Final Heat dan lintasan dua heat: peringkat gabungan.
        $babak = $this->babak(4, 2);
        $x     = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));

        $this->assertSame(2, $x->query('//form[@data-form-seri]//button[@data-isi-peringkat="gabungan"][normalize-space(.)="Isi peringkat gabungan dari prestasi"]')->length);
        $this->assertSame(0, $x->query('//*[@data-isi-peringkat="heat"]')->length);
        $this->assertSame(1, $x->query('//*[@data-halaman-wasit][@data-gabungan="1"]')->length);
        $this->assertSame(1, $x->query('//*[@data-peringkat-gabungan][contains(., "Isi peringkat gabungan dari prestasi")]')->length);

        // Isian hasil admin babak yang sama: tombol gabungan.
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak));
        $this->assertSame(1, $admin->query('//form[@data-form-hasil-babak][@data-gabungan="1"]//*[@data-bantu-peringkat][@hidden]//button[@data-isi-peringkat="gabungan"]')->length);
    }

    public function testWasitPeringkatBerbedaTetapTersimpanDenganPeringatan(): void
    {
        $babak = $this->babak(4, 2, false);
        [$a, $b] = array_values($this->baris($babak, 1));

        // Peringkat tertukar: tetap tersimpan seperti diisi (rekap wasit final).
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '2', 'prestasi' => '9,80', 'versi' => '0'],
            $b['id'] => ['peringkat' => '1', 'prestasi' => '10,10', 'versi' => '0'],
        ]);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame('Heat 1 tersimpan. 2 baris berubah.', $jawab['pesan']);
        $this->assertSame(['2', '1'], [$this->peringkat($a['id']), $this->peringkat($b['id'])]);
        $this->assertStringStartsWith(UrutPeringkat::JUDUL_BEDA . ' BIB ', (string) $jawab['peringatan']);
        $this->assertStringContainsString($a['nama'] . ' (diisi 2, menurut prestasi 1)', (string) $jawab['peringatan']);
        $this->assertStringContainsString($b['nama'] . ' (diisi 1, menurut prestasi 2)', (string) $jawab['peringatan']);

        // Sesuai urutan prestasi: tanpa peringatan.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '1', 'prestasi' => '9,80', 'versi' => '1'],
            $b['id'] => ['peringkat' => '2', 'prestasi' => '10,10', 'versi' => '1'],
        ]);
        $this->assertSame(['tersimpan', null], [$jawab['status'], $jawab['peringatan']]);

        // Prestasi sama dengan peringkat berbeda bukan perbedaan.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '2', 'prestasi' => '10,10', 'versi' => '2'],
            $b['id'] => ['peringkat' => '1', 'prestasi' => '10,10', 'versi' => '2'],
        ]);
        $this->assertSame(['tersimpan', null], [$jawab['status'], $jawab['peringatan']]);
    }

    public function testWasitTanpaSkripPemberitahuanSesudahSimpan(): void
    {
        $babak = $this->babak(2, 1, false);
        [$a, $b] = array_values($this->baris($babak, 1));

        $hasil = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => '1', 'hasil' => [
            $a['id'] => ['peringkat' => '1', 'prestasi' => '11,00', 'versi' => '0'],
            $b['id'] => ['peringkat' => '2', 'prestasi' => '10,00', 'versi' => '0'],
        ]], UjiHalaman::SESI_WASIT);
        $this->assertBerhasilDialihkan($hasil, 'admin/wasit/babak/' . $babak . '?seri=1#seri-1', 'Heat 1 tersimpan. 2 baris berubah.');
        $hasil->assertSessionHas('pesan_peringatan');
        $this->assertStringStartsWith(UrutPeringkat::JUDUL_BEDA, (string) session('pesan_peringatan'));
        $this->assertSame(['1', '2'], [$this->peringkat($a['id']), $this->peringkat($b['id'])]);

        // Pesan kilat kuning tampil di halaman sesudahnya.
        session()->setFlashdata('pesan_peringatan', (string) session('pesan_peringatan'));
        $pesan = view('tata_letak/_pesan_tw');
        $this->assertStringContainsString('data-pesan="pesan_peringatan"', $pesan);
        $this->assertStringContainsString('bg-yellow-50', $pesan);
        $this->assertStringContainsString(esc($b['nama']) . ' (diisi 2, menurut prestasi 1)', $pesan);
    }

    public function testWasitGabunganMembandingkanSemuaHeat(): void
    {
        $babak = $this->babak(4, 2);
        [$a1, $b1] = array_values($this->baris($babak, 1));
        [$a2, $b2] = array_values($this->baris($babak, 2));

        // Heat 1 disimpan lebih dulu: 10,00 dan 10,50 berperingkat gabungan 2 dan 3.
        // Heat 2 belum diisi, jadi tempatnya belum diketahui: tanpa peringatan palsu.
        $jawab = $this->simpan($babak, 1, [
            $a1['id'] => ['peringkat' => '2', 'prestasi' => '10,00', 'versi' => '0'],
            $b1['id'] => ['peringkat' => '3', 'prestasi' => '10,50', 'versi' => '0'],
        ]);
        $this->assertNull($jawab['peringatan']);

        // Heat 2 diberi peringkat per heat (1, 2): 9,90 benar 1, 11,00 seharusnya 4.
        $jawab = $this->simpan($babak, 2, [
            $a2['id'] => ['peringkat' => '1', 'prestasi' => '9,90', 'versi' => '0'],
            $b2['id'] => ['peringkat' => '2', 'prestasi' => '11,00', 'versi' => '0'],
        ]);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertStringContainsString($b2['nama'] . ' (diisi 2, menurut prestasi 4)', (string) $jawab['peringatan']);
        // Hanya heat yang disimpan yang disebut.
        $this->assertStringNotContainsString($a1['nama'], (string) $jawab['peringatan']);
        $this->assertSame('2', $this->peringkat($b2['id']));
    }

    public function testIsianHasilAdminTombolDanPemberitahuan(): void
    {
        $babak   = $this->babak(3, 1, false);
        $halaman = $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);

        $this->assertSame(1, $x->query('//form[@data-form-hasil-babak][@data-jenis-hasil="waktu"][@data-gabungan="0"]//*[@data-bantu-peringkat][@hidden]//button[@data-isi-peringkat="heat"][normalize-space(.)="Isi peringkat dari prestasi"]')->length);
        $this->assertSame(1, $x->query('//form[@data-form-hasil-babak]//input[@type="hidden"][@name="tetap_simpan"][@value="0"]')->length);
        $this->assertSame(3, $x->query('//tr[@data-baris-hasil][@data-seri="1"][@data-nama-baris][.//input[@data-kotak="peringkat"]][.//input[@data-kotak="prestasi"]][.//select[@data-kotak="keterangan"]][.//*[@data-tanda-sama][@hidden]]')->length);
        $this->assertSame(1, $x->query('//dialog[@data-dialog-peringkat]')->length);
        $this->assertSame(1, $x->query('//script[contains(@src, "urut-peringkat.js")][following-sibling::script[contains(@src, "admin-hasil-babak.js")]]')->length);
        $this->assertStringNotContainsString('Sistem tidak menghitung peringkat', (string) $halaman->getBody());

        [$a, $b, $c] = array_values($this->baris($babak, 1));
        $isian = [
            $a['id'] => ['peringkat' => '1', 'prestasi' => '12,00', 'keterangan' => ''],
            $b['id'] => ['peringkat' => '2', 'prestasi' => '11,00', 'keterangan' => ''],
            $c['id'] => ['peringkat' => '3', 'prestasi' => '', 'keterangan' => 'DNS'],
        ];

        // Peringkat berbeda tetap tersimpan, lalu diberitahukan.
        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak, ['hasil' => $isian]);
        $this->assertBerhasilDialihkan($hasil, 'admin/hasil/babak/' . $babak, 'Hasil tersimpan apa adanya.');
        $hasil->assertSessionHas('pesan_peringatan');
        $this->assertStringContainsString($a['nama'] . ' (diisi 1, menurut prestasi 2)', (string) session('pesan_peringatan'));
        $this->assertStringNotContainsString($c['nama'], (string) session('pesan_peringatan'));
        $this->assertSame(['1', '2', null], [$this->peringkat($a['id']), $this->peringkat($b['id']), $this->peringkat($c['id'])]);

        // Sudah dijawab Tetap simpan di dialog: tidak diberitahukan lagi.
        $_SESSION = [];
        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak, ['hasil' => $isian, 'tetap_simpan' => '1']);
        $this->assertBerhasilDialihkan($hasil, 'admin/hasil/babak/' . $babak, 'Hasil tersimpan apa adanya.');
        $hasil->assertSessionMissing('pesan_peringatan');
    }

    // ---------- Pembantu ----------

    /**
     * Babak Lari 60 m putra (Heat dan lintasan) dengan `$jumlah` atlet Lunas, dibagi ke `$seri` heat.
     */
    private function babak(int $jumlah, int $seri, bool $final = true): int
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => ['lari60putra']]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], $final ? 'Final' : 'Penyisihan', $final, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => $seri]);

        return $id;
    }

    /**
     * Baris hasil satu heat beserta nama peserta, urut id.
     *
     * @return array<int, array{id: int, nama: string}>
     */
    private function baris(int $babak, int $seri): array
    {
        $nama = [];

        foreach ((new HasilLomba())->hasilBabak($babak, (new HasilLomba())->babak($babak)['nomor']) as $h) {
            $nama[$h['id']] = $h['nama'];
        }

        $hasil = [];

        foreach ($this->db->table('hasil')->select('id')->where('babak_id', $babak)->where('seri', $seri)->orderBy('id')->get()->getResultArray() as $h) {
            $hasil[(int) $h['id']] = ['id' => (int) $h['id'], 'nama' => $nama[(int) $h['id']] ?? ''];
        }

        return $hasil;
    }

    private function peringkat(int $id): ?string
    {
        $nilai = $this->db->table('hasil')->select('peringkat')->where('id', $id)->get()->getRow()?->peringkat;

        return $nilai === null ? null : (string) $nilai;
    }

    /**
     * Simpan satu heat sebagai wasit seperti `admin-wasit.js`.
     *
     * @param array<int, array<string, string>> $isian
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
