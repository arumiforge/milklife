<?php

namespace App\Commands;

use App\Libraries\Hasil\JadwalBawaan;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * `php spark jadwal:awal [--ya]`
 *
 * Memasang jadwal pertandingan Seri 2 dari `data/jadwal/jadwal-seri-2.json`
 * (F13-04, K218–K221): babak (dibuat bila belum ada) dengan hari, jam, dan
 * nomor acara 101–184, sesi Pagi dan Sore tiap hari (Sesi 1–8), UPP, ISHOMA,
 * dan komponen Trilomba. Dijalankan setelah `php spark data:awal` dan
 * `php spark migrate --all`; `pembaruan:periksa` menyarankannya bila jadwal
 * masih kosong.
 *
 * Aman diulang (`JadwalBawaan`): babak yang sudah punya hasil atau daftar
 * serinya dikunci tidak diubah dan disebut di laporan; sesi dan butir di
 * empat hari lomba diganti isi berkas. Perintah menampilkan rencana dulu dan
 * meminta persetujuan; `--ya` melewati pertanyaan itu.
 */
class JadwalAwal extends BaseCommand
{
    protected $group       = 'Aplikasi';
    protected $name        = 'jadwal:awal';
    protected $description = 'Memasang jadwal pertandingan Seri 2 (babak, nomor acara, sesi, UPP, ISHOMA, komponen Trilomba) dari data/jadwal. Aman diulang.';
    protected $usage       = 'jadwal:awal [--ya]';
    protected $options     = [
        '--ya' => 'Jalankan tanpa pertanyaan konfirmasi.',
    ];

    /**
     * @param array<int|string, string|null> $params
     */
    public function run(array $params): int
    {
        try {
            $bawaan  = new JadwalBawaan();
            $rencana = $bawaan->rencana();
        } catch (Throwable $e) {
            CLI::error('Jadwal bawaan belum bisa dibaca: ' . $e->getMessage());
            CLI::write('Pastikan MySQL menyala, tabel sudah dibuat dengan "php spark migrate --all", dan data awal sudah diisi dengan "php spark data:awal".');

            return EXIT_ERROR;
        }

        $jenis = array_count_values(array_column($rencana['butir'], 'jenis'));
        CLI::write('Jadwal bawaan: ' . $rencana['acara'] . ' baris acara (' . ($jenis['komponen'] ?? 0) . ' di antaranya komponen Trilomba), ' . ($jenis['upp'] ?? 0) . ' UPP, ' . ($jenis['ishoma'] ?? 0) . ' ISHOMA, ' . count($rencana['sesi']) . ' sesi.', 'yellow');
        CLI::write('Babak baru: ' . $rencana['babak_baru'] . '. Babak yang jadwalnya diubah: ' . $rencana['babak_diubah'] . '. Sudah sama: ' . $rencana['babak_sama'] . '.');
        self::daftar('Dilewati (tidak diubah):', $rencana['dilewati']);
        self::daftar('Nomor acara yang dilepas dari babak lain:', $rencana['acara_dilepas']);
        self::daftar('Perlu diperiksa:', $rencana['peringatan']);
        CLI::write('Sesi dan butir jadwal di hari-hari itu diganti isi berkas. Lokasi babak tidak diubah.');

        if (! array_key_exists('ya', $params) && CLI::getOption('ya') === null
            && CLI::prompt('Pasang jadwal ini?', ['y', 'n']) !== 'y') {
            CLI::write('Dibatalkan. Tidak ada yang diubah.');

            return EXIT_SUCCESS;
        }

        try {
            $hasil = $bawaan->pasang();
        } catch (Throwable $e) {
            CLI::error('Jadwal gagal dipasang. Tidak ada yang diubah. ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Selesai. ' . $hasil['babak_dibuat'] . ' babak dibuat, ' . $hasil['babak_diubah'] . ' babak diubah, ' . count($hasil['dilewati']) . ' baris dilewati.', 'green');
        CLI::write('Periksa di panel admin, menu Jadwal pertandingan, lalu nyalakan sakelar "Tampilkan halaman Jadwal pertandingan".');

        return EXIT_SUCCESS;
    }

    /**
     * @param list<string> $baris
     */
    private static function daftar(string $judul, array $baris): void
    {
        if ($baris === []) {
            return;
        }

        CLI::write($judul, 'yellow');

        foreach ($baris as $b) {
            CLI::write('  - ' . $b);
        }
    }
}
