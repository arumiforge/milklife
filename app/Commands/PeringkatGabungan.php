<?php

namespace App\Commands;

use App\Libraries\Hasil\HasilLomba;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * `php spark hasil:peringkat-gabungan` (F17-07, K336)
 *
 * Sekali setelah deploy: babak Heat dan lintasan atau Start bersama yang
 * dibagi lebih dari satu heat atau kelompok, yang peringkat tersimpannya
 * masih peringkat per heat isian wasit, ditulis ulang dengan peringkat
 * gabungan dari prestasi semua heat (`HasilLomba::terapkanPeringkatGabungan()`).
 * Prestasi, lintasan, dan kedatangan tidak berubah. Aman dijalankan lagi.
 *
 *     php spark hasil:peringkat-gabungan          # tulis
 *     php spark hasil:peringkat-gabungan --cek    # hanya tampilkan
 */
class PeringkatGabungan extends BaseCommand
{
    protected $group       = 'Aplikasi';
    protected $name        = 'hasil:peringkat-gabungan';
    protected $description = 'Menulis ulang peringkat babak beberapa heat dengan peringkat gabungan dari prestasi semua heat (K336). --cek hanya menampilkan.';
    protected $usage       = 'hasil:peringkat-gabungan [--cek]';

    /**
     * @var array<string, string>
     */
    protected $options = ['--cek' => 'Hanya tampilkan babak yang belum sama, tanpa menulis.'];

    /**
     * @param array<int|string, string|null> $params
     */
    public function run(array $params): int
    {
        $hasil = new HasilLomba();
        $beda  = $hasil->babakPeringkatBeda();

        if ($beda === []) {
            CLI::write('Semua babak beberapa heat sudah berperingkat gabungan.', 'green');

            return EXIT_SUCCESS;
        }

        $cek = CLI::getOption('cek') !== null || array_key_exists('cek', $params);

        foreach ($beda as $b) {
            $ubah = $cek ? $b['beda'] : $hasil->terapkanPeringkatGabungan($b['id']);
            CLI::write(($cek ? '[PERLU] ' : '[diubah] ') . $b['judul'] . ' (babak ' . $b['id'] . '): ' . $ubah . ' peringkat.');
        }

        CLI::write($cek ? 'Jalankan tanpa --cek untuk menulisnya.' : 'Selesai.', $cek ? 'yellow' : 'green');

        return EXIT_SUCCESS;
    }
}
