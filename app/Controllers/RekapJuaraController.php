<?php

namespace App\Controllers;

use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\UnduhanRekapJuara;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Rekap juara publik (F17-47, K375): `hasil/rekap-juara`, juara 1–3 babak
 * Final per kelompok, hanya nomor yang hasilnya sudah terbit. Unduh PDF dan
 * Excel semua kelompok atau satu kelompok (`?kelompok=ku-1-2`), dibatasi per
 * alamat IP bersama unduhan hasil lain (`HasilController::BATAS_UNDUHAN`).
 */
class RekapJuaraController extends BaseController
{
    public function index(): string
    {
        return view('hasil/rekap_juara', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'kelompok'  => RekapJuara::berisi((new RekapJuara())->data(true)),
        ]);
    }

    public function unduh(string $jenis): ResponseInterface
    {
        $semua   = RekapJuara::berisi((new RekapJuara())->data(true));
        $diminta = $this->request->getGet('kelompok');
        $pilihan = RekapJuara::pilih($semua, $diminta);

        if ($pilihan === null || $semua === []) {
            throw PageNotFoundException::forPageNotFound('Belum ada juara di rekap ini.');
        }

        $pembatas = service('throttler');

        if (! $pembatas->check('hasil-' . hash('sha256', $this->request->getIPAddress()), HasilController::BATAS_UNDUHAN, MINUTE)) {
            return $this->response->setStatusCode(429)->setHeader('Retry-After', (string) max(1, $pembatas->getTokenTime()))
                ->setBody('Terlalu banyak unduhan dalam satu menit. Tunggu sebentar, lalu coba lagi.');
        }

        $satu    = $diminta === null || $diminta === '' ? null : $pilihan;
        $unduhan = new UnduhanRekapJuara($pilihan, true);

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanRekapJuara::namaBerkas('xlsx', $satu));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanRekapJuara::namaBerkas('pdf', $satu) . '"')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }
}
