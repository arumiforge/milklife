<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Halaman ringkasan seri publik (`/ringkasan`, F15-02, K260 butir 3).
 *
 * Nilai di sini hanya nilai awal; baca dan tulis lewat
 * `setting('Ringkasan.<kunci>')` (lihat `Config\Acara`).
 */
class Ringkasan extends BaseConfig
{
    /**
     * Tampilkan halaman Ringkasan (`/ringkasan`) dan butir menunya. Nilai
     * awal mati: halaman menjawab 404 sampai admin menyalakannya di menu
     * Laporan akhir setelah lomba selesai.
     */
    public bool $tampil = false;
}
