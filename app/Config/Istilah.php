<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Istilah sistem yang bisa diganti admin di Pengaturan > Istilah (F15-12,
 * K273). Dibaca lewat `App\Libraries\Istilah`.
 *
 * Nilai di sini hanya nilai awal; baca dan tulis lewat
 * `setting('Istilah.isian')`. Kosong berarti semua istilah memakai bawaan
 * Indonesia (`Istilah::DAFTAR`), jadi server yang sudah berjalan tidak perlu
 * perintah data apa pun. Ikut cadangan karena tersimpan di tabel `settings`.
 */
class Istilah extends BaseConfig
{
    /**
     * JSON `{"<kunci>": {"web": "…", "laporan": "…"}}`, hanya istilah yang
     * berbeda dari bawaan Indonesia; kosong = semua bawaan.
     */
    public string $isian = '';
}
