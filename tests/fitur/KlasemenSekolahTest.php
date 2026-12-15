<?php

use App\Libraries\Bantuan\JawabanFaq;
use App\Libraries\Flyer\FlyerDitolak;
use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\UnduhanKlasemen;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\Istilah;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Klasemen sekolah per kelompok umur dari babak Final (F8-05, K124; F11-02,
 * K172 butir 2): halaman admin (semua nomor), halaman publik (hanya nomor
 * terbit), unduhan PDF dan Excel, gabungan kelompok umur di Pengaturan > Hasil.
 *
 * @internal
 */
final class KlasemenSekolahTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testHalamanAdminHanyaUntukAdmin(): void
    {
        foreach (['admin/klasemen', 'admin/klasemen/pdf', 'admin/klasemen/excel'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }
    }

    public function testKlasemenAdminSemuaNomorPublikHanyaTerbit(): void
    {
        // Data uji memuat nomor yang belum selesai: klasemen difinalkan admin supaya juara umum tampil (F17-10, K337).
        setting('Klasemen.status', 'final');
        $this->siapkanJuara();

        // Admin: kedua nomor dihitung; SD KARANGAN MAJU dua juara I.
        $admin = $this->bukaSebagaiAdmin('admin/klasemen');
        $admin->assertOK();
        $admin->assertSee('KU 10');
        $admin->assertSee('Klasemen dihitung per kelompok umur.');
        $admin->assertSee('Juara umum I');
        $admin->assertSee('belum terbit');
        $admin->assertSeeElement('#belum-terbit');

        $semua = (new HasilLomba())->klasemen();
        $this->assertSame(Klasemen::tandaiStatus(Klasemen::hitung((new HasilLomba())->juara(false, 8)), [], (new HasilLomba())->nomorBelumSelesai(), 'final'), $semua, 'Bawaan: metode medali, poin 7-5-4-3-2-1.');
        $this->assertSame(['SD KARANGAN MAJU', 'SD KARANGAN LAIN'], array_column($semua[$this->kunciKu10()]['baris'], 'sekolah'));
        $this->assertSame([2, 0], array_column($semua[$this->kunciKu10()]['baris'], 'emas'));

        // Publik: hanya Lari 60 m putra yang terbit.
        $publik = $this->get('hasil/klasemen');
        $publik->assertOK();
        $terbit = (new HasilLomba())->klasemen(true);
        $this->assertSame([1, 1], [$terbit[$this->kunciKu10()]['baris'][0]['emas'], $terbit[$this->kunciKu10()]['baris'][1]['perak']]);
        $publik->assertDontSee('belum terbit');
        // Cara menghitung tidak ditulis di halaman publik (penjelasannya di Bantuan).
        $publik->assertDontSee('juara I terbanyak');
        // Metode Medali: tanpa kolom poin (F17-16, K342).
        $publik->assertDontSee('data-kolom="poin"', null);
        $this->bukaSebagaiAdmin('admin/klasemen')->assertDontSee('data-kolom="poin"', null);
        $this->assertStringNotContainsString('>' . Istilah::laporan('poin') . '<', (new UnduhanKlasemen($terbit, true))->html());
        $publik->assertSee('SD KARANGAN LAIN');
        $publik->assertDontSee('data-medali-juara-umum');
        $this->get('hasil')->assertSee('Lihat klasemen sekolah');

        // Dengan berkas G9-06: piala di judul klasemen dan medali di samping lencana juara umum.
        foreach (['piala', 'medali-emas', 'medali-perak', 'medali-perunggu'] as $berkas) {
            $this->taruhGambarUji('layar/' . $berkas . '.webp');
        }

        $xpath = $this->xpathDari($this->get('hasil/klasemen'));
        $this->assertSame(1, $xpath->query('//section//h2/img[@data-piala-klasemen][contains(@src, "aset/gambar/layar/piala.webp")]')->length);
        $this->assertStringContainsString('medali-emas.webp', (string) $xpath->query('//tr[@data-juara-umum="1"]//img[@data-medali-juara-umum="1"]')->item(0)?->getAttribute('src'));
        $this->assertStringContainsString('medali-perak.webp', (string) $xpath->query('//tr[@data-juara-umum="2"]//img[@data-medali-juara-umum="2"]')->item(0)?->getAttribute('src'));

        // Unduhan.
        $this->assertStringStartsWith('%PDF', $this->get('hasil/klasemen/pdf')->response()->getBody());
        $this->assertStringStartsWith('%PDF', $this->bukaSebagaiAdmin('admin/klasemen/pdf')->response()->getBody());
        $this->assertStringContainsString('Juara umum I', (new UnduhanKlasemen($semua, false))->html());

        $lembar = $this->bacaExcel($this->bukaSebagaiAdmin('admin/klasemen/excel'));
        // Metode Medali: tanpa kolom poin (F17-16, K342).
        $this->assertSame(array_values(array_diff_key(UnduhanKlasemen::kolomExcel(), ['poin' => true])), $lembar[0]);
        $this->assertSame(['SD KARANGAN MAJU', '99999911', 2, 'Juara umum I'], [$lembar[1][1], (string) $lembar[1][2], (int) $lembar[1][3], $lembar[1][7]]);
    }

    public function testMetodePoinDipakaiDiSemuaTampilan(): void
    {
        $this->siapkanJuara();

        // Poin peringkat 2 dibuat sama dengan peringkat 1: KARANGAN MAJU (2 × juara I) dan KARANGAN LAIN
        // (2 × juara II) sama-sama 14 poin; pemecah seri juara I memenangkan KARANGAN MAJU.
        $simpan = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'poin', 'poin' => ['7', '7', '4', '3', '2', '1', '0', '0']]);
        $simpan->assertRedirectTo(site_url('admin/pengaturan/hasil'));
        $this->assertSame('poin', setting('Klasemen.metode'));
        $this->assertSame('7,7,4,3,2,1,0,0', setting('Klasemen.poin'));

        $baris = (new HasilLomba())->klasemen()[$this->kunciKu10()]['baris'];
        $this->assertSame(['SD KARANGAN MAJU', 'SD KARANGAN LAIN'], array_column($baris, 'sekolah'));
        $this->assertSame([14, 14], array_column($baris, 'poin'));
        $this->assertSame([1, 2], array_column($baris, 'peringkat'), 'Poin sama: juara I memecah seri.');

        $admin = $this->bukaSebagaiAdmin('admin/klasemen');
        $admin->assertSee('sekolah dengan poin terbanyak');
        $admin->assertSee('Poin');
        $admin->assertSee('data-kolom="poin"', null);
        $this->assertStringContainsString('>' . Istilah::laporan('poin') . '<', (new UnduhanKlasemen((new HasilLomba())->klasemen(), false))->html());

        $this->assertStringContainsString('sekolah dengan poin terbanyak', (new UnduhanKlasemen((new HasilLomba())->klasemen(), false))->html());
        $this->get('hasil/klasemen')->assertDontSee('sekolah dengan poin terbanyak');
        $this->assertSame('poin', (new IsiHalamanDepan())->hasilTerbaru()['metode']);
        $this->assertSame([7, 7], array_column((new IsiHalamanDepan())->hasilTerbaru()['juara_umum'][0]['baris'], 'poin'));
        $this->assertStringContainsString('sekolah dengan poin terbanyak (peringkat 1 = 7, 2 = 7, 3 = 4', (new JawabanFaq())->teks('{cara_juara_umum}'));
        $this->assertSame(array_values(UnduhanKlasemen::kolomExcel()), $this->bacaExcel($this->bukaSebagaiAdmin('admin/klasemen/excel'))[0]);
    }

    public function testPengaturanHasilMenolakIsianSalah(): void
    {
        $halaman = $this->bukaSebagaiAdmin('admin/pengaturan/hasil');
        $halaman->assertOK();
        $this->assertMatchesRegularExpression('/id="metode-medali"[^>]*checked/', $halaman->getBody());
        $this->assertMatchesRegularExpression('/id="poin_1" name="poin\[\]" value="7"/', $halaman->getBody());
        $this->assertMatchesRegularExpression('/id="poin_8" name="poin\[\]" value="0"/', $halaman->getBody());
        // Metode Medali: Poin per peringkat mati (readonly, tetap terkirim) dan hidup lagi saat Poin dipilih (K342, K394).
        $this->assertMatchesRegularExpression('/id="poin_1" name="poin\[\]"[^>]*data-baca-saja-bila="metode=medali" readonly>/', $halaman->getBody());
        $this->assertMatchesRegularExpression('/data-poin-medali data-tampil-bila="metode=medali">/', $halaman->getBody());
        $halaman->assertSee('js/isian-bergantung');
        $halaman->assertDontSee('apa pun metodenya');

        $salah = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'poin', 'poin' => ['7', '5', '9', '3', '2', '1', '0', '0']]);
        $salah->assertOK();
        $salah->assertSee('Poin peringkat 3 tidak boleh lebih besar dari poin peringkat 2.');
        $this->assertMatchesRegularExpression('/id="poin_3" name="poin\[\]" value="9" aria-invalid="true"/', $salah->getBody());
        $this->assertMatchesRegularExpression('/id="metode-poin"[^>]*checked/', $salah->getBody());
        $this->assertSame('medali', setting('Klasemen.metode'));
        $this->assertDoesNotMatchRegularExpression('/id="poin_\d"[^>]*readonly/', $salah->getBody(), 'Metode Poin: poin bisa diisi.');
        $this->assertMatchesRegularExpression('/data-poin-medali data-tampil-bila="metode=medali" hidden>/', $salah->getBody());

        // Medali dengan poin yang salah: poin tetap bisa diisi supaya bisa dibetulkan.
        $salahMedali = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '9', '3', '2', '1', '0', '0']]);
        $this->assertDoesNotMatchRegularExpression('/id="poin_\d"[^>]*readonly/', $salahMedali->getBody());

        $this->assertBelumMasukDialihkan('admin/pengaturan/hasil');
        $this->assertBelumMasukDialihkan('admin/pengaturan/hasil', 'post');
        $this->assertTokenCsrfWajib('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0']]);
    }

    public function testGabunganKelompokUmurDiPengaturanHasil(): void
    {
        $this->siapkanJuara();
        $ku10 = $this->idInduk['ku10'];
        $ku12 = $this->idInduk['ku12'];

        // Juara I KU 12 dari sekolah ketiga (Lari 60 m putra KU 12 dibuat langsung, data karangan).
        $c = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999916', 'nama' => 'SD KARANGAN KETIGA'], 'atlet' => [$this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-05-01', 'nomor' => ['lari60putraKu12']])]]);
        (new StatusPembayaran())->tandaiLunas($c['id']);
        $hasil = new HasilLomba();
        $babak = $hasil->tambahBabak($this->idInduk['lari60putraKu12'], 'Final', true, 'semua')['id'];
        $id    = (int) $this->db->table('hasil')->where('babak_id', $babak)->get()->getRow()->id;
        $this->assertSame([], $hasil->simpanHasil($babak, [$id => ['prestasi' => '9,10', 'peringkat' => '1']]));
        $hasil->terbitkan($this->idInduk['lari60putraKu12'], true);

        // Bawaan: satu klasemen per kelompok umur.
        $this->assertSame(['ku-' . $ku10, 'ku-' . $ku12], array_keys($hasil->klasemen(true)));
        $halaman = $this->bukaSebagaiAdmin('admin/pengaturan/hasil');
        $halaman->assertOK();
        $this->assertMatchesRegularExpression('/id="klasemen_' . $ku12 . '" name="klasemen\[' . $ku12 . '\]"/', $halaman->getBody());

        // Admin menggabung KU 10 dan KU 12 (nomor klasemen sama); KU 15 tetap sendiri.
        $nomor = [];
        $lain  = 2;

        foreach ($this->db->table('kelompok_umur')->select('id')->get()->getResultArray() as $ku) {
            $nomor[(int) $ku['id']] = in_array((int) $ku['id'], [$ku10, $ku12], true) ? '1' : (string) $lain++;
        }

        $simpan = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'klasemen' => $nomor]);
        $simpan->assertRedirectTo(site_url('admin/pengaturan/hasil'));
        $this->assertSame([[$ku10, $ku12]], json_decode((string) setting('Klasemen.gabungan'), true));

        $gabung   = 'ku-' . $ku10 . '-' . $ku12;
        $klasemen = $hasil->klasemen(true);
        $this->assertSame([$gabung], array_keys($klasemen));
        $this->assertSame('KU 10 dan KU 12', $klasemen[$gabung]['label']);
        $this->assertSame(['SD KARANGAN KETIGA', 'SD KARANGAN MAJU', 'SD KARANGAN LAIN'], array_column($klasemen[$gabung]['baris'], 'sekolah'));
        $this->assertSame([1, 1, 3], array_column($klasemen[$gabung]['baris'], 'peringkat'));

        $teks = 'KU 10 dan KU 12 digabung dalam satu klasemen.';
        $this->get('hasil/klasemen')->assertDontSee($teks);
        $this->bukaSebagaiAdmin('admin/klasemen')->assertSee($teks);
        $this->bukaSebagaiAdmin('admin/pengaturan/hasil')->assertSee('KU 10 dan KU 12');
        $this->assertStringContainsString($teks, (new UnduhanKlasemen($klasemen, true))->html());
        $this->assertStringContainsString($teks, (new JawabanFaq())->teks('{cara_juara_umum}'));
        $this->assertSame('KU 10 dan KU 12', (new IsiHalamanDepan())->hasilTerbaru()['juara_umum'][0]['label']);

        // Isian salah ditolak dan gabungan lama tetap.
        $salah = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'klasemen' => [$ku10 => '99'] + $nomor]);
        $salah->assertOK();
        $salah->assertSee('Pilih klasemen 1 sampai');
        $this->assertSame([[$ku10, $ku12]], json_decode((string) setting('Klasemen.gabungan'), true));

        // Pengaturan rusak atau bentuk lama tidak membuat galat: kembali ke satu klasemen per kelompok umur.
        foreach (['bukan json', '{"A":"SD/MI"}', '[["A","B"]]', ''] as $rusak) {
            setting('Klasemen.gabungan', $rusak);
            $this->assertSame(['ku-' . $ku10, 'ku-' . $ku12], array_keys($hasil->klasemen(true)), $rusak);
        }

        $this->get('hasil/klasemen')->assertOK();
        $this->bukaSebagaiAdmin('admin/pengaturan/hasil')->assertOK();
    }

    public function testKelompokUmurTidakMasukKlasemen(): void
    {
        // K402: KU 12 tidak masuk klasemen; juaranya tetap di Rekap juara.
        $this->siapkanJuara();
        $ku10  = $this->idInduk['ku10'];
        $ku12  = $this->idInduk['ku12'];
        $c     = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999916', 'nama' => 'SD KARANGAN KETIGA'], 'atlet' => [$this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-05-01', 'nomor' => ['lari60putraKu12']])]]);
        (new StatusPembayaran())->tandaiLunas($c['id']);
        $hasil = new HasilLomba();
        $babak = $hasil->tambahBabak($this->idInduk['lari60putraKu12'], 'Final', true, 'semua')['id'];
        $id    = (int) $this->db->table('hasil')->where('babak_id', $babak)->get()->getRow()->id;
        $this->assertSame([], $hasil->simpanHasil($babak, [$id => ['prestasi' => '9,10', 'peringkat' => '1']]));
        $hasil->terbitkan($this->idInduk['lari60putraKu12'], true);
        $this->assertSame(['ku-' . $ku10, 'ku-' . $ku12], array_keys($hasil->klasemen(true)));

        // Pilihan ada di setiap kelompok umur.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/hasil'));
        $this->assertSame(1, $x->query('//select[@id="klasemen_' . $ku12 . '"]/option[@value="0"][.="Tidak masuk klasemen"]')->length);

        $nomor = [];
        $lain  = 1;

        foreach ($this->db->table('kelompok_umur')->select('id')->get()->getResultArray() as $ku) {
            $nomor[(int) $ku['id']] = (int) $ku['id'] === $ku12 ? '0' : (string) $lain++;
        }

        $simpan = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'klasemen' => $nomor]);
        $simpan->assertRedirectTo(site_url('admin/pengaturan/hasil'));
        $this->assertSame([$ku12], json_decode((string) setting('Klasemen.luar'), true));
        $this->assertSame([], json_decode((string) setting('Klasemen.gabungan'), true));

        // Klasemen tanpa KU 12 di semua tampilan.
        $this->assertSame(['ku-' . $ku10], array_keys($hasil->klasemen(true)));
        $this->assertSame(['ku-' . $ku10], array_keys($hasil->klasemen()));
        $teks = 'KU 12 tidak masuk klasemen.';
        $this->bukaSebagaiAdmin('admin/klasemen')->assertSee($teks);
        $this->assertStringNotContainsString('SD KARANGAN KETIGA', $this->bukaSebagaiAdmin('admin/klasemen')->getBody());
        $this->assertStringNotContainsString('SD KARANGAN KETIGA', (string) $this->get('hasil/klasemen')->getBody());
        $this->assertStringContainsString($teks, (new UnduhanKlasemen($hasil->klasemen(true), true))->html());
        $this->assertStringContainsString($teks, (new JawabanFaq())->teks('{cara_juara_umum}'));
        $this->assertSame(['KU 10'], array_column((new IsiHalamanDepan())->hasilTerbaru()['juara_umum'], 'label'));

        // Pengaturan menampilkan pilihan tersimpan dan ringkasannya.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/hasil'));
        $this->assertSame(1, $x->query('//select[@id="klasemen_' . $ku12 . '"]/option[@value="0"][@selected]')->length);
        $this->assertSame('Tidak masuk klasemen: KU 12.', trim((string) $x->query('//*[@data-ringkasan-luar]')->item(0)?->textContent));

        // Rekap juara tetap memuat KU 12.
        $rekap = array_column((new RekapJuara())->data(true), null, 'label');
        $this->assertArrayHasKey('KU 12', $rekap);
        $this->assertSame('SD KARANGAN KETIGA', $rekap['KU 12']['nomor'][0]['baris'][0]['sekolah']);

        // Semua kelompok umur di luar klasemen ditolak; pengaturan lama tetap.
        $salah = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'klasemen' => array_map(static fn (): string => '0', $nomor)]);
        $salah->assertOK();
        $salah->assertSee('Paling tidak satu kelompok umur harus masuk klasemen.');
        $this->assertSame([$ku12], json_decode((string) setting('Klasemen.luar'), true));

        // Masuk lagi: klasemen KU 12 kembali.
        $nomor[$ku12] = (string) $lain;
        $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'klasemen' => $nomor])->assertRedirectTo(site_url('admin/pengaturan/hasil'));
        $this->assertSame([], json_decode((string) setting('Klasemen.luar'), true));
        $this->assertSame(['ku-' . $ku10, 'ku-' . $ku12], array_keys($hasil->klasemen(true)));
    }

    public function testKlasemenKosong(): void
    {
        $this->get('hasil/klasemen')->assertSeeElement('#klasemen-kosong');
        $this->bukaSebagaiAdmin('admin/klasemen')->assertSeeElement('#klasemen-kosong');
    }

    public function testKlasemenSementaraSampaiSemuaNomorSelesai(): void
    {
        // Lari 60 m terbit, Frog Jump (KU 10) belum: klasemen KU 10 masih sementara (F17-10, K337).
        $this->siapkanJuara();

        $x = $this->xpathDari($this->get('hasil/klasemen'));
        $this->assertSame('Klasemen sekolah sementara', preg_replace('/\s+/', ' ', trim((string) $x->query('//*[@data-pita-judul]//h1')->item(0)?->textContent)));
        $this->assertSame('sementara', trim((string) $x->query('//*[@data-pita-judul]//h1//*[@data-keadaan-judul]')->item(0)?->textContent));
        // Web publik cukup judul halaman, tanpa catatan "1 nomor belum selesai" (F17-33, K359).
        $this->assertSame(0, $x->query('//*[@data-klasemen-sementara]')->length);
        $this->assertStringNotContainsString('ditetapkan setelah', (string) $x->query('//main')->item(0)?->textContent);
        $this->assertSame(0, $x->query('//*[@data-juara-umum]')->length);
        $this->assertStringNotContainsString('Juara umum I', (string) $x->query('//main')->item(0)?->textContent);
        $this->assertSame('1', trim((string) $x->query('//tr[@data-baris-klasemen][1]/td[1]')->item(0)?->textContent), 'Peringkat sekolah tetap tampil.');

        $pdf = (new UnduhanKlasemen((new HasilLomba())->klasemen(true), true))->html();
        $this->assertStringContainsString('KLASEMEN SEMENTARA', $pdf);
        $this->assertStringContainsString('Klasemen sementara: 1 nomor belum selesai.', $pdf);

        try {
            (new UnduhanFlyer())->klasemen();
            $this->fail('Flyer juara umum seharusnya ditolak selama klasemen sementara.');
        } catch (FlyerDitolak $e) {
            $this->assertStringContainsString('Klasemen masih sementara', $e->getMessage());
        }

        // Pengaturan > Hasil: daftar nomor yang belum selesai, lalu admin memfinalkan klasemen.
        $atur = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/hasil'));
        $this->assertSame(1, $atur->query('//*[@data-status-klasemen]//input[@name="status_klasemen"][@value="otomatis"][@checked]')->length);
        $this->assertSame(1, $atur->query('//*[@data-nomor-belum-selesai="1"]//a[contains(@href, "admin/hasil/nomor/' . $this->idInduk['frog'] . '")]')->length);

        $simpan = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'status_klasemen' => 'final']);
        $simpan->assertRedirectTo(site_url('admin/pengaturan/hasil'));
        $this->assertSame('final', setting('Klasemen.status'));
        $x = $this->xpathDari($this->get('hasil/klasemen'));
        $this->assertSame(0, $x->query('//*[@data-klasemen-sementara]')->length);
        $this->assertSame(1, $x->query('//*[@data-juara-umum="1"]')->length);

        // Ditahan: sementara walau semua selesai. Otomatis: final setelah Frog Jump terbit.
        (new HasilLomba())->terbitkan($this->idInduk['frog'], true);
        setting('Klasemen.status', 'sementara');
        $this->assertSame('sementara', trim((string) $this->xpathDari($this->get('hasil/klasemen'))->query('//*[@data-pita-judul]//h1//*[@data-keadaan-judul]')->item(0)?->textContent));
        setting('Klasemen.status', 'otomatis');
        $x = $this->xpathDari($this->get('hasil/klasemen'));
        $this->assertSame(0, $x->query('//*[@data-klasemen-sementara]')->length);
        $this->assertSame('Klasemen sekolah', trim((string) $x->query('//*[@data-pita-judul]//h1')->item(0)?->textContent));
        $this->assertSame([], (new HasilLomba())->nomorBelumSelesai());
    }

    private function kunciKu10(): string
    {
        return 'ku-' . $this->idInduk['ku10'];
    }

    /**
     * Dua sekolah SD; Final Lari 60 m putra (terbit) dan Frog Jump putra (belum terbit).
     */
    private function siapkanJuara(): void
    {
        $status = new StatusPembayaran();
        $a      = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog']])]]);
        $b      = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [$this->atletPanel(['nomor' => ['lari60putra', 'frog']])]]);
        $status->tandaiLunas($a['id']);
        $status->tandaiLunas($b['id']);

        $hasil = new HasilLomba();

        foreach (['lari60putra' => ['9,50', '9,80'], 'frog' => ['5,00', '4,00']] as $kunci => [$pa, $pb]) {
            $babak = $hasil->tambahBabak($this->idInduk[$kunci], 'Final', true, 'semua')['id'];
            $id    = array_column($this->db->table('hasil')->where('babak_id', $babak)->get()->getResultArray(), 'id', 'atlet_id');
            $this->assertSame([], $hasil->simpanHasil($babak, [$id[$a['atlet'][0]] => ['prestasi' => $pa, 'peringkat' => '1'], $id[$b['atlet'][0]] => ['prestasi' => $pb, 'peringkat' => '2']]));
        }

        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['jenis_hasil' => 'jarak']);
        $hasil->terbitkan($this->idInduk['lari60putra'], true);
    }

    /**
     * @return list<list<mixed>>
     */
    private function bacaExcel(TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);

        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-klasemen-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            return IOFactory::load($berkas)->getSheet(0)->toArray();
        } finally {
            @unlink($berkas);
        }
    }
}
