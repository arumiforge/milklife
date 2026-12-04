<?php

use App\Libraries\Panel\SekolahPerKu;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Hitungan Sekolah per KU (F14-12, K249): sekolah menurut NPSN, sekali per
 * KU, hanya Lunas, tanpa atlet Tidak ikut, anggota regu di KU regunya.
 * Semua nama sekolah dan atlet karangan.
 *
 * @internal
 */
final class SekolahPerKuTest extends UjiBasisData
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

    public function testBasisDataKosong(): void
    {
        $data = (new SekolahPerKu($this->db))->susun();

        $this->assertSame([$this->idInduk['ku10'], $this->idInduk['ku12'], $this->idInduk['ku15']], array_keys($data['ku']), 'Urutan KU seperti Pengaturan.');
        $this->assertSame(['sekolah' => 0, 'putra' => 0, 'putri' => 0, 'atlet' => 0, 'ku' => 0], $data['jumlah']);
        $this->assertSame([], $data['sekolah'][$this->idInduk['ku10']]);
        // Nomor aktif tetap tampil dengan nol sekolah.
        $this->assertSame([0], array_values(array_unique(array_column($data['nomor'][$this->idInduk['ku10']], 'sekolah'))));
    }

    public function testSekolahDihitungSekaliPerKuDanSekaliDiJumlah(): void
    {
        // SD Unggulan: tiga atlet KU 10 dan satu atlet KU 12, dari dua pendaftaran.
        $this->lunas('SD UNGGULAN KARANGAN', '99990001', [
            $this->atletPanel(), $this->atletPanel(), $this->atletPanel(['jenis_kelamin' => 'P', 'nomor' => ['lari60putri']]),
        ]);
        $this->lunas('SD UNGGULAN KARANGAN', '99990001', [$this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor' => ['lari60putraKu12']])]);
        // Sekolah lain hanya di KU 10.
        $this->lunas('SD REKAAN', '99990002', [$this->atletPanel()]);

        $data = (new SekolahPerKu($this->db))->susun();
        $ku10 = $data['ku'][$this->idInduk['ku10']];
        $ku12 = $data['ku'][$this->idInduk['ku12']];

        $this->assertSame(2, $ku10['sekolah'], 'Tiga atlet satu sekolah tetap satu sekolah.');
        $this->assertSame(2, $ku10['putra']);
        $this->assertSame(1, $ku10['putri']);
        $this->assertSame(4, $ku10['atlet']);
        $this->assertSame(1, $ku12['sekolah'], 'Sekolah yang sama terhitung juga di KU 12.');
        $this->assertSame(0, $data['ku'][$this->idInduk['ku15']]['sekolah']);
        $this->assertSame(['sekolah' => 2, 'putra' => 2, 'putri' => 1, 'atlet' => 5, 'ku' => 2], $data['jumlah'], 'Jumlah = sekolah unik, bukan 2 + 1.');

        $unggulan = $data['sekolah'][$this->idInduk['ku10']][1];
        $this->assertSame(['kunci' => '99990001', 'nama' => 'SD UNGGULAN KARANGAN', 'npsn' => '99990001', 'kabupaten' => 'Kudus', 'putra' => 2, 'putri' => 1, 'atlet' => 3], $unggulan);
        $this->assertSame(['SD REKAAN', 'SD UNGGULAN KARANGAN'], array_column($data['sekolah'][$this->idInduk['ku10']], 'nama'), 'Urut nama.');

        $ringkas = SekolahPerKu::barisRingkas($data);
        $this->assertSame(['kelompok_umur' => 'Jumlah', 'sekolah' => 2, 'putra' => 2, 'putri' => 1], end($ringkas));
    }

    public function testNamaSamaNpsnBedaDuaSekolahDanTanpaNpsnPerPendaftaran(): void
    {
        $this->lunas('SD NEGERI 1 KARANGAN', '99990011', [$this->atletPanel()], 'Kudus');
        $this->lunas('SD NEGERI 1 KARANGAN', '99990012', [$this->atletPanel()], 'Pati');
        // Dua pendaftaran tanpa NPSN bernama sama: dihitung per pendaftaran.
        $a = $this->lunas('SD TANPA NPSN', null, [$this->atletPanel()]);
        $b = $this->lunas('SD TANPA NPSN', null, [$this->atletPanel()]);

        $data   = (new SekolahPerKu($this->db))->susun();
        $daftar = $data['sekolah'][$this->idInduk['ku10']];

        $this->assertSame(4, $data['ku'][$this->idInduk['ku10']]['sekolah']);
        $this->assertSame(4, $data['jumlah']['sekolah']);
        $this->assertSame(['99990011', '99990012', '#' . $a['id'], '#' . $b['id']], array_column($daftar, 'kunci'));
        $this->assertSame(['Kudus', 'Pati'], array_column(array_slice($daftar, 0, 2), 'kabupaten'), 'Nama kembar dibedakan kabupaten dan NPSN.');
        $this->assertSame(['99990011', '99990012', '', ''], array_column($daftar, 'npsn'));

        $excel = SekolahPerKu::barisSekolah($daftar);
        $this->assertSame([1, 2, 3, 4], array_column($excel, 'no'));
    }

    public function testMenungguDanTidakIkutTidakDihitung(): void
    {
        $this->buatPendaftaranPanel(['sekolah' => ['nama' => 'SD MENUNGGU', 'npsn' => '99990021', 'jenjang' => 'A', 'kabupaten' => 'Kudus'], 'status' => 'menunggu', 'atlet' => [$this->atletPanel()]]);
        // Semua atlet KU 10 Tidak ikut: sekolah tidak terhitung di KU 10, tetapi tetap di KU 12.
        $semua = $this->lunas('SD TIDAK IKUT', '99990022', [
            $this->atletPanel(), $this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor' => ['lari60putraKu12']]),
        ]);
        // Satu dari dua atlet Tidak ikut, satu belum diverifikasi: sekolah tetap terhitung.
        $sebagian = $this->lunas('SD SEBAGIAN', '99990023', [$this->atletPanel(), $this->atletPanel(['jenis_kelamin' => 'P', 'nomor' => ['lari60putri']])]);
        $this->db->table('atlet')->whereIn('id', [$semua['atlet'][0], $sebagian['atlet'][1]])->update(['ikut' => 0]);
        $this->db->table('atlet')->where('id', $semua['atlet'][1])->update(['ikut' => 1]);

        $data = (new SekolahPerKu($this->db))->susun();

        $this->assertSame(['SD SEBAGIAN'], array_column($data['sekolah'][$this->idInduk['ku10']], 'nama'));
        $this->assertSame(['SD TIDAK IKUT'], array_column($data['sekolah'][$this->idInduk['ku12']], 'nama'));
        $this->assertSame(0, $data['ku'][$this->idInduk['ku10']]['putri'], 'Atlet putri Tidak ikut: bukan sekolah putri.');
        $this->assertSame(1, $data['sekolah'][$this->idInduk['ku10']][0]['atlet']);
        $this->assertSame(2, $data['jumlah']['sekolah']);

        $nomor = array_column($data['nomor'][$this->idInduk['ku10']], null, 'id');
        $this->assertSame(1, $nomor[$this->idInduk['lari60putra']]['sekolah']);
        $this->assertSame(0, $nomor[$this->idInduk['lari60putri']]['sekolah']);
    }

    public function testAnggotaReguMenghitungSekolahDiKuRegu(): void
    {
        // Atlet KU 12 di regu Kanga's Escape KU 10: sekolahnya terhitung di KU 10 dan KU 12.
        $regu = $this->timPanel('kanga', 3);
        $regu[] = $this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor' => ['kanga']]);
        $this->lunas('SD REGU KARANGAN', '99990031', $regu);
        // Regu kedua dari sekolah lain, semua anggotanya Tidak ikut: regunya dan sekolahnya tidak dihitung.
        $keluar = $this->lunas('SD REGU KELUAR', '99990032', $this->timPanel('kanga', 4));
        $this->db->table('atlet')->whereIn('id', $keluar['atlet'])->update(['ikut' => 0]);
        // Estafet mixed: sekolah putra dan putri di KU 10.
        $this->lunas('SD ESTAFET', '99990033', $this->timPanel('estafet', 8));

        $data = (new SekolahPerKu($this->db))->susun();
        $ku10 = $this->idInduk['ku10'];

        $this->assertSame(['SD ESTAFET', 'SD REGU KARANGAN'], array_column($data['sekolah'][$ku10], 'nama'));
        $this->assertSame(['SD REGU KARANGAN'], array_column($data['sekolah'][$this->idInduk['ku12']], 'nama'));
        $this->assertSame(4, $data['sekolah'][$ku10][1]['atlet'], 'Anggota dari KU 12 ikut dihitung di KU regu.');
        $this->assertSame(['sekolah' => 2, 'putra' => 2, 'putri' => 1], array_intersect_key($data['ku'][$ku10], ['sekolah' => 1, 'putra' => 1, 'putri' => 1]));

        $nomor = array_column($data['nomor'][$ku10], null, 'id');
        $this->assertSame(['sekolah' => 1, 'atlet' => 4, 'regu' => 1], array_intersect_key($nomor[$this->idInduk['kanga']], ['sekolah' => 1, 'atlet' => 1, 'regu' => 1]));
        $this->assertSame(['kategori' => 'Mixed', 'jenis' => 'Beregu', 'sekolah' => 1, 'atlet' => 8, 'regu' => 1], array_intersect_key($nomor[$this->idInduk['estafet']], ['sekolah' => 1, 'atlet' => 1, 'regu' => 1, 'kategori' => 1, 'jenis' => 1]));
        $this->assertNull($nomor[$this->idInduk['lari60putra']]['regu'], 'Nomor individu tanpa hitungan regu.');
    }

    public function testPerNomorLombaPutraPutriTerpisah(): void
    {
        $this->lunas('SD SATU KARANGAN', '99990041', [
            $this->atletPanel(['nomor' => ['lari60putra', 'frog']]), $this->atletPanel(['nomor' => ['lari60putra']]),
            $this->atletPanel(['jenis_kelamin' => 'P', 'nomor' => ['lari60putri']]),
        ]);
        $this->lunas('SD DUA KARANGAN', '99990042', [$this->atletPanel(['nomor' => ['lari60putra']])]);
        // Nomor tidak aktif tanpa peserta tidak tampil.
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['aktif' => 0]);

        $data  = (new SekolahPerKu($this->db))->susun();
        $nomor = array_column($data['nomor'][$this->idInduk['ku10']], null, 'id');

        $this->assertArrayNotHasKey($this->idInduk['turbo'], $nomor);
        $this->assertSame(['nama' => 'Lari 60 m', 'kategori' => 'Putra', 'sekolah' => 2, 'atlet' => 3], array_intersect_key($nomor[$this->idInduk['lari60putra']], ['nama' => 1, 'kategori' => 1, 'sekolah' => 1, 'atlet' => 1]));
        $this->assertSame(['nama' => 'Lari 60 m', 'kategori' => 'Putri', 'sekolah' => 1, 'atlet' => 1], array_intersect_key($nomor[$this->idInduk['lari60putri']], ['nama' => 1, 'kategori' => 1, 'sekolah' => 1, 'atlet' => 1]));
        $this->assertSame(1, $nomor[$this->idInduk['frog']]['sekolah']);

        $baris = SekolahPerKu::barisNomor($data);
        $this->assertSame('KU 10', $baris[0]['kelompok_umur']);
        $this->assertSame(count($baris), array_sum(array_map('count', $data['nomor'])));
    }

    /**
     * Pendaftaran Lunas karangan satu sekolah.
     *
     * @param list<array<string, mixed>> $atlet
     *
     * @return array{id: int, atlet: list<int>}
     */
    private function lunas(string $nama, ?string $npsn, array $atlet, string $kabupaten = 'Kudus'): array
    {
        return $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => $nama, 'npsn' => $npsn, 'jenjang' => 'A', 'kabupaten' => $kabupaten],
            'status'  => 'lunas',
            'atlet'   => $atlet,
        ]);
    }
}
