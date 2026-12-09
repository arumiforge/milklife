<?php

use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\PeringkatGabungan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Peringkat gabungan semua heat dari prestasi (F17-07, K336).
 *
 * @internal
 */
final class PeringkatGabunganTest extends CIUnitTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function b(int $id, ?int $seri, ?int $prestasi, ?int $peringkat = null, ?string $ket = null, ?int $tiba = null, ?int $lintasan = null): array
    {
        return ['id' => $id, 'seri' => $seri, 'prestasi' => $prestasi, 'seperseribu' => null, 'peringkat' => $peringkat, 'keterangan' => $ket, 'urutan_tiba' => $tiba, 'lintasan' => $lintasan, 'nomor_dada' => (string) $id, 'nama' => 'Atlet ' . $id];
    }

    public function testBerlakuHanyaLintasanAtauBersamaLebihDariSatu(): void
    {
        $this->assertTrue(PeringkatGabungan::berlaku('lintasan', 2));
        $this->assertTrue(PeringkatGabungan::berlaku('bersama', 3));
        $this->assertFalse(PeringkatGabungan::berlaku('lintasan', 1));
        $this->assertFalse(PeringkatGabungan::berlaku('lapangan', 3));
    }

    public function testWaktuTercepatSemuaHeatBukanPeringkatHeat(): void
    {
        // Heat 1: juara heat 12.50; heat 2: peringkat 2 heat 12.30 lebih cepat dari juara heat 1.
        $baris = [
            self::b(1, 1, 1250, 1),
            self::b(2, 1, 1300, 2),
            self::b(3, 2, 1200, 1),
            self::b(4, 2, 1230, 2),
        ];

        $this->assertSame([1 => 3, 2 => 4, 3 => 1, 4 => 2], PeringkatGabungan::hitung($baris, JenisHasil::WAKTU));

        $urut = PeringkatGabungan::urut($baris, JenisHasil::WAKTU);
        $this->assertSame([3, 4, 1, 2], array_column($urut, 'id'));
        $this->assertSame([1, 2, 1, 2], array_column($urut, 'pl_heat'));
        $this->assertSame([1, 2, 3, 4], array_column($urut, 'pg'));
    }

    public function testJarakTerbesarDulu(): void
    {
        $baris = [self::b(1, 1, 450), self::b(2, 2, 512), self::b(3, 1, 480)];

        $this->assertSame([1 => 3, 2 => 1, 3 => 2], PeringkatGabungan::hitung($baris, JenisHasil::JARAK));
    }

    public function testWaktuSamaBedaHeatBerperingkatSamaSatuHeatMenurutKedatangan(): void
    {
        $baris = [
            self::b(1, 1, 1250, 1, null, 1),
            self::b(2, 2, 1250, 1, null, 1),
            self::b(3, 3, 1300, 1, null, 1),
            self::b(4, 3, 1300, 2, null, 2),
        ];

        $this->assertSame([1 => 1, 2 => 1, 3 => 3, 4 => 4], PeringkatGabungan::hitung($baris, JenisHasil::WAKTU));
    }

    public function testKodeTanpaPeringkatDanBelumDiisiDiAkhir(): void
    {
        $baris = [
            self::b(1, 1, null, null, 'DNS'),
            self::b(2, 1, null),
            self::b(3, 2, null, null, 'DQ'),
            self::b(4, 2, 1300, 1),
            self::b(5, 1, 1400, 1, 'r'),
        ];

        $urut = PeringkatGabungan::urut($baris, JenisHasil::WAKTU);

        $this->assertSame([4, 5, 2, 3, 1], array_column($urut, 'id'));
        $this->assertSame([1, 2, null, null, null], array_column($urut, 'pg'));
    }
}
