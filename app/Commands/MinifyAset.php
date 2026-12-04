<?php

namespace App\Commands;

use App\Filters\PerkecilHtml;
use App\Libraries\Unggahan;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use FilesystemIterator;
use MatthiasMullie\Minify\CSS;
use MatthiasMullie\Minify\JS;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * `php spark aset:minify`
 *
 * Membuat versi kecil (`.min.css`, `.min.js`, `.min.svg`) dari setiap berkas
 * CSS, JavaScript, dan SVG milik aplikasi di `public/aset/`, di sebelah berkas
 * aslinya. Berkas asli tidak diubah.
 * Folder `vendor/` (pustaka yang sudah memakai versi kecilnya sendiri),
 * folder `tailwind/` (masukan bangun Tailwind yang tidak dimuat halaman; hasil
 * bangunnya `css/tw.css` tetap diperkecil), dan berkas yang sudah berakhiran
 * `.min` dilewati.
 *
 * Berkas `.min` tidak masuk git; perintah ini dijalankan di server setiap
 * kali aplikasi dipasang atau diperbarui. Halaman memakai berkas `.min` bila
 * `aplikasi.minify = true` di `.env` (lihat `aset()` di `aplikasi_helper`).
 * Menjalankan ulang aman: berkas `.min` lama ditimpa dengan hasil baru.
 * Hasilnya tetap sama untuk isi yang sama, dan penanda `?v=` dari `aset()`
 * memakai sidik isi (K253), jadi berkas `.min` yang dibuat ulang di setiap
 * image Docker tetap beralamat sama selama isinya tidak berubah.
 */
class MinifyAset extends BaseCommand
{
    protected $group       = 'Aset';
    protected $name        = 'aset:minify';
    protected $description = 'Membuat versi kecil (.min.css, .min.js, .min.svg) dari CSS, JavaScript, dan SVG aplikasi di public/aset/. Berkas asli tetap ada. Aman dijalankan berulang kali.';
    protected $usage       = 'aset:minify';

    /**
     * Folder yang tidak diperkecil: pustaka pihak ketiga dan masukan bangun Tailwind.
     */
    private const FOLDER_DILEWATI = ['vendor', 'tailwind'];

    /**
     * @param array<int|string, string|null> $params
     */
    public function run(array $params): int
    {
        $folder = FCPATH . 'aset';

        try {
            $hasil = self::perkecil($folder);
        } catch (RuntimeException $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }

        if ($hasil === []) {
            CLI::write('Tidak ada berkas CSS, JavaScript, atau SVG aplikasi di public/aset/.');

            return EXIT_SUCCESS;
        }

        $totalSebelum = 0;
        $totalSesudah = 0;

        foreach ($hasil as $baris) {
            CLI::write(sprintf(
                '%s: %s menjadi %s',
                $baris['berkas'],
                Unggahan::ukuranTeks($baris['sebelum']),
                Unggahan::ukuranTeks($baris['sesudah']),
            ));
            $totalSebelum += $baris['sebelum'];
            $totalSesudah += $baris['sesudah'];
        }

        CLI::newLine();
        CLI::write(sprintf(
            '%d berkas diperkecil, dari %s menjadi %s.',
            count($hasil),
            Unggahan::ukuranTeks($totalSebelum),
            Unggahan::ukuranTeks($totalSesudah),
        ), 'green');

        return EXIT_SUCCESS;
    }

    /**
     * Tulis berkas `.min` untuk setiap `*.css`, `*.js`, dan `*.svg` di bawah `$folder`,
     * kecuali di folder `vendor/` dan `tailwind/` serta berkas yang sudah `.min`.
     *
     * @return list<array{berkas: string, sebelum: int, sesudah: int}> Berurutan menurut jalur; `berkas` relatif terhadap `$folder`, pemisah `/`.
     *
     * @throws RuntimeException Bila folder tidak ada atau berkas `.min` gagal ditulis; pesannya ramah.
     */
    public static function perkecil(string $folder): array
    {
        $folder = rtrim($folder, '/\\');

        if (! is_dir($folder)) {
            throw new RuntimeException('Folder aset tidak ditemukan: ' . $folder . '. Jalankan perintah ini dari folder proyek.');
        }

        $hasil = [];

        foreach (self::daftarBerkas($folder) as $relatif) {
            $asli     = $folder . DIRECTORY_SEPARATOR . $relatif;
            $ekstensi = strtolower(pathinfo($asli, PATHINFO_EXTENSION));
            $tujuan   = substr($asli, 0, -strlen($ekstensi)) . 'min.' . $ekstensi;
            $isi      = match ($ekstensi) {
                'css' => (new CSS($asli))->minify(),
                'js'  => (new JS($asli))->minify(),
                // SVG adalah markup: aturan perkecil HTML berlaku (spasi dirapatkan, komentar dibuang, tag utuh).
                default => PerkecilHtml::perkecil((string) file_get_contents($asli)),
            };

            if (@file_put_contents($tujuan, $isi) === false) {
                throw new RuntimeException('Berkas ' . $tujuan . ' gagal ditulis. Pastikan folder public/aset boleh ditulisi, lalu jalankan perintah ini lagi.');
            }

            $hasil[] = [
                'berkas'  => str_replace(DIRECTORY_SEPARATOR, '/', $relatif),
                'sebelum' => (int) filesize($asli),
                'sesudah' => strlen($isi),
            ];
        }

        return $hasil;
    }

    /**
     * Berkas CSS/JS/SVG asli di bawah `$folder`, relatif dan berurutan.
     * Juga dipakai `PemeriksaPembaruan` untuk mencari berkas `.min` yang usang.
     *
     * @return list<string>
     */
    public static function daftarBerkas(string $folder): array
    {
        $iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $berkas): bool => ! ($berkas->isDir() && in_array(strtolower($berkas->getFilename()), self::FOLDER_DILEWATI, true)),
        ));

        $daftar = [];

        foreach ($iterator as $berkas) {
            /** @var SplFileInfo $berkas */
            $nama = strtolower($berkas->getFilename());

            if (! $berkas->isFile() || preg_match('/\.(css|js|svg)$/', $nama) !== 1 || preg_match('/\.min\.(css|js|svg)$/', $nama) === 1) {
                continue;
            }

            $daftar[] = substr($berkas->getPathname(), strlen($folder) + 1);
        }

        sort($daftar);

        return $daftar;
    }
}
