<?php

namespace App\Controllers;

use App\Libraries\Asisten\Asisten;
use App\Libraries\Asisten\BatasPemakaian;
use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\KunciSesi;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use JsonException;

/**
 * Asisten "Sobat MilkLife" untuk pengunjung (F14-16, K255), dipanggil
 * `public/aset/js/asisten.js`. Semua jawaban JSON tanpa tembolok; 404
 * selama sakelar `Asisten.tampil` mati.
 *
 * - `GET asisten/token`: token CSRF untuk kiriman berikutnya. Halaman publik
 *   tidak membawa token supaya pengunjung biasa tidak dibuatkan sesi (sama
 *   dengan notifikasi, F12-05).
 * - `POST asisten/tanya`: `{pertanyaan, riwayat}` → `{status, mode, html,
 *   tautan, catatan}`. `html` sudah aman (di-escape dan dibersihkan di server).
 *
 * Kiriman `POST` dijaga filter `csrf` global dengan kepala `X-CSRF-TOKEN`.
 * Keduanya dibatasi `BATAS_PERMINTAAN` per alamat IP per menit (terpisah dari
 * batas AI yang diatur panel; mode arahan pun tidak boleh dibanjiri).
 */
class AsistenController extends BaseController
{
    public const BATAS_PERMINTAAN = 20;

    public function token(): ResponseInterface
    {
        $this->pastikanTampil();

        if (($batas = $this->batasi()) !== null) {
            return $batas;
        }

        return $this->jawab(200, ['status' => 'siap', 'csrf' => csrf_hash()]);
    }

    public function tanya(): ResponseInterface
    {
        $this->pastikanTampil();

        if (($batas = $this->batasi()) !== null) {
            return $batas;
        }

        try {
            $kiriman = json_decode((string) $this->request->getBody(), true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $kiriman = null;
        }

        $pertanyaan = is_array($kiriman) && is_string($kiriman['pertanyaan'] ?? null) ? trim($kiriman['pertanyaan']) : '';
        $riwayat    = is_array($kiriman) && is_array($kiriman['riwayat'] ?? null) ? array_values($kiriman['riwayat']) : [];
        $panjang    = PengaturanAsisten::semua()['panjang_tanya'];

        if ($pertanyaan === '') {
            return $this->jawab(422, ['status' => 'galat', 'pesan' => 'Tulis pertanyaanmu dulu, misalnya "Kapan lombanya?".']);
        }

        if (mb_strlen($pertanyaan) > $panjang) {
            return $this->jawab(422, ['status' => 'galat', 'pesan' => 'Pertanyaanmu terlalu panjang. Tulis paling banyak ' . $panjang . ' huruf.']);
        }

        // Jawaban AI bisa lama: lepas kunci sesi supaya halaman lain di peramban ini tidak ikut menunggu.
        KunciSesi::lepas();

        $jawab = (new Asisten())->tanya($pertanyaan, $riwayat, BatasPemakaian::kunciPengunjung($this->request->getIPAddress()));

        return $this->jawab(200, ['status' => 'ok'] + $jawab);
    }

    private function pastikanTampil(): void
    {
        if (! PengaturanAsisten::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function batasi(): ?ResponseInterface
    {
        $pembatas = service('throttler');

        if ($pembatas->check('asisten-' . BatasPemakaian::kunciPengunjung($this->request->getIPAddress()), self::BATAS_PERMINTAAN, MINUTE)) {
            return null;
        }

        $detik = max(1, $pembatas->getTokenTime());

        return $this->jawab(429, ['status' => 'galat', 'pesan' => 'Sobat menerima terlalu banyak pertanyaan dalam waktu singkat. Tunggu ' . $detik . ' detik, lalu coba lagi.'])
            ->setHeader('Retry-After', (string) $detik);
    }

    /**
     * @param array<string, mixed> $isi
     */
    private function jawab(int $status, array $isi): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex')
            ->setJSON($isi);
    }
}
