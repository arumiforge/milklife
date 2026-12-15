<?php

use App\Controllers\Admin\HasilController;
use App\Controllers\Admin\JuriController;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Panel\StatusPembayaran;
use CodeIgniter\Config\Services;
use CodeIgniter\I18n\Time;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;
use Tests\Support\UjiHalaman;

/**
 * Panel hari lomba cepat (F15-34, K304 butir 1–3): saringan bawaan Isian
 * wasit dan Lembar juri pada jam yang dibekukan, Kembali ke daftar dengan
 * saringan (alamat luar ditolak), Babak berikutnya di sesi yang sama, dan
 * saringan Hasil lomba (hari, keadaan, cari) dengan jumlah per keadaan.
 *
 * @internal
 */
final class JuriWasitCepatTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    private const HARI = '2026-12-09';

    /**
     * @var array<string, int> kunci => id babak
     */
    private array $babak = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();

        Services::resetSingle('throttler');
        service('cache')->clean();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testSaringanBawaanMurni(): void
    {
        $sesi = [['jam' => '07:00', 'nomor' => 3], ['jam' => '13:00', 'nomor' => 4]];
        $pada = static fn (string $jam): DateTimeImmutable => new DateTimeImmutable(self::HARI . ' ' . $jam);

        // Sesi pagi berjalan, sebelum sesi pertama = sesi berikutnya, siang setelah 13.00.
        $this->assertSame(['saringan' => ['hari' => self::HARI, 'sesi' => 'sesi-3', 'cari' => '', 'belum' => true], 'bawaan' => true], JuriController::saringanBawaan([], self::HARI, $sesi, $pada('08:15')));
        $this->assertSame('sesi-3', JuriController::saringanBawaan([], self::HARI, $sesi, $pada('06:10'))['saringan']['sesi']);
        $this->assertSame('sesi-4', JuriController::saringanBawaan([], self::HARI, $sesi, $pada('13:00'))['saringan']['sesi']);
        $this->assertSame('sesi-4', JuriController::saringanBawaan([], self::HARI, $sesi, $pada('18:40'))['saringan']['sesi']);
        // Hari tanpa sesi: hari ini dan belum lengkap saja.
        $this->assertSame(['hari' => self::HARI, 'sesi' => '', 'cari' => '', 'belum' => true], JuriController::saringanBawaan([], self::HARI, [], $pada('08:15'))['saringan']);

        // Saringan dari alamat dihormati; `semua` = tanpa saringan; di luar hari lomba perilaku lama.
        $this->assertSame(['saringan' => ['hari' => '', 'sesi' => 'sesi-4', 'cari' => '', 'belum' => false], 'bawaan' => false], JuriController::saringanBawaan(['sesi' => 'sesi-4'], self::HARI, $sesi, $pada('08:15')));
        $this->assertSame(['saringan' => ['hari' => '', 'sesi' => '', 'cari' => '', 'belum' => false], 'bawaan' => false], JuriController::saringanBawaan(['semua' => '1'], self::HARI, $sesi, $pada('08:15')));
        $this->assertSame(['saringan' => ['hari' => '', 'sesi' => '', 'cari' => '', 'belum' => false], 'bawaan' => false], JuriController::saringanBawaan([], null, $sesi, $pada('08:15')));
    }

    public function testKembaliHanyaAlamatPanelSendiri(): void
    {
        $this->assertSame('hari=2026-12-09&sesi=sesi-2&belum=1', JuriController::kueriKembali('admin/wasit?hari=2026-12-09&sesi=sesi-2&belum=1', 'admin/wasit'));
        $this->assertSame('cari=lari%2060', JuriController::kueriKembali('/admin/wasit?cari=lari%2060', 'admin/wasit'));
        $this->assertSame('semua=1', JuriController::kueriKembali('admin/juri?semua=1', 'admin/juri'));
        // Isian asing dibuang, saringan salah dikosongkan.
        $this->assertSame('belum=1', JuriController::kueriKembali('admin/wasit?belum=1&sesi=x&lain=1', 'admin/wasit'));

        foreach ([
            'https://contoh.example/admin/wasit',
            '//contoh.example/admin/wasit',
            'admin/wasit.contoh.example',
            'admin/wasitx',
            'admin/juri?hari=2026-12-09',
            'admin/wasit/../pendaftaran',
            'admin/wasit?hari=<script>',
            "admin/wasit\r\nLocation: x",
            'javascript:alert(1)',
            '',
            str_repeat('a', 400),
        ] as $tolak) {
            $this->assertSame('', JuriController::kueriKembali($tolak, 'admin/wasit'), $tolak);
        }

        $this->assertSame('', JuriController::kueriKembali(['admin/wasit'], 'admin/wasit'));
    }

    public function testBabakBerikutnyaTidakKeluarSesi(): void
    {
        $hari = [
            self::HARI => [
                ['id' => 1, 'sesi' => 'sesi-1'],
                ['id' => 2, 'sesi' => 'sesi-1'],
                ['id' => 3, 'sesi' => 'sesi-2'],
            ],
            '' => [['id' => 4, 'sesi' => 'tanpa-jam'], ['id' => 5, 'sesi' => 'tanpa-jam']],
        ];

        $this->assertSame(2, JuriController::babakBerikutnya($hari, 1)['id'] ?? null);
        $this->assertNull(JuriController::babakBerikutnya($hari, 2));
        $this->assertNull(JuriController::babakBerikutnya($hari, 3));
        $this->assertSame(5, JuriController::babakBerikutnya($hari, 4)['id'] ?? null);
        $this->assertNull(JuriController::babakBerikutnya($hari, 5));
        $this->assertNull(JuriController::babakBerikutnya($hari, 99));
    }

    public function testDaftarBawaanSesiPagiDanSiang(): void
    {
        $this->siapkanHariLomba();

        // Sesi pagi (08.15): hanya babak sesi 1 hari ini, belum lengkap tercentang.
        Time::setTestNow(self::HARI . ' 08:15:00', 'Asia/Jakarta');

        foreach (['admin/wasit' => UjiHalaman::SESI_WASIT, 'admin/juri' => []] as $alamat => $sesi) {
            $x = $this->xpathDari($this->bukaSebagaiAdmin($alamat, $sesi));
            $this->assertSame($this->idBabak(['a', 'b', 'c']), $this->babakTampil($x), $alamat);
            $this->assertSame(1, $x->query('//select[@name="sesi"]/option[@selected][@value="sesi-1"]')->length);
            $this->assertSame(1, $x->query('//select[@name="hari"]/option[@selected][@value="' . self::HARI . '"]')->length);
            $this->assertSame(1, $x->query('//input[@name="belum"][@checked]')->length);
            $keterangan = $x->query('//*[@data-saringan-bawaan]')->item(0);
            $this->assertNotNull($keterangan);
            $this->assertStringContainsString('Sesi 1 (Pagi) mulai 07.00', $keterangan->textContent);
            $this->assertSame(1, $x->query('//*[@data-saringan-bawaan]//a[@data-tampilkan-semua][@href="' . site_url($alamat) . '?semua=1"]')->length);
            // Judul daftar menyebut saringan yang berlaku (K398 butir 7); saringan langsung berlaku (K398 butir 6), tombol Saring tetap.
            $this->assertSame('3 babak tampil · ' . JadwalPertandingan::namaHari(self::HARI) . ' · Sesi 1 · belum lengkap', trim((string) $x->query('//h2[@id="judul-daftar-babak"]')->item(0)?->textContent));
            $this->assertSame(1, $x->query('//form[@data-saring-babak][@data-saring-langsung]//button[@type="submit"]')->length);
            $this->assertSame(1, $x->query('//script[contains(@src, "saring-langsung.js")]')->length);
            // Kartu babak membawa saringan yang dipakai.
            $this->assertSame(1, $x->query('//a[@data-babak-juri="' . $this->babak['a'] . '"][@href="' . site_url($alamat . '/babak/' . $this->babak['a']) . '?kembali=' . rawurlencode($alamat . '?hari=' . self::HARI . '&sesi=sesi-1&belum=1') . '"]')->length);
        }

        // Sesi siang (13.20): babak sesi 2.
        Time::setTestNow(self::HARI . ' 13:20:00', 'Asia/Jakarta');
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit'));
        $this->assertSame($this->idBabak(['d']), $this->babakTampil($x));

        // Tampilkan semua: semua babak, tanpa keterangan bawaan; saringan alamat dihormati.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit?semua=1'));
        $this->assertSame(5, $x->query('//a[@data-babak-juri]')->length);
        $this->assertSame(0, $x->query('//*[@data-saringan-bawaan]')->length);
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit?hari=2026-12-10'));
        $this->assertSame($this->idBabak(['e']), $this->babakTampil($x));

        // Di luar hari lomba: semua babak tanpa saringan.
        Time::setTestNow('2026-12-08 09:00:00', 'Asia/Jakarta');
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit'));
        $this->assertSame(5, $x->query('//a[@data-babak-juri]')->length);
        $this->assertSame(0, $x->query('//*[@data-saringan-bawaan]')->length);
    }

    public function testHalamanBabakKembaliDanBerikutnya(): void
    {
        $this->siapkanHariLomba();
        Time::setTestNow(self::HARI . ' 08:15:00', 'Asia/Jakarta');
        $kembali = 'admin/wasit?hari=' . self::HARI . '&sesi=sesi-1&belum=1';

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $this->babak['a'] . '?kembali=' . rawurlencode($kembali)));
        $this->assertSame(1, $x->query('//nav[@data-navigasi-babak]//a[@data-kembali-daftar][@href="' . site_url('admin/wasit') . '?hari=' . self::HARI . '&sesi=sesi-1&belum=1"]')->length);
        // Jam sama: urut kode (101 lalu 102).
        $lanjut = $x->query('//nav[@data-navigasi-babak]//a[@data-babak-berikutnya]')->item(0);
        $this->assertNotNull($lanjut);
        $this->assertSame((string) $this->babak['b'], $lanjut->getAttribute('data-babak-berikutnya'));
        $this->assertSame(site_url('admin/wasit/babak/' . $this->babak['b']) . '?kembali=' . rawurlencode($kembali), $lanjut->getAttribute('href'));
        $this->assertStringContainsString('07.30', $lanjut->textContent);

        // Babak terakhir sesi pagi: tanpa Babak berikutnya (tidak pindah ke sesi siang).
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $this->babak['c'] . '?kembali=' . rawurlencode($kembali)));
        $this->assertSame(0, $x->query('//a[@data-babak-berikutnya]')->length);
        $this->assertSame(1, $x->query('//a[@data-kembali-daftar]')->length);

        // Alamat luar ditolak: kembali ke daftar biasa.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $this->babak['b'] . '?kembali=' . rawurlencode('https://contoh.example/admin/juri')));
        $this->assertSame(1, $x->query('//a[@data-kembali-daftar][@href="' . site_url('admin/juri') . '"]')->length);
        $this->assertSame(1, $x->query('//a[@data-babak-berikutnya="' . $this->babak['c'] . '"][@href="' . site_url('admin/juri/babak/' . $this->babak['c']) . '"]')->length);
        $this->assertSame(0, $x->query('//script[not(@src)] | //*[@style]')->length);

        // Lembar juri: `semua=1` tetap dibawa (Tampilkan semua tidak hilang saat kembali); unggah membawa saringan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/juri/babak/' . $this->babak['a'] . '?kembali=' . rawurlencode('admin/juri?semua=1')));
        $this->assertSame(1, $x->query('//a[@data-kembali-daftar][@href="' . site_url('admin/juri') . '?semua=1"]')->length);
        $this->assertSame(site_url('admin/juri/babak/5') . '?seri=1&kembali=' . rawurlencode('admin/juri?semua=1') . '#seri-1', JuriController::alamatSeri(5, 1, 'semua=1'));
    }

    public function testSimpanTanpaSkripMembawaSaringan(): void
    {
        $this->siapkanHariLomba();
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nomor' => ['lari60putra']])]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);
        $babak = (new HasilLomba())->tambahBabak($this->idInduk['lari60putra'], 'Semi final', false, 'semua')['id'];
        $hasil = (int) $this->db->table('hasil')->where('babak_id', $babak)->get()->getRowArray()['id'];

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/wasit/babak/' . $babak . '?kembali=' . rawurlencode('admin/wasit?belum=1')));
        $this->assertSame(1, $x->query('//form[@data-form-seri]/input[@name="kembali"][@value="admin/wasit?belum=1"]')->length);

        $jawab = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => '0', 'kembali' => 'admin/wasit?belum=1', 'hasil' => [$hasil => ['prestasi' => '9,87', 'versi' => '0']]]);
        $jawab->assertRedirectTo(site_url('admin/wasit/babak/' . $babak) . '?seri=0&kembali=' . rawurlencode('admin/wasit?belum=1') . '#seri-0');

        $jawab = $this->kirimSebagaiAdmin('admin/wasit/babak/' . $babak, ['seri' => '0', 'kembali' => 'https://contoh.example/', 'hasil' => [$hasil => ['prestasi' => '9,87', 'versi' => '1']]]);
        $jawab->assertRedirectTo(site_url('admin/wasit/babak/' . $babak) . '?seri=0#seri-0');
    }

    public function testSaringanHasilLomba(): void
    {
        $this->siapkanHariLomba();
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['hasil_terbit_pada' => '2026-12-09 10:00:00']);
        // Lari 60 m putri: hasil sudah diisi, belum terbit.
        $p = $this->buatPendaftaranPanel(['atlet' => [$this->atletPanel(['nomor' => ['lari60putri'], 'jenis_kelamin' => 'P'])]]);
        (new StatusPembayaran())->tandaiLunas($p['id']);
        (new HasilLomba())->tambahBabak($this->idInduk['lari60putri'], 'Final', true, 'semua');
        $this->db->query('UPDATE hasil h JOIN babak b ON b.id = h.babak_id SET h.prestasi = 1050 WHERE b.nomor_lomba_id = ?', [$this->idInduk['lari60putri']]);

        $semua = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil'));
        $total = $semua->query('//a[contains(@href, "admin/hasil/nomor/")]')->length;
        $this->assertSame((string) $total, trim($semua->query('//a[@data-keadaan="semua"]/*[@data-jumlah-keadaan]')->item(0)?->textContent ?? ''));
        $this->assertSame('1', trim($semua->query('//a[@data-keadaan="terbit"]/*[@data-jumlah-keadaan]')->item(0)?->textContent ?? ''));
        $this->assertSame('1', trim($semua->query('//a[@data-keadaan="diisi"]/*[@data-jumlah-keadaan]')->item(0)?->textContent ?? ''));
        $this->assertSame(1, $semua->query('//a[@data-keadaan="semua"][@aria-current="true"]')->length);

        $nomorTampil = fn (string $alamat): array => array_map(
            static fn (DOMElement $a): int => (int) substr($a->getAttribute('href'), strrpos($a->getAttribute('href'), '/') + 1),
            iterator_to_array($this->xpathDari($this->bukaSebagaiAdmin($alamat))->query('//main//a[contains(@href, "admin/hasil/nomor/")]')),
        );

        $this->assertSame([$this->idInduk['frog']], $nomorTampil('admin/hasil?keadaan=terbit'));
        $this->assertSame([$this->idInduk['lari60putri']], $nomorTampil('admin/hasil?keadaan=diisi'));
        $this->assertNotContains($this->idInduk['frog'], $nomorTampil('admin/hasil?keadaan=belum'));
        // Hari: nomor yang punya babak di hari itu; cari kode babak.
        $this->assertSame([$this->idInduk['kanga']], $nomorTampil('admin/hasil?hari=2026-12-10'));
        $this->assertSame([$this->idInduk['turbo']], $nomorTampil('admin/hasil?cari=103'));
        $this->assertSame([], $nomorTampil('admin/hasil?hari=2026-12-10&keadaan=terbit'));

        // Tombol keadaan membawa hari dan cari; formulir membawa keadaan.
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil?hari=' . self::HARI . '&keadaan=diisi&cari=lari'));
        $this->assertSame(1, $x->query('//a[@data-keadaan="terbit"][@href="' . site_url('admin/hasil') . '?hari=' . self::HARI . '&keadaan=terbit&cari=lari#saring-hasil"]')->length);
        $this->assertSame(1, $x->query('//form[@role="search"]/input[@type="hidden"][@name="keadaan"][@value="diisi"]')->length);
        $this->assertSame(1, $x->query('//select[@name="hari"]/option[@selected][@value="' . self::HARI . '"]')->length);

        // Sesi (F17-19, K344): nomor yang punya babak di sesi itu menurut jam mulainya.
        $this->assertSame([$this->idInduk['frog']], $nomorTampil('admin/hasil?sesi=sesi-2'));
        $pagi = $nomorTampil('admin/hasil?hari=' . self::HARI . '&sesi=sesi-1');
        sort($pagi);
        $harap = [$this->idInduk['lari60putra'], $this->idInduk['lari60putri'], $this->idInduk['turbo']];
        sort($harap);
        $this->assertSame($harap, $pagi);
        // Sesi di luar hari terpilih diabaikan.
        $this->assertSame([$this->idInduk['kanga']], $nomorTampil('admin/hasil?hari=2026-12-10&sesi=sesi-1'));
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil?hari=' . self::HARI . '&sesi=sesi-2&keadaan=terbit'));
        $this->assertSame(['', 'sesi-1', 'sesi-2'], array_map(static fn (DOMElement $o): string => $o->getAttribute('value'), iterator_to_array($x->query('//select[@name="sesi"]/option'))));
        $this->assertSame('Siang · mulai 13.00', trim($x->query('//select[@name="sesi"]/option[@selected]')->item(0)?->textContent ?? ''));
        $this->assertSame(1, $x->query('//a[@data-keadaan="semua"][@href="' . site_url('admin/hasil') . '?hari=' . self::HARI . '&sesi=sesi-2#saring-hasil"]')->length);
        $this->assertSame(3, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil'))->query('//select[@name="sesi"]/option[contains(., " · ")]')->length);
        // Saringan Hasil lomba langsung berlaku (K398 butir 6).
        $this->assertSame(1, $x->query('//section[@data-saring-hasil]//form[@data-saring-langsung]//button[@type="submit"]')->length);
        $this->assertSame(1, $x->query('//script[contains(@src, "saring-langsung.js")]')->length);

        // Saringan salah diabaikan.
        $this->assertSame(['hari' => '', 'sesi' => '', 'keadaan' => '', 'cari' => ''], HasilController::saringanNomor(['hari' => 'kemarin', 'sesi' => 'sesi-9', 'keadaan' => 'apa', 'cari' => ['x']]));
    }

    public function testTabelHeatDanLintasanDiingatDiAlamat(): void
    {
        $this->siapkanHariLomba();

        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/seri'));
        $this->assertSame(1, $x->query('//table[@id="tabel-seri"][@data-tabel-klien][@data-ingat-alamat]')->length);
        $this->assertSame(['ku', 'hari', 'keadaan'], array_map(static fn (DOMElement $th): string => $th->getAttribute('data-kunci-alamat'), iterator_to_array($x->query('//table[@id="tabel-seri"]//th[@data-saring-kolom]'))));
        $this->assertSame(1, $x->query('//script[contains(@src, "tabel-admin.js")]')->length);
    }

    /**
     * Babak hari lomba: sesi 1 (Pagi 07.00) dan sesi 2 (Siang 13.00) di
     * 9 Desember, satu babak 10 Desember.
     *   a 07.30 kode 101, b 07.30 kode 102, c 09.00 kode 103 (sesi 1),
     *   d 13.30 kode 201 (sesi 2), e 10 Desember 07.30.
     */
    private function siapkanHariLomba(): void
    {
        $sekarang = date('Y-m-d H:i:s');

        foreach ([[self::HARI, 'Pagi', '07:00:00'], [self::HARI, 'Siang', '13:00:00'], ['2026-12-10', 'Pagi', '07:00:00']] as [$tanggal, $ket, $jam]) {
            $this->db->table('sesi_lomba')->insert(['tanggal' => $tanggal, 'keterangan' => $ket, 'jam_mulai' => $jam, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        }

        foreach ([
            'b' => ['lari60putri', self::HARI, '07:30:00', 102],
            'a' => ['lari60putra', self::HARI, '07:30:00', 101],
            'c' => ['turbo', self::HARI, '09:00:00', 103],
            'd' => ['frog', self::HARI, '13:30:00', 201],
            'e' => ['kanga', '2026-12-10', '07:30:00', 301],
        ] as $kunci => [$nomor, $tanggal, $jam, $kode]) {
            // Babak b dibuat lebih dulu: urutan jam lalu kode yang diuji, bukan urutan buat.
            $this->babak[$kunci] = (new HasilLomba())->tambahBabak($this->idInduk[$nomor], 'Penyisihan', false, 'semua')['id'];
            $this->db->table('babak')->where('id', $this->babak[$kunci])->update(['tanggal' => $tanggal, 'jam_mulai' => $jam, 'nomor_acara' => $kode]);
        }
    }

    /**
     * @param list<string> $kunci
     *
     * @return list<int>
     */
    private function idBabak(array $kunci): array
    {
        return array_map(fn (string $k): int => $this->babak[$k], $kunci);
    }

    /**
     * @return list<int>
     */
    private function babakTampil(DOMXPath $x): array
    {
        return array_map(static fn (DOMElement $a): int => (int) $a->getAttribute('data-babak-juri'), iterator_to_array($x->query('//a[@data-babak-juri]')));
    }
}
