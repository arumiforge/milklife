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

        foreach ([GantiCaraStart::ADA_HASIL, GantiCaraStart::DIKUNCI, GantiCaraStart::DIBAGI, GantiCaraStart::TIDAK_ADA] as $alasan) {
            $this->assertArrayHasKey($alasan, GantiCaraStart::ALASAN);
        }
    }
}
