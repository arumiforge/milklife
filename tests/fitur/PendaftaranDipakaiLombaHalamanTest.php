<?php

use App\Libraries\Panel\PendaftaranDipakaiLomba;
use App\Libraries\Panel\StatusPembayaran;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Pengaman pendaftaran Lunas yang sudah dipakai lomba di panel (K396 butir
 * 1): tombol di rincian mati dengan alasannya, tindakan tunggal dan massal
 * ditolak server dengan alasan di jendela hasil massal (K322). Nama dan NISN
 * karangan.
 *
 * @internal
 */
final class PendaftaranDipakaiLombaHalamanTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testRincianMematikanTombolDanServerMenolak(): void
    {
        $p      = $this->pendaftaranDipakai();
        $alamat = 'admin/pendaftaran/' . $p['id'];

        $rincian = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $alasan  = $rincian->query('//*[@id="alasan-dipakai-lomba"]');
        $this->assertSame(1, $alasan->length);
        $this->assertStringContainsString('1 atlet sudah punya hasil', $alasan->item(0)->textContent);

        foreach (['menunggu', 'hapus'] as $tindakan) {
            $tombol = $rincian->query('//form[@action="' . site_url($alamat . '/' . $tindakan) . '"]//button[@type="submit"]');
            $this->assertSame(1, $tombol->length, $tindakan);
            $this->assertTrue($tombol->item(0)->hasAttribute('disabled'), $tindakan);
            $this->assertSame('alasan-dipakai-lomba', $tombol->item(0)->getAttribute('aria-describedby'));
        }

        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($alamat . '/menunggu'), $alamat);
        $this->assertStringContainsString('tidak bisa dikembalikan ke Menunggu karena sudah dipakai lomba: 1 atlet sudah punya hasil', (string) $_SESSION['pesan_galat']);

        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($alamat . '/hapus'), $alamat);
        $this->assertStringContainsString('tidak bisa dihapus karena sudah dipakai lomba', (string) $_SESSION['pesan_galat']);

        $this->seeInDatabase('pendaftaran', ['id' => $p['id'], 'status' => 'lunas']);
    }

    public function testRincianPendaftaranBelumDipakaiTombolTetapHidup(): void
    {
        $p = $this->buatPendaftaranPanel();
        (new StatusPembayaran())->tandaiLunas($p['id']);
        $alamat = 'admin/pendaftaran/' . $p['id'];

        $rincian = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame(0, $rincian->query('//*[@id="alasan-dipakai-lomba"]')->length);
        $this->assertSame(0, $rincian->query('//form[@action="' . site_url($alamat . '/hapus') . '"]//button[@disabled]')->length);
    }

    public function testMassalMencantumkanYangDitolakBesertaAlasannya(): void
    {
        $dipakai = $this->pendaftaranDipakai();
        $bebas   = $this->buatPendaftaranPanel(['sekolah' => ['nama' => 'SD KARANGAN JAYA', 'npsn' => '99999912']]);
        (new StatusPembayaran())->tandaiLunas($bebas['id']);

        foreach (['menunggu' => 'Status pembayaran dikembalikan', 'hapus' => 'Pendaftaran dihapus'] as $tindakan => $judul) {
            $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/massal', ['tindakan' => $tindakan, 'id' => [$dipakai['id'], $bebas['id']]]);
            $hasil->assertRedirectTo(site_url('admin/pendaftaran'));

            $jendela = $_SESSION['pesan_jendela'];
            $this->assertSame([$judul, 'peringatan'], [$jendela['judul'], $jendela['jenis']]);
            $this->assertSame([$dipakai['id_pendaftaran'] . ': sudah dipakai lomba (1 atlet sudah punya hasil)'], $jendela['rincian']);
            $this->assertSame(PendaftaranDipakaiLomba::SARAN, $jendela['catatan']);
        }

        $this->seeInDatabase('pendaftaran', ['id' => $dipakai['id'], 'status' => 'lunas']);
        $this->dontSeeInDatabase('pendaftaran', ['id' => $bebas['id']]);

        // Semua ditolak: galat dengan alasan dan saran.
        $hasil = $this->kirimSebagaiAdmin('admin/pendaftaran/massal', ['tindakan' => 'hapus', 'id' => [$dipakai['id']]]);
        $this->assertGagalDialihkan($hasil, 'admin/pendaftaran', '1 pendaftaran tidak diubah: ' . $dipakai['id_pendaftaran'] . ': sudah dipakai lomba (1 atlet sudah punya hasil). ' . PendaftaranDipakaiLomba::SARAN);
    }

    /**
     * Pendaftaran Lunas dengan satu atlet yang sudah punya hasil.
     *
     * @return array{id: int, id_pendaftaran: string, atlet: list<int>}
     */
    private function pendaftaranDipakai(): array
    {
        $p = $this->buatPendaftaranPanel();
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $this->db->table('babak')->insert(['nomor_lomba_id' => $this->idInduk['lari60putra'], 'nama' => 'Final', 'final' => 1]);
        $this->db->table('hasil')->insert(['babak_id' => (int) $this->db->insertID(), 'atlet_id' => $p['atlet'][0], 'prestasi' => 950]);

        return $p;
    }
}
