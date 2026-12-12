<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Isi dokumen hasil (F17-27, K351): sakelar di Pengaturan > Hasil, dibaca
 * lewat `App\Libraries\Hasil\DokumenHasil` (`setting('DokumenHasil.<kunci>')`).
 * Hanya dokumen (PDF dan Excel hasil, Buku Hasil, daftar heat PDF, Rekap
 * UPP PDF); web dan videotron tidak berubah.
 */
class DokumenHasil extends BaseConfig
{
    /**
     * Tanda CR (rekor kejuaraan) di dokumen.
     */
    public bool $tanda_rekor = true;

    /**
     * Teks "Peringkat gabungan semua heat/kelompok" di dokumen.
     */
    public bool $teks_gabungan = true;

    /**
     * Tanda lolos Q/q dan kalimat aturan lolos di dokumen (F17-60, K409).
     */
    public bool $tanda_lolos = true;
}
