<?php

use App\Libraries\Hasil\CariJadwalAtlet;
use Tests\Support\CekJadwalContoh;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Pustaka Cek Jadwal (`App\Libraries\Hasil\CariJadwalAtlet`, F16-03, K319
 * butir 1): cari nama, BIB, dan sekolah; hanya Lunas dan bukan Tidak ikut;
 * regu lewat anggotanya; heat dan lintasan hanya bila dikunci. Semua nama dan
 * NISN karangan.
 *
 * @internal
 */
final class CariJadwalAtletTest extends UjiBasisData
{
    use CekJadwalContoh;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->siapkanCekJadwal();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testRapikanDanCukup(): void
    {
        $this->assertSame('budi pelari', CariJadwalAtlet::rapikan("  budi \t  pelari "));
        $this->assertSame('', CariJadwalAtlet::rapikan(['budi']));
        $this->assertSame(CariJadwalAtlet::PANJANG_CARI, mb_strlen(CariJadwalAtlet::rapikan(str_repeat('a', 100))));
        $this->assertFalse(CariJadwalAtlet::cukup('bu'));
        $this->assertTrue(CariJadwalAtlet::cukup('bud'));
        $this->assertTrue(CariJadwalAtlet::cukup('7'));
        $this->assertSame([], $this->cari('bu')['atlet']);
    }

    public function testCariNamaMenampilkanAcaraUrutDenganHeatDanLintasan(): void
    {
        $hasil = $this->cari('budi');

        // Budi Belum Lunas tidak ikut (belum Lunas).
        $this->assertSame(['Budi Pelari'], array_column($hasil['atlet'], 'nama'));
        $budi = $hasil['atlet'][0];
        $this->assertSame('2001', $budi['bib']);
        $this->assertSame('SD KARANGAN MAJU', $budi['sekolah']);
        $this->assertSame('L', $budi['jenis_kelamin']);
        $this->assertArrayNotHasKey('nisn', $budi);
        $this->assertArrayNotHasKey('tanggal_lahir', $budi);

        // Penyisihan 101 (dikunci) lalu Frog 102 (belum dibagi); Final 104 belum tampil sebelum lolos.
        $this->assertSame([101, 102], array_column($budi['acara'], 'kode'));
        [$lari, $frog] = $budi['acara'];
        $tempat = $this->tempatAtlet('Budi Pelari', 'penyisihan');
        $this->assertTrue($lari['dikunci']);
        $this->assertSame($tempat['seri'], $lari['seri']);
        $this->assertSame('Heat ' . $tempat['seri'] . ' · Lintasan ' . $tempat['lintasan'], $lari['tempat']);
        // Jam heat dari Excel panitia.
        $this->assertSame($tempat['seri'] === 2 ? '07:10' : '07:00', $lari['jam']);
        $this->assertSame('2026-12-09', $lari['tanggal']);
        $this->assertSame('Penyisihan', $lari['babak']);
        $this->assertSame(site_url('jadwal/' . $this->babakCek['penyisihan']), $lari['alamat_heat']);
        $this->assertNull($lari['alamat_hasil']);
        $this->assertSame('berlangsung', $lari['status']);

        $this->assertFalse($frog['dikunci']);
        $this->assertNull($frog['tempat']);
        $this->assertNull($frog['alamat_heat']);
        $this->assertSame('belum', $frog['status']);

        // Setelah lolos ke Final, Final ikut tampil.
        $budiId = $budi['id'];
        $this->db->table('hasil')->insert(['babak_id' => $this->babakCek['final'], 'atlet_id' => $budiId]);
        $this->assertSame([101, 102, 104], array_column($this->cari('budi')['atlet'][0]['acara'], 'kode'));
    }

    public function testCariBibDanSekolah(): void
    {
        $this->assertSame(['Andi Pelari'], array_column($this->cari('2002')['atlet'], 'nama'));
        $this->assertSame([], $this->cari('20')['atlet'], 'BIB dicari utuh, bukan awalan.');

        $sekolah = array_column($this->cari('karangan lain')['atlet'], 'nama');
        $this->assertSame(['Citra Lain', 'Dodi Lain'], $sekolah);
    }

    public function testTidakIkutTidakTampil(): void
    {
        $this->assertSame([], $this->cari('Tomo')['atlet']);
        $this->assertSame([], $this->cari('2099')['atlet']);
        $this->assertNotContains('Tomo Tidak Ikut', array_column($this->cari('karangan maju')['atlet'], 'nama'));
    }

    public function testReguLewatAnggotaIntiDanCadangan(): void
    {
        foreach (['Kanga Maju 1' => false, 'Kanga Maju 5' => true] as $nama => $cadangan) {
            $atlet = $this->cari($nama)['atlet'];
            $this->assertCount(1, $atlet, $nama);
            $this->assertSame([103], array_column($atlet[0]['acara'], 'kode'));
            $kanga = $atlet[0]['acara'][0];
            $this->assertSame(['nama' => 'A', 'cadangan' => $cadangan], $kanga['regu']);
            $this->assertTrue($kanga['dikunci']);
            $this->assertMatchesRegularExpression('/^Heat 1 · Lintasan \d+$/', (string) $kanga['tempat']);
        }
    }

    public function testHeatBelumDikunciTanpaTempatDanTautanHasil(): void
    {
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putri'])->update(['hasil_terbit_pada' => date('Y-m-d H:i:s')]);
        $citra = $this->cari('Citra')['atlet'][0]['acara'];

        $this->assertSame([105], array_column($citra, 'kode'));
        $this->assertFalse($citra[0]['dikunci']);
        $this->assertNull($citra[0]['seri']);
        $this->assertNull($citra[0]['tempat']);
        $this->assertNull($citra[0]['alamat_heat']);
        $this->assertSame(site_url('hasil/' . $this->idInduk['lari60putri']), $citra[0]['alamat_hasil']);
        $this->assertSame('07:00', $citra[0]['jam']);
    }

    public function testTanpaTautanHeatSaatSakelarMatiDanBatasAtlet(): void
    {
        $lari = (new CariJadwalAtlet())->cari('Budi', new DateTimeImmutable('2026-12-09 07:30'), false)['atlet'][0]['acara'][0];
        $this->assertNull($lari['alamat_heat']);
        $this->assertNotNull($lari['tempat']);

        // Lebih dari batas: hanya BATAS_ATLET yang kembali, `lebih` benar.
        $banyak = [];
        for ($i = 1; $i <= CariJadwalAtlet::BATAS_ATLET + 1; $i++) {
            $banyak[] = $this->atletPanel(['nama' => 'Atlet Ramai ' . $i]);
        }
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999917', 'nama' => 'SD RAMAI SEKALI'], 'status' => 'lunas', 'atlet' => $banyak]);

        $hasil = $this->cari('Ramai');
        $this->assertTrue($hasil['lebih']);
        $this->assertCount(CariJadwalAtlet::BATAS_ATLET, $hasil['atlet']);
        $this->assertFalse($this->cari('Budi')['lebih']);
    }

    /**
     * @return array{atlet: list<array<string, mixed>>, lebih: bool}
     */
    private function cari(string $teks): array
    {
        return (new CariJadwalAtlet())->cari($teks, new DateTimeImmutable('2026-12-09 07:30'), true);
    }
}
