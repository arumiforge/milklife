<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Hasil\DenahVenue;
use App\Libraries\Unggahan;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;

/**
 * Sakelar halaman Jadwal pertandingan publik (F9-07): `POST
 * /admin/pengaturan/halaman-depan/jadwal`, dari kartu "Halaman Jadwal
 * pertandingan" di Pengaturan > Halaman depan (`admin/pengaturan/_halaman_jadwal.php`).
 *
 * Menyimpan `HalamanDepan.tampil_jadwal`. Dipisah dari formulir isi halaman
 * depan supaya menyalakan atau mematikan halaman tidak ikut menyimpan isian lain.
 *
 * Denah venue (F13-04, K222): `POST …/halaman-depan/jadwal/denah` mengganti
 * denah di halaman Jadwal dengan gambar unggahan (WebP, sisi terpanjang
 * `DenahVenue::SISI`), atau kembali ke denah bawaan (`hapus_denah`). Berkas
 * unggahan lama dihapus. Keduanya kembali ke pil Halaman Peserta dan Jadwal
 * (`?tab=halaman#halaman-jadwal`, F16-09).
 */
class HalamanJadwalController extends BaseController
{
    public function simpan(): RedirectResponse
    {
        // Kotak centang: tidak terkirim sama sekali bila tidak dicentang.
        $tampil = $this->request->getPost('tampil_jadwal') === '1';

        setting('HalamanDepan.tampil_jadwal', $tampil);

        $kembali = $this->request->getPost('kembali') === 'jadwal-pertandingan'
            ? site_url('admin/jadwal-pertandingan') . '#sakelar-jadwal'
            : HalamanDepanController::pil()->alamat('halaman', 'halaman-jadwal');

        return redirect()->to($kembali)
            ->with('pesan_sukses', $tampil ? 'Halaman Jadwal pertandingan sekarang tampil untuk umum.' : 'Halaman Jadwal pertandingan disembunyikan.');
    }

    public function denah(): RedirectResponse
    {
        $kembali  = HalamanDepanController::pil()->alamat('halaman', 'halaman-jadwal');
        $unggahan = new Unggahan();
        $lama     = (string) setting('Denah.gambar');

        if ($this->request->getPost('hapus_denah') === '1') {
            setting('Denah.gambar', '');
            $unggahan->hapus($lama);

            return redirect()->to($kembali)->with('pesan_jendela', pesan_jendela('Denah dikembalikan ke bawaan', [], 'sukses', 'Denah bawaan dipakai lagi di halaman Jadwal.'));
        }

        $berkas = $this->request->getFile('denah');

        if (! Unggahan::dipilih($berkas)) {
            return redirect()->to($kembali)->with('pesan_galat', 'Pilih gambar denah dulu (JPG, PNG, atau WebP, paling besar 5 MB), lalu tekan Simpan denah.');
        }

        try {
            $jalur = $unggahan->simpanGambarWebp($berkas, DenahVenue::FOLDER, DenahVenue::SISI, DenahVenue::BATAS);
        } catch (RuntimeException $e) {
            return redirect()->to($kembali)->with('pesan_galat', 'Denah belum tersimpan. ' . $e->getMessage());
        }

        setting('Denah.gambar', $jalur);

        if ($lama !== '' && $lama !== $jalur) {
            $unggahan->hapus($lama);
        }

        return redirect()->to($kembali)->with('pesan_jendela', pesan_jendela('Denah diganti', [], 'sukses', 'Denah baru tersimpan dan tampil di halaman Jadwal.'));
    }
}
