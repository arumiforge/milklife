<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Aturan lolos ke babak berikutnya (F17-57, K406): diatur di Pengaturan >
 * Aturan lolos, dibaca lewat `App\Libraries\Hasil\AturanLolos`
 * (`setting('LolosBabak.aturan')`). Kosong = aturan bawaan
 * (`AturanLolos::BAWAAN`); `[]` = tanpa aturan.
 */
class LolosBabak extends BaseConfig
{
    /**
     * Daftar aturan sebagai JSON, urut prioritas.
     */
    public string $aturan = '';

    /**
     * Sakelar utama: mati = semua aturan dilewati, kembali ke waktu gabungan
     * (F17-60, K409).
     */
    public bool $aktif = true;
}
