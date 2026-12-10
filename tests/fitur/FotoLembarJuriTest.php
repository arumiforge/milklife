<?php

use App\Libraries\Cadangan\CadanganLengkap;
use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Foto lembar juri per heat (F13-02, K223): juri mengunggah beberapa foto per
 * heat (dikecilkan ke 2000 piksel, dengan gambar kecil), foto hanya disajikan
 * lewat pengendali untuk akun panel, juri hanya mengubah foto unggahannya
 * sendiri, wasit mengunggah foto lembar hasil lewat Isian wasit dan hanya
 * mengubah fotonya sendiri (F17-45, K373), unggah dan hapus tercatat di riwayat, dan
 * berkas babak yang dihapus dibersihkan. Gambar buatan GD, bukan foto orang.
 *
 * @internal
 */
final class FotoLembarJuriTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private string $folder = '';

    /**
     * @var list<string>
     */
    private array $sumber = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Services::resetSingle('throttler');

        $this->folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'milklife-lembar-juri-' . bin2hex(random_bytes(6));
        mkdir($this->folder, 0777, true);
        FotoLembarJuri::gantiFolderDasar($this->folder);
        service('superglobals')->setFilesArray([]);
    }

    protected function tearDown(): void
    {
        FotoLembarJuri::gantiFolderDasar(null);
        service('superglobals')->setFilesArray([]);

        foreach ($this->sumber as $berkas) {
            @unlink($berkas);
        }

        // Folder kosong (setUp gagal sebelum mengisinya) berarti folder kerja: jangan hapus apa pun.
        if ($this->folder !== '') {
            helper('filesystem');
            delete_files($this->folder, true);
            @rmdir($this->folder);
        }
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testJuriMengunggahBeberapaFotoPerHeat(): void
    {
        $babak = $this->babak(4, 2);

        $this->pilihFoto([['seri2.jpg', self::gambarPanel(3000, 2250, 'jpg')], ['seri2b.png', self::gambarPanel(600, 800)]]);
        $hasil = $this->kirimSebagaiAdmin('admin/juri/babak/' . $babak . '/foto', ['seri' => '2'], UjiHalaman::SESI_JURI);
        $this->assertBerhasilDialihkan($hasil, 'admin/juri/babak/' . $babak . '?seri=2#seri-2', '2 foto tersimpan di Heat 2.');

        $foto = $this->db->table('foto_lembar_juri')->where('babak_id', $babak)->orderBy('id')->get()->getResultArray();
        $this->assertCount(2, $foto);
        $this->assertSame(['2', '2', 'Juri Uji'], [(string) $foto[0]['seri'], (string) $foto[0]['admin_id'], $foto[0]['nama_pengunggah']]);
        // Foto ponsel besar dikecilkan ke 2000 piksel; yang kecil tetap.
        $this->assertSame([2000, 1500], [(int) $foto[0]['lebar'], (int) $foto[0]['tinggi']]);
        $this->assertSame([600, 800], [(int) $foto[1]['lebar'], (int) $foto[1]['tinggi']]);

        $berkas = new FotoLembarJuri();

        foreach ($foto as $f) {
            $this->assertMatchesRegularExpression('#^lembar-juri/[0-9a-f]{32}\.jpg$#', $f['berkas']);
            $this->assertSame(IMAGETYPE_JPEG, getimagesize($berkas->jalurPenuh($f['berkas']))[2]);
            $this->assertLessThanOrEqual(FotoLembarJuri::BATAS_SIMPAN, filesize($berkas->jalurPenuh($f['berkas'])));
            $this->assertLessThanOrEqual(FotoLembarJuri::SISI_KECIL, max(array_slice(getimagesize($berkas->jalurPenuh($f['berkas'], true)), 0, 2)));
        }

        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UNGGAH_FOTO_JURI)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame([RiwayatAdmin::TANPA_ID, 'Juri Uji'], [$riwayat[0]['id_pendaftaran'], $riwayat[0]['nama_admin']]);
        $this->assertStringContainsString('2 foto lembar juri diunggah', $riwayat[0]['ringkasan']);
        $this->assertStringContainsString('Heat 2', $riwayat[0]['ringkasan']);

        // Halaman juri: dua gambar kecil di Seri 2 dengan Ganti dan Hapus; jumlah foto di daftar babak.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $babak . '?seri=2', UjiHalaman::SESI_JURI));
        $this->assertSame(2, $x->query('//details[@id="seri-2"][@open]//a[@data-foto-juri][@data-galeri="seri-2"]/img[contains(@src, "?ukuran=kecil")]')->length);
        $this->assertSame(2, $x->query('//details[@id="seri-2"]//form[contains(@action, "/hapus")][@data-konfirmasi]')->length);
        $this->assertSame(1, $x->query('//details[@id="seri-1"]//*[@data-foto-kosong]')->length);
        $this->assertSame(0, $x->query('//script[not(@src)] | //*[@style]')->length);
        $daftar = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri', UjiHalaman::SESI_JURI));
        $this->assertSame(1, $daftar->query('//a[@data-babak-juri="' . $babak . '"]//*[@data-jumlah-foto="2"]')->length);
    }

    public function testUnggahanSalahDitolak(): void
    {
        $babak = $this->babak(2, 1);

        // Bukan foto.
        $this->pilihFoto([['lembar.pdf', "%PDF-1.4\n%%EOF\n"]]);
        $hasil = $this->kirimSebagaiAdmin('admin/juri/babak/' . $babak . '/foto', ['seri' => '1'], UjiHalaman::SESI_JURI);
        $this->assertGagalDialihkan($hasil, 'admin/juri/babak/' . $babak . '?seri=1#seri-1');
        $this->assertStringContainsString('lembar.pdf', $_SESSION['pesan_galat']);
        $this->assertStringContainsString('bukan foto', $_SESSION['pesan_galat']);

        // Tanpa foto.
        service('superglobals')->setFilesArray([]);
        $hasil = $this->kirimSebagaiAdmin('admin/juri/babak/' . $babak . '/foto', ['seri' => '1'], UjiHalaman::SESI_JURI);
        $this->assertStringContainsString('Belum ada foto yang dipilih', $_SESSION['pesan_galat']);

        // Seri yang tidak ada di babak ini.
        $this->pilihFoto([['a.jpg', self::gambarPanel(40, 30, 'jpg')]]);
        $hasil = $this->kirimSebagaiAdmin('admin/juri/babak/' . $babak . '/foto', ['seri' => '7'], UjiHalaman::SESI_JURI);
        $this->assertGagalDialihkan($hasil, 'admin/juri/babak/' . $babak, 'Heat itu tidak ada lagi di babak ini. Muat ulang halaman, lalu pilih heat yang benar.');

        // Terlalu banyak sekaligus.
        $this->pilihFoto(array_fill(0, FotoLembarJuri::SEKALI_UNGGAH + 1, ['a.jpg', self::gambarPanel(40, 30, 'jpg')]));
        $this->kirimSebagaiAdmin('admin/juri/babak/' . $babak . '/foto', ['seri' => '1'], UjiHalaman::SESI_JURI);
        $this->assertStringContainsString('Terlalu banyak foto sekaligus', $_SESSION['pesan_galat']);

        $this->assertSame(0, $this->db->table('foto_lembar_juri')->countAllResults());
        $this->assertSame([], glob($this->folder . '/lembar-juri/*') ?: []);
    }

    public function testFotoHanyaDisajikanUntukAkunPanel(): void
    {
        $babak = $this->babak(2, 1);
        $id    = $this->unggahSebagai(UjiHalaman::SESI_JURI, $babak, 1);

        $this->assertBelumMasukDialihkan('admin/juri/foto/' . $id);

        foreach ([UjiHalaman::SESI_ADMIN, UjiHalaman::SESI_JURI, UjiHalaman::SESI_WASIT] as $sesi) {
            $foto = $this->bukaSebagaiAdmin('admin/juri/foto/' . $id, $sesi);
            $foto->assertOK();
            $this->assertSame('image/jpeg', $foto->response()->getHeaderLine('Content-Type'));
            $this->assertSame('nosniff', $foto->response()->getHeaderLine('X-Content-Type-Options'));
        }

        $kecil = $this->bukaSebagaiAdmin('admin/juri/foto/' . $id . '?ukuran=kecil', UjiHalaman::SESI_WASIT);
        $this->assertStringContainsString('-kecil.jpg', $kecil->response()->getHeaderLine('Content-Disposition'));

        // Berkas hilang di disk: 404.
        $baris = (new FotoLembarJuri())->cari($id);
        unlink((new FotoLembarJuri())->jalurPenuh($baris['berkas']));
        $this->expectException(CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->bukaSebagaiAdmin('admin/juri/foto/' . $id);
    }

    public function testJuriHanyaMengubahFotoSendiri(): void
    {
        $babak    = $this->babak(2, 1);
        $milikAdm = $this->unggahSebagai(UjiHalaman::SESI_ADMIN, $babak, 1);
        $milikku  = $this->unggahSebagai(UjiHalaman::SESI_JURI, $babak, 1);
        $berkas   = new FotoLembarJuri();
        $lama     = $berkas->cari($milikku);

        // Halaman juri: Hapus hanya untuk foto sendiri.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $babak, UjiHalaman::SESI_JURI));
        $this->assertSame(1, $x->query('//li[@data-foto-id="' . $milikku . '"]//form[contains(@action, "/hapus")]')->length);
        $this->assertSame(0, $x->query('//li[@data-foto-id="' . $milikAdm . '"]//form')->length);

        // Foto admin: ditolak untuk juri.
        $tolak = $this->kirimSebagaiAdmin('admin/juri/foto/' . $milikAdm . '/hapus', [], UjiHalaman::SESI_JURI);
        $this->assertGagalDialihkan($tolak, 'admin/juri/babak/' . $babak . '?seri=1#seri-1');
        $this->assertStringContainsString('Anda hanya bisa mengganti atau menghapus foto unggahan Anda sendiri', $_SESSION['pesan_galat']);
        $this->assertNotNull($berkas->cari($milikAdm));

        // Ganti foto sendiri: berkas lama dibuang.
        $this->pilihFoto([['ganti.jpg', self::gambarPanel(300, 400, 'jpg')]], 'foto', false);
        $ganti = $this->kirimSebagaiAdmin('admin/juri/foto/' . $milikku . '/ganti', [], UjiHalaman::SESI_JURI);
        $this->assertBerhasilDialihkan($ganti, 'admin/juri/babak/' . $babak . '?seri=1#seri-1', 'Foto sudah diganti.');
        $baru = $berkas->cari($milikku);
        $this->assertNotSame($lama['berkas'], $baru['berkas']);
        $this->assertFileDoesNotExist($berkas->jalurPenuh($lama['berkas']));
        $this->assertFileExists($berkas->jalurPenuh($baru['berkas'], true));

        // Ganti lewat tombol Ambil foto (kotak `foto_kamera`, F17-34).
        $this->pilihFoto([['kamera.jpg', self::gambarPanel(300, 400, 'jpg')]], 'foto_kamera', false);
        $kamera = $this->kirimSebagaiAdmin('admin/juri/foto/' . $milikku . '/ganti', [], UjiHalaman::SESI_JURI);
        $this->assertBerhasilDialihkan($kamera, 'admin/juri/babak/' . $babak . '?seri=1#seri-1', 'Foto sudah diganti.');
        $sebelum = $baru;
        $baru    = $berkas->cari($milikku);
        $this->assertNotSame($sebelum['berkas'], $baru['berkas']);

        // Hapus foto sendiri: baris dan berkas hilang, tercatat di riwayat.
        $hapus = $this->kirimSebagaiAdmin('admin/juri/foto/' . $milikku . '/hapus', [], UjiHalaman::SESI_JURI);
        $this->assertBerhasilDialihkan($hapus, 'admin/juri/babak/' . $babak . '?seri=1#seri-1', 'Foto sudah dihapus.');
        $this->assertNull($berkas->cari($milikku));
        $this->assertFileDoesNotExist($berkas->jalurPenuh($baru['berkas']));
        $this->assertFileDoesNotExist($berkas->jalurPenuh($baru['berkas'], true));
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::HAPUS_FOTO_JURI)->countAllResults());

        // Admin boleh menghapus foto siapa pun.
        $this->kirimSebagaiAdmin('admin/juri/foto/' . $milikAdm . '/hapus');
        $this->assertNull($berkas->cari($milikAdm));

        // Foto yang sudah tidak ada.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/juri/foto/' . $milikAdm . '/hapus'), 'admin/juri', 'Foto itu tidak ditemukan, mungkin sudah dihapus.');
    }

    public function testWasitMengunggahFotoLembarHasil(): void
    {
        $babak     = $this->babak(4, 2);
        $milikJuri = $this->unggahSebagai(UjiHalaman::SESI_JURI, $babak, 2);
        $berkas    = new FotoLembarJuri();

        // Unggah dari Isian wasit, dengan saringan daftar: kembali ke heat itu di halaman wasit.
        $this->pilihFoto([['wasit.jpg', self::gambarPanel(1200, 900, 'jpg')], ['wasit2.png', self::gambarPanel(300, 400)]]);
        $hasil = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak . '/foto', ['seri' => '2', 'kembali' => 'admin/wasit?semua=1'], UjiHalaman::SESI_WASIT);
        $this->assertBerhasilDialihkan($hasil, 'admin/wasit/babak/' . $babak . '?seri=2&kembali=' . rawurlencode('admin/wasit?semua=1') . '#seri-2', '2 foto tersimpan di Heat 2.');

        $foto = $this->db->table('foto_lembar_juri')->where('babak_id', $babak)->where('admin_id', 3)->orderBy('id')->get()->getResultArray();
        $this->assertCount(2, $foto);
        $this->assertSame(['2', 'Wasit Uji'], [(string) $foto[0]['seri'], $foto[0]['nama_pengunggah']]);
        $milikku = (int) $foto[0]['id'];
        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::UNGGAH_FOTO_JURI)->where('nama_admin', 'Wasit Uji')->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertStringContainsString('2 foto lembar juri diunggah', $riwayat[0]['ringkasan']);

        // Halaman wasit: Ganti dan Hapus lewat rute wasit hanya untuk foto sendiri.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak . '?seri=2', UjiHalaman::SESI_WASIT));
        $this->assertSame(3, $x->query('//section[@data-foto-hasil-seri="2"]//a[@data-foto-juri]')->length);
        $this->assertSame(1, $x->query('//li[@data-foto-id="' . $milikku . '"]//form[@action="' . site_url('admin/wasit/foto/' . $milikku . '/hapus') . '"][@data-konfirmasi]')->length);
        $this->assertSame(1, $x->query('//li[@data-foto-id="' . $milikku . '"]//form[@action="' . site_url('admin/wasit/foto/' . $milikku . '/ganti') . '"][@data-unggah-foto]')->length);
        $this->assertSame(0, $x->query('//li[@data-foto-id="' . $milikJuri . '"]//form')->length);

        // Halaman Juri: foto wasit tampil, tanpa Ganti dan Hapus untuk juri.
        $juri = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $babak . '?seri=2', UjiHalaman::SESI_JURI));
        $this->assertSame(3, $juri->query('//details[@id="seri-2"]//a[@data-foto-juri]')->length);
        $this->assertSame(0, $juri->query('//li[@data-foto-id="' . $milikku . '"]//form')->length);
        // Admin melihat Ganti dan Hapus di Isian wasit untuk semua foto.
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak . '?seri=2'));
        $this->assertSame(3, $admin->query('//section[@data-foto-hasil-seri="2"]//form[contains(@action, "/hapus")]')->length);

        // Foto juri: wasit ditolak.
        $tolak = $this->kirimSebagaiAdmin('admin/wasit/foto/' . $milikJuri . '/hapus', [], UjiHalaman::SESI_WASIT);
        $this->assertGagalDialihkan($tolak, 'admin/wasit/babak/' . $babak . '?seri=2#seri-2');
        $this->assertStringContainsString('Anda hanya bisa mengganti atau menghapus foto unggahan Anda sendiri', $_SESSION['pesan_galat']);
        $this->assertNotNull($berkas->cari($milikJuri));

        // Rute unggah dan hapus Lembar juri tetap tertutup untuk wasit; rute wasit tertutup untuk juri.
        $this->pilihFoto([['a.jpg', self::gambarPanel(40, 30, 'jpg')]]);
        $this->kirimSebagaiAdmin('admin/juri/babak/' . $babak . '/foto', ['seri' => '2'], UjiHalaman::SESI_WASIT)->assertStatus(403);
        $this->kirimSebagaiAdmin('admin/juri/foto/' . $milikku . '/hapus', [], UjiHalaman::SESI_WASIT)->assertStatus(403);
        $this->kirimSebagaiAdmin('admin/wasit/foto/' . $milikJuri . '/hapus', [], UjiHalaman::SESI_JURI)->assertStatus(403);
        $this->assertSame(3, $this->db->table('foto_lembar_juri')->where('babak_id', $babak)->countAllResults());

        // Ganti foto sendiri lewat kamera.
        $lama = $berkas->cari($milikku);
        $this->pilihFoto([['kamera.jpg', self::gambarPanel(300, 400, 'jpg')]], 'foto_kamera', false);
        $ganti = $this->kirimSebagaiAdmin('admin/wasit/foto/' . $milikku . '/ganti', [], UjiHalaman::SESI_WASIT);
        $this->assertBerhasilDialihkan($ganti, 'admin/wasit/babak/' . $babak . '?seri=2#seri-2', 'Foto sudah diganti.');
        $baru = $berkas->cari($milikku);
        $this->assertNotSame($lama['berkas'], $baru['berkas']);
        $this->assertFileDoesNotExist($berkas->jalurPenuh($lama['berkas']));

        // Hapus foto sendiri: tercatat di riwayat.
        $hapus = $this->kirimSebagaiAdmin('admin/wasit/foto/' . $milikku . '/hapus', [], UjiHalaman::SESI_WASIT);
        $this->assertBerhasilDialihkan($hapus, 'admin/wasit/babak/' . $babak . '?seri=2#seri-2', 'Foto sudah dihapus.');
        $this->assertNull($berkas->cari($milikku));
        $this->assertFileDoesNotExist($berkas->jalurPenuh($baru['berkas']));
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::HAPUS_FOTO_JURI)->where('nama_admin', 'Wasit Uji')->countAllResults());

        // Admin menghapus foto juri lewat Isian wasit.
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin('admin/wasit/foto/' . $milikJuri . '/hapus'), 'admin/wasit/babak/' . $babak . '?seri=2#seri-2', 'Foto sudah dihapus.');
        $this->assertNull($berkas->cari($milikJuri));

        // Heat yang tidak ada dan foto yang sudah tidak ada: kembali ke halaman wasit.
        $this->pilihFoto([['a.jpg', self::gambarPanel(40, 30, 'jpg')]]);
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak . '/foto', ['seri' => '7'], UjiHalaman::SESI_WASIT), 'admin/wasit/babak/' . $babak, 'Heat itu tidak ada lagi di babak ini. Muat ulang halaman, lalu pilih heat yang benar.');
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/wasit/foto/' . $milikJuri . '/hapus', [], UjiHalaman::SESI_WASIT), 'admin/wasit', 'Foto itu tidak ditemukan, mungkin sudah dihapus.');
    }

    public function testBabakDihapusFotoIkutDibersihkan(): void
    {
        $babak  = $this->babak(2, 1);
        $id     = $this->unggahSebagai(UjiHalaman::SESI_JURI, $babak, 1);
        $berkas = new FotoLembarJuri();
        $foto   = $berkas->cari($id);

        // Baris foto ikut terhapus bersama babaknya (kunci asing).
        $this->db->table('hasil')->where('babak_id', $babak)->delete();
        $this->db->table('babak')->where('id', $babak)->delete();
        $this->assertNull($berkas->cari($id));

        // Berkas yang baru saja ditulis belum dibuang (unggahan bisa sedang berjalan).
        $this->assertSame(0, $berkas->bersihkanYatim());
        $this->assertFileExists($berkas->jalurPenuh($foto['berkas']));

        // Sudah lama: dibuang saat Lembar juri atau Isian wasit dibuka.
        touch($berkas->jalurPenuh($foto['berkas']), time() - 3600);
        touch($berkas->jalurPenuh($foto['berkas'], true), time() - 3600);
        $this->bukaSebagaiAdmin('admin/wasit', UjiHalaman::SESI_WASIT)->assertOK();
        $this->assertFileDoesNotExist($berkas->jalurPenuh($foto['berkas']));
        $this->assertFileDoesNotExist($berkas->jalurPenuh($foto['berkas'], true));
    }

    public function testFotoIkutCadanganLengkap(): void
    {
        $peta = (new ReflectionMethod(CadanganLengkap::class, 'petaFolder'))->invoke(null);
        $this->assertArrayHasKey('berkas/lembar-juri', $peta);
        $this->assertSame(FotoLembarJuri::folderDasar() . FotoLembarJuri::FOLDER, $peta['berkas/lembar-juri']);
    }

    public function testJalurBerkasTidakBisaKeluarFolder(): void
    {
        $berkas = new FotoLembarJuri();
        $this->assertNull($berkas->jalurPenuh('lembar-juri/../../.env'));
        $this->assertNull($berkas->jalurPenuh('bukti-bayar/' . str_repeat('a', 32) . '.jpg'));
        $this->assertNotNull($berkas->jalurPenuh('lembar-juri/' . str_repeat('a', 32) . '.jpg'));
    }

    // ---------- Pembantu ----------

    /**
     * Babak Lari 60 m putra dengan `$jumlah` atlet Lunas, dibagi ke `$seri` seri.
     */
    private function babak(int $jumlah, int $seri): int
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => ['lari60putra']]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => $seri]);

        return $id;
    }

    /**
     * Seolah-olah pengguna memilih foto di kotak unggah.
     *
     * @param list<array{0: string, 1: string}> $foto [nama berkas, isi]
     */
    private function pilihFoto(array $foto, string $kotak = 'foto', bool $banyak = true): void
    {
        $isian = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];

        foreach ($foto as [$nama, $isi]) {
            $sumber = (string) tempnam(sys_get_temp_dir(), 'milklife-foto-');
            file_put_contents($sumber, $isi);
            $this->sumber[]      = $sumber;
            $isian['name'][]     = $nama;
            $isian['type'][]     = 'application/octet-stream';
            $isian['tmp_name'][] = $sumber;
            $isian['error'][]    = UPLOAD_ERR_OK;
            $isian['size'][]     = strlen($isi);
        }

        if (! $banyak) {
            $isian = array_map(static fn (array $v): mixed => $v[0], $isian);
        }

        service('superglobals')->setFilesArray([$kotak => $isian]);
        Services::resetSingle('request');
    }

    /**
     * @param array<string, mixed> $sesi
     */
    private function unggahSebagai(array $sesi, int $babak, int $seri, string $halaman = 'admin/juri'): int
    {
        $this->pilihFoto([['lembar.jpg', self::gambarPanel(800, 600, 'jpg')]]);
        $hasil = $this->kirimSebagaiAdmin($halaman . '/babak/' . $babak . '/foto', ['seri' => (string) $seri], $sesi);
        $this->assertArrayHasKey('pesan_sukses', $_SESSION, (string) ($_SESSION['pesan_galat'] ?? ''));
        service('superglobals')->setFilesArray([]);

        return (int) $this->db->table('foto_lembar_juri')->selectMax('id')->get()->getRow()->id;
    }
}
