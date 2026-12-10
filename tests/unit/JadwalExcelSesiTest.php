<?php

use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\PengaturanBersih;

/**
 * Excel jadwal panitia, sesi, dan butir jadwal tanpa basis data (F12-11,
 * K208; F13-04, K218–K221): pembacaan sel yang pemaaf, baris judul, baris
 * bermasalah, format unduhan, sesi bernomor lintas hari, pengelompokan per
 * sesi, pemeriksaan UPP/ISHOMA/komponen, jam tidak urut, nomor acara Pa/Pi,
 * dan lembar "Sesi dan acara lain".
 *
 * @internal
 */
final class JadwalExcelSesiTest extends CIUnitTestCase
{
    // Istilah bawaan sistem: pengaturan di memori, bukan sisa tabel `settings` uji lain.
    use PengaturanBersih;

    // ---------- Isian sel ----------

    public function testWaktuMulaiDariBerbagaiBentuk(): void
    {
        $cocok = [
            '07.00'             => '07:00',
            '07:00'             => '07:00',
            '7.00'              => '07:00',
            '7:5'               => '07:50',
            ' 07.30 WIB '       => '07:30',
            'Pukul 13.15'       => '13:15',
            '0700'              => '07:00',
            '7'                 => '07:00',
            '07.00 - 07.30'     => '07:00',
            '08.00 s.d. 09.00'  => '08:00',
            '07:00:00'          => '07:00',
        ];

        foreach ($cocok as $isian => $harap) {
            $this->assertSame($harap, JadwalExcel::uraiJam($isian), 'Isian "' . $isian . '"');
        }

        // Sel jam Excel (bagian dari sehari), angka hasil ketikan "07.30", dan sel tanggal-jam.
        $this->assertSame('07:00', JadwalExcel::uraiJam(7 / 24));
        $this->assertSame('13:30', JadwalExcel::uraiJam(13.5 / 24));
        $this->assertSame('07:30', JadwalExcel::uraiJam(7.3));
        $this->assertSame('07:05', JadwalExcel::uraiJam(7.05));
        $this->assertSame('07:00', JadwalExcel::uraiJam(7));
        $this->assertSame('09:15', JadwalExcel::uraiJam(46365 + (9.25 / 24)));

        foreach (['', 'pagi', '25.00', '07.75', '7.99', 'jam 7 pagi', '12345'] as $salah) {
            $this->assertNull(JadwalExcel::uraiJam($salah), 'Isian "' . $salah . '"');
        }

        $this->assertNull(JadwalExcel::uraiJam(7.75));
        $this->assertNull(JadwalExcel::uraiJam(30));
    }

    public function testTanggalDariBerbagaiBentuk(): void
    {
        $cocok = [
            '09/12/2026'             => '2026-12-09',
            '9-12-2026'              => '2026-12-09',
            '9.12.26'                => '2026-12-09',
            '2026-12-09'             => '2026-12-09',
            'Rabu, 9 Desember 2026'  => '2026-12-09',
            "Jum'at, 11 Des 2026"    => '2026-12-11',
            '12 dec 2026'            => '2026-12-12',
            '10 Des'                 => '2026-12-10',
            '10/12'                  => '2026-12-10',
        ];

        foreach ($cocok as $isian => $harap) {
            $this->assertSame($harap, JadwalExcel::uraiTanggal($isian, 2026), 'Isian "' . $isian . '"');
        }

        // Sel tanggal Excel: 46365 = 9 Desember 2026.
        $this->assertSame('2026-12-09', JadwalExcel::uraiTanggal(46365, 2026));
        $this->assertSame('2026-12-09', JadwalExcel::uraiTanggal(46365.5, 2026));

        foreach (['', 'Jadwal', 'Sheet1', '31/02/2026', '9 Bulan 2026', 'besok'] as $salah) {
            $this->assertNull(JadwalExcel::uraiTanggal($salah, 2026), 'Isian "' . $salah . '"');
        }

        $this->assertNull(JadwalExcel::uraiTanggal(12, 2026));
    }

    public function testSeriPutraPutriDanBabak(): void
    {
        $this->assertSame(1, JadwalExcel::uraiSeri(''));
        $this->assertSame(1, JadwalExcel::uraiSeri(null));
        $this->assertSame(3, JadwalExcel::uraiSeri(3));
        $this->assertSame(3, JadwalExcel::uraiSeri(3.0));
        $this->assertSame(2, JadwalExcel::uraiSeri('Seri 2'));
        $this->assertSame(4, JadwalExcel::uraiSeri('heat 4'));
        $this->assertSame(12, JadwalExcel::uraiSeri(' 12 '));
        $this->assertNull(JadwalExcel::uraiSeri(0));
        $this->assertNull(JadwalExcel::uraiSeri(2.5));
        $this->assertNull(JadwalExcel::uraiSeri('dua'));
        $this->assertNull(JadwalExcel::uraiSeri('100'));

        foreach (['Putra' => 'putra', 'PUTRA' => 'putra', 'Pa' => 'putra', 'L' => 'putra', 'laki-laki' => 'putra', 'putri ' => 'putri', 'PI' => 'putri', 'P' => 'putri', 'Perempuan' => 'putri', 'Mixed' => 'mix', 'campuran' => 'mix', 'Putra & Putri' => 'mix', 'Putra/Putri' => 'mix'] as $isian => $harap) {
            $this->assertSame($harap, JadwalExcel::uraiKategori($isian), 'Isian "' . $isian . '"');
        }

        $this->assertNull(JadwalExcel::uraiKategori('anak'));

        foreach (['Penyisihan' => 'Penyisihan', 'PENYISIHAN' => 'Penyisihan', 'Babak penyisihan' => 'Penyisihan', 'Penyisihan seri 1' => 'Penyisihan', 'Heat' => 'Penyisihan', 'Semi Final' => 'Semi final', 'semifinal' => 'Semi final', 'Semi-final' => 'Semi final', 'SF' => 'Semi final', 'final' => 'Final', 'FINAL' => 'Final', ' Final ' => 'Final'] as $isian => $harap) {
            $this->assertSame($harap, JadwalExcel::uraiBabak($isian), 'Isian "' . $isian . '"');
        }

        foreach (['', 'Babak 2', 'Perempat final'] as $salah) {
            $this->assertNull(JadwalExcel::uraiBabak($salah), 'Isian "' . $salah . '"');
        }
    }

    // ---------- Baca lembar ----------

    public function testBarisJudulDenganSebutanLainDanTanggalMengikutiBarisAtas(): void
    {
        $baca = JadwalExcel::bacaSel([
            ['judul' => 'Petunjuk', 'sel' => [['Isi satu baris per seri.'], ['Waktu mulai: jam mulai.']]],
            ['judul' => 'Jadwal', 'sel' => [
                ['JADWAL PERTANDINGAN SERI 2'],
                [],
                ['Hari/Tanggal', 'Heat', 'Waktu', 'Kategori', 'Jenis Kelamin', 'Kelompok Umur', 'BABAK'],
                ['Rabu, 9 Desember 2026', 1, 7 / 24, '40 m', 'Putri', 'KU 8', 'Penyisihan'],
                [null, '2', '07.05', '40 m', 'Putri', 'KU 8', 'Penyisihan'],
                [null, null, null, null, null, null, null],
                ['', '', '09.00', 'Lempar Turbo', 'putra', 'ku10', 'FINAL'],
            ]],
        ], 2026);

        $this->assertNull($baca['galat']);
        $this->assertCount(3, $baca['baris']);
        $this->assertSame(['2026-12-09', 1, '07:00', '40 m', 'putri', 'KU 8', 'Penyisihan', []], $this->inti($baca['baris'][0]));
        $this->assertSame(['2026-12-09', 2, '07:05', '40 m', 'putri', 'KU 8', 'Penyisihan', []], $this->inti($baca['baris'][1]));
        $this->assertSame(['2026-12-09', 1, '09:00', 'Lempar Turbo', 'putra', 'ku10', 'Final', []], $this->inti($baca['baris'][2]));
        $this->assertSame(['Jadwal', 4], [$baca['baris'][0]['lembar'], $baca['baris'][0]['baris']]);
        $this->assertSame(7, $baca['baris'][2]['baris']);
        // Asal tanggal untuk pratinjau.
        $this->assertSame(['sel', 'atas', 'atas'], array_column($baca['baris'], 'tanggal_dari'));
        // Sel jam Excel ditampilkan seperti di Excel.
        $this->assertSame('07.00', $baca['baris'][0]['asli']['jam']);
    }

    public function testTanpaKolomTanggalMemakaiNamaLembar(): void
    {
        $baca = JadwalExcel::bacaSel([
            ['judul' => '10 Des', 'sel' => [
                ['Nomor seri', 'Waktu mulai', 'Nomor lomba', 'Putra/Putri', 'KU', 'Babak'],
                [1, '13.00', 'Lari 60 m', 'Putra', 'KU 10', 'Semi Final'],
            ]],
            ['judul' => 'Lembar2', 'sel' => [
                ['Nomor seri', 'Waktu mulai', 'Nomor lomba', 'Putra/Putri', 'KU', 'Babak'],
                [1, '13.00', 'Lari 60 m', 'Putri', 'KU 10', 'Final'],
            ]],
        ], 2026);

        $this->assertSame('2026-12-10', $baca['baris'][0]['tanggal']);
        $this->assertSame('Semi final', $baca['baris'][0]['babak']);
        $this->assertSame('lembar', $baca['baris'][0]['tanggal_dari']);
        $this->assertNull($baca['baris'][1]['tanggal']);
        $this->assertSame(['Tanggal belum diisi. Tulis tanggalnya, misalnya 09/12/2026.'], $baca['baris'][1]['galat']);
    }

    public function testBarisBermasalahDenganAlasanJelas(): void
    {
        $baca = JadwalExcel::bacaSel([['judul' => 'Jadwal', 'sel' => [
            array_values(JadwalExcel::KOLOM),
            ['31/02/2026', 'tiga', 'pagi', '', 'anak', '', 'Perempat final'],
            ['09/12/2026', 1, '', 'Lari 60 m', '', 'KU 10', ''],
        ]]], 2026);

        $this->assertNull($baca['galat']);
        $this->assertSame([
            'Tanggal "31/02/2026" belum terbaca. Tulis seperti 09/12/2026.',
            'Nomor heat "tiga" belum benar. Tulis angka 1 sampai 99.',
            'Waktu mulai "pagi" belum terbaca. Tulis seperti 07.00.',
            'Nomor lomba belum diisi. Tulis seperti Lari 60 m.',
            'Putra/Putri "anak" belum terbaca. Tulis Putra, Putri, atau Mixed.',
            'KU belum diisi. Tulis seperti KU 8.',
            'Babak "Perempat final" belum terbaca. Tulis Penyisihan, Semi final, atau Final.',
        ], $baca['baris'][0]['galat']);
        $this->assertSame([
            'Waktu mulai belum diisi. Tulis jamnya, misalnya 07.00.',
            'Putra/Putri belum diisi. Tulis Putra, Putri, atau Mixed.',
            'Babak belum diisi. Tulis Penyisihan, Semi final, atau Final.',
        ], $baca['baris'][1]['galat']);
    }

    public function testBerkasTanpaJudulAtauTanpaBaris(): void
    {
        $tanpaJudul = JadwalExcel::bacaSel([['judul' => 'Sheet1', 'sel' => [['Nama', 'Sekolah'], ['Atlet Karangan', 'SD Karangan']]]], 2026);
        $this->assertSame([], $tanpaJudul['baris']);
        $this->assertStringStartsWith('Judul kolom tidak ditemukan.', (string) $tanpaJudul['galat']);

        $kosong = JadwalExcel::bacaSel([['judul' => 'Jadwal', 'sel' => [array_values(JadwalExcel::KOLOM), ['', '', '']]]], 2026);
        $this->assertStringStartsWith('Berkas belum berisi baris jadwal', (string) $kosong['galat']);
    }

    // ---------- Unduhan ----------

    public function testBarisUnduhanSatuPerSeriUrutTanggalDanWaktu(): void
    {
        $babak = [
            $this->babak(['id' => 1, 'nomor' => 'Lari 60 m', 'babak' => 'Final', 'tanggal' => '2026-12-09', 'jam' => '10:00']),
            $this->babak(['id' => 2, 'nomor' => 'Lari 40 m', 'jenis_kelamin' => 'Putri', 'kelompok_umur' => 'KU 8', 'babak' => 'Penyisihan seri 1', 'tanggal' => '2026-12-09', 'jam' => '07:00', 'jam_seri' => [2 => '07:05', 3 => '07:10'], 'jumlah_seri' => 3]),
            $this->babak(['id' => 3, 'babak' => 'Semifinal', 'tanggal' => null, 'jam' => null]),
            $this->babak(['id' => 4, 'nomor' => 'Frog Jump', 'babak' => 'Final', 'tanggal' => '2026-12-10', 'jam' => '07:00']),
        ];

        $this->assertSame([
            ['tanggal' => '09/12/2026', 'seri' => 1, 'jam' => '07.00', 'nomor' => 'Lari 40 m', 'kategori' => 'Putri', 'ku' => 'KU 8', 'babak' => 'Penyisihan'],
            ['tanggal' => '09/12/2026', 'seri' => 2, 'jam' => '07.05', 'nomor' => 'Lari 40 m', 'kategori' => 'Putri', 'ku' => 'KU 8', 'babak' => 'Penyisihan'],
            ['tanggal' => '09/12/2026', 'seri' => 3, 'jam' => '07.10', 'nomor' => 'Lari 40 m', 'kategori' => 'Putri', 'ku' => 'KU 8', 'babak' => 'Penyisihan'],
            ['tanggal' => '09/12/2026', 'seri' => 1, 'jam' => '10.00', 'nomor' => 'Lari 60 m', 'kategori' => 'Putra', 'ku' => 'KU 10', 'babak' => 'Final'],
            ['tanggal' => '10/12/2026', 'seri' => 1, 'jam' => '07.00', 'nomor' => 'Frog Jump', 'kategori' => 'Putra', 'ku' => 'KU 10', 'babak' => 'Final'],
        ], JadwalExcel::barisEkspor($babak));
    }

    public function testBerkasUnduhanBisaDibacaUlang(): void
    {
        $babak = [$this->babak(['tanggal' => '2026-12-09', 'jam' => '07:00', 'jam_seri' => [2 => '07:05'], 'babak' => 'Penyisihan'])];
        $jalur = tempnam(sys_get_temp_dir(), 'jadwal-') . '.xlsx';

        try {
            file_put_contents($jalur, JadwalExcel::ekspor($babak)->isi());
            $baca = JadwalExcel::bacaBerkas($jalur, 2026);
        } finally {
            @unlink($jalur);
        }

        $this->assertNull($baca['galat']);
        $this->assertSame([
            ['2026-12-09', 1, '07:00', 'Lari 60 m', 'putra', 'KU 10', 'Penyisihan', []],
            ['2026-12-09', 2, '07:05', 'Lari 60 m', 'putra', 'KU 10', 'Penyisihan', []],
        ], array_map($this->inti(...), $baca['baris']));

        // Contoh kosong: judul kolom yang sama, tanpa baris jadwal, dengan lembar Petunjuk.
        $buku = JadwalExcel::contoh()->lembar();
        $this->assertSame(['Jadwal', 'Petunjuk'], $buku->getSheetNames());
        $this->assertSame([array_values(JadwalExcel::KOLOM)], $buku->getSheet(0)->toArray());

        $rusak = tempnam(sys_get_temp_dir(), 'jadwal-');
        file_put_contents($rusak, "\x00\x01\x02bukan excel");

        try {
            $this->assertNotNull(JadwalExcel::bacaBerkas($rusak, 2026)['galat']);
        } finally {
            @unlink($rusak);
        }
    }

    // ---------- Sesi, butir, dan petunjuk (F13-04) ----------

    public function testSesiBernomorLintasHari(): void
    {
        // K219: nomor menurut tanggal lalu jam, berlanjut ke hari berikutnya, apa pun urutan masuknya.
        $sesi = SesiLomba::beriNomor([
            ['id' => 3, 'tanggal' => '2026-12-10', 'keterangan' => 'Sore', 'jam' => '14:00'],
            ['id' => 1, 'tanggal' => '2026-12-09', 'keterangan' => 'Sore', 'jam' => '14:00'],
            ['id' => 4, 'tanggal' => '2026-12-10', 'keterangan' => 'Pagi', 'jam' => '07:00'],
            ['id' => 2, 'tanggal' => '2026-12-09', 'keterangan' => 'Pagi', 'jam' => '07:00'],
            ['id' => 5, 'tanggal' => '2026-12-09', 'keterangan' => 'Malam', 'jam' => '19:00'],
        ]);
        $this->assertSame([2, 1, 5, 4, 3], array_column($sesi, 'id'));
        $this->assertSame([1, 2, 3, 4, 5], array_column($sesi, 'nomor'));
        $this->assertSame('Sesi 4', SesiLomba::nama($sesi[3]));
    }

    public function testBarisMasukSesiMenurutJam(): void
    {
        $sesiHari = [
            ['id' => 1, 'tanggal' => '2026-12-09', 'keterangan' => 'Pagi', 'jam' => '07:00', 'nomor' => 3],
            ['id' => 2, 'tanggal' => '2026-12-09', 'keterangan' => '', 'jam' => '14:00', 'nomor' => 4],
        ];
        $baris = static fn (string $kunci, string $jenis, ?string $jam): array => ['jenis' => $jenis, 'kunci' => $kunci, 'jam' => $jam];
        $grup  = SesiLomba::kelompokkan([
            $baris('babak-1', 'babak', '06:30'),
            $baris('babak-2', 'babak', '08:00'),
            $baris('butir-1', 'upp', '11:30'),
            $baris('babak-3', 'babak', '14:00'),
            $baris('butir-2', 'ishoma', null),
            $baris('babak-4', 'babak', null),
        ], $sesiHari);

        $this->assertSame(['sesi-3', 'sesi-4', 'tanpa-jam'], array_column($grup, 'kunci'));
        // Lebih awal dari sesi pertama ikut sesi pertama; ISHOMA tanpa jam di akhir sesi pertama.
        $this->assertSame(['babak-1', 'babak-2', 'butir-1', 'butir-2'], array_column($grup[0]['baris'], 'kunci'));
        $this->assertSame(['babak-3'], array_column($grup[1]['baris'], 'kunci'));
        $this->assertSame(['babak-4'], array_column($grup[2]['baris'], 'kunci'));
        $this->assertSame('Sesi 3 (Pagi) · mulai 07.00', SesiLomba::judul($grup[0]));
        $this->assertSame('Sesi 4 · mulai 14.00', SesiLomba::judul($grup[1]));
        $this->assertSame('Jam menyusul', SesiLomba::judul($grup[2]));

        // Hari tanpa sesi: satu kelompok tanpa judul. Sesi kosong dilewati.
        $tanpa = SesiLomba::kelompokkan([$baris('babak-1', 'babak', '08:00')], []);
        $this->assertSame(['semua'], array_column($tanpa, 'kunci'));
        $this->assertSame('', SesiLomba::judul($tanpa[0]));
        $this->assertSame(['sesi-4'], array_column(SesiLomba::kelompokkan([$baris('babak-1', 'babak', '15:00')], $sesiHari), 'kunci'));
    }

    public function testPeriksaSesi(): void
    {
        $sah = SesiLomba::periksa(['tanggal' => '09/12/2026', 'keterangan' => '  Pagi  hari ', 'jam_mulai' => '7.00']);
        $this->assertSame([], $sah['galat']);
        $this->assertSame(['tanggal' => '2026-12-09', 'keterangan' => 'Pagi hari', 'jam_mulai' => '07:00:00'], $sah['data']);

        $salah = SesiLomba::periksa(['tanggal' => '', 'keterangan' => str_repeat('a', SesiLomba::KETERANGAN_MAKSIMAL + 1), 'jam_mulai' => '7 pagi']);
        $this->assertSame(['tanggal', 'jam_mulai', 'keterangan'], array_keys($salah['galat']));
        $this->assertStringContainsString('Pilih hari', $salah['galat']['tanggal']);

        // Di luar hari lomba (K218): pesan menyebut rentang dan langkah berikutnya.
        $luar = SesiLomba::periksa(['tanggal' => '2026-12-13', 'jam_mulai' => '07:00'], ['2026-12-09', '2026-12-10']);
        $this->assertSame('Tanggal Minggu, 13 Desember 2026 di luar hari lomba (Rabu, 9 Desember 2026 sampai Kamis, 10 Desember 2026). Pilih salah satu hari lomba, atau ubah tanggal acara di Pengaturan > Acara.', $luar['galat']['tanggal']);
    }

    public function testPeriksaButirUppIshomaKomponen(): void
    {
        $periksa = static fn (array $isian): array => ButirJadwal::periksa($isian, [], [10, 11], [7]);

        // UPP harus berisi nomor atau teks; nomor yang tidak sah dibuang.
        $kosong = $periksa(['jenis' => 'upp', 'tanggal' => '2026-12-09', 'jam' => '11.30', 'nomor' => ['99'], 'teks' => '']);
        $this->assertSame(['nomor'], array_keys($kosong['galat']));
        $this->assertStringContainsString('UPP belum berisi', $kosong['galat']['nomor']);
        $upp = $periksa(['jenis' => 'upp', 'tanggal' => '2026-12-09', 'jam' => '11.30', 'nomor' => ['10', '11', '10', '99'], 'teks' => '']);
        $this->assertSame([], $upp['galat']);
        $this->assertSame('[10,11]', $upp['data']['nomor']);
        $this->assertSame('11:30:00', $upp['data']['jam']);
        $this->assertSame([], $periksa(['jenis' => 'upp', 'tanggal' => '2026-12-09', 'jam' => '16:00', 'teks' => 'Juara Umum KU 10'])['galat']);

        // ISHOMA boleh tanpa jam; UPP tidak.
        $this->assertSame([], $periksa(['jenis' => 'ishoma', 'tanggal' => '2026-12-09', 'jam' => ''])['galat']);
        $this->assertArrayHasKey('jam', $periksa(['jenis' => 'upp', 'tanggal' => '2026-12-09', 'jam' => '', 'teks' => 'x'])['galat']);

        // Komponen: babak Trilomba yang sah, nama, dan nomor acara angka.
        $komponen = $periksa(['jenis' => 'komponen', 'tanggal' => '2026-12-09', 'jam' => '08.15', 'babak_id' => '7', 'komponen' => 'Lompat Jauh', 'nomor_acara' => '109']);
        $this->assertSame([], $komponen['galat']);
        $this->assertSame([7, 'Lompat Jauh', 109], [$komponen['data']['babak_id'], $komponen['data']['komponen'], $komponen['data']['nomor_acara']]);
        $this->assertSame(['babak_id', 'komponen', 'nomor_acara'], array_keys($periksa(['jenis' => 'komponen', 'tanggal' => '2026-12-09', 'jam' => '08.15', 'babak_id' => '8', 'komponen' => '', 'nomor_acara' => 'A'])['galat']));
        $this->assertArrayHasKey('jenis', $periksa(['jenis' => 'lain'])['galat']);

        // Isi UPP: putra dan putri nomor yang sama digabung, teks di akhir.
        $this->assertSame('Lari 1000 m Putra dan Putri KU 12, Tolak Peluru Putra KU 12, Juara Umum', ButirJadwal::isiUpp([
            ['nama' => 'Lari 1000 m', 'kategori' => 'putra', 'kelompok_umur' => 'KU 12'],
            ['nama' => 'Lari 1000 m', 'kategori' => 'putri', 'kelompok_umur' => 'KU 12'],
            ['nama' => 'Tolak Peluru', 'kategori' => 'putra', 'kelompok_umur' => 'KU 12'],
        ], 'Juara Umum'));
        $this->assertSame('Trilomba (60 m)', ButirJadwal::judul(['jenis' => 'komponen', 'komponen' => '60 m'], 'Trilomba'));
    }

    public function testJamTidakUrutMenurutNomorAcara(): void
    {
        // K218 butir 4: Hari 1 acara 107–110 (07.50, 08.35, 08.15, 08.15).
        $baris = static fn (int $acara, string $jam): array => ['jenis' => 'babak', 'kunci' => 'babak-' . $acara, 'jam' => $jam, 'nomor_acara' => $acara];
        $tidak = JadwalPertandingan::jamTidakUrut([
            $baris(108, '08:35'), $baris(107, '07:50'), $baris(109, '08:15'), $baris(110, '08:15'), $baris(111, '09:30'),
            ['jenis' => 'upp', 'kunci' => 'butir-1', 'jam' => '07:00', 'nomor_acara' => null],
        ]);
        $this->assertSame(['babak-109'], array_column($tidak, 'kunci'));
        $this->assertSame([109, '08:15', 108, '08:35'], [$tidak[0]['nomor'], $tidak[0]['jam'], $tidak[0]['nomor_sebelum'], $tidak[0]['jam_sebelum']]);

        // Baris Pa/Pi bernomor sama tidak saling menandai.
        $this->assertSame([], JadwalPertandingan::jamTidakUrut([$baris(139, '07:00'), $baris(139, '07:00'), $baris(140, '07:00')]));
    }

    public function testNomorAcaraBolehSamaHanyaUntukPaPiDanKomponen(): void
    {
        $babak = static fn (int $pemilik, string $kategori, string $waktu = '2026-12-11 07:00', string $pasangan = 'jalan cepat 2000 m|ku 15|final'): array => ['jenis' => 'babak', 'pemilik' => $pemilik, 'pasangan' => $pasangan, 'kategori' => $kategori, 'waktu' => $waktu];
        $komponen = static fn (int $pemilik): array => ['jenis' => 'komponen', 'pemilik' => $pemilik, 'pasangan' => '', 'kategori' => '', 'waktu' => ''];

        $this->assertTrue(JadwalPertandingan::bolehBersama([$babak(1, 'putra'), $babak(2, 'putri')]));
        $this->assertFalse(JadwalPertandingan::bolehBersama([$babak(1, 'putra'), $babak(2, 'putra')]));
        $this->assertFalse(JadwalPertandingan::bolehBersama([$babak(1, 'putra'), $babak(2, 'putri', '2026-12-11 07:20')]), 'Jam beda: bukan baris Pa/Pi.');
        $this->assertFalse(JadwalPertandingan::bolehBersama([$babak(1, 'putra'), $babak(2, 'putri', '2026-12-11 07:00', 'lompat tinggi|ku 15|final')]));
        $this->assertFalse(JadwalPertandingan::bolehBersama([$babak(1, 'putra', '2026-12-11 '), $babak(2, 'putri', '2026-12-11 ')]), 'Tanpa jam belum pasti Pa/Pi.');
        $this->assertFalse(JadwalPertandingan::bolehBersama([$babak(1, 'putra'), $babak(2, 'putri'), $babak(3, 'mix')]));

        // K221: babak Trilomba dengan satu komponennya, bukan komponen babak lain.
        $this->assertTrue(JadwalPertandingan::bolehBersama([$babak(7, 'putri', '', ''), $komponen(7)]));
        $this->assertFalse(JadwalPertandingan::bolehBersama([$babak(8, 'putra', '', ''), $komponen(7)]));
        $this->assertFalse(JadwalPertandingan::bolehBersama([$komponen(7), $komponen(7)]));
    }

    public function testLembarSesiDanAcaraLainDiExcel(): void
    {
        $sesi  = [['id' => 1, 'tanggal' => '2026-12-09', 'keterangan' => 'Pagi', 'jam' => '07:00', 'nomor' => 1]];
        $butir = [
            ['jenis' => 'ishoma', 'tanggal' => '2026-12-09', 'jam' => null, 'nomor_acara' => null, 'judul' => 'ISHOMA — Istirahat, Sholat, dan Makan', 'isi' => ''],
            ['jenis' => 'upp', 'tanggal' => '2026-12-09', 'jam' => '11:30', 'nomor_acara' => null, 'judul' => 'UPP (upacara penyerahan piala)', 'isi' => 'Lari 1000 m Putra dan Putri KU 12'],
            ['jenis' => 'komponen', 'tanggal' => '2026-12-09', 'jam' => '07:30', 'nomor_acara' => 105, 'judul' => 'Trilomba (60 m)', 'isi' => 'Putri · KU 12 · Final'],
        ];

        $this->assertSame([
            ['tanggal' => '09/12/2026', 'jam' => '07.00', 'jenis' => 'Sesi 1', 'acara' => '', 'isi' => 'Pagi'],
            ['tanggal' => '09/12/2026', 'jam' => '07.30', 'jenis' => 'Komponen Trilomba', 'acara' => '105', 'isi' => 'Trilomba (60 m) · Putri · KU 12 · Final'],
            ['tanggal' => '09/12/2026', 'jam' => '11.30', 'jenis' => 'UPP (upacara penyerahan piala)', 'acara' => '', 'isi' => 'Lari 1000 m Putra dan Putri KU 12'],
            ['tanggal' => '09/12/2026', 'jam' => '', 'jenis' => 'ISHOMA — Istirahat, Sholat, dan Makan', 'acara' => '', 'isi' => ''],
        ], JadwalExcel::barisSesiButir($sesi, $butir));

        // Lembar tambahan tidak terbaca sebagai jadwal saat Excel unduhan diunggah lagi.
        $buku = JadwalExcel::ekspor([], $sesi, $butir)->lembar();
        $this->assertSame(['Jadwal', 'Sesi dan acara lain', 'Petunjuk'], $buku->getSheetNames());
        $this->assertSame([], JadwalExcel::bacaSel([['judul' => 'Sesi dan acara lain', 'sel' => $buku->getSheet(1)->toArray()]], 2026)['baris']);

        // K240: kolom nomor 101, 102, … berjudul "Kode".
        $this->assertSame(['Tanggal', 'Jam', 'Jenis', 'Kode', 'Isi'], $buku->getSheet(1)->rangeToArray('A1:E1')[0]);
    }

    public function testKolomKodeAtauAcaraLamaTidakMengganggu(): void
    {
        // Berkas panitia dengan kolom Kode (K240) atau judul lama "Acara"/"No. Acara"
        // tetap terbaca; kodenya sendiri tidak diubah lewat Excel.
        foreach (['Kode', 'Acara', 'No. Acara'] as $judul) {
            $baca = JadwalExcel::bacaSel([['judul' => 'Jadwal', 'sel' => [
                [$judul, 'Tanggal', 'Waktu mulai', 'Nomor lomba', 'Putra/Putri', 'KU', 'Babak'],
                ['101', '09/12/2026', '07.00', 'Lari 40 m', 'Putri', 'KU 8', 'Penyisihan'],
            ]]], 2026);

            $this->assertNull($baca['galat'], $judul);
            $this->assertCount(1, $baca['baris'], $judul);
            $this->assertSame(['2026-12-09', '07:00', 'Lari 40 m'], [$baca['baris'][0]['tanggal'], $baca['baris'][0]['jam'], $baca['baris'][0]['nomor']], $judul);
        }

        // Lembar "Sesi dan acara lain" unduhan lama (kolom "Acara") tetap dilewati.
        $this->assertSame([], JadwalExcel::bacaSel([['judul' => 'Sesi dan acara lain', 'sel' => [
            ['Tanggal', 'Jam', 'Jenis', 'Acara', 'Isi'],
            ['09/12/2026', '07.30', 'Komponen Trilomba', '105', 'Trilomba (60 m)'],
        ]]], 2026)['baris']);
    }

    public function testRapatNomorDanKu(): void
    {
        $this->assertSame(ImporJadwal::rapatNomor('Lari 40 m'), ImporJadwal::rapatNomor('40 m'));
        $this->assertSame(ImporJadwal::rapatNomor('Lari 60 m'), ImporJadwal::rapatNomor('60M'));
        $this->assertSame(ImporJadwal::rapatNomor('Estafet 8 × 50 m'), ImporJadwal::rapatNomor('Estafet 8 X 50 m'));
        $this->assertSame(ImporJadwal::rapatNomor('Turbo Throw'), ImporJadwal::rapatNomor('Lempar Turbo'));
        $this->assertSame(ImporJadwal::rapatNomor("Kanga's Escape"), ImporJadwal::rapatNomor('Beregu Kanga Escape'));
        $this->assertSame(ImporJadwal::rapatNomor('Lari 1000 m'), ImporJadwal::rapatNomor('1000 meter'));
        $this->assertNotSame(ImporJadwal::rapatNomor('Lari 100 m'), ImporJadwal::rapatNomor('Lari 1000 m'));

        foreach (['KU 8', 'ku8', '8', 'KU-8', 'U8'] as $isian) {
            $this->assertSame('8', ImporJadwal::rapatKu($isian));
        }

        $this->assertNotSame(ImporJadwal::rapatKu('KU 10'), ImporJadwal::rapatKu('KU 12'));
    }

    // ---------- Pembantu ----------

    /**
     * @param array<string, mixed> $baris
     *
     * @return list<mixed>
     */
    private function inti(array $baris): array
    {
        return [$baris['tanggal'], $baris['seri'], $baris['jam'], $baris['nomor'], $baris['kategori'], $baris['ku'], $baris['babak'], $baris['galat']];
    }

    /**
     * Babak seperti `JadwalPertandingan::semua()`.
     *
     * @param array<string, mixed> $isi
     *
     * @return array<string, mixed>
     */
    private function babak(array $isi): array
    {
        return $isi + [
            'id' => 1, 'nomor_id' => 1, 'nomor' => 'Lari 60 m', 'nomor_lengkap' => 'Lari 60 m putra', 'kategori' => 'putra', 'jenis_kelamin' => 'Putra',
            'kelompok_umur_id' => 1, 'kelompok_umur' => 'KU 10', 'babak' => 'Penyisihan', 'final' => false, 'tanggal' => '2026-12-09', 'jam' => '07:00',
            'jam_seri' => [], 'jumlah_seri' => null, 'lokasi' => '', 'nomor_acara' => null, 'terbit' => false, 'ada_hasil' => false, 'seri_dikunci' => false,
        ];
    }
}
