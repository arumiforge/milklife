<?php

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\SeriLintasan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Cara start per nomor (F15-09, K272): tiga cara, kolom daftar start,
 * peringkat gabungan, dan urutan komponen lapangan Trilomba.
 *
 * @internal
 */
final class HasilCaraStartTest extends CIUnitTestCase
{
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
        $this->assertFalse(CaraStart::peringkatGabungan('lintasan', false, 3), 'Penyisihan per heat.');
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
}
