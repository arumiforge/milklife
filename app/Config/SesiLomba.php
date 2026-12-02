<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Dua sesi per hari lomba dengan upacara penyerahan piala (UPP) di antaranya
 * (F12-11, K209).
 *
 * Nilai di sini hanya nilai awal; dibaca dan ditulis lewat
 * `setting('SesiLomba.…')` dari halaman admin Jadwal pertandingan
 * (`App\Libraries\Hasil\SesiLomba`). Sama untuk semua hari lomba.
 */
class SesiLomba extends BaseConfig
{
    public string $nama1 = 'Sesi 1';

    /**
     * Jam mulai sesi pertama (HH:MM, WIB). Babak sebelum jam ini tetap masuk sesi pertama.
     */
    public string $jam1 = '07:00';

    public string $nama2 = 'Sesi 2';

    /**
     * Jam mulai sesi kedua (HH:MM, WIB). Babak yang mulai jam ini atau sesudahnya masuk sesi kedua.
     */
    public string $jam2 = '13:00';

    /**
     * Jam UPP di antara sesi (HH:MM); kosong = tanpa jam.
     */
    public string $jamUpp = '';
}
