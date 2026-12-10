<?php

namespace Tests\Support;

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Panel\StatusPembayaran;

/**
 * Data Trilomba karangan untuk uji hasil gabungan (F17-01, K330) dan
 * Pengecekan Trilomba (F17-09): tabel skor tiga komponen, tiga nomor
 * komponen Trilomba putra KU 12, nomor Trilomba putra (gabungan) dan nomor
 * komponen putri, dan tiga atlet Lunas A, B, C.
 *
 * Dipakai bersama `PanelDataContoh` di turunan `UjiBasisData`; panggil
 * `siapkanDataPanel()` lalu `siapkanTrilomba()` di `setUp()`.
 */
trait TrilombaContoh
{
    /**
     * Id nomor: `60`, `lj`, `tp` (komponen), `tri` (gabungan), `putri` (Trilomba putri, bukan calon).
     *
     * @var array<string, int>
     */
    private array $nomor = [];

    /**
     * Id atlet KU 12 putra: A, B, C.
     *
     * @var array<string, int>
     */
    private array $atlet = [];

    /**
     * Isi hasil Final tiap komponen lewat `HasilLomba::simpanHasil()`.
     *
     * @param array<string, array<string, array{0: string, 1: string}>> $isian komponen => atlet => [prestasi, keterangan]
     */
    private function isiKomponen(array $isian, bool $peringkat = false): void
    {
        $lomba = new HasilLomba();
        $kode  = ['60' => 'lari-60', 'lj' => 'lompat-jauh', 'tp' => 'tolak-peluru'];

        foreach ($isian as $k => $baris) {
            $final = $this->db->table('babak')->where('nomor_lomba_id', $this->nomor[$k])->where('final', 1)->get()->getRow();
            $final = $final === null ? (int) $lomba->tambahBabak($this->nomor[$k], 'Final', true, 'kosong')['id'] : (int) $final->id;

            foreach (array_keys($baris) as $a) {
                if ($this->db->table('hasil')->where('babak_id', $final)->where('atlet_id', $this->atlet[$a])->countAllResults() === 0) {
                    $this->db->table('hasil')->insert(['babak_id' => $final, 'atlet_id' => $this->atlet[$a], 'dibuat_pada' => date('Y-m-d H:i:s'), 'diubah_pada' => date('Y-m-d H:i:s')]);
                }
            }

            $id      = array_column($this->db->table('hasil')->select('id, atlet_id')->where('babak_id', $final)->get()->getResultArray(), 'id', 'atlet_id');
            $kiriman = [];
            $urut    = 1;

            foreach ($baris as $a => [$prestasi, $ket]) {
                $kiriman[$id[$this->atlet[$a]]] = ['komponen' => [$kode[$k] => $prestasi], 'keterangan' => $ket] + ($peringkat && $ket === '' ? ['peringkat' => (string) $urut++] : []);
            }

            $this->assertSame([], $lomba->simpanHasil($final, $kiriman));
        }
    }

    /**
     * Tabel skor tiga komponen, tiga nomor komponen Trilomba putra KU 12,
     * nomor Trilomba putra (gabungan) dan putri, dan tiga atlet Lunas.
     */
    private function siapkanTrilomba(): void
    {
        $sekarang = date('Y-m-d H:i:s');
        $this->db->table('tabel_skor')->insert(['kode' => 'trilomba-karangan', 'nama' => 'Trilomba Karangan', 'komponen' => json_encode([
            ['kode' => 'lari-60', 'nama' => 'Lari 60 m', 'jenis' => 'waktu'],
            ['kode' => 'lompat-jauh', 'nama' => 'Lompat Jauh', 'jenis' => 'jarak'],
            ['kode' => 'tolak-peluru', 'nama' => 'Tolak Peluru', 'jenis' => 'jarak'],
        ]), 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        $tabel = (int) $this->db->insertID();

        // Baris skor putra: lari (perseratus detik), lompat dan tolak (sentimeter).
        foreach ([['lari-60', 900, 600], ['lari-60', 1000, 400], ['lompat-jauh', 350, 500], ['lompat-jauh', 300, 400], ['tolak-peluru', 600, 400], ['tolak-peluru', 500, 300]] as [$k, $prestasi, $poin]) {
            $this->db->table('tabel_skor_baris')->insert(['tabel_skor_id' => $tabel, 'komponen' => $k, 'kategori' => 'putra', 'prestasi' => $prestasi, 'poin' => $poin]);
        }

        $ku     = $this->idInduk['ku12'];
        $multi  = ['jenis_hasil' => 'multi', 'tabel_skor_id' => $tabel];
        $tambah = function (string $nama, string $kategori, string $komponen, string $cara) use ($ku, $multi, $sekarang): int {
            $this->db->table('nomor_lomba')->insert(['kelompok_umur_id' => $ku, 'nama' => $nama, 'jenis' => 'individu', 'kategori' => $kategori, 'aktif' => 1, 'komponen_skor' => $komponen, 'cara_start' => $cara, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang] + $multi);

            return (int) $this->db->insertID();
        };

        $this->nomor['60'] = $this->idInduk['lari60putraKu12'];
        $this->db->table('nomor_lomba')->where('id', $this->nomor['60'])->update(['nama' => 'Trilomba - 60 m', 'komponen_skor' => 'lari-60', 'cara_start' => 'lintasan'] + $multi);
        $this->nomor['lj']    = $tambah('Trilomba - Lompat Jauh', 'putra', 'lompat-jauh', 'lapangan');
        $this->nomor['tp']    = $tambah('Trilomba - Tolak Peluru', 'putra', 'tolak-peluru', 'lapangan');
        $this->nomor['tri']   = $tambah('Trilomba', 'putra', '', 'lapangan');
        $this->nomor['putri'] = $tambah('Trilomba - Lompat Jauh', 'putri', 'lompat-jauh', 'lapangan');

        $p = $this->buatPendaftaranPanel(['atlet' => array_map(fn (string $n): array => $this->atletPanel(['nama' => 'Atlet Tri ' . $n, 'ku' => 'ku12', 'tanggal_lahir' => '2015-03-03', 'nomor' => ['lari60putraKu12']]), ['A', 'B', 'C'])]);
        (new StatusPembayaran())->tandaiLunas($p['id']);

        foreach ($this->db->table('atlet')->select('id, nama')->like('nama', 'Atlet Tri ', 'after')->get()->getResultArray() as $a) {
            $this->atlet[substr((string) $a['nama'], -1)] = (int) $a['id'];
        }
    }
}
