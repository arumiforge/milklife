<?php

namespace App\Controllers\Admin;

use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\SesiAdmin;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Unggah, ganti, dan hapus foto lembar per heat (`FotoLembarJuri`), dipakai
 * bersama Lembar juri (`JuriController`, `admin/juri/...`, F13-02, K223) dan
 * Isian wasit (`WasitController`, `admin/wasit/...`, F17-45, K373). Fotonya
 * satu tabel, jadi foto dari halaman mana pun tampil di keduanya.
 *
 * - Pengendali menyebut halamannya lewat `halamanFoto()`; semua pengalihan
 *   kembali ke heat di halaman itu (`JuriController::alamatSeri()`), unggah
 *   membawa saringan daftar (`kembali`).
 * - Ganti dan hapus: `FotoLembarJuri::bolehUbah()` (admin semua foto, juri
 *   dan wasit hanya unggahannya sendiri). Riwayat admin dicatat
 *   `FotoLembarJuri`.
 */
trait AksiFotoLembar
{
    /**
     * Halaman panel tempat foto diunggah: `admin/juri` atau `admin/wasit`.
     */
    abstract protected function halamanFoto(): string;

    public function unggah(int $id): RedirectResponse
    {
        $halaman = $this->halamanFoto();
        $heat    = (new LembarJuri())->heat($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        $seri    = $this->request->getPost('seri');
        $seri    = is_string($seri) && preg_match('/^\d{1,2}$/D', $seri) === 1 ? (int) $seri : -1;

        if (! isset($heat['seri'][$seri])) {
            return redirect()->to($halaman . '/babak/' . $id)->with('pesan_galat', 'Heat itu tidak ada lagi di babak ini. Muat ulang halaman, lalu pilih heat yang benar.');
        }

        $hasil  = (new FotoLembarJuri())->unggah($id, $seri, $this->request->getFileMultiple('foto') ?? []);
        $alamat = JuriController::alamatSeri($id, $seri, JuriController::kueriKembali($this->request->getPost('kembali'), $halaman), $halaman);

        if ($hasil['tersimpan'] === 0) {
            return redirect()->to($alamat)->with('pesan_galat', 'Foto belum tersimpan. ' . implode(' ', $hasil['galat']));
        }

        $pesan = $hasil['tersimpan'] . ' foto tersimpan' . match (true) {
            $seri === 0                              => ' di peserta yang belum dibagi ke heat',
            LembarJuri::satuDaftar($heat['babak']) => '',
            default                                  => ' di ' . LembarJuri::namaSeri($heat['babak'], $seri),
        } . '.';

        if ($hasil['galat'] !== []) {
            return redirect()->to($alamat)->with('pesan_galat', $pesan . ' Foto lain belum tersimpan. ' . implode(' ', $hasil['galat']));
        }

        return redirect()->to($alamat)->with('pesan_sukses', $pesan);
    }

    public function ganti(int $id): RedirectResponse
    {
        [$foto, $tolak] = $this->fotoBolehUbah($id);

        if ($foto === null) {
            return $tolak;
        }

        // Ganti dari galeri (`foto`) atau kamera ponsel (`foto_kamera`, F17-34).
        $galeri = $this->request->getFile('foto');
        $berkas = $galeri !== null && $galeri->getError() !== UPLOAD_ERR_NO_FILE ? $galeri : ($this->request->getFile('foto_kamera') ?? $galeri);
        $pesan  = (new FotoLembarJuri())->ganti($foto, $berkas);

        return redirect()->to(JuriController::alamatSeri($foto['babak_id'], $foto['seri'], '', $this->halamanFoto()))
            ->with($pesan === null ? 'pesan_sukses' : 'pesan_galat', $pesan === null ? 'Foto sudah diganti.' : 'Foto belum diganti. ' . $pesan);
    }

    public function hapusFoto(int $id): RedirectResponse
    {
        [$foto, $tolak] = $this->fotoBolehUbah($id);

        if ($foto === null) {
            return $tolak;
        }

        (new FotoLembarJuri())->hapus($foto);

        return redirect()->to(JuriController::alamatSeri($foto['babak_id'], $foto['seri'], '', $this->halamanFoto()))->with('pesan_jendela', pesan_jendela('Foto dihapus', [], 'sukses', 'Foto sudah dihapus.'));
    }

    /**
     * `[foto, null]`, atau `[null, pengalihan dengan pesan]` bila foto tidak
     * ada atau tidak boleh diubah akun ini.
     *
     * @return array{0: array<string, mixed>, 1: null}|array{0: null, 1: RedirectResponse}
     */
    private function fotoBolehUbah(int $id): array
    {
        $foto = (new FotoLembarJuri())->cari($id);

        if ($foto === null) {
            return [null, redirect()->to($this->halamanFoto())->with('pesan_galat', 'Foto itu tidak ditemukan, mungkin sudah dihapus.')];
        }

        if (! FotoLembarJuri::bolehUbah($foto, SesiAdmin::peran(), JuriController::adminId())) {
            return [null, redirect()->to(JuriController::alamatSeri($foto['babak_id'], $foto['seri'], '', $this->halamanFoto()))->with('pesan_galat', 'Foto ini diunggah ' . $foto['nama_pengunggah'] . '. Anda hanya bisa mengganti atau menghapus foto unggahan Anda sendiri. Minta admin panitia bila foto ini perlu diubah.')];
        }

        return [$foto, null];
    }
}
