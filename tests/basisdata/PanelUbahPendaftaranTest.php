<?php

use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\Ubah\DataTersimpan;
use App\Libraries\Panel\UbahPendaftaran;
use App\Libraries\Pendaftaran\DataIndukPendaftaran;
use App\Libraries\Pendaftaran\FotoPenanggungJawab;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Ubah pendaftaran dari panel (`App\Libraries\Panel\UbahPendaftaran`, F6-04;
 * rancangan 6.9 dan 9; K32, K57, K59; asumsi 4 rencana Tahap 6).
 *
 * Data induk dan biaya dari `PanelDataContoh`: KU 10 Rp 150.000 per nomor
 * individu, Kanga's Escape beregu putra Rp 100.000 (inti 4, batas 6), awalan
 * nomor dada KU 10 = 2, KU 12 = 3.
 *
 * @internal
 */
final class PanelUbahPendaftaranTest extends UjiBasisData
{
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

    // ---------------------------------------------------------------
    // Pemeriksaan
    // ---------------------------------------------------------------

    public function testTanpaPerubahanTersimpanDenganNisnSendiri(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $this->kirimanDari($p['id']));

        $this->assertSame([], $hasil['galat']);
        $this->assertTrue($hasil['tersimpan']);
        $this->assertSame($p['total'], $hasil['total']);
        $this->assertSame($p['atlet'], $this->idAtlet($p['id']));
    }

    public function testNisnPendaftaranLainDitolak(): void
    {
        $a = $this->buatPendaftaranPanel(['foto' => true]);
        $b = $this->buatPendaftaranPanel(['foto' => true, 'sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN LAIN']]);

        $nisnA   = (string) $this->db->table('atlet')->where('id', $a['atlet'][0])->get()->getRow()->nisn;
        $kiriman = $this->kirimanDari($b['id']);
        $kiriman['atlet'][0]['nisn'] = $nisnA;

        $hasil = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

        $this->assertFalse($hasil['tersimpan']);
        $this->assertSame(['atlet.0.nisn'], array_column($hasil['galat'], 'jalur'));
        $this->assertStringContainsString("NISN {$nisnA} sudah terdaftar", $hasil['galat'][0]['pesan']);
    }

    public function testNisnBertukarAntarAtletSendiriDiterima(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel(), $this->atletPanel()]]);
        $kiriman = $this->kirimanDari($p['id']);
        [$kiriman['atlet'][0]['nisn'], $kiriman['atlet'][1]['nisn']] = [$kiriman['atlet'][1]['nisn'], $kiriman['atlet'][0]['nisn']];

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame($kiriman['atlet'][0]['nisn'], (string) $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRow()->nisn);
        $this->assertSame($kiriman['atlet'][1]['nisn'], (string) $this->db->table('atlet')->where('id', $p['atlet'][1])->get()->getRow()->nisn);
    }

    public function testIdBarisMilikPendaftaranLainDitolak(): void
    {
        $a = $this->buatPendaftaranPanel(['foto' => true]);
        $b = $this->buatPendaftaranPanel(['foto' => true, 'sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN LAIN']]);

        $kiriman                       = $this->kirimanDari($b['id']);
        $kiriman['atlet'][0]['id']     = $a['atlet'][0];
        $kiriman['penanggung_jawab'][0]['id'] = $a['penanggung_jawab'][0];

        $hasil = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

        $this->assertContains('atlet.0', array_column($hasil['galat'], 'jalur'));
        $this->assertContains('penanggung_jawab.0', array_column($hasil['galat'], 'jalur'));
        $this->assertSame(1, $this->db->table('atlet')->where('id', $a['atlet'][0])->where('pendaftaran_id', $a['id'])->countAllResults());
    }

    public function testBukaTutupDanKonfirmasiSusulanTidakBerlakuUntukAdmin(): void
    {
        setting('Pendaftaran.akhir', '2026-01-02 00:00:00');   // pendaftaran sudah tutup

        $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 4)]);
        $b = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 1), 'susulan' => ['kanga']]);

        $kiriman            = $this->kirimanDari($b['id']);
        $kiriman['atlet'][] = $this->atletBaru(['kanga']);

        $hasil = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertTrue($hasil['tersimpan']);
    }

    public function testBatasNomorIndividuDanPenanggungJawabTetapBerlaku(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['nomor'] = [$this->idInduk['lari60putra'], $this->idInduk['frog'], $this->idInduk['turbo']];
        $kiriman['penanggung_jawab']  = [];

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);
        $jalur = array_column($hasil['galat'], 'jalur');

        $this->assertContains('atlet.0.nomor', $jalur);
        $this->assertContains('penanggung_jawab', $jalur);
        $this->assertFalse($hasil['tersimpan']);
    }

    public function testKuotaMenghitungPendaftaranLainTanpaPendaftaranIni(): void
    {
        setting('Pendaftaran.atlet_per_nomor_maksimal', 2);

        $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel()]]);   // 1 atlet Lari 60 m putra
        $b = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel()]]);

        // Pendaftaran ini sendiri tidak dihitung dua kali: 1 + 1 = 2, masih boleh.
        $this->assertSame([], (new UbahPendaftaran())->periksa($b['id'], $this->kirimanDari($b['id']))['galat']);

        $kiriman            = $this->kirimanDari($b['id']);
        $kiriman['atlet'][] = $this->atletBaru(['lari60putra']);

        $hasil = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

        $this->assertSame(['individu.' . $this->idInduk['lari60putra']], array_column($hasil['galat'], 'jalur'));
    }

    public function testK98NomorYangSudahDitutupTetapBolehDipertahankan(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);   // putra: Lari 60 m + Frog Jump, putri: Lari 60 m
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['aktif' => 0]);

        // Hanya membetulkan nomor WA penanggung jawab.
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['penanggung_jawab'][0]['nomor_wa'] = '0812-1111-2222';

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertTrue($hasil['tersimpan']);
        $this->assertSame($p['total'], $hasil['total']);
        $this->assertArrayHasKey($this->idInduk['frog'], $this->biayaNomor($p['atlet'][0]));

        // Halaman ubah menyebut nama nomor yang sudah ditutup.
        $nonaktif = (new UbahPendaftaran())->nonaktifTerpakai($p['id']);
        $this->assertSame([$this->idInduk['frog']], array_keys($nonaktif['nomor_lomba']));
        $this->assertStringContainsString('Frog Jump', $nonaktif['nomor_lomba'][$this->idInduk['frog']]);
    }

    public function testK98NomorYangSudahDitutupTidakBisaDipilihAtletLainAtauAtletBaru(): void
    {
        $p = $this->buatPendaftaranPanel([
            'foto'  => true,
            'atlet' => [
                $this->atletPanel(['nomor' => ['lari60putra', 'frog']]),
                $this->atletPanel(['nisn' => '9900300002', 'nomor' => ['lari60putra']]),
            ],
        ]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['aktif' => 0]);

        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][1]['nomor'][] = $this->idInduk['frog'];
        $kiriman['atlet'][]             = $this->atletBaru(['frog'], '9988776650');

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertFalse($hasil['tersimpan']);
        $this->assertSame(['atlet.1.nomor', 'atlet.2.nomor'], array_column($hasil['galat'], 'jalur'));
        $this->assertStringContainsString('sudah tidak dibuka', $hasil['galat'][0]['pesan']);
    }

    public function testK98KelompokUmurYangSudahDitutupTetapDipakaiAtletTersimpan(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra']])]]);
        $this->db->table('kelompok_umur')->where('id', $this->idInduk['ku10'])->update(['aktif' => 0]);

        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['nama'] = 'BUDI KARANGAN DIBETULKAN';

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertTrue($hasil['tersimpan']);
        $atlet = $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRowArray();
        $this->assertSame('BUDI KARANGAN DIBETULKAN', $atlet['nama']);
        $this->assertSame($this->idInduk['ku10'], (int) $atlet['kelompok_umur_id']);

        // Atlet baru dengan tahun lahir yang sama tidak masuk kelompok umur yang ditutup.
        $kiriman            = $this->kirimanDari($p['id']);
        $kiriman['atlet'][] = $this->atletBaru(['lari60putra'], '9988776651');
        $hasil              = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertFalse($hasil['tersimpan']);
        $this->assertContains('atlet.1.tanggal_lahir', array_column($hasil['galat'], 'jalur'));
    }

    public function testPeriksaTidakMenulisApaPun(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][] = $this->atletBaru(['lari60putra']);

        $hasil = (new UbahPendaftaran())->periksa($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertFalse($hasil['tersimpan']);
        $this->assertSame($p['total'] + 150000, $hasil['total']);
        $this->assertSame(1, $hasil['atlet_baru']);
        $this->assertSame($p['atlet'], $this->idAtlet($p['id']));
        $this->assertSame($p['total'], $this->pendaftaran($p['id'])['total']);
    }

    public function testPendaftaranYangTidakAda(): void
    {
        $ubah = new UbahPendaftaran();

        $this->assertNull($ubah->isian(999));
        $this->assertNull($ubah->periksa(999, []));
        $this->assertNull($ubah->simpan(999, []));
    }

    // ---------------------------------------------------------------
    // Penjaga versi (F15-06, K270 butir 2)
    // ---------------------------------------------------------------

    public function testSidikSamaUntukDataYangSama(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel(), ...$this->timPanel('kanga', 4)]]);
        $sidik = $this->sidik($p['id']);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $sidik);
        $this->assertSame($sidik, $this->sidik($p['id']));
        $this->assertSame($sidik, (new UbahPendaftaran())->isian($p['id'])['versi']);

        // Simpan pertama merapikan nama data contoh (huruf kapital); sesudahnya simpan tanpa perubahan tidak mengubah sidik.
        $this->assertTrue((new UbahPendaftaran())->simpan($p['id'], $this->kirimanDari($p['id']))['tersimpan']);
        $sidik = $this->sidik($p['id']);
        $this->assertTrue((new UbahPendaftaran())->simpan($p['id'], $this->kirimanDari($p['id']))['tersimpan']);
        $this->assertSame($sidik, $this->sidik($p['id']));
    }

    public function testSidikBerubahBilaDataFormulirBerubah(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel(), ...$this->timPanel('kanga', 5)]]);
        $atlet = $p['atlet'][0];
        $tim   = $p['atlet'][5];
        $ubah  = [
            'nama atlet'        => fn () => $this->db->table('atlet')->where('id', $atlet)->update(['nama' => 'NAMA KARANGAN BARU']),
            'nomor lomba'       => fn () => $this->db->table('atlet_nomor')->where('atlet_id', $atlet)->update(['nomor_lomba_id' => $this->idInduk['turbo']]),
            'regu'              => fn () => $this->db->table('atlet_nomor')->where('atlet_id', $tim)->update(['peran' => 'inti']),
            'penanggung jawab'  => fn () => $this->db->table('penanggung_jawab')->where('pendaftaran_id', $p['id'])->update(['nomor_wa' => '6281299999999']),
            'foto'              => fn () => $this->db->table('penanggung_jawab')->where('pendaftaran_id', $p['id'])->update(['foto' => 'penanggung-jawab/lain.jpg']),
            'status'            => fn () => $this->db->table('pendaftaran')->where('id', $p['id'])->update(['status' => 'lunas']),
            'total'             => fn () => $this->db->table('pendaftaran')->where('id', $p['id'])->update(['total' => 1]),
            'sekolah'           => fn () => $this->db->table('pendaftaran')->where('id', $p['id'])->update(['nama_sekolah' => 'SD KARANGAN BARU']),
            'atlet baru'        => fn () => $this->db->table('atlet')->insert(['pendaftaran_id' => $p['id'], 'nama' => 'ATLET KARANGAN SUSULAN', 'nisn' => '0099999901', 'tanggal_lahir' => '2017-04-12', 'jenis_kelamin' => 'L', 'kelompok_umur_id' => $this->idInduk['ku10']]),
        ];

        foreach ($ubah as $apa => $lakukan) {
            $sebelum = $this->sidik($p['id']);
            $lakukan();
            $this->assertNotSame($sebelum, $this->sidik($p['id']), "Sidik berubah bila {$apa} berubah.");
        }
    }

    public function testSidikTidakBerubahOlehDaftarUlangNomorDadaDanWaktuUbah(): void
    {
        $p     = $this->buatPendaftaranPanel(['foto' => true]);
        $sidik = $this->sidik($p['id']);

        $this->db->table('atlet')->where('id', $p['atlet'][0])->update([
            'hadir_pada' => '2026-12-08 13:05:00', 'hadir_oleh' => 'Admin Karangan',
            'ikut'       => 1, 'ikut_pada' => '2026-12-08 13:06:00', 'ikut_oleh' => 'Admin Karangan',
            'nomor_dada' => '2001', 'diubah_pada' => '2026-12-08 13:06:00',
        ]);
        $this->db->table('pendaftaran')->where('id', $p['id'])->update(['diubah_pada' => '2026-12-08 13:06:00', 'waktu_lunas' => '2026-12-08 13:00:00']);

        $this->assertSame($sidik, $this->sidik($p['id']));
    }

    public function testVersiLamaDitolakTanpaMenyimpanApaPun(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['nama'] = 'NAMA DARI TAB KEDUA';

        // Tab pertama menyimpan lebih dulu.
        $pertama = $this->kirimanDari($p['id']);
        $pertama['atlet'][0]['nama'] = 'NAMA DARI TAB PERTAMA';
        $this->assertTrue((new UbahPendaftaran())->simpan($p['id'], $pertama)['tersimpan']);
        $riwayat = $this->db->table('riwayat_admin')->countAllResults();

        foreach (['periksa', 'simpan'] as $cara) {
            $hasil = (new UbahPendaftaran())->{$cara}($p['id'], $kiriman);

            $this->assertFalse($hasil['tersimpan']);
            $this->assertSame('simpan', $hasil['galat'][0]['jalur']);
            $this->assertStringStartsWith('Pendaftaran ini sudah diubah sejak halaman ini dibuka', $hasil['galat'][0]['pesan']);
            $this->assertStringEndsWith('Muat ulang halaman untuk melihat data terbaru, lalu ubah lagi.', $hasil['galat'][0]['pesan']);
        }

        $this->assertSame('NAMA DARI TAB PERTAMA', (string) $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRow()->nama);
        $this->assertSame($riwayat, $this->db->table('riwayat_admin')->countAllResults());

        // Versi kosong (tab lama tanpa isian versi) juga ditolak; tanpa kunci versi tidak diperiksa.
        $kosong = ['versi' => ''] + $this->kirimanDari($p['id']);
        $this->assertFalse((new UbahPendaftaran())->simpan($p['id'], $kosong)['tersimpan']);
        unset($kosong['versi']);
        $this->assertTrue((new UbahPendaftaran())->simpan($p['id'], $kosong)['tersimpan']);
    }

    public function testVersiDariJalurLainIkutTerjaga(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);

        // Seperti Tandai Lunas oleh admin lain.
        $this->db->table('pendaftaran')->where('id', $p['id'])->update(['status' => 'lunas']);

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman, setujuMenunggu: true);

        $this->assertFalse($hasil['tersimpan']);
        $this->assertSame('lunas', $this->pendaftaran($p['id'])['status']);
    }

    public function testPesanVersiMenyebutAdminDariRiwayatTerakhir(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);
        $tanpa   = 'Pendaftaran ini sudah diubah sejak halaman ini dibuka. Muat ulang halaman untuk melihat data terbaru, lalu ubah lagi.';

        // Tanpa Riwayat: keterangan dalam kurung dihilangkan.
        $this->db->table('atlet')->where('id', $p['atlet'][0])->update(['nama' => 'NAMA KARANGAN BARU']);
        $this->assertSame($tanpa, (new UbahPendaftaran())->simpan($p['id'], $kiriman)['galat'][0]['pesan']);

        (new RiwayatAdmin($this->db, ['id' => null, 'nama' => 'Admin Karangan']))->catat($p['id'], $p['id_pendaftaran'], RiwayatAdmin::UBAH, 'Ubah.');
        // Daftar ulang sesudahnya tidak mengubah data formulir, jadi dilewati.
        (new RiwayatAdmin($this->db, ['id' => null, 'nama' => 'Petugas Daftar Ulang']))->catat($p['id'], $p['id_pendaftaran'], RiwayatAdmin::DAFTAR_ULANG, 'Ofisial hadir.');
        $baris = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UBAH)->get()->getRowArray();

        $this->assertSame(
            'Pendaftaran ini sudah diubah sejak halaman ini dibuka (oleh Admin Karangan pukul ' . jam_id((string) $baris['dibuat_pada']) . ' WIB). Muat ulang halaman untuk melihat data terbaru, lalu ubah lagi.',
            (new UbahPendaftaran())->periksa($p['id'], $kiriman)['galat'][0]['pesan'],
        );

        // Riwayat dari hari lain ditambah tanggal.
        $this->db->table('riwayat_admin')->where('id', $baris['id'])->update(['dibuat_pada' => '2026-01-05 13:30:00']);
        $this->assertStringContainsString('(oleh Admin Karangan pada 5 Januari 2026 pukul 13.30 WIB)', (new UbahPendaftaran())->simpan($p['id'], $kiriman)['galat'][0]['pesan']);
    }

    // ---------------------------------------------------------------
    // Hapus eksplisit dan kiriman ramping (F15-05, K270)
    // ---------------------------------------------------------------

    public function testAtletAtauOfisialTersimpanYangTidakTerkirimDitolakDanDataUtuh(): void
    {
        $p = $this->buatPendaftaranPanel([
            'foto'             => true,
            'penanggung_jawab' => [['nama' => 'Ibu Karangan', 'nomor_wa' => '6281200000001'], ['nama' => 'Bapak Karangan', 'nomor_wa' => '6281200000002']],
        ]);
        $nomorAwal = $this->db->table('atlet_nomor')->whereIn('atlet_id', $p['atlet'])->countAllResults();
        $kiriman   = $this->kirimanDari($p['id']);
        $hilang    = $kiriman['atlet'][1]['nama'];

        // Seperti kiriman terpotong: atlet terakhir dan ofisial kedua tidak ikut, tanpa daftar hapus.
        array_pop($kiriman['atlet']);
        array_pop($kiriman['penanggung_jawab']);

        foreach (['periksa', 'simpan'] as $cara) {
            $hasil = (new UbahPendaftaran())->{$cara}($p['id'], $kiriman);

            $this->assertFalse($hasil['tersimpan']);
            $this->assertSame([
                ['jalur' => 'penanggung_jawab', 'pesan' => 'Data Bapak Karangan tidak ikut terkirim. Muat ulang halaman, lalu ubah lagi.'],
                ['jalur' => 'atlet', 'pesan' => "Data {$hilang} tidak ikut terkirim. Muat ulang halaman, lalu ubah lagi."],
            ], $hasil['galat']);
        }

        $this->assertSame($p['atlet'], $this->idAtlet($p['id']));
        $this->assertSame($p['penanggung_jawab'], array_map('intval', array_column($this->db->table('penanggung_jawab')->select('id')->where('pendaftaran_id', $p['id'])->orderBy('id')->get()->getResultArray(), 'id')));
        $this->assertSame($nomorAwal, $this->db->table('atlet_nomor')->whereIn('atlet_id', $p['atlet'])->countAllResults());
        $this->assertSame($p['total'], $this->pendaftaran($p['id'])['total']);
        $this->assertSame(0, $this->db->table('riwayat_admin')->countAllResults());
    }

    public function testHapusAtletMenghapusAtletNomorDadaDanReguSepertiSebelumnya(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas', 'atlet' => [$this->atletPanel(), ...$this->timPanel('kanga', 5)]]);
        $this->beriNomor($p['atlet'], ['2001', '2002', '2003', '2004', '2005', '2006']);
        $cadangan = $p['atlet'][5];
        $nama     = (string) $this->db->table('atlet')->where('id', $cadangan)->get()->getRow()->nama;

        $hasil = (new UbahPendaftaran())->simpan(
            $p['id'],
            $this->kirimanDari($p['id'], static fn (array $a): bool => $a['id'] !== $cadangan),
            setujuMenunggu: true,
        );

        $this->assertSame([], $hasil['galat']);
        $this->assertTrue($hasil['tersimpan']);
        $this->assertSame([$cadangan => $nama], $hasil['atlet_dihapus']);
        $this->assertSame(array_slice($p['atlet'], 0, 5), $this->idAtlet($p['id']));
        $this->assertSame(0, $this->db->table('atlet_nomor')->where('atlet_id', $cadangan)->countAllResults(), 'Nomor lomba dan regunya ikut terhapus.');
        $this->assertSame(0, $this->db->table('atlet')->where('nomor_dada', '2006')->countAllResults(), 'Nomor atlet (BIB) ikut terhapus.');
        $this->assertSame(4, $this->db->table('atlet_nomor')->where('nomor_lomba_id', $this->idInduk['kanga'])->whereIn('atlet_id', $p['atlet'])->countAllResults());
        $this->assertSame(1, $this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $p['id'])->countAllResults(), 'Regu dengan anggota lain tetap ada.');
        $this->assertStringContainsString('Atlet dihapus: ' . $nama, (string) $this->db->table('riwayat_admin')->get()->getRow()->ringkasan);
    }

    public function testHapusOfisialMenghapusFotonya(): void
    {
        $p = $this->buatPendaftaranPanel([
            'foto'             => true,
            'penanggung_jawab' => [['nama' => 'Ibu Karangan', 'nomor_wa' => '6281200000001'], ['nama' => 'Bapak Karangan', 'nomor_wa' => '6281200000002']],
        ]);
        $foto    = (string) $this->db->table('penanggung_jawab')->where('id', $p['penanggung_jawab'][1])->get()->getRow()->foto;
        $kiriman = $this->kirimanDari($p['id']);
        array_pop($kiriman['penanggung_jawab']);
        $kiriman[UbahPendaftaran::KUNCI_HAPUS_PJ] = [(string) $p['penanggung_jawab'][1]];

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame([$p['penanggung_jawab'][1] => 'Bapak Karangan'], $hasil['pj_dihapus']);
        $this->assertSame(1, $this->db->table('penanggung_jawab')->where('pendaftaran_id', $p['id'])->countAllResults());
        $this->assertFileDoesNotExist((string) (new FotoPenanggungJawab())->jalurPenuh($foto));
    }

    public function testDaftarHapusDenganIdAsingGandaAtauIkutTerkirimDitolak(): void
    {
        $a = $this->buatPendaftaranPanel(['foto' => true]);
        $b = $this->buatPendaftaranPanel(['foto' => true, 'sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN LAIN']]);

        $tanpaPutri = $this->kirimanDari($b['id']);
        $putri      = array_pop($tanpaPutri['atlet']);
        $nama       = $putri['nama'];

        $kasus = [
            'id milik pendaftaran lain' => [$tanpaPutri, [$b['atlet'][1], $a['atlet'][0]], 'Data yang akan dihapus tidak dikenal. Muat ulang halaman, lalu ubah lagi.'],
            'bukan angka'               => [$tanpaPutri, [$b['atlet'][1], 'x'], 'Data yang akan dihapus tidak dikenal. Muat ulang halaman, lalu ubah lagi.'],
            'tercatat dua kali'         => [$tanpaPutri, [$b['atlet'][1], (string) $b['atlet'][1]], "Data {$nama} tercatat dua kali untuk dihapus. Muat ulang halaman, lalu ubah lagi."],
            'ikut terkirim'             => [$this->kirimanDari($b['id']), [$b['atlet'][1]], "Data {$nama} ikut terkirim, padahal akan dihapus. Muat ulang halaman, lalu ubah lagi."],
        ];

        foreach ($kasus as $sebab => [$kiriman, $hapus, $pesan]) {
            $kiriman[UbahPendaftaran::KUNCI_HAPUS_ATLET] = $hapus;

            $hasil = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

            $this->assertFalse($hasil['tersimpan'], $sebab);
            $this->assertSame([['jalur' => UbahPendaftaran::KUNCI_HAPUS_ATLET, 'pesan' => $pesan]], $hasil['galat'], $sebab);
        }

        $kiriman                                  = $this->kirimanDari($b['id']);
        $kiriman[UbahPendaftaran::KUNCI_HAPUS_PJ] = [$a['penanggung_jawab'][0]];
        $this->assertSame([UbahPendaftaran::KUNCI_HAPUS_PJ], array_column((new UbahPendaftaran())->simpan($b['id'], $kiriman)['galat'], 'jalur'));

        $this->assertSame($a['atlet'], $this->idAtlet($a['id']));
        $this->assertSame($b['atlet'], $this->idAtlet($b['id']));
        $this->assertSame(1, $this->db->table('penanggung_jawab')->where('pendaftaran_id', $a['id'])->countAllResults());
    }

    public function testKalimatKonfirmasiMenyebutNamaYangDihapusSebelumKalimatLain(): void
    {
        $p = $this->buatPendaftaranPanel([
            'foto'             => true,
            'atlet'            => [$this->atletPanel(), $this->atletPanel(['nama' => 'SITI KARANGAN']), $this->atletPanel(['nama' => 'BUDI CONTOH'])],
            'penanggung_jawab' => [['nama' => 'Ibu Karangan', 'nomor_wa' => '6281200000001'], ['nama' => 'Bapak Karangan', 'nomor_wa' => '6281200000002']],
        ]);
        $kiriman = $this->kirimanDari($p['id'], static fn (array $a): bool => $a['id'] === $p['atlet'][0]);
        array_pop($kiriman['penanggung_jawab']);
        $kiriman[UbahPendaftaran::KUNCI_HAPUS_PJ] = [$p['penanggung_jawab'][1]];

        $hasil = (new UbahPendaftaran())->periksa($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(
            '2 atlet akan dihapus: SITI KARANGAN, BUDI CONTOH. 1 ofisial akan dihapus: Bapak Karangan. '
            . 'Perubahan pendaftaran ' . $p['id_pendaftaran'] . ' akan disimpan. Total berubah dari Rp 450.000 menjadi Rp 150.000.',
            UbahPendaftaran::kalimatKonfirmasi($hasil),
        );

        // K32: kalimat hapus tetap paling depan.
        $this->db->table('pendaftaran')->where('id', $p['id'])->update(['status' => 'lunas']);
        $kiriman[UbahPendaftaran::KUNCI_VERSI] = $this->sidik($p['id']);   // halaman dimuat ulang (F15-06)
        $hasil = (new UbahPendaftaran())->periksa($p['id'], $kiriman);

        $this->assertTrue($hasil['kembali_menunggu']);
        $this->assertStringStartsWith('2 atlet akan dihapus: SITI KARANGAN, BUDI CONTOH. 1 ofisial akan dihapus: Bapak Karangan. Pendaftaran ini sudah Lunas', UbahPendaftaran::kalimatKonfirmasi($hasil));
        $this->assertSame(3, $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->countAllResults(), 'Pratinjau tidak menghapus apa pun.');
    }

    public function testIsianReguNomorYangTidakDipilihDiabaikan(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);
        // Atlet putra tanpa Kanga's Escape, tetapi isian regunya terkirim (misalnya tanpa skrip).
        $kiriman['atlet'][0]['regu'] = [$this->idInduk['kanga'] => ['regu' => 'ZZZ', 'peran' => 'bukan-peran']];

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame($p['total'], $hasil['total']);
        $this->assertSame(0, $this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $p['id'])->countAllResults());
        $this->assertSame(0, $this->db->table('atlet_nomor')->where('atlet_id', $p['atlet'][0])->where('regu IS NOT NULL')->countAllResults());
        $this->assertSame([], (new UbahPendaftaran())->isian($p['id'])['atlet'][0]['regu']);
    }

    // ---------------------------------------------------------------
    // Biaya
    // ---------------------------------------------------------------

    public function testBarisTetapMempertahankanBiayaTersimpanDanBarisBaruTarifSekarang(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true]);   // putra: Lari 60 m + Frog Jump, putri: Lari 60 m = 450.000
        $this->db->table('kelompok_umur')->where('id', $this->idInduk['ku10'])->update(['biaya_individu' => 200000]);

        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['nomor'] = [$this->idInduk['lari60putra'], $this->idInduk['turbo']];   // Frog Jump → Turbo Throw

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(150000 + 200000 + 150000, $hasil['subtotal_individu']);
        $this->assertSame(500000, $this->pendaftaran($p['id'])['total']);
        $this->assertSame(
            [$this->idInduk['lari60putra'] => 150000, $this->idInduk['turbo'] => 200000],
            $this->biayaNomor($p['atlet'][0]),
        );
    }

    public function testTimBaruMemakaiTarifSekarangDanTimDihapusIkutHilang(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel()]]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['kanga'])->update(['biaya_beregu' => 120000]);

        $kiriman = $this->kirimanDari($p['id']);

        for ($i = 0; $i < 4; $i++) {
            $kiriman['atlet'][] = $this->atletBaru(['kanga'], peran: 'inti');
        }

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(120000, $hasil['subtotal_beregu']);
        $this->assertSame(150000 + 120000, $this->pendaftaran($p['id'])['total']);

        // Tim dihapus lagi: semua anggota baru dihapus.
        $hasil = (new UbahPendaftaran())->simpan($p['id'], $this->kirimanDari($p['id'], static fn (array $a): bool => ! in_array(self::$idKanga, $a['nomor'], true)));

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(0, $hasil['subtotal_beregu']);
        $this->assertSame(0, $this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $p['id'])->countAllResults());
        $this->assertSame(1, $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->countAllResults());
    }

    public function testTimSusulanTetapTanpaBiayaTim(): void
    {
        $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 4)]);
        $b = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 1), 'susulan' => ['kanga']]);

        $kiriman            = $this->kirimanDari($b['id']);
        $kiriman['atlet'][] = $this->atletBaru(['kanga']);

        $hasil = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(0, $hasil['total']);
        $this->assertSame(0, (int) $this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $b['id'])->get()->getRow()->biaya_tim);

        // Batas anggota dihitung bersama tim pendaftaran pertama: 4 + 2 + 1 > 6.
        $kiriman            = $this->kirimanDari($b['id']);
        $kiriman['atlet'][] = $this->atletBaru(['kanga']);
        $hasil              = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

        $this->assertSame(['beregu.' . $this->idInduk['kanga'] . ':A'], array_column($hasil['galat'], 'jalur'));
    }

    public function testTimSusulanBaruTanpaBiayaTanpaKonfirmasi(): void
    {
        $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 4)]);
        $b = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => [$this->atletPanel()]]);

        $kiriman = $this->kirimanDari($b['id']);
        $kiriman['atlet'][0]['nomor'][] = $this->idInduk['kanga'];
        $kiriman['atlet'][0]['regu'][$this->idInduk['kanga']] = ['regu' => 'A', 'peran' => 'cadangan'];

        $hasil = (new UbahPendaftaran())->simpan($b['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(0, $hasil['subtotal_beregu']);
        $this->assertSame(0, (int) $this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $b['id'])->get()->getRow()->biaya_tim);
    }

    // ---------------------------------------------------------------
    // Regu (K105)
    // ---------------------------------------------------------------

    public function testAdminMengubahReguDanPeran(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 5)]);

        // Tukar inti: atlet ke-5 (cadangan) menjadi inti, atlet ke-1 menjadi cadangan.
        $kiriman = $this->kirimanDari($p['id']);
        $kanga   = $this->idInduk['kanga'];
        $this->assertSame('cadangan', $kiriman['atlet'][4]['regu'][$kanga]['peran']);
        $kiriman['atlet'][4]['regu'][$kanga]['peran'] = 'inti';
        $kiriman['atlet'][0]['regu'][$kanga]['peran'] = 'cadangan';

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);
        $this->assertSame([], $hasil['galat']);
        $this->assertSame(100000, $hasil['total']);

        $peran = array_column($this->db->table('atlet_nomor')->select('atlet_id, peran')->whereIn('atlet_id', $p['atlet'])->orderBy('atlet_id')->get()->getResultArray(), 'peran');
        $this->assertSame(['cadangan', 'inti', 'inti', 'inti', 'inti'], $peran);
    }

    public function testAdminBolehMenyimpanReguTersimpanYangKurangInti(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 4)]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['regu'][$this->idInduk['kanga']]['peran'] = 'cadangan';

        $this->assertSame([], (new UbahPendaftaran())->simpan($p['id'], $kiriman)['galat']);

        // Inti lebih dari jumlah inti tetap ditolak.
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][] = $this->atletBaru(['kanga'], peran: 'inti');
        $kiriman['atlet'][] = $this->atletBaru(['kanga'], peran: 'inti');

        $this->assertSame(['beregu.' . $this->idInduk['kanga'] . ':A'], array_column((new UbahPendaftaran())->simpan($p['id'], $kiriman)['galat'], 'jalur'));
    }

    public function testAdminMenambahReguBaruHarusLengkapDanDitagih(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true, 'atlet' => $this->timPanel('kanga', 4)]);
        $kiriman = $this->kirimanDari($p['id']);

        for ($i = 0; $i < 3; $i++) {
            $kiriman['atlet'][] = $this->atletBaru(['kanga'], peran: 'inti', regu: 'B');
        }

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);
        $this->assertSame(['beregu.' . $this->idInduk['kanga'] . ':B'], array_column($hasil['galat'], 'jalur'));

        $kiriman['atlet'][] = $this->atletBaru(['kanga'], peran: 'inti', regu: 'B');
        $hasil              = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(200000, $hasil['total']);
        $this->assertSame(['A', 'B'], array_column($this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $p['id'])->orderBy('regu')->get()->getResultArray(), 'regu'));
    }

    // ---------------------------------------------------------------
    // Status dan nomor dada (K32, K59)
    // ---------------------------------------------------------------

    public function testK32TotalNaikMembutuhkanPersetujuanLaluKembaliMenunggu(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['nomor'][] = $this->idInduk['frog'];

        $tolak = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertTrue($tolak['perlu_setuju']);
        $this->assertFalse($tolak['tersimpan']);
        $this->assertSame(['setuju_menunggu'], array_column($tolak['galat'], 'jalur'));
        $this->assertStringContainsString('dari Rp 150.000 menjadi Rp 300.000', $tolak['galat'][0]['pesan']);
        $this->assertSame('lunas', $this->pendaftaran($p['id'])['status']);
        $this->assertSame(150000, $this->pendaftaran($p['id'])['total']);

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman, setujuMenunggu: true);

        $this->assertTrue($hasil['tersimpan']);
        $this->assertTrue($hasil['kembali_menunggu']);
        $this->assertSame([], $hasil['nomor_dada']);
        $simpan = $this->pendaftaran($p['id']);
        $this->assertSame(['menunggu', 300000, null], [$simpan['status'], $simpan['total'], $simpan['waktu_lunas']]);
        $this->assertSame('2001', $this->nomorDada($p['atlet'][0]));
    }

    public function testK32TotalTurunJugaKembaliMenunggu(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog'], 'nomor_dada' => '2001'])]]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['nomor'] = [$this->idInduk['lari60putra']];

        $cek = (new UbahPendaftaran())->periksa($p['id'], $kiriman);
        $this->assertTrue($cek['kembali_menunggu']);
        $this->assertStringContainsString('kembali menjadi Menunggu Konfirmasi Pembayaran', UbahPendaftaran::kalimatKonfirmasi($cek));

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman, setujuMenunggu: true);

        $this->assertTrue($hasil['tersimpan']);
        $this->assertSame('menunggu', $this->pendaftaran($p['id'])['status']);
        $this->assertSame(150000, $this->pendaftaran($p['id'])['total']);
        $this->assertSame('2001', $this->nomorDada($p['atlet'][0]));
    }

    public function testK59TotalTetapAtletBaruLangsungMendapatNomorDada(): void
    {
        $p = $this->buatPendaftaranPanel([
            'foto'   => true,
            'status' => 'lunas',
            'atlet'  => $this->timPanel('kanga', 4),
        ]);
        $this->beriNomor($p['atlet'], ['2001', '2002', '2003', '2004']);
        $this->db->table('awalan_nomor_dada')->where('awalan', '2')->update(['nomor_terakhir' => 4]);

        $kiriman            = $this->kirimanDari($p['id']);
        $kiriman['atlet'][] = $this->atletBaru(['kanga']);

        $cek = (new UbahPendaftaran())->periksa($p['id'], $kiriman);
        $this->assertFalse($cek['kembali_menunggu']);
        $this->assertStringContainsString('1 atlet baru langsung mendapat nomor atlet (BIB)', UbahPendaftaran::kalimatKonfirmasi($cek));

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertTrue($hasil['tersimpan']);
        $this->assertSame('lunas', $this->pendaftaran($p['id'])['status']);
        $this->assertSame(100000, $this->pendaftaran($p['id'])['total']);
        $this->assertSame(['2005'], array_values($hasil['nomor_dada']));
        $this->assertSame(['2001', '2002', '2003', '2004', '2005'], array_map($this->nomorDada(...), $this->idAtlet($p['id'])));
    }

    public function testK59AwalanPenuhMembatalkanSemuaPerubahanDanFotoBaru(): void
    {
        $p = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas', 'atlet' => $this->timPanel('kanga', 4)]);
        $this->beriNomor($p['atlet'], ['2996', '2997', '2998', '2999']);
        $this->db->table('awalan_nomor_dada')->where('awalan', '2')->update(['nomor_terakhir' => 999]);
        $fotoAwal = $this->berkasFoto();

        $kiriman            = $this->kirimanDari($p['id']);
        $kiriman['atlet'][] = $this->atletBaru(['kanga']);
        $kiriman['penanggung_jawab'][0]['foto'] = self::fotoContoh(60, 40);
        $kiriman['sekolah']['nama'] = 'NAMA YANG TIDAK JADI';

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertFalse($hasil['tersimpan']);
        $this->assertStringContainsString('awalan nomor atlet KU 10 sudah penuh', $hasil['galat'][0]['pesan']);
        $this->assertSame($p['atlet'], $this->idAtlet($p['id']));
        $this->assertSame('SD KARANGAN MAJU', $this->pendaftaran($p['id'])['nama_sekolah']);
        $this->assertSame($fotoAwal, $this->berkasFoto(), 'Foto baru dihapus lagi dan foto lama tetap.');
    }

    public function testNomorDadaDipertahankanWalauKelompokUmurBerubah(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['tanggal_lahir'] = '2015-03-10';                    // KU 12
        $kiriman['atlet'][0]['nomor']         = [$this->idInduk['lari60putraKu12']];

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman, setujuMenunggu: true);

        $this->assertTrue($hasil['tersimpan']);
        $atlet = $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRowArray();
        $this->assertSame('2001', $atlet['nomor_dada']);
        $this->assertSame($this->idInduk['ku12'], (int) $atlet['kelompok_umur_id']);
        $this->assertSame(175000, $this->pendaftaran($p['id'])['total']);
    }

    public function testJenjangDiubahMemindahkanKelompokUmurSaatRentangBeririsan(): void
    {
        // K95: KU 12 hanya untuk SD dan diperlebar ke 2012–2015, beririsan dengan KU 15 (SMP, 2011–2014).
        $this->db->table('kelompok_umur')->where('id', $this->idInduk['ku12'])->update(['tahun_lahir_awal' => 2012]);
        $this->db->table('kelompok_umur_jenjang')->where('kelompok_umur_id', $this->idInduk['ku12'])->where('jenjang', 'B')->delete();

        $p = $this->buatPendaftaranPanel([
            'foto'    => true,
            'sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN MAJU'],
            'atlet'   => [$this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2012-05-01', 'nomor' => ['lari60putraKu12']])],
        ]);

        // Dari SD, atlet 2012 sah di KU 12.
        $this->assertSame([], (new UbahPendaftaran())->simpan($p['id'], $this->kirimanDari($p['id']))['galat']);

        // Jenjang diganti SMP: atlet 2012 kini KU 15, jadi nomor KU 12 ditolak.
        $kiriman                       = $this->kirimanDari($p['id']);
        $kiriman['sekolah']['jenjang'] = 'B';
        $kiriman['sekolah']['nama']    = 'SMP KARANGAN MAJU';
        $hasil                         = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertFalse($hasil['tersimpan']);
        $this->assertStringContainsString('untuk KU 12, sedangkan atlet ini KU 15', implode(' ', array_column($hasil['galat'], 'pesan')));

        // Dengan nomor KU 15, tersimpan di KU 15.
        $kiriman['atlet'][0]['jenis_kelamin'] = 'P';
        $kiriman['atlet'][0]['nomor']         = [$this->idInduk['lari80putri']];
        $hasil                                = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertTrue($hasil['tersimpan']);
        $this->assertSame($this->idInduk['ku15'], (int) $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRow()->kelompok_umur_id);
    }

    public function testAdminMemindahKelompokUmurPilihan(): void
    {
        // K134: KU 12 diperlebar ke 2014–2016 untuk SD/MI saja, beririsan dengan KU 10 (2016–2018).
        $this->db->table('kelompok_umur')->where('id', $this->idInduk['ku12'])->update(['tahun_lahir_awal' => 2014, 'tahun_lahir_akhir' => 2016]);
        $this->db->table('kelompok_umur_jenjang')->where('kelompok_umur_id', $this->idInduk['ku12'])->where('jenjang', 'B')->delete();

        $p = $this->buatPendaftaranPanel(['foto' => true, 'status' => 'lunas', 'atlet' => [
            $this->atletPanel(['tanggal_lahir' => '2016-05-01', 'nomor_dada' => '2001']),
        ]]);

        // Tanpa perubahan, atlet tetap di kelompok umur tersimpannya (KU 10).
        $kiriman = $this->kirimanDari($p['id']);
        $this->assertSame($this->idInduk['ku10'], $kiriman['atlet'][0]['kelompok_umur_id']);
        unset($kiriman['atlet'][0]['kelompok_umur_id']);
        $this->assertSame([], (new UbahPendaftaran())->periksa($p['id'], $kiriman)['galat']);

        // Pindah ke KU 12 dengan nomor KU 10: nomor ditolak.
        $kiriman                                 = $this->kirimanDari($p['id']);
        $kiriman['atlet'][0]['kelompok_umur_id'] = (string) $this->idInduk['ku12'];
        $galat                                   = implode(' ', array_column((new UbahPendaftaran())->periksa($p['id'], $kiriman)['galat'], 'pesan'));
        $this->assertStringContainsString('untuk KU 10, sedangkan atlet ini KU 12', $galat);

        // Dengan nomor KU 12: tersimpan di KU 12, biaya KU 12, nomor atlet (BIB) tetap.
        $kiriman['atlet'][0]['nomor'] = [$this->idInduk['lari60putraKu12']];
        $hasil                        = (new UbahPendaftaran())->simpan($p['id'], $kiriman, setujuMenunggu: true);

        $this->assertTrue($hasil['tersimpan']);
        $atlet = $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRowArray();
        $this->assertSame($this->idInduk['ku12'], (int) $atlet['kelompok_umur_id']);
        $this->assertSame('2001', $atlet['nomor_dada']);
        $this->assertSame(175000, $this->pendaftaran($p['id'])['total']);

        // Atlet baru lahir 2016 tanpa pilihan: diminta memilih.
        $kiriman               = $this->kirimanDari($p['id']);
        $baru                  = $this->atletBaru(['lari60putra']);
        $baru['tanggal_lahir'] = '2016-08-01';
        $kiriman['atlet'][]    = $baru;
        $galat                 = (new UbahPendaftaran())->periksa($p['id'], $kiriman)['galat'];
        $this->assertContains('atlet.1.kelompok_umur_id', array_column($galat, 'jalur'));
    }

    public function testK109NpsnDiubahKeSekolahYangSudahLunasLangsungDigabung(): void
    {
        $lama = $this->buatPendaftaranPanel(['status' => 'lunas', 'dibuat_pada' => '2026-11-10 08:00:00', 'atlet' => [$this->atletPanel(['nomor_dada' => '2001'])]]);
        $p    = $this->buatPendaftaranPanel(['status' => 'lunas', 'foto' => true, 'sekolah' => ['npsn' => null], 'atlet' => [$this->atletPanel(['nomor_dada' => '2002'])]]);

        $kiriman                    = $this->kirimanDari($p['id']);
        $kiriman['sekolah']['npsn'] = '99999911';
        $hasil                      = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame('lunas', $hasil['status']);
        $this->assertSame(['id' => $lama['id'], 'id_pendaftaran' => $lama['id_pendaftaran']], $hasil['gabung']['tujuan']);
        $this->assertSame([$p['id_pendaftaran']], $hasil['gabung']['digabung']);
        $this->assertNull($this->db->table('pendaftaran')->where('id', $p['id'])->get()->getRowArray());
        $this->assertSame([$lama['atlet'][0], $p['atlet'][0]], $this->idAtlet($lama['id']));
        $this->assertSame($lama['total'] + $p['total'], (int) $this->db->table('pendaftaran')->where('id', $lama['id'])->get()->getRow()->total);
    }

    public function testMenungguTetapMenungguDanTanpaNomorDada(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['atlet'][] = $this->atletBaru(['lari60putra']);

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertTrue($hasil['tersimpan']);
        $this->assertFalse($hasil['kembali_menunggu']);
        $this->assertSame('menunggu', $this->pendaftaran($p['id'])['status']);
        $this->assertSame(0, $this->db->table('atlet')->where('pendaftaran_id', $p['id'])->where('nomor_dada IS NOT NULL')->countAllResults());
    }

    // ---------------------------------------------------------------
    // Penanggung jawab dan foto
    // ---------------------------------------------------------------

    public function testGantiTambahHapusPenanggungJawabDanFotonya(): void
    {
        $p = $this->buatPendaftaranPanel([
            'foto'             => true,
            'penanggung_jawab' => [['nama' => 'Ibu Karangan', 'nomor_wa' => '6281200000001'], ['nama' => 'Bapak Karangan', 'nomor_wa' => '6281200000002']],
        ]);
        $lama = $this->db->table('penanggung_jawab')->select('id, foto')->where('pendaftaran_id', $p['id'])->orderBy('id')->get()->getResultArray();

        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['penanggung_jawab'][0]['foto']     = self::fotoContoh(60, 40);   // ganti foto
        $kiriman['penanggung_jawab'][0]['nomor_wa'] = '0812-0000-0009';
        $kiriman[UbahPendaftaran::KUNCI_HAPUS_PJ] = [$kiriman['penanggung_jawab'][1]['id']];   // hapus
        unset($kiriman['penanggung_jawab'][1]);
        $kiriman['penanggung_jawab'][] = ['nama' => 'Kak Karangan', 'nomor_wa' => '081200000003', 'foto' => self::fotoContoh()];

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame([], $hasil['galat']);
        $baru = $this->db->table('penanggung_jawab')->where('pendaftaran_id', $p['id'])->orderBy('id')->get()->getResultArray();

        $this->assertSame([(int) $lama[0]['id'], 'Kak Karangan'], [(int) $baru[0]['id'], $baru[1]['nama']]);
        $this->assertCount(2, $baru);
        $this->assertSame('6281200000009', $baru[0]['nomor_wa']);
        $this->assertNotSame($lama[0]['foto'], $baru[0]['foto']);

        $foto = new FotoPenanggungJawab();
        $this->assertFileDoesNotExist((string) $foto->jalurPenuh($lama[0]['foto']), 'Foto yang diganti dihapus.');
        $this->assertFileDoesNotExist((string) $foto->jalurPenuh($lama[1]['foto']), 'Foto ofisial yang dihapus ikut dihapus.');
        $this->assertCount(2, $this->berkasFoto());
    }

    public function testFotoRusakDanPenanggungJawabBaruTanpaFotoDitolak(): void
    {
        $p       = $this->buatPendaftaranPanel(['foto' => true]);
        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['penanggung_jawab'][0]['foto'] = 'data:image/jpeg;base64,' . base64_encode('bukan gambar');
        $kiriman['penanggung_jawab'][]          = ['nama' => 'Kak Karangan', 'nomor_wa' => '081200000003', 'foto' => ''];

        $hasil = (new UbahPendaftaran())->simpan($p['id'], $kiriman);

        $this->assertSame(['penanggung_jawab.0.foto', 'penanggung_jawab.1.foto'], array_column($hasil['galat'], 'jalur'));
        $this->assertCount(1, $this->berkasFoto());
    }

    public function testNisnBersamaanDilaporkanSebagaiGalatTanpaMeninggalkanBerkas(): void
    {
        $lain = $this->buatPendaftaranPanel(['foto' => true, 'sekolah' => ['npsn' => null, 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel()]]);
        $p    = $this->buatPendaftaranPanel(['foto' => true]);
        $awal = $this->berkasFoto();

        $kiriman = $this->kirimanDari($p['id']);
        $kiriman['penanggung_jawab'][0]['foto'] = self::fotoContoh(60, 40);
        $kiriman['atlet'][] = $this->atletBaru(['lari60putra'], '9988776655');

        // Kiriman lain mendaftarkan NISN yang sama tepat setelah pemeriksaan.
        $db    = $this->db;
        $data  = new class ($db, $lain['id'], $this->idInduk['ku10']) extends DataIndukPendaftaran {
            private bool $sudah = false;

            public function __construct(private readonly object $db, private readonly int $pendaftaranId, private readonly int $kuId)
            {
            }

            public function induk(): array
            {
                if (! $this->sudah) {
                    $this->sudah = true;
                    $this->db->table('atlet')->insert([
                        'pendaftaran_id' => $this->pendaftaranId, 'nama' => 'ATLET BERSAMAAN', 'nisn' => '9988776655',
                        'tanggal_lahir'  => '2017-01-01', 'jenis_kelamin' => 'L', 'kelompok_umur_id' => $this->kuId,
                        'dibuat_pada'    => date('Y-m-d H:i:s'), 'diubah_pada' => date('Y-m-d H:i:s'),
                    ]);
                }

                return parent::induk();
            }
        };

        $hasil = (new UbahPendaftaran(null, $data))->simpan($p['id'], $kiriman);

        $this->assertFalse($hasil['tersimpan']);
        $this->assertSame(['atlet.2.nisn'], array_column($hasil['galat'], 'jalur'));
        $this->assertSame($awal, $this->berkasFoto(), 'Foto baru dihapus setelah transaksi gagal.');
        $this->assertSame($p['atlet'], $this->idAtlet($p['id']));
    }

    // ---------------------------------------------------------------
    // Bantu
    // ---------------------------------------------------------------

    private static int $idKanga = 0;

    /**
     * Kiriman dari data tersimpan (isian formulir tanpa perubahan).
     *
     * @param (callable(array<string, mixed>): bool)|null $saringAtlet
     *
     * @return array<string, mixed>
     */
    private function kirimanDari(int $id, ?callable $saringAtlet = null): array
    {
        self::$idKanga = $this->idInduk['kanga'];
        $isian         = (new UbahPendaftaran())->isian($id);
        $atlet         = $saringAtlet === null ? $isian['atlet'] : array_values(array_filter($isian['atlet'], $saringAtlet));

        return [
            'sekolah'          => $isian['sekolah'],
            'penanggung_jawab' => $isian['penanggung_jawab'],
            'atlet'            => $atlet,
            UbahPendaftaran::KUNCI_VERSI => $isian['versi'],
            // Atlet yang tersaring ditekan Hapus (F15-05).
            UbahPendaftaran::KUNCI_HAPUS_ATLET => array_values(array_diff(array_column($isian['atlet'], 'id'), array_column($atlet, 'id'))),
        ];
    }

    /**
     * Sidik data tersimpan saat ini (F15-06).
     */
    private function sidik(int $id): string
    {
        $lama = (new DataTersimpan($this->db, new DataIndukPendaftaran(), new FotoPenanggungJawab()))->baca($id);

        return DataTersimpan::sidik($lama);
    }

    /**
     * Atlet baru; di nomor beregu masuk `$regu` sebagai `$peran` (K105).
     *
     * @param list<string> $nomor kunci nomor lomba
     *
     * @return array<string, mixed>
     */
    private function atletBaru(array $nomor, ?string $nisn = null, string $peran = 'cadangan', string $regu = 'A'): array
    {
        $a     = $this->atletPanel($nisn === null ? [] : ['nisn' => $nisn]);
        $pilih = [];

        foreach ($nomor as $k) {
            if (in_array($k, ['kanga', 'estafet'], true)) {
                $pilih[$this->idInduk[$k]] = ['regu' => $regu, 'peran' => $peran];
            }
        }

        return [
            'nama'          => $a['nama'],
            'nisn'          => $a['nisn'],
            'tanggal_lahir' => $a['tanggal_lahir'],
            'jenis_kelamin' => $a['jenis_kelamin'],
            'nomor'         => array_map(fn (string $k): int => $this->idInduk[$k], $nomor),
            'regu'          => $pilih,
        ];
    }

    /**
     * @param list<int>    $atlet
     * @param list<string> $nomor
     */
    private function beriNomor(array $atlet, array $nomor): void
    {
        foreach ($atlet as $i => $id) {
            $this->db->table('atlet')->where('id', $id)->update(['nomor_dada' => $nomor[$i]]);
        }
    }

    /**
     * @return list<int>
     */
    private function idAtlet(int $pendaftaranId): array
    {
        return array_map('intval', array_column($this->db->table('atlet')->select('id')->where('pendaftaran_id', $pendaftaranId)->orderBy('id')->get()->getResultArray(), 'id'));
    }

    private function nomorDada(int $atletId): ?string
    {
        return $this->db->table('atlet')->where('id', $atletId)->get()->getRow()->nomor_dada;
    }

    /**
     * @return array<int, int|null> nomor lomba => biaya
     */
    private function biayaNomor(int $atletId): array
    {
        $hasil = [];

        foreach ($this->db->table('atlet_nomor')->where('atlet_id', $atletId)->orderBy('nomor_lomba_id')->get()->getResultArray() as $b) {
            $hasil[(int) $b['nomor_lomba_id']] = $b['biaya'] === null ? null : (int) $b['biaya'];
        }

        return $hasil;
    }

    /**
     * @return array<string, mixed>
     */
    private function pendaftaran(int $id): array
    {
        $baris = $this->db->table('pendaftaran')->where('id', $id)->get()->getRowArray();

        foreach (['subtotal_individu', 'subtotal_beregu', 'total'] as $kunci) {
            $baris[$kunci] = (int) $baris[$kunci];
        }

        return $baris;
    }
}
