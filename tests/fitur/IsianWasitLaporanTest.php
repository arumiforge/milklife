<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\PaketPendaftaran;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Isian untuk laporan (F15-14, K274 butir 3): angin per heat (nomor waktu
 * Heat dan lintasan), angin tiap lompatan (Lompat Jauh), dan Lompat Tinggi
 * (kepala kolom ketinggian dan kotak O/X per percobaan, best dan peringkat
 * hitung mundur, K377) di Isian wasit, tampil di halaman hasil admin, dan ikut paket
 * pindah server. Nama dan NISN karangan.
 *
 * @internal
 */
final class IsianWasitLaporanTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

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

    public function testAnginPerHeatTersimpanTanpaMengubahHeatLain(): void
    {
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->update(['cara_start' => 'lintasan']);
        $babak = $this->babak(4, 2);

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(2, $x->query('//form[@data-form-seri]//input[@name="angin"][@data-angin-seri]')->length);

        $baris = array_values($this->baris($babak, 1));
        $jawab = $this->simpan($babak, 1, [$baris[0]['id'] => ['peringkat' => '1', 'prestasi' => '9,80', 'versi' => '0']], '1,2');
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame('Heat 1 tersimpan. 1 baris berubah. Angin +1.2.', $jawab['pesan']);
        $this->assertSame('+1.2', $jawab['angin']);

        // Heat lain: hanya angin yang berubah.
        $jawab = $this->simpan($babak, 2, [], 'nwi');
        $this->assertSame(['tersimpan', 'Heat 2 tersimpan. Angin NWI.'], [$jawab['status'], $jawab['pesan']]);
        $this->assertSame([1 => '+1.2', 2 => 'NWI'], (new HasilLomba())->babak($babak)['angin_seri']);

        // Angin salah: tidak ada yang tersimpan.
        $jawab = $this->simpan($babak, 1, [$baris[1]['id'] => ['peringkat' => '2', 'prestasi' => '9,90', 'versi' => '0']], 'kencang');
        $this->assertSame('galat', $jawab['status']);
        $this->assertStringContainsString('Angin "kencang" belum benar', $jawab['pesan']);
        $this->assertNull($this->baris($babak, 1)[$baris[1]['id']]['prestasi']);

        // Dikosongkan; tampil di halaman hasil admin selama terisi.
        $this->assertStringContainsString('angin NWI', (string) $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak)->getBody());
        $jawab = $this->simpan($babak, 2, [], '');
        $this->assertSame('Heat 2 tersimpan. Angin dikosongkan.', $jawab['pesan']);
        $this->assertSame([1 => '+1.2'], (new HasilLomba())->babak($babak)['angin_seri']);
    }

    public function testStartBersamaTanpaAnginHeat(): void
    {
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putra'])->update(['cara_start' => 'bersama']);
        $babak = $this->babak(2, 1);

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(0, $x->query('//input[@name="angin"]')->length);

        // Angin yang tetap dikirim diabaikan.
        $baris = array_values($this->baris($babak, 1));
        $this->assertSame('tersimpan', $this->simpan($babak, 1, [$baris[0]['id'] => ['peringkat' => '1', 'prestasi' => '9,80', 'versi' => '0']], '+1,0')['status']);
        $this->assertSame([], (new HasilLomba())->babak($babak)['angin_seri']);
    }

    public function testAnginTiapLompatanLompatJauh(): void
    {
        $babak = $this->babakLapangan('Lompat Jauh');
        [$a] = array_values($this->baris($babak, 1));

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(6, $x->query('//li[@data-kartu-wasit]//input[@data-isian-wasit="angin"]')->length);

        $jawab = $this->simpan($babak, 1, [$a['id'] => ['peringkat' => '1', 'percobaan' => ['5,10', 'X', '5,20'], 'angin' => ['0,4', '', '-0,7'], 'versi' => '0']]);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame(['+0.4', '', '-0.7'], $jawab['baris'][$a['id']]['angin']);
        $this->assertSame(['["+0.4",null,"-0.7"]', '520'], [$this->baris($babak, 1)[$a['id']]['angin_percobaan'], (string) $this->baris($babak, 1)[$a['id']]['prestasi']]);

        $galat = $this->simpan($babak, 1, [$a['id'] => ['peringkat' => '1', 'percobaan' => ['5,10', 'X', '5,20'], 'angin' => ['3,45'], 'versi' => '1']]);
        $this->assertSame('galat', $galat['status']);
        $this->assertStringContainsString('Angin percobaan 1', $galat['pesan']);

        $this->assertStringContainsString('Angin: +0.4 / – / -0.7', html_entity_decode((string) $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak)->getBody()));

        // Halaman hasil tidak mengirim angin: angin tersimpan tetap.
        (new HasilLomba())->simpanHasil($babak, [$a['id'] => ['peringkat' => '2']]);
        $this->assertSame('["+0.4",null,"-0.7"]', $this->baris($babak, 1)[$a['id']]['angin_percobaan']);
    }

    public function testLompatTinggiKepalaKolomDanKotakOx(): void
    {
        $babak = $this->babakLapangan('Lompat Tinggi');
        [$a, $b] = array_values($this->baris($babak, 1));

        // K377: 8 kolom ketinggian (bawaan) berupa kotak sentimeter, 3 kotak O/X tiap ketinggian, tanpa kotak prestasi.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(8, $x->query('//form[@data-form-seri]//input[@data-kepala-tinggi][@name="ketinggian_babak[]"]')->length);
        $this->assertSame(2 * 8 * 3, $x->query('//li[@data-kartu-wasit]//input[@data-sel-tinggi]')->length);
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//input[@data-percobaan]')->length);
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[prestasi]")]')->length);
        $this->assertSame(0, $x->query('//section[@id="ketinggian"]')->length);

        // Ketinggian dan tanda tersimpan sekaligus; prestasi isian diabaikan, best dan peringkat hitung mundur.
        $kepala = ['110', '115', '120', '', '', '', '', ''];
        $jawab  = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '', 'prestasi' => '9,99', 'ketinggian_sel' => [['○', '', ''], ['x', 'O', ''], ['X', 'X', 'X']], 'keterangan' => '', 'versi' => '0'],
            $b['id'] => ['peringkat' => '', 'ketinggian_sel' => [['X', 'O', ''], ['', '', ''], ['O', '', '']], 'keterangan' => '', 'versi' => '0'],
        ], null, $kepala);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame([110, 115, 120], $jawab['ketinggian']);
        $this->assertSame([110, 115, 120], (new HasilLomba())->babak($babak)['ketinggian']);
        $this->assertSame(['110' => 'O', '115' => 'XO', '120' => 'XXX'], $jawab['baris'][$a['id']]['ketinggian']);
        $this->assertSame(['2', 'Terbaik 1,15'], [$jawab['baris'][$a['id']]['peringkat'], $jawab['baris'][$a['id']]['ringkasan']]);
        $this->assertSame('1', $jawab['baris'][$b['id']]['peringkat']);
        $tersimpan = $this->baris($babak, 1);
        $this->assertSame(['{"110":"O","115":"XO","120":"XXX"}', '115', '2'], [$tersimpan[$a['id']]['ketinggian'], (string) $tersimpan[$a['id']]['prestasi'], (string) $tersimpan[$a['id']]['peringkat']]);
        $this->assertSame(['{"110":"XO","120":"O"}', '120', '1'], [$tersimpan[$b['id']]['ketinggian'], (string) $tersimpan[$b['id']]['prestasi'], (string) $tersimpan[$b['id']]['peringkat']]);

        // Kotak tersimpan tampil lagi sebagai ○ dan ✕ di kolomnya.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame('115', $x->query('//input[@data-kepala-tinggi="1"]')->item(0)?->getAttribute('value'));
        $this->assertSame(['✕', '○', ''], array_map(fn (int $k): string => (string) $x->query('//input[@id="w-' . $a['id'] . '-t1-' . $k . '"]')->item(0)?->getAttribute('value'), [0, 1, 2]));
        $this->assertSame('1,15', trim((string) $x->query('//li[@id="kartu-' . $a['id'] . '"]//*[@data-terbaik]')->item(0)?->textContent));

        // Peringkat isian wasit tetap (K299); yang kosong diisi hitung mundur.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '1', 'ketinggian_sel' => [['O'], ['X', 'O'], ['X', 'X', 'X']], 'keterangan' => '', 'versi' => (string) $tersimpan[$a['id']]['versi']],
            $b['id'] => ['peringkat' => '', 'ketinggian_sel' => [['X', 'O'], [], ['O']], 'keterangan' => '', 'versi' => (string) $tersimpan[$b['id']]['versi']],
        ], null, $kepala);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame(['1', '1'], [$jawab['baris'][$a['id']]['peringkat'], $jawab['baris'][$b['id']]['peringkat']]);
        $this->assertNotNull($jawab['peringatan']);

        // Gagal semua tanpa berhasil: NM, tanpa prestasi dan peringkat.
        $tersimpan = $this->baris($babak, 1);
        $jawab     = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '', 'ketinggian_sel' => [['X', 'X', 'X']], 'keterangan' => '', 'versi' => (string) $tersimpan[$a['id']]['versi']],
        ], null, $kepala);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $baru = $this->baris($babak, 1)[$a['id']];
        $this->assertSame(['NM', null, null], [$baru['keterangan'], $baru['prestasi'], $baru['peringkat']]);

        // Kotak di kolom tanpa ketinggian, kepala tidak naik, dan O bukan terakhir ditolak; tidak ada yang tersimpan.
        $versi = (string) $baru['versi'];
        $galat = $this->simpan($babak, 1, [$a['id'] => ['ketinggian_sel' => [3 => ['O']], 'versi' => $versi]], null, $kepala);
        $this->assertSame('galat', $galat['status']);
        $this->assertStringContainsString('Kolom ketinggian 4 belum ada tingginya', $galat['pesan']);
        $galat = $this->simpan($babak, 1, [$a['id'] => ['ketinggian_sel' => [['O']], 'versi' => $versi]], null, ['120', '110']);
        $this->assertStringContainsString('naik dari kiri ke kanan', $galat['pesan']);
        $galat = $this->simpan($babak, 1, [$a['id'] => ['ketinggian_sel' => [['O', 'X']], 'versi' => $versi]], null, $kepala);
        $this->assertStringContainsString('Tinggi 110 cm: Sesudah O', $galat['pesan']);
        $this->assertSame([110, 115, 120], (new HasilLomba())->babak($babak)['ketinggian']);

        // Ketinggian yang dipakai baris lain (tidak ikut dikirim) tidak boleh hilang dari kepala kolom.
        $galat = $this->simpan($babak, 1, [$a['id'] => ['ketinggian_sel' => [['O']], 'versi' => $versi]], null, ['110', '115']);
        $this->assertStringContainsString('Tinggi 120 cm sudah punya isian O/X', $galat['pesan']);
        $this->assertSame([110, 115, 120], (new HasilLomba())->babak($babak)['ketinggian']);

        // Ketinggian baru di kolom kosong ikut tersimpan.
        $jawab = $this->simpan($babak, 1, [$a['id'] => ['peringkat' => '', 'ketinggian_sel' => [['O'], ['O'], ['X', 'O'], ['X', 'X', 'X']], 'keterangan' => '', 'versi' => $versi]], null, ['110', '115', '120', '125']);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame([110, 115, 120, 125], (new HasilLomba())->babak($babak)['ketinggian']);
        $baru = $this->baris($babak, 1)[$a['id']];
        $this->assertSame([null, '120'], [$baru['keterangan'], (string) $baru['prestasi']]);
        $this->assertStringContainsString('Ketinggian: 1,10 O · 1,15 O · 1,20 XO · 1,25 XXX', html_entity_decode((string) $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak)->getBody()));

        // Prestasi lama tanpa tanda tetap bila kotaknya kosong.
        $this->db->table('hasil')->where('id', $b['id'])->update(['ketinggian' => null, 'prestasi' => 118]);
        $jawab = $this->simpan($babak, 1, [$b['id'] => ['peringkat' => '', 'ketinggian_sel' => [[], [], [], []], 'keterangan' => '', 'versi' => (string) $this->baris($babak, 1)[$b['id']]['versi']]], null, ['110', '115', '120', '125']);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame('118', (string) $this->baris($babak, 1)[$b['id']]['prestasi']);

        // Tanda lama (teks, kunci sentimeter) masih dibaca; prestasi = best.
        $this->assertSame([], (new HasilLomba())->simpanHasil($babak, [$b['id'] => ['ketinggian' => ['110' => 'xo', '115' => '-', '120' => 'XXX'], 'keterangan' => '']]));
        $this->assertSame(['{"110":"XO","115":"P","120":"XXX"}', '110'], [$this->baris($babak, 1)[$b['id']]['ketinggian'], (string) $this->baris($babak, 1)[$b['id']]['prestasi']]);

        // Alamat daftar ketinggian lama tetap bekerja; hanya untuk Lompat Tinggi.
        $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak . '/ketinggian', ['ketinggian' => '1,10 1,15 1,20 1,25 1,30'], UjiHalaman::SESI_WASIT)->assertRedirect();
        $this->assertSame([110, 115, 120, 125, 130], (new HasilLomba())->babak($babak)['ketinggian']);
        $lari = $this->babak(2, 1);
        $this->kirimSebagaiAdmin('admin/wasit/babak/' . $lari . '/ketinggian', ['ketinggian' => '1,10'], UjiHalaman::SESI_WASIT)->assertRedirect();
        $this->assertSame([], (new HasilLomba())->babak($lari)['ketinggian']);
    }

    public function testLompatTinggiTandingUlangTigaBesar(): void
    {
        // K400: prestasi sama di peringkat 1–3 diputus urutan tanding ulang (1 = terbaik).
        $babak     = $this->babakLapangan('Lompat Tinggi', 3);
        [$a, $b, $c] = array_values($this->baris($babak, 1));
        $kepala    = ['110', '115', '120', '', '', '', '', ''];
        $sama      = [['O'], ['O'], ['X', 'X', 'X']];
        $jawab     = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '', 'ketinggian_sel' => $sama, 'keterangan' => '', 'versi' => '0'],
            $b['id'] => ['peringkat' => '', 'ketinggian_sel' => $sama, 'keterangan' => '', 'versi' => '0'],
            $c['id'] => ['peringkat' => '', 'ketinggian_sel' => [['O'], ['X', 'X', 'X']], 'keterangan' => '', 'versi' => '0'],
        ], null, $kepala);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame(['1', '1', '3'], [$jawab['baris'][$a['id']]['peringkat'], $jawab['baris'][$b['id']]['peringkat'], $jawab['baris'][$c['id']]['peringkat']]);

        // Kolom Tanding ulang tampil; hanya dua kartu yang sama yang bisa mengisi.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(0, $x->query('//*[@data-sel-tanding-ulang][@hidden]')->length);
        $this->assertSame(1, $x->query('//*[@data-kolom-judul="tanding_ulang"][.="Tanding ulang"]')->length);
        $this->assertSame(0, $x->query('//input[@id="w-' . $a['id'] . '-tanding_ulang"][@readonly]')->length);
        $this->assertSame(0, $x->query('//input[@id="w-' . $b['id'] . '-tanding_ulang"][@readonly]')->length);
        $this->assertSame(1, $x->query('//input[@id="w-' . $c['id'] . '-tanding_ulang"][@readonly]')->length);

        // Tanding ulang diisi: peringkat yang sama ditulis ulang walau kotak peringkatnya terkirim 1 dan 1.
        $versi = fn (int $id): string => (string) $this->baris($babak, 1)[$id]['versi'];
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '1', 'tanding_ulang' => '2', 'ketinggian_sel' => $sama, 'keterangan' => '', 'versi' => $versi($a['id'])],
            $b['id'] => ['peringkat' => '1', 'tanding_ulang' => '1', 'ketinggian_sel' => $sama, 'keterangan' => '', 'versi' => $versi($b['id'])],
            $c['id'] => ['peringkat' => '3', 'tanding_ulang' => '', 'ketinggian_sel' => [['O'], ['X', 'X', 'X']], 'keterangan' => '', 'versi' => $versi($c['id'])],
        ], null, $kepala);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame(['2', '1', '3'], [$jawab['baris'][$a['id']]['peringkat'], $jawab['baris'][$b['id']]['peringkat'], $jawab['baris'][$c['id']]['peringkat']]);
        $this->assertSame(['2', '1'], [$jawab['baris'][$a['id']]['tanding_ulang'], $jawab['baris'][$b['id']]['tanding_ulang']]);
        $this->assertNull($jawab['peringatan']);
        $tersimpan = $this->baris($babak, 1);
        $this->assertSame(['2', '1', null], [(string) $tersimpan[$a['id']]['tanding_ulang'], (string) $tersimpan[$b['id']]['tanding_ulang'], $tersimpan[$c['id']]['tanding_ulang']]);

        // Halaman hasil admin menampilkan kotak tanding ulang yang terisi.
        $admin = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak));
        $this->assertSame('2', $admin->query('//input[@name="hasil[' . $a['id'] . '][tanding_ulang]"]')->item(0)?->getAttribute('value'));
        $this->assertSame(0, $admin->query('//input[@name="hasil[' . $c['id'] . '][tanding_ulang]"]')->length);

        // Isian selain 1–9 ditolak.
        $galat = $this->simpan($babak, 1, [$a['id'] => ['tanding_ulang' => 'x', 'ketinggian_sel' => $sama, 'keterangan' => '', 'versi' => $versi($a['id'])]], null, $kepala);
        $this->assertSame('galat', $galat['status']);
        $this->assertStringContainsString('Tanding ulang "x" belum benar', $galat['pesan']);

        // Tidak sama lagi: tanding ulang dikosongkan sendiri, peringkat dari hitung mundur.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '', 'tanding_ulang' => '2', 'ketinggian_sel' => [['O'], ['O'], ['O']], 'keterangan' => '', 'versi' => $versi($a['id'])],
            $b['id'] => ['peringkat' => '', 'tanding_ulang' => '1', 'ketinggian_sel' => $sama, 'keterangan' => '', 'versi' => $versi($b['id'])],
        ], null, $kepala);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $tersimpan = $this->baris($babak, 1);
        $this->assertSame([null, null], [$tersimpan[$a['id']]['tanding_ulang'], $tersimpan[$b['id']]['tanding_ulang']]);
        $this->assertSame(['1', '2', '3'], [(string) $tersimpan[$a['id']]['peringkat'], (string) $tersimpan[$b['id']]['peringkat'], (string) $tersimpan[$c['id']]['peringkat']]);

        // Tanpa prestasi sama di 3 besar: kolom tersembunyi.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame($x->query('//*[@data-sel-tanding-ulang]')->length, $x->query('//*[@data-sel-tanding-ulang][@hidden]')->length);
    }

    public function testLompatTinggiMengikutiFormatNomor(): void
    {
        // K377: banyak ketinggian dan percobaan tiap ketinggian dari Pengaturan nomor.
        $babak = $this->babakLapangan('Lompat Tinggi');
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['jumlah_ketinggian' => 5, 'percobaan_ketinggian' => 2]);
        [$a] = array_values($this->baris($babak, 1));

        // Formulir nomor: bagian Format Lompat Tinggi tampil, bagian percobaan lompat/lempar tidak.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $this->idInduk['turbo'] . '/ubah'));
        $this->assertSame(1, $x->query('//fieldset[@id="bagian-lompat-tinggi"][not(@hidden)]')->length);
        $this->assertSame(1, $x->query('//fieldset[@id="bagian-percobaan"][@hidden]')->length);
        $this->assertSame(['5', '2'], [$x->query('//input[@id="jumlah_ketinggian"]')->item(0)?->getAttribute('value'), $x->query('//input[@id="percobaan_ketinggian"]')->item(0)?->getAttribute('value')]);

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(5, $x->query('//input[@data-kepala-tinggi]')->length);
        $this->assertSame(2 * 5 * 2, $x->query('//li[@data-kartu-wasit]//input[@data-sel-tinggi]')->length);

        // Dua kali gagal sudah tersisih (NM); tiga percobaan di satu ketinggian ditolak.
        $jawab = $this->simpan($babak, 1, [$a['id'] => ['peringkat' => '', 'ketinggian_sel' => [['X', 'X']], 'keterangan' => '', 'versi' => '0']], null, ['100']);
        $this->assertSame('tersimpan', $jawab['status'], (string) ($jawab['pesan'] ?? ''));
        $this->assertSame('NM', $this->baris($babak, 1)[$a['id']]['keterangan']);
        $galat = $this->simpan($babak, 1, [$a['id'] => ['ketinggian_sel' => [['X', 'X', 'O']], 'versi' => (string) $this->baris($babak, 1)[$a['id']]['versi']]], null, ['100']);
        $this->assertSame('galat', $galat['status']);
        $this->assertStringContainsString('Paling banyak 2 percobaan', $galat['pesan']);
    }

    public function testPaketPendaftaranMembawaIsianLaporan(): void
    {
        $babak = $this->babakLapangan('Lompat Tinggi');
        [$a] = array_values($this->baris($babak, 1));
        $this->db->table('babak')->where('id', $babak)->update(['ketinggian' => '[110,115]', 'angin_seri' => '{"1":"+1.2"}']);
        $this->db->table('hasil')->where('id', $a['id'])->update(['ketinggian' => '{"110":"O","115":"XXX"}', 'angin_percobaan' => '["+0.4"]', 'prestasi' => 110]);

        $zip = tempnam(sys_get_temp_dir(), 'milklife-paket-') . '.zip';

        try {
            // Format Lompat Tinggi nomor (K377) ikut paket.
            $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['jumlah_ketinggian' => 6, 'percobaan_ketinggian' => 2]);
            (new PaketPendaftaran())->ekspor($zip);

            foreach (['hasil', 'babak', 'atlet_nomor', 'atlet', 'penanggung_jawab', 'pendaftaran'] as $tabel) {
                $this->db->table($tabel)->where('id >', 0)->delete();
            }
            $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['jumlah_ketinggian' => null, 'percobaan_ketinggian' => null]);

            (new PaketPendaftaran())->impor($zip);
        } finally {
            @unlink($zip);
        }

        $baru = $this->db->table('babak')->get()->getRowArray();
        $this->assertSame(['[110,115]', '{"1":"+1.2"}'], [$baru['ketinggian'], $baru['angin_seri']]);
        $hasil = $this->db->table('hasil')->where('prestasi', 110)->get()->getRowArray();
        $this->assertSame(['{"110":"O","115":"XXX"}', '["+0.4"]'], [$hasil['ketinggian'], $hasil['angin_percobaan']]);
        $nomor = (new HasilLomba())->nomor($this->idInduk['turbo']);
        $this->assertSame([6, 2], [$nomor['jumlah_ketinggian'], $nomor['percobaan_ketinggian']]);
    }

    // ---------- Pembantu ----------

    /**
     * Babak Final Lari 60 m putra dengan `$jumlah` atlet Lunas, dibagi ke `$seri` heat.
     */
    private function babak(int $jumlah, int $seri, string $nomor = 'lari60putra'): int
    {
        $atlet = array_map(fn (): array => $this->atletPanel(['nomor' => [$nomor]]), range(1, $jumlah));
        $p     = $this->buatPendaftaranPanel(['atlet' => $atlet]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        $id = (new HasilLomba())->tambahBabak($this->idInduk[$nomor], 'Final', true, 'semua')['id'];
        (new SeriLintasan())->bagiOtomatis($id, ['jumlah_seri' => $seri]);

        return $id;
    }

    /**
     * Babak lapangan (bawaan dua atlet) dengan nomor contoh yang diganti nama dan dijadikan nomor jarak 3 percobaan.
     */
    private function babakLapangan(string $nama, int $jumlah = 2): int
    {
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['nama' => $nama, 'jenis_hasil' => JenisHasil::JARAK, 'cara_start' => 'lapangan', 'jumlah_percobaan' => 3]);

        return $this->babak($jumlah, 1, 'turbo');
    }

    /**
     * Baris hasil satu seri, urut id.
     *
     * @return array<int, array<string, mixed>> id => baris
     */
    private function baris(int $babak, int $seri): array
    {
        $hasil = [];

        foreach ($this->db->table('hasil')->where('babak_id', $babak)->where('seri', $seri)->orderBy('id')->get()->getResultArray() as $h) {
            $hasil[(int) $h['id']] = ['id' => (int) $h['id']] + $h;
        }

        return $hasil;
    }

    /**
     * Simpan satu heat sebagai wasit seperti `admin-wasit.js`.
     *
     * @param array<int, array<string, mixed>> $isian
     * @param list<string>|null                $ketinggian kepala kolom Lompat Tinggi (K377)
     *
     * @return array<string, mixed>
     */
    private function simpan(int $babak, int $seri, array $isian, ?string $angin = null, ?array $ketinggian = null): array
    {
        $kiriman = ['seri' => (string) $seri, 'hasil' => $isian] + ($angin === null ? [] : ['angin' => $angin]) + ($ketinggian === null ? [] : ['ketinggian_babak' => $ketinggian]);
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $jawaban = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, $kiriman, UjiHalaman::SESI_WASIT);
        $this->withHeaders([]);
        $jawaban->assertStatus(200);

        return (array) json_decode((string) $jawaban->getJSON(), true);
    }
}
