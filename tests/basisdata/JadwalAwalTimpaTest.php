<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalBawaan;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Pendaftaran\Regu;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\Mock\MockInputOutput;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\UjiBasisData;

/**
 * `php spark jadwal:awal --timpa` (F15-08, K271, K275): jadwal FIKS
 * menimpa jadwal lama (`tests/_support/data/jadwal-seri-2-sebelum-fiks.json`,
 * salinan berkas sebelum F15-08; Lari 400 m KU 15 dihapus dari UPP Jumat 16.00 karena
 * `jadwal:awal` menolak UPP sebelum lombanya, K289) di basis data yang sudah berisi daftar heat
 * dikunci dan hasil uji coba. Nama sekolah dan regu karangan.
 *
 * @internal
 */
final class JadwalAwalTimpaTest extends UjiBasisData
{
    use StreamFilterTrait;

    private const LAMA = SUPPORTPATH . 'data/jadwal-seri-2-sebelum-fiks.json';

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
        CLI::resetInputOutput();
        parent::tearDown();
    }

    public function testBabakBerubahStrukturDitanyakanSatuPerSatu(): void
    {
        $kangaPi = $this->nomor("Kanga's Escape", 'putri');
        $f1Pa    = $this->nomor('Formula 1', 'putra');
        $estafet = $this->nomor('Estafet 8 × 50 m', 'mix');
        $this->reguLunas($kangaPi, 3);
        $this->reguLunas($f1Pa, 2);
        $this->reguLunas($estafet, 2);
        $this->pasangJadwalLama();

        // Final Kanga's Escape putri: daftar heat dikunci dan satu hasil uji coba.
        $finalKanga = $this->babak($kangaPi, 'Final');
        $this->kunciDanUjiCoba($finalKanga);
        $finalF1 = $this->babak($f1Pa, 'Final');
        $f1Lama  = $this->db->table('babak')->where('id', $finalF1)->get()->getRowArray();

        // Penyisihan Estafet KU 10 tidak berubah struktur tetapi dikunci dan berhasil uji coba.
        $penyisihanEstafet = $this->babak($estafet, 'Penyisihan');
        $ujiCoba           = $this->kunciDanUjiCoba($penyisihanEstafet);

        // Kanga putri dan Kanga putra serta F1 putri disetujui; F1 putra ditolak.
        $rencana = (new JadwalBawaan())->rencana(true);
        $this->assertSame([$kangaPi, $f1Pa, $this->nomor("Kanga's Escape", 'putra'), $this->nomor('Formula 1', 'putri')], array_column($rencana['struktur'], 'nomor_id'));
        $this->io->setInputs(['y', 'n', 'y', 'y']);
        $versi = (new JadwalPertandingan())->versiHari('2026-12-10');

        $this->assertSame(EXIT_SUCCESS, service('commands')->run('jadwal:awal', ['timpa' => null, 'ya' => null]));
        // Penjaga versi per hari (F15-36): tab Jadwal pertandingan yang dibuka sebelum penimpaan ditolak.
        $this->assertNotSame($versi, (new JadwalPertandingan())->versiHari('2026-12-10'));
        $keluaran = $this->io->getOutput();

        $this->assertStringContainsString('Berubah struktur (ditanyakan satu per satu):', $keluaran);
        $this->assertStringContainsString("Kanga's Escape putri KU 10 Penyisihan baru di depan Kanga's Escape putri KU 10 Final (3 peserta, daftar heat dikunci, 1 hasil uji coba).", $keluaran);
        $this->assertStringContainsString('Jadwal dan kode diganti, daftar heat dan hasilnya tetap:', $keluaran);
        $this->assertStringContainsString('Estafet 8 × 50 m mix KU 10 Penyisihan: 2 peserta, daftar heat dikunci, 1 hasil uji coba.', $keluaran);
        $this->assertStringContainsString('Tidak disetujui (dilewati):', $keluaran);
        $this->assertStringContainsString('Formula 1 putra KU 10 Final: tidak disetujui, Formula 1 putra KU 10 Penyisihan tidak dibuat', $keluaran);

        // Disetujui: peserta pindah ke Penyisihan baru (urutan pertama), Final kosong dan terbuka.
        $penyisihanKanga = $this->babak($kangaPi, 'Penyisihan');
        $this->assertSame(3, $this->db->table('hasil')->where('babak_id', $penyisihanKanga)->countAllResults());
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $penyisihanKanga)->where('prestasi IS NOT NULL', null, false)->countAllResults());
        $this->assertSame(['Penyisihan', 'Final'], array_column((new HasilLomba())->semuaBabak((new HasilLomba())->nomor($kangaPi)), 'nama'));
        $this->assertJadwal($penyisihanKanga, '2026-12-10', '09:00:00', 131);
        $this->assertJadwal($finalKanga, '2026-12-10', '14:15:00', 138);
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $finalKanga)->countAllResults());
        $final = $this->db->table('babak')->where('id', $finalKanga)->get()->getRowArray();
        $this->assertNull($final['seri_dikunci_pada']);
        $this->assertNull($final['jumlah_seri']);

        // Ditolak: Penyisihan F1 putra tidak dibuat, Final tidak diubah.
        $this->assertSame(1, $this->db->table('babak')->where('nomor_lomba_id', $f1Pa)->countAllResults());
        $this->assertSame($f1Lama, $this->db->table('babak')->where('id', $finalF1)->get()->getRowArray());
        $this->assertSame(2, $this->db->table('hasil')->where('babak_id', $finalF1)->countAllResults());

        // Tidak berubah struktur: jadwal dan kode baru, daftar heat dan hasil uji coba tetap.
        $this->assertJadwal($penyisihanEstafet, '2026-12-10', '10:45:00', 135);
        $this->assertNotNull($this->db->table('babak')->select('seri_dikunci_pada')->where('id', $penyisihanEstafet)->get()->getRow()->seri_dikunci_pada);
        $this->assertSame($ujiCoba, $this->db->table('hasil')->where('babak_id', $penyisihanEstafet)->orderBy('id')->get()->getResultArray());

        // Riwayat admin mencatat penimpaan.
        $riwayat = $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::TIMPA_JADWAL)->get()->getResultArray();
        $this->assertCount(1, $riwayat);
        $this->assertSame(RiwayatAdmin::SISTEM, $riwayat[0]['nama_admin']);
        $this->assertStringContainsString("Peserta Kanga's Escape putri KU 10 Final dipindah ke Kanga's Escape putri KU 10 Penyisihan (3 peserta, daftar heat dikunci, 1 hasil uji coba dikosongkan).", $riwayat[0]['ringkasan']);
        $this->assertStringContainsString('Formula 1 putra KU 10 Final: tidak disetujui', $riwayat[0]['ringkasan']);
    }

    public function testTimpaSemuaMenghasilkanJadwalBerkasFiks(): void
    {
        $nomor = [
            $this->nomor("Kanga's Escape", 'putri'), $this->nomor("Kanga's Escape", 'putra'),
            $this->nomor('Formula 1', 'putri'), $this->nomor('Formula 1', 'putra'),
        ];

        foreach ($nomor as $i => $n) {
            $this->reguLunas($n, $i + 2);
        }

        $this->pasangJadwalLama();
        $this->kunciDanUjiCoba($this->babak($nomor[0], 'Final'));
        $this->kunciDanUjiCoba($this->babak($nomor[3], 'Final'));

        // --ya tanpa --timpa-semua tetap bertanya; --timpa-semua menjawab y untuk semua.
        $this->assertSame(EXIT_SUCCESS, service('commands')->run('jadwal:awal', ['timpa' => null, 'ya' => null, 'timpa-semua' => null]));
        $this->assertStringNotContainsString('Pindahkan pesertanya', $this->io->getOutput());

        // Jadwal sama dengan berkas FIKS: dijalankan lagi tidak ada yang baru, berubah, atau berubah struktur.
        $rencana = (new JadwalBawaan())->rencana(true);
        $this->assertSame([0, 0, count($rencana['babak'])], [$rencana['babak_baru'], $rencana['babak_diubah'], $rencana['babak_sama']]);
        $this->assertSame([], $rencana['struktur']);
        $this->assertSame([], $rencana['dilewati']);
        $this->assertSame([], $rencana['acara_dilepas']);

        // Kode 101–187 tanpa celah: tiap kode berkas dipakai (K288).
        $kode = array_map('intval', array_column($this->db->table('babak')->select('nomor_acara')->where('nomor_acara IS NOT NULL', null, false)->get()->getResultArray(), 'nomor_acara'));
        $kode = array_merge($kode, array_map('intval', array_column($this->db->table('butir_jadwal')->select('nomor_acara')->where('nomor_acara IS NOT NULL', null, false)->get()->getResultArray(), 'nomor_acara')));
        $this->assertSame(range(101, 187), $this->urut(array_unique($kode)));

        // Penyisihan Kanga's Escape dan Formula 1 berisi semua peserta; Finalnya kosong.
        foreach ($nomor as $i => $n) {
            $this->assertSame($i + 2, $this->db->table('hasil')->where('babak_id', $this->babak($n, 'Penyisihan'))->countAllResults());
            $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $this->babak($n, 'Final'))->countAllResults());
        }
    }

    public function testBabakTerbitTidakPernahDiubah(): void
    {
        // Jalan Cepat 2000 m putra KU 15: kode lama 139, kode FIKS 143.
        $jalan = $this->nomor('Jalan Cepat 2000 m', 'putra', 'KU 15');
        $this->pasangJadwalLama();
        $final = $this->babak($jalan, 'Final');
        $this->db->table('nomor_lomba')->where('id', $jalan)->update(['hasil_terbit_pada' => date('Y-m-d H:i:s')]);
        $lama = $this->db->table('babak')->where('id', $final)->get()->getRowArray();
        $this->assertSame('139', (string) $lama['nomor_acara']);

        $this->assertSame(EXIT_SUCCESS, service('commands')->run('jadwal:awal', ['timpa' => null, 'ya' => null, 'timpa-semua' => null]));
        $keluaran = $this->io->getOutput();

        $this->assertSame($lama, $this->db->table('babak')->where('id', $final)->get()->getRowArray(), 'Babak terbit tidak diubah, termasuk kodenya.');
        $this->assertStringContainsString('Jalan Cepat 2000 m putra KU 15 Final: hasil sudah terbit, jadwalnya tidak diubah.', $keluaran);
        $this->assertStringContainsString('Kode 139 juga dipakai babak yang hasilnya sudah terbit; kode babak itu tidak diubah.', $keluaran);
    }

    public function testTanpaTimpaPerilakuLamaDanGagalTidakMengubahApaPun(): void
    {
        $kangaPi = $this->nomor("Kanga's Escape", 'putri');
        $this->reguLunas($kangaPi, 2);
        $this->pasangJadwalLama();
        $final = $this->babak($kangaPi, 'Final');
        $this->kunciDanUjiCoba($final);
        $sebelum = $this->db->table('babak')->orderBy('id')->get()->getResultArray();

        // Riwayat gagal ditulis: seluruh penimpaan dibatalkan.
        $riwayat = $this->db->prefixTable('riwayat_admin');
        $this->db->query('RENAME TABLE ' . $riwayat . ' TO ' . $riwayat . '_cadangan');

        try {
            $this->assertSame(EXIT_ERROR, service('commands')->run('jadwal:awal', ['timpa' => null, 'ya' => null, 'timpa-semua' => null]));
        } finally {
            $this->db->query('RENAME TABLE ' . $riwayat . '_cadangan TO ' . $riwayat);
        }

        $this->assertStringContainsString('Jadwal gagal dipasang. Tidak ada yang diubah.', $this->io->getOutput());
        $this->assertSame($sebelum, $this->db->table('babak')->orderBy('id')->get()->getResultArray());
        $this->assertSame(2, $this->db->table('hasil')->where('babak_id', $final)->countAllResults());

        // Tanpa --timpa: Final yang dikunci dilewati, Penyisihan baru kosong, tidak ada pertanyaan dan riwayat.
        $this->io = new MockInputOutput();
        CLI::setInputOutput($this->io);
        $this->assertSame(EXIT_SUCCESS, service('commands')->run('jadwal:awal', ['ya' => null]));
        $keluaran = $this->io->getOutput();
        $this->assertStringNotContainsString('Berubah struktur', $keluaran);
        $this->assertStringContainsString("Kanga's Escape putri KU 10 Final: sudah ada hasil, jadwalnya tidak diubah.", $keluaran);
        $this->assertSame(0, $this->db->table('hasil')->where('babak_id', $this->babak($kangaPi, 'Penyisihan'))->countAllResults());
        $this->assertSame(2, $this->db->table('hasil')->where('babak_id', $final)->countAllResults());
        $this->assertSame(0, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::TIMPA_JADWAL)->countAllResults());
    }

    private function pasangJadwalLama(): void
    {
        (new JadwalBawaan(null, self::LAMA))->pasang();
    }

    private function nomor(string $nama, string $kategori, string $ku = 'KU 10'): int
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

    private function assertJadwal(int $babakId, string $tanggal, string $jam, int $kode): void
    {
        $b = $this->db->table('babak')->where('id', $babakId)->get()->getRowArray();
        $this->assertSame([$tanggal, $jam, $kode], [$b['tanggal'], $b['jam_mulai'], (int) $b['nomor_acara']]);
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
     * Regu Lunas karangan di nomor beregu: satu pendaftaran per regu, satu anggota inti.
     */
    private function reguLunas(int $nomorId, int $jumlah): void
    {
        $waktu = date('Y-m-d H:i:s');
        $ku    = (int) $this->db->table('nomor_lomba')->select('kelompok_umur_id')->where('id', $nomorId)->get()->getRow()->kelompok_umur_id;
        static $urut = 0;

        for ($i = 0; $i < $jumlah; $i++) {
            $urut++;
            $this->db->table('pendaftaran')->insert([
                'jenjang' => 'A', 'npsn' => sprintf('9998%04d', $urut), 'nama_sekolah' => 'SD KARANGAN ' . $urut, 'kabupaten' => 'Kudus',
                'subtotal_individu' => 0, 'subtotal_beregu' => 100000, 'total' => 100000, 'status' => 'lunas',
                'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
            ]);
            $pendaftaran = (int) $this->db->insertID();
            $this->db->table('atlet')->insert([
                'pendaftaran_id' => $pendaftaran, 'nama' => 'Atlet Karangan ' . $urut, 'nisn' => sprintf('99%08d', $urut), 'tanggal_lahir' => '2016-05-01',
                'jenis_kelamin' => 'P', 'kelompok_umur_id' => $ku, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu,
            ]);
            $this->db->table('atlet_nomor')->insert(['atlet_id' => (int) $this->db->insertID(), 'nomor_lomba_id' => $nomorId, 'regu' => 'A', 'peran' => Regu::INTI, 'biaya' => 100000, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu]);
        }
    }

    /**
     * @param array<int, int> $kode
     *
     * @return list<int>
     */
    private function urut(array $kode): array
    {
        sort($kode);

        return array_values($kode);
    }
}
