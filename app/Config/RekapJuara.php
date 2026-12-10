<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Nama rekap juara per kelompok (F17-47, K375), diubah admin di menu
 * Rekap juara dan dibaca lewat `App\Libraries\Hasil\RekapJuara`
 * (`setting('RekapJuara.nama')`).
 */
class RekapJuara extends BaseConfig
{
    /**
     * Nama yang diubah admin, JSON objek berkunci id kelompok umur terurut
     * dan dipisah tanda hubung (misalnya `{"1-2": "Kelompok Kecil"}`).
     * Kelompok yang tidak ada di sini memakai nama kelompok umurnya.
     */
    public string $nama = '{}';
}
