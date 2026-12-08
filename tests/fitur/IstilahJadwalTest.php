<?php

use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\HariLomba\BukuAcara;
use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\RekapUpp;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\Hasil\UnduhanRekapUpp;
use App\Libraries\Istilah;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * UPP dan ISHOMA di menu Istilah (F16-05, K321): kelompok Jadwal dengan
 * singkatan dan kepanjangan UPP dan ISHOMA. Mengganti UPP menjadi "VC"
 * mengubah Jadwal web, PDF, Excel, flyer (tembolok baru), Buku Acara, Rekap
 * UPP, dan Jadwal pertandingan panel; isian bebas UPP tetap; Kembalikan
 * bawaan mengembalikan "UPP". Semua data karangan.
 *
 * @internal
 */
final class IstilahJadwalTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const HARI   = '2026-12-09';
    private const ALAMAT = 'admin/pengaturan/istilah';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Istilah::lupakan();
        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        foreach (glob(UnduhanFlyer::folderTembolok() . 'jadwal-' . str_replace('-', '', self::HARI) . '-*') ?: [] as $berkas) {
            @unlink($berkas);
        }

        $this->bersihkanBerkasPanel();
        // Istilah kembali bawaan supaya uji lain (termasuk uji unit) tidak ikut terpengaruh.
        setting()->forget('Istilah.isian');
        Istilah::lupakan();
        parent::tearDown();
    }

    public function testKelompokJadwalDenganBawaanDanPaket(): void
    {
        $jadwal = array_keys(array_filter(Istilah::DAFTAR, static fn (array $b): bool => $b['kelompok'] === 'jadwal'));
        $this->assertSame(['upp', 'upp_panjang', 'ishoma', 'ishoma_panjang'], $jadwal);
        $this->assertSame('Jadwal', Istilah::KELOMPOK['jadwal']);
        $this->assertSame(['UPP', 'Upacara penyerahan piala', 'ISHOMA', 'Istirahat, Sholat, dan Makan'], array_map(Istilah::bawaan(...), $jadwal));

        // Bawaan: judul sama persis dengan sebelum F16-05.
        $this->assertSame('UPP (upacara penyerahan piala)', ButirJadwal::judul(['jenis' => 'upp']));
        $this->assertSame('ISHOMA — Istirahat, Sholat, dan Makan', ButirJadwal::judul(['jenis' => 'ishoma'], '', 'laporan'));
        $this->assertSame(BukuAcara::JUDUL_UPP, BukuAcara::judulUpp());
        $this->assertSame(BukuAcara::ISHOMA, BukuAcara::ishoma());
        $this->assertSame('REKAP JUARA UPP', RekapUpp::kepala('laporan'));

        Istilah::pakaiPaket('internasional');
        $this->assertSame('VC (Victory Ceremony)', ButirJadwal::judul(['jenis' => 'upp']));
        $this->assertSame('Break — Prayer and Lunch', ButirJadwal::judul(['jenis' => 'ishoma'], '', 'laporan'));
        $this->assertSame('VICTORY CEREMONY (VC)', BukuAcara::judulUpp());
        $this->assertSame(['upp' => 'VC (Victory Ceremony)', 'ishoma' => 'Break — Prayer and Lunch', 'komponen' => 'Komponen Trilomba'], ButirJadwal::sebutan());

        // Kepanjangan sama dengan singkatan: tidak ditulis dua kali.
        setting('Istilah.isian', json_encode(['upp' => ['web' => 'Ceremony'], 'upp_panjang' => ['web' => 'Ceremony']]));
        Istilah::lupakan();
        $this->assertSame('Ceremony', ButirJadwal::judul(['jenis' => 'upp']));
    }

    public function testGantiUppMenjadiVcDiSemuaJadwalLaluKembalikanBawaan(): void
    {
        $babak = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'kosong')['id'];
        (new JadwalPertandingan())->simpan($babak, ['tanggal' => self::HARI, 'jam_mulai' => '08:00', 'nomor_acara' => '101']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'upp', 'tanggal' => self::HARI, 'jam' => '11.30', 'teks' => 'Juara umum UPP KU 10']);
        (new ButirJadwal())->simpan(null, ['jenis' => 'ishoma', 'tanggal' => self::HARI, 'jam' => '12.00']);
        setting('HalamanDepan.tampil_jadwal', true);
        $idUpp = (int) $this->db->table('butir_jadwal')->where('jenis', 'upp')->get()->getRow()->id;
        $this->assertSame(2, $this->db->table('butir_jadwal')->countAllResults());

        $this->get('jadwal/' . self::HARI . '/jpg')->assertOK();
        $flyerLama = glob(UnduhanFlyer::folderTembolok() . 'jadwal-20261209-*') ?: [];
        $this->assertCount(1, $flyerLama);

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, [
            'web'     => ['upp' => 'VC', 'ishoma' => 'Rehat'],
            'laporan' => ['upp' => 'VC', 'ishoma' => 'Break'],
        ]);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Istilah tersimpan: 2 istilah berubah.');
        Services::resetSingle('settings');
        Istilah::lupakan();

        // Jadwal web: kartu ponsel dan tabel. Isian bebas UPP tidak berubah.
        $publik = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI)));
        $this->assertSame(2, $publik->query('//*[@data-butir="upp"][contains(., "VC (upacara penyerahan piala)")]')->length);
        $this->assertSame(2, $publik->query('//*[@data-butir="ishoma"][contains(., "Rehat — Istirahat, Sholat, dan Makan")]')->length);
        $this->assertStringContainsString('Juara umum UPP KU 10', $publik->query('//*[@data-butir="upp"]')->item(0)->textContent);
        $this->assertStringNotContainsString('UPP (', $publik->document->textContent);

        // PDF jadwal: label laporan.
        $pdf = (new UnduhanJadwal(self::HARI, (new JadwalPertandingan())->perHari()[self::HARI]))->html();
        $this->assertStringContainsString('VC (upacara penyerahan piala)', $pdf);
        $this->assertStringContainsString('Break — Istirahat, Sholat, dan Makan', $pdf);
        $this->assertStringNotContainsString('UPP (', $pdf);

        // Excel jadwal: kolom Jenis lembar "Sesi dan acara lain".
        $excel = array_column(JadwalExcel::barisSesiButir([], (new ButirJadwal())->semua()), 'jenis');
        $this->assertSame(['VC (upacara penyerahan piala)', 'Break — Istirahat, Sholat, dan Makan'], $excel);

        // Flyer JPG publik: tembolok dibuat ulang.
        $this->get('jadwal/' . self::HARI . '/jpg')->assertOK();
        $flyerBaru = glob(UnduhanFlyer::folderTembolok() . 'jadwal-20261209-*') ?: [];
        $this->assertCount(1, $flyerBaru);
        $this->assertNotSame($flyerLama, $flyerBaru);

        // Buku Acara dan jadwal cetak.
        $buku = BukuAcara::htmlJadwal((new BukuAcara())->data(self::HARI)['hari'][0], null);
        $this->assertMatchesRegularExpression('/data-baris-upp>\s*<td>11\.30<\/td>\s*<td class="tengah">VC<\/td>/', $buku);
        $this->assertStringContainsString('12.00  Break — Istirahat, Sholat, dan Makan', $buku);
        $this->assertStringContainsString('UPACARA PENGHORMATAN PEMENANG (VC)', $buku);
        $this->assertStringNotContainsString('>UPP<', $buku);

        // Rekap UPP: halaman panel, PDF, dan menu.
        $rekap = $this->bukaSebagaiAdmin('admin/rekap-upp?upp=' . $idUpp);
        $rekap->assertSee('REKAP JUARA VC — Rabu, 9 Desember 2026 pukul 11.30');
        $rekap->assertSee('Rekap VC');
        $rekap->assertDontSee('Rekap UPP');
        $pdfRekap = UnduhanRekapUpp::html([(new RekapUpp())->rekap($idUpp)]);
        $this->assertStringContainsString('REKAP JUARA VC', $pdfRekap);
        $this->assertStringContainsString('VC: Juara umum UPP KU 10', $pdfRekap);
        $this->assertGreaterThan(0, $this->xpathDari($rekap)->query('//a[@href="' . site_url('admin/rekap-upp') . '"][contains(., "Rekap VC")]')->length, 'Tab menu Rekap memakai istilah.');

        // Jadwal pertandingan panel.
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan'));
        $this->assertSame('VC, Rehat, dan komponen Trilomba', trim($admin->query('//*[@id="judul-butir-jadwal"]')->item(0)->textContent));
        $this->assertSame(1, $admin->query('//*[@id="butir-jadwal"]//a[contains(., "Tambah VC")]')->length);
        $this->assertStringContainsString('VC (upacara penyerahan piala)', $admin->query('//li[@data-jenis="upp"]')->item(0)->textContent);
        $formulir = $this->xpathDari($this->bukaSebagaiAdmin('admin/jadwal-pertandingan/butir/tambah?jenis=upp'));
        $this->assertSame('VC (upacara penyerahan piala)', trim($formulir->query('//input[@name="jenis"][@value="upp"]/..')->item(0)->textContent));

        // Kembalikan bawaan: "UPP" lagi di web dan laporan.
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['kembalikan' => 'upp']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT, 'Istilah Singkatan UPP kembali ke bawaan.');
        Services::resetSingle('settings');
        Istilah::lupakan();
        $this->assertSame(['UPP', 'UPP'], [Istilah::web('upp'), Istilah::laporan('upp')]);
        $publik = $this->xpathDari($this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI)));
        $this->assertSame(2, $publik->query('//*[@data-butir="upp"][contains(., "UPP (upacara penyerahan piala)")]')->length);
        $this->assertStringContainsString('UPP (upacara penyerahan piala)', (new UnduhanJadwal(self::HARI, (new JadwalPertandingan())->perHari()[self::HARI]))->html());
        $this->assertStringContainsString('REKAP JUARA UPP', UnduhanRekapUpp::html([(new RekapUpp())->rekap($idUpp)]));
    }
}
