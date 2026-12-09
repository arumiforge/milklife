<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SemuaHasilBabak;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Hasil\UrutPeringkat;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\DownloadResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Bantu urut peringkat (F15-27, K299) di Isian wasit dan isian hasil admin:
 * tombol Isi peringkat dari prestasi (babak satu heat), tanda prestasi sama,
 * dialog peringkat berbeda, babak beberapa heat yang peringkatnya dihitung
 * sistem dari prestasi semua heat (F17-07, K336),
 * dan simpanan yang tidak pernah ditolak karena peringkat: tanpa skrip,
 * pemberitahuannya tampil sesudah simpan. Nama dan NISN karangan.
 *
 * @internal
 */
final class BantuUrutPeringkatTest extends UjiBasisData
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

    public function testIsianWasitPunyaTombolPerHeatTandaDanDialog(): void
    {
        // Penyisihan satu heat: peringkat isian wasit dengan tombol bantu.
        $babak   = $this->babak(4, 1, false);
        $halaman = $this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);

        // Satu tombol per heat, tersembunyi sampai skrip jalan; di samping tombol Simpan.
        $this->assertSame(1, $x->query('//form[@data-form-seri]//button[@data-isi-peringkat="heat"][@hidden][@type="button"][normalize-space(.)="Isi peringkat dari prestasi"][following-sibling::button[@data-tombol-simpan-seri]]')->length);
        $this->assertSame(0, $x->query('//*[@data-isi-peringkat="gabungan"]')->length);
        // Tanda prestasi sama di setiap kartu, tersembunyi.
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//*[@data-tanda-sama][@hidden][contains(., "' . UrutPeringkat::TANDA_SAMA . '")]')->length);
        // Dialog Tetap simpan / Periksa lagi.
        $this->assertSame(1, $x->query('//dialog[@data-dialog-peringkat][.//*[@data-daftar-beda]][.//button[@data-jawab-peringkat="simpan"][normalize-space(.)="Tetap simpan"]][.//button[@data-jawab-peringkat="periksa"][normalize-space(.)="Periksa lagi"]]')->length);
        $this->assertSame(1, $x->query('//*[@data-halaman-wasit][@data-jenis-hasil="waktu"][@data-gabungan="0"]')->length);
        // Logika urut dimuat sebelum skrip Isian wasit; tanpa skrip sebaris.
        $this->assertSame(1, $x->query('//script[contains(@src, "urut-peringkat.js")][following-sibling::script[contains(@src, "admin-wasit.js")]]')->length);
        $this->assertSame(0, $x->query('//script[not(@src)] | //*[@style]')->length);

        // Teks baru tanpa "tidak menghitung peringkat".
        $body = (string) $halaman->getBody();
        $this->assertStringNotContainsString('tidak menghitung peringkat', $body);
        $this->assertStringContainsString('peringkat yang disimpan adalah keputusan wasit', $body);
    }

    public function testBabakBeberapaHeatPeringkatDihitungSistem(): void
    {
        // Penyisihan Heat dan lintasan dua heat: peringkat gabungan dihitung sistem (K336).
        $babak = $this->babak(4, 2, false);
        $x     = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));

        $this->assertSame(0, $x->query('//*[@data-isi-peringkat]')->length);
        $this->assertSame(1, $x->query('//*[@data-halaman-wasit][@data-gabungan="1"]')->length);
        $this->assertSame(4, $x->query('//li[@data-kartu-wasit]//input[@data-isian-wasit="peringkat"][@readonly][@data-peringkat-otomatis]')->length);
        $this->assertSame(1, $x->query('//*[@data-peringkat-gabungan][contains(., "dihitung sistem")]')->length);
        $this->assertSame(0, $x->query('//*[@data-peringkat-gabungan]//a')->length);

        // Admin di halaman yang sama mendapat tautan Semua hasil.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak));
        $this->assertSame(1, $x->query('//*[@data-peringkat-gabungan][.//a[contains(@href, "admin/hasil/babak/' . $babak . '/semua")]]')->length);

        // Isian hasil admin babak yang sama: tanpa tombol bantu, kotak peringkat hanya dibaca,
        // kolom Heat, dan Kosongkan untuk Lint. dan Tiba saja.
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak));
        $this->assertSame(1, $admin->query('//form[@data-form-hasil-babak][@data-gabungan="1"]')->length);
        $this->assertSame(0, $admin->query('//*[@data-bantu-peringkat]')->length);
        $this->assertSame(4, $admin->query('//input[@data-kotak="peringkat"][@readonly][@data-peringkat-otomatis]')->length);
        $this->assertSame(4, $admin->query('//tr[@data-baris-hasil]/td[@data-heat-baris]')->length);
        $this->assertSame(['lintasan', 'urutan_tiba'], array_map(static fn (DOMElement $b): string => $b->getAttribute('data-kosongkan'), iterator_to_array($admin->query('//th/button[@data-kosongkan][@hidden]'))));
        $this->assertSame(1, $admin->query('//a[@data-tautan-semua-hasil][contains(@href, "admin/hasil/babak/' . $babak . '/semua")]')->length);

        // Satu heat: Kosongkan juga untuk Rank, tanpa kolom Heat yang dipecah.
        $satu = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $this->babak(2, 1)));
        $this->assertSame(['peringkat', 'lintasan', 'urutan_tiba'], array_map(static fn (DOMElement $b): string => $b->getAttribute('data-kosongkan'), iterator_to_array($satu->query('//th/button[@data-kosongkan]'))));
        $this->assertSame(0, $satu->query('//a[@data-tautan-semua-hasil]')->length);
    }

    public function testWasitPeringkatBerbedaTetapTersimpanDenganPeringatan(): void
    {
        $babak = $this->babak(2, 1, false);
        [$a, $b] = array_values($this->baris($babak, 1));

        // Peringkat tertukar: tetap tersimpan seperti diisi (rekap wasit final).
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '2', 'prestasi' => '9,80', 'versi' => '0'],
            $b['id'] => ['peringkat' => '1', 'prestasi' => '10,10', 'versi' => '0'],
        ]);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame('Heat 1 tersimpan. 2 baris berubah.', $jawab['pesan']);
        $this->assertSame(['2', '1'], [$this->peringkat($a['id']), $this->peringkat($b['id'])]);
        $this->assertStringStartsWith(UrutPeringkat::JUDUL_BEDA . ' BIB ', (string) $jawab['peringatan']);
        $this->assertStringContainsString($a['nama'] . ' (diisi 2, menurut prestasi 1)', (string) $jawab['peringatan']);
        $this->assertStringContainsString($b['nama'] . ' (diisi 1, menurut prestasi 2)', (string) $jawab['peringatan']);

        // Sesuai urutan prestasi: tanpa peringatan.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '1', 'prestasi' => '9,80', 'versi' => '1'],
            $b['id'] => ['peringkat' => '2', 'prestasi' => '10,10', 'versi' => '1'],
        ]);
        $this->assertSame(['tersimpan', null], [$jawab['status'], $jawab['peringatan']]);

        // Prestasi sama dengan peringkat berbeda bukan perbedaan.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '2', 'prestasi' => '10,10', 'versi' => '2'],
            $b['id'] => ['peringkat' => '1', 'prestasi' => '10,10', 'versi' => '2'],
        ]);
        $this->assertSame(['tersimpan', null], [$jawab['status'], $jawab['peringatan']]);
    }

    public function testWasitTanpaSkripPemberitahuanSesudahSimpan(): void
    {
        $babak = $this->babak(2, 1, false);
        [$a, $b] = array_values($this->baris($babak, 1));

        $hasil = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => '1', 'hasil' => [
            $a['id'] => ['peringkat' => '1', 'prestasi' => '11,00', 'versi' => '0'],
            $b['id'] => ['peringkat' => '2', 'prestasi' => '10,00', 'versi' => '0'],
        ]], UjiHalaman::SESI_WASIT);
        $this->assertBerhasilDialihkan($hasil, 'admin/wasit/babak/' . $babak . '?seri=1#seri-1', 'Heat 1 tersimpan. 2 baris berubah.');
        $hasil->assertSessionHas('pesan_peringatan');
        $this->assertStringStartsWith(UrutPeringkat::JUDUL_BEDA, (string) session('pesan_peringatan'));
        $this->assertSame(['1', '2'], [$this->peringkat($a['id']), $this->peringkat($b['id'])]);

        // Pesan kilat kuning tampil di halaman sesudahnya.
        session()->setFlashdata('pesan_peringatan', (string) session('pesan_peringatan'));
        $pesan = view('tata_letak/_pesan_tw');
        $this->assertStringContainsString('data-pesan="pesan_peringatan"', $pesan);
        $this->assertStringContainsString('bg-yellow-50', $pesan);
        $this->assertStringContainsString(esc($b['nama']) . ' (diisi 2, menurut prestasi 1)', $pesan);
    }

    public function testWasitBeberapaHeatPeringkatGabunganDariPrestasi(): void
    {
        $babak = $this->babak(4, 2);
        [$a1, $b1] = array_values($this->baris($babak, 1));
        [$a2, $b2] = array_values($this->baris($babak, 2));

        // Heat 1: isian peringkat diabaikan, dihitung dari waktu yang ada.
        $jawab = $this->simpan($babak, 1, [
            $a1['id'] => ['peringkat' => '7', 'prestasi' => '10,00', 'versi' => '0'],
            $b1['id'] => ['peringkat' => '1', 'prestasi' => '10,50', 'versi' => '0'],
        ]);
        $this->assertSame(['tersimpan', null], [$jawab['status'], $jawab['peringatan']]);
        $this->assertSame(['1', '2'], [$this->peringkat($a1['id']), $this->peringkat($b1['id'])]);

        // Heat 2 masuk di antara: peringkat semua heat bergeser, tanpa menaikkan versi heat 1.
        $jawab = $this->simpan($babak, 2, [
            $a2['id'] => ['peringkat' => '1', 'prestasi' => '9,90', 'versi' => '0'],
            $b2['id'] => ['peringkat' => '2', 'prestasi' => '11,00', 'versi' => '0'],
        ]);
        $this->assertSame(['tersimpan', null], [$jawab['status'], $jawab['peringatan']]);
        $this->assertSame(['2', '3', '1', '4'], [$this->peringkat($a1['id']), $this->peringkat($b1['id']), $this->peringkat($a2['id']), $this->peringkat($b2['id'])]);
        $this->assertSame('2', $jawab['peringkat_babak'][(string) $a1['id']]);
        // Versi heat 1 tetap 1 (naik sekali oleh simpanan heat 1 sendiri).
        $this->assertSame('1', (string) $this->db->table('hasil')->select('versi')->where('id', $a1['id'])->get()->getRow()->versi);

        // Heat 1 disimpan lagi dengan versi lamanya: tidak bentrok.
        $jawab = $this->simpan($babak, 1, [
            $a1['id'] => ['peringkat' => '2', 'prestasi' => '10,00', 'versi' => '1'],
            $b1['id'] => ['peringkat' => '3', 'prestasi' => '12,00', 'versi' => '1'],
        ]);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame(['2', '4', '1', '3'], [$this->peringkat($a1['id']), $this->peringkat($b1['id']), $this->peringkat($a2['id']), $this->peringkat($b2['id'])]);
    }

    public function testIsianHasilAdminTombolDanPemberitahuan(): void
    {
        $babak   = $this->babak(3, 1, false);
        $halaman = $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);

        $this->assertSame(1, $x->query('//form[@data-form-hasil-babak][@data-jenis-hasil="waktu"][@data-gabungan="0"]//*[@data-bantu-peringkat][@hidden]//button[@data-isi-peringkat="heat"][normalize-space(.)="Isi peringkat dari prestasi"]')->length);
        $this->assertSame(1, $x->query('//form[@data-form-hasil-babak]//input[@type="hidden"][@name="tetap_simpan"][@value="0"]')->length);
        $this->assertSame(3, $x->query('//tr[@data-baris-hasil][@data-seri="1"][@data-nama-baris][.//input[@data-kotak="peringkat"]][.//input[@data-kotak="prestasi"]][.//select[@data-kotak="keterangan"]][.//*[@data-tanda-sama][@hidden]]')->length);
        $this->assertSame(1, $x->query('//dialog[@data-dialog-peringkat]')->length);
        $this->assertSame(1, $x->query('//script[contains(@src, "urut-peringkat.js")][following-sibling::script[contains(@src, "admin-hasil-babak.js")]]')->length);
        $this->assertStringNotContainsString('Sistem tidak menghitung peringkat', (string) $halaman->getBody());

        [$a, $b, $c] = array_values($this->baris($babak, 1));
        $isian = [
            $a['id'] => ['peringkat' => '1', 'prestasi' => '12,00', 'keterangan' => ''],
            $b['id'] => ['peringkat' => '2', 'prestasi' => '11,00', 'keterangan' => ''],
            $c['id'] => ['peringkat' => '3', 'prestasi' => '', 'keterangan' => 'DNS'],
        ];

        // Peringkat berbeda tetap tersimpan, lalu diberitahukan.
        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak, ['hasil' => $isian]);
        $this->assertBerhasilDialihkan($hasil, 'admin/hasil/babak/' . $babak, 'Hasil tersimpan apa adanya.');
        $hasil->assertSessionHas('pesan_peringatan');
        $this->assertStringContainsString($a['nama'] . ' (diisi 1, menurut prestasi 2)', (string) session('pesan_peringatan'));
        $this->assertStringNotContainsString($c['nama'], (string) session('pesan_peringatan'));
        $this->assertSame(['1', '2', null], [$this->peringkat($a['id']), $this->peringkat($b['id']), $this->peringkat($c['id'])]);

        // Sudah dijawab Tetap simpan di dialog: tidak diberitahukan lagi.
        $_SESSION = [];
        $hasil = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak, ['hasil' => $isian, 'tetap_simpan' => '1']);
        $this->assertBerhasilDialihkan($hasil, 'admin/hasil/babak/' . $babak, 'Hasil tersimpan apa adanya.');
        $hasil->assertSessionMissing('pesan_peringatan');
    }

    public function testHalamanSemuaHasilUrutTerbaikDanTerapkan(): void
    {
        // Hasil lama sebelum K336: peringkat per heat tersimpan langsung di basis data.
        $babak = $this->babak(4, 2, false);
        [$a1, $b1] = array_values($this->baris($babak, 1));
        [$a2, $b2] = array_values($this->baris($babak, 2));
        $isi = [$a1['id'] => [1000, 1], $b1['id'] => [1100, 2], $a2['id'] => [990, 1], $b2['id'] => [1200, 2]];

        foreach ($isi as $id => [$prestasi, $peringkat]) {
            $this->db->table('hasil')->where('id', $id)->update(['prestasi' => $prestasi, 'peringkat' => $peringkat]);
        }
        $hasil = new HasilLomba();
        $this->assertSame([[$babak, 3]], array_map(static fn (array $b): array => [$b['id'], $b['beda']], $hasil->babakPeringkatBeda()));

        // Halaman Semua hasil: urut waktu tercepat dari semua heat, tombol Terapkan.
        $halaman = $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak . '/semua');
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);
        $urut = [$a2['id'], $a1['id'], $b1['id'], $b2['id']];
        $this->assertSame(array_map('strval', $urut), array_map(static fn (DOMElement $e): string => $e->getAttribute('data-baris-semua'), iterator_to_array($x->query('//table[@data-tabel-semua-hasil]//tr[@data-baris-semua]'))));
        $this->assertSame(['1', '2', '3', '4'], array_map(static fn (DOMElement $e): string => trim($e->textContent), iterator_to_array($x->query('//tr[@data-baris-semua]/td[@data-pg]'))));
        $this->assertSame(1, $x->query('//*[@data-peringkat-belum-sama]//form[@method="post"][contains(@action, "admin/hasil/babak/' . $babak . '/semua/terapkan")]')->length);

        // Excel dengan urutan yang sama, ditambah heat asal dan peringkat di heat.
        $lembar = SemuaHasilBabak::dari($babak, $hasil)->excel()->lembar()->getSheet(0)->toArray();
        $this->assertSame(['Rank gabungan', 'BIB', 'Nama', 'Sekolah', 'Heat', 'Lintasan', 'Rank di heat'], array_slice($lembar[0], 0, 7));
        $this->assertSame([[1, 2, 1], [2, 1, 1], [3, 1, 2], [4, 2, 2]], array_map(static fn (array $r): array => [(int) $r[0], (int) $r[4], (int) $r[6]], array_slice($lembar, 1, 4)));

        // PDF diunduh sebagai berkas.
        $pdf = $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak . '/semua/pdf');
        $pdf->assertOK();
        $this->assertStringStartsWith('application/pdf', $pdf->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('Semua_Hasil_', $pdf->response()->getHeaderLine('Content-Disposition'));

        // Terapkan: peringkat resmi jadi gabungan, tanpa menaikkan versi.
        $terapkan = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak . '/semua/terapkan', []);
        $terapkan->assertRedirectTo(site_url('admin/hasil/babak/' . $babak . '/semua'));
        $this->assertSame(['2', '3', '1', '4'], [$this->peringkat($a1['id']), $this->peringkat($b1['id']), $this->peringkat($a2['id']), $this->peringkat($b2['id'])]);
        $this->assertSame('0', (string) $this->db->table('hasil')->select('versi')->where('id', $a1['id'])->get()->getRow()->versi);
        $this->assertSame([], $hasil->babakPeringkatBeda());
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak . '/semua'))->query('//*[@data-peringkat-belum-sama]')->length);

        // Final satu heat (semua 6 atlet nomor ini) tidak berperingkat gabungan: tanpa tombol Terapkan.
        $satu = $this->babak(2, 1);
        $x    = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $satu . '/semua'));
        $this->assertSame(6, $x->query('//tr[@data-baris-semua]')->length);
        $this->assertSame(0, $x->query('//*[@data-peringkat-belum-sama]')->length);
    }

    public function testTambahBabakLolosMemakaiPeringkatGabungan(): void
    {
        // Penyisihan dua heat dengan peringkat per heat lama (sebelum K336).
        $babak = $this->babak(4, 2, false);
        [$a1, $b1] = array_values($this->baris($babak, 1));
        [$a2, $b2] = array_values($this->baris($babak, 2));

        foreach ([$a1['id'] => [1000, 1], $b1['id'] => [1100, 2], $a2['id'] => [1200, 1], $b2['id'] => [1300, 2]] as $id => [$prestasi, $peringkat]) {
            $this->db->table('hasil')->where('id', $id)->update(['prestasi' => $prestasi, 'peringkat' => $peringkat]);
        }

        // Dua teratas = dua tercepat dari semua heat, bukan juara tiap heat.
        $hasil = new HasilLomba();
        $baru  = $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'lolos', $babak, 2);
        $this->assertArrayHasKey('id', $baru);
        $atlet = array_column($this->db->table('hasil')->select('id, atlet_id')->whereIn('id', [$a1['id'], $b1['id']])->get()->getResultArray(), 'atlet_id', 'id');
        $lolos = array_map('intval', array_column($this->db->table('hasil')->select('atlet_id')->where('babak_id', $baru['id'])->orderBy('atlet_id')->get()->getResultArray(), 'atlet_id'));
        $harap = array_map('intval', array_values($atlet));
        sort($harap);
        $this->assertSame($harap, $lolos);
    }

    public function testUnduhanHanyaHasilGabunganUrutTerbaik(): void
    {
        // Penyisihan dua heat dengan peringkat per heat lama (sebelum K336).
        $babak = $this->babak(4, 2, false);
        [$a1, $b1] = array_values($this->baris($babak, 1));
        [$a2, $b2] = array_values($this->baris($babak, 2));

        foreach ([$a1['id'] => [1000, 1], $b1['id'] => [1300, 2], $a2['id'] => [1100, 1], $b2['id'] => [1200, 2]] as $id => [$prestasi, $peringkat]) {
            $this->db->table('hasil')->where('id', $id)->update(['prestasi' => $prestasi, 'peringkat' => $peringkat]);
        }

        $nomorId = $this->idInduk['lari60putra'];
        $harap   = [$a1['nama'], $a2['nama'], $b2['nama'], $b1['nama']];

        // Menu Unduh: pilihan semua heat dan gabungan, lalu gabungan urut terbaik (F17-18, K343).
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomorId));
        $this->assertSame(1, $x->query('//a[@data-unduh-gabungan="pdf"][contains(@href, "/hasil/nomor/' . $nomorId . '/gabungan/pdf")][contains(., "PDF gabungan urut terbaik")]')->length);
        $this->assertSame(1, $x->query('//a[@data-unduh-gabungan="excel"][contains(@href, "/hasil/nomor/' . $nomorId . '/gabungan/excel")]')->length);
        $this->assertSame(1, $x->query('//a[contains(@href, "/hasil/nomor/' . $nomorId . '/pdf")][contains(., "PDF semua heat dan gabungan")]')->length);

        // PDF: tanpa tabel per heat, satu tabel gabungan urut prestasi terbaik.
        $hasil  = new HasilLomba();
        $nomor  = $hasil->nomor($nomorId);
        $semua  = new UnduhanHasil($nomor, $hasil->semuaBabak($nomor));
        $gabung = new UnduhanHasil($nomor, $hasil->semuaBabak($nomor), true);
        $this->assertSame(2, substr_count($semua->html(), 'data-heat'));
        $html = $gabung->html();
        $this->assertSame(0, substr_count($html, 'data-heat'));
        $this->assertSame(1, substr_count($html, 'data-gabungan'));
        $letak = array_map(static fn (string $n): int|false => strpos($html, $n), $harap);
        $urut  = $letak;
        sort($urut);
        $this->assertSame($urut, $letak, 'Urut prestasi terbaik semua heat.');
        $this->assertStringStartsWith('%PDF', $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomorId . '/gabungan/pdf')->response()->getBody());
        $this->assertSame('Hasil_gabungan_', substr(UnduhanHasil::namaBerkas($nomor, 'pdf', true), 0, 15));

        // Excel: baris urut terbaik dengan peringkat gabungan.
        $tanggapan = $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomorId . '/gabungan/excel')->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-gabungan-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            $lembar = IOFactory::load($berkas)->getSheet(0)->toArray();
        } finally {
            @unlink($berkas);
        }

        $kolomNama = array_search('Nama', $lembar[0], true);
        $this->assertSame($harap, array_column(array_slice($lembar, 1), $kolomNama));
        $this->assertSame([1, 2, 3, 4], array_map('intval', array_column(array_slice($lembar, 1), 0)));
    }

    // ---------- Pembantu ----------

    /**
     * Babak Lari 60 m putra (Heat dan lintasan) dengan `$jumlah` atlet Lunas, dibagi ke `$seri` heat.
     */
    private function babak(int $jumlah, int $seri, bool $final = true): int
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => ['lari60putra']]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], $final ? 'Final' : 'Penyisihan', $final, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => $seri]);

        return $id;
    }

    /**
     * Baris hasil satu heat beserta nama peserta, urut id.
     *
     * @return array<int, array{id: int, nama: string}>
     */
    private function baris(int $babak, int $seri): array
    {
        $nama = [];

        foreach ((new HasilLomba())->hasilBabak($babak, (new HasilLomba())->babak($babak)['nomor']) as $h) {
            $nama[$h['id']] = $h['nama'];
        }

        $hasil = [];

        foreach ($this->db->table('hasil')->select('id')->where('babak_id', $babak)->where('seri', $seri)->orderBy('id')->get()->getResultArray() as $h) {
            $hasil[(int) $h['id']] = ['id' => (int) $h['id'], 'nama' => $nama[(int) $h['id']] ?? ''];
        }

        return $hasil;
    }

    private function peringkat(int $id): ?string
    {
        $nilai = $this->db->table('hasil')->select('peringkat')->where('id', $id)->get()->getRow()?->peringkat;

        return $nilai === null ? null : (string) $nilai;
    }

    /**
     * Simpan satu heat sebagai wasit seperti `admin-wasit.js`.
     *
     * @param array<int, array<string, string>> $isian
     *
     * @return array<string, mixed>
     */
    private function simpan(int $babak, int $seri, array $isian): array
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $jawaban = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => (string) $seri, 'hasil' => $isian], UjiHalaman::SESI_WASIT);
        $this->withHeaders([]);
        $jawaban->assertStatus(200);

        return (array) json_decode((string) $jawaban->getJSON(), true);
    }
}
