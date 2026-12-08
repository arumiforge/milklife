<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\PaketPendaftaran;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Jadwal dari Excel panitia dan jenis babak (F12-11, K208): unduh jadwal dan
 * contoh kosong, unggah dengan pratinjau lalu simpan (tanpa menyentuh hasil
 * juri), baris bermasalah, serta jenis babak di formulir babak. Sesi, UPP,
 * dan ISHOMA (F13-04) diuji `JadwalSesiButirTest`.
 *
 * @internal
 */
final class ImporJadwalPanitiaTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;
    use UnggahanSementara;

    private const HARI = '2099-12-09';

    private const ALAMAT = 'admin/jadwal-pertandingan';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        setting('Acara.tanggal_mulai', self::HARI);

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testHalamanHanyaUntukAdmin(): void
    {
        foreach (['excel', 'contoh', 'impor'] as $alamat) {
            $this->assertBelumMasukDialihkan(self::ALAMAT . '/' . $alamat);
        }

        foreach (['impor', 'impor/simpan', 'impor/batal', 'sesi'] as $alamat) {
            $this->assertBelumMasukDialihkan(self::ALAMAT . '/' . $alamat, 'post');
        }
    }

    // ---------- Unduh ----------

    public function testUnduhContohKosongDanJadwalSatuBarisPerSeri(): void
    {
        $contoh = $this->bacaExcel($this->bukaSebagaiAdmin(self::ALAMAT . '/contoh'));
        $this->assertSame([array_values(JadwalExcel::KOLOM)], $contoh);

        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '07:00']);
        $this->db->table('babak')->where('id', $babak['penyisihan'])->update(['jam_seri' => '{"1":"07:00","2":"07:05"}', 'jumlah_seri' => 2]);
        (new JadwalPertandingan())->simpan($babak['final'], ['tanggal' => self::HARI, 'jam_mulai' => '14:00']);

        $halaman = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame(1, $halaman->query('//a[@data-unduh-excel-jadwal][@href="' . site_url(self::ALAMAT . '/excel') . '"]')->length);
        $this->assertSame(1, $halaman->query('//form[@data-formulir-impor-jadwal][@enctype="multipart/form-data"]//input[@type="file"][@name="berkas"]')->length);

        $unduhan = $this->bukaSebagaiAdmin(self::ALAMAT . '/excel');
        $this->assertSame([
            array_values(JadwalExcel::KOLOM),
            ['09/12/2099', 1, '07.00', 'Lari 60 m', 'Putra', 'KU 10', 'Penyisihan'],
            ['09/12/2099', 2, '07.05', 'Lari 60 m', 'Putra', 'KU 10', 'Penyisihan'],
            ['09/12/2099', 1, '14.00', 'Lari 60 m', 'Putra', 'KU 10', 'Final'],
        ], $this->bacaExcel($unduhan));
    }

    // ---------- Unggah ----------

    public function testUnggahPratinjauLaluSimpanTanpaMenyentuhHasilJuri(): void
    {
        $babak = $this->babakContoh();
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '08:00', 'lokasi' => 'Lintasan utama', 'nomor_acara' => '101']);
        (new JadwalPertandingan())->simpan($babak['final'], ['tanggal' => self::HARI, 'jam_mulai' => '14:00']);
        // Hasil yang sudah diisi juri.
        $this->db->table('hasil')->where('babak_id', $babak['penyisihan'])->update(['prestasi' => 987, 'peringkat' => 1]);
        $hasilLama = $this->db->table('hasil')->orderBy('id')->get()->getResultArray();

        $this->siapkanBerkas('berkas', 'jadwal panitia.xlsx', $this->excel([
            ['09/12/2099', 1, '07.00', '60 m', 'Putra', 'KU 10', 'Penyisihan'],
            ['', 2, '07:05', 'lari 60m', 'PA', 'ku10', 'penyisihan'],
            ['', 1, '14.00', 'Lari 60 m', 'Putra', 'KU 10', 'FINAL'],
            ['', 1, '09.00', 'Lempar Turbo', 'Putra', 'KU 10', 'Final'],
            ['', 1, '13.30', 'Lari 60 m', 'Putri', 'KU 10', 'Semi Final'],
            ['', 1, '10.00', 'Lari 200 m', 'Putra', 'KU 10', 'Final'],
            ['', 1, '10.00', 'Lari 60 m', 'Putra', 'KU 99', 'Final'],
            ['', 2, '07.10', '60 m', 'Putra', 'KU 10', 'Penyisihan'],
            ['', 1, 'pagi', 'Frog Jump', 'Putra', 'KU 10', 'Final'],
        ]));

        $unggah = $this->kirimSebagaiAdmin(self::ALAMAT . '/impor');
        $unggah->assertRedirectTo(site_url(self::ALAMAT . '/impor'));
        $impor = $_SESSION['impor_jadwal'];
        $this->assertSame('jadwal panitia.xlsx', $impor['nama']);
        $this->assertCount(9, $impor['baris']);

        // Pratinjau: belum ada yang berubah.
        $pratinjau = $this->bukaSebagaiAdmin(self::ALAMAT . '/impor', ['impor_jadwal' => $impor]);
        $pratinjau->assertOK();
        $xpath = $this->xpathDari($pratinjau);
        // Jejak navigasi seperti halaman admin lain (F10-03, K174), di kepala halaman (F15-37).
        $this->assertSame(['Dasbor', 'Jadwal pertandingan', 'Pratinjau Excel jadwal'], array_map(static fn (DOMNode $li): string => trim((string) preg_replace('/\s+/u', ' ', $li->textContent)), iterator_to_array($xpath->query('//header[@data-kepala-admin]//nav[@data-jejak]//ol/li'))));
        $this->assertSame(1, $xpath->query('//nav[@data-jejak]//ol/li[last()]/*[@aria-current="page"]')->length);
        $this->assertSame(['baru' => '2', 'ubah' => '2', 'sama' => '1', 'masalah' => '4'], $this->ringkasan($xpath));
        $this->assertSame(['masalah', 'masalah', 'masalah', 'masalah', 'baru', 'baru', 'ubah', 'ubah', 'sama'], array_map(static fn (DOMElement $tr): string => $tr->getAttribute('data-status'), iterator_to_array($xpath->query('//table[@data-tabel-impor]/tbody/tr'))));
        $this->assertSame(9, $xpath->query('//ol[@data-kartu-impor]/li')->length);
        $pratinjau->assertSee('Nomor lomba "Lari 200 m" tidak ada di Putra KU 10. Nomor yang ada: Lari 60 m, Frog Jump, Turbo Throw');
        $pratinjau->assertSee('KU "KU 99" tidak ada di web.');
        $pratinjau->assertSee('Heat 2 babak ini sudah ada di baris 3.');
        $pratinjau->assertSee('Waktu mulai "pagi" belum terbaca. Tulis seperti 07.00.');
        $pratinjau->assertSee('Sebelumnya Rabu, 9 Desember 2099 pukul 08.00.');
        $this->assertSame(1, $xpath->query('//button[@data-simpan-impor][contains(., "Simpan 4 baris")]')->length);
        $this->assertSame('08:00:00', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->jam_mulai);

        $versi  = (new JadwalPertandingan())->versiHari(self::HARI);
        $simpan = $this->kirimSebagaiAdmin(self::ALAMAT . '/impor/simpan', [], ['impor_jadwal' => $impor]);
        $this->assertJendelaDialihkan($simpan, self::ALAMAT, 'Jadwal dari Excel disimpan', ['4 baris jadwal diperbarui', '2 babak baru dibuat', '4 baris bermasalah dilewati']);
        // Penjaga versi per hari (F15-36): tab yang dibuka sebelum impor ditolak.
        $this->assertNotSame($versi, (new JadwalPertandingan())->versiHari(self::HARI));
        $this->assertArrayNotHasKey('impor_jadwal', $_SESSION);

        // Babak lama: jam seri paling awal menjadi jam mulai babak; lokasi dan nomor acara tetap.
        $penyisihan = $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRowArray();
        $this->assertSame([self::HARI, '07:00:00', '{"1":"07:00","2":"07:05"}', 'Lintasan utama', '101'], [$penyisihan['tanggal'], $penyisihan['jam_mulai'], $penyisihan['jam_seri'], $penyisihan['lokasi'], (string) $penyisihan['nomor_acara']]);
        $this->assertSame('14:00:00', $this->db->table('babak')->where('id', $babak['final'])->get()->getRow()->jam_mulai);

        // Hasil juri tidak berubah.
        $this->assertSame($hasilLama, array_slice($this->db->table('hasil')->orderBy('id')->get()->getResultArray(), 0, count($hasilLama)));

        // Babak baru: Final Turbo Throw (babak pertama nomornya, berisi semua peserta) dan Semi final Lari 60 m putri (babak lanjutan, kosong).
        $turbo = $this->db->table('babak')->where('nomor_lomba_id', $this->idInduk['turbo'])->get()->getRowArray();
        $this->assertSame(['Final', '1', self::HARI, '09:00:00'], [$turbo['nama'], (string) $turbo['final'], $turbo['tanggal'], $turbo['jam_mulai']]);
        $semi = $this->db->table('babak')->where('nomor_lomba_id', $this->idInduk['lari60putri'])->where('nama', 'Semi final')->get()->getRowArray();
        $this->assertSame(['0', '13:30:00'], [(string) $semi['final'], $semi['jam_mulai']]);
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $semi['id'])->countAllResults());

        // Unggah ulang berkas yang sama: semua yang sah kini sama.
        $ulang = (new ImporJadwal())->rencana($impor['baris']);
        $this->assertSame(['baru' => 0, 'ubah' => 0, 'sama' => 5, 'masalah' => 4], $ulang['ringkasan']);
    }

    public function testUnggahanDitolakDenganPesanJelas(): void
    {
        $kembali = site_url(self::ALAMAT) . '#excel-jadwal';

        $tanpa = $this->kirimSebagaiAdmin(self::ALAMAT . '/impor');
        $tanpa->assertRedirectTo($kembali);
        $tanpa->assertSessionHas('pesan_galat', 'Berkas Excel belum dipilih. Pilih berkas jadwal (.xlsx), lalu tekan Unggah dan periksa.');

        $this->siapkanBerkas('berkas', 'jadwal.pdf', self::isiPdf());
        $this->kirimSebagaiAdmin(self::ALAMAT . '/impor')->assertSessionHas('pesan_galat', 'Berkas harus Excel (.xlsx atau .xls) atau .csv, paling besar 2 MB.');

        $this->siapkanBerkas('berkas', 'besar.xlsx', str_repeat('a', JadwalExcel::UKURAN_MAKSIMAL + 1));
        $this->kirimSebagaiAdmin(self::ALAMAT . '/impor')->assertSessionHas('pesan_galat', 'Berkas harus Excel (.xlsx atau .xls) atau .csv, paling besar 2 MB.');

        $this->siapkanBerkas('berkas', 'rusak.xlsx', "PK\x03\x04bukan excel");
        $this->kirimSebagaiAdmin(self::ALAMAT . '/impor')->assertSessionHas('pesan_galat', 'Jadwal belum dibaca. Berkas tidak bisa dibaca sebagai Excel. Buka berkasnya di Excel, simpan ulang sebagai .xlsx, lalu unggah lagi.');

        $this->siapkanBerkas('berkas', 'lain.xlsx', (new EksporExcel('Atlet', ['nama' => 'Nama', 'sekolah' => 'Sekolah']))->tambahBaris([['nama' => 'Atlet Karangan', 'sekolah' => 'SD Karangan']])->isi());
        $lain = $this->kirimSebagaiAdmin(self::ALAMAT . '/impor');
        $lain->assertRedirectTo($kembali);
        $this->assertStringStartsWith('Jadwal belum dibaca. Judul kolom tidak ditemukan.', (string) $_SESSION['pesan_galat']);
        $this->assertArrayNotHasKey('impor_jadwal', $_SESSION);

        // CSV juga dibaca.
        $this->siapkanBerkas('berkas', 'jadwal.csv', "Tanggal;Nomor seri;Waktu mulai;Nomor lomba;Putra/Putri;KU;Babak\n09/12/2099;1;07.00;Frog Jump;Putra;KU 10;Final\n");
        $this->kirimSebagaiAdmin(self::ALAMAT . '/impor')->assertRedirectTo(site_url(self::ALAMAT . '/impor'));
        $this->assertSame('07:00', $_SESSION['impor_jadwal']['baris'][0]['jam']);

        // Batal membuang isi berkas; pratinjau tanpa berkas kembali ke halaman jadwal.
        $batal = $this->kirimSebagaiAdmin(self::ALAMAT . '/impor/batal', [], ['impor_jadwal' => $_SESSION['impor_jadwal']]);
        $this->assertBerhasilDialihkan($batal, self::ALAMAT . '#excel-jadwal', 'Unggahan Excel dibatalkan. Jadwal tidak berubah.');
        $this->assertArrayNotHasKey('impor_jadwal', $_SESSION);
        $this->bukaSebagaiAdmin(self::ALAMAT . '/impor')->assertRedirectTo($kembali);
        $this->assertSame(0, $this->db->table('babak')->countAllResults());
    }

    public function testBabakGandaNomorTidakDilombakanDanKategoriTanpaNomor(): void
    {
        $hasil = new HasilLomba();
        $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan seri 1', false, 'kosong');
        $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan seri 2', false, 'kosong');
        // Nama lama "Semifinal" dikenali sebagai Semi final.
        $semi = $hasil->tambahBabak($this->idInduk['lari60putra'], 'Semifinal', false, 'kosong')['id'];
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['tidak_dilombakan' => 1, 'alasan_tidak_dilombakan' => 'Peserta kurang']);

        $baca = JadwalExcel::bacaSel([['judul' => 'Jadwal', 'sel' => [
            array_values(JadwalExcel::KOLOM),
            ['09/12/2099', 1, '07.00', 'Lari 60 m', 'Putra', 'KU 10', 'Penyisihan'],
            ['09/12/2099', 1, '10.00', 'Lari 60 m', 'Putra', 'KU 10', 'Semi final'],
            ['09/12/2099', 1, '08.00', 'Frog Jump', 'Putra', 'KU 10', 'Final'],
            ['09/12/2099', 1, '09.00', 'Lari 80 m', 'Mixed', 'KU 15', 'Final'],
            ['09/12/2099', 1, '09.00', 'Estafet 8 x 50 m', 'Mixed', 'KU 10', 'Final'],
            ['10/12/2099', 2, '10.05', 'Lari 60 m', 'Putra', 'KU 10', 'Semifinal'],
        ]]], 2099);
        $rencana = (new ImporJadwal())->rencana($baca['baris']);

        $this->assertSame(['masalah', 'baru', 'masalah', 'masalah', 'baru', 'masalah'], array_column($rencana['baris'], 'status'));
        $this->assertSame(['Nomor ini punya beberapa babak Penyisihan (Penyisihan seri 1, Penyisihan seri 2). Isi jadwalnya satu per satu di halaman Jadwal pertandingan.'], $rencana['baris'][0]['alasan']);
        $this->assertSame('Babak Semifinal sudah ada, jadwalnya baru diisi.', $rencana['baris'][1]['keterangan']);
        $this->assertSame(['Frog Jump Putra KU 10 ditandai tidak dilombakan. Ubah dulu di Pengaturan > Nomor lomba bila ternyata dilombakan.'], $rencana['baris'][2]['alasan']);
        $this->assertSame(['KU 15 tidak punya nomor Mixed. Periksa kolom Putra/Putri dan KU.'], $rencana['baris'][3]['alasan']);
        $this->assertSame('Babak Final belum ada dan akan dibuat.', $rencana['baris'][4]['keterangan']);
        $this->assertSame(['Heat lain babak ini dijadwalkan Rabu, 9 Desember 2099. Satu babak harus di satu tanggal; samakan tanggalnya.'], $rencana['baris'][5]['alasan']);

        $jumlah = (new ImporJadwal())->simpan($baca['baris']);
        $this->assertSame(['babak_baru' => 1, 'babak_diubah' => 1, 'baris' => 2, 'dilewati' => 4], $jumlah);
        $this->assertSame(['Semifinal', '10:00:00'], array_values((array) $this->db->table('babak')->select('nama, jam_mulai')->where('id', $semi)->get()->getRowArray()));
    }

    public function testJamSeriIkutBergeserDanIkutPaket(): void
    {
        $babak = $this->babakContoh();
        $jadwal = new JadwalPertandingan();
        $jadwal->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '07:00']);
        $this->db->table('babak')->where('id', $babak['penyisihan'])->update(['jam_seri' => '{"1":"07:00","2":"07:05","3":"07:10"}']);

        $jadwal->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '08:30']);
        $this->assertSame('{"1":"08:30","2":"08:35","3":"08:40"}', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->jam_seri);

        // Jam per seri tampil di halaman admin.
        $this->assertStringContainsString('Heat 1 08.30 · Heat 2 08.35 · Heat 3 08.40', $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//*[@data-jam-seri]')->item(0)->textContent);

        $zip = tempnam(sys_get_temp_dir(), 'milklife-paket-') . '.zip';

        try {
            (new PaketPendaftaran())->ekspor($zip);

            foreach (['hasil', 'babak', 'atlet_nomor', 'atlet', 'penanggung_jawab', 'pendaftaran'] as $tabel) {
                $this->db->table($tabel)->where('id >', 0)->delete();
            }

            (new PaketPendaftaran())->impor($zip);
        } finally {
            @unlink($zip);
        }

        $this->assertSame('{"1":"08:30","2":"08:35","3":"08:40"}', $this->db->table('babak')->where('nama', 'Penyisihan')->get()->getRow()->jam_seri);

        // Jam babak dikosongkan: jam per seri ikut kosong.
        $id = (int) $this->db->table('babak')->where('nama', 'Penyisihan')->get()->getRow()->id;
        $jadwal->simpan($id, ['tanggal' => self::HARI, 'jam_mulai' => '']);
        $this->assertNull($this->db->table('babak')->where('id', $id)->get()->getRow()->jam_seri);
    }

    // ---------- Jenis babak ----------

    public function testFormulirBabakHanyaTigaJenisDanNamaLamaTetapTerbaca(): void
    {
        $nomor = $this->idInduk['lari60putra'];
        $lama  = (new HasilLomba())->tambahBabak($nomor, 'Penyisihan seri 1', false, 'kosong')['id'];

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor));
        $this->assertSame(['Penyisihan', 'Semi final', 'Final'], array_map(static fn (DOMElement $o): string => $o->getAttribute('value'), iterator_to_array($xpath->query('//select[@name="nama"][@data-jenis-babak]/option'))));
        // Penyisihan sudah ada (nama lama dikenali), jadi tidak bisa dipilih lagi.
        $this->assertSame(['Penyisihan'], array_map(static fn (DOMElement $o): string => $o->getAttribute('value'), iterator_to_array($xpath->query('//select[@name="nama"]/option[@disabled]'))));
        $this->assertSame(0, $xpath->query('//input[@name="final"]')->length);

        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/babak', ['nama' => 'Final', 'isi' => 'kosong']);
        $this->assertSame('1', (string) $this->db->table('babak')->where('nomor_lomba_id', $nomor)->where('nama', 'Final')->get()->getRow()->final);

        // Ubah babak: nama lama tetap bisa dipertahankan, nama bebas baru ditolak.
        $ubah = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $lama));
        $this->assertSame('Penyisihan seri 1', $ubah->query('//form[contains(@action, "/ubah")]//select[@name="nama"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/hasil/babak/' . $lama . '/ubah', ['nama' => 'Penyisihan seri 1']), 'admin/hasil/babak/' . $lama, 'Babak diubah.');
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $lama . '/ubah', ['nama' => 'Babak 2'])->assertSessionHas('galat_ubah_babak', ['nama' => 'Pilih jenis babak: Penyisihan, Semi final, atau Final.']);
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/hasil/babak/' . $lama . '/ubah', ['nama' => 'Semi final']), 'admin/hasil/babak/' . $lama, 'Babak diubah.');
        $this->assertSame(['Semi final', '0'], array_values((array) $this->db->table('babak')->select('nama, final')->where('id', $lama)->get()->getRowArray()));
    }

    // ---------- Pembantu ----------

    /**
     * Penyisihan dan Final Lari 60 m putra (tiga atlet Lunas, semua ikut) dan
     * Final Lari 60 m putri (kosong), belum dijadwalkan.
     *
     * @return array{penyisihan: int, final: int, putri: int}
     */
    private function babakContoh(): array
    {
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(), $this->atletPanel(), $this->atletPanel()]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $hasil = new HasilLomba();

        return [
            'penyisihan' => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan', false, 'semua')['id'],
            'final'      => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'],
            'putri'      => $hasil->tambahBabak($this->idInduk['lari60putri'], 'Final', true, 'kosong')['id'],
        ];
    }

    /**
     * Isi berkas .xlsx berformat panitia dengan baris `$baris`.
     *
     * @param list<list<int|string>> $baris
     */
    private function excel(array $baris): string
    {
        $kunci = array_keys(JadwalExcel::KOLOM);

        return (new EksporExcel('Jadwal', JadwalExcel::KOLOM))->tambahBaris(array_map(static fn (array $b): array => array_combine($kunci, $b), $baris))->isi();
    }

    /**
     * @return array<string, string>
     */
    private function ringkasan(DOMXPath $xpath): array
    {
        $hasil = [];

        foreach ($xpath->query('//*[@data-ringkasan]') as $kotak) {
            $hasil[$kotak->getAttribute('data-ringkasan')] = trim($xpath->query('.//dd', $kotak)->item(0)->textContent);
        }

        return $hasil;
    }

    /**
     * Isi lembar pertama berkas Excel unduhan sebagai larik baris.
     *
     * @return list<list<mixed>>
     */
    private function bacaExcel(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);

        ob_start();
        $tanggapan->sendBody();
        $isi = (string) ob_get_clean();

        $berkas = tempnam(sys_get_temp_dir(), 'milklife-jadwal-') . '.xlsx';
        file_put_contents($berkas, $isi);

        try {
            $buku = IOFactory::load($berkas);

            try {
                return $buku->getSheet(0)->toArray(null, false, false, false);
            } finally {
                $buku->disconnectWorksheets();
            }
        } finally {
            @unlink($berkas);
        }
    }
}
