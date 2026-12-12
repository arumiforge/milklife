<?php

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\DokumenHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\LembarResmi;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Istilah;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\I18n\Time;
use Tests\Support\HasilBukuContoh;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Hasil di web bergaya lembar resmi (F15-16, K274 butir 6, K290): halaman
 * hasil per nomor bawaan lembar resmi dengan tombol Tampilan biasa, halaman
 * publik Hasil Lengkap (hanya nomor terbit, tata letak buku dengan daftar
 * isi di samping, unduh Buku Hasil PDF), halaman Hasil dipisah sudah ada
 * juara dan belum (F17-24), lembar di bingkai geser tanpa kolom tersembunyi, dan huruf
 * Courier New dari perangkat pengunjung tanpa berkas huruf di web. Semua
 * nama dan NISN karangan.
 *
 * @internal
 */
final class HasilLengkapTest extends UjiBasisData
{
    use HasilBukuContoh;
    use KirimFormulir;
    use PanelDataContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        Time::setTestNow();
        parent::tearDown();
    }

    public function testHasilPerNomorBawaanLembarResmiDenganTampilanBiasa(): void
    {
        $this->siapkanHasil();
        $halaman = $this->get('hasil/' . $this->idInduk['lari60putra']);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);

        // Lembar resmi lebih dulu, tampilan biasa sesudahnya; keduanya punya tombol beralih.
        $tampilan = array_map(static fn (DOMElement $e): string => $e->getAttribute('data-tampilan'), iterator_to_array($xpath->query('//main//*[@data-tampilan]')));
        $this->assertSame(['resmi', 'biasa'], $tampilan);
        $this->assertSame('Tampilan biasa', trim($xpath->query('//*[@data-tampilan="resmi"]//button[@data-ganti-tampilan="biasa"]')->item(0)->textContent));
        $this->assertSame('Lembar resmi', trim($xpath->query('//*[@data-tampilan="biasa"]//button[@data-ganti-tampilan="resmi"]')->item(0)->textContent));
        $this->assertSame('button', $xpath->query('//button[@data-ganti-tampilan="biasa"]')->item(0)->getAttribute('type'));

        // Pilihan dipasang di <head> sebelum halaman tergambar, alamat aset bersidik isi (K253).
        $skrip = $xpath->query('//head/script[contains(@src, "js/tampilan-hasil")]');
        $this->assertSame(1, $skrip->length);
        $this->assertMatchesRegularExpression('/\?v=[0-9a-f]+$/', $skrip->item(0)->getAttribute('src'));
        $this->assertFalse($skrip->item(0)->hasAttribute('defer'));

        // Susunan sama dengan Buku Hasil: Event, judul babak, heat dengan angin, gabungan, Q/q.
        $lembar = $xpath->query('//*[@data-tampilan="resmi"]//*[@data-lembar-resmi]')->item(0);
        $teks   = preg_replace('/[ \t\r\n]+/', ' ', $lembar->textContent);
        $this->assertMatchesRegularExpression('/Event 1\x{00A0} KU 10 Putra Lari 60 m/u', $teks);
        $this->assertStringContainsString('Hasil – Penyisihan – Rabu 09/12/26 – Kode 101', $teks);
        $this->assertStringContainsString('Hasil – Final – Kamis 10/12/26 – Kode 105', $teks);
        $this->assertMatchesRegularExpression('/Heat 1\x{00A0}\x{00A0} Angin: \+1\.2/u', $teks);
        $this->assertStringContainsString('Peringkat gabungan semua heat', $teks);
        $this->assertSame(3, $xpath->query('(.//*[@data-heat])[1]/following-sibling::table[1]//tr[@data-baris]', $lembar)->length);
        // Lari 60 m dua heat ke Final: 3 kedatangan teratas tiap heat Q (K406).
        $this->assertSame(['Q', 'Q', 'Q'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('(.//table[@data-tabel-hasil])[1]//tr[@data-baris]/td[last()]', $lembar))));
        $this->assertSame(3, $xpath->query('.//*[@id="resmi-babak-' . $this->babak['final'] . '"]//tr[contains(@class, "juara")]', $lembar)->length);
        $this->assertSame(1, $xpath->query('.//*[@id="resmi-babak-' . $this->babak['penyisihan'] . '"]', $lembar)->length);

        // Tidak ada kolom yang disembunyikan; lembar di bingkai geser, tanpa petunjuk geser (halaman publik cukup judul).
        $this->assertSame(0, $xpath->query('.//*[contains(@class, "hidden")]', $lembar)->length);
        $this->assertSame(['Rank', 'BIB', 'Nama atlet', 'YR', 'Sekolah', 'Time', ''], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($xpath->query('(.//table[@data-tabel-hasil])[1]//th', $lembar))));
        $gulir = $xpath->query('./parent::div[contains(@class, "tabel-publik-gulir")]', $lembar)->item(0);
        $this->assertSame('region', $gulir->getAttribute('role'));
        $this->assertSame('0', $gulir->getAttribute('tabindex'));
        $this->assertSame(0, $xpath->query('//*[@data-petunjuk-geser]')->length);

        // Tampilan biasa tetap seperti sebelumnya, berkepala gradasi.
        $biasa = $xpath->query('//*[@data-tampilan="biasa"]//*[@data-tabel-hasil]');
        $this->assertSame(2, $biasa->length);
        $this->assertStringContainsString('kepala-tabel-publik', $xpath->query('.//thead', $biasa->item(0))->item(0)->getAttribute('class'));
        // Tanpa keterangan lembar resmi: halaman publik cukup judul.
        $this->assertSame(0, $xpath->query('//*[@data-tampilan="resmi"]//details')->length);
        $this->assertStringNotContainsString('sama dengan Buku Hasil', $xpath->query('//main')->item(0)->textContent);
    }

    public function testLembarResmiTetapFormatLamaTampilanBiasaGayaPanitia(): void
    {
        // F15-24, K296 butir 8: lembar resmi dan Hasil Lengkap tetap 3:38.25; tampilan biasa 03'38"25.
        $this->siapkanHasil();
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->where('atlet_id', $this->atlet['P1'])->update(['prestasi' => 21825]);
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->where('atlet_id', $this->atlet['P4'])->update(['prestasi' => 730]);

        $xpath  = $this->xpathDari($this->get('hasil/' . $this->idInduk['lari60putra']));
        $resmi  = $xpath->query('//*[@data-tampilan="resmi"]')->item(0)->textContent;
        $biasa  = $xpath->query('//*[@data-tampilan="biasa"]')->item(0)->textContent;
        $this->assertStringContainsString('3:38.25', $resmi);
        $this->assertStringNotContainsString("03'38", $resmi);
        $this->assertStringContainsString('7.30', $resmi);
        $this->assertStringContainsString("03'38\"25", $biasa);
        $this->assertStringContainsString('7,30', $biasa);
        $this->assertStringNotContainsString('3:38', $biasa);

        // Hari Final ditulis langsung: `hasil/lengkap` membuka hari ini selama masa lomba.
        $lengkap = $this->xpathDari($this->get('hasil/lengkap/kamis-10-des'))->query('//main')->item(0)->textContent;
        $this->assertStringContainsString('3:38.25', $lengkap);
        $this->assertStringNotContainsString("03'38", $lengkap);

        // Excel hasil: gaya panitia sebagai teks.
        $tanggapan = $this->get('hasil/' . $this->idInduk['lari60putra'] . '/excel')->response();
        $this->assertInstanceOf(CodeIgniter\HTTP\DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'milklife-resmi-') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            $sel = null;

            foreach (PhpOffice\PhpSpreadsheet\IOFactory::load($berkas)->getAllSheets() as $lembar) {
                foreach ($lembar->getRowIterator() as $baris) {
                    foreach ($baris->getCellIterator() as $c) {
                        $sel ??= $c->getValue() === "03'38\"25" ? $c : null;
                    }
                }
            }

            $this->assertNotNull($sel, 'Excel memuat 03\'38"25.');
            $this->assertSame(PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING, $sel->getDataType());
        } finally {
            @unlink($berkas);
        }
    }

    public function testBabakBelumTerbitDanNomorTanpaIsi(): void
    {
        $this->siapkanHasil();

        // Final dikosongkan: lembar resmi hanya Penyisihan, Final disebut belum terbit.
        $this->db->table('hasil')->where('babak_id', $this->babak['final'])->update(['prestasi' => null, 'peringkat' => null]);
        $xpath = $this->xpathDari($this->get('hasil/' . $this->idInduk['lari60putra']));
        $this->assertSame('(Final belum terbit)', trim($xpath->query('//*[@data-tampilan="resmi"]//*[@data-belum-terbit]')->item(0)->textContent));
        $this->assertSame(1, $xpath->query('//*[@data-tampilan="resmi"]//*[@data-babak]')->length);

        // Nomor terbit tanpa babak berisi hasil: hanya tampilan biasa, tanpa tombol dan skrip.
        $this->db->table('hasil')->where('babak_id', $this->babak['belum'])->update(['prestasi' => null, 'peringkat' => null]);
        (new HasilLomba())->terbitkan($this->idInduk['lari80putri'], true);
        $halaman = $this->get('hasil/' . $this->idInduk['lari80putri']);
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $this->assertSame(0, $xpath->query('//*[@data-tampilan] | //*[@data-ganti-tampilan] | //*[@data-lembar-resmi]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "tampilan-hasil")]')->length);
        $this->assertSame(1, $xpath->query('//main//*[@data-tabel-hasil]')->length);
    }

    public function testHasilLengkapHanyaNomorTerbitDenganDaftarIsiPerHari(): void
    {
        $this->siapkanHasil();
        // Per hari sejak F15-32 (K303 butir 1): Rabu dan Kamis masing-masing satu alamat.
        $halaman = $this->get('hasil/lengkap/rabu-9-des');
        $halaman->assertOK();
        $xpath = $this->xpathDari($halaman);
        $kamis = $this->xpathDari($this->get('hasil/lengkap/kamis-10-des'));

        // Menu Hasil aktif; jejak Beranda > Hasil > Hasil Lengkap.
        $this->assertSame('Hasil', trim($xpath->query('//nav[@aria-label="Menu utama"]//a[@aria-current="page"]')->item(0)->textContent));
        $this->assertSame([site_url('/'), site_url('hasil')], array_map(static fn (DOMElement $a): string => $a->getAttribute('href'), iterator_to_array($xpath->query('//nav[@data-jejak-publik]//a'))));

        // Hanya nomor terbit, urut seperti Buku Hasil ("Event n" tetap), judul menaut ke halaman nomornya.
        $judul = static fn (DOMXPath $x): array => array_map(static fn (DOMNode $n): string => preg_replace('/[ \t\r\n]+/', ' ', trim($n->textContent)), iterator_to_array($x->query('//*[@data-lembar-resmi]//h2[contains(@class, "judul-nomor")]')));
        $this->assertSame(
            ["Event 1\u{00A0} KU 10 Putra Lari 60 m", "Event 2\u{00A0} KU 10 Putri Lari 60 m", "Event 3\u{00A0} KU 10 Putra Lompat Jauh", "Event 5\u{00A0} KU 10 Putra Kanga's Escape"],
            $judul($xpath),
        );
        $this->assertSame(["Event 1\u{00A0} KU 10 Putra Lari 60 m", "Event 4\u{00A0} KU 10 Putra Lompat Tinggi", "Event 6\u{00A0} KU 12 Putra Trilomba"], $judul($kamis));
        $this->assertStringNotContainsString('Lari 80 m', (string) $halaman->getBody());
        $this->assertSame(site_url('hasil/' . $this->idInduk['lari60putra']), $xpath->query('//*[@data-lembar-resmi]//h2//a')->item(0)->getAttribute('href'));

        // Kop tiga baris dengan garis ====; tiap nomor bagian buka-tutup sendiri, tertutup (F17-12).
        $kop = $xpath->query('//*[@data-kop-hasil-lengkap]/p');
        $this->assertSame(3, $kop->length);
        $this->assertSame('HASIL LENGKAP SERI 2 TAHUN 2026', trim($kop->item(1)->textContent));
        $this->assertSame(1, $xpath->query('//*[@data-lembar-resmi]//div[@class="garis"]')->length);
        $this->assertSame(4, $xpath->query('//ol[@data-daftar-event]/li[@data-event-lengkap]/details[not(@open)][summary][.//*[@data-lembar-resmi]//article[@data-nomor-resmi]]')->length);
        $this->assertSame('Event 1', trim($xpath->query('//li[@data-event-lengkap]//summary/span[1]')->item(0)->textContent));
        $this->assertSame(1, $xpath->query('//*[@data-alat-event][@hidden][.//input[@type="search"][@data-cari-event]][.//button[@data-buka-semua-event]][.//button[@data-tutup-semua-event]]')->length);

        // Tata letak buku (F17-24): daftar isi dan alat cari di sisi kiri, alat di bawah daftar isi; lembar selebar kolomnya.
        $this->assertSame(1, $xpath->query('//*[@data-buku-hasil]/aside[@data-sisi-buku][*[1][self::details[@data-daftar-isi]]][*[2][@data-alat-event]]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-daftar-isi]//nav[@data-daftar-isi-gulir]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-buku-hasil]//*[@data-bingkai-resmi][contains(@class, "max-w-5xl")]')->length);

        // Daftar isi hari itu urut nomor seperti isinya: Event n, lalu babaknya dengan kode dan jam.
        $this->assertSame([self::RABU], array_map(static fn (DOMElement $s): string => $s->getAttribute('data-hari'), iterator_to_array($xpath->query('//*[@data-daftar-isi]//section[@data-hari]'))));
        $nomorIsi = static fn (DOMXPath $x): array => array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//*[@data-daftar-isi]//a[@data-isi-nomor]/span[1]')));
        $this->assertSame(['Event 1', 'Event 2', 'Event 3', 'Event 5'], $nomorIsi($xpath));
        $this->assertSame(['Event 1', 'Event 4', 'Event 6'], $nomorIsi($kamis));
        $kode = static fn (DOMXPath $x): array => array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//*[@data-daftar-isi]//a[@data-isi-babak]/span[2]')));
        $this->assertSame(['Kode 101 · 08.00', 'Kode 102 · 08.00', 'Kode 103 · 08.00', 'Kode 104 · 08.00'], $kode($xpath));
        $this->assertSame(['Kode 105 · 08.00', 'Kode 106 · 08.00', 'Kode 107 · 08.00'], $kode($kamis));

        foreach ([$xpath, $kamis] as $x) {
            foreach ($x->query('//a[@data-isi-babak]') as $a) {
                $this->assertSame(1, $x->query('//*[@data-lembar-resmi]//*[@id="' . substr($a->getAttribute('href'), 1) . '"]')->length, $a->getAttribute('href'));
                $this->assertSame(1, $x->query('//li[@data-event-lengkap="' . $a->getAttribute('data-isi-event') . '"]//*[@id="' . substr($a->getAttribute('href'), 1) . '"]')->length, 'Babak di nomornya.');
            }

            foreach ($x->query('//a[@data-isi-nomor]') as $a) {
                $this->assertSame(1, $x->query('//li[@data-event-lengkap="' . $a->getAttribute('data-isi-nomor') . '"]/details[@id="' . substr($a->getAttribute('href'), 1) . '"]')->length, $a->getAttribute('href'));
            }
        }

        $this->assertStringContainsString('KU 10 Putra Lari 60 m – Penyisihan', $xpath->query('//*[@data-daftar-isi]//a[@data-isi-babak]')->item(0)->textContent);

        // Unduh Buku Hasil semua hari dan hari itu, dengan pilihan kertas.
        $this->assertSame(site_url('hasil/lengkap/pdf'), $xpath->query('//*[@data-pita-judul]//a[@data-unduh-buku-hasil]')->item(0)->getAttribute('href'));
        $this->assertSame(site_url('hasil/lengkap/pdf') . '?hari=' . self::KAMIS . '&kertas=f4', $kamis->query('//main//a[@data-kertas="f4"][contains(@href, "hari=")]')->item(0)->getAttribute('href'));

        // Halaman Hasil menaut ke Hasil Lengkap.
        $this->assertSame(site_url('hasil/lengkap'), $this->xpathDari($this->get('hasil'))->query('//a[@data-tautan-hasil-lengkap]')->item(0)->getAttribute('href'));
    }

    public function testHasilLengkapKosongDanUnduhan(): void
    {
        $kosong = $this->get('hasil/lengkap');
        $kosong->assertOK();
        $kosong->assertSeeElement('#hasil-lengkap-kosong');
        $this->assertTidakDitemukan('hasil/lengkap/pdf');

        $this->siapkanHasil();
        $unduh = $this->get('hasil/lengkap/pdf?hari=' . self::KAMIS . '&kertas=f4');
        $unduh->assertOK();
        $this->assertStringStartsWith('application/pdf', $unduh->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('BukuHasil_20261210', $unduh->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $unduh->response()->getBody());

        foreach (['hasil/lengkap/pdf?hari=2027-01-01', 'hasil/lengkap/pdf?hari=besok'] as $alamat) {
            $this->assertTidakDitemukan($alamat);
        }

        helper('filesystem');
        delete_files(App\Libraries\Hasil\BukuHasil::FOLDER_TEMBOLOK);
    }

    public function testTerbitSajaDanHasilDipisahSudahAdaJuaraDanBelum(): void
    {
        $this->assertSame([['no' => 1, 'babak' => [1]]], LembarResmi::terbit([['no' => 1, 'babak' => [1]], ['no' => 2, 'babak' => []]]));

        // Final Lari 60 m putri tanpa peringkat: juara belum ditetapkan (F17-24, K349).
        $this->siapkanHasil();
        $this->db->table('hasil')->where('babak_id', $this->babak['putri'])->update(['peringkat' => null]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['tidak_dilombakan' => 1, 'alasan_tidak_dilombakan' => 'Peserta kurang']);
        $xpath = $this->xpathDari($this->get('hasil'));
        $kartu = static fn (string $kelompok): array => array_map(static fn (DOMElement $e): int => (int) $e->getAttribute('data-hasil-nomor'), iterator_to_array($xpath->query('//*[@data-hasil-ku]//section[@data-kelompok-hasil="' . $kelompok . '"]//li[@data-hasil-nomor]')));

        $this->assertContains($this->idInduk['lari60putra'], $kartu('juara'));
        $this->assertSame([$this->idInduk['lari60putri']], $kartu('belum'));
        $this->assertSame([$this->idInduk['frog']], $kartu('batal'));
        $this->assertNotContains($this->idInduk['lari60putri'], $kartu('juara'));

        // Urutan bagian dalam satu KU: sudah ada juara dulu.
        $ku10 = $xpath->query('//*[@data-hasil-ku][.//li[@data-hasil-nomor="' . $this->idInduk['lari60putri'] . '"]]')->item(0);
        $this->assertSame(['juara', 'belum', 'batal'], array_map(static fn (DOMElement $e): string => $e->getAttribute('data-kelompok-hasil'), iterator_to_array($xpath->query('.//section[@data-kelompok-hasil]', $ku10))));
        $this->assertSame('Juara belum ditetapkan', preg_replace('/\s+/', ' ', trim($xpath->query('.//section[@data-kelompok-hasil="belum"]/h3', $ku10)->item(0)->textContent)));
    }

    public function testTeksPeringkatGabunganDanTandaCrBisaDimatikanDiDokumen(): void
    {
        $this->siapkanHasil();
        $data = (new BukuHasil())->data(null, $this->idInduk['lari60putra']);
        $this->assertStringContainsString('Peringkat gabungan semua heat', BukuHasil::htmlNomor($data));

        // Pengaturan > Aturan klasemen (F17-27, K351): semua sakelar dimatikan (tanda lolos F17-60, K409).
        $halaman = $this->bukaSebagaiAdmin('admin/pengaturan/hasil');
        $this->assertSame(3, $this->xpathDari($halaman)->query('//*[@data-dokumen-hasil]//input[@type="checkbox"][@checked]')->length);
        $simpan = $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0'], 'dokumen' => '1']);
        $simpan->assertRedirectTo(site_url('admin/pengaturan/hasil'));
        $this->assertFalse(DokumenHasil::tandaRekor());
        $this->assertFalse(DokumenHasil::teksGabungan());
        $this->assertStringNotContainsString('Peringkat gabungan semua heat', BukuHasil::htmlNomor($data));

        // Web tetap menulisnya. Jam dibekukan di hari penyisihan: tanpa hari, Hasil Lengkap membuka hari ini bila hari lomba.
        Time::setTestNow(self::RABU . ' 10:00:00');
        $this->assertStringContainsString('Peringkat gabungan semua heat', (string) $this->get('hasil/lengkap')->getBody());
        Time::setTestNow();

        // Isian lama tanpa bagian dokumen tidak mengubah sakelar.
        $this->kirimSebagaiAdmin('admin/pengaturan/hasil', ['metode' => 'medali', 'poin' => ['7', '5', '4', '3', '2', '1', '0', '0']]);
        $this->assertFalse(DokumenHasil::teksGabungan());

        $bersih = DokumenHasil::bersihkan(['event' => [['babak' => [['gabungan' => 'Peringkat gabungan semua heat.', 'heat' => [['baris' => [['rekor' => 'CR']]]]]]]]], false, true);
        $this->assertSame('', $bersih['event'][0]['babak'][0]['heat'][0]['baris'][0]['rekor']);
        $this->assertSame('Peringkat gabungan semua heat.', $bersih['event'][0]['babak'][0]['gabungan']);
    }

    public function testUnduhSatuBabakDanBabakBukaTutup(): void
    {
        $this->siapkanHasil();
        $id    = $this->idInduk['lari60putra'];
        $hasil = new HasilLomba();
        $nomor = $hasil->nomor($id);
        $semua = $hasil->semuaBabak($nomor);

        // Pilihan babak (F17-28, K353): kosong = semua, id nomor ini = satu babak, lainnya ditolak.
        $this->assertCount(2, UnduhanHasil::pilihBabak($semua, null));
        $this->assertSame([$this->babak['final']], array_map('intval', array_column(UnduhanHasil::pilihBabak($semua, (string) $this->babak['final']), 'id')));
        $this->assertNull(UnduhanHasil::pilihBabak($semua, '999999'));
        $this->assertNull(UnduhanHasil::pilihBabak($semua, 'final'));

        $hanyaPenyisihan = (new UnduhanHasil($nomor, UnduhanHasil::pilihBabak($semua, (string) $this->babak['penyisihan']), false, false, 'Penyisihan'))->html();
        $this->assertStringContainsString('Penyisihan', $hanyaPenyisihan);
        $this->assertStringNotContainsString('Hasil – Final', $hanyaPenyisihan);
        $this->assertStringStartsWith('Hasil_KU10Lari60mputraFinal_', UnduhanHasil::namaBerkas($nomor, 'pdf', false, false, 'Final'));

        // Panel: pilih babak dulu, lalu menu unduh; babak terakhir terbuka, lainnya tertutup.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $id));
        $this->assertSame(['', (string) $this->babak['penyisihan'], (string) $this->babak['final']], array_map(static fn (DOMElement $o): string => $o->getAttribute('value'), iterator_to_array($x->query('//select[@data-pilih-babak-unduh="unduh-hasil-nomor"]/option'))));
        $this->assertSame(2, $x->query('//*[@id="unduh-hasil-nomor"]//a[contains(@href, "/pdf")]')->length);
        $this->assertSame([false, true], array_map(static fn (DOMElement $d): bool => $d->hasAttribute('open'), iterator_to_array($x->query('//details[@data-isi-babak]'))));
        $this->assertSame(2, $x->query('//*[@data-babak-semua]')->length);

        $excel = $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $id . '/excel?babak=' . $this->babak['final']);
        $excel->assertStatus(200);
        $this->assertSame(1, count($this->lembarExcel($excel)), 'Excel hanya lembar Final.');
        $this->assertDitolak(fn () => $this->bukaSebagaiAdmin('admin/hasil/nomor/' . $id . '/pdf?babak=999999'));

        // Publik dan daftar heat ikut bisa dipilih.
        $publik = $this->xpathDari($this->get('hasil/' . $id));
        $this->assertSame(3, $publik->query('//select[@data-pilih-babak-unduh="unduh-hasil-publik"][not(@data-pilih-param)]/option')->length);
        $pdf = $this->get('hasil/' . $id . '/pdf?babak=' . $this->babak['penyisihan']);
        $pdf->assertOK();
        $this->assertStringContainsString('Penyisihan', $pdf->response()->getHeaderLine('Content-Disposition'));
        $this->assertDitolak(fn () => $this->get('hasil/' . $id . '/excel?babak=abc'));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/seri/nomor/' . $id))->query('//select[@data-pilih-babak-unduh="unduh-heat-nomor"]')->length);
        $heat = $this->bukaSebagaiAdmin('admin/seri/nomor/' . $id . '/excel?babak=' . $this->babak['final']);
        $heat->assertStatus(200);
        $this->assertInstanceOf(CodeIgniter\HTTP\DownloadResponse::class, $heat->response());
    }

    private function assertDitolak(callable $buka): void
    {
        try {
            $hasil = $buka();
            $this->assertSame(404, $hasil->response()->getStatusCode());
        } catch (PageNotFoundException $e) {
            $this->assertSame('Babak tidak ditemukan di nomor ini.', $e->getMessage());
        }
    }

    /**
     * Nama lembar berkas Excel unduhan.
     *
     * @return list<string>
     */
    private function lembarExcel(CodeIgniter\Test\TestResponse $hasil): array
    {
        $tanggapan = $hasil->response();
        $this->assertInstanceOf(CodeIgniter\HTTP\DownloadResponse::class, $tanggapan);
        ob_start();
        $tanggapan->sendBody();
        $berkas = tempnam(sys_get_temp_dir(), 'hasil') . '.xlsx';
        file_put_contents($berkas, (string) ob_get_clean());

        try {
            return PhpOffice\PhpSpreadsheet\IOFactory::load($berkas)->getSheetNames();
        } finally {
            unlink($berkas);
        }
    }

    public function testHurufCourierNewDariPerangkatTanpaBerkasHuruf(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');
        $awal = strpos($css, '/* ===== F15-16');
        $blok = substr($css, $awal, strpos($css, '/* ===== akhir F15-16') - $awal);

        // @font-face hanya local(): tidak ada berkas huruf yang disebar, tanpa CDN (K290).
        $this->assertSame(4, substr_count($blok, '@font-face {'));
        $this->assertStringContainsString('local("Courier New")', $blok);
        $this->assertStringNotContainsString('url(', $blok);
        $this->assertMatchesRegularExpression('/font-family: "Lembar Resmi", "Courier New", Courier, monospace;/', $blok);
        $this->assertSame([], glob(FCPATH . 'aset/{,*/,*/*/,*/*/*/}cour*.{ttf,otf,woff,woff2}', GLOB_BRACE) ?: []);
    }

    private function assertTidakDitemukan(string $alamat): void
    {
        try {
            $this->get($alamat);
            $this->fail('Seharusnya tidak ditemukan: ' . $alamat);
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }
}
