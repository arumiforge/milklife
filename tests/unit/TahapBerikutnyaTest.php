<?php

use App\Libraries\TahapBerikutnya;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tahap setelah pendaftaran ditutup (F12-04, K199 butir 3), kelas murni:
 * jadwal Agenda sesudah batas pendaftaran, keadaan tiap tahap pada waktu
 * tetap, rentang hari lomba, dan isian FAQ. Judul dan tempat karangan.
 *
 * @internal
 */
final class TahapBerikutnyaTest extends CIUnitTestCase
{
    private const TUTUP = '2026-11-30 23:59:00';

    public function testHanyaJadwalSesudahTutupDanBerurutan(): void
    {
        $tahap = $this->susun('2026-12-01 10:00:00');

        $this->assertSame(['Pertemuan Teknik Karangan', 'Ambil Nomor Atlet Karangan', 'Pelaksanaan Lomba Karangan'], array_column($tahap, 'judul'));
        $this->assertSame([TahapBerikutnya::BERIKUTNYA, TahapBerikutnya::AKAN_DATANG, TahapBerikutnya::AKAN_DATANG], array_column($tahap, 'keadaan'));
        $this->assertSame(['Berikutnya', 'Akan datang', 'Akan datang'], array_column($tahap, 'label'));
        $this->assertSame('Sabtu, 5 Desember 2026, pukul 13.00 WIB', $tahap[0]['waktu']);
        $this->assertSame('Selasa, 8 Desember 2026', $tahap[1]['waktu'], 'Jam 00.00 tidak ditulis.');
        $this->assertSame('9–12 Desember 2026, mulai pukul 06.30 WIB', $tahap[2]['waktu'], 'Hari lomba pertama berlangsung sampai hari lomba terakhir.');
        $this->assertTrue(TahapBerikutnya::masihBerjalan($tahap));
    }

    public function testKeadaanMengikutiWaktuSekarang(): void
    {
        $this->assertSame(
            [TahapBerikutnya::BERLANGSUNG, TahapBerikutnya::BERIKUTNYA, TahapBerikutnya::AKAN_DATANG],
            array_column($this->susun('2026-12-05 14:00:00'), 'keadaan'),
        );
        $this->assertSame(
            [TahapBerikutnya::SELESAI, TahapBerikutnya::BERIKUTNYA, TahapBerikutnya::AKAN_DATANG],
            array_column($this->susun('2026-12-06 08:00:00'), 'keadaan'),
        );
        $this->assertSame(
            [TahapBerikutnya::SELESAI, TahapBerikutnya::SELESAI, TahapBerikutnya::BERLANGSUNG],
            array_column($this->susun('2026-12-11 09:00:00'), 'keadaan'),
        );

        $selesai = $this->susun('2026-12-13 08:00:00');
        $this->assertSame([TahapBerikutnya::SELESAI, TahapBerikutnya::SELESAI, TahapBerikutnya::SELESAI], array_column($selesai, 'keadaan'));
        $this->assertFalse(TahapBerikutnya::masihBerjalan($selesai));
        $this->assertFalse(TahapBerikutnya::masihBerjalan([]));
    }

    public function testTahapBerhentiSaatTahapSesudahnyaDimulai(): void
    {
        $jadwal = [
            self::jadwal(1, 'Daftar Ulang Karangan', '2026-12-08 08:00:00'),
            self::jadwal(2, 'Pertemuan Juri Karangan', '2026-12-08 15:00:00'),
        ];
        $tahap = TahapBerikutnya::susun($jadwal, new DateTimeImmutable(self::TUTUP), null, null, new DateTimeImmutable('2026-12-08 16:00:00'), 'Asia/Jakarta');

        $this->assertSame([TahapBerikutnya::SELESAI, TahapBerikutnya::BERLANGSUNG], array_column($tahap, 'keadaan'));
    }

    public function testMarkdownUntukFaq(): void
    {
        $this->assertSame(
            "- **Pertemuan Teknik Karangan**: Sabtu, 5 Desember 2026, pukul 13.00 WIB, Daring.\n"
            . "- **Ambil Nomor Atlet Karangan**: Selasa, 8 Desember 2026, Stadion Karangan.\n"
            . '- **Pelaksanaan Lomba Karangan**: 9–12 Desember 2026, mulai pukul 06.30 WIB, Stadion Karangan.',
            TahapBerikutnya::markdown($this->susun('2026-12-01 10:00:00')),
        );
        $this->assertSame('', TahapBerikutnya::markdown([]));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function susun(string $sekarang): array
    {
        $jadwal = [
            self::jadwal(4, 'Pelaksanaan Lomba Karangan', '2026-12-09 06:30:00', 'Stadion Karangan'),
            self::jadwal(1, 'Pembukaan Pendaftaran Karangan', '2026-10-01 08:00:00'),
            self::jadwal(2, 'Pertemuan Teknik Karangan', '2026-12-05 13:00:00', 'Daring'),
            self::jadwal(3, 'Ambil Nomor Atlet Karangan', '2026-12-08 00:00:00', 'Stadion Karangan'),
            self::jadwal(5, 'Tanpa Tanggal Karangan', null),
        ];

        return TahapBerikutnya::susun($jadwal, new DateTimeImmutable(self::TUTUP, new DateTimeZone('Asia/Jakarta')), '2026-12-09', '2026-12-12', new DateTimeImmutable($sekarang, new DateTimeZone('Asia/Jakarta')), 'Asia/Jakarta');
    }

    /**
     * @return array{id: int, judul: string, keterangan: string, waktu: string|null, tempat: string, tautan: string}
     */
    private static function jadwal(int $id, string $judul, ?string $waktu, string $tempat = ''): array
    {
        return ['id' => $id, 'judul' => $judul, 'keterangan' => '', 'waktu' => $waktu, 'tempat' => $tempat, 'tautan' => ''];
    }
}
