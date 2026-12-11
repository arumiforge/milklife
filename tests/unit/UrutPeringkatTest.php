<?php

use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\Prestasi;
use App\Libraries\Hasil\UrutPeringkat;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Bantu urut peringkat (F15-27, K299): usulan peringkat dari prestasi,
 * tanda prestasi sama, dan perbedaan dengan peringkat isian. Contohnya
 * dipakai juga untuk `aset/js/urut-peringkat.js` (`alat/uji-peringkat.mjs`),
 * supaya aturan di peramban sama dengan di server.
 *
 * @internal
 */
final class UrutPeringkatTest extends CIUnitTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function contoh(): array
    {
        return json_decode((string) file_get_contents(SUPPORTPATH . 'data/contoh-urut-peringkat.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return array<int, array<string, mixed>>
     */
    private static function perId(array $baris): array
    {
        return array_column($baris, null, 'id');
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function contohUrut(): iterable
    {
        foreach (self::contoh()['urut'] as $c) {
            yield $c['nama'] => [$c];
        }
    }

    /**
     * @param array<string, mixed> $c
     */
    #[DataProvider('contohUrut')]
    public function testUsulanPeringkat(array $c): void
    {
        $usul = UrutPeringkat::usul(self::perId($c['baris']), $c['jenis']);

        $harap = [];
        foreach ($c['peringkat'] as $id => $p) {
            $harap[(int) $id] = $p;
        }

        $this->assertSame($harap, $usul['peringkat']);
        $this->assertEqualsCanonicalizing($c['sama'], $usul['sama']);
        // Tanding ulang Lompat Tinggi (K400): baris yang boleh diberi urutan tanding ulang.
        if (array_key_exists('ulang', $c)) {
            $this->assertEqualsCanonicalizing($c['ulang'], $usul['ulang']);
        }
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function contohBeda(): iterable
    {
        foreach (self::contoh()['beda'] as $c) {
            yield $c['nama'] => [$c];
        }
    }

    /**
     * @param array<string, mixed> $c
     */
    #[DataProvider('contohBeda')]
    public function testPerbedaanPeringkat(array $c): void
    {
        $diisi = [];
        foreach ($c['diisi'] as $id => $p) {
            $diisi[(int) $id] = $p;
        }

        $this->assertSame($c['harap'], UrutPeringkat::beda(self::perId($c['baris']), $c['jenis'], $diisi));
    }

    /**
     * Pembaca isian di peramban mengikuti `Prestasi`: contoh `urai` harus sama dengan server.
     *
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function contohUrai(): iterable
    {
        foreach (self::contoh()['urai'] as $c) {
            yield $c['jenis'] . ' ' . $c['teks'] . ($c['tangan'] ? ' tangan' : '') => [$c];
        }
    }

    /**
     * @param array<string, mixed> $c
     */
    #[DataProvider('contohUrai')]
    public function testContohUraiSamaDenganPrestasi(array $c): void
    {
        if ($c['jenis'] === JenisHasil::WAKTU) {
            $rinci = Prestasi::uraiWaktuRinci($c['teks']);
            $nilai = $c['tangan'] && $rinci['nilai'] !== null ? Prestasi::bulatTangan($rinci['nilai']) : $rinci['nilai'];
            $this->assertSame([$c['prestasi'], $c['seperseribu']], [$nilai, $c['tangan'] ? null : $rinci['seperseribu']]);

            return;
        }

        $this->assertSame($c['prestasi'], Prestasi::urai($c['teks'], $c['jenis'])['nilai']);
    }

    public function testBedaBabakPerHeatAtauGabungan(): void
    {
        $h = static fn (int $id, int $seri, int $prestasi, ?int $peringkat): array => [
            'id' => $id, 'seri' => $seri, 'prestasi' => $prestasi, 'seperseribu' => null, 'keterangan' => null, 'urutan_tiba' => null,
            'peringkat' => $peringkat, 'nomor_dada' => '00' . $id, 'nama' => 'Atlet Karangan ' . $id,
        ];
        // Heat 1: 12,00 dan 12,50; heat 2: 11,90 dan 13,00. Peringkat diisi per heat.
        $hasil = [$h(1, 1, 1200, 1), $h(2, 1, 1250, 2), $h(3, 2, 1190, 1), $h(4, 2, 1300, 2)];

        // Per heat (Penyisihan): tidak ada perbedaan.
        $this->assertSame([], UrutPeringkat::bedaBabak($hasil, JenisHasil::WAKTU, false));

        // Gabungan (Final beberapa heat): peringkat per heat berbeda dari urutan semua heat.
        $beda = UrutPeringkat::bedaBabak($hasil, JenisHasil::WAKTU, true);
        $this->assertSame([1, 2, 4], array_column($beda, 'id'));
        $this->assertSame(['BIB 001 Atlet Karangan 1', 1, 2, 2], [$beda[0]['nama'], $beda[0]['diisi'], $beda[0]['dari'], $beda[0]['sampai']]);

        // Hanya heat 2 yang dilaporkan, urutannya tetap dari semua heat.
        $this->assertSame([4], array_column(UrutPeringkat::bedaBabak($hasil, JenisHasil::WAKTU, true, 2), 'id'));
        $this->assertSame([], UrutPeringkat::bedaBabak($hasil, JenisHasil::WAKTU, false, 2));

        $pesan = UrutPeringkat::pesan(UrutPeringkat::bedaBabak($hasil, JenisHasil::WAKTU, true, 2));
        $this->assertSame('Peringkat berbeda dari urutan prestasi: BIB 004 Atlet Karangan 4 (diisi 2, menurut prestasi 4). Hasil tetap tersimpan seperti diisi. Bila keliru, betulkan peringkatnya lalu simpan lagi.', $pesan);
        $this->assertNull(UrutPeringkat::pesan([]));
        $this->assertSame('2–3', UrutPeringkat::teksRentang(2, 3));
    }
}
