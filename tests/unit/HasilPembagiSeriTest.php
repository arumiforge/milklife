<?php

use App\Libraries\Hasil\AturanBagi;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\PembagiSeri;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pembagi seri dan lintasan (F9-08, K140 butir 8, K196): rata, acak penuh
 * berbenih dengan paling banyak 3 atlet satu sekolah per seri (serata mungkin
 * bila tidak bisa), dan unggulan zig-zag dari urutan centang panitia dengan
 * urutan lintasan World Athletics. Aturan lolos Q/q otomatis dihapus (K196).
 *
 * @internal
 */
final class HasilPembagiSeriTest extends CIUnitTestCase
{
    /**
     * @param array<string, int> $sekolah kunci sekolah => banyak peserta
     *
     * @return list<array{kunci: string, sekolah: string}>
     */
    private static function peserta(array $sekolah): array
    {
        $hasil = [];
        $i     = 1;

        foreach ($sekolah as $s => $jumlah) {
            for ($j = 0; $j < $jumlah; $j++) {
                $hasil[] = ['kunci' => 'a:' . $i++, 'sekolah' => $s];
            }
        }

        return $hasil;
    }

    // ---------- Banyak dan ukuran seri ----------

    public function testJumlahDanUkuranSeriRata(): void
    {
        $this->assertSame(0, PembagiSeri::jumlahSeri(0, 8));
        $this->assertSame(1, PembagiSeri::jumlahSeri(8, 8));
        $this->assertSame(2, PembagiSeri::jumlahSeri(9, 8));
        $this->assertSame(3, PembagiSeri::jumlahSeri(20, 8));
        $this->assertSame(1, PembagiSeri::jumlahSeri(40, 0), 'Tanpa batas kelompok: satu seri.');

        $this->assertSame([7, 7, 6], PembagiSeri::ukuranSeri(20, 3));
        $this->assertSame([5, 4], PembagiSeri::ukuranSeri(9, 2));
        $this->assertSame([], PembagiSeri::ukuranSeri(0, 2));
    }

    public function testTempatBawaanMenurutJenisHasil(): void
    {
        $this->assertSame(8, PembagiSeri::tempatBawaan(JenisHasil::WAKTU));
        $this->assertSame(0, PembagiSeri::tempatBawaan(JenisHasil::JARAK));
        $this->assertTrue(PembagiSeri::pakaiLintasan(JenisHasil::WAKTU));
        $this->assertFalse(PembagiSeri::pakaiLintasan(JenisHasil::MULTI));
    }

    // ---------- Urutan lintasan ----------

    public function testUrutanLintasanBawaanDanPeriksa(): void
    {
        $this->assertSame('3,4,5,6;7,8;1,2', PembagiSeri::urutanBawaan(8));
        $this->assertSame('3,4;2,5;1,6', PembagiSeri::urutanBawaan(6));
        $this->assertSame('3;2,4;1,5', PembagiSeri::urutanBawaan(5));
        $this->assertSame([[3, 4, 5, 6], [7, 8], [1, 2]], PembagiSeri::kelompokLintasan(null, 8));
        $this->assertSame([[4], [5], [3], [6], [2], [7], [1], [8]], PembagiSeri::kelompokLintasan('4;5;3;6;2;7;1;8', 8));

        $this->assertNull(PembagiSeri::periksaUrutan('', 8));
        $this->assertNull(PembagiSeri::periksaUrutan(' 4, 5 ;3,6;7,8; 1,2 ', 8));
        $this->assertStringContainsString('tepat sekali', (string) PembagiSeri::periksaUrutan('3,4,5,6;7,8;1', 8));
        $this->assertStringContainsString('tepat sekali', (string) PembagiSeri::periksaUrutan('3,4,5,6;7,8;1,1,2', 8));
        $this->assertStringContainsString('angka', (string) PembagiSeri::periksaUrutan('3-6', 8));
        $this->assertSame('4,5;3,6;7,8;1,2', PembagiSeri::rapikanUrutan(' 4, 5 ;3,6;7,8; 1,2 '));

        // Isian salah tidak dipakai: kembali ke bawaan.
        $this->assertSame([[3, 4, 5, 6], [7, 8], [1, 2]], PembagiSeri::kelompokLintasan('1,2,3', 8));
    }

    // ---------- Babak pertama: acak ----------

    public function testBagiAcakRataDanLintasanUnik(): void
    {
        $peserta = self::peserta(['s1' => 4, 's2' => 4, 's3' => 4, 's4' => 4, 's5' => 4]);
        $bagi    = PembagiSeri::bagiAcak($peserta, 8, true, 2026);

        $this->assertCount(20, $bagi);
        $perSeri = [];

        foreach ($bagi as $kunci => $t) {
            $perSeri[$t['seri']][] = $t['lintasan'];
        }

        ksort($perSeri);
        $this->assertSame([1, 2, 3], array_keys($perSeri));
        $this->assertSame([7, 7, 6], array_map('count', array_values($perSeri)));

        foreach ($perSeri as $lintasan) {
            $this->assertSame(count($lintasan), count(array_unique($lintasan)), 'Lintasan dalam satu seri tidak boleh sama.');
            // Lintasan berurutan dari 1 tanpa yang kosong di antaranya (K333).
            $urut = $lintasan;
            sort($urut);
            $this->assertSame(range(1, count($lintasan)), $urut);
        }

        sort($perSeri[3]);
        $this->assertSame([1, 2, 3, 4, 5, 6], $perSeri[3], 'Seri berisi 6 memakai lintasan 1–6.');
    }

    public function testSeriTidakPenuhMemakaiLintasanBerurutanDariSatu(): void
    {
        $bagi     = PembagiSeri::bagiAcak(self::peserta(['s1' => 6]), 8, true, 7);
        $lintasan = array_column($bagi, 'lintasan');
        sort($lintasan);
        $this->assertSame([1, 2, 3, 4, 5, 6], $lintasan);

        // Kanga's Escape 4 lintasan per heat: 7 regu menjadi 4 + 3, lintasan 1–4 dan 1–3.
        $bagi = PembagiSeri::bagiAcak(self::peserta(['s1' => 1, 's2' => 1, 's3' => 1, 's4' => 1, 's5' => 1, 's6' => 1, 's7' => 1]), 4, true, 9);
        $per  = [];

        foreach ($bagi as $t) {
            $per[$t['seri']][] = $t['lintasan'];
        }

        ksort($per);
        $per = array_map(static function (array $l): array {
            sort($l);

            return $l;
        }, $per);
        $this->assertSame([1 => [1, 2, 3, 4], 2 => [1, 2, 3]], $per);
        // Acakan tetap: siapa di lintasan mana berubah menurut kode acak.
        $this->assertNotSame(PembagiSeri::bagiAcak(self::peserta(['s1' => 6]), 8, true, 7), PembagiSeri::bagiAcak(self::peserta(['s1' => 6]), 8, true, 8));
    }

    /**
     * Banyak atlet per sekolah per seri.
     *
     * @param list<array{kunci: string, sekolah: string}>    $peserta
     * @param array<string, array{seri: int, lintasan: int}> $bagi
     *
     * @return array<string, array<int, int>>
     */
    private static function hitungSekolah(array $peserta, array $bagi): array
    {
        $hitung = [];

        foreach ($peserta as $p) {
            $seri                         = $bagi[$p['kunci']]['seri'];
            $hitung[$p['sekolah']][$seri] = ($hitung[$p['sekolah']][$seri] ?? 0) + 1;
        }

        return $hitung;
    }

    public function testPalingBanyakTigaAtletSatuSekolahPerSeriDiBanyakBenih(): void
    {
        // K196: 40 atlet, 5 seri; sekolah besar berisi 12 dan 9 atlet.
        $peserta = self::peserta(['s1' => 12, 's2' => 9, 's3' => 6, 's4' => 5, 's5' => 4, 's6' => 2, 's7' => 1, 's8' => 1]);

        for ($benih = 1; $benih <= 300; $benih++) {
            $bagi = PembagiSeri::bagiAcak($peserta, 8, true, $benih);

            $this->assertCount(40, $bagi);

            foreach (self::hitungSekolah($peserta, $bagi) as $sekolah => $seri) {
                $this->assertLessThanOrEqual(PembagiSeri::BATAS_SEKOLAH, max($seri), 'Benih ' . $benih . ', sekolah ' . $sekolah);
            }

            $this->assertSame([], PembagiSeri::pelanggaran(array_map(static fn (array $p): array => ['sekolah' => $p['sekolah'], 'seri' => $bagi[$p['kunci']]['seri']], $peserta)));
        }
    }

    public function testBatasSekolahDiBerbagaiUkuran(): void
    {
        // Banyak susunan acak: syarat tetap terpenuhi selama mungkin.
        for ($benih = 1; $benih <= 200; $benih++) {
            $acak    = new Random\Randomizer(new Random\Engine\Mt19937($benih));
            $seri    = $acak->getInt(2, 6);
            $sekolah = [];
            $sisa    = $acak->getInt($seri * 4, $seri * 8);

            for ($s = 1; $sisa > 0; $s++) {
                $jumlah            = min($sisa, $acak->getInt(1, 3 * $seri));
                $sekolah['s' . $s] = $jumlah;
                $sisa -= $jumlah;
            }

            $peserta = self::peserta($sekolah);
            $bagi    = PembagiSeri::bagiAcak($peserta, 8, true, $benih, $seri);

            foreach (self::hitungSekolah($peserta, $bagi) as $nama => $perSeri) {
                $this->assertLessThanOrEqual(PembagiSeri::BATAS_SEKOLAH, max($perSeri), 'Benih ' . $benih . ', sekolah ' . $nama);
            }
        }
    }

    public function testSekolahTerlaluBanyakDibagiSerataMungkinDenganPeringatan(): void
    {
        // 10 atlet satu sekolah di 2 seri: tidak mungkin paling banyak 3, jadi 5 dan 5.
        $peserta = self::peserta(['s1' => 10, 's2' => 3, 's3' => 3]);

        foreach ([1, 2, 3, 77, 2026] as $benih) {
            $bagi   = PembagiSeri::bagiAcak($peserta, 8, true, $benih);
            $hitung = self::hitungSekolah($peserta, $bagi);

            ksort($hitung['s1']);
            $this->assertSame([1 => 5, 2 => 5], $hitung['s1'], 'Benih ' . $benih);
            $this->assertLessThanOrEqual(3, max($hitung['s2']));

            $langgar = PembagiSeri::pelanggaran(array_map(static fn (array $p): array => ['sekolah' => $p['sekolah'], 'seri' => $bagi[$p['kunci']]['seri']], $peserta));
            $this->assertSame([['sekolah' => 's1', 'seri' => 1, 'jumlah' => 5], ['sekolah' => 's1', 'seri' => 2, 'jumlah' => 5]], $langgar);
        }

        $this->assertSame([], PembagiSeri::pelanggaran([['sekolah' => 's1', 'seri' => null], ['sekolah' => 's1', 'seri' => 1]]));
    }

    public function testAcakPenuhBukanSekadarSebar(): void
    {
        // Sekolah dengan 2 atlet di 3 seri boleh satu seri (acak penuh, K196),
        // tidak selalu dipisah seperti aturan lama.
        $peserta = self::peserta(['s1' => 2, 's2' => 2, 's3' => 2, 's4' => 2, 's5' => 2, 's6' => 2, 's7' => 2, 's8' => 2, 's9' => 2, 's10' => 2, 's11' => 2, 's12' => 2]);
        $bersama = 0;

        for ($benih = 1; $benih <= 50; $benih++) {
            foreach (self::hitungSekolah($peserta, PembagiSeri::bagiAcak($peserta, 8, true, $benih)) as $perSeri) {
                $bersama += max($perSeri) === 2 ? 1 : 0;
            }
        }

        $this->assertGreaterThan(0, $bersama);
    }

    public function testBenihSamaHasilSamaBenihLainBerbeda(): void
    {
        $peserta = self::peserta(['s1' => 5, 's2' => 5, 's3' => 6]);

        $this->assertSame(PembagiSeri::bagiAcak($peserta, 8, true, 42), PembagiSeri::bagiAcak($peserta, 8, true, 42));
        $this->assertNotSame(PembagiSeri::bagiAcak($peserta, 8, true, 42), PembagiSeri::bagiAcak($peserta, 8, true, 43));
    }

    public function testJumlahSeriDimintaAdmin(): void
    {
        $peserta = self::peserta(['s1' => 3, 's2' => 3, 's3' => 3, 's4' => 3]);

        $tiga = PembagiSeri::bagiAcak($peserta, 8, true, 5, 3);
        $seri = array_count_values(array_column($tiga, 'seri'));
        ksort($seri);
        $this->assertSame([1 => 4, 2 => 4, 3 => 4], $seri);

        // Lebih sedikit dari yang muat: dipakai paling sedikit (2 seri untuk 12 peserta).
        $this->assertSame(2, max(array_column(PembagiSeri::bagiAcak($peserta, 8, true, 5, 1), 'seri')));
    }

    public function testTanpaLintasanUrutanTampil(): void
    {
        $bagi = PembagiSeri::bagiAcak(self::peserta(['s1' => 4, 's2' => 7]), 0, false, 11);
        $urut = array_column($bagi, 'lintasan');
        sort($urut);

        $this->assertSame([1], array_values(array_unique(array_column($bagi, 'seri'))));
        $this->assertSame(range(1, 11), $urut);

        // Kelompok 5 peserta: 3 kelompok.
        $this->assertSame(3, max(array_column(PembagiSeri::bagiAcak(self::peserta(['s1' => 11]), 5, false, 11), 'seri')));
        $this->assertSame([], PembagiSeri::bagiAcak([], 8, true, 1));
    }

    // ---------- Babak lanjutan: unggulan ----------

    public function testUnggulanSatuSeriMemakaiKelompokLintasanWorldAthletics(): void
    {
        $peringkat = ['a:1', 'a:2', 'a:3', 'a:4', 'a:5', 'a:6', 'a:7', 'a:8'];

        foreach ([1, 2, 3, 4] as $benih) {
            $bagi = PembagiSeri::bagiUnggulan($peringkat, 8, true, $benih);
            $lajur = array_map(static fn (string $k): int => $bagi[$k]['lintasan'], $peringkat);

            $empat = array_slice($lajur, 0, 4);
            sort($empat);
            $this->assertSame([3, 4, 5, 6], $empat, 'Empat terbaik di lintasan 3–6.');
            $dua = array_slice($lajur, 4, 2);
            sort($dua);
            $this->assertSame([7, 8], $dua);
            $akhir = array_slice($lajur, 6, 2);
            sort($akhir);
            $this->assertSame([1, 2], $akhir);
        }

        // Urutan tetap tanpa undian.
        $tetap = PembagiSeri::bagiUnggulan($peringkat, 8, true, 9, null, '4;5;3;6;2;7;1;8');
        $this->assertSame([4, 5, 3, 6, 2, 7, 1, 8], array_map(static fn (string $k): int => $tetap[$k]['lintasan'], $peringkat));
    }

    public function testUnggulanDuaSeriZigzag(): void
    {
        $peringkat = array_map(static fn (int $i): string => 'a:' . $i, range(1, 16));
        $bagi      = PembagiSeri::bagiUnggulan($peringkat, 8, true, 3, 2);

        // 1→S1, 2→S2, 3→S2, 4→S1, 5→S1, 6→S2, …
        $this->assertSame([1, 2, 2, 1, 1, 2, 2, 1], array_map(static fn (string $k): int => $bagi[$k]['seri'], array_slice($peringkat, 0, 8)));
        $this->assertSame(8, count(array_filter($bagi, static fn (array $t): bool => $t['seri'] === 1)));

        // Lima peserta: kelompok lintasan pertama penuh, peserta kelima diundi di 7–8.
        $lima = PembagiSeri::bagiUnggulan(array_slice($peringkat, 0, 5), 8, true, 3);
        $this->assertContains($lima['a:5']['lintasan'], [7, 8]);
    }

    public function testAturanBergiliranGanjilGenapLintasanAcak(): void
    {
        $peringkat = array_map(static fn (int $i): string => 'a:' . $i, range(1, 16));
        $bagi      = PembagiSeri::bagiAturan($peringkat, 8, 7, 2, 'bergiliran', 'acak');
        $heat      = static fn (array $bagi, int $s): array => array_keys(array_filter($bagi, static fn (array $t): bool => $t['seri'] === $s));

        // Aturan panitia: heat 1 = peringkat 1, 3, 5, …, 15; heat 2 = 2, 4, …, 16.
        $this->assertSame(['a:1', 'a:3', 'a:5', 'a:7', 'a:9', 'a:11', 'a:13', 'a:15'], $this->urutKunci($heat($bagi, 1)));
        $this->assertSame(['a:2', 'a:4', 'a:6', 'a:8', 'a:10', 'a:12', 'a:14', 'a:16'], $this->urutKunci($heat($bagi, 2)));

        foreach ([1, 2] as $s) {
            $lajur = array_map(static fn (string $k): int => $bagi[$k]['lintasan'], $heat($bagi, $s));
            sort($lajur);
            $this->assertSame(range(1, 8), $lajur);
        }

        // Tiga heat bergiliran lurus; heat tidak penuh memakai lintasan 1 sampai jumlah pesertanya.
        $tiga = PembagiSeri::bagiAturan(array_slice($peringkat, 0, 10), 8, 7, 3, 'bergiliran', 'acak');
        $this->assertSame(['a:1', 'a:4', 'a:7', 'a:10'], $this->urutKunci($heat($tiga, 1)));
        $this->assertSame(['a:2', 'a:5', 'a:8'], $this->urutKunci($heat($tiga, 2)));
        $lajur = array_map(static fn (string $k): int => $tiga[$k]['lintasan'], $heat($tiga, 3));
        sort($lajur);
        $this->assertSame([1, 2, 3], $lajur);

        // Benih sama, pembagian sama; banyak heat kosong = paling sedikit yang muat.
        $this->assertSame($bagi, PembagiSeri::bagiAturan($peringkat, 8, 7, 2, 'bergiliran', 'acak'));
        $this->assertSame(2, max(array_column(PembagiSeri::bagiAturan($peringkat, 8, 7, null, 'bergiliran', 'acak'), 'seri')));
    }

    public function testAturanFinalLintasanTetapMenurutPeringkat(): void
    {
        $peringkat = array_map(static fn (int $i): string => 'a:' . $i, range(1, 8));
        $bagi      = PembagiSeri::bagiAturan($peringkat, 8, 7, 1, 'bergiliran', 'tetap', '4,5,3,6,2,7,1,8');

        // Peringkat 1 lintasan 4, 2 lintasan 5, 3 lintasan 3, … 5 lintasan 2 (K350).
        $this->assertSame([4, 5, 3, 6, 2, 7, 1, 8], array_map(static fn (string $k): int => $bagi[$k]['lintasan'], $peringkat));
        $this->assertSame([1], array_values(array_unique(array_column($bagi, 'seri'))));

        // Enam lintasan: 7 dan 8 dilewati. Daftar tidak lengkap: sisanya urut naik.
        $enam = PembagiSeri::bagiAturan(array_slice($peringkat, 0, 6), 6, 7, 1, 'bergiliran', 'tetap', '4,5,3,6,2,7,1,8');
        $this->assertSame([4, 5, 3, 6, 2, 1], array_map(static fn (array $t): int => $t['lintasan'], array_values($enam)));
        $sebagian = PembagiSeri::bagiAturan(array_slice($peringkat, 0, 5), 8, 7, 1, 'bergiliran', 'tetap', '4,5');
        $this->assertSame([4, 5, 1, 2, 3], array_map(static fn (array $t): int => $t['lintasan'], array_values($sebagian)));
    }

    public function testAturanZigzagDanKelompokDiundi(): void
    {
        $peringkat = array_map(static fn (int $i): string => 'a:' . $i, range(1, 16));
        $bagi      = PembagiSeri::bagiAturan($peringkat, 8, 3, 2, 'zigzag', 'undian', PembagiSeri::URUTAN_WA);

        $this->assertSame([1, 2, 2, 1, 1, 2, 2, 1], array_map(static fn (string $k): int => $bagi[$k]['seri'], array_slice($peringkat, 0, 8)));

        // Empat terbaik tiap heat diundi di lintasan 3–6, dua berikutnya 7–8, dua terakhir 1–2.
        foreach ([1, 2] as $s) {
            $anggota = array_values(array_filter($peringkat, static fn (string $k): bool => $bagi[$k]['seri'] === $s));
            $lajur   = array_map(static fn (string $k): int => $bagi[$k]['lintasan'], $anggota);
            $empat   = array_slice($lajur, 0, 4);
            sort($empat);
            $this->assertSame([3, 4, 5, 6], $empat);
        }

        $this->assertSame([[4], [5], [3], [6], [1], [2]], PembagiSeri::kelompokAturan('4,5,3,6', 6, true));
        $this->assertSame([[3, 4, 5, 6], [7, 8], [1, 2]], PembagiSeri::kelompokAturan('3,4,5,6;7,8', 8, false));
        $this->assertSame([], PembagiSeri::bagiAturan([], 8, 7, null, 'bergiliran', 'acak'));
    }

    public function testAturanBagiBabakDipilihMenurutNomorBabakDanHeat(): void
    {
        $lari    = ['nama' => 'Lari 60 m', 'jenis_hasil' => JenisHasil::WAKTU];
        $estafet = ['nama' => 'Estafet 4 × 50 m', 'jenis_hasil' => JenisHasil::WAKTU];

        // Bawaan: Final satu heat lintasan tetap; Final dua heat dan Semi final bergiliran acak.
        $this->assertSame('tetap', AturanBagi::pilih($lari, 'Final', true, 1, AturanBagi::BAWAAN)['lintasan'] ?? null);
        $this->assertSame('4,5,3,6,2,7,1,8', AturanBagi::pilih($estafet, 'Final', true, 1, AturanBagi::BAWAAN)['urutan'] ?? null);
        $this->assertSame('acak', AturanBagi::pilih($lari, 'Final', true, 2, AturanBagi::BAWAAN)['lintasan'] ?? null);
        $this->assertSame('bergiliran', AturanBagi::pilih($lari, 'Semi final 1', false, 2, AturanBagi::BAWAAN)['heat'] ?? null);

        // Nomor lain dan Trilomba utuh tidak kena; kata dicocokkan per kata utuh.
        $this->assertNull(AturanBagi::pilih(['nama' => "Kanga's Escape", 'jenis_hasil' => JenisHasil::WAKTU], 'Final', true, 1, AturanBagi::BAWAAN));
        $this->assertNull(AturanBagi::pilih(['nama' => 'Formula 1', 'jenis_hasil' => JenisHasil::WAKTU], 'Final', true, 1, AturanBagi::BAWAAN));
        $this->assertNull(AturanBagi::pilih(['nama' => 'Trilomba', 'jenis_hasil' => JenisHasil::MULTI], 'Final', true, 1, AturanBagi::BAWAAN));
        $this->assertNull(AturanBagi::pilih(['nama' => 'Larian', 'jenis_hasil' => JenisHasil::WAKTU], 'Final', true, 1, AturanBagi::BAWAAN));
        $this->assertNull(AturanBagi::pilih($lari, 'Final', true, 1, []));
        $this->assertCount(2, AturanBagi::untukNomor($lari, AturanBagi::BAWAAN));
        $this->assertSame([], AturanBagi::untukNomor(['nama' => 'Formula 1'], AturanBagi::BAWAAN));
    }

    public function testPeriksaAturanBagiBabak(): void
    {
        $hasil = AturanBagi::periksa([
            ['nama' => 'Final', 'kata' => ' Lari ,, Estafet ', 'babak' => 'Final', 'heat_min' => '1', 'heat_max' => '1', 'heat' => 'bergiliran', 'lintasan' => 'tetap', 'urutan' => '4 5 3 6'],
            ['nama' => '', 'kata' => '', 'babak' => 'lanjutan', 'heat_min' => '', 'heat_max' => '', 'heat' => 'zigzag', 'lintasan' => 'acak', 'urutan' => ''],
            ['nama' => 'Dihapus', 'kata' => 'Lari', 'babak' => 'Final', 'heat' => 'zigzag', 'lintasan' => 'acak', 'hapus' => '1'],
        ]);

        $this->assertSame([], $hasil['galat']);
        $this->assertSame([['nama' => 'Final', 'kata' => 'Lari, Estafet', 'babak' => 'Final', 'heat_min' => 1, 'heat_max' => 1, 'heat' => 'bergiliran', 'lintasan' => 'tetap', 'urutan' => '4,5,3,6', 'aktif' => true]], $hasil['aturan']);

        $salah = AturanBagi::periksa([
            ['nama' => 'A', 'babak' => 'Babak 9', 'heat' => 'zigzag', 'lintasan' => 'tetap', 'urutan' => '4,4', 'heat_min' => '3', 'heat_max' => '2'],
            ['nama' => 'B', 'babak' => 'Final', 'heat' => 'x', 'lintasan' => 'undian', 'urutan' => '3,4;13'],
        ]);
        $this->assertSame(['0.babak', '0.heat_min', '0.urutan', '1.heat', '1.urutan'], array_keys($salah['galat']));
    }

    /**
     * @param list<string> $kunci
     *
     * @return list<string>
     */
    private function urutKunci(array $kunci): array
    {
        usort($kunci, static fn (string $a, string $b): int => (int) substr($a, 2) <=> (int) substr($b, 2));

        return $kunci;
    }

    public function testStartBersamaUrutBibDanKelompokBerurutan(): void
    {
        // F15-09, K272: satu daftar tanpa acak; urutan start = urutan masukan (urut BIB).
        $kunci = array_map(static fn (int $i): string => 'a:' . $i, range(1, 30));
        $satu  = PembagiSeri::bagiBersama($kunci);
        $this->assertSame([1], array_values(array_unique(array_column($satu, 'seri'))));
        $this->assertSame(range(1, 30), array_column($satu, 'lintasan'));
        $this->assertSame($kunci, array_keys($satu));

        // Tiga kelompok sama rata, berurutan; kelompok awal mendapat sisanya.
        $tiga = PembagiSeri::bagiBersama(array_slice($kunci, 0, 10), 3);
        $this->assertSame(['seri' => 1, 'lintasan' => 4], $tiga['a:4']);
        $this->assertSame(['seri' => 2, 'lintasan' => 1], $tiga['a:5']);
        $this->assertSame(['seri' => 3, 'lintasan' => 3], $tiga['a:10']);

        // Kelompok lebih banyak dari peserta tidak menghasilkan kelompok kosong.
        $this->assertSame([1, 2], array_values(array_unique(array_column(PembagiSeri::bagiBersama(['a:1', 'a:2'], 5), 'seri'))));
        $this->assertSame([], PembagiSeri::bagiBersama([]));
    }

    public function testLapanganSatuDaftarAcakBerbenih(): void
    {
        $kunci = array_map(static fn (int $i): string => 'a:' . $i, range(1, 12));
        $bagi  = PembagiSeri::bagiLapangan($kunci, 99);

        $this->assertSame([1], array_values(array_unique(array_column($bagi, 'seri'))));
        $urut = array_column($bagi, 'lintasan');
        sort($urut);
        $this->assertSame(range(1, 12), $urut);
        $this->assertSame($bagi, PembagiSeri::bagiLapangan($kunci, 99), 'Benih sama, urutan sama.');
        $this->assertNotSame(array_keys($bagi), array_keys(PembagiSeri::bagiLapangan($kunci, 100)), 'Benih lain, urutan lain.');
        $this->assertNotSame($kunci, array_keys($bagi), 'Urutan diacak.');
    }

    public function testKodeAcakBerpolaDanKodeLama(): void
    {
        // Rapikan isian admin (F17-03, K332): huruf besar, tanpa spasi; angka kode lama tetap diterima.
        $this->assertSame('112-3', PembagiSeri::rapikanKode(' 112 - 3 '));
        $this->assertSame('B45-1', PembagiSeri::rapikanKode('b45-1'));
        $this->assertSame('777', PembagiSeri::rapikanKode('0777'));

        foreach (['', '112-', '-3', '112-3-1', '112/3', '112-12345', 'ABCDEFGHI-1', '0', '99999999999'] as $salah) {
            $this->assertNull(PembagiSeri::rapikanKode($salah), 'Isian "' . $salah . '"');
        }

        // Kode yang sama selalu angka pengacak yang sama; kode lain berbeda; kode lama apa adanya.
        $this->assertSame(PembagiSeri::benihDariKode('112-1'), PembagiSeri::benihDariKode('112-1'));
        $this->assertNotSame(PembagiSeri::benihDariKode('112-1'), PembagiSeri::benihDariKode('112-2'));
        $this->assertGreaterThan(0, PembagiSeri::benihDariKode('112-1'));
        $this->assertSame(777, PembagiSeri::benihDariKode('777'));

        // Nomor acakan berikutnya.
        $this->assertSame('112-1', PembagiSeri::kodeBerikut('112', null));
        $this->assertSame('112-3', PembagiSeri::kodeBerikut('112', '112-2'));
        $this->assertSame('112-1', PembagiSeri::kodeBerikut('112', '1834920571'), 'Kode lama: mulai dari 1.');
        $this->assertSame('112-1', PembagiSeri::kodeBerikut('112', '108-4'), 'Kode acara berganti: mulai dari 1.');
    }
}
