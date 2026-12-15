<?php

use App\Filters\CsrfFilter;
use App\Libraries\Cadangan\CadanganLengkap;
use App\Libraries\Notifikasi\KirimNotifikasi;
use App\Libraries\Notifikasi\LanggananNotifikasi;
use App\Libraries\Notifikasi\PengirimPush;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\StreamFilterTrait;
use CodeIgniter\Test\TestResponse;
use Config\Notifikasi;
use Tests\Support\KirimFormulir;
use Tests\Support\NotifikasiUji;
use Tests\Support\UjiBasisData;

/**
 * Pasang aplikasi dan notifikasi web push (F12-05, K201): tombol di tata
 * letak publik, langganan publik (token CSRF, simpan, berhenti, batas
 * permintaan), Konten > Notifikasi (kirim dengan pengirim tiruan, riwayat
 * berhalaman, batas waktu, kunci pengiriman), fitur tersembunyi tanpa kunci
 * VAPID, dan `notifikasi:kunci`. Alamat langganan karangan, tanpa jaringan.
 *
 * @internal
 */
final class NotifikasiTest extends UjiBasisData
{
    use KirimFormulir;
    use NotifikasiUji;
    use StreamFilterTrait;

    private const ADMIN = 'admin/notifikasi';

    /**
     * Pengirim tiruan: jawaban per akhir alamat langganan, bawaan terkirim.
     */
    private object $tiruan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tiruan = new class () implements PengirimPush {
            /** @var list<array{langganan: list<array<string, mixed>>, muatan: string}> */
            public array $panggilan = [];

            /** @var array<string, string> */
            public array $jawaban = [];

            public function kirim(array $langganan, string $muatan): array
            {
                $this->panggilan[] = ['langganan' => $langganan, 'muatan' => $muatan];
                $hasil             = [];

                foreach ($langganan as $baris) {
                    $hasil[$baris['id']] = $this->jawaban[basename($baris['endpoint'])] ?? self::TERKIRIM;
                }

                return $hasil;
            }
        };
        Services::injectMock('pengirimPush', $this->tiruan);
    }

    // ---------- Tanpa kunci: tersembunyi ----------

    public function testTanpaKunciNotifikasiTersembunyi(): void
    {
        $this->matikanNotifikasi();

        $xpath = $this->xpathDari($this->get('/'));
        $this->assertSame(0, $xpath->query('//*[@data-tombol-notifikasi]')->length);
        $this->assertSame('', $xpath->query('//*[@data-aplikasi]')->item(0)?->getAttribute('data-vapid'));
        // Pasang aplikasi tetap ada (tersembunyi sampai peramban menawarkannya): bilah atas, laci ponsel, dan kolom Tautan kaki (F16-01).
        $this->assertSame(3, $xpath->query('//li[@data-butir-aplikasi="pasang"][@hidden]//button[@data-pasang-aplikasi]')->length);

        foreach (['get' => 'notifikasi/token', 'post' => 'notifikasi/langganan'] as $metode => $alamat) {
            try {
                $metode === 'get' ? $this->get($alamat) : $this->kirimJson($alamat, self::langgananContoh());
                $this->fail($alamat . ' seharusnya 404 tanpa kunci.');
            } catch (PageNotFoundException $e) {
                $this->assertSame(404, $e->getCode());
            }
        }

        $hasil = $this->bukaSebagaiAdmin(self::ADMIN);
        $hasil->assertOK();
        $hasil->assertSee('Notifikasi belum dinyalakan di server ini.');
        $this->assertSame(0, $this->xpathDari($hasil)->query('//form[@data-formulir-notifikasi]')->length);

        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ADMIN . '/kirim', ['judul' => 'A', 'isi' => 'B']), self::ADMIN);
        $this->assertSame([], $this->tiruan->panggilan);
    }

    // ---------- Tata letak publik ----------

    public function testTombolPasangDanNotifikasiDiTataLetakPublik(): void
    {
        $config = $this->nyalakanNotifikasi();

        foreach (['/', 'bantuan', 'unduhan'] as $alamat) {
            $xpath = $this->xpathDari($this->get($alamat));
            $data  = $xpath->query('//*[@data-aplikasi]')->item(0);

            $this->assertNotNull($data, $alamat);
            $this->assertSame($config->vapidPublik, $data->getAttribute('data-vapid'));
            $this->assertSame(alamat_service_worker(), $data->getAttribute('data-sw'));
            $this->assertMatchesRegularExpression('#^' . preg_quote(base_url('sw.js'), '#') . '\?v=[0-9a-f]{10}$#', $data->getAttribute('data-sw'));
            $this->assertSame('/', $data->getAttribute('data-cakupan'));
            $this->assertSame(site_url('notifikasi/langganan'), $data->getAttribute('data-alamat-langganan'));

            // Bilah atas (layar lebar) dan laci ponsel, tersembunyi sampai skrip memeriksa peramban; Pasang aplikasi juga di kolom Tautan kaki (F16-01).
            $this->assertSame(2, $xpath->query('//li[@data-butir-aplikasi="notifikasi"][@hidden]//button[@data-tombol-notifikasi][@aria-pressed="false"]')->length, $alamat);
            $this->assertSame(3, $xpath->query('//li[@data-butir-aplikasi="pasang"][@hidden]//button[normalize-space()="Pasang aplikasi"]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//footer//li[@data-butir-aplikasi="pasang"][@hidden]//button[@data-pasang-aplikasi]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//*[@data-laci-publik]//*[@data-laci-aplikasi][@hidden]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//*[@data-modal-iphone][contains(., "Tambah ke Layar Utama")]')->length, $alamat);
            $this->assertSame(1, $xpath->query('//script[contains(@src, "aset/js/aplikasi.js")]')->length, $alamat);
        }

        // Halaman admin tidak memakai tata letak publik.
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'))->query('//*[@data-aplikasi]')->length);
    }

    public function testManifestDanServiceWorker(): void
    {
        $manifest = json_decode((string) file_get_contents(FCPATH . 'manifest.webmanifest'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('./', $manifest['id']);
        $this->assertSame('./', $manifest['scope']);

        $sw = (string) file_get_contents(FCPATH . 'sw.js');
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
        $this->assertStringContainsString("permintaan.method !== 'GET'", $sw);
        // Halaman tidak pernah disimpan; jalur pribadi sama sekali tidak dilewati service worker.
        $this->assertStringNotContainsString('text/html', $sw);
        $this->assertSame(1, preg_match('/var JALUR_PRIBADI = \\/(.*)\\/;/', $sw, $m));
        $pola = '/' . $m[1] . '/';
        foreach (['admin', 'admin/dasbor', 'cek-pendaftaran', 'bukti/0123456789abcdef01234567/x', 'pendaftaran', 'notifikasi/token', 'layar', 'unggahan/a.jpg'] as $jalur) {
            $this->assertSame(1, preg_match($pola, $jalur), 'Jalur ' . $jalur . ' tidak dilewati service worker.');
        }
        foreach (['', 'jadwal', 'hasil/3', 'bantuan', 'unduhan', 'peserta', 'administrasi-lain'] as $jalur) {
            $this->assertSame(0, preg_match($pola, $jalur), 'Halaman umum ' . $jalur . ' memakai halaman luring.');
        }

        $this->assertFileExists(FCPATH . 'luring.html');
        $this->assertStringContainsString('Tidak ada sambungan internet', (string) file_get_contents(FCPATH . 'luring.html'));
    }

    // ---------- Langganan publik ----------

    public function testTokenLanggananDanBerhenti(): void
    {
        $this->nyalakanNotifikasi();

        $token = $this->get('notifikasi/token');
        $token->assertOK();
        $this->assertStringContainsString('no-store', $token->response()->getHeaderLine('Cache-Control'));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32,}$/', (string) ($this->json($token)['csrf'] ?? ''));

        $contoh = self::langgananContoh('https://fcm.googleapis.com/fcm/send/karangan-a');
        $hasil  = $this->kirimJson('notifikasi/langganan', $contoh, ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36']);
        $hasil->assertStatus(201);
        $this->assertSame('tersimpan', $this->json($hasil)['status']);

        $baris = $this->db->table('langganan_notifikasi')->get()->getResultArray();
        $this->assertCount(1, $baris);
        $this->assertSame($contoh['endpoint'], $baris[0]['endpoint']);
        $this->assertSame(hash('sha256', $contoh['endpoint']), $baris[0]['sidik']);
        $this->assertSame($contoh['keys']['p256dh'], $baris[0]['p256dh']);
        $this->assertSame('Chrome, Android', $baris[0]['perangkat']);
        $this->assertNull($baris[0]['dipakai_pada']);

        // Peramban yang sama mengirim lagi dengan kunci baru: diperbarui, bukan ditambah.
        $lagi = self::langgananContoh($contoh['endpoint']);
        $this->kirimJson('notifikasi/langganan', $lagi)->assertStatus(200);
        $this->assertSame(1, $this->db->table('langganan_notifikasi')->countAllResults());
        $this->assertSame($lagi['keys']['auth'], $this->db->table('langganan_notifikasi')->get()->getRow()->auth);

        $berhenti = $this->kirimJson('notifikasi/berhenti', ['endpoint' => $contoh['endpoint']]);
        $berhenti->assertOK();
        $this->assertSame('berhenti', $this->json($berhenti)['status']);
        $this->assertSame(0, $this->db->table('langganan_notifikasi')->countAllResults());

        // Berhenti untuk alamat yang tidak ada tetap berhasil (sudah tidak berlangganan).
        $this->kirimJson('notifikasi/berhenti', ['endpoint' => $contoh['endpoint']])->assertOK();
        $this->kirimJson('notifikasi/berhenti', [])->assertStatus(422);
    }

    public function testLanggananTidakSahDitolak(): void
    {
        $this->nyalakanNotifikasi();

        $hasil = $this->kirimJson('notifikasi/langganan', ['endpoint' => 'https://fcm.googleapis.com/x', 'keys' => ['p256dh' => 'abc', 'auth' => 'def']]);
        $hasil->assertStatus(422);
        $this->assertSame(LanggananNotifikasi::PESAN_TIDAK_SAH, $this->json($hasil)['pesan']);

        $hasil = $this->kirimJson('notifikasi/langganan', self::langgananContoh('https://127.0.0.1/rahasia'));
        $hasil->assertStatus(422);
        $this->assertSame(LanggananNotifikasi::PESAN_LAYANAN, $this->json($hasil)['pesan']);

        $this->assertSame(0, $this->db->table('langganan_notifikasi')->countAllResults());
    }

    public function testLanggananWajibTokenCsrf(): void
    {
        $this->nyalakanNotifikasi();
        config('Security')->redirect = true;
        Services::resetSingle('security');

        $namaToken = config('Security')->tokenName;
        $tokenSesi = bin2hex(random_bytes(32));

        $hasil = $this->withSession([$namaToken => $tokenSesi])
            ->withHeaders(['X-CSRF-TOKEN' => str_repeat('b', 64), 'Content-Type' => 'application/json', 'Accept' => 'application/json'])
            ->withBodyFormat('json')
            ->post('notifikasi/langganan', self::langgananContoh());

        // K118 B1: jawaban JSON dengan token yang berlaku, supaya skrip bisa mengulang sekali.
        $hasil->assertStatus(403);
        $isi = $this->json($hasil);
        $this->assertSame('kedaluwarsa', $isi['status']);
        $this->assertSame(CsrfFilter::PESAN, $isi['pesan']);
        $this->assertSame($tokenSesi, $isi['csrf']);
        $this->assertSame(0, $this->db->table('langganan_notifikasi')->countAllResults());
    }

    public function testLanggananDibatasiPerAlamatIp(): void
    {
        $this->nyalakanNotifikasi()->batasPermintaan = 2;

        $this->kirimJson('notifikasi/langganan', self::langgananContoh('https://fcm.googleapis.com/fcm/send/1'))->assertStatus(201);
        $this->kirimJson('notifikasi/langganan', self::langgananContoh('https://fcm.googleapis.com/fcm/send/2'))->assertStatus(201);

        $hasil = $this->kirimJson('notifikasi/langganan', self::langgananContoh('https://fcm.googleapis.com/fcm/send/3'));
        $hasil->assertStatus(429);
        $this->assertNotSame('', $hasil->response()->getHeaderLine('Retry-After'));
        $this->assertStringContainsString('Terlalu banyak permintaan', $this->json($hasil)['pesan']);
        $this->assertSame(2, $this->db->table('langganan_notifikasi')->countAllResults());
    }

    // ---------- Panel: Konten > Notifikasi ----------

    public function testHalamanPanelTertutupUntukYangBelumMasuk(): void
    {
        $this->nyalakanNotifikasi();
        $this->assertBelumMasukDialihkan(self::ADMIN);
        $this->assertBelumMasukDialihkan(self::ADMIN . '/kirim', 'post');
    }

    public function testHalamanPanelMenampilkanJumlahDanMenu(): void
    {
        $this->nyalakanNotifikasi();
        $this->tambahLangganan(3);

        $hasil = $this->bukaSebagaiAdmin(self::ADMIN);
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $this->assertSame('3', $xpath->query('//*[@data-jumlah-pelanggan]')->item(0)?->getAttribute('data-jumlah-pelanggan'));
        $formulir = $xpath->query('//form[@data-formulir-notifikasi]')->item(0);
        $this->assertNotNull($formulir);
        $this->assertSame(site_url(self::ADMIN . '/kirim'), $formulir->getAttribute('action'));
        $this->assertStringContainsString('3 perangkat', $formulir->getAttribute('data-konfirmasi'));
        $this->assertSame('60', $xpath->query('//input[@name="judul"]')->item(0)?->getAttribute('maxlength'));
        $this->assertSame('180', $xpath->query('//textarea[@name="isi"]')->item(0)?->getAttribute('maxlength'));
        $this->assertSame('/jadwal', $xpath->query('//input[@name="tautan"]')->item(0)?->getAttribute('placeholder'), 'Contoh tautan berupa jalur singkat (K308, K394).');
        $this->assertSame(1, $xpath->query('//*[@data-pratinjau-notifikasi]')->length);
        $this->assertGreaterThan(0, $xpath->query('//a[@href="' . site_url(self::ADMIN) . '"][normalize-space()="Notifikasi"]')->length, 'Butir menu Notifikasi.');
        $hasil->assertSee('Belum ada notifikasi yang dikirim.');
    }

    public function testKirimKeSemuaDanRiwayat(): void
    {
        $this->nyalakanNotifikasi();
        $id = $this->tambahLangganan(4);
        $this->tiruan->jawaban = ['karangan-2' => PengirimPush::KEDALUWARSA, 'karangan-3' => PengirimPush::GAGAL];

        $hasil = $this->kirimSebagaiAdmin(self::ADMIN . '/kirim', ['judul' => ' Jadwal hari kedua ', 'isi' => 'Lari 60 m mulai pukul 08.00.', 'tautan' => '/jadwal']);

        $this->assertBerhasilDialihkan(
            $hasil,
            self::ADMIN . '#riwayat-notifikasi',
            'Notifikasi terkirim ke 2 perangkat. 1 perangkat belum bisa dikirimi; langganannya tetap disimpan untuk kiriman berikutnya. 1 langganan yang sudah tidak berlaku dihapus.',
        );

        $this->assertCount(1, $this->tiruan->panggilan);
        $this->assertSame(
            ['judul' => 'Jadwal hari kedua', 'isi' => 'Lari 60 m mulai pukul 08.00.', 'tautan' => site_url('jadwal')],
            json_decode($this->tiruan->panggilan[0]['muatan'], true),
        );

        // Langganan kedaluwarsa dihapus; yang diterima ditandai dipakai; yang gagal tetap.
        $sisa = array_column($this->db->table('langganan_notifikasi')->get()->getResultArray(), null, 'id');
        $this->assertSame([$id[0], $id[1], $id[3]], array_map('intval', array_keys($sisa)));
        $this->assertNotNull($sisa[$id[0]]['dipakai_pada']);
        $this->assertNotNull($sisa[$id[1]]['dipakai_pada']);
        $this->assertNull($sisa[$id[3]]['dipakai_pada']);

        $riwayat = $this->db->table('notifikasi_terkirim')->get()->getRowArray();
        $this->assertSame('Jadwal hari kedua', $riwayat['judul']);
        $this->assertSame(site_url('jadwal'), $riwayat['tautan']);
        $this->assertSame('Admin Uji', $riwayat['nama_admin']);
        $this->assertSame(1, (int) $riwayat['admin_id']);
        $this->assertSame([2, 1, 1, 0], [(int) $riwayat['jumlah_terkirim'], (int) $riwayat['jumlah_gagal'], (int) $riwayat['jumlah_dihapus'], (int) $riwayat['jumlah_lewat']]);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ADMIN));
        $this->assertSame(1, $xpath->query('//table[@data-riwayat-notifikasi]//tr[@data-baris-riwayat][contains(., "Jadwal hari kedua")][contains(., "Admin Uji")]')->length);
    }

    public function testIsianSalahTidakMengirim(): void
    {
        $this->nyalakanNotifikasi();
        $this->tambahLangganan(1);

        $hasil = $this->kirimSebagaiAdmin(self::ADMIN . '/kirim', ['judul' => str_repeat('a', 61), 'isi' => '', 'tautan' => 'https://jahat.example/']);

        $this->assertIsianSalahDitampilkanUlang($hasil, ['judul', 'isi', 'tautan']);
        $hasil->assertSee('Judul paling panjang 60 huruf. Sekarang 61 huruf.');
        $hasil->assertSee('Isi notifikasi belum diisi.');
        $hasil->assertSee('Tautan harus halaman di situs ini');
        $this->assertSame([], $this->tiruan->panggilan);
        $this->assertSame(0, $this->db->table('notifikasi_terkirim')->countAllResults());
    }

    public function testTanpaPelangganTidakMengirim(): void
    {
        $this->nyalakanNotifikasi();

        $hasil = $this->kirimSebagaiAdmin(self::ADMIN . '/kirim', ['judul' => 'Halo', 'isi' => 'Coba']);
        $hasil->assertOK();
        $hasil->assertSee('Belum ada perangkat yang mengizinkan notifikasi');
        $this->assertSame([], $this->tiruan->panggilan);
    }

    public function testTokenCsrfWajibDiPanel(): void
    {
        $this->nyalakanNotifikasi();
        $this->tambahLangganan(1);
        $this->assertTokenCsrfWajib(self::ADMIN . '/kirim', ['judul' => 'Halo', 'isi' => 'Coba']);
        $this->assertSame([], $this->tiruan->panggilan);
    }

    public function testSatuPengirimanPadaSatuWaktu(): void
    {
        $this->nyalakanNotifikasi();
        $this->tambahLangganan(1);

        $lain = db_connect('tests', false);
        $this->assertSame(1, (int) $lain->query('SELECT GET_LOCK(?, 0) AS k', [KirimNotifikasi::KUNCI])->getRow()->k);

        try {
            $hasil = $this->kirimSebagaiAdmin(self::ADMIN . '/kirim', ['judul' => 'Halo', 'isi' => 'Coba']);
            $hasil->assertOK();
            $hasil->assertSee(KirimNotifikasi::PESAN_SEDANG);
            $this->assertSame([], $this->tiruan->panggilan);
        } finally {
            $lain->query('SELECT RELEASE_LOCK(?)', [KirimNotifikasi::KUNCI]);
            $lain->close();
        }
    }

    public function testBatasWaktuMenghentikanPengiriman(): void
    {
        $config                  = $this->nyalakanNotifikasi();
        $config->batasWaktuTotal = 10;
        $this->tambahLangganan(250);

        // Potongan 1 dan 2 dikirim (detik 0 dan 5), potongan 3 tidak (detik 11).
        $waktu = [0.0, 0.0, 5.0, 11.0];
        $jam   = static function () use (&$waktu): float {
            return array_shift($waktu) ?? 99.0;
        };

        $hasil = (new KirimNotifikasi($this->db, $this->tiruan, $config, $jam))->kirim(['judul' => 'A', 'isi' => 'B', 'tautan' => null], ['id' => null, 'nama' => 'Sistem']);

        $this->assertSame(['terkirim' => 200, 'gagal' => 0, 'dihapus' => 0, 'lewat' => 50], array_diff_key($hasil, ['id' => 0]));
        $this->assertCount(2, $this->tiruan->panggilan);
        $this->assertSame(50, (int) $this->db->table('notifikasi_terkirim')->get()->getRow()->jumlah_lewat);
        $this->assertStringContainsString('50 perangkat belum sempat dikirimi', \App\Controllers\Admin\NotifikasiController::ringkasan($hasil));
    }

    public function testRiwayatBerhalaman(): void
    {
        $this->nyalakanNotifikasi();

        for ($i = 1; $i <= 25; $i++) {
            $this->db->table('notifikasi_terkirim')->insert([
                'judul' => 'Kiriman ' . $i, 'isi' => 'Isi', 'tautan' => null, 'admin_id' => 1, 'nama_admin' => 'Admin Uji',
                'jumlah_terkirim' => $i, 'dikirim_pada' => sprintf('2026-12-01 08:%02d:00', $i),
            ]);
        }

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ADMIN));
        $this->assertSame(20, $xpath->query('//tr[@data-baris-riwayat]')->length);
        $this->assertStringContainsString('Kiriman 25', $xpath->query('//tr[@data-baris-riwayat]')->item(0)->textContent, 'Terbaru di atas.');
        $this->assertSame(1, $xpath->query('//nav[@data-halaman-riwayat]//a[contains(@href, "halaman=2")]')->length);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ADMIN . '?halaman=2'));
        $this->assertSame(5, $xpath->query('//tr[@data-baris-riwayat]')->length);
        $this->assertStringContainsString('Kiriman 5', $xpath->query('//tr[@data-baris-riwayat]')->item(0)->textContent);

        // Halaman di luar jangkauan menampilkan halaman terakhir.
        $this->assertSame(5, $this->xpathDari($this->bukaSebagaiAdmin(self::ADMIN . '?halaman=99'))->query('//tr[@data-baris-riwayat]')->length);
    }

    // ---------- Cadangan dan perintah kunci ----------

    public function testLanggananTidakIkutCadanganPanel(): void
    {
        $this->assertContains(LanggananNotifikasi::TABEL, CadanganLengkap::TABEL_DILEWATI);
        $this->assertNotContains(KirimNotifikasi::TABEL, CadanganLengkap::TABEL_DILEWATI);
    }

    public function testPerintahKunciMenampilkanIsianEnv(): void
    {
        $this->matikanNotifikasi();

        command('notifikasi:kunci --tampil');
        $keluaran = $this->getStreamFilterBuffer();

        $this->assertMatchesRegularExpression("/^notifikasi\\.vapidPublik = 'B[A-Za-z0-9_-]{86}'$/m", $keluaran);
        $this->assertMatchesRegularExpression("/^notifikasi\\.vapidRahasia = '[A-Za-z0-9_-]{43}'$/m", $keluaran);
        $this->assertStringContainsString("\nnotifikasi.subjek = '" . rtrim((string) config('App')->baseURL, '/') . "/'\n", $keluaran);

        $this->resetStreamFilterBuffer();
        $this->nyalakanNotifikasi();
        command('notifikasi:kunci --tampil');
        $this->assertStringContainsString('Kunci notifikasi sudah ada', $this->getStreamFilterBuffer());
        $this->assertStringNotContainsString('vapidRahasia =', $this->getStreamFilterBuffer());
    }

    // ---------- Bantuan ----------

    /**
     * @return list<int> id langganan, alamatnya berakhiran `karangan-<urut>`
     */
    private function tambahLangganan(int $jumlah): array
    {
        $langganan = new LanggananNotifikasi($this->db, config(Notifikasi::class));
        $contoh    = self::langgananContoh();

        for ($i = 0; $i < $jumlah; $i++) {
            $langganan->simpan(['endpoint' => 'https://fcm.googleapis.com/fcm/send/karangan-' . $i, 'p256dh' => $contoh['keys']['p256dh'], 'auth' => $contoh['keys']['auth']], 'Chrome, Android');
        }

        return array_map('intval', array_column($this->db->table('langganan_notifikasi')->select('id')->orderBy('id')->get()->getResultArray(), 'id'));
    }

    /**
     * Kirim JSON publik dengan token CSRF sah di kepala `X-CSRF-TOKEN`, seperti `aset/js/aplikasi.js`.
     *
     * @param array<string, mixed>  $isi
     * @param array<string, string> $kepala
     */
    private function kirimJson(string $alamat, array $isi, array $kepala = []): TestResponse
    {
        $namaToken = config('Security')->tokenName;
        $token     = bin2hex(random_bytes(32));
        Services::resetSingle('security');

        return $this->withSession([$namaToken => $token])
            ->withHeaders($kepala + ['X-CSRF-TOKEN' => $token, 'Content-Type' => 'application/json', 'Accept' => 'application/json'])
            ->withBodyFormat('json')
            ->post($alamat, $isi);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(TestResponse $hasil): array
    {
        return json_decode((string) $hasil->response()->getBody(), true) ?? [];
    }
}
