<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Fondasi tampilan Tahap 9 (F9-01, K140, K141): pembantu `ikon()`,
 * `atribut_html()`, potongan `app/Views/komponen/`, sprite Lucide yang lengkap,
 * dan berkas hasil bangun yang di-commit (server tanpa Node).
 *
 * @internal
 */
final class KomponenTampilanTest extends CIUnitTestCase
{
    public function testIkonMemakaiSpriteLokalDanTersembunyiTanpaLabel(): void
    {
        $svg = ikon('search', 'size-6');

        $this->assertMatchesRegularExpression('#<use href="[^"]*aset/vendor/lucide/lucide\.svg(\?v=[0-9a-f]{10})?\#search">#', $svg);
        $this->assertStringContainsString('class="ikon size-6"', $svg);
        $this->assertStringContainsString('aria-hidden="true"', $svg);

        $berlabel = ikon('x', '', 'Tutup "menu"');
        $this->assertStringContainsString('role="img" aria-label="Tutup &quot;menu&quot;"', $berlabel);
        $this->assertStringNotContainsString('aria-hidden', $berlabel);
    }

    public function testAtributHtmlMenolakStyleDanOnDanMengescape(): void
    {
        $teks = atribut_html([
            'data-modal-target' => 'ubah',
            'disabled'          => true,
            'hidden'            => false,
            'title'             => null,
            'style'             => 'color:red',
            'onclick'           => 'alert(1)',
            'aria-label'        => 'A "B" <C>',
            'bad name'          => 'x',
        ]);

        $this->assertSame(' data-modal-target="ubah" disabled aria-label="A &quot;B&quot; &lt;C&gt;"', $teks);
    }

    /**
     * Komponen tidak mewarisi data halaman yang sedang dirender: parameter
     * opsional yang tidak diberikan tetap memakai nilai bawaannya.
     */
    public function testKomponenTidakMewarisiDataPenyajiView(): void
    {
        service('renderer')->setData(['ikon' => 'trophy', 'atribut' => [['bersarang']], 'kelas' => 'bocor', 'href' => '/bocor']);

        try {
            $html = komponen('tombol', ['label' => 'Simpan']);
        } finally {
            service('renderer')->resetData();
        }

        $this->assertStringContainsString('<button type="button"', $html);
        $this->assertStringNotContainsString('trophy', $html);
        $this->assertStringNotContainsString('bocor', $html);
    }

    public function testKomponenTidakDikenalDitolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        komponen('../tata_letak/admin');
    }

    public function testTombolMenjadiTautanAtauTombol(): void
    {
        $tautan = komponen('tombol', ['label' => 'Daftar <sekarang>', 'href' => '/pendaftaran', 'ikon' => 'arrow-right', 'ikonKanan' => true, 'varian' => 'oranye']);
        $this->assertMatchesRegularExpression('#<a href="/pendaftaran" class="[^"]*"#', $tautan);
        $this->assertStringContainsString('tombol-utama-berart tombol-berart-oranye', $tautan, 'Warna dan latar berart dari kelas F10-05.');
        $this->assertStringContainsString('min-h-11', $tautan, 'Target sentuh paling kecil 44 piksel.');
        $this->assertStringContainsString('>Daftar &lt;sekarang&gt;</a>', $tautan, 'Label di-escape; tombol berteks web publik tanpa ikon (K359).');
        $this->assertStringContainsString('Simpan<svg', komponen('tombol', ['label' => 'Simpan', 'ikon' => 'check', 'ikonKanan' => true, 'panel' => true]), 'Panel admin: ikon di kanan.');
        $this->assertStringContainsString('<svg', komponen('tombol', ['label' => '', 'ikon' => 'x', 'atribut' => ['aria-label' => 'Tutup']]), 'Tombol ikon saja tetap berikon.');

        $tombol = komponen('tombol', ['label' => 'Simpan', 'nonaktif' => true, 'atribut' => ['data-x' => '1', 'onclick' => 'jahat()']]);
        $this->assertStringContainsString('<button type="button"', $tombol);
        $this->assertStringContainsString(' data-x="1" disabled', $tombol);
        $this->assertStringNotContainsString('onclick', $tombol);

        $this->assertStringContainsString('type="submit"', komponen('tombol', ['label' => 'Kirim', 'tipe' => 'submit']));
        $this->assertMatchesRegularExpression('#class="[^"]*tombol-utama-berart focus:ring-primary-300#', $tombol, 'Varian utama memakai tombol berart (F10-05).');
        $this->assertStringNotContainsString('tombol-utama-berart', komponen('tombol', ['label' => 'Batal', 'varian' => 'kedua']));
    }

    /**
     * Tombol seragam (K247 butir 1, F14-09): ukuran kecil 44 piksel, varian
     * hapus baris `bahaya-garis`, label ber-HTML dan label yang hanya tampil di
     * layar lebar; tombol wizard memakai kelas yang sama dengan komponen.
     */
    public function testTombolSeragamDenganTombolWizard(): void
    {
        $kecil = komponen('tombol', ['label' => 'Ubah', 'ukuran' => 'kecil', 'varian' => 'kedua']);
        $this->assertStringContainsString('min-h-11 px-3', $kecil, 'Ukuran kecil paling sedikit 44 piksel tanpa tambalan kelas.');
        $this->assertStringNotContainsString('min-h-9', $kecil);

        $hapus = komponen('tombol', ['label' => 'Hapus', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'tipe' => 'submit']);
        $this->assertStringContainsString('border-red-600 bg-white text-red-700', $hapus);
        $this->assertStringContainsString('bg-red-700 text-white', komponen('tombol', ['label' => 'Hapus', 'varian' => 'bahaya']));

        $html = komponen('tombol', ['labelHtml' => 'Hapus<span class="sr-only"> foto 1</span>', 'label' => '<diabaikan>', 'varian' => 'bahaya-garis']);
        $this->assertStringContainsString('Hapus<span class="sr-only"> foto 1</span>', $html);
        $this->assertStringNotContainsString('diabaikan', $html);

        $lebar = komponen('tombol', ['label' => 'Ubah', 'labelKelas' => 'hidden xl:inline', 'ikon' => 'pencil', 'atribut' => ['aria-label' => 'Ubah 60 m']]);
        $this->assertStringContainsString('<span class="hidden xl:inline">Ubah</span>', $lebar);
        $this->assertStringContainsString('aria-label="Ubah 60 m"', $lebar);

        $kelasUtama = (string) preg_replace('/^.*class="([^"]*)".*$/s', '$1', komponen('tombol', ['label' => 'Lanjut']));
        foreach (explode(' ', $kelasUtama) as $kelas) {
            $this->assertStringContainsString(' ' . $kelas . ' ', ' ' . App\Libraries\Pendaftaran\KelasTampilan::UTAMA . ' ', 'Tombol utama wizard sama dengan komponen: ' . $kelas);
        }
        $this->assertStringContainsString('tombol-utama-berart tombol-berart-oranye', App\Libraries\Pendaftaran\KelasTampilan::UTAMA_BESAR, 'Tombol utama wizard berlatar penuh oranye.');
        $this->assertStringNotContainsString(App\Libraries\KelasTombol::KUAS, App\Libraries\Pendaftaran\KelasTampilan::UTAMA_BESAR, 'Sapuan kuas hanya di pembuka halaman depan (K300 butir 1).');
        $this->assertStringContainsString(App\Libraries\KelasTombol::BAHAYA_GARIS, App\Libraries\Pendaftaran\KelasTampilan::HAPUS_KECIL);
    }

    /**
     * Panel admin dan wizard tidak lagi memakai pola tombol lama (K247 butir 1):
     * tambalan `min-h-11` pada `komponen('tombol')`, tombol hapus bergaris
     * `border-red-300`, atau tombol `kedua` berteks merah.
     */
    public function testPanelDanWizardTanpaPolaTombolLama(): void
    {
        $pola = [
            'tambalan min-h-11'         => "#'kelas'\\s*=>\\s*'[^']*\\bmin-h-11\\b#",
            'garis border-red-300'      => '#<(a|button)\\b[^>]*border-red-300#',
            'kedua berteks merah'       => "#'varian'\\s*=>\\s*'kedua'[^\\]]*'kelas'\\s*=>\\s*'[^']*text-red-700#",
        ];

        foreach (['admin', 'pendaftaran'] as $folder) {
            $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views/' . $folder, FilesystemIterator::SKIP_DOTS));

            foreach ($berkas as $b) {
                if ($b->getExtension() !== 'php') {
                    continue;
                }
                $isi = (string) file_get_contents($b->getPathname());

                foreach ($pola as $nama => $regex) {
                    $this->assertDoesNotMatchRegularExpression($regex, $isi, $nama . ' di ' . $folder . '/' . $b->getFilename());
                }
            }
        }
    }

    /**
     * Kotak pesan menerima atribut (K247 butir 2): kotak yang dimunculkan
     * skrip tetap memakai komponen, isinya di `[data-peringatan-isi]`.
     */
    public function testPeringatanMenerimaAtribut(): void
    {
        $html = komponen('peringatan', ['jenis' => 'bahaya', 'isi' => '', 'atribut' => ['id' => 'galat-unggah', 'hidden' => true, 'data-galat' => true, 'onclick' => 'jahat()']]);
        $this->assertStringContainsString(' id="galat-unggah" hidden data-galat role="alert"', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringContainsString('data-peringatan-isi', $html);

        $catatan = komponen('peringatan', ['isi' => 'Info', 'atribut' => ['role' => 'note']]);
        $this->assertSame(1, substr_count($catatan, 'role='), 'Peran bawaan bisa diganti tanpa ganda.');
        $this->assertStringContainsString('role="note"', $catatan);
        $this->assertStringContainsString('bg-primary-100 text-primary-900', $catatan, 'Satu gaya info.');
    }

    /**
     * Gaya panel admin (F15-38, K305 butir 3–6): tombol 8 piksel, 36/44 piksel,
     * ikon 16 piksel; lencana netral bertitik; kartu tanpa bayangan; info netral
     * dengan tombol aksi; menu Unduh berpilihan kertas bila ada PDF.
     */
    public function testVarianPanelAdmin(): void
    {
        $utama = komponen('tombol', ['label' => 'Simpan', 'ikon' => 'check', 'panel' => true]);
        $this->assertStringContainsString('rounded-lg', $utama);
        $this->assertStringContainsString('bg-primary-900', $utama);
        $this->assertStringContainsString('min-h-11', $utama);
        $this->assertStringContainsString('lg:min-h-9', $utama);
        $this->assertStringContainsString('class="ikon size-4 shrink-0"', $utama);
        $this->assertStringNotContainsString('tombol-kuas', $utama);
        $this->assertStringContainsString('border-red-200 bg-white text-red-700', komponen('tombol', ['label' => 'Hapus', 'varian' => 'bahaya-garis', 'panel' => true]));
        $this->assertStringContainsString('border-gray-200 bg-white text-gray-900', komponen('tombol', ['label' => 'Ubah', 'varian' => 'kedua', 'panel' => true]));

        $lencana = komponen('lencana', ['label' => 'Lunas', 'warna' => 'hijau', 'panel' => true]);
        $this->assertStringContainsString('border-gray-200 bg-white', $lencana);
        $this->assertStringContainsString('rounded-full bg-green-600', $lencana);
        $this->assertStringContainsString('data-lencana="hijau"', $lencana);

        $kartu = komponen('kartu', ['judul' => 'Kartu', 'isi' => 'Isi', 'panel' => true]);
        $this->assertStringContainsString('rounded-xl border border-gray-200', $kartu);
        $this->assertStringNotContainsString('shadow', $kartu);

        $info = komponen('peringatan', ['isi' => 'Ringkas', 'aksi' => '<a href="#">Atur</a>', 'panel' => true]);
        $this->assertStringContainsString('border-gray-200 bg-white', $info);
        $this->assertStringContainsString('data-peringatan-aksi', $info);
        $this->assertStringContainsString('bg-red-50', komponen('peringatan', ['jenis' => 'bahaya', 'isi' => 'Mendesak', 'panel' => true]));

        $menu = komponen('menu_unduh', ['butir' => [['jenis' => 'excel', 'href' => '/x.xlsx', 'atribut' => ['id' => 'excel-x']], ['jenis' => 'pdf', 'href' => '/x.pdf']]]);
        $this->assertStringContainsString('aria-haspopup="menu"', $menu);
        $this->assertStringContainsString('role="menuitem" tabindex="-1" id="excel-x" data-menu-unduh-jenis="excel"', $menu);
        $this->assertStringContainsString('id="excel-x"', $menu);
        $this->assertStringContainsString('data-menu-unduh-kertas', $menu);
        $this->assertStringNotContainsString('data-menu-unduh-kertas', komponen('menu_unduh', ['butir' => [['jenis' => 'excel', 'href' => '/x.xlsx']]]));
    }

    /**
     * Tombol unduh ikon saja (F11-10, K174 butir 8): nama aksesibel lengkap,
     * label kecil hanya hiasan, ikon lembar kerja atau PDF.
     */
    public function testTombolUnduhIkonSajaBernamaAksesibel(): void
    {
        $excel = komponen('tombol_unduh', ['jenis' => 'excel', 'href' => '/admin/atlet/excel', 'atribut' => ['id' => 'excel-atlet']]);
        $this->assertStringContainsString('aria-label="Unduh Excel"', $excel);
        $this->assertStringContainsString('id="excel-atlet"', $excel);
        $this->assertStringContainsString('data-tombol-unduh="excel"', $excel);
        $this->assertStringContainsString('#file-spreadsheet', $excel);
        $this->assertMatchesRegularExpression('#<span[^>]*aria-hidden="true">Unduh Excel</span>#', $excel);

        $pdf = komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => '/x.pdf', 'label' => 'Unduh PDF daftar seri <Sabtu>']);
        $this->assertStringContainsString('aria-label="Unduh PDF daftar seri &lt;Sabtu&gt;"', $pdf);
        $this->assertStringContainsString('data-ikon-pdf', $pdf);
        $this->assertMatchesRegularExpression('#<span[^>]*aria-hidden="true">Unduh PDF</span>#', $pdf);
        // Tanpa teks terlihat selain label kecil yang tersembunyi dari pembaca layar.
        $this->assertSame('PDF Unduh PDF', trim((string) preg_replace('/\s+/', ' ', strip_tags($pdf))));

        // Label kecil tertambat di tepi kanan secara bawaan; deret rata tengah hasil publik memakai `tengah` (F11-13).
        $this->assertMatchesRegularExpression('#<span class="[^"]*\bend-0\b[^"]*" aria-hidden="true">#', $excel);
        $tengah = komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => '/x.pdf', 'tambat' => 'tengah']);
        $this->assertMatchesRegularExpression('#<span class="[^"]*left-1/2 -translate-x-1/2[^"]*" aria-hidden="true">#', $tengah);
        $this->assertStringNotContainsString(' end-0 ', $tengah);
        $this->assertStringContainsString('start-0', komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => '/x.pdf', 'tambat' => 'awal']));

        // JPG (flyer) dan ZIP juga ikon saja (K247 butir 1).
        $jpg = komponen('tombol_unduh', ['jenis' => 'jpg', 'href' => '/x.jpg', 'label' => 'Unduh flyer JPG', 'teks' => 'Flyer JPG']);
        $this->assertStringContainsString('#image-down', $jpg);
        $this->assertStringContainsString('aria-label="Unduh flyer JPG"', $jpg);
        $this->assertStringContainsString('data-tombol-unduh="jpg"', $jpg);
        $this->assertStringContainsString('#file-archive', komponen('tombol_unduh', ['jenis' => 'zip', 'href' => '/x.zip']));
    }

    public function testIsianMenandaiGalatUntukPembacaLayar(): void
    {
        $html = komponen('isian', ['label' => 'NISN', 'nama' => 'nisn', 'nilai' => '12"3', 'wajib' => true, 'bantuan' => '10 angka.', 'galat' => 'NISN harus 10 angka.']);

        $this->assertStringContainsString('for="nisn"', $html);
        $this->assertStringContainsString('value="12&quot;3"', $html);
        $this->assertStringContainsString(' required aria-invalid="true" aria-describedby="nisn-bantuan nisn-galat"', $html);
        $this->assertStringContainsString('id="nisn-galat"', $html);
        $this->assertStringContainsString('NISN harus 10 angka.', $html);

        $tanpaGalat = komponen('isian', ['label' => 'Nama', 'nama' => 'nama']);
        $this->assertStringNotContainsString('aria-invalid', $tanpaGalat);
        $this->assertStringNotContainsString('aria-describedby', $tanpaGalat);
    }

    public function testPilihanDanSakelar(): void
    {
        $pilihan = komponen('pilihan', ['label' => 'Kabupaten', 'nama' => 'kab', 'opsi' => ['pati' => 'Kab. Pati', 'kudus' => 'Kab. Kudus'], 'nilai' => 'kudus', 'kosong' => 'Pilih']);
        $this->assertStringContainsString('<option value="">Pilih</option>', $pilihan);
        $this->assertStringContainsString('<option value="kudus" selected>Kab. Kudus</option>', $pilihan);

        $sakelar = komponen('sakelar', ['label' => 'Tampilkan', 'nama' => 'tampil', 'centang' => true]);
        $this->assertStringContainsString('<input type="hidden" name="tampil" value="0">', $sakelar, 'Nilai mati ikut terkirim.');
        $this->assertMatchesRegularExpression('/<input type="checkbox" id="tampil" name="tampil" value="1"[^>]* checked/', $sakelar);
    }

    public function testTabMenandaiHalamanSekarang(): void
    {
        $html = komponen('tab', [
            'label'          => 'Halaman "contoh"',
            'atribut'        => ['data-tab-contoh' => true],
            'atribut_daftar' => ['id' => 'tab-contoh'],
            'butir'          => [
                ['label' => 'Satu', 'href' => '/satu?a=1&b=2', 'aktif' => true, 'ikon' => 'printer'],
                ['label' => 'Dua <b>', 'pendek' => 'Dua', 'href' => '/dua', 'atribut' => ['data-tab' => 'dua']],
            ],
        ]);
        $xpath = $this->xpathDari($html);

        $this->assertSame(1, $xpath->query('//nav[@aria-label=\'Halaman "contoh"\'][@data-tab-contoh]/ul[@id="tab-contoh"]')->length);
        $this->assertSame(2, $xpath->query('//ul/li/a')->length);
        $this->assertSame('/satu?a=1&b=2', $xpath->query('//a[@aria-current="page"]')->item(0)?->getAttribute('href'));
        $this->assertSame(1, $xpath->query('//a[@aria-current]')->length, 'Hanya tab yang dibuka ditandai.');
        $this->assertSame(1, $xpath->query('//a[@data-tab="dua"]/span[@aria-hidden="true"][.="Dua"]')->length, 'Label pendek ponsel disembunyikan dari pembaca layar.');
        $this->assertStringContainsString('Dua &lt;b&gt;', $html);

        $this->assertSame('true', $this->xpathDari(komponen('tab', ['label' => 'x', 'kini' => 'true', 'butir' => [['label' => 'A', 'href' => '/a', 'aktif' => true]]]))->query('//a')->item(0)?->getAttribute('aria-current'));
    }

    /**
     * Tiga tingkat navigasi (F18-05, K389): tab bergaris bawah, pil, segmen.
     * Bawaan mengikuti susunan, jadi halaman lama tetap jalan.
     */
    public function testTabTigaTingkat(): void
    {
        $butir = [['label' => 'A', 'href' => '/a', 'aktif' => true], ['label' => 'B', 'href' => '/b']];

        $garis = $this->xpathDari(komponen('tab', ['label' => 'x', 'butir' => $butir]));
        $this->assertSame('garis', $garis->query('//nav')->item(0)?->getAttribute('data-gaya-tab'));
        $this->assertStringContainsString('border-b-2', $garis->query('//a[@aria-current="page"]')->item(0)?->getAttribute('class') ?? '');
        $this->assertStringNotContainsString('bg-primary-700', $garis->query('//a[@aria-current="page"]')->item(0)?->getAttribute('class') ?? '');

        foreach ([['susun' => 'lipat'], ['susun' => 'geser_lipat'], ['gaya' => 'pil']] as $pilihan) {
            $pil = $this->xpathDari(komponen('tab', ['label' => 'x', 'butir' => $butir] + $pilihan));
            $this->assertSame('pil', $pil->query('//nav')->item(0)?->getAttribute('data-gaya-tab'), json_encode($pilihan));
            $this->assertStringContainsString('bg-primary-700', $pil->query('//a[@aria-current="page"]')->item(0)?->getAttribute('class') ?? '');
        }

        $segmen = $this->xpathDari(komponen('segmen', ['label' => 'Saring status', 'butir' => [
            ['label' => 'Semua', 'href' => '/r?status=', 'aktif' => true, 'angka' => 42],
            ['label' => 'Lunas', 'href' => '/r?status=lunas'],
            ['label' => 'Menunggu'],
        ]]));
        $this->assertSame(1, $segmen->query('//div[@role="group"][@aria-label="Saring status"][@data-segmen]')->length);
        $this->assertSame(['true', ''], array_map(static fn (DOMElement $a): string => $a->getAttribute('aria-current'), iterator_to_array($segmen->query('//a'))));
        $this->assertSame('42', trim((string) $segmen->query('//a[1]/span')->item(0)?->textContent));
        $this->assertSame('false', $segmen->query('//button[@type="button"]')->item(0)?->getAttribute('aria-pressed'));
    }

    /**
     * Kolom kanan (F18-05, K388): empat slot berurutan, slot kosong tidak
     * tampil, tanpa isi tidak ada kolom sama sekali.
     */
    public function testKolomKananEmpatSlot(): void
    {
        $this->assertSame('', trim(komponen('kolom_kanan', ['slot' => ['submenu' => '', 'panduan' => '  ']])));

        $xpath = $this->xpathDari(komponen('kolom_kanan', ['slot' => [
            'tautan'  => komponen('daftar_tautan', ['butir' => [['label' => 'Akun', 'href' => '/akun', 'ikon' => 'user-cog'], ['label' => 'Depan', 'href' => '/', 'luar' => true]]]),
            'panduan' => komponen('panduan', ['bagian' => [['judul' => 'Halaman ini', 'isi' => '<p>Bantuan.</p>']]]),
            'submenu' => komponen('submenu', ['label' => 'Navigasi contoh', 'kelompok' => [['judul' => 'Kelompok', 'butir' => [['label' => 'Satu', 'href' => '/satu', 'aktif' => true], ['label' => 'Dua', 'href' => '/dua']]]]]),
            'lain'    => '<p>abaikan</p>',
        ]]));

        $kanan = $xpath->query('//aside[@id="kolom-kanan"][@data-kolom-kanan]')->item(0);
        $this->assertNotNull($kanan);
        $this->assertSame(['submenu', 'panduan', 'tautan'], array_map(static fn (DOMElement $d): string => $d->getAttribute('data-slot-kanan'), iterator_to_array($xpath->query('//details[@open]'))));
        $this->assertSame('kanan-panduan', $xpath->query('//details[@data-slot-kanan="panduan"]')->item(0)?->getAttribute('id'));
        $this->assertSame(1, $xpath->query('//button[@data-tutup-kanan]//*[@aria-label="Tutup kolom kanan"]')->length);
        $this->assertSame(1, $xpath->query('//nav[@aria-label="Navigasi contoh"]//a[@aria-current="page"][@href="/satu"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-panduan]//h3[.="Halaman ini"]')->length);
        $this->assertSame('_blank', $xpath->query('//*[@data-daftar-tautan]//a[@href="/"]')->item(0)?->getAttribute('target'));
        $this->assertStringNotContainsString('abaikan', $kanan->textContent);
    }

    /**
     * Laci umum (F18-05): dialog tersembunyi berjudul, tombol tutup, kaki pilihan.
     */
    public function testLaci(): void
    {
        $xpath = $this->xpathDari(komponen('laci', ['id' => 'laci-uji', 'judul' => 'Impor <Excel>', 'isi' => '<p>Isi</p>', 'kaki' => '<button type="submit">Impor</button>']));
        $laci  = $xpath->query('//div[@id="laci-uji"][@role="dialog"][@aria-modal="true"][@hidden][@data-laci]')->item(0);

        $this->assertNotNull($laci);
        $this->assertSame('Impor <Excel>', $xpath->query('//*[@id=' . "'" . 'laci-uji-judul' . "'" . ']')->item(0)?->textContent);
        $this->assertSame('laci-uji-judul', $laci->getAttribute('aria-labelledby'));
        $this->assertSame(1, $xpath->query('//button[@data-tutup-laci]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-laci-isi]/p')->length);
        $this->assertSame(1, $xpath->query('//*[@data-laci-kaki]/button')->length);
        $this->assertSame(0, $this->xpathDari(komponen('laci', ['id' => 'l', 'judul' => 'L']))->query('//*[@data-laci-kaki]')->length);
    }

    /**
     * Bilah simpan menempel (F18-06, K391 butir 1, K415): tersembunyi sampai
     * ada perubahan, hanya tombol Simpan (tanpa Batalkan perubahan), dan
     * penanda "Diubah" untuk judul bagian.
     */
    public function testBilahSimpan(): void
    {
        $xpath = $this->xpathDari(komponen('bilah_simpan'));
        $bilah = $xpath->query('//div[@data-bilah-simpan][@hidden][@role="region"][@aria-label="Perubahan belum disimpan"]')->item(0);

        $this->assertNotNull($bilah);
        $this->assertStringContainsString('bilah-simpan', $bilah->getAttribute('class'));
        $this->assertStringContainsString('Ada perubahan belum disimpan', $bilah->textContent);
        $tombol = $xpath->query('.//button', $bilah);
        $this->assertSame(1, $tombol->length, 'Hanya tombol Simpan (K415).');
        $this->assertSame('button', $tombol->item(0)?->getAttribute('type'));
        $this->assertTrue($tombol->item(0)?->hasAttribute('data-bilah-simpan-tombol'));
        $this->assertSame('Simpan', trim((string) $xpath->query('.//*[@data-bilah-simpan-label]', $bilah)->item(0)?->textContent));
        $this->assertStringNotContainsString('Batalkan', $bilah->textContent);

        $tanda = $this->xpathDari(komponen('bilah_simpan', ['tanda' => true]));
        $this->assertSame(0, $tanda->query('//*[@data-bilah-simpan]')->length);
        $this->assertSame('Diubah', trim((string) $tanda->query('//span[@data-tanda-diubah][@hidden]')->item(0)?->textContent));
    }

    /**
     * Menu aksi ⋮ (F18-07, K391 butir 2): `<details>` yang tetap jalan tanpa
     * skrip; butir bahaya paling bawah, merah, dengan konfirmasi.
     */
    public function testMenuAksi(): void
    {
        $xpath = $this->xpathDari(komponen('menu_aksi', ['label' => 'Tindakan untuk "A <B>"', 'butir' => [
            ['teks' => 'Hapus', 'ikon' => 'trash-2', 'aksi' => '/hapus', 'bahaya' => true, 'konfirmasi' => 'Data "A" dihapus.', 'konfirmasiJudul' => 'Hapus?', 'konfirmasiTombol' => 'Hapus data', 'konfirmasiKetik' => 'HAPUS'],
            ['teks' => 'Naikkan', 'ikon' => 'arrow-up', 'aksi' => '/naik', 'nonaktif' => true],
            ['teks' => 'Lihat', 'href' => '/lihat'],
            ['teks' => 'Saring', 'aksi' => '/saring', 'metode' => 'get', 'isian' => ['k' => 'v']],
        ]]));

        $menu = $xpath->query('//details[@data-menu-aksi]')->item(0);
        $this->assertNotNull($menu);
        $this->assertSame('Tindakan untuk "A <B>"', $xpath->query('//summary[@data-menu-aksi-pemicu]')->item(0)?->getAttribute('aria-label'));

        $butir = $xpath->query('//*[@data-menu-aksi-isi]//*[@data-menu-aksi-butir]');
        $this->assertSame(['Naikkan', 'Lihat', 'Saring', 'Hapus'], array_map(static fn ($b) => trim($b->textContent), iterator_to_array($butir)));
        $this->assertSame(1, $xpath->query('//*[@data-menu-aksi-isi]/*[@role="separator"]/following-sibling::form[@action="/hapus"]')->length);

        $hapus = $xpath->query('//form[@action="/hapus"]')->item(0);
        $this->assertSame('post', $hapus->getAttribute('method'));
        $this->assertSame('Data "A" dihapus.', $hapus->getAttribute('data-konfirmasi'));
        $this->assertSame('HAPUS', $hapus->getAttribute('data-konfirmasi-ketik'));
        $this->assertSame('Hapus data', $hapus->getAttribute('data-konfirmasi-tombol'));
        $this->assertStringContainsString('text-red-700', $xpath->query('.//button[@type="submit"]', $hapus)->item(0)?->getAttribute('class'));
        $this->assertSame(1, $xpath->query('.//input[@type="hidden"][@name="' . csrf_token() . '"]', $hapus)->length);

        $this->assertSame(1, $xpath->query('//form[@action="/naik"]//button[@disabled]')->length);
        $this->assertSame(1, $xpath->query('//a[@href="/lihat"][@data-menu-aksi-butir]')->length);
        $saring = $xpath->query('//form[@action="/saring"]')->item(0);
        $this->assertSame('get', $saring->getAttribute('method'));
        $this->assertSame(0, $xpath->query('.//input[@name="' . csrf_token() . '"]', $saring)->length);
        $this->assertSame('v', $xpath->query('.//input[@name="k"]', $saring)->item(0)?->getAttribute('value'));
        $this->assertSame(0, $xpath->query('//form[@action="/saring"][@data-konfirmasi]')->length);
    }

    public function testKelasFormulirPanelSeragam(): void
    {
        $this->assertStringContainsString('min-h-11', kelas_isian());
        $this->assertStringContainsString('border-red-500', kelas_isian(true));
        $this->assertStringNotContainsString('border-red-500', kelas_isian());
        $this->assertStringEndsWith(' sm:max-w-sm', kelas_isian(false, 'sm:max-w-sm'));
        $this->assertStringContainsString('text-gray-900', kelas_label());
        $this->assertStringContainsString('text-gray-600', kelas_bantuan());

        $isian = komponen('isian', ['label' => 'Nama', 'nama' => 'nama', 'bantuan' => 'Tulis nama.']);
        $this->assertStringContainsString('class="' . kelas_label() . '"', $isian, 'Komponen isian memakai kelas label bersama.');
        $this->assertStringContainsString('class="' . kelas_bantuan() . '"', $isian);
        $this->assertStringContainsString('class="' . kelas_isian() . '"', $isian);
    }

    public function testPilihBerkasBerbahasaIndonesia(): void
    {
        $html  = komponen('pilih_berkas', ['id' => 'berkas', 'nama' => 'berkas', 'kelas' => 'max-w-md', 'atribut' => [
            'accept' => '.zip', 'required' => true, 'aria-invalid' => 'true', 'aria-describedby' => 'berkas-bantuan', 'data-ukuran-maksimal' => 1024,
        ]]);
        $xpath = $this->xpathDari($html);
        $kotak = $xpath->query('//div[@data-pilih-berkas]/input[@type="file"]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $kotak, 'Kotak berkas asli tetap ada di dalam pembungkus.');
        $this->assertSame('berkas', $kotak->getAttribute('id'));
        $this->assertSame('berkas', $kotak->getAttribute('name'));
        $this->assertTrue($kotak->hasAttribute('required'));
        $this->assertSame('true', $kotak->getAttribute('aria-invalid'));
        $this->assertSame('berkas-bantuan', $kotak->getAttribute('aria-describedby'));
        $this->assertSame('1024', $kotak->getAttribute('data-ukuran-maksimal'));
        $this->assertStringContainsString('opacity-0', $kotak->getAttribute('class'), 'Kotak asli tak terlihat tetapi tetap bisa diklik dan dipakai papan ketik.');
        $this->assertStringNotContainsString('sr-only', $kotak->getAttribute('class'));
        $this->assertStringContainsString('Pilih berkas', $html);
        $this->assertSame('Belum ada berkas dipilih', $xpath->query('//*[@data-pilih-berkas-nama]')->item(0)?->textContent);
        $this->assertStringContainsString('max-w-md', $xpath->query('//div[@data-pilih-berkas]')->item(0)?->getAttribute('class'));
        $this->assertStringNotContainsString('style=', $html);

        $tanpaNama = komponen('pilih_berkas', ['id' => 'foto', 'kelasMasukan' => 'pilih-foto', 'atributHtml' => ' aria-invalid="true"']);
        $this->assertStringNotContainsString('name=', $tanpaNama);
        $this->assertMatchesRegularExpression('/<input type="file" id="foto" class="[^"]* pilih-foto"[^>]* aria-invalid="true">/', $tanpaNama);
    }

    public function testKotakBerkasPanelTanpaTeksBawaanPeramban(): void
    {
        // Kotak berkas panel memakai `komponen('pilih_berkas')`, atau pemilih
        // buatan sendiri yang kotak aslinya `sr-only` (Galeri, foto lembar juri).
        $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views/admin', FilesystemIterator::SKIP_DOTS));

        foreach ($berkas as $info) {
            if ($info->getExtension() !== 'php') {
                continue;
            }

            preg_match_all('/<input type="file"(?:\?>|[^>])*>/s', (string) file_get_contents($info->getPathname()), $temuan);

            foreach ($temuan[0] as $kotak) {
                $this->assertStringContainsString('sr-only', $kotak, $info->getPathname() . ': pakai komponen(\'pilih_berkas\').');
            }
        }
    }

    public function testBagianLipatPanelBertandaLipat(): void
    {
        // Setiap `<summary>` panel memakai kelas `lipat` (tanda ▸/▾ bersama);
        // ringkasan berikon panah sendiri tetap memakainya untuk efek arahkan.
        $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views/admin', FilesystemIterator::SKIP_DOTS));

        foreach ($berkas as $info) {
            if ($info->getExtension() !== 'php') {
                continue;
            }

            preg_match_all('/<summary\b(?:\?>|[^>])*>/s', (string) file_get_contents($info->getPathname()), $temuan);

            foreach ($temuan[0] as $ringkasan) {
                $this->assertMatchesRegularExpression('/class="(?:[^"]* )?lipat[" ]/', $ringkasan, $info->getPathname() . ': beri `<summary>` kelas `lipat`.');
            }
        }
    }

    public function testDaftarPilihanPunyaRuangPanah(): void
    {
        $css = (string) file_get_contents(FCPATH . 'aset/tailwind/masukan.css');

        $this->assertMatchesRegularExpression('/\nselect:not\(\[multiple\], \[size\]\) \{\s*padding-inline-end: 2\.5rem;/', $css, 'Di luar lapisan, jadi menang atas p-2.5 kelas_isian().');
    }

    private function xpathDari(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);

        return new DOMXPath($dom);
    }

    public function testTabelMengescapeSelKecualiHtml(): void
    {
        $html = komponen('tabel', ['judul' => 'Hasil', 'kepala' => ['Nama', 'Prestasi'], 'baris' => [['<b>A</b>', ['html' => '<em>8,21</em>']]]]);

        $this->assertStringContainsString('<caption class="sr-only">Hasil</caption>', $html);
        $this->assertStringContainsString('&lt;b&gt;A&lt;/b&gt;', $html);
        $this->assertStringContainsString('<em>8,21</em>', $html);
        $this->assertStringContainsString('Belum ada data.', komponen('tabel', ['kepala' => ['Nama'], 'baris' => []]));
    }

    public function testKeadaanKosongMenyembunyikanGambarYangBelumAda(): void
    {
        $html = komponen('kosong', ['gambar' => 'gambar/keadaan/tidak-ada-berkas-ini.webp', 'ikon' => 'trophy', 'judul' => 'Hasil belum terbit']);

        $this->assertStringNotContainsString('<img', $html, 'K41: gambar yang belum ada tidak tampil sebagai kotak kosong.');
        $this->assertStringContainsString('#trophy', $html);

        $padat = komponen('kosong', ['padat' => true, 'judul' => 'Belum ada agenda', 'idJudul' => 'judul-kosong', 'teksHtml' => 'Buka <a href="/x">Pengecekan</a>.', 'kelas' => 'kartu-kosong', 'atribut' => ['data-jadwal-kosong' => true]]);
        $this->assertStringContainsString('<h2 class="text-lg font-bold text-gray-900" id="judul-kosong">', $padat);
        $this->assertStringContainsString('Buka <a href="/x">Pengecekan</a>.', $padat);
        $this->assertMatchesRegularExpression('#<div class="[^"]*kartu-kosong" data-jadwal-kosong>#', $padat);
    }

    public function testLangkahMenandaiLangkahSekarang(): void
    {
        $html = komponen('langkah', ['daftar' => ['Sekolah', 'Ofisial', 'Atlet'], 'aktif' => 2]);

        $this->assertSame(1, substr_count($html, 'aria-current="step"'));
        $this->assertStringContainsString('aria-label="Selesai"', $html);
    }

    public function testKerangkaDibacakanSebagaiMemuat(): void
    {
        foreach (['teks', 'kartu', 'tabel', 'gambar'] as $jenis) {
            $html = komponen('kerangka', ['jenis' => $jenis]);
            $this->assertStringContainsString('role="status"', $html, $jenis);
            $this->assertStringContainsString('Memuat data…', $html, $jenis);
        }
    }

    /**
     * Setiap ikon yang ditulis di view baru ada di sprite. Bila gagal:
     * jalankan `npm run ikon` lalu `npm run css` dan commit hasilnya.
     */
    public function testSemuaIkonYangDipakaiAdaDiSprite(): void
    {
        $sprite = (string) file_get_contents(FCPATH . 'aset/vendor/lucide/lucide.svg');
        preg_match_all('/<symbol id="([a-z0-9-]+)"/', $sprite, $ada);
        $ada = array_flip($ada[1]);

        $dipakai = [];
        $berkas  = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views', FilesystemIterator::SKIP_DOTS));

        foreach ([...iterator_to_array($berkas, false), new SplFileInfo(APPPATH . 'Helpers/tampilan_helper.php')] as $b) {
            if ($b->getExtension() !== 'php') {
                continue;
            }

            $isi = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($b->getPathname()));

            if (preg_match('/(?<![$\w>:])ikon\(/', $isi) !== 1) {
                continue;
            }

            preg_match_all('/(?<![$\w>:])ikon\(\s*[\'"]([a-z0-9-]+)[\'"]|[\'"]ikon[\'"]\s*=>\s*[\'"]([a-z0-9-]+)[\'"]/', $isi, $cocok, PREG_SET_ORDER);

            foreach ($cocok as $c) {
                $dipakai[$c[2] ?? '' ?: $c[1]] = $b->getFilename();
            }
        }

        $this->assertNotEmpty($dipakai);

        foreach ($dipakai as $nama => $berkasPemakai) {
            $this->assertArrayHasKey($nama, $ada, "Ikon \"{$nama}\" ({$berkasPemakai}) belum ada di sprite: jalankan npm run ikon.");
        }
    }

    public function testBerkasHasilBangunDiCommit(): void
    {
        foreach ([
            'css/tw.css',
            'vendor/flowbite/flowbite.min.js',
            'vendor/three/three.module.min.js',
            'vendor/three/three.core.min.js',
            'vendor/inter/inter-latin-wght-normal.woff2',
            'vendor/lucide/lucide.svg',
        ] as $jalur) {
            $this->assertFileExists(FCPATH . 'aset/' . $jalur, "{$jalur} hilang: jalankan npm run bangun.");
        }

        $css = (string) file_get_contents(FCPATH . 'aset/css/tw.css');
        $this->assertStringContainsString('--color-primary-700: #234987', $css, 'Warna utama Flowbite = biru MilkLife.');
        $this->assertStringContainsString('.ikon', $css);
        $this->assertStringNotContainsString('fonts.googleapis.com', $css, 'Huruf lokal, tanpa Google Fonts.');
    }
}
