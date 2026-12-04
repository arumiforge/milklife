<?php

namespace App\Libraries\Asisten;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Riwayat tanya-jawab asisten (F14-16, K255): tabel `asisten_riwayat` berisi
 * pertanyaan (sudah disamarkan), jawaban, mode, tautan, token, dan waktu.
 * **Tanpa** alamat IP, agen pengguna, atau sesi. Baris lebih dari
 * `SIMPAN_HARI` hari dihapus setiap kali ada tulisan baru.
 */
final class RiwayatAsisten
{
    public const TABEL = 'asisten_riwayat';

    public const SIMPAN_HARI = 30;

    public const MODE_AI = 'ai';

    public const MODE_ARAHAN = 'arahan';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param list<string> $tautan jalur relatif situs
     */
    public function simpan(string $pertanyaan, string $jawaban, string $mode, array $tautan, int $token): void
    {
        // Pertanyaan sudah disamarkan oleh `Asisten`; disamarkan lagi di sini
        // supaya tidak ada NISN atau nomor WA yang tersimpan dari jalur mana pun.
        $pertanyaan = TeksAsisten::samarkan($pertanyaan);
        $jawaban    = TeksAsisten::samarkan($jawaban);

        try {
            $this->db->table(self::TABEL)->insert([
                'pertanyaan'        => mb_substr($pertanyaan, 0, 1000),
                'pertanyaan_normal' => mb_substr(TeksAsisten::normalkan($pertanyaan), 0, 255),
                'jawaban'           => mb_substr($jawaban, 0, 10000),
                'mode'              => $mode,
                'tautan'            => json_encode(array_values($tautan), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'token'             => max(0, $token),
                'dibuat_pada'       => date('Y-m-d H:i:s'),
            ]);
            $this->bersihkan();
        } catch (Throwable $e) {
            log_message('error', 'Asisten: riwayat tidak tersimpan: ' . $e->getMessage());
        }
    }

    /**
     * Hapus baris yang lebih tua dari `SIMPAN_HARI` hari.
     */
    public function bersihkan(): int
    {
        $this->db->table(self::TABEL)->where('dibuat_pada <', date('Y-m-d H:i:s', strtotime('-' . self::SIMPAN_HARI . ' days')))->delete();

        return $this->db->affectedRows();
    }

    public function hapusSemua(): void
    {
        $this->db->table(self::TABEL)->truncate();
    }

    public function jumlah(): int
    {
        return $this->db->table(self::TABEL)->countAllResults();
    }

    /**
     * Pertanyaan yang paling sering, dikelompokkan per bentuk normal (huruf
     * kecil, tanpa tanda baca); yang ditampilkan tulisan pengunjung terbaru.
     *
     * @return list<array{pertanyaan: string, jumlah: int}>
     */
    public function palingSering(int $paling = 20): array
    {
        $baris = $this->db->table(self::TABEL)
            ->select('pertanyaan_normal, COUNT(*) AS jumlah, MAX(dibuat_pada) AS terakhir, MAX(id) AS id_terakhir')
            ->where('pertanyaan_normal !=', '')
            ->groupBy('pertanyaan_normal')
            ->orderBy('jumlah', 'DESC')->orderBy('terakhir', 'DESC')
            ->limit($paling)
            ->get()->getResultArray();

        $contoh = $baris === [] ? [] : array_column(
            $this->db->table(self::TABEL)->select('id, pertanyaan')->whereIn('id', array_column($baris, 'id_terakhir'))->get()->getResultArray(),
            'pertanyaan',
            'id',
        );

        return array_map(static fn (array $b): array => [
            'pertanyaan' => (string) ($contoh[$b['id_terakhir']] ?? $b['pertanyaan_normal']),
            'jumlah'     => (int) $b['jumlah'],
        ], $baris);
    }

    /**
     * @return list<array{pertanyaan: string, jawaban: string, mode: string, tautan: list<string>, token: int, dibuat_pada: string}>
     */
    public function terbaru(int $paling = 50): array
    {
        $baris = $this->db->table(self::TABEL)->orderBy('id', 'DESC')->limit($paling)->get()->getResultArray();

        return array_map(static function (array $b): array {
            $tautan = json_decode((string) $b['tautan'], true);

            return [
                'pertanyaan'  => (string) $b['pertanyaan'],
                'jawaban'     => (string) $b['jawaban'],
                'mode'        => (string) $b['mode'],
                'tautan'      => is_array($tautan) ? array_values(array_filter($tautan, 'is_string')) : [],
                'token'       => (int) $b['token'],
                'dibuat_pada' => (string) $b['dibuat_pada'],
            ];
        }, $baris);
    }
}
