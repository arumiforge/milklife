<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Pengaturan Buku Acara dan Buku Hasil (F15-18, K294), diatur di
 * Pengaturan > Buku. Buku Hasil (F15-15) hanya membaca pengaturan ini.
 *
 * Nilai di sini hanya nilai awal; baca lewat
 * `App\Libraries\HariLomba\PengaturanBuku`, yang sudah merapikannya.
 * Gambar berupa jalur relatif `unggahan/buku/<acak>.jpg|png`; kosong = belum
 * diunggah.
 */
class Buku extends BaseConfig
{
    /**
     * Gambar sampul Buku Acara, satu halaman penuh; kosong = tanpa sampul.
     */
    public string $sampul_acara = '';

    /**
     * Gambar sampul Buku Hasil, satu halaman penuh; kosong = tanpa sampul.
     */
    public string $sampul_hasil = '';

    /**
     * Gambar sampul Buku Lomba per hari (F17-32, K358); kosong = sampul Buku Hasil.
     */
    public string $sampul_lomba = '';

    /**
     * Teks kaki kedua buku; kosong = nama acara.
     */
    public string $kaki = '';

    /**
     * Logo kiri kop Buku Hasil.
     */
    public string $logo_kiri = '';

    /**
     * Logo kanan kop Buku Hasil.
     */
    public string $logo_kanan = '';

    /**
     * Kota penandatanganan Buku Hasil, misalnya `Semarang`.
     */
    public string $kota = '';

    /**
     * Penanda tangan pertama Buku Hasil: jabatan, nama, gambar tanda tangan PNG.
     */
    public string $ttd1_jabatan = '';

    public string $ttd1_nama = '';

    public string $ttd1_gambar = '';

    /**
     * Penanda tangan kedua Buku Hasil.
     */
    public string $ttd2_jabatan = '';

    public string $ttd2_nama = '';

    public string $ttd2_gambar = '';
}
