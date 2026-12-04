<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Filters\AdminFilter;
use App\Libraries\SesiAdmin;
use App\Libraries\Turnstile;
use App\Models\AdminModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Masuk dan keluar panel admin.
 *
 * Bila Cloudflare Turnstile aktif (K122), formulir masuk memuat pemeriksaan
 * keamanan dan tokennya diperiksa sebelum kata sandi; gagal = 403. Bila
 * Cloudflare bermasalah, mengosongkan `turnstile.kunciRahasia` di `.env`
 * mematikannya supaya admin tetap bisa masuk.
 */
class MasukController extends BaseController
{
    /**
     * Batas percobaan masuk per alamat IP dalam satu jendela waktu.
     */
    public const BATAS_PERCOBAAN = 5;

    /**
     * Lama jendela pembatasan percobaan masuk, dalam detik.
     */
    public const JENDELA_DETIK = 60;

    public const PESAN_GAGAL = 'Nama pengguna atau kata sandi salah.';

    /**
     * Kunci cache hash tiruan (K236).
     */
    public const KUNCI_HASH_TIRUAN = 'masuk_admin_hash_tiruan';

    /**
     * Lama hash tiruan disimpan di cache, dalam detik (30 hari).
     */
    private const LAMA_HASH_TIRUAN = 30 * DAY;

    /**
     * GET /admin/masuk
     */
    public function index(): string
    {
        $pesan = session()->getFlashdata('pesan_masuk');

        return $this->tampilkan(info: is_string($pesan) ? $pesan : null);
    }

    /**
     * POST /admin/masuk
     *
     * @return RedirectResponse|string
     */
    public function masuk()
    {
        $namaPengguna = (string) $this->request->getPost('nama_pengguna');
        $sandi        = (string) $this->request->getPost('sandi');

        // Setiap percobaan dihitung, berhasil atau gagal, sebelum kata sandi diperiksa.
        $pembatas = service('throttler');
        if (! $pembatas->check($this->kunciPembatas(), self::BATAS_PERCOBAAN, self::JENDELA_DETIK)) {
            $detik = max(1, $pembatas->getTokenTime());

            $this->response->setStatusCode(429);
            $this->response->setHeader('Retry-After', (string) $detik);

            return $this->tampilkan(
                galat: 'Terlalu banyak percobaan masuk. Tunggu ' . $detik . ' detik, lalu coba masuk lagi.',
                namaPengguna: $namaPengguna,
            );
        }

        $galatKeamanan = (new Turnstile())->periksa($this->request->getPost(Turnstile::NAMA_ISIAN), Turnstile::AKSI_MASUK, $this->request->getIPAddress());

        if ($galatKeamanan !== null) {
            $this->response->setStatusCode(403);

            return $this->tampilkan(galat: $galatKeamanan, namaPengguna: $namaPengguna);
        }

        $validasi = service('validation');
        $validasi->setRules([
            'nama_pengguna' => [
                'label'  => 'Nama pengguna',
                'rules'  => 'required|max_length[100]',
                'errors' => [
                    'required'   => 'Nama pengguna belum diisi. Tulis nama pengguna Anda.',
                    'max_length' => self::PESAN_GAGAL,
                ],
            ],
            'sandi' => [
                'label'  => 'Kata sandi',
                'rules'  => 'required|max_length[255]',
                'errors' => [
                    'required'   => 'Kata sandi belum diisi. Tulis kata sandi Anda.',
                    'max_length' => self::PESAN_GAGAL,
                ],
            ],
        ]);

        if (! $validasi->run(['nama_pengguna' => trim($namaPengguna), 'sandi' => $sandi])) {
            return $this->tampilkan(galat: implode(' ', $validasi->getErrors()), namaPengguna: $namaPengguna);
        }

        $model = model(AdminModel::class);
        $admin = $model->cariNamaPengguna($namaPengguna);
        $hash  = $admin['sandi'] ?? self::hashTiruan();
        $cocok = password_verify($sandi, $hash);

        if ($admin === null || ! $cocok) {
            return $this->tampilkan(galat: self::PESAN_GAGAL, namaPengguna: $namaPengguna);
        }

        if (password_needs_rehash($hash, PASSWORD_DEFAULT) && $model->simpanSandi((int) $admin['id'], $sandi)) {
            // Sidik sesi harus dari hash yang baru saja disimpan.
            $admin['sandi'] = $model->sandiTersimpan((int) $admin['id']) ?? $hash;
        }

        $sesi   = session();
        $tujuan = AdminFilter::tujuanAman($sesi->get(AdminFilter::KUNCI_TUJUAN));
        $peran  = AdminModel::peranSah($admin['peran'] ?? null);

        // Akun juri dan wasit hanya kembali ke alamat yang boleh dibukanya (F11-16, K223).
        if ($tujuan !== null && ! AdminFilter::bolehUntuk($peran, explode('?', $tujuan, 2)[0])) {
            $tujuan = null;
        }

        $sesi->regenerate(true);
        $sesi->remove(AdminFilter::KUNCI_TUJUAN);
        SesiAdmin::mulai($admin);

        return redirect()->to($tujuan ?? AdminFilter::halamanAwal($peran));
    }

    /**
     * POST /admin/keluar
     */
    public function keluar(): RedirectResponse
    {
        SesiAdmin::akhiri();

        return redirect()->to('admin/masuk')->with('pesan_masuk', 'Anda sudah keluar.');
    }

    /**
     * Hash dari nilai acak yang tidak diketahui siapa pun, dipakai saat nama
     * pengguna tidak ditemukan supaya pemeriksaan kata sandi tetap dijalankan.
     * Dibuat dengan `PASSWORD_DEFAULT`, sama dengan hash akun (`AdminModel`),
     * sehingga lamanya sama dan tidak membedakan nama pengguna yang ada dan
     * tidak ada (K236). Disimpan di cache supaya tidak dibuat setiap
     * permintaan; dibuat ulang bila biaya bawaan PHP berubah. Bukan kata
     * sandi akun mana pun.
     */
    public static function hashTiruan(): string
    {
        $cache = service('cache');
        $hash  = $cache->get(self::KUNCI_HASH_TIRUAN);

        if (is_string($hash) && password_get_info($hash)['algo'] !== null && ! password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            return $hash;
        }

        $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $cache->save(self::KUNCI_HASH_TIRUAN, $hash, self::LAMA_HASH_TIRUAN);

        return $hash;
    }

    private function tampilkan(?string $galat = null, ?string $info = null, string $namaPengguna = ''): string
    {
        return view('admin/masuk', [
            'galat'        => $galat,
            'info'         => $info,
            'namaPengguna' => $namaPengguna,
            'turnstile'    => (new Turnstile())->untukHalaman(Turnstile::AKSI_MASUK),
        ]);
    }

    /**
     * Kunci pembatas per alamat IP. Di-hash supaya tidak memuat karakter yang
     * tidak boleh dipakai sebagai kunci cache (misalnya `:` pada IPv6).
     */
    private function kunciPembatas(): string
    {
        return 'masuk_admin_' . hash('sha256', $this->request->getIPAddress());
    }
}
