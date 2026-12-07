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
 * (daftar ketinggian per babak, tanda O/X/P per atlet, prestasi tetap diisi
 * wasit) di Isian wasit, tampil di halaman hasil admin, dan ikut paket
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

    public function testLompatTinggiKetinggianDanTandaOxp(): void
    {
        $babak = $this->babakLapangan('Lompat Tinggi');
        [$a, $b] = array_values($this->baris($babak, 1));

        // Belum ada daftar ketinggian: kartu meminta daftar dulu, tanpa kotak percobaan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(1, $x->query('//section[@id="ketinggian"]//form[@action="' . site_url('admin/wasit/babak/' . $babak . '/ketinggian') . '"]')->length);
        $this->assertSame(0, $x->query('//li[@data-kartu-wasit]//input[@data-percobaan]')->length);
        $this->assertSame(2, $x->query('//li[@data-kartu-wasit]//input[contains(@name, "[prestasi]")]')->length);

        $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak . '/ketinggian', ['ketinggian' => '1,20 1,10 115'], UjiHalaman::SESI_WASIT)->assertRedirect();
        $this->assertSame([110, 115, 120], (new HasilLomba())->babak($babak)['ketinggian']);

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak, UjiHalaman::SESI_WASIT));
        $this->assertSame(6, $x->query('//li[@data-kartu-wasit]//input[@data-isian-wasit="ketinggian"]')->length);
        $this->assertSame('1,10 1,15 1,20', $x->query('//input[@id="isian-ketinggian"]')->item(0)?->getAttribute('value'));

        // Prestasi diisi wasit apa adanya; tanda hanya disimpan.
        $jawab = $this->simpan($babak, 1, [
            $a['id'] => ['peringkat' => '1', 'prestasi' => '1,15', 'ketinggian' => ['110' => 'o', '115' => 'xo', '120' => 'xxx'], 'keterangan' => '', 'versi' => '0'],
            $b['id'] => ['peringkat' => '2', 'prestasi' => '1,10', 'ketinggian' => ['110' => 'XXO', '115' => '-'], 'keterangan' => '', 'versi' => '0'],
        ]);
        $this->assertSame('tersimpan', $jawab['status']);
        $this->assertSame(['110' => 'O', '115' => 'XO', '120' => 'XXX'], $jawab['baris'][$a['id']]['ketinggian']);
        $tersimpan = $this->baris($babak, 1);
        $this->assertSame(['{"110":"O","115":"XO","120":"XXX"}', '115'], [$tersimpan[$a['id']]['ketinggian'], (string) $tersimpan[$a['id']]['prestasi']]);
        $this->assertSame('{"110":"XXO","115":"P"}', $tersimpan[$b['id']]['ketinggian']);

        $galat = $this->simpan($babak, 1, [$a['id'] => ['peringkat' => '1', 'prestasi' => '1,15', 'ketinggian' => ['110' => 'OK'], 'versi' => '1']]);
        $this->assertSame('galat', $galat['status']);
        $this->assertStringContainsString('Tinggi 1,10 m', $galat['pesan']);

        $this->assertStringContainsString('Ketinggian: 1,10 O · 1,15 XO · 1,20 XXX', html_entity_decode((string) $this->bukaSebagaiAdmin('admin/hasil/babak/' . $babak)->getBody()));

        // Ketinggian yang sudah punya tanda tidak bisa dihapus dari daftar; yang lain boleh ditambah.
        $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak . '/ketinggian', ['ketinggian' => '1,10 1,15'], UjiHalaman::SESI_WASIT)->assertRedirect();
        $this->assertSame([110, 115, 120], (new HasilLomba())->babak($babak)['ketinggian']);
        $this->assertStringContainsString('1,20 m sudah punya isian O/X/P', (string) session('pesan_galat'));

        $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak . '/ketinggian', ['ketinggian' => '1,10 1,15 1,20 1,25'], UjiHalaman::SESI_WASIT)->assertRedirect();
        $this->assertSame([110, 115, 120, 125], (new HasilLomba())->babak($babak)['ketinggian']);

        // Daftar ketinggian hanya untuk Lompat Tinggi.
        $lari = $this->babak(2, 1);
        $this->kirimSebagaiAdmin('admin/wasit/babak/' . $lari . '/ketinggian', ['ketinggian' => '1,10'], UjiHalaman::SESI_WASIT)->assertRedirect();
        $this->assertSame([], (new HasilLomba())->babak($lari)['ketinggian']);
    }

    public function testPaketPendaftaranMembawaIsianLaporan(): void
    {
        $babak = $this->babakLapangan('Lompat Tinggi');
        [$a] = array_values($this->baris($babak, 1));
        $this->db->table('babak')->where('id', $babak)->update(['ketinggian' => '[110,115]', 'angin_seri' => '{"1":"+1.2"}']);
        $this->db->table('hasil')->where('id', $a['id'])->update(['ketinggian' => '{"110":"O","115":"XXX"}', 'angin_percobaan' => '["+0.4"]', 'prestasi' => 110]);

        $zip = tempnam(sys_get_temp_dir(), 'milklife-paket-') . '.zip';

        try {
            (new PaketPendaftaran())->ekspor($zip);

            foreach (['hasil', 'babak', 'atlet_nomor', 'atlet', 'penanggung_jawab', 'pendaftaran'] as $tabel) {
                $this->db->table($tabel)->where('id >', 0)->delete();
            }

            (new PaketPendaftaran())->impor($zip);
        } finally {
            @unlink($zip);
        }

        $baru = $this->db->table('babak')->get()->getRowArray();
        $this->assertSame(['[110,115]', '{"1":"+1.2"}'], [$baru['ketinggian'], $baru['angin_seri']]);
        $hasil = $this->db->table('hasil')->where('prestasi', 110)->get()->getRowArray();
        $this->assertSame(['{"110":"O","115":"XXX"}', '["+0.4"]'], [$hasil['ketinggian'], $hasil['angin_percobaan']]);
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
     * Babak lapangan dua atlet dengan nomor contoh yang diganti nama dan dijadikan nomor jarak 3 percobaan.
     */
    private function babakLapangan(string $nama): int
    {
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['nama' => $nama, 'jenis_hasil' => JenisHasil::JARAK, 'cara_start' => 'lapangan', 'jumlah_percobaan' => 3]);

        return $this->babak(2, 1, 'turbo');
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
     *
     * @return array<string, mixed>
     */
    private function simpan(int $babak, int $seri, array $isian, ?string $angin = null): array
    {
        $kiriman = ['seri' => (string) $seri, 'hasil' => $isian] + ($angin === null ? [] : ['angin' => $angin]);
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $jawaban = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, $kiriman, UjiHalaman::SESI_WASIT);
        $this->withHeaders([]);
        $jawaban->assertStatus(200);

        return (array) json_decode((string) $jawaban->getJSON(), true);
    }
}
