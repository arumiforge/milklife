<?php

use App\Libraries\Panel\JendelaPesan;
use CodeIgniter\I18n\Time;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Jendela pesan panel admin (F16-06, K322): `pesan_jendela()` dan
 * `JendelaPesan`, tampilan `tata_letak/_pesan_tw` (dialog, galat sebagai
 * jendela, pesan singkat yang hilang sendiri), dan simpan Pengaturan yang
 * menyebut nilai yang berubah.
 *
 * @internal
 */
final class JendelaPesanAdminTest extends UjiBasisData
{
    use KirimFormulir;

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    // ---------- Penolong pengendali ----------

    public function testPesanJendelaMerapikanData(): void
    {
        $this->assertSame(
            ['judul' => 'Album dihapus', 'isi' => 'Album "Hari 1" sudah dihapus.', 'rincian' => ['24 foto ikut dihapus'], 'jenis' => 'sukses', 'catatan' => ''],
            pesan_jendela(' Album dihapus ', ['24 foto ikut dihapus', ' ', ''], 'sukses', 'Album "Hari 1" sudah dihapus.'),
        );
        $this->assertSame('sukses', pesan_jendela('X', [], 'aneh')['jenis'], 'Jenis tidak dikenal menjadi sukses.');
        $this->assertSame(JendelaPesan::TANPA_PERUBAHAN, JendelaPesan::simpan('Disimpan', [])['isi']);
        $this->assertSame('', JendelaPesan::simpan('Disimpan', ['Seri: 1 → 2'])['isi']);

        // Data sesi yang rusak tidak ditampilkan.
        $this->assertNull(JendelaPesan::dariSesi('teks biasa'));
        $this->assertNull(JendelaPesan::dariSesi(['judul' => '  ']));
        $this->assertSame(['A', 'B'], JendelaPesan::dariSesi(['judul' => 'Judul', 'rincian' => ['A', ['x'], 'B']])['rincian']);
    }

    public function testPerubahanBerlabelManusiawi(): void
    {
        $lama = ['batas' => '20', 'buka' => '', 'usia' => 'tahun', 'tanggal' => '2026-12-09', 'teks' => 'Pendek', 'sama' => 'x', 'kuota' => '2'];
        $baru = ['batas' => '25', 'buka' => true, 'usia' => 'tahun_bulan', 'tanggal' => '2026-12-10', 'teks' => str_repeat('panjang ', 20), 'sama' => 'x', 'kuota' => ''];

        $this->assertSame([
            'Batas atlet per sekolah: 20 → 25',
            'Buka pendaftaran sekarang: Tidak → Ya',
            'Tampilan usia: Tahun saja → Tahun dan bulan',
            'Tanggal mulai: 9 Desember 2026 → 10 Desember 2026',
            'Teks pengantar diubah',
            'Kuota: 2 → kosong',
        ], JendelaPesan::perubahan($lama, $baru, [
            'batas'   => 'Batas atlet per sekolah',
            'buka'    => ['Buka pendaftaran sekarang', JendelaPesan::YA_TIDAK],
            'usia'    => ['Tampilan usia', ['tahun' => 'Tahun saja', 'tahun_bulan' => 'Tahun dan bulan']],
            'tanggal' => ['Tanggal mulai', 'tanggal'],
            'teks'    => 'Teks pengantar',
            'sama'    => 'Tidak berubah',
            'kuota'   => 'Kuota',
        ]));
        $this->assertSame(['Logo diubah'], JendelaPesan::perubahan(['logo' => 'a.webp'], ['logo' => 'b.webp'], ['logo' => ['Logo', 'ringkas']]));
    }

    // ---------- Tampilan ----------

    public function testJendelaPesanTampilSebagaiDialog(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;
        session()->setFlashdata('pesan_jendela', pesan_jendela('Pengaturan <pendaftaran> disimpan', ['Batas: 20 → 25', '3 heat dikunci'], 'sukses', 'Isi pesan.', 'Langkah berikutnya.'));

        $html    = view('Tests\Support\Views\contoh_admin');
        $xpath   = $this->xpathHtml($html);
        $jendela = $xpath->query('//main[@id="isi"]//dialog[@id="jendela-pesan"][@data-jendela-pesan][@open]')->item(0);

        $this->assertNotNull($jendela, 'Tanpa JavaScript dialog terbuka biasa sebagai kotak di atas isi.');
        $this->assertSame('sukses', $jendela->getAttribute('data-jenis'));
        $this->assertSame('jendela-pesan-judul', $jendela->getAttribute('aria-labelledby'));
        $this->assertSame('Pengaturan <pendaftaran> disimpan', trim($xpath->query('.//h2[@id="jendela-pesan-judul"]', $jendela)->item(0)->textContent));
        $this->assertSame('Isi pesan.', trim($xpath->query('.//*[@data-jendela-isi]', $jendela)->item(0)->textContent));
        $this->assertSame(['Batas: 20 → 25', '3 heat dikunci'], array_map(static fn (DOMNode $li): string => trim($li->textContent), iterator_to_array($xpath->query('.//ul[@data-jendela-rincian]/li', $jendela))));
        $this->assertSame('Langkah berikutnya.', trim($xpath->query('.//*[@data-jendela-catatan]', $jendela)->item(0)->textContent));

        // Tombol Tutup menutup dialog tanpa JavaScript dan menerima fokus saat jendela dibuka.
        $tutup = $xpath->query('.//form[@method="dialog"]/button[@type="submit"][@autofocus][@data-jendela-tutup]', $jendela)->item(0);
        $this->assertNotNull($tutup);
        $this->assertSame('Tutup', trim($tutup->textContent));

        // Skrip jendela dimuat tepat setelah pesan; kelas modal hanya berlaku saat dibuka skrip.
        $this->assertMatchesRegularExpression('#</dialog>\s*</div>\s*<script src="[^"]*aset/js/pesan-admin(\.min)?\.js[^"]*"></script>#', $html);
        $this->assertStringContainsString('[&:modal]:max-w-lg', $jendela->getAttribute('class'));
        $this->assertStringContainsString('backdrop:bg-gray-900/50', $jendela->getAttribute('class'));
    }

    public function testGalatMenjadiJendelaKecualiPesanSingkat(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;
        session()->setFlashdata('pesan_galat', 'Album tidak bisa dihapus.');

        $xpath   = $this->xpathHtml(view('Tests\Support\Views\contoh_admin'));
        $jendela = $xpath->query('//dialog[@data-jendela-pesan][@data-jenis="galat"]')->item(0);
        $this->assertNotNull($jendela);
        $this->assertSame(JendelaPesan::JUDUL_GALAT, trim($xpath->query('.//h2', $jendela)->item(0)->textContent));
        $this->assertSame('Album tidak bisa dihapus.', trim($xpath->query('.//*[@data-jendela-isi]', $jendela)->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//*[@data-pesan="pesan_galat"]')->length);

        // Galat isian per baris (kilat `pesan_singkat`) dan halaman hari lomba: tetap kotak.
        foreach ([['contoh_admin', true], ['contoh_admin_singkat', false]] as [$halaman, $kilat]) {
            $_SESSION = UjiHalaman::SESI_ADMIN;
            session()->setFlashdata('pesan_galat', 'Atlet belum dipilih.');

            if ($kilat) {
                session()->setFlashdata('pesan_singkat', true);
            }

            $xpath = $this->xpathHtml(view('Tests\Support\Views\\' . $halaman));
            $this->assertSame(0, $xpath->query('//dialog')->length, $halaman);
            $kotak = $xpath->query('//*[@data-pesan="pesan_galat"][@role="alert"]')->item(0);
            $this->assertNotNull($kotak, $halaman);
            $this->assertFalse($kotak->hasAttribute('data-hilang-sendiri'), 'Galat tidak hilang sendiri.');
        }

        // Jendela dari pengendali didahulukan; galat yang menyertainya tetap kotak.
        $_SESSION = UjiHalaman::SESI_ADMIN;
        session()->setFlashdata('pesan_jendela', pesan_jendela('Foto diunggah'));
        session()->setFlashdata('pesan_galat', '1 foto gagal.');
        $xpath = $this->xpathHtml(view('Tests\Support\Views\contoh_admin'));
        $this->assertSame(1, $xpath->query('//dialog[@data-jenis="sukses"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-pesan="pesan_galat"]')->length);
    }

    public function testPesanSuksesSingkatHilangSendiri(): void
    {
        $_SESSION = UjiHalaman::SESI_ADMIN;
        session()->setFlashdata('pesan_sukses', 'Urutan teks diubah.');
        session()->setFlashdata('pesan_peringatan', 'Peringkat berbeda dari urutan prestasi.');

        $xpath  = $this->xpathHtml(view('Tests\Support\Views\contoh_admin'));
        $sukses = $xpath->query('//*[@data-pesan="pesan_sukses"][@role="status"][@data-hilang-sendiri]')->item(0);
        $this->assertNotNull($sukses);
        $this->assertStringContainsString('[@media(scripting:enabled)]:fixed', $sukses->getAttribute('class'), 'Melayang hanya bila JavaScript menyala.');
        $this->assertStringContainsString('motion-reduce:transition-none', $sukses->getAttribute('class'));
        $this->assertSame(1, $xpath->query('//*[@data-pesan="pesan_peringatan"][not(@data-hilang-sendiri)]')->length, 'Peringatan tidak hilang sendiri.');
        $this->assertSame(0, $xpath->query('//dialog')->length);

        // Skrip: buka modal, tutup lewat latar, fokus kembali, berhenti saat ditunjuk, kurangi gerak.
        $js = (string) file_get_contents(FCPATH . 'aset/js/pesan-admin.js');
        foreach (['showModal()', "peristiwa.target === jendela", "isi.focus(", "'mouseenter'", "'focusin'", 'prefers-reduced-motion: reduce', '5000'] as $potongan) {
            $this->assertStringContainsString($potongan, $js);
        }
    }

    public function testHalamanPublikTetapKotakBiasa(): void
    {
        $_SESSION = [];
        session()->setFlashdata('pesan_galat', 'Kode bukti tidak ditemukan.');
        session()->setFlashdata('pesan_jendela', pesan_jendela('Tidak untuk publik'));

        $html  = view('Tests\Support\Views\contoh_publik');
        $xpath = $this->xpathHtml($html);
        $this->assertSame(1, $xpath->query('//*[@data-pesan="pesan_galat"][@role="alert"]')->length);
        $this->assertSame(0, $xpath->query('//dialog')->length);
        $this->assertStringNotContainsString('pesan-admin', $html);
    }

    // ---------- Simpan Pengaturan dengan rincian berubah ----------

    public function testSimpanPengaturanPendaftaranMenyebutYangBerubah(): void
    {
        Time::setTestNow('2026-11-11 10:00:00', 'Asia/Jakarta');
        $isian = [
            'tab'                        => 'batas',
            'penanggung_jawab_minimal'   => '1',
            'penanggung_jawab_maksimal'  => '5',
            'nomor_individu_maksimal'    => '2',
            'atlet_per_nomor_maksimal'   => '20',
            'nama_regu'                  => 'ketentuan',
            'label_regu'                 => '',
            'awalan_regu'                => 'Regu',
            'tampilan_usia'              => 'tahun',
        ];
        setting('Pendaftaran.mulai', '2026-10-01 00:00:00');
        setting('Pendaftaran.akhir', '2026-11-30 23:59:00');
        $this->kirimSebagaiAdmin('admin/pengaturan/pendaftaran', $isian);

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/pendaftaran', ['atlet_per_nomor_maksimal' => '25', 'tampilan_usia' => 'tahun_bulan'] + $isian);
        $this->assertJendelaDialihkan($hasil, 'admin/pengaturan/pendaftaran?tab=batas', 'Pengaturan pendaftaran disimpan', [
            'Batas atlet per sekolah pada satu nomor: 20 → 25',
            'Tampilan usia: Tahun saja → Tahun dan bulan',
        ]);

        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/pendaftaran', ['atlet_per_nomor_maksimal' => '', 'tampilan_usia' => 'tahun_bulan'] + $isian);
        $this->assertJendelaDialihkan($hasil, 'admin/pengaturan/pendaftaran?tab=batas', 'Pengaturan pendaftaran disimpan', ['Batas atlet per sekolah pada satu nomor: 25 → tidak dibatasi']);

        // Kirim lagi tanpa perubahan: jendela menyebut tidak ada yang berubah.
        $hasil = $this->kirimSebagaiAdmin('admin/pengaturan/pendaftaran', ['atlet_per_nomor_maksimal' => '', 'tampilan_usia' => 'tahun_bulan'] + $isian);
        $this->assertJendelaDialihkan($hasil, 'admin/pengaturan/pendaftaran?tab=batas', 'Pengaturan pendaftaran disimpan', []);
        $this->assertSame(JendelaPesan::TANPA_PERUBAHAN, $_SESSION['pesan_jendela']['isi']);

        // Halaman berikutnya menampilkan jendelanya.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/pendaftaran?tab=batas', ['pesan_jendela' => pesan_jendela('Pengaturan pendaftaran disimpan', ['Seri: 1 → 2']), '__ci_vars' => ['pesan_jendela' => 'new']]));
        $this->assertSame(1, $xpath->query('//main[@id="isi"]//dialog[@data-jendela-pesan]//li[.="Seri: 1 → 2"]')->length);
    }

    private function xpathHtml(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8">' . $html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }
}
