<?php

use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\RekapJuaraUmum;
use App\Libraries\Hasil\UnduhanRekapJuaraUmum;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Rekap juara umum (K405): satu bagian per klasemen dengan nama rekap
 * juara, hanya peringkat 1–3 klasemen (peringkat sama ikut semua), angka
 * sama dengan klasemen, keadaan sementara dan tanda belum terbit dibawa.
 *
 * @internal
 */
final class RekapJuaraUmumTest extends CIUnitTestCase
{
    /**
     * @return list<array{kunci: string, label: string, kelompok_umur_id: list<int>}>
     */
    private static function susunan(): array
    {
        return Klasemen::susunan([['id' => 1, 'nama' => 'KU 8'], ['id' => 2, 'nama' => 'KU 10'], ['id' => 3, 'nama' => 'KU 12']], [[2, 1]]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function juara(int $nomor, int $peringkat, string $sekolah, int $ku = 1, bool $terbit = true): array
    {
        return [
            'nomor' => 'Nomor ' . $nomor, 'kelompok_umur_id' => $ku, 'kelompok_umur' => [1 => 'KU 8', 2 => 'KU 10', 3 => 'KU 12'][$ku],
            'terbit' => $terbit, 'peringkat' => $peringkat, 'nama' => 'Atlet', 'sekolah' => $sekolah, 'npsn' => 'N-' . $sekolah, 'pendaftaran_id' => 1,
        ];
    }

    public function testHanyaTigaBesarTiapKlasemen(): void
    {
        $juara = [
            self::juara(1, 1, 'SD A'), self::juara(1, 2, 'SD B'), self::juara(1, 3, 'SD C'),
            self::juara(2, 1, 'SD A', 2), self::juara(2, 2, 'SD D', 2, false), self::juara(2, 3, 'SD E', 2),
            self::juara(3, 1, 'SD B'), self::juara(3, 2, 'SD F'), self::juara(3, 3, 'SD G'),
        ];
        $klasemen = Klasemen::tandaiStatus(Klasemen::hitung($juara, Klasemen::MEDALI, Klasemen::POIN_BAWAAN, self::susunan()), self::susunan(), [], 'final');

        $rekap = RekapJuaraUmum::susun($klasemen, self::susunan(), false, ['1-2' => 'Kelompok Kecil']);

        $this->assertSame(['ku-1-2', 'ku-3'], array_column($rekap, 'kunci'));
        $this->assertSame('Kelompok Kecil', RekapJuara::judul($rekap[0]));
        $this->assertSame('KU 12', RekapJuara::judul($rekap[1]));

        // A (2-0-0), B (1-1-0); lalu D, F (0-1-0) sama di peringkat 3; C, E, G (0-0-1) di luar tiga besar.
        $sekolah = $rekap[0]['sekolah'];
        $this->assertSame(['SD A', 'SD B', 'SD D', 'SD F'], array_column($sekolah, 'sekolah'));
        $this->assertSame([1, 2, 3, 3], array_column($sekolah, 'peringkat'));
        $this->assertSame([2, 1, 0, 0], array_column($sekolah, 'emas'));
        $this->assertSame([0, 0, 1, 0], array_column($sekolah, 'belum_terbit'));
        $this->assertSame(array_slice(array_column($klasemen['ku-1-2']['baris'], 'sekolah'), 0, 4), array_column($sekolah, 'sekolah'), 'Urutan sama dengan klasemen.');
        $this->assertFalse($rekap[0]['sementara']);

        // Klasemen tanpa juara tetap punya bagian kosong.
        $this->assertSame([], $rekap[1]['sekolah']);
        $this->assertSame(['ku-1-2'], array_column(RekapJuaraUmum::berisi($rekap), 'kunci'));
    }

    public function testKlasemenSementaraTetapMenampilkanTigaBesar(): void
    {
        $juara    = [self::juara(1, 1, 'SD A'), self::juara(1, 2, 'SD B'), self::juara(1, 3, 'SD C'), self::juara(1, 4, 'SD D')];
        $belum    = [['kelompok_umur_id' => 2, 'kelompok_umur' => 'KU 10'], ['kelompok_umur_id' => 1, 'kelompok_umur' => 'KU 8']];
        $klasemen = Klasemen::tandaiStatus(Klasemen::hitung($juara, Klasemen::POIN, Klasemen::POIN_BAWAAN, self::susunan()), self::susunan(), $belum);

        $rekap = RekapJuaraUmum::susun($klasemen, self::susunan(), true)[0];

        $this->assertTrue($rekap['sementara']);
        $this->assertSame(2, $rekap['belum']);
        $this->assertTrue($rekap['poin']);
        $this->assertSame(['SD A', 'SD B', 'SD C'], array_column($rekap['sekolah'], 'sekolah'));
        $this->assertSame([7, 5, 4], array_column($rekap['sekolah'], 'poin'));
        $this->assertSame('Klasemen sementara: 2 nomor belum selesai. Juara umum ditetapkan setelah semua nomor selesai.', UnduhanRekapJuaraUmum::teksSementara($rekap));
        $this->assertSame('', UnduhanRekapJuaraUmum::teksSementara(['sementara' => false, 'belum' => 0]));
        $this->assertArrayHasKey('poin', UnduhanRekapJuaraUmum::kolom(true));
        $this->assertArrayNotHasKey('poin', UnduhanRekapJuaraUmum::kolom(false));
    }
}
