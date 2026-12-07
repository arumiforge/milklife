<?php

use App\Libraries\BuktiPendaftaran;
use App\Libraries\DataPendaftaran;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * PDF F4 atau A4 dengan kepala dan kaki baru (F14-04, K241): ukuran halaman
 * mengikuti `?kertas=`, nilai asing jatuh ke bawaan (bukti F4, lainnya A4),
 * kepala hari lomba (judul kiri, keterangan, logo kanan), kaki "MILKLIFE
 * ATHLETICS CHALLENGE Seri 2 Tahun 2026" dan "hal : 1/2" tanpa garis, judul
 * kolom "BIB" (K248), dan tombol PDF bermenu kertas di panel dan halaman publik.
 *
 * @internal
 */
final class PdfKertasKepalaKakiTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const HARI = '2026-12-09';

    /**
     * Ukuran halaman dalam poin PDF (lebar × tinggi), dibulatkan.
     */
    private const F4_TEGAK  = [609, 935];
    private const F4_DATAR  = [935, 609];
    private const A4_TEGAK  = [595, 842];
    private const A4_DATAR  = [842, 595];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        setting('Acara.nama', 'MilkLife Athletics Challenge');
        setting('Acara.seri', 2);
        setting('Acara.tahun', 2026);

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testKertasF4AtauA4DanNilaiAsingJatuhKeA4(): void
    {
        $babak = $this->babakTerjadwal();

        $alamat = [
            'admin/jadwal-pertandingan/' . self::HARI . '/pdf' => false,
            'admin/seri/hari/' . self::HARI . '/pdf'           => false,
            'admin/juri/babak/' . $babak . '/pdf'              => false,
            'admin/klasemen/pdf'                               => false,
            'admin/daftar-ulang/daftar-hadir/pdf'              => true,
            'admin/rekap/sekolah/pdf'                          => true,
            'admin/atlet/pdf'                                  => true,
        ];

        foreach ($alamat as $jalur => $mendatar) {
            $f4 = $mendatar ? self::F4_DATAR : self::F4_TEGAK;
            $a4 = $mendatar ? self::A4_DATAR : self::A4_TEGAK;

            $this->assertSame($a4, $this->ukuran($this->bukaSebagaiAdmin($jalur)), $jalur . ' bawaan A4');
            $this->assertSame($f4, $this->ukuran($this->bukaSebagaiAdmin($jalur . '?kertas=f4')), $jalur . ' F4');
            $this->assertSame($a4, $this->ukuran($this->bukaSebagaiAdmin($jalur . '?kertas=a4')), $jalur . ' A4');
            $this->assertSame($a4, $this->ukuran($this->bukaSebagaiAdmin($jalur . '?kertas=letter')), $jalur . ' nilai asing');
        }

        // Saringan lain tetap terbaca bersama kertas.
        $this->assertSame(self::F4_DATAR, $this->ukuran($this->bukaSebagaiAdmin('admin/rekap/sekolah/pdf?status=lunas&kertas=f4')));
    }

    public function testBuktiPendaftaranBawaanF4BisaA4(): void
    {
        $p      = $this->buatPendaftaranPanel();
        $alamat = substr(BuktiPendaftaran::alamat((new DataPendaftaran())->cariId($p['id_pendaftaran'])), strlen(rtrim(site_url('/'), '/')) + 1);

        $this->assertSame(self::F4_TEGAK, $this->ukuran($this->get($alamat)));
        Services::resetSingle('throttler');
        $this->assertSame(self::A4_TEGAK, $this->ukuran($this->get($alamat . '?kertas=a4')));
        Services::resetSingle('throttler');
        $this->assertSame(self::F4_TEGAK, $this->ukuran($this->get($alamat . '?kertas=A3')), 'Nilai asing jatuh ke F4.');
    }

    public function testKepalaDanKakiHariLomba(): void
    {
        $babak  = $this->babakTerjadwal();
        $jadwal = (new UnduhanJadwal(self::HARI, (new JadwalPertandingan())->perHari()[self::HARI]))->html(true);

        // Kepala jadwal: kiri judul dan hari-tanggal, kanan logo; kaki tanpa garis dengan "hal :".
        $this->assertMatchesRegularExpression('#<htmlpageheader name="kepala0">.*JADWAL PERTANDINGAN.*Rabu, 9 Desember 2026.*var:logo.*</htmlpageheader>#s', $jadwal);
        $this->assertMatchesRegularExpression('#<htmlpagefooter name="kaki">.*MILKLIFE ATHLETICS CHALLENGE Seri 2 Tahun 2026.*hal : \{PAGENO\}/\{nbpg\}.*</htmlpagefooter>#s', $jadwal);
        $this->assertStringContainsString('<sethtmlpagefooter name="kaki" value="on" />', $jadwal);
        $this->assertStringNotContainsString('border-top', $jadwal);
        $this->assertStringNotContainsString('<h1>', $jadwal, 'Judul lama di tengah halaman diganti kepala.');

        // Heat dan lintasan, lembar juri: judul kiri sesuai dokumen, kolom BIB (K248).
        $daftar = (new SeriLintasan())->untukUnduhan([$babak]);
        $heat   = (new UnduhanSeri('Lari 60 m – KU 10', $daftar))->html(false);
        $this->assertStringContainsString(UnduhanSeri::judulHeat(), $heat);
        $this->assertStringContainsString('>BIB</th>', $heat);
        $this->assertStringNotContainsString('No. Atlet', $heat);
        $this->assertStringContainsString('hal : {PAGENO}/{nbpg}', $heat);
        $this->assertStringContainsString('LEMBAR JURI', (new UnduhanSeri('Lari 60 m – KU 10 · Final', $daftar, UnduhanSeri::LEMBAR_JURI))->html(false));
    }

    public function testTombolPdfBermenuKertasDiPanelDanPublik(): void
    {
        $this->babakTerjadwal();
        setting('HalamanDepan.tampil_jadwal', true);

        $admin = $this->bukaSebagaiAdmin('admin/jadwal-pertandingan');
        $admin->assertOK();
        $xpath  = $this->xpathDari($admin);
        $dasar  = site_url('admin/jadwal-pertandingan/' . self::HARI . '/pdf');
        $wadah  = '//*[@data-unduh-hari]//*[@data-tombol-pdf][@data-kertas-bawaan="a4"]';
        $this->assertSame($dasar, $xpath->query($wadah . '//a[@data-tombol-pdf-pemicu]')->item(0)?->getAttribute('href'));
        $this->assertSame($dasar . '?kertas=f4', $xpath->query($wadah . '//a[@data-kertas="f4"]')->item(0)?->getAttribute('href'));
        $this->assertStringContainsString('"' . aset('js/tombol-pdf.js') . '"', $admin->getBody());

        $publik = $this->get('jadwal/' . JadwalPertandingan::penggalHari(self::HARI));
        $publik->assertOK();
        $x = $this->xpathDari($publik);
        $this->assertSame(1, $x->query('//*[@data-tombol-pdf]//a[@data-unduh-jadwal][@data-tombol-pdf-pemicu][@href="' . site_url('jadwal/' . self::HARI . '/pdf') . '"]')->length);
        $this->assertSame(1, $x->query('//*[@data-tombol-pdf]//a[@data-kertas="a4"][@href="' . site_url('jadwal/' . self::HARI . '/pdf') . '?kertas=a4"]')->length);
        $this->assertStringContainsString('"' . aset('js/tombol-pdf.js') . '"', $publik->getBody());
    }

    /**
     * Babak Final Lari 60 m putra berisi tiga atlet Lunas, terjadwal di
     * `HARI` dan sudah dibagi ke heat.
     */
    private function babakTerjadwal(): int
    {
        $atlet = array_map(fn (): array => $this->atletPanel(), range(1, 3));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Final', true, 'semua')['id'];
        $this->db->table('babak')->where('id', $id)->update(['tanggal' => self::HARI, 'jam_mulai' => '08:00:00']);
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => 1]);

        return $id;
    }

    /**
     * Ukuran halaman pertama PDF dari `/MediaBox`, dibulatkan ke poin.
     *
     * @return array{0: int, 1: int}
     */
    private function ukuran(CodeIgniter\Test\TestResponse $tanggapan): array
    {
        $isi = (string) $tanggapan->response()->getBody();
        $this->assertStringStartsWith('%PDF', $isi);
        $this->assertSame(1, preg_match('#/MediaBox \[0 0 ([\d.]+) ([\d.]+)\]#', $isi, $m), 'MediaBox tidak ditemukan.');

        return [(int) round((float) $m[1]), (int) round((float) $m[2])];
    }
}
