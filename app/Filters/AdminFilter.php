<?php

namespace App\Filters;

use App\Libraries\SesiAdmin;
use App\Models\AdminModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Penjaga halaman admin.
 *
 * - Belum masuk: dialihkan ke `/admin/masuk`. Untuk permintaan `GET`, alamat
 *   yang tadi dibuka disimpan di sesi (`admin_tujuan`) supaya setelah masuk
 *   admin kembali ke sana.
 * - Sudah masuk dan membuka `/admin/masuk`: dialihkan ke `/admin/dasbor`.
 * - Semua jawaban halaman admin dikirim dengan `Cache-Control: no-store`,
 *   supaya tombol kembali di peramban tidak menampilkan halaman admin
 *   setelah keluar.
 *
 * - Sudah masuk tetapi kata sandi akunnya diganti sejak sesi ini masuk (sidik
 *   di sesi tidak cocok lagi dengan hash tersimpan, K67), atau akunnya sudah
 *   tidak ada: sesi diakhiri lalu dialihkan ke `/admin/masuk` dengan pesan
 *   yang menjelaskannya. Lihat `SesiAdmin`.
 *
 * - Akun juri (F11-16, K181, K223) hanya boleh membuka Lembar juri
 *   (`admin/juri` dan di bawahnya: daftar heat, cetak lembar, foto lembar
 *   juri), Akun miliknya (`admin/akun`), dan keluar. Akun wasit (K223) hanya
 *   Isian wasit (`admin/wasit` dan di bawahnya, termasuk unggah, ganti, dan
 *   hapus foto lembar hasil, K373), foto lembar juri (`admin/juri/foto/<id>`,
 *   hanya dilihat), Akun, dan keluar. Alamat lain
 *   dengan `GET` dialihkan ke halaman awal perannya (`admin` dan
 *   `admin/dasbor` tanpa pesan, lainnya dengan pesan); kiriman formulir dan
 *   permintaan skrip dijawab 403. Halaman masuk selalu dialihkan ke halaman
 *   awal perannya.
 *
 * Pemeriksaan sidik dan peran membaca dua kolom dari tabel `admin` di setiap
 * permintaan halaman admin.
 */
class AdminFilter implements FilterInterface
{
    public const KUNCI_TUJUAN = 'admin_tujuan';

    private const HALAMAN_MASUK = 'admin/masuk';

    public const HALAMAN_JURI = 'admin/juri';

    public const HALAMAN_WASIT = 'admin/wasit';

    public const PESAN_JURI = 'Akun juri hanya bisa membuka Lembar juri dan Akun. Minta admin panitia bila Anda perlu halaman lain.';

    public const PESAN_WASIT = 'Akun wasit hanya bisa membuka Isian wasit dan Akun. Minta admin panitia bila Anda perlu halaman lain.';

    /**
     * Alamat awal panel yang membawa akun juri dan wasit ke halaman awal
     * perannya tanpa pesan.
     */
    private const AWAL_PANEL = ['admin', 'admin/dasbor'];

    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        $jalur        = $request instanceof IncomingRequest ? trim($request->getPath(), '/') : '';
        $halamanMasuk = $jalur === self::HALAMAN_MASUK;
        $pesan        = 'Silakan masuk dulu untuk membuka halaman admin.';

        if (self::sudahMasuk()) {
            $hasil = Factories::libraries(SesiAdmin::class)->periksa((int) session(SesiAdmin::KUNCI_ID), session(SesiAdmin::KUNCI_SIDIK));

            if ($hasil === SesiAdmin::SAH) {
                if (SesiAdmin::terbatas()) {
                    return $this->batasiPeran($request, $jalur, SesiAdmin::peran());
                }

                return $halamanMasuk ? redirect()->to('admin/dasbor') : null;
            }

            SesiAdmin::akhiri();
            $pesan = SesiAdmin::pesan($hasil);

            // Kiriman formulir masuk tetap diproses dengan sesi yang sudah kosong.
            if ($halamanMasuk && $request instanceof IncomingRequest && $request->getMethod() === 'POST') {
                return null;
            }
        } elseif ($halamanMasuk) {
            return null;
        }

        if (! $halamanMasuk && $request instanceof IncomingRequest && $request->getMethod() === 'GET' && ! $request->isAJAX()) {
            $kueri  = $request->getUri()->getQuery();
            $tujuan = self::tujuanAman($jalur . ($kueri === '' ? '' : '?' . $kueri));

            if ($tujuan !== null) {
                session()->set(self::KUNCI_TUJUAN, $tujuan);
            }
        }

        return redirect()->to(self::HALAMAN_MASUK)->with('pesan_masuk', $pesan);
    }

    /**
     * Akun juri atau wasit: lanjut bila alamatnya boleh, selain itu
     * dialihkan ke halaman awal perannya (`GET` biasa) atau ditolak 403.
     */
    private function batasiPeran(RequestInterface $request, string $jalur, string $peran): ?ResponseInterface
    {
        $awal = self::halamanAwal($peran);

        if ($jalur === self::HALAMAN_MASUK) {
            return redirect()->to($awal);
        }

        if (self::bolehUntuk($peran, $jalur)) {
            return null;
        }

        $get   = $request instanceof IncomingRequest && $request->getMethod() === 'GET' && ! $request->isAJAX();
        $pesan = self::pesanPeran($peran);

        if ($get && in_array($jalur, self::AWAL_PANEL, true)) {
            return redirect()->to($awal);
        }

        if ($get) {
            return redirect()->to($awal)->with('pesan_galat', $pesan);
        }

        return service('response')->setStatusCode(403)->setContentType('text/plain')->setBody($pesan);
    }

    /**
     * Halaman awal panel untuk peran ini: Lembar juri, Isian wasit, atau Dasbor.
     */
    public static function halamanAwal(string $peran): string
    {
        return match ($peran) {
            AdminModel::PERAN_JURI  => self::HALAMAN_JURI,
            AdminModel::PERAN_WASIT => self::HALAMAN_WASIT,
            default                 => 'admin/dasbor',
        };
    }

    /**
     * Pesan untuk akun juri atau wasit yang membuka halaman di luar perannya.
     */
    public static function pesanPeran(string $peran): string
    {
        return $peran === AdminModel::PERAN_WASIT ? self::PESAN_WASIT : self::PESAN_JURI;
    }

    /**
     * Apakah akun berperan ini boleh membuka jalur ini (tanpa kueri, tanpa
     * `/` di tepi). Admin boleh semua; juri: Lembar juri dan di bawahnya;
     * wasit: Isian wasit dan di bawahnya serta foto lembar juri; keduanya
     * juga Akun dan keluar.
     */
    public static function bolehUntuk(string $peran, string $jalur): bool
    {
        $jalur = trim($jalur, '/');

        if ($peran === AdminModel::PERAN_ADMIN) {
            return true;
        }

        if (in_array($jalur, ['admin/akun', 'admin/akun/sandi', 'admin/keluar'], true)) {
            return true;
        }

        $awal = self::halamanAwal($peran);

        if ($jalur === $awal || str_starts_with($jalur, $awal . '/')) {
            return true;
        }

        // Wasit melihat foto lembar juri di halaman Isian wasit (K223).
        return $peran === AdminModel::PERAN_WASIT && preg_match('#\Aadmin/juri/foto/\d+\z#', $jalur) === 1;
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        $response->removeHeader('Cache-Control');
        $response->setHeader('Cache-Control', ['no-store', 'no-cache', 'must-revalidate', 'max-age=0']);
        $response->setHeader('Pragma', 'no-cache');

        return $response;
    }

    /**
     * Apakah sesi ini memuat admin yang sudah masuk (hanya isi sesi; sidik
     * kata sandi diperiksa di `before()`).
     */
    public static function sudahMasuk(): bool
    {
        $id = session(SesiAdmin::KUNCI_ID);

        return is_int($id) && $id > 0;
    }

    /**
     * Saring alamat tujuan setelah masuk. Hanya jalur internal di bawah
     * `admin` (tanpa skema, tanpa nama host, tanpa `//`, `\`, atau `..`) yang
     * diterima; selain itu `null`.
     */
    public static function tujuanAman(mixed $tujuan): ?string
    {
        if (! is_string($tujuan) || $tujuan === '' || strlen($tujuan) > 500) {
            return null;
        }

        $pola = '#\Aadmin(/[A-Za-z0-9._~\-/]*)?(\?[A-Za-z0-9._~\-=&%+\[\]]*)?\z#';

        if (preg_match($pola, $tujuan) !== 1 || str_contains($tujuan, '//') || str_contains($tujuan, '..')) {
            return null;
        }

        $jalur = rtrim(explode('?', $tujuan, 2)[0], '/');

        if (in_array($jalur, [self::HALAMAN_MASUK, 'admin/keluar'], true)) {
            return null;
        }

        // Data tabel (JSON), unduhan, berkas, dan foto bukan halaman: admin akan
        // mendarat di JSON atau unduhan mentah setelah masuk. Kembali ke halamannya saja.
        if (preg_match('#/(data|excel|pdf|ekspor|unduh|foto/\d+|bukti-bayar/\d+)\z#', $jalur) === 1) {
            return null;
        }

        return $tujuan;
    }
}
