<?php

use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\Prestasi;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Format otomatis isian angka saja di Isian wasit (F17-34, K360, K372).
 * Contoh bersama `tests/_support/data/contoh-format-prestasi.json` juga
 * dijalankan di peramban oleh `alat/uji-peringkat.mjs` (`formatAngka()` di
 * `aset/js/urut-peringkat.js`), jadi aturan PHP dan JS tetap sama.
 *
 * @internal
 */
final class FormatPrestasiTest extends CIUnitTestCase
{
    /**
     * @return iterable<string, array{0: string, 1: string, 2: bool, 3: string}>
     */
    public static function contoh(): iterable
    {
        $semua = json_decode((string) file_get_contents(SUPPORTPATH . 'data/contoh-format-prestasi.json'), true, 512, JSON_THROW_ON_ERROR);

        foreach ($semua as $c) {
            yield $c['jenis'] . ($c['tangan'] ? ' tangan' : '') . ' ' . $c['isi'] => [$c['isi'], $c['jenis'], $c['tangan'], $c['hasil']];
        }
    }

    /**
     * @dataProvider contoh
     */
    public function testContohBersama(string $isi, string $jenis, bool $tangan, string $hasil): void
    {
        $this->assertSame($hasil, Prestasi::formatAngka($isi, $jenis, $tangan));
    }

    public function testHasilFormatTerbacaSeperti(): void
    {
        $this->assertSame(6971, Prestasi::urai(Prestasi::formatAngka('010971', JenisHasil::WAKTU), JenisHasil::WAKTU)['nilai']);
        $this->assertSame(730, Prestasi::urai(Prestasi::formatAngka('730', JenisHasil::WAKTU), JenisHasil::WAKTU)['nilai']);
        $this->assertSame(345, Prestasi::urai(Prestasi::formatAngka('345', JenisHasil::JARAK), JenisHasil::JARAK)['nilai']);

        $rinci = Prestasi::uraiWaktuRinci(Prestasi::formatAngka('0109713', JenisHasil::WAKTU));
        $this->assertSame(69713, $rinci['seperseribu']);
        $this->assertSame(6972, $rinci['nilai']);
    }

    public function testIsianTidakMasukAkalTetapDitolak(): void
    {
        $urai = Prestasi::urai(Prestasi::formatAngka('16099', JenisHasil::WAKTU), JenisHasil::WAKTU);

        $this->assertNull($urai['nilai']);
        $this->assertStringContainsString('"16099"', (string) $urai['galat']);
    }

    public function testFormatIsianBarisWasit(): void
    {
        $lari = ['jenis_hasil' => JenisHasil::WAKTU, 'waktu_tangan' => 0];
        $this->assertSame(['prestasi' => "01'09\"71", 'peringkat' => '123'], IsianWasit::formatIsian($lari, ['prestasi' => '010971', 'peringkat' => '123']));

        $tangan = ['jenis_hasil' => JenisHasil::WAKTU, 'waktu_tangan' => 1];
        $this->assertSame(['prestasi' => '12,4'], IsianWasit::formatIsian($tangan, ['prestasi' => '124']));

        $lompat = ['jenis_hasil' => JenisHasil::JARAK];
        $this->assertSame(['percobaan' => ['3,45', 'X', '', '4,05']], IsianWasit::formatIsian($lompat, ['percobaan' => ['345', 'X', '', '405']]));

        $multi = ['jenis_hasil' => JenisHasil::MULTI, 'komponen' => [
            ['kode' => 'lari', 'nama' => 'Lari', 'jenis' => JenisHasil::WAKTU],
            ['kode' => 'lempar', 'nama' => 'Lempar', 'jenis' => JenisHasil::JARAK],
        ]];
        $this->assertSame(['komponen' => ['lari' => '7,85', 'lempar' => '12,05', 'lain' => '999']], IsianWasit::formatIsian($multi, ['komponen' => ['lari' => '785', 'lempar' => '1205', 'lain' => '999']]));
    }

    /**
     * Contoh isian Prestasi mengikuti format nomornya (K296, K398 butir 4).
     */
    public function testContohIsianMengikutiFormatNomor(): void
    {
        $this->assertSame('7,30', Prestasi::contoh(JenisHasil::WAKTU, 'Lari 60 m'));
        $this->assertSame('7,30', Prestasi::contoh(JenisHasil::WAKTU, 'Lari 300 m'));
        $this->assertSame('01\'09"71', Prestasi::contoh(JenisHasil::WAKTU, 'Lari 600 m'));
        $this->assertSame('01\'09"71', Prestasi::contoh(JenisHasil::WAKTU, 'Lari 1.000 m putri'));
        $this->assertSame('01\'09"71', Prestasi::contoh(JenisHasil::WAKTU, 'Estafet 4 × 100 m'));
        $this->assertSame('7,30', Prestasi::contoh(JenisHasil::WAKTU, 'Estafet 4x50 m'));
        // Jarak tidak terbaca: perkiraan dari rekor (perseratus detik).
        $this->assertSame('7,30', Prestasi::contoh(JenisHasil::WAKTU, 'Lari gawang'));
        $this->assertSame('01\'09"71', Prestasi::contoh(JenisHasil::WAKTU, 'Lari gawang', false, 7200));
        $this->assertSame('12,4', Prestasi::contoh(JenisHasil::WAKTU, 'Lari 600 m', true));
        $this->assertSame('3,45', Prestasi::contoh(JenisHasil::JARAK, 'Lompat Jauh'));
        $this->assertSame('1250', Prestasi::contoh(JenisHasil::POIN));
        $this->assertSame('1250', Prestasi::contoh(JenisHasil::MULTI, 'Trilomba'));

        // Contohnya sendiri isian yang sah.
        foreach (['7,30' => JenisHasil::WAKTU, '01\'09"71' => JenisHasil::WAKTU, '3,45' => JenisHasil::JARAK, '1250' => JenisHasil::POIN] as $teks => $jenis) {
            $this->assertNull(Prestasi::urai($teks, $jenis)['galat'], $teks);
        }
    }
}
