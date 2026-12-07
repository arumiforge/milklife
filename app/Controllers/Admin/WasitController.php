<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\SesiAdmin;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * Isian wasit (F13-02, K223): `admin/wasit`, untuk admin dan akun wasit.
 * Wasit menggabungkan lembar juri di lembar wasit; hasilnya diisi di sini
 * apa adanya (K197), satu heat sekali simpan.
 *
 * - `index`: babak per hari jadwal dengan saringan hari, sesi, kata cari,
 *   dan belum lengkap (sama dengan Lembar juri).
 * - `babak`: tiap heat satu blok yang bisa dibuka-tutup (Buka semua, Tutup
 *   semua), kartu ringkas per atlet (3 per baris di layar lebar, 1 di
 *   ponsel), dan foto lembar juri heat itu (`aset/js/admin-juri.js`).
 * - `simpan`: satu heat lewat `IsianWasit::simpanSeri()`. Dari skrip
 *   (`aset/js/admin-wasit.js`) dijawab JSON, tanpa skrip dialihkan kembali ke
 *   heat itu (isian yang salah dikembalikan lewat sesi kilat). Angin heat
 *   (`angin`, F15-14) ikut disimpan. Peringkat yang berbeda dari urutan
 *   prestasi tidak ditolak (F15-27, K299): JSON membawa `peringatan`, tanpa
 *   skrip menjadi pesan kilat `pesan_peringatan`.
 * - `ketinggian`: daftar ketinggian Lompat Tinggi satu babak (F15-14).
 */
class WasitController extends BaseController
{
    public function index(): string
    {
        // Foto babak yang sudah dihapus (baris terhapus berantai) dibersihkan di sini juga.
        (new FotoLembarJuri())->bersihkanYatim();
        $daftar   = (new LembarJuri())->daftar(new DateTimeImmutable());
        $saringan = JuriController::saringan($this->request->getGet());

        return view('admin/wasit/index', [
            'hari'      => LembarJuri::saring($daftar['hari'], $saringan),
            'semuaHari' => array_keys($daftar['hari']),
            'hariIni'   => $daftar['hari_ini'],
            'saringan'  => $saringan,
            'sesi'      => (new SesiLomba())->semua(),
            'adaBabak'  => $daftar['hari'] !== [],
        ]);
    }

    public function babak(int $id): string
    {
        $heat    = (new LembarJuri())->heat($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        $buka    = $this->request->getGet('seri');
        $kembali = session()->getFlashdata('isian_wasit');

        $isian   = (new HasilLomba())->babak($id);

        return view('admin/wasit/babak', $heat + [
            // Isian laporan (F15-14): angin per heat dan daftar ketinggian Lompat Tinggi.
            'anginSeri'  => $isian['angin_seri'] ?? [],
            'ketinggian' => $isian['ketinggian'] ?? [],
            'buka'    => is_numeric($buka) ? (int) $buka : null,
            'kembali' => is_array($kembali) && ($kembali['babak'] ?? null) === $id ? $kembali : null,
            'admin'   => ! SesiAdmin::terbatas(),
        ]);
    }

    public function simpan(int $id): RedirectResponse|ResponseInterface
    {
        $seri  = $this->request->getPost('seri');
        $seri  = is_string($seri) && preg_match('/^\d{1,2}$/D', $seri) === 1 ? (int) $seri : 0;
        $isian = $this->request->getPost('hasil');
        $angin = $this->request->getPost('angin');
        $hasil = (new IsianWasit())->simpanSeri($id, $seri, is_array($isian) ? $isian : [], is_string($angin) ? $angin : null);

        if ($this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json')) {
            // Selalu 200: keadaan ada di `status`, supaya isian salah tidak menjadi galat di konsol peramban.
            return $this->response->setJSON($hasil + ['csrf' => csrf_hash()]);
        }

        $alamat = site_url('admin/wasit/babak/' . $id) . '?seri=' . $seri . '#seri-' . $seri;

        if ($hasil['status'] === 'tersimpan') {
            // Peringkat berbeda dari urutan prestasi (F15-27): tetap tersimpan, diberitahukan.
            return $hasil['peringatan'] === null
                ? redirect()->to($alamat)->with('pesan_sukses', $hasil['pesan'])
                : redirect()->to($alamat)->with('pesan_sukses', $hasil['pesan'])->with('pesan_peringatan', $hasil['peringatan']);
        }

        return redirect()->to($alamat)
            ->with('pesan_galat', $hasil['pesan'])
            ->with('isian_wasit', ['babak' => $id, 'seri' => $seri, 'isian' => is_array($isian) ? $isian : [], 'galat' => $hasil['galat'], 'angin' => is_string($angin) ? $angin : null]);
    }

    /**
     * Daftar ketinggian Lompat Tinggi satu babak (F15-14), formulir biasa.
     */
    public function ketinggian(int $id): RedirectResponse
    {
        $teks  = $this->request->getPost('ketinggian');
        $hasil = (new IsianWasit())->simpanKetinggian($id, is_string($teks) ? $teks : '');
        $alamat = site_url('admin/wasit/babak/' . $id) . '#ketinggian';

        if ($hasil['status'] === 'hilang') {
            return redirect()->to(site_url('admin/wasit'))->with('pesan_galat', $hasil['pesan']);
        }

        return $hasil['status'] === 'tersimpan'
            ? redirect()->to($alamat)->with('pesan_sukses', $hasil['pesan'])
            : redirect()->to($alamat)->with('pesan_galat', $hasil['pesan'])->with('ketinggian_wasit', ['babak' => $id, 'teks' => is_string($teks) ? $teks : '']);
    }
}
