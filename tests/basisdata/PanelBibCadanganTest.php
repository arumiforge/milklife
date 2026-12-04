<?php

use App\Libraries\Panel\BibCadangan;
use App\Libraries\Panel\GantiAtlet;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Panel\UrutkanNomorDada;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\Mock\MockInputOutput;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * BIB cadangan per kelompok umur (F14-17, K256): pemesanan, pemakaian oleh
 * Lunas dan Ganti atlet, pelepasan, urutkan ulang, dan reset.
 *
 * Data induk dari `PanelDataContoh`: KU 10 awalan 2, KU 12 awalan 3, KU 15
 * awalan 4. Semua nama dan NISN karangan.
 *
 * @internal
 */
final class PanelBibCadanganTest extends UjiBasisData
{
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
    }

    protected function tearDown(): void
    {
        CLI::resetInputOutput();
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testPesanMelanjutkanNomorTerakhirDanMenaikkanPenghitung(): void
    {
        // Nomor tertinggi di atlet (2005) lebih besar dari penghitung awalan (3): lanjut dari 2005.
        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2005'])]]);
        $this->aturTerakhir('2', 3);

        $hasil = (new BibCadangan())->tambah($this->idInduk['ku10'], 3);

        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(['2006', '2007', '2008'], $hasil['nomor']);
        $this->assertSame('3 BIB cadangan KU 10 dipesan: 2006–2008.', $hasil['pesan']);
        $this->assertSame(8, $this->terakhir('2'));
        $this->assertSame(['2006', '2007', '2008'], $this->cadangan(false));

        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::BIB_CADANGAN)->get()->getRowArray();
        $this->assertSame(RiwayatAdmin::TANPA_ID, $riwayat['id_pendaftaran']);
        $this->assertSame($hasil['pesan'], $riwayat['ringkasan']);

        // Pesan lagi: setelah cadangan terakhir.
        $this->assertSame(['2009'], (new BibCadangan())->tambah($this->idInduk['ku10'], 1)['nomor']);

        // Atlet Lunas berikutnya di KU lain tidak terpengaruh.
        $ringkas = array_column((new BibCadangan())->ringkasan(), null, 'nama');
        $this->assertSame(['dipesan' => 4, 'dipakai' => 0, 'sisa' => 4, 'berikutnya' => '2010'], array_intersect_key($ringkas['KU 10'], array_flip(['dipesan', 'dipakai', 'sisa', 'berikutnya'])));
        $this->assertSame(0, $ringkas['KU 12']['dipesan']);
        $this->assertSame('3001', $ringkas['KU 12']['berikutnya']);
    }

    public function testPindahAwalanDanAwalanPenuhDitolak(): void
    {
        $this->db->table('awalan_nomor_dada')->insert(['kelompok_umur_id' => $this->idInduk['ku10'], 'awalan' => '7', 'urutan' => 2, 'nomor_terakhir' => 0]);
        $this->aturTerakhir('2', 998);

        $this->assertSame(['2999', '7001', '7002'], (new BibCadangan())->tambah($this->idInduk['ku10'], 3)['nomor']);
        $this->assertSame(999, $this->terakhir('2'));
        $this->assertSame(2, $this->terakhir('7'));

        // KU 12 hanya awalan 3 yang tinggal dua nomor: tidak ada yang dipesan.
        $this->aturTerakhir('3', 997);
        $hasil = (new BibCadangan())->tambah($this->idInduk['ku12'], 5);
        $this->assertFalse($hasil['berhasil']);
        $this->assertStringContainsString('hanya cukup untuk 2 nomor lagi', $hasil['pesan']);
        $this->assertSame(997, $this->terakhir('3'));
        $this->assertSame(0, $this->db->table('bib_cadangan')->where('kelompok_umur_id', $this->idInduk['ku12'])->countAllResults());

        $this->assertFalse((new BibCadangan())->tambah($this->idInduk['ku12'], 0)['berhasil'], 'Jumlah 0 ditolak.');
        $this->assertFalse((new BibCadangan())->tambah($this->idInduk['ku12'], BibCadangan::JUMLAH_MAKS + 1)['berhasil']);
        $this->assertFalse((new BibCadangan())->tambah(99999, 1)['berhasil'], 'KU tidak dikenal.');
    }

    public function testLunasBaruMemakaiCadanganTerkecilDuluLaluNomorBaru(): void
    {
        (new BibCadangan())->tambah($this->idInduk['ku10'], 2);   // 2001, 2002

        $p = $this->buatPendaftaranPanel(['atlet' => [
            $this->atletPanel(),
            $this->atletPanel(),
            $this->atletPanel(),
            $this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor' => ['lari60putraKu12']]),
        ]]);

        $hasil = (new StatusPembayaran())->tandaiLunas($p['id']);

        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(['2001', '2002', '2003', '3001'], array_values($this->nomorAtlet($p['atlet'])));
        $this->assertSame([], $this->cadangan(false));
        $this->assertSame(['2001', '2002'], $this->cadangan(true));
        $this->assertSame($p['atlet'][0], (int) $this->db->table('bib_cadangan')->where('nomor_dada', '2001')->get()->getRow()->atlet_id);
        $this->assertSame(3, $this->terakhir('2'));

        $riwayat = $this->db->table('riwayat_admin')->where('pendaftaran_id', $p['id'])->where('tindakan', RiwayatAdmin::LUNAS)->get()->getRow()->ringkasan;
        $this->assertStringContainsString('Nomor 2001, 2002 dari BIB cadangan.', $riwayat);
    }

    public function testBatalLunasKarenaAwalanLainPenuhMengembalikanCadangan(): void
    {
        (new BibCadangan())->tambah($this->idInduk['ku10'], 1);   // 2001
        $this->aturTerakhir('3', 999);

        $p = $this->buatPendaftaranPanel(['atlet' => [
            $this->atletPanel(),
            $this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor' => ['lari60putraKu12']]),
        ]]);

        $hasil = (new StatusPembayaran())->tandaiLunas($p['id']);

        $this->assertFalse($hasil['berhasil']);
        $this->assertSame([null, null], array_values($this->nomorAtlet($p['atlet'])));
        $this->assertSame(['2001'], $this->cadangan(false), 'Cadangan tetap belum dipakai.');
        $this->assertNull($this->db->table('bib_cadangan')->where('nomor_dada', '2001')->get()->getRow()->atlet_id);
    }

    public function testGantiAtletMemakaiCadanganDanTercatat(): void
    {
        $p = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);
        $this->aturTerakhir('2', 1);
        (new BibCadangan())->tambah($this->idInduk['ku10'], 2);   // 2002, 2003

        $hasil = (new GantiAtlet())->ganti($p['id'], $p['atlet'][0], ['nama' => 'Dewi Karangan', 'nisn' => '9900199001', 'tanggal_lahir' => '2017-09-09'], 'Cedera lutut', 'Admin Uji', '2026-12-01');

        $this->assertTrue($hasil['tersimpan']);
        $this->assertSame('2002', $hasil['nomor_dada']);
        $this->assertTrue($hasil['cadangan']);
        $this->assertSame(['2003'], $this->cadangan(false));
        $this->assertSame('2002', $this->db->table('atlet_diganti')->get()->getRow()->pengganti_nomor_dada);
        $this->assertStringContainsString('nomor atlet 2002 (BIB cadangan)', (string) $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::GANTI_ATLET)->get()->getRow()->ringkasan);

        // Pemakai cadangan diganti lagi: 2002 tetap dipakai (tidak dipakai ulang), pengganti berikutnya 2003, lalu nomor baru.
        $baru = (int) $this->db->table('atlet')->where('nisn', '9900199001')->get()->getRow()->id;
        $lagi = (new GantiAtlet())->ganti($p['id'], $baru, ['nama' => 'Rina Karangan', 'nisn' => '9900199002', 'tanggal_lahir' => '2017-10-10'], 'Sakit', 'Admin Uji', '2026-12-01');
        $this->assertSame('2003', $lagi['nomor_dada']);
        $this->assertSame(['2002', '2003'], $this->cadangan(true));
        $this->assertNull($this->db->table('bib_cadangan')->where('nomor_dada', '2002')->get()->getRow()->atlet_id, 'Atlet dihapus: atlet_id kosong, tetap dipakai.');

        $ketiga = (int) $this->db->table('atlet')->where('nisn', '9900199002')->get()->getRow()->id;
        $akhir  = (new GantiAtlet())->ganti($p['id'], $ketiga, ['nama' => 'Sari Karangan', 'nisn' => '9900199003', 'tanggal_lahir' => '2017-11-11'], 'Sakit', 'Admin Uji', '2026-12-01');
        $this->assertSame('2004', $akhir['nomor_dada']);
        $this->assertFalse($akhir['cadangan']);
    }

    public function testLepasHanyaYangBelumDipakaiDariNomorTerbesar(): void
    {
        (new BibCadangan())->tambah($this->idInduk['ku10'], 5);   // 2001–2005
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel()]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);          // memakai 2001

        $terlalu = (new BibCadangan())->lepas($this->idInduk['ku10'], 5);
        $this->assertFalse($terlalu['berhasil']);
        $this->assertStringContainsString('Hanya 4 BIB cadangan KU 10', $terlalu['pesan']);

        $hasil = (new BibCadangan())->lepas($this->idInduk['ku10'], 2);
        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(['2005', '2004'], $hasil['nomor']);
        $this->assertStringContainsString('dilepas: 2004–2005. Nomor terakhir awalan 2 kembali ke 2003.', $hasil['pesan']);
        $this->assertSame(['2002', '2003'], $this->cadangan(false));
        $this->assertSame(['2001'], $this->cadangan(true));
        $this->assertSame(3, $this->terakhir('2'));

        // Nomor terakhir sudah dipakai di tempat lain: penghitung tidak turun.
        $this->aturTerakhir('2', 9);
        $lagi = (new BibCadangan())->lepas($this->idInduk['ku10'], 2);
        $this->assertStringEndsWith('Nomor itu tidak dipakai lagi.', $lagi['pesan']);
        $this->assertSame(9, $this->terakhir('2'));

        $kosong = (new BibCadangan())->lepas($this->idInduk['ku10'], 1);
        $this->assertFalse($kosong['berhasil']);
        $this->assertStringContainsString('tidak ada yang bisa dilepas', $kosong['pesan']);
        $this->assertSame(['2001'], $this->cadangan(true), 'Cadangan yang dipakai tidak pernah dilepas.');
        $this->assertSame(2, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::BIB_CADANGAN)->like('ringkasan', 'dilepas')->countAllResults());
    }

    public function testUrutkanUlangMemesanUlangCadanganYangBelumDipakai(): void
    {
        $status = new StatusPembayaran();
        $b      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999912', 'nama' => 'SD KARANGAN B'], 'atlet' => [$this->atletPanel()], 'dibuat_pada' => '2026-11-02 08:00:00']);
        $a      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999911', 'nama' => 'SD KARANGAN A'], 'atlet' => [$this->atletPanel(), $this->atletPanel()]]);
        $status->tandaiLunas($b['id']);                           // 2001
        (new BibCadangan())->tambah($this->idInduk['ku10'], 2);   // 2002, 2003
        (new BibCadangan())->tambah($this->idInduk['ku15'], 1);   // 4001, KU tanpa atlet
        $this->aturTerakhir('2', 10);                             // penghitung tertinggal jauh di depan

        $hasil = (new UrutkanNomorDada())->urutkan('Admin Uji');

        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(3, $hasil['cadangan']);
        $this->assertSame(['2001'], array_values($this->nomorAtlet($b['atlet'])));
        $this->assertSame(['2002', '2003', '4001'], $this->cadangan(false), 'Dipesan ulang tepat setelah nomor terakhir yang baru.');
        $this->assertSame(3, $this->terakhir('2'));
        $this->assertStringContainsString('KU 10 2002–2003 (sebelumnya 2002–2003); KU 15 4001 (sebelumnya 4001)', (string) $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::BIB_CADANGAN)->orderBy('id', 'DESC')->get()->getRow()->ringkasan);

        // Setelah cadangan dipakai, urutkan ulang ditolak dan tidak ada yang berubah.
        $status->tandaiLunas($a['id']);                           // 2002, 2003 dari cadangan
        $this->assertSame(['2002', '2003'], array_values($this->nomorAtlet($a['atlet'])));
        $tolak = (new UrutkanNomorDada())->urutkan('Admin Uji');
        $this->assertFalse($tolak['berhasil']);
        $this->assertStringContainsString('2 BIB cadangan sudah dipakai atlet', (string) $tolak['pesan']);
        $this->assertSame(['2002', '2003'], array_values($this->nomorAtlet($a['atlet'])));
        $this->assertSame(['cadangan' => 3, 'cadangan_dipakai' => 2], array_intersect_key((new UrutkanNomorDada())->ringkasan(), ['cadangan' => 1, 'cadangan_dipakai' => 1]));
    }

    public function testResetMenghapusSemuaCadangan(): void
    {
        (new BibCadangan())->tambah($this->idInduk['ku10'], 2);
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel()]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $io = new MockInputOutput();
        CLI::setInputOutput($io);
        $io->setInputs(['RESET']);
        command('nomor-dada:reset');

        $this->assertStringContainsString('BIB cadangan yang dihapus: 2.', $io->getOutput());
        $this->assertSame(0, $this->db->table('bib_cadangan')->countAllResults());
        $this->assertSame(0, $this->terakhir('2'));
        $this->assertSame([null], array_values($this->nomorAtlet($p['atlet'])));
    }

    public function testRentangNomor(): void
    {
        $this->assertSame('2001–2003, 2005, 2999, 7001–7002', BibCadangan::rentang(['7002', '2002', '2001', '2003', '2005', '2999', '7001']));
        $this->assertSame('', BibCadangan::rentang([]));
    }

    private function aturTerakhir(string $awalan, int $urut): void
    {
        $this->db->table('awalan_nomor_dada')->where('awalan', $awalan)->update(['nomor_terakhir' => $urut]);
    }

    private function terakhir(string $awalan): int
    {
        return (int) $this->db->table('awalan_nomor_dada')->where('awalan', $awalan)->get()->getRow()->nomor_terakhir;
    }

    /**
     * @return list<string> nomor cadangan yang sudah dipakai (`true`) atau belum, urut nomor
     */
    private function cadangan(bool $dipakai): array
    {
        return array_column($this->db->table('bib_cadangan')->where('dipakai_pada ' . ($dipakai ? 'IS NOT NULL' : 'IS NULL'), null, false)->orderBy('nomor_dada')->get()->getResultArray(), 'nomor_dada');
    }

    /**
     * @param list<int> $atlet
     *
     * @return array<int, string|null>
     */
    private function nomorAtlet(array $atlet): array
    {
        $nomor = array_column($this->db->table('atlet')->select('id, nomor_dada')->whereIn('id', $atlet)->get()->getResultArray(), 'nomor_dada', 'id');

        return array_map(static fn (int $id): ?string => $nomor[$id] ?? null, array_combine($atlet, $atlet));
    }
}
