<?php

use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Isi ulang dari babak sebelumnya dan Tambah babak menurut aturan lolos
 * (F17-58, K407): kedatangan teratas tiap heat (Q) + waktu terbaik (q) dari
 * Pengaturan > Aturan lolos (K406); prestasi sama di batas dan hasil yang
 * belum lengkap ditolak. Nama dan NISN karangan.
 *
 * @internal
 */
final class IsiUlangAturanLolosTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    /** Aturan uji: Final dari 2 heat = juara tiap heat (Q) + 1 waktu terbaik (q). */
    private const ATURAN = ['nama' => 'Final dari 2 heat', 'kata' => 'Lari', 'jarak_min' => 60, 'jarak_max' => 400, 'babak' => 'Final', 'heat_min' => 2, 'heat_max' => 2, 'juara' => 1, 'waktu' => 1];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');
        service('cache')->clean();
        AturanLolos::simpan([self::ATURAN]);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testIsiUlangFinalMenurutAturanLolos(): void
    {
        [$penyisihan, $heat] = $this->penyisihanDuaHeat([[1000, 1100, 1200], [1050, 1150, 1250]]);
        $final               = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'];

        // Halaman Final: pilihan Cara lolos, Menurut aturan lolos terpilih, aturannya disebut.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $final));
        $this->assertSame(1, $x->query('//*[@data-cara-isi-ulang]//input[@name="cara"][@value="aturan"][@checked]')->length);
        $this->assertStringContainsString('Dari Penyisihan (2 heat): juara tiap heat (Q) + 1 waktu terbaik berikutnya (q).', (string) $x->query('//*[@data-aturan-isi-ulang]')->item(0)?->textContent);

        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $final . '/isi-ulang', ['dari_babak' => (string) $penyisihan, 'jumlah_lolos' => '', 'cara' => 'aturan']);
        $hasil->assertRedirectTo(site_url('admin/hasil/babak/' . $final) . '#peserta');
        $this->assertStringContainsString('diisi ulang dari 2 Q + 1 q menurut aturan lolos Penyisihan', (string) session('pesan_jendela')['isi']);

        // Juara heat 1 (10,00), juara heat 2 (10,50), lalu waktu terbaik berikutnya 11,00 (heat 1).
        $harapan = [$heat[0][0], $heat[1][0], $heat[0][1]];
        sort($harapan);
        $this->assertSame($harapan, $this->atletBabak($final));
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::KOSONGKAN_BABAK)->like('ringkasan', 'diisi ulang dari 2 Q + 1 q menurut aturan lolos Penyisihan')->countAllResults());

        // Peringkat teratas tetap bisa dipilih.
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $final . '/isi-ulang', ['dari_babak' => (string) $penyisihan, 'jumlah_lolos' => '2', 'cara' => 'teratas']);
        $dua = [$heat[0][0], $heat[1][0]];
        sort($dua);
        $this->assertSame($dua, $this->atletBabak($final));
    }

    public function testIsiUlangDitolakBilaWaktuSamaDiBatasAtauHasilBelumLengkap(): void
    {
        // 11,00 di heat 1 dan heat 2 berebut satu tempat q.
        [$penyisihan, $heat] = $this->penyisihanDuaHeat([[1000, 1100, 1200], [1050, 1100, 1250]]);
        $final               = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'];
        $alamat              = 'admin/hasil/babak/' . $final . '/isi-ulang';

        $hasil = $this->kirimSebagaiAdmin($alamat, ['dari_babak' => (string) $penyisihan, 'cara' => 'aturan']);
        $this->assertGagalDialihkan($hasil, 'admin/hasil/babak/' . $final . '#isi-ulang');
        $galat = (array) session('galat_isi_ulang');
        $this->assertStringStartsWith('Prestasi sama di batas lolos: ', $galat['aturan'] ?? '');
        $this->assertStringContainsString('Susun babak berikut', $galat['aturan']);
        $this->assertSame([], $this->atletBabak($final));
        $this->assertSame(0, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::KOSONGKAN_BABAK)->countAllResults());

        // Galat tampil di kotak Cara lolos dengan pilihan tetap.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $final, ['galat_isi_ulang' => $galat, 'isian_isi_ulang' => ['dari_babak' => (string) $penyisihan, 'jumlah_lolos' => '', 'cara' => 'aturan']]));
        $this->assertSame(1, $x->query('//*[@data-cara-isi-ulang]//*[@data-galat-aturan]')->length);

        // Satu peserta belum punya hasil.
        $this->db->table('hasil')->where('babak_id', $penyisihan)->where('atlet_id', $heat[1][2])->update(['prestasi' => null]);
        $belum = (new HasilLomba())->isiUlangBabak($final, $penyisihan, null, true);
        $this->assertSame(['aturan' => '1 peserta Penyisihan belum punya hasil. Isi prestasi atau keterangannya (DNS, DNF, DQ) dulu.'], $belum['galat'] ?? null);
    }

    public function testTanpaAturanCocokDitolakDanPilihanTidakTampil(): void
    {
        [$penyisihan] = $this->penyisihanDuaHeat([[1000, 1100, 1200], [1050, 1150, 1250]]);
        $semi         = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Semi final', false, 'kosong')['id'];

        // Aturan uji hanya ke Final: Semi final tanpa pilihan Cara lolos.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $semi));
        $this->assertSame(0, $x->query('//*[@data-cara-isi-ulang]')->length);
        $this->assertSame(1, $x->query('//form[contains(@action, "/isi-ulang")]')->length);

        $galat = (new HasilLomba())->isiUlangBabak($semi, $penyisihan, null, true)['galat'] ?? [];
        $this->assertSame('Tidak ada aturan lolos dari Penyisihan (2 heat) ke Semi final untuk nomor ini. Pilih Peringkat teratas, atau tambah aturannya di Pengaturan > Aturan lolos.', $galat['aturan'] ?? null);
    }

    public function testTambahBabakMenurutAturanLolos(): void
    {
        [$penyisihan, $heat] = $this->penyisihanDuaHeat([[1000, 1100, 1200], [1050, 1150, 1250]]);
        $nomor               = $this->idInduk['lari60putra'];

        // Isian Menurut aturan lolos tampil dan terpilih; aturannya disebut.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor));
        $this->assertSame(1, $x->query('//input[@name="isi"][@value="aturan"][@checked]')->length);
        $this->assertStringContainsString('Dari Penyisihan (2 heat) ke Final: juara tiap heat (Q) + 1 waktu terbaik berikutnya (q).', (string) $x->query('//*[@data-aturan-tambah]')->item(0)?->textContent);

        // Semi final tidak punya aturan: ditolak dengan galat di isian.
        $semi = $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/babak', ['nama' => 'Semi final', 'isi' => 'aturan', 'dari_babak' => (string) $penyisihan]);
        $semi->assertRedirectTo(site_url('admin/hasil/nomor/' . $nomor) . '#tambah-babak');
        $this->assertArrayHasKey('aturan', (array) session('galat_babak'));
        $this->assertSame(1, $this->db->table('babak')->where('nomor_lomba_id', $nomor)->countAllResults());

        $final = $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/babak', ['nama' => 'Final', 'isi' => 'aturan', 'dari_babak' => (string) $penyisihan]);
        $id    = (int) $this->db->table('babak')->where('nomor_lomba_id', $nomor)->where('final', 1)->get()->getRow()->id;
        $final->assertRedirectTo(site_url('admin/hasil/babak/' . $id));
        $harapan = [$heat[0][0], $heat[1][0], $heat[0][1]];
        sort($harapan);
        $this->assertSame($harapan, $this->atletBabak($id));

        // Tanpa aturan lolos sama sekali: isian tidak tampil, bawaan Peringkat teratas.
        AturanLolos::simpan([]);
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor));
        $this->assertSame(0, $x->query('//input[@name="isi"][@value="aturan"]')->length);
        $this->assertSame(1, $x->query('//input[@name="isi"][@value="lolos"][@checked]')->length);
    }

    // ---------- Pembantu ----------

    /**
     * Penyisihan Lari 60 m putra 6 atlet dalam 2 heat berisi waktu
     * `$waktu[heat][urutan]` (seperseratus detik), disimpan lewat isian hasil
     * supaya peringkat gabungan dihitung sistem.
     *
     * @param list<list<int>> $waktu
     *
     * @return array{0: int, 1: list<list<int>>} id Penyisihan, atlet per heat urut waktu isian
     */
    private function penyisihanDuaHeat(array $waktu): array
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => ['lari60putra']]), range(1, 6));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $hasil      = new HasilLomba();
        $penyisihan = $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan', false, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($penyisihan, ['jumlah_seri' => 2]);

        $isian = [];
        $heat  = [];
        $ke    = [];

        foreach ($this->db->table('hasil')->select('id, atlet_id, seri, lintasan')->where('babak_id', $penyisihan)->orderBy('seri')->orderBy('id')->get()->getResultArray() as $h) {
            $s                = (int) $h['seri'] - 1;
            $i                = $ke[$s] = ($ke[$s] ?? -1) + 1;
            $heat[$s][$i]     = (int) $h['atlet_id'];
            $isian[$h['id']]  = ['prestasi' => number_format($waktu[$s][$i] / 100, 2, ',', ''), 'keterangan' => '', 'peringkat' => '', 'urutan_tiba' => '', 'lintasan' => (string) $h['lintasan']];
        }

        $this->assertSame([], $hasil->simpanHasil($penyisihan, $isian));

        return [$penyisihan, $heat];
    }

    /**
     * @return list<int> atlet babak, urut id
     */
    private function atletBabak(int $babakId): array
    {
        $id = array_map('intval', array_column($this->db->table('hasil')->select('atlet_id')->where('babak_id', $babakId)->get()->getResultArray(), 'atlet_id'));
        sort($id);

        return $id;
    }
}
