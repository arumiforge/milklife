<?php

use App\Libraries\Hasil\GabunganNomor;
use App\Libraries\Hasil\HasilLomba;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan murni hasil gabungan (F17-01, K330): isian per atlet, pemeriksaan
 * pilihan komponen, dan id nomor gabungan yang sah.
 *
 * @internal
 */
final class GabunganNomorMurniTest extends CIUnitTestCase
{
    private const GABUNGAN = ['id' => 9, 'nama' => 'Trilomba putra', 'jenis' => 'individu', 'jenis_hasil' => 'multi', 'komponen' => [
        ['kode' => 'lari-60', 'nama' => 'Lari 60 m', 'jenis' => 'waktu'],
        ['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh', 'jenis' => 'jarak'],
        ['kode' => 'tolak-peluru', 'nama' => 'Tolak Peluru', 'jenis' => 'jarak'],
    ]];

    public function testIsianKomponenKosongNolPoinDanTanpaPrestasiDns(): void
    {
        $kode  = ['lari-60', 'lompat-jauh', 'tolak-peluru'];
        $isian = GabunganNomor::isian($kode, [
            'a:1' => ['komponen' => ['lari-60' => '9,00', 'lompat-jauh' => '3,50'], 'keterangan' => [null, null, 'DNS']],
            'a:2' => ['komponen' => ['lari-60' => '', 'lompat-jauh' => '', 'tolak-peluru' => ''], 'keterangan' => ['DNF', 'NM', 'DNS']],
            'a:3' => ['komponen' => [], 'keterangan' => ['NM', null]],
            'a:4' => ['komponen' => ['lompat-jauh' => ''], 'keterangan' => ['NM', 'DQ']],
        ]);

        $this->assertSame(['komponen' => ['lari-60' => '9,00', 'lompat-jauh' => '3,50', 'tolak-peluru' => ''], 'keterangan' => ''], $isian['a:1']);
        $this->assertSame('DNF', $isian['a:2']['keterangan']);
        // NM hanya untuk lompat dan lempar: tidak dipakai di multi-lomba.
        $this->assertSame('DNS', $isian['a:3']['keterangan']);
        $this->assertSame('DQ', $isian['a:4']['keterangan']);
    }

    public function testPeriksaPilihan(): void
    {
        $calon = [
            ['id' => 1, 'nama' => '60 m', 'komponen' => [['kode' => 'lari-60', 'nama' => 'Lari 60 m']], 'milik_lain' => null],
            ['id' => 2, 'nama' => 'LJ', 'komponen' => [['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh']], 'milik_lain' => null],
            ['id' => 3, 'nama' => 'LJ lagi', 'komponen' => [['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh']], 'milik_lain' => null],
            ['id' => 4, 'nama' => 'Lembing', 'komponen' => [['kode' => 'lembing', 'nama' => 'Lempar Lembing']], 'milik_lain' => null],
            ['id' => 5, 'nama' => 'TP', 'komponen' => [['kode' => 'tolak-peluru', 'nama' => 'Tolak Peluru']], 'milik_lain' => 'Trilomba lain'],
        ];

        $this->assertNull(GabunganNomor::periksaPilihan(self::GABUNGAN, $calon, [1, 2]));
        $this->assertNull(GabunganNomor::periksaPilihan(self::GABUNGAN, $calon, []));
        $this->assertSame('Komponen Lompat Jauh dipakai dua nomor: LJ dan LJ lagi. Pilih salah satu.', GabunganNomor::periksaPilihan(self::GABUNGAN, $calon, [2, 3]));
        $this->assertStringStartsWith('Lembing memakai komponen Lempar Lembing', (string) GabunganNomor::periksaPilihan(self::GABUNGAN, $calon, [4]));
        $this->assertSame('TP sudah menjadi komponen Trilomba lain. Lepaskan dulu di halaman hasil nomor itu.', GabunganNomor::periksaPilihan(self::GABUNGAN, $calon, [5]));
        $this->assertStringStartsWith('Ada nomor yang tidak bisa dipilih', (string) GabunganNomor::periksaPilihan(self::GABUNGAN, $calon, [99]));
    }

    public function testBisaGabunganDanGabungKe(): void
    {
        $this->assertTrue(GabunganNomor::bisaGabungan(self::GABUNGAN, null));
        $this->assertFalse(GabunganNomor::bisaGabungan(self::GABUNGAN, 3), 'Nomor komponen bukan nomor gabungan.');
        $this->assertFalse(GabunganNomor::bisaGabungan(['jenis' => 'beregu'] + self::GABUNGAN, null));
        $this->assertFalse(GabunganNomor::bisaGabungan(['jenis_hasil' => 'waktu'] + self::GABUNGAN, null));

        $ada = [7 => true, 9 => true];
        $this->assertSame(9, HasilLomba::gabungKe('9', 7, $ada));
        $this->assertNull(HasilLomba::gabungKe(null, 7, $ada));
        $this->assertNull(HasilLomba::gabungKe(7, 7, $ada), 'Bukan dirinya sendiri.');
        $this->assertNull(HasilLomba::gabungKe(12, 7, $ada), 'Nomor gabungan yang sudah dihapus.');
    }
}
