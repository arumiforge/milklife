<?php

namespace App\Filters;

use App\Libraries\Unggahan;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Penjaga kiriman yang melebihi batas `post_max_size` PHP.
 *
 * Bila isi kiriman `POST` lebih besar dari `post_max_size`, PHP membuang
 * seluruh isian dan berkasnya, termasuk token CSRF. Tanpa penjaga ini,
 * pemeriksaan CSRF menolak kiriman itu dengan halaman galat umum. Penjaga ini
 * dijalankan sebelum `csrf` (lihat `Config\Filters::$globals`) dan mengalihkan
 * pengunjung kembali ke halaman asal dengan pesan kilat `pesan_galat` yang
 * menyebut batasnya dan cara memperbaikinya.
 *
 * Kiriman dianggap kebesaran bila `CONTENT_LENGTH` di atas `post_max_size`
 * dan isian serta berkasnya kosong. Kiriman lain tidak disentuh, jadi CSRF
 * tetap memeriksa semuanya seperti biasa.
 *
 * Halaman asal dipilih dengan urutan:
 * 1. alamat halaman terakhir yang dibuka di situs ini (sesi `_ci_previous_url`,
 *    sama seperti `redirect()->back()`);
 * 2. kepala `Referer`;
 * 3. cadangan: dasbor admin untuk kiriman ke `admin/…`, halaman depan untuk
 *    yang lain.
 * Alamat 1 dan 2 hanya dipakai bila masih di situs sendiri (diawali
 * `base_url()`), supaya penjaga ini tidak bisa dipakai mengalihkan ke situs lain.
 *
 * Pesan kilat ditampilkan tata letak (`tata_letak/_pesan_tw`). Kiriman
 * `fetch` yang meminta JSON (halaman ubah pendaftaran, F15-07) mendapat
 * jawaban JSON 413 `{status: 'kebesaran', pesan}`, bukan pengalihan.
 *
 * Penjaga kedua: kiriman yang terpotong karena `max_input_vars`. Bila jumlah
 * isian melebihi batas itu, PHP diam-diam membuang isian sisanya (paling
 * akhir) dan meneruskan sisanya ke aplikasi. Formulir ubah pendaftaran
 * dengan banyak atlet bisa melewati batas bawaan 1.000 isian: isian
 * `pratinjau` dan atlet-atlet terakhir hilang, sehingga pratinjau berubah
 * menjadi simpan sungguhan dengan data yang tidak lengkap. Kiriman yang
 * jumlah isiannya mencapai batas dianggap terpotong dan ditolak sebelum
 * apa pun disimpan: dialihkan kembali dengan `pesan_galat`, atau jawaban
 * JSON 413 `{status: 'terpotong', pesan}` untuk kiriman `fetch`. Batas di
 * server dinaikkan di `docker/php.ini`. Badan JSON tidak dihitung PHP
 * sebagai isian, jadi halaman ubah pendaftaran yang mengirim JSON (F15-07)
 * tidak lagi kena batas ini; penjaga ini tetap untuk formulir lain (K269).
 */
class BatasUnggahFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (! $request instanceof IncomingRequest || $request->getMethod() !== 'POST') {
            return null;
        }

        $batas = self::bitaDariIni((string) ini_get('post_max_size'));

        if (self::kebesaran($request, $batas)) {
            if (CsrfFilter::mintaJson($request)) {
                return service('response')->setStatusCode(413)->setJSON(['status' => 'kebesaran', 'pesan' => self::pesan($batas)]);
            }

            return redirect()->to(self::alamatKembali($request))->with('pesan_galat', self::pesan($batas));
        }

        $batasIsian = (int) ini_get('max_input_vars');

        if (! self::terpotong($request, $batasIsian)) {
            return null;
        }

        log_message('warning', 'Kiriman ke {jalur} ditolak: jumlah isian mencapai max_input_vars ({batas}).', [
            'jalur' => $request->getPath(),
            'batas' => $batasIsian,
        ]);

        $pesan = self::pesanTerpotong($batasIsian);

        if (CsrfFilter::mintaJson($request)) {
            return service('response')->setStatusCode(413)->setJSON(['status' => 'terpotong', 'pesan' => $pesan]);
        }

        return redirect()->to(self::alamatKembali($request))->with('pesan_galat', $pesan);
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ?ResponseInterface
    {
        return null;
    }

    /**
     * Apakah kiriman ini dibuang PHP karena melebihi `$batas` bita.
     * Batas `0` berarti tanpa batas.
     */
    public static function kebesaran(IncomingRequest $request, int $batas): bool
    {
        if ($batas <= 0) {
            return false;
        }

        $panjang = $request->getServer('CONTENT_LENGTH');

        if (! is_string($panjang) && ! is_int($panjang)) {
            return false;
        }

        $panjang = trim((string) $panjang);

        if (preg_match('/\A\d{1,18}\z/', $panjang) !== 1 || (int) $panjang <= $batas) {
            return false;
        }

        return $request->getPost() === [] && $request->getFiles() === [];
    }

    /**
     * Apakah PHP mungkin sudah membuang sebagian isian kiriman ini karena
     * `max_input_vars` (`$batas`). PHP tidak memberi tanda kepada aplikasi,
     * jadi kiriman yang jumlah isiannya (setiap nilai, termasuk anggota
     * larik) mencapai batas dianggap terpotong. Batas `0` atau kurang berarti
     * tanpa batas.
     */
    public static function terpotong(IncomingRequest $request, int $batas): bool
    {
        if ($batas <= 0) {
            return false;
        }

        $isian = $request->getPost();

        if (! is_array($isian) || $isian === []) {
            return false;
        }

        $jumlah = 0;
        array_walk_recursive($isian, static function () use (&$jumlah): void {
            $jumlah++;
        });

        return $jumlah >= $batas;
    }

    /**
     * Pesan untuk kiriman yang terpotong karena `max_input_vars`.
     */
    public static function pesanTerpotong(int $batas): string
    {
        return 'Kiriman tadi tidak disimpan karena isiannya terlalu banyak untuk sekali kirim (batas server '
            . number_format($batas, 0, ',', '.') . ' isian). Tidak ada data yang berubah.'
            . ' Beri tahu pengelola web supaya batas max_input_vars di server dinaikkan.';
    }

    /**
     * Nilai ukuran dari `php.ini` (`12M`, `512K`, `1G`, `8388608`) dalam bita.
     */
    public static function bitaDariIni(string $nilai): int
    {
        $nilai = strtoupper(trim($nilai));

        if (preg_match('/\A(\d+)\s*([KMG]?)B?\z/', $nilai, $cocok) !== 1) {
            return 0;
        }

        $pengali = match ($cocok[2]) {
            'K'     => 1024,
            'M'     => 1024 ** 2,
            'G'     => 1024 ** 3,
            default => 1,
        };

        return (int) $cocok[1] * $pengali;
    }

    /**
     * Pesan untuk pengunjung, menyebut batas dan cara memperbaikinya.
     */
    public static function pesan(int $batas): string
    {
        return 'Kiriman tadi tidak tersimpan karena ukurannya lebih dari batas ' . Unggahan::ukuranTeks($batas)
            . ' untuk sekali kirim. Perkecil dulu ukuran berkasnya (misalnya kompres gambar atau PDF),'
            . ' atau unggah berkas satu per satu, lalu kirim lagi.';
    }

    /**
     * Alamat halaman asal yang aman (masih di situs ini).
     */
    public static function alamatKembali(IncomingRequest $request): string
    {
        $calon = [
            session()->get('_ci_previous_url'),
            $request->getHeaderLine('Referer'),
        ];

        foreach ($calon as $alamat) {
            if (self::alamatSendiri($alamat)) {
                return $alamat;
            }
        }

        $jalur = trim($request->getPath(), '/');

        return $jalur === 'admin' || str_starts_with($jalur, 'admin/')
            ? site_url('admin/dasbor')
            : site_url('/');
    }

    /**
     * Apakah `$alamat` mengarah ke situs ini (diawali `base_url()`), tanpa
     * karakter kendali, garis miring terbalik, atau `..`.
     */
    public static function alamatSendiri(mixed $alamat): bool
    {
        if (! is_string($alamat) || $alamat === '' || strlen($alamat) > 2000) {
            return false;
        }

        if (preg_match('/[\x00-\x20\x7F\\\\]/', $alamat) === 1 || str_contains($alamat, '..')) {
            return false;
        }

        $dasar = rtrim(base_url(), '/') . '/';

        return str_starts_with($alamat, $dasar) || $alamat === rtrim($dasar, '/');
    }
}
