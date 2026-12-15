<?php

use App\Controllers\Admin\RekapUppController;
use App\Libraries\Hasil\DokumenHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\RekapUpp;
use App\Libraries\Hasil\UnduhanRekapUpp;
use App\Libraries\Panel\MenuAdmin;
use App\Libraries\Panel\StatusPembayaran;
use App\Models\AdminModel;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Rekap juara per UPP untuk panitia (F15-17, K276, K278): juara 1–3 Final
 * walau belum terbit, peringkat sama apa adanya, nomor beregu dengan anggota
 * (inti dulu, cadangan bertanda), tanda "Hasil belum lengkap", juara umum di
 * UPP terakhir, halaman panel, PDF per UPP dan satu hari, dan akses admin
 * saja. Word (.docx) ditunda (K291). Semua nama dan NISN karangan.
 *
 * @internal
 */
final class RekapUppTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const RABU  = '2026-12-09';
    private const SABTU = '2026-12-12';

    /**
     * @var array<string, int> id butir UPP
     */
    private array $upp = [];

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

    public function testHanyaUntukAdmin(): void
    {
        $this->siapkanRekap();
        $this->assertSame('Juri dan wasit', MenuAdmin::butirAktif('admin/rekap-upp')['label'] ?? null);
        $this->assertContains('Juri dan wasit', array_column(MenuAdmin::kelompok()['Hari lomba'], 'label'));

        foreach (['admin/rekap-upp', 'admin/rekap-upp/' . $this->upp['rabu'] . '/pdf', 'admin/rekap-upp/' . self::RABU . '/pdf'] as $alamat) {
            $this->assertBelumMasukDialihkan($alamat);
        }

        // Akun juri dan wasit dialihkan ke halaman perannya.
        $this->pakaiSesiAdminAsli();
        Services::resetSingle('throttler');
        $model = model(AdminModel::class, false);

        foreach ([AdminModel::PERAN_JURI => 'admin/juri', AdminModel::PERAN_WASIT => 'admin/wasit'] as $peran => $awal) {
            $id = (int) $model->insert(['nama' => 'Petugas Karangan', 'nama_pengguna' => 'petugas.' . $peran, 'peran' => $peran, 'sandi' => 'sandi-karangan-12']);
            $this->withSession($this->sesiAdminAsli($id, 'Petugas Karangan'))->get('admin/rekap-upp')->assertRedirectTo(site_url($awal));
            $this->withSession($this->sesiAdminAsli($id, 'Petugas Karangan'))->get('admin/rekap-upp/' . $this->upp['rabu'] . '/pdf')->assertRedirectTo(site_url($awal));
        }
    }

    public function testRekapJuaraDariHasilBelumTerbit(): void
    {
        $this->siapkanRekap();
        $rekap = (new RekapUpp())->rekap($this->upp['rabu']);

        $this->assertSame('REKAP JUARA UPP — Rabu, 9 Desember 2026 pukul 11.30', $rekap['judul']);
        $this->assertCount(4, $rekap['nomor']);
        $this->assertSame([1, 2, 3, 4], array_column($rekap['nomor'], 'urut'));
        $this->assertNull($rekap['juara_umum'], 'UPP Rabu bukan UPP terakhir dan tidak menyebut juara umum.');

        [$lari, $putri, $kanga, $frog] = $rekap['nomor'];

        // Lari 60 m putra: belum terbit, peringkat sama (2 dan 2) tampil apa adanya; peringkat 4 tidak.
        $this->assertFalse($lari['terbit']);
        $this->assertTrue($lari['lengkap']);
        $this->assertSame('Lari 60 m Putra · KU 10 (Kode 101)', $lari['judul']);
        $this->assertSame([1, 2, 2], array_column($lari['juara'], 'peringkat'));
        $this->assertSame(['Atlet Pertama', 'Atlet Kedua', 'Atlet Ketiga'], array_column($lari['juara'], 'nama'));
        $this->assertSame(['2001', '9,50', 'SD KARANGAN MAJU'], [$lari['juara'][0]['bib'], $lari['juara'][0]['prestasi'], $lari['juara'][0]['sekolah']]);

        // Lari 60 m putri: Final belum ada.
        $this->assertFalse($putri['final']);
        $this->assertFalse($putri['lengkap']);
        $this->assertSame([], $putri['juara']);

        // Kanga's Escape: cukup nama sekolah, tanpa anggota (F17-23, K348).
        $this->assertTrue($kanga['beregu']);
        $this->assertSame('SD KARANGAN MAJU', $kanga['juara'][0]['nama']);
        $this->assertSame('', $kanga['juara'][0]['bib']);
        $this->assertSame([], $kanga['juara'][0]['anggota']);
        $this->assertSame('SD KARANGAN LAIN', $kanga['juara'][1]['nama']);

        // Frog Jump: satu baris Final belum diisi → hasil belum lengkap, juara yang ada tetap tampil.
        $this->assertFalse($frog['lengkap']);
        $this->assertSame([1], array_column($frog['juara'], 'peringkat'));

        // Tidak ada NISN di rekap.
        $this->assertStringNotContainsString('99001', json_encode($rekap));
    }

    public function testJuaraUmumDiUppTerakhir(): void
    {
        // Data uji memuat nomor yang belum selesai: klasemen difinalkan admin supaya juara umum tampil (F17-10, K337).
        setting('Klasemen.status', 'final');
        $this->siapkanRekap();
        $rekap = (new RekapUpp())->rekap($this->upp['sabtu']);

        $this->assertNotNull($rekap['juara_umum']);
        $this->assertSame('medali', $rekap['juara_umum']['metode']);
        $ku10 = $rekap['juara_umum']['klasemen'][0];
        $this->assertSame('KU 10', $ku10['label']);
        $this->assertSame('SD KARANGAN MAJU', $ku10['baris'][0]['sekolah']);
        $this->assertSame(1, $ku10['baris'][0]['juara_umum']);

        // Teks yang menyebut juara umum juga memuat juara umum.
        $this->db->table('butir_jadwal')->where('id', $this->upp['rabu'])->update(['teks' => 'Juara Umum KU 10']);
        $this->assertNotNull((new RekapUpp())->rekap($this->upp['rabu'])['juara_umum']);
    }

    public function testHalamanPanelDanTautanJadwal(): void
    {
        // Data uji memuat nomor yang belum selesai: klasemen difinalkan admin supaya juara umum tampil (F17-10, K337).
        setting('Klasemen.status', 'final');
        $this->siapkanRekap();

        $halaman = $this->bukaSebagaiAdmin('admin/rekap-upp?upp=' . $this->upp['rabu']);
        $halaman->assertOK();
        $x = $this->xpathDari($halaman);
        $this->assertSame(1, $x->query('//article[@data-rekap-upp="' . $this->upp['rabu'] . '"][contains(@class, "font-resmi")]')->length);
        $this->assertSame(4, $x->query('//section[@data-nomor-upp]')->length);
        $this->assertSame(2, $x->query('//*[@data-belum-lengkap]')->length);
        $this->assertSame(0, $x->query('//ul[@data-anggota]/li')->length, 'Juara regu tanpa anggota (K348).');
        $halaman->assertDontSee('(cadangan)');
        $halaman->assertSee('REKAP JUARA UPP — Rabu, 9 Desember 2026 pukul 11.30');
        $this->assertSame(1, $x->query('//nav[@data-tab-hari-upp]//a[@aria-current]')->length);

        // Tanpa pilihan: hari pertama yang punya UPP; hari Sabtu memuat juara umum.
        $sabtu = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-upp?hari=' . self::SABTU));
        $this->assertSame(1, $sabtu->query('//section[@data-juara-umum-upp]')->length);
        $this->assertSame(1, $sabtu->query('//li[@data-juara-umum="1"]')->length);
        $this->bukaSebagaiAdmin('admin/rekap-upp')->assertOK();

        // Jadwal pertandingan menautkan setiap baris UPP ke rekapnya. Tab hari dipilih tegas: tanpa
        // pilihan, selama hari lomba (9–12 Desember) yang terbuka tab hari ini (K304 butir 5).
        $jadwal = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan?hari=' . self::RABU));
        $this->assertSame(1, $jadwal->query('//a[@data-rekap-upp][contains(@href, "admin/rekap-upp?upp=' . $this->upp['rabu'] . '")]')->length);
    }

    public function testHalamanKosong(): void
    {
        $this->bukaSebagaiAdmin('admin/rekap-upp')->assertSee('Belum ada UPP');

        foreach (['admin/rekap-upp/999/pdf', 'admin/rekap-upp/' . self::RABU . '/pdf'] as $alamat) {
            try {
                $this->bukaSebagaiAdmin($alamat);
                $this->fail($alamat . ' seharusnya tidak ditemukan.');
            } catch (PageNotFoundException) {
            }
        }
    }

    public function testUnduhanPdf(): void
    {
        $this->siapkanRekap();

        $pdf = $this->bukaSebagaiAdmin('admin/rekap-upp/' . $this->upp['rabu'] . '/pdf?kertas=f4');
        $pdf->assertOK();
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());
        $this->assertStringContainsString('RekapUPP_20261209_1130_', $pdf->response()->getHeaderLine('Content-Disposition'));

        $hari = $this->bukaSebagaiAdmin('admin/rekap-upp/' . self::RABU . '/pdf');
        $this->assertStringStartsWith('%PDF', $hari->response()->getBody());

        $html = UnduhanRekapUpp::html((new RekapUpp())->rekapHari(self::RABU));
        $this->assertStringContainsString('REKAP JUARA UPP', $html);
        $this->assertStringContainsString('1. Lari 60 m Putra · KU 10 (Kode 101)', $html);
        $this->assertStringNotContainsString('putra Putra', $html);
        $this->assertStringContainsString('[Hasil belum lengkap]', $html);
        $this->assertStringContainsString('Paraf', $html);
        $this->assertStringContainsString('{PAGENO} | ', $html, 'Kaki seperti Buku Hasil (F15-26).');
        $this->assertStringContainsString('font-family: couriernew', $html);
    }

    public function testCrDiKolomSendiriDanKodeDiPrestasi(): void
    {
        $this->siapkanRekap();
        $hasil = new HasilLomba();
        $nomor = $hasil->nomor($this->idInduk['lari60putra']);
        $babak = (int) $this->db->table('babak')->where('nomor_lomba_id', $nomor['id'])->get()->getRow()->id;

        // Rekor dari hasil terbaik saat terbit; satu juara diberi kode di samping prestasinya.
        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $nomor['id'] . '/terbitkan');
        $this->db->table('hasil')->where('babak_id', $babak)->where('prestasi', 980)->limit(1)->update(['keterangan' => 'DQ', 'pasal' => 'TR 17.3']);

        $lari = (new RekapUpp())->rekap($this->upp['rabu'])['nomor'][0];
        $this->assertSame('9,50', $lari['juara'][0]['prestasi'], 'Prestasi tanpa " CR" (F15-25).');
        $this->assertContains('9,80 DQ (TR 17.3)', array_column($lari['juara'], 'prestasi'), 'Kode di sel prestasi (K298).');
        $this->assertSame([true, false, false], array_column($lari['juara'], 'rekor'));

        // Panel: CR lencana terpisah dari prestasi.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-upp?upp=' . $this->upp['rabu']));
        $juara = '//section[@data-nomor-upp="' . $nomor['id'] . '"]//li[@data-juara]';
        $this->assertSame('9,50', trim($x->query($juara . '//*[@data-prestasi]')->item(0)->textContent));
        $this->assertSame(1, $x->query($juara . '//*[@data-rekor]')->length);

        // PDF: kolom CR tanpa judul hanya di nomor yang punya rekor.
        $this->assertSame(['Juara' => 14, 'BIB' => 14, 'Nama' => null, 'Sekolah' => 42, 'Prestasi' => 25, '' => 10, 'Paraf' => 24], UnduhanRekapUpp::kolom($lari['juara']));
        $this->assertSame(UnduhanRekapUpp::KOLOM, UnduhanRekapUpp::kolom([['rekor' => false]]));
        $html = UnduhanRekapUpp::html([(new RekapUpp())->rekap($this->upp['rabu'])]);
        $this->assertMatchesRegularExpression('/<td class="tengah">9,50<\/td>\s*<td class="tengah tebal" data-rekor>CR<\/td>/', $html);
        $this->assertStringContainsString('<td class="tengah">9,80 DQ (TR 17.3)</td>', $html);
        $this->assertSame(3, substr_count($html, 'data-rekor'), 'Hanya tabel Lari yang punya kolom CR.');
        $this->assertStringNotContainsString('Ket.', $html);

        // Tanda CR dimatikan di dokumen (F17-27, K351): kolom CR hilang dari PDF, panel tetap.
        DokumenHasil::simpan(false, true);
        $this->assertSame(UnduhanRekapUpp::KOLOM, UnduhanRekapUpp::kolom($lari['juara']));
        $this->assertStringNotContainsString('data-rekor', UnduhanRekapUpp::html([(new RekapUpp())->rekap($this->upp['rabu'])]));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-upp?upp=' . $this->upp['rabu']))->query($juara . '//*[@data-rekor]')->length);
    }

    public function testUppAwalMenurutJam(): void
    {
        $upp = [['id' => 1, 'jam' => '11:30'], ['id' => 2, 'jam' => '16:00']];
        $this->assertSame(1, RekapUppController::uppAwal($upp, '09:00')['id']);
        $this->assertSame(2, RekapUppController::uppAwal($upp, '12:00')['id']);
        $this->assertSame(1, RekapUppController::uppAwal($upp, '17:00')['id'], 'Semua sudah lewat: UPP pertama.');
        $this->assertSame(1, RekapUppController::uppAwal($upp, null)['id']);
        $this->assertNull(RekapUppController::uppAwal([], '09:00'));
    }

    /**
     * UPP Rabu 11.30 (Lari 60 m putra, Lari 60 m putri, Kanga's Escape, Frog
     * Jump) dan UPP Sabtu 16.00 (Lari 60 m putra KU 12), hari lomba 9–12
     * Desember. Hasil Final diisi, tidak ada yang terbit.
     */
    private function siapkanRekap(): void
    {
        $status = new StatusPembayaran();
        $hasil  = new HasilLomba();

        $maju = $this->buatPendaftaranPanel(['atlet' => [
            $this->atletPanel(['nama' => 'Atlet Pertama', 'nomor_dada' => '2001', 'nomor' => ['lari60putra', 'frog']]),
            ...$this->timPanel('kanga', 5),
        ]]);
        $lain = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [
            $this->atletPanel(['nama' => 'Atlet Kedua', 'nomor_dada' => '2002', 'nomor' => ['lari60putra', 'frog']]),
            $this->atletPanel(['nama' => 'Atlet Ketiga', 'nomor_dada' => '2003']),
            $this->atletPanel(['nama' => 'Atlet Keempat', 'nomor_dada' => '2004']),
            ...$this->timPanel('kanga', 4),
        ]]);
        $status->tandaiLunas($maju['id']);
        $status->tandaiLunas($lain['id']);

        // Lari 60 m putra: 1, 2, 2 (sama), 4.
        $babak = $hasil->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'semua')['id'];
        $this->db->table('babak')->where('id', $babak)->update(['nomor_acara' => 101]);
        $isian = [];
        foreach ($hasil->hasilBabak($babak, $hasil->nomor($this->idInduk['lari60putra'])) as $h) {
            $isian[$h['id']] = match ($h['nama']) {
                'Atlet Pertama' => ['prestasi' => '9,50', 'peringkat' => '1'],
                'Atlet Kedua'   => ['prestasi' => '9,80', 'peringkat' => '2'],
                'Atlet Ketiga'  => ['prestasi' => '9,80', 'peringkat' => '2'],
                default         => ['prestasi' => '10,20', 'peringkat' => '4'],
            };
        }
        $this->assertSame([], $hasil->simpanHasil($babak, $isian));

        // Kanga's Escape: SD KARANGAN MAJU juara 1.
        $nomor = $hasil->nomor($this->idInduk['kanga']);
        $babak = $hasil->tambahBabak($nomor['id'], 'Final', true, 'semua')['id'];
        $isian = [];
        foreach ($hasil->hasilBabak($babak, $nomor) as $h) {
            $isian[$h['id']] = $h['nama'] === 'SD KARANGAN MAJU' ? ['prestasi' => '30,10', 'peringkat' => '1'] : ['prestasi' => '31,00', 'peringkat' => '2'];
        }
        $this->assertSame([], $hasil->simpanHasil($babak, $isian));

        // Frog Jump: hanya juara 1 yang diisi.
        $nomor = $hasil->nomor($this->idInduk['frog']);
        $babak = $hasil->tambahBabak($nomor['id'], 'Final', true, 'semua')['id'];
        foreach ($hasil->hasilBabak($babak, $nomor) as $h) {
            if ($h['nama'] === 'Atlet Pertama') {
                $this->assertSame([], $hasil->simpanHasil($babak, [$h['id'] => ['prestasi' => '120', 'peringkat' => '1']]));
            }
        }

        $sekarang = date('Y-m-d H:i:s');

        foreach ([
            'rabu'  => [self::RABU, '11:30:00', [$this->idInduk['lari60putra'], $this->idInduk['lari60putri'], $this->idInduk['kanga'], $this->idInduk['frog']], ''],
            'sabtu' => [self::SABTU, '16:00:00', [$this->idInduk['lari60putraKu12']], ''],
        ] as $kunci => [$tanggal, $jam, $nomorUpp, $teks]) {
            $this->db->table('butir_jadwal')->insert(['jenis' => 'upp', 'tanggal' => $tanggal, 'jam' => $jam, 'nomor' => json_encode($nomorUpp), 'teks' => $teks, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
            $this->upp[$kunci] = (int) $this->db->insertID();
        }
    }
}
