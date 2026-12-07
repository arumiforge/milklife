<?php

use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalBawaan;
use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Hasil\TampilanVideotron;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\Flyer\FlyerJadwal;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\Mock\MockInputOutput;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\UjiBasisData;

/**
 * Jadwal urut jam, kode ikut jam (F15-20, K284): `jadwal:awal --timpa`
 * menukar kode jadwal F15-08 (`tests/_support/data/jadwal-seri-2-fiks-k275.json`,
 * salinan berkas sebelum F15-20, kode menurut urutan baris FIKS; Lari 400 m KU 15 dihapus dari UPP Jumat 16.00 karena
 * `jadwal:awal` menolak UPP sebelum lombanya, K289) menjadi
 * kode urut jam, juga bila kode dijaga unik, tanpa menyentuh daftar heat dan
 * hasil uji coba; setiap keluaran jadwal urut tanggal, jam, lalu kode.
 * Nama atlet dan sekolah karangan.
 *
 * @internal
 */
final class JadwalAwalUrutJamTest extends UjiBasisData
{
    use StreamFilterTrait;

    private const LAMA = SUPPORTPATH . 'data/jadwal-seri-2-fiks-k275.json';

    /**
     * Kode yang bertukar: [KU, nomor, kategori, babak, kode lama, kode baru].
     */
    private const TUKAR = [
        ['KU 12', 'Trilomba', 'putri', null, 109, 108, 'Lompat Jauh'],
        ['KU 12', 'Trilomba', 'putra', null, 110, 109, 'Tolak Peluru'],
        ['KU 8', 'Lari 40 m', 'putra', 'Penyisihan', 108, 110, null],
        ['KU 15', 'Lompat Tinggi', 'putra', 'Final', 159, 158, null],
        ['KU 15', 'Lompat Tinggi', 'putri', 'Final', 159, 158, null],
        ['KU 15', 'Lempar Lembing', 'putra', 'Final', 160, 159, null],
        ['KU 15', 'Lari 80 m', 'putra', 'Final', 158, 160, null],
        ['KU 18', 'Tolak Peluru', 'putra', 'Final', 175, 174, null],
        ['KU 18', 'Lempar Lembing', 'putri', 'Final', 176, 175, null],
        // Jadwal dengan UPP (K288): Penyisihan 100 m Putra KU 18 maju ke 08.50.
        ['KU 18', 'Lari 100 m', 'putra', 'Penyisihan', 174, 173, null],
    ];

    private MockInputOutput $io;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(EXIT_SUCCESS, service('commands')->run('data:awal', []));
        $this->io = new MockInputOutput();
        CLI::setInputOutput($this->io);
    }

    protected function tearDown(): void
    {
        $this->db->query('DROP TRIGGER IF EXISTS ' . $this->db->prefixTable('uji_kode_unik'));
        CLI::resetInputOutput();
        parent::tearDown();
    }

    public function testTimpaMenukarKodeTanpaMenyentuhIsiBabak(): void
    {
        $lari100 = $this->nomor('KU 18', 'Lari 100 m', 'putra');
        $this->atletLunas($lari100, 3);
        (new JadwalBawaan(null, self::LAMA))->pasang();

        // Jadwal F15-08: kode menurut urutan baris, jadi panel menandai jam tidak urut.
        foreach (self::TUKAR as $t) {
            $this->assertSame($t[4], $this->kode($t), implode(' ', array_filter($t, 'is_string')) . ' sebelum timpa.');
        }

        $this->assertStringContainsString('Jam tidak urut', implode(' ', array_column($this->petunjuk()['daftar'], 'pesan')));

        // Daftar heat dikunci dan hasil uji coba di babak yang kodenya bertukar.
        $penyisihan = $this->babak($lari100, 'Penyisihan');
        $ujiCoba    = $this->kunciDanUjiCoba($penyisihan);

        // Kode dijaga unik: tidak boleh ada dua nomor berbeda berkode sama, walau sesaat.
        $this->kodeDijagaUnik();

        $this->assertSame(EXIT_SUCCESS, service('commands')->run('jadwal:awal', ['timpa' => null, 'ya' => null, 'timpa-semua' => null]), $this->io->getOutput());

        foreach (self::TUKAR as $t) {
            $this->assertSame($t[5], $this->kode($t), implode(' ', array_filter($t, 'is_string')) . ' sesudah timpa.');
        }

        $this->assertNotNull($this->db->table('babak')->select('seri_dikunci_pada')->where('id', $penyisihan)->get()->getRow()->seri_dikunci_pada);
        $this->assertSame($ujiCoba, $this->db->table('hasil')->where('babak_id', $penyisihan)->orderBy('id')->get()->getResultArray());
        $this->assertStringContainsString('Lari 100 m putra KU 18 Penyisihan: 3 peserta, daftar heat dikunci, 1 hasil uji coba.', $this->io->getOutput());

        // Diulang: tidak ada yang berubah lagi.
        $rencana = (new JadwalBawaan())->rencana(true);
        $this->assertSame([0, 0], [$rencana['babak_baru'], $rencana['babak_diubah']]);
        $this->assertSame([], $rencana['acara_dilepas']);
    }

    public function testSetiapKeluaranJadwalUrutJamLaluKode(): void
    {
        (new JadwalBawaan(null, self::LAMA))->pasang();
        $this->assertSame(EXIT_SUCCESS, service('commands')->run('jadwal:awal', ['timpa' => null, 'ya' => null, 'timpa-semua' => null]));

        $semua = (new JadwalPertandingan())->semua();
        $butir = (new ButirJadwal())->semua();
        $sesi  = (new SesiLomba())->perHari();

        foreach (['2026-12-09', '2026-12-11', '2026-12-12'] as $tanggal) {
            // Halaman Jadwal web, PDF UnduhanJadwal, dan JPG FlyerJadwal: baris per sesi.
            $grup = (new UnduhanJadwal($tanggal, $semua, $butir, $sesi[$tanggal]))->grup();
            $this->assertUrut(array_merge(...array_column($grup, 'baris')), $tanggal . ' unduhan');
            $this->assertNotSame([], FlyerJadwal::baris($grup));

            // Panel Jadwal pertandingan: babak Trilomba utuh, komponen tetap di jamnya.
            $this->assertUrut(JadwalPertandingan::barisHari($tanggal, $semua, $butir, false), $tanggal . ' panel');

            // Babak satu hari (videotron, Excel lembar utama).
            $this->assertUrut(array_values(array_filter($semua, static fn (array $b): bool => $b['tanggal'] === $tanggal)), $tanggal . ' babak');
        }

        // Tidak ada tanda jam tidak urut di jadwal bawaan.
        $this->assertStringNotContainsString('Jam tidak urut', implode(' ', array_column($this->petunjuk()['daftar'], 'pesan')));

        // Excel lembar utama: urut tanggal lalu jam (jam heat 2 ikut jam heatnya).
        $excel = JadwalExcel::barisEkspor($semua);
        $kunci = array_map(static fn (array $r): string => implode('-', array_reverse(explode('/', $r['tanggal']))) . ' ' . $r['jam'], $excel);
        $urut  = $kunci;
        sort($urut);
        $this->assertSame($urut, $kunci);

        // Excel "Sesi dan acara lain": komponen Trilomba 08.15 urut kode.
        $lain  = array_values(array_filter(JadwalExcel::barisSesiButir((new SesiLomba())->semua(), $butir), static fn (array $r): bool => $r['acara'] !== ''));
        $acara = array_map('intval', array_column($lain, 'acara'));
        $urut  = $acara;
        sort($urut);
        $this->assertSame($urut, $acara);

        // Daftar /layar: acara per hari urut jam lalu kode (F15-19).
        foreach ((new TampilanVideotron())->daftar()['hari'] as $hari) {
            $perId = array_column($semua, null, 'id');
            $babak = array_map(static fn (array $b): array => $perId[$b['id']], $hari['acara']);
            $this->assertUrut($babak, $hari['tanggal'] . ' /layar');
        }

        // Tanda admin tetap ada untuk perubahan tangan: Kode 110 dipindah ke 08.05.
        $lari40 = $this->babak($this->nomor('KU 8', 'Lari 40 m', 'putra'), 'Penyisihan');
        $this->db->table('babak')->where('id', $lari40)->update(['jam_mulai' => '08:05:00']);
        $this->assertStringContainsString('Jam tidak urut di Rabu, 9 Desember 2026: Kode 110 pukul 08.05, padahal Kode 109 sebelumnya pukul 08.15.', implode(' ', array_column($this->petunjuk()['daftar'], 'pesan')));
    }

    /**
     * Baris berjam satu hari urut jam, lalu kode (jam sama, kode kosong di akhir).
     *
     * @param list<array<string, mixed>> $baris
     */
    private function assertUrut(array $baris, string $pesan): void
    {
        $kunci = [];

        foreach ($baris as $r) {
            if (($r['jam'] ?? null) !== null) {
                $kunci[] = [$r['jam'], $r['nomor_acara'] ?? 99999];
            }
        }

        $this->assertNotSame([], $kunci, $pesan);
        $urut = $kunci;
        sort($urut);
        $this->assertSame($urut, $kunci, $pesan);
    }

    /**
     * @return array{daftar: list<array{pesan: string, tautan: string|null}>, baris: array<string, list<string>>}
     */
    private function petunjuk(): array
    {
        return JadwalPertandingan::petunjuk((new JadwalPertandingan())->semua(), (new ButirJadwal())->semua(), (new SesiLomba())->perHari(), JadwalPertandingan::hariLomba());
    }

    /**
     * Kode babak, atau kode komponen Trilomba bila `$t[6]` berisi komponen.
     *
     * @param array{0: string, 1: string, 2: string, 3: string|null, 4: int, 5: int, 6: string|null} $t
     */
    private function kode(array $t): int
    {
        $nomor = $this->nomor($t[0], $t[1], $t[2]);

        if ($t[6] !== null) {
            $babak = $this->db->table('babak')->select('id')->where('nomor_lomba_id', $nomor)->get()->getRow()->id;

            return (int) $this->db->table('butir_jadwal')->select('nomor_acara')->where('babak_id', $babak)->where('komponen', $t[6])->get()->getRow()->nomor_acara;
        }

        return (int) $this->db->table('babak')->select('nomor_acara')->where('id', $this->babak($nomor, (string) $t[3]))->get()->getRow()->nomor_acara;
    }

    /**
     * Pemicu basis data yang menolak kode yang sama untuk dua nomor lomba
     * berbeda nama atau KU (Pa/Pi bernama sama tetap boleh berbagi kode).
     */
    private function kodeDijagaUnik(): void
    {
        $babak  = $this->db->prefixTable('babak');
        $nomor  = $this->db->prefixTable('nomor_lomba');
        $pemicu = $this->db->prefixTable('uji_kode_unik');

        $this->db->query(<<<SQL
            CREATE TRIGGER {$pemicu} BEFORE UPDATE ON {$babak} FOR EACH ROW
            BEGIN
                IF NEW.nomor_acara IS NOT NULL AND EXISTS (
                    SELECT 1 FROM {$babak} b
                    JOIN {$nomor} nl ON nl.id = b.nomor_lomba_id
                    JOIN {$nomor} baru ON baru.id = NEW.nomor_lomba_id
                    WHERE b.nomor_acara = NEW.nomor_acara AND b.id <> NEW.id
                      AND (nl.nama <> baru.nama OR nl.kelompok_umur_id <> baru.kelompok_umur_id)
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kode kembar';
                END IF;
            END
            SQL);
    }

    private function nomor(string $ku, string $nama, string $kategori): int
    {
        $cocok = (new ImporJadwal())->cocokkan($ku, $nama, $kategori);
        $this->assertNotNull($cocok['nomor'], $nama . ' ' . $kategori . ' ' . $ku);

        return (int) $cocok['nomor']['id'];
    }

    private function babak(int $nomorId, string $nama): int
    {
        $b = $this->db->table('babak')->select('id')->where('nomor_lomba_id', $nomorId)->where('nama', $nama)->get()->getRow();
        $this->assertNotNull($b, 'Babak ' . $nama . ' nomor ' . $nomorId);

        return (int) $b->id;
    }

    /**
     * Kunci daftar heat babak (satu heat) dan isi prestasi peserta pertamanya.
     *
     * @return list<array<string, mixed>> baris hasil setelah diisi
     */
    private function kunciDanUjiCoba(int $babakId): array
    {
        $this->db->table('babak')->where('id', $babakId)->update(['jumlah_seri' => 1, 'seri_dikunci_pada' => date('Y-m-d H:i:s')]);
        $hasil = $this->db->table('hasil')->select('id')->where('babak_id', $babakId)->orderBy('id')->get()->getResultArray();
        $this->assertNotSame([], $hasil);

        foreach ($hasil as $i => $h) {
            $this->db->table('hasil')->where('id', $h['id'])->update(['seri' => 1, 'lintasan' => $i + 1]);
        }

        $this->db->table('hasil')->where('id', $hasil[0]['id'])->update(['prestasi' => 1234]);

        return $this->db->table('hasil')->where('babak_id', $babakId)->orderBy('id')->get()->getResultArray();
    }

    /**
     * Atlet putra KU 18 karangan berstatus Lunas di nomor perorangan, satu pendaftaran per atlet.
     */
    private function atletLunas(int $nomorId, int $jumlah): void
    {
        $waktu = date('Y-m-d H:i:s');
        $ku    = (int) $this->db->table('nomor_lomba')->select('kelompok_umur_id')->where('id', $nomorId)->get()->getRow()->kelompok_umur_id;

        for ($i = 1; $i <= $jumlah; $i++) {
            $this->db->table('pendaftaran')->insert([
                'jenjang' => 'C', 'npsn' => sprintf('9997%04d', $i), 'nama_sekolah' => 'SMA KARANGAN ' . $i, 'kabupaten' => 'Kudus',
                'subtotal_individu' => 50000, 'subtotal_beregu' => 0, 'total' => 50000, 'status' => 'lunas',
                'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
            ]);
            $pendaftaran = (int) $this->db->insertID();
            $this->db->table('atlet')->insert([
                'pendaftaran_id' => $pendaftaran, 'nama' => 'Atlet Karangan ' . $i, 'nisn' => sprintf('98%08d', $i), 'tanggal_lahir' => '2009-05-01',
                'jenis_kelamin' => 'L', 'kelompok_umur_id' => $ku, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
            ]);
            $this->db->table('atlet_nomor')->insert(['atlet_id' => (int) $this->db->insertID(), 'nomor_lomba_id' => $nomorId, 'biaya' => 50000, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu]);
        }
    }
}
