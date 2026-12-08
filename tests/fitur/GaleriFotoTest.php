<?php

use App\Libraries\Cadangan\CadanganLengkap;
use App\Libraries\Cadangan\SalinanR2;
use App\Libraries\Galeri\AlbumFoto;
use App\Libraries\Galeri\OlahFoto;
use App\Libraries\Galeri\PengaturanR2Galeri;
use App\Libraries\Galeri\PenyimpananGaleri;
use App\Libraries\Panel\PaketPendaftaran;
use App\Libraries\Panel\RiwayatAdmin;
use App\Models\GaleriFotoModel;
use App\Models\GaleriModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Album foto Galeri (F15-01, K267): admin mengunggah banyak foto ke satu
 * album lewat panel, foto disimpan sebagai WebP (besar dan kecil) di server
 * atau di Cloudflare R2, dan pengunjung melihatnya di penampil
 * `/galeri/<slug>`. R2 diganti sistem berkas di memori. Judul, keterangan,
 * dan foto karangan.
 *
 * @internal
 */
final class GaleriFotoTest extends UjiBasisData
{
    use KirimFormulir;
    use UnggahanSementara;

    private const ALAMAT = 'admin/pengaturan/galeri';

    private const DOMAIN = 'foto.contoh-karangan.id';

    private const FOLDER = 'produksi-karangan';

    private ?Filesystem $r2 = null;

    protected function tearDown(): void
    {
        PenyimpananGaleri::gantiUntukUji(PenyimpananGaleri::R2, null);
        PenyimpananGaleri::gantiPembacaUji(null);
        parent::tearDown();
    }

    // ---------- Membuat album dan mengunggah ----------

    public function testAdminMembuatAlbumFotoLaluMengunggah(): void
    {
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['jenis' => 'foto', 'judul' => 'Hari 1 – Lari & Lompat', 'keterangan' => 'Stadion karangan', 'aktif' => '1']);
        $album = model(GaleriModel::class)->first();

        $this->assertIsArray($album);
        $this->assertSame(GaleriModel::JENIS_FOTO, $album['jenis']);
        $this->assertSame('hari-1-lari-lompat', $album['slug']);
        $this->assertNull($album['tautan']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '/' . $album['id'] . '/foto');

        $halaman = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT . '/' . $album['id'] . '/foto'));
        $this->assertSame(1, $halaman->query('//form[@data-unggah-foto][@data-batas="' . OlahFoto::BATAS . '"]//input[@type="file"][@name="foto[]"][@multiple]')->length);
        $this->assertSame(1, $halaman->query('//*[@data-foto-kosong]')->length);

        // Dua foto sekaligus lewat formulir biasa (tanpa skrip).
        $this->siapkanFoto([
            ['miring.jpg', self::jpgBerorientasi(300, 200, 'RahasiaLokasiKarangan')],
            ['datar.png', self::png(640, 480)],
        ]);
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $album['id'] . '/foto/unggah');
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '/' . $album['id'] . '/foto#daftar-foto', '2 foto masuk ke album "Hari 1 – Lari & Lompat".');

        $foto = model(GaleriFotoModel::class)->untukAlbum((int) $album['id']);
        $this->assertSame(['miring.jpg', 'datar.png'], array_column($foto, 'nama_asli'));
        $this->assertSame([1, 2], array_map('intval', array_column($foto, 'urutan')));

        // Orientasi kamera diterapkan: 300 × 200 berputar 90° menjadi 200 × 300.
        $this->assertSame([200, 300], [(int) $foto[0]['lebar'], (int) $foto[0]['tinggi']]);

        foreach ($foto as $baris) {
            $this->assertSame(PenyimpananGaleri::LOKAL, $baris['penyimpanan']);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $baris['kunci']);

            foreach (PenyimpananGaleri::UKURAN as $ukuran => $sisi) {
                $jalur = $this->folderUnggahan . 'galeri/' . $baris['kunci'] . '-' . $ukuran . '.webp';
                $this->assertFileExists($jalur);
                $info = getimagesize($jalur);
                $this->assertNotFalse($info);
                $this->assertSame(IMAGETYPE_WEBP, $info[2]);
                $this->assertLessThanOrEqual($sisi, max($info[0], $info[1]));
                $isi = (string) file_get_contents($jalur);
                $this->assertStringNotContainsString('RahasiaLokasiKarangan', $isi, 'Data EXIF dibuang.');
                $this->assertStringNotContainsString('EXIF', $isi);
            }
        }

        $this->assertSame(
            ['Album "Hari 1 – Lari & Lompat": 2 foto diunggah ke server.'],
            array_column($this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::GALERI_UNGGAH)->get()->getResultArray(), 'ringkasan'),
            'Unggahan beruntun dicatat sebagai satu baris riwayat.',
        );
    }

    public function testUnggahLewatSkripMenjawabJson(): void
    {
        $id = $this->tambahAlbumFoto('Album skrip');

        $this->siapkanFoto([['satu.jpg', self::jpg(800, 600)]]);
        $hasil = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->kirimSebagaiAdmin(self::ALAMAT . '/' . $id . '/foto/unggah');
        $hasil->assertOK();
        $json = json_decode((string) $hasil->getJSON(), true);
        $this->assertCount(1, $json['berhasil']);
        $this->assertSame([], $json['gagal']);
        $this->assertSame(1, $json['jumlah']);

        $this->siapkanFoto([['catatan.txt', 'bukan foto']]);
        $hasil = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->kirimSebagaiAdmin(self::ALAMAT . '/' . $id . '/foto/unggah');
        $hasil->assertStatus(422);
        $json = json_decode((string) $hasil->getJSON(), true);
        $this->assertSame([], $json['berhasil']);
        $this->assertStringStartsWith('"catatan.txt" bukan foto', $json['gagal'][0]);
    }

    public function testFotoTerlaluBesarDanBukanFotoDitolakDenganNamaBerkas(): void
    {
        $id = $this->tambahAlbumFoto('Album penolakan');

        $this->siapkanFoto([
            ['besar sekali.jpg', self::jpg(10, 10) . str_repeat("\0", OlahFoto::BATAS)],
            ['dokumen.pdf', self::isiPdf()],
            ['terlalu besar php.jpg', '', UPLOAD_ERR_INI_SIZE],
            ['bagus.jpg', self::jpg(400, 300)],
        ]);
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id . '/foto/unggah');
        $pesan = (string) session('pesan_galat');

        $hasil->assertRedirect();
        $this->assertSame('1 foto masuk ke album "Album penolakan".', session('pesan_jendela')['isi'] ?? null);
        $this->assertStringStartsWith('3 foto tidak masuk.', $pesan);
        $this->assertStringContainsString('"besar sekali.jpg" berukuran', $pesan);
        $this->assertStringContainsString('lebih dari batas 2 MB per foto', $pesan);
        $this->assertStringContainsString('"dokumen.pdf" bukan foto', $pesan);
        $this->assertStringContainsString('"terlalu besar php.jpg" lebih dari 2 MB', $pesan);
        $this->assertSame(1, model(GaleriFotoModel::class)->jumlah($id));
        $this->assertCount(2, glob($this->folderUnggahan . 'galeri/*.webp') ?: [], 'Hanya foto yang diterima yang tersimpan.');
    }

    public function testFotoHanyaMasukKeAlbumFoto(): void
    {
        $tautan = (int) model(GaleriModel::class)->insert(['judul' => 'Album tautan', 'tautan' => 'https://www.instagram.com/p/karangan/']);

        $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $tautan . '/foto')->assertRedirectTo(site_url(self::ALAMAT));

        $this->siapkanFoto([['satu.jpg', self::jpg(400, 300)]]);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $tautan . '/foto/unggah')->assertRedirectTo(site_url(self::ALAMAT));
        $this->assertSame(0, $this->db->table('galeri_foto')->countAllResults());
    }

    public function testHalamanFotoHanyaUntukAdmin(): void
    {
        $id = $this->tambahAlbumFoto('Album rahasia');

        $this->assertBelumMasukDialihkan(self::ALAMAT . '/' . $id . '/foto');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/' . $id . '/foto/unggah', 'post');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/' . $id . '/foto/hapus', 'post');
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/penyimpanan', 'post');
        $this->assertTokenCsrfWajib(self::ALAMAT . '/' . $id . '/foto/simpan', ['keterangan' => []]);
    }

    // ---------- Alamat album ----------

    public function testAlamatAlbumUnikDanDiperiksa(): void
    {
        $this->kirimSebagaiAdmin(self::ALAMAT, ['jenis' => 'foto', 'judul' => 'Seri Kudus', 'aktif' => '1']);
        $this->kirimSebagaiAdmin(self::ALAMAT, ['jenis' => 'foto', 'judul' => 'Seri Kudus', 'aktif' => '1']);
        $this->assertSame(['seri-kudus', 'seri-kudus-2'], array_column($this->db->table('galeri')->orderBy('id')->get()->getResultArray(), 'slug'));

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['jenis' => 'foto', 'judul' => 'Lain', 'slug' => 'seri-kudus', 'aktif' => '1']);
        $this->assertIsianSalahDitampilkanUlang($hasil, ['slug']);
        $hasil->assertSee('Alamat /galeri/seri-kudus sudah dipakai album lain.');

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['jenis' => 'foto', 'judul' => 'Lain', 'slug' => 'Seri Kudus!', 'aktif' => '1']);
        $this->assertIsianSalahDitampilkanUlang($hasil, ['slug']);
        $this->assertSame(2, $this->db->table('galeri')->countAllResults());
    }

    // ---------- Halaman publik ----------

    public function testPenampilAlbumMenampilkanFotoAktifSaja(): void
    {
        setting('Galeri.tampil', true);
        $id   = $this->tambahAlbumFoto('Hari <b>dua</b>', ['keterangan' => 'Lari & lompat']);
        $satu = $this->unggahLangsung($id, 'a.jpg', self::jpg(1200, 800));
        $dua  = $this->unggahLangsung($id, 'b.jpg', self::jpg(800, 1200));
        $tiga = $this->unggahLangsung($id, 'c.jpg', self::jpg(600, 400));
        model(GaleriFotoModel::class)->update($satu, ['keterangan' => 'Start <script>lari</script>']);
        model(GaleriFotoModel::class)->update($tiga, ['aktif' => 0]);
        $this->tambahAlbumFoto('Album kosong');

        // Kartu di /galeri: album kosong tidak tampil.
        $daftar = $this->get('galeri');
        $daftar->assertOK();
        $xpath = $this->xpathDari($daftar);
        $kartu = $xpath->query('//li[@data-jenis-album="foto"]');
        $this->assertSame(1, $kartu->length);
        $tautan = $xpath->query('./a', $kartu->item(0))->item(0);
        $this->assertSame(site_url('galeri/hari-b-dua-b'), $tautan->getAttribute('href'));
        $this->assertFalse($tautan->hasAttribute('target'));
        $this->assertSame('2 foto', trim($xpath->query('.//*[@data-jumlah-foto]', $tautan)->item(0)->textContent));
        $this->assertStringContainsString('Lihat 2 foto', $tautan->textContent);

        // Penampil.
        $hasil = $this->get('galeri/hari-b-dua-b');
        $hasil->assertOK();
        $this->assertStringNotContainsString('<script>lari</script>', (string) $hasil->getBody());
        $this->assertStringNotContainsString('Hari <b>dua</b>', (string) $hasil->getBody());
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(2, $xpath->query('//*[@data-daftar-pratinjau]//a[@data-pratinjau]')->length, 'Foto tersembunyi tidak tampil.');
        $this->assertSame(1, $xpath->query('//a[@data-pratinjau="0"][@aria-current="true"]')->length);
        $this->assertSame('Start <script>lari</script>', trim($xpath->query('//*[@data-keterangan-foto]')->item(0)->textContent));
        $this->assertSame('Foto 1 dari 2', trim($xpath->query('//*[@data-nomor-foto]')->item(0)->textContent));
        $this->assertSame(site_url('galeri/hari-b-dua-b/' . $dua), $xpath->query('//a[@data-berikutnya]')->item(0)->getAttribute('href'));
        $this->assertSame(site_url('galeri/hari-b-dua-b/' . $satu . '/unduh'), $xpath->query('//a[@data-unduh-foto]')->item(0)->getAttribute('href'));
        $this->assertStringContainsString('/unggahan/galeri/', $xpath->query('//img[@data-foto-besar]')->item(0)->getAttribute('src'));

        $data = json_decode($xpath->query('//script[@id="data-galeri"]')->item(0)->textContent, true);
        $this->assertSame([$satu, $dua], array_column($data['foto'], 'id'));

        // Alamat ber-id foto membuka foto itu; foto tersembunyi kembali ke awal album.
        $kedua = $this->xpathDari($this->get('galeri/hari-b-dua-b/' . $dua));
        $this->assertSame(1, $kedua->query('//a[@data-pratinjau="1"][@aria-current="true"]')->length);
        $this->assertSame('Foto 2 dari 2', trim($kedua->query('//*[@data-nomor-foto]')->item(0)->textContent));
        $this->get('galeri/hari-b-dua-b/' . $tiga)->assertRedirectTo(site_url('galeri/hari-b-dua-b'));

        // Unduh.
        $unduh = $this->get('galeri/hari-b-dua-b/' . $dua . '/unduh');
        $unduh->assertOK();
        $unduh->assertHeader('Content-Type', 'image/webp');
        $unduh->assertHeader('Content-Disposition', 'attachment; filename="hari-b-dua-b-002.webp"');
        $this->assertSame('RIFF', substr((string) $unduh->response()->getBody(), 0, 4));

        foreach (['galeri/album-kosong', 'galeri/tidak-ada', 'galeri/hari-b-dua-b/' . $tiga . '/unduh'] as $alamat) {
            $this->assertHalamanTidakAda($alamat);
        }
    }

    public function testAlbumTersembunyiAtauSakelarMatiTidakBisaDibuka(): void
    {
        $id = $this->tambahAlbumFoto('Album uji');
        $this->unggahLangsung($id, 'a.jpg', self::jpg(400, 300));

        $this->assertHalamanTidakAda('galeri/album-uji', 'Sakelar Galeri bawaan mati.');

        setting('Galeri.tampil', true);
        $this->get('galeri/album-uji')->assertOK();

        model(GaleriModel::class)->update($id, ['aktif' => 0]);
        $this->assertHalamanTidakAda('galeri/album-uji');
        $this->assertSame(0, $this->xpathDari($this->get('galeri'))->query('//li[@data-jenis-album="foto"]')->length);
    }

    // ---------- Mengelola foto ----------

    public function testKeteranganUrutanSampulSembunyikanDanHapus(): void
    {
        $id   = $this->tambahAlbumFoto('Album kelola');
        $satu = $this->unggahLangsung($id, 'b.jpg', self::jpg(400, 300));
        $dua  = $this->unggahLangsung($id, 'a.jpg', self::jpg(400, 300));
        $tiga = $this->unggahLangsung($id, 'c.jpg', self::jpg(400, 300));
        $foto = self::ALAMAT . '/' . $id . '/foto';

        $hasil = $this->kirimSebagaiAdmin($foto . '/simpan', ['keterangan' => [$satu => '  Start lari  ', $dua => 'Lompat', 999 => 'Bukan milik album']]);
        $this->assertBerhasilDialihkan($hasil, $foto . '#daftar-foto', 'Keterangan 2 foto tersimpan.');
        $this->assertSame('Start lari', model(GaleriFotoModel::class)->find($satu)['keterangan']);

        $this->kirimSebagaiAdmin($foto . '/' . $tiga . '/naik');
        $this->assertSame([$satu, $tiga, $dua], $this->urutanFoto($id));

        $this->kirimSebagaiAdmin($foto . '/urutkan-nama');
        $this->assertSame([$dua, $satu, $tiga], $this->urutanFoto($id), 'a.jpg, b.jpg, c.jpg');

        $this->kirimSebagaiAdmin($foto . '/' . $tiga . '/sampul');
        $this->assertSame($tiga, (int) model(GaleriModel::class)->find($id)['sampul_foto']);

        $this->kirimSebagaiAdmin($foto . '/' . $dua . '/aktif');
        $this->assertSame(0, (int) model(GaleriFotoModel::class)->find($dua)['aktif']);

        // Hapus massal: baris dan kedua ukuran berkas hilang, sampul kembali ke foto pertama.
        $kunci = model(GaleriFotoModel::class)->find($tiga)['kunci'];
        $hasil = $this->kirimSebagaiAdmin($foto . '/hapus', ['pilih' => [$tiga, $satu]]);
        $hasil->assertRedirect();
        $this->assertSame([$dua], $this->urutanFoto($id));
        $this->assertNull(model(GaleriModel::class)->find($id)['sampul_foto']);
        $this->assertFileDoesNotExist($this->folderUnggahan . 'galeri/' . $kunci . '-besar.webp');
        $this->assertFileDoesNotExist($this->folderUnggahan . 'galeri/' . $kunci . '-kecil.webp');
        $this->assertCount(2, glob($this->folderUnggahan . 'galeri/*.webp') ?: []);
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::GALERI_HAPUS)->countAllResults());

        // Hapus album: semua foto dan berkasnya ikut terhapus.
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id . '/hapus')->assertRedirect();
        $this->assertNull(model(GaleriModel::class)->find($id));
        $this->assertSame(0, $this->db->table('galeri_foto')->countAllResults());
        $this->assertSame([], glob($this->folderUnggahan . 'galeri/*.webp') ?: []);
    }

    public function testRiwayatUnggahDigabungPerAlbumDanAdmin(): void
    {
        $riwayat = new RiwayatAdmin();
        $riwayat->catatGabung(RiwayatAdmin::GALERI_UNGGAH, 'Album "A": ', 1, ' foto diunggah ke server.');
        $riwayat->catatGabung(RiwayatAdmin::GALERI_UNGGAH, 'Album "A": ', 2, ' foto diunggah ke server.');
        $riwayat->catatGabung(RiwayatAdmin::GALERI_UNGGAH, 'Album "B": ', 1, ' foto diunggah ke server.');

        $this->db->table('riwayat_admin')->where('ringkasan', 'Album "A": 3 foto diunggah ke server.')
            ->update(['dibuat_pada' => date('Y-m-d H:i:s', time() - 3600)]);
        $riwayat->catatGabung(RiwayatAdmin::GALERI_UNGGAH, 'Album "A": ', 1, ' foto diunggah ke server.');

        $this->assertSame(
            ['Album "A": 3 foto diunggah ke server.', 'Album "B": 1 foto diunggah ke server.', 'Album "A": 1 foto diunggah ke server.'],
            array_column($this->db->table('riwayat_admin')->orderBy('id')->get()->getResultArray(), 'ringkasan'),
        );
    }

    // ---------- Cloudflare R2 ----------

    public function testPenyimpananR2DiaturDanFotoMasukKeBucket(): void
    {
        // Tanpa kunci akses Cadangan, bucket galeri belum bisa diatur.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/penyimpanan', ['bucket' => 'foto-panitia', 'domain' => self::DOMAIN, 'folder' => self::FOLDER]);
        $hasil->assertOK();
        $hasil->assertSee('Atur dulu Salinan ke Cloudflare R2 di Pengaturan &gt; Cadangan. Foto Galeri');
        $this->assertSame('foto-panitia', $this->xpathDari($hasil)->query('//input[@id="galeri-bucket"]')->item(0)?->getAttribute('value'), 'Isian ditampilkan ulang.');
        $this->assertNull(PengaturanR2Galeri::pengaturan());

        $this->aturKunciCadangan();
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/penyimpanan', ['bucket' => 'foto-panitia', 'domain' => 'https://' . self::DOMAIN . '/', 'folder' => self::FOLDER]);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '#penyimpanan-foto');
        $this->assertSame(['bucket' => 'foto-panitia', 'domain' => self::DOMAIN, 'folder' => self::FOLDER], array_intersect_key((array) PengaturanR2Galeri::pengaturan(), array_flip(['bucket', 'domain', 'folder'])));
        $this->assertSame(PenyimpananGaleri::R2, PenyimpananGaleri::aktif());
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::GALERI_R2)->countAllResults());

        // Unggah: objek WebP di folder server ini, alamat publik dari domain foto.
        setting('Galeri.tampil', true);
        $id = $this->tambahAlbumFoto('Album awan');
        $this->siapkanFoto([['awan.jpg', self::jpg(900, 600)]]);
        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id . '/foto/unggah')->assertRedirect();

        $baris = model(GaleriFotoModel::class)->untukAlbum($id)[0];
        $this->assertSame(PenyimpananGaleri::R2, $baris['penyimpanan']);
        $this->assertMatchesRegularExpression('#^' . self::FOLDER . '/galeri/[0-9a-f]{32}$#', $baris['kunci']);
        $this->assertTrue($this->r2->fileExists($baris['kunci'] . '-besar.webp'));
        $this->assertTrue($this->r2->fileExists($baris['kunci'] . '-kecil.webp'));
        $this->assertSame('image/webp', $this->r2->mimeType($baris['kunci'] . '-besar.webp'));
        $this->assertSame([], glob($this->folderUnggahan . 'galeri/*') ?: [], 'Tidak ada salinan di server.');
        $this->assertSame(['Album "Album awan": 1 foto diunggah ke Cloudflare R2.'], array_column($this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::GALERI_UNGGAH)->get()->getResultArray(), 'ringkasan'));

        $halaman = $this->get('galeri/album-awan');
        $halaman->assertOK();
        $this->assertSame('https://' . self::DOMAIN . '/' . $baris['kunci'] . '-besar.webp', $this->xpathDari($halaman)->query('//img[@data-foto-besar]')->item(0)->getAttribute('src'));
        $jawaban = $halaman->response();
        $jawaban->getCSP()->finalize($jawaban);
        $this->assertMatchesRegularExpression('#img-src [^;]*https://' . preg_quote(self::DOMAIN, '#') . '#', $jawaban->getHeaderLine('Content-Security-Policy'), 'Domain foto diizinkan untuk gambar.');

        $unduh = $this->get('galeri/album-awan/' . $baris['id'] . '/unduh');
        $unduh->assertOK();
        $this->assertSame($this->r2->read($baris['kunci'] . '-besar.webp'), (string) $unduh->response()->getBody());

        // Foto dari folder server lain (misalnya produksi yang dimuat ke staging) tidak ikut terhapus di bucket.
        $asing = 'server-lain/galeri/' . str_repeat('a', 32);
        $this->r2->write($asing . '-besar.webp', 'x');
        $this->db->table('galeri_foto')->insert(['galeri_id' => $id, 'penyimpanan' => 'r2', 'kunci' => $asing, 'nama_asli' => 'asing.jpg', 'lebar' => 10, 'tinggi' => 10, 'ukuran' => 1, 'keterangan' => '', 'urutan' => 9, 'aktif' => 1]);

        $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id . '/hapus')->assertRedirect();
        $this->assertFalse($this->r2->fileExists($baris['kunci'] . '-besar.webp'));
        $this->assertFalse($this->r2->fileExists($baris['kunci'] . '-kecil.webp'));
        $this->assertTrue($this->r2->fileExists($asing . '-besar.webp'));
    }

    public function testDomainYangBelumAktifTetapDisimpanDenganPeringatan(): void
    {
        $this->aturKunciCadangan(static fn (): ?string => null);

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/penyimpanan', ['bucket' => 'foto-panitia', 'domain' => self::DOMAIN, 'folder' => '']);
        $hasil->assertRedirect();
        $this->assertStringContainsString('berkas uji belum terbaca dari https://' . self::DOMAIN, (string) session('pesan_galat'));
        $this->assertSame(SalinanR2::folderBawaan(), PengaturanR2Galeri::pengaturan()['folder'] ?? null);
    }

    public function testIsianPenyimpananR2Diperiksa(): void
    {
        $this->aturKunciCadangan();

        foreach ([
            ['bucket' => 'Foto Panitia', 'domain' => self::DOMAIN],
            ['bucket' => 'foto-panitia', 'domain' => 'abc.r2.cloudflarestorage.com'],
            ['bucket' => 'foto-panitia', 'domain' => 'bukan domain'],
        ] as $isian) {
            $hasil = $this->kirimSebagaiAdmin(self::ALAMAT . '/penyimpanan', $isian + ['folder' => '']);
            $hasil->assertOK();
            $this->assertNull(PengaturanR2Galeri::pengaturan(), (string) json_encode($isian));
        }

        $this->assertSame([], $this->r2->listContents('', true)->toArray(), 'Isian salah tidak mencoba menulis ke bucket.');
    }

    public function testBerhentiMemakaiR2KembaliKeServer(): void
    {
        $this->aturKunciCadangan();
        $this->kirimSebagaiAdmin(self::ALAMAT . '/penyimpanan', ['bucket' => 'foto-panitia', 'domain' => self::DOMAIN, 'folder' => self::FOLDER]);
        $this->assertSame(PenyimpananGaleri::R2, PenyimpananGaleri::aktif());

        $this->kirimSebagaiAdmin(self::ALAMAT . '/penyimpanan/hapus')->assertRedirect();
        $this->assertNull(PengaturanR2Galeri::pengaturan());
        $this->assertSame(PenyimpananGaleri::LOKAL, PenyimpananGaleri::aktif());
    }

    // ---------- Cadangan dan paket pendaftaran ----------

    public function testPengaturanR2GaleriTidakIkutCadangan(): void
    {
        $this->assertContains(PengaturanR2Galeri::TABEL, CadanganLengkap::TABEL_DILEWATI);
        $this->assertNotContains('galeri_foto', CadanganLengkap::TABEL_DILEWATI);

        // Foto yang disimpan di server ikut cadangan lengkap seperti unggahan lain.
        foreach (array_keys(PenyimpananGaleri::UKURAN) as $ukuran) {
            $this->assertTrue(CadanganLengkap::namaBerkasSah(PenyimpananGaleri::namaBerkas(str_repeat('f', 32), $ukuran)));
        }
    }

    public function testPaketPendaftaranTidakMenyentuhAlbumFoto(): void
    {
        $foto = $this->tambahAlbumFoto('Album lomba');
        $this->unggahLangsung($foto, 'a.jpg', self::jpg(400, 300));
        model(GaleriModel::class)->insert(['judul' => 'Seri lama', 'tautan' => 'https://www.instagram.com/p/karangan/']);

        $zip = tempnam(sys_get_temp_dir(), 'galeri') . '.zip';

        try {
            (new PaketPendaftaran())->ekspor($zip);
            $arsip = new ZipArchive();
            $this->assertTrue($arsip->open($zip));
            $isi = json_decode((string) $arsip->getFromName('data.json'), true);
            $arsip->close();

            if (is_array($isi)) {
                $this->assertSame(['Seri lama'], array_column($isi['galeri'], 'judul'), 'Hanya album tautan yang ikut paket.');
            }

            $this->db->table('galeri')->where('jenis', GaleriModel::JENIS_TAUTAN)->update(['judul' => 'Diubah']);
            (new PaketPendaftaran())->impor($zip);
        } finally {
            @unlink($zip);
        }

        $this->assertSame(['Album lomba', 'Seri lama'], array_column($this->db->table('galeri')->orderBy('judul')->get()->getResultArray(), 'judul'));
        $this->assertSame($foto, (int) $this->db->table('galeri')->where('jenis', GaleriModel::JENIS_FOTO)->get()->getRow()->id);
        $this->assertSame(1, model(GaleriFotoModel::class)->jumlah($foto));
    }

    // ---------- Pembantu ----------

    /**
     * @param array<string, mixed> $data
     */
    private function tambahAlbumFoto(string $judul, array $data = []): int
    {
        return (int) model(GaleriModel::class)->insert($data + [
            'jenis'      => GaleriModel::JENIS_FOTO,
            'judul'      => $judul,
            'slug'       => GaleriModel::slugDari($judul),
            'keterangan' => '',
            'urutan'     => 1,
            'aktif'      => 1,
        ]);
    }

    private function unggahLangsung(int $albumId, string $nama, string $isi): int
    {
        $jalur = tempnam(sys_get_temp_dir(), 'milklife-foto-');
        file_put_contents($jalur, $isi);

        try {
            return (new AlbumFoto())->unggah($albumId, $jalur, $nama)['id'];
        } finally {
            @unlink($jalur);
        }
    }

    /**
     * Seolah-olah admin memilih beberapa berkas di kotak `foto[]`.
     *
     * @param list<array{0: string, 1: string, 2?: int}> $daftar nama, isi, kode galat
     */
    private function siapkanFoto(array $daftar): void
    {
        $berkas = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];

        foreach ($daftar as $satu) {
            $galat = $satu[2] ?? UPLOAD_ERR_OK;
            $this->siapkanBerkas('sementara', $satu[0], $satu[1], $galat);
            $sementara = service('superglobals')->getFilesArray()['sementara'];

            foreach (array_keys($berkas) as $kunci) {
                $berkas[$kunci][] = $sementara[$kunci];
            }
        }

        service('superglobals')->setFilesArray(['foto' => $berkas]);
    }

    /**
     * Kunci akses Cadangan tersimpan dan bucket R2 diganti sistem berkas di
     * memori. Pembaca domain publik bawaan membaca bucket itu (domain aktif).
     *
     * @param (callable(string): ?string)|null $pembaca
     */
    private function aturKunciCadangan(?callable $pembaca = null): void
    {
        $this->db->table(SalinanR2::TABEL)->insert([
            'id'          => 1,
            'id_akun'     => str_repeat('ab', 16),
            'bucket'      => 'cadangan-panitia',
            'kunci_id'    => str_repeat('0', 32),
            'rahasia'     => 'tertutup-karangan',
            'folder'      => self::FOLDER,
            'diubah_pada' => date('Y-m-d H:i:s'),
        ]);

        $this->r2 = new Filesystem(new InMemoryFilesystemAdapter());
        PenyimpananGaleri::gantiUntukUji(PenyimpananGaleri::R2, $this->r2);

        $r2 = $this->r2;
        PenyimpananGaleri::gantiPembacaUji($pembaca ?? static function (string $url) use ($r2): ?string {
            $kunci = substr($url, strlen('https://' . self::DOMAIN . '/'));

            return $r2->fileExists($kunci) ? $r2->read($kunci) : null;
        });
    }

    /**
     * @return list<int>
     */
    private function urutanFoto(int $albumId): array
    {
        return array_map(static fn (array $b): int => (int) $b['id'], model(GaleriFotoModel::class)->untukAlbum($albumId));
    }

    private function assertHalamanTidakAda(string $alamat, string $pesan = ''): void
    {
        try {
            $this->get($alamat);
            $this->fail('Halaman ' . $alamat . ' seharusnya 404. ' . $pesan);
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    private static function jpg(int $lebar, int $tinggi): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 232, 95, 49));
        imagefilledrectangle($gambar, 0, 0, intdiv($lebar, 3), intdiv($tinggi, 3), imagecolorallocate($gambar, 0, 40, 120));
        ob_start();
        imagejpeg($gambar, null, 85);

        return (string) ob_get_clean();
    }

    private static function png(int $lebar, int $tinggi): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 20, 120, 60));
        ob_start();
        imagepng($gambar);

        return (string) ob_get_clean();
    }

    /**
     * JPG dengan blok EXIF: orientasi 6 (putar 90° searah jarum jam) dan
     * teks penanda yang tidak boleh ikut ke foto hasil.
     */
    private static function jpgBerorientasi(int $lebar, int $tinggi, string $penanda): string
    {
        $tiff = 'II' . pack('v', 42) . pack('V', 8)
            . pack('v', 2)
            . pack('vvVvv', 0x0112, 3, 1, 6, 0)
            . pack('vvVV', 0x010E, 2, strlen($penanda) + 1, 8 + 2 + 24 + 4)
            . pack('V', 0)
            . $penanda . "\0";
        $app1 = "Exif\0\0" . $tiff;
        $jpg  = self::jpg($lebar, $tinggi);

        return substr($jpg, 0, 2) . "\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1 . substr($jpg, 2);
    }
}
