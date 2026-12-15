<?php

use App\Libraries\Panel\TahapBerikutnya;
use App\Models\LangkahDasborModel;
use CodeIgniter\I18n\Time;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Tahap berikutnya di dasbor admin diatur dari panel (F16-07, K323): isi
 * awal langkah lama, coret otomatis karena data dan karena tanggal lewat,
 * timpa Selesai/Belum, tombol Tandai selesai/Batalkan di dasbor, dan
 * Pengaturan > Tahap dasbor (tambah, ubah, hapus, urutkan, hanya admin).
 * Judul dan tempat karangan.
 *
 * @internal
 */
final class TahapBerikutnyaDasborTest extends UjiBasisData
{
    use KirimFormulir;

    private const ALAMAT = 'admin/pengaturan/tahap-dasbor';

    protected function setUp(): void
    {
        parent::setUp();
        Time::setTestNow('2026-12-09 10:00:00', 'Asia/Jakarta');
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        parent::tearDown();
    }

    public function testIsiAwalLangkahLamaSekaliSaja(): void
    {
        setting('Acara.tanggal_mulai', '2026-12-12');
        setting('Acara.tanggal_selesai', '2026-12-13');
        $this->db->table('jadwal')->insertBatch([
            ['judul' => 'Technical Meeting Karangan', 'waktu' => '2026-12-05 09:00:00', 'tempat' => 'Aula Karangan', 'urutan' => 1],
            ['judul' => 'Pengambilan BIB Karangan', 'waktu' => '2026-12-10 00:00:00', 'tempat' => '', 'urutan' => 2],
        ]);

        $model = model(LangkahDasborModel::class);
        $baris = $model->semua();

        $this->assertSame(array_keys(TahapBerikutnya::PEMICU), array_column($baris, 'pemicu'));
        $this->assertSame(array_column(TahapBerikutnya::PEMICU, 'judul'), array_column($baris, 'judul'));
        $this->assertSame(['otomatis'], array_values(array_unique(array_column($baris, 'keadaan'))));
        $perKunci = array_column($baris, null, 'pemicu');
        $this->assertSame(['2026-12-05', 'Pukul 09.00, Aula Karangan.'], [$perKunci['teknik']['tanggal'], $perKunci['teknik']['keterangan']]);
        $this->assertSame(['2026-12-10', ''], [$perKunci['daftar_ulang']['tanggal'], $perKunci['daftar_ulang']['keterangan']]);
        $this->assertSame('2026-12-13', $perKunci['hasil']['tanggal'], 'Hasil bertanggal hari lomba terakhir.');
        $this->assertNull($perKunci['bukti']['tanggal']);
        $this->assertSame('admin/pendaftaran?bukti=baru', $perKunci['bukti']['tautan']);
        $this->assertNotNull($perKunci['bukti']['dibuat_pada']);

        // Dibaca lagi tidak menambah; setelah semua dihapus, isi awal tidak kembali.
        $this->assertCount(count(TahapBerikutnya::PEMICU), $model->semua());
        $model->where('id >', 0)->delete();
        $this->assertSame([], $model->semua());
    }

    public function testKartuDasborCoretOtomatisDanTimpaKeadaan(): void
    {
        setting('Pendaftaran.akhir', '2026-01-02 00:00:00');
        $model = model(LangkahDasborModel::class);
        $model->isiAwalBilaPerlu();
        $id = array_column($model->semua(), 'id', 'pemicu');
        // Teknik kemarin (lewat), daftar ulang hari ini, juri lewat tetapi Belum, klasemen Selesai manual.
        $model->update($id['teknik'], ['tanggal' => '2026-12-08']);
        $model->update($id['daftar_ulang'], ['tanggal' => '2026-12-09']);
        $model->update($id['juri'], ['tanggal' => '2026-12-01', 'keadaan' => 'belum']);
        $model->update($id['klasemen'], ['keadaan' => 'selesai']);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        $kartu = '//section[@id="tahap-berikutnya"]';

        $selesai = array_map(static fn (DOMElement $li): string => $li->getAttribute('data-langkah'), iterator_to_array($xpath->query($kartu . '//li[@data-selesai]')));
        // Bukti: tidak ada bukti baru (data); teknik: tanggal lewat; klasemen: Selesai.
        $this->assertSame(['bukti', 'teknik', 'klasemen'], $selesai);

        // Selesai dicoret, hijau pudar, bercentang, dengan tombol Batalkan.
        $teknik = $kartu . '//li[@data-langkah="teknik"]';
        $this->assertStringContainsString('line-through', $xpath->query($teknik . '//h3')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('bg-green-50', $xpath->query($teknik)->item(0)->getAttribute('class'));
        $this->assertSame(1, $xpath->query($teknik . '//*[name()="use"][contains(@href, "#circle-check")]')->length);
        $this->assertSame(site_url('admin/dasbor/langkah/' . $id['teknik'] . '/batal'), $xpath->query($teknik . '//form[@data-tombol-langkah]')->item(0)->getAttribute('action'));

        // Hari ini belum lewat; Belum yang lewat berlencana oranye; yang belum selesai bertombol Tandai selesai.
        $this->assertSame('Hari ini', trim($xpath->query($kartu . '//li[@data-langkah="daftar_ulang"]//*[@data-jarak]')->item(0)->textContent));
        $this->assertSame(1, $xpath->query($kartu . '//li[@data-langkah="juri"]//*[@data-terlambat][@data-lencana="oranye"]')->length);
        $this->assertSame(0, $xpath->query($kartu . '//li[@data-langkah!="juri"]//*[@data-terlambat]')->length);
        $this->assertSame(site_url('admin/dasbor/langkah/' . $id['juri'] . '/selesai'), $xpath->query($kartu . '//li[@data-langkah="juri"]//form[@data-tombol-langkah]')->item(0)->getAttribute('action'));

        $this->assertSame(site_url(self::ALAMAT), $xpath->query($kartu . '//a[@data-atur-langkah]')->item(0)?->getAttribute('href'));
        $this->assertStringContainsString('3 dari ' . count(TahapBerikutnya::PEMICU) . ' langkah selesai.', $xpath->query($kartu . '//*[@data-ringkas-langkah]')->item(0)->textContent);
    }

    public function testTandaiSelesaiDanBatalkanDariDasbor(): void
    {
        setting('Pendaftaran.akhir', '2026-01-02 00:00:00');
        $model = model(LangkahDasborModel::class);
        $model->isiAwalBilaPerlu();
        $id = array_column($model->semua(), 'id', 'pemicu');
        $model->update($id['teknik'], ['tanggal' => '2026-12-08']);

        // Juri: Tandai selesai, lalu Batalkan kembali ke Otomatis.
        $hasil = $this->kirimSebagaiAdmin('admin/dasbor/langkah/' . $id['juri'] . '/selesai');
        $hasil->assertRedirectTo(site_url('admin/dasbor') . '#tahap-berikutnya');
        $hasil->assertSessionHas('pesan_sukses', 'Langkah "Siapkan lembar juri" ditandai selesai.');
        $this->assertSame('selesai', $model->find($id['juri'])['keadaan']);

        $this->kirimSebagaiAdmin('admin/dasbor/langkah/' . $id['juri'] . '/batal')->assertSessionHas('pesan_sukses', 'Tanda selesai langkah "Siapkan lembar juri" dibatalkan.');
        $this->assertSame('otomatis', $model->find($id['juri'])['keadaan']);

        // Teknik selesai karena tanggal lewat: Batalkan menjadi Belum supaya coretannya hilang.
        $this->kirimSebagaiAdmin('admin/dasbor/langkah/' . $id['teknik'] . '/batal');
        $this->assertSame('belum', $model->find($id['teknik'])['keadaan']);
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        $this->assertSame(0, $xpath->query('//li[@data-langkah="teknik"][@data-selesai]')->length);

        // Langkah yang tidak ada.
        $this->kirimSebagaiAdmin('admin/dasbor/langkah/9999/selesai')->assertSessionHas('pesan_galat');
        $this->assertTokenCsrfWajib('admin/dasbor/langkah/' . $id['juri'] . '/selesai');
    }

    public function testKartuSebelumTutupHanyaBilaDiisiManual(): void
    {
        // Pendaftaran belum dibuka (tanpa jadwal), jadi belum ditutup.
        $kartu = '//section[@id="tahap-berikutnya"]';

        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'))->query($kartu)->length, 'Isi awal saja: kartu menunggu pendaftaran ditutup.');

        $this->kirimSebagaiAdmin(self::ALAMAT, self::isian(['judul' => 'Kirim undangan karangan']));

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/dasbor'));
        $this->assertSame(1, $xpath->query($kartu)->length);
        $this->assertSame(1, $xpath->query($kartu . '//li[starts-with(@data-langkah, "langkah-")]//h3[normalize-space()="Kirim undangan karangan"]')->length);
    }

    public function testTambahUbahUrutkanHapusDiPengaturan(): void
    {
        $model = model(LangkahDasborModel::class);
        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);
        $hasil->assertOK();
        $jumlahAwal = count(TahapBerikutnya::PEMICU);
        $this->assertSame($jumlahAwal, $this->xpathDari($hasil)->query('//li[@data-butir-langkah]')->length, 'Isi awal tampil di halaman pengaturan.');

        // Tambah: masuk di urutan terakhir.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, self::isian(['judul' => 'Rapat panitia karangan', 'tanggal' => '2026-12-11', 'tautan' => '/admin/sekolah', 'keadaan' => 'belum']));
        $baru  = $model->orderBy('id', 'DESC')->first();
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '#langkah-' . $baru['id'], 'Langkah "Rapat panitia karangan" ditambahkan di urutan terakhir.');
        $this->assertSame(['2026-12-11', 'admin/sekolah', null, 'belum', $jumlahAwal + 1], [$baru['tanggal'], $baru['tautan'], $baru['pemicu'], $baru['keadaan'], (int) $baru['urutan']]);

        // Isian salah ditampilkan ulang.
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, self::isian(['judul' => '', 'tautan' => 'https://contoh.example'])), ['judul', 'tautan']);

        // Ubah.
        $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $baru['id'] . '/ubah')->assertSee('Rapat panitia karangan');
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $baru['id'], self::isian(['judul' => 'Rapat akhir karangan', 'pemicu' => 'hasil', 'keadaan' => 'otomatis']));
        $this->assertSame(['Rapat akhir karangan', 'hasil', 'otomatis', null], [$model->find($baru['id'])['judul'], $model->find($baru['id'])['pemicu'], $model->find($baru['id'])['keadaan'], $model->find($baru['id'])['tanggal']]);

        // Naik satu tempat, lalu turun lagi; yang paling bawah tidak bisa turun.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $baru['id'] . '/naik');
        $this->assertSame($jumlahAwal - 1, array_search((int) $baru['id'], array_map('intval', array_column($model->semua(), 'id')), true));
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $baru['id'] . '/turun');
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $baru['id'] . '/turun'), self::ALAMAT . '#langkah-' . $baru['id'], 'Langkah ini sudah paling bawah.');

        // Hapus dengan konfirmasi.
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT))->query('//li[@id="langkah-' . $baru['id'] . '"]//form[@data-konfirmasi][contains(@action, "/hapus")]')->length);
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $baru['id'] . '/hapus'), self::ALAMAT, 'Langkah "Rapat akhir karangan" sudah dihapus.');
        $this->assertNull($model->find($baru['id']));
        $this->assertCount($jumlahAwal, $model->semua());
    }

    public function testTujuanLangkahBerlabelMenurutMenu(): void
    {
        $model = model(LangkahDasborModel::class);

        // Daftar berlabel menurut menu, dengan Tanpa tautan dan Jalur lain.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame('BIB › Urutkan BIB', trim($xpath->query('//select[@name="tujuan"]//option[@value="admin/atlet/nomor-dada"]')->item(0)->textContent));
        $this->assertSame(1, $xpath->query('//select[@name="tujuan"]/option[@value=""][@selected]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="tujuan"]/option[@value="lain"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-jalur-lain][@hidden]//input[@name="tautan"]')->length, 'Isian jalur tersembunyi selama Jalur lain tidak dipilih.');

        // Daftar langkah menulis label tujuan, bukan jalur mentah (isi awal: Urutkan BIB).
        $this->assertSame(1, $xpath->query('//*[@data-tujuan-langkah="admin/atlet/nomor-dada"][contains(., "Tujuan: BIB › Urutkan BIB")]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-tujuan-langkah="admin/pendaftaran?bukti=baru"][contains(., "Tujuan: Pendaftaran › Semua")]')->length);

        // Pilihan berlabel menggantikan jalur yang diketik.
        $this->kirimSebagaiAdmin(self::ALAMAT, self::isian(['judul' => 'Urutkan BIB karangan', 'tujuan' => 'admin/atlet/nomor-dada', 'tautan' => 'admin/sekolah']));
        $pilih = $model->orderBy('id', 'DESC')->first();
        $this->assertSame('admin/atlet/nomor-dada', $pilih['tautan']);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/' . $pilih['id'] . '/ubah'))->query('//option[@value="admin/atlet/nomor-dada"][@selected]')->length);

        // Tanpa tautan mengosongkan tautan.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $pilih['id'], self::isian(['judul' => 'Urutkan BIB karangan', 'tujuan' => '', 'tautan' => 'admin/sekolah']));
        $this->assertNull($model->find($pilih['id'])['tautan']);

        // Jalur lain: jalur diketik tetap boleh, dan data lama di luar menu terbaca sebagai Jalur lain.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $pilih['id'], self::isian(['judul' => 'Urutkan BIB karangan', 'tujuan' => 'lain', 'tautan' => 'admin/sekolah?cari=karangan']));
        $this->assertSame('admin/sekolah?cari=karangan', $model->find($pilih['id'])['tautan']);
        $ubah = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/' . $pilih['id'] . '/ubah'));
        $this->assertSame(1, $ubah->query('//option[@value="lain"][@selected]')->length);
        $this->assertSame(1, $ubah->query('//*[@data-jalur-lain][not(@hidden)]//input[@name="tautan"][@value="admin/sekolah?cari=karangan"]')->length);

        // Jalur lain yang ditolak ditampilkan ulang di isian jalur.
        $salah = $this->xpathDari($this->kirimSebagaiAdmin(self::ALAMAT, self::isian(['tujuan' => 'lain', 'tautan' => 'https://contoh.example'])));
        $this->assertSame(1, $salah->query('//option[@value="lain"][@selected]')->length);
        $this->assertSame(1, $salah->query('//*[@data-jalur-lain][not(@hidden)]//input[@name="tautan"][@aria-invalid="true"]')->length);
    }

    public function testHanyaAkunAdmin(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);
        $this->bukaSebagaiAdmin(self::ALAMAT, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
        $this->kirimSebagaiAdmin(self::ALAMAT, self::isian(['judul' => 'Dari juri']), UjiHalaman::SESI_JURI)->assertStatus(403);
        $this->kirimSebagaiAdmin('admin/dasbor/langkah/1/selesai', [], UjiHalaman::SESI_WASIT)->assertStatus(403);
        $this->assertSame(0, $this->db->table('langkah_dasbor')->where('judul', 'Dari juri')->countAllResults());
    }

    /**
     * @param array<string, string> $ubah
     *
     * @return array<string, string>
     */
    private static function isian(array $ubah = []): array
    {
        return $ubah + ['judul' => 'Langkah karangan', 'keterangan' => '', 'tanggal' => '', 'tautan' => '', 'pemicu' => '', 'keadaan' => 'otomatis'];
    }
}
