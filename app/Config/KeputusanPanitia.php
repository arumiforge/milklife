<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Jendela "Keputusan resmi panitia" (K200, K226, K235), diatur di
 * Pengaturan > Pengumuman (daftar jendela pengunjung). Dibaca lewat
 * `App\Libraries\Pengumuman\JendelaKeputusan`.
 *
 * Nilai di sini hanya nilai awal; baca dan tulis lewat
 * `setting('KeputusanPanitia.<kunci>')` (lihat `Config\Acara`). Teks kosong
 * berarti teks bawaan (`JendelaKeputusan::bawaan()`, dari
 * `App\Libraries\InfoPeserta`), jadi server yang sudah berjalan tidak perlu
 * perintah data apa pun.
 */
class KeputusanPanitia extends BaseConfig
{
    /**
     * Tampilkan jendela di halaman depan dan Cek Pendaftaran. Nilai awal
     * menyala (K200). Teks tetap di Cek Pendaftaran dan Bantuan tidak ikut sakelar ini.
     */
    public bool $tampil = true;

    /**
     * Judul jendela; kosong = bawaan.
     */
    public string $judul = '';

    /**
     * Isi teks biasa, satu paragraf per baris; kosong = bawaan.
     */
    public string $isi = '';

    /**
     * Tulisan tombol penutup; kosong = bawaan ("Saya mengerti").
     */
    public string $tombol = '';
}
