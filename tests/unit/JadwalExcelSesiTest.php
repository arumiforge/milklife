<?php

use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\SesiLomba;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Excel jadwal panitia, sesi, dan UPP tanpa basis data (F12-11, K208, K209):
 * pembacaan sel yang pemaaf, baris judul, baris bermasalah, format unduhan,
 * pengelompokan sesi, dan daftar UPP.
 *
 * @internal
 */
final class JadwalExcelSesiTest extends CIUnitTestCase
{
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
            'Nomor seri "tiga" belum benar. Tulis angka 1 sampai 99.',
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

    // ---------- Sesi dan UPP ----------

    public function testSesiDariJamMulaiDanUppDiAntaraSesi(): void
    {
        $sesi = ['sesi' => [['nama' => 'Sesi pagi', 'jam' => '07:00'], ['nama' => 'Sesi siang', 'jam' => '13:00']], 'jam_upp' => '12:00'];
        $grup = SesiLomba::kelompokkan([
            $this->babak(['id' => 1, 'nomor_id' => 10, 'nomor' => 'Turbo Throw', 'babak' => 'Final', 'final' => true, 'jam' => '06:30', 'terbit' => true, 'ada_hasil' => true]),
            $this->babak(['id' => 2, 'nomor_id' => 11, 'babak' => 'Penyisihan', 'jam' => '08:00']),
            $this->babak(['id' => 3, 'nomor_id' => 12, 'nomor' => 'Frog Jump', 'jenis_kelamin' => 'Putri', 'babak' => 'Final', 'final' => true, 'jam' => '12:59']),
            $this->babak(['id' => 4, 'nomor_id' => 11, 'babak' => 'Final', 'final' => true, 'jam' => '13:00']),
            $this->babak(['id' => 5, 'nomor_id' => 13, 'babak' => 'Final', 'final' => true, 'jam' => null]),
        ], $sesi);

        $this->assertSame(['sesi-1', 'upp', 'sesi-2', 'tanpa-jam'], array_column($grup, 'kunci'));
        $this->assertSame([1, 2, 3], array_column($grup[0]['babak'], 'id'));
        $this->assertSame('Sesi pagi · mulai 07.00', SesiLomba::judul($grup[0]));
        $this->assertSame([
            ['nomor_id' => 10, 'label' => 'Turbo Throw Putra KU 10', 'selesai' => true],
            ['nomor_id' => 12, 'label' => 'Frog Jump Putri KU 10', 'selesai' => false],
        ], $grup[1]['nomor']);
        $this->assertSame('UPP (upacara penyerahan piala) · pukul 12.00', SesiLomba::judul($grup[1]));
        $this->assertSame([4], array_column($grup[2]['babak'], 'id'));
        $this->assertSame('Jam menyusul', SesiLomba::judul($grup[3]));

        // Tanpa Final di sesi pertama, atau tanpa sesi kedua: tanpa blok UPP.
        $this->assertSame(['sesi-1', 'sesi-2'], array_column(SesiLomba::kelompokkan([$this->babak(['jam' => '08:00']), $this->babak(['jam' => '14:00', 'babak' => 'Final', 'final' => true])], $sesi), 'kunci'));
        $this->assertSame(['sesi-1'], array_column(SesiLomba::kelompokkan([$this->babak(['jam' => '08:00', 'babak' => 'Final', 'final' => true])], $sesi), 'kunci'));
        $this->assertSame([], SesiLomba::kelompokkan([], $sesi));

        // Nama babak lama "Final A" tetap dikenali sebagai Final; satu nomor sekali saja.
        $this->assertSame([10], array_column(SesiLomba::daftarUpp([$this->babak(['nomor_id' => 10, 'babak' => 'Final A']), $this->babak(['nomor_id' => 10, 'babak' => 'Final', 'final' => true])]), 'nomor_id'));
    }

    public function testPeriksaPengaturanSesi(): void
    {
        $sah = SesiLomba::periksa(['nama1' => ' Sesi  pagi ', 'jam1' => '7.00', 'nama2' => 'Sesi siang', 'jam2' => '13:30', 'jam_upp' => '12.15']);
        $this->assertSame([], $sah['galat']);
        $this->assertSame(['nama1' => 'Sesi pagi', 'jam1' => '07:00', 'nama2' => 'Sesi siang', 'jam2' => '13:30', 'jamUpp' => '12:15'], $sah['data']);

        $salah = SesiLomba::periksa(['nama1' => '', 'jam1' => '13:00', 'nama2' => str_repeat('a', 31), 'jam2' => '12:00', 'jam_upp' => 'siang']);
        $this->assertSame(['nama1', 'nama2', 'jam2', 'jam_upp'], array_keys($salah['galat']));
        $this->assertSame('Sesi kedua harus mulai sesudah sesi pertama. Ubah jam mulainya.', $salah['galat']['jam2']);

        $kembar = SesiLomba::periksa(['nama1' => 'Sesi', 'jam1' => '07:00', 'nama2' => 'sesi', 'jam2' => '13:00']);
        $this->assertSame(['nama2'], array_keys($kembar['galat']));
        $this->assertSame('', SesiLomba::periksa(['nama1' => 'A', 'jam1' => '07:00', 'nama2' => 'B', 'jam2' => '13:00'])['data']['jamUpp']);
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
