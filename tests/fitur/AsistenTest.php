<?php

use App\Controllers\Admin\Pengaturan\AsistenController as PengaturanAsistenController;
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

        foreach (['9900100001', '9900100002', '6281200000001', '6281200000099', '6281200000077', '1234567890', 'Bank Karangan', 'MAC2A', '2017-04-12', '12 April 2017'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $semua, "Indeks tidak boleh memuat {$pribadi}.");
        }

        // Nama ofisial boleh (K306), nomor WA-nya tidak.
        $this->assertStringContainsString('Ofisial atau guru pendamping (penanggung jawab) SD KARANGAN MAJU: Ibu Karangan.', $semua);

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
        yield 'istirahat' => ['Jam berapa istirahat makan siang?', 'jadwal/rabu-9-des'];
        yield 'technical meeting' => ['Kapan technical meeting?', '#jadwal'];
        yield 'peserta' => ['Siapa saja atlet SD Karangan Maju?', 'peserta?cari=SD+KARANGAN+MAJU'];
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

    // ---------- Data luas (F15-39, K306) ----------

    /**
     * Nilai data uji yang tidak boleh muncul di potongan mana pun.
     *
     * @var list<string>
     */
    private array $terlarang = [];

    /**
     * Data lomba karangan: SD CONTOH 1 Lunas (Budi Santoso BIB 1023, Sari
     * Wulandari), sudah daftar ulang, dengan ofisial bernomor WA dan foto;
     * SD CONTOH 2 Menunggu dengan bukti bayar; SD CONTOH 3 semua atletnya
     * ditolak. Lari 60 m putra: Penyisihan dikunci (Budi heat 2 lintasan 4)
     * dan Final belum dikunci, hasilnya belum terbit. Frog Jump putra:
     * Final dikunci dan hasilnya terbit (Budi juara 1, 2,15). Satu rekor.
     *
     * @return array{penyisihan: int, final_lari: int, final_frog: int}
     */
    private function isiDataLomba(): array
    {
        $this->siapkanDataPanel();
        $waktu = date('Y-m-d H:i:s');

        $satu = $this->buatPendaftaranPanel([
            'status'           => 'lunas',
            'sekolah'          => ['nama' => 'SD CONTOH 1', 'npsn' => '99999801'],
            'foto'             => true,
            'penanggung_jawab' => [['nama' => 'Pak Guru Contoh', 'nomor_wa' => '6281277778888']],
            'atlet'            => [
                $this->atletPanel(['nama' => 'Budi Santoso', 'nisn' => '9900200001', 'tanggal_lahir' => '2017-04-12', 'nomor_dada' => '1023', 'nomor' => ['lari60putra', 'frog']]),
                $this->atletPanel(['nama' => 'Sari Wulandari', 'nisn' => '9900200002', 'tanggal_lahir' => '2016-08-30', 'jenis_kelamin' => 'P', 'nomor_dada' => '1024', 'nomor' => ['lari60putri']]),
            ],
        ]);
        $this->db->table('pendaftaran')->where('id', $satu['id'])->update(['total' => 987654, 'subtotal_individu' => 987654, 'kode_bukti' => 'KODEBUKTI9', 'kunci_kirim' => 'kuncikirimrahasia']);
        $this->db->table('daftar_ulang')->insert([
            'pendaftaran_id' => $satu['id'], 'bib_diambil_pada' => $waktu, 'petugas' => 'Admin Rahasia',
            'nama_pengambil' => 'Pengambil Rahasia', 'catatan' => 'Catatan daftar ulang rahasia', 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);

        $dua = $this->buatPendaftaranPanel([
            'sekolah'          => ['nama' => 'SD CONTOH 2', 'npsn' => '99999802'],
            'penanggung_jawab' => [['nama' => 'Bu Guru Kedua', 'nomor_wa' => '081299990000']],
            'atlet'            => [$this->atletPanel(['nama' => 'Andi Menunggu', 'nisn' => '9900200003', 'tanggal_lahir' => '2015-01-05', 'ku' => 'ku12', 'nomor' => ['lari60putraKu12']])],
        ]);
        $this->db->table('bukti_bayar')->insert(['pendaftaran_id' => $dua['id'], 'berkas' => 'bukti-rahasia-777.jpg', 'ukuran' => 1234, 'waktu_unggah' => $waktu]);

        $tiga = $this->buatPendaftaranPanel([
            'sekolah'          => ['nama' => 'SD CONTOH 3', 'npsn' => '99999803'],
            'penanggung_jawab' => [['nama' => 'Pak Guru Ketiga', 'nomor_wa' => '6285211112222']],
            'atlet'            => [],
        ]);
        $this->db->table('atlet_ditolak')->insert([
            'pendaftaran_id' => $tiga['id'], 'nama' => 'Dodi Ditolak', 'nisn' => '9900200004', 'tanggal_lahir' => '2014-02-03', 'jenis_kelamin' => 'L',
            'kelompok_umur' => 'KU 10', 'nomor_lomba' => '[]', 'alasan' => 'Alasan tolak rahasia', 'total_sebelum' => 555111, 'total_sesudah' => 0,
            'ditolak_oleh' => 'Admin Penolak', 'dibuat_pada' => $waktu,
        ]);

        $budi = $satu['atlet'][0];
        $lari = $this->idInduk['lari60putra'];
        $frog = $this->idInduk['frog'];

        $babak = function (int $nomor, string $nama, bool $final, bool $kunci, ?string $jamSeri = null) use ($waktu): int {
            $this->db->table('babak')->insert([
                'nomor_lomba_id' => $nomor, 'nama' => $nama, 'final' => $final ? 1 : 0, 'urutan' => $final ? 2 : 1,
                'tanggal' => '2026-12-09', 'jam_mulai' => '08:00:00', 'jam_seri' => $jamSeri, 'lokasi' => 'Lintasan utama',
                'jumlah_seri' => 2, 'seri_dikunci_pada' => $kunci ? $waktu : null, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
            ]);

            return (int) $this->db->insertID();
        };

        $penyisihan = $babak($lari, 'Penyisihan', false, true, '{"2":"08:10"}');
        $finalLari  = $babak($lari, 'Final', true, false);
        $finalFrog  = $babak($frog, 'Final', true, true);

        $this->db->table('hasil')->insertBatch([
            ['babak_id' => $penyisihan, 'atlet_id' => $budi, 'seri' => 2, 'lintasan' => 4, 'prestasi' => 1234, 'peringkat' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu],
            ['babak_id' => $finalLari, 'atlet_id' => $budi, 'seri' => 1, 'lintasan' => 7, 'prestasi' => 1199, 'peringkat' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu],
            ['babak_id' => $finalFrog, 'atlet_id' => $budi, 'seri' => 1, 'lintasan' => 3, 'prestasi' => 215, 'peringkat' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu],
        ]);
        $this->db->table('nomor_lomba')->where('id', $frog)->update(['hasil_terbit_pada' => $waktu]);

        $this->db->table('rekor')->insert([
            'nomor_lomba_id' => $frog, 'kelompok_umur' => 'KU 10', 'nomor' => 'Frog Jump', 'kategori' => 'putra', 'jenis_hasil' => 'jarak',
            'prestasi' => 215, 'atlet' => 'Budi Santoso', 'sekolah' => 'SD CONTOH 1', 'seri' => 'Seri 2 2026', 'tanggal' => '2026-12-09',
            'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);

        $foto = (string) $this->db->table('penanggung_jawab')->select('foto')->where('pendaftaran_id', $satu['id'])->get()->getRow('foto');
        $this->assertNotSame('', $foto, 'Data uji punya foto ofisial.');

        $this->terlarang = [
            // NISN.
            '9900200001', '9900200002', '9900200003', '9900200004',
            // Nomor WA dalam beberapa bentuk.
            '6281277778888', '081277778888', '81277778888', '081299990000', '6285211112222',
            // Tanggal lahir lengkap.
            '2017-04-12', '12 April 2017', '12-04-2017', '12/04/2017', '2016-08-30', '30 Agustus 2016', '2015-01-05', '2014-02-03',
            // Foto, berkas, catatan, petugas.
            $foto, basename($foto), 'bukti-rahasia-777', 'Catatan daftar ulang rahasia', 'Admin Rahasia', 'Pengambil Rahasia', 'Alasan tolak rahasia', 'Admin Penolak',
            // Nominal, ID pendaftaran, kode bukti.
            '987654', '987.654', '555111', '555.111', $satu['id_pendaftaran'], $dua['id_pendaftaran'], $tiga['id_pendaftaran'], 'KODEBUKTI9', 'kuncikirimrahasia',
            // Atlet ditolak, heat belum dikunci, hasil belum terbit.
            'Dodi Ditolak', 'lintasan 7', '12,34', '11,99',
        ];

        IndeksKonten::lupakan();

        return ['penyisihan' => $penyisihan, 'final_lari' => $finalLari, 'final_frog' => $finalFrog];
    }

    public function testKolomTerlarangDitolakPembangunIndeks(): void
    {
        foreach (['nisn', 'nik', 'nomor_wa', 'tanggal_lahir', 'foto', 'alamat', 'berkas', 'catatan', 'total', 'biaya', 'id_pendaftaran', 'kode_bukti'] as $kolom) {
            $this->assertContains($kolom, IndeksKonten::KOLOM_TERLARANG);
        }

        $this->assertContains('bukti_bayar', IndeksKonten::TABEL_TERLARANG);
        $this->assertSame('a.nama, ' . IndeksKonten::TAHUN_LAHIR, IndeksKonten::kolom('a.nama', IndeksKonten::TAHUN_LAHIR));

        foreach (['a.nisn', 'pj.nomor_wa', 'a.tanggal_lahir', 'DATE(a.tanggal_lahir) AS lahir', 'p.total AS jumlah', 'p.id_pendaftaran', 'kode_bukti', 'pj.`foto`', '(SELECT MAX(bb.berkas) FROM bukti_bayar bb) AS b'] as $kolom) {
            try {
                IndeksKonten::kolom('a.nama', $kolom);
                $this->fail("Kolom {$kolom} harus ditolak.");
            } catch (LogicException $e) {
                $this->assertStringContainsString('kolom terlarang', $e->getMessage());
            }
        }
    }

    public function testDataLuasTanpaKolomTerlarang(): void
    {
        $this->isiDataLomba();

        $potongan = (new IndeksKonten())->potongan();
        $semua    = json_encode($potongan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->assertFalse(TestLogger::didLog('error', 'Asisten: sebagian indeks konten dilewati', false), 'Semua pembangun indeks berjalan tanpa galat.');

        // Yang boleh (K306), walau halaman Peserta, Jadwal, heat, dan Rekor mati.
        foreach ([
            'Budi Santoso dari SD CONTOH 1: atlet putra KU 10, tahun lahir 2017, BIB 1023. Nomor lomba yang diikuti: Lari 60 m putra, Frog Jump putra.',
            'Budi Santoso (BIB 1023, SD CONTOH 1) lomba Lari 60 m putra KU 10, babak Penyisihan: heat 2, lintasan 4. Hari Rabu, 9 Desember 2026, jam 08.10 WIB, di Lintasan utama.',
            'Final heat 1: prestasi 2,15, peringkat 1 (juara 1)',
            'Keadaan pendaftaran SD CONTOH 1: Lunas, 2 atlet, daftar ulang sudah.',
            'Keadaan pendaftaran SD CONTOH 2: Menunggu Konfirmasi Pembayaran (belum lunas), 1 atlet, daftar ulang belum.',
            'Keadaan pendaftaran SD CONTOH 3: Semua atlet ditolak, 0 atlet, daftar ulang belum.',
            'SD CONTOH 1: Pak Guru Contoh.',
            'Rekor kejuaraan KU 10',
        ] as $boleh) {
            $this->assertStringContainsString($boleh, $semua);
        }

        // Atlet Menunggu tidak masuk daftar peserta (hanya Lunas, seperti halaman Peserta).
        $this->assertNotContains('Peserta Andi Menunggu (SD CONTOH 2)', array_column($potongan, 'judul'));

        // Daftar larangan: tidak satu pun nilai kolom terlarang dari data uji.
        foreach ($this->terlarang as $nilai) {
            $this->assertStringNotContainsString($nilai, $semua, "Indeks tidak boleh memuat {$nilai}.");
        }

        $this->assertDoesNotMatchRegularExpression('/\d{9,}/', $semua);

        // Babak yang belum dikunci tidak dibaca; hasil belum terbit tidak dibaca.
        foreach ($potongan as $p) {
            $this->assertStringNotContainsString('Lari 60 m putra KU 10 Final', $p['judul']);
            $this->assertStringNotContainsString('Hasil Budi Santoso: Lari 60 m', $p['judul']);
        }

        // Halaman mati: data tetap ada, tanpa tautan halaman itu.
        $jalur = array_column($potongan, 'jalur', 'judul');
        $this->assertSame(IndeksKonten::TANPA_TAUTAN, $jalur['Peserta Budi Santoso (SD CONTOH 1)']);
        $this->assertSame(IndeksKonten::TANPA_TAUTAN, $jalur['Heat dan jadwal lomba Budi Santoso (BIB 1023): Lari 60 m putra KU 10 Penyisihan']);
        $this->assertSame(IndeksKonten::TANPA_TAUTAN, $jalur['Rekor kejuaraan KU 10']);
        $this->assertSame(IndeksKonten::TANPA_TAUTAN, $jalur['Ofisial SD CONTOH 1']);
        $this->assertSame('cek-pendaftaran', $jalur['Keadaan pendaftaran SD CONTOH 1']);
        $this->assertStringStartsWith('hasil/', $jalur['Hasil Budi Santoso: Frog Jump putra KU 10']);
    }

    public function testTautanDataMengikutiSakelarHalaman(): void
    {
        $babak = $this->isiDataLomba();
        setting('HalamanDepan.tampil_peserta', true);
        setting('HalamanDepan.tampil_jadwal', true);
        setting('Rekor.tampil', true);

        $jalur = array_column((new IndeksKonten())->potongan(), 'jalur', 'judul');
        $this->assertSame('peserta?cari=Budi+Santoso', $jalur['Peserta Budi Santoso (SD CONTOH 1)']);
        $this->assertSame('jadwal/rabu-9-des', $jalur['Heat dan jadwal lomba Budi Santoso (BIB 1023): Lari 60 m putra KU 10 Penyisihan']);
        $this->assertSame('rekor/ku-10', $jalur['Rekor kejuaraan KU 10']);

        setting('HalamanDepan.tampil_seri', true);
        IndeksKonten::lupakan();

        $jalur = array_column((new IndeksKonten())->potongan(), 'jalur', 'judul');
        $this->assertSame('jadwal/' . $babak['penyisihan'], $jalur['Heat dan jadwal lomba Budi Santoso (BIB 1023): Lari 60 m putra KU 10 Penyisihan']);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function pertanyaanDataLomba(): iterable
    {
        yield 'kapan lomba' => ['kapan Budi Santoso lomba?', 'Heat dan jadwal lomba Budi Santoso (BIB 1023): ', 'Hari Rabu, 9 Desember 2026'];
        yield 'heat BIB' => ['heat berapa BIB 1023?', 'Heat dan jadwal lomba Budi Santoso (BIB 1023): ', 'BIB 1023'];
        yield 'lunas' => ['pendaftaran SD Contoh 1 sudah lunas?', 'Keadaan pendaftaran SD CONTOH 1', 'Lunas'];
        yield 'belum lunas' => ['pendaftaran SD Contoh 2 sudah lunas?', 'Keadaan pendaftaran SD CONTOH 2', 'belum lunas'];
        yield 'hasil' => ['hasil Budi Santoso frog jump berapa?', 'Hasil Budi Santoso: Frog Jump putra KU 10', '2,15'];
        yield 'ofisial' => ['siapa ofisial SD Contoh 1?', 'Ofisial SD CONTOH 1', 'Pak Guru Contoh'];
        yield 'peserta' => ['Sari Wulandari ikut nomor apa?', 'Peserta Sari Wulandari (SD CONTOH 1)', 'Lari 60 m putri'];
    }

    /**
     * @dataProvider pertanyaanDataLomba
     */
    public function testPertanyaanDataLomba(string $pertanyaan, string $judul, string $isi): void
    {
        $this->isiDataLomba();

        $hasil = (new IndeksKonten())->cari($pertanyaan);

        $this->assertNotSame([], $hasil, $pertanyaan);
        $this->assertStringStartsWith($judul, $hasil[0]['judul'], $pertanyaan . ' → ' . json_encode(array_slice($hasil, 0, 3), JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString($isi, $hasil[0]['teks']);
    }

    public function testSidikBerubahSaatHeatDikunciDanHasilTerbit(): void
    {
        $babak = $this->isiDataLomba();
        $sidik = IndeksKonten::sidik();

        $this->db->table('babak')->where('id', $babak['final_lari'])->update(['seri_dikunci_pada' => date('Y-m-d H:i:s')]);
        cache()->delete(IndeksKonten::KUNCI_SIDIK);
        $dikunci = IndeksKonten::sidik();
        $this->assertNotSame($sidik, $dikunci);
        $this->assertStringContainsString('lintasan 7', json_encode((new IndeksKonten())->potongan(), JSON_UNESCAPED_UNICODE));

        // Terbitkan tidak mengubah `diubah_pada` nomor lomba, tetapi tetap mengubah sidik.
        (new App\Libraries\Hasil\HasilLomba())->terbitkan($this->idInduk['lari60putra'], true);
        cache()->delete(IndeksKonten::KUNCI_SIDIK);
        $this->assertNotSame($dikunci, IndeksKonten::sidik());
        $this->assertContains('Hasil Budi Santoso: Lari 60 m putra KU 10', array_column((new IndeksKonten())->potongan(), 'judul'));
    }

    public function testModeArahanMenulisDataLomba(): void
    {
        $this->isiDataLomba();
        $this->nyalakan(false);

        $jawab = $this->tanyaOk('heat berapa BIB 1023?');

        $this->assertSame('arahan', $jawab['mode']);
        $this->assertStringContainsString(esc(Asisten::KALIMAT_DATA), $jawab['html']);
        $this->assertStringContainsString('heat 2, lintasan 4', $jawab['html']);

        // Halaman Jadwal dan heat mati: tidak ada kartu ke halaman itu, Bantuan tetap ada.
        $alamat = array_column($jawab['tautan'], 'alamat');
        $this->assertContains(site_url('bantuan'), $alamat);

        foreach ($alamat as $a) {
            $this->assertStringNotContainsString('/' . IndeksKonten::TANPA_TAUTAN, $a);
            $this->assertStringNotContainsString('jadwal', $a);
        }

        foreach ($this->terlarang as $nilai) {
            $this->assertStringNotContainsString($nilai, json_encode($jawab, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $this->assertStringNotContainsString(IndeksKonten::TANPA_TAUTAN . '"', (string) $this->db->table('asisten_riwayat')->get()->getRowArray()['tautan']);
    }

    public function testModeAiMemakaiDataLombaTanpaDataTerlarang(): void
    {
        $this->isiDataLomba();
        $this->nyalakan();
        $this->tiruan->teks = 'Budi lomba di **heat 2, lintasan 4**. [Info](' . site_url(IndeksKonten::TANPA_TAUTAN) . '). NISN 9900200001, WA 0812-7777-8888, lahir 12 April 2017.';

        $jawab = $this->tanyaOk('kapan Budi Santoso lomba?');

        $this->assertSame('ai', $jawab['mode']);
        $this->assertStringContainsString('<strong>heat 2, lintasan 4</strong>', $jawab['html']);
        $this->assertStringNotContainsString('href', $jawab['html'], 'Potongan tanpa tautan tidak boleh ditautkan.');
        $this->assertStringNotContainsString('9900200001', $jawab['html']);
        $this->assertStringNotContainsString('7777', $jawab['html']);
        $this->assertStringNotContainsString('12 April', $jawab['html']);
        $this->assertStringContainsString('lahir 2017', $jawab['html']);

        $kiriman = json_encode($this->tiruan->kiriman[0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('heat 2, lintasan 4', $kiriman);
        $this->assertStringContainsString('Alamat: (tanpa tautan)', $kiriman);
        $this->assertStringContainsString('ofisial sekolah', $kiriman, 'Prompt sistem menyebut cakupan baru.');

        foreach ($this->terlarang as $nilai) {
            $this->assertStringNotContainsString($nilai, $kiriman, "Kiriman ke API tidak boleh memuat {$nilai}.");
        }
    }

    public function testPanelMenyebutCakupanSobat(): void
    {
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);

        $hasil->assertOK();
        $hasil->assertSee('heat dan lintasan yang sudah dikunci');
        $hasil->assertSee('Sobat tidak pernah membaca NISN, nomor WA, tanggal lahir lengkap');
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

        $halaman = $this->bukaSebagaiAdmin(self::ALAMAT . '?tab=sambungan');
        $halaman->assertOK();
        $halaman->assertDontSee(self::KUNCI);
        $halaman->assertDontSee($mentah);
        $this->assertSame('', $this->xpathDari($halaman)->query('//input[@name="kunci_api"]')->item(0)?->getAttribute('value'));

        // Kunci kosong = kunci lama tetap.
        $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['kunci_api' => '']));
        $this->assertSame(self::KUNCI, PengaturanAsisten::kunci());

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/hapus-kunci'), self::ALAMAT . '?tab=sambungan');
        $this->assertSame('', (string) setting('Asisten.kunci_api'));
    }

    public function testIsianSalahDitolak(): void
    {
        // Setiap isian salah tampil di pilnya (F16-09).
        $salah = [
            'sambungan' => ['alamat_dasar' => 'http://ai.contoh.test/v1', 'model' => 'model dengan spasi', 'suhu' => '3'],
            'tampil'    => ['batas_jam' => '-1'],
            'obrolan'   => ['saran' => implode("\n", array_fill(0, 6, 'Saran'))],
        ];

        foreach ($salah as $pil => $isian) {
            $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['tab' => $pil] + $isian));

            $this->assertIsianSalahDitampilkanUlang($hasil, array_keys($isian));
            $this->assertSame($pil, $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan]')->item(0)?->getAttribute('data-pil-pengaturan'));
            $hasil->assertDontSee(self::KUNCI);
        }

        // Kiriman tanpa pil (formulir lama): pil isian salah pertama yang terbuka.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(array_merge(...array_values($salah))));
        $this->assertIsianSalahDitampilkanUlang($hasil, ['alamat_dasar', 'model', 'suhu']);
        $this->assertFalse(PengaturanAsisten::tampil());
        $this->assertSame('', (string) setting('Asisten.kunci_api'));

        $tanpaKunci = $this->kirimSebagaiAdmin(self::ALAMAT, self::isianSah(['kunci_api' => '']));
        $this->assertIsianSalahDitampilkanUlang($tanpaKunci, ['kunci_api']);
    }

    /**
     * Pil (F16-09): simpan satu pil hanya mengubah isian pil itu; Jawaban
     * lengkap tidak bisa dinyalakan selagi sambungan di pil lain belum lengkap.
     */
    public function testSimpanSatuPil(): void
    {
        foreach (array_keys(PengaturanAsistenController::PIL) as $pil) {
            $this->bukaSebagaiAdmin(self::ALAMAT . '?tab=' . $pil)->assertSee('name="tab" value="' . $pil . '"', null, false);
        }

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'tampil', 'tampil' => '1', 'pakai_ai' => '1', 'batas_jam' => '5', 'batas_hari' => '30', 'batas_situs_hari' => '2000', 'panjang_tanya' => '300']);
        $hasil->assertOK();
        $hasil->assertSee('Jawaban lengkap belum bisa dinyalakan');
        $this->assertSame('tampil', $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan]')->item(0)?->getAttribute('data-pil-pengaturan'));
        $this->assertFalse(PengaturanAsisten::tampil());

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'tampil', 'tampil' => '1', 'pakai_ai' => '0', 'batas_jam' => '5', 'batas_hari' => '30', 'batas_situs_hari' => '2000', 'panjang_tanya' => '300']);
        $hasil->assertRedirectTo(site_url(self::ALAMAT) . '?tab=tampil');
        $this->assertTrue(PengaturanAsisten::tampil());
        $this->assertSame(5, PengaturanAsisten::semua()['batas_jam']);

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'obrolan', 'sapaan' => 'Halo!', 'saran' => '']);
        $hasil->assertRedirectTo(site_url(self::ALAMAT) . '?tab=obrolan');
        $this->assertSame('Halo!', setting('Asisten.sapaan'));
        $this->assertTrue(PengaturanAsisten::tampil(), 'Sakelar pil lain tidak ikut berubah.');
        $this->assertSame(5, PengaturanAsisten::semua()['batas_jam']);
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
        $hasil->assertRedirectTo(site_url(self::ALAMAT) . '?tab=sambungan');
        $this->assertSame('Sambungan berhasil', session('pesan_jendela')['judul']);
        $this->assertStringContainsString('Jawaban uji: "Sambungan berhasil."', session('pesan_jendela')['isi']);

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
