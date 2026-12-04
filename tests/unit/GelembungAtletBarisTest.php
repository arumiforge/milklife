<?php

use App\Libraries\GelembungAtlet;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pembagian kartu "Our Athletes" menjadi baris (F14-06, K245):
 * `GelembungAtlet::bagiBaris()`.
 *
 * @internal
 */
final class GelembungAtletBarisTest extends CIUnitTestCase
{
    /**
     * @return list<int>
     */
    private static function atlet(int $n): array
    {
        return $n === 0 ? [] : range(1, $n);
    }

    public function testEmpatPuluhAtletMenjadiDuaBarisDuaPuluh(): void
    {
        $this->assertSame(40, GelembungAtlet::JUMLAH);
        $this->assertSame(GelembungAtlet::JUMLAH, GelembungAtlet::PER_BARIS * 2);
        $this->assertGreaterThanOrEqual(GelembungAtlet::JUMLAH, GelembungAtlet::KUMPULAN);

        $baris = GelembungAtlet::bagiBaris(self::atlet(40));
        $this->assertSame([20, 20], array_map(count(...), $baris));
        $this->assertSame(self::atlet(40), array_merge(...$baris), 'Urutan tetap, tidak ada yang hilang atau ganda.');
    }

    public function testLebihDariEmpatPuluhDipotong(): void
    {
        $this->assertSame([20, 20], array_map(count(...), GelembungAtlet::bagiBaris(self::atlet(55))));
    }

    public function testKurangDariEmpatPuluhDibagiRata(): void
    {
        $this->assertSame([4, 3], array_map(count(...), GelembungAtlet::bagiBaris(self::atlet(7))));
        $this->assertSame([3, 3], array_map(count(...), GelembungAtlet::bagiBaris(self::atlet(GelembungAtlet::MINIMAL_BERGESER))));
        $this->assertSame([16, 15], array_map(count(...), GelembungAtlet::bagiBaris(self::atlet(31))));
    }

    public function testKurangDariEnamSatuBarisDanKosongTanpaBaris(): void
    {
        $this->assertSame([self::atlet(5)], GelembungAtlet::bagiBaris(self::atlet(5)));
        $this->assertSame([[1]], GelembungAtlet::bagiBaris([1]));
        $this->assertSame([], GelembungAtlet::bagiBaris([]));
    }
}
