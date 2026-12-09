<?php

namespace App\Libraries\Asisten;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Batas pemakaian AI asisten (F14-16, K255), semua diatur di panel; 0 = tanpa batas.
 *
 * - Per pengunjung per jam dan per hari: penghitung di tembolok saja, dengan
 *   kunci hash alamat IP + garam dari `encryption.key`. Tidak pernah
 *   disimpan bersama pertanyaan.
 * - Seluruh situs per hari, token per hari dan per bulan: tabel kecil
 *   `asisten_pemakaian` (tanggal, pesan, pesan AI, token), jadi batas tetap
 *   benar setelah riwayat dihapus.
 *
 * Yang dihitung hanya pertanyaan yang dijawab AI; mode arahan tidak memakai kuota.
 */
final class BatasPemakaian
{
    public const TABEL = 'asisten_pemakaian';

    public const PENGUNJUNG = 'pengunjung';

    public const SITUS = 'situs';

    public const TOKEN = 'token';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Kunci pengunjung: hash IP dengan garam, tanpa IP aslinya.
     */
    public static function kunciPengunjung(string $ip): string
    {
        $garam = (string) config('Encryption')->key;

        return substr(hash_hmac('sha256', $ip, $garam !== '' ? $garam : 'milklife-asisten'), 0, 32);
    }

    /**
     * Batas yang sudah tercapai, atau `null` bila AI masih boleh dipakai.
     *
     * @param array{batas_jam: int, batas_hari: int, batas_situs_hari: int, token_hari: int, token_bulan: int} $atur
     *
     * @return self::PENGUNJUNG|self::SITUS|self::TOKEN|null
     */
    public function tercapai(string $pengunjung, array $atur): ?string
    {
        if ($atur['batas_jam'] > 0 && $this->hitungan(self::kunciJam($pengunjung)) >= $atur['batas_jam']) {
            return self::PENGUNJUNG;
        }

        if ($atur['batas_hari'] > 0 && $this->hitungan(self::kunciHari($pengunjung)) >= $atur['batas_hari']) {
            return self::PENGUNJUNG;
        }

        $hari = $this->hari(date('Y-m-d'));

        if ($atur['batas_situs_hari'] > 0 && $hari['pesan_ai'] >= $atur['batas_situs_hari']) {
            return self::SITUS;
        }

        if ($atur['token_hari'] > 0 && $hari['token'] >= $atur['token_hari']) {
            return self::TOKEN;
        }

        if ($atur['token_bulan'] > 0 && $this->tokenBulan(date('Y-m')) >= $atur['token_bulan']) {
            return self::TOKEN;
        }

        return null;
    }

    /**
     * Catat satu pertanyaan. `$ai` = dijawab (atau dicoba) dengan AI.
     */
    public function catat(string $pengunjung, bool $ai, int $token): void
    {
        if ($ai) {
            $this->tambah(self::kunciJam($pengunjung), HOUR);
            $this->tambah(self::kunciHari($pengunjung), DAY);
        }

        $tanggal = date('Y-m-d');

        try {
            $this->db->query(
                'INSERT INTO ' . $this->db->escapeIdentifiers($this->db->prefixTable(self::TABEL)) . ' (tanggal, pesan, pesan_ai, token) VALUES (?, 1, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE pesan = pesan + 1, pesan_ai = pesan_ai + ?, token = token + ?',
                [$tanggal, $ai ? 1 : 0, max(0, $token), $ai ? 1 : 0, max(0, $token)],
            );
        } catch (Throwable $e) {
            log_message('error', 'Asisten: pemakaian tidak tercatat: ' . $e->getMessage());
        }
    }

    /**
     * Catat token pemakaian lain di luar pertanyaan Sobat, misalnya pindai
     * lembar wasit (F17-08): hanya kolom token yang bertambah, jadi kuota
     * token harian dan bulanan ikut terpakai tanpa menambah hitungan pesan.
     */
    public function catatToken(int $token): void
    {
        if ($token <= 0) {
            return;
        }

        try {
            $this->db->query(
                'INSERT INTO ' . $this->db->escapeIdentifiers($this->db->prefixTable(self::TABEL)) . ' (tanggal, pesan, pesan_ai, token) VALUES (?, 0, 0, ?)'
                . ' ON DUPLICATE KEY UPDATE token = token + ?',
                [date('Y-m-d'), $token, $token],
            );
        } catch (Throwable $e) {
            log_message('error', 'Pindai lembar: pemakaian token tidak tercatat: ' . $e->getMessage());
        }
    }

    /**
     * @return array{pesan: int, pesan_ai: int, token: int}
     */
    public function hari(string $tanggal): array
    {
        $baris = $this->db->table(self::TABEL)->where('tanggal', $tanggal)->get()->getRowArray();

        return [
            'pesan'    => (int) ($baris['pesan'] ?? 0),
            'pesan_ai' => (int) ($baris['pesan_ai'] ?? 0),
            'token'    => (int) ($baris['token'] ?? 0),
        ];
    }

    public function tokenBulan(string $bulan): int
    {
        $baris = $this->db->table(self::TABEL)->selectSum('token', 'jumlah')
            ->where('tanggal >=', $bulan . '-01')
            ->where('tanggal <=', $bulan . '-31')
            ->get()->getRowArray();

        return (int) ($baris['jumlah'] ?? 0);
    }

    /**
     * Pemakaian per hari, `$hari` hari terakhir termasuk hari ini (hari tanpa pesan = 0).
     *
     * @return list<array{tanggal: string, pesan: int, pesan_ai: int, token: int}>
     */
    public function perHari(int $hari = 30): array
    {
        $awal  = date('Y-m-d', strtotime('-' . ($hari - 1) . ' days'));
        $ada   = [];

        foreach ($this->db->table(self::TABEL)->where('tanggal >=', $awal)->get()->getResultArray() as $b) {
            $ada[(string) $b['tanggal']] = $b;
        }

        $hasil = [];

        for ($i = $hari - 1; $i >= 0; $i--) {
            $tanggal = date('Y-m-d', strtotime('-' . $i . ' days'));
            $hasil[] = [
                'tanggal'  => $tanggal,
                'pesan'    => (int) ($ada[$tanggal]['pesan'] ?? 0),
                'pesan_ai' => (int) ($ada[$tanggal]['pesan_ai'] ?? 0),
                'token'    => (int) ($ada[$tanggal]['token'] ?? 0),
            ];
        }

        return $hasil;
    }

    private static function kunciJam(string $pengunjung): string
    {
        return 'asisten_jam_' . $pengunjung . '_' . date('YmdH');
    }

    private static function kunciHari(string $pengunjung): string
    {
        return 'asisten_hari_' . $pengunjung . '_' . date('Ymd');
    }

    private function hitungan(string $kunci): int
    {
        return (int) (cache($kunci) ?? 0);
    }

    private function tambah(string $kunci, int $lama): void
    {
        cache()->save($kunci, $this->hitungan($kunci) + 1, $lama);
    }
}
