<?php

namespace Tests\Unit;

use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LompatTinggi;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Format Lompat Tinggi per nomor dan isian kotak O/X (F17-49, K377):
 * kepala kolom ketinggian, kotak percobaan, best, hitung mundur, dan NM
 * otomatis.
 *
 * @internal
 */
final class LompatTinggiTest extends CIUnitTestCase
{
    public function testFormatNomor(): void
    {
        $nomor = ['jenis_hasil' => JenisHasil::JARAK, 'nama' => 'Lompat Tinggi'];

        $this->assertTrue(LompatTinggi::adalah($nomor));
        $this->assertFalse(LompatTinggi::adalah(['jenis_hasil' => JenisHasil::JARAK, 'nama' => 'Lompat Jauh']));
        $this->assertFalse(LompatTinggi::adalah(['jenis_hasil' => JenisHasil::WAKTU, 'nama' => 'Lompat Tinggi']));

        // Kosong atau di luar batas = bawaan 8 ketinggian dan 3 percobaan.
        $this->assertSame(8, LompatTinggi::jumlahKetinggian($nomor));
        $this->assertSame(3, LompatTinggi::percobaanKetinggian($nomor));
        $this->assertSame(8, LompatTinggi::jumlahKetinggian(['jumlah_ketinggian' => '2']));
        $this->assertSame(8, LompatTinggi::jumlahKetinggian(['jumlah_ketinggian' => 11]));
        $this->assertSame(3, LompatTinggi::jumlahKetinggian(['jumlah_ketinggian' => '3']));
        $this->assertSame(10, LompatTinggi::jumlahKetinggian(['jumlah_ketinggian' => 10]));
        $this->assertSame(3, LompatTinggi::percobaanKetinggian(['percobaan_ketinggian' => 0]));
        $this->assertSame(3, LompatTinggi::percobaanKetinggian(['percobaan_ketinggian' => '6']));
        $this->assertSame(1, LompatTinggi::percobaanKetinggian(['percobaan_ketinggian' => '1']));
        $this->assertSame(5, LompatTinggi::percobaanKetinggian(['percobaan_ketinggian' => 5]));
    }

    public function testKepalaKolom(): void
    {
        $this->assertSame(['kolom' => [0 => 110, 1 => 115, 2 => null, 3 => 120], 'galat' => null], LompatTinggi::uraiKolom(['110', '1,15', '', ' 120 ']));
        $this->assertSame(['kolom' => [0 => null, 1 => null], 'galat' => null], LompatTinggi::uraiKolom(['', null]));

        $salah = LompatTinggi::uraiKolom(['110', 'abc']);
        $this->assertSame([], $salah['kolom']);
        $this->assertStringContainsString('kolom 2 "abc"', (string) $salah['galat']);

        $turun = LompatTinggi::uraiKolom(['115', '', '110']);
        $this->assertStringContainsString('harus naik', (string) $turun['galat']);
        $this->assertStringContainsString('110 cm di kolom 3', (string) $turun['galat']);

        $this->assertNotNull(LompatTinggi::uraiKolom(['120', '120'])['galat']);
        $this->assertNotNull(LompatTinggi::uraiKolom(['20'])['galat']);
    }

    public function testKotakPercobaan(): void
    {
        // Kotak kosong dipadatkan; tanda tampil dan angka 0 dibaca.
        $this->assertSame(['tanda' => 'XO', 'galat' => null], LompatTinggi::uraiTanda(['X', '', 'O']));
        $this->assertSame(['tanda' => 'XO', 'galat' => null], LompatTinggi::uraiTanda(['✕', '○', '']));
        $this->assertSame(['tanda' => 'XXX', 'galat' => null], LompatTinggi::uraiTanda(['x', 'x', 'x']));
        $this->assertSame(['tanda' => 'O', 'galat' => null], LompatTinggi::uraiTanda(['0', '', '']));
        $this->assertSame(['tanda' => null, 'galat' => null], LompatTinggi::uraiTanda(['', '', '']));

        $this->assertStringContainsString('Sesudah O', (string) LompatTinggi::uraiTanda(['O', 'X', ''])['galat']);
        $this->assertStringContainsString('Isi kotak percobaan', (string) LompatTinggi::uraiTanda(['A', '', ''])['galat']);

        // Banyak percobaan menurut format nomor.
        $this->assertSame('XXXXO', LompatTinggi::uraiTanda(['X', 'X', 'X', 'X', 'O'], 5)['tanda']);
        $this->assertSame('XXO', LompatTinggi::uraiTanda(['X', 'X', 'O'])['tanda']);
        $this->assertStringContainsString('Paling banyak 2 percobaan', (string) LompatTinggi::uraiTanda(['X', 'X', 'O'], 2)['galat']);
        $this->assertSame('O', LompatTinggi::uraiTanda(['O'], 1)['tanda']);
        $this->assertNotNull(LompatTinggi::uraiTanda(['X', 'O'], 1)['galat']);

        // Teks tanda lama tetap terbaca, termasuk P (lewat).
        $this->assertSame('XP', LompatTinggi::uraiTanda('x-')['tanda']);

        $this->assertSame(['X', 'O', ''], LompatTinggi::sel('XO'));
        $this->assertSame(['', '', ''], LompatTinggi::sel(null));
        $this->assertSame(['X', '', ''], LompatTinggi::sel('XP'));
        $this->assertSame(['X', 'X', 'O', '', ''], LompatTinggi::sel('XXO', 5));
    }

    public function testBestDanHitungMundur(): void
    {
        $a = [110 => 'O', 115 => 'XO', 120 => 'XXX'];
        $b = [110 => 'O', 115 => 'O', 120 => 'XXX'];
        $c = [110 => 'XXO', 115 => 'XXX'];

        $this->assertSame(115, LompatTinggi::terbaik($a));
        $this->assertNull(LompatTinggi::terbaik([110 => 'XXX']));
        $this->assertNull(LompatTinggi::terbaik(null));

        $this->assertSame(['di_best' => 1, 'total' => 1], LompatTinggi::gagal($a));
        $this->assertSame(['di_best' => 0, 'total' => 0], LompatTinggi::gagal($b));
        $this->assertSame(['di_best' => 0, 'total' => 3], LompatTinggi::gagal([110 => 'XXX']));

        // Sama tinggi: lebih sedikit gagal di best menang, lalu total gagal.
        $this->assertGreaterThan(LompatTinggi::ukuran(115, $a), LompatTinggi::ukuran(115, $b));
        $this->assertGreaterThan(LompatTinggi::ukuran(110, $c), LompatTinggi::ukuran(115, $a));
        $this->assertSame(115 * LompatTinggi::SKALA - 100 - 1, LompatTinggi::ukuran(115, $a));

        // Prestasi lama tanpa tanda O/X tetap dibandingkan menurut prestasinya.
        $this->assertSame(118 * LompatTinggi::SKALA, LompatTinggi::ukuran(118, null));
        $this->assertNull(LompatTinggi::ukuran(null, [110 => 'XXX']));
    }

    public function testNmOtomatis(): void
    {
        $this->assertTrue(LompatTinggi::semuaGagal([110 => 'XXX']));
        $this->assertTrue(LompatTinggi::semuaGagal([110 => 'XX', 115 => 'X']));
        $this->assertFalse(LompatTinggi::semuaGagal([110 => 'XX']));
        $this->assertFalse(LompatTinggi::semuaGagal([110 => 'XXO', 115 => 'XXX']));
        $this->assertFalse(LompatTinggi::semuaGagal(null));
        $this->assertTrue(LompatTinggi::semuaGagal([110 => 'XX'], 2));
    }

    public function testUraiDanSimpan(): void
    {
        $urai = LompatTinggi::urai([110 => ['O', '', ''], '115' => ['X', 'O', ''], 120 => ['', '', '']], [110, 115, 120]);
        $this->assertSame(['ketinggian' => [110 => 'O', 115 => 'XO'], 'galat' => null], $urai);
        $this->assertSame('{"110":"O","115":"XO"}', LompatTinggi::tulis($urai['ketinggian']));
        $this->assertSame([110 => 'O', 115 => 'XO'], LompatTinggi::baca('{"110":"O","115":"XO"}'));

        // Hanya ketinggian babak yang dibaca; semua kosong = null.
        $this->assertSame(['ketinggian' => null, 'galat' => null], LompatTinggi::urai([125 => ['O']], [110]));

        $salah = LompatTinggi::urai([110 => ['O', 'X', '']], [110]);
        $this->assertStringStartsWith('Tinggi 110 cm: ', (string) $salah['galat']);
    }
}
