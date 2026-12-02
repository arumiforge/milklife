<?php

use App\Libraries\Pendaftaran\UrutanAtlet;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan murni urutan atlet (K207): kelompok umur termuda dulu, putra lalu
 * putri, nomor atlet (BIB) naik sebagai angka, tanpa nomor menurut nama.
 *
 * @internal
 */
final class PendaftaranUrutanAtletTest extends CIUnitTestCase
{
    /**
     * @param list<array{nama: string, ku: int, jk: string, nomor?: string|null, id?: int, peran?: string}> $atlet
     *
     * @return list<string>
     */
    private static function nama(array $atlet, bool $regu = false): array
    {
        $kunci = static fn (array $a): array => UrutanAtlet::kunci([$a['ku'], $a['ku']], $a['jk'], $a['nomor'] ?? null, $a['nama'], $a['id'] ?? 0);
        $urut  = $regu ? UrutanAtlet::urutkanRegu($atlet, $kunci) : UrutanAtlet::urutkan($atlet, $kunci);

        return array_column($urut, 'nama');
    }

    public function testKelompokUmurLaluPutraPutriLaluNomor(): void
    {
        $atlet = [
            ['nama' => 'KU12 PUTRI', 'ku' => 3, 'jk' => 'P', 'nomor' => '3001'],
            ['nama' => 'KU8 PUTRI', 'ku' => 1, 'jk' => 'P', 'nomor' => '1002'],
            ['nama' => 'KU10 PUTRA B', 'ku' => 2, 'jk' => 'L', 'nomor' => '2005'],
            ['nama' => 'KU8 PUTRA', 'ku' => 1, 'jk' => 'L', 'nomor' => '1003'],
            ['nama' => 'KU10 PUTRA A', 'ku' => 2, 'jk' => 'L', 'nomor' => '2001'],
            ['nama' => 'KU12 PUTRA', 'ku' => 3, 'jk' => 'L', 'nomor' => '3002'],
        ];

        $this->assertSame(
            ['KU8 PUTRA', 'KU8 PUTRI', 'KU10 PUTRA A', 'KU10 PUTRA B', 'KU12 PUTRA', 'KU12 PUTRI'],
            self::nama($atlet),
        );
    }

    public function testNomorDibandingkanSebagaiAngka(): void
    {
        $atlet = [
            ['nama' => 'E', 'ku' => 1, 'jk' => 'L', 'nomor' => '10002'],
            ['nama' => 'D', 'ku' => 1, 'jk' => 'L', 'nomor' => '1002'],
            ['nama' => 'B', 'ku' => 1, 'jk' => 'L', 'nomor' => '105'],
            ['nama' => 'A', 'ku' => 1, 'jk' => 'L', 'nomor' => '98'],
            ['nama' => 'C', 'ku' => 1, 'jk' => 'L', 'nomor' => '0999'],
        ];

        $this->assertSame(['A', 'B', 'C', 'D', 'E'], self::nama($atlet));
    }

    public function testTanpaNomorMenurutNamaDiBelakangYangBernomor(): void
    {
        $atlet = [
            ['nama' => 'Citra', 'ku' => 1, 'jk' => 'L', 'nomor' => null],
            ['nama' => 'ANDI', 'ku' => 1, 'jk' => 'L', 'nomor' => ''],
            ['nama' => 'Zaki', 'ku' => 1, 'jk' => 'L', 'nomor' => '1001'],
            ['nama' => 'bayu', 'ku' => 1, 'jk' => 'L'],
        ];

        $this->assertSame(['Zaki', 'ANDI', 'bayu', 'Citra'], self::nama($atlet));
    }

    public function testBelumLunasSemuaMenurutNamaDalamKelompokUmur(): void
    {
        $atlet = [
            ['nama' => 'Rani', 'ku' => 2, 'jk' => 'P'],
            ['nama' => 'Dodi', 'ku' => 2, 'jk' => 'L'],
            ['nama' => 'Tono', 'ku' => 1, 'jk' => 'L'],
            ['nama' => 'Ani', 'ku' => 2, 'jk' => 'P'],
            ['nama' => 'Budi', 'ku' => 2, 'jk' => 'L'],
        ];

        $this->assertSame(['Tono', 'Budi', 'Dodi', 'Ani', 'Rani'], self::nama($atlet));
    }

    public function testNamaSamaMemakaiIdLaluUrutanSemula(): void
    {
        $atlet = [
            ['nama' => 'SAMA', 'ku' => 1, 'jk' => 'L', 'id' => 9, 'nomor_lomba' => 'x'],
            ['nama' => 'SAMA', 'ku' => 1, 'jk' => 'L', 'id' => 4, 'nomor_lomba' => 'y'],
            ['nama' => 'SAMA', 'ku' => 1, 'jk' => 'L', 'id' => 4, 'nomor_lomba' => 'z'],
        ];

        $kunci = static fn (array $a): array => UrutanAtlet::kunci([$a['ku']], $a['jk'], null, $a['nama'], $a['id']);

        // Baris satu atlet di beberapa nomor tetap berdampingan dalam urutan semula.
        $this->assertSame(['y', 'z', 'x'], array_column(UrutanAtlet::urutkan($atlet, $kunci), 'nomor_lomba'));
    }

    public function testKelompokUmurMemakaiUrutanLaluId(): void
    {
        $atlet = [
            ['nama' => 'B', 'jk' => 'L', 'ku' => [1, 7]],
            ['nama' => 'C', 'jk' => 'L', 'ku' => [2, 1]],
            ['nama' => 'A', 'jk' => 'L', 'ku' => [1, 3]],
        ];

        $urut = UrutanAtlet::urutkan($atlet, static fn (array $a): array => UrutanAtlet::kunci($a['ku'], $a['jk'], null, $a['nama']));

        $this->assertSame(['A', 'B', 'C'], array_column($urut, 'nama'));
    }

    public function testAnggotaReguIntiDuluLaluUrutanAtlet(): void
    {
        $anggota = [
            ['nama' => 'Cadangan 2', 'ku' => 2, 'jk' => 'L', 'nomor' => '2003', 'peran' => 'cadangan'],
            ['nama' => 'Inti putri', 'ku' => 2, 'jk' => 'P', 'nomor' => '2001', 'peran' => 'inti'],
            ['nama' => 'Inti 105', 'ku' => 2, 'jk' => 'L', 'nomor' => '105', 'peran' => 'inti'],
            ['nama' => 'Cadangan 1', 'ku' => 2, 'jk' => 'L', 'nomor' => '99', 'peran' => 'cadangan'],
            ['nama' => 'Inti 98', 'ku' => 2, 'jk' => 'L', 'nomor' => '98', 'peran' => 'inti'],
        ];

        $this->assertSame(['Inti 98', 'Inti 105', 'Inti putri', 'Cadangan 1', 'Cadangan 2'], self::nama($anggota, regu: true));
    }

    public function testDaftarKosong(): void
    {
        $this->assertSame([], UrutanAtlet::urutkan([], static fn (array $a): array => UrutanAtlet::kunci([], null, null, null)));
        $this->assertSame([], UrutanAtlet::urutkanRegu([], static fn (array $a): array => UrutanAtlet::kunci([], null, null, null)));
    }
}
