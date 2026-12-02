<?php

namespace App\Libraries\Notifikasi;

use Config\Notifikasi;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Pengirim notifikasi lewat pustaka `minishlink/web-push` (F12-05, K201).
 *
 * Kiriman berjalan bersamaan (`Notifikasi::$kirimBersamaan`), masing-masing
 * dibatasi `Notifikasi::$batasWaktuKirim` detik. Layanan push yang menjawab
 * 404 atau 410 berarti langganannya sudah tidak berlaku.
 *
 * `$opsiKlien` diteruskan ke Guzzle, misalnya `['handler' => …]` di uji
 * supaya tidak ada permintaan ke internet.
 */
final class PengirimWebPush implements PengirimPush
{
    private Notifikasi $config;

    /**
     * @param array<string, mixed> $opsiKlien
     */
    public function __construct(?Notifikasi $config = null, private readonly array $opsiKlien = [])
    {
        $this->config = $config ?? config(Notifikasi::class);
    }

    public function kirim(array $langganan, string $muatan): array
    {
        if ($langganan === []) {
            return [];
        }

        // Pemberitahuan "deprecated" dari pustaka pihak ketiga (web-token, Guzzle)
        // tidak bisa diperbaiki di sini, dan jejaknya memuat isi terenkripsi
        // yang mengotori log; selama mengirim, pemberitahuan itu diabaikan.
        set_error_handler(static fn (): bool => true, E_DEPRECATED | E_USER_DEPRECATED);

        try {
            return $this->kirimSemua($langganan, $muatan);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @param non-empty-list<array{id: int, endpoint: string, p256dh: string, auth: string}> $langganan
     *
     * @return array<int, string>
     */
    private function kirimSemua(array $langganan, string $muatan): array
    {
        $webPush = new WebPush(
            KunciVapid::auth($this->config),
            ['TTL' => $this->config->lamaSimpan, 'urgency' => 'normal'],
            $this->config->batasWaktuKirim,
            $this->opsiKlien + ['connect_timeout' => min(5, $this->config->batasWaktuKirim)],
            // Saran pustaka (misalnya "pasang GMP") masuk log, bukan menjadi galat PHP.
            service('logger'),
        );
        $webPush->setReuseVAPIDHeaders(true);

        $idMenurutAlamat = [];

        foreach ($langganan as $baris) {
            $idMenurutAlamat[$baris['endpoint']] = $baris['id'];
            $webPush->queueNotification(new Subscription($baris['endpoint'], $baris['p256dh'], $baris['auth'], 'aes128gcm'), $muatan);
        }

        $hasil = array_fill_keys(array_values($idMenurutAlamat), self::GAGAL);

        $webPush->flushPooled(static function (MessageSentReport $laporan) use (&$hasil, $idMenurutAlamat): void {
            $id = $idMenurutAlamat[$laporan->getEndpoint()] ?? null;

            if ($id === null) {
                return;
            }

            $hasil[$id] = match (true) {
                $laporan->isSuccess()             => self::TERKIRIM,
                $laporan->isSubscriptionExpired() => self::KEDALUWARSA,
                default                           => self::GAGAL,
            };
        }, count($langganan), max(1, $this->config->kirimBersamaan));

        return $hasil;
    }
}
