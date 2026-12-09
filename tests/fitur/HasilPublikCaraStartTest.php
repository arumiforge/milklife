<?php

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Istilah;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Hasil per nomor di halaman publik, PDF, dan Excel menurut cara start
 * (F15-11, K272): kolom Heat dan Lint. hanya untuk Heat dan lintasan,
 * Kelompok dan Urut untuk start bersama, Urut untuk lapangan; Final beberapa
 * heat menampilkan peringkat gabungan. Nama dan BIB karangan.
 *
 * @internal
 */
final class HasilPublikCaraStartTest extends UjiBasisData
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

    public function testStartBersamaTanpaKolomLintasan(): void
    {
        $id = $this->hasilTerbit('bersama', 6, 1);

        $halaman = $this->get('hasil/' . $id);
        $halaman->assertOK();
        $xpath  = $this->xpathDari($halaman);
        $tempat = array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('//*[@data-tabel-hasil]//*[@data-lapangan]')));
        $this->assertCount(6, $tempat);
        $this->assertMatchesRegularExpression('/^Urut \d · Tiba \d$/', $tempat[0]);
        $this->assertStringNotContainsString('Lint.', $halaman->getBody());
        $this->assertStringNotContainsString('Kelompok 1', $halaman->getBody());
        $this->assertSame(0, $xpath->query('//*[@data-peringkat-gabungan]')->length);

        // PDF = Buku Hasil satu nomor (F15-26): tanpa kolom tempat dan Heat.
        [$html, $kepala] = $this->unduhan($id);
        $this->assertStringContainsString('data-tata="bersama"', $html);
        $this->assertStringNotContainsString('Lint.', $html);
        $this->assertStringNotContainsString('>Heat</th>', $html);
        $this->assertStringNotContainsString('>Urut</th>', $html);
        $this->assertSame(['Kode', Istilah::laporan('peringkat'), 'Urutan', 'Urutan tiba', 'BIB'], array_slice($kepala, 0, 5));
    }

    public function testStartBersamaBeberapaKelompokBerperingkatGabungan(): void
    {
        $id = $this->hasilTerbit('bersama', 6, 2);

        $halaman = $this->get('hasil/' . $id);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//*[@data-peringkat-gabungan][contains(., "2 kelompok")]')->length);
        $this->assertMatchesRegularExpression('/^Kelompok \d · Urut \d · Tiba \d$/', trim((string) $xpath->query('//*[@data-lapangan]')->item(0)?->textContent));
        $this->assertStringNotContainsString('Lint.', $halaman->getBody());

        [$html, $kepala] = $this->unduhan($id);
        $this->assertStringContainsString('<h4 data-heat>' . Istilah::laporan('kelompok_start') . ' 2', $html);
        $this->assertStringContainsString(Istilah::laporan('hasil_gabungan'), $html);
        // Peringkat di kelompok sesudah Kelompok (F17-07, K336).
        $this->assertSame(['Kode', Istilah::laporan('peringkat'), 'Kelompok', Istilah::laporan('peringkat') . ' di kelompok', 'Urutan', 'Urutan tiba'], array_slice($kepala, 0, 6));
    }

    public function testLapanganHanyaUrut(): void
    {
        $id = $this->hasilTerbit('lapangan', 4, 1);

        $halaman = $this->get('hasil/' . $id);
        $this->assertMatchesRegularExpression('/^Urut \d · Tiba \d$/', trim((string) $this->xpathDari($halaman)->query('//*[@data-lapangan]')->item(0)?->textContent));

        // Tanpa prestasi belum ada yang dicetak, seperti Buku Hasil.
        [$html, $kepala] = $this->unduhan($id);
        $this->assertStringContainsString(BukuHasil::KOSONG_NOMOR, $html);
        $this->assertStringNotContainsString('>Heat</th>', $html);
        $this->assertSame(['Kode', Istilah::laporan('peringkat'), 'Urutan', 'Urutan tiba'], array_slice($kepala, 0, 4));
    }

    public function testFinalBeberapaHeatPeringkatGabungan(): void
    {
        $id = $this->hasilTerbit('lintasan', 10, 2);

        $halaman = $this->get('hasil/' . $id);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//*[@data-peringkat-gabungan][contains(., "2 heat")]')->length);
        $this->assertMatchesRegularExpression('/^Heat \d · Lint\. \d · Tiba \d$/', trim((string) $xpath->query('//*[@data-lapangan]')->item(0)?->textContent));
        // Urut peringkat gabungan isian juri, bukan per heat.
        $this->assertSame(['1', '2', '3'], array_map(static fn (DOMNode $n): string => trim($n->textContent), array_slice(iterator_to_array($xpath->query('//*[@data-tabel-hasil]//tbody/tr/td[1]')), 0, 3)));

        [$html, $kepala] = $this->unduhan($id);
        $this->assertStringContainsString('<h4 data-heat>Heat 2', $html);
        $this->assertStringNotContainsString('>Lint.</th>', $html);
        $this->assertStringContainsString(Istilah::laporan('hasil_gabungan'), $html);
        $this->assertStringContainsString('Hasil – Final – ', $html);
        $this->assertStringNotContainsString('Final (Final)', $html);
        $this->assertStringNotContainsString('Jenis hasil', $html);
        $this->assertSame(['Kode', Istilah::laporan('peringkat'), 'Heat', Istilah::laporan('peringkat') . ' di heat', 'Lintasan', 'Urutan tiba'], array_slice($kepala, 0, 6));
    }

    /**
     * Istilah diterapkan (F15-13, K273): dengan paket Internasional halaman
     * hasil, PDF, Excel, dan klasemen memakai COMP, Team, Rank, Lane, Boys,
     * Finals, dan seterusnya; dengan paket Indonesia tampilannya seperti
     * sebelum menu Istilah ada (Per., BIB, Sekolah, Lint., Juara I).
     */
    public function testPaketIstilahDiterapkanDiHasilDanKlasemen(): void
    {
        $id = $this->hasilTerbit('lintasan', 10, 2);
        Istilah::pakaiPaket('internasional');

        $halaman = $this->get('hasil/' . $id);
        $body    = $halaman->getBody();
        // Isi teks sel, bukan HTML mentah: titik tengah bisa ditulis "·" atau "&middot;".
        $this->assertMatchesRegularExpression('/^Heat \d · Lane \d · Tiba \d$/', trim((string) $this->xpathDari($halaman)->query('//*[@data-lapangan]')->item(0)?->textContent));
        $this->assertStringContainsString('Lari 60 m Boys', $body);
        foreach (['>Rank</th>', '>COMP</th>', '>Team</th>', '>Mark</th>'] as $teks) {
            $this->assertStringContainsString($teks, $body);
        }
        $this->assertStringNotContainsString('>Per.</th>', $body);
        $this->assertStringNotContainsString('Lint.', $body);

        [$html, $kepala] = $this->unduhan($id);
        foreach (['>Rank</th>', '>COMP</th>', '>Team</th>', '>Time</th>', 'Hasil – Finals – ', 'KU 10 Boys Lari 60 m'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertSame(['Kode', 'Rank', 'Heat', 'Rank di heat', 'Lane', 'Urutan tiba', 'COMP', 'Nama', 'Team', 'Mark (Waktu)'], array_slice($kepala, 0, 10));

        $klasemen = $this->get('hasil/klasemen')->getBody();
        foreach (['>Rank</th>', '>Team</th>', '>Gold</th>', '>Silver</th>', '>Bronze</th>', 'Overall Champion I'] as $teks) {
            $this->assertStringContainsString($teks, $klasemen);
        }

        Istilah::pakaiPaket('indonesia');

        $halaman = $this->get('hasil/' . $id);
        $body    = $halaman->getBody();
        $this->assertMatchesRegularExpression('/^Heat \d · Lint\. \d · Tiba \d$/', trim((string) $this->xpathDari($halaman)->query('//*[@data-lapangan]')->item(0)?->textContent));
        foreach (['>Per.</th>', '>BIB</th>', '>Sekolah</th>', '>Prestasi</th>', 'Lari 60 m putra'] as $teks) {
            $this->assertStringContainsString($teks, $body);
        }

        [$html, $kepala] = $this->unduhan($id);
        foreach (['>Peringkat</th>', '>BIB</th>', '>Waktu</th>', 'Hasil – Final – '] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringNotContainsString('Final (Final)', $html);
        $this->assertSame(['Kode', 'Peringkat', 'Heat', 'Peringkat di heat', 'Lintasan', 'Urutan tiba', 'BIB', 'Nama', 'Sekolah', 'Prestasi (Waktu)'], array_slice($kepala, 0, 10));

        $klasemen = $this->get('hasil/klasemen')->getBody();
        foreach (['>Per.</th>', '<span class="sr-only">Juara </span>I</th>', 'Juara umum I'] as $teks) {
            $this->assertStringContainsString($teks, $klasemen);
        }
    }

    /**
     * Final Lari 60 m putra bercara start `$cara`, dibagi `$kelompok`, diisi
     * peringkat gabungan 1…n (bergantian antarheat), lalu terbit.
     *
     * @return int id nomor
     */
    private function hasilTerbit(string $cara, int $jumlah, int $kelompok): int
    {
        $id = $this->idInduk['lari60putra'];
        $this->db->table('nomor_lomba')->where('id', $id)->update(['cara_start' => $cara]);
        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => array_map(fn (int $i): array => $this->atletPanel(['nomor_dada' => sprintf('5%03d', $i)]), range(1, $jumlah))]);
        $hasil = new HasilLomba();
        $babak = $hasil->tambahBabak($id, 'Final', true, 'kosong')['id'];
        $this->db->table('babak')->where('id', $babak)->update(['nomor_acara' => 140]);
        $seri = new SeriLintasan();
        $this->assertArrayNotHasKey('galat', $seri->bagiOtomatis($babak, $kelompok > 1 ? ['jumlah_seri' => $kelompok] : []));

        $peserta = $seri->peserta($seri->babak($babak));
        // Peringkat gabungan: urut lintasan lalu heat, jadi heat bergantian.
        usort($peserta, static fn (array $a, array $b): int => [$a['lintasan'], $a['seri']] <=> [$b['lintasan'], $b['seri']]);
        $isian = [];

        foreach ($peserta as $i => $p) {
            $isian[$p['id']] = ['prestasi' => $cara === 'lapangan' ? '' : number_format(12 + $i / 10, 2, ',', ''), 'keterangan' => '', 'peringkat' => (string) ($i + 1), 'urutan_tiba' => (string) min(9, $i + 1), 'lintasan' => (string) $p['lintasan']];
        }

        $this->assertSame([], $hasil->simpanHasil($babak, $isian));
        $hasil->terbitkan($id, true);

        return $id;
    }

    /**
     * HTML PDF dan baris kepala Excel hasil nomor itu.
     *
     * @return array{0: string, 1: list<string|null>}
     */
    private function unduhan(int $id): array
    {
        $hasil   = new HasilLomba();
        $nomor   = $hasil->nomor($id);
        $unduhan = new UnduhanHasil($nomor, $hasil->semuaBabak($nomor));

        return [$unduhan->html(), $unduhan->excel()->lembar()->getSheet(0)->toArray()[0]];
    }
}
