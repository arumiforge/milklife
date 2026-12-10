<?php

use App\Controllers\JadwalController;
use App\Libraries\Flyer\FlyerJadwal;
use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\Istilah;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Flyer JPG (F14-07, K242, K251): jadwal per hari (admin dan publik
 * bertembolok), hasil final hanya nomor terbit, juara umum per kelompok
 * umur, dan daftar start per heat; satu gambar JPG, lebih dari satu ZIP
 * (panel admin). Jadwal publik selalu JPG per gambar (F16-04, K320).
 * Istilah (F15-22): tulisan flyer mengikuti paket Pengaturan > Istilah.
 * Nama atlet dan sekolah karangan.
 *
 * @internal
 */
final class FlyerJpgTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const HARI = '2099-12-09';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        setting()->forget('Acara.tanggal_mulai');
        setting()->forget('Acara.tanggal_selesai');
        setting('Acara.tempat', 'Stadion Karangan');
        Services::resetSingle('throttler');
        service('cache')->clean();
        $this->hapusTembolok();
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        $this->hapusTembolok();
        $this->bersihkanBerkasPanel();
        Istilah::pakaiPaket('indonesia');
        Istilah::lupakan();
        parent::tearDown();
    }

    public function testHanyaUntukAdmin(): void
    {
        foreach (['admin/jadwal-pertandingan/' . self::HARI . '/jpg', 'admin/hasil/nomor/1/jpg', 'admin/klasemen/jpg', 'admin/klasemen/jpg/ku-1', 'admin/seri/babak/1/jpg'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }
    }

    public function testJadwalAdminDanPublikBertembolok(): void
    {
        $babak = $this->penyisihanDanFinal(3);
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '07:30', 'lokasi' => '']);

        // Admin: tombol per hari dan JPG langsung.
        $halaman = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan');
        $this->assertSame(site_url('admin/jadwal-pertandingan/' . self::HARI . '/jpg'), $this->xpathDari($halaman)->query('//a[@data-flyer-jpg="jadwal"]')->item(0)?->getAttribute('href'));

        $admin = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan/' . self::HARI . '/jpg');
        $this->assertJpg($admin, 'Flyer_Jadwal_20991209');

        // Publik: 404 selama halaman Jadwal mati.
        try {
            $this->get('jadwal/' . self::HARI . '/jpg');
            $this->fail('Halaman Jadwal mati seharusnya 404.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }

        setting('HalamanDepan.tampil_jadwal', true);
        $this->assertSame(site_url('jadwal/' . self::HARI . '/jpg'), $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI)))->query('//a[@data-unduh-jpg]')->item(0)?->getAttribute('href'));

        $publik = $this->get('jadwal/' . self::HARI . '/jpg');
        // Publik (K320): selalu JPG bernama hari, tanpa nomor bila hanya satu gambar.
        $this->assertJpg($publik, 'jadwal-' . JadwalPertandingan::penggalHari(self::HARI));
        $tembolok = glob(UnduhanFlyer::folderTembolok() . 'jadwal-20991209-*.jpg') ?: [];
        $this->assertCount(1, $tembolok);
        $this->assertSame((string) file_get_contents($tembolok[0]), $publik->response()->getBody());

        // Unduhan berulang memakai tembolok; jadwal berubah = berkas baru, yang lama dihapus.
        file_put_contents($tembolok[0], 'DARI-TEMBOLOK');
        $this->assertSame('DARI-TEMBOLOK', $this->get('jadwal/' . self::HARI . '/jpg')->response()->getBody());

        (new JadwalPertandingan())->simpan($babak['final'], ['tanggal' => self::HARI, 'jam_mulai' => '10:00', 'lokasi' => '']);
        $this->assertJpg($this->get('jadwal/' . self::HARI . '/jpg'), 'jadwal-' . JadwalPertandingan::penggalHari(self::HARI));
        $baru = glob(UnduhanFlyer::folderTembolok() . 'jadwal-20991209-*') ?: [];
        $this->assertCount(1, $baru);
        $this->assertNotSame($tembolok[0], $baru[0]);

        // Hari tanpa jadwal: 404.
        try {
            $this->get('jadwal/2099-12-31/jpg');
            $this->fail('Hari tanpa jadwal seharusnya 404.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }

        // Dibatasi per alamat IP seperti PDF; hitungan dimulai dari nol.
        service('cache')->clean();
        Services::resetSingle('throttler');
        service('throttler')->setTestTime(time());

        for ($i = 0; $i < JadwalController::BATAS_UNDUHAN; $i++) {
            $this->get('jadwal/' . self::HARI . '/jpg')->assertOK();
        }

        $this->assertSame(429, $this->get('jadwal/' . self::HARI . '/jpg')->response()->getStatusCode());
    }

    public function testJadwalPublikBanyakGambarPerNomorTanpaZip(): void
    {
        // 12 babak berkode 101–112 di satu hari: 10 baris per gambar = dua gambar.
        $sekarang = date('Y-m-d H:i:s');

        for ($i = 1; $i <= 12; $i++) {
            $this->db->table('babak')->insert([
                'nomor_lomba_id' => $this->idInduk['lari60putra'], 'nama' => 'Babak ' . $i, 'final' => 0, 'urutan' => $i,
                'tanggal' => self::HARI, 'jam_mulai' => sprintf('%02d:00:00', 6 + $i), 'nomor_acara' => 100 + $i,
                'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang,
            ]);
        }

        $this->assertSame([['ke' => 1, 'kode' => '101–110'], ['ke' => 2, 'kode' => '111–112']], (new UnduhanFlyer())->daftarGambarJadwal(self::HARI));
        $this->assertNull((new UnduhanFlyer())->daftarGambarJadwal('2099-12-31'));

        // Halaman: JPG membuka menu Gambar 1, Gambar 2 (dengan rentang kode) dan Semua gambar (tersembunyi tanpa skrip).
        setting('HalamanDepan.tampil_jadwal', true);
        $halaman = $this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI));
        $xpath   = $this->xpathDari($halaman);
        $alamat  = site_url('jadwal/' . self::HARI . '/jpg');
        $this->assertSame(1, $xpath->query('//details[@data-unduh-gambar]/summary[@data-unduh-jpg]')->length);
        $this->assertSame(0, $xpath->query('//a[@data-unduh-jpg]')->length);
        $butir = $xpath->query('//details[@data-unduh-gambar]//a[@data-gambar-jadwal]');
        $this->assertSame([$alamat . '?gambar=1', $alamat . '?gambar=2'], array_map(static fn (DOMElement $a): string => $a->getAttribute('href'), iterator_to_array($butir)));
        $this->assertSame(['Gambar 1 (kode 101–110)', 'Gambar 2 (kode 111–112)'], array_map(static fn (DOMElement $a): string => trim((string) preg_replace('/\s+/', ' ', $a->textContent)), iterator_to_array($butir)));
        $this->assertSame('', $xpath->query('//details[@data-unduh-gambar]//*[@data-semua-gambar]')->item(0)?->getAttribute('hidden'));
        $this->assertStringContainsString('"' . aset('js/unduh-gambar.js') . '"', $halaman->getBody());

        // Tiap gambar JPG sendiri; tanpa `gambar` = gambar 1; tidak pernah ZIP.
        $penggal = JadwalPertandingan::penggalHari(self::HARI);
        $satu    = $this->get('jadwal/' . self::HARI . '/jpg', ['gambar' => '1']);
        $this->assertJpg($satu, 'jadwal-' . $penggal . '-1');
        $isiSatu = (string) $satu->response()->getBody();
        $dua     = $this->get('jadwal/' . self::HARI . '/jpg', ['gambar' => '2']);
        $this->assertJpg($dua, 'jadwal-' . $penggal . '-2');
        $this->assertNotSame($isiSatu, (string) $dua->response()->getBody());
        $this->assertSame($isiSatu, (string) $this->get('jadwal/' . self::HARI . '/jpg')->response()->getBody());
        $this->assertCount(2, glob(UnduhanFlyer::folderTembolok() . 'jadwal-20991209-*.jpg') ?: []);
        $this->assertSame([], glob(UnduhanFlyer::folderTembolok() . '*.zip') ?: []);

        // Nomor gambar di luar rentang atau bukan angka: 404.
        foreach (['0', '3', 'dua', '-1', '1.5'] as $salah) {
            try {
                $this->get('jadwal/' . self::HARI . '/jpg', ['gambar' => $salah]);
                $this->fail('gambar=' . $salah . ' seharusnya 404.');
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        // ZIP panel admin tetap.
        $this->isiZip($this->bukaSebagaiAdmin('admin/jadwal-pertandingan/' . self::HARI . '/jpg'), 'Flyer_Jadwal_20991209');
    }

    public function testJadwalPublikSatuGambarJpgLangsungDanStatusKuHanyaPembacaLayar(): void
    {
        $babak = $this->penyisihanDanFinal(0);
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '07:30', 'lokasi' => '']);
        setting('HalamanDepan.tampil_jadwal', true);
        $xpath = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI)));
        $hari  = JadwalPertandingan::namaHari(self::HARI);

        // Teks Unduh (bukan tombol), lalu ikon PDF dan JPG tanpa bingkai tombol, bernama lengkap (F17-39, K365).
        $baris = '//*[@data-baris-unduh-jadwal]';
        $this->assertSame('Unduh', trim((string) $xpath->query($baris . '/span[1]')->item(0)?->textContent));
        $pdf = $xpath->query($baris . '//a[@data-unduh-jadwal]')->item(0);
        $this->assertSame('Unduh jadwal ' . $hari . ' (PDF)', $pdf?->getAttribute('aria-label'));
        $this->assertSame('pdf', $pdf?->getAttribute('data-tombol-unduh'));
        $jpg = $xpath->query($baris . '//a[@data-unduh-jpg]')->item(0);
        $this->assertSame('Unduh jadwal ' . $hari . ' (JPG)', $jpg?->getAttribute('aria-label'));
        $this->assertSame('jpg', $jpg?->getAttribute('data-tombol-unduh'));
        foreach ([$pdf, $jpg] as $ikon) {
            $this->assertStringNotContainsString('border', (string) $ikon?->getAttribute('class'));
        }
        $this->assertSame(0, $xpath->query('//details[@data-unduh-gambar]')->length);

        // Status chip KU (K320 butir 3): tetap diumumkan, tidak tampil.
        $status = $xpath->query('//*[@data-saring-ku-status]')->item(0);
        $this->assertSame(['sr-only', 'polite'], [$status?->getAttribute('class'), $status?->getAttribute('aria-live')]);
    }

    public function testHasilBelumTerbitDitolakDanBanyakBarisJadiZip(): void
    {
        $babak = $this->penyisihanDanFinal(0);
        $this->sekolahDenganAtlet(['20000001' => 3, '20000002' => 3, '20000003' => 3]);
        $hasil = new HasilLomba();
        $final = $hasil->tambahBabak($this->idInduk['lari60putri'], 'Final', true, 'kosong')['id'];
        $this->assertGreaterThan(0, $final);
        $hasil->aturPeserta($babak['final'], array_keys($hasil->calon($hasil->nomor($this->idInduk['lari60putra']))));

        $isian = [];

        foreach ($this->db->table('hasil')->where('babak_id', $babak['final'])->orderBy('id')->get()->getResultArray() as $i => $h) {
            $isian[(int) $h['id']] = ['prestasi' => '9,' . (10 + $i), 'peringkat' => (string) ($i + 1)];
        }

        $this->assertCount(9, $isian);
        $this->assertSame([], $hasil->simpanHasil($babak['final'], $isian));
        $nomor = $this->idInduk['lari60putra'];

        // Belum terbit: tanpa tombol, unduhan ditolak.
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor))->query('//a[@data-flyer-jpg="hasil"]')->length);
        $ditolak = $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/jpg');
        $this->assertGagalDialihkan($ditolak, 'admin/hasil/nomor/' . $nomor, 'Flyer hasil hanya untuk nomor yang sudah terbit. Terbitkan hasil Lari 60 m putra KU 10 dulu.');

        // Terbit: 9 baris = dua gambar dalam ZIP.
        $hasil->terbitkan($nomor, true);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor))->query('//a[@data-flyer-jpg="hasil"][@href="' . site_url('admin/hasil/nomor/' . $nomor . '/jpg') . '"]')->length);
        $zip = $this->isiZip($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/jpg'), 'Flyer_Hasil_KU10Lari60mputra');
        $this->assertSame(['_1.jpg', '_2.jpg'], array_map(static fn (string $n): string => substr($n, -6), array_keys($zip)));

        // Final terbit tanpa hasil ditolak.
        $hasil->terbitkan($this->idInduk['lari60putri'], true);
        $this->assertGagalDialihkan($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->idInduk['lari60putri'] . '/jpg'), 'admin/hasil/nomor/' . $this->idInduk['lari60putri'], 'Babak Final Lari 60 m putri KU 10 belum berisi hasil. Isi hasilnya dulu.');
    }

    public function testJuaraUmumHanyaNomorTerbit(): void
    {
        $babak = $this->penyisihanDanFinal(3);
        $hasil = new HasilLomba();
        $id    = array_map('intval', array_column($this->db->table('hasil')->where('babak_id', $babak['final'])->orderBy('id')->get()->getResultArray(), 'id'));

        if ($id === []) {
            $hasil->aturPeserta($babak['final'], array_keys($hasil->calon($hasil->nomor($this->idInduk['lari60putra']))));
            $id = array_map('intval', array_column($this->db->table('hasil')->where('babak_id', $babak['final'])->orderBy('id')->get()->getResultArray(), 'id'));
        }

        $this->assertSame([], $hasil->simpanHasil($babak['final'], [$id[0] => ['prestasi' => '9,50', 'peringkat' => '1'], $id[1] => ['prestasi' => '9,80', 'peringkat' => '2']]));

        $this->assertGagalDialihkan($this->bukaSebagaiAdmin('admin/klasemen/jpg'), 'admin/klasemen', 'Belum ada juara dari nomor yang sudah terbit. Terbitkan hasil Final dulu di Hasil lomba.');

        $hasil->terbitkan($this->idInduk['lari60putra'], true);
        $kunci = 'ku-' . $this->idInduk['ku10'];
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/klasemen'));
        $this->assertSame(1, $xpath->query('//a[@data-flyer-jpg="klasemen"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-flyer-klasemen]//a[@href="' . site_url('admin/klasemen/jpg/' . $kunci) . '"]')->length);

        $this->assertJpg($this->bukaSebagaiAdmin('admin/klasemen/jpg'), 'Flyer_JuaraUmum_KU10');
        $this->assertJpg($this->bukaSebagaiAdmin('admin/klasemen/jpg/' . $kunci), 'Flyer_JuaraUmum_KU10');
        $this->assertGagalDialihkan($this->bukaSebagaiAdmin('admin/klasemen/jpg/ku-99999'), 'admin/klasemen');
    }

    public function testDaftarStartHanyaHeatDikunci(): void
    {
        $babak = $this->penyisihanDanFinal(9);
        $seri  = new SeriLintasan();
        $this->assertArrayNotHasKey('galat', $seri->bagiOtomatis($babak['penyisihan'], ['jumlah_seri' => 2]));

        $alamat = 'admin/seri/babak/' . $babak['penyisihan'];
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//a[@data-flyer-jpg="heat"]')->length);
        $this->assertGagalDialihkan($this->bukaSebagaiAdmin($alamat . '/jpg'), $alamat, 'Flyer daftar start hanya untuk daftar heat yang sudah dikunci. Kunci daftar heat Penyisihan dulu.');

        $this->assertNull($seri->kunci($babak['penyisihan'], true));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//a[@data-flyer-jpg="heat"][@href="' . site_url($alamat . '/jpg') . '"]')->length);

        $zip = $this->isiZip($this->bukaSebagaiAdmin($alamat . '/jpg'), 'Flyer_Start_KU10Lari60mputraPenyisihan');
        $this->assertSame(['_Heat1.jpg', '_Heat2.jpg'], array_map(static fn (string $n): string => substr($n, -10), array_keys($zip)));
    }

    public function testPaketInternasionalMengubahTulisanFlyer(): void
    {
        $babak = $this->penyisihanDanFinal(6);
        $hasil = new HasilLomba();
        $seri  = new SeriLintasan();
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '07:30', 'lokasi' => '']);
        $this->assertArrayNotHasKey('galat', $seri->bagiOtomatis($babak['penyisihan']));
        $this->assertNull($seri->kunci($babak['penyisihan'], true));
        $hasil->aturPeserta($babak['final'], array_keys($hasil->calon($hasil->nomor($this->idInduk['lari60putra']))));
        $id = array_map('intval', array_column($this->db->table('hasil')->where('babak_id', $babak['final'])->orderBy('id')->get()->getResultArray(), 'id'));
        $this->assertSame([], $hasil->simpanHasil($babak['final'], [$id[0] => ['prestasi' => '9,50', 'peringkat' => '1'], $id[1] => ['keterangan' => 'DNS']]));
        $hasil->terbitkan($this->idInduk['lari60putra'], true);

        $gambar = function () use ($babak): array {
            $flyer = new UnduhanFlyer();

            return [
                'jadwal'   => $flyer->jadwal(self::HARI)?->isi,
                'hasil'    => $flyer->hasil($this->idInduk['lari60putra'])->isi,
                'heat'     => $flyer->heat($babak['penyisihan'])->isi,
                'klasemen' => $flyer->klasemen()->isi,
            ];
        };

        // Baris dan judul kolom jadwal: paket Indonesia seperti sebelumnya.
        Istilah::pakaiPaket('indonesia');
        $baris = array_values(array_filter(FlyerJadwal::baris(UnduhanJadwal::untukHari(self::HARI)?->grup() ?? []), static fn (array $b): bool => $b['jenis'] === 'babak'));
        $this->assertSame(['Putra', 'KU 10', 'Penyisihan'], [$baris[0]['jk'], $baris[0]['ku'], $baris[0]['babak']]);
        $this->assertSame(['Putra/Putri', 'KU'], [FlyerJadwal::judulKolom('jk'), FlyerJadwal::judulKolom('ku')]);
        $indonesia = $gambar();
        $this->assertSame($indonesia, $gambar(), 'Gambar yang sama untuk isian yang sama.');

        // Paket Internasional: Boys, AG, Preliminaries, dan gambar lain (COMP, Lane, Finals, Medal Standings, Team, …).
        Istilah::pakaiPaket('internasional');
        $baris = array_values(array_filter(FlyerJadwal::baris(UnduhanJadwal::untukHari(self::HARI)?->grup() ?? []), static fn (array $b): bool => $b['jenis'] === 'babak'));
        $this->assertSame(['Boys', 'AG 10', 'Preliminaries'], [$baris[0]['jk'], $baris[0]['ku'], $baris[0]['babak']]);
        $this->assertSame(['Boys/Girls', 'AG'], [FlyerJadwal::judulKolom('jk'), FlyerJadwal::judulKolom('ku')]);
        $internasional = $gambar();

        foreach ($indonesia as $jenis => $isi) {
            $this->assertNotSame($isi, $internasional[$jenis], 'Flyer ' . $jenis . ' memakai istilah.');
            $this->assertUkuranFlyer((string) $internasional[$jenis]);
        }

        // Tembolok jadwal publik ikut berganti saat istilah berubah.
        setting('HalamanDepan.tampil_jadwal', true);
        Istilah::pakaiPaket('indonesia');
        $this->get('jadwal/' . self::HARI . '/jpg')->assertOK();
        $lama = glob(UnduhanFlyer::folderTembolok() . 'jadwal-20991209-*') ?: [];
        Istilah::pakaiPaket('internasional');
        $this->get('jadwal/' . self::HARI . '/jpg')->assertOK();
        $baru = glob(UnduhanFlyer::folderTembolok() . 'jadwal-20991209-*') ?: [];
        $this->assertCount(1, $baru);
        $this->assertNotSame($lama, $baru);
    }

    private function assertJpg(TestResponse $hasil, string $awalanNama): void
    {
        $hasil->assertOK();
        $tanggapan = $hasil->response();
        $this->assertStringStartsWith('image/jpeg', $tanggapan->getHeaderLine('Content-Type'));
        $this->assertMatchesRegularExpression('/attachment; filename="' . preg_quote($awalanNama, '/') . '[A-Za-z0-9_]*\.jpg"/', $tanggapan->getHeaderLine('Content-Disposition'));
        $this->assertUkuranFlyer($tanggapan->getBody());
    }

    /**
     * @return array<string, string> nama berkas di ZIP => isi
     */
    private function isiZip(TestResponse $hasil, string $awalanNama): array
    {
        $hasil->assertOK();
        $tanggapan = $hasil->response();
        $this->assertStringStartsWith('application/zip', $tanggapan->getHeaderLine('Content-Type'));
        $this->assertMatchesRegularExpression('/filename="' . preg_quote($awalanNama, '/') . '[A-Za-z0-9_]*\.zip"/', $tanggapan->getHeaderLine('Content-Disposition'));

        $berkas = tempnam(sys_get_temp_dir(), 'flyer-uji-');
        file_put_contents($berkas, $tanggapan->getBody());
        $arsip = new ZipArchive();
        $this->assertTrue($arsip->open($berkas));
        $isi = [];

        for ($i = 0; $i < $arsip->numFiles; $i++) {
            $nama       = (string) $arsip->getNameIndex($i);
            $isi[$nama] = (string) $arsip->getFromIndex($i);
            $this->assertStringStartsWith($awalanNama, $nama);
            $this->assertUkuranFlyer($isi[$nama]);
        }

        $arsip->close();
        unlink($berkas);

        return $isi;
    }

    private function assertUkuranFlyer(string $jpg): void
    {
        $info = getimagesizefromstring($jpg);
        $this->assertIsArray($info);
        $this->assertSame([1080, 1350, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);
    }

    /**
     * Penyisihan dan Final Lari 60 m putra (kosong), dengan `$atlet` atlet
     * Lunas dari tiga sekolah karangan.
     *
     * @return array{penyisihan: int, final: int}
     */
    private function penyisihanDanFinal(int $atlet): array
    {
        if ($atlet > 0) {
            $per = intdiv($atlet, 3);
            $this->sekolahDenganAtlet(['20000001' => $per, '20000002' => $per, '20000003' => $atlet - 2 * $per]);
        }

        $hasil = new HasilLomba();

        return [
            'penyisihan' => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan', false, 'kosong')['id'],
            'final'      => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'],
        ];
    }

    /**
     * @param array<string, int> $sekolah NPSN => banyak atlet Lari 60 m putra
     */
    private function sekolahDenganAtlet(array $sekolah): void
    {
        foreach ($sekolah as $npsn => $jumlah) {
            $this->buatPendaftaranPanel([
                'status'  => 'lunas',
                'sekolah' => ['npsn' => (string) $npsn, 'nama' => 'SD KARANGAN ' . $npsn],
                'atlet'   => array_map(fn (): array => $this->atletPanel(), range(1, $jumlah)),
            ]);
        }
    }

    private function hapusTembolok(): void
    {
        foreach (glob(UnduhanFlyer::folderTembolok() . '*') ?: [] as $berkas) {
            @unlink($berkas);
        }
    }
}
