<?php

use App\Libraries\Panel\Analitik;
use App\Libraries\Panel\AnalitikSaringan;
use App\Libraries\Panel\BibCadangan;
use App\Libraries\Panel\GabungPendaftaran;
use App\Libraries\Panel\PendaftaranSusulan;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Panel\UbahPendaftaran;
use App\Libraries\Pendaftaran\SimpanPendaftaran;
use App\Libraries\SesiAdmin;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Pendaftaran susulan buatan admin (F14-18, K258): pemeriksaan sama dengan
 * wizard, langsung Lunas tanpa biaya, nomor atlet baru tanpa BIB cadangan di
 * transaksi yang sama, Riwayat, tidak digabung, tidak dihitung di keuangan,
 * dan Ubah yang tetap Lunas.
 *
 * Data induk dari `PanelDataContoh` (KU 10 awalan 2). Semua nama dan NISN
 * karangan.
 *
 * @internal
 */
final class PendaftaranSusulanTest extends UjiBasisData
{
    use PanelDataContoh;

    private const HARI_INI = '2026-12-07';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->pakaiFolderFotoSementara();
        $_SESSION[SesiAdmin::KUNCI_ID]   = 1;
        $_SESSION[SesiAdmin::KUNCI_NAMA] = 'Admin Karangan';
    }

    protected function tearDown(): void
    {
        unset($_SESSION[SesiAdmin::KUNCI_ID], $_SESSION[SesiAdmin::KUNCI_NAMA]);
        $this->bersihkanBerkasPanel();
        $this->hapusFolderFotoSementara();
        parent::tearDown();
    }

    /**
     * Kiriman susulan SD KARANGAN MAJU (NPSN 99999911) dengan atlet KU 10.
     *
     * @param list<array<string, mixed>> $atlet dari `atletContoh()`
     *
     * @return array<string, mixed>
     */
    private function kiriman(array $atlet): array
    {
        $kiriman                = self::kirimanContoh();
        $kiriman['sekolah']     = ['jenjang' => 'A', 'kabupaten' => 'Kudus', 'npsn' => '99999911', 'nama' => ''];
        $kiriman['atlet']       = $atlet;
        $kiriman['kunci_kirim'] = bin2hex(random_bytes(16));

        $kiriman = self::kirimanUntukBasisData($kiriman, $this->idInduk);
        unset($kiriman['bukti_bayar']);

        return $kiriman;
    }

    /**
     * @param list<array<string, mixed>> $atlet
     *
     * @return array<string, mixed>
     */
    private function simpanSusulan(array $atlet): array
    {
        return (new SimpanPendaftaran())->simpanSusulan($this->kiriman($atlet), self::HARI_INI);
    }

    /**
     * @return array<string, mixed>
     */
    private function pendaftaran(int $id): array
    {
        return $this->db->table('pendaftaran')->where('id', $id)->get()->getRowArray();
    }

    /**
     * @return array<int, string|null> id atlet => nomor dada
     */
    private function nomorDada(int $pendaftaranId): array
    {
        return array_column($this->db->table('atlet')->where('pendaftaran_id', $pendaftaranId)->orderBy('id')->get()->getResultArray(), 'nomor_dada', 'id');
    }

    private function aturTerakhir(string $awalan, int $nomor): void
    {
        $this->db->table('awalan_nomor_dada')->where('awalan', $awalan)->update(['nomor_terakhir' => $nomor]);
    }

    // Simpan

    public function testLangsungLunasTanpaBiayaDenganNomorAtletDanRiwayat(): void
    {
        $hasil = $this->simpanSusulan([
            self::atletContoh('9955000001', [10, 12]),
            self::atletContoh('9955000002', [11], 'P', '2016-08-30', 'siti karangan'),
        ]);

        $this->assertSame([], $hasil['galat']);
        $id = $hasil['pendaftaran']['id'];
        $p  = $this->pendaftaran($id);

        $this->assertSame('lunas', $p['status']);
        $this->assertNotNull($p['waktu_lunas']);
        $this->assertSame(1, (int) $p['susulan']);
        $this->assertSame('Admin Karangan', $p['dibuat_oleh']);
        $this->assertSame([0, 0, 0], [(int) $p['subtotal_individu'], (int) $p['subtotal_beregu'], (int) $p['total']]);
        $this->assertSame('99999911', $p['npsn']);
        $this->assertSame(0, $this->db->table('bukti_bayar')->where('pendaftaran_id', $id)->countAllResults(), 'Tanpa bukti transfer.');
        $this->assertSame(0, (int) $this->db->query('SELECT COALESCE(SUM(an.biaya), 0) AS n FROM atlet_nomor an JOIN atlet a ON a.id = an.atlet_id WHERE a.pendaftaran_id = ?', [$id])->getRow()->n);

        $nomor = $this->nomorDada($id);
        $this->assertSame(['2001', '2002'], array_values($nomor));
        $this->assertSame($nomor, $hasil['nomor_dada']);
        $this->assertSame(0, (int) $hasil['rincian']['total']);

        $riwayat = $this->db->table('riwayat_admin')->where('pendaftaran_id', $id)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame(RiwayatAdmin::SUSULAN, $riwayat[0]['tindakan']);
        $this->assertSame('Admin Karangan', $riwayat[0]['nama_admin']);
        $this->assertStringContainsString('Pendaftaran susulan dibuat oleh Admin Karangan.', $riwayat[0]['ringkasan']);
        $this->assertStringContainsString('2 atlet mendapat nomor atlet (BIB) baru: 2001, 2002.', $riwayat[0]['ringkasan']);

        $this->assertSame([$id], array_column((new PendaftaranSusulan())->daftar(), 'id'));
        $this->assertSame(2, (new PendaftaranSusulan())->daftar()[0]['jumlah_atlet']);
    }

    public function testKirimUlangTidakMenyimpanDuaKali(): void
    {
        $kiriman = $this->kiriman([self::atletContoh('9955000011', [10])]);

        $pertama = (new SimpanPendaftaran())->simpanSusulan($kiriman, self::HARI_INI);
        $kedua   = (new SimpanPendaftaran())->simpanSusulan($kiriman, self::HARI_INI);

        $this->assertFalse($pertama['ulang']);
        $this->assertTrue($kedua['ulang']);
        $this->assertSame($pertama['pendaftaran']['id'], $kedua['pendaftaran']['id']);
        $this->assertSame(1, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testNomorSetelahNomorTerakhirDanCadanganTetapUtuh(): void
    {
        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2010'])]]);
        $this->assertSame(['2011', '2012'], (new BibCadangan())->tambah($this->idInduk['ku10'], 2)['nomor']);

        $hasil = $this->simpanSusulan([self::atletContoh('9955000021', [10])]);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(['2013'], array_values($this->nomorDada($hasil['pendaftaran']['id'])));

        $cadangan = $this->db->table('bib_cadangan')->orderBy('id')->get()->getResultArray();
        $this->assertSame(['2011', '2012'], array_column($cadangan, 'nomor_dada'));
        $this->assertSame([null, null], array_column($cadangan, 'dipakai_pada'), 'BIB cadangan tidak dipakai.');
        $this->assertSame([null, null], array_column($cadangan, 'atlet_id'));
        $this->assertSame(13, (int) $this->db->table('awalan_nomor_dada')->where('awalan', '2')->get()->getRow()->nomor_terakhir);
    }

    public function testAwalanPenuhTidakMenyimpanApaPun(): void
    {
        $this->aturTerakhir('2', 999);

        $hasil = $this->simpanSusulan([self::atletContoh('9955000031', [10])]);

        $this->assertNull($hasil['pendaftaran']);
        $this->assertSame(['simpan'], array_column($hasil['galat'], 'jalur'));
        $this->assertSame(SimpanPendaftaran::pesanSusulanPenuh(['KU 10']), $hasil['galat'][0]['pesan']);
        $this->assertSame(0, $this->db->table('pendaftaran')->countAllResults());
        $this->assertSame(0, $this->db->table('atlet')->countAllResults());
        $this->assertSame(0, $this->db->table('penanggung_jawab')->countAllResults());
        $this->assertSame(0, $this->db->table('riwayat_admin')->countAllResults());
        $this->assertSame([], $this->berkasFoto(), 'Foto penanggung jawab ikut dihapus.');
        $this->assertSame(999, (int) $this->db->table('awalan_nomor_dada')->where('awalan', '2')->get()->getRow()->nomor_terakhir);
    }

    // Pemeriksaan sama dengan wizard

    public function testUmurTidakSesuaiKelompokUmurDitolak(): void
    {
        $hasil = $this->simpanSusulan([self::atletContoh('9955000041', [10], 'L', '2008-01-01')]);

        $this->assertNull($hasil['pendaftaran']);
        $this->assertNotSame([], $hasil['galat']);
        $this->assertStringStartsWith('atlet.0', $hasil['galat'][0]['jalur']);
        $this->assertSame(0, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testNisnGandaDitolak(): void
    {
        $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nisn' => '9955000051'])]]);

        $hasil = $this->simpanSusulan([self::atletContoh('9955000051', [10])]);

        $this->assertNull($hasil['pendaftaran']);
        $this->assertSame('atlet.0.nisn', $hasil['galat'][0]['jalur']);
        $this->assertStringContainsString('9955000051', $hasil['galat'][0]['pesan']);
        $this->assertSame(1, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testBatasAtletPerNomorPerSekolahTetapBerlaku(): void
    {
        setting('Pendaftaran.atlet_per_nomor_maksimal', 1);
        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);

        $hasil = $this->simpanSusulan([self::atletContoh('9955000061', [10])]);

        $this->assertNull($hasil['pendaftaran']);
        $this->assertNotSame([], $hasil['galat']);
        $this->assertSame(1, $this->db->table('pendaftaran')->countAllResults());

        // Pratinjau formulir memakai pemeriksaan yang sama.
        $this->assertNotSame([], (new SimpanPendaftaran())->periksaSusulan($this->kiriman([self::atletContoh('9955000062', [10])]), self::HARI_INI)['galat']);
    }

    public function testReguDalamPendaftaranSusulan(): void
    {
        $atlet = [];

        foreach ([1, 2, 3, 4] as $n) {
            $atlet[] = self::atletContoh('995500007' . $n, [20]);
        }

        $hasil = $this->simpanSusulan($atlet);

        $this->assertSame([], $hasil['galat']);
        $id = $hasil['pendaftaran']['id'];

        $tim = $this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $id)->get()->getResultArray();
        $this->assertCount(1, $tim);
        $this->assertSame('A', $tim[0]['regu']);
        $this->assertSame(0, (int) $tim[0]['biaya_tim']);
        $this->assertSame(0, (int) $this->pendaftaran($id)['total']);

        $peran = $this->db->query('SELECT an.peran FROM atlet_nomor an JOIN atlet a ON a.id = an.atlet_id WHERE a.pendaftaran_id = ?', [$id])->getResultArray();
        $this->assertSame(['inti', 'inti', 'inti', 'inti'], array_column($peran, 'peran'));
        $this->assertSame(['2001', '2002', '2003', '2004'], array_values($this->nomorDada($id)));

        // Regu kelima: Regu A sudah penuh, jadi aturan regu tetap berlaku.
        $lagi = $this->simpanSusulan([self::atletContoh('9955000075', [20]) + ['regu' => [20 => ['regu' => 'A', 'peran' => 'inti']]]]);
        $this->assertNull($lagi['pendaftaran']);
        $this->assertNotSame([], $lagi['galat']);
    }

    // Tidak digabung

    public function testTidakDigabungKeDuaArah(): void
    {
        // Pendaftaran biasa Lunas lebih dulu, lalu susulan ber-NPSN sama.
        $lama    = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);
        $susulan = $this->simpanSusulan([self::atletContoh('9955000081', [12])]);
        $this->assertSame([], $susulan['galat']);
        $idSusulan = $susulan['pendaftaran']['id'];

        $this->assertNull((new GabungPendaftaran())->gabungNpsn('99999911'), 'Hanya satu pendaftaran biasa Lunas: tidak ada yang digabung.');

        // Pendaftaran biasa baru ber-NPSN sama ditandai Lunas: digabung ke pendaftaran biasa saja.
        $baru  = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nomor' => ['turbo']])]]);
        $lunas = (new StatusPembayaran())->tandaiLunas($baru['id']);
        $this->assertTrue($lunas['berhasil']);

        $sisa = array_column($this->db->table('pendaftaran')->orderBy('id')->get()->getResultArray(), null, 'id');
        $this->assertArrayHasKey($idSusulan, $sisa, 'Pendaftaran susulan tetap sendiri.');
        $this->assertSame($susulan['pendaftaran']['id_pendaftaran'], $sisa[$idSusulan]['id_pendaftaran']);
        $this->assertSame(1, $this->db->table('atlet')->where('pendaftaran_id', $idSusulan)->countAllResults());
        $this->assertSame(1, (int) $sisa[$idSusulan]['susulan']);
        $this->assertSame(0, (int) $sisa[$idSusulan]['total']);
        $this->assertCount(2, $sisa, 'Dua pendaftaran biasa digabung, susulan tidak.');
        $this->assertArrayHasKey($lama['id'], $sisa);

        // Susulan kedua ber-NPSN sama juga tidak digabung dengan susulan pertama.
        $kedua = $this->simpanSusulan([self::atletContoh('9955000082', [12])]);
        $this->assertSame([], $kedua['galat']);
        $this->assertNull((new GabungPendaftaran())->gabungNpsn('99999911'));
        $this->assertSame(3, $this->db->table('pendaftaran')->countAllResults());
    }

    public function testTidakBisaKembaliKeMenunggu(): void
    {
        $hasil = $this->simpanSusulan([self::atletContoh('9955000091', [10])]);
        $id    = $hasil['pendaftaran']['id'];

        $kembali = (new StatusPembayaran())->kembaliMenunggu($id);

        $this->assertFalse($kembali['berhasil']);
        $this->assertSame(StatusPembayaran::PESAN_SUSULAN_LUNAS, $kembali['pesan']);
        $this->assertSame('lunas', $this->pendaftaran($id)['status']);
    }

    // Keuangan

    public function testTidakDihitungDiKeuangan(): void
    {
        $biasa   = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);
        $susulan = $this->simpanSusulan([self::atletContoh('9955000101', [12])]);
        $this->assertSame([], $susulan['galat']);

        $ringkas = (new Rekap())->ringkasan();
        $this->assertSame(2, $ringkas['pendaftaran'], 'Pendaftaran susulan tetap dihitung sebagai pendaftaran.');
        $this->assertSame($biasa['total'], $ringkas['tagihan']);
        $this->assertSame($biasa['total'], $ringkas['lunas']);

        $keuangan = (new Rekap())->susun('keuangan');
        $this->assertSame([$biasa['id_pendaftaran']], array_column($keuangan['baris'], 'id_pendaftaran'));

        $angka = array_column((new Analitik($this->db, false))->data('keuangan', new AnalitikSaringan())['angka'], 'nilai', 'label');
        $this->assertSame($biasa['total'], $angka['Tagihan']);
        $this->assertSame($biasa['total'], $angka['Lunas']);
    }

    // Ubah

    public function testUbahMenambahAtletTetapLunasTanpaBiayaDanTanpaCadangan(): void
    {
        $hasil = $this->simpanSusulan([self::atletContoh('9955000111', [10])]);
        $id    = $hasil['pendaftaran']['id'];
        (new BibCadangan())->tambah($this->idInduk['ku10'], 1);   // 2002

        $isian   = (new UbahPendaftaran())->isian($id);
        $kiriman = [
            'sekolah'          => $isian['sekolah'],
            'penanggung_jawab' => $isian['penanggung_jawab'],
            'atlet'            => array_merge($isian['atlet'], [[
                'nama' => 'Budi Karangan Baru', 'nisn' => '9955000112', 'tanggal_lahir' => '2017-04-12', 'jenis_kelamin' => 'L',
                'nomor' => [$this->idInduk['frog']], 'regu' => [],
            ]]),
        ];

        $ubah = (new UbahPendaftaran())->simpan($id, $kiriman);

        $this->assertSame([], $ubah['galat']);
        $this->assertTrue($ubah['tersimpan']);
        $this->assertSame(0, $ubah['total']);

        $p = $this->pendaftaran($id);
        $this->assertSame('lunas', $p['status']);
        $this->assertSame(0, (int) $p['total']);
        $this->assertSame(['2001', '2003'], array_values($this->nomorDada($id)), 'Atlet baru mendapat nomor baru, bukan cadangan 2002.');
        $this->assertNull($this->db->table('bib_cadangan')->where('nomor_dada', '2002')->get()->getRow()->dipakai_pada);
    }
}
