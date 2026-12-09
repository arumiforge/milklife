<?php

use App\Libraries\Hasil\Angin;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LompatTinggi;
use App\Libraries\Hasil\Percobaan;
use App\Libraries\Hasil\Peringkat;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Isian laporan (F15-14): angin per heat dan per lompatan (`Angin`) dan
 * tanda O/X/P Lompat Tinggi (`LompatTinggi`), murni tanpa basis data. Juga
 * percobaan komponen Trilomba jarak (`Percobaan::komponenJarak()`, F17-11).
 *
 * @internal
 */
final class PercobaanAnginTest extends CIUnitTestCase
{
    public function testPercobaanKomponenTrilombaJarak(): void
    {
        // F17-11: komponen Trilomba jarak memakai percobaan seperti nomor jarak.
        $lj    = ['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh', 'jenis' => JenisHasil::JARAK];
        $lari  = ['kode' => 'lari-60', 'nama' => 'Lari 60 m', 'jenis' => JenisHasil::WAKTU];
        $multi = static fn (array $komponen): array => ['jenis_hasil' => JenisHasil::MULTI, 'komponen' => $komponen];

        $this->assertSame($lj, Percobaan::komponenJarak($multi([$lj])));
        $this->assertNull(Percobaan::komponenJarak($multi([$lari])));
        $this->assertNull(Percobaan::komponenJarak($multi([$lari, $lj])), 'Trilomba utuh: tiga komponen, tanpa percobaan.');
        $this->assertNull(Percobaan::komponenJarak($multi([])));
        $this->assertNull(Percobaan::komponenJarak(['jenis_hasil' => JenisHasil::JARAK, 'komponen' => []]));
        $this->assertNull(Percobaan::komponenJarak(['jenis_hasil' => JenisHasil::POIN, 'komponen' => [$lj]]));

        $this->assertTrue(Percobaan::dipakai(['jenis_hasil' => JenisHasil::JARAK]));
        $this->assertTrue(Percobaan::dipakai($multi([$lj])));
        $this->assertFalse(Percobaan::dipakai($multi([$lari])));
        $this->assertFalse(Percobaan::dipakai($multi([$lari, $lj])));
        $this->assertFalse(Percobaan::dipakai(['jenis_hasil' => JenisHasil::WAKTU]));

        // Keterangan NM dan r ikut nomor jarak.
        $this->assertSame(JenisHasil::JARAK, Peringkat::jenisKeterangan($multi([$lj])));
        $this->assertSame(JenisHasil::MULTI, Peringkat::jenisKeterangan($multi([$lari])));
        $this->assertArrayHasKey('NM', Peringkat::pilihan(Peringkat::jenisKeterangan($multi([$lj]))));
    }

    public function testUraiAngin(): void
    {
        $this->assertSame(['nilai' => '+1.2', 'galat' => null], Angin::urai('1,2'));
        $this->assertSame('+1.2', Angin::urai('+1.2')['nilai']);
        $this->assertSame('-0.7', Angin::urai('-0,7')['nilai']);
        $this->assertSame('-0.7', Angin::urai(' − 0.7 ')['nilai']);
        $this->assertSame('0.0', Angin::urai('0')['nilai']);
        $this->assertSame('0.0', Angin::urai('-0,0')['nilai']);
        $this->assertSame('+2.0', Angin::urai('2')['nilai']);
        $this->assertSame('NWI', Angin::urai('nwi')['nilai']);
        $this->assertSame(['nilai' => null, 'galat' => null], Angin::urai(''));
        $this->assertSame(['nilai' => null, 'galat' => null], Angin::urai(null));

        foreach (['1,25', 'abc', '+-1', '10,0', '1.2.3'] as $salah) {
            $urai = Angin::urai($salah);
            $this->assertNull($urai['nilai'], $salah);
            $this->assertStringContainsString('NWI', (string) $urai['galat'], $salah);
        }

        $this->assertSame('+9.9', Angin::urai('9,9')['nilai']);
    }

    public function testAnginPerHeatDanPerLompatan(): void
    {
        $this->assertTrue(Angin::perHeat(['jenis_hasil' => JenisHasil::WAKTU, 'cara_start' => 'lintasan']));
        $this->assertTrue(Angin::perHeat(['jenis_hasil' => JenisHasil::WAKTU, 'cara_start' => null]));
        $this->assertFalse(Angin::perHeat(['jenis_hasil' => JenisHasil::WAKTU, 'cara_start' => 'bersama']));
        $this->assertFalse(Angin::perHeat(['jenis_hasil' => JenisHasil::JARAK, 'cara_start' => 'lapangan']));

        $this->assertTrue(Angin::perLompatan(['jenis_hasil' => JenisHasil::JARAK, 'nama' => 'Lompat Jauh']));
        $this->assertFalse(Angin::perLompatan(['jenis_hasil' => JenisHasil::JARAK, 'nama' => 'Lompat Tinggi']));
        $this->assertFalse(Angin::perLompatan(['jenis_hasil' => JenisHasil::MULTI, 'nama' => 'Lompat Jauh']));
    }

    public function testSimpanBacaAngin(): void
    {
        $this->assertSame('{"1":"+1.2","3":"NWI"}', Angin::tulisSeri([3 => 'NWI', 1 => '+1.2', 2 => null]));
        $this->assertNull(Angin::tulisSeri([1 => null]));
        $this->assertSame([1 => '+1.2', 3 => 'NWI'], Angin::bacaSeri('{"3":"NWI","1":"+1.2","4":"aneh"}'));
        $this->assertSame([], Angin::bacaSeri('rusak'));

        $urai = Angin::uraiPercobaan(['0,4', '', '-0,7', '9'], 3);
        $this->assertSame(['angin' => ['+0.4', null, '-0.7'], 'galat' => null], $urai);
        $this->assertSame('["+0.4",null,"-0.7"]', Angin::tulisPercobaan($urai['angin']));
        $this->assertSame('["+0.4"]', Angin::tulisPercobaan(['+0.4', null, null]));
        $this->assertNull(Angin::tulisPercobaan([null, null]));
        $this->assertSame(['+0.4', null, '-0.7'], Angin::bacaPercobaan('["+0.4",null,"-0.7"]'));
        $this->assertNull(Angin::bacaPercobaan('["1,2"]'));
        $this->assertSame(['+0.4', '', ''], Angin::teks(['+0.4'], 3));
        $this->assertStringStartsWith('Angin percobaan 2:', (string) Angin::uraiPercobaan(['', 'x'], 3)['galat']);
        $this->assertNull(Angin::uraiPercobaan(['', ''], 3)['angin']);
    }

    public function testDaftarKetinggian(): void
    {
        $this->assertSame(['ketinggian' => [110, 115, 120], 'galat' => null], LompatTinggi::uraiDaftar("1,15 1,10\n120 ; 1.2"));
        $this->assertSame(['ketinggian' => [], 'galat' => null], LompatTinggi::uraiDaftar('  '));
        $this->assertSame(110, LompatTinggi::uraiTinggi('1,1'));
        $this->assertNull(LompatTinggi::uraiTinggi('5'));
        $this->assertNull(LompatTinggi::uraiTinggi('3,50'));
        $this->assertStringContainsString('"1x"', (string) LompatTinggi::uraiDaftar('1,10 1x')['galat']);
        $this->assertSame('1,15', LompatTinggi::tulisTinggi(115));
        $this->assertSame('[110,115]', LompatTinggi::tulisDaftar([110, 115]));
        $this->assertSame([110, 115], LompatTinggi::bacaDaftar('[115,110]'));
        $this->assertSame([], LompatTinggi::bacaDaftar('[1]'));
        $this->assertNull(LompatTinggi::tulisDaftar([]));
    }

    public function testTandaOxp(): void
    {
        foreach (['o' => 'O', 'xo' => 'XO', 'XX0' => 'XXO', 'xxx' => 'XXX', 'x' => 'X', 'p' => 'P', '-' => 'P', 'x-' => 'XP'] as $isi => $harap) {
            $this->assertSame(['tanda' => $harap, 'galat' => null], LompatTinggi::uraiTanda($isi), $isi);
        }

        foreach (['OX', 'XXXO', 'A', 'PO'] as $salah) {
            $this->assertNotNull(LompatTinggi::uraiTanda($salah)['galat'], $salah);
        }

        $urai = LompatTinggi::urai(['110' => 'o', 115 => 'xo', 120 => '', 125 => 'xxx', 130 => 'O'], [110, 115, 120, 125]);
        $this->assertSame(['ketinggian' => [110 => 'O', 115 => 'XO', 125 => 'XXX'], 'galat' => null], $urai);
        $this->assertSame('{"110":"O","115":"XO","125":"XXX"}', LompatTinggi::tulis($urai['ketinggian']));
        $this->assertSame([110 => 'O', 115 => 'XO', 125 => 'XXX'], LompatTinggi::baca('{"125":"XXX","110":"O","115":"XO"}'));
        $this->assertNull(LompatTinggi::baca('{"110":"Q"}'));
        $this->assertSame('1,10 O · 1,15 XO · 1,25 XXX', LompatTinggi::ringkasan($urai['ketinggian']));
        $this->assertSame(['ketinggian' => null, 'galat' => null], LompatTinggi::urai([], [110]));
        $this->assertStringStartsWith('Tinggi 1,15 m:', (string) LompatTinggi::urai([115 => 'OO'], [110, 115])['galat']);

        $this->assertTrue(LompatTinggi::adalah(['jenis_hasil' => JenisHasil::JARAK, 'nama' => 'Lompat Tinggi']));
        $this->assertFalse(LompatTinggi::adalah(['jenis_hasil' => JenisHasil::JARAK, 'nama' => 'Lompat Jauh']));
    }
}
