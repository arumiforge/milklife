<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\SesiAdmin;
use App\Models\AdminModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Halaman Akun: admin yang sedang masuk mengganti nama, nama pengguna, dan
 * kata sandinya sendiri (K26). Akun juri dan wasit hanya mengganti nama dan
 * kata sandi; nama penggunanya diganti admin di Pengaturan > Akun juri dan
 * wasit (K181, K223).
 * Akun yang diubah selalu `admin_id` di sesi; tidak ada ID di alamat atau
 * formulir.
 *
 * - `GET admin/akun` → `index`: dua formulir di satu halaman.
 * - `POST admin/akun` → `simpan`: nama dan nama pengguna. Kata sandi saat ini
 *   wajib bila nama pengguna diganti; mengganti nama tampilan saja tidak.
 * - `POST admin/akun/sandi` → `simpanSandi`: kata sandi saat ini, kata sandi
 *   baru, dan ulangannya. Setelah berhasil, ID sesi dibuat ulang dan admin
 *   tetap masuk; sesi lain milik akun yang sama diminta masuk lagi pada
 *   permintaan berikutnya (K67, `SesiAdmin`).
 *
 * Percobaan yang memeriksa kata sandi saat ini dibatasi per akun, seperti
 * halaman masuk: 5 percobaan, lalu satu percobaan baru tiap 12 detik.
 */
class AkunController extends BaseController
{
    /**
     * Batas percobaan yang memeriksa kata sandi saat ini, per akun.
     */
    public const BATAS_PERCOBAAN = 5;

    /**
     * Lama jendela pembatasan, dalam detik.
     */
    public const JENDELA_DETIK = 60;

    /**
     * Isian kata sandi lebih panjang dari ini langsung dianggap salah, tanpa
     * diperiksa (sama dengan batas di halaman masuk).
     */
    private const PANJANG_SANDI_DIPERIKSA = 255;

    private const ALAMAT = 'admin/akun';

    public const PESAN_SANDI_DIGANTI = 'Kata sandi sudah diganti. Perangkat lain yang masuk dengan akun ini akan diminta masuk lagi. Pakai kata sandi baru saat masuk berikutnya.';

    public const PESAN_SANDI_SALAH = 'Kata sandi saat ini salah. Tulis kata sandi yang Anda pakai untuk masuk ke panel ini.';

    /**
     * GET /admin/akun
     */
    public function index(): ResponseInterface|string
    {
        $admin = $this->adminMasuk();
        if ($admin === null) {
            return $this->akunTidakDitemukan();
        }

        return $this->tampilkan($admin);
    }

    /**
     * POST /admin/akun — nama dan nama pengguna.
     */
    public function simpan(): ResponseInterface|string
    {
        $admin = $this->adminMasuk();
        if ($admin === null) {
            return $this->akunTidakDitemukan();
        }

        $model = model(AdminModel::class);
        $juri  = AdminModel::terbatas($admin['peran'] ?? AdminModel::PERAN_ADMIN);
        $isian = [
            'nama' => trim((string) $this->request->getPost('nama')),
            // Juri dan wasit hanya mengganti nama tampilan; nama penggunanya diganti
            // admin di Pengaturan > Akun juri dan wasit (K181, K223). Isian yang dikirim
            // diabaikan, jadi formulir buatan pun tidak bisa menggantinya.
            'nama_pengguna' => $juri
                ? (string) $admin['nama_pengguna']
                : AdminModel::normalkanNamaPengguna((string) $this->request->getPost('nama_pengguna')),
        ];
        $sandi = (string) $this->request->getPost('sandi_akun');

        $galat = $model->periksaIsian($isian, false, (int) $admin['id']);

        // Nama pengguna dipakai untuk masuk, jadi menggantinya perlu kata
        // sandi saat ini. Nama tampilan saja boleh diganti tanpa kata sandi.
        if ($isian['nama_pengguna'] !== $admin['nama_pengguna']) {
            $tunggu = $this->tungguPembatas((int) $admin['id']);
            if ($tunggu !== null) {
                $this->response->setStatusCode(429);
                $this->response->setHeader('Retry-After', (string) $tunggu);

                return $this->tampilkan($admin, isianAkun: $isian, galatAkun: $galat + [
                    'sandi_akun' => self::pesanTerlaluBanyak($tunggu),
                ]);
            }

            $pesanSandi = $this->periksaSandiSaatIni(
                $sandi,
                (string) $admin['sandi'],
                'Kata sandi saat ini belum diisi. Untuk mengganti nama pengguna, tulis kata sandi yang Anda pakai untuk masuk.',
            );
            if ($pesanSandi !== null) {
                $galat['sandi_akun'] = $pesanSandi;
            }
        }

        if ($galat !== []) {
            return $this->tampilkan($admin, isianAkun: $isian, galatAkun: $galat);
        }

        if (! $model->update((int) $admin['id'], $isian)) {
            // Misalnya nama pengguna baru saja dipakai admin lain.
            return $this->tampilkan($admin, isianAkun: $isian, galatAkun: $model->errors());
        }

        session()->set(SesiAdmin::KUNCI_NAMA, $isian['nama']);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Akun disimpan', [], 'sukses', $juri ? 'Nama tersimpan.' : 'Nama dan nama pengguna tersimpan.'));
    }

    /**
     * POST /admin/akun/sandi — ganti kata sandi.
     */
    public function simpanSandi(): ResponseInterface|string
    {
        $admin = $this->adminMasuk();
        if ($admin === null) {
            return $this->akunTidakDitemukan();
        }

        $saatIni = (string) $this->request->getPost('sandi_saat_ini');
        $baru    = (string) $this->request->getPost('sandi_baru');
        $ulangi  = (string) $this->request->getPost('ulangi_sandi');

        // Setiap percobaan dihitung sebelum kata sandi diperiksa.
        $tunggu = $this->tungguPembatas((int) $admin['id']);
        if ($tunggu !== null) {
            $this->response->setStatusCode(429);
            $this->response->setHeader('Retry-After', (string) $tunggu);

            return $this->tampilkan($admin, galatSandi: ['sandi_saat_ini' => self::pesanTerlaluBanyak($tunggu)]);
        }

        $galat = [];

        $pesanSandi = $this->periksaSandiSaatIni(
            $saatIni,
            (string) $admin['sandi'],
            'Kata sandi saat ini belum diisi. Tulis kata sandi yang Anda pakai untuk masuk.',
        );
        if ($pesanSandi !== null) {
            $galat['sandi_saat_ini'] = $pesanSandi;
        }

        if ($baru === '') {
            $galat['sandi_baru'] = 'Kata sandi baru belum diisi. Buat kata sandi baru paling sedikit ' . AdminModel::SANDI_MINIMAL . ' karakter.';
        } else {
            $galatModel = model(AdminModel::class)->periksaIsian(['sandi' => $baru]);
            if (isset($galatModel['sandi'])) {
                $galat['sandi_baru'] = $galatModel['sandi'];
            } elseif ($pesanSandi === null && $baru === $saatIni) {
                $galat['sandi_baru'] = 'Kata sandi baru sama dengan kata sandi saat ini. Buat kata sandi yang berbeda.';
            }
        }

        if ($ulangi === '') {
            $galat['ulangi_sandi'] = 'Kotak Ulangi kata sandi baru belum diisi. Ketik sekali lagi kata sandi baru yang sama.';
        } elseif ($baru !== '' && $ulangi !== $baru) {
            $galat['ulangi_sandi'] = 'Kata sandi yang diulang tidak sama dengan kata sandi baru. Ketik ulang keduanya.';
        }

        if ($galat !== []) {
            return $this->tampilkan($admin, galatSandi: $galat);
        }

        $model = model(AdminModel::class);
        if (! $model->simpanSandi((int) $admin['id'], $baru)) {
            return $this->tampilkan($admin, galatSandi: ['sandi_baru' => (string) ($model->errors()['sandi'] ?? 'Kata sandi belum bisa disimpan. Coba sekali lagi.')]);
        }

        // ID sesi baru, isi sesi (admin tetap masuk) dipertahankan. Sidik
        // diperbarui ke hash baru supaya hanya sesi lain yang dikeluarkan.
        Factories::libraries(SesiAdmin::class)->perbaruiSidik((int) $admin['id']);
        session()->regenerate(true);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Kata sandi diganti', [], 'sukses', self::PESAN_SANDI_DIGANTI));
    }

    /**
     * Admin yang sedang masuk, atau `null` bila akunnya sudah tidak ada.
     *
     * @return array<string, mixed>|null
     */
    private function adminMasuk(): ?array
    {
        $id = session(SesiAdmin::KUNCI_ID);

        if (! is_int($id) || $id < 1) {
            return null;
        }

        return model(AdminModel::class)->find($id);
    }

    /**
     * Akun di sesi sudah dihapus (lewat basis data): keluarkan, lalu ke
     * halaman masuk dengan penjelasan.
     */
    private function akunTidakDitemukan(): ResponseInterface
    {
        SesiAdmin::akhiri();

        return redirect()->to('admin/masuk')->with('pesan_masuk', SesiAdmin::PESAN_AKUN_HILANG);
    }

    /**
     * Pesan galat untuk kata sandi saat ini, atau `null` bila benar.
     */
    private function periksaSandiSaatIni(string $sandi, string $hash, string $pesanKosong): ?string
    {
        if ($sandi === '') {
            return $pesanKosong;
        }

        if (strlen($sandi) > self::PANJANG_SANDI_DIPERIKSA || ! password_verify($sandi, $hash)) {
            return self::PESAN_SANDI_SALAH;
        }

        return null;
    }

    /**
     * Catat satu percobaan. Mengembalikan lama tunggu (detik) bila batas
     * sudah terlampaui, atau `null` bila percobaan boleh dilanjutkan.
     */
    private function tungguPembatas(int $idAdmin): ?int
    {
        $pembatas = service('throttler');

        if ($pembatas->check('sandi_akun_' . $idAdmin, self::BATAS_PERCOBAAN, self::JENDELA_DETIK)) {
            return null;
        }

        return max(1, $pembatas->getTokenTime());
    }

    private static function pesanTerlaluBanyak(int $detik): string
    {
        return 'Terlalu banyak percobaan kata sandi. Tunggu ' . $detik . ' detik, lalu coba lagi.';
    }

    /**
     * @param array<string, mixed>       $admin
     * @param array<string, string>|null $isianAkun  isian nama dan nama pengguna yang tadi diketik
     * @param array<string, string>      $galatAkun
     * @param array<string, string>      $galatSandi
     */
    private function tampilkan(array $admin, ?array $isianAkun = null, array $galatAkun = [], array $galatSandi = []): string
    {
        return view('admin/akun', [
            'admin'      => $admin,
            'isianAkun'  => $isianAkun ?? [
                'nama'          => (string) $admin['nama'],
                'nama_pengguna' => (string) $admin['nama_pengguna'],
            ],
            'galatAkun'  => $galatAkun,
            'galatSandi' => $galatSandi,
        ]);
    }
}
