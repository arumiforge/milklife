<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Mode arsip seri (F15-03, K260 butir 4).
 *
 * Nilai di sini hanya nilai awal; baca dan tulis lewat `App\Libraries\ModeArsip`
 * atau `setting('Arsip.<kunci>')` (lihat `Config\Acara`). Diatur admin di
 * Pengaturan > Data acara, tidak pernah menyala sendiri.
 */
class Arsip extends BaseConfig
{
    /**
     * Mode arsip menyala: pendaftaran dan daftar ulang tertutup, halaman depan
     * menonjolkan hasil, klasemen, galeri, ringkasan, dan ucapan terima kasih.
     */
    public bool $aktif = false;

    /**
     * Ucapan terima kasih di halaman depan (Markdown sederhana). Kosong =
     * ucapan bawaan `ModeArsip::ucapanBawaan()`.
     */
    public string $ucapan = '';
}
