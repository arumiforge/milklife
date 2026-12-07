<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\HariLomba\BukuAcara;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Unduhan Buku Acara, jadwal cetak, dan lembar acara (F15-18, K277, K283,
 * K294), admin saja. Semua A4 atau F4 (`?kertas=`, K278) dan semua hari atau
 * satu hari (`?hari=2026-12-09`).
 *
 * - `buku`: Buku Acara (sampul, jadwal dengan Hal., daftar start tiap
 *   acara). Buku 170-an halaman dibuat langsung di permintaan ini (sekitar
 *   15–25 detik, dua lintasan), batas waktunya diperpanjang; panitia bisa
 *   mengunduh per hari bila perlu lebih cepat.
 * - `jadwal`: jadwal cetak bergaya buku dengan UPP dan ISHOMA, tanpa Hal.
 * - `lembar`: halaman acara satu babak (atau komponen Trilombanya) setelah
 *   dibagi, sama dengan halaman di buku.
 */
class BukuAcaraController extends BaseController
{
    /**
     * Batas waktu pembuatan Buku Acara (detik).
     */
    public const BATAS_WAKTU = 300;

    public function buku(): ResponseInterface
    {
        $hari = $this->hari();
        $data = (new BukuAcara())->data($hari);
        $this->pastikanAda($data['hari'], $hari);
        perpanjang_batas_waktu(self::BATAS_WAKTU);

        return $this->unduh(BukuAcara::pdf($data, KertasPdf::dariPermintaan())['pdf'], BukuAcara::namaBerkas($hari));
    }

    public function jadwal(): ResponseInterface
    {
        $hari = $this->hari();
        $data = (new BukuAcara())->data($hari);
        $this->pastikanAda($data['hari'], $hari);

        return $this->unduh(BukuAcara::pdfJadwal($data['hari'], KertasPdf::dariPermintaan()), BukuAcara::namaBerkasJadwal($hari));
    }

    public function lembar(int $babakId): ResponseInterface
    {
        $acara = (new BukuAcara())->acaraBabak($babakId);

        if ($acara === []) {
            throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        }

        return $this->unduh(BukuAcara::pdfLembar($acara, KertasPdf::dariPermintaan()), BukuAcara::namaBerkasLembar($acara, $babakId));
    }

    /**
     * Hari pilihan `?hari=` (Y-m-d), atau `null` untuk semua hari.
     */
    private function hari(): ?string
    {
        $hari = $this->request->getGet('hari');

        if ($hari === null || $hari === '') {
            return null;
        }

        if (! is_string($hari) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hari) !== 1) {
            throw PageNotFoundException::forPageNotFound('Hari tidak dikenal.');
        }

        return $hari;
    }

    /**
     * @param list<array<string, mixed>> $hari
     */
    private function pastikanAda(array $hari, ?string $tanggal): void
    {
        if ($hari === []) {
            throw PageNotFoundException::forPageNotFound($tanggal === null ? 'Belum ada jadwal.' : 'Belum ada jadwal di tanggal ini.');
        }
    }

    private function unduh(string $isi, string $nama): ResponseInterface
    {
        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($isi);
    }
}
