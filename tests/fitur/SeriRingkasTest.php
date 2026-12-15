<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Seri dan lintasan ringkas (F13-07, K224 butir 3): satu tabel semua babak
 * dengan keadaan dan langkah berikutnya, nomor tanpa babak dikelompokkan
 * sekali, kotak langkah berikutnya di halaman seri babak (Susun babak
 * berikut baru setelah seri dibagi dan hasil ada), dan halaman Susun tanpa
 * label ganda dengan peringatan bila hasil nomor sudah terbit.
 *
 * @internal
 */
final class SeriRingkasTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testKeadaanBabak(): void
    {
        $b = static fn (int $peserta, int $dibagi, bool $dikunci): array => ['peserta' => $peserta, 'dibagi' => $dibagi, 'dikunci' => $dikunci];

        $this->assertSame(['Belum dibagi', 'Bagi heat'], $this->ringkas(SeriLintasan::keadaan($b(0, 0, false), true)), 'Babak pertama tanpa peserta: Bagi otomatis mengambil peserta Lunas.');
        $this->assertSame(['Menunggu babak sebelumnya', 'Lihat'], $this->ringkas(SeriLintasan::keadaan($b(0, 0, false), false)));
        $this->assertSame(['Belum dibagi', 'Bagi heat'], $this->ringkas(SeriLintasan::keadaan($b(8, 0, false), true)));
        $this->assertSame(['Belum dikunci', 'Periksa dan kunci'], $this->ringkas(SeriLintasan::keadaan($b(8, 5, false), true)));
        $this->assertSame('Sebagian dibagi', SeriLintasan::keadaan($b(8, 5, false), true)['label']);
        $this->assertSame('Dibagi, belum dikunci', SeriLintasan::keadaan($b(8, 8, false), false)['label']);
        $this->assertSame(['Dikunci', 'Lihat'], $this->ringkas(SeriLintasan::keadaan($b(8, 8, true), true)));
        // Babak Trilomba gabungan tidak dibagi heat (F18-19, K397).
        $this->assertSame([SeriLintasan::HASIL_KOMPONEN, 'Isi hasil'], $this->ringkas(SeriLintasan::keadaan($b(0, 0, false), true, false, true)));
    }

    public function testDaftarSeriSatuTabelDanNomorTanpaBabakSekali(): void
    {
        $babak = $this->penyisihanDanFinal(6);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan']);

        $this->assertSame([$babak['penyisihan'], $babak['final']], array_column((new SeriLintasan())->semuaBabak()[$this->idInduk['lari60putra']], 'id'));

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri'));
        $this->assertSame(2, $xpath->query('//table[@id="tabel-seri"]//tr[@data-babak-seri]')->length);
        $this->assertSame('Belum dikunci', $xpath->query('//tr[@data-babak-seri="' . $babak['penyisihan'] . '"]/td[@data-saring][last()]')->item(0)?->getAttribute('data-saring'));
        $this->assertSame('Menunggu babak sebelumnya', $xpath->query('//tr[@data-babak-seri="' . $babak['final'] . '"]/td[@data-saring][last()]')->item(0)?->getAttribute('data-saring'));
        $this->assertStringContainsString('Periksa dan kunci', (string) $xpath->query('//*[@data-langkah-babak="' . $babak['penyisihan'] . '"]')->item(0)?->textContent);
        $this->assertStringContainsString('Periksa dan kunci 1 babak', (string) $xpath->query('//*[@data-langkah-seri]')->item(0)?->textContent);
        $this->assertSame('1', trim((string) $xpath->query('//*[@data-jumlah-status="Belum dikunci"]/dd')->item(0)?->textContent));

        // Nomor tanpa babak: sekali saja, di bagian yang bisa dibuka-tutup, bukan baris "Belum ada babak" berulang.
        $this->assertSame(1, $xpath->query('//details[@id="tanpa-babak"]//li[@data-nomor-seri="' . $this->idInduk['lari60putri'] . '"]')->length);
        $this->assertSame(0, $xpath->query('//details[@id="tanpa-babak"]//li[@data-nomor-seri="' . $this->idInduk['lari60putra'] . '"]')->length);
        $this->assertSame(0, $xpath->query('//*[contains(text(), "Belum ada babak.")]')->length);
    }

    public function testHalamanBabakMenunjukkanLangkahBerikutnya(): void
    {
        $babak  = $this->penyisihanDanFinal(6);
        $alamat = 'admin/seri/babak/' . $babak['penyisihan'];

        // Belum dibagi: tanpa Susun babak berikut dan tanpa tautan juri/wasit.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame(0, $xpath->query('//*[@id="tautan-susun-berikut"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-tautan-langkah="isian-wasit"]')->length);
        $this->assertSame(1, $xpath->query('//details[@id="bagi-otomatis"][@open]')->length);

        // Dibagi dan dikunci: tautan lembar juri (PDF), foto, isian wasit, hasil; Bagi otomatis terlipat.
        $seri = new SeriLintasan();
        $seri->bagiOtomatis($babak['penyisihan']);
        $this->assertNull($seri->kunci($babak['penyisihan'], true));
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame(site_url('admin/juri/babak/' . $babak['penyisihan'] . '/pdf'), $xpath->query('//*[@data-tautan-langkah="lembar-juri"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/juri/babak/' . $babak['penyisihan']), $xpath->query('//*[@data-tautan-langkah="foto-juri"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/wasit/babak/' . $babak['penyisihan']), $xpath->query('//*[@data-tautan-langkah="isian-wasit"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/hasil/babak/' . $babak['penyisihan']), $xpath->query('//*[@data-tautan-langkah="hasil"]')->item(0)?->getAttribute('href'));
        $this->assertSame(0, $xpath->query('//*[@id="tautan-susun-berikut"]')->length, 'Belum ada hasil.');
        $this->assertSame(0, $xpath->query('//details[@id="bagi-otomatis"][@open]')->length);

        // Hasil ada: Susun babak berikut muncul (sekali).
        $baris = $this->db->table('hasil')->where('babak_id', $babak['penyisihan'])->orderBy('id')->get()->getResultArray();
        $this->assertSame([], (new HasilLomba())->simpanHasil($babak['penyisihan'], [(int) $baris[0]['id'] => ['prestasi' => '9,50', 'keterangan' => '', 'peringkat' => '1']]));
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame(1, $xpath->query('//a[@id="tautan-susun-berikut"]')->length);
        $this->assertSame(1, $xpath->query('//a[contains(@href, "/susun")]')->length);

        // Final tanpa peserta menunggu Susun dari Penyisihan dan tidak menawarkan Susun sendiri.
        $final = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['final']);
        $final->assertSee('Peserta babak ini diisi dari Penyisihan');
        $this->assertSame(0, $this->xpathDari($final)->query('//*[@id="tautan-susun-berikut"]')->length);
    }

    public function testSusunTanpaLabelGandaDanPeringatanBilaTerbit(): void
    {
        $babak = $this->penyisihanDanFinal(6);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan']);
        $alamat = 'admin/seri/babak/' . $babak['penyisihan'] . '/susun';

        $halaman = $this->bukaSebagaiAdmin($alamat);
        $isi     = (string) $halaman->getBody();
        $this->assertSame(1, substr_count($isi, '>Babak tujuan<'));
        $this->assertStringNotContainsString('Babak baru: ', $isi);
        $this->assertSame(0, $this->xpathDari($halaman)->query('//*[@data-peringatan-terbit]')->length);

        (new HasilLomba())->terbitkan($this->idInduk['lari60putra'], true);
        $halaman = $this->bukaSebagaiAdmin($alamat);
        $this->assertSame(1, $this->xpathDari($halaman)->query('//*[@data-peringatan-terbit]')->length);
        $halaman->assertSee('Hasil nomor ini sudah terbit');
    }

    /**
     * @param array<string, string> $keadaan
     *
     * @return array{0: string, 1: string} saringan dan langkah
     */
    private function ringkas(array $keadaan): array
    {
        return [$keadaan['saring'], $keadaan['langkah']];
    }

    /**
     * Penyisihan dan Final (kosong) Lari 60 m putra dengan `$atlet` atlet Lunas.
     *
     * @return array{penyisihan: int, final: int}
     */
    private function penyisihanDanFinal(int $atlet): array
    {
        $this->buatPendaftaranPanel([
            'status'  => 'lunas',
            'sekolah' => ['npsn' => '20000001', 'nama' => 'SD KARANGAN 20000001'],
            'atlet'   => array_map(fn (): array => $this->atletPanel(), range(1, $atlet)),
        ]);

        $hasil = new HasilLomba();

        return [
            'penyisihan' => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan', false, 'kosong')['id'],
            'final'      => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'],
        ];
    }
}
