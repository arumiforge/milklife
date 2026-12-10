<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Filters\AdminFilter;
use App\Libraries\Panel\TautanMasuk;
use App\Libraries\SesiAdmin;
use App\Models\AdminModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Masuk lewat tautan (K383): `admin/masuk/tautan/<token>`, di luar filter
 * `admin` supaya terbuka sebelum masuk.
 *
 * - GET `index`: tautan berlaku = halaman "Masuk sebagai …" dengan satu
 *   tombol; token belum dipakai, jadi pratinjau tautan di aplikasi pesan
 *   tidak menghabiskannya. Tidak berlaku = pesan dan tautan ke halaman
 *   masuk biasa (404).
 * - POST `masuk`: periksa lagi, catat pemakaian (`TautanMasuk::pakai()`),
 *   ganti sesi (sesi akun lain di peramban ini ikut diganti), lalu ke
 *   halaman awal peran akunnya (Dasbor, Lembar juri, atau Isian wasit).
 *   Dibatasi per alamat IP seperti formulir masuk.
 *
 * Jawaban tidak disimpan peramban atau proksi, dan alamatnya tidak dikirim
 * sebagai perujuk ke situs lain.
 */
class MasukTautanController extends BaseController
{
    public function index(string $token): ResponseInterface
    {
        $tautan = (new TautanMasuk())->periksa($token);

        if ($tautan === null) {
            return $this->tidakBerlaku();
        }

        $sekarang = session(SesiAdmin::KUNCI_ID) === null ? null : (string) session(SesiAdmin::KUNCI_NAMA);

        return $this->jawab(view('admin/masuk_tautan', [
            'token'    => $token,
            'tautan'   => $tautan,
            'peran'    => AdminModel::peranSah($tautan['peran'] ?? null),
            'sekarang' => $sekarang,
        ]));
    }

    public function masuk(string $token): ResponseInterface|RedirectResponse
    {
        $pembatas = service('throttler');

        if (! $pembatas->check('masuk_tautan_' . hash('sha256', $this->request->getIPAddress()), MasukController::BATAS_PERCOBAAN, MasukController::JENDELA_DETIK)) {
            return $this->tidakBerlaku('Terlalu banyak percobaan masuk. Tunggu ' . max(1, $pembatas->getTokenTime()) . ' detik, lalu buka tautannya lagi.', 429);
        }

        $daftar = new TautanMasuk();
        $tautan = $daftar->periksa($token);

        if ($tautan === null || ! $daftar->pakai($tautan, $this->request->getIPAddress())) {
            return $this->tidakBerlaku();
        }

        $peran = AdminModel::peranSah($tautan['peran'] ?? null);
        $sesi  = session();
        $sesi->regenerate(true);
        $sesi->remove(AdminFilter::KUNCI_TUJUAN);
        SesiAdmin::mulai(['id' => (int) $tautan['admin_id'], 'nama' => (string) $tautan['nama'], 'sandi' => (string) $tautan['sandi'], 'peran' => $peran]);

        return redirect()->to(AdminFilter::halamanAwal($peran));
    }

    private function tidakBerlaku(string $pesan = TautanMasuk::PESAN_TIDAK_BERLAKU, int $kode = 404): ResponseInterface
    {
        return $this->jawab(view('admin/masuk_tautan', ['galat' => $pesan]), $kode);
    }

    private function jawab(string $html, int $kode = 200): ResponseInterface
    {
        $this->response->removeHeader('Cache-Control');

        return $this->response
            ->setStatusCode($kode)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Referrer-Policy', 'no-referrer')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setBody($html);
    }
}
