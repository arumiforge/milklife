<?php

use App\Controllers\LayarController;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\PapanVideotron;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\TampilanVideotron;
use App\Libraries\Istilah;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\I18n\Time;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UnggahanSementara;
use Tests\Support\UjiBasisData;

/**
 * Daftar tampilan videotron `/layar` dan tampilan tetap `/layar/<jenis>/…`
 * (F11-09, K173; seperti slide F15-19, K280): sakelar `Videotron.tampil`
 * berlaku untuk semua alamat; daftar per hari lalu acara dengan tautan Daftar
 * atlet dan Hasil yang selalu ada; paling banyak 8 baris per tampilan dengan
 * tautan per halaman; daftar atlet setelah dikunci dan hasil setelah terbit;
 * hasil per sesi, kelompok umur, nomor, dan klasemen; alamat lama tetap jalan;
 * JSON bertembolok dengan `ETag`; alamat salah 404. Istilah Pengaturan >
 * Istilah tampil di daftar dan isi tampilan (F15-13); teks istilah di uji
 * diambil dari `Istilah`, bukan teks harfiah.
 *
 * @internal
 */
final class TampilanVideotronTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;
    use UnggahanSementara;

    private const TANGGAL = '2026-12-09';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
        Istilah::lupakan();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        service('cache')->clean();
        Time::setTestNow();
        parent::tearDown();
    }

    public function testBagianHari(): void
    {
        $this->assertSame('pagi', TampilanVideotron::bagianHari('07:00'));
        $this->assertSame('pagi', TampilanVideotron::bagianHari('10:59'));
        $this->assertSame('siang', TampilanVideotron::bagianHari('11:00'));
        $this->assertSame('siang', TampilanVideotron::bagianHari('14:59:00'));
        $this->assertSame('sore', TampilanVideotron::bagianHari('15:00'));
        $this->assertSame('tanpa-jam', TampilanVideotron::bagianHari(null));
    }

    public function testSakelarMatiSemuaAlamat404(): void
    {
        $babak = $this->siapkanBabak();

        foreach (['layar', 'layar/seri/' . $babak['penyisihan'] . '/1', 'layar/data/seri/' . $babak['penyisihan'] . '/1', 'layar/atlet/' . $babak['penyisihan'] . '/1/1', 'layar/data/hasil/' . $babak['penyisihan'] . '/gabungan/1', 'layar/nomor/' . $babak['nomor'], 'layar/data/klasemen/A'] as $alamat) {
            $this->assert404($alamat);
        }
    }

    public function testUraiAlamatDanJumlahHalaman(): void
    {
        $this->assertSame(1, TampilanVideotron::jumlahHalaman(0));
        $this->assertSame(1, TampilanVideotron::jumlahHalaman(8));
        $this->assertSame(2, TampilanVideotron::jumlahHalaman(9));
        $this->assertSame(4, TampilanVideotron::jumlahHalaman(30));

        $this->assertSame(['atlet', ['12', '2'], 3], TampilanVideotron::uraiAlamat('atlet', ['12', '2', '3']));
        $this->assertSame(['hasil', ['12', 'gabungan'], 1], TampilanVideotron::uraiAlamat('hasil', ['12', 'gabungan']));
        // Alamat lama: `heat` = `seri`, halaman dari `?halaman=`.
        $this->assertSame(['seri', ['12', '2'], 2], TampilanVideotron::uraiAlamat('heat', ['12', '2'], '2'));
        $this->assertSame(['klasemen', ['A'], 1], TampilanVideotron::uraiAlamat('klasemen', ['A'], 'x'));
        $this->assertSame(['nomor', ['5'], 2], TampilanVideotron::uraiAlamat('nomor', ['5', '2']));
        $this->assertNull(TampilanVideotron::uraiAlamat('nomor', ['5', '0']));
        $this->assertNull(TampilanVideotron::uraiAlamat('nomor', ['5', 'dua']));
        $this->assertNull(TampilanVideotron::uraiAlamat('nomor', ['5', '1', '1']));
        $this->assertNull(TampilanVideotron::uraiAlamat('lain', ['1']));

        $this->assertSame([['label' => 'Heat 2', 'alamat' => 'x/1']], TampilanVideotron::tautanHalaman('Heat 2', 'x', 8, true));
        $this->assertSame(['Heat 2 · 1/2', 'Heat 2 · 2/2'], array_column(TampilanVideotron::tautanHalaman('Heat 2', 'x', 9, true), 'label'));
        // Satu halaman tanpa "1/1" (F17-33, K359).
        $this->assertSame(['Daftar atlet'], array_column(TampilanVideotron::tautanHalaman('Daftar atlet', 'x', 0), 'label'));
        $this->assertSame(['Daftar atlet 1/2', 'Daftar atlet 2/2'], array_column(TampilanVideotron::tautanHalaman('Daftar atlet', 'x', 9), 'label'));
    }

    public function testDaftarPerHariAcaraDenganDaftarAtletDanHasil(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);

        $halaman = $this->get('layar');
        $halaman->assertOK();
        $halaman->assertHeader('X-Robots-Tag', 'noindex');
        $halaman->assertSee('Tampilan videotron');
        $this->assertStringNotContainsString('9922', (string) $halaman->response()->getBody(), 'NISN tidak boleh tampil.');

        $x    = $this->xpathDari($halaman);
        $hari = '//*[@data-hari-layar="' . self::TANGGAL . '"]';
        // Acara urut jam (K284): Penyisihan 08.30 lalu Final 15.30.
        $this->assertSame([(string) $babak['penyisihan'], (string) $babak['final']], array_map(static fn (DOMElement $e): string => $e->getAttribute('data-acara-layar'), iterator_to_array($x->query($hari . '//*[@data-acara-layar]'))));
        $acara = $x->query('//*[@data-acara-layar="' . $babak['penyisihan'] . '"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $acara);
        $this->assertStringContainsString('Lari 60 m putra · ' . Istilah::kelompokUmur('KU 10') . ' · ' . Istilah::web('penyisihan'), $acara->textContent);
        $heat = Istilah::web('heat');

        // Penyisihan dibagi dua heat dan dikunci: daftar atlet per heat, hasil per heat lalu gabungan.
        $this->assertSame(
            [[$heat . ' 1', 'layar/atlet/' . $babak['penyisihan'] . '/1/1'], [$heat . ' 2', 'layar/atlet/' . $babak['penyisihan'] . '/2/1']],
            $this->tautanGrup($x, $babak['penyisihan'], 'atlet'),
        );
        $this->assertSame(
            [['Hasil ' . mb_strtolower($heat) . ' 1', 'layar/hasil/' . $babak['penyisihan'] . '/1/1'], ['Hasil ' . mb_strtolower($heat) . ' 2', 'layar/hasil/' . $babak['penyisihan'] . '/2/1'], ['Hasil gabungan', 'layar/hasil/' . $babak['penyisihan'] . '/gabungan/1']],
            $this->tautanGrup($x, $babak['penyisihan'], 'hasil'),
        );
        // Final belum dibagi: tautan tetap ada (perkiraan satu heat), juga sebelum dikunci;
        // satu heat cukup "Daftar atlet" tanpa "Heat 1" (K403).
        $this->assertSame([['Daftar atlet', 'layar/atlet/' . $babak['final'] . '/1/1']], $this->tautanGrup($x, $babak['final'], 'atlet'));
        // Final satu heat: cukup "Hasil" (F17-33, K359).
        $this->assertSame([['Hasil', 'layar/hasil/' . $babak['final'] . '/gabungan/1']], $this->tautanGrup($x, $babak['final'], 'hasil'));
        $this->assertSame(TampilanVideotron::BELUM_ATLET, $this->dataTampilan('atlet/' . $babak['final'] . '/1/1')['kosong']);

        $tautanHeat = $x->query('//*[@data-tautan-layar="layar/atlet/' . $babak['penyisihan'] . '/2/1"]/a')->item(0);
        $this->assertInstanceOf(DOMElement::class, $tautanHeat);
        $this->assertSame(['_blank', 'noopener'], [$tautanHeat->getAttribute('target'), $tautanHeat->getAttribute('rel')], 'Tampilan dibuka di tab baru.');
        // Label ringkas (K301 butir 3): "Heat 1", "Hasil heat 1", "Gabungan" (tanpa "1/1", K359).
        $this->assertSame([$heat . ' 1', $heat . ' 2'], $this->labelTampil($x, $babak['penyisihan'], 'atlet'));
        $this->assertSame(['Hasil ' . mb_strtolower($heat) . ' 1', 'Hasil ' . mb_strtolower($heat) . ' 2', 'Gabungan'], $this->labelTampil($x, $babak['penyisihan'], 'hasil'));
        // Pratinjau hanya saat diminta (K301 butir 4): tanpa bingkai dan tanpa tempat gambar kecil dari server;
        // tombol Pratinjau per acara (tersembunyi tanpa skrip) dan rasio slide untuk `layar-daftar.js`.
        $html = (string) $halaman->response()->getBody();
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertSame(0, $x->query('//*[@data-pratinjau-layar]')->length);
        $tombol = $x->query('//*[@data-acara-layar="' . $babak['penyisihan'] . '"]//button[@data-pratinjau-acara][@hidden]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $tombol);
        $this->assertSame(1, $x->query('//*[@id="' . $tombol->getAttribute('aria-controls') . '"][@data-pratinjau-tempat][@hidden][not(*)]')->length);
        $this->assertSame('aspect-video', $x->query('//*[@data-daftar-hari]')->item(0)?->getAttribute('data-aspek'));
        // Tiap tampilan bernomor urut 1, 2, 3, … tanpa celah.
        $nomor = array_map(static fn (DOMElement $e): int => (int) $e->textContent, iterator_to_array($x->query('//*[@data-nomor-tampilan]')));
        $this->assertSame(range(1, count($nomor)), $nomor);
        $this->assertSame(count($nomor), $x->query('//*[@data-tautan-layar]//a[@target="_blank"]')->length);

        // Bagian bawah: per sesi, kelompok umur, nomor, papan putar.
        $this->assertSame(1, $x->query('//*[@data-sesi-hari-layar="' . self::TANGGAL . '"]//*[@data-tautan-layar="layar/sesi/' . self::TANGGAL . '/pagi/1"]')->length);
        $this->assertSame(['pagi', 'sore'], array_map(static fn (DOMElement $e): string => $e->getAttribute('data-sesi-layar'), iterator_to_array($x->query('//*[@data-sesi-hari-layar="' . self::TANGGAL . '"]//*[@data-sesi-layar]'))));
        $this->assertSame(1, $x->query('//*[@data-tautan-layar="layar/kelompok-umur/' . $this->idInduk['ku10'] . '/1"]')->length);
        $this->assertSame(1, $x->query('//*[@data-tautan-layar="layar/nomor/' . $babak['nomor'] . '/1"]')->length);
        $this->assertSame(1, $x->query('//*[@data-tautan-layar="layar/putar"]//a[@href="' . site_url('layar/putar') . '"]')->length);
        $this->assertSame(1, $x->query('//button[@data-salin-alamat="' . site_url('layar/putar') . '"]')->length);
        $this->assertSame(1, $x->query('//script[contains(@src, "layar-daftar.js")]')->length);
    }

    /**
     * Daftar ringkas (F15-28, K301): tab hari bawaan menurut tanggal (hari
     * lomba = hari ini, selain itu hari pertama, `?hari=` menang), semua hari
     * tetap ada di HTML untuk tanpa JavaScript, tanpa `iframe`, dan setiap
     * slide tetap punya tautan dan nomor urut yang sama (urutan `daftar()`).
     */
    public function testTabHariBawaanDanNomorUrutTetap(): void
    {
        $babak = $this->siapkanBabak();
        $kamis = '2026-12-10';
        $this->db->table('babak')->where('id', $babak['final'])->update(['tanggal' => $kamis, 'nomor_acara' => 102]);
        setting('Videotron.tampil', true);

        $bawaan = function (string $alamat, string $kini): array {
            Time::setTestNow($kini, 'Asia/Jakarta');
            $x = $this->xpathDari($this->get($alamat));

            return [
                $x->query('//*[@data-daftar-hari]')->item(0)?->getAttribute('data-hari-bawaan'),
                array_map(static fn (DOMElement $a): string => $a->getAttribute('data-hari'), iterator_to_array($x->query('//nav[@data-tab-hari-layar]//a[@aria-current="true"]'))),
                array_map(static fn (DOMElement $d): string => $d->getAttribute('data-hari-layar'), iterator_to_array($x->query('//*[@data-hari-layar][@data-hari-aktif]'))),
            ];
        };

        // Hari lomba: tab hari ini. Di luar hari lomba: hari pertama. `?hari=` yang sah menang.
        $this->assertSame([$kamis, [$kamis], [$kamis]], $bawaan('layar', '2026-12-10 08:00:00'));
        $this->assertSame([self::TANGGAL, [self::TANGGAL], [self::TANGGAL]], $bawaan('layar', '2026-12-01 10:00:00'));
        $this->assertSame([self::TANGGAL, [self::TANGGAL], [self::TANGGAL]], $bawaan('layar', '2026-12-11 23:59:00'));
        $this->assertSame([$kamis, [$kamis], [$kamis]], $bawaan('layar?hari=' . $kamis, '2026-12-01 10:00:00'));
        $this->assertSame([self::TANGGAL, [self::TANGGAL], [self::TANGGAL]], $bawaan('layar?hari=2026-13-40', '2026-12-01 10:00:00'));

        Time::setTestNow('2026-12-09 09:00:00', 'Asia/Jakarta');
        $halaman = $this->get('layar');
        $x       = $this->xpathDari($halaman);
        $this->assertStringNotContainsString('<iframe', (string) $halaman->response()->getBody());

        // Tab berupa tautan `#hari-<tanggal>` ke panel hari; tanpa skrip semua panel tampil bersusun.
        $this->assertSame(['#hari-' . self::TANGGAL, '#hari-' . $kamis], array_map(static fn (DOMElement $a): string => $a->getAttribute('href'), iterator_to_array($x->query('//nav[@data-tab-hari-layar]//a'))));
        $this->assertSame(['hari-' . self::TANGGAL, 'hari-' . $kamis], array_map(static fn (DOMElement $d): string => $d->getAttribute('id'), iterator_to_array($x->query('//*[@data-hari-layar][not(@hidden)]'))));
        $this->assertSame((string) $babak['final'], $x->query('//*[@data-hari-layar="' . $kamis . '"]//*[@data-acara-layar]')->item(0)?->getAttribute('data-acara-layar'));
        // Cari, Sekarang, Pratinjau, dan Salin hanya dengan skrip.
        $this->assertSame(1, $x->query('//*[@data-alat-cari][@hidden]//input[@data-cari-acara][@type="search"]')->length);
        $this->assertSame(1, $x->query('//button[@data-sekarang][@hidden]')->length);
        $this->assertSame($x->query('//*[@data-acara-layar]')->length, $x->query('//*[@data-acara-layar]//button[@data-pratinjau-acara][@hidden]')->length);
        $this->assertSame($x->query('//*[@data-tautan-layar]')->length, $x->query('//*[@data-tautan-layar]//button[@data-salin-alamat][contains(@class, "hidden")]')->length);
        // Teks cari berisi kode, nomor (putra/putri), KU, dan babak dalam huruf kecil.
        $this->assertSame(mb_strtolower('102 · Lari 60 m putra · ' . Istilah::kelompokUmur('KU 10') . ' · ' . Istilah::web('final')), $x->query('//*[@data-acara-layar="' . $babak['final'] . '"]')->item(0)?->getAttribute('data-cari'));
        $this->assertSame('08.30', $x->query('//*[@data-acara-layar="' . $babak['penyisihan'] . '"]')->item(0)?->getAttribute('data-jam'));

        // Nomor urut dan alamat sama dengan urutan `daftar()` (seperti sebelum F15-28).
        $d      = (new TampilanVideotron())->daftar();
        $alamat = [];

        foreach ($d['hari'] as $h) {
            // Tautan satu hari (F17-40, K366) di atas acara hari itu.
            array_push($alamat, ...array_column($h['rangkaian'], 'alamat'));

            foreach ($h['acara'] as $a) {
                array_push($alamat, ...array_column($a['atlet'], 'alamat'), ...array_column($a['hasil'], 'alamat'));
            }
        }

        foreach ($d['sesi'] as $h) {
            // Rangkaian semua hasil hari itu (F17-06, K335) di atas tautan per sesi.
            $alamat[] = $h['putar']['alamat'];

            foreach ($h['sesi'] as $sesi) {
                array_push($alamat, ...array_column($sesi['tautan'], 'alamat'));
            }
        }

        foreach ($d['klasemen'] as $k) {
            array_push($alamat, ...array_column($k['tautan'], 'alamat'));
        }

        foreach ($d['kelompok_umur'] as $ku) {
            array_push($alamat, ...array_column($ku['tautan'], 'alamat'));

            foreach ($ku['nomor'] as $n) {
                array_push($alamat, ...array_column($n['tautan'], 'alamat'));
            }
        }

        $alamat[] = 'layar/putar';
        $this->assertSame(array_map(static fn (int $i, string $a): array => [$i + 1, $a], array_keys($alamat), $alamat), $this->nomorDanAlamat($x));

        foreach ($x->query('//*[@data-tautan-layar]') as $e) {
            $this->assertSame(site_url($e->getAttribute('data-tautan-layar')), $x->query('.//a', $e)->item(0)?->getAttribute('href'));
        }
    }

    public function testStartBersamaTigaPuluhAtletEmpatHalaman(): void
    {
        // Lari 1000 m putri, start bersama (K272), 30 atlet Lunas, kode 101.
        $nomorId = $this->idInduk['lari60putri'];
        $this->db->table('nomor_lomba')->where('id', $nomorId)->update(['nama' => 'Lari 1000 m', 'cara_start' => 'bersama']);
        $atlet = [];

        foreach (range(1, 30) as $i) {
            $atlet[] = $this->atletPanel(['jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor' => ['lari60putri'], 'nama' => 'Putri Rekaan ' . $i, 'nomor_dada' => sprintf('2%03d', $i)]);
        }

        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => $atlet]);
        $final = (new HasilLomba())->tambahBabak($nomorId, 'Final', true, 'kosong')['id'];
        $this->db->table('babak')->where('id', $final)->update(['tanggal' => self::TANGGAL, 'jam_mulai' => '08:00:00', 'nomor_acara' => 101]);
        setting('Videotron.tampil', true);

        // Sebelum dibagi: 4 tautan Daftar atlet dan 4 tautan Hasil (satu daftar, bukan gabungan heat), semua bisa dibuka.
        $x = $this->xpathDari($this->get('layar'));
        $this->assertStringContainsString('101 · Lari 1000 m putri · ' . Istilah::kelompokUmur('KU 10') . ' · ' . Istilah::web('final'), $x->query('//*[@data-acara-layar="' . $final . '"]')->item(0)->textContent);
        $atletDaftar = $this->tautanGrup($x, $final, 'atlet');
        $hasilDaftar = $this->tautanGrup($x, $final, 'hasil');
        $this->assertSame(['Daftar atlet 1/4', 'Daftar atlet 2/4', 'Daftar atlet 3/4', 'Daftar atlet 4/4'], array_column($atletDaftar, 0));
        $this->assertSame(['Hasil 1/4', 'Hasil 2/4', 'Hasil 3/4', 'Hasil 4/4'], array_column($hasilDaftar, 0));
        $this->assertSame(['1/4', '2/4', '3/4', '4/4'], $this->labelTampil($x, $final, 'atlet'));
        $this->assertSame(['Hasil 1/4', 'Hasil 2/4', 'Hasil 3/4', 'Hasil 4/4'], $this->labelTampil($x, $final, 'hasil'));

        foreach ([...$atletDaftar, ...$hasilDaftar] as [, $alamat]) {
            $this->get($alamat)->assertOK();
        }

        $kosong = $this->dataTampilan('atlet/' . $final . '/1/4');
        $this->assertSame(TampilanVideotron::BELUM_ATLET, $kosong['kosong']);
        $this->assertSame([], $kosong['start']);
        $this->assertSame(['judul' => 'Lari 1000 m putri', 'ku' => Istilah::kelompokUmur('KU 10'), 'sub' => Istilah::web('final')], $kosong['kepala'], 'Judul acara tetap tampil sebelum data siap.');
        $this->assertSame(TampilanVideotron::BELUM_HASIL, $this->dataTampilan('hasil/' . $final . '/gabungan/1')['kosong']);

        // Dibagi dan dikunci: 8, 8, 8, 6 baris urut BIB tanpa lintasan.
        $seri = new SeriLintasan();
        $seri->bagiOtomatis($final);
        $this->assertNull($seri->kunci($final, true));
        service('cache')->clean();
        $baris = [];

        foreach (range(1, 4) as $h) {
            $data = $this->dataTampilan('atlet/' . $final . '/1/' . $h);
            $this->assertSame(['ke' => $h, 'dari' => 4], $data['halaman']);
            // Panah pindah halaman satu daftar, tanpa memutar di ujung (F17-39, K365).
            $this->assertSame([
                'sebelum' => $h === 1 ? null : site_url('layar/atlet/' . $final . '/1/' . ($h - 1)),
                'sesudah' => $h === 4 ? null : site_url('layar/atlet/' . $final . '/1/' . ($h + 1)),
            ], $data['navigasi']);
            $this->assertFalse($data['start'][0]['lintasan']);
            $baris[] = $data['start'][0]['baris'];
        }

        $this->assertSame([8, 8, 8, 6], array_map('count', $baris));
        $this->assertSame(array_map(static fn (int $i): string => sprintf('2%03d', $i), range(1, 30)), array_column(array_merge(...$baris), 'nomor_dada'));
        $this->assertSame(TampilanVideotron::KOSONG_HALAMAN_ATLET, $this->dataTampilan('atlet/' . $final . '/1/5')['kosong']);

        // Terbit: hasil gabungan 4 halaman urut peringkat isian juri.
        $isian = [];

        foreach ($this->db->table('hasil')->where('babak_id', $final)->orderBy('lintasan')->get()->getResultArray() as $i => $h) {
            $isian[(int) $h['id']] = ['prestasi' => '4:' . sprintf('%02d', 10 + $i) . ',00', 'keterangan' => '', 'peringkat' => (string) ($i + 1)];
        }

        $this->assertSame([], (new HasilLomba())->simpanHasil($final, $isian));
        (new HasilLomba())->terbitkan($nomorId, true);
        service('cache')->clean();
        $this->assertSame(range(9, 16), array_column($this->dataTampilan('hasil/' . $final . '/gabungan/2')['hasil'][0]['baris'], 'peringkat'));
        $this->assertCount(6, $this->dataTampilan('hasil/' . $final . '/gabungan/4')['hasil'][0]['baris']);
        $x = $this->xpathDari($this->get('layar'));
        $this->assertSame(['Hasil 1/4', 'Hasil 2/4', 'Hasil 3/4', 'Hasil 4/4'], array_column($this->tautanGrup($x, $final, 'hasil'), 0));
    }

    public function testLapanganSatuDaftar(): void
    {
        $nomorId = $this->idInduk['frog'];
        $this->db->table('nomor_lomba')->where('id', $nomorId)->update(['jenis_hasil' => 'jarak', 'cara_start' => 'lapangan']);
        $atlet   = array_map(fn (int $i): array => $this->atletPanel(['nomor' => ['frog'], 'nama' => 'Atlet Lompat ' . $i]), range(1, 3));
        $this->buatPendaftaranPanel(['status' => 'lunas', 'atlet' => $atlet]);
        $babak = (new HasilLomba())->tambahBabak($nomorId, 'Final', true, 'kosong')['id'];
        $this->db->table('babak')->where('id', $babak)->update(['tanggal' => self::TANGGAL, 'jam_mulai' => '09:00:00']);
        setting('Videotron.tampil', true);

        $x = $this->xpathDari($this->get('layar'));
        $this->assertSame([['Daftar atlet', 'layar/atlet/' . $babak . '/1/1']], $this->tautanGrup($x, $babak, 'atlet'));
        $this->assertSame([['Hasil', 'layar/hasil/' . $babak . '/gabungan/1']], $this->tautanGrup($x, $babak, 'hasil'));

        $seri = new SeriLintasan();
        $seri->bagiOtomatis($babak);
        $seri->kunci($babak, true);
        service('cache')->clean();
        $data = $this->dataTampilan('atlet/' . $babak . '/1/1');
        $this->assertSame(Istilah::web('final'), $data['start'][0]['babak'], 'Satu daftar lapangan tanpa sebutan heat.');
        $this->assertSame([1, 2, 3], array_column($data['start'][0]['baris'], 'lintasan'));
    }

    public function testDaftarAtletLaluHasilSetelahTerbit(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);
        $alamat = 'atlet/' . $babak['penyisihan'] . '/2/1';

        // Daftar atlet heat 2 urut lintasan, tanpa NISN.
        $halaman = $this->get('layar/' . $alamat);
        $halaman->assertOK();
        $layar = $this->xpathDari($halaman)->query('//*[@data-layar]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $layar);
        $this->assertSame(site_url('layar/data/' . $alamat), $layar->getAttribute('data-sumber'));

        $data = $this->dataTampilan($alamat);
        $this->assertTrue($data['pengaturan']['tetap']);
        $this->assertSame(['start'], $data['pengaturan']['isi']);
        $this->assertCount(1, $data['start']);
        $this->assertTrue($data['start'][0]['lintasan']);
        $heat2 = Istilah::web('penyisihan') . ' · ' . Istilah::web('heat') . ' 2';
        $this->assertStringContainsString(Istilah::web('heat') . ' 2', $data['judul']);
        $this->assertSame($heat2, $data['start'][0]['babak']);
        $diSeri2 = $this->db->table('hasil')->where('babak_id', $babak['penyisihan'])->where('seri', 2)->orderBy('lintasan')->get()->getResultArray();
        $this->assertSame(array_map('intval', array_column($diSeri2, 'lintasan')), array_column($data['start'][0]['baris'], 'lintasan'));
        $this->assertArrayNotHasKey('nisn', $data['start'][0]['baris'][0]);
        $this->assertArrayNotHasKey('anggota', $data['start'][0]['baris'][0], 'Videotron tanpa anggota regu (F17-33, K359).');

        // Hasil tersimpan tetapi belum terbit: "Hasil belum ada".
        $this->isiHasil($babak['penyisihan']);
        service('cache')->clean();
        $hasil = $this->dataTampilan('hasil/' . $babak['penyisihan'] . '/2/1');
        $this->assertSame([], $hasil['hasil']);
        $this->assertSame(TampilanVideotron::BELUM_HASIL, $hasil['kosong']);
        $this->assertSame($heat2, $hasil['kepala']['sub']);
        // Alamat lama `layar/heat/…` tetap jalan: daftar atlet selama hasil belum terbit.
        $this->assertCount(1, $this->dataTampilan('heat/' . $babak['penyisihan'] . '/2')['start']);

        // Terbit: hasil heat 2 saja, peringkat seperti diisi juri per heat (K197); gabungan semua heat.
        (new HasilLomba())->terbitkan($babak['nomor'], true);
        service('cache')->clean();
        $data = $this->dataTampilan('hasil/' . $babak['penyisihan'] . '/2/1');
        $this->assertCount(1, $data['hasil']);
        $this->assertCount(count($diSeri2), $data['hasil'][0]['baris']);
        $this->assertSame(range(1, count($diSeri2)), array_column($data['hasil'][0]['baris'], 'peringkat'));
        $this->assertNotSame('', $data['hasil'][0]['baris'][0]['prestasi']);
        $gabungan = $this->dataTampilan('hasil/' . $babak['penyisihan'] . '/gabungan/1');
        $this->assertCount(6, $gabungan['hasil'][0]['baris']);
        $this->assertSame(Istilah::web('penyisihan') . ' · Gabungan', $gabungan['hasil'][0]['babak']);
        // Alamat lama: hasil setelah terbit.
        $this->assertCount(count($diSeri2), $this->dataTampilan('seri/' . $babak['penyisihan'] . '/2')['hasil'][0]['baris']);
        $this->get('layar/heat/' . $babak['penyisihan'] . '/2?halaman=1')->assertOK();
    }

    /**
     * Panah kiri/kanan di tampilan tetap (F17-39, K365): Daftar atlet heat 1 ke
     * heat 2; Hasil heat 1, heat 2, lalu Hasil gabungan; berhenti di ujung.
     * Halaman di luar deret (alamat lama, halaman kosong) tetap bisa kembali.
     */
    public function testPanahPindahHeatSatuAcara(): void
    {
        $babak = $this->siapkanBabak();
        $p     = $babak['penyisihan'];
        setting('Videotron.tampil', true);
        $nav = fn (string $alamat): array => $this->dataTampilan($alamat)['navigasi'];
        $url = static fn (?string $alamat): ?string => $alamat === null ? null : site_url('layar/' . $alamat);

        $this->assertSame(['sebelum' => null, 'sesudah' => $url('atlet/' . $p . '/2/1')], $nav('atlet/' . $p . '/1/1'));
        $this->assertSame(['sebelum' => $url('atlet/' . $p . '/1/1'), 'sesudah' => null], $nav('atlet/' . $p . '/2/1'));

        $this->isiHasil($p);
        (new HasilLomba())->terbitkan($babak['nomor'], true);
        service('cache')->clean();
        $this->assertSame(['sebelum' => null, 'sesudah' => $url('hasil/' . $p . '/2/1')], $nav('hasil/' . $p . '/1/1'));
        $this->assertSame(['sebelum' => $url('hasil/' . $p . '/1/1'), 'sesudah' => $url('hasil/' . $p . '/gabungan/1')], $nav('hasil/' . $p . '/2/1'));
        $this->assertSame(['sebelum' => $url('hasil/' . $p . '/2/1'), 'sesudah' => null], $nav('hasil/' . $p . '/gabungan/1'));

        // Halaman kosong di luar deret: kembali ke halaman terakhir yang berisi, maju ke heat berikutnya.
        $this->assertSame(['sebelum' => $url('atlet/' . $p . '/1/1'), 'sesudah' => $url('atlet/' . $p . '/2/1')], $nav('atlet/' . $p . '/1/2'));
        // Alamat lama `heat`: hanya halamannya sendiri.
        $this->assertSame(['sebelum' => null, 'sesudah' => null], $nav('heat/' . $p . '/1'));
    }

    public function testSatuTautanSemuaSlideSatuHari(): void
    {
        $babak = $this->siapkanBabak();
        $p     = $babak['penyisihan'];
        setting('Videotron.tampil', true);
        $this->isiHasil($p);
        (new HasilLomba())->terbitkan($babak['nomor'], true);
        service('cache')->clean();

        // Daftar /layar: dua tautan satu hari di atas acara hari itu (F17-40, K366).
        $x    = $this->xpathDari($this->get('layar'));
        $hari = '//*[@data-hari-layar="' . self::TANGGAL . '"]';
        $this->assertSame(
            ['layar/rangkaian/' . self::TANGGAL . '/daftar-hasil', 'layar/rangkaian/' . self::TANGGAL . '/hasil'],
            array_map(static fn (DOMElement $e): string => $e->getAttribute('data-tautan-layar'), iterator_to_array($x->query($hari . '//*[@data-rangkaian-hari-layar="' . self::TANGGAL . '"]//*[@data-tautan-layar]'))),
        );
        $this->assertSame(['Daftar atlet dan hasil', 'Hasil saja'], array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query($hari . '//*[@data-rangkaian-hari-layar]//*[@data-label-tautan]'))));

        // Deret = tombol acara hari itu urut jadwal: tiap acara Daftar atlet lalu Hasil; Hasil saja tanpa Daftar atlet.
        $tombol = static fn (string $grup): array => array_map(static fn (DOMElement $e): string => $e->getAttribute('data-tautan-layar'), iterator_to_array($x->query($hari . '//*[@data-grup-layar="' . $grup . '"]//*[@data-tautan-layar]')));
        $semua  = [];

        foreach ($x->query($hari . '//*[@data-acara-layar]') as $acara) {
            foreach (['atlet', 'hasil'] as $grup) {
                foreach ($x->query('.//*[@data-grup-layar="' . $grup . '"]//*[@data-tautan-layar]', $acara) as $t) {
                    $semua[] = $t->getAttribute('data-tautan-layar');
                }
            }
        }

        // Slide Hasil yang belum ada tidak ikut (F17-42, K369): Final belum berhasil, tombolnya tetap ada di daftar.
        $this->assertContains('layar/hasil/' . $babak['final'] . '/gabungan/1', $tombol('hasil'));
        $adaHasil = static fn (string $a): bool => ! str_starts_with($a, 'layar/hasil/' . $babak['final'] . '/');
        $semua    = array_values(array_filter($semua, $adaHasil));
        $hasil    = array_values(array_filter($tombol('hasil'), $adaHasil));

        $t = new TampilanVideotron();
        $this->assertSame($semua, $t->deretHari(self::TANGGAL, 'daftar-hasil'));
        $this->assertSame($hasil, $t->deretHari(self::TANGGAL, 'hasil'));
        $this->assertSame('layar/atlet/' . $p . '/1/1', $semua[0]);
        $this->assertContains('layar/atlet/' . $babak['final'] . '/1/1', $semua);
        $this->assertNull($t->deretHari('2026-13-40', 'hasil'));
        $this->assertNull($t->deretHari(self::TANGGAL, 'lain'));
        $this->assertSame([], $t->deretHari('2026-12-31', 'hasil'));

        // Tautan satu hari membuka slide pertama; parameter lain ikut.
        $this->get('layar/rangkaian/' . self::TANGGAL . '/daftar-hasil')->assertRedirectTo(site_url($semua[0]) . '?rangkaian=daftar-hasil');
        $this->get('layar/rangkaian/' . self::TANGGAL . '/hasil?rasio=4:3')->assertRedirectTo(site_url($hasil[0]) . '?rasio=4%3A3&rangkaian=hasil');

        // Halaman slide meminta data dengan `?rangkaian=`.
        $html = (string) $this->get($semua[0] . '?rangkaian=daftar-hasil')->getBody();
        preg_match('/data-sumber="([^"]*)"/', $html, $m);
        $this->assertSame(site_url('layar/data/atlet/' . $p . '/1/1') . '?rangkaian=daftar-hasil', html_entity_decode($m[1] ?? ''));

        // Panah melewati semua slide hari itu, juga ke acara lain, dan berhenti di ujung.
        foreach (['daftar-hasil' => $semua, 'hasil' => $hasil] as $jenis => $deret) {
            $url  = array_map(static fn (string $a): string => site_url($a), $deret);
            $maju = [$url[0]];

            while (($berikut = $this->dataTampilan(substr(end($maju), strlen(site_url('layar/'))) . '?rangkaian=' . $jenis)['navigasi']['sesudah']) !== null) {
                $this->assertLessThan(50, count($maju));
                $maju[] = $berikut;
            }

            $this->assertSame($url, $maju, $jenis);
            $this->assertNull($this->dataTampilan(substr($url[0], strlen(site_url('layar/'))) . '?rangkaian=' . $jenis)['navigasi']['sebelum']);
            $this->assertSame($url[count($url) - 2], $this->dataTampilan(substr(end($url), strlen(site_url('layar/'))) . '?rangkaian=' . $jenis)['navigasi']['sebelum']);
        }

        // Hasil Final di-ACC dan terisi: langsung masuk deret hari itu.
        $this->isiHasil($babak['final']);
        (new HasilLomba())->accPanitia($babak['final'], true);
        $this->assertSame('layar/hasil/' . $babak['final'] . '/gabungan/1', array_slice((new TampilanVideotron())->deretHari(self::TANGGAL, 'hasil'), -1)[0]);
        service('cache')->clean();

        // Tanpa `?rangkaian=` (atau yang salah) panah tetap di satu acara (K365).
        $this->assertNull($this->dataTampilan('hasil/' . $p . '/gabungan/1')['navigasi']['sesudah']);
        $this->assertNull($this->dataTampilan('hasil/' . $p . '/gabungan/1?rangkaian=lain')['navigasi']['sesudah']);

        foreach (['layar/rangkaian/2026-13-40/hasil', 'layar/rangkaian/2026-12-31/daftar-hasil', 'layar/rangkaian/' . self::TANGGAL . '/lain'] as $alamat) {
            $this->assert404($alamat);
        }

        setting('Videotron.tampil', false);
        $this->assert404('layar/rangkaian/' . self::TANGGAL . '/hasil');
    }

    public function testAccPanitiaTayangDiVideotronSebelumTerbit(): void
    {
        $babak = $this->siapkanBabak();
        $p     = $babak['penyisihan'];
        setting('Videotron.tampil', true);
        $this->isiHasil($p);
        $acc   = fn (): array => array_map(static fn (DOMElement $e): string => $e->getAttribute('data-acc-acara'), iterator_to_array($this->xpathDari($this->get('layar'))->query('//*[@data-acara-layar="' . $p . '" or @data-acara-layar="' . $babak['final'] . '"]//*[@data-acc-acara]')));
        $kirim = function (string $nilai) use ($p): void {
            $this->kirimSebagaiAdmin('admin/hasil/babak/' . $p . '/acc', ['acc' => $nilai])->assertRedirectTo(site_url('admin/hasil/nomor/' . $this->idInduk['lari60putra'] . '#babak-' . $p));
            service('cache')->clean();
        };

        // Belum terbit dan belum ACC: slide Hasil kosong, kolom ACC panitia "Belum" (F17-42, K368).
        $this->assertSame(TampilanVideotron::BELUM_HASIL, $this->dataTampilan('hasil/' . $p . '/1/1')['kosong']);
        $this->assertSame([], $this->dataTampilan('hasil/' . $p . '/1/1')['hasil']);
        $this->assertSame(['0', '0'], $acc());
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $babak['nomor']));
        $this->assertSame(1, $admin->query('//*[@data-acc-babak="' . $p . '"]//form[contains(@action, "/acc")]//input[@name="acc"][@value="1"]')->length);
        $this->assertStringContainsString('Belum ACC', $admin->query('//*[@data-acc-babak="' . $p . '"]')->item(0)?->textContent ?? '');

        // ACC: hasil babak itu tayang di videotron (per acara, sesi, satu hari); babak lain tidak.
        $kirim('1');
        $this->assertSame([1, 2, 3], array_column($this->dataTampilan('hasil/' . $p . '/1/1')['hasil'][0]['baris'], 'peringkat'));
        $this->assertSame(['1', '0'], $acc());
        $this->assertSame(['babak:' . $p . ':1'], array_column($this->dataTampilan('sesi/' . self::TANGGAL . '/pagi/1')['hasil'], 'kunci'));
        $this->assertSame([$p], array_map(static fn (string $k): int => (int) explode(':', $k)[1], array_column($this->dataTampilan('hari/' . self::TANGGAL)['hasil'], 'kunci')));
        $this->assertSame(TampilanVideotron::BELUM_HASIL, $this->dataTampilan('hasil/' . $babak['final'] . '/gabungan/1')['kosong']);
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $babak['nomor']));
        $this->assertSame(1, $admin->query('//*[@data-acc-babak="' . $p . '"]//input[@name="acc"][@value="0"]')->length);

        // Web publik, per nomor, dan klasemen tetap menunggu Terbitkan.
        $this->assertSame([], $this->dataTampilan('nomor/' . $babak['nomor'])['hasil']);
        $this->assertStringNotContainsString('data-hasil-nomor="' . $babak['nomor'] . '"', (string) $this->get('hasil')->getBody());

        // Batalkan ACC: kosong lagi.
        $kirim('0');
        $this->assertSame([], $this->dataTampilan('hasil/' . $p . '/1/1')['hasil']);
        $this->assertSame(['0', '0'], $acc());

        // Terbit otomatis ACC: semua babak bertanda ACC, admin tanpa tombol.
        (new HasilLomba())->terbitkan($babak['nomor'], true);
        service('cache')->clean();
        $this->assertSame(['1', '1'], $acc());
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $babak['nomor']));
        $this->assertSame(0, $admin->query('//*[@data-acc-babak]//form')->length);
        $this->assertStringContainsString('ACC panitia · terbit', $admin->query('//*[@data-acc-babak="' . $p . '"]')->item(0)?->textContent ?? '');
    }

    public function testSesiNomorKelompokUmurDanKlasemen(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);
        $this->isiHasil($babak['penyisihan']);
        $this->isiHasil($babak['final']);

        // Belum terbit: semua tampilan kosong dengan keterangan.
        foreach (['sesi/' . self::TANGGAL . '/pagi', 'nomor/' . $babak['nomor'], 'kelompok-umur/' . $this->idInduk['ku10']] as $alamat) {
            $data = $this->dataTampilan($alamat);
            $this->assertSame([], $data['hasil'], $alamat);
            $this->assertSame(TampilanVideotron::BELUM_HASIL, $data['kosong']);
        }

        (new HasilLomba())->terbitkan($babak['nomor'], true);
        service('cache')->clean();

        $pagi = $this->dataTampilan('sesi/' . self::TANGGAL . '/pagi/1');
        $this->assertSame(['babak:' . $babak['penyisihan'] . ':1'], array_column($pagi['hasil'], 'kunci'));
        $this->assertStringContainsString('Sesi pagi', $pagi['judul']);
        $sore = $this->dataTampilan('sesi/' . self::TANGGAL . '/sore');
        $this->assertSame(['babak:' . $babak['final'] . ':1'], array_column($sore['hasil'], 'kunci'));
        $this->assertSame([], $this->dataTampilan('sesi/' . self::TANGGAL . '/siang')['hasil']);

        // Per nomor dan per kelompok umur: satu babak per tampilan, Final di halaman 1.
        $nomor = $this->dataTampilan('nomor/' . $babak['nomor']);
        $this->assertSame(['babak:' . $babak['final'] . ':1'], array_column($nomor['hasil'], 'kunci'));
        $this->assertSame(['ke' => 1, 'dari' => 2], $nomor['halaman']);
        $this->assertSame([1, 2, 3, 4, 5, 6], array_column($nomor['hasil'][0]['baris'], 'peringkat'));
        $this->assertSame(['babak:' . $babak['penyisihan'] . ':1'], array_column($this->dataTampilan('nomor/' . $babak['nomor'] . '/2')['hasil'], 'kunci'));
        $this->assertSame(TampilanVideotron::KOSONG_HALAMAN_HASIL, $this->dataTampilan('nomor/' . $babak['nomor'] . '/3')['kosong']);
        $ku = $this->dataTampilan('kelompok-umur/' . $this->idInduk['ku10']);
        $this->assertSame(array_column($nomor['hasil'], 'kunci'), array_column($ku['hasil'], 'kunci'));
        $this->assertSame([], $this->dataTampilan('kelompok-umur/' . $this->idInduk['ku12'])['hasil']);

        $x = $this->xpathDari($this->get('layar'));
        $this->assertSame(1, $x->query('//*[@data-tautan-layar="layar/nomor/' . $babak['nomor'] . '/2"]')->length, 'Tiap halaman punya tautan sendiri.');
        $this->assertSame(1, $x->query('//*[@data-tautan-layar="layar/sesi/' . self::TANGGAL . '/pagi/1"]')->length);

        // Klasemen dari HasilLomba::klasemen(), lewat kunci yang dipakai daftar.
        $klasemen = array_values(array_filter((new PapanVideotron())->juaraUmum(), static fn (array $k): bool => $k['baris'] !== []));
        $this->assertNotSame([], $klasemen);
        $data = $this->dataTampilan('klasemen/' . $klasemen[0]['kunci']);
        $this->assertSame(['juara_umum'], $data['pengaturan']['isi']);
        $this->assertSame(array_slice($klasemen[0]['baris'], 0, TampilanVideotron::BARIS), $data['juara_umum'][0]['baris']);
        $this->assertArrayNotHasKey('npsn', $data['juara_umum'][0]['baris'][0]);
        $this->assertSame([], $this->dataTampilan('klasemen/TIDAKADA')['juara_umum']);
        $this->assertSame(1, $x->query('//*[@data-tautan-layar="layar/klasemen/' . $klasemen[0]['kunci'] . '/1"]')->length);
    }

    public function testHasilSatuHariBerputarDenganTransisi(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);
        setting('Videotron.lama', 9);
        $this->isiHasil($babak['penyisihan']);
        $this->isiHasil($babak['final']);

        // Belum terbit: satu slide kosong dengan keterangan; tetap berputar (K335).
        $data = $this->dataTampilan('hari/' . self::TANGGAL);
        $this->assertSame([], $data['hasil']);
        $this->assertSame(TampilanVideotron::BELUM_HASIL, $data['kosong']);
        $this->assertSame(['isi' => ['hasil'], 'tetap' => false, 'lama' => 9, 'transisi' => true], $data['pengaturan']);
        $this->assertNull($data['navigasi'], 'Rangkaian satu hari berpindah dengan putarannya sendiri (F17-39, K365).');
        $this->assertSame('oranye', $data['latar']);

        (new HasilLomba())->terbitkan($babak['nomor'], true);
        service('cache')->clean();

        // Semua babak terbit hari itu urut jadwal, tidak dipotong per halaman di server.
        $data = $this->dataTampilan('hari/' . self::TANGGAL);
        $this->assertSame(['babak:' . $babak['penyisihan'], 'babak:' . $babak['final']], array_map(static fn (array $p): string => implode(':', array_slice(explode(':', $p['kunci']), 0, 2)), $data['hasil']));
        $this->assertCount(6, $data['hasil'][0]['baris']);
        $this->assertStringContainsString('Penyisihan', $data['hasil'][0]['judul_slide']);
        // Videotron tidak mengirim anggota regu (F17-33, K359).
        $this->assertArrayNotHasKey('anggota', $data['hasil'][0]['baris'][0]);
        $this->assertSame([], $this->dataTampilan('hari/2026-12-20')['hasil']);

        // Halaman layar dan tautannya di daftar /layar.
        $this->get('layar/hari/' . self::TANGGAL)->assertStatus(200);
        $this->get('layar/hari/' . self::TANGGAL . '/2')->assertStatus(200);
        $x = $this->xpathDari($this->get('layar'));
        $this->assertSame(1, $x->query('//*[@data-putar-hari-layar="' . self::TANGGAL . '"]//*[@data-tautan-layar="layar/hari/' . self::TANGGAL . '"]')->length);

        foreach (['layar/hari/2026-13-40', 'layar/hari/kemarin', 'layar/data/hari/kemarin', 'layar/hari/' . self::TANGGAL . '/abc'] as $alamat) {
            $this->assert404($alamat);
        }
    }

    public function testNomorTidakDilombakanKeluarDariVideotron(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);
        $this->isiHasil($babak['final']);
        (new HasilLomba())->terbitkan($babak['nomor'], true);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putri'])->update(['tidak_dilombakan' => 1, 'alasan_tidak_dilombakan' => 'Peserta kurang dari 3']);
        $this->db->table('nomor_lomba')->where('id', $babak['nomor'])->update(['tidak_dilombakan' => 1, 'alasan_tidak_dilombakan' => 'Peserta kurang dari 3']);
        service('cache')->clean();

        $x = $this->xpathDari($this->get('layar'));
        $this->assertSame(0, $x->query('//*[@data-tautan-layar="layar/nomor/' . $this->idInduk['lari60putri'] . '/1"]')->length);
        $this->assertSame(0, $x->query('//*[@data-tautan-layar="layar/nomor/' . $babak['nomor'] . '/1"]')->length);
        $this->assertSame(0, $x->query('//*[@data-acara-layar="' . $babak['final'] . '"]')->length);
        $this->assertSame('Nomor ini tidak dilombakan.', $this->dataTampilan('hasil/' . $babak['final'] . '/gabungan/1')['kosong']);

        $data = $this->dataTampilan('nomor/' . $babak['nomor']);
        $this->assertSame([], $data['hasil']);
        $this->assertSame('Nomor ini tidak dilombakan.', $data['kosong']);
        $this->assertSame([], $this->dataTampilan('kelompok-umur/' . $this->idInduk['ku10'])['hasil']);
    }

    public function testJsonBertembolokDenganEtag(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);

        $jawaban = $this->get('layar/data/nomor/' . $babak['nomor']);
        $jawaban->assertOK();
        $jawaban->assertHeader('Cache-Control', 'public, max-age=' . LayarController::TEMBOLOK_DETIK);
        $jawaban->assertHeader('X-Robots-Tag', 'noindex');
        $data = json_decode($jawaban->getJSON(), true);
        $etag = $jawaban->response()->getHeaderLine('ETag');
        $this->assertSame('"' . $data['versi'] . '"', $etag);

        $ulang = $this->withHeaders(['If-None-Match' => $etag])->get('layar/data/nomor/' . $babak['nomor']);
        $ulang->assertStatus(304);
    }

    public function testLatarUnggahanAdmin(): void
    {
        setting('Videotron.tampil', true);
        $this->assertNull(PapanVideotron::latar());

        // Tanpa latar unggahan: gradien bawaan dari CSS (K296), tanpa `data-latar`.
        $layar = $this->xpathDari($this->get('layar/putar'))->query('//*[@data-layar]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $layar);
        $this->assertFalse($layar->hasAttribute('data-latar'));
        $this->assertSame('16:9', $layar->getAttribute('data-rasio'));

        // Rasio slide (K296 butir 5): pilihan Pengaturan > Videotron, `?rasio=` menimpanya.
        $halaman = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/videotron'));
        $this->assertSame(array_keys(PapanVideotron::RASIO), array_map(static fn (DOMElement $e): string => $e->getAttribute('value'), iterator_to_array($halaman->query('//*[@data-rasio-videotron]//input[@name="rasio"]'))));
        $this->assertSame(1, $halaman->query('//input[@name="rasio"][@value="16:9"][@checked]')->length);
        $this->assertSame(0, $halaman->query('//input[@name="latar_bawaan"]')->length, 'Pilihan latar bawaan lama (kuas, Three.js, polos) sudah dihapus.');
        $this->assertSame(0, $halaman->query('//input[@name="sebutan_seri"]')->length, 'Pilihan Heat atau Seri sudah dihapus (F13-11).');

        $this->kirimSebagaiAdmin('admin/pengaturan/videotron', ['tampil' => '1', 'lama' => '12', 'isi' => ['hasil'], 'rasio' => '4:3']);
        $this->assertSame('4:3', PapanVideotron::rasio());
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/videotron'))->query('//input[@name="rasio"][@value="4:3"][@checked]')->length);

        foreach (['layar/putar' => '4:3', 'layar/putar?rasio=9:16' => '9:16', 'layar/putar?rasio=penuh' => 'penuh', 'layar/putar?rasio=salah' => '4:3'] as $alamat => $rasio) {
            $layar = $this->xpathDari($this->get($alamat))->query('//*[@data-layar]')->item(0);
            $this->assertInstanceOf(DOMElement::class, $layar);
            $this->assertSame($rasio, $layar->getAttribute('data-rasio'), $alamat);
        }

        // Rasio yang tidak dikenal (kiriman atau isi tersimpan) menjadi 16:9.
        $this->kirimSebagaiAdmin('admin/pengaturan/videotron', ['tampil' => '1', 'lama' => '12', 'isi' => ['hasil'], 'rasio' => '5:4']);
        $this->assertSame('16:9', (string) setting('Videotron.rasio'));
        setting('Videotron.rasio', 'lama');
        $this->assertSame('16:9', PapanVideotron::rasio());

        // Bukan gambar ditolak, pengaturan tidak berubah.
        $this->siapkanBerkas('latar', 'latar.pdf', self::isiPdf());
        $salah = $this->kirimSebagaiAdmin('admin/pengaturan/videotron', ['tampil' => '1', 'lama' => '12', 'isi' => ['hasil']]);
        $this->assertIsianSalahDitampilkanUlang($salah, ['latar']);
        $this->assertSame('', (string) setting('Videotron.latar'));

        $this->siapkanBerkas('latar', 'latar.png', self::isiPng());
        $simpan = $this->kirimSebagaiAdmin('admin/pengaturan/videotron', ['tampil' => '1', 'lama' => '12', 'isi' => ['hasil']]);
        $this->assertBerhasilDialihkan($simpan, 'admin/pengaturan/videotron');
        $jalur = (string) setting('Videotron.latar');
        $this->assertStringStartsWith('unggahan/videotron/', $jalur);
        $this->assertFileExists($this->jalurUnggahan($jalur));

        // Semua tampilan memakai latar unggahan menggantikan gradien bawaan.
        foreach (['layar/putar', 'layar/nomor/' . $this->idInduk['lari60putra']] as $alamat) {
            $layar = $this->xpathDari($this->get($alamat))->query('//*[@data-layar]')->item(0);
            $this->assertInstanceOf(DOMElement::class, $layar);
            $this->assertSame(base_url($jalur), $layar->getAttribute('data-latar'), $alamat);
        }

        $halaman = $this->bukaSebagaiAdmin('admin/pengaturan/videotron');
        $this->assertSame(1, $this->xpathDari($halaman)->query('//*[@data-latar-videotron]//img[@src="' . base_url($jalur) . '"]')->length);

        // Hapus: berkas dibuang dan kembali ke latar bawaan.
        service('superglobals')->setFilesArray([]);
        $this->kirimSebagaiAdmin('admin/pengaturan/videotron', ['tampil' => '1', 'lama' => '12', 'isi' => ['hasil'], 'hapus_latar' => '1']);
        $this->assertSame('', (string) setting('Videotron.latar'));
        $this->assertFileDoesNotExist($this->jalurUnggahan($jalur));
        $this->assertNull(PapanVideotron::latar());
    }

    public function testLogoAcaraDiKepalaLayar(): void
    {
        setting('Videotron.tampil', true);

        // Logo unggahan admin di kiri atas slide (K296).
        $jalur = 'unggahan/halaman-depan/' . str_repeat('f', 32) . '.png';
        mkdir(dirname($this->jalurUnggahan($jalur)), 0777, true);
        file_put_contents($this->jalurUnggahan($jalur), self::isiPng());
        setting('HalamanDepan.logo_persegi', $jalur);

        $layar = $this->xpathDari($this->get('layar/putar'))->query('//*[@data-layar]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $layar);
        $this->assertSame(base_url($jalur), $layar->getAttribute('data-logo'));
    }

    /**
     * Paket Internasional (F15-13): daftar `/layar`, tampilan tetap, dan papan
     * putar memakai Boys, AG, Preliminaries, Finals, dan label kolom COMP,
     * Team, Rank; paket Indonesia sama dengan teks lama.
     */
    public function testIstilahPaketInternasionalDanIndonesia(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);
        $this->isiHasil($babak['penyisihan']);
        $this->isiHasil($babak['final']);
        (new HasilLomba())->terbitkan($babak['nomor'], true);

        Istilah::pakaiPaket('internasional');
        service('cache')->clean();

        // Daftar: judul acara, tautan heat, judul bagian.
        $halaman = $this->get('layar');
        $halaman->assertSee('Age Group dan nomor lomba');
        $halaman->assertSee('Klasemen overall champion');
        $x     = $this->xpathDari($halaman);
        $acara = $x->query('//*[@data-acara-layar="' . $babak['penyisihan'] . '"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $acara);
        $this->assertStringContainsString('Lari 60 m Boys · AG 10 · Preliminaries', $acara->textContent);
        $this->assertSame('Heat 2', $this->tautanGrup($x, $babak['penyisihan'], 'atlet')[1][0]);
        $this->assertSame(1, $x->query('//*[@data-kelompok-umur-layar="' . $this->idInduk['ku10'] . '"]//h3[contains(., "AG 10")]')->length);

        // Tampilan tetap: kepala, panel, dan label kode untuk layar.js.
        $data = $this->dataTampilan('hasil/' . $babak['penyisihan'] . '/2/1');
        $this->assertSame(['judul' => 'Lari 60 m Boys', 'ku' => 'AG 10', 'sub' => 'Preliminaries · Heat 2'], $data['kepala']);
        $this->assertSame(['Lari 60 m Boys', 'AG 10', 'Preliminaries · Heat 2'], [$data['hasil'][0]['nomor'], $data['hasil'][0]['kelompok_umur'], $data['hasil'][0]['babak']]);
        // Judul slide gaya panitia (K296): satu baris tanpa heat, kategori sesudah tanda pisah.
        $this->assertSame('Hasil Lari 60 m - Boys AG 10 Preliminaries', $data['judul_slide']);
        $this->assertSame('Hasil Lari 60 m - Boys AG 10 Preliminaries', $data['hasil'][0]['judul_slide']);
        $this->assertSame('Daftar atlet Lari 60 m - Boys AG 10 Preliminaries', $this->dataTampilan('atlet/' . $babak['penyisihan'] . '/2/1')['judul_slide']);
        // Slide tanpa baris judul kolom (F17-33, K359): istilah hanya label kode keterangan.
        $this->assertSame(['kode'], array_keys($data['istilah']));
        $this->assertSame('DNS', $data['istilah']['kode']['DNS']);
        $this->assertSame('Finals', $this->dataTampilan('nomor/' . $babak['nomor'])['hasil'][0]['babak']);
        $this->assertStringStartsWith('Klasemen overall champion', $this->dataTampilan('klasemen/TIDAKADA')['judul']);
        // Nilai tersimpan tetap kode asli; hanya tampilannya yang berganti.
        $this->assertSame(['putra'], array_column($this->db->table('nomor_lomba')->select('kategori')->where('id', $babak['nomor'])->get()->getResultArray(), 'kategori'));

        // Papan putar: hasil terbaru dan klasemen ikut istilah.
        $putar = json_decode($this->get('layar/data')->getJSON(), true);
        $this->assertSame(['Lari 60 m Boys', 'AG 10', 'Finals'], [$putar['hasil'][0]['nomor'], $putar['hasil'][0]['kelompok_umur'], $putar['hasil'][0]['babak']]);
        $this->assertSame('Hasil Lari 60 m - Boys AG 10 Finals', $putar['hasil'][0]['judul_slide']);
        $this->assertSame(['kode'], array_keys($putar['istilah']));
        $this->assertStringStartsWith('AG ', $putar['juara_umum'][0]['label']);

        // Paket Indonesia: sama dengan teks lama.
        Istilah::pakaiPaket('indonesia');
        service('cache')->clean();
        $data = $this->dataTampilan('hasil/' . $babak['penyisihan'] . '/2/1');
        $this->assertSame(['judul' => 'Lari 60 m putra', 'ku' => 'KU 10', 'sub' => 'Penyisihan · Heat 2'], $data['kepala']);
        $this->assertSame('Hasil Lari 60 m - Putra KU 10 Penyisihan', $data['judul_slide']);
        $this->assertSame('oranye', $data['latar']);
        $atlet = $this->dataTampilan('atlet/' . $babak['penyisihan'] . '/2/1');
        $this->assertSame(['Daftar atlet Lari 60 m - Putra KU 10 Penyisihan', 'biru'], [$atlet['judul_slide'], $atlet['latar']]);
        $this->assertSame('Hasil Lari 60 m - Putra KU 10 Final', $this->dataTampilan('nomor/' . $babak['nomor'])['judul_slide']);
        // Per kelompok umur: satu babak per tampilan, judulnya judul babak itu.
        $ku = $this->dataTampilan('kelompok-umur/' . $this->idInduk['ku10']);
        $this->assertSame(['Hasil Lari 60 m - Putra KU 10 Final', 'oranye'], [$ku['judul_slide'], $ku['latar']]);
        // Per sesi berlatar biru; judulnya babak yang tampil, atau nama sesi bila kosong.
        $sesi = $this->dataTampilan('sesi/' . self::TANGGAL . '/pagi');
        $this->assertSame(['Hasil Lari 60 m - Putra KU 10 Penyisihan', 'biru'], [$sesi['judul_slide'], $sesi['latar']]);
        $this->assertStringStartsWith('Hasil sesi siang - ', $this->dataTampilan('sesi/' . self::TANGGAL . '/siang')['judul_slide']);
        $klasemen = $this->dataTampilan('klasemen/TIDAKADA');
        $this->assertStringStartsWith('Klasemen juara umum', $klasemen['judul_slide']);
        $this->assertSame('oranye', $klasemen['latar']);
        $this->assertSame(['kode'], array_keys($data['istilah']));
        $this->assertSame('DNS', $data['istilah']['kode']['DNS']);
        $halaman = $this->get('layar');
        $halaman->assertSee('Kelompok umur dan nomor lomba');
        $halaman->assertSee('Klasemen juara umum');
        $this->assertStringContainsString('Lari 60 m putra · KU 10 · Penyisihan', (string) $this->xpathDari($halaman)->query('//*[@data-acara-layar="' . $babak['penyisihan'] . '"]')->item(0)?->textContent);
        $this->assertSame('Final', json_decode($this->get('layar/data')->getJSON(), true)['hasil'][0]['babak']);
    }

    public function testAlamatSalah404(): void
    {
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);

        foreach ([
            'layar/seri/999999/1', 'layar/seri/abc/1', 'layar/seri/' . $babak['penyisihan'] . '/0',
            'layar/sesi/2026-13-40/pagi', 'layar/sesi/' . self::TANGGAL . '/malam', 'layar/data/sesi/kemarin/pagi',
            'layar/nomor/999999', 'layar/kelompok-umur/999999', 'layar/klasemen/' . str_repeat('a', 41), 'layar/lain/1',
            'layar/atlet/' . $babak['penyisihan'] . '/1/0', 'layar/atlet/' . $babak['penyisihan'] . '/gabungan/1', 'layar/hasil/' . $babak['penyisihan'] . '/semua/1',
            'layar/hasil/999999/gabungan/1', 'layar/data/atlet/' . $babak['penyisihan'] . '/1/abc', 'layar/nomor/' . $babak['nomor'] . '/1000',
        ] as $alamat) {
            $this->assert404($alamat);
        }
    }

    /**
     * Enam atlet Lari 60 m putra KU 10: Penyisihan pukul 08.30 dibagi dua seri
     * lalu dikunci, Final pukul 15.30 dari semua peserta.
     *
     * @return array{nomor: int, penyisihan: int, final: int}
     */
    public function testBabakSatuHeatTanpaHeat(): void
    {
        // K403: Final dibagi satu heat dan dikunci: judul, slide, dan tautan tanpa "Heat 1".
        $babak = $this->siapkanBabak();
        setting('Videotron.tampil', true);
        $seri = new SeriLintasan();
        $seri->bagiOtomatis($babak['final'], ['jumlah_seri' => 1, 'benih' => 7]);
        $this->assertNull($seri->kunci($babak['final'], true));

        $data = $this->dataTampilan('atlet/' . $babak['final'] . '/1/1');
        $this->assertSame(Istilah::web('final'), $data['kepala']['sub']);
        $this->assertSame(Istilah::web('final'), $data['start'][0]['babak']);
        $this->assertStringNotContainsString(Istilah::web('heat'), $data['judul']);

        $x = $this->xpathDari($this->get('layar'));
        $this->assertSame([['Daftar atlet', 'layar/atlet/' . $babak['final'] . '/1/1']], $this->tautanGrup($x, $babak['final'], 'atlet'));
        $this->assertSame([['Hasil', 'layar/hasil/' . $babak['final'] . '/gabungan/1']], $this->tautanGrup($x, $babak['final'], 'hasil'));

        // Penyisihan dua heat tetap menulis heatnya.
        $this->assertSame(Istilah::web('penyisihan') . ' · ' . Istilah::web('heat') . ' 2', $this->dataTampilan('atlet/' . $babak['penyisihan'] . '/2/1')['kepala']['sub']);
    }

    private function siapkanBabak(): array
    {
        $atlet = [];

        foreach (range(1, 6) as $i) {
            $atlet[] = $this->atletPanel(['nama' => 'Atlet Rekaan ' . $i, 'nisn' => '992200000' . $i, 'nomor_dada' => (string) (100 + $i)]);
        }

        $p = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $hasil      = new HasilLomba();
        $nomor      = $this->idInduk['lari60putra'];
        $penyisihan = $hasil->tambahBabak($nomor, 'Penyisihan', false, 'semua')['id'];
        $final      = $hasil->tambahBabak($nomor, 'Final', true, 'semua')['id'];

        $this->db->table('babak')->where('id', $penyisihan)->update(['tanggal' => self::TANGGAL, 'jam_mulai' => '08:30:00', 'lokasi' => 'Lintasan']);
        $this->db->table('babak')->where('id', $final)->update(['tanggal' => self::TANGGAL, 'jam_mulai' => '15:30:00', 'lokasi' => 'Lintasan']);

        $seri = new SeriLintasan();
        $seri->bagiOtomatis($penyisihan, ['jumlah_seri' => 2, 'benih' => 77]);
        $this->assertNull($seri->kunci($penyisihan, true));

        return ['nomor' => $nomor, 'penyisihan' => $penyisihan, 'final' => $final];
    }

    private function isiHasil(int $babak): void
    {
        $isian = [];
        $urut  = [];

        // Juri mengisi peringkat per seri (K197); sistem menampilkannya apa adanya.
        foreach ($this->db->table('hasil')->where('babak_id', $babak)->orderBy('id')->get()->getResultArray() as $i => $h) {
            $seri          = (int) ($h['seri'] ?? 0);
            $urut[$seri]   = ($urut[$seri] ?? 0) + 1;
            $isian[(int) $h['id']] = ['prestasi' => number_format(9.1 + $i * 0.2, 2, ',', ''), 'keterangan' => '', 'peringkat' => (string) $urut[$seri]];
        }

        $this->assertSame([], (new HasilLomba())->simpanHasil($babak, $isian));
    }

    /**
     * Label lengkap (data K280, tidak berubah) dan alamat tautan satu kelompok
     * (`atlet` atau `hasil`) satu acara di daftar `/layar`.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function tautanGrup(DOMXPath $x, int $babak, string $grup): array
    {
        $tautan = [];

        foreach ($x->query('//*[@data-acara-layar="' . $babak . '"]//*[@data-grup-layar="' . $grup . '"]//*[@data-tautan-layar]') as $e) {
            $a        = $x->query('.//a', $e)->item(0);
            $tautan[] = [$e->getAttribute('data-label-penuh'), $e->getAttribute('data-tautan-layar')];
            $this->assertInstanceOf(DOMElement::class, $a);
            $this->assertSame(['_blank', 'noopener'], [$a->getAttribute('target'), $a->getAttribute('rel')], 'Tampilan dibuka di tab baru.');
        }

        return $tautan;
    }

    /**
     * Label ringkas yang tampil di tombol satu kelompok (K301 butir 3).
     *
     * @return list<string>
     */
    private function labelTampil(DOMXPath $x, int $babak, string $grup): array
    {
        return array_map(static fn (DOMNode $n): string => trim($n->textContent), iterator_to_array($x->query('//*[@data-acara-layar="' . $babak . '"]//*[@data-grup-layar="' . $grup . '"]//*[@data-label-tautan]')));
    }

    /**
     * Pasangan nomor urut dan alamat semua tombol tampilan di daftar `/layar`, urut dokumen.
     *
     * @return list<array{0: int, 1: string}>
     */
    private function nomorDanAlamat(DOMXPath $x): array
    {
        return array_map(static fn (DOMElement $e): array => [(int) $x->query('.//*[@data-nomor-tampilan]', $e)->item(0)?->textContent, $e->getAttribute('data-tautan-layar')], iterator_to_array($x->query('//*[@data-tautan-layar]')));
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTampilan(string $alamat): array
    {
        $jawaban = $this->get('layar/data/' . $alamat);
        $jawaban->assertOK();

        return json_decode($jawaban->getJSON(), true);
    }

    private function assert404(string $alamat): void
    {
        try {
            $jawaban = $this->get($alamat);
            $jawaban->assertStatus(404);
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }
}
