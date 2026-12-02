<?php

use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Jam 24 jam bergaya Indonesia (K217, F13-03): `jam_id()`, `urai_jam()`,
 * `pesan_jam_salah()`, `urai_tanggal_jam()`, `periksa_tanggal_jam()`, dan
 * `pisah_tanggal_jam()` di `app/Helpers/aplikasi_helper.php`, serta komponen
 * `isian_jam` dan `isian_tanggal_jam`.
 *
 * @internal
 */
final class FungsiBantuJamTest extends CIUnitTestCase
{
    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function jamSah(): iterable
    {
        yield 'titik' => ['07.00', '07:00'];
        yield 'titik dua' => ['07:00', '07:00'];
        yield 'empat angka' => ['0700', '07:00'];
        yield 'jam satu angka' => ['7.30', '07:30'];
        yield 'jam satu angka titik dua' => ['7:30', '07:30'];
        yield 'nilai TIME tersimpan' => ['07:30:00', '07:30'];
        yield 'detik nol bertitik' => ['07.30.00', '07:30'];
        yield 'spasi di tepi' => [' 13.30 ', '13:30'];
        yield 'tengah malam' => ['00.00', '00:00'];
        yield 'akhir hari' => ['2359', '23:59'];
    }

    #[DataProvider('jamSah')]
    public function testUraiJamMenerimaBentuk24Jam(string $isian, string $harapan): void
    {
        $this->assertSame($harapan, urai_jam($isian));
        $this->assertSame(str_replace(':', '.', $harapan), jam_id($isian));
    }

    /**
     * @return iterable<string, array{0: string|null}>
     */
    public static function jamTidakSah(): iterable
    {
        yield 'menit satu angka' => ['7.5'];
        yield 'jam 24' => ['24.00'];
        yield 'menit 60' => ['07.60'];
        yield 'AM/PM' => ['7:30 PM'];
        yield 'AM' => ['07:30 AM'];
        yield 'dengan WIB' => ['07.30 WIB'];
        yield 'tiga angka' => ['730'];
        yield 'jam saja' => ['7'];
        yield 'detik bukan nol' => ['07:30:15'];
        yield 'koma' => ['07,30'];
        yield 'teks' => ['pagi'];
        yield 'kosong' => [''];
        yield 'null' => [null];
    }

    #[DataProvider('jamTidakSah')]
    public function testUraiJamMenolakIsianLain(?string $isian): void
    {
        $this->assertNull(urai_jam($isian));
        $this->assertSame('', jam_id($isian));
    }

    public function testJamIdDariTanggalWaktuDanObjek(): void
    {
        $this->assertSame('13.30', jam_id('2026-12-09 13:30:00'));
        $this->assertSame('13.30', jam_id('2026-12-09 13:30'));
        $this->assertSame('13.30', jam_id('2026-12-09T13:30'));
        $this->assertSame('14.05', jam_id(new DateTimeImmutable('2026-12-09 14:05:59')));
        $this->assertSame('', jam_id('2026-12-09'));
    }

    public function testPesanJamSalahMenyebutIsianDanContoh(): void
    {
        $this->assertSame(
            'Jam mulai "7.5" belum benar. Tulis jam dan menit dengan 4 angka, misalnya 07.00 atau 13.30.',
            pesan_jam_salah('Jam mulai', '7.5'),
        );
        $this->assertSame('Jam UPP belum benar. Tulis jam dan menit dengan 4 angka, misalnya 07.00 atau 13.30.', pesan_jam_salah('Jam UPP'));
        $this->assertStringNotContainsString('AM', pesan_jam_salah('Jam'));
    }

    public function testTanggalDanJamDigabungDanDipisah(): void
    {
        $this->assertSame('2026-11-30 23:59:00', urai_tanggal_jam('2026-11-30', '23.59'));
        $this->assertSame('2026-11-30 23:59:00', urai_tanggal_jam('2026-11-30', '2359'));
        $this->assertNull(urai_tanggal_jam('2026-02-30', '08.00'));
        $this->assertNull(urai_tanggal_jam('30/11/2026', '08.00'));
        $this->assertNull(urai_tanggal_jam('2026-11-30', ''));
        $this->assertNull(urai_tanggal_jam('', '08.00'));

        // Nilai lama terbaca dan tersimpan sama.
        $this->assertSame(['tanggal' => '2026-11-30', 'jam' => '23.59'], pisah_tanggal_jam('2026-11-30 23:59:00'));
        $pisah = pisah_tanggal_jam('2026-10-01 00:00:00');
        $this->assertSame('2026-10-01 00:00:00', urai_tanggal_jam($pisah['tanggal'], $pisah['jam']));
        $this->assertSame(['tanggal' => '', 'jam' => ''], pisah_tanggal_jam(''));
        $this->assertSame(['tanggal' => '', 'jam' => ''], pisah_tanggal_jam(null));
    }

    public function testPeriksaTanggalJamMemberiPesanPerKotak(): void
    {
        $this->assertSame(['waktu' => '2026-11-30 23:59:00', 'galat' => []], periksa_tanggal_jam('2026-11-30', '23:59', 'tutup'));
        $this->assertSame(['waktu' => null, 'galat' => []], periksa_tanggal_jam('', ' ', 'tutup'), 'Keduanya kosong = belum diisi.');

        $tanpaJam = periksa_tanggal_jam('2026-11-30', '', 'tutup');
        $this->assertNull($tanpaJam['waktu']);
        $this->assertSame(['jam'], array_keys($tanpaJam['galat']));
        $this->assertStringStartsWith('Jam tutup belum diisi.', $tanpaJam['galat']['jam']);

        $tanpaTanggal = periksa_tanggal_jam('', '07.00', 'agenda');
        $this->assertSame(['tanggal'], array_keys($tanpaTanggal['galat']));
        $this->assertStringStartsWith('Tanggal agenda belum dipilih.', $tanpaTanggal['galat']['tanggal']);

        $salah = periksa_tanggal_jam('2026-02-30', '7 PM', 'buka');
        $this->assertSame(['tanggal', 'jam'], array_keys($salah['galat']));
        $this->assertSame(pesan_jam_salah('Jam buka', '7 PM'), $salah['galat']['jam']);
    }

    public function testKomponenIsianJam(): void
    {
        $html = komponen('isian_jam', ['label' => 'Jam mulai', 'nama' => 'jam_mulai', 'nilai' => '07:30:00']);

        $this->assertStringContainsString('<label for="jam_mulai"', $html);
        $this->assertStringContainsString('type="text" id="jam_mulai" name="jam_mulai" value="07.30"', $html);
        $this->assertStringContainsString('inputmode="numeric"', $html);
        $this->assertStringContainsString('data-isian-jam', $html);
        $this->assertMatchesRegularExpression('/pattern="[^"]+"/', $html);
        $this->assertStringContainsString('Contoh: 07.00.', $html);
        $this->assertStringContainsString('aria-describedby="jam_mulai-bantuan"', $html);
        $this->assertStringNotContainsString('type="time"', $html);
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringNotContainsString(' on', strtolower((string) preg_replace('/"[^"]*"/', '""', $html)));

        // Pola HTML sama dengan pengurai server.
        preg_match('/pattern="([^"]+)"/', $html, $pola);
        foreach (['07.00', '07:00', '0700', '7.30', '23.59'] as $sah) {
            $this->assertMatchesRegularExpression('/^(?:' . html_entity_decode($pola[1]) . ')$/', $sah);
            $this->assertNotNull(urai_jam($sah));
        }
        foreach (['7.5', '24.00', '730', '7 PM'] as $salah) {
            $this->assertDoesNotMatchRegularExpression('/^(?:' . html_entity_decode($pola[1]) . ')$/', $salah);
        }

        // Isian salah yang dikembalikan tampil apa adanya dan ditandai.
        $salah = komponen('isian_jam', ['label' => 'Jam', 'nama' => 'jam', 'nilai' => '7.5', 'galat' => pesan_jam_salah('Jam', '7.5'), 'bantuan' => false]);
        $this->assertStringContainsString('value="7.5"', $salah);
        $this->assertStringContainsString('aria-invalid="true" aria-describedby="jam-galat"', $salah);
        $this->assertStringContainsString('id="jam-galat"', $salah);
        $this->assertStringContainsString('placeholder="07.00"', $salah);

        // Tanpa nama: isian bantu skrip, tidak ikut terkirim.
        $this->assertStringNotContainsString('name=', komponen('isian_jam', ['label' => 'Jam mulai pertama', 'id' => 'urut-jam', 'nilai' => '07:00']));
    }

    public function testKomponenIsianTanggalJam(): void
    {
        $html = komponen('isian_tanggal_jam', [
            'label'   => 'Waktu tutup',
            'nama'    => 'akhir',
            'nilai'   => '2026-11-30 23:59:00',
            'bantuan' => 'Contoh: 30 November 2026, jam 23.59.',
            'galat'   => ['jam' => 'Jam tutup belum diisi.'],
        ]);

        $this->assertStringContainsString('<legend', $html);
        $this->assertStringContainsString('type="date" id="akhir_tanggal" name="akhir_tanggal" value="2026-11-30"', $html);
        $this->assertStringContainsString('id="akhir_jam" name="akhir_jam" value="23.59"', $html);
        $this->assertStringContainsString('aria-describedby="akhir-bantuan akhir_jam-galat"', $html);
        $this->assertStringContainsString('id="akhir_jam-galat"', $html);
        $this->assertSame(1, substr_count($html, 'Jam tutup belum diisi.'), 'Pesan galat jam tertulis sekali.');
        $this->assertStringNotContainsString('datetime-local', $html);
        $this->assertMatchesRegularExpression('/min="\d{4}-01-01" max="\d{4}-12-31"/', $html);
    }
}
