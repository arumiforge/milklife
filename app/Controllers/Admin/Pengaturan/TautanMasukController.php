<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\TautanMasuk;
use App\Models\AdminModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pengaturan > Tautan masuk: `/admin/pengaturan/tautan-masuk` (K383), hanya
 * untuk akun admin (juri dan wasit tidak bisa membuka Pengaturan).
 *
 * - `index`: formulir buat tautan (akun, masa berlaku, sekali pakai) dan
 *   daftar tautan beserta statusnya. Tautan yang baru dibuat tampil sekali
 *   di atas (sesi kilat `tautan_baru`) dengan tombol Salin dan Kirim lewat
 *   WhatsApp; setelah itu tidak bisa dilihat lagi.
 * - `buat`: tautan baru untuk akun mana pun (`TautanMasuk::buat()`).
 * - `cabut`: tautan tidak berlaku lagi; sesi yang sudah masuk lewat tautan
 *   itu tidak ikut keluar (ganti kata sandi akunnya untuk itu, K67).
 */
class TautanMasukController extends BaseController
{
    public const ALAMAT = 'admin/pengaturan/tautan-masuk';

    public function index(): string
    {
        $baru = session()->getFlashdata('tautan_baru');

        return view('admin/pengaturan/tautan_masuk/index', [
            'akun'   => model(AdminModel::class)->select('id, nama, nama_pengguna, peran')->orderBy('peran')->orderBy('nama')->orderBy('id')->findAll(),
            'daftar' => (new TautanMasuk())->daftar(),
            'baru'   => is_array($baru) ? $baru : null,
        ]);
    }

    public function buat(): RedirectResponse
    {
        $id    = (int) $this->request->getPost('admin_id');
        $menit = TautanMasuk::menit($this->request->getPost('berlaku'));
        $sekali = $this->request->getPost('sekali_pakai') !== null;
        $akun  = $id > 0 ? model(AdminModel::class)->find($id) : null;
        $baru  = $akun === null ? null : (new TautanMasuk())->buat($id, $menit, $sekali, RiwayatAdmin::pelakuSesi());

        if ($baru === null) {
            return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Tautan belum dibuat', [], 'galat', 'Pilih akun yang akan dimasuki lewat tautan ini.'));
        }

        return redirect()->to(self::ALAMAT)->with('tautan_baru', [
            'alamat'         => TautanMasuk::alamat($baru['token']),
            'nama'           => (string) $akun['nama'],
            'nama_pengguna'  => (string) $akun['nama_pengguna'],
            'peran'          => AdminModel::peranSah($akun['peran'] ?? null),
            'berlaku_sampai' => $baru['berlaku_sampai'],
            'sekali_pakai'   => $sekali,
        ]);
    }

    public function cabut(int $id): RedirectResponse
    {
        if (! (new TautanMasuk())->cabut($id)) {
            return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Tautan tidak ditemukan', [], 'galat', 'Tautan ini tidak ada atau sudah dicabut.'));
        }

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Tautan dicabut', [], 'sukses', 'Tautan masuk ini tidak bisa dipakai lagi. Orang yang sudah masuk lewat tautan ini tetap masuk sampai keluar; ganti kata sandi akunnya bila ia harus dikeluarkan sekarang.'));
    }
}
