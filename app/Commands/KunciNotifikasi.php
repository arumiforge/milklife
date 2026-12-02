<?php

namespace App\Commands;

use App\Libraries\Notifikasi\KunciVapid;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Notifikasi;

/**
 * `php spark notifikasi:kunci` (F12-05, K201): membuat pasangan kunci VAPID
 * untuk notifikasi web push dan menulis tiga isian `.env`:
 *
 *     notifikasi.vapidPublik  = '…'
 *     notifikasi.vapidRahasia = '…'
 *     notifikasi.subjek       = '<app.baseURL>'
 *
 * - Bila `.env` bisa ditulis, isian ditulis langsung (baris lama dengan kunci
 *   yang sama diganti, berkas ditulis ulang di tempat seperti `tulis_env`
 *   di `docker/mlk`). Bila tidak bisa ditulis (di container Docker `.env`
 *   dipasang baca-saja), atau dengan `--tampil`, isian hanya ditampilkan
 *   untuk disalin ke `.env` di host.
 * - Bila kunci sudah ada, perintah berhenti tanpa mengubah apa pun:
 *   kunci baru membuat semua langganan lama tidak bisa dikirimi lagi.
 *   `--paksa` tetap membuat kunci baru.
 */
class KunciNotifikasi extends BaseCommand
{
    protected $group       = 'Aplikasi';
    protected $name        = 'notifikasi:kunci';
    protected $description = 'Membuat kunci VAPID notifikasi web push dan menulis isiannya ke .env (atau menampilkannya bila .env tidak bisa ditulis).';
    protected $usage       = 'notifikasi:kunci [--tampil] [--paksa]';
    protected $options     = [
        '--tampil' => 'Hanya tampilkan isian .env, jangan menulis berkas.',
        '--paksa'  => 'Buat kunci baru walau kunci lama sudah ada (semua langganan lama berhenti menerima notifikasi).',
    ];

    public function run(array $params): int
    {
        $paksa  = array_key_exists('paksa', $params) || CLI::getOption('paksa') !== null;
        $tampil = array_key_exists('tampil', $params) || CLI::getOption('tampil') !== null;

        if (KunciVapid::aktif() && ! $paksa) {
            CLI::write('Kunci notifikasi sudah ada di .env. Tidak ada yang diubah.', 'yellow');
            CLI::write('Kunci baru membuat semua pengunjung yang sudah mengizinkan notifikasi berhenti menerimanya.');
            CLI::write('Bila memang perlu kunci baru, jalankan: php spark notifikasi:kunci --paksa');

            return EXIT_SUCCESS;
        }

        $kunci  = KunciVapid::buat();
        $subjek = trim(config(Notifikasi::class)->subjek);
        $isian  = [
            'notifikasi.vapidPublik'  => $kunci['publik'],
            'notifikasi.vapidRahasia' => $kunci['rahasia'],
            'notifikasi.subjek'       => $subjek !== '' ? $subjek : KunciVapid::subjek(),
        ];

        $berkas = ROOTPATH . '.env';

        if (! $tampil && is_file($berkas) && is_writable($berkas)) {
            file_put_contents($berkas, self::isiEnv((string) file_get_contents($berkas), $isian));
            CLI::write('Kunci notifikasi ditulis ke .env. Tombol Aktifkan notifikasi sekarang tampil di halaman publik.', 'green');

            return EXIT_SUCCESS;
        }

        if (! $tampil) {
            CLI::write('.env tidak bisa ditulis dari sini (di Docker berkas itu baca-saja).', 'yellow');
        }

        CLI::write('Salin tiga baris ini ke .env aplikasi (di Docker: .env di folder kode di host), ganti baris lama bila ada:');
        CLI::newLine();

        foreach ($isian as $nama => $nilai) {
            CLI::write($nama . " = '" . $nilai . "'");
        }

        CLI::newLine();
        CLI::write('Kunci rahasia jangan dibagikan atau dimasukkan ke git.');

        return EXIT_SUCCESS;
    }

    /**
     * Isi `.env` dengan isian yang diganti (baris aktif atau berpagar `#`
     * dengan kunci yang sama) atau ditambahkan di akhir.
     *
     * @param array<string, string> $isian
     */
    public static function isiEnv(string $isi, array $isian): string
    {
        foreach ($isian as $nama => $nilai) {
            $baris = $nama . " = '" . $nilai . "'";
            $pola  = '/^[#\t ]*' . preg_quote($nama, '/') . '[\t ]*=.*$/m';

            if (preg_match($pola, $isi) === 1) {
                $isi = (string) preg_replace_callback($pola, static fn (): string => $baris, $isi, 1);
            } else {
                $isi = rtrim($isi, "\n") . ($isi === '' ? '' : "\n") . $baris . "\n";
            }
        }

        return $isi;
    }
}
