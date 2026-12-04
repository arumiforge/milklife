<?php

namespace App\Libraries\Galeri;

use App\Libraries\Panel\RiwayatAdmin;
use App\Models\GaleriFotoModel;
use App\Models\GaleriModel;
use RuntimeException;

/**
 * Foto album Galeri (F15-01, K267): unggah, hapus, dan data penampil publik.
 *
 *     $album = new AlbumFoto();
 *     $foto  = $album->unggah($albumId, $jalurSementara, 'IMG_0012.JPG');  // baris baru, atau RuntimeException berpesan
 *     $album->hapus($albumId, [$idFoto]);                                  // berkas di R2/disk ikut terhapus
 *     $album->hapusAlbum($albumId);                                        // semua foto album
 *     $album->untukPenampil($albumRow);                                    // foto tampil dengan alamatnya
 *
 * Setiap unggahan dan hapusan tercatat di Riwayat admin; unggahan beruntun ke
 * album yang sama digabung menjadi satu baris (`RiwayatAdmin::catatGabung()`).
 */
final class AlbumFoto
{
    private GaleriFotoModel $foto;

    private GaleriModel $galeri;

    public function __construct(private readonly ?OlahFoto $olah = null)
    {
        $this->foto   = model(GaleriFotoModel::class);
        $this->galeri = model(GaleriModel::class);
    }

    /**
     * Periksa, olah, simpan, dan catat satu foto.
     *
     * @return array<string, mixed> Baris `galeri_foto` baru.
     *
     * @throws RuntimeException Dengan pesan untuk admin (menyebut nama berkas).
     */
    public function unggah(int $albumId, string $jalur, string $nama, int $kodeGalat = UPLOAD_ERR_OK): array
    {
        $album = $this->galeri->find($albumId);

        if (! is_array($album) || $album['jenis'] !== GaleriModel::JENIS_FOTO) {
            throw new RuntimeException('Album foto itu tidak ditemukan, mungkin sudah dihapus.');
        }

        if ($this->foto->jumlah($albumId) >= GaleriFotoModel::BATAS) {
            throw new RuntimeException(OlahFoto::namaTampil($nama) . ' tidak masuk karena album ini sudah berisi ' . GaleriFotoModel::BATAS . ' foto. Buat album baru untuk foto berikutnya.');
        }

        $hasil       = ($this->olah ?? new OlahFoto())->olah($jalur, $nama, $kodeGalat);
        $penyimpanan = PenyimpananGaleri::aktif();
        $kunci       = PenyimpananGaleri::kunciBaru($penyimpanan);

        PenyimpananGaleri::tulis($penyimpanan, $kunci, $hasil['isi']);

        $data = [
            'galeri_id'   => $albumId,
            'penyimpanan' => $penyimpanan,
            'kunci'       => $kunci,
            'nama_asli'   => mb_substr(trim(basename(str_replace('\\', '/', $nama))), 0, 200),
            'lebar'       => $hasil['lebar'],
            'tinggi'      => $hasil['tinggi'],
            'ukuran'      => strlen($hasil['isi']['besar']),
            'keterangan'  => '',
            'urutan'      => $this->foto->urutanBerikutnya($albumId),
            'aktif'       => 1,
        ];
        $id = $this->foto->insert($data);

        if ($id === false) {
            PenyimpananGaleri::hapus($penyimpanan, $kunci);

            throw new RuntimeException(OlahFoto::namaTampil($nama) . ' gagal dicatat. Coba unggah lagi.');
        }

        (new RiwayatAdmin())->catatGabung(
            RiwayatAdmin::GALERI_UNGGAH,
            'Album "' . $album['judul'] . '": ',
            1,
            ' foto diunggah' . ($penyimpanan === PenyimpananGaleri::R2 ? ' ke Cloudflare R2.' : ' ke server.'),
        );

        return ['id' => (int) $id] + $data;
    }

    /**
     * Hapus foto album (baris dan berkasnya). Sampul pilihan yang terhapus
     * kembali ke foto pertama.
     *
     * @param list<int> $idFoto
     *
     * @return int Jumlah foto terhapus.
     */
    public function hapus(int $albumId, array $idFoto, bool $catat = true): int
    {
        $album = $this->galeri->find($albumId);

        if (! is_array($album) || $idFoto === []) {
            return 0;
        }

        $baris = $this->foto->where('galeri_id', $albumId)->whereIn('id', array_values(array_unique($idFoto)))->findAll();

        if ($baris === []) {
            return 0;
        }

        $this->foto->whereIn('id', array_map(static fn (array $b): int => (int) $b['id'], $baris))->delete();

        foreach ($baris as $b) {
            PenyimpananGaleri::hapus((string) $b['penyimpanan'], (string) $b['kunci']);
        }

        if ($album['sampul_foto'] !== null && in_array((int) $album['sampul_foto'], array_map(static fn (array $b): int => (int) $b['id'], $baris), true)) {
            $this->galeri->update($albumId, ['sampul_foto' => null]);
        }

        if ($catat) {
            (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::GALERI_HAPUS, 'Album "' . $album['judul'] . '": ' . count($baris) . ' foto dihapus beserta berkasnya.');
        }

        return count($baris);
    }

    /**
     * Hapus semua foto album, misalnya sebelum albumnya dihapus.
     */
    public function hapusAlbum(int $albumId): int
    {
        $id = array_map(static fn (array $b): int => (int) $b['id'], $this->foto->select('id')->where('galeri_id', $albumId)->findAll());

        return $this->hapus($albumId, $id, false);
    }

    /**
     * Foto tampil satu album untuk penampil publik, menurut urutan.
     *
     * @param array<string, mixed> $album
     *
     * @return list<array{id: int, nomor: int, besar: string, kecil: string, lebar: int, tinggi: int, keterangan: string, alamat: string, unduh: string}>
     */
    public function untukPenampil(array $album): array
    {
        $hasil = [];

        foreach ($this->foto->untukAlbum((int) $album['id'], true) as $baris) {
            $besar = GaleriFotoModel::alamat($baris, 'besar');
            $kecil = GaleriFotoModel::alamat($baris, 'kecil');

            if ($besar === null || $kecil === null) {
                continue;
            }

            $id      = (int) $baris['id'];
            $hasil[] = [
                'id'         => $id,
                'nomor'      => count($hasil) + 1,
                'besar'      => $besar,
                'kecil'      => $kecil,
                'lebar'      => (int) $baris['lebar'],
                'tinggi'     => (int) $baris['tinggi'],
                'keterangan' => (string) $baris['keterangan'],
                'alamat'     => site_url('galeri/' . $album['slug'] . '/' . $id),
                'unduh'      => site_url('galeri/' . $album['slug'] . '/' . $id . '/unduh'),
            ];
        }

        return $hasil;
    }
}
