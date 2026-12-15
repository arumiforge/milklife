<?php

use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\RekapUpp;
use App\Models\NomorLombaModel;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\PengaturanBersih;

/**
 * Aturan murni Rekap UPP (F15-17, K276): kapan juara umum dimuat, kapan hasil
 * Final dianggap lengkap, teks prestasi, dan judul nomor.
 *
 * @internal
 */
final class RekapUppMurniTest extends CIUnitTestCase
{
    // Istilah bawaan sistem: pengaturan di memori, bukan sisa tabel `settings` uji lain.
    use PengaturanBersih;

    protected function setUp(): void
    {
        parent::setUp();
        helper('aplikasi');
    }

    public function testJuaraUmumDiTeksAtauUppTerakhirHariTerakhir(): void
    {
        $semua = [
            ['id' => 1, 'tanggal' => '2026-12-09'],
            ['id' => 2, 'tanggal' => '2026-12-12'],
            ['id' => 3, 'tanggal' => '2026-12-12'],
        ];
        $hari = ['2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12'];

        $this->assertTrue(RekapUpp::perluJuaraUmum($semua[2], $semua, $hari));
        $this->assertFalse(RekapUpp::perluJuaraUmum($semua[1], $semua, $hari));
        $this->assertTrue(RekapUpp::perluJuaraUmum($semua[1] + ['teks' => 'Juara Umum KU 10, 12, 15 dan 18'], $semua, $hari));
        $this->assertTrue(RekapUpp::perluJuaraUmum($semua[0] + ['teks' => 'juara  umum'], $semua, $hari));
        // UPP terakhir bukan di hari lomba terakhir: tanpa juara umum.
        $this->assertFalse(RekapUpp::perluJuaraUmum($semua[2], $semua, [...$hari, '2026-12-13']));
        // Hari lomba belum diatur: UPP paling akhir.
        $this->assertTrue(RekapUpp::perluJuaraUmum($semua[2], $semua));
        $this->assertFalse(RekapUpp::perluJuaraUmum(['id' => 9, 'tanggal' => '2026-12-09'], []));
    }

    public function testHasilLengkap(): void
    {
        $baris = static fn (?int $prestasi, ?string $ket, ?int $peringkat): array => ['prestasi' => $prestasi, 'keterangan' => $ket, 'peringkat' => $peringkat];

        $this->assertFalse(RekapUpp::lengkap([]));
        $this->assertTrue(RekapUpp::lengkap([$baris(950, null, 1), $baris(null, 'DNS', null)]));
        $this->assertFalse(RekapUpp::lengkap([$baris(950, null, 1), $baris(null, null, null)]), 'Ada baris belum diisi.');
        $this->assertFalse(RekapUpp::lengkap([$baris(950, null, 2), $baris(980, null, 3)]), 'Belum ada juara 1.');
    }

    public function testPrestasiDanJudulNomor(): void
    {
        $this->assertSame('9,50', RekapUpp::prestasi(['prestasi_teks' => '9,50'], JenisHasil::WAKTU));
        // CR dan kode di kolom sendiri (F15-25, K297): prestasi tanpa " CR".
        $this->assertSame('9,50', RekapUpp::prestasi(['prestasi_teks' => '9,50', 'rekor' => true], JenisHasil::WAKTU));
        // Kode di sel prestasi (K298).
        $this->assertSame('3,45 r', RekapUpp::prestasi(['prestasi_teks' => '3,45', 'keterangan' => 'r'], JenisHasil::JARAK));
        $this->assertSame('DQ (TR 17.3)', RekapUpp::prestasi(['prestasi_teks' => '', 'keterangan' => 'DQ', 'pasal' => 'TR 17.3'], JenisHasil::WAKTU));
        $this->assertSame('2345 poin', RekapUpp::prestasi(['prestasi_teks' => '2345'], JenisHasil::MULTI));
        $this->assertSame('DQ', RekapUpp::prestasi(['prestasi_teks' => '', 'keterangan' => 'DQ'], JenisHasil::WAKTU));
        $this->assertSame('', RekapUpp::prestasi(['prestasi_teks' => '', 'rekor' => true], JenisHasil::WAKTU));

        // Nama dari namaLengkap() seperti HasilLomba::nomor(): jenis kelamin sekali saja (K394).
        $nama = static fn (string $n, string $k): string => NomorLombaModel::namaLengkap(['nama' => $n, 'kategori' => $k]);
        $this->assertSame('Lari 1000 m Putri · KU 12 (Kode 101)', RekapUpp::judulNomor(['nama' => $nama('Lari 1000 m', 'putri'), 'kategori' => 'Putri', 'kelompok_umur' => 'KU 12', 'kode' => [101]]));
        $this->assertSame('Trilomba Putra · KU 12 (Kode 108, 109, 110)', RekapUpp::judulNomor(['nama' => $nama('Trilomba', 'putra'), 'kategori' => 'Putra', 'kelompok_umur' => 'KU 12', 'kode' => [108, 109, 110]]));
        $this->assertSame('Turbo Throw Putra · KU 10', RekapUpp::judulNomor(['nama' => $nama('Turbo Throw', 'putra'), 'kategori' => 'Putra', 'kelompok_umur' => 'KU 10', 'kode' => []]));
        $this->assertSame('Estafet 4x50 m Mixed · KU 10', RekapUpp::judulNomor(['nama' => $nama('Estafet 4x50 m', 'mix'), 'kategori' => 'Mixed', 'kelompok_umur' => 'KU 10', 'kode' => []]));
        // Nama mentah tetap benar.
        $this->assertSame('Lari 60 m Putra · KU 10', RekapUpp::judulNomor(['nama' => 'Lari 60 m', 'kategori' => 'Putra', 'kelompok_umur' => 'KU 10', 'kode' => []]));
        $this->assertSame('REKAP JUARA UPP — Rabu, 9 Desember 2026 pukul 11.30', RekapUpp::judul(['tanggal' => '2026-12-09', 'jam' => '11:30']));
        $this->assertSame('Rabu, 9 Desember 2026', RekapUpp::waktu(['tanggal' => '2026-12-09', 'jam' => null]));
    }

    public function testUppLainYangMemuatNomorSama(): void
    {
        $semua = [
            ['id' => 5, 'tanggal' => '2026-12-11', 'jam' => '10:30', 'nomor' => [1, 2]],
            ['id' => 7, 'tanggal' => '2026-12-11', 'jam' => '16:00', 'nomor' => [2]],
        ];

        $this->assertSame(['UPP Jumat, 11 Desember 2026 pukul 10.30'], RekapUpp::uppLain(2, 7, $semua));
        $this->assertSame(['UPP Jumat, 11 Desember 2026 pukul 16.00'], RekapUpp::uppLain(2, 5, $semua));
        $this->assertSame([], RekapUpp::uppLain(1, 5, $semua));
    }
}
