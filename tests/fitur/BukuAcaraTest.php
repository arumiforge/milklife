<?php

use App\Libraries\HariLomba\BingkaiBuku;
use App\Libraries\HariLomba\BukuAcara;
use App\Libraries\HariLomba\PilihanBukuAcara;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Istilah;
use App\Libraries\Pendaftaran\Pemeriksa\MasukanPeriksa;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Unggahan;
use App\Models\AdminModel;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Buku Acara dan jadwal cetak (F15-18, K277, K283–K285, K294): jadwal dengan
 * UPP dan ISHOMA di tempat jamnya dan kolom Hal. yang menunjuk halaman awal
 * acara, daftar start menurut Cara start (heat, start bersama, lapangan,
 * regu berkotak), hanya atlet Lunas dan bukan Tidak ikut, babak belum dibagi
 * berupa kepala saja, paraf juri dan wasit, kaki gaya contoh tanpa jumlah
 * halaman, sampul hanya bila diunggah, dan lembar acara per babak. Istilah
 * paket Internasional (F15-22): Boys, AG, Finals, Lane, COMP, Team, Rank.
 * Semua nama dan NISN karangan.
 *
 * @internal
 */
final class BukuAcaraTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const RABU  = '2026-12-09';
    private const KAMIS = '2026-12-10';

    /**
     * @var array<string, int> id babak
     */
    private array $babak = [];

    private string $folder = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->folder = WRITEPATH . 'uji-buku-' . bin2hex(random_bytes(4));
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
        Istilah::pakaiPaket('indonesia');
        Istilah::lupakan();
        parent::tearDown();
    }

    public function testJadwalUrutJamDenganUppDanIshoma(): void
    {
        $this->siapkanBuku();
        $data = (new BukuAcara())->data();

        $this->assertSame([self::RABU, self::KAMIS], array_column($data['hari'], 'tanggal'));
        $rabu  = $data['hari'][0];
        $jenis = [];

        foreach ($rabu['grup'] as $g) {
            foreach ($g['baris'] as $r) {
                $jenis[] = $r['jenis'] === 'acara' ? (string) $r['kode'] : $r['jenis'];
            }
        }

        // 07.00 Lari 60 m putra (101), 08.00 Frog (102), 09.00 Kanga (103), 10.00 UPP, 11.00 Lari 60 m putri (104), 12.00 ISHOMA.
        $this->assertSame(['101', '102', '103', 'upp', '104', 'ishoma'], $jenis);
        $this->assertSame('Lari 60 m Putra · KU 10', $rabu['grup'][0]['baris'][0]['nomor']);
        $this->assertCount(1, $rabu['upp']);
        $this->assertStringContainsString('Lari 60 m Putra', $rabu['upp'][0]['isi']);

        // Acara urut hari, jam, lalu kode (K284).
        $this->assertSame([101, 102, 103, 104, 105], array_column($data['acara'], 'kode'));

        // Satu hari saja.
        $kamis = (new BukuAcara())->data(self::KAMIS);
        $this->assertSame([self::KAMIS], array_column($kamis['hari'], 'tanggal'));
        $this->assertSame([105], array_column($kamis['acara'], 'kode'));

        // HTML jadwal buku dan jadwal cetak: baris UPP dan ISHOMA di tempat jamnya.
        foreach ([[], null] as $hal) {
            $html = BukuAcara::htmlJadwal($rabu, $hal);
            $this->assertMatchesRegularExpression('/data-baris-acara="babak-' . $this->babak['kanga'] . '".*data-baris-upp.*>UPP<.*data-baris-acara="babak-' . $this->babak['putri'] . '".*data-baris-ishoma.*' . preg_quote(BukuAcara::ISHOMA, '/') . '/s', $html);
            $this->assertStringContainsString(BukuAcara::JUDUL_UPP, $html);
            $this->assertStringContainsString('Waktu dalam WIB.', $html);
            $this->assertSame($hal !== null, str_contains($html, 'Hal.'));
        }
    }

    public function testDaftarStartMenurutCaraStart(): void
    {
        $this->siapkanBuku();
        $acara = array_column((new BukuAcara())->data()['acara'], null, 'kode');

        // Heat dan lintasan: dua heat, Lint., atlet Tidak ikut dan belum Lunas tidak ikut.
        $lari = $acara[101];
        $this->assertSame('lintasan', $lari['tata']);
        $this->assertSame(['Heat 1 dari 2', 'Heat 2 dari 2'], array_column($lari['seri'], 'judul'));
        $nama = array_merge(...array_map(static fn (array $s): array => array_column($s['peserta'], 'nama'), $lari['seri']));
        $this->assertCount(9, $nama);
        $this->assertNotContains('Atlet Tidak Ikut', $nama);
        $this->assertNotContains('Atlet Belum Lunas', $nama);
        $html = BukuAcara::htmlAcara($lari);
        $this->assertStringContainsString('Heat 1 dari 2 · ', $html);
        $this->assertStringContainsString('Lint.', $html);
        $this->assertStringContainsString(Istilah::laporan('waktu') . ' (d)', $html);
        $this->assertStringContainsString('Peserta tambahan / susulan', $html);
        $this->assertMatchesRegularExpression('/Catatan petugas.*Paraf juri.*Paraf wasit/s', $html);

        // Lapangan: satu daftar Urut, Jarak (m).
        $frog = BukuAcara::htmlAcara($acara[102]);
        $this->assertSame('lapangan', $acara[102]['tata']);
        $this->assertCount(1, $acara[102]['seri']);
        $this->assertStringContainsString(Istilah::laporan('jarak') . ' (m)', $frog);
        $this->assertStringContainsString('>Urut<', $frog);
        $this->assertStringNotContainsString('Heat', $frog);

        // Beregu: satu baris per regu tanpa anggota (F17-33, K359). Sekolah yang
        // hanya punya satu regu ditulis tanpa nama regu (K108, F17-05).
        $kanga = BukuAcara::htmlAcara($acara[103]);
        $this->assertTrue($acara[103]['beregu']);
        $this->assertSame(1, substr_count($kanga, 'data-regu'));
        $this->assertStringContainsString('<td class="tebal">SD KARANGAN MAJU</td>', $kanga);
        $this->assertStringNotContainsString('Regu A', $kanga);
        $this->assertStringNotContainsString('anggota', $kanga);
        $this->assertStringNotContainsString('Atlet ', $kanga);
        $this->assertStringNotContainsString('Cadangan', $kanga);
        $this->assertStringNotContainsString('Nama atlet', $kanga);

        // Sekolah dengan dua regu: nama regu ditulis.
        $lain = $this->db->table('atlet a')->select('an.id')->join('atlet_nomor an', 'an.atlet_id = a.id')->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('p.nama_sekolah', 'SD KARANGAN LAIN')->where('an.nomor_lomba_id', $this->idInduk['kanga'])->orderBy('a.id', 'DESC')->get()->getRowArray();
        $this->db->table('atlet_nomor')->where('id', $lain['id'])->update(['regu' => 'B']);
        $kangaDua = BukuAcara::htmlAcara(array_column((new BukuAcara())->data()['acara'], null, 'kode')[103]);
        $this->assertStringContainsString('SD KARANGAN LAIN – Regu A', $kangaDua);
        $this->assertStringContainsString('<td class="tebal">SD KARANGAN MAJU</td>', $kangaDua);
        $this->db->table('atlet_nomor')->where('id', $lain['id'])->update(['regu' => 'A']);

        // Pendaftaran susulan ber-NPSN sama yang mengisi Regu A tetap satu regu (K105, K108): tanpa nama regu.
        $susulan = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => $this->timPanel('kanga', 1)]);
        (new StatusPembayaran())->tandaiLunas($susulan['id']);
        $kangaSusulan = BukuAcara::htmlAcara(array_column((new BukuAcara())->data()['acara'], null, 'kode')[103]);
        $this->assertStringContainsString('<td class="tebal">SD KARANGAN LAIN</td>', $kangaSusulan);
        $this->assertStringNotContainsString('Regu A', $kangaSusulan);

        // Daftar heat (PDF, Excel, publik): anggota dengan BIB, inti lalu cadangan (F17-05, K334).
        $seriKanga = new SeriLintasan();
        $maju      = array_values(array_filter($seriKanga->peserta((array) $seriKanga->babak($this->babak['kanga'])), static fn (array $p): bool => $p['sekolah'] === 'SD KARANGAN MAJU'))[0];
        $this->assertCount(5, $maju['anggota_rinci']);
        $this->assertCount(4, $maju['anggota']);
        $this->assertMatchesRegularExpression('/^\d{4} Atlet [^,]+(, \d{4} Atlet [^,]+){3}, \d{4} Atlet [^,]+ \(cadangan\)$/', HasilLomba::teksAnggota($maju));
        $this->assertSame('Ani, Budi', HasilLomba::teksAnggota(['anggota' => ['Ani', 'Budi']]), 'Tanpa rincian: nama anggota inti.');

        // Start bersama: satu daftar Urut.
        $this->assertSame('bersama', $acara[104]['tata']);
        $this->assertSame([''], array_column($acara[104]['seri'], 'judul'));
        $this->assertStringContainsString('3 atlet', BukuAcara::htmlAcara($acara[104]));

        // Belum dibagi: kepala saja.
        $belum = BukuAcara::htmlAcara($acara[105]);
        $this->assertFalse($acara[105]['dibagi']);
        $this->assertStringContainsString(BukuAcara::BELUM_DIBAGI, $belum);
        $this->assertStringNotContainsString('Paraf', $belum);
        $this->assertStringNotContainsString('data-daftar-start', $belum);

        // Kepala acara dan sambungannya.
        $this->assertSame('Acara 101  Lari 60 m Putra · KU 10', BukuAcara::judulAcara($lari));
        $this->assertSame('Final · 07.00 WIB', BukuAcara::babakAcara($lari));
        $this->assertSame('Final · 07.00 WIB · Lanjutan', BukuAcara::babakAcara($lari, true));
        $kop = BukuAcara::kop('acara0l', BukuAcara::JUDUL_ACARA, $lari['hari'], $lari, true);
        $this->assertStringContainsString('DAFTAR START DAN PENCATATAN HASIL', $kop);
        $this->assertStringContainsString('Rabu, 9 Desember 2026', $kop);
        $this->assertStringContainsString('====', $kop);
    }

    public function testPdfBukuHalDanKaki(): void
    {
        $this->siapkanBuku();
        $data = (new BukuAcara())->data();
        $buku = BukuAcara::pdf($data, 'a4');

        $this->assertStringStartsWith('%PDF', $buku['pdf']);
        // Jadwal dua hari: halaman 1 dan 2; acara 101 mulai halaman 3, tiap acara halaman baru.
        $hal = $buku['halaman'];
        $this->assertSame(3, $hal['babak-' . $this->babak['lari']]);
        $urut = array_values($hal);
        $this->assertSame($urut, array_values(array_unique($urut)));
        $this->assertSame($urut, array_values(array_filter($urut, static fn (int $h): bool => $h >= 3)));
        sort($urut);
        $this->assertSame($urut, array_values($hal));

        // Hal. di jadwal menunjuk halaman tempat acara itu mulai.
        $teks = $this->teksPdf($buku['pdf']);
        $this->assertCount(count($hal) + 2, $teks);
        foreach ($data['acara'] as $a) {
            $this->assertStringContainsString(preg_replace('/\s+/', ' ', BukuAcara::judulAcara($a)), preg_replace('/\s+/', ' ', $teks[$hal[$a['kunci']] - 1]));
        }
        $html = BukuAcara::htmlJadwal($data['hari'][0], $hal);
        $this->assertStringContainsString('data-hal>3<', $html);

        // Kaki gaya contoh, tanpa jumlah halaman; tanpa sampul halaman 1 sudah jadwal.
        $this->assertStringContainsString('JADWAL PERLOMBAAN', $teks[0]);
        $this->assertMatchesRegularExpression('/\n\s*1\s*\|\s*M\s*I\s*L\s*K\s*L\s*I\s*F\s*E/', $teks[0]);
        $this->assertStringNotContainsString(' dari ', $teks[0]);
        $this->assertStringContainsString('{PAGENO} | ', BingkaiBuku::kaki('MilkLife Athletics'));
        $this->assertSame('7 | MILKLIFE ATHLETICS', BingkaiBuku::teksKaki('7', ' MILKLIFE   ATHLETICS'));
        // Renggang huruf dari CSS, bukan spasi di antara huruf: spasi Caladea di mPDF terlalu sempit (K295).
        $this->assertMatchesRegularExpression('/letter-spacing: [0-9.]+mm; word-spacing: [0-9.]+mm/', BingkaiBuku::kaki('MilkLife Athletics'));

        // Kaki dari Pengaturan > Buku.
        setting('Buku.kaki', 'Seri Dua');
        $this->assertStringContainsString('{PAGENO} | SERI DUA', BingkaiBuku::kaki());
    }

    public function testSampulHanyaBilaDiunggah(): void
    {
        $this->siapkanBuku();
        $data  = (new BukuAcara())->data(self::KAMIS);
        $tanpa = BukuAcara::pdf($data, 'f4');
        $this->assertSame(['babak-' . $this->babak['belum'] => 2], $tanpa['halaman']);

        $gambar = $this->folder . '/buku/' . str_repeat('a', 32) . '.png';
        file_put_contents($gambar, self::gambarPanel(420, 594));
        setting('Buku.sampul_acara', 'unggahan/buku/' . str_repeat('a', 32) . '.png');

        $dengan = BukuAcara::pdf($data, 'f4');
        $teks   = $this->teksPdf($dengan['pdf']);
        $this->assertCount(3, $teks, 'Sampul menambah satu halaman.');
        $this->assertStringNotContainsString('JADWAL PERLOMBAAN', $teks[0]);
        // Nomor halaman isi mulai 1 setelah sampul.
        $this->assertSame(['babak-' . $this->babak['belum'] => 2], $dengan['halaman']);
        $this->assertMatchesRegularExpression('/\n\s*1\s*\|\s*M/', $teks[1]);
    }

    public function testJadwalCetakDanLembarAcara(): void
    {
        $this->siapkanBuku();
        $buku = new BukuAcara();
        $data = $buku->data();

        $jadwal = BukuAcara::pdfJadwal($data['hari'], 'f4');
        $teks   = $this->teksPdf($jadwal);
        $this->assertCount(2, $teks);
        $this->assertStringContainsString('UPP', $teks[0]);
        $this->assertStringContainsString('ISHOMA', $teks[0]);
        $this->assertStringNotContainsString('Hal.', $teks[0]);

        $lembar = $buku->acaraBabak($this->babak['lari']);
        $this->assertCount(1, $lembar);
        $this->assertSame(101, $lembar[0]['kode']);
        $pdf = BukuAcara::pdfLembar($lembar, 'a4');
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('Acara 101', $this->teksPdf($pdf)[0]);
        $this->assertSame([], $buku->acaraBabak(999999));
        $this->assertSame('LembarAcara_101' . substr(BukuAcara::namaBerkas(), strlen('BukuAcara')), BukuAcara::namaBerkasLembar($lembar, $this->babak['lari']));
    }

    public function testUnduhanHanyaUntukAdmin(): void
    {
        $this->siapkanBuku();
        $alamat = ['admin/buku-acara/pdf', 'admin/jadwal-cetak/pdf?hari=' . self::RABU, 'admin/seri/babak/' . $this->babak['lari'] . '/lembar-acara/pdf'];

        foreach ($alamat as $a) {
            $this->assertBelumMasukDialihkan($a);
        }

        // Akun juri dan wasit dialihkan ke halaman perannya.
        $this->pakaiSesiAdminAsli();
        Services::resetSingle('throttler');
        $model = model(AdminModel::class, false);

        foreach ([AdminModel::PERAN_JURI => 'admin/juri', AdminModel::PERAN_WASIT => 'admin/wasit'] as $peran => $awal) {
            $id = (int) $model->insert(['nama' => 'Petugas Karangan', 'nama_pengguna' => 'petugas.' . $peran, 'peran' => $peran, 'sandi' => 'sandi-karangan-12']);

            foreach ($alamat as $a) {
                $this->withSession($this->sesiAdminAsli($id, 'Petugas Karangan'))->get($a)->assertRedirectTo(site_url($awal));
            }
        }
    }

    public function testTombolDanUnduhanPanel(): void
    {
        $this->siapkanBuku();

        $jadwal = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan');
        $jadwal->assertOK();
        $jadwal->assertSee('Unduh Buku Acara');
        $jadwal->assertSee('Unduh jadwal cetak');
        $this->assertStringContainsString(site_url('admin/buku-acara/pdf?hari=' . self::KAMIS), (string) $jadwal->getBody());

        $babak = $this->bukaSebagaiAdmin('admin/seri/babak/' . $this->babak['lari']);
        $babak->assertSee('Cetak lembar acara');
        $this->bukaSebagaiAdmin('admin/seri/babak/' . $this->babak['belum'])->assertDontSee('Cetak lembar acara');

        $buku = $this->bukaSebagaiAdmin('admin/buku-acara/pdf?hari=' . self::RABU . '&kertas=f4');
        $buku->assertOK();
        $this->assertStringStartsWith('application/pdf', $buku->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('BukuAcara_20261209', $buku->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $buku->response()->getBody());

        $cetak = $this->bukaSebagaiAdmin('admin/jadwal-cetak/pdf');
        $this->assertStringContainsString('JadwalCetak', $cetak->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $cetak->response()->getBody());

        $lembar = $this->bukaSebagaiAdmin('admin/seri/babak/' . $this->babak['lari'] . '/lembar-acara/pdf');
        $this->assertStringContainsString('LembarAcara_101', $lembar->response()->getHeaderLine('Content-Disposition'));

        foreach (['admin/seri/babak/999999/lembar-acara/pdf', 'admin/buku-acara/pdf?hari=2027-01-01', 'admin/jadwal-cetak/pdf?hari=besok'] as $alamat) {
            try {
                $this->bukaSebagaiAdmin($alamat);
                $this->fail('Seharusnya tidak ditemukan: ' . $alamat);
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testBukuAcaraRampingBersambung(): void
    {
        $this->siapkanBuku();
        $buku = new BukuAcara();
        $data = $buku->data([self::KAMIS, self::RABU]);
        $this->assertSame([self::RABU, self::KAMIS], array_column($data['hari'], 'tanggal'));
        $this->assertSame([self::RABU, self::KAMIS], $buku->hari());
        $this->assertSame(array_column($buku->data()['acara'], 'kunci'), array_column($data['acara'], 'kunci'));

        // Lengkap: tiap acara halaman baru, acara belum dibagi ikut dicetak.
        $lengkap = BukuAcara::pdf($data, 'a4');
        $this->assertCount(5, $lengkap['halaman']);

        // Ramping: acara belum dibagi dilewati (Hal. kosong), acara bersambung di halaman yang sama.
        $ramping = BukuAcara::pdf($data, 'a4', null, PilihanBukuAcara::ramping());
        $hal     = $ramping['halaman'];
        $this->assertArrayNotHasKey('babak-' . $this->babak['belum'], $hal);
        $this->assertCount(4, $hal);
        $this->assertSame(3, $hal['babak-' . $this->babak['lari']]);
        $this->assertLessThan(count(array_unique($lengkap['halaman'])), count(array_unique($hal)));
        $teks = $this->teksPdf($ramping['pdf']);
        $this->assertLessThan(count($this->teksPdf($lengkap['pdf'])), count($teks));
        $semua = implode("\n", $teks);
        $this->assertStringNotContainsString('Paraf juri', $semua);
        $this->assertStringNotContainsString('Catatan petugas', $semua);
        $this->assertStringNotContainsString('Peserta tambahan', $semua);
        $this->assertStringNotContainsString(BukuAcara::BELUM_DIBAGI, $semua);
        // Judul acara di isi, di halaman yang dicatat Hal.
        foreach ($data['acara'] as $a) {
            if (isset($hal[$a['kunci']])) {
                $this->assertStringContainsString(preg_replace('/\s+/', ' ', BukuAcara::judulAcara($a)), preg_replace('/\s+/', ' ', $teks[$hal[$a['kunci']] - 1]));
            }
        }
        $this->assertStringContainsString('data-hal>3<', BukuAcara::htmlJadwal($data['hari'][0], $hal));
        $this->assertStringNotContainsString('data-hal>', str_replace('data-hal></td>', '', BukuAcara::htmlJadwal($data['hari'][1], $hal)));

        $acara = $data['acara'][0];
        $html  = BukuAcara::htmlAcara($acara, PilihanBukuAcara::ramping(), '====');
        $this->assertStringContainsString('data-acara-sambung', $html);
        $this->assertStringContainsString('data-judul-sambung', $html);
        $this->assertSame(1, substr_count($html, 'data-judul-sambung'), 'Judul acara sekali, di heat pertama.');
        $this->assertStringNotContainsString('data-penutup-acara', $html);

        // Hanya tanpa paraf: penutup tetap, tiap acara tetap halaman baru.
        $paraf = PilihanBukuAcara::dari([PilihanBukuAcara::PARAM_PARAF => PilihanBukuAcara::NILAI_TANPA, PilihanBukuAcara::PARAM_LEWATI => 'ya']);
        $this->assertFalse($paraf->lewatiBelum);
        $this->assertFalse($paraf->bersambung());
        $html = BukuAcara::htmlAcara($acara, $paraf);
        $this->assertStringContainsString('data-susulan', $html);
        $this->assertStringContainsString('data-catatan-petugas', $html);
        $this->assertStringNotContainsString('data-paraf', $html);
        $this->assertStringNotContainsString('data-judul-sambung', $html);
        $this->assertStringContainsString('data-paraf', BukuAcara::htmlAcara($acara));
        $hanyaParaf = BukuAcara::pdf($data, 'a4', null, $paraf)['halaman'];
        $this->assertCount(5, $hanyaParaf);
        $this->assertSame(array_values($hanyaParaf), array_values(array_unique($hanyaParaf)));

        // Bersambung tanpa melewati acara belum dibagi: kepala dan kalimat belum dibagi tetap ada.
        $belum = BukuAcara::pdf($data, 'a4', null, new PilihanBukuAcara(false, true, true, true));
        $this->assertCount(5, $belum['halaman']);
        $this->assertStringContainsString(BukuAcara::BELUM_DIBAGI, implode("\n", $this->teksPdf($belum['pdf'])));

        $this->assertSame('BukuAcara_Ramping_20261209-20261210' . substr(BukuAcara::namaBerkas(), strlen('BukuAcara')), BukuAcara::namaBerkas([self::RABU, self::KAMIS], PilihanBukuAcara::ramping()));
        $this->assertSame(BukuAcara::namaBerkas(self::RABU), BukuAcara::namaBerkas([self::RABU], new PilihanBukuAcara()));
    }

    public function testNamaTanpaKarakterTakTerlihat(): void
    {
        // Nama tersalin dari WhatsApp berisi word joiner (U+2060): Courier New tidak
        // punya hurufnya, mPDF mencetak kotak dan mengulang sebagian nama.
        $this->siapkanBuku();
        $atlet = $this->db->table('atlet');
        $atlet->where('nomor_dada', '2001')->update(['nama' => "\u{2060}ZAHRA NOVIANA PUTRI"]);
        $atlet->where('nomor_dada', '2002')->update(['nama' => "ZAHRA\u{200B} NOVIANA\u{00A0}PUTRI\u{FEFF}"]);
        $this->db->table('sekolah')->limit(1)->update(['nama' => "SD\u{00AD} CONTOH\u{200E}"]);

        $migrasi = new App\Database\Migrations\BersihkanKarakterTakTerlihat(Config\Database::forge($this->DBGroup));
        $migrasi->up();
        $nama = static fn (string $bib): string => (string) db_connect()->table('atlet')->select('nama')->where('nomor_dada', $bib)->get()->getRow()->nama;
        $this->assertSame('ZAHRA NOVIANA PUTRI', $nama('2001'));
        $this->assertSame('ZAHRA NOVIANA PUTRI', $nama('2002'));
        $this->assertSame(1, $this->db->table('sekolah')->where('nama', 'SD CONTOH')->countAllResults());

        $teks = implode("\n", $this->teksPdf(BukuAcara::pdf((new BukuAcara())->data(), 'a4')['pdf']));
        $this->assertSame(4, substr_count($teks, 'ZAHRA NOVIANA PUTRI'), 'Dua atlet, dua heat lari dan Frog Jump.');
        $this->assertStringNotContainsString('PUTRIZAHRA', $teks);
        $this->assertDoesNotMatchRegularExpression('/\p{Cf}/u', $teks);

        // Isian baru dibersihkan sebelum disimpan.
        $this->assertSame('ZAHRA NOVIANA PUTRI', MasukanPeriksa::rapikanSpasi("\u{2060}ZAHRA \u{200B} NOVIANA\tPUTRI\u{0007}\u{FEFF} "));
    }

    public function testNamaTanpaEmoji(): void
    {
        // K401: emoji juga tidak punya huruf di Courier New; gejalanya sama dengan K399.
        $this->siapkanBuku();
        $atlet = $this->db->table('atlet');
        $atlet->where('nomor_dada', '2001')->update(['nama' => 'ZAHRA 😍 NOVIANA PUTRI ❤️']);
        $atlet->where('nomor_dada', '2002')->update(['nama' => "👍🏽ZAHRA NOVIANA\u{200D}🌸 PUTRI 🇮🇩"]);
        $this->db->table('sekolah')->limit(1)->update(['nama' => 'SD CONTOH ★']);
        $this->db->table('penanggung_jawab')->limit(1)->update(['nama' => '🙏']);

        $migrasi = new App\Database\Migrations\BuangEmojiNama(Config\Database::forge($this->DBGroup));
        $migrasi->up();
        $nama = static fn (string $bib): string => (string) db_connect()->table('atlet')->select('nama')->where('nomor_dada', $bib)->get()->getRow()->nama;
        $this->assertSame('ZAHRA NOVIANA PUTRI', $nama('2001'));
        $this->assertSame('ZAHRA NOVIANA PUTRI', $nama('2002'));
        $this->assertSame(1, $this->db->table('sekolah')->where('nama', 'SD CONTOH')->countAllResults());
        // Nama yang hanya emoji tidak dikosongkan.
        $this->assertSame(1, $this->db->table('penanggung_jawab')->where('nama', '🙏')->countAllResults());

        $teks = implode("\n", $this->teksPdf(BukuAcara::pdf((new BukuAcara())->data(), 'a4')['pdf']));
        $this->assertSame(4, substr_count($teks, 'ZAHRA NOVIANA PUTRI'), 'Dua atlet, dua heat lari dan Frog Jump.');
        $this->assertStringNotContainsString('PUTRIZAHRA', $teks);
        $this->assertDoesNotMatchRegularExpression('/\p{Extended_Pictographic}/u', $teks);

        // Isian baru dibersihkan; huruf beraksen, angka, dan tanda baca tetap.
        $this->assertSame('ZAHRA NOVIANA PUTRI', MasukanPeriksa::rapikanSpasi('ZAHRA ✨ NOVIANA PUTRI 👨‍👩‍👧'));
        // Keycap 1️⃣ menyisakan angkanya.
        $this->assertSame('KELAS 1', MasukanPeriksa::rapikanSpasi('KELAS 1️⃣'));
        $this->assertSame("JOSÉ O'NEIL-ÑUÑEZ, S.PD 2", MasukanPeriksa::rapikanSpasi("JOSÉ O'NEIL-ÑUÑEZ, S.PD 2"));
        $this->assertSame('SD NEGERI 1 #2', MasukanPeriksa::rapikanSpasi('SD NEGERI 1 #2'));
    }

    public function testLewatiAcaraYangSudahAdaHasilnya(): void
    {
        $this->siapkanBuku();
        $buku = new BukuAcara();
        $this->assertSame([], array_values(array_filter(array_column($buku->data()['acara'], 'ada_hasil'))));

        // Satu hasil terisi (belum terbit) sudah cukup: acara 101 dianggap sudah berlangsung.
        $baris = $this->db->table('hasil')->where('babak_id', $this->babak['lari'])->get()->getResultArray();
        $this->db->table('hasil')->where('id', $baris[0]['id'])->update(['prestasi' => 912]);
        // Keterangan saja (DNS) juga hasil.
        $this->db->table('hasil')->where('babak_id', $this->babak['putri'])->limit(1)->update(['keterangan' => 'DNS']);

        $data = (new BukuAcara())->data();
        $ada  = array_column($data['acara'], 'ada_hasil', 'kunci');
        $this->assertTrue($ada['babak-' . $this->babak['lari']]);
        $this->assertTrue($ada['babak-' . $this->babak['putri']]);
        $this->assertFalse($ada['babak-' . $this->babak['frog']]);
        $this->assertFalse($ada['babak-' . $this->babak['belum']]);

        $sisa = array_column(PilihanBukuAcara::ramping()->saring($data['acara']), 'kunci');
        $this->assertSame(['babak-' . $this->babak['frog'], 'babak-' . $this->babak['kanga']], $sisa);
        // Tanpa centang Lewati acara yang sudah ada hasilnya: tetap dicetak.
        $this->assertCount(4, PilihanBukuAcara::dari([PilihanBukuAcara::PARAM_LEWATI => PilihanBukuAcara::NILAI_LEWATI])->saring($data['acara']));
        $this->assertTrue(PilihanBukuAcara::dari([PilihanBukuAcara::PARAM_SELESAI => PilihanBukuAcara::NILAI_SELESAI])->lewatiSelesai);
        $this->assertSame('lewati', PilihanBukuAcara::ramping()->param()['selesai']);

        $pdf = BukuAcara::pdf($data, 'a4', null, PilihanBukuAcara::ramping());
        $this->assertSame($sisa, array_keys($pdf['halaman']));
        $this->assertStringNotContainsString('Acara 101', implode("\n", array_slice($this->teksPdf($pdf['pdf']), 2)));

        $halaman = $this->bukaSebagaiAdmin('admin/buku-acara');
        $halaman->assertSee('4 acara, 4 sudah dibagi, 2 sudah ada hasilnya');
        // Hitungan dekat tombol unduh menurut centang bawaan (K390 butir 3): Rabu 2 dicetak, Kamis 1 belum dibagi.
        $xpath = $this->xpathDari($halaman);
        $this->assertSame('2 acara akan dicetak, 3 dilewati', trim((string) $xpath->query('//*[@data-hitung-cetak]')->item(0)?->textContent));
        $this->assertTrue($xpath->query('//*[@data-peringatan-cetak]')->item(0)?->hasAttribute('hidden'));
        $this->assertSame(['00' => 4, '01' => 4, '10' => 2, '11' => 2], json_decode((string) $xpath->query('//li[@data-hari-buku="' . self::RABU . '"]')->item(0)?->getAttribute('data-cetak'), true));
        $this->assertSame(1, $xpath->query('//script[contains(@src, "admin-buku-acara.js")]')->length);

        // Semua acara Rabu sudah ada hasilnya: Rabu tidak dicentang bawaan (K398 butir 1), Kamis tetap; 0 dicetak memunculkan peringatan.
        foreach (['frog', 'kanga'] as $kunci) {
            $this->db->table('hasil')->where('babak_id', $this->babak[$kunci])->limit(1)->update(['keterangan' => 'DNS']);
        }
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/buku-acara'));
        $this->assertSame([self::KAMIS], array_map(static fn (DOMElement $i): string => $i->getAttribute('value'), iterator_to_array($xpath->query('//input[@name="hari[]"][@checked]'))));
        $this->assertSame('0 acara akan dicetak, 1 dilewati', trim((string) $xpath->query('//*[@data-hitung-cetak]')->item(0)?->textContent));
        $this->assertFalse($xpath->query('//*[@data-peringatan-cetak]')->item(0)?->hasAttribute('hidden'));
        // Pilihan Lewati yang sudah ada hasilnya tetap dicentang.
        $this->assertSame(1, $xpath->query('//input[@name="selesai"][@checked]')->length);
        $this->assertFalse(PilihanBukuAcara::centangBawaan([['ada_hasil' => true]]));
        $this->assertTrue(PilihanBukuAcara::centangBawaan([['ada_hasil' => true], ['ada_hasil' => false]]));
        $this->assertTrue(PilihanBukuAcara::centangBawaan([]));

        // Komponen Trilomba: dilihat dari isian komponen itu saja.
        $cek   = new ReflectionMethod(BukuAcara::class, 'adaHasil');
        $nomor = ['komponen' => [['kode' => 'lari-60', 'nama' => 'Lari 60 m'], ['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh']]];
        $p     = ['prestasi' => 1000, 'keterangan' => null, 'rincian_isian' => ['lari-60' => '9.10', 'lompat-jauh' => '']];
        $this->assertTrue($cek->invoke(null, [$p], 'Lari 60 m', $nomor));
        $this->assertFalse($cek->invoke(null, [$p], 'Lompat Jauh', $nomor));
        $this->assertFalse($cek->invoke(null, [$p], 'Tolak Peluru', $nomor));
        $this->assertTrue($cek->invoke(null, [$p], null, $nomor));
    }

    public function testMenuBukuAcara(): void
    {
        $this->siapkanBuku();
        $this->assertBelumMasukDialihkan('admin/buku-acara');
        $this->assertBelumMasukDialihkan('admin/buku-acara/unduh?hari[]=' . self::RABU);

        $halaman = $this->bukaSebagaiAdmin('admin/buku-acara');
        $halaman->assertOK();
        $halaman->assertSee('Unduh Buku Acara hari terpilih');
        $halaman->assertSee('Lewati acara yang belum dibagi');
        $halaman->assertSee('Lewati acara yang sudah ada hasilnya');
        $halaman->assertSee('4 acara, 4 sudah dibagi, 0 sudah ada hasilnya');
        $halaman->assertSee('1 acara, 0 sudah dibagi, 0 sudah ada hasilnya');
        $html = (string) $halaman->getBody();
        $this->assertStringContainsString('href="' . site_url('admin/buku-acara') . '"', $html, 'Butir menu Buku Acara.');
        $this->assertSame(5, preg_match_all('/<input type="checkbox" name="(selesai|lewati|paraf|catatan|susulan)" value="[a-z]+"[^>]* checked data-pilih-babak-unduh="hari-buku-acara"/', $html));
        $this->assertStringContainsString(esc(site_url('admin/buku-acara/unduh') . '?' . http_build_query(['hari' => [self::RABU]] + PilihanBukuAcara::ramping()->param())), $html);

        $unduh = $this->bukaSebagaiAdmin('admin/buku-acara/unduh?hari[]=' . self::KAMIS . '&hari[]=' . self::RABU . '&kertas=f4&lewati=belum&paraf=tanpa&catatan=tanpa&susulan=tanpa');
        $unduh->assertStatus(200);
        $this->assertStringStartsWith('application/pdf', $unduh->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('BukuAcara_Ramping_20261209-20261210', $unduh->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $unduh->response()->getBody());

        // Kamis hanya acara belum dibagi: dilewati semua, kembali dengan pesan; tanpa Lewati tetap bisa.
        $this->bukaSebagaiAdmin('admin/buku-acara/unduh?hari[]=' . self::KAMIS . '&lewati=belum')->assertRedirectTo(site_url('admin/buku-acara'));
        $this->assertStringContainsString('semua acara belum dibagi atau sudah ada hasilnya', (string) session('pesan_galat'));
        $kamis = $this->bukaSebagaiAdmin('admin/buku-acara/unduh?hari[]=' . self::KAMIS);
        $this->assertStringContainsString('BukuAcara_20261210', $kamis->response()->getHeaderLine('Content-Disposition'));

        $this->bukaSebagaiAdmin('admin/buku-acara/unduh')->assertRedirectTo(site_url('admin/buku-acara'));
        $this->assertSame('Pilih minimal satu hari.', session('pesan_galat'));
        $this->bukaSebagaiAdmin('admin/buku-acara/unduh?hari[]=2027-01-01')->assertRedirectTo(site_url('admin/buku-acara'));
        $this->assertStringContainsString('tidak ada di jadwal', (string) session('pesan_galat'));
    }

    public function testPaketInternasionalJadwalDanDaftarStart(): void
    {
        $this->siapkanBuku();

        // Paket Indonesia: seperti sebelum F15-22.
        Istilah::pakaiPaket('indonesia');
        $data = (new BukuAcara())->data();
        $this->assertSame('Lari 60 m Putra · KU 10', $data['hari'][0]['grup'][0]['baris'][0]['nomor']);
        $lari = array_column($data['acara'], null, 'kode')[101];
        $html = BukuAcara::htmlAcara($lari);
        foreach (['>Lint.<', '>BIB<', '>Sekolah<', '>Peringkat<', 'Waktu (d)', 'Heat 1 dari 2'] as $teks) {
            $this->assertStringContainsString($teks, $html, $teks);
        }
        $this->assertStringContainsString('Final · 07.00 WIB', BukuAcara::babakAcara($lari));

        // Paket Internasional.
        Istilah::pakaiPaket('internasional');
        $data  = (new BukuAcara())->data();
        $acara = array_column($data['acara'], null, 'kode');
        $this->assertSame('Lari 60 m Boys · AG 10', $data['hari'][0]['grup'][0]['baris'][0]['nomor']);
        $this->assertSame('Finals', $data['hari'][0]['grup'][0]['baris'][0]['babak']);
        $this->assertStringContainsString('Lari 60 m Boys · AG 10', BukuAcara::judulAcara($acara[101]));
        $html = BukuAcara::htmlAcara($acara[101]);
        foreach (['>Lane<', '>COMP<', '>Team<', '>Rank<', 'Time (d)', 'Heat 1 dari 2'] as $teks) {
            $this->assertStringContainsString($teks, $html, $teks);
        }
        foreach (['>Lint.<', '>BIB<', '>Sekolah<', '>Peringkat<'] as $teks) {
            $this->assertStringNotContainsString($teks, $html, $teks);
        }
        $this->assertStringContainsString('>Order<', BukuAcara::htmlAcara($acara[102]));
        $this->assertStringContainsString('Distance (m)', BukuAcara::htmlAcara($acara[102]));
        $this->assertStringContainsString('Lari 60 m Girls · AG 10', $acara[104]['judul']);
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

        $berkas = $this->folder . '/buku.pdf';
        file_put_contents($berkas, $pdf);

        // Simpan untuk diperiksa mata: BUKU_SIMPAN=/folder vendor/bin/phpunit --filter BukuAcara
        if (is_string(getenv('BUKU_SIMPAN')) && getenv('BUKU_SIMPAN') !== '') {
            copy($berkas, rtrim((string) getenv('BUKU_SIMPAN'), '/') . '/' . $this->name() . '-' . substr(md5($pdf), 0, 6) . '.pdf');
        }
        $teks = (string) shell_exec('pdftotext -layout ' . escapeshellarg($berkas) . ' -');

        $halaman = explode("\f", $teks);
        // pdftotext menutup setiap halaman dengan \f, jadi potongan terakhir kosong.
        array_pop($halaman);

        return $halaman;
    }

    /**
     * Rabu 9 Desember: 07.00 Lari 60 m putra KU 10 Final (101, Heat dan
     * lintasan, dua heat), 08.00 Frog Jump (102, Lapangan), 09.00 Kanga's
     * Escape (103, beregu dua regu), 10.00 UPP, 11.00 Lari 60 m putri (104,
     * Start bersama), 12.00 ISHOMA. Kamis 10 Desember: 07.00 Lari 80 m putri
     * KU 12 (105) belum dibagi.
     */
    private function siapkanBuku(): void
    {
        $status = new StatusPembayaran();
        $hasil  = new HasilLomba();
        $seri   = new SeriLintasan();

        $putra = [];
        for ($i = 1; $i <= 9; $i++) {
            $putra[] = $this->atletPanel(['nama' => 'Atlet Putra ' . $i, 'nomor_dada' => (string) (2000 + $i), 'nomor' => $i <= 4 ? ['lari60putra', 'frog'] : ['lari60putra']]);
        }
        $putra[] = $this->atletPanel(['nama' => 'Atlet Tidak Ikut', 'nomor_dada' => '2099']);
        $putri   = [];
        for ($i = 1; $i <= 3; $i++) {
            $putri[] = $this->atletPanel(['nama' => 'Atlet Putri ' . $i, 'jenis_kelamin' => 'P', 'nomor_dada' => (string) (2100 + $i), 'nomor' => ['lari60putri']]);
        }

        $maju = $this->buatPendaftaranPanel(['atlet' => [...$putra, ...$putri, ...$this->timPanel('kanga', 5)]]);
        $lain = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => $this->timPanel('kanga', 4)]);
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999916', 'nama' => 'SD KARANGAN BELUM'], 'atlet' => [$this->atletPanel(['nama' => 'Atlet Belum Lunas'])]]);
        $status->tandaiLunas($maju['id']);
        $status->tandaiLunas($lain['id']);

        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putri'])->update(['cara_start' => 'bersama']);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['cara_start' => 'lapangan', 'jenis_hasil' => 'jarak']);
        $tanpaLari = $this->db->table('atlet')->where('nama', 'Atlet Tidak Ikut')->get()->getRowArray();

        foreach ([
            'lari'  => ['lari60putra', self::RABU, '07:00:00', 101, ['jumlah_seri' => 2]],
            'frog'  => ['frog', self::RABU, '08:00:00', 102, []],
            'kanga' => ['kanga', self::RABU, '09:00:00', 103, []],
            'putri' => ['lari60putri', self::RABU, '11:00:00', 104, []],
            'belum' => ['lari80putri', self::KAMIS, '07:00:00', 105, null],
        ] as $kunci => [$nomor, $tanggal, $jam, $kode, $bagi]) {
            $id = $hasil->tambahBabak($this->idInduk[$nomor], 'Final', true, 'kosong')['id'];
            $this->db->table('babak')->where('id', $id)->update(['tanggal' => $tanggal, 'jam_mulai' => $jam, 'nomor_acara' => $kode]);
            $this->babak[$kunci] = $id;

            if ($bagi !== null) {
                $hasilBagi = $seri->bagiOtomatis($id, $bagi + ['benih' => 7]);
                $this->assertArrayNotHasKey('galat', $hasilBagi, (string) ($hasilBagi['galat'] ?? ''));
            }
        }

        // Ditandai Tidak ikut setelah dibagi: keluar dari daftar start.
        $this->db->table('atlet')->where('id', $tanpaLari['id'])->update(['ikut' => 0]);

        $sekarang = date('Y-m-d H:i:s');
        $this->db->table('butir_jadwal')->insertBatch([
            ['jenis' => 'upp', 'tanggal' => self::RABU, 'jam' => '10:00:00', 'nomor' => json_encode([$this->idInduk['lari60putra']]), 'teks' => '', 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang],
            ['jenis' => 'ishoma', 'tanggal' => self::RABU, 'jam' => '12:00:00', 'nomor' => null, 'teks' => '', 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang],
        ]);
    }
}
