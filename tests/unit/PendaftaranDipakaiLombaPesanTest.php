<?php

use App\Libraries\Panel\PendaftaranDipakaiLomba;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Kalimat alasan dan pesan pengaman pendaftaran yang sudah dipakai lomba
 * (K396 butir 1), tanpa basis data.
 *
 * @internal
 */
final class PendaftaranDipakaiLombaPesanTest extends CIUnitTestCase
{
    private const KOSONG = ['atlet_hasil' => 0, 'regu_hasil' => 0, 'atlet_heat' => 0, 'regu_heat' => 0, 'bib_diambil' => false];

    public function testBelumDipakaiTanpaAlasan(): void
    {
        $this->assertFalse(PendaftaranDipakaiLomba::dipakai(self::KOSONG));
        $this->assertSame('', PendaftaranDipakaiLomba::alasan(self::KOSONG));
    }

    public function testAlasanDanPesan(): void
    {
        $satu = ['bib_diambil' => true] + self::KOSONG;
        $this->assertTrue(PendaftaranDipakaiLomba::dipakai($satu));
        $this->assertSame('BIB sudah diambil di daftar ulang', PendaftaranDipakaiLomba::alasan($satu));

        $dua = ['atlet_hasil' => 12, 'atlet_heat' => 30] + self::KOSONG;
        $this->assertSame('12 atlet sudah punya hasil dan 30 atlet ada di heat terkunci', PendaftaranDipakaiLomba::alasan($dua));
        $this->assertSame(
            'Pendaftaran ini tidak bisa dihapus karena sudah dipakai lomba: 12 atlet sudah punya hasil dan 30 atlet ada di heat terkunci. ' . PendaftaranDipakaiLomba::SARAN,
            PendaftaranDipakaiLomba::pesan($dua, PendaftaranDipakaiLomba::HAPUS),
        );
        $this->assertStringStartsWith('Status pendaftaran ini tidak bisa dikembalikan ke Menunggu karena', PendaftaranDipakaiLomba::pesan($dua, PendaftaranDipakaiLomba::MENUNGGU));
        $this->assertSame('sudah dipakai lomba (12 atlet sudah punya hasil dan 30 atlet ada di heat terkunci)', PendaftaranDipakaiLomba::pesanMassal($dua));
    }
}
