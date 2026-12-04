<?php

use App\Libraries\Panel\BibCadangan;
use App\Libraries\Panel\BibKhusus;
use App\Libraries\Panel\NomorDada;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Panel\UrutkanNomorDada;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\Mock\MockInputOutput;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * BIB khusus di luar sistem pendaftaran (K268): nomor setelah atlet dan BIB
 * cadangan, beberapa nama sekaligus, ubah, hapus, urutkan ulang, dan reset.
 *
 * Data induk dari `PanelDataContoh`: KU 10 awalan 2, KU 12 awalan 3, KU 15
 * awalan 4. Semua nama karangan.
 *
 * @internal
 */
final class PanelBibKhususTest extends UjiBasisData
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

    public function testBuatBeberapaNamaSetelahAtletDanCadanganTanpaPendaftaran(): void
    {
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel()]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);           // 2001
        (new BibCadangan())->tambah($this->idInduk['ku10'], 2);    // 2002, 2003
        $pendaftaran = $this->db->table('pendaftaran')->countAllResults();
        $atlet       = $this->db->table('atlet')->countAllResults();

        $hasil = (new BibKhusus())->buat([
            ['nama' => '  Sari   Karangan ', 'sekolah' => 'SD Karangan Satu', 'ku' => $this->idInduk['ku10']],
            ['nama' => 'Tamu Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku12']],
            ['nama' => 'Bayu Karangan', 'sekolah' => 'SD Karangan Dua', 'ku' => (string) $this->idInduk['ku10']],
        ]);

        $this->assertTrue($hasil['berhasil'], $hasil['pesan']);
        $this->assertSame(['2004', '3001', '2005'], $hasil['nomor'], 'Urutan nomor mengikuti urutan baris per KU.');
        $this->assertSame('3 BIB khusus dibuat: 2004 Sari Karangan (KU 10); 3001 Tamu Karangan (KU 12); 2005 Bayu Karangan (KU 10).', $hasil['pesan']);
        $this->assertSame(5, $this->terakhir('2'));
        $this->assertSame(1, $this->terakhir('3'));

        $daftar = (new BibKhusus())->daftar();
        $this->assertSame(['2004', '2005', '3001'], array_column($daftar, 'nomor_dada'));
        $this->assertSame(['Sari Karangan', 'SD Karangan Satu', 'KU 10'], [$daftar[0]['nama'], $daftar[0]['sekolah'], $daftar[0]['kelompok_umur']]);
        $this->assertSame('', $daftar[2]['sekolah']);

        // Tidak ada pendaftaran atau atlet baru, jadi tidak ikut biaya, rekap, heat, atau hasil.
        $this->assertSame($pendaftaran, $this->db->table('pendaftaran')->countAllResults());
        $this->assertSame($atlet, $this->db->table('atlet')->countAllResults());

        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::BIB_KHUSUS)->get()->getRowArray();
        $this->assertSame(RiwayatAdmin::TANPA_ID, $riwayat['id_pendaftaran']);
        $this->assertSame($hasil['pesan'], $riwayat['ringkasan']);

        // Cadangan berikutnya melanjutkan setelah BIB khusus.
        $this->assertSame(['2006'], (new BibCadangan())->tambah($this->idInduk['ku10'], 1)['nomor']);
        $this->assertSame('3002', array_column((new BibCadangan())->ringkasan(), null, 'nama')['KU 12']['berikutnya']);
    }

    public function testLunasMelewatiNomorBibKhususWalauPenghitungTertinggal(): void
    {
        (new BibKhusus())->buat([['nama' => 'Tamu Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']]]);   // 2001
        $this->aturTerakhir('2', 0);   // penghitung tertinggal

        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel()]]);
        $this->assertTrue((new StatusPembayaran())->tandaiLunas($p['id'])['berhasil']);

        $this->assertSame('2002', $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRow()->nomor_dada);
    }

    public function testIsianSalahDanAwalanPenuhTidakMembuatApaPun(): void
    {
        $bib   = new BibKhusus();
        $hasil = $bib->buat([
            ['nama' => 'Benar Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']],
            ['nama' => '', 'sekolah' => 'SD Karangan', 'ku' => $this->idInduk['ku10']],
            ['nama' => str_repeat('a', BibKhusus::NAMA_MAKS + 1), 'sekolah' => str_repeat('b', BibKhusus::SEKOLAH_MAKS + 1), 'ku' => 99999],
        ]);

        $this->assertFalse($hasil['berhasil']);
        $this->assertSame([1, 2], array_keys($hasil['galat']));
        $this->assertSame(['nama'], array_keys($hasil['galat'][1]));
        $this->assertSame(['nama', 'sekolah', 'ku'], array_keys($hasil['galat'][2]));
        $this->assertSame(0, $this->db->table('bib_khusus')->countAllResults());

        $this->assertFalse($bib->buat([])['berhasil']);
        $this->assertFalse($bib->buat(array_fill(0, BibKhusus::BARIS_MAKS + 1, ['nama' => 'A', 'sekolah' => '', 'ku' => $this->idInduk['ku10']]))['berhasil']);

        // KU 12 tinggal satu nomor: dua nama KU 12 ditolak, nama KU 10 di baris yang sama juga tidak dibuat.
        $this->aturTerakhir('3', 998);
        $penuh = $bib->buat([
            ['nama' => 'Satu Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']],
            ['nama' => 'Dua Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku12']],
            ['nama' => 'Tiga Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku12']],
        ]);
        $this->assertFalse($penuh['berhasil']);
        $this->assertStringContainsString('KU 12 (3) hanya cukup untuk 1 nomor lagi, padahal perlu 2', $penuh['pesan']);
        $this->assertSame(0, $this->db->table('bib_khusus')->countAllResults());
        $this->assertSame(0, $this->terakhir('2'));
        $this->assertSame(998, $this->terakhir('3'));
    }

    public function testUbahNamaTetapNomorDanGantiKuMemberiNomorBaru(): void
    {
        $bib = new BibKhusus();
        $id  = $bib->buat([
            ['nama' => 'Salah Ketik', 'sekolah' => 'SD Karangan', 'ku' => $this->idInduk['ku10']],   // 2001
            ['nama' => 'Kedua Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']],            // 2002
        ])['id'];

        $hasil = $bib->ubah($id[0], ['nama' => 'Benar Karangan', 'sekolah' => 'SD Karangan', 'ku' => $this->idInduk['ku10']]);
        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(['2001'], $hasil['nomor']);
        $this->assertSame('BIB khusus 2001 diubah: nama "Salah Ketik" menjadi "Benar Karangan".', $hasil['pesan']);
        $this->assertNotSame('', $bib->daftar([$id[0]])[0]['diubah_pada']);

        $sama = $bib->ubah($id[0], ['nama' => 'Benar Karangan', 'sekolah' => 'SD Karangan', 'ku' => $this->idInduk['ku10']]);
        $this->assertTrue($sama['berhasil']);
        $this->assertStringStartsWith('Tidak ada yang berubah', $sama['pesan']);

        // 2001 bukan nomor teratas: pindah ke KU 12 memberi 3001, penghitung awalan 2 tetap 2.
        $pindah = $bib->ubah($id[0], ['nama' => 'Benar Karangan', 'sekolah' => 'SD Karangan', 'ku' => $this->idInduk['ku12']]);
        $this->assertTrue($pindah['berhasil']);
        $this->assertSame(['3001'], $pindah['nomor']);
        $this->assertStringContainsString('kelompok umur KU 10 menjadi KU 12, BIB 2001 menjadi 3001 (nomor lama tidak dipakai lagi)', $pindah['pesan']);
        $this->assertSame(2, $this->terakhir('2'));
        $this->assertSame(1, $this->terakhir('3'));

        // 2002 nomor teratas: pindah ke KU 15 menurunkan penghitung awalan 2 ke 1, jadi nomor berikutnya 2002; 2001 yang dilepas lebih dulu tetap tidak dipakai ulang.
        $teratas = $bib->ubah($id[1], ['nama' => 'Kedua Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku15']]);
        $this->assertSame(['4001'], $teratas['nomor']);
        $this->assertStringContainsString('nomor terakhir awalan 2 kembali ke 2001', $teratas['pesan']);
        $this->assertSame(1, $this->terakhir('2'));

        $galat = $bib->ubah($id[1], ['nama' => '', 'sekolah' => '', 'ku' => 0]);
        $this->assertFalse($galat['berhasil']);
        $this->assertSame(['nama', 'ku'], array_keys($galat['galat'][0]));
        $this->assertFalse($bib->ubah(99999, ['nama' => 'A', 'sekolah' => '', 'ku' => $this->idInduk['ku10']])['berhasil']);
        $this->assertSame(3, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::BIB_KHUSUS)->like('ringkasan', 'diubah')->countAllResults());
    }

    public function testHapusHanyaMenurunkanPenghitungBilaNomorTeratas(): void
    {
        $bib = new BibKhusus();
        $id  = $bib->buat(array_map(fn (string $n): array => ['nama' => $n . ' Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']], ['Satu', 'Dua', 'Tiga', 'Empat']))['id'];   // 2001–2004

        $tengah = $bib->hapus([$id[1]]);
        $this->assertTrue($tengah['berhasil']);
        $this->assertSame('1 BIB khusus dihapus: 2002 Dua Karangan. Nomornya tidak dipakai lagi.', $tengah['pesan']);
        $this->assertSame(4, $this->terakhir('2'));

        $atas = $bib->hapus([$id[3], $id[2], 99999]);
        $this->assertTrue($atas['berhasil']);
        $this->assertSame('2 BIB khusus dihapus: 2003 Tiga Karangan; 2004 Empat Karangan. Nomor terakhir awalan 2 kembali ke 2002.', $atas['pesan']);
        $this->assertSame(2, $this->terakhir('2'), '2002 sudah dihapus lebih dulu, tetapi tetap tidak dipakai ulang.');
        $this->assertSame(['2001'], array_column($bib->daftar(), 'nomor_dada'));

        $this->assertFalse($bib->hapus([])['berhasil']);
        $this->assertFalse($bib->hapus([$id[3]])['berhasil'], 'Yang sudah dihapus tidak ditemukan.');
        $this->assertSame(2, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::BIB_KHUSUS)->like('ringkasan', 'dihapus')->countAllResults());
    }

    public function testUrutkanUlangDitolakSelamaAdaBibKhusus(): void
    {
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel()]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);   // 2001
        $id = (new BibKhusus())->buat([['nama' => 'Tamu Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']]])['id'];

        $this->assertSame(1, (new UrutkanNomorDada())->ringkasan()['khusus']);
        $tolak = (new UrutkanNomorDada())->urutkan('Admin Uji');
        $this->assertFalse($tolak['berhasil']);
        $this->assertStringContainsString('ada 1 BIB khusus', (string) $tolak['pesan']);
        $this->assertSame('2001', $this->db->table('atlet')->where('id', $p['atlet'][0])->get()->getRow()->nomor_dada);

        (new BibKhusus())->hapus($id);
        $this->assertTrue((new UrutkanNomorDada())->urutkan('Admin Uji')['berhasil']);
    }

    public function testResetMenghapusSemuaBibKhusus(): void
    {
        (new BibKhusus())->buat([['nama' => 'Tamu Karangan', 'sekolah' => '', 'ku' => $this->idInduk['ku10']]]);

        $io = new MockInputOutput();
        CLI::setInputOutput($io);
        $io->setInputs(['RESET']);
        command('nomor-dada:reset');

        $this->assertStringContainsString('BIB khusus yang dihapus: 1.', $io->getOutput());
        $this->assertSame(0, $this->db->table('bib_khusus')->countAllResults());
        $this->assertSame(0, $this->terakhir('2'));
    }

    public function testTurunkanNomorTerakhir(): void
    {
        $awalan = [['awalan' => '2', 'nomor_terakhir' => 45], ['awalan' => '7', 'nomor_terakhir' => 3]];

        $this->assertSame(['2' => 43], NomorDada::turunkan($awalan, ['2045', '2044', '2040', '7002']));
        $this->assertSame(['7' => 0], NomorDada::turunkan($awalan, ['7001', '7002', '7003']));
        $this->assertSame([], NomorDada::turunkan($awalan, ['2044', 'abcd', '']));
    }

    private function aturTerakhir(string $awalan, int $urut): void
    {
        $this->db->table('awalan_nomor_dada')->where('awalan', $awalan)->update(['nomor_terakhir' => $urut]);
    }

    private function terakhir(string $awalan): int
    {
        return (int) $this->db->table('awalan_nomor_dada')->where('awalan', $awalan)->get()->getRow()->nomor_terakhir;
    }
}
