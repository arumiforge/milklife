<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\RekapMedaliSekolah;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Rekap perolehan medali per sekolah (F17-56, K385): kelompok dan nama
 * sama dengan rekap juara, semua sekolah peserta ikut (juga tanpa medali),
 * angka dan urutan sama dengan klasemen (`Klasemen::urutkan()`), atlet urut
 * juara lalu urutan nomor, regu dengan nama regu dan anggota.
 *
 * @internal
 */
final class RekapMedaliSekolahTest extends CIUnitTestCase
{
    /**
     * @return list<array{kunci: string, label: string, kelompok_umur_id: list<int>}>
     */
    private static function susunan(): array
    {
        return Klasemen::susunan([['id' => 1, 'nama' => 'KU 8'], ['id' => 2, 'nama' => 'KU 10'], ['id' => 3, 'nama' => 'KU 12']], [[2, 1]]);
    }

    /**
     * @param array<string, mixed> $ubah
     *
     * @return array<string, mixed>
     */
    private static function juara(int $nomor, int $peringkat, string $sekolah, int $ku = 1, array $ubah = []): array
    {
        return $ubah + [
            'nomor_id' => $nomor, 'nomor' => 'Nomor ' . $nomor, 'kelompok_umur_id' => $ku, 'kelompok_umur' => [1 => 'KU 8', 2 => 'KU 10', 3 => 'KU 12'][$ku] ?? 'KU lain',
            'terbit' => true, 'peringkat' => $peringkat, 'nama' => 'Atlet ' . $nomor . '-' . $peringkat, 'sekolah' => $sekolah, 'npsn' => 'N-' . $sekolah,
            'pendaftaran_id' => 1, 'jenjang' => 'A', 'beregu' => false, 'nomor_dada' => (string) (2000 + $nomor * 10 + $peringkat), 'anggota' => [],
            'prestasi_teks' => '9,50', 'prestasi_poin' => false, 'keterangan' => null, 'pasal' => null,
        ];
    }

    /**
     * @return array{kelompok_umur_id: int, pendaftaran_id: int, npsn: string|null, sekolah: string}
     */
    private static function peserta(string $sekolah, int $ku = 1, ?string $npsn = null, int $pendaftaran = 50): array
    {
        return ['kelompok_umur_id' => $ku, 'pendaftaran_id' => $pendaftaran, 'npsn' => $npsn ?? 'N-' . $sekolah, 'sekolah' => $sekolah];
    }

    public function testSemuaSekolahIkutUrutSamaDenganKlasemen(): void
    {
        $juara = [
            self::juara(5, 1, 'SD B'),
            self::juara(5, 2, 'SD A'),
            self::juara(5, 3, 'SD C'),
            self::juara(7, 1, 'SD A', 2),
            self::juara(7, 2, 'SD B', 2),
            self::juara(7, 3, 'SD A', 2),
            self::juara(7, 4, 'SD D', 2),
            self::juara(9, 1, 'SD E', 3),
        ];
        $peserta = [self::peserta('SD A'), self::peserta('SD Z'), self::peserta('SD Y', 2), self::peserta('SD D', 2), self::peserta('SD Tanpa NPSN', 2, '', 77), self::peserta('SD F', 3)];

        $rekap = RekapMedaliSekolah::susun($juara, self::susunan(), $peserta, false, Klasemen::POIN_BAWAAN, ['1-2' => 'Kelompok Kecil']);

        $this->assertSame(['ku-1-2', 'ku-3'], array_column($rekap, 'kunci'));
        $this->assertSame('Kelompok Kecil', RekapJuara::judul($rekap[0]));
        $this->assertFalse($rekap[0]['poin']);

        $sekolah = $rekap[0]['sekolah'];
        // Medali: A (1-1-1), B (1-1-0), C (0-0-1); tanpa medali urut nama dengan peringkat bersama.
        $this->assertSame(['SD A', 'SD B', 'SD C', 'SD D', 'SD Tanpa NPSN', 'SD Y', 'SD Z'], array_column($sekolah, 'sekolah'));
        $this->assertSame([1, 2, 3, 4, 4, 4, 4], array_column($sekolah, 'peringkat'));
        $this->assertSame([1, 1, 0, 0, 0, 0, 0], array_column($sekolah, 'emas'));
        $this->assertSame([3, 2, 1, 0, 0, 0, 0], array_column($sekolah, 'jumlah'));
        $this->assertNull($sekolah[4]['npsn'], 'NPSN kosong = kontingen pendaftaran.');

        // Sekolah bermedali sama dengan klasemen.
        $klasemen = Klasemen::hitung($juara, Klasemen::MEDALI, Klasemen::POIN_BAWAAN, self::susunan())['ku-1-2']['baris'];
        $this->assertSame(
            array_map(static fn (array $b): array => [$b['peringkat'], $b['sekolah'], $b['emas'], $b['perak'], $b['perunggu']], $klasemen),
            array_map(static fn (array $b): array => [$b['peringkat'], $b['sekolah'], $b['emas'], $b['perak'], $b['perunggu']], RekapMedaliSekolah::bermedali($sekolah)),
        );

        $this->assertSame(['SD E', 'SD F'], array_column($rekap[1]['sekolah'], 'sekolah'));
        $this->assertSame([], RekapMedaliSekolah::bermedali([['jumlah' => 0]]));
    }

    public function testMetodePoinMengurutkanPoinLaluMedali(): void
    {
        $juara = [
            self::juara(5, 1, 'SD A'),
            self::juara(5, 2, 'SD B'),
            self::juara(6, 2, 'SD B'),
            self::juara(6, 6, 'SD C'),
        ];

        $sekolah = RekapMedaliSekolah::susun($juara, self::susunan(), [self::peserta('SD Z')], true)[0]['sekolah'];

        // Poin bawaan 7-5-4-3-2-1: B 10, A 7, C 1 (tanpa medali), Z 0.
        $this->assertSame(['SD B', 'SD A', 'SD C', 'SD Z'], array_column($sekolah, 'sekolah'));
        $this->assertSame([10, 7, 1, 0], array_column($sekolah, 'poin'));
        $this->assertSame([1, 2, 3, 4], array_column($sekolah, 'peringkat'));
        $this->assertSame([], $sekolah[2]['atlet'], 'Peringkat 6 memberi poin, bukan medali.');
    }

    public function testAtletUrutJuaraLaluNomorDenganRegu(): void
    {
        $juara = [
            self::juara(5, 3, 'SD A'),
            self::juara(6, 1, 'SD A', 1, ['terbit' => false]),
            self::juara(7, 2, 'SD A', 2, ['prestasi_teks' => '2345', 'prestasi_poin' => true, 'keterangan' => 'r']),
            self::juara(8, 1, 'SD A', 2, ['beregu' => true, 'nomor_dada' => null, 'nama' => HasilLomba::namaRegu('SD A', 'B', false), 'anggota' => ['Ani', 'Budi']]),
            self::juara(9, 2, 'SD A', 2, ['beregu' => true, 'nomor_dada' => null, 'nama' => HasilLomba::namaRegu('SD A', 'A', true), 'anggota' => ['Cici', 'Dedi']]),
            self::juara(10, 3, 'SD A', 2, ['beregu' => true, 'nomor_dada' => null, 'nama' => 'SD A', 'anggota' => []]),
        ];

        $atlet = RekapMedaliSekolah::susun($juara, self::susunan(), [], false)[0]['sekolah'][0]['atlet'];

        $this->assertSame([1, 2, 3, 4, 5, 6], array_column($atlet, 'no'));
        $this->assertSame([6, 8, 7, 9, 5, 10], array_column($atlet, 'nomor_id'));
        $this->assertSame([1, 1, 2, 2, 3, 3], array_column($atlet, 'juara'));
        $this->assertFalse($atlet[0]['terbit']);
        $this->assertSame(['2061', '', '2072', '', '2053', ''], array_column($atlet, 'bib'));
        $this->assertSame(['Atlet 6-1', 'Regu B: Ani, Budi', 'Atlet 7-2', 'Cici, Dedi', 'Atlet 5-3', 'Regu'], array_column($atlet, 'nama'));
        $this->assertSame('2345 poin', RekapJuara::teksPrestasi($atlet[2]), 'Tanda r tidak ditulis (K381).');
        $this->assertArrayNotHasKey('urutan', $atlet[0]);
    }

    public function testKelompokTanpaSekolahDanPilihanIsi(): void
    {
        $rekap = RekapMedaliSekolah::susun([self::juara(5, 1, 'SD A', 99)], self::susunan(), [self::peserta('SD Q', 99)], false);

        $this->assertSame([[], []], array_column($rekap, 'sekolah'), 'Kelompok umur di luar susunan dilewati.');
        $this->assertSame([], RekapMedaliSekolah::berisi($rekap));

        $this->assertSame('lengkap', RekapMedaliSekolah::isi(null));
        $this->assertSame('lengkap', RekapMedaliSekolah::isi('aneh'));
        $this->assertSame('lengkap', RekapMedaliSekolah::isi(['ringkasan']));
        $this->assertSame('ringkasan', RekapMedaliSekolah::isi('ringkasan'));
    }

    public function testUrutkanKlasemenPeringkatBersama(): void
    {
        $baris = Klasemen::urutkan([
            ['sekolah' => 'SD B', 'emas' => 1, 'perak' => 0, 'perunggu' => 0, 'poin' => 7],
            ['sekolah' => 'SD A', 'emas' => 1, 'perak' => 0, 'perunggu' => 0, 'poin' => 7],
            ['sekolah' => 'SD C', 'emas' => 2, 'perak' => 0, 'perunggu' => 0, 'poin' => 3],
            ['sekolah' => 'SD D', 'emas' => 0, 'perak' => 0, 'perunggu' => 0, 'poin' => 20],
        ], false);

        $this->assertSame(['SD C', 'SD A', 'SD B', 'SD D'], array_column($baris, 'sekolah'));
        $this->assertSame([1, 2, 2, 4], array_column($baris, 'peringkat'));
        $this->assertSame(['SD D', 'SD A', 'SD B', 'SD C'], array_column(Klasemen::urutkan($baris, true), 'sekolah'));
    }
}
