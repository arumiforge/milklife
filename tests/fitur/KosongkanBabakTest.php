<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Kosongkan babak dan Isi ulang dari babak sebelumnya (F17-15, K341), serta
 * Centang semua di Peserta babak (F17-17): Semi final yang terlanjur diisi
 * juara tiap heat bisa dikosongkan lalu diisi peringkat gabungan terbaik
 * Penyisihan. Nama dan NISN karangan.
 *
 * @internal
 */
final class KosongkanBabakTest extends UjiBasisData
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

    public function testHalamanBabakPunyaPilihSemuaIsiUlangDanKosongkan(): void
    {
        [$penyisihan, $semi] = $this->semiTerlanjurTerisi();

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $semi));
        // Centang semua dan Kosongkan centang, tersembunyi sampai skrip jalan.
        $this->assertSame(1, $x->query('//form[contains(@action, "/peserta")]//*[@data-pilih-peserta][@hidden][.//button[@data-centang-peserta="semua"][normalize-space(.)="Centang semua"]][.//button[@data-centang-peserta="kosong"][normalize-space(.)="Kosongkan centang"]][.//*[@data-hitung-peserta]]')->length);
        // Isi ulang: babak asal hanya Penyisihan (babak sebelum Semi final).
        $isi = $x->query('//*[@id="isi-ulang"]//form[contains(@action, "/babak/' . $semi . '/isi-ulang")][@data-konfirmasi-jenis="bahaya"]');
        $this->assertSame(1, $isi->length);
        $this->assertSame(['Penyisihan (4 atlet)'], array_map(static fn (DOMNode $o): string => trim($o->textContent), iterator_to_array($x->query('.//select[@name="dari_babak"]/option', $isi->item(0)))));
        $this->assertSame((string) $penyisihan, $x->query('.//select[@name="dari_babak"]/option', $isi->item(0))->item(0)->getAttribute('value'));
        $this->assertSame(1, $x->query('//form[contains(@action, "/babak/' . $semi . '/kosongkan")][@data-konfirmasi-jenis="bahaya"]//button[normalize-space(.)="Kosongkan babak"]')->length);

        // Babak pertama: tanpa babak asal, hanya Kosongkan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $penyisihan));
        $this->assertSame(0, $x->query('//form[contains(@action, "/isi-ulang")]')->length);
        $this->assertSame(1, $x->query('//form[contains(@action, "/babak/' . $penyisihan . '/kosongkan")]')->length);
    }

    public function testIsiUlangMemakaiPeringkatGabunganTerbaik(): void
    {
        [$penyisihan, $semi, $tercepat] = $this->semiTerlanjurTerisi();

        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $semi . '/isi-ulang', ['dari_babak' => (string) $penyisihan, 'jumlah_lolos' => '2']);
        $hasil->assertRedirectTo(site_url('admin/hasil/babak/' . $semi) . '#peserta');
        $this->assertStringContainsString('2 peserta lama dikeluarkan, 2 peserta dimasukkan', (string) session('pesan_jendela')['isi']);

        // Dua tercepat semua heat, tanpa prestasi lama; heat dan kunci dibuka.
        $baris = $this->db->table('hasil')->select('atlet_id, prestasi, seri')->where('babak_id', $semi)->orderBy('atlet_id')->get()->getResultArray();
        $this->assertSame($tercepat, array_map('intval', array_column($baris, 'atlet_id')));
        $this->assertSame([null, null], array_column($baris, 'prestasi'));
        $this->assertSame([null, null], array_column($baris, 'seri'));
        $b = $this->db->table('babak')->where('id', $semi)->get()->getRowArray();
        $this->assertNull($b['seri_dikunci_pada']);
        $this->assertNull($b['jumlah_seri']);
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::KOSONGKAN_BABAK)->like('ringkasan', 'diisi ulang dari 2 peringkat teratas Penyisihan')->countAllResults());
        // Penyisihan tidak berubah.
        $this->assertSame(4, $this->db->table('hasil')->where('babak_id', $penyisihan)->where('prestasi IS NOT NULL')->countAllResults());
    }

    public function testIsiUlangSalahTidakMengubahApaPun(): void
    {
        [$penyisihan, $semi] = $this->semiTerlanjurTerisi();

        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $semi . '/isi-ulang', ['dari_babak' => (string) $penyisihan, 'jumlah_lolos' => '']);
        $this->assertGagalDialihkan($hasil, 'admin/hasil/babak/' . $semi . '#isi-ulang', 'Babak belum diisi ulang. Tulis berapa peringkat teratas yang lolos, misalnya 8.');
        $hasil->assertSessionHas('galat_isi_ulang', ['jumlah_lolos' => 'Tulis berapa peringkat teratas yang lolos, misalnya 8.']);

        // Babak asal sesudah atau sama dengan babak ini ditolak.
        $this->assertSame(['galat' => ['dari_babak' => 'Pilih babak asal peserta yang lolos.']], (new HasilLomba())->isiUlangBabak($semi, $semi, 2));
        $this->assertSame(['galat' => ['dari_babak' => 'Belum ada babak sebelum Penyisihan yang punya peserta.']], (new HasilLomba())->isiUlangBabak($penyisihan, $semi, 2));

        $this->assertSame(2, $this->db->table('hasil')->where('babak_id', $semi)->where('prestasi IS NOT NULL')->countAllResults());
        $this->assertNotNull($this->db->table('babak')->where('id', $semi)->get()->getRow()->seri_dikunci_pada);
        $this->assertSame(0, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::KOSONGKAN_BABAK)->countAllResults());
    }

    public function testKosongkanBabak(): void
    {
        [, $semi] = $this->semiTerlanjurTerisi();

        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $semi . '/kosongkan');
        $this->assertBerhasilDialihkan($hasil, 'admin/hasil/babak/' . $semi . '#peserta');
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $semi)->countAllResults());
        $b = $this->db->table('babak')->where('id', $semi)->get()->getRowArray();
        $this->assertSame('Semi final', $b['nama']);
        $this->assertNull($b['seri_dikunci_pada']);
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::KOSONGKAN_BABAK)->like('ringkasan', 'dikosongkan: 2 peserta dikeluarkan, 2 di antaranya sudah berhasil')->countAllResults());

        // Babak kosong tetap bisa diisi ulang, tanpa tombol Kosongkan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $semi));
        $this->assertSame(1, $x->query('//details[@id="peserta"][@open]//form[contains(@action, "/isi-ulang")][@data-konfirmasi-jenis="utama"]')->length);
        $this->assertSame(0, $x->query('//form[contains(@action, "/kosongkan")]')->length);
    }

    // ---------- Pembantu ----------

    /**
     * Penyisihan Lari 60 m putra 4 atlet dalam 2 heat berprestasi dengan
     * peringkat per heat lama, lalu Semi final yang terlanjur diisi juara
     * tiap heat, dibagi, berprestasi, dan dikunci.
     *
     * @return array{0: int, 1: int, 2: list<int>} id Penyisihan, id Semi final, atlet dua tercepat (urut id)
     */
    private function semiTerlanjurTerisi(): array
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => ['lari60putra']]), range(1, 4));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $hasil      = new HasilLomba();
        $seri       = new SeriLintasan();
        $nomor      = $this->idInduk['lari60putra'];
        $penyisihan = $hasil->tambahBabak($nomor, 'Penyisihan', false, 'semua')['id'];
        $seri->bagiOtomatis($penyisihan, ['jumlah_seri' => 2]);

        $heat = [];

        foreach ($this->db->table('hasil')->select('id, atlet_id, seri')->where('babak_id', $penyisihan)->orderBy('seri')->orderBy('id')->get()->getResultArray() as $h) {
            $heat[(int) $h['seri']][] = $h;
        }

        // Heat 1: 10,00 dan 11,00; heat 2: 12,00 dan 13,00.
        $prestasi = [[1000, 1100], [1200, 1300]];
        $juara    = [];

        foreach (array_values($heat) as $i => $daftar) {
            foreach ($daftar as $j => $h) {
                $this->db->table('hasil')->where('id', $h['id'])->update(['prestasi' => $prestasi[$i][$j], 'peringkat' => $j + 1]);
            }

            $juara[] = $daftar[0];
        }

        $tercepat = [(int) $heat[array_key_first($heat)][0]['atlet_id'], (int) $heat[array_key_first($heat)][1]['atlet_id']];
        sort($tercepat);

        $semi  = $hasil->tambahBabak($nomor, 'Semi final', false, 'kosong')['id'];
        $kunci = array_column(array_filter($hasil->hasilBabak($penyisihan, $hasil->babak($penyisihan)['nomor']), static fn (array $h): bool => in_array($h['id'], array_map('intval', array_column($juara, 'id')), true)), 'kunci');
        $hasil->aturPeserta($semi, $kunci);
        $seri->bagiOtomatis($semi, ['jumlah_seri' => 1]);
        $this->db->table('hasil')->where('babak_id', $semi)->update(['prestasi' => 1050]);
        $seri->kunci($semi, true);

        return [$penyisihan, $semi, $tercepat];
    }
}
