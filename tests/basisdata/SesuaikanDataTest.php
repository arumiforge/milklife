<?php

use App\Commands\DataAwal;
use App\Commands\SesuaikanData;
use App\Libraries\Bantuan\FaqBawaan;
use App\Libraries\Bantuan\FaqHeat;
use App\Libraries\Bantuan\FaqKode;
use App\Libraries\Bantuan\FaqTahap12;
use App\Libraries\Bantuan\FaqTanpaWib;
use App\Libraries\Panel\PaketPendaftaran;
use App\Libraries\Pendaftaran\IdPendaftaran;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\UjiBasisData;

/**
 * Perintah `php spark data:sesuaikan` (F10-01): menyamakan data bawaan lama
 * dengan data bawaan terbaru tanpa menimpa isian admin, dan membuat zip backup
 * pendaftaran bernama `KU 8` bisa diimpor ke server `data:awal` lama. Semua
 * data karangan.
 *
 * @internal
 */
final class SesuaikanDataTest extends UjiBasisData
{
    use StreamFilterTrait;

    private string $zip = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->zip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'milklife-sesuaikan-' . bin2hex(random_bytes(6)) . '.zip';
    }

    protected function tearDown(): void
    {
        @unlink($this->zip);

        parent::tearDown();
    }

    public function testMengubahDataBawaanLamaLaluTidakMengubahApaPunSaatDijalankanLagi(): void
    {
        $this->isiDataAwalLama();

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();

        $this->assertSame(['KU 8', 'KU 10', 'KU 12', 'KU 15', 'KU 18'], $this->namaKelompokUmur());
        $this->assertSame('6288215277227', setting('Pembayaran.nomor_wa'));
        $this->assertSame('6288215277227', setting('HalamanDepan.nomor_wa_tanya'));
        $this->assertSame(array_slice(DataAwal::TAUTAN, 2), $this->mediaSosial());

        $this->assertStringContainsString('Nama kelompok umur: KU 8 (Seneng Playon) menjadi KU 8.', $keluaran);
        $this->assertStringContainsString('nomor contoh menjadi 0882-1527-7227.', $keluaran);
        $this->assertStringContainsString('Media sosial Instagram: https://www.instagram.com/milklife.athletics menjadi https://www.instagram.com/milklife.id.', $keluaran);
        $this->assertStringContainsString('Data pendaftaran tidak diubah.', $keluaran);

        // Dijalankan lagi: semua langkah dilewati, data tetap.
        $sebelum = [$this->namaKelompokUmur(), $this->mediaSosial(), setting('Pembayaran.nomor_wa'), setting('HalamanDepan.nomor_wa_tanya')];
        $this->resetStreamFilterBuffer();

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();

        $this->assertSame($sebelum, [$this->namaKelompokUmur(), $this->mediaSosial(), setting('Pembayaran.nomor_wa'), setting('HalamanDepan.nomor_wa_tanya')]);
        $this->assertStringContainsString('tidak ada; data sudah sesuai.', $keluaran);
        $this->assertStringContainsString('Nama kelompok umur: KU 8 sudah ada.', $keluaran);
        $this->assertStringContainsString('Media sosial: tidak ada alamat bawaan lama.', $keluaran);
    }

    public function testIsianAdminTidakDitimpa(): void
    {
        $this->isiDataAwalLama();

        // Admin sudah mengganti nama KU 8, nomor WA, dan satu media sosial, serta menambah media sosial lain.
        $this->db->table('kelompok_umur')->where('nama', SesuaikanData::NAMA_KU_LAMA)->update(['nama' => 'KU 8 Ceria']);
        setting('Pembayaran.nomor_wa', '6281299990001');
        $this->db->table('tautan')->where('label', 'TikTok')->update(['nilai' => 'https://www.tiktok.com/@karangan']);
        $this->db->table('tautan')->insert(['jenis' => 'media_sosial', 'label' => 'Facebook', 'nilai' => 'https://www.facebook.com/karangan', 'urutan' => 9]);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->assertSame(['KU 8 Ceria', 'KU 10', 'KU 12', 'KU 15', 'KU 18'], $this->namaKelompokUmur());
        $this->assertSame('6281299990001', setting('Pembayaran.nomor_wa'));
        $this->assertSame('6288215277227', setting('HalamanDepan.nomor_wa_tanya'), 'Nomor yang masih contoh tetap diubah.');
        $this->assertSame([
            ['media_sosial', 'Instagram', 'https://www.instagram.com/milklife.id'],
            ['media_sosial', 'TikTok', 'https://www.tiktok.com/@karangan'],
            ['media_sosial', 'YouTube', 'https://www.youtube.com/@milklife_id'],
            ['media_sosial', 'Facebook', 'https://www.facebook.com/karangan'],
        ], $this->mediaSosial());
        $this->assertStringContainsString('Nama kelompok umur: tidak ada KU 8 (Seneng Playon) (nama sudah diubah admin).', $this->getStreamFilterBuffer());
        $this->assertStringContainsString('Nomor WA konfirmasi pembayaran (Pengaturan > Pembayaran): bukan nomor contoh lama.', $this->getStreamFilterBuffer());
    }

    public function testNamaKu8TidakDiubahBilaKu8SudahAda(): void
    {
        $this->isiDataAwalLama();
        $this->db->table('kelompok_umur')->insert(['nama' => 'KU 8', 'urutan' => 9, 'aktif' => 0]);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->assertContains(SesuaikanData::NAMA_KU_LAMA, $this->namaKelompokUmur());
        $this->assertStringContainsString('Nama kelompok umur: KU 8 sudah ada.', $this->getStreamFilterBuffer());
    }

    public function testBasisDataKosongTidakGagal(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->seeNumRecords(0, 'kelompok_umur', []);
        $this->seeNumRecords(0, 'tautan', []);
        $this->assertSame('', setting('Pembayaran.nomor_wa'));
        $this->assertStringContainsString('tidak ada; data sudah sesuai.', $this->getStreamFilterBuffer());
    }

    public function testKalimatJuaraUmumPerJenjangDiTanyaJawabDihapus(): void
    {
        // Jawaban bawaan lama (sebelum F11-02) dan jawaban yang sudah diubah admin.
        $waktu = date('Y-m-d H:i:s');
        $lama  = SesuaikanData::FAQ_JUARA_UMUM_LAMA . ' Satu sekolah (satu NPSN) dihitung satu kontingen.';
        $this->db->table('faq')->insertBatch([
            ['kategori' => 'hasil', 'pertanyaan' => 'Bagaimana juara umum dihitung?', 'jawaban' => $lama, 'urutan' => 1, 'aktif' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu],
            ['kategori' => 'hasil', 'pertanyaan' => 'Pertanyaan karangan', 'jawaban' => 'Jawaban karangan admin.', 'urutan' => 2, 'aktif' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu],
        ]);
        // Tanya-jawab Tahap 11 dan Tahap 12 dianggap sudah ditambahkan; diuji terpisah.
        setting('Bantuan.faqTahap11', true);
        setting('Bantuan.faqTahap12', true);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->assertSame(
            ['{cara_juara_umum} Satu sekolah (satu NPSN) dihitung satu kontingen.', 'Jawaban karangan admin.'],
            array_column($this->db->table('faq')->orderBy('urutan')->get()->getResultArray(), 'jawaban'),
        );
        $this->assertStringContainsString('Tanya-jawab juara umum: kalimat "per jenjang sekolah" dihapus dari 1 jawaban', $this->getStreamFilterBuffer());

        $this->resetStreamFilterBuffer();
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->assertStringContainsString('Tanya-jawab juara umum: tidak ada kalimat bawaan lama', $this->getStreamFilterBuffer());
    }

    public function testTanyaJawabTahap11DitambahkanSekaliDanJawabanGantiAtletLamaDiganti(): void
    {
        // Server Tahap 10: tanya-jawab bawaan lama tanpa pertanyaan Tahap 11,
        // jawaban ganti atlet lama, satu pertanyaan Tahap 11 sudah dibuat admin.
        $waktu = date('Y-m-d H:i:s');
        $lama  = array_values(array_filter(
            FaqBawaan::baris($waktu),
            static fn (array $b): bool => ! in_array($b['pertanyaan'], SesuaikanData::FAQ_TAHAP_11, true),
        ));

        foreach ($lama as &$b) {
            if ($b['pertanyaan'] === SesuaikanData::FAQ_GANTI_ATLET_PERTANYAAN) {
                $b['jawaban'] = SesuaikanData::FAQ_GANTI_ATLET_LAMA;
            }
        }
        unset($b);

        $lama[] = ['kategori' => 'hasil', 'pertanyaan' => 'Apa itu rekor kejuaraan dan di mana melihatnya?', 'jawaban' => 'Jawaban karangan admin.', 'urutan' => 9, 'aktif' => 0, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu];
        $this->db->table('faq')->insertBatch($lama);
        $this->assertFalse((bool) setting('Bantuan.faqTahap11'));

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();

        $this->seeNumRecords(count(FaqBawaan::DAFTAR), 'faq', []);
        $this->assertTrue((bool) setting('Bantuan.faqTahap11'));
        $this->assertStringContainsString('Tanya-jawab baru Tahap 11 ditambahkan (4)', $keluaran);
        $this->assertStringContainsString('Tanya-jawab ganti atlet: jawaban bawaan lama diganti', $keluaran);

        // Jawaban admin tetap; tambahan masuk di akhir kategorinya.
        $this->seeInDatabase('faq', ['pertanyaan' => 'Apa itu rekor kejuaraan dan di mana melihatnya?', 'jawaban' => 'Jawaban karangan admin.', 'aktif' => 0]);
        $acara = $this->db->table('faq')->where('pertanyaan', SesuaikanData::FAQ_TAHAP_11[0])->get()->getRowArray();
        $this->assertSame('hari_lomba', $acara['kategori']);
        $this->assertSame((int) $this->db->table('faq')->selectMax('urutan')->where('kategori', 'hari_lomba')->get()->getRow()->urutan, (int) $acara['urutan']);
        $ganti = $this->db->table('faq')->where('pertanyaan', SesuaikanData::FAQ_GANTI_ATLET_PERTANYAAN)->get()->getRowArray();
        $this->assertStringContainsString('meminta panitia **mengganti**', $ganti['jawaban']);

        // Pertanyaan baru yang dihapus admin tidak kembali.
        $this->db->table('faq')->where('pertanyaan', SesuaikanData::FAQ_TAHAP_11[1])->delete();
        $this->resetStreamFilterBuffer();
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->dontSeeInDatabase('faq', ['pertanyaan' => SesuaikanData::FAQ_TAHAP_11[1]]);
        $this->assertStringContainsString('Tanya-jawab baru Tahap 11: sudah pernah ditambahkan.', $this->getStreamFilterBuffer());
        $this->assertStringContainsString('Tanya-jawab ganti atlet: tidak ada jawaban bawaan lama.', $this->getStreamFilterBuffer());
    }

    public function testJawabanGantiAtletYangDiubahAdminTidakDitimpaDanFaqAwalMenandai(): void
    {
        $waktu = date('Y-m-d H:i:s');
        $this->db->table('faq')->insert(['kategori' => 'hari_lomba', 'pertanyaan' => SesuaikanData::FAQ_GANTI_ATLET_PERTANYAAN, 'jawaban' => SesuaikanData::FAQ_GANTI_ATLET_LAMA . ' Tambahan admin.', 'urutan' => 1, 'aktif' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu]);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->seeInDatabase('faq', ['jawaban' => SesuaikanData::FAQ_GANTI_ATLET_LAMA . ' Tambahan admin.']);

        // Pemasangan baru: faq:awal memasang semuanya dan menyalakan penanda.
        $this->db->table('faq')->truncate();
        setting()->forget('Bantuan.faqTahap11');
        $this->assertSame(count(FaqBawaan::DAFTAR), FaqBawaan::pasang($this->db));
        $this->assertTrue((bool) setting('Bantuan.faqTahap11'));
    }

    public function testTanyaJawabTahap12DiperbaruiTanpaMenimpaSuntinganAdmin(): void
    {
        // Server Tahap 11: jawaban bawaan sebelum F12-04, tanpa dua pertanyaan
        // baru; satu jawaban lama sudah ditambah admin. Agenda masih "PDF atau cetak".
        $waktu    = date('Y-m-d H:i:s');
        $disunting = 'Jam berapa lomba dimulai?';
        $lama     = [];

        foreach (FaqBawaan::baris($waktu) as $b) {
            if (in_array($b['pertanyaan'], FaqTahap12::BARU, true)) {
                continue;
            }

            $pertanyaanLama = array_search($b['pertanyaan'], FaqTahap12::GANTI_PERTANYAAN, true) ?: $b['pertanyaan'];

            if (isset(FaqTahap12::LAMA[$pertanyaanLama])) {
                $b['pertanyaan'] = $pertanyaanLama;
                $b['jawaban']    = FaqTahap12::LAMA[$pertanyaanLama] . ($pertanyaanLama === $disunting ? "\n\nTambahan admin karangan." : '');
            }

            $lama[] = $b;
        }

        $this->db->table('faq')->insertBatch($lama);
        $this->db->table('jadwal')->insertBatch([
            ['judul' => 'Ambil nomor karangan', 'keterangan' => SesuaikanData::JADWAL_BIB_LAMA, 'waktu' => '2026-12-08 13:00:00', 'urutan' => 1],
            // Bawaan F12-04 yang masih menyebut Lunas (F13-09, K225).
            ['judul' => 'Ambil nomor karangan F12', 'keterangan' => SesuaikanData::JADWAL_BIB_F12, 'waktu' => '2026-12-08 14:00:00', 'urutan' => 2],
        ]);
        setting('Bantuan.faqTahap11', true);

        // Pemeriksaan pembaruan melihatnya tanpa mengubah apa pun.
        // Tiga langkah Tahap 12, ditambah kalimat bawaan lama yang masih menyebut WIB (K217)
        // dan kata seri (F13-11, jawaban ganti atlet lama).
        $periksa = SesuaikanData::sesuaikan($this->db, false)['diubah'];
        $this->assertCount(5, $periksa);
        $this->seeInDatabase('faq', ['pertanyaan' => 'Apa yang dibawa saat mengambil nomor atlet (BIB)?']);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();

        // Semua jawaban bawaan lama kini sama dengan bawaan baru, kecuali suntingan admin.
        $sekarang = array_column($this->db->table('faq')->get()->getResultArray(), 'jawaban', 'pertanyaan');

        foreach (FaqBawaan::baris($waktu) as $b) {
            if ($b['pertanyaan'] !== $disunting) {
                $this->assertSame($b['jawaban'], $sekarang[$b['pertanyaan']] ?? null, $b['pertanyaan']);
            }
        }

        $this->assertStringEndsWith('Tambahan admin karangan.', $sekarang[$disunting]);
        // Kalimat bawaan di jawaban yang disunting admin ikut tanpa "WIB"; tambahan admin tetap.
        $this->assertStringNotContainsString('WIB', $sekarang[$disunting]);
        $this->assertCount(count(FaqBawaan::DAFTAR), $sekarang);
        $this->assertArrayNotHasKey('Apa yang dibawa saat mengambil nomor atlet (BIB)?', $sekarang);
        $this->assertTrue((bool) setting('Bantuan.faqTahap12'));
        $this->assertStringContainsString('Tanya-jawab Tahap 12: jawaban bawaan diperbarui (' . (count(FaqTahap12::LAMA) - 1) . ')', $keluaran);
        $this->assertStringContainsString('jawaban yang sudah diubah admin tidak ditimpa; sesuaikan sendiri di Pengaturan > Bantuan bila perlu: ' . $disunting, $keluaran);
        $this->assertStringContainsString('Tanya-jawab baru Tahap 12 ditambahkan (2)', $keluaran);
        $this->assertStringContainsString('Keterangan jadwal pengambilan nomor atlet: bawaan lama diganti bukti yang sudah dicetak, tanpa istilah Lunas (2 jadwal).', $keluaran);
        $this->dontSeeInDatabase('jadwal', ['keterangan' => SesuaikanData::JADWAL_BIB_LAMA]);
        $this->dontSeeInDatabase('jadwal', ['keterangan' => SesuaikanData::JADWAL_BIB_F12]);

        foreach ($this->db->table('jadwal')->get()->getResultArray() as $j) {
            $this->assertStringContainsString('dicetak', (string) $j['keterangan']);
            $this->assertStringNotContainsString('Lunas', (string) $j['keterangan'], 'K225: tanpa istilah Lunas di Agenda.');
        }

        // Pertanyaan baru dari tanya-jawab Tahap 12 masuk di akhir kategorinya.
        $refund = $this->db->table('faq')->where('pertanyaan', FaqTahap12::BARU[1])->get()->getRowArray();
        $this->assertSame('pembayaran', $refund['kategori']);
        $this->assertSame((int) $this->db->table('faq')->selectMax('urutan')->where('kategori', 'pembayaran')->get()->getRow()->urutan, (int) $refund['urutan']);

        // Dijalankan lagi: tidak ada yang berubah; pertanyaan baru yang dihapus admin tidak kembali.
        $this->db->table('faq')->where('pertanyaan', FaqTahap12::BARU[0])->delete();
        $this->resetStreamFilterBuffer();
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();
        $this->assertSame([], SesuaikanData::sesuaikan($this->db, false)['diubah']);
        $this->dontSeeInDatabase('faq', ['pertanyaan' => FaqTahap12::BARU[0]]);
        $this->assertStringContainsString('Tanya-jawab Tahap 12: tidak ada jawaban bawaan lama yang perlu diperbarui.', $keluaran);
        $this->assertStringContainsString('Tanya-jawab baru Tahap 12: sudah pernah ditambahkan.', $keluaran);
    }

    public function testTulisanWibDibuangDariJawabanBawaanTahap12(): void
    {
        // Server Tahap 12: jawaban bawaan masih menyebut "WIB"; satu jawaban
        // ditambah admin, satu jawaban ditulis ulang admin.
        $waktu  = date('Y-m-d H:i:s');
        $denganWib = array_flip(FaqTanpaWib::GANTI);
        $baris  = [];
        $sumber = [];

        foreach (FaqBawaan::baris($waktu) as $b) {
            $b['jawaban'] = strtr($b['jawaban'], $denganWib);

            if ($b['pertanyaan'] === 'Jam berapa lomba dimulai?') {
                $b['jawaban'] .= "\n\nTambahan admin karangan.";
            }

            if ($b['pertanyaan'] === 'Pendaftaran sudah ditutup. Apa tahap berikutnya?') {
                $b['jawaban'] = 'Ditulis ulang admin karangan, ditutup pukul 23.59 WIB.';
            }

            $sumber[$b['pertanyaan']] = $b['jawaban'];
            $baris[]                  = $b;
        }

        $this->assertGreaterThan(0, count(array_filter($sumber, static fn (string $j): bool => str_contains($j, ' WIB'))));
        $this->db->table('faq')->insertBatch($baris);
        setting('Bantuan.faqTahap11', true);
        setting('Bantuan.faqTahap12', true);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();
        $sekarang = array_column($this->db->table('faq')->get()->getResultArray(), 'jawaban', 'pertanyaan');

        foreach (FaqBawaan::baris($waktu) as $b) {
            $harapan = match ($b['pertanyaan']) {
                'Jam berapa lomba dimulai?'                         => $b['jawaban'] . "\n\nTambahan admin karangan.",
                'Pendaftaran sudah ditutup. Apa tahap berikutnya?' => 'Ditulis ulang admin karangan, ditutup pukul 23.59 WIB.',
                default                                             => $b['jawaban'],
            };
            $this->assertSame($harapan, $sekarang[$b['pertanyaan']], $b['pertanyaan']);
        }

        $this->assertStringContainsString('Tanya-jawab tanpa "WIB": tulisan WIB dibuang dari kalimat bawaan', $keluaran);
        // Jawaban Tahap 12 yang hanya berbeda "WIB" tidak dianggap disunting admin;
        // yang disebut hanya jawaban yang memang ditambah admin.
        $this->assertStringContainsString('sesuaikan sendiri di Pengaturan > Bantuan bila perlu: Jam berapa lomba dimulai?' . "\n", $keluaran);

        // Dijalankan lagi: tidak ada yang berubah.
        $this->assertSame([], SesuaikanData::sesuaikan($this->db, false)['diubah']);
    }

    public function testKataSeriDiJawabanBawaanDigantiHeatSekali(): void
    {
        // Server sebelum F13-11: kalimat bawaan masih menyebut "seri"; satu
        // jawaban ditulis ulang admin dengan kata seri miliknya sendiri.
        $waktu    = date('Y-m-d H:i:s');
        $denganSeri = array_flip(FaqHeat::GANTI);
        $baris    = [];

        foreach (FaqBawaan::baris($waktu) as $b) {
            $b['jawaban'] = strtr($b['jawaban'], $denganSeri);

            if ($b['pertanyaan'] === 'Apa itu Kode, misalnya Kode 101?') {
                $b['jawaban'] = 'Ditulis ulang admin karangan: lihat daftar seri di papan.';
            }

            $baris[] = $b;
        }

        $this->db->table('faq')->insertBatch($baris);
        setting('Bantuan.faqTahap11', true);
        setting('Bantuan.faqTahap12', true);

        $rencana = implode("\n", SesuaikanData::sesuaikan($this->db, false)['diubah']);
        $this->assertStringContainsString('Tanya-jawab dengan kata heat: kata seri diganti heat di kalimat bawaan (1)', $rencana, 'pembaruan:periksa melihatnya.');
        $this->assertFalse((bool) setting('Bantuan.faqHeat'), 'Periksa saja tidak menandai.');

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $sekarang = array_column($this->db->table('faq')->get()->getResultArray(), 'jawaban', 'pertanyaan');

        foreach (FaqBawaan::baris($waktu) as $b) {
            $harapan = $b['pertanyaan'] === 'Apa itu Kode, misalnya Kode 101?' ? 'Ditulis ulang admin karangan: lihat daftar seri di papan.' : $b['jawaban'];
            $this->assertSame($harapan, $sekarang[$b['pertanyaan']], $b['pertanyaan']);
        }

        $this->assertTrue((bool) setting('Bantuan.faqHeat'));
        $this->assertStringNotContainsString('sesuaikan sendiri', $this->getStreamFilterBuffer(), 'Jawaban ganti atlet yang hanya berbeda kata seri tidak dianggap disunting admin.');

        // Kalimat lama yang ditulis lagi admin setelah langkah ini tidak diganti lagi.
        $this->db->table('faq')->where('pertanyaan', 'Apa itu Kode, misalnya Kode 101?')->update(['jawaban' => 'Nomor yang sama ' . array_key_last(FaqHeat::GANTI)]);
        $this->assertSame([], SesuaikanData::sesuaikan($this->db, false)['diubah']);
    }

    public function testSebutanNomorAcaraDiTanyaJawabBawaanMenjadiKodeSekali(): void
    {
        // Server sebelum F14-02: tanya-jawab bawaan masih menyebut "nomor acara";
        // satu salinan pertanyaan yang sama ditulis ulang admin.
        $waktu  = date('Y-m-d H:i:s');
        $lama   = array_flip(FaqKode::PERTANYAAN);
        $baris  = [];
        $tanya  = 'Apa itu Kode, misalnya Kode 101?';

        foreach (FaqBawaan::baris($waktu) as $b) {
            if ($b['pertanyaan'] === $tanya) {
                $b['pertanyaan'] = $lama[$tanya];
                $b['jawaban']    = strtr($b['jawaban'], array_flip(FaqKode::GANTI));
                $this->assertStringContainsString('**Acara 101**', $b['jawaban']);
                $baris[] = ['pertanyaan' => 'Nomor acara di papan', 'jawaban' => 'Ditulis ulang admin karangan: nomor acara ada di papan.', 'urutan' => 99] + $b;
            }

            $baris[] = $b;
        }

        $this->db->table('faq')->insertBatch($baris);
        setting('Bantuan.faqTahap11', true);
        setting('Bantuan.faqTahap12', true);
        setting('Bantuan.faqHeat', true);

        $rencana = implode("\n", SesuaikanData::sesuaikan($this->db, false)['diubah']);
        $this->assertStringContainsString('Tanya-jawab dengan sebutan Kode: "nomor acara" diganti "Kode" di teks bawaan (1): ' . $tanya, $rencana, 'pembaruan:periksa melihatnya.');
        $this->assertFalse((bool) setting('Bantuan.faqKode'), 'Periksa saja tidak menandai.');

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $sekarang = array_column($this->db->table('faq')->get()->getResultArray(), 'jawaban', 'pertanyaan');

        foreach (FaqBawaan::baris($waktu) as $b) {
            $this->assertSame($b['jawaban'], $sekarang[$b['pertanyaan']], $b['pertanyaan']);
        }

        $this->assertArrayNotHasKey($lama[$tanya], $sekarang);
        $this->assertSame('Ditulis ulang admin karangan: nomor acara ada di papan.', $sekarang['Nomor acara di papan'], 'Tulisan admin tidak diubah.');
        $this->assertTrue((bool) setting('Bantuan.faqKode'));

        // Teks lama yang ditulis lagi admin setelah langkah ini tidak diganti lagi.
        $this->db->table('faq')->where('pertanyaan', $tanya)->update(['pertanyaan' => $lama[$tanya]]);
        $this->assertSame([], SesuaikanData::sesuaikan($this->db, false)['diubah']);
    }

    public function testTanyaJawabTahap11TidakDitambahLagiBilaPertanyaanNomorAcaraLamaAda(): void
    {
        // Server lama tanpa penanda Tahap 11 yang sudah punya pertanyaan "nomor acara":
        // pertanyaan Kode tidak ditambahkan sebagai salinan kedua.
        $waktu = date('Y-m-d H:i:s');
        $baris = array_map(static function (array $b): array {
            $b['pertanyaan'] = array_flip(FaqKode::PERTANYAAN)[$b['pertanyaan']] ?? $b['pertanyaan'];

            return $b;
        }, FaqBawaan::baris($waktu));
        $this->db->table('faq')->insertBatch($baris);
        setting('Bantuan.faqTahap12', true);
        setting('Bantuan.faqHeat', true);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->assertSame(count(FaqBawaan::DAFTAR), $this->db->table('faq')->countAllResults());
        $this->seeInDatabase('faq', ['pertanyaan' => 'Apa itu Kode, misalnya Kode 101?']);
    }

    public function testFaqAwalMenandaiTanyaJawabTahap12(): void
    {
        $this->assertFalse((bool) setting('Bantuan.faqTahap12'));
        $this->assertSame(count(FaqBawaan::DAFTAR), FaqBawaan::pasang($this->db));
        $this->assertTrue((bool) setting('Bantuan.faqTahap12'));
        $this->assertTrue((bool) setting('Bantuan.faqHeat'));
        $this->assertTrue((bool) setting('Bantuan.faqKode'));

        // Tanya-jawab bawaan baru sudah lengkap: tidak ada yang perlu disesuaikan.
        $this->assertSame([], SesuaikanData::sesuaikan($this->db, false)['diubah']);
    }

    public function testZipBackupKu8BisaDiimporSetelahDisesuaikan(): void
    {
        // Server lama yang membuat backup sudah memakai nama KU 8.
        DataAwal::isi($this->db);
        $id = $this->buatPendaftaranKu8();
        $this->assertSame(['pendaftaran' => 1, 'atlet' => 1, 'berkas' => 0], (new PaketPendaftaran())->ekspor($this->zip));

        // Server tujuan: data:awal versi lama, belum ada pendaftaran.
        $this->db->query('DELETE FROM pendaftaran');
        $this->db->table('kelompok_umur')->where('nama', 'KU 8')->update(['nama' => SesuaikanData::NAMA_KU_LAMA]);

        try {
            (new PaketPendaftaran())->impor($this->zip);
            $this->fail('Impor seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Nama kelompok umur di zip tidak ditemukan di server ini: KU 8 (yang ada: KU 8 (Seneng Playon), KU 10, KU 12, KU 15, KU 18).', $e->getMessage());
            $this->assertStringContainsString('Samakan nama kelompok umur di Pengaturan > Kelompok umur, atau jalankan "php spark data:sesuaikan"', $e->getMessage());
            $this->assertStringNotContainsString('Nomor Lari 40 m', $e->getMessage(), 'Nomor lomba dari kelompok umur yang hilang tidak disebut satu per satu.');
        }

        $this->seeNumRecords(0, 'pendaftaran', []);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->assertSame(['pendaftaran' => 1, 'atlet' => 1, 'berkas' => 0], (new PaketPendaftaran())->impor($this->zip));

        $atlet = $this->db->table('atlet a')->select('a.nama, k.nama AS ku, p.id_pendaftaran')
            ->join('kelompok_umur k', 'k.id = a.kelompok_umur_id')->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->get()->getResultArray();
        $this->assertSame([['nama' => 'Atlet Karangan Delapan', 'ku' => 'KU 8', 'id_pendaftaran' => $id]], $atlet);
    }

    /**
     * Data awal seperti yang ditulis `data:awal` sebelum Tahap 10.
     */
    private function isiDataAwalLama(): void
    {
        DataAwal::isi($this->db);

        $this->db->table('kelompok_umur')->where('nama', 'KU 8')->update(['nama' => SesuaikanData::NAMA_KU_LAMA]);
        setting('Pembayaran.nomor_wa', SesuaikanData::WA_LAMA);
        setting('HalamanDepan.nomor_wa_tanya', SesuaikanData::WA_LAMA);

        foreach (SesuaikanData::MEDIA_SOSIAL_LAMA as $lama => [$label]) {
            $this->db->table('tautan')->where('label', $label)->update(['nilai' => $lama]);
        }
    }

    /**
     * Satu pendaftaran karangan dengan satu atlet KU 8 (Lari 40 m putra).
     */
    private function buatPendaftaranKu8(): string
    {
        $waktu = date('Y-m-d H:i:s');
        $ku    = (int) $this->db->table('kelompok_umur')->where('nama', 'KU 8')->get()->getRow()->id;
        $nomor = (int) $this->db->table('nomor_lomba')->where(['kelompok_umur_id' => $ku, 'nama' => 'Lari 40 m', 'kategori' => 'putra'])->get()->getRow()->id;

        $this->db->table('pendaftaran')->insert([
            'jenjang' => 'A', 'npsn' => '99999981', 'nama_sekolah' => 'SD KARANGAN DELAPAN', 'kabupaten' => 'Kudus',
            'subtotal_individu' => 25000, 'subtotal_beregu' => 0, 'total' => 25000, 'status' => 'menunggu',
            'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);
        $id            = (int) $this->db->insertID();
        $idPendaftaran = IdPendaftaran::buat(2, 'A', $id, 2026);
        $this->db->table('pendaftaran')->where('id', $id)->update(['id_pendaftaran' => $idPendaftaran]);
        $this->db->table('penanggung_jawab')->insert(['pendaftaran_id' => $id, 'nama' => 'Ibu Karangan', 'nomor_wa' => '6281200000081', 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu]);
        $this->db->table('atlet')->insert([
            'pendaftaran_id' => $id, 'nama' => 'Atlet Karangan Delapan', 'nisn' => '9900800001', 'tanggal_lahir' => '2019-05-01',
            'jenis_kelamin' => 'L', 'kelompok_umur_id' => $ku, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
        ]);
        $this->db->table('atlet_nomor')->insert(['atlet_id' => (int) $this->db->insertID(), 'nomor_lomba_id' => $nomor, 'biaya' => 25000, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu]);

        return $idPendaftaran;
    }

    /**
     * @return list<string>
     */
    private function namaKelompokUmur(): array
    {
        return array_column($this->db->table('kelompok_umur')->select('nama')->orderBy('urutan')->orderBy('id')->get()->getResultArray(), 'nama');
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function mediaSosial(): array
    {
        return array_map(
            static fn (array $b): array => [$b['jenis'], $b['label'], $b['nilai']],
            $this->db->table('tautan')->where('jenis', 'media_sosial')->orderBy('urutan')->orderBy('id')->get()->getResultArray(),
        );
    }

    private function jalankan(): int
    {
        return service('commands')->run('data:sesuaikan', []);
    }
}
