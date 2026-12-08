<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Galeri\AlbumFoto;
use App\Libraries\Galeri\OlahFoto;
use App\Libraries\Galeri\PengaturanR2Galeri;
use App\Libraries\Galeri\PenyimpananGaleri;
use App\Libraries\Unggahan;
use App\Models\GaleriFotoModel;
use App\Models\GaleriModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Foto satu album foto Galeri: `/admin/pengaturan/galeri/<id>/foto` (F15-01, K267).
 *
 * - `unggah`: satu atau banyak berkas `foto[]`. Peramban admin mengirim satu
 *   berkas per permintaan (`admin-galeri-foto.js`, setelah dikecilkan di
 *   bawah 2 MB) dan menerima JSON; tanpa JavaScript formulir biasa mengirim
 *   semua berkas sekaligus dan kembali dengan ringkasan. Berkas yang ditolak
 *   tidak menghentikan berkas lain.
 * - `simpan`: keterangan semua foto sekaligus.
 * - Per foto: Naik/Turun, Jadikan sampul, Sembunyikan/Tampilkan, Hapus.
 * - `hapus` (tanpa id foto): foto yang dicentang; `urutkan-nama`: urutan A–Z.
 */
class GaleriFotoController extends BaseController
{
    private GaleriModel $galeri;

    private GaleriFotoModel $foto;

    public function __construct()
    {
        $this->galeri = model(GaleriModel::class);
        $this->foto   = model(GaleriFotoModel::class);
    }

    public function index(int $id): ResponseInterface|string
    {
        $album = $this->albumFoto($id);

        if ($album === null) {
            return $this->tidakDitemukan();
        }

        if (($asal = PenyimpananGaleri::asalR2()) !== null) {
            $this->response->getCSP()->addImageSrc($asal);
        }

        $sampul = $this->galeri->fotoSampul($album);

        return view('admin/pengaturan/galeri/foto', [
            'album'       => $album,
            'foto'        => $this->foto->untukAlbum($id),
            'sampulId'    => $sampul === null ? null : (int) $sampul['id'],
            'penyimpanan' => PenyimpananGaleri::aktif(),
            'r2'          => PengaturanR2Galeri::pengaturan(),
            'teksJenis'   => OlahFoto::teksJenis(),
            'heic'        => OlahFoto::bisaHeic(),
        ]);
    }

    public function unggah(int $id): ResponseInterface
    {
        $album = $this->albumFoto($id);
        $json  = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json');

        if ($album === null) {
            return $json
                ? $this->response->setStatusCode(404)->setJSON(['berhasil' => [], 'gagal' => ['Album itu tidak ditemukan, mungkin sudah dihapus. Muat ulang halaman.']])
                : $this->tidakDitemukan();
        }

        $berkas = $this->berkasTerpilih();

        if ($berkas === []) {
            $pesan = 'Belum ada foto yang dipilih. Pilih satu atau beberapa foto ' . OlahFoto::teksJenis() . ', paling besar 2 MB per foto.';

            return $json
                ? $this->response->setStatusCode(422)->setJSON(['berhasil' => [], 'gagal' => [$pesan]])
                : redirect()->to($this->alamat($id) . '#unggah-foto')->with('pesan_galat', $pesan);
        }

        $layanan  = new AlbumFoto();
        $berhasil = [];
        $gagal    = [];

        foreach ($berkas as $satu) {
            $nama = (string) $satu->getClientName();

            try {
                $baris      = $layanan->unggah($id, $satu->getError() === UPLOAD_ERR_OK ? $satu->getTempName() : '', $nama, $satu->getError());
                $berhasil[] = [
                    'id'    => (int) $baris['id'],
                    'nama'  => $nama,
                    'kecil' => GaleriFotoModel::alamat($baris, 'kecil'),
                ];
            } catch (RuntimeException $e) {
                $gagal[] = $e->getMessage();
            }
        }

        if ($json) {
            return $this->response->setStatusCode($berhasil === [] ? 422 : 200)->setJSON([
                'berhasil' => $berhasil,
                'gagal'    => $gagal,
                'jumlah'   => $this->foto->jumlah($id),
            ]);
        }

        $kembali = redirect()->to($this->alamat($id) . '#daftar-foto');

        if ($berhasil !== []) {
            $kembali->with('pesan_jendela', pesan_jendela('Foto diunggah', [], 'sukses', count($berhasil) . ' foto masuk ke album "' . $album['judul'] . '".'));
        }

        if ($gagal !== []) {
            $kembali->with('pesan_galat', count($gagal) . ' foto tidak masuk. ' . implode(' ', $gagal));
        }

        return $kembali;
    }

    /**
     * Simpan keterangan semua foto.
     */
    public function simpan(int $id): RedirectResponse
    {
        $album = $this->albumFoto($id);

        if ($album === null) {
            return $this->tidakDitemukan();
        }

        $isian  = $this->request->getPost('keterangan');
        $isian  = is_array($isian) ? $isian : [];
        $diubah = 0;
        $galat  = [];

        foreach ($this->foto->untukAlbum($id) as $nomor => $baris) {
            $kunci = (string) $baris['id'];

            if (! array_key_exists($kunci, $isian) || ! is_string($isian[$kunci])) {
                continue;
            }

            $teks = trim((string) preg_replace('/[ \t]+/u', ' ', str_replace(["\r\n", "\r"], "\n", $isian[$kunci])));
            $teks = (string) preg_replace("/\n{3,}/", "\n\n", $teks);

            if (mb_strlen($teks) > GaleriFotoModel::PANJANG_KETERANGAN) {
                $galat[] = 'Keterangan foto ' . ($nomor + 1) . ' terlalu panjang (' . mb_strlen($teks) . ' huruf). Persingkat menjadi paling banyak ' . GaleriFotoModel::PANJANG_KETERANGAN . ' huruf.';

                continue;
            }

            if ($teks !== (string) $baris['keterangan']) {
                $this->foto->update((int) $baris['id'], ['keterangan' => $teks]);
                $diubah++;
            }
        }

        $kembali = redirect()->to($this->alamat($id) . '#daftar-foto');

        if ($galat !== []) {
            return $kembali->with('pesan_galat', implode(' ', $galat) . ($diubah > 0 ? ' Keterangan foto lain (' . $diubah . ') sudah tersimpan.' : ''));
        }

        return $kembali->with('pesan_jendela', pesan_jendela('Keterangan foto disimpan', [], 'sukses', $diubah === 0 ? 'Tidak ada keterangan yang berubah.' : 'Keterangan ' . $diubah . ' foto tersimpan.'));
    }

    public function pindah(int $id, int $idFoto, string $arah): RedirectResponse
    {
        if ($this->albumFoto($id) === null) {
            return $this->tidakDitemukan();
        }

        if (! $this->foto->pindah($id, $idFoto, $arah)) {
            return redirect()->to($this->alamat($id) . '#foto-' . $idFoto)->with('pesan_galat', $arah === 'naik' ? 'Foto ini sudah paling depan.' : 'Foto ini sudah paling belakang.');
        }

        return redirect()->to($this->alamat($id) . '#foto-' . $idFoto)->with('pesan_sukses', 'Urutan foto diubah.');
    }

    public function urutkanNama(int $id): RedirectResponse
    {
        if ($this->albumFoto($id) === null) {
            return $this->tidakDitemukan();
        }

        $this->foto->urutkanNama($id);

        return redirect()->to($this->alamat($id) . '#daftar-foto')->with('pesan_jendela', pesan_jendela('Foto diurutkan', [], 'sukses', 'Foto diurutkan menurut nama berkas, A sampai Z.'));
    }

    public function sampul(int $id, int $idFoto): RedirectResponse
    {
        if ($this->albumFoto($id) === null) {
            return $this->tidakDitemukan();
        }

        $baris = $this->foto->milik($id, $idFoto);

        if ($baris === null) {
            return redirect()->to($this->alamat($id))->with('pesan_galat', 'Foto itu tidak ditemukan, mungkin sudah dihapus.');
        }

        $this->galeri->update($id, ['sampul_foto' => $idFoto]);
        $pesan = 'Sampul album diganti.';

        if ((int) $baris['aktif'] !== 1) {
            $pesan .= ' Foto ini sedang disembunyikan, jadi sampul memakai foto pertama sampai foto ini ditampilkan lagi.';
        }

        return redirect()->to($this->alamat($id) . '#foto-' . $idFoto)->with('pesan_jendela', pesan_jendela('Sampul album diganti', [], 'sukses', $pesan));
    }

    public function aktif(int $id, int $idFoto): RedirectResponse
    {
        if ($this->albumFoto($id) === null) {
            return $this->tidakDitemukan();
        }

        $baris = $this->foto->milik($id, $idFoto);

        if ($baris === null) {
            return redirect()->to($this->alamat($id))->with('pesan_galat', 'Foto itu tidak ditemukan, mungkin sudah dihapus.');
        }

        $aktif = (int) $baris['aktif'] === 1 ? 0 : 1;
        $this->foto->update($idFoto, ['aktif' => $aktif]);

        return redirect()->to($this->alamat($id) . '#foto-' . $idFoto)->with('pesan_sukses', $aktif === 1 ? 'Foto tampil lagi di halaman Galeri.' : 'Foto disembunyikan dari halaman Galeri.');
    }

    /**
     * Hapus satu foto (`$idFoto`) atau foto yang dicentang (`pilih[]`).
     */
    public function hapus(int $id, ?int $idFoto = null): RedirectResponse
    {
        if ($this->albumFoto($id) === null) {
            return $this->tidakDitemukan();
        }

        if ($idFoto !== null) {
            $pilih = [$idFoto];
        } else {
            $isian = $this->request->getPost('pilih');
            $pilih = is_array($isian) ? array_values(array_filter(array_map('intval', $isian), static fn (int $n): bool => $n > 0)) : [];
        }

        if ($pilih === []) {
            return redirect()->to($this->alamat($id) . '#daftar-foto')->with('pesan_galat', 'Belum ada foto yang dicentang. Centang foto yang ingin dihapus, lalu tekan Hapus yang dicentang.');
        }

        $jumlah = (new AlbumFoto())->hapus($id, $pilih);

        return $jumlah === 0
            ? redirect()->to($this->alamat($id) . '#daftar-foto')->with('pesan_galat', 'Foto itu tidak ditemukan, mungkin sudah dihapus.')
            : redirect()->to($this->alamat($id) . '#daftar-foto')->with('pesan_jendela', pesan_jendela('Foto dihapus', [], 'sukses', $jumlah . ' foto dihapus.'));
    }

    /**
     * @return list<UploadedFile>
     */
    private function berkasTerpilih(): array
    {
        $semua = $this->request->getFileMultiple('foto') ?? [];

        if ($semua === [] && ($satu = $this->request->getFile('foto')) !== null) {
            $semua = [$satu];
        }

        return array_values(array_filter($semua, static fn ($b): bool => $b instanceof UploadedFile && Unggahan::dipilih($b)));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function albumFoto(int $id): ?array
    {
        $album = $this->galeri->find($id);

        return is_array($album) && $album['jenis'] === GaleriModel::JENIS_FOTO ? $album : null;
    }

    private function alamat(int $id): string
    {
        return 'admin/pengaturan/galeri/' . $id . '/foto';
    }

    private function tidakDitemukan(): RedirectResponse
    {
        return redirect()->to('admin/pengaturan/galeri')->with('pesan_galat', 'Album foto itu tidak ditemukan, mungkin sudah dihapus. Pilih dari daftar di bawah.');
    }
}
