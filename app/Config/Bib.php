<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Tampilan nomor atlet (BIB) cetak (K137, K198, K206, `App\Libraries\HariLomba\TampilanBib`).
 *
 * Diisi dari halaman Hari lomba > Cetak BIB, dibaca lewat `setting('Bib.<kunci>')`.
 * Pengaturan lama `tampilkan_kepala` dan `warna_teks` tidak dipakai lagi sejak
 * K198 dan K206 (isi BIB tetap: logo, kelompok umur, nomor atlet, nama, dan sekolah).
 */
class Bib extends BaseConfig
{
    /**
     * Gambar latar penuh satu BIB: jalur unggahan `unggahan/bib/<nama>.jpg`
     * (sudah dipotong pas 2480 × 1754 piksel); `''` = tanpa latar (BIB polos
     * hitam-putih). Nilai lama `bawaan:<kunci>` diabaikan (tanpa latar, K206).
     */
    public string $latar = '';
}
