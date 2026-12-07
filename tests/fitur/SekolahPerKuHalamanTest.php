<?php

use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\MenuAdmin;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Halaman Sekolah per KU (F14-12, K249): menu, tabel ringkas, rincian per
 * KU, keadaan kosong, unduhan Excel, dan hanya untuk admin. Semua nama
 * sekolah dan atlet karangan.
 *
 * @internal
 */
final class SekolahPerKuHalamanTest extends UjiBasisData
{
    use FeatureTestTrait;
    use KirimFormulir;
    use PanelDataContoh;

    private const ALAMAT = ['admin/sekolah-per-ku', 'admin/sekolah-per-ku/excel'];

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

    public function testKosongBilaBelumAdaPendaftaranLunas(): void
    {
        $this->buatPendaftaranPanel(['status' => 'menunggu']);

        $hasil = $this->bukaSebagaiAdmin('admin/sekolah-per-ku');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(1, $xpath->query('//main//h2[normalize-space()="Belum ada sekolah yang terhitung"]')->length);
        $this->assertSame(0, $xpath->query('//table[@id="tabel-ringkas-ku"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="excel-sekolah-ku"]')->length);
    }

    public function testMenuTabelRingkasDanRincianKu(): void
    {
        $this->isiContoh();

        $hasil = $this->bukaSebagaiAdmin('admin/sekolah-per-ku');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);

        // Butir menu di kelompok Pendaftaran tepat sesudah Analitik, ditandai aktif, tidak di menu bawah.
        $alamat = array_column(MenuAdmin::kelompok()['Pendaftaran'], 'alamat');
        $this->assertSame(array_search('admin/analitik', $alamat, true) + 1, array_search('admin/sekolah-per-ku', $alamat, true));
        $this->assertSame(1, $xpath->query('//nav[@data-menu-admin="samping"]//a[@aria-current="page"][@data-menu-tautan="admin/sekolah-per-ku"][contains(., "Sekolah per KU")]')->length);
        $this->assertSame(0, $xpath->query('//nav[@data-menu-admin="samping"]//a[@aria-current="page"][@data-menu-tautan="admin/sekolah"]')->length, 'Menu Sekolah tidak ikut menyala.');
        $this->assertSame(0, $xpath->query('//nav[@data-menu-admin="bawah"]//a[@data-menu-tautan="admin/sekolah-per-ku"]')->length);
        $this->assertSame(1, $xpath->query('//nav[@data-jejak]//ol/li[last()]/*[@aria-current="page"][normalize-space()="Sekolah per KU"]')->length);

        // Kartu angka: sekolah unik dan KU yang punya sekolah.
        $this->assertSame('3', $this->teks($xpath, '//*[@data-angka="sekolah"]//*[@data-nilai]'));
        $this->assertSame('2', $this->teks($xpath, '//*[@data-angka="ku"]//*[@data-nilai]'));

        // Tabel ringkas: satu baris per KU urut Pengaturan, Jumlah = sekolah unik.
        $ku = [];
        foreach ($xpath->query('//table[@id="tabel-ringkas-ku"][@data-tabel-klien]/tbody/tr') as $tr) {
            $ku[trim($tr->getElementsByTagName('th')->item(0)->textContent)] = trim($xpath->query('td[@data-kolom="sekolah"]', $tr)->item(0)->textContent);
        }
        $this->assertSame(['KU 10' => '3', 'KU 12' => '1', 'KU 15' => '0'], $ku);
        $this->assertSame('3', $this->teks($xpath, '//table[@id="tabel-ringkas-ku"]/tfoot/tr[@data-jumlah]/td[@data-kolom="sekolah"]'));
        $this->assertSame(site_url('admin/sekolah-per-ku') . '?ku=' . $this->idInduk['ku12'] . '#rincian-ku', $xpath->query('//table[@id="tabel-ringkas-ku"]//tr[@data-ku="' . $this->idInduk['ku12'] . '"]//a')->item(0)?->getAttribute('href'));

        // Rincian bawaan: KU pertama yang punya sekolah (KU 10); nama kembar ditandai.
        $this->assertSame('page', $xpath->query('//ul[@id="tab-ku"]//a[@data-tab-ku="' . $this->idInduk['ku10'] . '"]')->item(0)?->getAttribute('aria-current'));
        $this->assertSame(3, $xpath->query('//table[@id="tabel-sekolah-ku"][@data-tabel-klien]/tbody/tr')->length);
        $this->assertSame(2, $xpath->query('//table[@id="tabel-sekolah-ku"]//*[@data-nama-sama]')->length);
        $this->assertSame(1, $xpath->query('//table[@id="tabel-sekolah-ku"]//th[@data-saring-kolom][normalize-space()="Kabupaten"]')->length);
        $this->assertSame('2', $this->teks($xpath, '//table[@id="tabel-nomor-ku"]//tr[@data-nomor="' . $this->idInduk['lari60putra'] . '"]/td[@data-kolom="sekolah"]'));

        // Pilih KU 12 lewat alamat.
        $ku12 = $this->xpathDari($this->bukaSebagaiAdmin('admin/sekolah-per-ku?ku=' . $this->idInduk['ku12']));
        $this->assertSame('page', $ku12->query('//ul[@id="tab-ku"]//a[@data-tab-ku="' . $this->idInduk['ku12'] . '"]')->item(0)?->getAttribute('aria-current'));
        $this->assertSame(['SD KEMBAR KARANGAN'], array_map('trim', array_map(
            static fn (DOMNode $n): string => $n->textContent,
            iterator_to_array($ku12->query('//table[@id="tabel-sekolah-ku"]/tbody/tr/td[2]/span[1]')),
        )));

        // KU tanpa sekolah: keadaan kosong di rinciannya.
        $ku15 = $this->bukaSebagaiAdmin('admin/sekolah-per-ku?ku=' . $this->idInduk['ku15']);
        $this->assertSame(1, $this->xpathDari($ku15)->query('//main//h2[normalize-space()="Belum ada sekolah di KU 15"]')->length);

        $html = $hasil->getBody();
        $this->assertStringContainsString(aset('js/tabel-admin.js'), $html);
        $this->assertSame(0, preg_match('/<[^>]+\son[a-z]+=|<[^>]+\sstyle=/i', (string) preg_replace('#<svg.*?</svg>#s', '', $html)), 'Tanpa atribut on…= atau style (CSP).');
    }

    public function testUnduhExcel(): void
    {
        $this->isiContoh();

        $hasil = $this->bukaSebagaiAdmin('admin/sekolah-per-ku/excel');
        $hasil->response()->buildHeaders();
        $this->assertStringStartsWith(EksporExcel::MIME, $hasil->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('filename="Sekolah_per_KU_', $hasil->response()->getHeaderLine('Content-Disposition'));

        $buku = $this->baca($hasil);
        $this->assertSame(['Ringkas', 'KU 10', 'KU 12', 'KU 15', 'Per nomor lomba'], $buku->getSheetNames());

        $ringkas = $buku->getSheetByName('Ringkas');
        $this->assertSame(['Kelompok umur', 'Sekolah', 'Sekolah putra', 'Sekolah putri'], $ringkas->rangeToArray('A1:D1')[0]);
        $this->assertSame(['KU 10', 3, 3, 0], $ringkas->rangeToArray('A2:D2', null, false, false)[0]);
        $this->assertSame(['Jumlah', 3, 3, 0], $ringkas->rangeToArray('A5:D5', null, false, false)[0]);
        $this->assertSame(DataType::TYPE_NUMERIC, $ringkas->getCell('B2')->getDataType());

        $ku10 = $buku->getSheetByName('KU 10');
        $this->assertSame(['No', 'Sekolah', 'NPSN', 'Kabupaten', 'Atlet putra', 'Atlet putri', 'Jumlah atlet'], $ku10->rangeToArray('A1:G1')[0]);
        $this->assertSame(4, $ku10->getHighestDataRow(), 'Tiga sekolah di KU 10.');
        $this->assertSame(DataType::TYPE_STRING, $ku10->getCell('C2')->getDataType(), 'NPSN sebagai teks.');
        $this->assertSame(1, $buku->getSheetByName('KU 15')->getHighestDataRow(), 'KU tanpa sekolah: hanya judul kolom.');

        $nomor = $buku->getSheetByName('Per nomor lomba');
        $this->assertSame(['Kelompok umur', 'Nomor lomba', 'Kategori', 'Jenis', 'Sekolah', 'Atlet', 'Regu'], $nomor->rangeToArray('A1:G1')[0]);
        $this->assertSame(['KU 10', 'Lari 60 m', 'Putra', 'Individu', 2], $nomor->rangeToArray('A2:E2', null, false, false)[0]);
    }

    public function testHanyaAdminJuriDitolak(): void
    {
        foreach (self::ALAMAT as $alamat) {
            $this->get($alamat)->assertRedirectTo(site_url('admin/masuk'));
        }

        foreach (self::ALAMAT as $alamat) {
            $this->bukaSebagaiAdmin($alamat, UjiHalaman::SESI_JURI)->assertRedirectTo(site_url('admin/juri'));
        }
    }

    public function testWasitDitolak(): void
    {
        foreach (self::ALAMAT as $alamat) {
            $this->bukaSebagaiAdmin($alamat, UjiHalaman::SESI_WASIT)->assertRedirectTo(site_url('admin/wasit'));
        }
    }

    /**
     * KU 10: dua sekolah bernama sama (NPSN beda, Kudus dan Pati) dan satu
     * sekolah lain; sekolah kembar Kudus juga di KU 12; satu pendaftaran
     * Menunggu tidak dihitung.
     */
    private function isiContoh(): void
    {
        $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KEMBAR KARANGAN', 'npsn' => '99990101', 'jenjang' => 'A', 'kabupaten' => 'Kudus'],
            'status'  => 'lunas',
            'atlet'   => [$this->atletPanel(), $this->atletPanel(['ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor' => ['lari60putraKu12']])],
        ]);
        $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD KEMBAR KARANGAN', 'npsn' => '99990102', 'jenjang' => 'A', 'kabupaten' => 'Pati'],
            'status'  => 'lunas',
            'atlet'   => [$this->atletPanel(['nomor' => ['frog']])],
        ]);
        $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SD REKAAN', 'npsn' => '99990103', 'jenjang' => 'A', 'kabupaten' => 'Jepara'],
            'status'  => 'lunas',
            'atlet'   => [$this->atletPanel()],
        ]);
        $this->buatPendaftaranPanel(['sekolah' => ['nama' => 'SD MENUNGGU', 'npsn' => '99990104', 'jenjang' => 'A', 'kabupaten' => 'Kudus']]);
    }

    private function teks(DOMXPath $xpath, string $kueri): string
    {
        return trim((string) $xpath->query($kueri)->item(0)?->textContent);
    }

    private function baca(TestResponse $hasil): Spreadsheet
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $isi    = (string) ob_get_clean();
        $berkas = tempnam(sys_get_temp_dir(), 'sekolah-ku') . '.xlsx';
        file_put_contents($berkas, $isi);

        try {
            return IOFactory::load($berkas);
        } finally {
            @unlink($berkas);
        }
    }
}
