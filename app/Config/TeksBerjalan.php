<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Teks berjalan satu baris di atas halaman publik (F12-06, K202), diatur di
 * Pengaturan > Teks berjalan. Butirnya di tabel `teks_berjalan`
 * (`App\Models\TeksBerjalanModel`).
 *
 * Nilai di sini hanya nilai awal; baca dan tulis lewat
 * `setting('TeksBerjalan.<kunci>')` (lihat `Config\Acara`).
 */
class TeksBerjalan extends BaseConfig
{
    /**
     * Tampilkan teks berjalan. Nilai awal mati sampai admin menyalakannya.
     */
    public bool $tampil = false;
}
