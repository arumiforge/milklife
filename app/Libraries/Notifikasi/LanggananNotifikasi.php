<?php

namespace App\Libraries\Notifikasi;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\I18n\Time;
use Config\Notifikasi;

/**
 * Langganan notifikasi web push per peramban (F12-05, K201), tabel
 * `langganan_notifikasi`.
 *
 *     $langganan = new LanggananNotifikasi();
 *     [$data, $pesan] = $langganan->periksa($json);   // dari PushSubscription.toJSON()
 *     $langganan->simpan($data, 'Chrome, Android');  // baru atau diperbarui (endpoint sama)
 *     $langganan->hapus($endpoint);
 *
 * Alamat langganan (`endpoint`) hanya diterima dari layanan push yang
 * dikenal (`Notifikasi::$layananPush`), lewat `https://` tanpa port lain,
 * supaya kiriman panitia tidak bisa diarahkan ke alamat lain.
 */
final class LanggananNotifikasi
{
    public const TABEL = 'langganan_notifikasi';

    public const PANJANG_ENDPOINT = 1000;

    /**
     * Panjang kunci peramban setelah diurai: titik P-256 tak termampatkan dan rahasia autentikasi.
     */
    public const PANJANG_P256DH = 65;
    public const PANJANG_AUTH   = 16;

    public const PESAN_TIDAK_SAH = 'Peramban ini mengirim data notifikasi yang tidak bisa dipakai. Muat ulang halaman, lalu coba aktifkan lagi.';
    public const PESAN_LAYANAN   = 'Peramban ini memakai layanan notifikasi yang belum didukung. Coba dengan Chrome, Firefox, Edge, atau Safari.';

    private BaseConnection $db;

    private Notifikasi $config;

    public function __construct(?BaseConnection $db = null, ?Notifikasi $config = null)
    {
        $this->db     = $db ?? db_connect();
        $this->config = $config ?? config(Notifikasi::class);
    }

    /**
     * Periksa kiriman `PushSubscription.toJSON()`: `{endpoint, keys: {p256dh, auth}}`.
     *
     * @return array{0: array{endpoint: string, p256dh: string, auth: string}|null, 1: string|null} data atau pesan galat
     */
    public function periksa(mixed $kiriman): array
    {
        if (! is_array($kiriman) || ! is_string($kiriman['endpoint'] ?? null) || ! is_array($kiriman['keys'] ?? null)) {
            return [null, self::PESAN_TIDAK_SAH];
        }

        $endpoint = trim($kiriman['endpoint']);
        $p256dh   = $kiriman['keys']['p256dh'] ?? null;
        $auth     = $kiriman['keys']['auth'] ?? null;

        if ($endpoint === '' || strlen($endpoint) > self::PANJANG_ENDPOINT || ! is_string($p256dh) || ! is_string($auth)) {
            return [null, self::PESAN_TIDAK_SAH];
        }

        $kunci = KunciVapid::urai($p256dh);
        $rahasia = KunciVapid::urai($auth);

        if ($kunci === null || strlen($kunci) !== self::PANJANG_P256DH || $kunci[0] !== "\x04"
            || $rahasia === null || strlen($rahasia) !== self::PANJANG_AUTH) {
            return [null, self::PESAN_TIDAK_SAH];
        }

        if (! $this->alamatLayananPush($endpoint)) {
            return [null, self::PESAN_LAYANAN];
        }

        return [['endpoint' => $endpoint, 'p256dh' => trim($p256dh), 'auth' => trim($auth)], null];
    }

    /**
     * Alamat `https://` di host layanan push yang dikenal, tanpa nama pengguna atau port lain.
     */
    public function alamatLayananPush(string $alamat): bool
    {
        if (preg_match('/[\s\x00-\x1f\x7f\\\\]/', $alamat) === 1) {
            return false;
        }

        $bagian = parse_url($alamat);

        if (! is_array($bagian) || strtolower($bagian['scheme'] ?? '') !== 'https' || ! isset($bagian['host'])
            || isset($bagian['user']) || isset($bagian['pass']) || (isset($bagian['port']) && $bagian['port'] !== 443)) {
            return false;
        }

        $host = strtolower($bagian['host']);

        foreach ($this->config->layananPush as $akhiran) {
            $akhiran = strtolower(ltrim($akhiran, '.'));

            if ($host === $akhiran || str_ends_with($host, '.' . $akhiran)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Simpan langganan; endpoint yang sudah ada diperbarui kuncinya.
     *
     * @param array{endpoint: string, p256dh: string, auth: string} $data
     *
     * @return bool true bila langganan baru
     */
    public function simpan(array $data, string $perangkat): bool
    {
        $sidik = self::sidik($data['endpoint']);
        $baris = [
            'endpoint'  => $data['endpoint'],
            'p256dh'    => $data['p256dh'],
            'auth'      => $data['auth'],
            'perangkat' => mb_substr($perangkat, 0, 100),
        ];

        $ada = $this->db->table(self::TABEL)->select('id')->where('sidik', $sidik)->get()->getRowArray();

        if (is_array($ada)) {
            $this->db->table(self::TABEL)->where('id', (int) $ada['id'])->update($baris);

            return false;
        }

        $this->db->table(self::TABEL)->insert($baris + [
            'sidik'       => $sidik,
            'dibuat_pada' => Time::now()->toDateTimeString(),
        ]);

        return true;
    }

    /**
     * Hapus langganan menurut alamatnya.
     *
     * @return bool true bila ada yang dihapus
     */
    public function hapus(string $endpoint): bool
    {
        $this->db->table(self::TABEL)->where('sidik', self::sidik(trim($endpoint)))->delete();

        return $this->db->affectedRows() > 0;
    }

    /**
     * @param list<int> $id
     */
    public function hapusId(array $id): void
    {
        if ($id !== []) {
            $this->db->table(self::TABEL)->whereIn('id', $id)->delete();
        }
    }

    /**
     * Tandai langganan yang kirimannya diterima layanan push.
     *
     * @param list<int> $id
     */
    public function tandaiDipakai(array $id): void
    {
        if ($id !== []) {
            $this->db->table(self::TABEL)->whereIn('id', $id)->update(['dipakai_pada' => Time::now()->toDateTimeString()]);
        }
    }

    public function jumlah(): int
    {
        return $this->db->table(self::TABEL)->countAllResults();
    }

    /**
     * Banyaknya langganan dengan id lebih besar dari `$setelah`.
     */
    public function jumlahSetelah(int $setelah): int
    {
        return $this->db->table(self::TABEL)->where('id >', $setelah)->countAllResults();
    }

    /**
     * Langganan berikutnya urut id, untuk dikirimi sepotong-sepotong.
     *
     * @return list<array{id: int, endpoint: string, p256dh: string, auth: string}>
     */
    public function potongan(int $setelah, int $batas): array
    {
        $baris = $this->db->table(self::TABEL)
            ->select('id, endpoint, p256dh, auth')
            ->where('id >', $setelah)
            ->orderBy('id')
            ->limit($batas)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $b): array => [
            'id'       => (int) $b['id'],
            'endpoint' => (string) $b['endpoint'],
            'p256dh'   => (string) $b['p256dh'],
            'auth'     => (string) $b['auth'],
        ], $baris);
    }

    public static function sidik(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    /**
     * Nama peramban dan sistem singkat dari kepala `User-Agent`, misalnya
     * "Chrome, Android". Kosong bila tidak dikenali.
     */
    public static function ringkasPerangkat(string $kepala): string
    {
        $ua = new UserAgent();
        $ua->parse(trim($kepala));

        $peramban = trim($ua->getBrowser());
        $sistem   = trim($ua->getPlatform());
        $sistem   = $sistem === 'Unknown Platform' ? '' : $sistem;

        return mb_substr(implode(', ', array_filter([$peramban, $sistem], static fn (string $t): bool => $t !== '')), 0, 100);
    }
}
