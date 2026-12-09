<?php

use App\Commands\DataAwal;
use App\Libraries\Unggahan;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Perintah `php spark data:awal` (F2-01) dan nilai awal kelas pengaturan.
 *
 * @internal
 */
final class DataAwalTest extends UjiBasisData
{
    use StreamFilterTrait;
    use UnggahanSementara;

    public function testNilaiAwalPengaturanSebelumDataAwal(): void
    {
        $harapan = [
            'Acara.nama'                            => '',
            'Acara.seri'                            => null,
            'Acara.tahun'                           => null,
            'Acara.tempat'                          => '',
            'Acara.tanggal_mulai'                   => null,
            'Acara.tanggal_selesai'                 => null,
            'Pendaftaran.mulai'                     => null,
            'Pendaftaran.akhir'                     => null,
            'Pendaftaran.buka_manual'               => false,
            'Pendaftaran.buka_manual_sampai'        => null,
            'Pendaftaran.tampilan_usia'             => 'tahun',
            'Pendaftaran.penanggung_jawab_minimal'  => 1,
            'Pendaftaran.penanggung_jawab_maksimal' => 5,
            'Pendaftaran.nomor_individu_maksimal'   => 2,
            'Pembayaran.bank'                       => '',
            'Pembayaran.nomor_rekening'             => '',
            'Pembayaran.pemilik_rekening'           => '',
            'Pembayaran.nomor_wa'                   => '',
            'Pembayaran.logo_bank'                  => '',
            'HalamanDepan.gambar_kepala'            => '',
            'HalamanDepan.logo_persegi'             => '',
            'HalamanDepan.logo_persegi_panjang'     => '',
            'HalamanDepan.logo_djarum'              => '',
            'HalamanDepan.judul'                    => '',
            'HalamanDepan.teks'                     => '',
            'HalamanDepan.footer'                   => '',
            'HalamanDepan.nomor_wa_tanya'           => '',
            'HalamanDepan.pesan_tanya'              => '',
            'HalamanDepan.pesan_bagikan'            => '',
        ];

        foreach ($harapan as $kunci => $nilai) {
            $this->assertSame($nilai, setting($kunci), $kunci);
        }

        // Templat pesan punya isi awal berbahasa Indonesia dengan semua penanda.
        $templat = setting('Pembayaran.templat_pesan');
        $this->assertIsString($templat);
        $this->assertStringStartsWith('Halo Admin', $templat);

        foreach (array_keys(Config\Pembayaran::PENANDA) as $penanda) {
            $this->assertStringContainsString($penanda, $templat);
        }
    }

    public function testMengisiDataAcaraDanPendaftaran(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->assertSame('MilkLife Athletics Challenge', setting('Acara.nama'));
        $this->assertSame(2, setting('Acara.seri'));
        $this->assertSame(2026, setting('Acara.tahun'));
        $this->assertSame('Supersoccer Arena, Kudus', setting('Acara.tempat'));
        $this->assertSame('2026-12-09', setting('Acara.tanggal_mulai'));
        $this->assertSame('2026-12-12', setting('Acara.tanggal_selesai'));
        $this->assertSame('2026-10-01 00:00:00', setting('Pendaftaran.mulai'));
        $this->assertSame('2026-11-30 23:59:00', setting('Pendaftaran.akhir'));

        // Tersimpan di basis data (bukan hanya di memori) dengan tipe yang benar.
        Config\Services::resetSingle('settings');
        $this->assertSame(2, setting('Acara.seri'));
        $this->seeInDatabase('settings', ['class' => 'Config\Acara', 'key' => 'nama', 'value' => 'MilkLife Athletics Challenge']);

        // Yang tidak disebut tetap bernilai awal.
        $this->assertFalse(setting('Pendaftaran.buka_manual'));
        $this->assertSame(2, setting('Pendaftaran.nomor_individu_maksimal'));
        $this->assertFalse(setting('HalamanDepan.tampilkan_biaya'));
    }

    public function testMengisiPembayaranDanHalamanDepan(): void
    {
        $this->jalankan();

        foreach (DataAwal::PENGATURAN_TAMBAHAN as $kunci => $nilai) {
            $this->assertSame($nilai, setting($kunci), $kunci);
        }

        $this->assertSame('BANK BPD JATENG', setting('Pembayaran.bank'));
        // Nomor WA panitia terbaru (permintaan Tahap 10), tampil 0882-1527-7227.
        $this->assertSame('6288215277227', App\Libraries\NomorWa::normalkan('0882-1527-7227'));
        $this->assertSame('6288215277227', setting('Pembayaran.nomor_wa'));
        $this->assertSame('6288215277227', setting('HalamanDepan.nomor_wa_tanya'));
        $this->assertSame('0882-1527-7227', App\Libraries\NomorWa::tampilan('6288215277227'));

        // Pengaturan lengkap: pendaftaran bisa dibuka sesuai jadwal.
        $this->assertSame([], (new App\Libraries\DataKelengkapan())->kelengkapan()->belumLengkap());
    }

    public function testMengisiJadwalDanKontak(): void
    {
        $this->jalankan();

        $jadwal = $this->db->table('jadwal')->orderBy('urutan')->get()->getResultArray();
        $this->assertSame(array_column(DataAwal::JADWAL, 0), array_column($jadwal, 'judul'));
        $this->assertSame('Zoom Meeting Sosialisasi', $jadwal[0]['judul']);
        $this->assertSame('https://zoom.us/j/1234567890', $jadwal[0]['tautan']);
        $this->assertNull($jadwal[1]['tautan']);
        $this->assertStringContainsString("\n", $jadwal[0]['keterangan']);
        $this->assertSame([], array_diff(array_column($jadwal, 'tampil'), ['1']));

        $tautan = $this->db->table('tautan')->orderBy('urutan')->get()->getResultArray();
        $this->assertSame(
            [['narahubung', 'Just', '085601137077'], ['narahubung', 'Iqbal', '088215277227']],
            array_map(static fn (array $b): array => [$b['jenis'], $b['label'], $b['nilai']], array_slice($tautan, 0, 2)),
        );
        $this->assertSame(
            [
                ['Instagram', 'https://www.instagram.com/milklife.id'],
                ['TikTok', 'https://www.tiktok.com/@milklife_id'],
                ['YouTube', 'https://www.youtube.com/@milklife_id'],
            ],
            array_map(static fn (array $b): array => [$b['label'], $b['nilai']], array_slice($tautan, 2)),
        );
    }

    public function testIsianAdminTidakDitimpa(): void
    {
        setting('HalamanDepan.judul', 'Judul Admin');
        $this->db->table('jadwal')->insert(['judul' => 'Jadwal Admin']);
        $this->db->table('tautan')->insert(['jenis' => 'narahubung', 'label' => 'Admin', 'nilai' => '081234567890']);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->assertSame('Judul Admin', setting('HalamanDepan.judul'));
        $this->assertSame('Bakti Olahraga Djarum Foundation dan MilkLife', setting('HalamanDepan.footer'));
        $this->seeNumRecords(1, 'jadwal', []);
        $this->seeNumRecords(1, 'tautan', []);
    }

    public function testMemasangTanyaJawabBantuanBawaan(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->seeNumRecords(count(App\Libraries\Bantuan\FaqBawaan::DAFTAR), 'faq', ['aktif' => 1]);
        $this->assertStringContainsString('Bantuan      : ' . count(App\Libraries\Bantuan\FaqBawaan::DAFTAR) . ' tanya-jawab bawaan', $this->getStreamFilterBuffer());
    }

    public function testTanyaJawabAdminTidakDitimpa(): void
    {
        $this->db->table('faq')->insert(['kategori' => 'sebelum', 'pertanyaan' => 'Pertanyaan admin?', 'jawaban' => 'Jawaban admin.', 'urutan' => 1, 'aktif' => 1]);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());

        $this->seeNumRecords(1, 'faq', []);
        $this->assertStringNotContainsString('tanya-jawab bawaan', $this->getStreamFilterBuffer());
    }

    public function testMemasangUnduhanBawaan(): void
    {
        $this->assertSame(['tersimpan' => count(DataAwal::UNDUHAN), 'gagal' => []], DataAwal::pasangUnduhanBawaan($this->db));

        $baris = $this->db->table('unduhan')->orderBy('urutan')->get()->getResultArray();
        $this->assertSame(array_column(DataAwal::UNDUHAN, 0), array_column($baris, 'judul'));

        $unggahan = new Unggahan();

        foreach ($baris as $b) {
            $this->assertMatchesRegularExpression('#^unggahan/unduhan/[0-9a-f]{32}\.(jpg|pdf|docx|xlsx|png|webp)$#', $b['berkas']);
            $this->assertTrue($unggahan->ada($b['berkas']), $b['judul']);
            $this->assertStringStartsWith($this->folderUnggahan, (string) $unggahan->jalurPenuh($b['berkas']), 'Uji tidak menulis ke public/unggahan.');
        }

        // Flyer dan juknis (K112) berisi berkas asli; contoh dokumen lain berupa berkas kosong.
        $this->assertSame(filesize(ROOTPATH . 'sumber/flyer/flyer-seri2-2026.jpg'), $unggahan->ukuran($baris[0]['berkas']));
        $this->assertSame(filesize(ROOTPATH . 'sumber/juknis/petunjuk-teknis-seri2-2026.pdf'), $unggahan->ukuran($baris[2]['berkas']));
        $this->assertSame(0, $unggahan->ukuran($baris[3]['berkas']));
        // Denah venue Seri 2 (K222) berupa denah asli.
        $this->assertSame(filesize(FCPATH . 'aset/gambar/jadwal/denah-venue-seri-2.webp'), $unggahan->ukuran($baris[5]['berkas']));

        // Tabel yang sudah berisi tidak ditambah lagi.
        $this->assertSame(['tersimpan' => 0, 'gagal' => []], DataAwal::pasangUnduhanBawaan($this->db));
        $this->seeNumRecords(count(DataAwal::UNDUHAN), 'unduhan', []);
    }

    public function testPesanUnduhanGagalMenyebutSebabnya(): void
    {
        // Sumber ada di folder kode, jadi sebabnya folder unggahan tidak bisa ditulisi.
        $pesan = DataAwal::pesanUnduhanGagal(['Flyer Seri 2 – 2026']);
        $this->assertStringContainsString('Berkas unduhan gagal disalin: Flyer Seri 2 – 2026. Pastikan folder public/unggahan boleh ditulisi.', $pesan);
        $this->assertStringNotContainsString('sumbernya tidak ada', $pesan);
        $this->assertStringEndsWith('Unggah berkasnya lewat Pengaturan > Unduhan.', $pesan);
    }

    public function testLimaKelompokUmurDenganTahunLahirJenjangDanBiaya(): void
    {
        $this->jalankan();

        $baris = $this->db->table('kelompok_umur')->orderBy('urutan')->get()->getResultArray();

        $this->assertSame(['KU 8', 'KU 10', 'KU 12', 'KU 15', 'KU 18'], array_column($baris, 'nama'));
        $this->assertSame(['1', '2', '3', '4', '5'], array_column($baris, 'urutan'));

        // K186: sama dengan isian panitia di server produksi; KU 10 dan KU 12 beririsan di 2016 (K134).
        $this->assertSame(
            [['2018', '2021'], ['2016', '2017'], ['2014', '2016'], ['2010', '2014'], ['2008', '2012']],
            array_map(static fn (array $ku): array => [$ku['tahun_lahir_awal'], $ku['tahun_lahir_akhir']], $baris),
        );

        // K73: KU 8–12 Rp 25.000 (SD), KU 15 Rp 35.000 (SMP), KU 18 Rp 50.000 (SMA).
        $this->assertSame(['25000', '25000', '25000', '35000', '50000'], array_column($baris, 'biaya_individu'));

        foreach ($baris as $ku) {
            $this->assertSame('1', $ku['aktif'], $ku['nama']);
            $this->assertNotNull($ku['dibuat_pada']);
        }

        $jenjang = $this->db->table('kelompok_umur_jenjang j')
            ->select('k.nama, j.jenjang')->join('kelompok_umur k', 'k.id = j.kelompok_umur_id')
            ->orderBy('k.urutan')->get()->getResultArray();
        $this->assertSame(
            [['KU 8', 'A'], ['KU 10', 'A'], ['KU 12', 'A'], ['KU 15', 'B'], ['KU 18', 'C']],
            array_map(static fn (array $b): array => [$b['nama'], $b['jenjang']], $jenjang),
        );
    }

    public function testSatuAwalanNomorDadaPerKelompokUmur(): void
    {
        $this->jalankan();

        // K33: KU 8 → 1, KU 10 → 2, KU 12 → 3, KU 15 → 4, KU 18 → 5.
        $baris = $this->db->table('awalan_nomor_dada a')
            ->select('k.nama, a.awalan, a.urutan, a.nomor_terakhir')
            ->join('kelompok_umur k', 'k.id = a.kelompok_umur_id')
            ->orderBy('a.awalan')
            ->get()->getResultArray();

        $this->assertSame([
            ['nama' => 'KU 8', 'awalan' => '1', 'urutan' => '1', 'nomor_terakhir' => '0'],
            ['nama' => 'KU 10', 'awalan' => '2', 'urutan' => '1', 'nomor_terakhir' => '0'],
            ['nama' => 'KU 12', 'awalan' => '3', 'urutan' => '1', 'nomor_terakhir' => '0'],
            ['nama' => 'KU 15', 'awalan' => '4', 'urutan' => '1', 'nomor_terakhir' => '0'],
            ['nama' => 'KU 18', 'awalan' => '5', 'urutan' => '1', 'nomor_terakhir' => '0'],
        ], $baris);
    }

    public function testMenolakBilaAwalanNomorDadaSudahAda(): void
    {
        // Sisa awalan tanpa kelompok umur (misalnya setelah data diubah
        // langsung di basis data) tetap membuat perintah menolak.
        $this->db->table('kelompok_umur')->insert(['nama' => 'KU Karangan']);
        $this->db->table('awalan_nomor_dada')->insert(['kelompok_umur_id' => $this->db->insertID(), 'awalan' => '9']);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->db->table('kelompok_umur')->truncate();
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');

        $this->assertSame('sudah ada 1 awalan nomor atlet (BIB) di basis data.', DataAwal::alasanMenolak($this->db));
        $this->assertSame(EXIT_ERROR, $this->jalankan());
        $this->seeNumRecords(1, 'awalan_nomor_dada', []);
    }

    public function testSemuaNomorLombaLampiran(): void
    {
        $this->jalankan();

        $this->seeNumRecords(69, 'nomor_lomba', []);
        $this->seeNumRecords(58, 'nomor_lomba', ['jenis' => 'individu']);
        $this->seeNumRecords(11, 'nomor_lomba', ['jenis' => 'beregu']);

        $harapan = [
            'KU 8' => [
                'individu' => ['Lari 40 m'],
                'beregu'   => [],
            ],
            'KU 10' => [
                'individu' => ['Lari 60 m', 'Frog Jump', 'Turbo Throw'],
                'beregu'   => [
                    "Kanga's Escape putra 4 100000", "Kanga's Escape putri 4 100000",
                    'Formula 1 putra 4 100000', 'Formula 1 putri 4 100000',
                    'Estafet 8 × 50 m mix 8 150000',
                ],
            ],
            'KU 12' => [
                'individu' => ['Lompat Jauh', 'Tolak Peluru', 'Lari 60 m', 'Lari 1000 m', 'Trilomba'],
                'beregu'   => ['Estafet 8 × 50 m mix 8 150000'],
            ],
            'KU 15' => [
                'individu' => ['Jalan Cepat 2000 m', 'Lari 80 m', 'Lari 400 m', 'Lari 800 m', 'Lari 1500 m', 'Lompat Jauh', 'Lompat Tinggi', 'Lempar Lembing', 'Lempar Cakram', 'Tolak Peluru'],
                'beregu'   => ['Estafet 5 × 80 m putra 5 100000', 'Estafet 5 × 80 m putri 5 100000'],
            ],
            'KU 18' => [
                'individu' => ['Jalan Cepat 3000 m', 'Lari 100 m', 'Lari 400 m', 'Lari 800 m', 'Lari 1500 m', 'Lompat Jauh', 'Lompat Tinggi', 'Lempar Lembing', 'Lempar Cakram', 'Tolak Peluru'],
                'beregu'   => ['Estafet 4 × 100 m putra 4 100000', 'Estafet 4 × 100 m putri 4 100000', 'Estafet 4 × 400 m mix 4 100000'],
            ],
        ];

        foreach ($harapan as $namaKu => $nomor) {
            $baris = $this->db->table('nomor_lomba n')
                ->select('n.*')
                ->join('kelompok_umur k', 'k.id = n.kelompok_umur_id')
                ->where('k.nama', $namaKu)
                ->orderBy('n.urutan')
                ->get()->getResultArray();

            $individu = array_values(array_filter($baris, static fn (array $b): bool => $b['jenis'] === 'individu'));
            $beregu   = array_values(array_filter($baris, static fn (array $b): bool => $b['jenis'] === 'beregu'));

            // Individu: setiap nomor dua kali, putra lalu putri, tanpa isian tim.
            $individuHarapan = [];

            foreach ($nomor['individu'] as $nama) {
                $individuHarapan[] = $nama . ' putra';
                $individuHarapan[] = $nama . ' putri';
            }

            $this->assertSame($individuHarapan, array_map(static fn (array $b): string => $b['nama'] . ' ' . $b['kategori'], $individu), $namaKu);

            foreach ($individu as $b) {
                foreach (['jumlah_inti', 'batas_anggota', 'jumlah_putra', 'jumlah_putri', 'biaya_beregu'] as $kolom) {
                    $this->assertNull($b[$kolom], "{$namaKu} {$b['nama']} {$kolom}");
                }

                // Lompat Jauh dan Tolak Peluru 4 percobaan (F17-11); nomor lain bawaan.
                $this->assertSame(in_array($b['nama'], ['Lompat Jauh', 'Tolak Peluru'], true) ? '4' : null, $b['jumlah_percobaan'], $namaKu . ' ' . $b['nama']);
            }

            foreach ($beregu as $b) {
                $this->assertNull($b['jumlah_percobaan']);
            }

            // Beregu: jumlah inti dan biaya dari flyer; batas anggota dua kali
            // inti; mix minimal separuh putra, separuh putri (K73).
            $this->assertSame(
                $nomor['beregu'],
                array_map(static fn (array $b): string => "{$b['nama']} {$b['kategori']} {$b['jumlah_inti']} {$b['biaya_beregu']}", $beregu),
                $namaKu,
            );

            foreach ($beregu as $b) {
                $this->assertSame((int) $b['jumlah_inti'] * 2, (int) $b['batas_anggota']);

                if ($b['kategori'] === 'mix') {
                    $this->assertSame((int) $b['jumlah_inti'], (int) $b['jumlah_putra'] + (int) $b['jumlah_putri']);
                    $this->assertSame((int) $b['jumlah_inti'] / 2, (int) $b['jumlah_putra']);
                } else {
                    $this->assertNull($b['jumlah_putra']);
                    $this->assertNull($b['jumlah_putri']);
                }
            }

            // Urutan berjalan dari 1 tanpa lompatan; semua aktif.
            $this->assertSame(range(1, count($baris)), array_map('intval', array_column($baris, 'urutan')), $namaKu);
            $this->assertSame([], array_diff(array_column($baris, 'aktif'), ['1']), $namaKu);
        }
    }

    public function testRingkasanDiLayar(): void
    {
        $this->jalankan();
        $keluaran = $this->getStreamFilterBuffer();

        $this->assertStringContainsString('Data awal tersimpan.', $keluaran);
        $this->assertStringContainsString('MilkLife Athletics Challenge Seri 2 – 2026', $keluaran);
        $this->assertStringContainsString('Supersoccer Arena, Kudus, 9–12 Desember 2026', $keluaran);
        $this->assertStringContainsString('1 Oktober 2026 pukul 00.00 sampai 30 November 2026 pukul 23.59', $keluaran);
        $this->assertStringContainsString('Kelompok umur: 5', $keluaran);
        $this->assertStringContainsString('Nomor lomba  : 69 (58 individu, 11 beregu)', $keluaran);
        $this->assertMatchesRegularExpression('/KU 10\s+: lahir 2016–2017,\s+awalan nomor atlet \(BIB\) 2,\s+6 nomor individu, 5 nomor beregu/', $keluaran);
        $this->assertMatchesRegularExpression('/KU 8\s+: lahir 2018–2021,\s+awalan nomor atlet \(BIB\) 1/', $keluaran);
        $this->assertMatchesRegularExpression('/KU 12\s+: lahir 2014–2016,\s+awalan nomor atlet \(BIB\) 3/', $keluaran);
        $this->assertStringNotContainsString('Patokan usia', $keluaran);
        $this->assertStringContainsString('Gambar kepala bawaan dipasang', $keluaran);
        $this->assertStringContainsString('Logo persegi bawaan dipasang', $keluaran);
        $this->assertStringContainsString('Logo bank bawaan dipasang (bisa diganti di Pengaturan > Pembayaran)', $keluaran);
        $this->assertStringContainsString(count(DataAwal::UNDUHAN) . ' berkas unduhan dipasang', $keluaran);
        $this->assertStringContainsString('ganti data contoh dengan data sebenarnya', $keluaran);
    }

    public function testMenolakBilaDijalankanLagi(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->resetStreamFilterBuffer();

        $this->assertSame(EXIT_ERROR, $this->jalankan());

        $this->assertStringContainsString('Data awal tidak diisi: sudah ada 5 kelompok umur di basis data.', $this->getStreamFilterBuffer());
        $this->seeNumRecords(5, 'kelompok_umur', []);
        $this->seeNumRecords(5, 'awalan_nomor_dada', []);
        $this->seeNumRecords(69, 'nomor_lomba', []);
    }

    public function testMenolakBilaAdminSudahMengisiKelompokUmur(): void
    {
        $this->db->table('kelompok_umur')->insert(['nama' => 'KU Karangan']);

        $this->assertSame(EXIT_ERROR, $this->jalankan());
        $this->assertStringContainsString('sudah ada 1 kelompok umur', $this->getStreamFilterBuffer());
        $this->seeNumRecords(1, 'kelompok_umur', []);
        $this->seeNumRecords(0, 'nomor_lomba', []);
        $this->assertSame('', setting('Acara.nama'));
    }

    public function testMenolakBilaPengaturanAcaraSudahTerisi(): void
    {
        setting('Acara.tempat', 'Stadion Karangan');

        $this->assertSame(EXIT_ERROR, $this->jalankan());
        $this->assertStringContainsString('pengaturan Acara.tempat sudah terisi', $this->getStreamFilterBuffer());
        $this->assertSame('Stadion Karangan', setting('Acara.tempat'));
        $this->assertSame('', setting('Acara.nama'));
        $this->seeNumRecords(0, 'kelompok_umur', []);
    }

    public function testMenolakBilaTanggalPendaftaranSudahTerisi(): void
    {
        setting('Pendaftaran.akhir', '2026-11-25 12:00:00');

        $this->assertSame(EXIT_ERROR, $this->jalankan());
        $this->assertSame('2026-11-25 12:00:00', setting('Pendaftaran.akhir'));
        $this->seeNumRecords(0, 'kelompok_umur', []);
    }

    public function testPengaturanLainYangTerisiTidakMenghalangi(): void
    {
        // Rekening atau halaman depan yang sudah diisi tidak ditimpa data awal.
        setting('Pembayaran.bank', 'Bank Karangan');

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->assertSame('Bank Karangan', setting('Pembayaran.bank'));
    }

    public function testGagalDiTengahTidakMenyimpanApaPun(): void
    {
        // Tabel nomor_lomba dibuang supaya penyimpanan gagal setelah kelompok umur pertama.
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->db->query('RENAME TABLE nomor_lomba TO nomor_lomba_cadangan');

        try {
            DataAwal::isi($this->db);
            $this->fail('Penyimpanan seharusnya gagal.');
        } catch (Throwable) {
            // Lanjut ke pemeriksaan.
        } finally {
            $this->db->query('RENAME TABLE nomor_lomba_cadangan TO nomor_lomba');
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }

        $this->seeNumRecords(0, 'kelompok_umur', []);
        $this->seeNumRecords(0, 'awalan_nomor_dada', []);
        $this->assertSame('', setting('Acara.nama'));
        $this->seeNumRecords(0, 'settings', []);
        $this->seeNumRecords(0, 'jadwal', []);
        $this->seeNumRecords(0, 'tautan', []);
    }

    public function testMemasangGambarBawaanHalamanDepan(): void
    {
        setting('HalamanDepan.logo_persegi', 'unggahan/halaman-depan/' . str_repeat('a', 32) . '.png');

        $this->assertSame(['HalamanDepan.gambar_kepala' => true, 'Pembayaran.logo_bank' => true], DataAwal::pasangGambarBawaan());
        $this->assertMatchesRegularExpression('#^unggahan/pembayaran/[0-9a-f]{32}\.png$#', (string) setting('Pembayaran.logo_bank'));

        $jalur = (string) setting('HalamanDepan.gambar_kepala');
        $this->assertMatchesRegularExpression('#^unggahan/halaman-depan/[0-9a-f]{32}\.webp$#', $jalur);
        $this->assertTrue((new Unggahan())->ada($jalur));
        $this->assertStringStartsWith($this->folderUnggahan, (string) (new Unggahan())->jalurPenuh($jalur), 'Uji tidak menulis ke public/unggahan.');
        $this->assertSame('unggahan/halaman-depan/' . str_repeat('a', 32) . '.png', setting('HalamanDepan.logo_persegi'), 'Logo yang sudah diunggah admin tidak ditimpa.');
    }

    private function jalankan(): int
    {
        return service('commands')->run('data:awal', []);
    }
}
