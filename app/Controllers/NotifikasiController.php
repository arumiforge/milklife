<?php

namespace App\Controllers;

use App\Libraries\Notifikasi\KunciVapid;
use App\Libraries\Notifikasi\LanggananNotifikasi;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Notifikasi;
use JsonException;

/**
 * Langganan notifikasi pengunjung (F12-05, K201), dipanggil
 * `public/aset/js/aplikasi.js` dan `public/sw.js`. Semua jawaban JSON
 * `{status, pesan}` tanpa tembolok; 404 selama kunci VAPID belum diisi.
 *
 * - `GET notifikasi/token`: token CSRF untuk kiriman berikutnya. Halaman
 *   publik tidak membawa token supaya pengunjung biasa tidak dibuatkan sesi;
 *   token baru diambil saat pengunjung menekan Aktifkan notifikasi.
 * - `POST notifikasi/langganan`: simpan `PushSubscription.toJSON()`.
 * - `POST notifikasi/berhenti`: hapus langganan menurut `endpoint`.
 *
 * Kiriman `POST` dijaga filter `csrf` global dengan kepala `X-CSRF-TOKEN`;
 * token kedaluwarsa dijawab JSON 403 `{status: 'kedaluwarsa', csrf}`
 * (`CsrfFilter`, K118 B1) sehingga skrip bisa mengulang sekali. Ketiganya
 * dibatasi `Notifikasi::$batasPermintaan` per alamat IP per menit.
 */
class NotifikasiController extends BaseController
{
    public function token(): ResponseInterface
    {
        $this->pastikanAktif();

        if (($batas = $this->batasi()) !== null) {
            return $batas;
        }

        return $this->jawab(200, ['status' => 'siap', 'csrf' => csrf_hash()]);
    }

    public function langganan(): ResponseInterface
    {
        $this->pastikanAktif();

        if (($batas = $this->batasi()) !== null) {
            return $batas;
        }

        $langganan     = new LanggananNotifikasi();
        [$data, $pesan] = $langganan->periksa($this->kiriman());

        if ($data === null) {
            return $this->jawab(422, ['status' => 'galat', 'pesan' => (string) $pesan]);
        }

        $baru = $langganan->simpan($data, LanggananNotifikasi::ringkasPerangkat($this->request->getHeaderLine('User-Agent')));

        return $this->jawab($baru ? 201 : 200, [
            'status' => 'tersimpan',
            'pesan'  => 'Notifikasi aktif. Anda akan menerima kabar terbaru dari panitia di perangkat ini.',
        ]);
    }

    public function berhenti(): ResponseInterface
    {
        $this->pastikanAktif();

        if (($batas = $this->batasi()) !== null) {
            return $batas;
        }

        $kiriman  = $this->kiriman();
        $endpoint = is_array($kiriman) && is_string($kiriman['endpoint'] ?? null) ? $kiriman['endpoint'] : '';

        if ($endpoint === '' || strlen($endpoint) > LanggananNotifikasi::PANJANG_ENDPOINT) {
            return $this->jawab(422, ['status' => 'galat', 'pesan' => LanggananNotifikasi::PESAN_TIDAK_SAH]);
        }

        (new LanggananNotifikasi())->hapus($endpoint);

        return $this->jawab(200, ['status' => 'berhenti', 'pesan' => 'Notifikasi dimatikan. Perangkat ini tidak akan menerima notifikasi lagi.']);
    }

    private function pastikanAktif(): void
    {
        if (! KunciVapid::aktif()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function batasi(): ?ResponseInterface
    {
        $pembatas = service('throttler');

        if ($pembatas->check('notifikasi-' . hash('sha256', $this->request->getIPAddress()), max(1, config(Notifikasi::class)->batasPermintaan), MINUTE)) {
            return null;
        }

        $detik = max(1, $pembatas->getTokenTime());

        return $this->jawab(429, ['status' => 'galat', 'pesan' => 'Terlalu banyak permintaan dalam waktu singkat. Tunggu ' . $detik . ' detik, lalu coba lagi.'])
            ->setHeader('Retry-After', (string) $detik);
    }

    private function kiriman(): mixed
    {
        try {
            return json_decode((string) $this->request->getBody(), true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $isi
     */
    private function jawab(int $status, array $isi): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setJSON($isi);
    }
}
