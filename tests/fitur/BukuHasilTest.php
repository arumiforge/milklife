<?php

use App\Libraries\HariLomba\PengaturanBuku;
use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Prestasi;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Istilah;
use App\Libraries\Unggahan;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\HasilBukuContoh;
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
    use HasilBukuContoh;
    use KirimFormulir;
    use PanelDataContoh;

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
        // Folder kosong (setUp gagal sebelum mengisinya) berarti folder kerja: jangan hapus apa pun.
        if ($this->folder !== '') {
            helper('filesystem');
            delete_files($this->folder, true);
            @rmdir($this->folder);
        }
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
        // Lari 60 m dua heat ke Final: aturan lolos bawaan 3 kedatangan teratas tiap heat (Q) + 2 waktu (q) (K406).
        $this->assertSame(['Q', 'Q', 'Q'], array_column($penyisihan['heat'][0]['baris'], 'tanda'));
        $this->assertSame(['Q', 'Q', ''], array_column($penyisihan['heat'][1]['baris'], 'tanda'));
        $this->assertSame(Istilah::laporan('aturan_lolos', ['n' => 3, 'm' => 0]), $penyisihan['aturan']);
        $this->assertSame([1, 2, 3, 4, 5, null], array_column($penyisihan['baris'], 'pl'));
        $this->assertSame(['9.87', '10.01', '10.20', '10.35', '10.50', 'DNS'], array_column($penyisihan['baris'], 'prestasi'));
        $this->assertSame('17', $penyisihan['baris'][0]['yr']);

        // Tanpa aturan lolos yang cocok: yang lolos diambil dari peringkat gabungan, semuanya q, tanpa Q
        // walau juara tiap heat ikut lolos (K371).
        AturanLolos::simpan([]);
        [$tanpaAturan] = array_column((new BukuHasil())->data()['event'], null, 'kunci')['nomor-' . $this->idInduk['lari60putra']]['babak'];
        $this->assertSame(['q', 'q', 'q'], array_column($tanpaAturan['heat'][0]['baris'], 'tanda'));
        $this->assertSame(['q', 'q', ''], array_column($tanpaAturan['heat'][1]['baris'], 'tanda'));
        $this->assertSame('Lolos ke babak berikutnya: 5 prestasi terbaik gabungan semua heat (q).', $tanpaAturan['aturan']);
        $this->assertFalse($penyisihan['baris'][0]['juara']);

        $html = $this->htmlBabak($penyisihan);
        $this->assertStringContainsString('Heat 1&nbsp;&nbsp; Angin: +1.2', $html);
        $this->assertStringContainsString('Peringkat gabungan semua heat', $html);
        $this->assertStringContainsString('data-aturan-lolos', $html);
        // Judul kolom bawaan sistem gaya Internasional (K295), lebar kolom mengikuti labelnya.
        $this->assertStringContainsString('>YR</th>', $html);
        $this->assertStringContainsString('>Rank</th>', $html);
        $this->assertStringContainsString('>Time</th>', $html);
        $this->assertStringContainsString('<th width="' . BukuHasil::lebarKolom('Rank', 10) . 'mm">Rank</th>', $html);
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
        // F17-49 (K377): kolom tiap ketinggian lalu terbaik dan peringkat; yang tidak muat bersambung.
        $this->assertMatchesRegularExpression('/>110<\/th>\s*<th[^>]*data-kolom-terbaik>Height<\/th>\s*<th[^>]*>[^<]+<\/th>/', $html);
        $this->assertMatchesRegularExpression('/>XXX<\/td>\s*<td>1\.05m<\/td>\s*<td>1<\/td>/', $html);
        $this->assertStringNotContainsString('Ketinggian (cm) 1/', $html);
        $panjang = $tinggi;
        $panjang['ketinggian'] = range(100, 145, 5);
        $html = view('hasil/buku_hasil_pdf', ['b' => $panjang, 'perBaris' => BukuHasil::TINGGI_PER_BARIS]);
        $this->assertStringContainsString('Ketinggian (cm) 1/2', $html);
        $this->assertStringContainsString('Ketinggian (cm) 2/2', $html);
        $this->assertSame(1, substr_count($html, 'data-kolom-terbaik'));
        // K400: kolom Tanding ulang hanya bila ada baris yang terisi.
        $this->assertStringNotContainsString('data-kolom-tanding-ulang', $this->htmlBabak($tinggi));
        $ulang                      = $tinggi;
        $ulang['baris'][0]['ulang'] = '1';
        $this->assertMatchesRegularExpression('/data-kolom-tanding-ulang>Tanding ulang<\/th>.*<td>1\.05m<\/td>\s*<td>1<\/td>\s*<td>1<\/td>/s', $this->htmlBabak($ulang));

        $hasil  = new HasilLomba();
        $nomorT = (array) $hasil->nomor($this->idInduk['turbo']);
        $lembar = (new UnduhanHasil($nomorT, $hasil->semuaBabak($nomorT)))->excel()->lembar()->getSheet(0)->toArray();
        $awal   = (int) array_search('100', $lembar[0], true);
        $this->assertSame(['100', '105', '110'], array_slice($lembar[0], $awal, 3));
        $this->assertStringStartsWith(Istilah::laporan('prestasi'), (string) $lembar[0][$awal + 3]);
        $this->assertSame(['O', 'XO', 'XXX'], array_slice($lembar[1], $awal, 3));
        $terbaik = (new UnduhanHasil($nomorT, $hasil->semuaBabak($nomorT), false, false, null, true))->excel()->lembar()->getSheet(0)->toArray();
        $this->assertNotContains('100', $terbaik[0]);
        $this->assertNotContains('Tanding ulang', $lembar[0]);
        $this->db->table('hasil')->where('id', $hasil->semuaBabak($nomorT)[0]['hasil'][0]['id'])->update(['tanding_ulang' => 1]);
        $lembar = (new UnduhanHasil($nomorT, $hasil->semuaBabak($nomorT)))->excel()->lembar()->getSheet(0)->toArray();
        $kolomU = array_search('Tanding ulang', $lembar[0], true);
        $this->assertIsInt($kolomU);
        $this->assertSame('1', (string) $lembar[1][$kolomU]);

        // Tabel hasil biasa di web: tanda tiap ketinggian sebaris di bawah nama.
        $biasa = view('hasil/_tabel_tw', ['nomor' => $nomorT, 'babak' => $hasil->semuaBabak($nomorT)[0]]);
        $this->assertStringContainsString('<span class="sr-only">Ketinggian: </span>1,00 O · 1,05 XO · 1,10 XXX</span>', $biasa);
        $this->assertSame(2, substr_count($biasa, 'data-ketinggian'));
        $this->assertStringNotContainsString('data-ketinggian', view('hasil/_tabel_tw', ['nomor' => (array) $hasil->nomor($this->idInduk['frog']), 'babak' => $hasil->semuaBabak((array) $hasil->nomor($this->idInduk['frog']))[0]]));

        // Regu: cukup nama sekolah ("– Regu A" hanya bila dua regu), tanpa nama anggota (F17-23, K348).
        $kanga = $event['nomor-' . $this->idInduk['kanga']]['babak'][0];
        $this->assertTrue($kanga['beregu']);
        $this->assertSame('SD KARANGAN MAJU', $kanga['baris'][0]['nama']);
        $this->assertSame([], $kanga['baris'][0]['anggota']);
        $html = $this->htmlBabak($kanga);
        $this->assertStringNotContainsString('Kanga Maju', $html);
        $this->assertStringNotContainsString('data-anggota', $html);
        $this->assertStringContainsString(self::SEKOLAH_PANJANG, $html);

        // Trilomba utuh: satu tabel sebaris per atlet, prestasi dan poin tiap komponen lalu total (F17-21, K346).
        $tri = $event['nomor-' . $this->idInduk['lari60putraKu12']]['babak'][0];
        $this->assertSame('multi', $tri['tata']);
        $this->assertTrue($tri['satu_tabel']);
        $this->assertSame(['Lari 60 m', 'Lompat Jauh'], array_column($tri['kolom_komponen'], 'nama'));
        $this->assertSame(['Lari 60 m', 'Lompat Jauh'], array_column($tri['komponen'], 'nama'));
        $this->assertSame([120, null], array_column($tri['komponen'], 'kode'));
        $this->assertSame([['nilai' => '9.10', 'poin' => 600], ['nilai' => '3.20m', 'poin' => 400]], $tri['baris'][0]['rincian_kolom']);
        $this->assertSame('Lari 60 m 9.10 (600) · Lompat Jauh 3.20m (400)', $tri['baris'][0]['rincian_teks']);
        $html = $this->htmlBabak($tri);
        $this->assertStringContainsString('data-tabel-trilomba', $html);
        $this->assertMatchesRegularExpression('/data-judul-komponen>Lari 60 m<.*data-judul-komponen>Lompat Jauh</s', $html);
        $this->assertMatchesRegularExpression('/data-komponen-nilai>9\.10<.*data-komponen-poin>600<.*data-komponen-nilai>3\.20m<.*data-komponen-poin>400<.*data-total>1000</s', $html);
        $this->assertStringNotContainsString('Hasil juara', $html);
        $this->assertStringNotContainsString('data-tabel-komponen', $html);

        // Tata lama (tabel per komponen lalu rekap juara) tetap untuk unduhan nomor biasa.
        $html = $this->htmlBabak(['satu_tabel' => false] + $tri);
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

    public function testJudulTidakTertinggalDiBawahHalamanDanHalTepat(): void
    {
        $this->siapkanHasil();
        $data = (new BukuHasil())->data();
        $asli = array_values(array_filter($data['event'], static fn (array $e): bool => $e['babak'] !== []));
        $data['event'] = [];

        // Nomor diulang dengan tabel makin panjang supaya judul jatuh di berbagai tempat halaman.
        foreach (range(0, 5) as $k) {
            foreach ($asli as $e) {
                $e['kunci'] .= '-' . $k;
                $e['no'] = count($data['event']) + 1;

                foreach ($e['babak'] as $j => $b) {
                    foreach ($b['heat'] as $h => $heat) {
                        $e['babak'][$j]['heat'][$h]['baris'] = [...$heat['baris'], ...array_fill(0, $k * 2, $heat['baris'][0])];
                    }
                    $e['babak'][$j]['baris'] = [...$b['baris'], ...array_fill(0, $k * 2, $b['baris'][0])];
                }
                $data['event'][] = $e;
            }
        }

        $buku = BukuHasil::pdf($data, 'a4');
        $teks = $this->teksPdf($buku['pdf']);
        $this->assertGreaterThan(10, count($teks));

        foreach ($teks as $i => $halaman) {
            // Baris terakhir di atas kaki bukan judul nomor, judul babak, atau judul tabel.
            $baris = array_values(array_filter(array_map('trim', explode("\n", $halaman)), static fn (string $b): bool => $b !== '' && ! str_contains($b, '|') && ! preg_match('/^=+$/', $b)));
            $akhir = (string) end($baris);
            $this->assertDoesNotMatchRegularExpression('/^(Event \d+|Hasil –|Heat \d|Peringkat gabungan|Seri percobaan|Ketinggian|Rank\b)/u', $akhir, 'Judul tertinggal di bawah halaman ' . ($i + 1) . '.');
        }

        // Judul nomor ditulis satu blok dengan tabelnya, Hal. tetap menunjuk halaman judulnya.
        foreach ($data['event'] as $e) {
            $this->assertMatchesRegularExpression('/Event ' . $e['no'] . '\s+' . preg_quote($e['judul'], '/') . '/u', $teks[$buku['halaman'][$e['kunci']] - 1], 'Hal. Event ' . $e['no']);
        }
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

    public function testWaktuMenitTetapFormatLama(): void
    {
        // F15-24, K296 butir 8: keluaran lain memakai 03'38"25, Buku Hasil tetap 3:38.25.
        $this->siapkanHasil();
        $final = fn (): array => array_column((new BukuHasil())->data()['event'], null, 'kunci')['nomor-' . $this->idInduk['lari60putra']]['babak'][1];
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->where('atlet_id', $this->atlet['P1'])->update(['prestasi' => 21825]);
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->where('atlet_id', $this->atlet['P4'])->update(['prestasi' => 6000]);
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->where('atlet_id', $this->atlet['P2'])->update(['prestasi' => 5999]);

        $babak = $final();
        $this->assertSame(['3:38.25', '1:00.00', '59.99', '10.30', '10.45'], array_column($babak['baris'], 'prestasi'));
        // Pembanding: sama persis dengan format lama Prestasi::tulisResmi() bertitik desimal.
        $this->assertSame(
            array_map(static fn (int $v): string => str_replace(',', '.', Prestasi::tulisResmi($v, 'waktu')), [21825, 6000, 5999, 1030, 1045]),
            array_column($babak['baris'], 'prestasi'),
        );
        $html = $this->htmlBabak($babak);
        $this->assertStringContainsString('<td>3:38.25</td>', $html);
        $this->assertStringNotContainsString('&#039;38', $html);
        // Hasil yang sama di halaman lain gaya panitia.
        $lomba = new HasilLomba();
        $hasil = array_column($lomba->hasilBabak($this->babak['final'], (array) $lomba->nomor($this->idInduk['lari60putra'])), 'prestasi_teks');
        $this->assertContains('03\'38"25', $hasil);
        $this->assertContains('01\'00"00', $hasil);

        // Waktu tangan: satu desimal, tetap format lama.
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->update(['cara_waktu' => 'tangan']);
        $this->assertSame(['3:38.3', '1:00.0', '1:00.0', '10.3', '10.5'], array_column($final()['baris'], 'prestasi'));

        // PDF Buku Hasil juga format lama.
        $teks = implode("\n", $this->teksPdf(BukuHasil::pdf((new BukuHasil())->data(), 'a4')['pdf']));
        $this->assertStringContainsString('3:38.3', $teks);
        $this->assertStringNotContainsString("03'38", $teks);
    }

    public function testTulisPrestasiMengembalikanFormatLama(): void
    {
        $this->assertSame('3:38.25', BukuHasil::tulisPrestasi('03\'38"25', 'waktu'));
        $this->assertSame('3:38.25', BukuHasil::tulisPrestasi('3:38,25', 'waktu'));
        $this->assertSame('1:02.4', BukuHasil::tulisPrestasi('01\'02"4', 'waktu'));
        $this->assertSame('1:09.713', BukuHasil::tulisPrestasi('01\'09"713', 'waktu'));
        $this->assertSame('7.30', BukuHasil::tulisPrestasi('7,30', 'waktu'));
        $this->assertSame('5.03m', BukuHasil::tulisPrestasi('5,03', 'jarak'));
        $this->assertSame('1250', BukuHasil::tulisPrestasi('1250', 'poin'));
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

    public function testTandaLolosSatuHeatQBeberapaHeatHanyaQKecil(): void
    {
        $baris = static fn (string $k, ?int $pl): array => ['kunci' => $k, 'pl' => $pl];
        $lolos = ['a:1' => true, 'a:2' => true, 'a:4' => true];

        // Satu heat: peringkat teratas berurutan yang lolos Q, sisanya q.
        $aturan = '';
        $satu   = BukuHasil::pasangTanda([1 => [$baris('a:1', 1), $baris('a:2', 2), $baris('a:3', 3), $baris('a:4', 4)]], $lolos, $aturan);
        $this->assertSame(['Q', 'Q', '', 'q'], array_column($satu[1], 'tanda'));
        $this->assertSame(Istilah::laporan('aturan_lolos', ['n' => 2, 'm' => 1]), $aturan);

        // Beberapa heat (K371): lolos dari prestasi gabungan, juara tiap heat pun q, Q = 0.
        $aturan   = '';
        $beberapa = BukuHasil::pasangTanda([1 => [$baris('a:1', 1), $baris('a:3', 2)], 2 => [$baris('a:2', 1), $baris('a:4', 2)]], $lolos, $aturan);
        $this->assertSame(['q', ''], array_column($beberapa[1], 'tanda'));
        $this->assertSame(['q', 'q'], array_column($beberapa[2], 'tanda'));
        $this->assertSame('Lolos ke babak berikutnya: 3 prestasi terbaik gabungan semua heat (q).', $aturan);

        // Beberapa heat dengan aturan lolos 1 kedatangan teratas tiap heat (K406): juara heat Q, sisanya q.
        $aturan = '';
        $juara  = BukuHasil::pasangTanda([1 => [$baris('a:1', 1), $baris('a:3', 2)], 2 => [$baris('a:2', 1), $baris('a:4', 2)]], $lolos, $aturan, 1);
        $this->assertSame(['Q', ''], array_column($juara[1], 'tanda'));
        $this->assertSame(['Q', 'q'], array_column($juara[2], 'tanda'));
        $this->assertSame(Istilah::laporan('aturan_lolos', ['n' => 1, 'm' => 1]), $aturan);
    }

    public function testIstilahInternasional(): void
    {
        $this->siapkanHasil();
        Istilah::pakaiPaket('internasional');
        $event = array_column((new BukuHasil())->data()['event'], null, 'kunci');
        $babak = $event['nomor-' . $this->idInduk['lari60putra']]['babak'];

        $this->assertSame('Hasil – Preliminaries – Rabu 09/12/26 – Kode 101', $babak[0]['judul']);
        $this->assertSame('Qualifying: first 3 in each heat (Q) and the next 0 best (q) advance.', $babak[0]['aturan']);
        $html = $this->htmlBabak($babak[0]);
        $this->assertStringContainsString('Rank', $html);
        $this->assertStringContainsString('COMP', $html);
        $this->assertStringContainsString('Team', $html);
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

    public function testHanyaHasilTerbaik(): void
    {
        $this->siapkanHasil();
        helper('filesystem');
        delete_files(BukuHasil::FOLDER_TEMBOLOK);

        // F17-31 (K357): tanpa seri percobaan lapangan dan tabel ketinggian Lompat Tinggi; prestasi terbaik tetap.
        $event  = array_column(BukuHasil::hanyaTerbaik((new BukuHasil())->data())['event'], null, 'kunci');
        $lj     = $event['nomor-' . $this->idInduk['frog']]['babak'][0];
        $tinggi = $event['nomor-' . $this->idInduk['turbo']]['babak'][0];
        $this->assertSame(0, $lj['percobaan']);
        $this->assertSame(['3.50m', '3.10m', 'NM'], array_column($lj['baris'], 'prestasi'));
        $this->assertStringNotContainsString('Seri percobaan', $this->htmlBabak($lj));
        $this->assertSame([], $tinggi['ketinggian']);
        $this->assertStringNotContainsString('Ketinggian (cm)', $this->htmlBabak($tinggi));
        $this->assertTrue(BukuHasil::pilihTerbaik('terbaik'));
        $this->assertFalse(BukuHasil::pilihTerbaik(['terbaik']));

        $hasil = new HasilLomba();
        $this->assertTrue(BukuHasil::adaPercobaan((array) $hasil->nomor($this->idInduk['frog'])));
        $this->assertTrue(BukuHasil::adaPercobaan((array) $hasil->nomor($this->idInduk['turbo'])));
        $this->assertFalse(BukuHasil::adaPercobaan((array) $hasil->nomor($this->idInduk['lari60putra'])));

        // Pilihan Isi PDF hanya di nomor berpercobaan; tautan PDF diubah skrip menjadi `?isi=terbaik`.
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->idInduk['frog']))->query('//*[@id="unduh-hasil-nomor"]//select[@data-pilih-isi-unduh][@data-pilih-param="isi"][@data-pilih-akhir="pdf"]/option[@value="terbaik"]')->length);
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->idInduk['lari60putra']))->query('//select[@data-pilih-isi-unduh]')->length);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil'))->query('//*[@id="unduh-buku-hasil"]//select[@data-pilih-isi-unduh]')->length);

        $unduh = $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->idInduk['frog'] . '/pdf?isi=terbaik');
        $unduh->assertOK();
        $this->assertStringContainsString('Hasil_terbaik_', $unduh->response()->getHeaderLine('Content-Disposition'));
        // Nomor tanpa percobaan: pilihan diabaikan.
        $biasa = $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->idInduk['lari60putra'] . '/pdf?isi=terbaik');
        $this->assertStringNotContainsString('terbaik', $biasa->response()->getHeaderLine('Content-Disposition'));

        // Publik: halaman hasil nomor dan Hasil Lengkap.
        $this->assertSame(1, $this->xpathDari($this->get('hasil/' . $this->idInduk['frog']))->query('//*[@id="unduh-hasil-publik"]//select[@data-pilih-isi-unduh]')->length);
        $this->assertSame(1, $this->xpathDari($this->get('hasil/lengkap'))->query('//*[@id="unduh-buku-publik"]//select[@data-pilih-isi-unduh][@data-pilih-babak-unduh="unduh-buku-publik unduh-buku-hari"]')->length);
        $publik = $this->get('hasil/' . $this->idInduk['frog'] . '/pdf?isi=terbaik');
        $publik->assertOK();
        $this->assertStringContainsString('Hasil_terbaik_', $publik->response()->getHeaderLine('Content-Disposition'));

        $buku = $this->bukaSebagaiAdmin('admin/hasil/buku/pdf?isi=terbaik');
        $buku->assertOK();
        $this->assertStringContainsString('BukuHasil_HasilTerbaik', $buku->response()->getHeaderLine('Content-Disposition'));
        $this->assertNotSame([], glob(BukuHasil::FOLDER_TEMBOLOK . 'buku-hasil-terbaik_semua_*.pdf') ?: []);

        delete_files(BukuHasil::FOLDER_TEMBOLOK);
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
}
