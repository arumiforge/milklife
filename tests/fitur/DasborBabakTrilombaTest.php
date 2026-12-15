<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RingkasanDasbor;
use App\Libraries\Panel\TahapBerikutnya;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\TrilombaContoh;
use Tests\Support\UjiBasisData;

/**
 * Hitungan babak Trilomba gabungan dan kartu Belum diverifikasi (F18-19,
 * K397, K398 butir 7): Dasbor, Tahap berikutnya, Heat dan lintasan, dan
 * Jadwal menyebut jumlah babak yang sama; babak gabungan tidak diminta
 * dibagi; Ikut + Tidak ikut + Belum diverifikasi = atlet Lunas.
 *
 * @internal
 */
final class DasborBabakTrilombaTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;
    use TrilombaContoh;

    /**
     * Id babak Final: `60`, `lj`, `tp` (komponen), `tri` (gabungan), `tidak` (nomor Tidak dilombakan).
     *
     * @var array<string, int>
     */
    private array $babak = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->siapkanTrilomba();

        // Tiga komponen digabung ke Trilomba putra; tiap nomor punya satu Final.
        $this->db->table('nomor_lomba')->whereIn('id', [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']])->update(['gabung_ke' => $this->nomor['tri']]);
        $lomba = new HasilLomba();

        foreach (['60', 'lj', 'tp', 'tri'] as $k) {
            $this->babak[$k] = (int) $lomba->tambahBabak($this->nomor[$k], 'Final', true, 'kosong')['id'];
        }

        // Komponen terjadwal 10 Desember, lari 60 m paling akhir.
        foreach (['lj' => '08:00:00', 'tp' => '09:00:00', '60' => '10:00:00'] as $k => $jam) {
            $this->db->table('babak')->where('id', $this->babak[$k])->update(['tanggal' => '2026-12-10', 'jam_mulai' => $jam]);
        }

        // Nomor Tidak dilombakan yang terlanjur punya babak.
        $this->babak['tidak'] = (int) $lomba->tambahBabak($this->idInduk['lari60putri'], 'Final', true, 'kosong')['id'];
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putri'])->update(['tidak_dilombakan' => 1, 'alasan_tidak_dilombakan' => 'Peserta kurang']);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testDasborDanJadwalMenyebutJumlahBabakSama(): void
    {
        $persiapan = (new RingkasanDasbor($this->db))->persiapan();
        $jadwal    = (new JadwalPertandingan())->semua();

        $this->assertSame(count($jadwal), $persiapan['babak']);
        $this->assertSame(3, $persiapan['babak'], 'Tanpa babak Trilomba gabungan dan babak nomor Tidak dilombakan.');
        $this->assertNotContains($this->babak['tri'], array_column($jadwal, 'id'));
        $this->assertNotContains($this->babak['tidak'], array_column($jadwal, 'id'));

        // Langkah Heat selesai tanpa membagi babak Trilomba gabungan.
        $this->db->table('babak')->whereIn('id', [$this->babak['60'], $this->babak['lj'], $this->babak['tp']])->update(['seri_dikunci_pada' => date('Y-m-d H:i:s')]);
        $persiapan = (new RingkasanDasbor($this->db))->persiapan();
        $this->assertSame(3, $persiapan['babak_dikunci']);

        $seri = TahapBerikutnya::pemicu($persiapan, 0)['seri'];
        $this->assertTrue($seri['selesai']);
        $this->assertSame('3 dari 3 babak sudah dikunci.', $seri['keadaan']);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        $this->assertSame('dari 3 babak', trim((string) $xpath->query('//*[@data-persiapan="babak_dikunci"]//*[@data-keterangan]')->item(0)?->textContent));
    }

    public function testHeatTidakMemintaMembagiBabakGabungan(): void
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri'));

        $status = $xpath->query('//tr[@data-babak-seri="' . $this->babak['tri'] . '"]/td[@data-saring][last()]')->item(0);
        $this->assertSame(SeriLintasan::HASIL_KOMPONEN, $status?->getAttribute('data-saring'));
        $this->assertStringContainsString(SeriLintasan::HASIL_KOMPONEN, (string) $status?->textContent);

        // Langkah Isi hasil menuju halaman isian hasil babak gabungan.
        $langkah = $xpath->query('//*[@data-langkah-babak="' . $this->babak['tri'] . '"]')->item(0);
        $this->assertStringContainsString('Isi hasil', (string) $langkah?->textContent);
        $this->assertSame(site_url('admin/hasil/babak/' . $this->babak['tri']), $langkah?->getAttribute('href'));

        // Jadwal ikut komponen terakhir, bukan "Belum terjadwal".
        $jadwal = $xpath->query('//tr[@data-babak-seri="' . $this->babak['tri'] . '"]/td[@data-saring][1]')->item(0);
        $this->assertStringNotContainsString('Belum terjadwal', (string) $jadwal?->getAttribute('data-saring'));
        $this->assertStringContainsString('10 Des', (string) $jadwal?->getAttribute('data-saring'));
        $this->assertSame(1, $xpath->query('//tr[@data-babak-seri="' . $this->babak['tri'] . '"]//*[@data-ikut-komponen]')->length);

        // Hanya tiga babak komponen yang belum dibagi.
        $this->assertSame('3', trim((string) $xpath->query('//*[@data-jumlah-status="Belum dibagi"]/dd')->item(0)?->textContent));
        $this->assertStringContainsString('Bagi heat 3 babak', (string) $xpath->query('//*[@data-langkah-seri]')->item(0)?->textContent);
        $this->assertSame('1', $xpath->query('//*[@data-jumlah-hasil-komponen]')->item(0)?->getAttribute('data-jumlah-hasil-komponen'));
    }

    public function testKartuBelumDiverifikasiMenujuRekapKehadiran(): void
    {
        // Atlet Tri A Ikut, B Tidak ikut, C belum diverifikasi.
        $this->db->table('atlet')->where('id', $this->atlet['A'])->update(['ikut' => 1]);
        $this->db->table('atlet')->where('id', $this->atlet['B'])->update(['ikut' => 0]);

        $p = (new RingkasanDasbor($this->db))->persiapan();
        $this->assertSame([1, 1], [$p['atlet_ikut'], $p['atlet_tidak_ikut']]);
        $this->assertGreaterThanOrEqual(1, $p['atlet_belum']);
        $this->assertSame($p['atlet_lunas'], $p['atlet_ikut'] + $p['atlet_tidak_ikut'] + $p['atlet_belum']);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        $kartu = '//*[@data-persiapan="atlet_belum"]';
        $this->assertSame(angka($p['atlet_belum']), trim((string) $xpath->query($kartu . '//*[@data-nilai]')->item(0)?->textContent));
        $this->assertStringContainsString('Belum diverifikasi', (string) $xpath->query($kartu . '//a')->item(0)?->textContent);
        $this->assertSame(site_url('admin/daftar-ulang/rekap/atlet?ikut=belum'), $xpath->query($kartu . '//a')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/daftar-ulang/rekap/atlet?ikut=tidak'), $xpath->query('//*[@data-persiapan="atlet_tidak_ikut"]//a')->item(0)?->getAttribute('href'));
    }
}
