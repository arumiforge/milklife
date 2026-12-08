<?php

namespace Tests\Support;

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\StatusPembayaran;

/**
 * Data contoh Cek Jadwal (F16-03). Semua nama, sekolah, dan NISN karangan.
 * Dipakai bersama `PanelDataContoh` di kelas turunan `UjiBasisData`:
 *
 *     use CekJadwalContoh;
 *     use PanelDataContoh;
 *
 *     $this->siapkanCekJadwal();
 *     $this->babakCek['penyisihan'];   // id babak
 *
 * Isi:
 * - SD KARANGAN MAJU (Lunas): Budi Pelari (BIB 2001, Lari 60 m putra dan Frog
 *   Jump), Andi Pelari (2002, Lari 60 m), Tomo Tidak Ikut (2099, Lari 60 m,
 *   ditandai Tidak ikut setelah dibagi), satu regu Kanga's Escape lima orang
 *   (Kanga Maju 1–4 inti, Kanga Maju 5 cadangan, BIB 2201–2205).
 * - SD KARANGAN LAIN (Lunas): Citra Lain (2101, Lari 60 m putri), Dodi Lain
 *   (2301, Lari 60 m putra).
 * - SD KARANGAN MENUNGGU (belum Lunas): Budi Belum Lunas (Lari 60 m putra).
 *
 * Babak: Lari 60 m putra Penyisihan Rabu 07.00 kode 101 (dua heat, dikunci,
 * jam heat 07.00 dan 07.10) lalu Final Rabu 10.00 kode 104 (kosong); Frog
 * Jump Final Rabu 08.00 kode 102 (belum dibagi); Kanga's Escape Final Rabu
 * 09.00 kode 103 (dibagi, dikunci); Lari 60 m putri Final Kamis 07.00 kode 105
 * (dibagi, belum dikunci).
 */
trait CekJadwalContoh
{
    /**
     * @var array<string, int> id babak
     */
    private array $babakCek = [];

    private function siapkanCekJadwal(): void
    {
        $status = new StatusPembayaran();
        $hasil  = new HasilLomba();
        $seri   = new SeriLintasan();

        $maju = $this->buatPendaftaranPanel(['atlet' => [
            $this->atletPanel(['nama' => 'Budi Pelari', 'nomor_dada' => '2001', 'nomor' => ['lari60putra', 'frog']]),
            $this->atletPanel(['nama' => 'Andi Pelari', 'nomor_dada' => '2002']),
            $this->atletPanel(['nama' => 'Tomo Tidak Ikut', 'nomor_dada' => '2099']),
            ...array_map(fn (int $i): array => $this->atletPanel(['nama' => 'Kanga Maju ' . $i, 'nomor_dada' => (string) (2200 + $i), 'nomor' => ['kanga']]), [1, 2, 3, 4, 5]),
        ]]);
        $lain = $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999915', 'nama' => 'SD KARANGAN LAIN'], 'atlet' => [
            $this->atletPanel(['nama' => 'Citra Lain', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2016-08-30', 'nomor_dada' => '2101', 'nomor' => ['lari60putri']]),
            $this->atletPanel(['nama' => 'Dodi Lain', 'nomor_dada' => '2301']),
        ]]);
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999916', 'nama' => 'SD KARANGAN MENUNGGU'], 'atlet' => [$this->atletPanel(['nama' => 'Budi Belum Lunas'])]]);
        $status->tandaiLunas($maju['id']);
        $status->tandaiLunas($lain['id']);

        foreach ([
            'penyisihan' => ['lari60putra', 'Penyisihan', false, '2026-12-09', '07:00:00', 101, ['jumlah_seri' => 2], true],
            'final'      => ['lari60putra', 'Final', true, '2026-12-09', '10:00:00', 104, null, false],
            'frog'       => ['frog', 'Final', true, '2026-12-09', '08:00:00', 102, null, false],
            'kanga'      => ['kanga', 'Final', true, '2026-12-09', '09:00:00', 103, [], true],
            'putri'      => ['lari60putri', 'Final', true, '2026-12-10', '07:00:00', 105, [], false],
        ] as $kunci => [$nomor, $nama, $final, $tanggal, $jam, $kode, $bagi, $kunciSeri]) {
            $id = $hasil->tambahBabak($this->idInduk[$nomor], $nama, $final, 'kosong')['id'];
            $this->db->table('babak')->where('id', $id)->update(['tanggal' => $tanggal, 'jam_mulai' => $jam, 'nomor_acara' => $kode]);
            $this->babakCek[$kunci] = $id;

            if ($bagi !== null) {
                $hasilBagi = $seri->bagiOtomatis($id, $bagi + ['benih' => 7]);
                $this->assertArrayNotHasKey('galat', $hasilBagi, (string) ($hasilBagi['galat'] ?? ''));
            }

            if ($kunciSeri) {
                $this->assertNull($seri->kunci($id, true));
            }
        }

        $this->db->table('babak')->where('id', $this->babakCek['penyisihan'])->update(['jam_seri' => json_encode(['1' => '07:00', '2' => '07:10'])]);

        // Ditandai Tidak ikut setelah dibagi: tidak tampil di Cek Jadwal.
        $this->db->table('atlet')->where('nama', 'Tomo Tidak Ikut')->update(['ikut' => 0]);
    }

    /**
     * Heat dan lintasan satu atlet di satu babak.
     *
     * @return array{seri: int|null, lintasan: int|null}
     */
    private function tempatAtlet(string $nama, string $babak): array
    {
        $baris = $this->db->table('hasil h')->select('h.seri, h.lintasan')
            ->join('atlet a', 'a.id = h.atlet_id')
            ->where('a.nama', $nama)->where('h.babak_id', $this->babakCek[$babak])
            ->get()->getRowArray();

        return ['seri' => isset($baris['seri']) ? (int) $baris['seri'] : null, 'lintasan' => isset($baris['lintasan']) ? (int) $baris['lintasan'] : null];
    }
}
