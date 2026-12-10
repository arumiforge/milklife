<?php

use App\Libraries\Hasil\ButirJadwal;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\PengaturanBersih;

/**
 * UPP hanya untuk nomor yang lombanya sudah selesai (K289): lomba terakhir
 * tiap nomor dari babak, heat, dan komponen, lalu nomor UPP yang lombanya
 * belum selesai. Satu nomor hanya di satu UPP (K293).
 *
 * @internal
 */
final class UppSebelumLombaTest extends CIUnitTestCase
{
    // Istilah bawaan sistem: pengaturan di memori, bukan sisa tabel `settings` uji lain.
    use PengaturanBersih;

    protected function setUp(): void
    {
        parent::setUp();
        helper('aplikasi');
    }

    public function testLombaTerakhirDariBabakHeatDanKomponen(): void
    {
        $akhir = ButirJadwal::lombaTerakhir([
            ['nomor_id' => 1, 'tanggal' => '2026-12-11', 'jam' => '08:00:00'],
            ['nomor_id' => 1, 'tanggal' => '2026-12-11', 'jam' => '08:15'],
            ['nomor_id' => 1, 'tanggal' => '2026-12-10', 'jam' => '15:00'],
            ['nomor_id' => 2, 'tanggal' => '2026-12-12', 'jam' => '14:20'],
            ['nomor_id' => 2, 'tanggal' => null, 'jam' => null],
            ['nomor_id' => 3, 'tanggal' => '2026-12-12', 'jam' => null],
        ]);

        $this->assertSame([1 => ['tanggal' => '2026-12-11', 'jam' => '08:15'], 2 => ['tanggal' => '2026-12-12', 'jam' => '14:20']], $akhir);
    }

    public function testNomorBelumDilombakan(): void
    {
        $lomba = [
            1 => ['tanggal' => '2026-12-11', 'jam' => '09:00'],
            2 => ['tanggal' => '2026-12-12', 'jam' => '14:20'],
            3 => ['tanggal' => '2026-12-11', 'jam' => '16:00'],
        ];

        // Hari berikutnya dan jam yang sama salah; nomor tanpa jadwal dilewati.
        $salah = ButirJadwal::nomorBelumDilombakan(['tanggal' => '2026-12-11', 'jam' => '16:00:00', 'nomor' => [1, 2, 3, 4]], $lomba);
        $this->assertSame([2, 3], array_column($salah, 'nomor_id'));
        $this->assertSame(['nomor_id' => 2, 'tanggal' => '2026-12-12', 'jam' => '14:20'], $salah[0]);

        // UPP tanpa jam dianggap di akhir hari.
        $this->assertSame([2], array_column(ButirJadwal::nomorBelumDilombakan(['tanggal' => '2026-12-11', 'jam' => null, 'nomor' => [1, 2, 3]], $lomba), 'nomor_id'));

        $this->assertSame(
            'UPP Jumat, 11 Desember 2026 pukul 16.00 memuat Lari 400 m putra KU 15, padahal lombanya baru Sabtu, 12 Desember 2026 pukul 14.20. Pindahkan nomor itu ke UPP sesudah lombanya, atau ubah jam UPP.',
            ButirJadwal::pesanBelumDilombakan(['tanggal' => '2026-12-11', 'jam' => '16:00:00'], 'Lari 400 m putra KU 15', $salah[0]),
        );
    }

    public function testNomorGandaDiDuaUpp(): void
    {
        $semua = [
            ['id' => 5, 'jenis' => 'upp', 'tanggal' => '2026-12-11', 'jam' => '10:30', 'nomor' => [1, 2]],
            ['id' => 6, 'jenis' => 'ishoma', 'tanggal' => '2026-12-11', 'jam' => '12:00', 'nomor' => [3]],
            ['id' => 7, 'jenis' => 'upp', 'tanggal' => '2026-12-11', 'jam' => '16:00', 'nomor' => [2, 4]],
        ];

        // UPP pertama yang memuat nomor menjadi pemiliknya; ISHOMA dilewati.
        $pemilik = ButirJadwal::pemilikUpp($semua);
        $this->assertSame([1, 2, 4], array_keys($pemilik));
        $this->assertSame(5, $pemilik[2]['id']);

        // UPP 7 diubah: nomor 2 sudah di UPP 5, nomor 4 hanya miliknya sendiri.
        $ganda = ButirJadwal::nomorGanda(['nomor' => [4, 2, 2]], ButirJadwal::pemilikUpp($semua, 7));
        $this->assertSame([['nomor_id' => 2, 'upp' => ['id' => 5, 'tanggal' => '2026-12-11', 'jam' => '10:30']]], $ganda);
        $this->assertSame([], ButirJadwal::nomorGanda(['nomor' => [3]], $pemilik));

        $this->assertSame('UPP Jumat, 11 Desember 2026', ButirJadwal::labelUpp(['tanggal' => '2026-12-11', 'jam' => null]));
        $this->assertSame(
            'Lari 400 m putra KU 15 sudah masuk UPP Jumat, 11 Desember 2026 pukul 10.30. Satu nomor hanya di satu UPP: hapus dari salah satunya.',
            ButirJadwal::pesanGanda('Lari 400 m putra KU 15', $ganda[0]['upp']),
        );
    }
}
