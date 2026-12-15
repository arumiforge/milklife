<?php

namespace App\Libraries\Panel;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * Pendaftaran yang sudah dipakai lomba (K396 butir 1): pengaman Hapus dan
 * Kembalikan ke Menunggu pendaftaran Lunas, satu per satu maupun massal.
 *
 * Sebuah pendaftaran dipakai lomba bila salah satu benar:
 * - ada atletnya (nomor individu) atau regunya (nomor beregu) yang sudah
 *   punya hasil: baris `hasil` dengan prestasi atau keterangan (DNS, DNF,
 *   DQ, NM, r);
 * - ada atlet atau regunya di babak yang heatnya dikunci
 *   (`babak.seri_dikunci_pada`);
 * - BIB-nya sudah tercatat diambil di daftar ulang (`daftar_ulang`).
 *
 * Tanpa HTTP; dipanggil di dalam transaksi `StatusPembayaran` dan
 * `HapusPendaftaran` setelah baris pendaftaran dikunci, dan oleh rincian
 * pendaftaran untuk mematikan tombolnya.
 *
 *     $periksa = new PendaftaranDipakaiLomba();
 *     $info    = $periksa->periksa($id);
 *     // ['atlet_hasil' => 12, 'regu_hasil' => 1, 'atlet_heat' => 30, 'regu_heat' => 0, 'bib_diambil' => true]
 *     PendaftaranDipakaiLomba::dipakai($info);   // true
 *     PendaftaranDipakaiLomba::alasan($info);    // '12 atlet sudah punya hasil, 1 regu sudah punya hasil, …'
 *     PendaftaranDipakaiLomba::pesan($info, PendaftaranDipakaiLomba::HAPUS);
 */
final class PendaftaranDipakaiLomba
{
    public const HAPUS = 'hapus';

    public const MENUNGGU = 'menunggu';

    /**
     * Saran untuk atlet yang batal ikut, dipakai di pesan tunggal, massal, dan rincian.
     */
    public const SARAN = 'Untuk atlet yang batal ikut, pakai Ganti atlet atau tandai Tidak ikut di Rekap kehadiran.';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool}
     */
    public function periksa(int $pendaftaranId): array
    {
        $hasil  = $this->db->prefixTable('hasil');
        $babak  = $this->db->prefixTable('babak');
        $atlet  = $this->db->prefixTable('atlet');
        $ulang  = $this->db->prefixTable('daftar_ulang');
        $berisi = '(h.prestasi IS NOT NULL OR h.keterangan IS NOT NULL)';
        $kunci  = 'b.seri_dikunci_pada IS NOT NULL';

        // Regu = satu nomor lomba dan nama regunya (K106).
        $baris = $this->baca(
            'SELECT'
            . " (SELECT COUNT(DISTINCT h.atlet_id) FROM {$hasil} h JOIN {$atlet} a ON a.id = h.atlet_id WHERE a.pendaftaran_id = ? AND {$berisi}) AS atlet_hasil,"
            . " (SELECT COUNT(DISTINCT b.nomor_lomba_id, COALESCE(h.regu, '')) FROM {$hasil} h JOIN {$babak} b ON b.id = h.babak_id WHERE h.pendaftaran_id = ? AND h.atlet_id IS NULL AND {$berisi}) AS regu_hasil,"
            . " (SELECT COUNT(DISTINCT h.atlet_id) FROM {$hasil} h JOIN {$atlet} a ON a.id = h.atlet_id JOIN {$babak} b ON b.id = h.babak_id WHERE a.pendaftaran_id = ? AND {$kunci}) AS atlet_heat,"
            . " (SELECT COUNT(DISTINCT b.nomor_lomba_id, COALESCE(h.regu, '')) FROM {$hasil} h JOIN {$babak} b ON b.id = h.babak_id WHERE h.pendaftaran_id = ? AND h.atlet_id IS NULL AND {$kunci}) AS regu_heat,"
            . " (SELECT COUNT(*) FROM {$ulang} d WHERE d.pendaftaran_id = ?) AS bib_diambil",
            array_fill(0, 5, $pendaftaranId),
        );

        return [
            'atlet_hasil' => (int) $baris['atlet_hasil'],
            'regu_hasil'  => (int) $baris['regu_hasil'],
            'atlet_heat'  => (int) $baris['atlet_heat'],
            'regu_heat'   => (int) $baris['regu_heat'],
            'bib_diambil' => (int) $baris['bib_diambil'] > 0,
        ];
    }

    /**
     * @param array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool} $info
     */
    public static function dipakai(array $info): bool
    {
        return self::bagian($info) !== [];
    }

    /**
     * Alasan dan jumlahnya, misalnya "12 atlet sudah punya hasil, 30 atlet ada
     * di heat terkunci, dan BIB sudah diambil di daftar ulang". Kosong bila
     * belum dipakai lomba.
     *
     * @param array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool} $info
     */
    public static function alasan(array $info): string
    {
        $bagian = self::bagian($info);

        if (count($bagian) < 2) {
            return $bagian[0] ?? '';
        }

        $akhir = array_pop($bagian);

        return implode(', ', $bagian) . (count($bagian) > 1 ? ', dan ' : ' dan ') . $akhir;
    }

    /**
     * Pesan galat lengkap untuk satu pendaftaran: tindakan yang ditolak,
     * alasan beserta jumlahnya, dan saran.
     *
     * @param array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool} $info
     */
    public static function pesan(array $info, string $tindakan): string
    {
        $awal = $tindakan === self::HAPUS
            ? 'Pendaftaran ini tidak bisa dihapus'
            : 'Status pendaftaran ini tidak bisa dikembalikan ke Menunggu';

        return $awal . ' karena sudah dipakai lomba: ' . self::alasan($info) . '. ' . self::SARAN;
    }

    /**
     * Alasan singkat untuk daftar yang gagal di tindakan massal (K322), tanpa saran.
     *
     * @param array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool} $info
     */
    public static function pesanMassal(array $info): string
    {
        return 'sudah dipakai lomba (' . self::alasan($info) . ')';
    }

    /**
     * @param array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool} $info
     *
     * @return list<string>
     */
    private static function bagian(array $info): array
    {
        $bagian = [];

        if ($info['atlet_hasil'] > 0) {
            $bagian[] = $info['atlet_hasil'] . ' atlet sudah punya hasil';
        }

        if ($info['regu_hasil'] > 0) {
            $bagian[] = $info['regu_hasil'] . ' regu sudah punya hasil';
        }

        if ($info['atlet_heat'] > 0) {
            $bagian[] = $info['atlet_heat'] . ' atlet ada di heat terkunci';
        }

        if ($info['regu_heat'] > 0) {
            $bagian[] = $info['regu_heat'] . ' regu ada di heat terkunci';
        }

        if ($info['bib_diambil']) {
            $bagian[] = 'BIB sudah diambil di daftar ulang';
        }

        return $bagian;
    }

    /**
     * @param list<int> $ikat
     *
     * @return array<string, mixed>
     */
    private function baca(string $sql, array $ikat): array
    {
        $hasil = $this->db->query($sql, $ikat);

        if (! is_object($hasil)) {
            $galat = $this->db->error();

            throw new DatabaseException('Pemakaian lomba pendaftaran gagal dibaca: ' . (string) ($galat['message'] ?? 'tanpa keterangan') . '.', (int) ($galat['code'] ?? 0));
        }

        return $hasil->getRowArray() ?? [];
    }
}
