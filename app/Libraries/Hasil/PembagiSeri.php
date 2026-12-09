<?php

namespace App\Libraries\Hasil;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Pembagi seri dan lintasan (F9-08, K140 butir 8, K196), murni tanpa basis data.
 *
 * - **Babak pertama** (`bagiAcak()`): peserta diacak penuh ke seri yang sama
 *   rata, dengan syarat paling banyak `BATAS_SEKOLAH` (3) atlet satu sekolah
 *   per seri. Bila tidak mungkin, dibagi serata mungkin dan `pelanggaran()`
 *   menyebut seri yang melewati batas. Lintasan diundi tanpa unggulan dan
 *   selalu berurutan dari 1: heat berisi 5 memakai lintasan 1–5, tanpa
 *   lintasan kosong di antaranya (F17-04, K333).
 * - **Babak lanjutan** (`bagiUnggulan()`): atlet yang dicentang panitia,
 *   urut menurut urutan centang (peringkat isian juri babak sebelumnya),
 *   dibagi ke seri secara zig-zag, lalu lintasan diundi per kelompok urutan
 *   lintasan unggulan. Bawaan World Athletics untuk 8 lintasan: empat
 *   pertama diundi di lintasan 3–6, dua berikutnya di 7–8, dua terakhir di
 *   1–2 (`3,4,5,6;7,8;1,2`). Sistem tidak menghitung siapa yang lolos (K197).
 * - **Babak lanjutan menurut aturan bagi babak** (`bagiAturan()`, F17-25,
 *   K350): bila aturan di Pengaturan > Aturan bagi babak cocok
 *   (`AturanBagi::pilih()`), heat dibagi bergiliran lurus atau zig-zag dan
 *   lintasan diacak, tetap menurut peringkat, atau kelompok diundi. Bawaan:
 *   lari dan estafet bergiliran dengan lintasan diacak (K347), Final satu
 *   heat lintasan tetap 4,5,3,6,2,7,1,8.
 * - **Tanpa lintasan** (data lama sebelum cara start): nomor urut tampil
 *   1, 2, … diacak; `tempat` = peserta per kelompok, 0 = semua satu kelompok.
 * - **Start bersama** (`bagiBersama()`, F15-09, K272): urut BIB, dibagi ke
 *   `$jumlahKelompok` kelompok berurutan (bawaan 1), urutan start 1, 2, …
 *   di tiap kelompok; tanpa acak dan tanpa batas sekolah.
 * - **Lapangan** (`bagiLapangan()`, F15-09, K272): satu daftar, urutan
 *   tampil 1, 2, … diacak berbenih.
 * - Acak memakai Mt19937 dengan **benih** yang disimpan, jadi pembagian yang
 *   sama bisa diulang persis. Admin membaca benih sebagai **kode acak
 *   berpola** `<kode acara>-<n>` (`POLA_KODE`, `rapikanKode()`,
 *   `benihDariKode()`, `kodeBerikut()`, F17-03, K332).
 *
 *     PembagiSeri::bagiAcak([['kunci' => 'a:1', 'sekolah' => 'n20301234'], …], 8, true, 12345);
 *     // ['a:1' => ['seri' => 2, 'lintasan' => 5], …]
 *     PembagiSeri::pelanggaran([['sekolah' => 'n20301234', 'seri' => 1], …]);   // [['sekolah' => …, 'seri' => 1, 'jumlah' => 4]]
 *     PembagiSeri::bagiUnggulan(['a:7', 'a:3', …], 8, true, 12345);
 *     PembagiSeri::bagiBersama(['a:1', 'a:2', 'a:3'], 2);   // ['a:1' => ['seri' => 1, 'lintasan' => 1], 'a:2' => [1, 2], 'a:3' => [2, 1]]
 *     PembagiSeri::bagiLapangan(['a:1', 'a:2', 'a:3'], 12345);   // semua seri 1, urutan diacak
 */
final class PembagiSeri
{
    /**
     * Lintasan per seri bawaan untuk nomor lari.
     */
    public const LINTASAN_BAWAAN = 8;

    public const LINTASAN_MAKSIMAL = 12;

    /**
     * Peserta per kelompok paling banyak untuk nomor tanpa lintasan.
     */
    public const KELOMPOK_MAKSIMAL = 99;

    public const SERI_MAKSIMAL = 99;

    /**
     * Paling banyak atlet satu sekolah dalam satu seri di babak pertama (K196).
     */
    public const BATAS_SEKOLAH = 3;

    /**
     * Urutan lintasan World Athletics untuk 8 lintasan (TR 20.4.4): kelompok
     * undian dipisah titik koma.
     */
    public const URUTAN_WA = '3,4,5,6;7,8;1,2';

    public static function pakaiLintasan(string $jenisHasil): bool
    {
        return $jenisHasil === JenisHasil::WAKTU;
    }

    /**
     * Tempat per seri bawaan: 8 lintasan untuk nomor lari, satu kelompok
     * (0) untuk lainnya.
     */
    public static function tempatBawaan(string $jenisHasil): int
    {
        return self::pakaiLintasan($jenisHasil) ? self::LINTASAN_BAWAAN : 0;
    }

    /**
     * Banyak seri paling sedikit untuk `$peserta` orang.
     */
    public static function jumlahSeri(int $peserta, int $tempat): int
    {
        if ($peserta <= 0) {
            return 0;
        }

        return $tempat <= 0 ? 1 : min(self::SERI_MAKSIMAL, intdiv($peserta + $tempat - 1, $tempat));
    }

    /**
     * Ukuran tiap seri sama rata; seri awal mendapat sisanya.
     *
     * @return list<int>
     */
    public static function ukuranSeri(int $peserta, int $jumlahSeri): array
    {
        if ($peserta <= 0 || $jumlahSeri <= 0) {
            return [];
        }

        $dasar = intdiv($peserta, $jumlahSeri);
        $sisa  = $peserta % $jumlahSeri;
        $hasil = [];

        for ($s = 0; $s < $jumlahSeri; $s++) {
            $hasil[] = $dasar + ($s < $sisa ? 1 : 0);
        }

        return $hasil;
    }

    /**
     * Urutan lintasan bawaan: World Athletics untuk 8 lintasan; selain itu
     * dari tengah ke tepi, sepasang-sepasang.
     */
    public static function urutanBawaan(int $tempat): string
    {
        if ($tempat === 8) {
            return self::URUTAN_WA;
        }

        if ($tempat <= 0) {
            return '';
        }

        $kelompok = [];
        $kiri     = intdiv($tempat + 1, 2);
        $kanan    = $kiri + 1;

        if ($tempat % 2 === 1) {
            $kelompok[] = (string) $kiri;
            $kiri--;
        }

        for (; $kiri >= 1; $kiri--, $kanan++) {
            $kelompok[] = $kiri . ',' . $kanan;
        }

        return implode(';', $kelompok);
    }

    /**
     * Periksa urutan lintasan isian admin: setiap lintasan 1 sampai `$tempat`
     * tepat sekali, dipisah koma, kelompok undian dipisah titik koma.
     *
     * @return string|null pesan galat; `null` bila benar
     */
    public static function periksaUrutan(string $teks, int $tempat): ?string
    {
        $teks = trim($teks);

        if ($teks === '') {
            return null;
        }

        if (preg_match('/^[\d\s,;]+$/D', $teks) !== 1) {
            return 'Urutan lintasan hanya boleh berisi angka, koma, dan titik koma. Contoh: ' . self::urutanBawaan($tempat) . '.';
        }

        $lintasan = array_map('intval', preg_split('/[\s,;]+/', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $harus    = range(1, max(1, $tempat));
        $urut     = $lintasan;
        sort($urut);

        if ($urut !== $harus) {
            return 'Urutan lintasan harus memuat lintasan 1 sampai ' . $tempat . ', masing-masing tepat sekali. Contoh: ' . self::urutanBawaan($tempat) . '.';
        }

        return null;
    }

    /**
     * Urai urutan lintasan menjadi kelompok undian. Isian kosong atau salah
     * memakai bawaan.
     *
     * @return list<list<int>>
     */
    public static function kelompokLintasan(?string $teks, int $tempat): array
    {
        $teks = trim((string) $teks);

        if ($teks === '' || self::periksaUrutan($teks, $tempat) !== null) {
            $teks = self::urutanBawaan($tempat);
        }

        $kelompok = [];

        foreach (explode(';', $teks) as $bagian) {
            $lintasan = array_map('intval', preg_split('/[\s,]+/', $bagian, -1, PREG_SPLIT_NO_EMPTY) ?: []);

            if ($lintasan !== []) {
                $kelompok[] = $lintasan;
            }
        }

        return $kelompok;
    }

    /**
     * Rapikan isian urutan lintasan untuk disimpan: `3, 4 ,5;7,8` → `3,4,5;7,8`.
     */
    public static function rapikanUrutan(string $teks): string
    {
        $kelompok = [];

        foreach (explode(';', $teks) as $bagian) {
            $lintasan = preg_split('/[\s,]+/', $bagian, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if ($lintasan !== []) {
                $kelompok[] = implode(',', array_map('intval', $lintasan));
            }
        }

        return implode(';', $kelompok);
    }

    /**
     * Babak pertama (K196): diacak penuh dengan benih, lalu atlet dipindah
     * seperlunya supaya satu sekolah paling banyak `BATAS_SEKOLAH` atlet per
     * seri. Bila sebuah sekolah terlalu banyak atlet dibanding banyak seri,
     * batasnya dinaikkan menjadi bagian rata sekolah itu (serata mungkin);
     * `pelanggaran()` menyebut seri yang melewati batas untuk peringatan admin.
     * Lintasan diundi tanpa unggulan di lintasan 1 sampai banyak anggota seri
     * itu, jadi tidak ada lintasan kosong di antaranya (F17-04, K333).
     *
     * @param list<array{kunci: string, sekolah: string}> $peserta    `sekolah` = kunci sekolah (NPSN atau pendaftaran)
     * @param int                                         $tempat     lintasan per seri, atau peserta per kelompok (0 = satu kelompok)
     * @param int|null                                    $jumlahSeri `null` = paling sedikit yang muat
     *
     * @return array<string, array{seri: int, lintasan: int}> kunci => seri dan lintasan (atau urutan tampil)
     */
    public static function bagiAcak(array $peserta, int $tempat, bool $lintasan, int $benih, ?int $jumlahSeri = null): array
    {
        $n = count($peserta);

        if ($n === 0) {
            return [];
        }

        $acak       = new Randomizer(new Mt19937($benih));
        $jumlahSeri = self::seriSah($n, $tempat, $jumlahSeri);
        $ukuran     = self::ukuranSeri($n, $jumlahSeri);
        $seri       = self::acakDenganBatas($acak->shuffleArray($peserta), $ukuran, $acak);
        $hasil      = [];

        foreach ($seri as $i => $anggota) {
            // Lintasan atau urutan tampil 1 sampai banyak anggota, diundi (K333).
            $anggota = $acak->shuffleArray($anggota);
            $tempatS = $acak->shuffleArray(range(1, count($anggota)));

            foreach ($anggota as $j => $p) {
                $hasil[$p['kunci']] = ['seri' => $i + 1, 'lintasan' => $tempatS[$j]];
            }
        }

        return $hasil;
    }

    /**
     * Seri yang memuat lebih dari `BATAS_SEKOLAH` atlet satu sekolah (K196),
     * untuk peringatan admin.
     *
     * @param list<array{sekolah: string, seri: int|null}> $penempatan
     *
     * @return list<array{sekolah: string, seri: int, jumlah: int}> urut seri lalu sekolah
     */
    public static function pelanggaran(array $penempatan): array
    {
        $isi = [];

        foreach ($penempatan as $p) {
            if ($p['seri'] !== null) {
                $isi[(int) $p['seri']][$p['sekolah']] = ($isi[(int) $p['seri']][$p['sekolah']] ?? 0) + 1;
            }
        }

        ksort($isi);
        $hasil = [];

        foreach ($isi as $seri => $sekolah) {
            ksort($sekolah);

            foreach ($sekolah as $s => $jumlah) {
                if ($jumlah > self::BATAS_SEKOLAH) {
                    $hasil[] = ['sekolah' => (string) $s, 'seri' => $seri, 'jumlah' => $jumlah];
                }
            }
        }

        return $hasil;
    }

    /**
     * Isi seri dari peserta yang sudah diacak: berurutan sesuai ukuran seri,
     * lalu tukar atlet antar-seri sampai tidak ada sekolah yang melewati
     * batasnya. Setiap tukar mengurangi kelebihan satu, jadi pasti selesai.
     * Bila buntu, dipakai pembagian sebar (`bagiSebar()`) bila lebih baik.
     *
     * @param list<array{kunci: string, sekolah: string}> $peserta urutan acak
     * @param list<int>                                   $ukuran
     *
     * @return list<list<array{kunci: string, sekolah: string}>>
     */
    private static function acakDenganBatas(array $peserta, array $ukuran, Randomizer $acak): array
    {
        $jumlahSeri = count($ukuran);
        $perSekolah = array_count_values(array_column($peserta, 'sekolah'));
        $batas      = [];

        foreach ($perSekolah as $s => $jumlah) {
            $batas[$s] = max(self::BATAS_SEKOLAH, intdiv($jumlah + $jumlahSeri - 1, $jumlahSeri));
        }

        $seri  = [];
        $awal  = 0;

        foreach ($ukuran as $u) {
            $seri[] = array_slice($peserta, $awal, $u);
            $awal += $u;
        }

        $hitung = static function (array $seri): array {
            $isi = [];

            foreach ($seri as $i => $anggota) {
                foreach ($anggota as $p) {
                    $isi[$i][$p['sekolah']] = ($isi[$i][$p['sekolah']] ?? 0) + 1;
                }
            }

            return $isi;
        };

        $isi = $hitung($seri);

        for ($langkah = 0, $paling = count($peserta) + 1; $langkah < $paling; $langkah++) {
            $lebih = null;

            foreach ($isi as $i => $sekolah) {
                foreach ($sekolah as $s => $jumlah) {
                    if ($jumlah > $batas[$s]) {
                        $lebih = [$i, (string) $s];

                        break 2;
                    }
                }
            }

            if ($lebih === null) {
                return $seri;
            }

            [$i, $s] = $lebih;
            $calon   = [];

            foreach ($seri[$i] as $a => $pa) {
                if ($pa['sekolah'] !== $s) {
                    continue;
                }

                foreach ($seri as $t => $anggota) {
                    if ($t === $i || ($isi[$t][$s] ?? 0) >= $batas[$s]) {
                        continue;
                    }

                    foreach ($anggota as $b => $pb) {
                        if ($pb['sekolah'] !== $s && ($isi[$i][$pb['sekolah']] ?? 0) < $batas[$pb['sekolah']]) {
                            $calon[] = [$a, $t, $b];
                        }
                    }
                }
            }

            if ($calon === []) {
                break;
            }

            [$a, $t, $b] = $calon[$acak->getInt(0, count($calon) - 1)];
            $pa          = $seri[$i][$a];
            $pb          = $seri[$t][$b];
            $seri[$i][$a] = $pb;
            $seri[$t][$b] = $pa;
            $isi[$i][$pa['sekolah']]--;
            $isi[$t][$pa['sekolah']] = ($isi[$t][$pa['sekolah']] ?? 0) + 1;
            $isi[$t][$pb['sekolah']]--;
            $isi[$i][$pb['sekolah']] = ($isi[$i][$pb['sekolah']] ?? 0) + 1;
        }

        // Buntu: pakai pembagian sebar bila kelebihannya lebih sedikit.
        $sebar  = self::bagiSebar($peserta, $ukuran);
        $kelebihan = static function (array $isi) use ($batas): int {
            $total = 0;

            foreach ($isi as $sekolah) {
                foreach ($sekolah as $s => $jumlah) {
                    $total += max(0, $jumlah - $batas[$s]);
                }
            }

            return $total;
        };

        return $kelebihan($hitung($sebar)) < $kelebihan($isi) ? $sebar : $seri;
    }

    /**
     * Pembagian sebar: sekolah dengan atlet terbanyak lebih dulu, tiap atlet
     * masuk seri yang paling sedikit memuat sekolahnya.
     *
     * @param list<array{kunci: string, sekolah: string}> $peserta urutan acak
     * @param list<int>                                   $ukuran
     *
     * @return list<list<array{kunci: string, sekolah: string}>>
     */
    private static function bagiSebar(array $peserta, array $ukuran): array
    {
        $jumlahSeri = count($ukuran);
        $sisa       = $ukuran;
        $sekolah    = [];

        foreach ($peserta as $p) {
            $sekolah[$p['sekolah']][] = $p;
        }

        $urutSekolah = array_keys($sekolah);
        $posisi      = array_flip($urutSekolah);
        usort($urutSekolah, static fn (int|string $a, int|string $b): int => [count($sekolah[$b]), $posisi[$a]] <=> [count($sekolah[$a]), $posisi[$b]]);

        $isiSekolah = [];
        $seri       = array_fill(0, $jumlahSeri, []);

        foreach ($urutSekolah as $s) {
            foreach ($sekolah[$s] as $p) {
                $pilih = null;

                for ($i = 0; $i < $jumlahSeri; $i++) {
                    if ($sisa[$i] <= 0) {
                        continue;
                    }

                    $nilai = [$isiSekolah[$i][$s] ?? 0, -$sisa[$i], $i];

                    if ($pilih === null || $nilai < $pilih) {
                        $pilih = $nilai;
                    }
                }

                $i                  = (int) $pilih[2];
                $seri[$i][]         = $p;
                $isiSekolah[$i][$s] = ($isiSekolah[$i][$s] ?? 0) + 1;
                $sisa[$i]--;
            }
        }

        return $seri;
    }

    /**
     * Babak lanjutan menurut aturan bagi babak (F17-25, K350; `AturanBagi`).
     * Peserta urut peringkat babak sebelumnya dibagi ke heat:
     * - `bergiliran`: peserta ke-i masuk heat ke-(i mod n), jadi dua heat
     *   berisi peringkat ganjil dan genap (aturan panitia K347);
     * - `zigzag`: 1, 2, …, n, n, …, 1 seperti `bagiUnggulan()`.
     * Lintasan di tiap heat, urut peringkat di heat itu:
     * - `acak`: diacak berbenih di 1 sampai banyak peserta heat (K333);
     * - `tetap`: lintasan ke-j daftar `$urutan` untuk peserta ke-j (misalnya
     *   4,5,3,6,2,7,1,8);
     * - `undian`: kelompok `$urutan` dipisah titik koma, diundi di dalamnya.
     * Lintasan di atas `$tempat` dilewati; yang tidak disebut di `$urutan`
     * dipakai sesudahnya, urut naik.
     *
     * @param list<string> $peringkat kunci peserta urut peringkat babak sebelumnya
     *
     * @return array<string, array{seri: int, lintasan: int}>
     */
    public static function bagiAturan(array $peringkat, int $tempat, int $benih, ?int $jumlahSeri, string $heat, string $lintasan, string $urutan = ''): array
    {
        $peringkat = array_values($peringkat);
        $n         = count($peringkat);

        if ($n === 0) {
            return [];
        }

        $acak       = new Randomizer(new Mt19937($benih));
        $jumlahSeri = self::seriSah($n, $tempat, $jumlahSeri);
        $seri       = array_fill(0, $jumlahSeri, []);

        if ($heat === 'zigzag') {
            $sisa = self::ukuranSeri($n, $jumlahSeri);
            $i    = 0;
            $arah = 1;

            foreach ($peringkat as $kunci) {
                for ($coba = 0; $coba < 2 * $jumlahSeri && $sisa[$i] <= 0; $coba++) {
                    [$i, $arah] = self::langkahZigzag($i, $arah, $jumlahSeri);
                }

                $seri[$i][] = $kunci;
                $sisa[$i]--;
                [$i, $arah] = self::langkahZigzag($i, $arah, $jumlahSeri);
            }
        } else {
            foreach ($peringkat as $i => $kunci) {
                $seri[$i % $jumlahSeri][] = $kunci;
            }
        }

        $kelompok = $lintasan === 'acak' ? [] : self::kelompokAturan($urutan, max($tempat, 1), $lintasan === 'tetap');
        $hasil    = [];

        foreach ($seri as $s => $anggota) {
            if ($lintasan === 'acak') {
                foreach ($acak->shuffleArray(range(1, max(1, count($anggota)))) as $j => $lajur) {
                    if (isset($anggota[$j])) {
                        $hasil[$anggota[$j]] = ['seri' => $s + 1, 'lintasan' => $lajur];
                    }
                }

                continue;
            }

            $j = 0;

            foreach ($kelompok as $isi) {
                foreach ($acak->shuffleArray($isi) as $lajur) {
                    if ($j >= count($anggota)) {
                        break 2;
                    }

                    $hasil[$anggota[$j]] = ['seri' => $s + 1, 'lintasan' => $lajur];
                    $j++;
                }
            }
        }

        return $hasil;
    }

    /**
     * Kelompok lintasan aturan bagi babak: isian `$urutan` (kelompok dipisah
     * titik koma; `$tetap` = setiap lintasan kelompok sendiri), lintasan di
     * atas `$tempat` dan yang berulang dilewati, lintasan yang tidak disebut
     * menjadi kelompok terakhir (atau satu per kelompok bila `$tetap`), urut
     * naik. Murni.
     *
     * @return list<list<int>>
     */
    public static function kelompokAturan(string $urutan, int $tempat, bool $tetap): array
    {
        $kelompok = [];
        $pakai    = [];

        foreach (explode(';', $urutan) as $bagian) {
            $isi = [];

            foreach (array_map('intval', preg_split('/[\s,]+/', $bagian, -1, PREG_SPLIT_NO_EMPTY) ?: []) as $lajur) {
                if ($lajur >= 1 && $lajur <= $tempat && ! isset($pakai[$lajur])) {
                    $pakai[$lajur] = true;
                    $isi[]         = $lajur;
                }
            }

            if ($isi !== []) {
                array_push($kelompok, ...($tetap ? array_map(static fn (int $l): array => [$l], $isi) : [$isi]));
            }
        }

        $sisa = array_values(array_diff(range(1, $tempat), array_keys($pakai)));

        if ($sisa !== []) {
            array_push($kelompok, ...($tetap ? array_map(static fn (int $l): array => [$l], $sisa) : [$sisa]));
        }

        return $kelompok;
    }

    /**
     * Babak lanjutan: unggulan dari urutan centang panitia. Seri diisi
     * zig-zag (1, 2, …, n, n, …, 1); di tiap seri peserta terbaik mendapat
     * kelompok lintasan pertama (diundi di dalam kelompok), dan seterusnya.
     * Nomor tanpa lintasan: urutan tampil diacak. Babak yang punya aturan
     * bagi babak memakai `bagiAturan()` (F17-25).
     *
     * @param list<string> $peringkat kunci peserta, urut centang (peringkat isian babak sebelumnya)
     *
     * @return array<string, array{seri: int, lintasan: int}>
     */
    public static function bagiUnggulan(array $peringkat, int $tempat, bool $lintasan, int $benih, ?int $jumlahSeri = null, ?string $urutan = null): array
    {
        $n = count($peringkat);

        if ($n === 0) {
            return [];
        }

        $acak       = new Randomizer(new Mt19937($benih));
        $jumlahSeri = self::seriSah($n, $tempat, $jumlahSeri);
        $sisa       = self::ukuranSeri($n, $jumlahSeri);
        $seri       = array_fill(0, $jumlahSeri, []);
        $i          = 0;
        $arah       = 1;

        foreach ($peringkat as $kunci) {
            // Lewati seri yang sudah penuh, tetap zig-zag.
            for ($coba = 0; $coba < 2 * $jumlahSeri && $sisa[$i] <= 0; $coba++) {
                [$i, $arah] = self::langkahZigzag($i, $arah, $jumlahSeri);
            }

            $seri[$i][] = $kunci;
            $sisa[$i]--;
            [$i, $arah] = self::langkahZigzag($i, $arah, $jumlahSeri);
        }

        $hasil = [];

        foreach ($seri as $s => $anggota) {
            if (! $lintasan) {
                foreach ($acak->shuffleArray(range(1, count($anggota))) as $j => $nomor) {
                    $hasil[$anggota[$j]] = ['seri' => $s + 1, 'lintasan' => $nomor];
                }

                continue;
            }

            $j = 0;

            foreach (self::kelompokLintasan($urutan, $tempat) as $kelompok) {
                if ($j >= count($anggota)) {
                    break;
                }

                $undian = $acak->shuffleArray($kelompok);

                foreach ($undian as $lajur) {
                    if ($j >= count($anggota)) {
                        break;
                    }

                    $hasil[$anggota[$j]] = ['seri' => $s + 1, 'lintasan' => $lajur];
                    $j++;
                }
            }
        }

        return $hasil;
    }

    /**
     * Start bersama (F15-09, K272): peserta yang sudah urut BIB dibagi ke
     * `$jumlahKelompok` kelompok berurutan yang sama rata (kelompok awal
     * mendapat sisanya); urutan start 1, 2, … di tiap kelompok. Tanpa acak,
     * tanpa batas sekolah, dan tanpa lintasan.
     *
     * @param list<string> $kunci          urut BIB
     * @param int          $jumlahKelompok paling sedikit 1, paling banyak sebanyak peserta
     *
     * @return array<string, array{seri: int, lintasan: int}> `lintasan` = urutan start
     */
    public static function bagiBersama(array $kunci, int $jumlahKelompok = 1): array
    {
        $n = count($kunci);

        if ($n === 0) {
            return [];
        }

        $hasil = [];
        $awal  = 0;

        foreach (self::ukuranSeri($n, max(1, min($jumlahKelompok, $n, self::SERI_MAKSIMAL))) as $s => $ukuran) {
            foreach (array_slice($kunci, $awal, $ukuran) as $j => $k) {
                $hasil[$k] = ['seri' => $s + 1, 'lintasan' => $j + 1];
            }

            $awal += $ukuran;
        }

        return $hasil;
    }

    /**
     * Lapangan (F15-09, K272): satu daftar, urutan tampil 1, 2, … diacak
     * dengan benih, tanpa kelompok.
     *
     * @param list<string> $kunci urutan masukan tetap (misalnya urut BIB) supaya benih yang sama memberi hasil yang sama
     *
     * @return array<string, array{seri: int, lintasan: int}> `seri` selalu 1, `lintasan` = urutan tampil
     */
    public static function bagiLapangan(array $kunci, int $benih): array
    {
        $hasil = [];

        foreach ((new Randomizer(new Mt19937($benih)))->shuffleArray($kunci) as $j => $k) {
            $hasil[$k] = ['seri' => 1, 'lintasan' => $j + 1];
        }

        return $hasil;
    }

    /**
     * Kode acak berpola (F17-03, K332): awalan (kode acara, atau `B` + id
     * babak bila belum berkode), tanda minus, lalu nomor acakan 1, 2, 3, …,
     * misalnya `112-1`. Kode yang sama dengan peserta yang sama selalu
     * memberi pembagian yang sama.
     */
    public const POLA_KODE = '/^[A-Z0-9]{1,8}-[0-9]{1,4}$/D';

    /**
     * Rapikan isian kode acak admin: huruf besar, tanpa spasi. Kode berpola
     * (`112-3`) atau angka kode lama (sampai 10 angka, dari pembagian
     * sebelum ada kode berpola). Isian lain = `null`.
     */
    public static function rapikanKode(string $isian): ?string
    {
        $kode = strtoupper((string) preg_replace('/\s+/', '', $isian));

        if (preg_match(self::POLA_KODE, $kode) === 1) {
            return $kode;
        }

        if (preg_match('/^[0-9]{1,10}$/D', $kode) === 1 && (int) $kode >= 1 && (int) $kode <= 4_294_967_295) {
            return (string) (int) $kode;
        }

        return null;
    }

    /**
     * Angka pengacak dari kode acak: kode lama berupa angka dipakai apa
     * adanya (pembagian lama bisa diulang), kode berpola diturunkan tetap
     * dari teksnya.
     */
    public static function benihDariKode(string $kode): int
    {
        if (ctype_digit($kode)) {
            return (int) $kode;
        }

        return (int) hexdec(substr(hash('sha256', 'milklife-acak:' . $kode), 0, 7)) + 1;
    }

    /**
     * Kode acak berikutnya: nomor acakan sesudah `$terakhir` bila awalannya
     * sama, selain itu `<awalan>-1`.
     */
    public static function kodeBerikut(string $awalan, ?string $terakhir): string
    {
        if ($terakhir !== null && preg_match('/^' . preg_quote($awalan, '/') . '-([0-9]{1,4})$/D', $terakhir, $m) === 1 && (int) $m[1] < 9999) {
            return $awalan . '-' . ((int) $m[1] + 1);
        }

        return $awalan . '-1';
    }

    /**
     * Banyak seri yang dipakai: isian admin bila muat, selain itu paling sedikit.
     */
    public static function seriSah(int $peserta, int $tempat, ?int $diminta): int
    {
        $paling = self::jumlahSeri($peserta, $tempat);

        if ($diminta === null || $diminta < $paling) {
            return $paling;
        }

        // Lebih banyak seri boleh, tetapi tidak ada seri yang kosong.
        return min($diminta, $peserta, self::SERI_MAKSIMAL);
    }

    /**
     * @return array{0: int, 1: int} seri berikut dan arahnya
     */
    private static function langkahZigzag(int $i, int $arah, int $jumlah): array
    {
        if ($jumlah <= 1) {
            return [0, 1];
        }

        $berikut = $i + $arah;

        if ($berikut >= $jumlah || $berikut < 0) {
            return [$i, -$arah];
        }

        return [$berikut, $arah];
    }
}
