<?php

use App\Libraries\Hasil\Rekor;
use App\Libraries\Panel\HapusPendaftaran;
use App\Libraries\Panel\PendaftaranDipakaiLomba;
use App\Libraries\Panel\StatusPembayaran;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Pengaman pendaftaran Lunas yang sudah dipakai lomba (K396 butir 1–2,
 * `PendaftaranDipakaiLomba`): hasil, heat terkunci, BIB diambil; Hapus dan
 * Kembalikan ke Menunggu ditolak; hapus pendaftaran menghitung ulang rekor.
 * Nama dan NISN karangan.
 *
 * @internal
 */
final class PendaftaranDipakaiLombaTest extends UjiBasisData
{
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        setting('Acara.seri', 2);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testPendaftaranBelumDipakaiLombaTetapBoleh(): void
    {
        $p = $this->pendaftaranLunas();

        // Babak belum dikunci dan hasil masih kosong: belum dipakai lomba.
        $babak = $this->babak('lari60putra');
        $this->hasilAtlet($babak, $p['atlet'][0]);

        $info = (new PendaftaranDipakaiLomba())->periksa($p['id']);
        $this->assertSame(['atlet_hasil' => 0, 'regu_hasil' => 0, 'atlet_heat' => 0, 'regu_heat' => 0, 'bib_diambil' => false], $info);
        $this->assertFalse(PendaftaranDipakaiLomba::dipakai($info));

        $this->assertTrue((new StatusPembayaran())->kembaliMenunggu($p['id'])['berhasil']);
        $this->assertSame(2, (new HapusPendaftaran())->hapus($p['id'])['jumlah_atlet']);
    }

    public function testMenghitungHasilHeatTerkunciReguDanBibDiambil(): void
    {
        $p = $this->pendaftaranLunas(['atlet' => [$this->atletPanel(), $this->atletPanel(), $this->atletPanel(), ...$this->timPanel('kanga', 4)]]);
        $lain = $this->pendaftaranLunas(['sekolah' => ['nama' => 'SD KARANGAN LAIN', 'npsn' => '99999914']]);

        $final = $this->babak('lari60putra', true);
        $this->hasilAtlet($final, $p['atlet'][0], 950);
        $this->hasilAtlet($final, $p['atlet'][1], null, 'DNS');
        $this->hasilAtlet($final, $p['atlet'][2]);
        $this->hasilAtlet($final, $lain['atlet'][0], 990);

        $regu = $this->babak('kanga', true);
        $this->db->table('hasil')->insert(['babak_id' => $regu, 'pendaftaran_id' => $p['id'], 'regu' => 'A', 'prestasi' => 3000]);
        $this->db->table('daftar_ulang')->insert(['pendaftaran_id' => $p['id'], 'bib_diambil_pada' => '2026-12-12 07:00:00', 'petugas' => 'Admin Karangan']);

        $info = (new PendaftaranDipakaiLomba())->periksa($p['id']);
        $this->assertSame(['atlet_hasil' => 2, 'regu_hasil' => 1, 'atlet_heat' => 3, 'regu_heat' => 1, 'bib_diambil' => true], $info);
        $this->assertSame(
            '2 atlet sudah punya hasil, 1 regu sudah punya hasil, 3 atlet ada di heat terkunci, 1 regu ada di heat terkunci, dan BIB sudah diambil di daftar ulang',
            PendaftaranDipakaiLomba::alasan($info),
        );

        // Pendaftaran lain tidak ikut terhitung.
        $this->assertSame(['atlet_hasil' => 1, 'regu_hasil' => 0, 'atlet_heat' => 1, 'regu_heat' => 0, 'bib_diambil' => false], (new PendaftaranDipakaiLomba())->periksa($lain['id']));
    }

    public function testKembaliMenungguDanHapusDitolakBilaDipakaiLomba(): void
    {
        $p     = $this->pendaftaranLunas();
        $babak = $this->babak('lari60putra', true);
        $this->hasilAtlet($babak, $p['atlet'][0]);
        $this->hasilAtlet($babak, $p['atlet'][1]);

        $menunggu = (new StatusPembayaran())->kembaliMenunggu($p['id']);
        $this->assertFalse($menunggu['berhasil']);
        $this->assertSame('Status pendaftaran ini tidak bisa dikembalikan ke Menunggu karena sudah dipakai lomba: 2 atlet ada di heat terkunci. ' . PendaftaranDipakaiLomba::SARAN, $menunggu['pesan']);
        $this->assertSame(2, $menunggu['dipakai']['atlet_heat']);

        $hapus = (new HapusPendaftaran())->hapus($p['id']);
        $this->assertSame('Pendaftaran ini tidak bisa dihapus karena sudah dipakai lomba: 2 atlet ada di heat terkunci. ' . PendaftaranDipakaiLomba::SARAN, $hapus['ditolak']);

        $this->assertSame('lunas', $this->db->table('pendaftaran')->where('id', $p['id'])->get()->getRow()->status);
        $this->assertSame(2, $this->db->table('hasil')->where('babak_id', $babak)->countAllResults());
        $this->assertSame(0, $this->db->table('riwayat_admin')->whereIn('tindakan', ['menunggu', 'hapus'])->countAllResults());
        $this->assertSame(0, $this->db->transDepth);
    }

    public function testBibDiambilSajaSudahDipakaiLomba(): void
    {
        $p = $this->pendaftaranLunas();
        $this->db->table('daftar_ulang')->insert(['pendaftaran_id' => $p['id'], 'bib_diambil_pada' => '2026-12-12 07:00:00', 'petugas' => 'Admin Karangan']);

        $this->assertStringContainsString('BIB sudah diambil di daftar ulang', (string) (new StatusPembayaran())->kembaliMenunggu($p['id'])['pesan']);
        $this->assertArrayHasKey('ditolak', (new HapusPendaftaran())->hapus($p['id']));
        $this->assertSame(1, $this->db->table('pendaftaran')->where('id', $p['id'])->countAllResults());
    }

    public function testHapusPendaftaranMenghitungUlangRekor(): void
    {
        $nomor = $this->idInduk['lari60putra'];
        $a     = $this->pendaftaranLunas();
        $b     = $this->pendaftaranLunas(['sekolah' => ['nama' => 'SD KARANGAN LAIN', 'npsn' => '99999914']]);

        $final = $this->babak('lari60putra', false, true);
        $hasilA = $this->hasilAtlet($final, $a['atlet'][0], 900);
        $hasilB = $this->hasilAtlet($final, $b['atlet'][0], 950);
        $this->db->table('nomor_lomba')->where('id', $nomor)->update(['hasil_terbit_pada' => '2026-12-12 10:00:00']);

        $rekor = new Rekor();
        $rekor->perbarui($nomor);
        $this->assertSame([(string) $hasilA => '900'], $this->rekorDariHasil());

        // Pendaftaran Menunggu (misalnya dikembalikan sebelum pengaman ini ada) tetap boleh dihapus.
        $this->db->table('pendaftaran')->where('id', $a['id'])->update(['status' => 'menunggu']);
        $this->assertSame(2, (new HapusPendaftaran())->hapus($a['id'])['jumlah_atlet']);

        // Rekor kembali ke prestasi terbaik berikutnya.
        $this->assertSame([(string) $hasilB => '950'], $this->rekorDariHasil());
        $this->assertSame(0, $this->db->transDepth);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{id: int, id_pendaftaran: string, atlet: list<int>}
     */
    private function pendaftaranLunas(array $data = []): array
    {
        $p = $this->buatPendaftaranPanel($data);
        $this->assertTrue((new StatusPembayaran())->tandaiLunas($p['id'])['berhasil']);

        return $p;
    }

    private function babak(string $nomor, bool $dikunci = false, bool $final = false): int
    {
        $this->db->table('babak')->insert([
            'nomor_lomba_id'    => $this->idInduk[$nomor],
            'nama'              => $final ? 'Final' : 'Penyisihan',
            'final'             => $final ? 1 : 0,
            'seri_dikunci_pada' => $dikunci ? '2026-12-12 08:00:00' : null,
        ]);

        return (int) $this->db->insertID();
    }

    private function hasilAtlet(int $babak, int $atlet, ?int $prestasi = null, ?string $keterangan = null): int
    {
        $this->db->table('hasil')->insert(['babak_id' => $babak, 'atlet_id' => $atlet, 'prestasi' => $prestasi, 'keterangan' => $keterangan]);

        return (int) $this->db->insertID();
    }

    /**
     * @return array<string, string> hasil_id => prestasi
     */
    private function rekorDariHasil(): array
    {
        return array_column($this->db->table('rekor')->where('hasil_id IS NOT NULL', null, false)->get()->getResultArray(), 'prestasi', 'hasil_id');
    }
}
