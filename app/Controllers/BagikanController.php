<?php

namespace App\Controllers;

use App\Libraries\Bagikan;
use App\Libraries\KodeQr;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Kode QR halaman publik untuk panel Bagikan (F13-10, K230).
 *
 * `GET bagikan/qr?alamat=/jadwal` menjawab PNG kode QR alamat lengkap halaman
 * itu di situs ini (`site_url()`). Hanya jalur situs ini yang diterima:
 * alamat lengkap, `//host`, skema, `..`, kueri, dan jalur pribadi
 * (`Bagikan::JALUR_PRIBADI`: admin, bukti, …) dijawab 400. Gambar disimpan
 * di tembolok server sehari dan boleh disimpan peramban sehari; dibatasi
 * `BATAS_PERMINTAAN` per alamat IP per menit seperti titik akhir publik lain.
 */
class BagikanController extends BaseController
{
    public const BATAS_PERMINTAAN = 60;

    public function qr(): ResponseInterface
    {
        $jalur = Bagikan::jalurSah($this->request->getGet('alamat'));

        if ($jalur === null) {
            return $this->response->setStatusCode(400)->setContentType('text/plain')
                ->setBody('Alamat halaman tidak sah. Kode QR hanya dibuat untuk halaman publik situs ini.');
        }

        $pembatas = service('throttler');

        if (! $pembatas->check('bagikan-' . hash('sha256', $this->request->getIPAddress()), self::BATAS_PERMINTAAN, MINUTE)) {
            return $this->response->setStatusCode(429)->setContentType('text/plain')
                ->setHeader('Retry-After', (string) max(1, $pembatas->getTokenTime()))
                ->setBody('Terlalu banyak permintaan dalam satu menit. Tunggu sebentar, lalu coba lagi.');
        }

        $alamat = Bagikan::alamat($jalur);
        $kunci  = 'bagikan-qr-' . hash('sha256', $alamat);
        $png    = cache($kunci);

        if (! is_string($png) || $png === '') {
            $png = KodeQr::png($alamat);
            cache()->save($kunci, $png, DAY);
        }

        return $this->response
            ->setContentType('image/png', '')
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setHeader('Content-Disposition', 'inline; filename="' . Bagikan::namaBerkasQr($jalur) . '"')
            ->setBody($png);
    }
}
