<?php

use App\Libraries\Hasil\GantiCaraStart;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan bersama mengganti cara start (F16-11, K326): penghalang per nomor
 * dan kalimat ringkasan pengisian banyak nomor sekaligus.
 *
 * @internal
 */
final class GantiCaraStartTest extends CIUnitTestCase
{
    public function testHalanganHasilLaluKunciLaluDibagi(): void
    {
        $bagi = static fn (bool $kunci, bool $hasil, bool $dibagi): array => ['dikunci' => $kunci, 'ada_hasil' => $hasil, 'dibagi' => $dibagi];

        $this->assertNull(GantiCaraStart::halangan($bagi(false, false, false), false));
        $this->assertSame(GantiCaraStart::DIBAGI, GantiCaraStart::halangan($bagi(false, false, true), false));
        $this->assertNull(GantiCaraStart::halangan($bagi(false, false, true), true), 'Dibagi boleh diganti bila hapus pembagian dicentang.');
        $this->assertSame(GantiCaraStart::DIKUNCI, GantiCaraStart::halangan($bagi(true, false, true), true));
        $this->assertSame(GantiCaraStart::ADA_HASIL, GantiCaraStart::halangan($bagi(true, true, true), true), 'Hasil didahulukan.');
    }

    public function testTeksRingkasan(): void
    {
        $hasil = static fn (int $diubah, int $lewat, int $sama = 0, int $hapus = 0): array => [
            'cara'              => 'lintasan',
            'diubah'            => array_fill(0, $diubah, ['id' => 1, 'nama' => 'Lari 60 m putra di KU 10']),
            'dilewati'          => array_fill(0, $lewat, ['id' => 2, 'nama' => 'Lari 80 m putri di KU 12', 'alasan' => GantiCaraStart::DIKUNCI]),
            'sama'              => $sama,
            'pembagian_dihapus' => $hapus,
        ];

        $this->assertSame('28 nomor diubah ke Heat dan lintasan. 3 nomor dilewati:', GantiCaraStart::teksRingkasan($hasil(28, 3)));
        $this->assertSame('2 nomor diubah ke Heat dan lintasan.', GantiCaraStart::teksRingkasan($hasil(2, 0)));
        $this->assertSame('Tidak ada nomor yang diubah. 1 nomor dilewati:', GantiCaraStart::teksRingkasan($hasil(0, 1)));
        $this->assertSame(
            '3 nomor diubah ke Heat dan lintasan. Pembagian heat lama 1 nomor dihapus. Bagi lagi di menu Heat dan lintasan. 2 nomor sudah Heat dan lintasan, jadi tidak diubah.',
            GantiCaraStart::teksRingkasan($hasil(3, 0, 2, 1)),
        );

        // Banyak percobaan (F17-11): yang diubah, yang sudah sama, dan yang tidak memakai percobaan.
        $coba = static fn (int $diubah, int $dipakai, int $lewat): array => ['cara' => 'lapangan', 'diubah' => [], 'dilewati' => [], 'sama' => 3, 'pembagian_dihapus' => 0, 'percobaan' => 4, 'percobaan_diubah' => $diubah, 'percobaan_dipakai' => $dipakai, 'percobaan_dilewati' => $lewat];
        $this->assertSame(
            'Tidak ada nomor yang diubah. 3 nomor sudah Lapangan, jadi cara start-nya tidak diubah. Banyak percobaan 2 nomor menjadi 4. 1 nomor tidak memakai percobaan, jadi banyak percobaannya tidak diubah.',
            GantiCaraStart::teksRingkasan($coba(2, 2, 1)),
        );
        $this->assertStringContainsString('Banyak percobaan nomor lompat dan lempar yang dipilih sudah 4.', GantiCaraStart::teksRingkasan($coba(0, 2, 0)));
        $this->assertStringNotContainsString('sudah 4', GantiCaraStart::teksRingkasan($coba(0, 0, 3)));

        foreach ([GantiCaraStart::ADA_HASIL, GantiCaraStart::DIKUNCI, GantiCaraStart::DIBAGI, GantiCaraStart::TIDAK_ADA] as $alasan) {
            $this->assertArrayHasKey($alasan, GantiCaraStart::ALASAN);
        }
    }
}
