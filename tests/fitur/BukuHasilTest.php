<?php

use App\Libraries\HariLomba\PengaturanBuku;
use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Istilah;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Unggahan;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Buku Hasil (F15-15, K274, K294): hanya babak terbit, daftar isi dengan Hal.
 * yang tepat dan tanda "belum terbit", isi urut per nomor menurut Cara start
 * (heat lalu gabungan dengan Q/q dan angin, start bersama, lapangan dengan
 * seri percobaan dan angin per lompatan, Lompat Tinggi O/X/P, regu dengan
 * anggota, Trilomba per komponen), perolehan medali per KU, tanda tangan
 * gambar atau kosong, tembolok, dan tombol panel. Semua nama dan NISN
 * karangan.
 *
 * @internal
 */
final class BukuHasilTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const RABU  = '2026-12-09';
    private const KAMIS = '2026-12-10';

    private const SEKOLAH_PANJANG = 'SD NEGERI KARANGAN LAIN DI UJUNG JALAN YANG SANGAT PANJANG SEKALI';

    /**
     * @var array<string, int> id babak
     */
    private array $babak = [];

    /**
     * @var array<string, int> id atlet
     */
    private array $atlet = [];

    private string $folder = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->folder = WRITEPATH . 'uji-buku-hasil-' . bin2hex(random_bytes(4));
        mkdir($this->folder . '/buku', 0755, true);
        Unggahan::gantiFolderDasar($this->folder);
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        Unggahan::gantiFolderDasar(null);
        helper('filesystem');
        delete_files($this->folder, true);
        @rmdir($this->folder);
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testHanyaBabakTerbitDanUrutPerNomor(): void
    {
        $this->siapkanHasil();
        $data  = (new BukuHasil())->data();
        $event = array_column($data['event'], null, 'kunci');

        // Urut per KU lalu urutan nomor, bukan urut jam; nomor event tetap.
        $this->assertSame(
            ['KU 10 Putra Lari 60 m', 'KU 10 Putri Lari 60 m', 'KU 10 Putra Lompat Jauh', 'KU 10 Putra Lompat Tinggi', "KU 10 Putra Kanga's Escape", 'KU 12 Putra Trilomba', 'KU 15 Putri Lari 80 m'],
            array_column($data['event'], 'judul'),
        );
        $this->assertSame([self::RABU, self::KAMIS], $data['hari']);

        // Penyisihan lalu Final dalam satu nomor, judul dengan hari dan kode.
        $lari = $event['nomor-' . $this->idInduk['lari60putra']];
        $this->assertSame(['Hasil – Penyisihan – Rabu 09/12/26 – Kode 101', 'Hasil – Final – Kamis 10/12/26 – Kode 105'], array_column($lari['babak'], 'judul'));
        $this->assertSame([], $lari['belum']);

        // Nomor yang belum terbit tidak dicetak, ditandai di daftar isi.
        $belum = $event['nomor-' . $this->idInduk['lari80putri']];
        $this->assertSame([], $belum['babak']);
        $this->assertSame(['Final'], $belum['belum']);

        // Satu hari: hanya babak di hari itu; nomor event tetap sama.
        $kamis = (new BukuHasil())->data(self::KAMIS);
        $lariKamis = array_column($kamis['event'], null, 'kunci')['nomor-' . $this->idInduk['lari60putra']];
        $this->assertSame(['Hasil – Final – Kamis 10/12/26 – Kode 105'], array_column($lariKamis['babak'], 'judul'));
        $this->assertSame($lari['no'], $lariKamis['no']);
        $this->assertArrayNotHasKey('nomor-' . $this->idInduk['lari60putri'], array_column($kamis['event'], null, 'kunci'));
    }

    public function testHeatGabunganTandaLolosDanAngin(): void
    {
        $this->siapkanHasil();
        $event = array_column((new BukuHasil())->data()['event'], null, 'kunci');
        [$penyisihan, $final] = $event['nomor-' . $this->idInduk['lari60putra']]['babak'];

        // Dua heat: PL urut isian juri per heat, angin per heat, lalu gabungan.
        $this->assertSame('lintasan', $penyisihan['tata']);
        $this->assertSame(['Heat 1', 'Heat 2'], array_column($penyisihan['heat'], 'judul'));
        $this->assertSame(['+1.2', '-0.5'], array_column($penyisihan['heat'], 'angin'));
        $this->assertSame([1, 2, 3], array_column($penyisihan['heat'][0]['baris'], 'pl'));
        $this->assertSame([1, 2, null], array_column($penyisihan['heat'][1]['baris'], 'pl'));
        // 2 terbaik tiap heat Q, satu lagi lolos karena prestasi q.
        $this->assertSame(['Q', 'Q', 'q'], array_column($penyisihan['heat'][0]['baris'], 'tanda'));
        $this->assertSame(['Q', 'Q', ''], array_column($penyisihan['heat'][1]['baris'], 'tanda'));
        $this->assertSame(Istilah::laporan('aturan_lolos', ['n' => 2, 'm' => 1]), $penyisihan['aturan']);
        $this->assertSame([1, 2, 3, 4, 5, null], array_column($penyisihan['baris'], 'pl'));
        $this->assertSame(['9.87', '10.01', '10.20', '10.35', '10.50', 'DNS'], array_column($penyisihan['baris'], 'prestasi'));
        $this->assertSame('17', $penyisihan['baris'][0]['yr']);
        $this->assertFalse($penyisihan['baris'][0]['juara']);

        $html = $this->htmlBabak($penyisihan);
        $this->assertStringContainsString('Heat 1&nbsp;&nbsp; Angin: +1.2', $html);
        $this->assertStringContainsString('Peringkat gabungan semua heat', $html);
        $this->assertStringContainsString('data-aturan-lolos', $html);
        // Judul kolom bawaan sistem gaya Internasional (K295), lebar kolom mengikuti labelnya.
        $this->assertStringContainsString('>YR</th>', $html);
        $this->assertStringContainsString('>RANK</th>', $html);
        $this->assertStringContainsString('>Time</th>', $html);
        $this->assertStringContainsString('<th width="' . BukuHasil::lebarKolom('RANK', 10) . 'mm">RANK</th>', $html);
        $this->assertStringNotContainsString('Lintasan', $html);
        $this->assertStringNotContainsString('data-rekor', $html, 'Tabel tanpa rekor tanpa kolom CR.');

        // Final satu heat: satu tabel, juara 1–3 tebal, angin, tanpa Q.
        $this->assertSame([], $final['heat']);
        $this->assertSame('+0.8', $final['angin']);
        $this->assertSame([true, true, true, false, false], array_column($final['baris'], 'juara'));
        $this->assertSame('', $final['aturan']);
        $htmlFinal = $this->htmlBabak($final);
        $this->assertSame(3, substr_count($htmlFinal, 'class="juara"'));
        // CR di kolom sendiri tanpa judul (K295); prestasi rata kiri; angin di atas tabel seperti heat.
        $this->assertSame(['CR', '', '', '', ''], array_column($final['baris'], 'rekor'));
        $this->assertSame('9.80', $final['baris'][0]['prestasi']);
        $this->assertMatchesRegularExpression('/<td>9\.80<\/td>\s*<td data-rekor>CR<\/td>/', $htmlFinal);
        $this->assertSame(5, substr_count($htmlFinal, 'data-rekor'));
        $this->assertStringContainsString('<th width="9mm"></th>', $htmlFinal);
        $this->assertStringNotContainsString('class="kanan"', $htmlFinal);
        $this->assertLessThan(strpos($htmlFinal, 'data-tabel-hasil'), strpos($htmlFinal, 'data-angin>Angin: +0.8<'));

        // Start bersama: satu daftar tanpa angin dan tanpa Q; sekolah utuh.
        $putri = $event['nomor-' . $this->idInduk['lari60putri']]['babak'][0];
        $this->assertSame('bersama', $putri['tata']);
        $this->assertSame([], $putri['heat']);
        $this->assertSame('', $putri['angin']);
        $this->assertStringContainsString(self::SEKOLAH_PANJANG, $this->htmlBabak($putri));
    }

    public function testLapanganTinggiReguDanTrilomba(): void
    {
        $this->siapkanHasil();
        $event = array_column((new BukuHasil())->data()['event'], null, 'kunci');

        // Lapangan: prestasi bersatuan m, NM tanpa peringkat, seri percobaan dengan angin.
        $lj = $event['nomor-' . $this->idInduk['frog']]['babak'][0];
        $this->assertSame('lapangan', $lj['tata']);
        // Prestasi terbaik Final pertama menjadi rekor kejuaraan (CR).
        $this->assertSame(['3.50m', '3.10m', 'NM'], array_column($lj['baris'], 'prestasi'));
        $this->assertSame(['CR', '', ''], array_column($lj['baris'], 'rekor'));
        $this->assertSame([1, 2, null], array_column($lj['baris'], 'pl'));
        $this->assertSame(3, $lj['percobaan']);
        $this->assertSame(['3.45', 'X', '3.50'], $lj['baris'][0]['percobaan']);
        $html = $this->htmlBabak($lj);
        $this->assertStringContainsString('Seri percobaan', $html);
        $this->assertStringContainsString('data-angin-lompatan>+1.0<', $html);
        $this->assertStringContainsString('>Distance</th>', $html);

        // Lompat Tinggi: tabel ketinggian O/X/P.
        $tinggi = $event['nomor-' . $this->idInduk['turbo']]['babak'][0];
        $this->assertSame('tinggi', $tinggi['tata']);
        $this->assertSame([100, 105, 110], $tinggi['ketinggian']);
        $html = $this->htmlBabak($tinggi);
        $this->assertStringContainsString('Ketinggian (cm)', $html);
        // Lompat Tinggi berjudul Tinggi, bukan Jarak (K295).
        $this->assertStringContainsString('>Height</th>', $html);
        $this->assertStringNotContainsString('Distance', $html);
        $this->assertMatchesRegularExpression('/>100<.*>105<.*>110<.*>O<.*>XO<.*>XXX</s', $html);

        // Regu: sekolah + regu, anggota "1) Nama YR" dua per baris (inti saja).
        $kanga = $event['nomor-' . $this->idInduk['kanga']]['babak'][0];
        $this->assertTrue($kanga['beregu']);
        $this->assertSame('SD KARANGAN MAJU – Regu A', $kanga['baris'][0]['nama']);
        $this->assertCount(4, $kanga['baris'][0]['anggota']);
        $html = $this->htmlBabak($kanga);
        $this->assertStringContainsString('1) Kanga Maju 1 17', $html);
        $this->assertStringNotContainsString('Kanga Maju 5', $html, 'Cadangan tidak ikut dicetak.');
        $this->assertMatchesRegularExpression('/<tr>\s*<td width="50%">1\) Kanga Maju 1 17<\/td>\s*<td width="50%">2\) Kanga Maju 2 17<\/td>\s*<\/tr>/', $html);
        $this->assertStringContainsString(self::SEKOLAH_PANJANG . ' – Regu A', $html);

        // Trilomba: per komponen dengan poin (kode jadwal komponen), lalu rekap juara.
        $tri = $event['nomor-' . $this->idInduk['lari60putraKu12']]['babak'][0];
        $this->assertSame('multi', $tri['tata']);
        $this->assertSame(['Lari 60 m', 'Lompat Jauh'], array_column($tri['komponen'], 'nama'));
        $this->assertSame([120, null], array_column($tri['komponen'], 'kode'));
        $this->assertSame([600, 450], array_column($tri['komponen'][0]['baris'], 'poin'));
        $this->assertSame(['9.10', '9.40'], array_column($tri['komponen'][0]['baris'], 'nilai'));
        $this->assertSame('Lari 60 m 9.10 (600) · Lompat Jauh 3.20m (400)', $tri['baris'][0]['rincian_teks']);
        $html = $this->htmlBabak($tri);
        $this->assertStringContainsString('#1 Lari 60 m – Kode 120', $html);
        $this->assertStringContainsString('Hasil juara', $html);
        $this->assertStringContainsString('data-rincian', $html);
    }

    public function testMedaliPerKuDanTandaTangan(): void
    {
        $this->siapkanHasil();
        $data = (new BukuHasil())->data();

        $this->assertSame(['KU 10', 'KU 12'], array_column($data['medali'], 'label'));
        $ku10 = $data['medali'][0]['baris'];
        $this->assertSame('SD KARANGAN MAJU', $ku10[0]['sekolah']);
        $this->assertSame(1, $ku10[0]['peringkat']);
        $lain = array_column($ku10, null, 'sekolah')[self::SEKOLAH_PANJANG];
        $this->assertSame([1, 1, 0], [$lain['emas'], $lain['perak'], $lain['perunggu']]);
        $html = view('hasil/buku_hasil_pdf/_medali', ['medali' => $data['medali']]);
        $this->assertStringContainsString('Emas', $html);
        $this->assertStringContainsString('Perunggu', $html);
        $this->assertStringContainsString('KU 12</h4>', $html);

        // Tanpa penanda tangan: satu Technical Delegate dengan ruang kosong.
        $ttd = view('hasil/buku_hasil_pdf/_ttd', ['kotaTanggal' => BukuHasil::kotaTanggal($data['hari']), 'penanda' => BukuHasil::penandaTangan()]);
        $this->assertStringContainsString('Technical Delegate', $ttd);
        $this->assertStringContainsString('data-ttd-kosong', $ttd);
        $this->assertStringContainsString('Mengetahui,', $ttd);
        $this->assertStringContainsString('10 Desember 2026', $ttd);

        // Dua penanda tangan, satu dengan gambar tanda tangan.
        $gambar = str_repeat('b', 32) . '.png';
        file_put_contents($this->folder . '/buku/' . $gambar, self::gambarPanel(300, 120));
        setting('Buku.kota', 'Kudus');
        setting('Buku.ttd1_jabatan', 'Technical Delegate I');
        setting('Buku.ttd1_nama', 'Penanda Karangan Satu');
        setting('Buku.ttd1_gambar', 'unggahan/buku/' . $gambar);
        setting('Buku.ttd2_jabatan', 'Technical Delegate II');
        setting('Buku.ttd2_nama', 'Penanda Karangan Dua');

        $ttd = view('hasil/buku_hasil_pdf/_ttd', ['kotaTanggal' => BukuHasil::kotaTanggal($data['hari']), 'penanda' => BukuHasil::penandaTangan()]);
        $this->assertSame(2, substr_count($ttd, 'data-penanda-tangan'));
        $this->assertSame(1, substr_count($ttd, 'data-gambar-ttd'));
        $this->assertSame(1, substr_count($ttd, 'data-ttd-kosong'));
        $this->assertStringContainsString('Kudus, 10 Desember 2026', $ttd);
        $this->assertStringContainsString('Penanda Karangan Dua', $ttd);

        // PDF dengan gambar tanda tangan tetap terbentuk, penutup ada di daftar isi.
        $buku = BukuHasil::pdf($data, 'f4');
        $teks = $this->teksPdf($buku['pdf']);
        $akhir = $teks[$buku['halaman'][BukuHasil::KUNCI_MEDALI] - 1] . ($teks[count($teks) - 1] ?? '');
        $this->assertStringContainsString('PEROLEHAN MEDALI', $akhir);
        $this->assertStringContainsString('Penanda Karangan Satu', $teks[count($teks) - 1]);
    }

    public function testPdfDaftarIsiHalKopDanKaki(): void
    {
        $this->siapkanHasil();
        $data = (new BukuHasil())->data();
        $buku = BukuHasil::pdf($data, 'a4');
        $teks = $this->teksPdf($buku['pdf']);
        $hal  = $buku['halaman'];

        $this->assertStringStartsWith('%PDF', $buku['pdf']);
        // Halaman 1 daftar isi; isi mulai halaman 2 dengan kop sekali.
        $this->assertStringContainsString(BukuHasil::JUDUL_DAFTAR, $teks[0]);
        $this->assertMatchesRegularExpression('/Lari 80 m\s*\(Final belum terbit\)|Lari 80 m\s*\(belum terbit\)/', $teks[0]);
        $this->assertStringContainsString('(belum terbit)', $teks[0]);
        $this->assertStringContainsString('MILKLIFE ATHLETICS CHALLENGE', $teks[1]);
        $this->assertStringContainsString('HASIL LENGKAP SERI 2 TAHUN 2026', $teks[1]);
        $this->assertStringContainsString('Rabu 09/12/26 s.d. Sabtu 12/12/26', $teks[1]);
        $this->assertSame(1, substr_count(implode('', $teks), 'HASIL LENGKAP SERI 2'));

        // Hal. menunjuk halaman tempat nomornya mulai.
        $this->assertSame(2, $hal['nomor-' . $this->idInduk['lari60putra']]);
        $this->assertArrayNotHasKey('nomor-' . $this->idInduk['lari80putri'], $hal);

        foreach ($data['event'] as $e) {
            if ($e['babak'] === []) {
                continue;
            }

            $this->assertMatchesRegularExpression('/Event ' . $e['no'] . '\s+' . preg_quote($e['judul'], '/') . '/', $teks[$hal[$e['kunci']] - 1]);
            $this->assertMatchesRegularExpression('/Event ' . $e['no'] . '\s+' . preg_quote($e['judul'], '/') . '\s+' . $hal[$e['kunci']] . '\s*\n/', $teks[0]);
        }

        // Kaki gaya contoh tanpa jumlah halaman; garis ==== antar-nomor.
        $this->assertMatchesRegularExpression('/\n\s*1\s*\|\s*M\s*I\s*L\s*K/', $teks[0]);
        $this->assertStringContainsString('=====', $teks[1]);

        // Sampul: satu halaman lagi di depan, nomor halaman isi tetap.
        $gambar = str_repeat('c', 32) . '.png';
        file_put_contents($this->folder . '/buku/' . $gambar, self::gambarPanel(420, 594));
        setting('Buku.sampul_hasil', 'unggahan/buku/' . $gambar);
        $dengan = BukuHasil::pdf($data, 'a4');
        $this->assertCount(count($teks) + 1, $this->teksPdf($dengan['pdf']));
        $this->assertSame($hal, $dengan['halaman']);
    }

    public function testTembolokDibuatUlangSaatHasilBerubah(): void
    {
        $this->siapkanHasil();
        helper('filesystem');
        delete_files(BukuHasil::FOLDER_TEMBOLOK);

        $data  = (new BukuHasil())->data(self::KAMIS);
        $satu  = BukuHasil::pdfTersimpan($data, 'a4', self::KAMIS);
        $files = glob(BukuHasil::FOLDER_TEMBOLOK . 'buku-hasil_20261210_a4_*.pdf') ?: [];
        $this->assertCount(1, $files);
        $this->assertSame($satu, BukuHasil::pdfTersimpan($data, 'a4', self::KAMIS));

        // Tarik terbitan: data berubah, buku dibuat ulang, berkas lama dihapus.
        (new HasilLomba())->terbitkan($this->idInduk['turbo'], false);
        $baru = (new BukuHasil())->data(self::KAMIS);
        $this->assertNotSame(BukuHasil::kunciTembolok($data, 'a4'), BukuHasil::kunciTembolok($baru, 'a4'));
        BukuHasil::pdfTersimpan($baru, 'a4', self::KAMIS);
        $sisa = glob(BukuHasil::FOLDER_TEMBOLOK . 'buku-hasil_20261210_a4_*.pdf') ?: [];
        $this->assertCount(1, $sisa);
        $this->assertNotSame($files, $sisa);
        delete_files(BukuHasil::FOLDER_TEMBOLOK);
    }

    public function testIstilahInternasional(): void
    {
        $this->siapkanHasil();
        Istilah::pakaiPaket('internasional');
        $event = array_column((new BukuHasil())->data()['event'], null, 'kunci');
        $babak = $event['nomor-' . $this->idInduk['lari60putra']]['babak'];

        $this->assertSame('Hasil – Preliminaries – Rabu 09/12/26 – Kode 101', $babak[0]['judul']);
        $this->assertSame('Qualifying: first 2 in each heat (Q) and the next 1 best (q) advance.', $babak[0]['aturan']);
        $html = $this->htmlBabak($babak[0]);
        $this->assertStringContainsString('RANK', $html);
        $this->assertStringContainsString('COMP', $html);
        $this->assertStringContainsString('TEAM', $html);
        $this->assertStringContainsString('Wind: +1.2', $html);

        $this->assertSame('KU 10 Boys Lari 60 m', $event['nomor-' . $this->idInduk['lari60putra']]['judul']);
        $this->assertStringContainsString('Compiled By Time', $this->htmlBabak($this->babakDuaHeatFinal()));

        // Paket Indonesia: judul kolom Indonesia, kolom melebar supaya tidak turun baris.
        Istilah::pakaiPaket('indonesia');
        $indonesia = array_column((new BukuHasil())->data()['event'], null, 'kunci');
        $html      = $this->htmlBabak($indonesia['nomor-' . $this->idInduk['lari60putra']]['babak'][0]);
        $this->assertStringContainsString('<th width="' . BukuHasil::lebarKolom('Tahun lahir', 9) . 'mm">Tahun lahir</th>', $html);
        $this->assertStringContainsString('>Peringkat</th>', $html);
        $this->assertStringContainsString('>Waktu</th>', $html);
        $this->assertGreaterThan(BukuHasil::lebarKolom('YR', 9), BukuHasil::lebarKolom('Tahun lahir', 9));
    }

    public function testUnduhanPanel(): void
    {
        $this->siapkanHasil();
        helper('filesystem');
        delete_files(BukuHasil::FOLDER_TEMBOLOK);

        $this->assertBelumMasukDialihkan('admin/hasil/buku/pdf');

        $index = $this->bukaSebagaiAdmin('admin/hasil');
        $index->assertOK();
        $index->assertSee('Unduh Buku Hasil');
        $index->assertSee('Unduh Buku Acara');
        $this->assertStringContainsString(site_url('admin/hasil/buku/pdf?hari=' . self::KAMIS), (string) $index->getBody());
        $this->bukaSebagaiAdmin('admin/jadwal-pertandingan')->assertSee('Unduh Buku Hasil');

        $unduh = $this->bukaSebagaiAdmin('admin/hasil/buku/pdf?hari=' . self::RABU . '&kertas=f4');
        $unduh->assertOK();
        $this->assertStringStartsWith('application/pdf', $unduh->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('BukuHasil_20261209', $unduh->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $unduh->response()->getBody());

        foreach (['admin/hasil/buku/pdf?hari=2027-01-01', 'admin/hasil/buku/pdf?hari=besok'] as $alamat) {
            try {
                $this->bukaSebagaiAdmin($alamat);
                $this->fail('Seharusnya tidak ditemukan: ' . $alamat);
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        delete_files(BukuHasil::FOLDER_TEMBOLOK);
    }

    /**
     * @param array<string, mixed> $babak
     */
    private function htmlBabak(array $babak): string
    {
        return view('hasil/buku_hasil_pdf', ['b' => $babak, 'perBaris' => BukuHasil::TINGGI_PER_BARIS]);
    }

    /**
     * Final dua heat lari: tabel heat lalu "hasil gabungan menurut waktu".
     *
     * @return array<string, mixed>
     */
    private function babakDuaHeatFinal(): array
    {
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->whereIn('atlet_id', [$this->atlet['P4'], $this->atlet['P5']])->update(['seri' => 2]);
        $event = array_column((new BukuHasil())->data()['event'], null, 'kunci');

        return $event['nomor-' . $this->idInduk['lari60putra']]['babak'][1];
    }

    /**
     * Teks per halaman PDF (pdftotext), atau lewati uji bila alatnya tidak ada.
     *
     * @return list<string>
     */
    private function teksPdf(string $pdf): array
    {
        if (trim((string) shell_exec('command -v pdftotext')) === '') {
            $this->markTestSkipped('pdftotext tidak terpasang.');
        }

        $berkas = $this->folder . '/buku-hasil.pdf';
        file_put_contents($berkas, $pdf);

        // Simpan untuk diperiksa mata: BUKU_SIMPAN=/folder vendor/bin/phpunit --filter BukuHasil
        if (is_string(getenv('BUKU_SIMPAN')) && getenv('BUKU_SIMPAN') !== '') {
            copy($berkas, rtrim((string) getenv('BUKU_SIMPAN'), '/') . '/' . $this->name() . '-' . substr(md5($pdf), 0, 6) . '.pdf');
        }

        $halaman = explode("\f", (string) shell_exec('pdftotext -layout ' . escapeshellarg($berkas) . ' -'));
        array_pop($halaman);

        return $halaman;
    }

    /**
     * Data uji:
     * - Lari 60 m putra KU 10: Penyisihan Rabu (101) dua heat berangin, enam
     *   atlet (satu DNS), lima lolos ke Final Kamis (105) satu heat (CR).
     * - Lari 60 m putri KU 10: Start bersama, Final Rabu (102).
     * - Lompat Jauh (Frog Jump diganti nama): lapangan, percobaan dan angin, NM (103).
     * - Lompat Tinggi (Turbo Throw diganti nama): ketinggian O/X/P, Kamis (106).
     * - Kanga's Escape: dua regu, Rabu (104).
     * - Trilomba KU 12 (Lari 60 m putra KU 12 diganti jenis multi), Kamis (107),
     *   komponen Lari 60 m berkode 120.
     * - Lari 80 m putri KU 15: hasil ada tetapi belum terbit, Kamis (108).
     */
    private function siapkanHasil(): void
    {
        $hasil  = new HasilLomba();
        $status = new StatusPembayaran();

        $putra = [];
        for ($i = 1; $i <= 6; $i++) {
            $putra[] = $this->atletPanel(['nama' => 'Atlet Putra ' . $i, 'nomor_dada' => (string) (2000 + $i), 'nomor' => $i <= 3 ? ['lari60putra', 'frog', 'turbo'] : ['lari60putra']]);
        }
        $putri = [];
        for ($i = 1; $i <= 2; $i++) {
            $putri[] = $this->atletPanel(['nama' => 'Atlet Putri ' . $i, 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor_dada' => (string) (2100 + $i), 'nomor' => ['lari60putri']]);
        }
        $kangaMaju = [];
        for ($i = 1; $i <= 5; $i++) {
            $kangaMaju[] = $this->atletPanel(['nama' => 'Kanga Maju ' . $i, 'nomor_dada' => (string) (2200 + $i), 'nomor' => ['kanga']]);
        }
        $ku12 = [];
        for ($i = 1; $i <= 2; $i++) {
            $ku12[] = $this->atletPanel(['nama' => 'Atlet Tri ' . $i, 'ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor_dada' => (string) (3000 + $i), 'nomor' => ['lari60putraKu12']]);
        }
        $ku15 = [$this->atletPanel(['nama' => 'Atlet Delapan Puluh', 'ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor_dada' => '4001', 'nomor' => ['lari80putri']])];

        $maju = $this->buatPendaftaranPanel(['atlet' => [...$putra, ...$putri, ...$kangaMaju, ...$ku12, ...$ku15]]);
        $lain = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => self::SEKOLAH_PANJANG], 'atlet' => [
            $this->atletPanel(['nama' => 'Atlet Putri Lain', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor_dada' => '2150', 'nomor' => ['lari60putri']]),
            ...array_map(fn (int $i): array => $this->atletPanel(['nama' => 'Kanga Lain ' . $i, 'nomor_dada' => (string) (2250 + $i), 'nomor' => ['kanga']]), [1, 2, 3, 4]),
        ]]);
        $status->tandaiLunas($maju['id']);
        $status->tandaiLunas($lain['id']);

        foreach ($this->db->table('atlet')->select('id, nama')->get()->getResultArray() as $a) {
            $this->atlet[(string) $a['nama']] = (int) $a['id'];
        }
        for ($i = 1; $i <= 6; $i++) {
            $this->atlet['P' . $i] = $this->atlet['Atlet Putra ' . $i];
        }

        // Nomor: cara start, nama lapangan, dan Trilomba.
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putri'])->update(['cara_start' => 'bersama']);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['nama' => 'Lompat Jauh', 'cara_start' => 'lapangan', 'jenis_hasil' => 'jarak', 'jumlah_percobaan' => 3]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['nama' => 'Lompat Tinggi', 'cara_start' => 'lapangan', 'jenis_hasil' => 'jarak']);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['kanga'])->update(['cara_start' => 'lintasan']);
        $sekarang = date('Y-m-d H:i:s');
        $this->db->table('tabel_skor')->insert(['kode' => 'trilomba-karangan', 'nama' => 'Trilomba Karangan', 'komponen' => json_encode([
            ['kode' => 'lari-60', 'nama' => 'Lari 60 m', 'jenis' => 'waktu'], ['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh', 'jenis' => 'jarak'],
        ]), 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putraKu12'])->update(['nama' => 'Trilomba', 'jenis_hasil' => 'multi', 'tabel_skor_id' => (int) $this->db->insertID(), 'cara_start' => 'lintasan']);

        $babak = function (string $kunci, string $nomor, string $nama, string $tanggal, int $kode, array $ubah = []) use ($hasil): int {
            $id = $hasil->tambahBabak($this->idInduk[$nomor], $nama, $nama === 'Final', 'kosong')['id'];
            $this->db->table('babak')->where('id', $id)->update(['tanggal' => $tanggal, 'jam_mulai' => '08:00:00', 'nomor_acara' => $kode] + $ubah);

            return $this->babak[$kunci] = $id;
        };
        $tulis = function (int $babak, array $baris): void {
            foreach ($baris as $b) {
                $this->db->table('hasil')->insert($b + ['babak_id' => $babak, 'dibuat_pada' => date('Y-m-d H:i:s'), 'diubah_pada' => date('Y-m-d H:i:s')]);
            }
        };

        // Lari 60 m putra: Penyisihan dua heat, Final satu heat.
        $pen = $babak('penyisihan', 'lari60putra', 'Penyisihan', self::RABU, 101, ['angin_seri' => json_encode(['1' => '+1.2', '2' => '-0.5'])]);
        $tulis($pen, [
            ['atlet_id' => $this->atlet['P1'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 987, 'peringkat' => 1],
            ['atlet_id' => $this->atlet['P2'], 'seri' => 1, 'lintasan' => 5, 'prestasi' => 1020, 'peringkat' => 3],
            ['atlet_id' => $this->atlet['P3'], 'seri' => 1, 'lintasan' => 3, 'prestasi' => 1050, 'peringkat' => 5],
            ['atlet_id' => $this->atlet['P4'], 'seri' => 2, 'lintasan' => 4, 'prestasi' => 1001, 'peringkat' => 2],
            ['atlet_id' => $this->atlet['P5'], 'seri' => 2, 'lintasan' => 5, 'prestasi' => 1035, 'peringkat' => 4],
            ['atlet_id' => $this->atlet['P6'], 'seri' => 2, 'lintasan' => 3, 'keterangan' => 'DNS'],
        ]);
        $fin = $babak('final', 'lari60putra', 'Final', self::KAMIS, 105, ['angin_seri' => json_encode(['1' => '+0.8'])]);
        $tulis($fin, [
            ['atlet_id' => $this->atlet['P1'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 980, 'peringkat' => 1],
            ['atlet_id' => $this->atlet['P4'], 'seri' => 1, 'lintasan' => 5, 'prestasi' => 995, 'peringkat' => 2],
            ['atlet_id' => $this->atlet['P2'], 'seri' => 1, 'lintasan' => 3, 'prestasi' => 1010, 'peringkat' => 3],
            ['atlet_id' => $this->atlet['P5'], 'seri' => 1, 'lintasan' => 6, 'prestasi' => 1030, 'peringkat' => 4],
            ['atlet_id' => $this->atlet['P3'], 'seri' => 1, 'lintasan' => 2, 'prestasi' => 1045, 'peringkat' => 5],
        ]);

        // Lari 60 m putri: start bersama, juara dari sekolah lain.
        $tulis($babak('putri', 'lari60putri', 'Final', self::RABU, 102), [
            ['atlet_id' => $this->atlet['Atlet Putri Lain'], 'seri' => 1, 'lintasan' => 1, 'prestasi' => 1100, 'peringkat' => 1],
            ['atlet_id' => $this->atlet['Atlet Putri 1'], 'seri' => 1, 'lintasan' => 2, 'prestasi' => 1150, 'peringkat' => 2],
            ['atlet_id' => $this->atlet['Atlet Putri 2'], 'seri' => 1, 'lintasan' => 3, 'prestasi' => 1200, 'peringkat' => 3],
        ]);

        // Lompat Jauh: percobaan, angin per lompatan, NM.
        $tulis($babak('lj', 'frog', 'Final', self::RABU, 103), [
            ['atlet_id' => $this->atlet['P1'], 'lintasan' => 1, 'prestasi' => 350, 'peringkat' => 1, 'percobaan' => json_encode([345, 'X', 350]), 'angin_percobaan' => json_encode(['+1.0', null, '-0.3'])],
            ['atlet_id' => $this->atlet['P2'], 'lintasan' => 2, 'prestasi' => 310, 'peringkat' => 2, 'percobaan' => json_encode([310, 300, 'X'])],
            ['atlet_id' => $this->atlet['P3'], 'lintasan' => 3, 'keterangan' => 'NM', 'percobaan' => json_encode(['X', 'X', 'X'])],
        ]);

        // Lompat Tinggi: ketinggian dan tanda.
        $tulis($babak('tinggi', 'turbo', 'Final', self::KAMIS, 106, ['ketinggian' => json_encode([100, 105, 110])]), [
            ['atlet_id' => $this->atlet['P1'], 'lintasan' => 1, 'prestasi' => 105, 'peringkat' => 1, 'ketinggian' => json_encode(['100' => 'O', '105' => 'XO', '110' => 'XXX'])],
            ['atlet_id' => $this->atlet['P2'], 'lintasan' => 2, 'prestasi' => 100, 'peringkat' => 2, 'ketinggian' => json_encode(['100' => 'O', '105' => 'XXX'])],
        ]);

        // Kanga's Escape: dua regu.
        $tulis($babak('kanga', 'kanga', 'Final', self::RABU, 104), [
            ['atlet_id' => null, 'pendaftaran_id' => $maju['id'], 'regu' => 'A', 'seri' => 1, 'lintasan' => 4, 'prestasi' => 3050, 'peringkat' => 1],
            ['atlet_id' => null, 'pendaftaran_id' => $lain['id'], 'regu' => 'A', 'seri' => 1, 'lintasan' => 5, 'prestasi' => 3120, 'peringkat' => 2],
        ]);

        // Trilomba KU 12: poin per komponen.
        $tri = $babak('tri', 'lari60putraKu12', 'Final', self::KAMIS, 107);
        $tulis($tri, [
            ['atlet_id' => $this->atlet['Atlet Tri 1'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 1000, 'peringkat' => 1, 'rincian' => json_encode(['lari-60' => ['prestasi' => 910, 'poin' => 600, 'luar' => null], 'lompat-jauh' => ['prestasi' => 320, 'poin' => 400, 'luar' => null]])],
            ['atlet_id' => $this->atlet['Atlet Tri 2'], 'seri' => 1, 'lintasan' => 5, 'prestasi' => 950, 'peringkat' => 2, 'rincian' => json_encode(['lari-60' => ['prestasi' => 940, 'poin' => 450, 'luar' => null], 'lompat-jauh' => ['prestasi' => 380, 'poin' => 500, 'luar' => null]])],
        ]);
        $this->db->table('butir_jadwal')->insert(['jenis' => 'komponen', 'tanggal' => self::KAMIS, 'jam' => '09:00:00', 'nomor_acara' => 120, 'babak_id' => $tri, 'komponen' => 'Lari 60 m', 'teks' => '', 'nomor' => null, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);

        // Lari 80 m putri KU 15: ada hasil, belum terbit.
        $tulis($babak('belum', 'lari80putri', 'Final', self::KAMIS, 108), [
            ['atlet_id' => $this->atlet['Atlet Delapan Puluh'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 1300, 'peringkat' => 1],
        ]);

        foreach (['lari60putra', 'lari60putri', 'frog', 'turbo', 'kanga', 'lari60putraKu12'] as $n) {
            $hasil->terbitkan($this->idInduk[$n], true);
        }
    }
}
