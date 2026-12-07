<?php

namespace Tests\Support;

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Panel\StatusPembayaran;

/**
 * Data hasil contoh Buku Hasil (F15-15) dan lembar resmi web (F15-16): tujuh
 * nomor dengan beragam Cara start, satu belum terbit. Semua nama dan NISN
 * karangan. Dipakai bersama `PanelDataContoh` di kelas turunan `UjiBasisData`
 * setelah `siapkanDataPanel()`:
 *
 *     use HasilBukuContoh;
 *     use PanelDataContoh;
 *
 *     $this->siapkanHasil();
 *     $this->babak['final'];   // id babak
 *     $this->atlet['P1'];      // id atlet
 */
trait HasilBukuContoh
{
    private const RABU  = '2026-12-09';
    private const KAMIS = '2026-12-10';

    private const SEKOLAH_PANJANG = 'SD NEGERI KARANGAN LAIN DI UJUNG JALAN YANG SANGAT PANJANG SEKALI';

    /**
     * @var array<string, int> id babak
     */
    private array $babak = [];

    /**
     * @var array<string, int> id atlet
     */
    private array $atlet = [];

    /**
     * Data uji:
     * - Lari 60 m putra KU 10: Penyisihan Rabu (101) dua heat berangin, enam
     *   atlet (satu DNS), lima lolos ke Final Kamis (105) satu heat (CR).
     * - Lari 60 m putri KU 10: Start bersama, Final Rabu (102).
     * - Lompat Jauh (Frog Jump diganti nama): lapangan, percobaan dan angin, NM (103).
     * - Lompat Tinggi (Turbo Throw diganti nama): ketinggian O/X/P, Kamis (106).
     * - Kanga's Escape: dua regu, Rabu (104).
     * - Trilomba KU 12 (Lari 60 m putra KU 12 diganti jenis multi), Kamis (107),
     *   komponen Lari 60 m berkode 120.
     * - Lari 80 m putri KU 15: hasil ada tetapi belum terbit, Kamis (108).
     */
    private function siapkanHasil(): void
    {
        $hasil  = new HasilLomba();
        $status = new StatusPembayaran();

        $putra = [];
        for ($i = 1; $i <= 6; $i++) {
            $putra[] = $this->atletPanel(['nama' => 'Atlet Putra ' . $i, 'nomor_dada' => (string) (2000 + $i), 'nomor' => $i <= 3 ? ['lari60putra', 'frog', 'turbo'] : ['lari60putra']]);
        }
        $putri = [];
        for ($i = 1; $i <= 2; $i++) {
            $putri[] = $this->atletPanel(['nama' => 'Atlet Putri ' . $i, 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor_dada' => (string) (2100 + $i), 'nomor' => ['lari60putri']]);
        }
        $kangaMaju = [];
        for ($i = 1; $i <= 5; $i++) {
            $kangaMaju[] = $this->atletPanel(['nama' => 'Kanga Maju ' . $i, 'nomor_dada' => (string) (2200 + $i), 'nomor' => ['kanga']]);
        }
        $ku12 = [];
        for ($i = 1; $i <= 2; $i++) {
            $ku12[] = $this->atletPanel(['nama' => 'Atlet Tri ' . $i, 'ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor_dada' => (string) (3000 + $i), 'nomor' => ['lari60putraKu12']]);
        }
        $ku15 = [$this->atletPanel(['nama' => 'Atlet Delapan Puluh', 'ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor_dada' => '4001', 'nomor' => ['lari80putri']])];

        $maju = $this->buatPendaftaranPanel(['atlet' => [...$putra, ...$putri, ...$kangaMaju, ...$ku12, ...$ku15]]);
        $lain = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => self::SEKOLAH_PANJANG], 'atlet' => [
            $this->atletPanel(['nama' => 'Atlet Putri Lain', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor_dada' => '2150', 'nomor' => ['lari60putri']]),
            ...array_map(fn (int $i): array => $this->atletPanel(['nama' => 'Kanga Lain ' . $i, 'nomor_dada' => (string) (2250 + $i), 'nomor' => ['kanga']]), [1, 2, 3, 4]),
        ]]);
        $status->tandaiLunas($maju['id']);
        $status->tandaiLunas($lain['id']);

        foreach ($this->db->table('atlet')->select('id, nama')->get()->getResultArray() as $a) {
            $this->atlet[(string) $a['nama']] = (int) $a['id'];
        }
        for ($i = 1; $i <= 6; $i++) {
            $this->atlet['P' . $i] = $this->atlet['Atlet Putra ' . $i];
        }

        // Nomor: cara start, nama lapangan, dan Trilomba.
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putri'])->update(['cara_start' => 'bersama']);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['frog'])->update(['nama' => 'Lompat Jauh', 'cara_start' => 'lapangan', 'jenis_hasil' => 'jarak', 'jumlah_percobaan' => 3]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['turbo'])->update(['nama' => 'Lompat Tinggi', 'cara_start' => 'lapangan', 'jenis_hasil' => 'jarak']);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['kanga'])->update(['cara_start' => 'lintasan']);
        $sekarang = date('Y-m-d H:i:s');
        $this->db->table('tabel_skor')->insert(['kode' => 'trilomba-karangan', 'nama' => 'Trilomba Karangan', 'komponen' => json_encode([
            ['kode' => 'lari-60', 'nama' => 'Lari 60 m', 'jenis' => 'waktu'], ['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh', 'jenis' => 'jarak'],
        ]), 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        $this->db->table('nomor_lomba')->where('id', $this->idInduk['lari60putraKu12'])->update(['nama' => 'Trilomba', 'jenis_hasil' => 'multi', 'tabel_skor_id' => (int) $this->db->insertID(), 'cara_start' => 'lintasan']);

        $babak = function (string $kunci, string $nomor, string $nama, string $tanggal, int $kode, array $ubah = []) use ($hasil): int {
            $id = $hasil->tambahBabak($this->idInduk[$nomor], $nama, $nama === 'Final', 'kosong')['id'];
            $this->db->table('babak')->where('id', $id)->update(['tanggal' => $tanggal, 'jam_mulai' => '08:00:00', 'nomor_acara' => $kode] + $ubah);

            return $this->babak[$kunci] = $id;
        };
        $tulis = function (int $babak, array $baris): void {
            foreach ($baris as $b) {
                $this->db->table('hasil')->insert($b + ['babak_id' => $babak, 'dibuat_pada' => date('Y-m-d H:i:s'), 'diubah_pada' => date('Y-m-d H:i:s')]);
            }
        };

        // Lari 60 m putra: Penyisihan dua heat, Final satu heat.
        $pen = $babak('penyisihan', 'lari60putra', 'Penyisihan', self::RABU, 101, ['angin_seri' => json_encode(['1' => '+1.2', '2' => '-0.5'])]);
        $tulis($pen, [
            ['atlet_id' => $this->atlet['P1'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 987, 'peringkat' => 1],
            ['atlet_id' => $this->atlet['P2'], 'seri' => 1, 'lintasan' => 5, 'prestasi' => 1020, 'peringkat' => 3],
            ['atlet_id' => $this->atlet['P3'], 'seri' => 1, 'lintasan' => 3, 'prestasi' => 1050, 'peringkat' => 5],
            ['atlet_id' => $this->atlet['P4'], 'seri' => 2, 'lintasan' => 4, 'prestasi' => 1001, 'peringkat' => 2],
            ['atlet_id' => $this->atlet['P5'], 'seri' => 2, 'lintasan' => 5, 'prestasi' => 1035, 'peringkat' => 4],
            ['atlet_id' => $this->atlet['P6'], 'seri' => 2, 'lintasan' => 3, 'keterangan' => 'DNS'],
        ]);
        $fin = $babak('final', 'lari60putra', 'Final', self::KAMIS, 105, ['angin_seri' => json_encode(['1' => '+0.8'])]);
        $tulis($fin, [
            ['atlet_id' => $this->atlet['P1'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 980, 'peringkat' => 1],
            ['atlet_id' => $this->atlet['P4'], 'seri' => 1, 'lintasan' => 5, 'prestasi' => 995, 'peringkat' => 2],
            ['atlet_id' => $this->atlet['P2'], 'seri' => 1, 'lintasan' => 3, 'prestasi' => 1010, 'peringkat' => 3],
            ['atlet_id' => $this->atlet['P5'], 'seri' => 1, 'lintasan' => 6, 'prestasi' => 1030, 'peringkat' => 4],
            ['atlet_id' => $this->atlet['P3'], 'seri' => 1, 'lintasan' => 2, 'prestasi' => 1045, 'peringkat' => 5],
        ]);

        // Lari 60 m putri: start bersama, juara dari sekolah lain.
        $tulis($babak('putri', 'lari60putri', 'Final', self::RABU, 102), [
            ['atlet_id' => $this->atlet['Atlet Putri Lain'], 'seri' => 1, 'lintasan' => 1, 'prestasi' => 1100, 'peringkat' => 1],
            ['atlet_id' => $this->atlet['Atlet Putri 1'], 'seri' => 1, 'lintasan' => 2, 'prestasi' => 1150, 'peringkat' => 2],
            ['atlet_id' => $this->atlet['Atlet Putri 2'], 'seri' => 1, 'lintasan' => 3, 'prestasi' => 1200, 'peringkat' => 3],
        ]);

        // Lompat Jauh: percobaan, angin per lompatan, NM.
        $tulis($babak('lj', 'frog', 'Final', self::RABU, 103), [
            ['atlet_id' => $this->atlet['P1'], 'lintasan' => 1, 'prestasi' => 350, 'peringkat' => 1, 'percobaan' => json_encode([345, 'X', 350]), 'angin_percobaan' => json_encode(['+1.0', null, '-0.3'])],
            ['atlet_id' => $this->atlet['P2'], 'lintasan' => 2, 'prestasi' => 310, 'peringkat' => 2, 'percobaan' => json_encode([310, 300, 'X'])],
            ['atlet_id' => $this->atlet['P3'], 'lintasan' => 3, 'keterangan' => 'NM', 'percobaan' => json_encode(['X', 'X', 'X'])],
        ]);

        // Lompat Tinggi: ketinggian dan tanda.
        $tulis($babak('tinggi', 'turbo', 'Final', self::KAMIS, 106, ['ketinggian' => json_encode([100, 105, 110])]), [
            ['atlet_id' => $this->atlet['P1'], 'lintasan' => 1, 'prestasi' => 105, 'peringkat' => 1, 'ketinggian' => json_encode(['100' => 'O', '105' => 'XO', '110' => 'XXX'])],
            ['atlet_id' => $this->atlet['P2'], 'lintasan' => 2, 'prestasi' => 100, 'peringkat' => 2, 'ketinggian' => json_encode(['100' => 'O', '105' => 'XXX'])],
        ]);

        // Kanga's Escape: dua regu.
        $tulis($babak('kanga', 'kanga', 'Final', self::RABU, 104), [
            ['atlet_id' => null, 'pendaftaran_id' => $maju['id'], 'regu' => 'A', 'seri' => 1, 'lintasan' => 4, 'prestasi' => 3050, 'peringkat' => 1],
            ['atlet_id' => null, 'pendaftaran_id' => $lain['id'], 'regu' => 'A', 'seri' => 1, 'lintasan' => 5, 'prestasi' => 3120, 'peringkat' => 2],
        ]);

        // Trilomba KU 12: poin per komponen.
        $tri = $babak('tri', 'lari60putraKu12', 'Final', self::KAMIS, 107);
        $tulis($tri, [
            ['atlet_id' => $this->atlet['Atlet Tri 1'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 1000, 'peringkat' => 1, 'rincian' => json_encode(['lari-60' => ['prestasi' => 910, 'poin' => 600, 'luar' => null], 'lompat-jauh' => ['prestasi' => 320, 'poin' => 400, 'luar' => null]])],
            ['atlet_id' => $this->atlet['Atlet Tri 2'], 'seri' => 1, 'lintasan' => 5, 'prestasi' => 950, 'peringkat' => 2, 'rincian' => json_encode(['lari-60' => ['prestasi' => 940, 'poin' => 450, 'luar' => null], 'lompat-jauh' => ['prestasi' => 380, 'poin' => 500, 'luar' => null]])],
        ]);
        $this->db->table('butir_jadwal')->insert(['jenis' => 'komponen', 'tanggal' => self::KAMIS, 'jam' => '09:00:00', 'nomor_acara' => 120, 'babak_id' => $tri, 'komponen' => 'Lari 60 m', 'teks' => '', 'nomor' => null, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);

        // Lari 80 m putri KU 15: ada hasil, belum terbit.
        $tulis($babak('belum', 'lari80putri', 'Final', self::KAMIS, 108), [
            ['atlet_id' => $this->atlet['Atlet Delapan Puluh'], 'seri' => 1, 'lintasan' => 4, 'prestasi' => 1300, 'peringkat' => 1],
        ]);

        foreach (['lari60putra', 'lari60putri', 'frog', 'turbo', 'kanga', 'lari60putraKu12'] as $n) {
            $hasil->terbitkan($this->idInduk[$n], true);
        }
    }
}
