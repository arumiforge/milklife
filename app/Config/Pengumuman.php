<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Jendela pengumuman di tengah halaman publik (F12-06, K202), diatur di
 * Pengaturan > Pengumuman. Dibaca lewat
 * `App\Libraries\Pengumuman\JendelaPengumuman::data()`.
 *
 * Nilai di sini hanya nilai awal; baca dan tulis lewat
 * `setting('Pengumuman.<kunci>')` (lihat `Config\Acara`).
 */
class Pengumuman extends BaseConfig
{
    /**
     * Tampilkan jendela pengumuman. Nilai awal mati sampai admin menyalakannya.
     */
    public bool $tampil = false;

    /**
     * Judul jendela (wajib bila sakelar menyala).
     */
    public string $judul = '';

    /**
     * Isi teks, Markdown sederhana (`App\Libraries\MarkdownSederhana`).
     */
    public string $isi = '';

    /**
     * Jenis media: `tanpa`, `gambar`, `berkas`, `video`, atau `sematan`
     * (`JendelaPengumuman::MEDIA`).
     */
    public string $media = 'tanpa';

    /**
     * Berkas media unggahan (`gambar`, `berkas`, atau `video`), jalur
     * `unggahan/pengumuman/<acak>.<ekstensi>`; kosong bila tidak ada.
     */
    public string $jalur = '';

    /**
     * Teks pengganti gambar untuk pembaca layar, atau nama berkas unduhan.
     */
    public string $keterangan_media = '';

    /**
     * Alamat sematan resmi YouTube (`https://www.youtube-nocookie.com/embed/<id>`)
     * atau Vimeo (`https://player.vimeo.com/video/<id>`), sudah dirapikan
     * `JendelaPengumuman::alamatSematan()`.
     */
    public string $sematan = '';

    /**
     * Tombol tindakan opsional: teks dan tautannya (alamat web ini atau `https://`).
     */
    public string $tombol_teks = '';

    public string $tombol_tautan = '';

    /**
     * Tempat tampil: `semua` halaman publik atau hanya halaman `depan`.
     */
    public string $halaman = 'semua';

    /**
     * Penanda "tampilkan lagi": diganti waktu simpan bila admin ingin
     * pengunjung yang sudah menutup jendela melihatnya lagi. Ikut versi.
     */
    public int $putaran = 0;
}
