<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Aturan pembagian babak lanjutan (F17-25, K350): diatur di Pengaturan >
 * Aturan bagi babak, dibaca lewat `App\Libraries\Hasil\AturanBagi`
 * (`setting('BagiBabak.aturan')`). Kosong = aturan bawaan
 * (`AturanBagi::BAWAAN`); `[]` = tanpa aturan.
 */
class BagiBabak extends BaseConfig
{
    /**
     * Daftar aturan sebagai JSON, urut prioritas.
     */
    public string $aturan = '';
}
