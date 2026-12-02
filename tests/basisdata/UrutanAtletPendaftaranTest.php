<?php

use App\Libraries\BuktiPendaftaran;
use App\Libraries\DataPendaftaran;
use App\Libraries\Panel\DataPanelPendaftaran;
use Tests\Support\UjiBasisData;

/**
 * Urutan atlet (K207) di data bukti pendaftaran dan Cek Pendaftaran
 * (`DataPendaftaran`) dan rincian pendaftaran admin (`DataPanelPendaftaran`):
 * kelompok umur menurut urutan Pengaturan, putra lalu putri, nomor atlet
 * (BIB) naik sebagai angka, tanpa nomor menurut nama; anggota regu inti dulu
 * lalu urutan yang sama. Nama dan NISN karangan.
 *
 * @internal
 */
final class UrutanAtletPendaftaranTest extends UjiBasisData
{
    /**
     * Urutan yang diharapkan untuk pendaftaran Lunas `MAC2A0000726`.
     */
    private const URUT_LUNAS = [
        'IWAN KARANGAN',   // KU 8 putra, 3001
        'CICI REKAAN',     // KU 8 putri, 2004
        'EKA CONTOH',      // KU 10 putra, 98
        'FAJAR KARANGAN',  // KU 10 putra, 105
        'DODI REKAAN',     // KU 10 putra, 1002
        'GUNTUR CONTOH',   // KU 10 putra, belum bernomor
        'HANA KARANGAN',   // KU 10 putri, 99
        'ZAHRA REKAAN',    // KU 10 putri, 2003
        'ANDI CONTOH',     // KU 12 putra, 3002
    ];

    /**
     * @return array{lunas: int, menunggu: int}
     */
    private function isiData(): array
    {
        $t = fn (string $tabel, array $isi): int => $this->db->table($tabel)->insert($isi) ? (int) $this->db->insertID() : 0;

        // Id sengaja tidak searah urutan: urutan Pengaturan yang menentukan.
        $ku12 = $t('kelompok_umur', ['nama' => 'KU Uji 12', 'biaya_individu' => 50000, 'urutan' => 3, 'aktif' => 1]);
        $ku8  = $t('kelompok_umur', ['nama' => 'KU Uji 8', 'biaya_individu' => 50000, 'urutan' => 1, 'aktif' => 1]);
        $ku10 = $t('kelompok_umur', ['nama' => 'KU Uji 10', 'biaya_individu' => 50000, 'urutan' => 2, 'aktif' => 1]);

        $lari = [];

        foreach ([$ku8, $ku10, $ku12] as $ku) {
            $lari[$ku] = $t('nomor_lomba', ['kelompok_umur_id' => $ku, 'nama' => 'Lari 60 m', 'jenis' => 'individu', 'kategori' => 'putra', 'urutan' => 1, 'aktif' => 1]);
        }

        $lompat  = $t('nomor_lomba', ['kelompok_umur_id' => $ku10, 'nama' => 'Lompat Jauh', 'jenis' => 'individu', 'kategori' => 'putra', 'urutan' => 2, 'aktif' => 1]);
        $estafet = $t('nomor_lomba', ['kelompok_umur_id' => $ku10, 'nama' => 'Estafet 4 × 50 m', 'jenis' => 'beregu', 'kategori' => 'mix', 'urutan' => 3, 'jumlah_inti' => 4, 'batas_anggota' => 6, 'biaya_beregu' => 100000, 'aktif' => 1]);

        $lunas = $t('pendaftaran', [
            'id_pendaftaran' => 'MAC2A0000726', 'jenjang' => 'A', 'npsn' => '20300077',
            'nama_sekolah'   => 'SD NEGERI URUTAN', 'kabupaten' => 'Kudus',
            'subtotal_individu' => 500000, 'subtotal_beregu' => 100000, 'total' => 600000,
            'status' => 'lunas', 'waktu_lunas' => '2026-11-20 10:00:00', 'dibuat_pada' => '2026-11-19 08:00:00',
        ]);
        $t('penanggung_jawab', ['pendaftaran_id' => $lunas, 'nama' => 'Ibu Urutan', 'nomor_wa' => '081200000071']);
        $t('pendaftaran_beregu', ['pendaftaran_id' => $lunas, 'nomor_lomba_id' => $estafet, 'regu' => 'A', 'biaya_tim' => 100000]);

        $nisn  = 9900000700;
        $atlet = function (int $p, string $nama, int $ku, string $jk, ?string $dada, array $nomor) use ($t, &$nisn): void {
            $a = $t('atlet', [
                'pendaftaran_id' => $p, 'nama' => $nama, 'nisn' => (string) ++$nisn, 'tanggal_lahir' => '2016-05-01',
                'jenis_kelamin'  => $jk, 'kelompok_umur_id' => $ku, 'nomor_dada' => $dada,
            ]);

            foreach ($nomor as $n => $peran) {
                $t('atlet_nomor', ['atlet_id' => $a, 'nomor_lomba_id' => $n, 'biaya' => $peran === null ? 50000 : null, 'regu' => $peran === null ? null : 'A', 'peran' => $peran]);
            }
        };

        // Urutan daftar diacak.
        $atlet($lunas, 'ZAHRA REKAAN', $ku10, 'P', '2003', [$lari[$ku10] => null, $estafet => 'inti']);
        $atlet($lunas, 'ANDI CONTOH', $ku12, 'L', '3002', [$lari[$ku12] => null]);
        $atlet($lunas, 'DODI REKAAN', $ku10, 'L', '1002', [$lari[$ku10] => null, $estafet => 'inti']);
        $atlet($lunas, 'GUNTUR CONTOH', $ku10, 'L', null, [$lari[$ku10] => null, $estafet => 'cadangan']);
        $atlet($lunas, 'CICI REKAAN', $ku8, 'P', '2004', [$lari[$ku8] => null]);
        $atlet($lunas, 'EKA CONTOH', $ku10, 'L', '98', [$lari[$ku10] => null, $lompat => null, $estafet => 'cadangan']);
        $atlet($lunas, 'HANA KARANGAN', $ku10, 'P', '99', [$lari[$ku10] => null, $estafet => 'inti']);
        $atlet($lunas, 'IWAN KARANGAN', $ku8, 'L', '3001', [$lari[$ku8] => null]);
        $atlet($lunas, 'FAJAR KARANGAN', $ku10, 'L', '105', [$lari[$ku10] => null, $estafet => 'inti']);

        // Belum Lunas, tetapi nomor atlet lama masih tersimpan (tidak tampil di bukti dan Cek).
        $menunggu = $t('pendaftaran', [
            'id_pendaftaran' => 'MAC2A0000826', 'jenjang' => 'A', 'npsn' => null,
            'nama_sekolah'   => 'SD NEGERI MENUNGGU', 'kabupaten' => 'Pati',
            'subtotal_individu' => 150000, 'subtotal_beregu' => 0, 'total' => 150000,
            'status' => 'menunggu', 'dibuat_pada' => '2026-11-21 08:00:00',
        ]);
        $t('penanggung_jawab', ['pendaftaran_id' => $menunggu, 'nama' => 'Pak Menunggu', 'nomor_wa' => '081200000072']);
        $atlet($menunggu, 'BUDI MENUNGGU', $ku10, 'L', '4002', [$lari[$ku10] => null]);
        $atlet($menunggu, 'ADI MENUNGGU', $ku10, 'L', '4005', [$lari[$ku10] => null]);
        $atlet($menunggu, 'CAKRA MENUNGGU', $ku8, 'L', null, [$lari[$ku8] => null]);

        return ['lunas' => $lunas, 'menunggu' => $menunggu];
    }

    public function testDataBuktiDanCekMengikutiUrutanAtlet(): void
    {
        $this->isiData();
        $p = (new DataPendaftaran())->cariId('MAC2A0000726');

        $this->assertSame(self::URUT_LUNAS, array_column($p['atlet'], 'nama'));

        // Satu baris per atlet per nomor individu; baris satu atlet tetap berdampingan.
        $this->assertSame(
            ['IWAN KARANGAN', 'CICI REKAAN', 'EKA CONTOH', 'EKA CONTOH', 'FAJAR KARANGAN', 'DODI REKAAN', 'GUNTUR CONTOH', 'HANA KARANGAN', 'ZAHRA REKAAN', 'ANDI CONTOH'],
            array_column($p['individu'], 'nama'),
        );
        $this->assertSame(['Lari 60 m putra', 'Lompat Jauh putra'], array_column(array_slice($p['individu'], 2, 2), 'nomor_lomba'));
        $this->assertArrayNotHasKey('_kunci', $p['atlet'][0]);
        $this->assertArrayNotHasKey('_kunci', $p['individu'][0]);

        // Anggota regu: inti dulu (putra lalu putri, nomor naik), lalu cadangan.
        $this->assertSame(
            ['FAJAR KARANGAN', 'DODI REKAAN', 'HANA KARANGAN', 'ZAHRA REKAAN', 'EKA CONTOH', 'GUNTUR CONTOH'],
            array_column($p['beregu'][0]['anggota'], 'nama'),
        );
        $this->assertSame(['nama', 'nisn', 'nomor_dada', 'peran'], array_keys($p['beregu'][0]['anggota'][0]));
    }

    public function testBelumLunasMenurutNamaKarenaNomorBelumTampil(): void
    {
        $this->isiData();
        $p = (new DataPendaftaran())->cariId('MAC2A0000826');

        $this->assertSame(['CAKRA MENUNGGU', 'ADI MENUNGGU', 'BUDI MENUNGGU'], array_column($p['atlet'], 'nama'));
        $this->assertSame(['CAKRA MENUNGGU', 'ADI MENUNGGU', 'BUDI MENUNGGU'], array_column($p['individu'], 'nama'));
    }

    public function testRincianAdminMengikutiUrutanAtlet(): void
    {
        $id = $this->isiData();
        $p  = (new DataPanelPendaftaran())->rincian($id['lunas']);

        $this->assertSame(self::URUT_LUNAS, array_column($p['atlet'], 'nama'));
        $this->assertSame(['98', '105', '1002'], array_column(array_slice($p['atlet'], 2, 3), 'nomor_dada'));
        $this->assertSame(
            ['FAJAR KARANGAN', 'DODI REKAAN', 'HANA KARANGAN', 'ZAHRA REKAAN', 'EKA CONTOH', 'GUNTUR CONTOH'],
            array_column($p['beregu'][0]['anggota'], 'nama'),
        );
        $this->assertArrayNotHasKey('_kunci', $p['beregu'][0]['anggota'][0]);
        $this->assertSame(4, $p['beregu'][0]['inti_regu']);
        $this->assertSame(6, $p['beregu'][0]['anggota_regu']);

        // Admin melihat nomor atlet walau belum Lunas, jadi nomornya ikut menentukan urutan.
        $menunggu = (new DataPanelPendaftaran())->rincian($id['menunggu']);
        $this->assertSame(['CAKRA MENUNGGU', 'BUDI MENUNGGU', 'ADI MENUNGGU'], array_column($menunggu['atlet'], 'nama'));
    }

    public function testTabelBuktiPdfSatuTabelUrutKelompokUmurLaluNomorAtlet(): void
    {
        $this->isiData();
        $html = (new BuktiPendaftaran((new DataPendaftaran())->cariId('MAC2A0000726')))->html();

        $awal  = strpos($html, 'Nomor lomba individu');
        $akhir = strpos($html, 'Nomor lomba beregu');
        $this->assertIsInt($awal);
        $this->assertIsInt($akhir);

        $individu = substr($html, $awal, $akhir - $awal);
        $this->assertSame(1, substr_count($individu, '<table'), 'Tetap satu tabel.');
        $this->assertStringContainsString('(9 atlet)', $individu);

        preg_match_all('#<td>([A-Z ]+)</td>\s*<td>99000007\d\d</td>\s*<td><b>(\d*)</b></td>#', $individu, $cocok);
        $this->assertSame(self::URUT_LUNAS, $cocok[1]);
        $this->assertSame(['3001', '2004', '98', '105', '1002', '', '99', '2003', '3002'], $cocok[2]);

        preg_match_all('#<td>([A-Z ]+)</td>\s*<td>99000007\d\d</td>\s*<td><b>\d*</b></td>\s*<td class="peran#', substr($html, $akhir), $regu);
        $this->assertSame(['FAJAR KARANGAN', 'DODI REKAAN', 'HANA KARANGAN', 'ZAHRA REKAAN', 'EKA CONTOH', 'GUNTUR CONTOH'], $regu[1]);
    }
}
