<?php

use CodeIgniter\I18n\Time;
use Config\Pendaftaran;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Halaman pengaturan Pendaftaran (`/admin/pengaturan/pendaftaran`, F2-02).
 *
 * Waktu "sekarang" dibekukan pada 11 November 2026 pukul 10.00 WIB supaya
 * pemeriksaan batas buka manual tidak bergantung pada jam komputer.
 *
 * @internal
 */
final class PengaturanPendaftaranTest extends UjiBasisData
{
    use KirimFormulir;

    private const ALAMAT = 'admin/pengaturan/pendaftaran';

    protected function setUp(): void
    {
        parent::setUp();

        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');
    }

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    /**
     * Isian benar seperti flyer Seri 2. Tiap waktu dikirim sebagai isian
     * tanggal dan isian jam 24 jam yang terpisah (K217).
     *
     * @return array<string, string>
     */
    private static function isianBenar(): array
    {
        return self::waktu('mulai', '2026-10-01', '00.00')
            + self::waktu('akhir', '2026-11-30', '23.59')
            + self::waktu('buka_manual_sampai', '', '')
            + [
                'tampilan_usia'             => 'tahun',
                'penanggung_jawab_minimal'  => '1',
                'penanggung_jawab_maksimal' => '5',
                'nomor_individu_maksimal'   => '2',
                'atlet_per_nomor_maksimal'  => '2',
                'nama_regu'                 => 'ketentuan',
                'label_regu'                => 'A, B, C',
                'awalan_regu'               => 'Regu',
            ];
    }

    /**
     * Pasangan isian tanggal dan jam satu waktu.
     *
     * @return array<string, string>
     */
    private static function waktu(string $kotak, string $tanggal, string $jam): array
    {
        return [$kotak . '_tanggal' => $tanggal, $kotak . '_jam' => $jam];
    }

    // ---------- Kunci pengaturan ----------

    public function testSakelarGantiAtlet(): void
    {
        // K188: bawaan menyala seperti Seri 1.
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?tab=ganti');
        $hasil->assertSee('Ganti atlet dibuka');
        $hasil->assertSee('Boleh setelah heat dikunci');
        $this->assertMatchesRegularExpression('/id="ganti_atlet"[^>]*checked/', (string) $hasil->getBody());
        $this->assertMatchesRegularExpression('/id="ganti_atlet_seri_dikunci"[^>]*checked/', (string) $hasil->getBody());

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/ganti-atlet', ['ganti_atlet' => '1', 'ganti_atlet_seri_dikunci' => '0']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '?tab=ganti', 'Ganti atlet dibuka sampai heat babak atlet itu dikunci.');
        $this->assertTrue((bool) setting('Pendaftaran.ganti_atlet'));
        $this->assertFalse((bool) setting('Pendaftaran.ganti_atlet_seri_dikunci'));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/ganti-atlet', ['ganti_atlet' => '0', 'ganti_atlet_seri_dikunci' => '0']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '?tab=ganti', 'Ganti atlet ditutup. Formulir ganti atlet tidak bisa dipakai sampai sakelarnya dinyalakan lagi.');
        $this->assertFalse((bool) setting('Pendaftaran.ganti_atlet'));
    }

    public function testPilMembukaSatuBagianDanSimpanKembaliKePilItu(): void
    {
        $penanda = [
            'jadwal' => '//input[@name="mulai_tanggal"]',
            'batas'  => '//input[@name="penanggung_jawab_minimal"]',
            'ganti'  => '//form[@action="' . site_url(self::ALAMAT . '/ganti-atlet') . '"]',
        ];

        foreach (array_keys(App\Controllers\Admin\Pengaturan\PendaftaranController::PIL) as $kunci) {
            $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=' . $kunci));
            $this->assertSame($kunci, $xpath->query('//nav[@aria-label="Bagian pengaturan pendaftaran"]//a[@aria-current="true"]')->item(0)?->getAttribute('data-pil'));

            foreach ($penanda as $pil => $bagian) {
                $this->assertSame($pil === $kunci, $xpath->query($bagian)->length > 0, "Pil {$kunci}: bagian {$pil}.");
            }
        }

        // Simpan pil Batas dan regu: jadwal yang belum diisi tidak ikut diperiksa.
        $batas = array_diff_key(self::isianBenar(), self::waktu('mulai', '', '') + self::waktu('akhir', '', '') + self::waktu('buka_manual_sampai', '', ''));
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'batas', 'penanggung_jawab_maksimal' => '4'] + $batas);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '?tab=batas', 'Pengaturan pendaftaran tersimpan.');
        $this->assertSame(4, setting('Pendaftaran.penanggung_jawab_maksimal'));
        $this->assertNull(setting('Pendaftaran.mulai'));

        // Isian salah di pil Jadwal membuka pil itu lagi.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'jadwal'] + self::waktu('mulai', '', '') + self::waktu('akhir', '', ''));
        $this->assertIsianSalahDitampilkanUlang($hasil, ['mulai_tanggal']);
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan="jadwal"]')->length);
        $this->assertSame(4, setting('Pendaftaran.penanggung_jawab_maksimal'));
    }

    public function testTanggalPatokanUsiaSudahDihapus(): void
    {
        // K37: usia hanya keterangan, dihitung pada tanggal mulai acara.
        $this->assertFalse(property_exists(Pendaftaran::class, 'tanggal_patokan_usia'));
    }

    // ---------- Halaman ----------

    public function testTertutupUntukYangBelumMasuk(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/ganti-atlet', 'post');
    }

    public function testFormulirBerisiNilaiAwal(): void
    {
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);
        $hasil->assertOK();

        $xpath = $this->xpathDari($hasil);
        $this->assertSame('Pendaftaran', trim($xpath->query('//header//h1')->item(0)?->textContent ?? ''));
        $this->assertSame(1, $xpath->query('//nav[@aria-label="Navigasi pengaturan"]//a[@aria-current="page"][contains(., "Pendaftaran")]')->length);

        // Waktu memakai isian tanggal dan isian jam 24 jam yang terpisah (K217),
        // tanpa kotak tanggal-waktu peramban yang bisa tampil AM/PM; kosong sebelum diisi.
        foreach (['mulai', 'akhir', 'buka_manual_sampai'] as $kotak) {
            $tanggal = $xpath->query('//input[@name="' . $kotak . '_tanggal"]')->item(0);
            $jam     = $xpath->query('//input[@name="' . $kotak . '_jam"]')->item(0);
            $this->assertNotNull($tanggal, $kotak);
            $this->assertNotNull($jam, $kotak);
            $this->assertSame('date', $tanggal->getAttribute('type'), $kotak);
            $this->assertSame('text', $jam->getAttribute('type'), $kotak);
            $this->assertSame('numeric', $jam->getAttribute('inputmode'), $kotak);
            $this->assertTrue($jam->hasAttribute('data-isian-jam'), $kotak);
            $this->assertSame('', $tanggal->getAttribute('value'), $kotak);
            $this->assertSame('', $jam->getAttribute('value'), $kotak);
        }
        $this->assertSame(0, $xpath->query('//input[@type="datetime-local" or @type="time"]')->length);
        $hasil->assertDontSee('WIB');
        $this->assertSame(0, $xpath->query('//input[@name="buka_manual"][@checked]')->length);

        // Nilai awal dari `Config\Pendaftaran`, di pil Batas dan regu.
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?tab=batas');
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('1', $this->nilai($xpath, 'penanggung_jawab_minimal'));
        $this->assertSame('5', $this->nilai($xpath, 'penanggung_jawab_maksimal'));
        $this->assertSame('2', $this->nilai($xpath, 'nomor_individu_maksimal'));
        $this->assertSame('', $this->nilai($xpath, 'atlet_per_nomor_maksimal'));
        $this->assertSame(['tahun'], $this->nilaiTercentang($xpath, 'tampilan_usia'));
        $this->assertSame(2, $xpath->query('//input[@type="radio"][@name="tampilan_usia"]')->length);

        // Tanpa tanggal patokan usia (K37); keterangan usia menyebut tanggal mulai acara.
        $this->assertSame(0, $xpath->query('//input[contains(@name, "patokan")]')->length);
        $hasil->assertDontSee('patokan');
        $hasil->assertSee('dihitung pada tanggal mulai acara');
        $hasil->assertSee('belum diisi di');
        $this->assertSame(1, $xpath->query('//*[@id="tampilan_usia-keterangan"]//a[@href="' . site_url('admin/pengaturan/acara') . '"]')->length);
    }

    public function testKeteranganUsiaMenyebutTanggalMulaiAcara(): void
    {
        setting('Acara.tanggal_mulai', '2026-12-09');

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?tab=batas');

        $hasil->assertSee('dihitung pada tanggal mulai acara');
        $hasil->assertSee('(9 Desember 2026)');
    }

    public function testFormulirBerisiNilaiTersimpan(): void
    {
        $this->kirimSebagaiAdmin(self::ALAMAT, [
            'buka_manual'   => '1',
            'tampilan_usia' => 'tahun_bulan',
        ] + self::waktu('buka_manual_sampai', '2026-12-03', '12:00') + self::isianBenar());

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));

        // Nilai tersimpan tampil sebagai tanggal dan jam 24 jam bertitik.
        $this->assertSame(['2026-10-01', '00.00'], [$this->nilai($xpath, 'mulai_tanggal'), $this->nilai($xpath, 'mulai_jam')]);
        $this->assertSame(['2026-11-30', '23.59'], [$this->nilai($xpath, 'akhir_tanggal'), $this->nilai($xpath, 'akhir_jam')]);
        $this->assertSame(['2026-12-03', '12.00'], [$this->nilai($xpath, 'buka_manual_sampai_tanggal'), $this->nilai($xpath, 'buka_manual_sampai_jam')]);
        $this->assertSame(1, $xpath->query('//input[@name="buka_manual"][@checked]')->length);
        $this->assertSame(['tahun_bulan'], $this->nilaiTercentang($this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=batas')), 'tampilan_usia'));
    }

    public function testSimpanBerhasil(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'penanggung_jawab_minimal'  => '2',
            'penanggung_jawab_maksimal' => '4',
            'nomor_individu_maksimal'   => '3',
            'tampilan_usia'             => 'tahun_bulan',
        ] + self::isianBenar());

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Pengaturan pendaftaran tersimpan.');

        // Waktu disimpan `Y-m-d H:i:s` seperti sebelumnya, teliti sampai menit.
        $this->assertSame('2026-10-01 00:00:00', setting('Pendaftaran.mulai'));
        $this->assertSame('2026-11-30 23:59:00', setting('Pendaftaran.akhir'));
        $this->assertFalse(setting('Pendaftaran.buka_manual'));
        $this->assertNull(setting('Pendaftaran.buka_manual_sampai'));
        $this->assertSame('tahun_bulan', setting('Pendaftaran.tampilan_usia'));
        $this->assertSame(2, setting('Pendaftaran.penanggung_jawab_minimal'));
        $this->assertSame(4, setting('Pendaftaran.penanggung_jawab_maksimal'));
        $this->assertSame(3, setting('Pendaftaran.nomor_individu_maksimal'));
        $this->assertSame(2, setting('Pendaftaran.atlet_per_nomor_maksimal'));
    }

    public function testJamDiterimaDalamBeberapaBentuk(): void
    {
        // K217: 08.15, 08:15, dan 0815 sama; tersimpan sama seperti sebelumnya.
        foreach (['08.15', '08:15', '0815', '8.15'] as $jam) {
            $this->kirimSebagaiAdmin(self::ALAMAT, self::waktu('mulai', '2026-10-01', $jam) + self::isianBenar());

            $this->assertSame('2026-10-01 08:15:00', setting('Pendaftaran.mulai'), $jam);
        }
    }

    public function testSimpanUlangTanpaPerubahanMenyimpanNilaiYangSama(): void
    {
        setting('Pendaftaran.mulai', '2026-10-01 00:00:00');
        setting('Pendaftaran.akhir', '2026-11-30 23:59:00');

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $isian = [];

        foreach (['mulai_tanggal', 'mulai_jam', 'akhir_tanggal', 'akhir_jam', 'buka_manual_sampai_tanggal', 'buka_manual_sampai_jam'] as $kotak) {
            $isian[$kotak] = (string) $this->nilai($xpath, $kotak);
        }

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT, $isian + self::isianBenar()), self::ALAMAT);
        $this->assertSame('2026-10-01 00:00:00', setting('Pendaftaran.mulai'));
        $this->assertSame('2026-11-30 23:59:00', setting('Pendaftaran.akhir'));
    }

    public function testBukaManual(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['buka_manual' => '1'] + self::waktu('buka_manual_sampai', '2026-12-03', '12.00') + self::isianBenar());

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Pengaturan pendaftaran tersimpan.');
        $this->assertTrue(setting('Pendaftaran.buka_manual'));
        $this->assertSame('2026-12-03 12:00:00', setting('Pendaftaran.buka_manual_sampai'));

        // Centang dihilangkan: kembali mengikuti jadwal; batas yang terisi tetap disimpan.
        $this->kirimSebagaiAdmin(self::ALAMAT, self::waktu('buka_manual_sampai', '2026-12-03', '12.00') + self::isianBenar());
        $this->assertFalse(setting('Pendaftaran.buka_manual'));
        $this->assertSame('2026-12-03 12:00:00', setting('Pendaftaran.buka_manual_sampai'));
    }

    public function testBukaManualTanpaBatasDitolak(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['buka_manual' => '1'] + self::isianBenar());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['buka_manual_sampai_tanggal']);
        $hasil->assertSee('Batas buka manual belum diisi.');
        $this->assertFalse(setting('Pendaftaran.buka_manual'));

        // Centang tetap seperti yang tadi dipilih.
        $this->assertSame(1, $this->xpathDari($hasil)->query('//input[@name="buka_manual"][@checked]')->length);
    }

    public function testBatasBukaManualYangSudahLewatDitolak(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['buka_manual' => '1'] + self::waktu('buka_manual_sampai', '2026-11-11', '10.00') + self::isianBenar());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['buka_manual_sampai_tanggal']);
        $hasil->assertSee('Batas buka manual sudah lewat.');
    }

    public function testIsianKosongDitolak(): void
    {
        $kosong = array_fill_keys(array_keys(self::isianBenar()), '');

        // Kiriman tanpa `tab` memeriksa semua isian; formulir dibuka di pil
        // isian salah pertama.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, $kosong);
        $this->assertIsianSalahDitampilkanUlang($hasil, ['mulai_tanggal', 'akhir_tanggal']);
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan="jadwal"]')->length);
        $hasil->assertSee('Waktu buka belum diisi.');
        $hasil->assertSee('Waktu tutup belum diisi.');
        $hasil->assertSee('Tampilan usia belum dipilih.');
        $this->assertNull(setting('Pendaftaran.mulai'));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tab' => 'batas'] + $kosong);
        $this->assertIsianSalahDitampilkanUlang($hasil, [
            'tampilan_usia', 'penanggung_jawab_minimal', 'penanggung_jawab_maksimal', 'nomor_individu_maksimal', 'nama_regu',
        ]);
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@data-pil-pengaturan="batas"]')->length);
        $hasil->assertDontSee('Waktu buka belum diisi.');
    }

    public function testWaktuTutupHarusSetelahWaktuBuka(): void
    {
        foreach ([['2026-10-01', '00.00'], ['2026-09-30', '23.59']] as [$tanggal, $jam]) {
            $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::waktu('akhir', $tanggal, $jam) + self::isianBenar());

            $this->assertIsianSalahDitampilkanUlang($hasil, ['akhir_tanggal']);
            $hasil->assertSee('Waktu tutup harus setelah waktu buka (1 Oktober 2026 pukul 00.00).');
        }

        $this->assertNull(setting('Pendaftaran.akhir'));
    }

    public function testWaktuTidakSahDitolak(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::waktu('mulai', '2026-02-30', '08.00')
            + self::waktu('akhir', '2026-11-30', '7.5')
            + self::waktu('buka_manual_sampai', '2026-12-03', '25.00')
            + self::isianBenar());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['mulai_tanggal', 'akhir_jam', 'buka_manual_sampai_jam']);
        $hasil->assertSee('Tanggal buka belum benar.');
        $this->assertStringContainsString('Jam tutup "7.5" belum benar. Tulis jam dan menit dengan 4 angka, misalnya 07.00 atau 13.30.', (string) $hasil->getBody());
        $this->assertStringContainsString('Jam batas buka manual "25.00" belum benar.', (string) $hasil->getBody());

        // Isian yang tadi diketik tetap ada.
        $this->assertSame('7.5', $this->nilai($this->xpathDari($hasil), 'akhir_jam'));
        $this->assertNull(setting('Pendaftaran.mulai'));
    }

    public function testTanggalTanpaJamDitolak(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::waktu('akhir', '2026-11-30', '') + self::isianBenar());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['akhir_jam']);
        $hasil->assertSee('Jam tutup belum diisi.');

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::waktu('akhir', '', '23.59') + self::isianBenar());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['akhir_tanggal']);
        $hasil->assertSee('Tanggal tutup belum dipilih.');
        $this->assertNull(setting('Pendaftaran.akhir'));
    }

    public function testTampilanUsiaHanyaDariPilihan(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['tampilan_usia' => 'bulan'] + self::isianBenar());

        $this->assertIsianSalahDitampilkanUlang($hasil, ['tampilan_usia']);
        $this->assertSame('tahun', setting('Pendaftaran.tampilan_usia'));
    }

    public function testBatasPenanggungJawab(): void
    {
        // Paling sedikit 1.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['penanggung_jawab_minimal' => '0'] + self::isianBenar());
        $this->assertIsianSalahDitampilkanUlang($hasil, ['penanggung_jawab_minimal']);
        $hasil->assertSee('Jumlah ofisial paling sedikit harus angka 1 sampai 20');

        // Paling banyak tidak kurang dari paling sedikit.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'penanggung_jawab_minimal'  => '3',
            'penanggung_jawab_maksimal' => '2',
        ] + self::isianBenar());
        $this->assertIsianSalahDitampilkanUlang($hasil, ['penanggung_jawab_maksimal']);
        $hasil->assertSee('Jumlah paling banyak tidak boleh lebih kecil dari jumlah paling sedikit (3).');

        // Bukan angka bulat, atau terlalu besar.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'penanggung_jawab_minimal'  => '1,5',
            'penanggung_jawab_maksimal' => '21',
        ] + self::isianBenar());
        $this->assertIsianSalahDitampilkanUlang($hasil, ['penanggung_jawab_minimal', 'penanggung_jawab_maksimal']);

        // Sama besar boleh.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'penanggung_jawab_minimal'  => '3',
            'penanggung_jawab_maksimal' => '3',
        ] + self::isianBenar());
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT);
        $this->assertSame(3, setting('Pendaftaran.penanggung_jawab_maksimal'));
    }

    public function testBatasNomorIndividu(): void
    {
        foreach (['0', '11', '-1', 'dua'] as $nilai) {
            $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['nomor_individu_maksimal' => $nilai] + self::isianBenar());

            $this->assertIsianSalahDitampilkanUlang($hasil, ['nomor_individu_maksimal']);
            $hasil->assertSee('Batas nomor individu harus angka 1 sampai 10, misalnya 2.');
        }

        $this->assertSame(2, setting('Pendaftaran.nomor_individu_maksimal'));
    }

    public function testBatasAtletPerNomor(): void
    {
        // K53: nilai awal tidak dibatasi (kosong).
        $this->assertNull(setting('Pendaftaran.atlet_per_nomor_maksimal'));

        foreach (['0', '101', '-1', 'dua'] as $nilai) {
            $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['atlet_per_nomor_maksimal' => $nilai] + self::isianBenar());

            $this->assertIsianSalahDitampilkanUlang($hasil, ['atlet_per_nomor_maksimal']);
            $hasil->assertSee('Batas atlet per sekolah harus angka 1 sampai 100, misalnya 2. Kosongkan bila tidak dibatasi.');
        }

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT, ['atlet_per_nomor_maksimal' => '3'] + self::isianBenar()), self::ALAMAT);
        $this->assertSame(3, setting('Pendaftaran.atlet_per_nomor_maksimal'));

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT, ['atlet_per_nomor_maksimal' => ''] + self::isianBenar()), self::ALAMAT);
        $this->assertNull(setting('Pendaftaran.atlet_per_nomor_maksimal'));

        $this->assertSame('', $this->nilai($this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '?tab=batas')), 'atlet_per_nomor_maksimal'));
    }

    // ---------- Nama regu (K106) ----------

    public function testNamaReguBawaanKetentuanAdminHurufOtomatis(): void
    {
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '?tab=batas');

        $hasil->assertSee('Nama regu beregu');
        $this->assertSame('checked', $this->xpathDari($hasil)->query('//input[@id="nama_regu-ketentuan"]')->item(0)->getAttribute('checked'));
        // K107: daftar kosong = huruf A, B, C, … tanpa batas; awalan bawaan "Regu".
        $this->assertSame('', $this->xpathDari($hasil)->query('//input[@id="label_regu"]')->item(0)->getAttribute('value'));
        $this->assertSame('Regu', $this->nilai($this->xpathDari($hasil), 'awalan_regu'));
    }

    public function testSimpanAwalanNamaRegu(): void
    {
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT, ['awalan_regu' => '  TIM '] + self::isianBenar()), self::ALAMAT, 'Pengaturan pendaftaran tersimpan.');
        $this->assertSame('TIM', setting('Pendaftaran.awalan_regu'));
        $this->assertSame('TIM', \App\Libraries\Pendaftaran\Regu::awalan());
        $this->assertSame('TIM A', \App\Libraries\Pendaftaran\Regu::label('A'));
        $this->assertSame('Merah', \App\Libraries\Pendaftaran\Regu::rapikan('tim merah'));
        $this->assertSame('Merah', \App\Libraries\Pendaftaran\Regu::rapikan('Regu merah'));

        foreach (['', 'T', '1 Tim', 'Tim#'] as $awalan) {
            $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['awalan_regu' => $awalan] + self::isianBenar());
            $this->assertIsianSalahDitampilkanUlang($hasil, ['awalan_regu']);
            $hasil->assertSee('Awalan nama regu harus 2 sampai 15 huruf');
        }
    }

    public function testSimpanNamaReguBebasDanDaftarDirapikan(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['nama_regu' => 'bebas', 'label_regu' => ' regu putra 1 ,putra 2,, '] + self::isianBenar());

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Pengaturan pendaftaran tersimpan.');
        $this->assertSame('bebas', setting('Pendaftaran.nama_regu'));
        $this->assertSame('Putra 1, Putra 2', setting('Pendaftaran.label_regu'));
        $this->assertSame(['regu_mode' => 'bebas', 'regu_label' => ['Putra 1', 'Putra 2'], 'regu_awalan' => 'Regu'], \App\Libraries\Pendaftaran\Regu::pengaturan());
    }

    public function testDaftarNamaReguBolehKosong(): void
    {
        // K107: daftar kosong berarti huruf A, B, C, … pada kedua mode.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT, ['label_regu' => ''] + self::isianBenar()), self::ALAMAT, 'Pengaturan pendaftaran tersimpan.');
        $this->assertSame('', setting('Pendaftaran.label_regu'));
        $this->assertSame([], \App\Libraries\Pendaftaran\Regu::pengaturan()['regu_label']);

        foreach (['A, B, a' => 'tertulis lebih dari sekali', 'A, B#, C' => 'belum benar'] as $daftar => $pesan) {
            $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['label_regu' => $daftar] + self::isianBenar());
            $this->assertIsianSalahDitampilkanUlang($hasil, ['label_regu']);
            $hasil->assertSee($pesan);
        }

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT, ['nama_regu' => 'bebas', 'label_regu' => ''] + self::isianBenar()), self::ALAMAT, 'Pengaturan pendaftaran tersimpan.');
        $this->assertSame('', setting('Pendaftaran.label_regu'));
    }

    public function testTokenCsrfWajib(): void
    {
        $this->assertTokenCsrfWajib(self::ALAMAT, self::isianBenar());
        $this->assertNull(setting('Pendaftaran.mulai'));
    }

    // ---------- Bantuan ----------

    private function nilai(DOMXPath $xpath, string $kotak): ?string
    {
        return $xpath->query('//input[@name="' . $kotak . '"]')->item(0)?->getAttribute('value');
    }

    /**
     * @return list<string>
     */
    private function nilaiTercentang(DOMXPath $xpath, string $kotak): array
    {
        $nilai = [];

        foreach ($xpath->query('//input[@name="' . $kotak . '"][@checked]') as $masukan) {
            $nilai[] = $masukan->getAttribute('value');
        }

        return $nilai;
    }
}
