<?php

namespace Tests\Support;

use App\Libraries\Notifikasi\KunciVapid;
use Config\Notifikasi;

/**
 * Bantuan uji notifikasi web push (F12-05): kunci VAPID sungguhan (dibuat
 * sekali per proses) dan langganan contoh dengan kunci peramban P-256 yang
 * sah, tanpa peramban dan tanpa jaringan. Alamat langganan karangan di host
 * layanan push yang dikenal.
 */
trait NotifikasiUji
{
    /**
     * @var array{publik: string, rahasia: string}|null
     */
    private static ?array $kunciUji = null;

    /**
     * Isi kunci VAPID di `config('Notifikasi')` (direset `CIUnitTestCase` tiap uji).
     */
    protected function nyalakanNotifikasi(): Notifikasi
    {
        self::$kunciUji ??= KunciVapid::buat();

        $config               = config(Notifikasi::class);
        $config->vapidPublik  = self::$kunciUji['publik'];
        $config->vapidRahasia = self::$kunciUji['rahasia'];
        $config->subjek       = 'mailto:panitia@contoh.example';

        return $config;
    }

    protected function matikanNotifikasi(): void
    {
        $config               = config(Notifikasi::class);
        $config->vapidPublik  = '';
        $config->vapidRahasia = '';
        $config->subjek       = '';
    }

    /**
     * Isi `PushSubscription.toJSON()` dengan kunci P-256 yang sah.
     *
     * @return array{endpoint: string, expirationTime: null, keys: array{p256dh: string, auth: string}}
     */
    protected static function langgananContoh(string $endpoint = 'https://fcm.googleapis.com/fcm/send/karangan-1'): array
    {
        $kunci  = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $rincian = openssl_pkey_get_details($kunci);
        $titik  = "\x04" . str_pad($rincian['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($rincian['ec']['y'], 32, "\0", STR_PAD_LEFT);

        return [
            'endpoint'       => $endpoint,
            'expirationTime' => null,
            'keys'           => [
                'p256dh' => self::base64url($titik),
                'auth'   => self::base64url(random_bytes(16)),
            ],
        ];
    }

    protected static function base64url(string $biner): string
    {
        return rtrim(strtr(base64_encode($biner), '+/', '-_'), '=');
    }
}
