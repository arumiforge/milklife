<?php

use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Istilah;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Daftar start publik, PDF, Excel, dan flyer menurut cara start (F15-11,
 * K272): Heat dan lintasan tidak berubah; Start bersama satu daftar (atau
 * per kelompok) tanpa lintasan; Lapangan satu daftar urutan tampil; Final
 * beberapa heat bercatatan peringkat gabungan. Nama dan BIB karangan.
 * Istilah paket Internasional (F15-13): daftar heat publik, PDF, Excel, dan
 * Jadwal memakai COMP, Team, Lane, dan seterusnya.
 *
 * @internal
 */
final class SeriPublikCaraStartTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        setting('HalamanDepan.tampil_seri', true);
        Services::resetSingle('throttler');
        service('cache')->clean();
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testStartBersamaSatuDaftarTanpaLintasan(): void
    {
        $babak = $this->finalDenganAtlet('bersama', 12);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak);
        $this->assertNull($seri->kunci($babak, true));

        $halaman = $this->get('jadwal/' . $babak);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//*[@data-daftar-seri]/section[@data-seri]')->length, 'Satu daftar tanpa heat.');
        $this->assertSame(12, $xpath->query('//*[@data-daftar-seri]//li[@data-peserta]')->length);
        $this->assertSame('Start bersama', trim((string) $xpath->query('//*[@data-judul-cara-start="bersama"]')->item(0)?->textContent));
        $this->assertStringContainsString('Urutan start', (string) $xpath->query('//*[@data-daftar-seri]/section/h3')->item(0)?->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-daftar-seri]//span[@class="sr-only"][.="lintasan"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-peringkat-gabungan]')->length);
        $this->assertStringContainsString('<title>Daftar start', $halaman->getBody());
        $this->assertStringNotContainsString('Heat 1', $halaman->getBody());
        $this->assertSame(1, $xpath->query('//*[@data-bagan-babak="' . $babak . '"]//p[contains(., "Urutan start")]')->length);

        // PDF: kepala DAFTAR START, kolom Urut, tanpa Lintasan.
        $daftar = $seri->untukUnduhan([$babak]);
        $html   = (new UnduhanSeri('Lari 1000 m', $daftar))->html();
        $this->assertStringContainsString(UnduhanSeri::DAFTAR_START, $html);
        $this->assertStringContainsString('Urutan start (12 atlet)', $html);
        $this->assertStringContainsString('>Urut</th>', $html);
        $this->assertStringContainsString('Start bersama, tanpa lintasan', $html);
        $this->assertStringNotContainsString('Lintasan</th>', $html);
        $this->assertStringNotContainsString('Heat 1', $html);
        $this->assertStringNotContainsString('Q berarti', $html, 'Tanda Q hanya untuk Heat dan lintasan.');
        $this->assertStringNotContainsString('Q berarti', $halaman->getBody());
        $this->assertStringStartsWith('%PDF', (new UnduhanSeri('Lari 1000 m', $daftar))->pdf());

        // Excel: tanpa kolom Heat dan Lintasan.
        $lembar = (new UnduhanSeri('Lari 1000 m', $daftar))->excel()->lembar()->getSheet(0)->toArray();
        $this->assertSame(['Kode', 'Nomor', 'Babak', 'Jadwal', 'Urutan', Istilah::laporan('bib'), 'Nama/Regu', 'Anggota', Istilah::laporan('sekolah'), Istilah::laporan('prestasi')], $lembar[0]);
        $this->assertSame(['1', '2'], [(string) $lembar[1][4], (string) $lembar[2][4]]);

        // Flyer: satu daftar (12 atlet = dua gambar), bukan per heat.
        $this->assertSame(['_Daftar_1.jpg', '_Daftar_2.jpg'], array_map(static fn (string $n): string => substr($n, -13), $this->namaZip((new UnduhanFlyer())->heat($babak)->isi)));
    }

    public function testStartBersamaBeberapaKelompokBerperingkatGabungan(): void
    {
        $babak = $this->finalDenganAtlet('bersama', 10);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak, ['jumlah_seri' => 2]);
        $seri->kunci($babak, true);

        $xpath = $this->xpathDari($this->get('jadwal/' . $babak));
        $this->assertSame(2, $xpath->query('//*[@data-daftar-seri]/section[@data-seri]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-daftar-seri]/section[@data-seri="2"]/h3[contains(., "Kelompok 2")]')->length);
        // Penjelasan "Babak ini dibagi …" tidak ditulis (halaman publik cukup judul); label singkat di bagan tetap.
        $this->assertSame(0, $xpath->query('//main//p[@data-peringkat-gabungan][contains(., "2 kelompok")]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-bagan-babak="' . $babak . '"]//*[@data-peringkat-gabungan]')->length);

        $daftar = $seri->untukUnduhan([$babak]);
        $html   = (new UnduhanSeri('Lari 1000 m', $daftar))->html();
        $this->assertStringContainsString('Kelompok 2 (5 atlet)', $html);
        $this->assertStringContainsString('Peringkat gabungan semua kelompok', $html);
        $this->assertStringNotContainsString('Lintasan</th>', $html);

        $lembar = (new UnduhanSeri('Lari 1000 m', $daftar))->excel()->lembar()->getSheet(0)->toArray();
        $this->assertSame(['Kode', 'Nomor', 'Babak', 'Jadwal', 'Kelompok', 'Urutan', Istilah::laporan('bib'), 'Nama/Regu', 'Anggota', Istilah::laporan('sekolah'), Istilah::laporan('prestasi')], $lembar[0]);

        $flyer = (new UnduhanFlyer())->heat($babak);
        $this->assertStringContainsString('Kelompok1', implode(' ', $this->namaZip($flyer->isi)));
    }

    public function testLapanganSatuDaftarUrutanTampil(): void
    {
        $babak = $this->finalDenganAtlet('lapangan', 6);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak);
        $seri->kunci($babak, true);

        $xpath = $this->xpathDari($this->get('jadwal/' . $babak));
        $this->assertSame(1, $xpath->query('//*[@data-daftar-seri]/section[@data-seri]')->length);
        $this->assertSame('Urutan tampil', trim((string) $xpath->query('//*[@data-judul-cara-start="lapangan"]')->item(0)?->textContent));

        $daftar = $seri->untukUnduhan([$babak]);
        $html   = (new UnduhanSeri('Lari 60 m', $daftar))->html();
        $this->assertStringContainsString('Urutan tampil (6 atlet)', $html);
        $this->assertStringContainsString('Lapangan, tanpa lintasan', $html);
        $lembar = (new UnduhanSeri('Lari 60 m', $daftar))->excel()->lembar()->getSheet(0)->toArray();
        $this->assertNotContains('Heat', $lembar[0]);
        $this->assertNotContains('Lintasan', $lembar[0]);
    }

    public function testHeatDanLintasanTidakBerubahDanFinalBeberapaHeatBergabung(): void
    {
        $babak = $this->finalDenganAtlet('lintasan', 10);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak, ['jumlah_seri' => 2]);
        $seri->kunci($babak, true);

        $halaman = $this->get('jadwal/' . $babak);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame('Heat dan lintasan', trim((string) $xpath->query('//*[@data-judul-cara-start="lintasan"]')->item(0)?->textContent));
        $this->assertSame(1, $xpath->query('//*[@data-daftar-seri]/section[@data-seri="1"]/h3[contains(., "Heat 1")]')->length);
        $this->assertGreaterThan(0, $xpath->query('//*[@data-daftar-seri]//span[@class="sr-only"][.="lintasan"]')->length);
        $this->assertSame(0, $xpath->query('//main//p[@data-peringkat-gabungan][contains(., "2 heat")]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-bagan-babak="' . $babak . '"]//*[@data-peringkat-gabungan]')->length);
        $this->assertStringContainsString('<title>Daftar heat', $halaman->getBody());

        $daftar = $seri->untukUnduhan([$babak]);
        $html   = (new UnduhanSeri('Lari 60 m', $daftar))->html();
        $this->assertStringContainsString(UnduhanSeri::HEAT, $html);
        $this->assertStringContainsString('Heat 2 (5 atlet)', $html);
        $this->assertStringContainsString('>Lint.</th>', $html);
        $this->assertStringContainsString('Peringkat gabungan semua heat', $html);
        // Legenda Q hanya bila Q tampil di tabel; daftar heat PDF tidak menandai Q (K298).
        $this->assertStringNotContainsString('Q berarti', $html);
        // Halaman publik cukup judul: arti Q tidak ditulis di halaman babak.
        $this->assertStringNotContainsString('berarti lolos', $halaman->getBody());

        $lembar = (new UnduhanSeri('Lari 60 m', $daftar))->excel()->lembar()->getSheet(0)->toArray();
        $this->assertSame([Istilah::laporan('heat'), Istilah::laporan('lintasan')], [$lembar[0][4], $lembar[0][5]]);

        $this->assertSame(['_Heat1.jpg', '_Heat2.jpg'], array_map(static fn (string $n): string => substr($n, -10), $this->namaZip((new UnduhanFlyer())->heat($babak)->isi)));
    }

    public function testPaketInternasionalDiDaftarHeatPdfExcelDanJadwal(): void
    {
        $babak = $this->finalDenganAtlet('lintasan', 10);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak, ['jumlah_seri' => 2]);
        $seri->kunci($babak, true);
        (new JadwalPertandingan())->simpan($babak, ['tanggal' => '2099-12-09', 'jam_mulai' => '08:00', 'lokasi' => '']);
        setting('HalamanDepan.tampil_jadwal', true);

        // Paket Indonesia: tampilan seperti sebelum F15-13.
        Istilah::pakaiPaket('indonesia');
        $halaman = $this->get('jadwal/' . $babak);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame('Heat dan lintasan', trim((string) $xpath->query('//*[@data-judul-cara-start="lintasan"]')->item(0)?->textContent));
        $this->assertStringContainsString('BIB 3001', $halaman->getBody());
        $this->assertStringContainsString('Lari 60 m putra KU 10 Final', $halaman->getBody());
        $html = (new UnduhanSeri('Lari 60 m', $seri->untukUnduhan([$babak])))->html();
        $this->assertStringContainsString('HEAT DAN LINTASAN', $html);
        $this->assertStringContainsString('>Lint.</th>', $html);
        $this->assertStringContainsString('>BIB</th>', $html);

        // Paket Internasional: COMP, Team, Lane, Mark, Boys, AG, Finals.
        Istilah::pakaiPaket('internasional');
        $halaman = $this->get('jadwal/' . $babak);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $body  = $halaman->getBody();
        $this->assertSame('Heat dan lane', trim((string) $xpath->query('//*[@data-judul-cara-start="lintasan"]')->item(0)?->textContent));
        $this->assertStringContainsString('COMP 3001', $body);
        $this->assertStringNotContainsString('BIB 3001', $body);
        $this->assertStringContainsString('Lari 60 m Boys AG 10 Finals', $body);
        $this->assertGreaterThan(0, $xpath->query('//*[@data-daftar-seri]//span[@class="sr-only"][.="lane"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-bagan-babak="' . $babak . '"]//h3[contains(., "Finals")]')->length);

        $daftar = $seri->untukUnduhan([$babak]);
        $html   = (new UnduhanSeri('Lari 60 m', $daftar))->html();
        $this->assertStringContainsString('HEAT DAN LANE', $html);
        foreach (['>Lane</th>', '>COMP</th>', '>Team</th>', 'Lari 60 m Boys – AG 10 · Finals', 'Peringkat gabungan semua heat'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringNotContainsString('>Mark</th>', $html, 'Prestasi yang kosong di semua baris tidak ditampilkan (K298).');
        $this->assertStringNotContainsString('>BIB</th>', $html);
        $this->assertStringNotContainsString('Sekolah</th>', $html);

        $lembar = (new UnduhanSeri('Lari 60 m', $daftar))->excel()->lembar()->getSheet(0)->toArray();
        $this->assertSame(['Kode', 'Nomor', 'Babak', 'Jadwal', 'Heat', 'Lane', 'COMP', 'Nama/Regu', 'Anggota', 'Team', 'Mark'], $lembar[0]);
        $this->assertSame(['Lari 60 m Boys – AG 10', 'Finals'], [$lembar[1][1], $lembar[1][2]]);

        // Jadwal publik dan PDF jadwal: kolom dan isi putra/putri, KU, dan babak.
        $jadwal = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari('2099-12-09')));
        $kepala = array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($jadwal->query('//table[@data-tabel-jadwal]//thead//th')));
        $this->assertContains('Boys/Girls', $kepala);
        $this->assertContains('AG', $kepala);
        $this->assertStringContainsString('Boys · AG 10 · Finals', (string) $jadwal->query('//*[@data-daftar-kartu-jadwal]//li[@data-babak="' . $babak . '"]')->item(0)?->textContent);
        $pdf = UnduhanJadwal::untukHari('2099-12-09')?->html() ?? '';
        $this->assertStringContainsString('>Boys/Girls</th>', $pdf);
        $this->assertStringContainsString('>AG</th>', $pdf);
        $this->assertStringContainsString('<td>Finals', $pdf);
    }

    /**
     * Final Lari 60 m putra dengan cara start tertentu dan `$jumlah` atlet
     * Lunas ber-BIB karangan.
     */
    private function finalDenganAtlet(string $cara, int $jumlah): int
    {
        $id = $this->idInduk['lari60putra'];
        $this->db->table('nomor_lomba')->where('id', $id)->update(['cara_start' => $cara]);
        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => array_map(fn (int $i): array => $this->atletPanel(['nomor_dada' => sprintf('3%03d', $i)]), range(1, $jumlah))]);
        $babak = (new HasilLomba())->tambahBabak($id, 'Final', true, 'kosong')['id'];
        $this->db->table('babak')->where('id', $babak)->update(['nomor_acara' => 117]);

        return $babak;
    }

    /**
     * @return list<string> nama berkas di ZIP
     */
    private function namaZip(string $isi): array
    {
        $berkas = tempnam(sys_get_temp_dir(), 'flyer-uji-');
        file_put_contents($berkas, $isi);
        $arsip = new ZipArchive();
        $this->assertTrue($arsip->open($berkas));
        $nama = [];

        for ($i = 0; $i < $arsip->numFiles; $i++) {
            $nama[] = (string) $arsip->getNameIndex($i);
        }

        $arsip->close();
        unlink($berkas);

        return $nama;
    }
}
