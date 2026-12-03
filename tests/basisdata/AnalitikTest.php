<?php

use App\Libraries\Panel\Analitik;
use App\Libraries\Panel\AnalitikBagian;
use App\Libraries\Panel\AnalitikHasil;
use App\Libraries\Panel\AnalitikSaringan;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Data halaman Analitik (F13-13): empat bagian, bentuk grafik dan tabel,
 * angka dari data karangan, dan saringan.
 *
 * @internal
 */
final class AnalitikTest extends UjiBasisData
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

    public function testBasisDataKosongTetapUtuh(): void
    {
        $analitik = new Analitik($this->db, false, '2026-12-08');

        foreach (array_keys(Analitik::BAGIAN) as $bagian) {
            $data = $analitik->data($bagian, new AnalitikSaringan());
            $this->periksaBentuk($data, $bagian);

            foreach ($data['angka'] as $a) {
                // Nomor lomba dari data induk sudah ada sebelum pendaftaran.
                if ($a['label'] !== 'Nomor dilombakan') {
                    $this->assertSame(0, $a['nilai'], "{$bagian}: {$a['label']}");
                }
            }
        }

        $hasil = $analitik->data('hasil', new AnalitikSaringan());
        $this->assertSame([], $hasil['grafik']['sebaran']['nomor']);
        $this->assertSame([], $hasil['tabel']['medali_sekolah']['baris']);
        $this->assertNull($hasil['tabel']['medali_sekolah']['jumlah']);
    }

    public function testEmpatBagianDenganData(): void
    {
        $c = $this->isiContoh();
        $analitik = new Analitik($this->db, false, '2026-12-08');

        // Pendaftaran dan peserta.
        $p = $analitik->data('pendaftaran', new AnalitikSaringan());
        $this->periksaBentuk($p, 'pendaftaran');
        $angka = array_column($p['angka'], 'nilai', 'label');
        $this->assertSame(3, $angka['Pendaftaran']);
        $this->assertSame(4, $angka['Atlet unik']);
        $this->assertSame(1, $angka['Putra']);
        $this->assertSame(3, $angka['Putri']);

        $kab = array_column($p['tabel']['per_kabupaten']['baris'], null, 'kabupaten');
        $this->assertSame(2, $kab['Kudus']['atlet']);
        $this->assertSame(1, $kab['Jepara']['atlet']);
        $this->assertSame(0, $kab['Blora']['atlet'], 'Lima kabupaten peserta selalu tampil.');
        $this->assertSame('Jumlah', $p['tabel']['per_kabupaten']['jumlah']['kabupaten']);
        $this->assertSame(4, $p['tabel']['per_kabupaten']['jumlah']['atlet']);

        $status = array_column($p['tabel']['status']['baris'], null, 'status');
        $this->assertSame([2, 2], [$status['Lunas']['pendaftaran'], $status['Lunas']['atlet']]);

        $lari80 = array_values(array_filter($p['tabel']['per_nomor']['baris'], static fn (array $b): bool => str_contains($b['nama'], 'Lari 80 m')));
        $this->assertSame(2, $lari80[0]['entri']);
        $this->assertSame(2, $lari80[0]['sekolah']);
        $this->assertSame([1, 1, 1], array_column($p['tabel']['per_hari']['baris'], 'pendaftaran'));
        $this->assertSame([1, 2, 3], array_column($p['tabel']['per_hari']['baris'], 'pendaftaran_total'));

        // Saringan putri: atlet putra hilang, pendaftaran tetap dihitung bila punya atlet putri.
        $putri = $analitik->data('pendaftaran', new AnalitikSaringan(jk: 'P'));
        $this->assertSame(3, array_column($putri['angka'], 'nilai', 'label')['Atlet unik']);
        $this->assertSame(0, array_column($putri['angka'], 'nilai', 'label')['Putra']);
        $this->assertSame(['Putri'], $putri['saringan']);

        // Daftar ulang dan kehadiran.
        $k = $analitik->data('kehadiran', new AnalitikSaringan());
        $this->periksaBentuk($k, 'kehadiran');
        $angka = array_column($k['angka'], 'nilai', 'label');
        $this->assertSame(2, $angka['Pendaftaran Lunas']);
        $this->assertSame(1, $angka['Sudah daftar ulang']);
        $this->assertSame(1, $angka['Atlet Ikut']);
        $this->assertSame(1, $angka['Belum diverifikasi']);
        $this->assertSame([['8 Des 07.00'], [1], [1]], [$k['grafik']['per_jam']['kategori'], $k['grafik']['per_jam']['seri'][0]['data'], $k['grafik']['per_jam']['seri'][1]['data']]);
        $this->assertSame('Belum', $k['tabel']['per_sekolah']['baris'][0]['daftar_ulang'], 'Yang belum daftar ulang paling atas.');

        // Hasil dan prestasi.
        $h = $analitik->data('hasil', new AnalitikSaringan());
        $this->periksaBentuk($h, 'hasil');
        $this->assertSame('SMP KARANGAN JAYA', $h['tabel']['medali_sekolah']['baris'][0]['sekolah']);
        $this->assertSame(1, $h['tabel']['medali_sekolah']['baris'][0]['emas']);
        $this->assertSame(1, array_column($h['angka'], 'nilai', 'label')['DNS, DNF, DQ, NM']);
        $this->assertSame(1, array_column($h['angka'], 'nilai', 'label')['Hasil terbit']);
        $this->assertSame([12.34], $h['grafik']['sebaran']['nomor'][0]['nilai']);
        $this->assertSame('detik', $h['grafik']['sebaran']['nomor'][0]['satuan']);
        $this->assertSame('12,34', $h['tabel']['sebaran']['baris'][0]['terbaik']);
        $keadaan = array_count_values(array_column($h['tabel']['keadaan']['baris'], 'keadaan'));
        $this->assertSame(1, $keadaan[AnalitikHasil::KEADAAN['terbit']]);
        $this->assertSame(1, $h['tabel']['babak']['jumlah']['heat']);
        $this->assertSame(['Jepara'], array_keys(array_filter(array_column($h['tabel']['medali_kabupaten']['baris'], 'emas', 'kabupaten'))));

        // Keuangan, juga dengan saringan kabupaten.
        $u = $analitik->data('keuangan', new AnalitikSaringan());
        $this->periksaBentuk($u, 'keuangan');
        $angka = array_column($u['angka'], 'nilai', 'label');
        $this->assertSame($c['a']['total'] + $c['b']['total'] + $c['c']['total'], $angka['Tagihan']);
        $this->assertSame($c['b']['total'] + $c['c']['total'], $angka['Lunas']);
        $this->assertSame($c['a']['total'], $angka['Belum dibayar']);
        $this->assertSame($angka['Tagihan'], array_sum(array_column($u['tabel']['per_ku']['baris'], 'jumlah')), 'Tagihan per kelompok umur sama dengan tagihan pendaftaran.');
        $this->assertSame($angka['Lunas'], end($u['tabel']['per_hari']['baris'])['lunas_total']);

        $jepara = $analitik->data('keuangan', new AnalitikSaringan(kabupaten: 'Jepara'));
        $this->assertSame($c['b']['total'], array_column($jepara['angka'], 'nilai', 'label')['Tagihan']);
        $this->assertSame(['Jepara'], array_column($jepara['tabel']['per_kabupaten']['baris'], 'kabupaten'));
    }

    public function testSaringanKelompokUmur(): void
    {
        $this->isiContoh();
        $analitik = new Analitik($this->db, false, '2026-12-08');
        $pilihan  = $analitik->pilihan();
        $ku15     = (int) array_search('KU 15', $pilihan['ku'], true);
        $s        = AnalitikSaringan::dari(['ku' => (string) $ku15, 'jk' => 'X', 'kabupaten' => 'Atlantis'], $pilihan);

        $this->assertSame([$ku15, null, null], [$s->ku, $s->jk, $s->kabupaten], 'Nilai di luar pilihan diabaikan.');

        $p = $analitik->data('pendaftaran', $s);
        $this->assertSame(2, array_column($p['angka'], 'nilai', 'label')['Atlet unik']);
        $this->assertSame(['KU 15'], array_column($p['tabel']['per_ku']['baris'], 'kelompok_umur'));
        $this->assertSame(['KU 15'], $p['grafik']['peta']['kategori']);
        $this->assertSame(2, array_column($p['angka'], 'nilai', 'label')['Pendaftaran'], 'Pendaftaran yang punya atlet KU 15.');
    }

    public function testRingkasSebaran(): void
    {
        $this->assertSame(['min' => 1.0, 'q1' => 2.0, 'median' => 3.0, 'q3' => 4.0, 'maks' => 5.0, 'rata' => 3.0], AnalitikHasil::ringkas([5, 1, 4, 2, 3]));
        $this->assertSame(1.5, AnalitikHasil::ringkas([1, 2])['median']);
        $this->assertSame(0.0, AnalitikHasil::ringkas([])['maks']);
    }

    /**
     * Bentuk yang dibaca analitik.js dan pengunduh Excel.
     *
     * @param array<string, mixed> $data
     */
    private function periksaBentuk(array $data, string $bagian): void
    {
        $this->assertSame($bagian, $data['bagian']);
        $this->assertNotSame([], $data['angka']);
        $this->assertNotSame([], $data['grafik']);
        $this->assertNotSame([], $data['tabel']);

        foreach ($data['grafik'] as $kunci => $g) {
            $this->assertContains($g['jenis'], AnalitikBagian::JENIS_GRAFIK, "{$bagian}.{$kunci}");
            $this->assertArrayHasKey($g['tabel'], $data['tabel'], "{$bagian}.{$kunci}: tabel datanya ada.");
            $this->assertContains($g['lebar'], ['penuh', 'separuh', 'sepertiga']);

            foreach ($g['seri'] as $s) {
                $this->assertCount(count($g['kategori']), $s['data'], "{$bagian}.{$kunci}: {$s['nama']}");
                $this->assertContains($s['warna'] ?? 'biru', AnalitikBagian::WARNA);
            }
        }

        foreach ($data['tabel'] as $kunci => $t) {
            foreach ($t['baris'] as $b) {
                $this->assertSame(array_keys($t['kolom']), array_keys($b), "{$bagian}.{$kunci}");
            }

            foreach ($t['kolom'] as $k) {
                $this->assertContains($k['jenis'], ['teks', 'angka', 'rupiah']);
            }
        }

        $this->assertNotFalse(json_encode($data));
    }

    /**
     * a: Menunggu, Kudus, SD, 1 putra + 1 putri (KU 10), 20 November.
     * b: Lunas, Jepara, SMP, 1 putri KU 15 Lari 80 m, daftar ulang dan Ikut 8 Desember, juara 1 Final (terbit).
     * c: Lunas, Pati, SMP, 1 putri KU 15 Lari 80 m, DNS di Final.
     *
     * @return array<string, array<string, mixed>>
     */
    private function isiContoh(): array
    {
        $a = $this->buatPendaftaranPanel(['dibuat_pada' => '2026-11-20 09:00:00']);
        $b = $this->buatPendaftaranPanel([
            'sekolah'     => ['nama' => 'SMP KARANGAN JAYA', 'npsn' => '99999913', 'jenjang' => 'B', 'kabupaten' => 'Jepara'],
            'status'      => 'lunas',
            'atlet'       => [$this->atletPanel(['ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor' => ['lari80putri']])],
            'dibuat_pada' => '2026-11-21 10:00:00',
        ]);
        $c = $this->buatPendaftaranPanel([
            'sekolah'     => ['nama' => 'SMP KARANGAN RAYA', 'npsn' => '99999914', 'jenjang' => 'B', 'kabupaten' => 'Pati'],
            'status'      => 'lunas',
            'atlet'       => [$this->atletPanel(['ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-06-01', 'nomor' => ['lari80putri']])],
            'dibuat_pada' => '2026-11-22 11:00:00',
        ]);

        $this->db->table('pendaftaran')->whereIn('id', [$b['id'], $c['id']])->update(['waktu_lunas' => '2026-11-25 08:00:00']);
        $this->db->table('daftar_ulang')->insert(['pendaftaran_id' => $b['id'], 'bib_diambil_pada' => '2026-12-08 07:10:00', 'petugas' => 'Admin Gerbang', 'nama_pengambil' => 'Ibu Karangan']);
        $this->db->table('atlet')->where('id', $b['atlet'][0])->update(['ikut' => 1, 'ikut_pada' => '2026-12-08 07:15:00', 'ikut_oleh' => 'Admin Gerbang']);

        $nomor = $this->idInduk['lari80putri'];
        $this->db->table('babak')->insert(['nomor_lomba_id' => $nomor, 'nama' => 'Final', 'final' => 1, 'urutan' => 1, 'jumlah_seri' => 1, 'seri_dikunci_pada' => '2026-12-09 07:00:00']);
        $babak = (int) $this->db->insertID();
        $this->db->table('hasil')->insert(['babak_id' => $babak, 'atlet_id' => $b['atlet'][0], 'seri' => 1, 'lintasan' => 3, 'prestasi' => 1234, 'peringkat' => 1]);
        $this->db->table('hasil')->insert(['babak_id' => $babak, 'atlet_id' => $c['atlet'][0], 'seri' => 1, 'lintasan' => 4, 'keterangan' => 'DNS']);
        $this->db->table('nomor_lomba')->where('id', $nomor)->update(['hasil_terbit_pada' => '2026-12-09 09:00:00']);

        return ['a' => $a, 'b' => $b, 'c' => $c];
    }
}
