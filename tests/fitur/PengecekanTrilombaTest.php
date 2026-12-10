<?php

use App\Libraries\Hasil\GabunganNomor;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\PengecekanTrilomba;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\TrilombaContoh;
use Tests\Support\UjiBasisData;

/**
 * Pengecekan Trilomba (F17-09): satu kartu per nomor gabungan Trilomba
 * dengan langkah F17-01 yang beres atau perlu tindakan, dan ringkasannya
 * di halaman Pengecekan.
 *
 * @internal
 */
final class PengecekanTrilombaTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;
    use TrilombaContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->siapkanTrilomba();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testHanyaAdmin(): void
    {
        $this->assertBelumMasukDialihkan('admin/hasil/trilomba');
    }

    public function testTanpaTrilombaGabunganHalamanKosongDanPengecekanTanpaRingkasan(): void
    {
        // Trilomba utuh menjadi nomor biasa: tidak ada nomor gabungan.
        $this->db->table('nomor_lomba')->where('id', $this->nomor['tri'])->update(['jenis_hasil' => 'poin', 'tabel_skor_id' => null]);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/trilomba'));
        $this->assertSame(1, $xpath->query('//*[@data-trilomba-kosong]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-kartu-trilomba]')->length);

        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengecekan'))->query('//*[@id="ringkasan-trilomba"]')->length);
    }

    public function testLangkahTrilombaDariAwalSampaiBeres(): void
    {
        $tri   = $this->nomor['tri'];
        $lomba = new HasilLomba();

        // Belum memilih komponen: satu kartu (calon ada), komponen dan langkah sesudahnya belum beres.
        $kartu = $this->kartu();
        $this->assertSame([$tri], array_map(static fn (array $k): int => $k['nomor']['id'], (new PengecekanTrilomba())->semua()), 'Nomor komponen putri bukan nomor gabungan.');
        $this->assertSame(['nomor' => true, 'komponen' => false, 'final' => false, 'atlet' => false, 'gabung' => false, 'peringkat' => false, 'terbit' => false, 'upp' => false], $this->beres($kartu));

        // Halaman: kartu, langkah, tautan pilih komponen, dan tab Hasil lomba.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/trilomba'));
        $this->assertSame('tidak', $xpath->query('//*[@data-kartu-trilomba="' . $tri . '"]')->item(0)?->getAttribute('data-beres'));
        $this->assertSame(8, $xpath->query('//*[@data-kartu-trilomba="' . $tri . '"]//li[@data-langkah]')->length);
        $this->assertSame(1, $xpath->query('//li[@data-langkah="komponen"]//a[contains(@href, "admin/hasil/nomor/' . $tri . '#gabungan")]')->length);
        $this->assertSame(1, $xpath->query('//a[@aria-current="page" and contains(@href, "admin/hasil/trilomba")]')->length);

        // Komponen dipilih; cara start Lompat Jauh dikosongkan; Final belum ada.
        $this->assertNull((new GabunganNomor())->simpanKomponen($lomba->nomor($tri), [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']]));
        $this->db->table('nomor_lomba')->where('id', $this->nomor['lj'])->update(['cara_start' => null]);
        $final = $this->langkah($this->kartu(), 'final');
        $this->assertTrue($this->langkah($this->kartu(), 'komponen')['beres']);
        $this->assertFalse($final['beres']);
        $this->assertContains('Trilomba - Lompat Jauh putra: cara start belum diatur.', $final['rincian']);
        $this->assertContains('Trilomba - 60 m putra: belum punya babak Final.', $final['rincian']);
        $this->db->table('nomor_lomba')->where('id', $this->nomor['lj'])->update(['cara_start' => 'lapangan']);

        // C tidak ikut Tolak Peluru, B belum punya hasil Lompat Jauh.
        $this->isiKomponen([
            '60' => ['A' => ['9,00', ''], 'B' => ['10,00', ''], 'C' => ['', 'DNS']],
            'lj' => ['A' => ['3,50', ''], 'B' => ['', ''], 'C' => ['', 'DNS']],
            'tp' => ['A' => ['6,00', ''], 'B' => ['5,00', '']],
        ]);
        $kartu = $this->kartu();
        $this->assertSame(['Trilomba - Lompat Jauh putra: 1 dari 3 atlet belum punya prestasi atau keterangan.'], $this->langkah($kartu, 'final')['rincian']);
        $this->assertSame(['Atlet Tri C: tidak ada di Trilomba - Tolak Peluru putra.'], $this->langkah($kartu, 'atlet')['rincian']);
        $this->assertFalse($this->langkah($kartu, 'gabung')['beres']);
        $this->assertSame('Gabungkan hasil belum dijalankan.', $this->langkah($kartu, 'gabung')['pesan']);

        // Hasil lengkap, C DNS di Tolak Peluru, lalu digabung: Final, atlet, dan gabung beres.
        $this->isiKomponen([
            'lj' => ['A' => ['3,50', ''], 'B' => ['3,00', ''], 'C' => ['', 'DNS']],
            'tp' => ['A' => ['6,00', ''], 'B' => ['5,00', ''], 'C' => ['', 'DNS']],
        ]);
        $this->assertArrayNotHasKey('galat', (new GabunganNomor())->gabungkan($lomba->nomor($tri)));
        $kartu = $this->kartu();
        $this->assertSame(['nomor' => true, 'komponen' => true, 'final' => true, 'atlet' => true, 'gabung' => true, 'peringkat' => false, 'terbit' => false, 'upp' => false], $this->beres($kartu));
        $this->assertSame('Semua atlet yang dinilai sudah berperingkat.', $this->langkahSesudahPeringkat($tri)['pesan']);

        // Hasil komponen berubah sesudah digabung: gabung tidak beres sampai digabung lagi.
        $this->isiKomponen(['tp' => ['A' => ['6,00', ''], 'B' => ['6,00', ''], 'C' => ['', 'DNS']]]);
        $this->assertSame('Hasil komponen berubah sesudah digabung: 1 atlet berbeda. Tekan Gabungkan hasil lagi.', $this->langkah($this->kartu(), 'gabung')['pesan']);
        (new GabunganNomor())->gabungkan($lomba->nomor($tri));
        $this->assertTrue($this->langkah($this->kartu(), 'gabung')['beres']);

        // Terbit.
        $lomba->terbitkan($tri, true);
        $this->assertTrue($this->langkah($this->kartu(), 'terbit')['beres']);

        // UPP lewat komponen: beres; nomor gabungan juga di UPP lain: dua UPP, tidak beres.
        $sekarang = date('Y-m-d H:i:s');
        $this->db->table('butir_jadwal')->insert(['jenis' => 'upp', 'tanggal' => '2026-12-09', 'jam' => '16:00:00', 'nomor' => json_encode([$this->nomor['60']]), 'teks' => '', 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        $upp = $this->langkah($this->kartu(), 'upp');
        $this->assertTrue($upp['beres']);
        $this->assertStringContainsString('pukul 16.00 (lewat Trilomba - 60 m putra)', $upp['pesan']);
        $this->db->table('butir_jadwal')->insert(['jenis' => 'upp', 'tanggal' => '2026-12-10', 'jam' => '11:00:00', 'nomor' => json_encode([$tri]), 'teks' => '', 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        $upp = $this->langkah($this->kartu(), 'upp');
        $this->assertFalse($upp['beres']);
        $this->assertCount(2, $upp['rincian']);
        $this->db->table('butir_jadwal')->where('tanggal', '2026-12-10')->delete();

        // Semua beres: halaman dan ringkasan Pengecekan.
        $kartu = $this->kartu();
        $this->assertTrue($kartu['beres'], json_encode($this->beres($kartu)));
        $this->assertSame('ya', $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/trilomba'))->query('//*[@data-kartu-trilomba="' . $tri . '"]')->item(0)?->getAttribute('data-beres'));
        $this->assertSame('0', $this->xpathDari($this->bukaSebagaiAdmin('admin/pengecekan'))->query('//*[@id="ringkasan-trilomba"]')->item(0)?->getAttribute('data-trilomba-belum'));

        // Tidak dilombakan: langkah nomor tidak beres, Pengecekan menyebut nomornya.
        $this->db->table('nomor_lomba')->where('id', $tri)->update(['tidak_dilombakan' => 1]);
        $this->assertFalse($this->langkah($this->kartu(), 'nomor')['beres']);
        $ringkasan = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengecekan'))->query('//*[@id="ringkasan-trilomba"]')->item(0);
        $this->assertSame('1', $ringkasan?->getAttribute('data-trilomba-belum'));
        $this->assertStringContainsString('Trilomba putra KU 12', (string) $ringkasan?->textContent);
    }

    public function testBandingHasilGabunganMurni(): void
    {
        $harapan = [
            'a:1' => ['komponen' => ['lari' => '9,00', 'lompat' => '3,50'], 'keterangan' => ''],
            'a:2' => ['komponen' => ['lari' => '', 'lompat' => ''], 'keterangan' => 'DNS'],
        ];
        $sama = [
            ['kunci' => 'a:1', 'rincian_isian' => ['lari' => '9,00', 'lompat' => '3,50'], 'keterangan' => null],
            ['kunci' => 'a:2', 'rincian_isian' => ['lari' => '', 'lompat' => ''], 'keterangan' => 'DNS'],
        ];
        $this->assertSame(0, PengecekanTrilomba::beda($harapan, $sama));

        $lain    = $sama;
        $lain[0]['rincian_isian']['lompat'] = '3,40';
        $lain[] = ['kunci' => 'a:3', 'rincian_isian' => [], 'keterangan' => 'DNS'];
        $this->assertSame(2, PengecekanTrilomba::beda($harapan, $lain), 'Prestasi beda dan atlet yang tidak ada lagi di komponen.');
        $this->assertSame(1, PengecekanTrilomba::beda($harapan, [$sama[0]]), 'Atlet yang belum digabung.');

        $this->assertSame(['Budi' => ['Tolak']], PengecekanTrilomba::atletTidakLengkap([
            ['nama' => 'Lari', 'hasil' => [['kunci' => 'a:1', 'nama' => 'Budi'], ['kunci' => 'a:2', 'nama' => 'Ani']]],
            ['nama' => 'Tolak', 'hasil' => [['kunci' => 'a:2', 'nama' => 'Ani']]],
        ]));
        $this->assertSame(['jumlah' => 2, 'belum' => ['Trilomba putri KU 12']], PengecekanTrilomba::ringkas([['judul' => 'Trilomba putra KU 12', 'beres' => true], ['judul' => 'Trilomba putri KU 12', 'beres' => false]]));
    }

    /**
     * @return array<string, mixed>
     */
    private function kartu(): array
    {
        return (new PengecekanTrilomba())->kartu((new HasilLomba())->nomor($this->nomor['tri']));
    }

    /**
     * @param array<string, mixed> $kartu
     *
     * @return array<string, mixed>
     */
    private function langkah(array $kartu, string $kunci): array
    {
        return array_column($kartu['langkah'], null, 'kunci')[$kunci];
    }

    /**
     * @param array<string, mixed> $kartu
     *
     * @return array<string, bool>
     */
    private function beres(array $kartu): array
    {
        return array_column($kartu['langkah'], 'beres', 'kunci');
    }

    /**
     * Isi peringkat Final nomor gabungan dari total poin, lalu langkah peringkat.
     *
     * @return array<string, mixed>
     */
    private function langkahSesudahPeringkat(int $tri): array
    {
        $final = (int) $this->db->table('babak')->where('nomor_lomba_id', $tri)->where('final', 1)->get()->getRow()->id;
        $urut  = 1;

        foreach ($this->db->table('hasil')->where('babak_id', $final)->where('keterangan', null)->orderBy('prestasi', 'DESC')->get()->getResultArray() as $h) {
            $this->db->table('hasil')->where('id', (int) $h['id'])->update(['peringkat' => $urut++]);
        }

        return $this->langkah($this->kartu(), 'peringkat');
    }
}
