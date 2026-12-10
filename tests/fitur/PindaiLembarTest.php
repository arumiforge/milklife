<?php

use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\PindaiLembar;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\TiruanAi;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Pindai lembar wasit, Cari atlet, dan tata letak ponsel Isian wasit
 * (F17-08). Tidak ada panggilan ke layanan sungguhan: `TiruanAi` dipasang
 * sebagai `curlrequest`. Nama, NISN, dan BIB karangan.
 *
 * @internal
 */
final class PindaiLembarTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const KUNCI = 'sk-karangan-PINDAI-1234567890';

    private string $kunciEnkripsiLama = '';

    private string $folder = '';

    /**
     * @var list<string>
     */
    private array $sumber = [];

    private TiruanAi $tiruan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');
        service('cache')->clean();

        $this->kunciEnkripsiLama  = (string) config('Encryption')->key;
        config('Encryption')->key = random_bytes(32);
        Services::resetSingle('encrypter');

        $this->tiruan = new TiruanAi();
        Services::injectMock('curlrequest', $this->tiruan);

        $this->folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'milklife-pindai-' . bin2hex(random_bytes(6));
        mkdir($this->folder, 0777, true);
        FotoLembarJuri::gantiFolderDasar($this->folder);
        service('superglobals')->setFilesArray([]);
    }

    protected function tearDown(): void
    {
        FotoLembarJuri::gantiFolderDasar(null);
        service('superglobals')->setFilesArray([]);

        foreach ($this->sumber as $berkas) {
            @unlink($berkas);
        }

        if ($this->folder !== '') {
            helper('filesystem');
            delete_files($this->folder, true);
            @rmdir($this->folder);
        }

        Services::resetSingle('curlrequest');
        config('Encryption')->key = $this->kunciEnkripsiLama;
        Services::resetSingle('encrypter');
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testFotoBaruMengisiKartuTanpaMenyimpan(): void
    {
        $this->sambungkan();
        $babak = $this->babak(4, 2);
        $heat  = $this->peserta($babak, 1);
        [$a, $b] = $heat;

        // BIB ditulis tanpa nol di depan; satu atlet hanya terbaca namanya; satu baris bukan peserta heat ini.
        $this->tiruan->teks = "```json\n" . json_encode(['baris' => [
            ['bib' => ltrim($a['nomor_dada'], '0'), 'nama' => 'tidak terbaca', 'lintasan' => '3', 'peringkat' => '1', 'kedatangan' => '1', 'prestasi' => '9.87', 'keterangan' => ''],
            ['bib' => '', 'nama' => mb_strtoupper($b['nama']), 'lintasan' => '4', 'peringkat' => '2', 'kedatangan' => '2', 'prestasi' => 'cepat', 'keterangan' => 'dnf'],
            ['bib' => '9999', 'nama' => 'Atlet Lain', 'prestasi' => '10,01'],
        ]]) . "\n```";

        $jawab = $this->pindai($babak, 1, ['foto' => self::gambarPanel(3000, 2000, 'jpg')]);

        $this->assertSame('terbaca', $jawab['status']);
        $this->assertSame('2 kartu terisi dari pindaian. Periksa kotak yang bertanda biru dengan lembarnya, lalu tekan Simpan. Belum ada yang tersimpan.', $jawab['pesan']);
        // Babak Heat dan lintasan dua heat berperingkat gabungan (K336): peringkat tidak diisi pindaian.
        $this->assertSame(['lintasan' => '3', 'urutan_tiba' => '1', 'prestasi' => '9,87'], $jawab['baris'][$a['id']]);
        // Prestasi yang bukan waktu dibuang; kode keterangan dirapikan.
        $this->assertSame(['lintasan' => '4', 'urutan_tiba' => '2', 'keterangan' => 'DNF'], $jawab['baris'][$b['id']]);
        $this->assertSame(['BIB 9999 Atlet Lain'], $jawab['tidak_cocok']);
        $this->assertSame(1000, $jawab['token']);
        $this->assertNotEmpty($jawab['csrf']);

        // Tidak ada yang tersimpan.
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $babak)->where('prestasi IS NOT NULL', null, false)->countAllResults());
        $this->assertSame(0, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISIAN_WASIT)->countAllResults());

        // Kiriman ke layanan: model pindai, gambar JPEG yang sudah dikecilkan, jawaban JSON, hanya BIB dan nama.
        $this->assertCount(1, $this->tiruan->kiriman);
        $kirim = $this->tiruan->kiriman[0];
        $this->assertSame('model-pindai-karangan', $kirim['model']);
        $this->assertSame(['type' => 'json_object'], $kirim['response_format']);
        $this->assertSame(0, $kirim['temperature']);
        $bagian = $kirim['messages'][1]['content'];
        $this->assertStringContainsString('BIB ' . $a['nomor_dada'] . ', ' . $a['nama'], $bagian[0]['text']);
        $this->assertStringNotContainsString($a['sekolah'], json_encode($kirim, JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString((string) $this->db->table('atlet')->select('nisn')->get()->getRow()->nisn, json_encode($kirim));
        $this->assertStringStartsWith('data:image/jpeg;base64,', $bagian[1]['image_url']['url']);
        $gambar = getimagesizefromstring((string) base64_decode(substr($bagian[1]['image_url']['url'], 23), true));
        $this->assertSame([2000, 1333], [$gambar[0], $gambar[1]]);
        $this->assertStringNotContainsString(self::KUNCI, json_encode($kirim));

        // Foto baru tidak disimpan; token masuk kuota Sobat tanpa menambah hitungan pesan; riwayat mencatat.
        $this->assertSame(0, $this->db->table('foto_lembar_juri')->countAllResults());
        $pakai = $this->db->table('asisten_pemakaian')->get()->getRowArray();
        $this->assertSame(['0', '0', '1000'], [(string) $pakai['pesan'], (string) $pakai['pesan_ai'], (string) $pakai['token']]);
        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::PINDAI_LEMBAR)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame('Wasit Uji', $riwayat[0]['nama_admin']);
        $this->assertStringContainsString('Heat 1, 2 kartu terisi, 1 baris tidak cocok, 1.000 token. Belum disimpan.', $riwayat[0]['ringkasan']);
    }

    public function testFotoLembarJuriHeatItu(): void
    {
        $this->sambungkan(modelPindai: '');
        $babak = $this->babak(4, 2);
        $heat2 = $this->peserta($babak, 2);
        $foto  = (new FotoLembarJuri())->simpanIsi(self::gambarPanel(800, 600, 'jpg'));
        $this->db->table('foto_lembar_juri')->insert([
            'babak_id' => $babak, 'seri' => 2, 'berkas' => $foto['berkas'], 'ukuran' => $foto['ukuran'],
            'lebar' => $foto['lebar'], 'tinggi' => $foto['tinggi'], 'admin_id' => 2, 'nama_pengunggah' => 'Juri Uji', 'diunggah_pada' => date('Y-m-d H:i:s'),
        ]);
        $fotoId = (int) $this->db->insertID();

        $this->tiruan->teks = json_encode(['baris' => [['bib' => $heat2[0]['nomor_dada'], 'nama' => $heat2[0]['nama'], 'prestasi' => '10,5']]]);
        $jawab = $this->pindai($babak, 2, ['foto_id' => (string) $fotoId]);

        $this->assertSame('terbaca', $jawab['status']);
        $this->assertSame(['prestasi' => '10,5'], $jawab['baris'][$heat2[0]['id']]);
        // Tanpa model pindai: model Sobat.
        $this->assertSame('model-karangan-mini', $this->tiruan->kiriman[0]['model']);

        // Foto heat lain ditolak tanpa memanggil layanan.
        $jawab = $this->pindai($babak, 1, ['foto_id' => (string) $fotoId]);
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringContainsString('tidak ditemukan di bagian ini', $jawab['pesan']);
        $this->assertCount(1, $this->tiruan->kiriman);
    }

    public function testBelumSiapKuotaDanGalatLayanan(): void
    {
        $babak = $this->babak(2, 1);

        // Kunci belum diisi: pesan jelas, tanpa panggilan; halaman menampilkan pesannya, bukan tombol.
        $jawab = $this->pindai($babak, 1, ['foto' => self::gambarPanel(40, 30, 'jpg')]);
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringContainsString('sambungan Sobat MilkLife (alamat layanan, model, dan kunci) belum lengkap', $jawab['pesan']);
        $this->assertSame([], $this->tiruan->kiriman);
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(1, $x->query('//*[@data-pindai-seri="1"]//*[@data-pindai-belum-siap]')->length);
        $this->assertSame(0, $x->query('//input[@data-pindai-berkas]')->length);

        // Cukup sambungan lengkap: sakelar Sobat di web publik boleh mati.
        $this->sambungkan();
        setting('Asisten.tampil', false);
        setting('Asisten.pakai_ai', false);

        // Kuota token Sobat habis.
        setting('Asisten.token_hari', 500);
        $this->db->table('asisten_pemakaian')->insert(['tanggal' => date('Y-m-d'), 'pesan' => 3, 'pesan_ai' => 3, 'token' => 500]);
        $jawab = $this->pindai($babak, 1, ['foto' => self::gambarPanel(40, 30, 'jpg')]);
        $this->assertSame('kuota', $jawab['status']);
        $this->assertStringContainsString('Kuota pemakaian Sobat MilkLife', $jawab['pesan']);
        $this->assertSame([], $this->tiruan->kiriman);

        // Layanan menolak (kuota penyedia habis).
        setting('Asisten.token_hari', 0);
        $this->tiruan->status = 429;
        $jawab = $this->pindai($babak, 1, ['foto' => self::gambarPanel(40, 30, 'jpg')]);
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringContainsString('kuota atau batas permintaan akun habis', $jawab['pesan']);
        $this->assertStringNotContainsString(self::KUNCI, $jawab['pesan']);

        // Jawaban bukan JSON.
        $this->tiruan->status = 200;
        $this->tiruan->teks   = 'Maaf, saya tidak bisa membaca gambar.';
        $jawab = $this->pindai($babak, 1, ['foto' => self::gambarPanel(40, 30, 'jpg')]);
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringContainsString('Jawaban pindaian tidak bisa dibaca', $jawab['pesan']);

        // Bukan foto.
        $jawab = $this->pindai($babak, 1, ['foto' => "%PDF-1.4\n%%EOF\n"]);
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringContainsString('bukan foto', $jawab['pesan']);
    }

    public function testNomorJarakDenganPercobaan(): void
    {
        $this->sambungkan();
        // Nomor jarak dengan percobaan: prestasi dihitung dari percobaan.
        $babak = $this->babak(2, 1, 'lari60putra', 'jarak');
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->update(['jumlah_percobaan' => 3]);
        $heat = $this->peserta($babak, 1);
        $this->tiruan->teks = json_encode(['baris' => [
            ['bib' => $heat[0]['nomor_dada'], 'percobaan' => ['3.45', 'x', 'lompat'], 'prestasi' => '3,45', 'peringkat' => '1', 'keterangan' => 'NM'],
        ]]);
        $jawab = $this->pindai($babak, 1, ['foto' => self::gambarPanel(40, 30, 'jpg')]);
        $this->assertSame(['peringkat' => '1', 'percobaan' => ['3,45', 'X', ''], 'keterangan' => 'NM'], $jawab['baris'][$heat[0]['id']]);

        // Satu heat tanpa lintasan (lapangan): peringkat diisi, lintasan dan kedatangan tidak ada.
        $this->assertArrayNotHasKey('lintasan', $jawab['baris'][$heat[0]['id']]);
    }

    public function testHalamanPanelPindaiCariDanPonsel(): void
    {
        $this->sambungkan();
        $babak = $this->babak(4, 2);
        $this->db->table('foto_lembar_juri')->insert([
            'babak_id' => $babak, 'seri' => 1, 'berkas' => 'lembar-juri/' . str_repeat('c', 32) . '.jpg', 'ukuran' => 1000,
            'lebar' => 600, 'tinggi' => 800, 'admin_id' => 2, 'nama_pengunggah' => 'Juri Uji', 'diunggah_pada' => date('Y-m-d H:i:s'),
        ]);
        $heat = $this->peserta($babak, 1);

        $halaman = $this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);

        // Panel pindai per heat, tersembunyi tanpa skrip: Ambil foto (kamera ponsel, F17-34), Pilih dari galeri (tanpa `capture`), dan foto lembar juri.
        $this->assertSame(2, $x->query('//details[@data-blok-seri]//div[@data-pindai-seri][@hidden]')->length);
        $this->assertSame(1, $x->query('//*[@data-pindai-seri="1"]//input[@type="file"][@data-pindai-berkas][not(@capture)][contains(@accept, "image/*")]')->length);
        $this->assertSame(1, $x->query('//*[@data-pindai-seri="1"]//input[@type="file"][@data-pindai-berkas][@capture="environment"]')->length);
        $this->assertSame(1, $x->query('//*[@data-pindai-seri="1"]//button[@data-pindai-foto="1"]')->length);
        $this->assertSame(0, $x->query('//*[@data-pindai-seri="2"]//button[@data-pindai-foto]')->length);
        // Foto pindai tidak disimpan; bagian Foto lembar hasil terpisah (F17-45, K373).
        $this->assertSame(2, $x->query('//div[@data-pindai-seri]//*[@data-pindai-tidak-disimpan][contains(., "tidak disimpan")]')->length);
        $this->assertSame(0, $x->query('//div[@data-pindai-seri]//form | //section[@data-foto-hasil-seri]//*[@data-pindai-berkas]')->length);

        // Cari atlet: kotak tersembunyi tanpa skrip, kartu membawa BIB, nama, dan sekolah huruf kecil; lompat ke heat.
        $this->assertSame(1, $x->query('//section[@data-cari-atlet-blok][@hidden]//input[@type="search"][@data-cari-atlet]')->length);
        $cari = $x->query('//li[@data-kartu-wasit="' . $heat[0]['id'] . '"]')->item(0)?->getAttribute('data-cari');
        $this->assertSame(mb_strtolower($heat[0]['nomor_dada'] . ' ' . $heat[0]['nama'] . ' ' . $heat[0]['sekolah']), $cari);
        $this->assertSame(2, $x->query('//ul[@data-lompat-heat]//a[@data-lompat-ke]')->length);

        // Ponsel: kotak angka tinggi dengan papan ketik angka, bilah Simpan menempel, tautan heat berikutnya.
        $this->assertSame(4, $x->query('//input[@data-isian-wasit="peringkat"][@inputmode="numeric"][contains(@class, "h-12")][contains(@class, "sm:h-11")]')->length);
        $this->assertSame(4, $x->query('//input[@data-isian-wasit="prestasi"][@inputmode="decimal"]')->length);
        $this->assertSame(2, $x->query('//form[@data-form-seri]//div[@data-bilah-simpan][contains(@class, "sticky")]')->length);
        $this->assertSame(1, $x->query('//form[@data-form-seri="1"]//div[@data-bilah-simpan]//a[@href="#seri-2"]')->length);
        $this->assertSame(0, $x->query('//form[@data-form-seri="2"]//div[@data-bilah-simpan]//a[@data-lompat-ke]')->length);
        $this->assertSame(0, $x->query('//script[not(@src)] | //*[@style]')->length);
    }

    public function testPengaturanModelPindai(): void
    {
        $isian = ['tab' => 'sambungan', 'alamat_dasar' => 'https://ai.contoh.test/v1', 'model' => 'model-karangan-mini', 'kunci_api' => '', 'suhu' => '0,3', 'token_jawaban' => '400', 'batas_waktu' => '20', 'token_hari' => '0', 'token_bulan' => '0'];

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/asisten', $isian + ['model_pindai' => 'model dengan spasi']);
        $hasil->assertOK();
        $this->assertSame(1, $this->xpathDari($hasil)->query('//input[@name="model_pindai"][@aria-invalid="true"]')->length);

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/asisten', $isian + ['model_pindai' => 'gpt-4o-mini']);
        $hasil->assertRedirectTo(site_url('admin/pengaturan/asisten') . '?tab=sambungan');
        $this->assertSame('gpt-4o-mini', PengaturanAsisten::semua()['model_pindai']);
    }

    public function testUraiJawabanDanBib(): void
    {
        $this->assertSame([['bib' => '1']], PindaiLembar::uraiJawaban('Berikut hasilnya: {"baris": [{"bib": "1"}, "salah"]} selesai.'));
        $this->assertNull(PindaiLembar::uraiJawaban('tidak ada JSON'));
        $this->assertNull(PindaiLembar::uraiJawaban('{"lain": []}'));
        $this->assertSame('123', PindaiLembar::bib('0123'));
        $this->assertSame('0', PindaiLembar::bib('000'));
        $this->assertSame('', PindaiLembar::bib('–'));
        $this->assertSame('budi santoso', PindaiLembar::nama("  BUDI,  Santoso. "));
    }

    // ---------- Pembantu ----------

    private function sambungkan(string $modelPindai = 'model-pindai-karangan'): void
    {
        setting('Asisten.alamat_dasar', 'https://ai.contoh.test/v1');
        setting('Asisten.model', 'model-karangan-mini');
        setting('Asisten.model_pindai', $modelPindai);
        PengaturanAsisten::simpanKunci(self::KUNCI);
    }

    /**
     * Babak satu nomor dengan `$jumlah` atlet Lunas berBIB, dibagi ke `$seri` seri.
     */
    private function babak(int $jumlah, int $seri, string $nomor = 'lari60putra', ?string $jenisHasil = null): int
    {
        if ($jenisHasil !== null) {
            $this->db->table('nomor_lomba')->where('id', $this->idInduk[$nomor])->update(['jenis_hasil' => $jenisHasil]);
        }

        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => [$nomor]]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        foreach ($this->db->table('atlet')->where('pendaftaran_id', $p['id'])->where('nomor_dada', null)->orderBy('id')->get()->getResultArray() as $i => $a) {
            $this->db->table('atlet')->where('id', $a['id'])->update(['nomor_dada' => sprintf('0%03d', 101 + $i + 10 * $this->db->table('babak')->countAllResults())]);
        }

        $id = (new HasilLomba())->tambahBabak($this->idInduk[$nomor], 'Final', true, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => $seri]);

        return $id;
    }

    /**
     * Peserta satu seri urut id.
     *
     * @return list<array<string, mixed>>
     */
    private function peserta(int $babak, int $seri): array
    {
        $hasil = new HasilLomba();
        $semua = array_values(array_filter($hasil->hasilBabak($babak, $hasil->babak($babak)['nomor']), static fn (array $h): bool => $h['seri'] === $seri));
        usort($semua, static fn (array $x, array $y): int => $x['id'] <=> $y['id']);

        return $semua;
    }

    /**
     * Pindai sebagai wasit seperti `admin-wasit.js`: `foto` (isi berkas) atau `foto_id`.
     *
     * @param array{foto?: string, foto_id?: string} $kirim
     *
     * @return array<string, mixed>
     */
    private function pindai(int $babak, int $seri, array $kirim): array
    {
        service('superglobals')->setFilesArray([]);

        if (isset($kirim['foto'])) {
            $sumber = (string) tempnam(sys_get_temp_dir(), 'milklife-pindai-');
            file_put_contents($sumber, $kirim['foto']);
            $this->sumber[] = $sumber;
            service('superglobals')->setFilesArray(['foto' => ['name' => 'lembar.jpg', 'type' => 'image/jpeg', 'tmp_name' => $sumber, 'error' => UPLOAD_ERR_OK, 'size' => strlen($kirim['foto'])]]);
            unset($kirim['foto']);
        }

        Services::resetSingle('request');
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $jawaban = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak . '/pindai', ['seri' => (string) $seri] + $kirim, UjiHalaman::SESI_WASIT);
        $this->withHeaders([]);
        $jawaban->assertStatus(200);

        return (array) json_decode((string) $jawaban->getJSON(), true);
    }
}
