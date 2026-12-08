<?php

namespace App\Controllers;

use App\Libraries\Hasil\CariJadwalAtlet;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\IsiHalamanDepan;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * Halaman publik Cek Jadwal (`/cek-jadwal`, F16-03, K319 butir 1): orang
 * tua, guru, dan atlet mengetik nama atlet, BIB, atau nama sekolah, lalu
 * melihat kapan dan di mana atlet itu bertanding.
 *
 * - Formulir GET biasa, jadi tetap jalan tanpa JavaScript. Alamat hasil
 *   `cek-jadwal?cari=<teks>` bisa dibagikan; `cari` kosong atau belum rapi
 *   (spasi berlebih) dialihkan permanen ke bentuk bersih (F15-41, K307 butir 4).
 * - Data dari `Hasil\CariJadwalAtlet`: hanya pendaftaran Lunas dan atlet yang
 *   tidak Tidak ikut, tanpa NISN, tanggal lahir, dan kata "Lunas" (K225).
 * - Pencarian dibatasi `throttler` per alamat IP (`BATAS_PENCARIAN` per menit).
 * - Selama sakelar `HalamanDepan.tampil_jadwal` mati, 404 (ikut halaman Jadwal).
 * - Halaman memuat nama anak: mesin pencari diminta tidak mengindeksnya.
 */
class CekJadwalController extends BaseController
{
    /**
     * Pencarian paling banyak per alamat IP per menit.
     */
    public const BATAS_PENCARIAN = 60;

    public const PESAN_BATAS = 'Terlalu banyak pencarian dalam satu menit. Tunggu sebentar, lalu coba lagi.';

    public const PESAN_PENDEK = 'Tulis paling sedikit 3 huruf nama atlet atau nama sekolah. Untuk BIB, tulis angkanya saja.';

    public function index(): ResponseInterface
    {
        if (! JadwalController::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }

        $masukan = $this->request->getGet('cari');
        $cari    = CariJadwalAtlet::rapikan($masukan);

        // Alamat bersih: tanpa `?cari=` kosong, teks cari selalu rapi.
        if ($masukan !== null && ($masukan !== $cari || $cari === '')) {
            return redirect()->to(site_url('cek-jadwal') . ($cari === '' ? '' : '?' . http_build_query(['cari' => $cari], '', '&', PHP_QUERY_RFC3986)), 301);
        }

        $this->response->setHeader('X-Robots-Tag', 'noindex');

        $galat = null;
        $hasil = null;

        if ($cari !== '') {
            if (! CariJadwalAtlet::cukup($cari)) {
                $galat = self::PESAN_PENDEK;
            } elseif (! service('throttler')->check('cek-jadwal-' . hash('sha256', $this->request->getIPAddress()), self::BATAS_PENCARIAN, MINUTE)) {
                $galat = self::PESAN_BATAS;
                $this->response->setStatusCode(429)->setHeader('Retry-After', '60');
            } else {
                $hasil = (new CariJadwalAtlet())->cari($cari, new DateTimeImmutable('now'), SeriLintasan::tampil());
            }
        }

        return $this->response->setBody(view('cek_jadwal/index', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'cari'      => $cari,
            'galat'     => $galat,
            'hasil'     => $hasil,
        ]));
    }
}
