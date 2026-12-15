<?php

use App\Libraries\HariLomba\DaftarPesertaPdf;
use App\Libraries\Istilah;
use App\Libraries\Panel\RiwayatAdmin;
use App\Models\NomorLombaModel;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Pengaturan > Istilah (F15-12, K273): bawaan tanpa data apa pun, ubah label
 * web dan laporan BIB menjadi COMP, paket Indonesia dan Internasional,
 * Kembalikan bawaan per baris, pemeriksaan isian, Riwayat, dan satu tempat
 * contoh (judul kolom BIB di Daftar atlet dan PDF Daftar peserta).
 *
 * @internal
 */
final class PengaturanIstilahTest extends UjiBasisData
{
    use KirimFormulir;

    private const ALAMAT = 'admin/pengaturan/istilah';

    protected function setUp(): void
    {
        parent::setUp();

        Istilah::lupakan();
    }

    // ---------- Pustaka ----------

    public function testDaftarIstilahLengkapDanPaketSah(): void
    {
        foreach (['bib', 'heat', 'lintasan', 'urutan_tampil', 'kelompok_start', 'sekolah', 'kelompok_umur', 'ku', 'putra', 'putri', 'mix',
            'penyisihan', 'semi_final', 'final', 'peringkat', 'prestasi', 'waktu', 'jarak', 'poin', 'tahun_lahir',
            'dns', 'dnf', 'dq', 'nm', 'lolos_peringkat', 'lolos_waktu', 'rekor', 'juara_umum', 'perolehan_medali', 'emas', 'perak', 'perunggu',
            'hasil_gabungan', 'aturan_lolos', 'angin', 'technical_delegate', 'upp', 'upp_panjang', 'ishoma', 'ishoma_panjang'] as $kunci) {
            $this->assertArrayHasKey($kunci, Istilah::DAFTAR, "Istilah {$kunci} (K273 butir 4) belum ada.");
        }

        foreach (Istilah::DAFTAR as $kunci => $butir) {
            $this->assertArrayHasKey($butir['kelompok'], Istilah::KELOMPOK, $kunci);
            $this->assertNotSame('', $butir['dipakai'], $kunci);

            foreach (array_keys(Istilah::PAKET) as $paket) {
                $this->assertNull(Istilah::periksa($kunci, $butir[$paket]), "Paket {$paket} untuk {$kunci} harus lolos pemeriksaan.");
            }
        }

        $this->assertSame('COMP', Istilah::bawaan('bib', 'internasional'));
        $this->assertSame('Team', Istilah::bawaan('sekolah', 'internasional'));
        $this->assertSame('Rank', Istilah::bawaan('peringkat', 'internasional'));
        $this->assertSame('Mark', Istilah::bawaan('prestasi', 'internasional'));
        $this->assertSame('Compiled By Time', Istilah::bawaan('hasil_gabungan', 'internasional'));
    }

    /**
     * Pembantu penerapan istilah (F15-13): bentuk lama tetap dengan paket
     * Indonesia, label dipakai dengan paket Internasional; nilai tersimpan
     * tidak berubah.
     */
    public function testPembantuPenerapanIstilah(): void
    {
        // Bawaan sistem: Peringkat sudah Rank (K295), lainnya bentuk lama.
        $this->assertSame('Rank', Istilah::atau('peringkat', 'Per.'));
        $this->assertSame('Lint.', Istilah::atau('lintasan', 'Lint.'));
        $this->assertSame('DQ', Istilah::kode('DQ'));
        $this->assertSame('r', Istilah::kode('r'));
        $this->assertSame('Lari 60 m putra', Istilah::namaNomor('Lari 60 m putra', 'putra'));
        $this->assertSame('KU 8 dan KU 10', Istilah::kelompokUmur('KU 8 dan KU 10'));

        Istilah::pakaiPaket('indonesia');
        $this->assertSame('Per.', Istilah::atau('peringkat', 'Per.'));
        $this->assertSame('Penyisihan', Istilah::babak('penyisihan'));

        Istilah::pakaiPaket('internasional');
        $this->assertSame('Rank', Istilah::atau('peringkat', 'Per.', 'laporan'));
        $this->assertSame('Lane', Istilah::atau('lintasan', 'Lint.'));
        $this->assertSame('Preliminaries', Istilah::babak('Penyisihan'));
        $this->assertSame('Semi-Finals', Istilah::babak('Semi Final'));
        $this->assertSame('Final A', Istilah::babak('Final A'));
        $this->assertSame('Lari 60 m Boys', Istilah::namaNomor('Lari 60 m putra', 'putra'));
        $this->assertSame('Estafet 4 × 50 m Mixed', Istilah::namaNomor('Estafet 4 × 50 m mixed'));
        $this->assertSame('Lari Putraputra', Istilah::namaNomor('Lari Putraputra', 'putri'));
        $this->assertSame('AG 8 dan AG 10', Istilah::kelompokUmur('KU 8 dan KU 10'));
        $this->assertSame(['nama' => 'Lari 60 m Girls', 'kategori' => 'putri', 'kelompok_umur' => 'AG 12'], Istilah::nomor(['nama' => 'Lari 60 m putri', 'kategori' => 'putri', 'kelompok_umur' => 'KU 12']));

        setting('Istilah.isian', json_encode(['dns' => ['web' => 'Absen', 'laporan' => 'DNS'], 'lolos_waktu' => ['web' => 'qq', 'laporan' => 'q']]));
        Istilah::lupakan();
        $this->assertSame('Absen', Istilah::kode('DNS'));
        $this->assertSame('DNS', Istilah::kode('DNS', 'laporan'));
        $this->assertSame('qq', Istilah::kode('q'));
        $this->assertSame('Q', Istilah::kode('Q'));
        $this->assertSame('Absen', App\Libraries\Hasil\Peringkat::teks('DNS'));
    }

    /**
     * Nama nomor bentuk judul (F18-20, K398 butir 8) ikut label Putra, Putri,
     * dan Mix di Pengaturan > Istilah; bentuk kalimat tetap.
     */
    public function testNamaJudulIkutIstilah(): void
    {
        $putri = ['nama' => 'Lari 60 m', 'kategori' => 'putri'];
        $mix   = ['nama' => 'Estafet 8 × 50 m', 'kategori' => 'mix'];

        $this->assertSame('Lari 60 m Putri', NomorLombaModel::namaJudul($putri, 'web'));
        $this->assertSame('Estafet 8 × 50 m Mixed', NomorLombaModel::namaJudul($mix, 'laporan'));

        Istilah::pakaiPaket('internasional');
        $this->assertSame('Lari 60 m Girls', NomorLombaModel::namaJudul($putri, 'web'));
        $this->assertSame('Lari 60 m Putri', NomorLombaModel::namaJudul($putri), 'Tanpa jenis: label bawaan, diganti kemudian lewat Istilah::nomor().');
        $this->assertSame('Lari 60 m Girls', Istilah::namaNomor(NomorLombaModel::namaJudul($putri), 'putri'));
        $this->assertSame('Estafet 8 × 50 m Mixed', Istilah::namaNomor(NomorLombaModel::namaJudul($mix), 'mix'));
        $this->assertSame('Lari 60 m putri', NomorLombaModel::namaLengkap($putri));

        Istilah::simpan(['putri' => ['web' => 'Wanita', 'laporan' => 'Women']]);
        $this->assertSame('Lari 60 m Wanita', NomorLombaModel::namaJudul($putri, 'web'));
        $this->assertSame('Lari 60 m Women', Istilah::namaNomor(NomorLombaModel::namaJudul($putri), 'putri', 'laporan'));
    }

    public function testBawaanIndonesiaTanpaDataApaPun(): void
    {
        $this->assertSame(0, $this->db->table('settings')->where('class', 'Config\Istilah')->countAllResults());
        $this->assertSame('BIB', Istilah::web('bib'));
        $this->assertSame('BIB', Istilah::laporan('bib'));
        $this->assertSame('Heat', Istilah::web('heat'));
        // Bawaan sistem = paket Indonesia, kecuali judul kolom hasil yang memakai label Internasional (K295).
        $this->assertSame('Rank', Istilah::laporan('peringkat'));
        $this->assertSame('YR', Istilah::laporan('tahun_lahir'));
        $this->assertSame('Time', Istilah::laporan('waktu'));
        $this->assertSame('Distance', Istilah::laporan('jarak'));
        $this->assertSame('Height', Istilah::laporan('tinggi'));
        $this->assertSame('Points', Istilah::laporan('poin'));
        $this->assertSame('Peringkat', Istilah::bawaan('peringkat', 'indonesia'));
        $this->assertNull(Istilah::paketSekarang());
        $this->assertTrue(Istilah::masihBawaan());
        $this->assertSame(
            'Lolos ke babak berikutnya: 2 terbaik tiap heat (Q) dan 3 prestasi terbaik berikutnya (q).',
            Istilah::web('aturan_lolos', ['n' => 2, 'm' => 3]),
        );

        // Isian rusak, kosong, atau kepanjangan kembali ke bawaan.
        setting('Istilah.isian', '{rusak');
        $this->assertSame('BIB', Istilah::web('bib'));
        setting('Istilah.isian', json_encode(['bib' => ['web' => '   ', 'laporan' => str_repeat('X', 13)], 'tidak_ada' => ['web' => 'Z']]));
        $this->assertSame('BIB', Istilah::web('bib'));
        $this->assertSame('BIB', Istilah::laporan('bib'));
        setting('Istilah.isian', json_encode(['bib' => ['web' => 'COMP']]));
        $this->assertSame('COMP', Istilah::web('bib'), 'Isian baru langsung terbaca dalam permintaan yang sama.');
        $this->assertSame('BIB', Istilah::laporan('bib'));
        $this->assertNull(Istilah::paketSekarang());
        $this->assertFalse(Istilah::masihBawaan());

        $this->expectException(InvalidArgumentException::class);
        Istilah::web('tidak_ada');
    }

    // ---------- Halaman ----------

    public function testHalamanBerkelompokDanTertutupUntukYangBelumMasuk(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->assertBelumMasukDialihkan(self::ALAMAT, 'post');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/paket', 'post');

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $kelompok = [];

        foreach ($xpath->query('//*[@data-kelompok-istilah]') as $bagian) {
            $kelompok[] = trim($xpath->query('.//h2', $bagian)->item(0)->textContent);
        }

        $this->assertSame(array_values(Istilah::KELOMPOK), $kelompok);
        $this->assertSame(count(Istilah::DAFTAR), $xpath->query('//tr[@data-istilah]')->length);

        foreach (['Istilah', 'Label web', 'Label laporan', 'Dipakai di'] as $kolom) {
            $this->assertGreaterThan(0, $xpath->query('//th[normalize-space()="' . $kolom . '"]')->length, $kolom);
        }

        // Kotak info menyebut cakupan sekarang (F15-13, F15-22), bukan hanya kolom BIB.
        $info = $xpath->query('//*[@data-info-istilah]')->item(0);
        $this->assertNotNull($info);
        $this->assertStringContainsString('Dipakai di', $info->textContent);
        $this->assertStringNotContainsString('menyusul', $info->textContent);

        $this->assertSame('BIB', $xpath->query('//input[@id="web-bib"]')->item(0)->getAttribute('value'));
        $this->assertSame('12', $xpath->query('//input[@id="laporan-bib"]')->item(0)->getAttribute('maxlength'));
        $this->assertSame(0, $xpath->query('//button[@data-kembalikan]')->length, 'Belum ada yang diubah, jadi belum ada tombol Kembalikan bawaan.');
        $this->assertSame('bawaan', $xpath->query('//*[@data-paket-sekarang]')->item(0)->getAttribute('data-paket-sekarang'));
        $this->assertSame('Rank', $xpath->query('//input[@id="laporan-peringkat"]')->item(0)->getAttribute('value'));

        foreach (['indonesia', 'internasional'] as $paket) {
            $tombol = $xpath->query('//button[@data-paket="' . $paket . '"]')->item(0);
            $this->assertNotNull($tombol);
            $this->assertNotSame('', $tombol->parentNode->getAttribute('data-konfirmasi'), 'Paket ' . $paket . ' perlu konfirmasi.');
        }

        // Tombol pertama formulir (Enter) adalah Simpan, bukan Kembalikan bawaan.
        $this->assertSame('Simpan istilah', trim($xpath->query('//form[@data-formulir-istilah]//button[@type="submit"]')->item(0)->textContent));

        // Tautan di daftar dan navigasi pengaturan.
        $this->assertGreaterThan(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan'))->query('//a[@href="' . site_url(self::ALAMAT) . '"]')->length);
    }

    public function testGantiBibMenjadiCompDiWebDanLaporan(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'web'     => ['bib' => '  COMP ', 'heat' => 'Seri'],
            'laporan' => ['bib' => 'COMP'],
        ]);

        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Istilah disimpan');
        Services::resetSingle('settings');
        $this->assertSame('COMP', Istilah::web('bib'));
        $this->assertSame('COMP', Istilah::laporan('bib'));
        // "Seri" boleh tanpa peringatan (K273 butir 3); label laporan heat tetap.
        $this->assertSame('Seri', Istilah::web('heat'));
        $this->assertSame('Heat', Istilah::laporan('heat'));
        $this->assertSame('Sekolah', Istilah::web('sekolah'));
        $this->assertSame(['bib' => ['web' => 'COMP', 'laporan' => 'COMP'], 'heat' => ['web' => 'Seri']], json_decode((string) setting('Istilah.isian'), true));

        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISTILAH)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame(
            'Istilah diubah: BIB (nomor atlet): web "BIB" menjadi "COMP", laporan "BIB" menjadi "COMP"; Heat: web "Heat" menjadi "Seri".',
            $riwayat[0]['ringkasan'],
        );
        $this->assertNull($riwayat[0]['pendaftaran_id']);

        // Tempat contoh: judul kolom BIB di Daftar atlet panel (web) dan PDF Daftar peserta (laporan).
        $atlet = $this->xpathDari($this->bukaSebagaiAdmin('admin/atlet'));
        $this->assertSame('COMP', trim($atlet->query('//table[@id="tabel-atlet"]//th[@data-kolom="nomor_dada"]')->item(0)->textContent));
        $html = (new DaftarPesertaPdf([['id' => 1, 'nama' => 'Lari 60 m putra', 'kelompok_umur' => 'KU 10', 'jenis' => 'individu', 'peserta' => [], 'regu' => []]]))->html();
        $this->assertStringContainsString('<th width="16mm">COMP</th>', $html);

        // Simpan lagi tanpa perubahan: tidak dicatat.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['web' => ['bib' => 'COMP']]);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Tidak ada istilah yang berubah.');
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISTILAH)->countAllResults());
    }

    public function testPaketInternasionalMengisiSemuaLabelLaluKembalikanBawaan(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/paket', ['paket' => 'internasional']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Paket Internasional dipakai');
        Services::resetSingle('settings');

        foreach (Istilah::DAFTAR as $kunci => $butir) {
            $this->assertSame($butir['internasional'], Istilah::web($kunci), $kunci);
            $this->assertSame($butir['internasional'], Istilah::laporan($kunci), $kunci);
        }

        $this->assertSame('internasional', Istilah::paketSekarang());
        $this->assertSame('Qualifying: first 2 in each heat (Q) and the next 2 best (q) advance.', Istilah::laporan('aturan_lolos', ['n' => 2, 'm' => 2]));
        $this->assertStringStartsWith('Paket istilah Internasional dipakai: ', (string) $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISTILAH)->get()->getRow()->ringkasan);

        // Halaman menampilkan tombol Kembalikan bawaan di baris yang diubah saja.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame('internasional', $xpath->query('//*[@data-paket-sekarang]')->item(0)->getAttribute('data-paket-sekarang'));
        $this->assertSame(1, $xpath->query('//tr[@data-istilah="bib"]//button[@data-kembalikan="bib"]')->length);
        $this->assertSame(0, $xpath->query('//tr[@data-istilah="dns"]//button[@data-kembalikan]')->length, 'DNS sama di kedua paket.');

        // Kembalikan bawaan baris BIB, sambil mengetik label Team yang lain: keduanya tersimpan.
        $web     = array_map(static fn (array $l): string => $l['web'], Istilah::labelSekarang());
        $laporan = array_map(static fn (array $l): string => $l['laporan'], Istilah::labelSekarang());
        $web['sekolah'] = 'Club';
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['web' => $web, 'laporan' => $laporan, 'kembalikan' => 'bib']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Istilah disimpan');
        Services::resetSingle('settings');
        $this->assertSame('BIB', Istilah::web('bib'));
        $this->assertSame('BIB', Istilah::laporan('bib'));
        $this->assertSame('Club', Istilah::web('sekolah'));
        $this->assertSame('Team', Istilah::laporan('sekolah'));
        $this->assertSame('Rank', Istilah::web('peringkat'));
        $this->assertNull(Istilah::paketSekarang());

        // Kembalikan satu baris saja. Peringkat sudah Rank = bawaan sistem (K295), jadi tanpa tombol.
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//tr[@data-istilah="peringkat"]//button[@data-kembalikan]')->length);
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['kembalikan' => 'sekolah']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Istilah Sekolah kembali ke bawaan.');
        Services::resetSingle('settings');
        $this->assertSame('Sekolah', Istilah::web('sekolah'));
        $this->assertSame('Sekolah', Istilah::laporan('sekolah'));

        // Paket Indonesia: semua label Indonesia, termasuk judul kolom hasil yang bawaannya Internasional.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/paket', ['paket' => 'indonesia']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Paket Indonesia dipakai');
        Services::resetSingle('settings');
        $this->assertSame('indonesia', Istilah::paketSekarang());
        $this->assertSame('Peringkat', Istilah::laporan('peringkat'));
        $this->assertSame('Tahun lahir', Istilah::laporan('tahun_lahir'));
        $this->assertSame(array_keys(array_filter(Istilah::DAFTAR, static fn (array $b): bool => isset($b['awal']))), array_keys(json_decode((string) setting('Istilah.isian'), true)));
        $this->assertSame(4, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISTILAH)->countAllResults());

        // Paket yang sudah terpakai: tidak dicatat lagi.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/paket', ['paket' => 'indonesia']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Semua istilah sudah memakai paket Indonesia. Tidak ada yang berubah.');
        $this->assertSame(4, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISTILAH)->countAllResults());

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/paket', ['paket' => 'klingon']);
        $hasil->assertRedirectTo(site_url(self::ALAMAT));
        $hasil->assertSessionHas('pesan_galat');
    }

    public function testIsianSalahDitampilkanUlangTanpaMenyimpan(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'web'     => ['bib' => '   ', 'sekolah' => 'Team', 'aturan_lolos' => 'Lolos {n} terbaik tiap heat.'],
            'laporan' => ['bib' => str_repeat('A', 13)],
        ]);

        $this->assertIsianSalahDitampilkanUlang($hasil, ['web[bib]', 'laporan[bib]', 'web[aturan_lolos]']);
        $hasil->assertSee('Label web BIB (nomor atlet) belum diisi.');
        $hasil->assertSee('Label laporan BIB (nomor atlet) terlalu panjang (13 huruf). Persingkat menjadi paling banyak 12 huruf.');
        $hasil->assertSee('harus memuat {m} sebagai tempat angka.');
        // Isian yang diketik tetap tampil.
        $this->assertSame('Team', $this->xpathDari($hasil)->query('//input[@id="web-sekolah"]')->item(0)->getAttribute('value'));
        $this->assertSame('', (string) setting('Istilah.isian'));
        $this->assertSame(0, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::ISTILAH)->countAllResults());
    }

    public function testTokenCsrfWajib(): void
    {
        $this->assertTokenCsrfWajib(self::ALAMAT, ['web' => ['bib' => 'COMP']]);
        $this->assertTokenCsrfWajib(self::ALAMAT . '/paket', ['paket' => 'internasional']);
        $this->assertSame('', (string) setting('Istilah.isian'));
    }
}
