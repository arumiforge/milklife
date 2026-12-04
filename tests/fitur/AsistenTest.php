<?php

use App\Controllers\AsistenController;
use App\Libraries\Asisten\Asisten;
use App\Libraries\Asisten\BatasPemakaian;
use App\Libraries\Asisten\IndeksKonten;
use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\Asisten\RiwayatAsisten;
use App\Libraries\Asisten\TeksAsisten;
use App\Libraries\GambarOpsional;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\TestLogger;
use CodeIgniter\Test\TestResponse;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\TiruanAi;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Asisten "Sobat MilkLife" (F14-16, K255): indeks konten publik, mode AI
 * dan mode arahan, batas pemakaian, riwayat 30 hari, tombol di tata letak
 * publik, dan Pengaturan > Asisten AI.
 *
 * Tidak ada panggilan ke API sungguhan: `TiruanAi` dipasang sebagai
 * `curlrequest`.
 *
 * @internal
 */
final class AsistenTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const ALAMAT = 'admin/pengaturan/asisten';

    private const KUNCI = 'sk-karangan-RAHASIA-1234567890';

    private string $kunciEnkripsiLama = '';

    private TiruanAi $tiruan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kunciEnkripsiLama  = (string) config('Encryption')->key;
        config('Encryption')->key = random_bytes(32);
        Services::resetSingle('encrypter');

        $this->tiruan = new TiruanAi();
        Services::injectMock('curlrequest', $this->tiruan);

        $this->lupakanTembolok();
    }

    protected function tearDown(): void
    {
        $this->lupakanTembolok();
        Services::resetSingle('curlrequest');
        config('Encryption')->key = $this->kunciEnkripsiLama;
        Services::resetSingle('encrypter');
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    private function lupakanTembolok(): void
    {
        IndeksKonten::lupakan();
        cache()->deleteMatching('asisten_*');
        cache()->deleteMatching('throttler_asisten-*');
        Services::resetSingle('throttler');
    }

    /**
     * Data contoh yang tampil di web: kelompok umur dan nomor lomba, satu
     * sekolah Lunas (dengan NISN dan nomor WA), tanya-jawab Bantuan, agenda,
     * dan jadwal dengan ISHOMA.
     */
    private function isiKontenWeb(): void
    {
        $this->siapkanDataPanel();
        $this->buatPendaftaranPanel(['status' => 'lunas']);
        setting('HalamanDepan.tampil_peserta', true);
        setting('HalamanDepan.tampil_jadwal', true);
        setting('HalamanDepan.tampilkan_biaya', true);

        $waktu = date('Y-m-d H:i:s');
        $faq   = [
            ['pembayaran', 'Bagaimana cara membayar biaya pendaftaran?', '<p>Transfer ke rekening panitia yang tampil setelah mendaftar, lalu unggah bukti transfer di Cek Pendaftaran.</p>'],
            ['hari_lomba', 'Kapan nomor dada (BIB) dibagikan?', '<p>Nomor dada dibagikan saat daftar ulang di venue pada hari pertama.</p>'],
            ['sebelum', 'Apakah siswa SLB boleh ikut?', '<p>Boleh. Siswa SLB ikut sesuai kelompok umurnya.</p>'],
        ];

        foreach ($faq as $i => [$kategori, $pertanyaan, $jawaban]) {
            $this->db->table('faq')->insert([
                'kategori' => $kategori, 'pertanyaan' => $pertanyaan, 'jawaban' => $jawaban,
                'urutan' => $i + 1, 'aktif' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
            ]);
        }

        $this->db->table('jadwal')->insert([
            'judul' => 'Technical meeting', 'keterangan' => 'Pembahasan aturan lomba untuk guru pendamping.',
            'waktu' => '2026-12-07 09:00:00', 'tempat' => 'Aula Karangan', 'urutan' => 1, 'tampil' => 1,
            'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);

        $this->db->table('butir_jadwal')->insert([
            'jenis' => 'ishoma', 'tanggal' => '2026-12-09', 'jam' => '12:00:00', 'teks' => 'Istirahat siang',
            'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);

        IndeksKonten::lupakan();
    }

    private function nyalakan(bool $ai = true): void
    {
        setting('Asisten.tampil', true);

        if ($ai) {
            setting('Asisten.pakai_ai', true);
            setting('Asisten.alamat_dasar', 'https://ai.contoh.test/v1');
            setting('Asisten.model', 'model-karangan-mini');
            PengaturanAsisten::simpanKunci(self::KUNCI);
        }
    }

    /**
     * @param array<string, mixed> $kiriman
     */
    private function tanya(array $kiriman): TestResponse
    {
        $token = bin2hex(random_bytes(32));
        Services::resetSingle('security');

        return $this->withSession([config('Security')->tokenName => $token])
            ->withHeaders(['X-CSRF-TOKEN' => $token, 'Content-Type' => 'application/json'])
            ->withBodyFormat('json')
            ->post('asisten/tanya', $kiriman);
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(TestResponse $hasil): array
    {
        return json_decode((string) $hasil->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    private function tanyaOk(string $pertanyaan, array $riwayat = []): array
    {
        $hasil = $this->tanya(['pertanyaan' => $pertanyaan, 'riwayat' => $riwayat]);
        $hasil->assertStatus(200);

        return self::json($hasil);
    }

    // ---------- Indeks konten ----------

    public function testIndeksTanpaDataPribadi(): void
    {
        $this->isiKontenWeb();
        setting('KontakPanitia.wa', '6281200000077');

        $potongan = (new IndeksKonten())->potongan();
        $semua    = json_encode($potongan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->assertNotSame([], $potongan);
        $this->assertFalse(TestLogger::didLog('error', 'Asisten: sebagian indeks konten dilewati', false), 'Semua pembangun indeks berjalan tanpa galat.');
        $this->assertStringContainsString('Peserta dari SD KARANGAN MAJU', $semua);
        $this->assertStringContainsString('Siti Karangan', $semua);

        foreach (['9900100001', '9900100002', '6281200000001', '6281200000099', '6281200000077', '1234567890', 'Bank Karangan', 'Ibu Karangan', 'MAC2A'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $semua, "Indeks tidak boleh memuat {$pribadi}.");
        }

        // Tidak ada deretan angka panjang (NISN, WA, rekening) sama sekali.
        $this->assertDoesNotMatchRegularExpression('/\d{9,}/', $semua);
    }

    public function testIndeksDitembolokDanBerubahBilaIsiBerubah(): void
    {
        $this->isiKontenWeb();
        $sidik = IndeksKonten::sidik();
        $this->assertSame($sidik, IndeksKonten::sidik());
        $this->assertIsArray(cache(IndeksKonten::AWALAN_TEMBOLOK . $sidik) ?? (new IndeksKonten())->potongan());

        $waktu = date('Y-m-d H:i:s', time() + 5);
        $this->db->table('faq')->insert([
            'kategori' => 'cek', 'pertanyaan' => 'Bagaimana kalau lupa ID pendaftaran?', 'jawaban' => '<p>Hubungi panitia.</p>',
            'urutan' => 9, 'aktif' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);
        cache()->delete(IndeksKonten::KUNCI_SIDIK);

        $this->assertNotSame($sidik, IndeksKonten::sidik());
        $this->assertContains('Bagaimana kalau lupa ID pendaftaran?', array_column((new IndeksKonten())->potongan(), 'judul'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pertanyaanContoh(): iterable
    {
        yield 'lokasi' => ['Di mana lokasi lombanya?', '#lokasi'];
        yield 'kelompok umur' => ['Anakku lahir 2017 ikut kelompok umur apa?', '#lomba'];
        yield 'biaya' => ['Berapa ongkos lomba KU 15?', '#lomba'];
        yield 'estafet' => ['Apakah ada nomor estafet?', '#lomba'];
        yield 'bayar' => ['Bagaimana cara transfer pembayaran?', 'bantuan#faq-1'];
        yield 'bib' => ['Kapan nomor dada dibagikan?', 'bantuan#faq-2'];
        yield 'slb' => ['Siswa SLB boleh ikut?', 'bantuan#faq-3'];
        yield 'cek status' => ['Gimana cek status pendaftaran sekolahku?', 'cek-pendaftaran'];
        yield 'istirahat' => ['Jam berapa istirahat makan siang?', 'jadwal?hari=2026-12-09'];
        yield 'technical meeting' => ['Kapan technical meeting?', '#jadwal'];
        yield 'peserta' => ['Siapa saja atlet SD Karangan Maju?', 'peserta?q=SD+KARANGAN+MAJU'];
        yield 'panitia' => ['Nomor WhatsApp panitia berapa?', 'bantuan#tanya-panitia'];
    }

    /**
     * @dataProvider pertanyaanContoh
     */
    public function testPencarianMenemukanHalamanYangBenar(string $pertanyaan, string $jalur): void
    {
        $this->isiKontenWeb();

        $hasil = (new IndeksKonten())->cari($pertanyaan);

        $this->assertNotSame([], $hasil, $pertanyaan);
        $this->assertSame($jalur, $hasil[0]['jalur'], $pertanyaan . ' → ' . json_encode(array_slice($hasil, 0, 3), JSON_UNESCAPED_UNICODE));
    }

    // ---------- Mode arahan ----------

    public function testAiMatiMemakaiModeArahan(): void
    {
        $this->isiKontenWeb();
        $this->nyalakan(false);

        $jawab = $this->tanyaOk('Di mana lokasi lombanya?');

        $this->assertSame('arahan', $jawab['mode']);
        $this->assertStringContainsString(Asisten::KALIMAT_ARAHAN, $jawab['html']);
        $this->assertNull($jawab['catatan']);
        $this->assertSame(site_url('/') . '#lokasi', $jawab['tautan'][0]['alamat']);
        $this->assertSame(site_url('bantuan'), end($jawab['tautan'])['alamat']);
        $this->assertLessThanOrEqual(Asisten::TAUTAN_MAKS + 1, count($jawab['tautan']));
        $this->assertSame([], $this->tiruan->kiriman, 'API tidak boleh dipanggil saat AI mati.');

        $hari = (new BatasPemakaian())->hari(date('Y-m-d'));
        $this->assertSame(['pesan' => 1, 'pesan_ai' => 0, 'token' => 0], $hari);
        $this->assertSame('arahan', $this->db->table('asisten_riwayat')->get()->getRowArray()['mode']);
    }

    public function testTidakAdaYangCocokMenunjukkanMenuUtama(): void
    {
        $this->nyalakan(false);

        $jawab = $this->tanyaOk('resep rendang padang');

        $this->assertSame('arahan', $jawab['mode']);
        $this->assertStringContainsString(Asisten::KALIMAT_KOSONG, $jawab['html']);
        $this->assertContains(site_url('bantuan'), array_column($jawab['tautan'], 'alamat'));
        $this->assertContains('Halaman Beranda', array_column($jawab['tautan'], 'judul'));
    }

    public function testBatasPengunjungTercapaiMemakaiModeArahan(): void
    {
        $this->isiKontenWeb();
        $this->nyalakan();
        setting('Asisten.batas_jam', 2);

        $this->assertSame('ai', $this->tanyaOk('Di mana lokasi lombanya?')['mode']);
        $this->assertSame('ai', $this->tanyaOk('Kapan nomor dada dibagikan?')['mode']);
        $jawab = $this->tanyaOk('Berapa ongkos lomba KU 15?');

        $this->assertSame('arahan', $jawab['mode']);
        $this->assertSame(Asisten::CATATAN_BATAS, $jawab['catatan']);
        $this->assertStringContainsString(Asisten::KALIMAT_ARAHAN, $jawab['html']);
        $this->assertCount(2, $this->tiruan->kiriman);
    }

    public function testBatasSitusTercapaiMemakaiModeArahan(): void
    {
        $this->isiKontenWeb();
        $this->nyalakan();
        setting('Asisten.batas_situs_hari', 5);
        $this->db->table('asisten_pemakaian')->insert(['tanggal' => date('Y-m-d'), 'pesan' => 9, 'pesan_ai' => 5, 'token' => 100]);

        $jawab = $this->tanyaOk('Di mana lokasi lombanya?');

        $this->assertSame('arahan', $jawab['mode']);
        $this->assertSame(Asisten::CATATAN_BATAS, $jawab['catatan']);
        $this->assertSame([], $this->tiruan->kiriman);
    }

    public function testBatasTokenBulanTercapaiMemakaiModeArahan(): void
    {
        $this->nyalakan();
        setting('Asisten.token_bulan', 5000);
        $this->db->table('asisten_pemakaian')->insert(['tanggal' => date('Y-m-01'), 'pesan' => 9, 'pesan_ai' => 9, 'token' => 5000]);

        $this->assertSame(BatasPemakaian::TOKEN, (new BatasPemakaian())->tercapai('pengunjung-uji', PengaturanAsisten::semua()));
        $this->assertSame(Asisten::CATATAN_BATAS, $this->tanyaOk('Di mana lokasi lombanya?')['catatan']);

        // 0 = tanpa batas.
        setting('Asisten.token_bulan', 0);
        $this->assertNull((new BatasPemakaian())->tercapai('pengunjung-uji', PengaturanAsisten::semua()));
    }

    public function testGalatApiMemakaiModeArahan(): void
    {
        $this->isiKontenWeb();
        $this->nyalakan();
        $this->tiruan->status = 500;
        $this->tiruan->mentah = '{"error":{"message":"server sibuk"}}';

        $jawab = $this->tanyaOk('Di mana lokasi lombanya?');

        $this->assertSame('arahan', $jawab['mode']);
        $this->assertStringContainsString(Asisten::KALIMAT_ARAHAN, $jawab['html']);
        $this->assertNull($jawab['catatan']);
        $this->assertCount(1, $this->tiruan->kiriman);
        $this->assertLogContains('error', 'Asisten: AI gagal');
        $this->assertSame(1, (new BatasPemakaian())->hari(date('Y-m-d'))['pesan_ai'], 'Percobaan yang gagal tetap dihitung.');
    }

    public function testBatasWaktuApiMemakaiModeArahan(): void
    {
        $this->isiKontenWeb();
        $this->nyalakan();
        setting('Asisten.batas_waktu', 7);
        $this->tiruan->putus = true;

        $jawab = $this->tanyaOk('Di mana lokasi lombanya?');

        $this->assertSame('arahan', $jawab['mode']);
        $this->assertSame(7.0, (float) $this->tiruan->pilihan[0][CURLOPT_TIMEOUT_MS] / 1000);
    }

    public function testJsonRusakMemakaiModeArahan(): void
    {
        $this->nyalakan();
        $this->tiruan->mentah = 'bukan json';

        $this->assertSame('arahan', $this->tanyaOk('Di mana lokasi lombanya?')['mode']);
    }

    // ---------- Mode AI ----------

    public function testModeAiMenjawabTanpaTautanLuar(): void
    {
        $this->isiKontenWeb();
        $this->nyalakan();
        $this->tiruan->teks = "Lombanya di **Stadion Karangan**. Lihat [Waktu dan tempat](" . site_url('/') . "#lokasi), [situs lain](https://penipu.contoh/x) atau https://penipu.contoh/y.";

        $jawab = $this->tanyaOk('Di mana lokasi lombanya? NISN anakku 9900100001, WA 081234567890', [
            ['peran' => 'user', 'teks' => 'Halo'],
            ['peran' => 'assistant', 'teks' => 'Halo juga'],
        ]);

        $this->assertSame('ai', $jawab['mode']);
        $this->assertStringNotContainsString('penipu.contoh', $jawab['html']);
        $this->assertStringContainsString('<strong>Stadion Karangan</strong>', $jawab['html']);
        $this->assertStringContainsString('href="' . esc(site_url('/') . '#lokasi', 'attr') . '"', $jawab['html']);
        $this->assertLessThanOrEqual(3, count($jawab['tautan']));

        // Kiriman ke API: prompt sistem, riwayat, lalu potongan + pertanyaan yang disamarkan.
        $kiriman = $this->tiruan->kiriman[0];
        $this->assertSame('model-karangan-mini', $kiriman['model']);
        $this->assertSame('system', $kiriman['messages'][0]['role']);
        $this->assertSame(['role' => 'user', 'content' => 'Halo'], $kiriman['messages'][1]);
        $terakhir = end($kiriman['messages'])['content'];
        $this->assertStringContainsString('Stadion Karangan', $terakhir);
        $this->assertStringNotContainsString('9900100001', json_encode($kiriman));
        $this->assertStringNotContainsString('081234567890', json_encode($kiriman));
        $this->assertStringContainsString(TeksAsisten::SAMAR_NISN, $terakhir);
        $this->assertContains('Authorization: Bearer ' . self::KUNCI, $this->tiruan->pilihan[0][CURLOPT_HTTPHEADER]);
        $this->assertSame('https://ai.contoh.test/v1/chat/completions', $this->tiruan->pilihan[0][CURLOPT_URL]);

        // Riwayat dan pemakaian: tanpa NISN/WA, token dari `usage`.
        $baris = $this->db->table('asisten_riwayat')->get()->getRowArray();
        $this->assertSame('ai', $baris['mode']);
        $this->assertSame(1000, (int) $baris['token']);
        $this->assertStringNotContainsString('9900100001', $baris['pertanyaan']);
        $this->assertStringNotContainsString('081234567890', $baris['pertanyaan']);
        $this->assertSame(['pesan' => 1, 'pesan_ai' => 1, 'token' => 1000], (new BatasPemakaian())->hari(date('Y-m-d')));
    }

    public function testTokenDiperkirakanBilaPenyediaTidakMengirimUsage(): void
    {
        $this->nyalakan();
        $this->tiruan->tanpaUsage = true;

        $this->assertSame('ai', $this->tanyaOk('Di mana lokasi lombanya?')['mode']);
        $this->assertGreaterThan(0, (new BatasPemakaian())->hari(date('Y-m-d'))['token']);
    }

    // ---------- Titik akhir publik ----------

    public function testTokenCsrfDanValidasiPertanyaan(): void
    {
        $this->nyalakan(false);

        $token = $this->get('asisten/token');
        $token->assertStatus(200);
        $this->assertSame('siap', self::json($token)['status']);
        $this->assertStringContainsString('no-store', $token->response()->getHeaderLine('Cache-Control'));

        $this->tanya(['pertanyaan' => '   '])->assertStatus(422);
        $this->tanya(['pertanyaan' => str_repeat('a', 301)])->assertStatus(422);
        $this->tanya(['pertanyaan' => str_repeat('a', 300)])->assertStatus(200);

        setting('Asisten.panjang_tanya', 50);
        $panjang = $this->tanya(['pertanyaan' => str_repeat('a', 51)]);
        $panjang->assertStatus(422);
        $this->assertStringContainsString('50 huruf', self::json($panjang)['pesan']);

        Services::resetSingle('security');

        try {
            $this->withHeaders(['Content-Type' => 'application/json'])->withBodyFormat('json')->post('asisten/tanya', ['pertanyaan' => 'Halo']);
            $this->fail('Kiriman tanpa token CSRF seharusnya ditolak.');
        } catch (SecurityException $e) {
            $this->assertSame(403, $e->getCode());
        }
    }

    public function testTerlaluBanyakPermintaanDitolak(): void
    {
        $this->nyalakan(false);

        for ($i = 0; $i < AsistenController::BATAS_PERMINTAAN; $i++) {
            $this->get('asisten/token')->assertStatus(200);
        }

        $hasil = $this->get('asisten/token');
        $hasil->assertStatus(429);
        $this->assertNotSame('', $hasil->response()->getHeaderLine('Retry-After'));
    }

    public function testSakelarMatiTanpaTombolDanAlamat404(): void
    {
        $this->assertFalse(PengaturanAsisten::tampil());

        $this->get('/')->assertDontSee('data-buka-asisten');
        $this->get('bantuan')->assertDontSee('panel-asisten');

        foreach (['get' => 'asisten/token', 'post' => 'asisten/tanya'] as $metode => $alamat) {
            try {
                $metode === 'get' ? $this->get($alamat) : $this->tanya(['pertanyaan' => 'Halo']);
                $this->fail("{$alamat} seharusnya 404 selama sakelar mati.");
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testTombolTampilDiHalamanPublikDanTidakDiHalamanTerlarang(): void
    {
        $this->siapkanDataPanel();
        $this->nyalakan(false);

        $beranda = $this->get('/');
        $beranda->assertOK();
        $xpath = $this->xpathDari($beranda);
        $this->assertSame(1, $xpath->query('//button[@data-buka-asisten and @aria-controls="panel-asisten"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="panel-asisten" and @role="dialog" and @aria-modal="true" and @hidden]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-obrolan-asisten and @aria-live="polite"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-privasi-asisten]')->length);
        $this->assertSame(5, $xpath->query('//button[@data-saran]')->length, 'Lima saran bawaan untuk hari lomba (K264).');
        $this->assertStringContainsString('disimpan secara anonim', $xpath->query('//*[@data-privasi-asisten]')->item(0)?->textContent ?? '');
        $this->assertSame(1, $xpath->query('//script[@data-alamat-skrip and contains(@src, "asisten-muat")]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "js/asisten.js")]')->length, 'asisten.js dimuat malas.');
        // Tanpa gambar maskot: ikon.
        $this->assertSame(0, $xpath->query('//button[@data-buka-asisten]//img')->length);

        $this->get('bantuan')->assertSee('data-buka-asisten');
        $this->get('cek-pendaftaran')->assertDontSee('data-buka-asisten');
        $this->get('pendaftaran')->assertDontSee('data-buka-asisten');
    }

    public function testGambarMaskotDipakaiBilaAda(): void
    {
        $this->nyalakan(false);
        $this->taruhGambarUji('asisten/sobat-tombol.webp');
        $this->taruhGambarUji('asisten/sobat-avatar.webp');

        $xpath = $this->xpathDari($this->get('/'));

        $this->assertSame(1, $xpath->query('//button[@data-buka-asisten]//img[contains(@src, "asisten/sobat-tombol.webp")]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="panel-asisten"]//img[contains(@src, "asisten/sobat-avatar.webp")]')->length);
    }

    public function testTanpaGambarGerakTidakAdaPictureDanPita(): void
    {
        $this->nyalakan(false);

        // Tanpa berkas apa pun: ikon dengan kelas gerak, tanpa `<picture>`, tanpa pita.
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(1, $xpath->query('//button[@data-buka-asisten and contains(@class, "tombol-asisten")]//*[name()="svg" and contains(@class, "maskot-tombol")]')->length);
        $this->assertSame(0, $xpath->query('//picture')->length);
        $this->assertSame(0, $xpath->query('//*[@data-pita-asisten]')->length);
        $this->assertSame('', $xpath->query('//*[@id="panel-asisten"]/@data-gambar-berpikir-gerak')->item(0)?->nodeValue);

        // Hanya berkas `-gerak` tanpa berkas diam: tetap ikon (pengunjung kurangi gerak butuh berkas diam).
        $this->taruhGambarUji('asisten/sobat-tombol-gerak.webp');
        $this->taruhGambarUji('asisten/sobat-berpikir-gerak.webp');
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(0, $xpath->query('//picture')->length);
        $this->assertSame(0, $xpath->query('//button[@data-buka-asisten]//img')->length);
        $this->assertSame('', $xpath->query('//*[@id="panel-asisten"]/@data-gambar-berpikir-gerak')->item(0)?->nodeValue);

        // Berkas diam saja: `<img>` biasa dengan kelas gerak, tanpa `<picture>`.
        $this->taruhGambarUji('asisten/sobat.webp');
        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(0, $xpath->query('//picture')->length);
        $this->assertSame(1, $xpath->query('//*[@data-sapaan-asisten]/img[contains(@class, "maskot-asisten") and contains(@class, "maskot-sapa") and contains(@src, "asisten/sobat.webp")]')->length);
    }

    public function testWebpBeranimasiDipakaiBilaAda(): void
    {
        $this->nyalakan(false);

        foreach (['sobat-tombol', 'sobat-tombol-gerak', 'sobat', 'sobat-gerak', 'sobat-berpikir', 'sobat-berpikir-gerak', 'sobat-arahan', 'sobat-maaf', 'sobat-maaf-gerak'] as $nama) {
            $this->taruhGambarUji('asisten/' . $nama . '.webp', $nama);
        }

        $xpath = $this->xpathDari($this->get('/'));
        $media = 'media="(prefers-reduced-motion: no-preference)"';

        foreach (['//button[@data-buka-asisten]' => 'sobat-tombol', '//*[@data-sapaan-asisten]' => 'sobat'] as $induk => $nama) {
            $picture = $xpath->query($induk . '/picture[contains(@class, "maskot-gerak")]');
            $this->assertSame(1, $picture->length, $nama);
            $this->assertSame(1, $xpath->query('source[@media="(prefers-reduced-motion: no-preference)" and @type="image/webp" and contains(@srcset, "asisten/' . $nama . '-gerak.webp?v=")]', $picture->item(0))->length, $nama);
            // Pengurai HTML libxml tidak mengenal `<source>` sebagai elemen kosong, jadi `<img>` dicari sebagai turunan.
            $this->assertSame(1, $xpath->query('.//img[@alt="" and contains(@class, "maskot-asisten") and contains(@src, "asisten/' . $nama . '.webp?v=")]', $picture->item(0))->length, $nama);
        }

        $panel = $xpath->query('//*[@id="panel-asisten"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $panel);
        $this->assertStringContainsString('asisten/sobat-berpikir-gerak.webp?v=', $panel->getAttribute('data-gambar-berpikir-gerak'));
        $this->assertStringContainsString('asisten/sobat-maaf-gerak.webp?v=', $panel->getAttribute('data-gambar-maaf-gerak'));
        $this->assertStringContainsString('asisten/sobat-arahan.webp?v=', $panel->getAttribute('data-gambar-arahan'));
        $this->assertSame('', $panel->getAttribute('data-gambar-arahan-gerak'), 'Tanpa berkas -gerak: hanya gambar diam.');
        $this->assertSame('(prefers-reduced-motion: no-preference)', $panel->getAttribute('data-media-gerak'));
        $this->assertSame(2, substr_count(html_entity_decode(GambarOpsional::imgGerak('asisten/sobat.webp') . GambarOpsional::imgGerak('asisten/sobat-tombol.webp')), $media));
        $this->assertStringStartsWith('<img ', GambarOpsional::imgGerak('asisten/sobat-arahan.webp'));
        $this->assertSame('', GambarOpsional::imgGerak('asisten/sobat-avatar.webp'));
        $this->assertSame('asisten/sobat-gerak.webp', GambarOpsional::jalurGerak('asisten/sobat.webp'));
    }

    public function testPitaSapaanHanyaBilaBerkasAda(): void
    {
        $this->nyalakan(false);
        $this->taruhGambarUji('asisten/sobat-sapa-latar.webp');

        $xpath = $this->xpathDari($this->get('/'));
        $pita  = $xpath->query('//*[@data-isi-asisten]/img[@data-pita-asisten]');
        $this->assertSame(1, $pita->length);
        $img = $pita->item(0);
        $this->assertInstanceOf(DOMElement::class, $img);
        $this->assertStringContainsString('asisten/sobat-sapa-latar.webp?v=', $img->getAttribute('src'));
        $this->assertSame('', $img->getAttribute('alt'));
        $this->assertSame('lazy', $img->getAttribute('loading'));
        $this->assertSame(['960', '400'], [$img->getAttribute('width'), $img->getAttribute('height')]);
        $this->assertStringContainsString('rounded-xl', $img->getAttribute('class'));
        // Pita di atas gelembung sapaan.
        $this->assertSame(1, $xpath->query('//*[@data-pita-asisten]/following-sibling::*[1][@data-sapaan-asisten]')->length);
    }

    public function testGerakCssHanyaBilaTidakKurangiGerak(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');
        $this->assertSame(1, preg_match('#/\* ===== F14-16.*?/\* ===== akhir F14-16#s', $css, $m));
        $blok = $m[0];

        // Buang isi setiap `@media (prefers-reduced-motion: no-preference) { … }` (kurung seimbang).
        $luar  = '';
        $dalam = '';
        $pos   = 0;

        while (($awal = strpos($blok, '@media (prefers-reduced-motion: no-preference)', $pos)) !== false) {
            $luar .= substr($blok, $pos, $awal - $pos);
            $buka    = strpos($blok, '{', $awal);
            $tingkat = 0;

            for ($i = $buka, $n = strlen($blok); $i < $n; $i++) {
                $tingkat += $blok[$i] === '{' ? 1 : ($blok[$i] === '}' ? -1 : 0);

                if ($tingkat === 0) {
                    break;
                }
            }

            $dalam .= substr($blok, $buka, $i - $buka + 1);
            $pos = $i + 1;
        }

        $luar .= substr($blok, $pos);

        $this->assertDoesNotMatchRegularExpression('/(^|[;{\s])animation(-name)?\s*:\s*(?!none)/m', $luar, 'Gerak hanya di dalam prefers-reduced-motion: no-preference.');

        foreach (['asisten-ambang', 'asisten-lambai', 'asisten-lompat', 'asisten-pantul', 'asisten-titik', 'asisten-goyang'] as $nama) {
            $this->assertStringContainsString($nama, $dalam);
            $this->assertStringContainsString('@keyframes ' . $nama, $luar);
        }

        foreach (['.tombol-asisten', '.maskot-tombol', '.maskot-sapa', '.maskot-berpikir', '.maskot-goyang', '.titik-asisten'] as $kelas) {
            $this->assertStringContainsString($kelas, $dalam);
        }

        $this->assertStringNotContainsString('.gif', $blok);

        $js = (string) file_get_contents(FCPATH . 'aset/js/asisten.js');

        foreach (['maskot-berpikir', 'maskot-goyang', 'titik-asisten', 'data-media-gerak', "'-gerak'", "createElement('picture')", "createElement('source')"] as $teks) {
            $this->assertStringContainsString($teks, $js);
        }
    }

    public function testServiceWorkerTidakMenyimpanAsisten(): void
    {
        $this->assertMatchesRegularExpression("/JALUR_PRIBADI[^\n]*asisten/", (string) file_get_contents(FCPATH . 'sw.js'));
    }

    // ---------- Riwayat ----------

    public function testRiwayatLebihDari30HariDihapus(): void
    {
        $lama  = date('Y-m-d H:i:s', strtotime('-31 days'));
        $masih = date('Y-m-d H:i:s', strtotime('-29 days'));

        foreach ([$lama, $masih] as $waktu) {
            $this->db->table('asisten_riwayat')->insert([
                'pertanyaan' => 'Tanya ' . $waktu, 'pertanyaan_normal' => 'tanya', 'jawaban' => 'Jawab', 'mode' => 'arahan',
                'tautan' => '[]', 'token' => 0, 'dibuat_pada' => $waktu,
            ]);
        }

        (new RiwayatAsisten())->simpan('Pertanyaan baru', 'Jawaban', RiwayatAsisten::MODE_ARAHAN, [], 0);

        $sisa = array_column($this->db->table('asisten_riwayat')->get()->getResultArray(), 'pertanyaan');
        $this->assertNotContains('Tanya ' . $lama, $sisa);
        $this->assertContains('Tanya ' . $masih, $sisa);
        $this->assertContains('Pertanyaan baru', $sisa);
    }

    public function testRiwayatTanpaIdentitasPengunjung(): void
    {
        $kolom = array_map('strtolower', $this->db->getFieldNames('asisten_riwayat'));

        foreach (['ip', 'ip_address', 'user_agent', 'agen', 'sesi', 'session_id', 'pengunjung'] as $terlarang) {
            $this->assertNotContains($terlarang, $kolom);
        }
    }

    // ---------- Pengaturan > Sobat MilkLife ----------

    /**
     * @return array<string, string>
     */
    private static function isianSah(array $ubah = []): array
    {
        return $ubah + [
            'tampil'           => '1',
            'pakai_ai'         => '1',
            'alamat_dasar'     => 'https://ai.contoh.test/v1/',
            'model'            => 'model-karangan-mini',
            'kunci_api'        => self::KUNCI,
            'suhu'             => '0,4',
            'token_jawaban'    => '400',
            'batas_waktu'      => '20',
            'batas_jam'        => '10',
            'batas_hari'       => '30',
            'batas_situs_hari' => '2000',
            'token_hari'       => '300000',
            'token_bulan'      => '3000000',
            'panjang_tanya'    => '300',
            'sapaan'           => 'Halo dari Sobat!',
            'saran'            => "Kapan lombanya?\nDi mana lokasinya?",
        ];
    }

    public function testBawaanMati(): void
    {
        $atur = PengaturanAsisten::semua();

        $this->assertFalse($atur['tampil']);
        $this->assertFalse($atur['pakai_ai']);
        $this->assertSame(10, $atur['batas_jam']);
        $this->assertSame(30, $atur['batas_hari']);
        $this->assertSame(2000, $atur['batas_situs_hari']);
        $this->assertSame(300000, $atur['token_hari']);
        $this->assertSame(3000000, $atur['token_bulan']);
        $this->assertSame(300, $atur['panjang_tanya']);
    }

    public function testHalamanPengaturanHanyaUntukAdmin(): void
    {
        $this->bukaSebagaiAdmin(self::ALAMAT)->assertOK();
        $this->bukaSebagaiAdmin(self::ALAMAT . '/pemakaian')->assertOK();
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/pemakaian');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/pemakaian/hapus', 'post');
        $this->bukaSebagaiAdmin(self::ALAMAT, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
        $this->assertTokenCsrfWajib(self::ALAMAT, self::isianSah());
        $this->assertFalse(PengaturanAsisten::tampil());
    }

    public function testKunciDisimpanTerenkripsiDanTidakPernahTampil(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah());

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $mentah = (string) setting('Asisten.kunci_api');
        $this->assertNotSame('', $mentah);
        $this->assertStringNotContainsString(self::KUNCI, $mentah);
        $this->assertStringNotContainsString(self::KUNCI, (string) base64_decode($mentah, true));
        $this->assertSame(self::KUNCI, PengaturanAsisten::kunci());
        $this->assertSame('https://ai.contoh.test/v1', setting('Asisten.alamat_dasar'));
        $this->assertSame(0.4, PengaturanAsisten::semua()['suhu']);
        $this->assertSame(['Kapan lombanya?', 'Di mana lokasinya?'], PengaturanAsisten::semua()['saran']);

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT);
        $halaman->assertOK();
        $halaman->assertDontSee(self::KUNCI);
        $halaman->assertDontSee($mentah);
        $this->assertSame('', $this->xpathDari($halaman)->query('//input[@name="kunci_api"]')->item(0)?->getAttribute('value'));

        // Kunci kosong = kunci lama tetap.
        $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['kunci_api' => '']));
        $this->assertSame(self::KUNCI, PengaturanAsisten::kunci());

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/hapus-kunci'), self::ALAMAT . '#penyedia');
        $this->assertSame('', (string) setting('Asisten.kunci_api'));
    }

    public function testIsianSalahDitolak(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah([
            'alamat_dasar' => 'http://ai.contoh.test/v1',
            'model'        => 'model dengan spasi',
            'suhu'         => '3',
            'batas_jam'    => '-1',
            'saran'        => implode("\n", array_fill(0, 6, 'Saran')),
        ]));

        $this->assertIsianSalahDitampilkanUlang($hasil, ['alamat_dasar', 'model', 'suhu', 'batas_jam', 'saran']);
        $hasil->assertDontSee(self::KUNCI);
        $this->assertFalse(PengaturanAsisten::tampil());
        $this->assertSame('', (string) setting('Asisten.kunci_api'));

        $tanpaKunci = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['kunci_api' => '']));
        $this->assertIsianSalahDitampilkanUlang($tanpaKunci, ['kunci_api']);
    }

    public function testAlamatLocalhostHanyaDiLuarProduksi(): void
    {
        $this->assertTrue(PengaturanAsisten::alamatSah('https://api.contoh.test/v1'));
        $this->assertTrue(PengaturanAsisten::alamatSah('http://localhost:11434/v1'));
        $this->assertFalse(PengaturanAsisten::alamatSah('http://api.contoh.test/v1'));
        $this->assertFalse(PengaturanAsisten::alamatSah('ftp://api.contoh.test'));
    }

    public function testCobaSambungan(): void
    {
        $this->nyalakan();
        $this->tiruan->teks = 'Sambungan berhasil.';

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/coba');
        $hasil->assertRedirectTo(site_url(self::ALAMAT . '#penyedia'));
        $this->assertStringContainsString('Sambungan berhasil. Jawaban uji: "Sambungan berhasil."', (string) session('pesan_sukses'));

        $this->tiruan->status = 401;
        $this->tiruan->mentah = '{"error":{"message":"Incorrect API key ' . self::KUNCI . '"}}';
        $this->kirimSebagaiAdmin(self::ALAMAT . '/coba');
        $galat = (string) session('pesan_galat');
        $this->assertStringStartsWith('Sambungan gagal.', $galat);
        $this->assertStringNotContainsString(self::KUNCI, $galat);
    }

    public function testHalamanPemakaianDanHapusRiwayat(): void
    {
        $this->nyalakan(false);
        $this->tanyaOk('Di mana lokasi lombanya?');
        $this->tanyaOk('Di mana lokasi lombanya?');
        $this->db->table('asisten_pemakaian')->where('tanggal', date('Y-m-d'))->update(['pesan_ai' => 1, 'token' => 1234]);

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT . '/pemakaian');
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//*[@id="grafik-asisten"]')->length);
        $this->assertSame(1, $xpath->query('//script[@id="data-asisten" and @type="application/json"]')->length);
        $this->assertStringContainsString('Di mana lokasi lombanya?', $xpath->query('//*[@data-tersering]')->item(0)?->textContent ?? '');
        $this->assertSame(2, $xpath->query('//*[@data-terbaru]/li')->length);
        $halaman->assertSee('1.234');
        $this->assertSame(1, $xpath->query('//form[@data-hapus-riwayat-asisten and @data-konfirmasi]')->length);

        $data = json_decode((string) $xpath->query('//script[@id="data-asisten"]')->item(0)?->textContent, true);
        $this->assertCount(30, $data['tanggal']);
        $this->assertSame(1, end($data['ai']));
        $this->assertSame(1, end($data['arahan']));

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/pemakaian/hapus'), self::ALAMAT . '/pemakaian');
        $this->assertSame(0, $this->db->table('asisten_riwayat')->countAllResults());
        $this->assertSame(2, (new BatasPemakaian())->hari(date('Y-m-d'))['pesan'], 'Angka harian tetap disimpan.');
    }

    public function testMenuPengaturanMemuatAsisten(): void
    {
        $this->bukaSebagaiAdmin('admin/pengaturan')->assertSee(site_url(self::ALAMAT));
    }
}
