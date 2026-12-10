<?php

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\SeriLintasan;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\PengaturanBersih;

/**
 * Cara start per nomor (F15-09, K272): tiga cara, kolom daftar start,
 * peringkat gabungan, dan urutan komponen lapangan Trilomba.
 *
 * @internal
 */
final class HasilCaraStartTest extends CIUnitTestCase
{
    // Istilah bawaan sistem: pengaturan di memori, bukan sisa tabel `settings` uji lain.
    use PengaturanBersih;

    public function testSahDanDari(): void
    {
        foreach (['lintasan', 'bersama', 'lapangan'] as $cara) {
            $this->assertTrue(CaraStart::sah($cara));
            $this->assertSame($cara, CaraStart::dari($cara));
        }

        foreach ([null, '', 'Lintasan', 'acak', 1] as $salah) {
            $this->assertFalse(CaraStart::sah($salah));
            $this->assertNull(CaraStart::dari($salah));
        }
    }

    public function testKolomDaftarStart(): void
    {
        $this->assertSame(['seri' => 'Heat', 'tempat' => 'Lintasan'], CaraStart::kolom('lintasan', 3));
        $this->assertSame(['seri' => null, 'tempat' => 'Urutan'], CaraStart::kolom('bersama', 1));
        $this->assertSame(['seri' => 'Kelompok', 'tempat' => 'Urutan'], CaraStart::kolom('bersama', 2));
        $this->assertSame(['seri' => null, 'tempat' => 'Urutan'], CaraStart::kolom('lapangan', 1));

        // Belum diatur: aturan lama menurut jenis hasil (pembagian lama tetap terbaca).
        $this->assertSame(['seri' => 'Heat', 'tempat' => 'Lintasan'], CaraStart::kolom(null, 2, JenisHasil::WAKTU));
        $this->assertSame(['seri' => 'Kelompok', 'tempat' => 'Urutan'], CaraStart::kolom(null, 2, JenisHasil::JARAK));
        $this->assertTrue(CaraStart::pakaiLintasan(null, JenisHasil::WAKTU));
        $this->assertFalse(CaraStart::pakaiLintasan('bersama', JenisHasil::WAKTU));
    }

    public function testPeringkatGabungan(): void
    {
        $this->assertTrue(CaraStart::peringkatGabungan('lintasan', true, 2), 'Final 2 heat.');
        $this->assertTrue(CaraStart::peringkatGabungan('lintasan', false, 3), 'Penyisihan beberapa heat juga gabungan (K336).');
        $this->assertFalse(CaraStart::peringkatGabungan('lintasan', true, 1));
        $this->assertTrue(CaraStart::peringkatGabungan('bersama', false, 2), 'Start bersama beberapa kelompok.');
        $this->assertFalse(CaraStart::peringkatGabungan('bersama', true, 1));
        $this->assertFalse(CaraStart::peringkatGabungan('lapangan', true, 1));
    }

    public function testUrutanKomponenLapanganTrilomba(): void
    {
        // Trilomba (K272): 60 m dengan heat dan lintasan, Lompat Jauh dan Tolak Peluru satu urutan tampil.
        $babak = [
            'aturan' => ['cara_start' => 'lintasan'],
            'nomor'  => ['komponen' => [
                ['kode' => 'lari60', 'nama' => '60 m', 'jenis' => JenisHasil::WAKTU],
                ['kode' => 'lj', 'nama' => 'Lompat Jauh', 'jenis' => JenisHasil::JARAK],
                ['kode' => 'tp', 'nama' => 'Tolak Peluru', 'jenis' => JenisHasil::JARAK],
            ]],
        ];
        $this->assertSame(['Lompat Jauh', 'Tolak Peluru'], SeriLintasan::komponenLapangan($babak));
        $this->assertSame([], SeriLintasan::komponenLapangan(['aturan' => ['cara_start' => 'lapangan']] + $babak));
        $this->assertSame([], SeriLintasan::komponenLapangan(['aturan' => ['cara_start' => 'lintasan'], 'nomor' => ['komponen' => []]]));

        $peserta = [
            ['kunci' => 'a:3', 'seri' => 1, 'lintasan' => 3],
            ['kunci' => 'a:1', 'seri' => 1, 'lintasan' => 5],
            ['kunci' => 'a:2', 'seri' => 2, 'lintasan' => 4],
            ['kunci' => 'a:9', 'seri' => null, 'lintasan' => null],
        ];
        $this->assertSame(['a:3' => 1, 'a:1' => 2, 'a:2' => 3], SeriLintasan::urutanKomponenLapangan($peserta));
    }

    public function testJudulSeriDanTempatHasil(): void
    {
        $this->assertSame('Heat 2', CaraStart::judulSeri('lintasan', CaraStart::kolom('lintasan', 2), 2));
        $this->assertSame('Kelompok 1', CaraStart::judulSeri('bersama', CaraStart::kolom('bersama', 2), 1));
        $this->assertSame('Urutan start', CaraStart::judulSeri('bersama', CaraStart::kolom('bersama', 1), 1));
        $this->assertSame('Urutan tampil', CaraStart::judulSeri('lapangan', CaraStart::kolom('lapangan', 1), 1));
        $this->assertSame('Belum dibagi', CaraStart::judulSeri('lintasan', CaraStart::kolom('lintasan', 2), 0));
        $this->assertSame(['Lint.', 'Urut', 'Klp.', 'Heat'], array_map(CaraStart::singkat(...), ['Lintasan', 'Urutan', 'Kelompok', 'Heat']));

        $baris = [['seri' => 2, 'lintasan' => 4], ['seri' => 1, 'lintasan' => 5], ['seri' => null, 'lintasan' => null]];
        $this->assertSame(2, CaraStart::jumlahSeri($baris));
        $this->assertSame('Heat 2 · Lint. 4', CaraStart::teksTempat(CaraStart::kolom('lintasan', 2), $baris[0]));
        $this->assertSame('Kelompok 2 · Urut 4', CaraStart::teksTempat(CaraStart::kolom('bersama', 2), $baris[0]));
        $this->assertSame('Urut 4', CaraStart::teksTempat(CaraStart::kolom('lapangan', 1), $baris[0]));
        $this->assertSame('', CaraStart::teksTempat(CaraStart::kolom('lintasan', 2), $baris[2]));

        $nomor = ['cara_start' => 'lintasan', 'jenis_hasil' => JenisHasil::WAKTU];
        $this->assertSame(['kolom' => ['seri' => 'Heat', 'tempat' => 'Lintasan'], 'gabungan' => true, 'jumlah_seri' => 2, 'sebutan' => 'heat'], CaraStart::tampilHasil($nomor, ['final' => true, 'hasil' => $baris]));
        $this->assertTrue(CaraStart::tampilHasil($nomor, ['final' => false, 'hasil' => $baris])['gabungan'], 'Penyisihan beberapa heat juga gabungan (K336).');
        $this->assertSame('kelompok', CaraStart::tampilHasil(['cara_start' => 'bersama'] + $nomor, ['final' => false, 'hasil' => $baris])['sebutan']);
        $this->assertSame(['seri' => null, 'tempat' => 'Urutan'], CaraStart::tampilHasil(['cara_start' => 'bersama'] + $nomor, ['final' => true, 'hasil' => [$baris[0]]])['kolom']);
    }
}
