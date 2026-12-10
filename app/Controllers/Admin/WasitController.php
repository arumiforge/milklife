<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\PindaiLembar;
use App\Libraries\KunciSesi;
use App\Libraries\SesiAdmin;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use RuntimeException;

/**
 * Isian wasit (F13-02, K223): `admin/wasit`, untuk admin dan akun wasit.
 * Wasit menggabungkan lembar juri di lembar wasit; hasilnya diisi di sini
 * apa adanya (K197), satu heat sekali simpan.
 *
 * - `index`: babak per hari jadwal dengan saringan hari, sesi, kata cari,
 *   dan belum lengkap (sama dengan Lembar juri), termasuk saringan bawaan
 *   hari lomba (F15-34, `JuriController::saringanBawaan()`).
 * - `babak`: tiap heat satu blok yang bisa dibuka-tutup (Buka semua, Tutup
 *   semua), kartu ringkas per atlet (3 per baris di layar lebar, 1 di
 *   ponsel), foto lembar hasil heat itu (`aset/js/admin-juri.js`), dan
 *   Pindai lembar.
 *   Kembali ke daftar (saringan dari `?kembali=`) dan Babak berikutnya di
 *   sesi yang sama (F15-34, `JuriController::dataNavigasi()`).
 * - `simpan`: satu heat lewat `IsianWasit::simpanSeri()`. Dari skrip
 *   (`aset/js/admin-wasit.js`) dijawab JSON, tanpa skrip dialihkan kembali ke
 *   heat itu (isian yang salah dikembalikan lewat sesi kilat). Angin heat
 *   (`angin`, F15-14) ikut disimpan. Peringkat yang berbeda dari urutan
 *   prestasi tidak ditolak (F15-27, K299): JSON membawa `peringatan`, tanpa
 *   skrip menjadi pesan kilat `pesan_peringatan`.
 * - `ketinggian`: daftar ketinggian Lompat Tinggi satu babak (F15-14).
 * - `pdf`: Cetak lembar, lembar juri babak itu (`JuriController::jawabPdf()`, K382).
 * - `unggah`, `ganti`, `hapusFoto`: Foto lembar hasil per heat (F17-45,
 *   K373), logika yang sama dengan Lembar juri (trait `AksiFotoLembar`):
 *   disimpan sebagai foto lembar juri heat itu, jadi tampil juga di halaman
 *   Juri; wasit hanya mengganti atau menghapus fotonya sendiri, admin semua.
 * - `pindai`: Pindai lembar satu heat (F17-08, `PindaiLembar`), selalu JSON:
 *   foto baru (`foto`, tidak disimpan) atau foto lembar juri heat itu
 *   (`foto_id`). Jawaban hanya isian untuk kotak di layar; tidak ada yang
 *   tersimpan sampai wasit menekan Simpan.
 */
class WasitController extends BaseController
{
    // Foto lembar hasil per heat, sama dengan Lembar juri (F17-45, K373).
    use AksiFotoLembar;

    public function index(): string
    {
        // Foto babak yang sudah dihapus (baris terhapus berantai) dibersihkan di sini juga.
        (new FotoLembarJuri())->bersihkanYatim();

        return view('admin/wasit/index', JuriController::dataDaftar($this->request->getGet(), Time::now()));
    }

    public function babak(int $id): string
    {
        $heat    = (new LembarJuri())->heat($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        $buka    = $this->request->getGet('seri');
        $kembali = session()->getFlashdata('isian_wasit');

        $isian   = (new HasilLomba())->babak($id);

        return view('admin/wasit/babak', $heat + JuriController::dataNavigasi($id, 'admin/wasit', $this->request->getGet('kembali')) + [
            // Isian laporan (F15-14): angin per heat dan daftar ketinggian Lompat Tinggi.
            'anginSeri'  => $isian['angin_seri'] ?? [],
            'ketinggian' => $isian['ketinggian'] ?? [],
            'buka'    => is_numeric($buka) ? (int) $buka : null,
            'kembali' => is_array($kembali) && ($kembali['babak'] ?? null) === $id ? $kembali : null,
            'admin'   => ! SesiAdmin::terbatas(),
            // Ganti dan Hapus foto lembar hasil (F17-45): `FotoLembarJuri::bolehUbah()`.
            'peran'   => SesiAdmin::peran(),
            'adminId' => JuriController::adminId(),
            // Pindai lembar (F17-08): pesan bila sambungan Sobat belum lengkap.
            'pindaiBelumSiap' => PindaiLembar::belumSiap(),
        ]);
    }

    public function simpan(int $id): RedirectResponse|ResponseInterface
    {
        $seri  = $this->request->getPost('seri');
        $seri  = is_string($seri) && preg_match('/^\d{1,2}$/D', $seri) === 1 ? (int) $seri : 0;
        $isian = $this->request->getPost('hasil');
        $angin = $this->request->getPost('angin');
        // Kepala kolom Lompat Tinggi (K377), dikirim bersama simpan heat.
        $tinggi = $this->request->getPost('ketinggian_babak');
        $hasil  = (new IsianWasit())->simpanSeri($id, $seri, is_array($isian) ? $isian : [], is_string($angin) ? $angin : null, is_array($tinggi) ? $tinggi : null);

        if ($this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json')) {
            // Selalu 200: keadaan ada di `status`, supaya isian salah tidak menjadi galat di konsol peramban.
            return $this->response->setJSON($hasil + ['csrf' => csrf_hash()]);
        }

        $daftar = JuriController::kueriKembali($this->request->getPost('kembali'), 'admin/wasit');
        $alamat = site_url('admin/wasit/babak/' . $id) . '?seri=' . $seri . ($daftar === '' ? '' : '&kembali=' . rawurlencode('admin/wasit?' . $daftar)) . '#seri-' . $seri;

        if ($hasil['status'] === 'tersimpan') {
            // Peringkat berbeda dari urutan prestasi (F15-27): tetap tersimpan, diberitahukan.
            return $hasil['peringatan'] === null
                ? redirect()->to($alamat)->with('pesan_sukses', $hasil['pesan'])
                : redirect()->to($alamat)->with('pesan_sukses', $hasil['pesan'])->with('pesan_peringatan', $hasil['peringatan']);
        }

        return redirect()->to($alamat)
            ->with('pesan_galat', $hasil['pesan'])
            ->with('isian_wasit', ['babak' => $id, 'seri' => $seri, 'isian' => is_array($isian) ? $isian : [], 'galat' => $hasil['galat'], 'angin' => is_string($angin) ? $angin : null, 'ketinggian' => is_array($tinggi) ? array_values(array_map(static fn ($t): string => is_scalar($t) ? (string) $t : '', $tinggi)) : null]);
    }

    /**
     * GET admin/wasit/babak/<id>/pdf: lembar juri babak ini, sama dengan
     * Cetak lembar juri di halaman Juri (K382), supaya wasit tidak perlu
     * lewat halaman Juri.
     */
    public function pdf(int $id): ResponseInterface
    {
        return JuriController::jawabPdf($this->response, $id);
    }

    protected function halamanFoto(): string
    {
        return 'admin/wasit';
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

    /**
     * Pindai lembar satu heat (F17-08). Selalu 200 dengan `status`
     * (terbaca | galat | kuota | hilang), seperti `simpan()`.
     */
    public function pindai(int $id): ResponseInterface
    {
        $seri  = $this->request->getPost('seri');
        $seri  = is_string($seri) && preg_match('/^\d{1,2}$/D', $seri) === 1 ? (int) $seri : -1;
        $galat = static fn (string $pesan): array => ['status' => 'galat', 'pesan' => $pesan, 'baris' => [], 'tidak_cocok' => [], 'token' => 0];

        if ($seri < 0) {
            return $this->response->setJSON($galat('Bagian heat tidak dikenali. Muat ulang halaman, lalu coba lagi.') + ['csrf' => csrf_hash()]);
        }

        $foto   = new FotoLembarJuri();
        $fotoId = $this->request->getPost('foto_id');

        try {
            if (is_string($fotoId) && $fotoId !== '') {
                $baris = ctype_digit($fotoId) ? $foto->cari((int) $fotoId) : null;
                $jalur = $baris !== null && $baris['babak_id'] === $id && $baris['seri'] === $seri ? $foto->jalurPenuh($baris['berkas']) : null;

                if ($jalur === null || ! is_file($jalur)) {
                    return $this->response->setJSON($galat('Foto lembar juri itu tidak ditemukan di bagian ini. Muat ulang halaman, lalu coba lagi.') + ['csrf' => csrf_hash()]);
                }

                $jpeg = (string) file_get_contents($jalur);
            } else {
                $unggahan = $this->request->getFile('foto');
                $salah    = $foto->periksa($unggahan);

                if ($salah !== null || $unggahan === null) {
                    return $this->response->setJSON($galat($salah ?? 'Belum ada foto yang dipilih.') + ['csrf' => csrf_hash()]);
                }

                $jpeg = $foto->jpegSementara((string) file_get_contents($unggahan->getTempName()));
            }
        } catch (RuntimeException $e) {
            return $this->response->setJSON($galat($e->getMessage()) + ['csrf' => csrf_hash()]);
        }

        // Pembacaan AI bisa lama: lepas kunci sesi supaya halaman lain tidak ikut menunggu.
        $csrf = csrf_hash();
        KunciSesi::lepas();

        return $this->response->setJSON((new PindaiLembar())->pindai($id, $seri, $jpeg) + ['csrf' => $csrf]);
    }
}
