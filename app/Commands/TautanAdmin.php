<?php

namespace App\Commands;

use App\Libraries\Panel\TautanMasuk;
use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * `php spark admin:tautan <nama_pengguna>` — membuat tautan masuk panel
 * untuk satu akun (K383), misalnya bila admin lupa kata sandi atau belum
 * bisa masuk ke panel. Sama dengan Pengaturan > Tautan masuk: sekali pakai
 * dan berlaku 1 jam, kecuali diatur lain. Alamatnya memakai `app.baseURL`.
 *
 *     php spark admin:tautan admin
 *     php spark admin:tautan wasit.lari --berlaku 1440 --berulang
 */
class TautanAdmin extends BaseCommand
{
    protected $group       = 'Aplikasi';
    protected $name        = 'admin:tautan';
    protected $description = 'Membuat tautan masuk panel untuk satu akun (sekali pakai, 1 jam).';
    protected $usage       = 'admin:tautan <nama_pengguna> [--berlaku 60|360|1440|4320|10080] [--berulang]';
    protected $arguments   = [
        'nama_pengguna' => 'Nama pengguna akun yang akan dimasuki lewat tautan.',
    ];
    protected $options = [
        '--berlaku'  => 'Masa berlaku dalam menit: 60 (bawaan), 360, 1440, 4320, atau 10080.',
        '--berulang' => 'Tautan boleh dipakai berulang selama masih berlaku (bawaan: sekali pakai).',
    ];

    public function run(array $params): int
    {
        $namaPengguna = trim((string) ($params[0] ?? ''));
        $akun         = $namaPengguna === '' ? null : model(AdminModel::class)->cariNamaPengguna($namaPengguna);

        if ($akun === null) {
            CLI::error($namaPengguna === '' ? 'Tulis nama pengguna akunnya, misalnya: php spark admin:tautan admin' : 'Akun "' . $namaPengguna . '" tidak ditemukan.');

            return EXIT_ERROR;
        }

        $berlaku = $params['berlaku'] ?? CLI::getOption('berlaku');
        $menit   = $berlaku === null || $berlaku === true ? 60 : (int) $berlaku;

        if (! isset(TautanMasuk::BERLAKU[$menit])) {
            CLI::error('Masa berlaku harus salah satu dari: ' . implode(', ', array_keys(TautanMasuk::BERLAKU)) . ' (menit).');

            return EXIT_ERROR;
        }

        $sekali = ! (array_key_exists('berulang', $params) || CLI::getOption('berulang') !== null);
        $baru   = (new TautanMasuk())->buat((int) $akun['id'], $menit, $sekali, ['id' => null, 'nama' => '']);

        if ($baru === null) {
            CLI::error('Tautan belum bisa dibuat.');

            return EXIT_ERROR;
        }

        CLI::write('Tautan masuk untuk ' . $akun['nama'] . ' (' . $akun['nama_pengguna'] . '), berlaku sampai ' . $baru['berlaku_sampai'] . ($sekali ? ', sekali pakai' : ', boleh berulang') . ':');
        CLI::write(TautanMasuk::alamat($baru['token']), 'green');

        return EXIT_SUCCESS;
    }
}
