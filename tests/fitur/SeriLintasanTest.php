<?php

use App\Libraries\Hasil\AturanBagi;
use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\GantiCaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\PembagiSeri;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Istilah;
use App\Libraries\Panel\PaketPendaftaran;
use App\Models\NomorLombaModel;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Seri, lintasan, dan alur babak (F9-08, K140 butir 8, K196): aturan seri
 * per nomor, bagi otomatis (Lunas, hadir, acak penuh dengan paling banyak 3
 * atlet satu sekolah per seri, peringatan bila tidak mungkin, benih), geser,
 * kunci, susun babak berikut dari centang panitia (tanpa Q/q otomatis),
 * unduhan PDF/Excel per nomor dan per hari, halaman publik bersakelar bawaan
 * mati, dan paket pindah server.
 *
 * @internal
 */
final class SeriLintasanTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const HARI = '2099-12-09';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    // ---------- Sakelar dan hak akses ----------

    public function testSakelarBawaanMatiDanHalamanAdminHanyaUntukAdmin(): void
    {
        $this->assertFalse(SeriLintasan::tampil());
        $babak = $this->penyisihanDanFinal(10);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan']);
        $this->assertNull((new SeriLintasan())->kunci($babak['penyisihan'], true));

        try {
            $this->get('jadwal/' . $babak['penyisihan']);
            $this->fail('Daftar seri publik seharusnya 404 selama sakelar mati.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }

        foreach (['admin/seri', 'admin/seri/nomor/' . $this->idInduk['lari60putra'], 'admin/seri/babak/' . $babak['penyisihan'], 'admin/seri/nomor/' . $this->idInduk['lari60putra'] . '/pdf', 'admin/seri/hari/' . self::HARI . '/excel', 'admin/seri/babak/' . $babak['penyisihan'] . '/susun'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        foreach (['admin/seri/tampil', 'admin/seri/nomor/1', 'admin/seri/babak/1/bagi', 'admin/seri/babak/1/geser', 'admin/seri/babak/1/susun', 'admin/seri/babak/1/kunci', 'admin/seri/babak/1/buka'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat, 'post');
        }

        $this->assertTokenCsrfWajib('admin/seri/babak/' . $babak['penyisihan'] . '/bagi');
        $this->assertTokenCsrfWajib('admin/seri/tampil', ['tampil_seri' => '1']);

        // Sakelar dari halaman Seri dan lintasan (komponen mengirim 0 lalu 1).
        $halaman = $this->bukaSebagaiAdmin('admin/seri');
        $halaman->assertOK();
        $this->assertSame(1, $this->xpathDari($halaman)->query('//section[@id="sakelar-seri"]//input[@type="checkbox"][@name="tampil_seri"][not(@checked)]')->length);

        $hasil = $this->kirimSebagaiAdmin('admin/seri/tampil', ['tampil_seri' => '1']);
        $hasil->assertRedirectTo(site_url('admin/seri') . '#sakelar-seri');
        $this->assertTrue(SeriLintasan::tampil());
        $this->get('jadwal/' . $babak['penyisihan'])->assertOK();

        $this->kirimSebagaiAdmin('admin/seri/tampil', ['tampil_seri' => '0']);
        $this->assertFalse(SeriLintasan::tampil());
    }

    // ---------- Aturan nomor ----------

    public function testSimpanAturanNomorDanGalat(): void
    {
        $id = $this->idInduk['lari60putra'];

        $halaman = $this->bukaSebagaiAdmin('admin/seri/nomor/' . $id);
        $halaman->assertOK();
        $this->assertStringContainsString('3,4,5,6;7,8;1,2', $halaman->getBody());

        $galat = $this->kirimSebagaiAdmin('admin/seri/nomor/' . $id, ['tempat_per_seri' => '6', 'urutan_lintasan' => '3,4,5,6;7,8;1,2']);
        $this->assertGagalDialihkan($galat, 'admin/seri/nomor/' . $id . '#aturan-seri');
        $this->assertNull($this->db->table('nomor_lomba')->where('id', $id)->get()->getRow()->tempat_per_seri);

        $galat = $this->kirimSebagaiAdmin('admin/seri/nomor/' . $id, ['tempat_per_seri' => '13', 'urutan_lintasan' => '']);
        $this->assertGagalDialihkan($galat, 'admin/seri/nomor/' . $id . '#aturan-seri');

        $simpan = $this->kirimSebagaiAdmin('admin/seri/nomor/' . $id, ['tempat_per_seri' => '6', 'urutan_lintasan' => ' 3, 4 ; 2,5 ; 1,6 ']);
        $this->assertBerhasilDialihkan($simpan, 'admin/seri/nomor/' . $id . '#aturan-seri');
        $n = $this->db->table('nomor_lomba')->where('id', $id)->get()->getRow();
        $this->assertSame(['6', '3,4;2,5;1,6'], [$n->tempat_per_seri, $n->urutan_lintasan]);

        $aturan = (new SeriLintasan())->aturanNomor((new HasilLomba())->nomor($id));
        $this->assertSame([true, 6, '3,4;2,5;1,6'], [$aturan['lintasan'], $aturan['tempat'], $aturan['urutan']]);

        // Kosong = bawaan lagi.
        $this->kirimSebagaiAdmin('admin/seri/nomor/' . $id, ['tempat_per_seri' => '', 'urutan_lintasan' => '']);
        $aturan = (new SeriLintasan())->aturanNomor((new HasilLomba())->nomor($id));
        $this->assertSame([8, '3,4,5,6;7,8;1,2'], [$aturan['tempat'], $aturan['urutan']]);
    }

    // ---------- Bagi otomatis ----------

    public function testBagiOtomatisLunasAcakPenuhBatasSekolahDanBenihBisaDiulang(): void
    {
        $babak = $this->penyisihanDanFinal(0);
        $this->sekolahDenganAtlet(['10000001' => 4, '10000002' => 4, '10000003' => 3, '10000004' => 3, '10000005' => 3, '10000006' => 3]);
        // Belum Lunas: tidak ikut.
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '10000009', 'nama' => 'SD KARANGAN MENUNGGU'], 'atlet' => [$this->atletPanel()]]);

        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']);
        $halaman->assertOK();

        $bagi = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/bagi', ['jumlah_seri' => '', 'kode_acak' => '777']);
        $this->assertBerhasilDialihkan($bagi, 'admin/seri/babak/' . $babak['penyisihan'] . '#daftar-seri', '20 peserta dibagi ke 3 heat, diacak penuh, paling banyak 3 atlet satu sekolah per heat. Periksa dan geser bila perlu, lalu kunci daftarnya.');
        $bagi->assertSessionMissing('pesan_galat');

        $baris = $this->barisHasil($babak['penyisihan']);
        $this->assertCount(20, $baris);
        $this->assertSame([1 => 7, 2 => 7, 3 => 6], $this->hitungPerSeri($baris));

        foreach ($baris as $b) {
            $this->assertGreaterThanOrEqual(1, $b['lintasan']);
            $this->assertLessThanOrEqual(8, $b['lintasan']);
        }

        $this->assertSame(20, count(array_unique(array_map(static fn (array $b): string => $b['seri'] . '-' . $b['lintasan'], $baris))), 'Seri dan lintasan unik.');

        // K196: paling banyak 3 atlet satu sekolah per seri.
        foreach ($this->sekolahPerSeri($baris) as $npsn => $perSeri) {
            $this->assertLessThanOrEqual(3, max($perSeri), 'Sekolah ' . $npsn);
        }

        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']))->query('//*[@data-pelanggaran-sekolah]')->length);

        $b = $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow();
        $this->assertSame(['3', '777'], [$b->jumlah_seri, $b->benih]);

        // Benih sama = pembagian sama.
        $sebelum = $baris;
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['benih' => 777]);
        $this->assertSame($sebelum, $this->barisHasil($babak['penyisihan']));

        // Banyak seri diminta admin, dan yang tidak muat ditolak.
        $this->assertSame(4, (new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['jumlah_seri' => 4])['seri']);
        $this->assertStringContainsString('harus 3 sampai 20', (string) ((new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['jumlah_seri' => 2])['galat'] ?? ''));
    }

    public function testBatasSekolahTidakMungkinDibagiSerataMungkinDenganPeringatan(): void
    {
        $babak = $this->penyisihanDanFinal(0);
        // 10 atlet satu sekolah di 2 seri: paling sedikit 5 per seri.
        $this->sekolahDenganAtlet(['30000001' => 10, '30000002' => 2]);

        $bagi = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/bagi', ['kode_acak' => '4']);
        $bagi->assertRedirectTo(site_url('admin/seri/babak/' . $babak['penyisihan']) . '#daftar-seri');
        $bagi->assertSessionHas('pesan_jendela');
        $bagi->assertSessionHas('pesan_galat', 'Batas 3 atlet satu sekolah per heat tidak bisa dipenuhi, jadi dibagi serata mungkin: SD KARANGAN 30000001 5 atlet di heat 1; SD KARANGAN 30000001 5 atlet di heat 2. Tambah banyak heat bila perlu.');
        $perSekolah = $this->sekolahPerSeri($this->barisHasil($babak['penyisihan']));
        ksort($perSekolah['30000001']);
        $this->assertSame([1 => 5, 2 => 5], $perSekolah['30000001']);
        $this->assertSame([1, 1], array_values($perSekolah['30000002']));

        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']);
        $this->assertSame(1, $this->xpathDari($halaman)->query('//*[@data-pelanggaran-sekolah]')->length);

        // Dengan 4 seri batasnya bisa dipenuhi: peringatan hilang.
        $hasil = (new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['jumlah_seri' => 4, 'benih' => 4]);
        $this->assertSame([], $hasil['peringatan'] ?? null);
        $this->assertLessThanOrEqual(3, max($this->sekolahPerSeri($this->barisHasil($babak['penyisihan']))['30000001']));
    }

    public function testHanyaYangHadirBilaDaftarUlangDipakai(): void
    {
        $babak = $this->penyisihanDanFinal(0);
        $atlet = $this->sekolahDenganAtlet(['10000001' => 3, '10000002' => 3]);
        $this->db->table('atlet')->whereIn('id', array_slice($atlet, 0, 4))->update(['hadir_pada' => date('Y-m-d H:i:s'), 'hadir_oleh' => 'Admin Uji']);

        $this->assertTrue((new SeriLintasan())->daftarUlangDipakai());
        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']);
        $this->assertSame(1, $this->xpathDari($halaman)->query('//input[@name="hanya_hadir"][@checked]')->length);

        $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/bagi', ['hanya_hadir' => '1']);
        $this->assertCount(4, $this->barisHasil($babak['penyisihan']));

        $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/bagi', []);
        $this->assertCount(6, $this->barisHasil($babak['penyisihan']));
    }

    public function testNomorLapanganSatuDaftarUrutanTampil(): void
    {
        $frog = $this->idInduk['frog'];
        $this->db->table('nomor_lomba')->where('id', $frog)->update(['jenis_hasil' => JenisHasil::JARAK, 'cara_start' => 'lapangan', 'tempat_per_seri' => 6]);
        $p = $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => array_map(fn (): array => $this->atletPanel(['nomor' => ['frog']]), range(1, 11))]);
        $this->assertCount(11, $p['atlet']);
        $babak = (new HasilLomba())->tambahBabak($frog, 'Final', true, 'kosong')['id'];

        // Lapangan (K272): satu daftar walau ada isian peserta per kelompok lama, dan banyak heat diabaikan.
        $hasil = (new SeriLintasan())->bagiOtomatis($babak, ['jumlah_seri' => 3, 'benih' => 7]);
        $this->assertSame([1, 'lapangan'], [$hasil['seri'], $hasil['mode']]);
        $this->assertSame([1], array_values(array_unique(array_column($this->barisHasil($babak), 'seri'))));
        $urutan = array_column($this->barisHasil($babak), 'lintasan');
        sort($urutan);
        $this->assertSame(range(1, 11), $urutan);

        // Benih sama = urutan sama.
        $awal = array_column($this->barisHasil($babak), 'lintasan', 'id');
        (new SeriLintasan())->bagiOtomatis($babak, ['benih' => 7]);
        $this->assertSame($awal, array_column($this->barisHasil($babak), 'lintasan', 'id'));

        // Aturan lintasan hanya untuk Heat dan lintasan.
        $this->assertArrayHasKey('tempat_per_seri', (new SeriLintasan())->simpanAturanNomor($frog, ['tempat_per_seri' => '6']));

        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertStringContainsString('Urutan tampil', $halaman->getBody());
        $this->assertSame(0, $xpath->query('//input[contains(@name, "[seri]")]')->length, 'Lapangan tanpa kotak kelompok.');
        $this->assertSame(11, $xpath->query('//input[contains(@name, "[lintasan]")]')->length);
        $this->assertSame(0, $xpath->query('//input[@name="jumlah_seri"]')->length);
        $this->assertSame(0, $xpath->query('//section[@id="aturan-seri"]')->length);

        // Geser lapangan cukup urutannya; heat selalu 1.
        $baris = $this->barisHasil($babak);
        $this->assertSame([], (new SeriLintasan())->geser($babak, [$baris[0]['id'] => ['lintasan' => '99']]));
        $this->assertSame(['1', '99'], [(string) $this->barisHasil($babak)[0]['seri'], (string) $this->barisHasil($babak)[0]['lintasan']]);
    }

    // ---------- Cara start (F15-09, K272) ----------

    public function testNomorTanpaCaraStartTidakBisaDibagi(): void
    {
        $babak = $this->penyisihanDanFinal(6);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->update(['cara_start' => null]);

        $this->assertSame(['galat' => CaraStart::PESAN_BELUM], (new SeriLintasan())->bagiOtomatis($babak['penyisihan']));
        $this->assertSame([], array_filter(array_column($this->barisHasil($babak['penyisihan']), 'seri')));

        $kirim = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/bagi', []);
        $kirim->assertSessionHas('pesan_galat', CaraStart::PESAN_BELUM);

        // Halaman babak dan daftar menunjuk Pengaturan > Nomor lomba.
        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//*[@data-cara-start-belum]')->length);
        $this->assertSame(0, $xpath->query('//form[contains(@action, "/bagi")]')->length);
        $this->assertGreaterThan(0, $xpath->query('//a[contains(@href, "admin/pengaturan/nomor-lomba/' . $this->idInduk['lari60putra'] . '/ubah")]')->length);

        $daftar = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri'));
        $this->assertGreaterThan(0, $daftar->query('//tr[@data-nomor-seri="' . $this->idInduk['lari60putra'] . '"]//*[@data-tanpa-cara-start]')->length);
        $this->assertSame(1, $daftar->query('//a[@data-langkah-babak="' . $babak['penyisihan'] . '"][contains(@href, "nomor-lomba")]')->length);
        $this->assertSame('Cara start belum diatur', SeriLintasan::keadaan(['peserta' => 0, 'dibagi' => 0, 'dikunci' => false], true, false)['label']);
    }

    public function testStartBersamaSatuDaftarUrutBibTanpaLintasan(): void
    {
        $id = $this->idInduk['lari60putra'];
        $this->db->table('nomor_lomba')->where('id', $id)->update(['cara_start' => 'bersama']);
        // 30 atlet dari satu sekolah: tanpa batas sekolah dan tanpa heat 8 lintasan.
        $atlet = [];

        foreach (range(1, 30) as $i) {
            $atlet[] = $this->atletPanel(['nomor_dada' => sprintf('2%03d', 31 - $i)]);
        }

        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => $atlet]);
        $babak = (new HasilLomba())->tambahBabak($id, 'Final', true, 'kosong')['id'];

        $hasil = (new SeriLintasan())->bagiOtomatis($babak);
        $this->assertSame([30, 1, 'bersama'], [$hasil['jumlah'], $hasil['seri'], $hasil['mode']]);
        $this->assertSame([], $hasil['peringatan']);
        $this->assertSame('30 peserta masuk satu daftar start bersama, tanpa lintasan, urut BIB.', SeriLintasan::teksHasilBagi($hasil));

        $seri  = new SeriLintasan();
        $urut  = $seri->peserta($seri->babak($babak));
        $this->assertSame(range(1, 30), array_column($urut, 'lintasan'));
        $this->assertSame(array_map(static fn (int $i): string => sprintf('2%03d', $i), range(1, 30)), array_column($urut, 'nomor_dada'), 'Urutan start urut BIB.');
        $this->assertNull($this->db->table('babak')->where('id', $babak)->get()->getRow()->benih, 'Tanpa acak, tanpa kode acak.');

        $info = $seri->babak($babak);
        $this->assertSame(['seri' => null, 'tempat' => 'Urutan'], $info['kolom']);
        $this->assertFalse($info['peringkat_gabungan']);

        // Admin memilih 2 kelompok: berurutan menurut BIB, peringkat gabungan.
        $hasil = $seri->bagiOtomatis($babak, ['jumlah_seri' => 2]);
        $this->assertSame(2, $hasil['seri']);
        $info = $seri->babak($babak);
        $this->assertSame(['seri' => 'Kelompok', 'tempat' => 'Urutan'], $info['kolom']);
        $this->assertTrue($info['peringkat_gabungan']);
        $perSeri = SeriLintasan::perSeri($seri->peserta($info));
        $this->assertSame(['2001', '2015'], [$perSeri[1][0]['nomor_dada'], $perSeri[1][14]['nomor_dada']]);
        $this->assertSame(['2016', 1], [$perSeri[2][0]['nomor_dada'], $perSeri[2][0]['lintasan']]);

        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak);
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//*[@data-peringkat-gabungan]')->length);
        $this->assertSame(1, $xpath->query('//div[@data-seri-admin="2"]//h3[contains(., "Kelompok 2")]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="jumlah_seri"][@value="2"]')->length);
        $this->assertSame(0, $xpath->query('//input[@name="kode_acak"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-pelanggaran-sekolah]')->length);

        $this->assertSame('Banyak kelompok untuk 30 peserta harus 1 sampai 30. Kosongkan supaya dipilih otomatis.', $seri->bagiOtomatis($babak, ['jumlah_seri' => 31])['galat']);
    }

    public function testGantiCaraStartDiPengaturanNomorLomba(): void
    {
        $id    = $this->idInduk['lari60putra'];
        $babak = $this->penyisihanDanFinal(6);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak['penyisihan']);
        $isian = static fn (array $baris, array $ubah): array => $ubah + NomorLombaModel::isianDariBaris($baris);
        $baris = fn (): array => $this->db->table('nomor_lomba')->where('id', $id)->get()->getRowArray();

        // Formulir: pilihan cara start terpilih, dan konfirmasi hapus pembagian karena heat sudah dibagi.
        $formulir = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $id . '/ubah'));
        $this->assertSame(1, $formulir->query('//fieldset[@id="bagian-cara-start"]//input[@name="cara_start"][@value="lintasan"][@checked]')->length);
        $this->assertSame(3, $formulir->query('//fieldset[@id="bagian-cara-start"]//input[@name="cara_start"]')->length);
        $this->assertSame(1, $formulir->query('//input[@name="hapus_pembagian"]')->length);

        // Tanpa konfirmasi: ditolak, pembagian tetap.
        $tolak = $this->kirimSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $id, $isian($baris(), ['cara_start' => 'bersama']));
        $this->assertStringContainsString('Hapus pembagian heat lama', $tolak->getBody());
        $this->assertSame('lintasan', $baris()['cara_start']);
        $this->assertCount(6, array_filter(array_column($this->barisHasil($babak['penyisihan']), 'seri')));

        // Dengan konfirmasi: cara start diganti, pembagian lama dihapus, peserta tetap.
        $simpan = $this->kirimSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $id, $isian($baris(), ['cara_start' => 'bersama']) + ['hapus_pembagian' => '1']);
        $simpan->assertRedirect();
        $this->assertStringContainsString('Pembagian heat lama dihapus', (string) (session('pesan_jendela')['isi'] ?? ''));
        $this->assertSame('bersama', $baris()['cara_start']);
        $this->assertCount(6, $this->barisHasil($babak['penyisihan']));
        $this->assertSame([], array_filter(array_column($this->barisHasil($babak['penyisihan']), 'seri')));
        $this->assertNull($this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->jumlah_seri);
        $this->assertSame(1, $seri->bagiOtomatis($babak['penyisihan'])['seri']);

        // Riwayat admin seperti pengisian massal (F17-51): satu baris, hanya saat cara start benar-benar diganti.
        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', 'cara_start')->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertMatchesRegularExpression('/^Cara start .+ diganti dari Heat dan lintasan ke Start bersama\. Pembagian heat lama dihapus\.$/', $riwayat[0]['ringkasan']);

        // Daftar dikunci: tidak bisa diganti.
        $this->assertNull($seri->kunci($babak['penyisihan'], true));
        $kunci = $this->kirimSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $id, $isian($baris(), ['cara_start' => 'lintasan']) + ['hapus_pembagian' => '1']);
        $this->assertStringContainsString('ada daftar heat yang sudah dikunci', $kunci->getBody());
        $this->assertSame('bersama', $baris()['cara_start']);

        // Sudah ada hasil: tidak bisa diganti walau kunci dibuka.
        $this->assertNull($seri->kunci($babak['penyisihan'], false));
        $this->db->table('hasil')->where('babak_id', $babak['penyisihan'])->limit(1)->update(['keterangan' => 'DNS']);
        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $id, $isian($baris(), ['cara_start' => 'lintasan']) + ['hapus_pembagian' => '1']);
        $this->assertStringContainsString('nomor ini sudah punya hasil', $hasil->getBody());
        $this->assertSame('bersama', $baris()['cara_start']);

        // Mengubah isian lain tanpa mengganti cara start tetap boleh.
        $this->kirimSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $id, $isian($baris(), ['berat_alat' => 'Tanpa alat']))->assertRedirect();
        $this->assertSame('Tanpa alat', $baris()['berat_alat']);
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', 'cara_start')->countAllResults(), 'Penolakan dan isian lain tidak dicatat.');
    }

    public function testDaftarNomorLombaMenandaiCaraStartBelumDiatur(): void
    {
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['cara_start' => null]);

        $halaman = $this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba');
        $xpath   = $this->xpathDari($halaman);
        $this->assertSame(1, $xpath->query('//tr[@id="nomor-' . $this->idInduk['frog'] . '"]//*[@data-tanpa-cara-start]')->length);
        $this->assertSame(1, $xpath->query('//tr[@id="nomor-' . $this->idInduk['lari60putra'] . '"]//*[@data-cara-start="lintasan"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="ringkasan-tanpa-cara-start"]')->length);

        $formulir = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $this->idInduk['frog'] . '/ubah'));
        $this->assertSame(1, $formulir->query('//*[@data-cara-start-belum]')->length);
        $this->assertSame(0, $formulir->query('//input[@name="cara_start"][@checked]')->length);
    }

    public function testCaraStartBanyakNomorSekaligus(): void
    {
        $alamat = 'admin/pengaturan/nomor-lomba/cara-start';
        $daftar = site_url('admin/pengaturan/nomor-lomba') . '#daftar-nomor-lomba';
        $id     = $this->idInduk;
        $babak  = $this->penyisihanDanFinal(6);
        $seri   = new SeriLintasan();
        $seri->bagiOtomatis($babak['penyisihan']);
        $this->db->table('nomor_lomba')->where('id', $id['frog'])->update(['cara_start' => null]);
        $this->db->table('nomor_lomba')->where('id', $id['lari80putri'])->update(['cara_start' => 'bersama']);
        $cara    = fn (string $kunci): ?string => $this->db->table('nomor_lomba')->where('id', $id[$kunci])->get()->getRow()->cara_start;
        $riwayat = fn (): int => $this->db->table('riwayat_admin')->where('tindakan', 'cara_start')->countAllResults();

        // Hanya akun admin, dengan token CSRF.
        $this->assertBelumMasukDialihkan($alamat, 'post');
        $this->assertTokenCsrfWajib($alamat, ['nomor' => [(string) $id['frog']], 'cara_start' => 'bersama']);
        foreach ([UjiHalaman::SESI_JURI, UjiHalaman::SESI_WASIT] as $sesi) {
            $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['frog']], 'cara_start' => 'bersama'], $sesi)->assertStatus(403);
        }
        $this->assertNull($cara('frog'));

        // Isian kurang: kembali ke daftar dengan saringan yang sama.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($alamat, ['cara_start' => 'bersama', 'saring_cara' => 'belum']), 'admin/pengaturan/nomor-lomba?cara-start=belum#daftar-nomor-lomba');
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['frog']], 'cara_start' => 'acak']), 'admin/pengaturan/nomor-lomba#daftar-nomor-lomba');
        $this->assertNull($cara('frog'));

        // Tanpa centang hapus pembagian: nomor yang sudah dibagi dilewati, yang sudah sama tidak dihitung galat.
        $kirim = $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['frog'], (string) $id['lari60putri'], (string) $id['lari60putra'], (string) $id['lari80putri'], '999999'], 'cara_start' => 'bersama']);
        $kirim->assertRedirectTo($daftar);
        $hasil = session('ringkasan_cara_start');
        $this->assertSame([$id['lari60putri'], $id['frog']], array_column($hasil['diubah'], 'id'), 'Urut seperti daftar: kelompok umur lalu urutan nomor.');
        $this->assertSame([[999999, 'tidak_ada'], [$id['lari60putra'], 'dibagi']], array_map(static fn (array $l): array => [$l['id'], $l['alasan']], $hasil['dilewati']));
        $this->assertSame([1, 0], [$hasil['sama'], $hasil['pembagian_dihapus']]);
        $this->assertSame(['bersama', 'bersama', 'lintasan'], [$cara('frog'), $cara('lari60putri'), $cara('lari60putra')]);
        $this->assertCount(6, array_filter(array_column($this->barisHasil($babak['penyisihan']), 'seri')), 'Pembagian nomor yang dilewati tetap.');
        $this->assertSame(2, $riwayat(), 'Satu baris riwayat per nomor yang diubah.');
        $this->assertStringContainsString('diganti dari belum diatur ke Start bersama', (string) $this->db->table('riwayat_admin')->where('tindakan', 'cara_start')->like('ringkasan', 'Frog')->get()->getRow()?->ringkasan);
        $this->assertSame('2 nomor diubah ke Start bersama. 1 nomor sudah Start bersama, jadi tidak diubah. 2 nomor dilewati:', GantiCaraStart::teksRingkasan($hasil));

        // Ringkasan hasil di jendela pesan (F16-06), dengan nomor yang dilewati dan alasannya.
        $jendela = session('pesan_jendela');
        $this->assertSame(GantiCaraStart::jendela($hasil), $jendela);
        $this->assertSame(['Cara start diubah', 'peringatan'], [$jendela['judul'], $jendela['jenis']]);
        $halaman = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba', ['pesan_jendela' => $jendela, '__ci_vars' => ['pesan_jendela' => 'new']]));
        $kotak   = $halaman->query('//dialog[@data-jendela-pesan][@data-jenis="peringatan"]')->item(0);
        $this->assertNotNull($kotak);
        $this->assertStringContainsString('2 nomor diubah ke Start bersama.', $kotak->textContent);
        $this->assertSame(1, $halaman->query('//dialog[@data-jendela-pesan]//ul[@data-jendela-rincian]/li[contains(., "Lari 60 m putra") and contains(., "sudah dibagi ke heat")]')->length);

        // Dengan centang hapus pembagian: diganti, pembagian lama dihapus, peserta tetap.
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['lari60putra']], 'cara_start' => 'bersama', 'hapus_pembagian' => '1'])->assertRedirectTo($daftar);
        $hasil = session('ringkasan_cara_start');
        $this->assertSame([1, 1, []], [count($hasil['diubah']), $hasil['pembagian_dihapus'], $hasil['dilewati']]);
        $this->assertSame('bersama', $cara('lari60putra'));
        $this->assertCount(6, $this->barisHasil($babak['penyisihan']));
        $this->assertSame([], array_filter(array_column($this->barisHasil($babak['penyisihan']), 'seri')));
        $this->assertSame(3, $riwayat());

        // Daftar heat dikunci: dilewati walau centang hapus pembagian.
        $seri->bagiOtomatis($babak['penyisihan']);
        $this->assertNull($seri->kunci($babak['penyisihan'], true));
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['lari60putra'], (string) $id['frog']], 'cara_start' => 'lintasan', 'hapus_pembagian' => '1']);
        $hasil = session('ringkasan_cara_start');
        $this->assertSame([[$id['frog']], [[$id['lari60putra'], 'dikunci']]], [array_column($hasil['diubah'], 'id'), array_map(static fn (array $l): array => [$l['id'], $l['alasan']], $hasil['dilewati'])]);
        $this->assertSame(['bersama', 'lintasan'], [$cara('lari60putra'), $cara('frog')]);

        // Sudah punya hasil: dilewati walau kunci dibuka.
        $this->assertNull($seri->kunci($babak['penyisihan'], false));
        $this->db->table('hasil')->where('babak_id', $babak['penyisihan'])->limit(1)->update(['keterangan' => 'DNS']);
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['lari60putra']], 'cara_start' => 'lintasan', 'hapus_pembagian' => '1']);
        $this->assertSame([[$id['lari60putra'], 'ada_hasil']], array_map(static fn (array $l): array => [$l['id'], $l['alasan']], session('ringkasan_cara_start')['dilewati']));
        $this->assertSame('bersama', $cara('lari60putra'));
        $this->assertSame(4, $riwayat());
    }

    public function testLintasanPerHeatBanyakNomorSekaligus(): void
    {
        $alamat = 'admin/pengaturan/nomor-lomba/cara-start';
        $id     = $this->idInduk;
        $babak  = $this->penyisihanDanFinal(6);
        $this->db->table('nomor_lomba')->where('id', $id['kanga'])->update(['cara_start' => 'lintasan', 'urutan_lintasan' => '3,4,5,6;7,8;1,2']);
        $this->db->table('nomor_lomba')->where('id', $id['lari60putra'])->update(['urutan_lintasan' => '2,3;1,4']);
        $aturan = fn (string $kunci): array => (array) $this->db->table('nomor_lomba')->select('cara_start, tempat_per_seri, urutan_lintasan')->where('id', $id[$kunci])->get()->getRowArray();

        // Isian salah ditolak, tidak ada yang berubah.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['kanga']], 'cara_start' => 'lintasan', 'lintasan_per_heat' => '13']), 'admin/pengaturan/nomor-lomba#daftar-nomor-lomba');
        $this->assertNull($aturan('kanga')['tempat_per_seri']);

        // Kanga's Escape dan Lari 60 m sudah Heat dan lintasan: hanya lintasan per heat yang berubah (K333).
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['kanga'], (string) $id['lari60putra']], 'cara_start' => 'lintasan', 'lintasan_per_heat' => '4']);
        $hasil = session('ringkasan_cara_start');
        $this->assertSame([2, 4, 2], [$hasil['sama'], $hasil['lintasan'], $hasil['lintasan_diubah']]);
        // Urutan unggulan 8 lintasan tidak cocok lagi: dikosongkan; urutan 4 lintasan tetap.
        $this->assertSame(['lintasan', '4', null], array_values($aturan('kanga')));
        $this->assertSame(['lintasan', '4', '2,3;1,4'], array_values($aturan('lari60putra')));
        $this->assertStringContainsString('Lintasan per heat 2 nomor menjadi 4.', GantiCaraStart::teksRingkasan($hasil));
        $this->assertStringContainsString('2 nomor sudah Heat dan lintasan, jadi cara start-nya tidak diubah.', GantiCaraStart::teksRingkasan($hasil));
        $this->assertSame(2, $this->db->table('riwayat_admin')->like('ringkasan', 'Lintasan per heat')->countAllResults());

        // Pembagian berikutnya: 6 atlet, 4 lintasan per heat menjadi 3 + 3 di lintasan 1–3 (K333).
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['benih' => 5]);
        $per = [];

        foreach ($this->barisHasil($babak['penyisihan']) as $b) {
            $per[(int) $b['seri']][] = (int) $b['lintasan'];
        }

        ksort($per);
        $per = array_map(static function (array $l): array {
            sort($l);

            return $l;
        }, $per);
        $this->assertSame([1 => [1, 2, 3], 2 => [1, 2, 3]], $per);

        // Dikirim lagi dengan nilai sama: tidak ada yang dicatat ulang.
        $this->kirimSebagaiAdmin($alamat, ['nomor' => [(string) $id['kanga']], 'cara_start' => 'lintasan', 'lintasan_per_heat' => '4']);
        $this->assertSame(0, session('ringkasan_cara_start')['lintasan_diubah']);
        $this->assertSame(2, $this->db->table('riwayat_admin')->like('ringkasan', 'Lintasan per heat')->countAllResults());

        // Isian ada di bilah tindakan daftar nomor lomba.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba'));
        $this->assertSame(1, $xpath->query('//form[@id="ubah-cara-start-massal"]//input[@type="number"][@name="lintasan_per_heat"][@max="' . PembagiSeri::LINTASAN_MAKSIMAL . '"]')->length);
    }

    public function testDaftarNomorLombaPilihBanyakDanSaringCaraStart(): void
    {
        $this->db->table('nomor_lomba')->whereIn('id', [$this->idInduk['frog'], $this->idInduk['turbo']])->update(['cara_start' => null]);
        $jumlah = $this->db->table('nomor_lomba')->countAllResults();

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba'));
        $this->assertSame($jumlah, $xpath->query('//table[@id="tabel-nomor-lomba"]//tbody//input[@type="checkbox"][@name="nomor[]"][@form="ubah-cara-start-massal"]')->length);
        $this->assertSame(1, $xpath->query('//table[@id="tabel-nomor-lomba"]//thead//input[@data-pilih-semua]')->length);
        $this->assertSame(1, $xpath->query('//form[@id="ubah-cara-start-massal"][@method="post"][@action="' . site_url('admin/pengaturan/nomor-lomba/cara-start') . '"][@data-konfirmasi][@data-pilih-massal="#tabel-nomor-lomba"]')->length);
        $this->assertSame(3, $xpath->query('//form[@id="ubah-cara-start-massal"]//select[@name="cara_start"]/option[@value!=""]')->length);
        $this->assertSame(1, $xpath->query('//form[@id="ubah-cara-start-massal"]//input[@type="checkbox"][@name="hapus_pembagian"][@value="1"]')->length);
        $this->assertSame(1, $xpath->query('//form[@id="ubah-cara-start-massal"]//input[@name="' . csrf_token() . '"]')->length);
        $this->assertSame(0, $xpath->query('//tr//form[@id="ubah-cara-start-massal"]')->length, 'Bilah tindakan di luar tabel karena baris berisi formulir hapus.');
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/pilih-massal")]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="cara-start"]/option[@value="belum"][contains(., "(2)")]')->length);

        // Saringan Cara start: Belum diatur, lalu satu cara start.
        $belum = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba?cara-start=belum'));
        $this->assertSame(['nomor-' . $this->idInduk['frog'], 'nomor-' . $this->idInduk['turbo']], array_map(static fn (DOMElement $tr): string => $tr->getAttribute('id'), iterator_to_array($belum->query('//tr[starts-with(@id, "nomor-")]'))));
        $this->assertSame(1, $belum->query('//select[@name="cara-start"]/option[@value="belum"][@selected]')->length);
        $this->assertSame(1, $belum->query('//form[@id="ubah-cara-start-massal"]//input[@name="saring_cara"][@value="belum"]')->length);

        $lintasan = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba?cara-start=lintasan'));
        $this->assertSame(0, $lintasan->query('//tr[@id="nomor-' . $this->idInduk['frog'] . '"]')->length);
        $this->assertSame(1, $lintasan->query('//tr[@id="nomor-' . $this->idInduk['lari60putra'] . '"]')->length);
        $this->assertSame(0, $lintasan->query('//tr[starts-with(@id, "nomor-")][not(.//*[@data-cara-start="lintasan"])]')->length);

        // Semua sudah diatur: keadaan kosong, bukan tabel.
        $this->db->table('nomor_lomba')->where('cara_start IS NULL', null, false)->update(['cara_start' => 'lapangan']);
        $kosong = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba?cara-start=belum'));
        $this->assertSame(0, $kosong->query('//table[@id="tabel-nomor-lomba"]')->length);
        $this->assertStringContainsString('Semua nomor sudah punya cara start', (string) $kosong->query('//main')->item(0)?->textContent);
    }

    public function testFinalBeberapaHeatBerperingkatGabungan(): void
    {
        $babak = $this->penyisihanDanFinal(10);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak['penyisihan']);
        $kunci = array_column($seri->calonSusun($seri->babak($babak['penyisihan'])), 'kunci');
        $susun = $seri->susun($babak['penyisihan'], ['tujuan' => (string) $babak['final'], 'kunci' => $kunci, 'jumlah_seri' => 2]);
        $this->assertSame([10, 2, 'aturan', 'Babak lanjutan lari dan estafet'], [$susun['jumlah'], $susun['seri'], $susun['mode'], $susun['aturan']['nama'] ?? null]);

        // Tanpa aturan bagi babak (F17-25): zig-zag unggulan dengan urutan lintasan nomor.
        AturanBagi::simpan([]);
        $tanpa = $seri->susun($babak['penyisihan'], ['tujuan' => (string) $babak['final'], 'kunci' => $kunci, 'jumlah_seri' => 2]);
        $this->assertSame([2, 'unggulan', null], [$tanpa['seri'], $tanpa['mode'], $tanpa['aturan']]);
        $heat = array_column(array_map(static fn (array $b): array => ['k' => 'a:' . $b['atlet_id'], 's' => (int) $b['seri']], $this->barisHasil($babak['final'])), 's', 'k');
        $this->assertSame([1, 2, 2, 1], array_map(static fn (string $k): int => $heat[$k], array_slice($kunci, 0, 4)));

        $final = $seri->babak($babak['final']);
        $this->assertTrue($final['peringkat_gabungan'], 'Final 2 heat: peringkat gabungan semua heat.');
        $this->assertSame(['seri' => 'Heat', 'tempat' => 'Lintasan'], $final['kolom']);
        $this->assertSame($seri->babak($babak['penyisihan'])['jumlah_seri'] > 1, $seri->babak($babak['penyisihan'])['peringkat_gabungan'], 'Penyisihan beberapa heat juga gabungan (K336).');

        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['final']))->query('//*[@data-peringkat-gabungan]')->length);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak['final']))->query('//*[@data-peringkat-gabungan]')->length);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/seri'))->query('//tr[@data-babak-seri="' . $babak['final'] . '"]//*[@data-peringkat-gabungan]')->length);
    }

    // ---------- Geser dan kunci ----------

    public function testGeserBentrokDitolakLaluTersimpanDanKunci(): void
    {
        $babak = $this->penyisihanDanFinal(6);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['benih' => 5]);
        $baris = $this->barisHasil($babak['penyisihan']);
        [$a, $b] = [$baris[0], $baris[1]];

        // Dua peserta di seri dan lintasan yang sama.
        $galat = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/geser', ['posisi' => [
            $a['id'] => ['seri' => '1', 'lintasan' => '2'],
            $b['id'] => ['seri' => '1', 'lintasan' => '2'],
        ]]);
        $galat->assertRedirectTo(site_url('admin/seri/babak/' . $babak['penyisihan']) . '#daftar-seri');
        $galat->assertSessionHas('galat_geser');
        $this->assertSame($baris, $this->barisHasil($babak['penyisihan']));

        // Lintasan di luar 1–8.
        $galat = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/geser', ['posisi' => [$a['id'] => ['seri' => '1', 'lintasan' => '9']]]);
        $galat->assertSessionHas('galat_geser');

        // Ke seri 2 lintasan 1, satu lagi keluar dari seri.
        $simpan = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/geser', ['posisi' => [
            $a['id'] => ['seri' => '2', 'lintasan' => '1'],
            $b['id'] => ['seri' => '', 'lintasan' => ''],
        ]]);
        $this->assertBerhasilDialihkan($simpan, 'admin/seri/babak/' . $babak['penyisihan'] . '#daftar-seri', 'Heat dan lintasan tersimpan.');
        $baru = array_column($this->barisHasil($babak['penyisihan']), null, 'id');
        $this->assertSame([2, 1], [$baru[$a['id']]['seri'], $baru[$a['id']]['lintasan']]);
        $this->assertNull($baru[$b['id']]['seri']);
        $this->assertSame('2', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->jumlah_seri);

        // Belum semua dibagi: tidak bisa dikunci.
        $kunci = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/kunci');
        $this->assertGagalDialihkan($kunci, 'admin/seri/babak/' . $babak['penyisihan'] . '#kunci-seri');

        $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/geser', ['posisi' => [$b['id'] => ['seri' => '2', 'lintasan' => '8']]]);
        $kunci = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/kunci');
        $this->assertBerhasilDialihkan($kunci, 'admin/seri/babak/' . $babak['penyisihan'] . '#kunci-seri');

        // Dikunci: geser dan bagi ditolak, isian nonaktif.
        $this->assertSame([0], array_keys((new SeriLintasan())->geser($babak['penyisihan'], [$a['id'] => ['seri' => '1', 'lintasan' => '1']])));
        $this->assertArrayHasKey('galat', (new SeriLintasan())->bagiOtomatis($babak['penyisihan']));
        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']);
        $this->assertSame(12, $this->xpathDari($halaman)->query('//input[starts-with(@name, "posisi[")][@disabled]')->length);

        $buka = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/buka');
        $this->assertBerhasilDialihkan($buka, 'admin/seri/babak/' . $babak['penyisihan'] . '#kunci-seri');
        $this->assertNull($this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->seri_dikunci_pada);
    }

    // ---------- Tambah peserta ke heat yang sudah dibagi (F17-02, K331) ----------

    public function testTambahPesertaKeHeatYangSudahDibagiTanpaMenggeserYangLain(): void
    {
        $babak = $this->penyisihanDanFinal(10);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['benih' => 5]);
        $lama = $this->barisHasil($babak['penyisihan']);
        $alamat = 'admin/seri/babak/' . $babak['penyisihan'];

        // Setelah dibagi: satu atlet baru Lunas, satu Tidak ikut, satu belum Lunas.
        [$baru]  = $this->sekolahDenganAtlet(['20000009' => 1]);
        [$absen] = $this->sekolahDenganAtlet(['20000008' => 1]);
        $this->db->table('atlet')->where('id', $absen)->update(['ikut' => 0]);
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '20000007', 'nama' => 'SD KARANGAN MENUNGGU'], 'atlet' => [$this->atletPanel()]]);

        $halaman = $this->bukaSebagaiAdmin($alamat);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $opsi  = [];

        foreach ($xpath->query('//section[@id="tambah-peserta"]//select[@name="kunci"]/option[@value!=""]') as $o) {
            $opsi[] = $o->getAttribute('value');
        }

        $this->assertSame(['a:' . $baru], $opsi);
        $this->assertSame(1, $xpath->query('//section[@id="tambah-peserta"]//*[@data-tambah-tidak-ikut]')->length);

        // Saran: heat paling sedikit pesertanya, lintasan kosong pertama menurut urutan unggulan.
        $saran = SeriLintasan::tempatKosong((new SeriLintasan())->babak($babak['penyisihan']), (new SeriLintasan())->peserta((new SeriLintasan())->babak($babak['penyisihan'])));
        $this->assertSame((string) $saran['seri'], $xpath->query('//input[@id="tambah-seri"]')->item(0)->getAttribute('value'));
        $this->assertSame((string) $saran['lintasan'], $xpath->query('//input[@id="tambah-lintasan"]')->item(0)->getAttribute('value'));
        $this->assertNotContains($saran['seri'] . '-' . $saran['lintasan'], array_map(static fn (array $b): string => $b['seri'] . '-' . $b['lintasan'], $lama));

        // Tempat terpakai, atlet kosong, dan atlet Tidak ikut ditolak tanpa mengubah apa pun.
        $galat = $this->kirimSebagaiAdmin($alamat . '/tambah', ['kunci' => 'a:' . $baru, 'seri' => (string) $lama[0]['seri'], 'lintasan' => (string) $lama[0]['lintasan']]);
        $this->assertGagalDialihkan($galat, $alamat . '#tambah-peserta');
        $galat->assertSessionHas('galat_tambah');
        $this->assertSame($lama, $this->barisHasil($babak['penyisihan']));

        $this->assertArrayHasKey('kunci', (new SeriLintasan())->tambahPeserta($babak['penyisihan'], ['kunci' => '', 'seri' => '2', 'lintasan' => '8'])['galat']);
        $this->assertArrayHasKey('kunci', (new SeriLintasan())->tambahPeserta($babak['penyisihan'], ['kunci' => 'a:' . $absen, 'seri' => (string) $saran['seri'], 'lintasan' => (string) $saran['lintasan']])['galat']);
        $this->assertArrayHasKey('tempat', (new SeriLintasan())->tambahPeserta($babak['penyisihan'], ['kunci' => 'a:' . $baru, 'seri' => '1', 'lintasan' => '9'])['galat']);
        $this->assertArrayHasKey('tempat', (new SeriLintasan())->tambahPeserta($babak['penyisihan'], ['kunci' => 'a:' . $baru, 'seri' => '', 'lintasan' => ''])['galat']);
        $this->assertSame($lama, $this->barisHasil($babak['penyisihan']));

        // Masuk heat baru ke-3 lintasan 4: peserta lama tetap di tempatnya.
        $simpan = $this->kirimSebagaiAdmin($alamat . '/tambah', ['kunci' => 'a:' . $baru, 'seri' => '3', 'lintasan' => '4']);
        $this->assertJendelaDialihkan($simpan, $alamat . '#daftar-seri', 'Peserta ditambahkan');
        $sekarang = $this->barisHasil($babak['penyisihan']);
        $this->assertCount(11, $sekarang);
        $this->assertSame($lama, array_slice($sekarang, 0, 10));
        $this->assertSame(['atlet_id' => $baru, 'seri' => 3, 'lintasan' => 4], array_intersect_key($sekarang[10], array_flip(['atlet_id', 'seri', 'lintasan'])));
        $this->assertSame('3', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->jumlah_seri);

        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', 'tambah_heat')->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertStringContainsString('ditambahkan ke heat 3 lintasan 4', $riwayat[0]['ringkasan']);
        $this->assertSame((string) $this->db->table('atlet')->where('id', $baru)->get()->getRow()->pendaftaran_id, (string) $riwayat[0]['pendaftaran_id']);

        // Sudah ada di babak: tidak ditawarkan lagi, dan tambah kedua kali ditolak.
        $this->assertSame([], (new SeriLintasan())->calonTambah((new SeriLintasan())->babak($babak['penyisihan']))['calon']);
        $this->assertArrayHasKey('kunci', (new SeriLintasan())->tambahPeserta($babak['penyisihan'], ['kunci' => 'a:' . $baru, 'seri' => '3', 'lintasan' => '5'])['galat']);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//*[@data-tambah-kosong]')->length);

        // Semua sudah dibagi: bisa dikunci. Setelah dikunci, tambah ditolak.
        $this->assertNull((new SeriLintasan())->kunci($babak['penyisihan'], true));
        [$lagi] = $this->sekolahDenganAtlet(['20000006' => 1]);
        $tolak  = $this->kirimSebagaiAdmin($alamat . '/tambah', ['kunci' => 'a:' . $lagi, 'seri' => '3', 'lintasan' => '5']);
        $this->assertGagalDialihkan($tolak, $alamat . '#tambah-peserta');
        $this->assertCount(11, $this->barisHasil($babak['penyisihan']));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//*[@data-tambah-dikunci]')->length);
        $this->assertBelumMasukDialihkan($alamat . '/tambah', 'post');
    }

    // ---------- Kode acak berpola dan atlet tertinggal (F17-03, K332) ----------

    public function testKodeAcakBerpolaBertambahDanBisaDiulang(): void
    {
        $babak  = $this->penyisihanDanFinal(12);
        $alamat = 'admin/seri/babak/' . $babak['penyisihan'];
        $this->db->table('babak')->where('id', $babak['penyisihan'])->update(['nomor_acara' => 112]);

        $halaman = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame('112-1', $halaman->query('//input[@name="kode_acak"]')->item(0)->getAttribute('placeholder'));
        $this->assertSame(0, $halaman->query('//*[@data-kode-acak]')->length);

        // Tanpa kode: 112-1, lalu 112-2.
        $bagi = $this->kirimSebagaiAdmin($alamat . '/bagi', ['kode_acak' => '']);
        $this->assertJendelaDialihkan($bagi, $alamat . '#daftar-seri', 'Heat dibagi', ['Kode acak: 112-1. Isi kode ini lagi untuk mengulang pembagian yang persis sama.']);
        $pertama = $this->barisHasil($babak['penyisihan']);
        $this->assertSame('112-1', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->kode_acak);

        $this->kirimSebagaiAdmin($alamat . '/bagi', []);
        $this->assertSame('112-2', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->kode_acak);
        $this->assertNotSame($pertama, $this->barisHasil($babak['penyisihan']));

        $halaman = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame('112-2', trim($halaman->query('//*[@data-kode-acak]')->item(0)->textContent));
        $this->assertSame('112-3', $halaman->query('//input[@name="kode_acak"]')->item(0)->getAttribute('placeholder'));

        // Kode 112-1 diketik lagi (spasi dan huruf kecil boleh): pembagian persis sama.
        $this->kirimSebagaiAdmin($alamat . '/bagi', ['kode_acak' => ' 112 - 1 ']);
        $this->assertSame($pertama, $this->barisHasil($babak['penyisihan']));
        $this->assertSame('112-1', $this->db->table('babak')->where('id', $babak['penyisihan'])->get()->getRow()->kode_acak);

        // Kode salah ditolak tanpa mengubah pembagian.
        $galat = $this->kirimSebagaiAdmin($alamat . '/bagi', ['kode_acak' => '112/9']);
        $this->assertGagalDialihkan($galat, $alamat . '#bagi-otomatis');
        $this->assertSame($pertama, $this->barisHasil($babak['penyisihan']));

        // Daftar heat PDF menulis kodenya, lembar juri tidak.
        $daftar = (new SeriLintasan())->untukUnduhan([$babak['penyisihan']]);
        $this->assertStringContainsString('Kode acak 112-1', (new UnduhanSeri('Uji', $daftar))->html());
        $this->assertStringNotContainsString('Kode acak', (new UnduhanSeri('Uji', $daftar, UnduhanSeri::LEMBAR_JURI))->html());

        // Babak tanpa kode acara: awalan B + id babak.
        $final = (new SeriLintasan())->babak($babak['final']);
        $this->assertSame('B' . $babak['final'] . '-1', SeriLintasan::kodeBerikut($final));
    }

    public function testAtletTertinggalDitandaiDanBisaDitambahSekaliTekan(): void
    {
        $babak  = $this->penyisihanDanFinal(0);
        $atlet  = $this->sekolahDenganAtlet(['10000001' => 3, '10000002' => 3]);
        $alamat = 'admin/seri/babak/' . $babak['penyisihan'];

        // Belum dibagi: tidak ada yang dianggap tertinggal.
        $this->assertSame([], (new SeriLintasan())->tertinggal((new SeriLintasan())->babak($babak['penyisihan'])));

        // Dibagi hanya yang hadir: dua atlet belum hadir tertinggal.
        $this->db->table('atlet')->whereIn('id', array_slice($atlet, 0, 4))->update(['hadir_pada' => date('Y-m-d H:i:s'), 'hadir_oleh' => 'Admin Uji']);
        $bagi = $this->kirimSebagaiAdmin($alamat . '/bagi', ['hanya_hadir' => '1']);
        $this->assertSame('peringatan', $_SESSION['pesan_jendela']['jenis']);
        $this->assertContains('2 atlet Lunas nomor ini belum masuk heat. Namanya ada di kotak kuning di atas daftar heat.', $_SESSION['pesan_jendela']['rincian']);
        $bagi->assertRedirectTo(site_url($alamat) . '#daftar-seri');

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame('2', $xpath->query('//*[@id="tertinggal"]')->item(0)->getAttribute('data-tertinggal-babak'));
        $this->assertSame(2, $xpath->query('//*[@data-tertinggal]//*[@data-belum-hadir]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-tertinggal]//form[contains(@action, "/tambah")]')->length);

        // Tabel semua babak menandai babaknya.
        $daftar = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri'));
        $this->assertSame('2', $daftar->query('//tr[@data-babak-seri="' . $babak['penyisihan'] . '"]//*[@data-tertinggal-baris]')->item(0)->getAttribute('data-tertinggal-baris'));
        $this->assertSame(1, $daftar->query('//*[@id="ringkas-tertinggal"]')->length);

        // Tombol Tambah memakai tempat kosong yang disarankan.
        $form   = $xpath->query('//*[@data-tertinggal="a:' . $atlet[4] . '"]//form')->item(0);
        $kirim  = [];
        foreach ((new DOMXPath($form->ownerDocument))->query('.//input[@type="hidden"][@name!="csrf_test_name"]', $form) as $i) {
            $kirim[$i->getAttribute('name')] = $i->getAttribute('value');
        }
        $this->assertSame('a:' . $atlet[4], $kirim['kunci']);
        $tambah = $this->kirimSebagaiAdmin($alamat . '/tambah', $kirim);
        $this->assertJendelaDialihkan($tambah, $alamat . '#daftar-seri', 'Peserta ditambahkan');

        $sisa = (new SeriLintasan())->tertinggal((new SeriLintasan())->babak($babak['penyisihan']));
        $this->assertSame(['a:' . $atlet[5]], array_column($sisa, 'kunci'));
        $this->assertSame(1, (new SeriLintasan())->jumlahTertinggal((new HasilLomba())->nomor($this->idInduk['lari60putra']), $babak['penyisihan']));

        // Tidak ikut tidak dianggap tertinggal.
        $this->db->table('atlet')->where('id', $atlet[5])->update(['ikut' => 0]);
        $this->assertSame([], (new SeriLintasan())->tertinggal((new SeriLintasan())->babak($babak['penyisihan'])));
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/seri'))->query('//*[@data-tertinggal-baris]')->length);

        // Babak lanjutan tidak diperiksa: pesertanya dipilih panitia.
        $this->db->table('atlet')->where('id', $atlet[5])->update(['ikut' => 1]);
        (new HasilLomba())->aturPeserta($babak['final'], ['a:' . $atlet[0]]);
        $this->assertSame([], (new SeriLintasan())->tertinggal((new SeriLintasan())->babak($babak['final'])));

        // Dikunci: daftar tetap tampil, tanpa tombol Tambah.
        (new SeriLintasan())->geser($babak['penyisihan'], []);
        $this->assertNull((new SeriLintasan())->kunci($babak['penyisihan'], true));
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame(1, $xpath->query('//*[@data-tertinggal]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-tertinggal]//form')->length);
    }

    public function testTempatKosongMenurutCaraStart(): void
    {
        // Babak lanjutan (ada babak sebelumnya): menurut urutan lintasan unggulan.
        $lintasan = ['sebelum' => ['id' => 1], 'aturan' => ['cara_start' => CaraStart::LINTASAN, 'lintasan' => true, 'tempat' => 8, 'urutan' => '3,4,5,6;7,8;1,2']];
        $peserta  = static fn (array $tempat): array => array_map(static fn (array $t): array => ['seri' => $t[0], 'lintasan' => $t[1]], $tempat);
        $penuh    = array_map(static fn (int $l): array => [1, $l], range(1, 8));

        $this->assertSame(['seri' => 1, 'lintasan' => 3], SeriLintasan::tempatKosong($lintasan, []));
        // Heat 2 paling sedikit; lintasan 3 dan 4 terpakai, jadi 5.
        $this->assertSame(['seri' => 2, 'lintasan' => 5], SeriLintasan::tempatKosong($lintasan, $peserta([...$penuh, [2, 3], [2, 4]])));
        // Semua penuh: heat baru.
        $this->assertSame(['seri' => 3, 'lintasan' => 3], SeriLintasan::tempatKosong($lintasan, $peserta([...$penuh, ...array_map(static fn (int $l): array => [2, $l], range(1, 8))])));
        // Heat kosong di tengah dipakai dulu; yang belum dibagi tidak dihitung.
        $this->assertSame(['seri' => 2, 'lintasan' => 3], SeriLintasan::tempatKosong($lintasan, [...$peserta([[1, 3], [3, 3]]), ['seri' => null, 'lintasan' => null]]));

        // Babak pertama (K333): lintasan kosong terkecil, jadi tetap berurutan dari 1.
        $pertama = ['sebelum' => null] + $lintasan;
        $this->assertSame(['seri' => 1, 'lintasan' => 1], SeriLintasan::tempatKosong($pertama, []));
        $this->assertSame(['seri' => 2, 'lintasan' => 3], SeriLintasan::tempatKosong($pertama, $peserta([...$penuh, [2, 1], [2, 2]])));
        $this->assertSame(['seri' => 3, 'lintasan' => 1], SeriLintasan::tempatKosong($pertama, $peserta([...$penuh, ...array_map(static fn (int $l): array => [2, $l], range(1, 8))])));
        // Kanga's Escape 4 lintasan per heat: heat 2 berisi 3 regu mendapat lintasan 4.
        $kanga = ['sebelum' => null, 'aturan' => ['tempat' => 4, 'urutan' => '2,3;1,4'] + $lintasan['aturan']];
        $this->assertSame(['seri' => 2, 'lintasan' => 4], SeriLintasan::tempatKosong($kanga, $peserta([[1, 1], [1, 2], [1, 3], [1, 4], [2, 1], [2, 2], [2, 3]])));

        $bersama = ['aturan' => ['cara_start' => CaraStart::BERSAMA, 'lintasan' => false, 'tempat' => 8, 'urutan' => null]];
        $this->assertSame(['seri' => 2, 'lintasan' => 3], SeriLintasan::tempatKosong($bersama, $peserta([[1, 1], [1, 2], [1, 3], [2, 1], [2, 2]])));

        $lapangan = ['aturan' => ['cara_start' => CaraStart::LAPANGAN, 'lintasan' => false, 'tempat' => 8, 'urutan' => null]];
        $this->assertSame(['seri' => 1, 'lintasan' => 5], SeriLintasan::tempatKosong($lapangan, $peserta([[1, 1], [1, 2], [1, 3], [1, 4]])));
        $this->assertSame('urutan 5', SeriLintasan::teksTempat($lapangan, ['seri' => 1, 'lintasan' => 5]));
        $this->assertSame('heat 2 lintasan 5', SeriLintasan::teksTempat($lintasan, ['seri' => 2, 'lintasan' => 5]));
    }

    // ---------- Alur babak: hasil apa adanya dan susun babak berikut (K196, K197) ----------

    public function testHasilApaAdanyaLaluPanitiaMenyusunFinal(): void
    {
        $babak = $this->penyisihanDanFinal(12);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak['penyisihan'], ['benih' => 99]);
        $baris = $this->barisHasil($babak['penyisihan']);
        $this->assertSame([1 => 6, 2 => 6], $this->hitungPerSeri($baris));

        // Juri mengisi peringkat yang sengaja terbalik dari urutan waktu:
        // babak dua heat dihitung sistem dari prestasi semua heat, isian
        // peringkat diabaikan (K336).
        $isian     = [];
        $peringkat = [];
        $urutKe    = 0;

        foreach ($baris as $b) {
            $peringkat[$b['id']] = $urutKe;
            $isian[$b['id']]     = ['prestasi' => number_format((900 + 10 * $urutKe) / 100, 2, ',', ''), 'keterangan' => '', 'peringkat' => (string) (12 - $urutKe), 'urutan_tiba' => '1', 'lintasan' => (string) $b['lintasan']];
            $urutKe++;
        }

        // Satu DNS: peringkat isiannya dikosongkan.
        $dns         = array_key_first($isian);
        $isian[$dns] = ['prestasi' => '', 'keterangan' => 'DNS', 'peringkat' => '12', 'urutan_tiba' => '', 'lintasan' => (string) $baris[0]['lintasan']];
        unset($peringkat[$dns]);
        $this->assertSame([], (new HasilLomba())->simpanHasil($babak['penyisihan'], $isian));

        $tersimpan = array_column($this->db->table('hasil')->select('id, peringkat')->where('babak_id', $babak['penyisihan'])->get()->getResultArray(), 'peringkat', 'id');
        $this->assertNull($tersimpan[$dns]);
        unset($tersimpan[$dns]);
        ksort($tersimpan);
        ksort($peringkat);
        $this->assertSame(array_map('strval', $peringkat), array_map('strval', $tersimpan));

        // Tidak ada babak berikut otomatis.
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $babak['final'])->countAllResults());

        // Halaman susun: urut peringkat gabungan, yang tanpa peringkat di akhir; Final terpilih.
        $halaman = $this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/susun');
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $calon = array_map(static fn (DOMElement $e): string => $e->getAttribute('data-calon-lolos'), iterator_to_array($xpath->query('//*[@data-calon-lolos]')));
        asort($peringkat);
        $atlet  = array_column($baris, 'atlet_id', 'id');
        $urutan = array_values(array_map(static fn (int $id): string => 'a:' . $atlet[$id], array_keys($peringkat)));
        $this->assertSame([...$urutan, 'a:' . $atlet[$dns]], $calon);
        $this->assertSame(1, $xpath->query('//input[@name="tujuan"][@value="' . $babak['final'] . '"][@checked]')->length);
        // Lari 60 m dua heat ke Final (K406): usulan 3 kedatangan teratas tiap heat (Q) + 2 waktu terbaik (q) tercentang.
        $usul = (new SeriLintasan())->usulLolos((new SeriLintasan())->babak($babak['penyisihan']), (new SeriLintasan())->calonSusun((new SeriLintasan())->babak($babak['penyisihan'])))['Final'];
        $this->assertCount(6, $usul['Q']);
        $this->assertCount(2, $usul['q']);
        $dicentang = array_map(static fn (DOMElement $e): string => $e->getAttribute('value'), iterator_to_array($xpath->query('//input[@name="lolos[]"][@checked]')));
        sort($dicentang);
        $harapanUsul = [...$usul['Q'], ...$usul['q']];
        sort($harapanUsul);
        $this->assertSame($harapanUsul, $dicentang);
        $kotakUsul = $xpath->query('//*[@data-usul-lolos="Final"][not(contains(@class, "hidden"))]')->item(0);
        $this->assertNotNull($kotakUsul);
        $this->assertStringContainsString('3 kedatangan teratas tiap heat (Q) + 2 waktu terbaik berikutnya (q)', $kotakUsul->textContent);
        $this->assertStringContainsString('Usulan: 6 Q + 2 q = 8 atlet.', preg_replace('/\s+/', ' ', $kotakUsul->textContent));
        $this->assertSame(8, $xpath->query('//*[@data-tanda-usul="Final"]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="tujuan"][@data-jenis-tujuan="Final"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-usul-sama]')->length);

        // Galat: belum ada yang dicentang, banyak seri tidak muat, babak tujuan salah.
        $alamat = 'admin/seri/babak/' . $babak['penyisihan'] . '/susun';
        $galat  = $this->kirimSebagaiAdmin($alamat, ['tujuan' => (string) $babak['final'], 'jumlah_seri' => '']);
        $galat->assertRedirectTo(site_url($alamat));
        $galat->assertSessionHas('galat_susun', ['kunci' => 'Centang dulu atlet yang lolos.']);
        $galat = $this->kirimSebagaiAdmin($alamat, ['tujuan' => (string) $babak['final'], 'lolos' => array_slice($urutan, 0, 4), 'jumlah_seri' => '5']);
        $galat->assertSessionHas('galat_susun', ['jumlah_seri' => 'Banyak heat untuk 4 atlet harus 1 sampai 4. Kosongkan supaya dipilih otomatis.']);
        $galat = $this->kirimSebagaiAdmin($alamat, ['tujuan' => '999999', 'lolos' => array_slice($urutan, 0, 4)]);
        $this->assertArrayHasKey('tujuan', (array) $_SESSION['galat_susun']);
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $babak['final'])->countAllResults());

        // Panitia mencentang 8 atlet (urutan kiriman tidak berpengaruh) langsung ke Final.
        $lolos = array_slice($urutan, 0, 8);
        $susun = $this->kirimSebagaiAdmin($alamat, ['tujuan' => (string) $babak['final'], 'lolos' => array_reverse($lolos), 'jumlah_seri' => '']);
        $this->assertBerhasilDialihkan($susun, 'admin/seri/babak/' . $babak['final'] . '#daftar-seri', 'Yang lolos sudah disusun. 8 peserta dibagi ke 1 heat menurut aturan bagi babak "Final lari dan estafet satu heat": lintasan tetap menurut peringkat 4,5,3,6,2,7,1,8. Periksa dan geser bila perlu, lalu kunci daftarnya.');

        $final = $this->barisHasil($babak['final']);
        $this->assertCount(8, $final);
        $this->assertSame([1 => 8], $this->hitungPerSeri($final));
        $kunciFinal = array_map(static fn (array $b): string => 'a:' . $b['atlet_id'], $final);
        sort($kunciFinal);
        $harapan = $lolos;
        sort($harapan);
        $this->assertSame($harapan, $kunciFinal);

        // Final lari satu heat (F17-25, K350): peringkat 1 lintasan 4, 2 lintasan 5, 3 lintasan 3, … 8 lintasan 8.
        $lajur = array_column(array_map(static fn (array $b): array => ['k' => 'a:' . $b['atlet_id'], 'l' => (int) $b['lintasan']], $final), 'l', 'k');
        $this->assertSame([4, 5, 3, 6, 2, 7, 1, 8], array_map(static fn (string $k): int => $lajur[$k], $lolos));

        // Tanda lolos pilihan panitia menurut aturan lolos (K406): kedatangan 1–3 di heatnya Q, lainnya q.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']));
        $tandaQ = $xpath->query('//*[@data-tanda-lolos="Q"]')->length;
        $this->assertSame(8, $tandaQ + $xpath->query('//*[@data-tanda-lolos="q"]')->length);
        $this->assertGreaterThanOrEqual(2, $tandaQ, 'Juara tiap heat ada di 8 terbaik, jadi Q.');
        $pen    = (new SeriLintasan())->babak($babak['penyisihan']);
        $tanda  = (new SeriLintasan())->lolosDari($pen);
        $plHeat = array_column((new SeriLintasan())->calonSusun($pen), 'pl_heat', 'kunci');
        $this->assertCount(8, $tanda);
        $this->assertSame(array_map(static fn (string $k): string => $plHeat[$k] <= 3 ? 'Q' : 'q', array_keys($tanda)), array_values($tanda));
        // Tanpa aturan lolos: semua q (K371).
        AturanLolos::simpan([]);
        $this->assertSame(['q'], array_values(array_unique((new SeriLintasan())->lolosDari((new SeriLintasan())->babak($babak['penyisihan'])))));
        AturanLolos::simpan(AturanLolos::BAWAAN);
        $this->assertStringContainsString('8 lolos ke Final, dipilih panitia', (string) $xpath->query('//*[@data-lolos-berlaku]')->item(0)?->textContent);

        // Menyimpan hasil penyisihan lagi tidak mengubah Final.
        (new SeriLintasan())->geser($babak['final'], [$final[0]['id'] => ['seri' => '', 'lintasan' => '']]);
        (new HasilLomba())->simpanHasil($babak['penyisihan'], $isian);
        $this->assertNull(array_column($this->barisHasil($babak['final']), null, 'id')[$final[0]['id']]['seri'], 'Geseran admin di Final tetap.');

        // Membuka susun lagi: yang sudah masuk Final tercentang.
        $this->assertSame(8, $this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//input[@name="lolos[]"][@checked]')->length);

        // Final yang sudah berhasil tidak bisa dipilih lagi; babak baru dua seri dari 10 atlet.
        (new HasilLomba())->simpanHasil($babak['final'], [$final[1]['id'] => ['prestasi' => '9,10', 'keterangan' => '', 'peringkat' => '1']]);
        $this->assertSame([], (new SeriLintasan())->tujuanSusun((new SeriLintasan())->babak($babak['penyisihan'])));
        // K208: babak baru hanya Semi final atau Final; Final sudah ada, jadi tinggal Semi final.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin($alamat));
        $this->assertSame(['baru:Semi final'], array_map(static fn (DOMElement $e): string => $e->getAttribute('value'), iterator_to_array($xpath->query('//input[@name="tujuan"]'))));
        $tolak = $this->kirimSebagaiAdmin($alamat, ['tujuan' => 'baru:Perempat final', 'lolos' => array_slice($urutan, 0, 10)]);
        $tolak->assertSessionHas('galat_susun', ['nama_baru' => 'Pilih jenis babak baru: Semi final.']);
        $baru = $this->kirimSebagaiAdmin($alamat, ['tujuan' => 'baru:Semi final', 'lolos' => array_slice($urutan, 0, 10), 'jumlah_seri' => '2']);
        $semi = (int) $this->db->table('babak')->where('nomor_lomba_id', $this->idInduk['lari60putra'])->where('nama', 'Semi final')->get()->getRow()->id;
        $this->assertBerhasilDialihkan($baru, 'admin/seri/babak/' . $semi . '#daftar-seri', 'Yang lolos sudah disusun. 10 peserta dibagi ke 2 heat menurut aturan bagi babak "Babak lanjutan lari dan estafet": heat bergiliran lurus menurut peringkat, lintasan diacak. Periksa dan geser bila perlu, lalu kunci daftarnya.');
        $this->assertSame([1 => 5, 2 => 5], $this->hitungPerSeri($this->barisHasil($semi)));
        // Halaman heat Semi final: peringkat dan hasil babak sebelumnya, kolom sendiri, hanya di web (F17-26, K352).
        $xSemi = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/babak/' . $semi));
        $this->assertSame(10, $xSemi->query('//*[@data-asal-sebelum]')->length);
        $this->assertSame('#1', trim((string) $xSemi->query('//*[@data-asal-sebelum="' . $urutan[0] . '"]//*[@data-peringkat-sebelum]')->item(0)?->textContent));
        $this->assertSame(1, $xSemi->query('//*[@data-catatan-asal]')->length);
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan']))->query('//*[@data-asal-sebelum]')->length, 'Babak pertama tanpa kolom asal.');

        // Semi final bergiliran: heat 1 peringkat 1, 3, 5, 7, 9; heat 2 peringkat 2, 4, 6, 8, 10.
        $heatSemi = array_column(array_map(static fn (array $b): array => ['k' => 'a:' . $b['atlet_id'], 's' => (int) $b['seri']], $this->barisHasil($semi)), 's', 'k');
        $this->assertSame([1, 2, 1, 2, 1, 2, 1, 2, 1, 2], array_map(static fn (string $k): int => $heatSemi[$k], array_slice($urutan, 0, 10)));
        $this->assertSame([], (new SeriLintasan())->babakBaruSusun((new SeriLintasan())->babak($babak['penyisihan'])), 'Semi final dan Final sudah ada.');
        $this->assertSame([], (new SeriLintasan())->babakBaruSusun((new SeriLintasan())->babak($semi)), 'Final sudah ada.');

        // Bagan admin per nomor.
        $nomor = $this->bukaSebagaiAdmin('admin/seri/nomor/' . $this->idInduk['lari60putra']);
        $nomor->assertOK();
        $this->assertSame(3, $this->xpathDari($nomor)->query('//*[@data-bagan-babak]')->length);
    }

    public function testPengaturanAturanBagiBabak(): void
    {
        $alamat  = 'admin/pengaturan/aturan-bagi';
        $halaman = $this->bukaSebagaiAdmin($alamat);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(['1', '2', 'baru'], array_map(static fn (DOMElement $e): string => $e->getAttribute('data-aturan-baris'), iterator_to_array($xpath->query('//*[@data-aturan-baris]'))));
        $this->assertSame('4,5,3,6,2,7,1,8', $xpath->query('//input[@name="aturan[0][urutan]"]')->item(0)?->getAttribute('value'));
        $this->assertSame(0, $xpath->query('//*[@data-aturan-bawaan]')->length, 'Masih bawaan: tanpa tombol kembali ke bawaan.');
        $this->assertGreaterThanOrEqual(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan'))->query('//a[contains(@href, "admin/pengaturan/aturan-bagi")]')->length);

        // Galat: urutan lintasan berulang; isian tetap.
        $isian = [
            ['nama' => 'Final lari', 'kata' => 'Lari', 'babak' => 'Final', 'posisi' => '2', 'heat_min' => '1', 'heat_max' => '1', 'heat' => 'bergiliran', 'lintasan' => 'tetap', 'urutan' => '4,4'],
            ['nama' => 'Semi final semua', 'kata' => '', 'babak' => 'Semi final', 'posisi' => '1', 'heat_min' => '', 'heat_max' => '', 'heat' => 'zigzag', 'lintasan' => 'acak', 'urutan' => ''],
            ['nama' => '', 'kata' => '', 'babak' => 'lanjutan', 'posisi' => '', 'heat_min' => '', 'heat_max' => '', 'heat' => 'bergiliran', 'lintasan' => 'acak', 'urutan' => ''],
        ];
        $salah = $this->kirimSebagaiAdmin($alamat, ['aturan' => $isian]);
        $salah->assertOK();
        $salah->assertSee('Urutan lintasan aturan 2: setiap lintasan hanya boleh disebut sekali.');
        $this->assertSame(AturanBagi::BAWAAN, AturanBagi::semua());

        // Simpan: urut menurut isian Urutan, baris kosong dilewati.
        $isian[0]['urutan'] = '4,5,3,6';
        $simpan = $this->kirimSebagaiAdmin($alamat, ['aturan' => $isian]);
        $simpan->assertRedirectTo(site_url($alamat));
        $this->assertSame(['Semi final semua', 'Final lari'], array_column(AturanBagi::semua(), 'nama'));
        $this->assertSame('zigzag', AturanBagi::pilih(['nama' => 'Kanga Run'], 'Semi final', false, 3)['heat'] ?? null);
        $this->assertNull(AturanBagi::pilih(['nama' => 'Estafet 4 × 50 m'], 'Final', true, 1));

        // Halaman Heat nomor menyebut aturannya; hapus satu, lalu kembali ke bawaan.
        $nomor = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/nomor/' . $this->idInduk['lari60putra']));
        $this->assertSame(2, $nomor->query('//*[@data-aturan-bagi-nomor]/li')->length);
        $this->kirimSebagaiAdmin($alamat, ['aturan' => [['hapus' => '1'] + $isian[1], $isian[0]]]);
        $this->assertSame(['Final lari'], array_column(AturanBagi::semua(), 'nama'));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//*[@data-aturan-bawaan]')->length);
        $this->kirimSebagaiAdmin($alamat . '/bawaan', [])->assertRedirectTo(site_url($alamat));
        $this->assertSame(AturanBagi::BAWAAN, AturanBagi::semua());

        $this->assertBelumMasukDialihkan($alamat);
        $this->assertBelumMasukDialihkan($alamat, 'post');
    }

    public function testPengaturanAturanLolos(): void
    {
        $alamat  = 'admin/pengaturan/aturan-lolos';
        $halaman = $this->bukaSebagaiAdmin($alamat);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(['1', '2', '3', '4', '5', 'baru'], array_map(static fn (DOMElement $e): string => $e->getAttribute('data-aturan-baris'), iterator_to_array($xpath->query('//*[@data-aturan-baris]'))));
        $this->assertSame('3', $xpath->query('//input[@name="aturan[0][juara]"]')->item(0)?->getAttribute('value'));
        $this->assertSame('400', $xpath->query('//input[@name="aturan[0][jarak_max]"]')->item(0)?->getAttribute('value'));
        $this->assertStringContainsString('Nomor Lari 60–400 m · Final · dari 6 heat atau lebih: 8 waktu terbaik gabungan semua heat (q).', (string) $xpath->query('//*[@data-aturan-baris="5"]//*[@data-ringkasan-aturan]')->item(0)?->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-aturan-bawaan]')->length, 'Masih bawaan: tanpa tombol kembali ke bawaan.');
        $this->assertGreaterThanOrEqual(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan'))->query('//a[contains(@href, "admin/pengaturan/aturan-lolos")]')->length);

        // Galat: tidak meloloskan siapa pun; isian tetap.
        $isian = [
            ['nama' => 'Final lari 3 heat', 'kata' => 'Lari', 'jarak_min' => '60', 'jarak_max' => '400', 'babak' => 'Final', 'posisi' => '2', 'heat_min' => '3', 'heat_max' => '3', 'juara' => '0', 'waktu' => ''],
            ['nama' => 'Semi final semua', 'kata' => '', 'jarak_min' => '', 'jarak_max' => '', 'babak' => 'Semi final', 'posisi' => '1', 'heat_min' => '', 'heat_max' => '', 'juara' => '2', 'waktu' => '4'],
            ['nama' => '', 'kata' => '', 'jarak_min' => '', 'jarak_max' => '', 'babak' => 'Final', 'posisi' => '', 'heat_min' => '', 'heat_max' => '', 'juara' => '', 'waktu' => ''],
        ];
        $salah = $this->kirimSebagaiAdmin($alamat, ['aturan' => $isian]);
        $salah->assertOK();
        $salah->assertSee('Aturan 2 belum meloloskan siapa pun.');
        $this->assertSame(AturanLolos::BAWAAN, AturanLolos::semua());

        // Simpan: urut menurut isian Prioritas, baris kosong dilewati.
        $isian[0]['juara'] = '2';
        $isian[0]['waktu'] = '2';
        $simpan = $this->kirimSebagaiAdmin($alamat, ['aturan' => $isian]);
        $simpan->assertRedirectTo(site_url($alamat));
        $this->assertSame(['Semi final semua', 'Final lari 3 heat'], array_column(AturanLolos::semua(), 'nama'));
        $this->assertSame(4, AturanLolos::pilih(['nama' => 'Estafet 4 × 100 m', 'jenis_hasil' => JenisHasil::WAKTU], 'Semi final', 2)['waktu'] ?? null);
        $this->assertNull(AturanLolos::pilih(['nama' => 'Lari 60 m', 'jenis_hasil' => JenisHasil::WAKTU], 'Final', 2));

        // Hapus satu, lalu kembali ke bawaan.
        $this->kirimSebagaiAdmin($alamat, ['aturan' => [['hapus' => '1'] + $isian[1], $isian[0]]]);
        $this->assertSame(['Final lari 3 heat'], array_column(AturanLolos::semua(), 'nama'));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//*[@data-aturan-bawaan]')->length);
        $this->kirimSebagaiAdmin($alamat . '/bawaan', [])->assertRedirectTo(site_url($alamat));
        $this->assertSame(AturanLolos::BAWAAN, AturanLolos::semua());

        $this->assertBelumMasukDialihkan($alamat);
        $this->assertBelumMasukDialihkan($alamat, 'post');
    }

    public function testSusunFinalWaktuSamaDiBatasDiserahkanKePanitia(): void
    {
        $babak = $this->penyisihanDanFinal(12);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan'], ['benih' => 99]);
        $baris = $this->barisHasil($babak['penyisihan']);
        $isian = [];

        // Semua berwaktu sama per pasangan heat: heat 1 dan heat 2 kedatangan yang sama berwaktu sama.
        $ke = [1 => 0, 2 => 0];

        foreach ($baris as $b) {
            $urut            = $ke[(int) $b['seri']]++;
            $isian[$b['id']] = ['prestasi' => number_format((900 + 10 * $urut) / 100, 2, ',', ''), 'keterangan' => '', 'peringkat' => '', 'urutan_tiba' => (string) ($urut + 1), 'lintasan' => (string) $b['lintasan']];
        }

        $this->assertSame([], (new HasilLomba())->simpanHasil($babak['penyisihan'], $isian));

        // Q: 3 teratas tiap heat (6); q: dua tempat, tetapi kedatangan 4 kedua heat berwaktu sama dan
        // berebut dua tempat, lalu masih pas: keduanya q. Kedatangan 5 tidak masuk.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/susun'));
        $this->assertSame(8, $xpath->query('//input[@name="lolos[]"][@checked]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-usul-sama]')->length);

        // Aturan 1 waktu terbaik: dua kedatangan 4 berebut satu tempat, panitia yang memutuskan.
        AturanLolos::simpan([['juara' => 3, 'waktu' => 1] + AturanLolos::BAWAAN[0]]);
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/susun'));
        $this->assertSame(6, $xpath->query('//input[@name="lolos[]"][@checked]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-usul-sama]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-tanda-usul="Final"][contains(., "Prestasi sama")]')->length);
    }

    public function testBagiDitolakBilaSudahAdaPrestasi(): void
    {
        $babak = $this->penyisihanDanFinal(4);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan']);
        $baris = $this->barisHasil($babak['penyisihan']);
        (new HasilLomba())->simpanHasil($babak['penyisihan'], [$baris[0]['id'] => ['prestasi' => '9,50', 'keterangan' => '']]);

        $bagi = $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/bagi', []);
        $this->assertGagalDialihkan($bagi, 'admin/seri/babak/' . $babak['penyisihan'] . '#bagi-otomatis');
        $this->assertSame($baris[1]['seri'], $this->barisHasil($babak['penyisihan'])[1]['seri']);
    }

    // ---------- Publik ----------

    public function testHalamanPublikHanyaBabakDikunciDanTautanDiJadwal(): void
    {
        setting('HalamanDepan.tampil_seri', true);
        setting('HalamanDepan.tampil_jadwal', true);
        $babak = $this->penyisihanDanFinal(9);
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '08:00', 'lokasi' => 'Lintasan utama']);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan']);

        // Belum dikunci: 404 dan tanpa tautan.
        try {
            $this->get('jadwal/' . $babak['penyisihan']);
            $this->fail('Babak belum dikunci seharusnya 404.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }

        $jadwal = $this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI));
        $this->assertSame(0, $this->xpathDari($jadwal)->query('//a[@data-tautan-seri]')->length);

        (new SeriLintasan())->kunci($babak['penyisihan'], true);
        $jadwal = $this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI));
        $this->assertGreaterThan(0, $this->xpathDari($jadwal)->query('//a[@data-tautan-seri][@href="' . site_url('jadwal/' . $babak['penyisihan']) . '"]')->length);
        // Tabel layar lebar: Daftar heat dan Hasil kolom sendiri, satu baris (F17-13).
        $tabel = $this->xpathDari($jadwal);
        $this->assertSame(1, $tabel->query('//table[@data-tabel-jadwal]//th[@data-kolom-seri][normalize-space()="Daftar heat"][contains(@class, "whitespace-nowrap")]')->length);
        $this->assertSame(1, $tabel->query('//table[@data-tabel-jadwal]//th[@data-kolom-hasil][normalize-space()="Hasil"]')->length);
        $this->assertSame(1, $tabel->query('//table[@data-tabel-jadwal]//tr[@data-babak="' . $babak['penyisihan'] . '"]/td[@data-sel-seri]/a[@data-tautan-seri][contains(@class, "whitespace-nowrap")]')->length);
        $this->assertSame(1, $tabel->query('//table[@data-tabel-jadwal]//tr[@data-babak="' . $babak['penyisihan'] . '"]/td[@data-sel-hasil][not(.//a[@data-tautan-seri])][contains(., "Hasil menyusul")]')->length);

        $halaman = $this->get('jadwal/' . $babak['penyisihan']);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(2, $xpath->query('//*[@data-daftar-seri]/section[@data-seri]')->length);
        $this->assertSame(9, $xpath->query('//*[@data-daftar-seri]//li[@data-peserta]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-bagan-babak]')->length);
        $this->assertStringContainsString('Lintasan utama', $halaman->getBody());
        // Final belum dikunci: pesertanya belum diumumkan, tanpa tanda lolos.
        $this->assertSame(0, $xpath->query('//*[@data-bagan-babak="' . $babak['final'] . '"]//li[@data-peserta-bagan]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-tanda-lolos]')->length);
        $this->assertStringNotContainsString('NISN', $halaman->getBody());

        try {
            $this->get('jadwal/' . $babak['final']);
            $this->fail('Final belum dikunci seharusnya 404.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    public function testHalamanBabakRingkasLompatHeatDanCariAtlet(): void
    {
        setting('HalamanDepan.tampil_seri', true);
        $babak = $this->penyisihanDanFinal(20);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak['penyisihan'], ['jumlah_seri' => 3]);
        $this->assertNull($seri->kunci($babak['penyisihan'], true));

        $halaman = $this->get('jadwal/' . $babak['penyisihan']);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(3, $xpath->query('//*[@data-daftar-seri]/section[@data-seri]')->length);

        // Alur babak hanya ringkasan: tanpa nama atlet yang sudah tertulis di heat (K303 butir 5).
        $this->assertSame(0, $xpath->query('//*[@data-bagan]//*[@data-peserta-bagan]')->length);
        $bagan = (string) $xpath->query('//*[@data-bagan]')->item(0)?->textContent;
        foreach ($xpath->query('//*[@data-daftar-seri]//li[@data-peserta]//span[contains(@class, "font-bold")]') as $nama) {
            $this->assertStringNotContainsString(trim($nama->textContent), $bagan);
        }
        $this->assertGreaterThan(0, $xpath->query('//*[@data-daftar-seri]//li[@data-peserta]//span[contains(@class, "font-bold")]')->length);
        $this->assertSame('3 heat · 20 atlet', trim((string) $xpath->query('//*[@data-bagan-babak="' . $babak['penyisihan'] . '"]//*[@data-ringkas-bagan]')->item(0)?->textContent));
        $this->assertSame(0, $xpath->query('//*[@data-lolos-bagan]')->length);

        // Halaman publik cukup judul: arti Q dan penjelasan peringkat gabungan tidak ditulis, terbuka
        // maupun terlipat (penjelasannya di Bantuan).
        $this->assertSame(0, $xpath->query('//details[@data-keterangan]')->length);
        $this->assertStringNotContainsString('berarti lolos ke babak berikutnya', $xpath->query('//main')->item(0)->textContent);
        $this->assertStringNotContainsString('Peringkatnya digabung', $xpath->query('//main')->item(0)->textContent);

        // Lompat antar-heat (lebih dari 2 heat), target berjangkar dengan scroll-margin.
        $lompat = $xpath->query('//nav[@data-lompat-seri]//a');
        $this->assertSame(['#seri-1', '#seri-2', '#seri-3'], array_map(static fn (DOMElement $a): string => $a->getAttribute('href'), iterator_to_array($lompat)));
        $this->assertSame('Heat 1', trim($lompat->item(0)->textContent));
        $this->assertStringContainsString('target-jangkar', $xpath->query('//section[@id="seri-2"]')->item(0)->getAttribute('class'));

        // Cari atlet: kotak tersembunyi sampai skrip memasangnya; baris membawa teks cari.
        $this->assertSame(1, $xpath->query('//*[@data-cari-atlet][@hidden][@data-cari-wadah="[data-daftar-seri]"][@data-cari-baris="[data-peserta]"]//input[@type="search"][@data-cari-atlet-isian]')->length);
        $this->assertStringContainsString('js/cari-atlet.js', $halaman->getBody());
        $pertama = $xpath->query('//*[@data-daftar-seri]//li[@data-peserta]')->item(0);
        $this->assertStringContainsString(trim($xpath->query('.//span[contains(@class, "font-bold")]', $pertama)->item(0)->textContent), $pertama->getAttribute('data-cari'));

    }

    public function testAlurBabakPublikMenulisYangLolosSetelahTerbit(): void
    {
        setting('HalamanDepan.tampil_seri', true);
        $babak = $this->penyisihanDanFinal(12);
        $seri  = new SeriLintasan();
        $seri->bagiOtomatis($babak['penyisihan'], ['benih' => 7]);
        $seri->kunci($babak['penyisihan'], true);
        $baris = $this->barisHasil($babak['penyisihan']);
        $isian = [];

        foreach ($baris as $i => $b) {
            $isian[$b['id']] = ['prestasi' => number_format((900 + 10 * $i) / 100, 2, ',', ''), 'keterangan' => '', 'peringkat' => (string) ($i + 1), 'urutan_tiba' => '1', 'lintasan' => (string) $b['lintasan']];
        }

        $this->assertSame([], (new HasilLomba())->simpanHasil($babak['penyisihan'], $isian));
        // Tanpa aturan lolos yang cocok, yang lolos dari babak beberapa heat bertanda q (K371).
        AturanLolos::simpan([]);
        $lolos = array_map(static fn (array $b): string => 'a:' . $b['atlet_id'], array_slice($baris, 0, 4));
        $this->kirimSebagaiAdmin('admin/seri/babak/' . $babak['penyisihan'] . '/susun', ['tujuan' => (string) $babak['final'], 'lolos' => $lolos, 'jumlah_seri' => '']);

        // Belum terbit: tanpa daftar lolos.
        $this->assertSame(0, $this->xpathDari($this->get('jadwal/' . $babak['penyisihan']))->query('//*[@data-lolos-bagan]')->length);

        (new HasilLomba())->terbitkan($this->idInduk['lari60putra'], true);
        $xpath = $this->xpathDari($this->get('jadwal/' . $babak['penyisihan']));
        $this->assertSame(4, $xpath->query('//*[@data-bagan-babak="' . $babak['penyisihan'] . '"]//*[@data-lolos-bagan]/li[.//*[@data-tanda-lolos="q"]]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-bagan]//*[@data-peserta-bagan]')->length, 'Tetap tanpa daftar nama lengkap.');
        $this->assertSame(2, $xpath->query('//*[@data-daftar-seri]/section[@data-seri]')->length);
        $this->assertSame(0, $xpath->query('//nav[@data-lompat-seri]')->length, 'Dua heat: tanpa tautan lompat.');

        // Halaman hasil satu nomor: kotak cari yang sama, mencari baris tabel tampilan yang tampil.
        $hasil = $this->get('hasil/' . $this->idInduk['lari60putra']);
        $hasil->assertOK();
        $this->assertSame(1, $this->xpathDari($hasil)->query('//*[@data-hasil-nomor]//*[@data-cari-atlet][@hidden][@data-cari-wadah="[data-hasil-nomor]"][@data-cari-baris="tbody tr"]//input[@type="search"]')->length);
        $this->assertStringContainsString('js/cari-atlet.js', $hasil->getBody());
    }

    // ---------- Unduhan ----------

    public function testUnduhDaftarSeriPerNomorDanPerHari(): void
    {
        $babak = $this->penyisihanDanFinal(10);
        (new JadwalPertandingan())->simpan($babak['penyisihan'], ['tanggal' => self::HARI, 'jam_mulai' => '07:30', 'lokasi' => 'Lintasan utama']);
        (new SeriLintasan())->bagiOtomatis($babak['penyisihan']);

        $pdf = $this->bukaSebagaiAdmin('admin/seri/nomor/' . $this->idInduk['lari60putra'] . '/pdf');
        $pdf->assertOK();
        $this->assertStringStartsWith('application/pdf', $pdf->response()->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());
        $this->assertStringContainsString('filename="Daftar_Heat_', $pdf->response()->getHeaderLine('Content-Disposition'));

        $excel = $this->bukaSebagaiAdmin('admin/seri/hari/' . self::HARI . '/excel')->response();
        $this->assertInstanceOf(DownloadResponse::class, $excel);
        ob_start();
        $excel->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-seri-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            $lembar = IOFactory::load($berkas)->getSheet(0)->toArray();
        } finally {
            @unlink($berkas);
        }

        // Judul kolom memakai label laporan istilah (F15-13).
        $this->assertSame(['Nomor', 'Babak', 'Jadwal', Istilah::laporan('heat'), Istilah::laporan('lintasan'), Istilah::laporan('bib'), 'Nama/Regu', 'Anggota', Istilah::laporan('sekolah'), Istilah::laporan('prestasi')], $lembar[0]);
        $this->assertCount(11, $lembar);
        $this->assertSame(Istilah::babak('Penyisihan', 'laporan'), $lembar[1][1]);

        $this->bukaSebagaiAdmin('admin/seri/hari/' . self::HARI . '/pdf')->assertOK();

        $seri = new SeriLintasan();
        $html = (new App\Libraries\Hasil\UnduhanSeri('Contoh', $seri->untukUnduhan($seri->babakHari(self::HARI))))->html();
        $this->assertStringContainsString('Heat 2 (5 atlet)', $html);
        $this->assertStringContainsString('07.30', $html);
        $this->assertStringNotContainsString('WIB', $html);
        $this->assertStringContainsString('Belum dikunci', $html);
        $this->assertSame([self::HARI], $seri->hariDibagi());

        $indeks = $this->bukaSebagaiAdmin('admin/seri');
        $this->assertSame(2, $this->xpathDari($indeks)->query('//*[@data-unduh-hari-seri]//a[not(@data-kertas)]')->length);

        $this->expectException(PageNotFoundException::class);
        $this->bukaSebagaiAdmin('admin/seri/hari/2099-12-10/pdf');
    }

    // ---------- Pindah server ----------

    public function testPaketPindahServerMembawaSeri(): void
    {
        $babak = $this->penyisihanDanFinal(5);
        $seri  = new SeriLintasan();
        $seri->simpanAturanNomor($this->idInduk['lari60putra'], ['tempat_per_seri' => '6', 'urutan_lintasan' => '3,4;2,5;1,6']);
        $seri->bagiOtomatis($babak['penyisihan'], ['benih' => 31]);
        // Kolom lama aturan lolos (sebelum K196) tetap ikut paket supaya data lama terbaca.
        $this->db->table('babak')->where('id', $babak['penyisihan'])->update(['lolos_q' => 2, 'lolos_q_kecil' => 1]);
        $satu = $this->barisHasil($babak['penyisihan'])[0]['id'];
        $this->db->table('hasil')->where('id', $satu)->update(['peringkat' => 3, 'urutan_tiba' => 2]);
        $seri->kunci($babak['penyisihan'], true);
        $nisn   = array_column($this->db->table('atlet')->select('id, nisn')->get()->getResultArray(), 'nisn', 'id');
        $lama   = array_map(static fn (array $b): array => [$nisn[$b['atlet_id']], $b['seri'], $b['lintasan']], $this->barisHasil($babak['penyisihan']));
        $zip    = tempnam(sys_get_temp_dir(), 'milklife-paket-') . '.zip';

        try {
            // Cara start ikut paket (F15-09): frog tanpa babak tetap terbawa karena cara startnya diisi.
            $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['cara_start' => 'lapangan']);
            (new PaketPendaftaran())->ekspor($zip);
            $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->update(['tempat_per_seri' => null, 'urutan_lintasan' => null, 'cara_start' => null]);
            $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['cara_start' => 'bersama']);

            foreach (['hasil', 'babak', 'atlet_nomor', 'atlet', 'penanggung_jawab', 'pendaftaran'] as $tabel) {
                $this->db->table($tabel)->where('id >', 0)->delete();
            }

            (new PaketPendaftaran())->impor($zip);
        } finally {
            @unlink($zip);
        }

        $n = $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->get()->getRow();
        $this->assertSame(['6', '3,4;2,5;1,6', 'lintasan'], [$n->tempat_per_seri, $n->urutan_lintasan, $n->cara_start]);
        $this->assertSame('lapangan', $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->get()->getRow()->cara_start);
        $b = $this->db->table('babak')->where('nomor_lomba_id', $this->idInduk['lari60putra'])->where('nama', 'Penyisihan')->get()->getRow();
        $this->assertSame(['1', '2', '1', '31'], [$b->jumlah_seri, $b->lolos_q, $b->lolos_q_kecil, $b->benih]);
        $this->assertNotNull($b->seri_dikunci_pada);
        $this->assertSame(1, $this->db->table('hasil')->where('babak_id', $b->id)->where('peringkat', 3)->where('urutan_tiba', 2)->countAllResults(), 'Peringkat dan urutan tiba isian juri ikut paket.');

        $nisn = array_column($this->db->table('atlet')->select('id, nisn')->get()->getResultArray(), 'nisn', 'id');
        $baru = array_map(static fn (array $h): array => [$nisn[$h['atlet_id']], $h['seri'], $h['lintasan']], $this->barisHasil((int) $b->id));
        sort($lama);
        sort($baru);
        $this->assertCount(5, $baru);
        $this->assertSame($lama, $baru);
    }

    // ---------- Pembantu ----------

    /**
     * Penyisihan (kosong) dan Final (kosong) Lari 60 m putra, dengan `$atlet`
     * atlet Lunas dari tiga sekolah karangan.
     *
     * @return array{penyisihan: int, final: int}
     */
    private function penyisihanDanFinal(int $atlet): array
    {
        if ($atlet > 0) {
            $per  = intdiv($atlet, 3);
            $sisa = $atlet - 2 * $per;
            $this->sekolahDenganAtlet(['20000001' => $per, '20000002' => $per, '20000003' => $sisa]);
        }

        $hasil = new HasilLomba();

        return [
            'penyisihan' => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Penyisihan', false, 'kosong')['id'],
            'final'      => $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'],
        ];
    }

    /**
     * Pendaftaran Lunas per sekolah (NPSN => banyak atlet Lari 60 m putra).
     *
     * @param array<string, int> $sekolah
     *
     * @return list<int> id atlet
     */
    private function sekolahDenganAtlet(array $sekolah): array
    {
        $id = [];

        foreach ($sekolah as $npsn => $jumlah) {
            if ($jumlah < 1) {
                continue;
            }

            $p  = $this->buatPendaftaranPanel([
                'status'  => 'lunas',
                'sekolah' => ['npsn' => (string) $npsn, 'nama' => 'SD KARANGAN ' . $npsn],
                'atlet'   => array_map(fn (): array => $this->atletPanel(), range(1, $jumlah)),
            ]);
            $id = [...$id, ...$p['atlet']];
        }

        return $id;
    }

    /**
     * @return list<array{id: int, atlet_id: int, npsn: string, seri: int|null, lintasan: int|null}> urut id
     */
    private function barisHasil(int $babak): array
    {
        return array_map(static fn (array $h): array => [
            'id'       => (int) $h['id'],
            'atlet_id' => (int) $h['atlet_id'],
            'npsn'     => (string) $h['npsn'],
            'seri'     => $h['seri'] === null ? null : (int) $h['seri'],
            'lintasan' => $h['lintasan'] === null ? null : (int) $h['lintasan'],
        ], $this->db->table('hasil h')
            ->select('h.id, h.atlet_id, h.seri, h.lintasan, p.npsn')
            ->join('atlet a', 'a.id = h.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('h.babak_id', $babak)->orderBy('h.id')->get()->getResultArray());
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return array<int, int> seri => banyak peserta
     */
    private function hitungPerSeri(array $baris): array
    {
        $hitung = array_count_values(array_map(static fn (array $b): int => (int) $b['seri'], $baris));
        ksort($hitung);

        return $hitung;
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return array<string, array<int, int>> npsn => seri => banyak
     */
    private function sekolahPerSeri(array $baris): array
    {
        $hasil = [];

        foreach ($baris as $b) {
            $hasil[$b['npsn']][$b['seri']] = ($hasil[$b['npsn']][$b['seri']] ?? 0) + 1;
        }

        return $hasil;
    }
}
