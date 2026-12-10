<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pengalihan untuk unggah dan unduh di latar (K374, F17-46).
 *
 * `aset/js/proses-berkas.js` mengirim formulir unggah dengan XHR dan mengambil
 * unduhan dengan `fetch`, dengan kepala `X-Proses-Berkas: 1`. XHR selalu
 * mengikuti pengalihan sendiri, jadi halaman tujuan pengalihan (biasanya
 * pola PRG: simpan, lalu alihkan dengan pesan kilat) akan dimuat di latar dan
 * pesan kilatnya terpakai sebelum pengguna melihatnya.
 *
 * Penyaring ini mengubah jawaban pengalihan (3xx dengan `Location`) untuk
 * permintaan berkepala itu menjadi `200 application/json`
 * `{"alamat": "<alamat tujuan>"}` tanpa `Location`. Skrip lalu membuka alamat
 * itu sebagai halaman biasa, dan pesan kilatnya tampil di sana. Kuki (sesi)
 * di jawaban tetap ikut.
 *
 * Yang tidak diubah:
 * - permintaan tanpa kepala itu (formulir dan tautan biasa, tanpa skrip);
 * - jawaban yang bukan pengalihan (halaman HTML galat isian, PDF, JSON);
 * - pengalihan ke situs lain atau ke alamat yang tidak aman (lihat
 *   `BatasUnggahFilter::alamatSendiri()`): dibiarkan apa adanya.
 *
 * Dipasang di `Config\Filters::$required['after']`, bukan `globals`, supaya
 * pengalihan dari penyaring *before* (belum masuk, token CSRF kedaluwarsa,
 * kiriman kebesaran) juga ikut diubah: penyaring *after* biasa tidak
 * dijalankan bila penyaring *before* sudah menjawab.
 */
class ProsesBerkasFilter implements FilterInterface
{
    public const KEPALA = 'X-Proses-Berkas';

    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ?ResponseInterface
    {
        if ($request->getHeaderLine(self::KEPALA) !== '1') {
            return null;
        }

        $status = $response->getStatusCode();
        $lokasi = $response->getHeaderLine('Location');

        if ($status < 300 || $status >= 400 || $lokasi === '' || ! BatasUnggahFilter::alamatSendiri($lokasi)) {
            return null;
        }

        $response->removeHeader('Location');
        $response->setStatusCode(200);
        $response->setHeader('Cache-Control', 'no-store');

        return $response->setJSON(['alamat' => $lokasi]);
    }
}
