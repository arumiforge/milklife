<?php

namespace App\Libraries\Panel;

use App\Libraries\SesiAdmin;
use App\Models\AdminModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DateTimeInterface;

/**
 * Tautan masuk panel (K383): admin membuat tautan sekali klik untuk satu akun
 * (admin, juri, atau wasit) di Pengaturan > Tautan masuk, atau lewat
 * `php spark admin:tautan`. Pemegang tautan masuk tanpa mengetik nama
 * pengguna dan kata sandi.
 *
 * - Token 48 huruf heksadesimal acak (`random_bytes`); yang disimpan hanya
 *   hash SHA-256-nya, jadi tautan hanya tampil sekali saat dibuat.
 * - Berlaku sampai waktu tertentu (`BERLAKU`, bawaan 1 hari). Sekali pakai
 *   (bawaan) atau boleh dipakai berulang selama masih berlaku.
 * - Tidak berlaku lagi bila dicabut admin, lewat waktunya, sudah dipakai
 *   (sekali pakai), akunnya dihapus, atau kata sandi akunnya diganti
 *   (`sidik`, sama dengan sesi, K67).
 * - Membuka tautan (GET) hanya menampilkan tombol Masuk; token baru dipakai
 *   saat tombol ditekan (POST), supaya pratinjau tautan di WhatsApp tidak
 *   menghabiskan tautan sekali pakai.
 *
 *     $tautan = new TautanMasuk();
 *     $baru   = $tautan->buat(5, 1440, true, ['id' => 1, 'nama' => 'Admin']);
 *     TautanMasuk::alamat($baru['token']);     // https://…/admin/masuk/tautan/3f9a…
 *     $sah    = $tautan->periksa($baru['token']);   // baris tautan + akun, atau null
 *     $tautan->pakai($sah, '127.0.0.1');            // true bila berhasil dipakai
 */
final class TautanMasuk
{
    public const TABEL = 'tautan_masuk';

    /**
     * Panjang token (huruf heksadesimal).
     */
    public const PANJANG_TOKEN = 48;

    /**
     * Pilihan masa berlaku: menit => label.
     *
     * @var array<int, string>
     */
    public const BERLAKU = [
        60    => '1 jam',
        360   => '6 jam',
        1440  => '1 hari',
        4320  => '3 hari',
        10080 => '7 hari',
    ];

    public const BERLAKU_BAWAAN = 1440;

    /**
     * Tautan yang sudah tidak berlaku tetap tampil di daftar selama ini (hari), lalu dihapus.
     */
    public const SIMPAN_HARI = 14;

    public const AKTIF       = 'aktif';
    public const DIPAKAI     = 'dipakai';
    public const KEDALUWARSA = 'kedaluwarsa';
    public const DICABUT     = 'dicabut';
    public const SANDI_BARU  = 'sandi_baru';

    /**
     * Label status untuk daftar.
     *
     * @var array<string, string>
     */
    public const LABEL_STATUS = [
        self::AKTIF       => 'Aktif',
        self::DIPAKAI     => 'Sudah dipakai',
        self::KEDALUWARSA => 'Lewat waktu',
        self::DICABUT     => 'Dicabut',
        self::SANDI_BARU  => 'Kata sandi diganti',
    ];

    public const PESAN_TIDAK_BERLAKU = 'Tautan masuk ini tidak berlaku lagi. Mungkin sudah dipakai, sudah lewat waktunya, atau sudah dicabut admin. Minta tautan baru ke admin panitia, atau masuk dengan nama pengguna dan kata sandi.';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Buat tautan untuk satu akun. `null` bila akunnya tidak ada atau masa
     * berlakunya bukan pilihan `BERLAKU`.
     *
     * @param array{id: int|null, nama: string} $pembuat
     *
     * @return array{id: int, token: string, berlaku_sampai: string}|null
     */
    public function buat(int $adminId, int $menit, bool $sekaliPakai, array $pembuat, ?DateTimeInterface $kini = null): ?array
    {
        $akun = model(AdminModel::class, false)->untukSesi($adminId);

        if ($akun === null || ! isset(self::BERLAKU[$menit])) {
            return null;
        }

        $kini    = self::waktu($kini);
        $token   = bin2hex(random_bytes(intdiv(self::PANJANG_TOKEN, 2)));
        $sampai  = $kini->addMinutes($menit)->format('Y-m-d H:i:s');

        $this->db->table(self::TABEL)->insert([
            'admin_id'       => $adminId,
            'token_hash'     => self::hash($token),
            'sidik'          => SesiAdmin::sidik($akun['sandi']),
            'sekali_pakai'   => $sekaliPakai ? 1 : 0,
            'berlaku_sampai' => $sampai,
            'dibuat_pada'    => $kini->format('Y-m-d H:i:s'),
            'dibuat_oleh_id' => $pembuat['id'],
            'dibuat_oleh'    => mb_substr($pembuat['nama'], 0, 100),
        ]);

        return ['id' => (int) $this->db->insertID(), 'token' => $token, 'berlaku_sampai' => $sampai];
    }

    /**
     * Tautan yang masih berlaku untuk token ini, bersama akunnya; `null`
     * bila token tidak dikenal atau tautannya tidak berlaku lagi.
     *
     * @return array<string, mixed>|null baris `tautan_masuk` ditambah `nama`, `nama_pengguna`, `peran`, `sandi` akun
     */
    public function periksa(string $token, ?DateTimeInterface $kini = null): ?array
    {
        if (! self::tokenSah($token)) {
            return null;
        }

        $baris = $this->db->table(self::TABEL . ' t')
            ->select('t.*, a.nama, a.nama_pengguna, a.peran, a.sandi')
            ->join('admin a', 'a.id = t.admin_id')
            ->where('t.token_hash', self::hash($token))
            ->get()->getRowArray();

        if (! is_array($baris) || self::status($baris, self::waktu($kini)) !== self::AKTIF) {
            return null;
        }

        return $baris;
    }

    /**
     * Catat pemakaian tautan hasil `periksa()`. Tautan sekali pakai hanya
     * bisa dipakai satu kali walau dua permintaan datang bersamaan.
     *
     * @param array<string, mixed> $tautan
     */
    public function pakai(array $tautan, string $ip, ?DateTimeInterface $kini = null): bool
    {
        $pembangun = $this->db->table(self::TABEL)
            ->where('id', (int) $tautan['id'])
            ->where('dicabut_pada', null);

        if ((int) $tautan['sekali_pakai'] === 1) {
            $pembangun->where('jumlah_pakai', 0);
        }

        $pembangun
            ->set('jumlah_pakai', 'jumlah_pakai + 1', false)
            ->set('dipakai_pada', self::waktu($kini)->format('Y-m-d H:i:s'))
            ->set('ip_terakhir', mb_substr($ip, 0, 45))
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * Cabut satu tautan yang belum dicabut. `false` bila tidak ada.
     */
    public function cabut(int $id, ?DateTimeInterface $kini = null): bool
    {
        $this->db->table(self::TABEL)
            ->where('id', $id)
            ->where('dicabut_pada', null)
            ->update(['dicabut_pada' => self::waktu($kini)->format('Y-m-d H:i:s')]);

        return $this->db->affectedRows() === 1;
    }

    /**
     * Semua tautan, terbaru dulu, dengan nama akun dan statusnya. Tautan yang
     * lewat waktu lebih dari `SIMPAN_HARI` hari dihapus lebih dulu.
     *
     * @return list<array<string, mixed>>
     */
    public function daftar(?DateTimeInterface $kini = null): array
    {
        $kini = self::waktu($kini);

        $this->db->table(self::TABEL)
            ->where('berlaku_sampai <', $kini->subDays(self::SIMPAN_HARI)->format('Y-m-d H:i:s'))
            ->delete();

        $baris = $this->db->table(self::TABEL . ' t')
            ->select('t.*, a.nama, a.nama_pengguna, a.peran, a.sandi')
            ->join('admin a', 'a.id = t.admin_id')
            ->orderBy('t.dibuat_pada', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->get()->getResultArray();

        return array_map(static function (array $b) use ($kini): array {
            $b['status'] = self::status($b, $kini);
            unset($b['sandi'], $b['token_hash']);

            return $b;
        }, $baris);
    }

    /**
     * Status satu baris tautan (bergabung dengan `admin.sandi`), murni.
     *
     * @param array<string, mixed> $b
     */
    public static function status(array $b, DateTimeInterface $kini): string
    {
        return match (true) {
            $b['dicabut_pada'] !== null                                       => self::DICABUT,
            (int) $b['sekali_pakai'] === 1 && (int) $b['jumlah_pakai'] > 0    => self::DIPAKAI,
            (string) $b['berlaku_sampai'] <= $kini->format('Y-m-d H:i:s')     => self::KEDALUWARSA,
            ! hash_equals((string) $b['sidik'], SesiAdmin::sidik((string) $b['sandi'])) => self::SANDI_BARU,
            default                                                           => self::AKTIF,
        };
    }

    /**
     * Alamat lengkap tautan masuk.
     */
    public static function alamat(string $token): string
    {
        return site_url('admin/masuk/tautan/' . $token);
    }

    /**
     * Bentuk token benar? (48 huruf heksadesimal kecil)
     */
    public static function tokenSah(string $token): bool
    {
        return preg_match('/\A[a-f0-9]{' . self::PANJANG_TOKEN . '}\z/D', $token) === 1;
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Masa berlaku dari isian formulir; pilihan lain menjadi bawaan.
     */
    public static function menit(mixed $isian): int
    {
        return is_numeric($isian) && isset(self::BERLAKU[(int) $isian]) ? (int) $isian : self::BERLAKU_BAWAAN;
    }

    private static function waktu(?DateTimeInterface $kini): Time
    {
        return $kini === null ? Time::now(config('App')->appTimezone) : Time::createFromInstance($kini);
    }
}
