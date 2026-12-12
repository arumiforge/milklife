<?php

use App\Libraries\Hasil\AturanBagi;
use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\JenisHasil;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan lolos Q kedatangan tiap heat + q waktu terbaik (F17-57, K406):
 * pemilihan aturan menurut nama, jarak, babak tujuan, dan banyak heat;
 * siapa yang lolos; waktu sama di batas diserahkan ke panitia.
 *
 * @internal
 */
final class HasilAturanLolosTest extends CIUnitTestCase
{
    /**
     * Baris calon seperti `PeringkatGabungan::urut()`: kunci, heat, peringkat
     * gabungan, dan kedatangan di heat.
     *
     * @return array<string, mixed>
     */
    private static function baris(string $kunci, ?int $seri, ?int $pg, ?int $plHeat, ?string $keterangan = null): array
    {
        return ['kunci' => $kunci, 'seri' => $seri, 'pg' => $pg, 'pl_heat' => $plHeat, 'prestasi' => $pg === null ? null : 1000 + $pg, 'keterangan' => $keterangan];
    }

    public function testJarakDariNamaNomor(): void
    {
        $this->assertSame(60, AturanLolos::jarak('Lari 60 m'));
        $this->assertSame(100, AturanLolos::jarak('LARI 100M'));
        $this->assertSame(400, AturanLolos::jarak('Lari 400 meter putra'));
        $this->assertSame(1500, AturanLolos::jarak('Lari 1.500 m'));
        $this->assertSame(1500, AturanLolos::jarak('Lari 1500 m'));
        $this->assertNull(AturanLolos::jarak('Estafet 4 × 100 m'));
        $this->assertNull(AturanLolos::jarak('Estafet 8x50 m'));
        $this->assertNull(AturanLolos::jarak("Kanga's Escape"));
        $this->assertNull(AturanLolos::jarak('Formula 1'));
    }

    public function testAturanBawaanLari60Sampai400KeFinal(): void
    {
        $lari = static fn (string $nama): array => ['nama' => $nama, 'jenis_hasil' => JenisHasil::WAKTU, 'cara_start' => 'lintasan'];
        $pola = static fn (?array $a): ?array => $a === null ? null : [$a['juara'], $a['waktu']];

        // 2 heat: 3 + 2; 3 heat: 2 + 2; 4 heat: 1 + 4; 5 heat: 1 + 3; 6 heat atau lebih: 8 waktu terbaik.
        $this->assertSame([3, 2], $pola(AturanLolos::pilih($lari('Lari 60 m'), 'Final', 2, AturanLolos::BAWAAN)));
        $this->assertSame([2, 2], $pola(AturanLolos::pilih($lari('Lari 100 m'), 'Final', 3, AturanLolos::BAWAAN)));
        $this->assertSame([1, 4], $pola(AturanLolos::pilih($lari('Lari 200 m'), 'Final', 4, AturanLolos::BAWAAN)));
        $this->assertSame([1, 3], $pola(AturanLolos::pilih($lari('Lari 400 m'), 'Final', 5, AturanLolos::BAWAAN)));
        $this->assertSame([0, 8], $pola(AturanLolos::pilih($lari('Lari 80 m'), 'Final', 6, AturanLolos::BAWAAN)));
        $this->assertSame([0, 8], $pola(AturanLolos::pilih($lari('Lari 80 m'), 'Final', 9, AturanLolos::BAWAAN)));

        // Tidak kena: satu heat, Semi final, di luar 60–400 m, estafet, nomor lain, bukan Heat dan lintasan, bukan waktu.
        $this->assertNull(AturanLolos::pilih($lari('Lari 60 m'), 'Final', 1, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih($lari('Lari 60 m'), 'Semi final', 2, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih($lari('Lari 40 m'), 'Final', 2, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih($lari('Lari 800 m'), 'Final', 2, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih($lari('Estafet 4 × 100 m'), 'Final', 2, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih($lari("Kanga's Escape"), 'Final', 2, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih(['cara_start' => 'bersama'] + $lari('Lari 60 m'), 'Final', 2, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih(['jenis_hasil' => JenisHasil::JARAK] + $lari('Lari 60 m'), 'Final', 2, AturanLolos::BAWAAN));
        $this->assertNull(AturanLolos::pilih($lari('Lari 60 m'), 'Final', 2, []));
    }

    public function testQKedatanganLaluQKecilWaktuTerbaik(): void
    {
        // Dua heat, 3 + 2: tiga pertama tiap heat Q, lalu dua waktu tercepat sisanya q.
        $baris = [
            self::baris('a:1', 1, 1, 1), self::baris('a:2', 2, 2, 1), self::baris('a:3', 1, 3, 2),
            self::baris('a:4', 1, 4, 3), self::baris('a:5', 1, 5, 4), self::baris('a:6', 2, 6, 2),
            self::baris('a:7', 1, 7, 5), self::baris('a:8', 2, 8, 3), self::baris('a:9', 2, 9, 4),
            self::baris('a:10', 2, 10, 5), self::baris('a:11', 2, null, null, 'DNS'),
        ];
        $hasil = AturanLolos::tentukan($baris, ['juara' => 3, 'waktu' => 2]);

        $this->assertSame(['a:1', 'a:3', 'a:4', 'a:2', 'a:6', 'a:8'], $hasil['Q']);
        $this->assertSame(['a:5', 'a:7'], $hasil['q']);
        $this->assertSame([], $hasil['sama']);
        $this->assertSame(0, $hasil['belum']);

        // Enam heat atau lebih: hanya waktu terbaik.
        $waktu = AturanLolos::tentukan($baris, ['juara' => 0, 'waktu' => 4]);
        $this->assertSame([], $waktu['Q']);
        $this->assertSame(['a:1', 'a:2', 'a:3', 'a:4'], $waktu['q']);
    }

    public function testWaktuSamaDiBatasDiserahkanKePanitia(): void
    {
        // q terakhir: a:6 dan a:7 dari heat berbeda berwaktu sama (peringkat gabungan sama).
        $baris = [
            self::baris('a:1', 1, 1, 1), self::baris('a:2', 2, 2, 1), self::baris('a:5', 1, 3, 2),
            self::baris('a:6', 1, 4, 3), self::baris('a:7', 2, 4, 2), self::baris('a:8', 2, 6, 3),
            self::baris('a:9', 1, null, null),
        ];
        $hasil = AturanLolos::tentukan($baris, ['juara' => 1, 'waktu' => 2]);

        $this->assertSame(['a:1', 'a:2'], $hasil['Q']);
        $this->assertSame(['a:5'], $hasil['q']);
        $this->assertSame(['a:6', 'a:7'], $hasil['sama']);
        $this->assertSame(1, $hasil['belum']);

        // Kedatangan sama di batas Q satu heat: keduanya diserahkan ke panitia dan tidak ikut q.
        $kedatangan = AturanLolos::tentukan([
            self::baris('a:1', 1, 1, 1), self::baris('a:2', 1, 2, 2), self::baris('a:3', 1, 2, 2),
            self::baris('a:4', 2, 4, 1), self::baris('a:5', 2, 5, 2), self::baris('a:6', 2, 6, 3),
        ], ['juara' => 2, 'waktu' => 1]);
        $this->assertSame(['a:1', 'a:4', 'a:5'], $kedatangan['Q']);
        $this->assertSame(['a:2', 'a:3'], $kedatangan['sama']);
        $this->assertSame(['a:6'], $kedatangan['q']);
    }

    public function testPeriksaDanTeksAturan(): void
    {
        $hasil = AturanLolos::periksa([
            ['nama' => 'Final', 'kata' => ' Lari ,, ', 'jarak_min' => '60', 'jarak_max' => '400', 'babak' => 'Final', 'heat_min' => '2', 'heat_max' => '2', 'juara' => '3', 'waktu' => '2'],
            ['nama' => '', 'kata' => '', 'jarak_min' => '', 'jarak_max' => '', 'babak' => 'Final', 'heat_min' => '', 'heat_max' => '', 'juara' => '', 'waktu' => ''],
            ['nama' => 'Dihapus', 'kata' => 'Lari', 'babak' => 'Final', 'juara' => '1', 'hapus' => '1'],
            ['nama' => 'Semua', 'kata' => '', 'jarak_min' => '', 'jarak_max' => '', 'babak' => 'lanjutan', 'heat_min' => '', 'heat_max' => '', 'juara' => '', 'waktu' => '8'],
        ]);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame(['nama' => 'Final', 'kata' => 'Lari', 'jarak_min' => 60, 'jarak_max' => 400, 'babak' => 'Final', 'heat_min' => 2, 'heat_max' => 2, 'juara' => 3, 'waktu' => 2, 'aktif' => true], $hasil['aturan'][0]);
        $this->assertSame(['nama' => 'Semua', 'kata' => '', 'jarak_min' => null, 'jarak_max' => null, 'babak' => 'lanjutan', 'heat_min' => 2, 'heat_max' => null, 'juara' => 0, 'waktu' => 8, 'aktif' => true], $hasil['aturan'][1]);
        $this->assertSame(AturanLolos::BAWAAN, AturanLolos::periksa(array_map(AturanLolos::keIsian(...), AturanLolos::BAWAAN))['aturan']);

        $this->assertSame('Nomor Lari 60–400 m · Final · dari 2 heat: 3 kedatangan teratas tiap heat (Q) + 2 waktu terbaik berikutnya (q)', AturanLolos::teks($hasil['aturan'][0]));
        $this->assertSame('Semua nomor lari ber-heat · Semua babak lanjutan · dari 2 heat atau lebih: 8 waktu terbaik gabungan semua heat (q)', AturanLolos::teks($hasil['aturan'][1]));
        $this->assertSame('juara tiap heat (Q) + 4 waktu terbaik berikutnya (q)', AturanLolos::teksLolos(AturanLolos::BAWAAN[2]));

        $salah = AturanLolos::periksa([
            ['nama' => 'A', 'babak' => 'Babak 9', 'jarak_min' => '400', 'jarak_max' => '60', 'heat_min' => '1', 'juara' => '0', 'waktu' => '0'],
            ['nama' => 'B', 'babak' => 'Final', 'jarak_min' => 'x', 'heat_min' => '3', 'heat_max' => '2', 'juara' => '-1', 'waktu' => '100'],
        ]);
        $this->assertSame(['0.babak', '0.jarak_min', '0.heat_min', '0.juara', '1.jarak_min', '1.heat_min', '1.juara', '1.waktu'], array_keys($salah['galat']));
    }

    public function testAturanBisaDimatikan(): void
    {
        // F17-60, K409: centang Aktif. Tanpa kunci (aturan lama) = aktif; '0', '' atau false = mati.
        $this->assertTrue(AturanBagi::aktifIsian([]));
        $this->assertTrue(AturanBagi::aktifIsian(['aktif' => '1']));
        $this->assertTrue(AturanBagi::aktifIsian(['aktif' => true]));
        $this->assertFalse(AturanBagi::aktifIsian(['aktif' => '0']));
        $this->assertFalse(AturanBagi::aktifIsian(['aktif' => '']));
        $this->assertFalse(AturanBagi::aktifIsian(['aktif' => false]));

        $isian = array_map(AturanLolos::keIsian(...), AturanLolos::BAWAAN);
        $this->assertSame('1', $isian[0]['aktif']);
        $isian[0]['aktif'] = '0';
        $aturan = AturanLolos::periksa($isian)['aturan'];
        $this->assertFalse($aturan[0]['aktif']);
        $this->assertSame('0', AturanLolos::keIsian($aturan[0])['aktif']);

        // Aturan 2 heat dimatikan: Final dari 2 heat tanpa aturan (waktu gabungan, K371); 3 heat tetap.
        $nomor = ['nama' => 'Lari 100 m', 'jenis_hasil' => JenisHasil::WAKTU];
        $this->assertNull(AturanLolos::pilih($nomor, 'Final', 2, $aturan));
        $this->assertSame(2, AturanLolos::pilih($nomor, 'Final', 3, $aturan)['juara'] ?? null);

        // Aturan bagi babak: yang mati dilewati, aturan berikutnya yang cocok dipakai.
        $bagi = AturanBagi::BAWAAN;
        $bagi[0]['aktif'] = false;
        $this->assertSame('acak', AturanBagi::pilih(['nama' => 'Lari 60 m'], 'Final', true, 1, $bagi)['lintasan'] ?? null);
        $this->assertSame('tetap', AturanBagi::pilih(['nama' => 'Lari 60 m'], 'Final', true, 1, AturanBagi::BAWAAN)['lintasan'] ?? null);
        $this->assertSame(['Babak lanjutan lari dan estafet'], array_column(AturanBagi::untukNomor(['nama' => 'Lari 60 m'], $bagi), 'nama'));
    }
}
