<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\Rekor;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Hapus babak (F13-05, K224 butir 2): babak bernama lama ikut bisa dihapus
 * beserta hasil, seri, lintasan, dan jadwalnya; rekor dihitung ulang;
 * tercatat di Riwayat; dialog memperingatkan hasil terbit dan babak
 * berikut; tombol Hapus per babak di halaman nomor; kotak Alur isian di
 * halaman babak. Nama dan NISN karangan.
 *
 * @internal
 */
final class HapusBabakTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        setting('Acara.seri', 2);
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testBabakNamaLamaDihapusBesertaHasilSeriDanJadwal(): void
    {
        $this->tigaAtletLunas();
        $nomor = $this->idInduk['lari60putra'];
        $hasil = new HasilLomba();

        foreach (['Heat 1', 'Penyisihan seri 2', 'Semifinal'] as $nama) {
            // Nama bebas lama hanya bisa dibuat lewat pustaka (sebelum K208).
            $babak = $hasil->tambahBabak($nomor, $nama, false, 'semua')['id'];
            $this->bagiDanJadwalkan($babak);
            $peserta = $this->db->table('hasil')->where('babak_id', $babak)->countAllResults();
            $this->assertGreaterThan(0, $peserta);

            $this->assertBerhasilDialihkan(
                $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak . '/hapus'),
                'admin/hasil/nomor/' . $nomor,
                'Babak ' . $nama . ' beserta ' . $peserta . ' hasil dihapus dan dicatat di Riwayat.',
            );

            $this->assertSame(0, $this->db->table('babak')->where('id', $babak)->countAllResults());
            $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $babak)->countAllResults());
            $this->assertNull((new JadwalPertandingan())->babak($babak));
            $this->assertNotContains($babak, array_column((new SeriLintasan())->daftarBabak($nomor), 'id'));
        }

        $this->assertSame(0, $this->db->table('hasil')->countAllResults());
        $this->assertSame(0, $this->db->table('babak')->where('nomor_lomba_id', $nomor)->countAllResults());
    }

    public function testFinalBernamaLamaTerbitDihapusRekorDihitungUlang(): void
    {
        $atlet = $this->tigaAtletLunas();
        $nomor = $this->idInduk['lari60putra'];
        $this->assertSame([], (new Rekor())->simpan(null, Rekor::rapikanIsian([
            'nomor_lomba_id' => (string) $nomor, 'prestasi' => '9,90', 'atlet' => 'ATLET LAMA KARANGAN', 'sekolah' => 'SD KARANGAN LAMA', 'seri' => 'Seri 1',
        ])));

        $hasil = new HasilLomba();
        $final = $hasil->tambahBabak($nomor, 'Final A', true, 'semua')['id'];
        $id    = $this->idHasil($final);
        $this->assertSame([], $hasil->simpanHasil($final, [
            $id[$atlet[0]] => ['prestasi' => '9,50', 'peringkat' => '1'],
            $id[$atlet[1]] => ['prestasi' => '9,80', 'peringkat' => '2'],
        ]));
        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/terbitkan');
        $this->assertSame(950, (new Rekor())->berlaku($nomor, 'waktu', null, 'elektronik')['prestasi']);

        // Babak sudah punya hasil: tanpa kata HAPUS ditolak server (K396 butir 3).
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $final . '/hapus');
        $this->assertSame(1, $this->db->table('babak')->where('id', $final)->countAllResults());
        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $final . '/hapus', ['ketik_konfirmasi' => 'hapis']);
        $this->assertSame(1, $this->db->table('babak')->where('id', $final)->countAllResults());

        $hapus = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $final . '/hapus', ['ketik_konfirmasi' => ' hapus ']);
        $this->assertSame('Babak Final A beserta 3 hasil dihapus dan dicatat di Riwayat. Hasil nomor ini masih terbit di halaman publik, kini tanpa babak itu.', $_SESSION['pesan_jendela']['isi'] ?? null);

        // Rekor dari hasil yang dihapus hilang; rekor isian admin berlaku lagi.
        $this->assertSame(0, $this->db->table('rekor')->where('hasil_id IS NOT NULL', null, false)->countAllResults());
        $this->assertSame(990, (new Rekor())->berlaku($nomor, 'waktu', null, 'elektronik')['prestasi']);

        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::HAPUS_BABAK)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame('Babak Final A Lari 60 m putra KU 10 dihapus beserta 3 hasil (2 sudah diisi). Hasil nomor ini sedang terbit.', $riwayat[0]['ringkasan']);
    }

    public function testHapusBabakDicatatDiRiwayat(): void
    {
        $this->tigaAtletLunas();
        $nomor = $this->idInduk['lari60putra'];
        $babak = (new HasilLomba())->tambahBabak($nomor, 'Heat 1', false, 'semua')['id'];

        $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak . '/hapus');

        $baris = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::HAPUS_BABAK)->get()->getRowArray();
        $this->assertNotNull($baris);
        $this->assertNull($baris['pendaftaran_id']);
        $this->assertSame(RiwayatAdmin::TANPA_ID, $baris['id_pendaftaran']);
        $this->assertSame('Admin Uji', $baris['nama_admin']);
        $this->assertSame('Babak Heat 1 Lari 60 m putra KU 10 dihapus beserta 3 hasil.', $baris['ringkasan']);

        // Menu Riwayat mengenal tindakan ini.
        $this->assertSame('Hapus babak', (new RiwayatAdmin())->daftarTindakan()[RiwayatAdmin::HAPUS_BABAK]);
        $this->bukaSebagaiAdmin('admin/riwayat')->assertSee('Hapus babak');

        // Babak yang sudah tidak ada: pustaka tidak menulis apa pun.
        $this->assertNull((new HasilLomba())->hapusBabak($babak));
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::HAPUS_BABAK)->countAllResults());
    }

    public function testDialogHapusPerBabakMemperingatkanTerbitDanBabakBerikut(): void
    {
        $this->tigaAtletLunas();
        $nomor = $this->idInduk['lari60putra'];
        $hasil = new HasilLomba();
        $awal  = $hasil->tambahBabak($nomor, 'Penyisihan', false, 'semua')['id'];
        $final = $hasil->tambahBabak($nomor, 'Final', true, 'kosong')['id'];

        // Final masih kosong: Penyisihan belum dipakai menyusun babak berikut.
        $this->assertSame(['', ''], $this->peringatanNomor($nomor, [$awal, $final]));

        $this->assertSame(3, $hasil->aturPeserta($final, array_keys($hasil->calon($hasil->nomor($nomor))))['tambah']);
        $this->assertSame(['berikut', ''], $this->peringatanNomor($nomor, [$awal, $final]));

        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $nomor . '/terbitkan');
        $this->assertSame(['terbit berikut', 'terbit'], $this->peringatanNomor($nomor, [$awal, $final]));

        // Tombol Hapus ada di tiap babak halaman nomor, sebanyak babak nomor itu.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor));
        $this->assertSame($this->db->table('babak')->where('nomor_lomba_id', $nomor)->countAllResults(), $xpath->query('//form[@data-hapus-babak][contains(@action, "/hapus")]//button[@type="submit"]')->length);
        $form = $xpath->query('//form[@data-hapus-babak="' . $awal . '"]')->item(0);
        $this->assertSame('Tetap hapus', $form->getAttribute('data-konfirmasi-tombol'));
        $this->assertStringContainsString('Babak Penyisihan Lari 60 m putra KU 10 akan dihapus beserta 3 hasil peserta', $form->getAttribute('data-konfirmasi'));
        $this->assertStringContainsString('Tarik kembali dulu', $form->getAttribute('data-konfirmasi'));
        $this->assertStringContainsString('dipakai menyusun Final (3 peserta)', $form->getAttribute('data-konfirmasi'));
        // Susun babak berikut hanya di babak yang bukan Final.
        $this->assertSame(1, $xpath->query('//a[@href="' . site_url('admin/seri/babak/' . $awal . '/susun') . '"]')->length);
        $this->assertSame(0, $xpath->query('//a[@href="' . site_url('admin/seri/babak/' . $final . '/susun') . '"]')->length);

        // Halaman babak: tombol Hapus babak di tindakan kepala halaman, bukan di tabel hasil (K396 butir 3).
        $babak = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $awal));
        $this->assertSame('terbit berikut', $babak->query('//div[@id="tindakan-babak"]//form[@id="hapus-babak"]')->item(0)?->getAttribute('data-peringatan'));
        $this->assertSame(0, $babak->query('//section[@id="hasil-babak"]//form[@id="hapus-babak"]')->length);
        // Belum ada hasil terisi: konfirmasi biasa tanpa ketik.
        $this->assertFalse($babak->query('//form[@id="hapus-babak"]')->item(0)?->hasAttribute('data-konfirmasi-ketik'));
    }

    public function testHapusBabakBerhasilWajibKetikHapus(): void
    {
        $atlet = $this->tigaAtletLunas();
        $nomor = $this->idInduk['lari60putra'];
        $hasil = new HasilLomba();
        $babak = $hasil->tambahBabak($nomor, 'Penyisihan', false, 'semua')['id'];
        $id    = $this->idHasil($babak);
        $this->assertSame([], $hasil->simpanHasil($babak, [$id[$atlet[0]] => ['prestasi' => '9,50', 'peringkat' => '1']]));

        // Halaman babak dan halaman nomor meminta ketik HAPUS; tanpa skrip lewat isian di <noscript>.
        $html = (string) $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak)->getBody();
        $form = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak))->query('//form[@id="hapus-babak"]')->item(0);
        $this->assertSame(HasilLomba::KATA_HAPUS, $form?->getAttribute('data-konfirmasi-ketik'));
        $this->assertMatchesRegularExpression('/<noscript>.*name="ketik_konfirmasi".*<\/noscript>/s', $html);
        $this->assertSame(HasilLomba::KATA_HAPUS, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor))->query('//form[@data-hapus-babak="' . $babak . '"]')->item(0)?->getAttribute('data-konfirmasi-ketik'));

        // Tanpa kata: ditolak, babak tetap ada, kembali ke halaman babak dengan pesan.
        $tolak = $this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak . '/hapus');
        $tolak->assertRedirectTo(site_url('admin/hasil/babak/' . $babak));
        $this->assertStringContainsString('ketik HAPUS', (string) ($_SESSION['pesan_galat'] ?? ''));
        $this->assertSame(1, $this->db->table('babak')->where('id', $babak)->countAllResults());

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/hasil/babak/' . $babak . '/hapus', ['ketik_konfirmasi' => 'HAPUS']), 'admin/hasil/nomor/' . $nomor);
        $this->assertSame(0, $this->db->table('babak')->where('id', $babak)->countAllResults());

        $this->assertTrue(HasilLomba::perluKetikHapus(['peserta' => 3, 'berhasil' => 1, 'berikut' => null]));
        $this->assertFalse(HasilLomba::perluKetikHapus(['peserta' => 3, 'berhasil' => 0, 'berikut' => null]));
        $this->assertFalse(HasilLomba::ketikHapusSah(null));
        $this->assertFalse(HasilLomba::ketikHapusSah('HAPUSKAN'));
    }

    public function testPesanHapusTanpaPeringatan(): void
    {
        $pesan = HasilLomba::pesanHapus('Heat 1', 'Lari 40 m putra KU 8', ['peserta' => 0, 'berhasil' => 0, 'berikut' => null], false);

        $this->assertSame([], $pesan['peringatan']);
        $this->assertSame('Hapus babak Heat 1?', $pesan['judul']);
        $this->assertSame('Hapus babak', $pesan['tombol']);
        $this->assertNull($pesan['ketik']);
        $this->assertSame('Babak Heat 1 Lari 40 m putra KU 8 akan dihapus beserta heat dan jadwalnya. Babak ini belum punya peserta. Tindakan ini tidak bisa dibatalkan.', $pesan['isi']);
    }

    public function testAlurIsianDiHalamanBabak(): void
    {
        $this->tigaAtletLunas();
        $nomor = $this->idInduk['lari60putra'];
        $hasil = new HasilLomba();
        $awal  = $hasil->tambahBabak($nomor, 'Penyisihan', false, 'semua')['id'];
        $final = $hasil->tambahBabak($nomor, 'Final', true, 'kosong')['id'];

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $awal));
        $alur  = '//section[@id="alur-isian"]';
        $this->assertSame(8, $xpath->query($alur . '//ol/li')->length);
        $this->assertSame(site_url('admin/wasit/babak/' . $awal), $xpath->query($alur . '//a[@id="tautan-isian-wasit"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/seri/babak/' . $awal), $xpath->query($alur . '//a[@id="tautan-seri-babak"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/juri/babak/' . $awal), $xpath->query($alur . '//a[@id="tautan-foto-juri"]')->item(0)?->getAttribute('href'));
        // F13-07: Cetak lembar juri langsung mengunduh PDF-nya.
        $this->assertSame(site_url('admin/juri/babak/' . $awal . '/pdf'), $xpath->query($alur . '//a[@id="tautan-lembar-juri"]')->item(0)?->getAttribute('href'));
        $this->assertSame(site_url('admin/seri/babak/' . $awal . '/susun'), $xpath->query($alur . '//a[@id="tautan-susun-babak"]')->item(0)?->getAttribute('href'));
        // Seri belum dibagi: itulah langkah berikutnya.
        $this->assertSame('2', $xpath->query($alur . '//li[@aria-current="step"]')->item(0)?->getAttribute('data-langkah'));
        // Bagian sekunder dilipat; Peserta terbuka bila babak kosong.
        $this->assertSame(0, $xpath->query('//details[@id="peserta"][@open]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="jadwal-babak"]/details')->length);

        // Pasal DQ dalam wadah yang disembunyikan skrip bila Ket. bukan DQ (K391 butir 3); contoh prestasi format nomor (K398 butir 4).
        $baris = $xpath->query('//tr[@data-baris-hasil]')->length;
        $this->assertGreaterThan(0, $baris);
        $this->assertSame($baris, $xpath->query('//tr[@data-baris-hasil]//div[@data-pasal-dq]/input[contains(@name, "[pasal]")]')->length);
        $this->assertSame($baris, $xpath->query('//tr[@data-baris-hasil]//input[@data-kotak="prestasi"][@placeholder="7,30"]')->length);

        $xFinal = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $final));
        $this->assertSame(0, $xFinal->query('//a[@id="tautan-susun-babak"]')->length);
        $this->assertSame(1, $xFinal->query('//details[@id="peserta"][@open]')->length);
    }

    /**
     * Seri, lintasan, kunci, dan jadwal babak seperti hasil Atur seri dan Jadwal.
     */
    private function bagiDanJadwalkan(int $babak): void
    {
        $this->db->table('babak')->where('id', $babak)->update([
            'jumlah_seri' => 1, 'seri_dikunci_pada' => '2026-12-08 10:00:00', 'tanggal' => '2026-12-09', 'jam_mulai' => '07:30:00', 'nomor_acara' => 101, 'lokasi' => 'Lintasan utama',
        ]);

        foreach (array_values($this->idHasil($babak)) as $i => $id) {
            $this->db->table('hasil')->where('id', $id)->update(['seri' => 1, 'lintasan' => $i + 1]);
        }
    }

    /**
     * @param list<int> $babak
     *
     * @return list<string> `data-peringatan` tombol Hapus tiap babak di halaman nomor
     */
    private function peringatanNomor(int $nomor, array $babak): array
    {
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $nomor));

        return array_map(static fn (int $id): string => (string) $xpath->query('//form[@data-hapus-babak="' . $id . '"]')->item(0)?->getAttribute('data-peringatan'), $babak);
    }

    /**
     * @return list<int> id atlet
     */
    private function tigaAtletLunas(): array
    {
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(), $this->atletPanel(), $this->atletPanel()]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        return $p['atlet'];
    }

    /**
     * @return array<int, int> id atlet => id hasil
     */
    private function idHasil(int $babak): array
    {
        $id = [];

        foreach ($this->db->table('hasil')->where('babak_id', $babak)->orderBy('atlet_id')->get()->getResultArray() as $h) {
            $id[(int) $h['atlet_id']] = (int) $h['id'];
        }

        return $id;
    }
}
