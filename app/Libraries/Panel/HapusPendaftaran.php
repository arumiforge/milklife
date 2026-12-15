<?php

namespace App\Libraries\Panel;

use App\Libraries\Hasil\Rekor;
use App\Libraries\Pendaftaran\FotoPenanggungJawab;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Throwable;

/**
 * Hapus satu pendaftaran beserta isinya (rancangan 6.9; rencana Tahap 6,
 * "Hapus pendaftaran").
 *
 * - Baris `penanggung_jawab`, `atlet`, `atlet_nomor`, `pendaftaran_beregu`,
 *   dan `bukti_bayar` ikut terhapus lewat kunci asing `CASCADE`, dalam satu
 *   transaksi. NISN atletnya bisa didaftarkan lagi.
 * - Berkas foto penanggung jawab (`FotoPenanggungJawab::hapus()`) dan bukti
 *   bayar (`BerkasBuktiBayar::hapusBerkas()`) dihapus setelah transaksi
 *   berhasil, jadi kegagalan transaksi tidak menghilangkan berkas.
 * - Baris pendaftaran dikunci (`SELECT … FOR UPDATE`) sebelum daftar berkas
 *   dibaca, supaya bukti bayar yang diunggah bersamaan menunggu dan tidak
 *   tertinggal sebagai berkas yatim.
 * - Riwayat tindakan admin (F8-01) tetap disimpan dengan ID pendaftarannya,
 *   ditambah satu baris "Hapus pendaftaran"; `pendaftaran_id`-nya menjadi
 *   kosong. Dicari di `admin/riwayat`.
 * - Nomor dada tidak dipakai ulang: `awalan_nomor_dada.nomor_terakhir` tidak
 *   diturunkan.
 * - Pendaftaran Lunas yang sudah dipakai lomba (hasil, heat terkunci, atau
 *   BIB diambil; K396 butir 1, `PendaftaranDipakaiLomba`) tidak dihapus.
 * - Hasil atlet dan regunya ikut terhapus (`hasil` CASCADE). Rekor kejuaraan
 *   dari hasil itu dilepas lalu nomornya dihitung ulang (`Rekor::perbarui()`,
 *   K396 butir 2), seperti Hapus babak, jadi rekor kembali ke prestasi
 *   terbaik berikutnya.
 *
 *     $hasil = (new HapusPendaftaran())->hapus($id);
 *     // null bila tidak ditemukan; ditolak:
 *     // ['ditolak' => 'Pendaftaran ini tidak bisa dihapus karena …', 'dipakai' => [...]]
 *     // selain itu
 *     // ['id_pendaftaran' => 'MAC2A0000126', 'nama_sekolah' => 'SD …', 'jumlah_atlet' => 3]
 */
final class HapusPendaftaran
{
    private BaseConnection $db;

    private FotoPenanggungJawab $foto;

    private BerkasBuktiBayar $bukti;

    public function __construct(?BaseConnection $db = null, ?FotoPenanggungJawab $foto = null, ?BerkasBuktiBayar $bukti = null)
    {
        $this->db    = $db ?? db_connect();
        $this->foto  = $foto ?? new FotoPenanggungJawab();
        $this->bukti = $bukti ?? new BerkasBuktiBayar();
    }

    /**
     * @return array{id_pendaftaran: string, nama_sekolah: string, jumlah_atlet: int}|array{ditolak: string, dipakai: array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool}}|null
     */
    public function hapus(int $pendaftaranId, bool $massal = false): ?array
    {
        $this->db->resetTransStatus();
        $this->db->transBegin();

        try {
            $baris = $this->baca('SELECT id, id_pendaftaran, nama_sekolah, status, total FROM pendaftaran WHERE id = ? FOR UPDATE', [$pendaftaranId])[0] ?? null;

            if ($baris === null) {
                $this->db->transRollback();

                return null;
            }

            // K396 butir 1: pendaftaran Lunas yang sudah dipakai lomba tidak dihapus.
            if ($baris['status'] === 'lunas') {
                $dipakai = (new PendaftaranDipakaiLomba($this->db))->periksa($pendaftaranId);

                if (PendaftaranDipakaiLomba::dipakai($dipakai)) {
                    $this->db->transRollback();

                    return ['ditolak' => PendaftaranDipakaiLomba::pesan($dipakai, PendaftaranDipakaiLomba::HAPUS), 'dipakai' => $dipakai];
                }
            }

            $foto        = array_values(array_filter(array_column($this->baca('SELECT foto FROM penanggung_jawab WHERE pendaftaran_id = ?', [$pendaftaranId]), 'foto')));
            $bukti       = array_column($this->baca('SELECT berkas FROM bukti_bayar WHERE pendaftaran_id = ?', [$pendaftaranId]), 'berkas');
            $jumlahAtlet = (int) ($this->baca('SELECT COUNT(*) AS jumlah FROM atlet WHERE pendaftaran_id = ?', [$pendaftaranId])[0]['jumlah'] ?? 0);

            // F8-01: riwayatnya tetap ada; `pendaftaran_id` menjadi kosong lewat kunci asing.
            (new RiwayatAdmin($this->db))->catat($pendaftaranId, (string) $baris['id_pendaftaran'], RiwayatAdmin::HAPUS, 'Pendaftaran ' . $baris['nama_sekolah']
                . ' dihapus' . ($massal ? ' (tindakan massal)' : '') . ' beserta ' . $jumlahAtlet . ' atlet dan ' . count($bukti) . ' bukti bayar. Status saat dihapus: '
                . ($baris['status'] === 'lunas' ? 'Lunas' : 'Menunggu') . ', total ' . rupiah((int) $baris['total']) . '.');

            // K396 butir 2: rekor dari hasil yang ikut terhapus dilepas, lalu nomornya dihitung ulang.
            $hasil = $this->hasilIkutTerhapus($pendaftaranId);
            $rekor = new Rekor($this->db);
            $rekor->lepasHasil(array_keys($hasil));

            if ($this->db->table('pendaftaran')->where('id', $pendaftaranId)->delete() === false || $this->db->transStatus() === false) {
                throw $this->galat('Pendaftaran gagal dihapus');
            }

            foreach (array_unique($hasil) as $nomorId) {
                $rekor->perbarui($nomorId);
            }

            if ($this->db->transStatus() === false) {
                throw $this->galat('Rekor kejuaraan gagal dihitung ulang');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            if ($this->db->transDepth > 0) {
                $this->db->transRollback();
            }

            throw $e;
        }

        foreach ($foto as $jalur) {
            $this->foto->hapus((string) $jalur);
        }

        $this->bukti->hapusBerkas(array_map('strval', $bukti));

        return [
            'id_pendaftaran' => (string) $baris['id_pendaftaran'],
            'nama_sekolah'   => (string) $baris['nama_sekolah'],
            'jumlah_atlet'   => $jumlahAtlet,
        ];
    }

    /**
     * Hasil atlet dan regu pendaftaran ini yang ikut terhapus, id hasil => id nomor lomba.
     *
     * @return array<int, int>
     */
    private function hasilIkutTerhapus(int $pendaftaranId): array
    {
        $baris = $this->baca('SELECT h.id, b.nomor_lomba_id FROM hasil h JOIN babak b ON b.id = h.babak_id'
            . ' LEFT JOIN atlet a ON a.id = h.atlet_id WHERE h.pendaftaran_id = ? OR a.pendaftaran_id = ?', [$pendaftaranId, $pendaftaranId]);

        return array_map('intval', array_column($baris, 'nomor_lomba_id', 'id'));
    }

    /**
     * Kueri baca yang selalu melempar `DatabaseException` bila gagal (di dalam
     * transaksi CodeIgniter mengembalikan `false`).
     *
     * @param list<int|string> $ikat
     *
     * @return list<array<string, mixed>>
     */
    private function baca(string $sql, array $ikat): array
    {
        $hasil = $this->db->query($sql, $ikat);

        if (! is_object($hasil)) {
            throw $this->galat('Data pendaftaran gagal dibaca');
        }

        return $hasil->getResultArray();
    }

    private function galat(string $awal): DatabaseException
    {
        $galat = $this->db->error();

        return new DatabaseException($awal . ': ' . (string) ($galat['message'] ?? 'tanpa keterangan') . '.', (int) ($galat['code'] ?? 0));
    }
}
