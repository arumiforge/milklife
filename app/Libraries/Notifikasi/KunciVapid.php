<?php

namespace App\Libraries\Notifikasi;

use Config\Notifikasi;
use Minishlink\WebPush\VAPID;

/**
 * Kunci VAPID notifikasi web push (F12-05, K201) dari `Config\Notifikasi`.
 *
 *     KunciVapid::aktif();   // false bila kunci kosong atau tidak sah: fitur disembunyikan
 *     KunciVapid::publik();  // untuk peramban (applicationServerKey)
 *     KunciVapid::buat();    // ['publik' => …, 'rahasia' => …] untuk `notifikasi:kunci`
 */
final class KunciVapid
{
    /**
     * Panjang kunci setelah diurai dari base64url.
     */
    public const PANJANG_PUBLIK  = 65;
    public const PANJANG_RAHASIA = 32;

    /**
     * Fitur notifikasi menyala: kedua kunci terisi dengan panjang yang benar.
     */
    public static function aktif(?Notifikasi $config = null): bool
    {
        $config ??= config(Notifikasi::class);

        $publik  = self::urai($config->vapidPublik);
        $rahasia = self::urai($config->vapidRahasia);

        return $publik !== null && strlen($publik) === self::PANJANG_PUBLIK && $publik[0] === "\x04"
            && $rahasia !== null && strlen($rahasia) === self::PANJANG_RAHASIA;
    }

    /**
     * Kunci publik untuk peramban, atau null bila fitur mati.
     */
    public static function publik(?Notifikasi $config = null): ?string
    {
        $config ??= config(Notifikasi::class);

        return self::aktif($config) ? trim($config->vapidPublik) : null;
    }

    /**
     * Isian `auth` untuk `Minishlink\WebPush\WebPush`.
     *
     * @return array{VAPID: array{subject: string, publicKey: string, privateKey: string}}
     */
    public static function auth(?Notifikasi $config = null): array
    {
        $config ??= config(Notifikasi::class);

        return ['VAPID' => [
            'subject'    => self::subjek($config),
            'publicKey'  => trim($config->vapidPublik),
            'privateKey' => trim($config->vapidRahasia),
        ]];
    }

    /**
     * `notifikasi.subjek`, atau alamat situs bila kosong.
     */
    public static function subjek(?Notifikasi $config = null): string
    {
        $config ??= config(Notifikasi::class);
        $subjek = trim($config->subjek);

        return $subjek !== '' ? $subjek : rtrim((string) config('App')->baseURL, '/') . '/';
    }

    /**
     * Pasangan kunci baru.
     *
     * @return array{publik: string, rahasia: string}
     */
    public static function buat(): array
    {
        // Pemberitahuan "deprecated" web-token di dalam pustaka tidak masuk log (lihat PengirimWebPush).
        set_error_handler(static fn (): bool => true, E_DEPRECATED | E_USER_DEPRECATED);

        try {
            $kunci = VAPID::createVapidKeys();
        } finally {
            restore_error_handler();
        }

        return ['publik' => $kunci['publicKey'], 'rahasia' => $kunci['privateKey']];
    }

    /**
     * Urai base64url (dengan atau tanpa `=`), atau null bila bukan base64url.
     */
    public static function urai(string $teks): ?string
    {
        $teks = rtrim(trim($teks), '=');

        if ($teks === '' || preg_match('/^[A-Za-z0-9_-]+$/D', $teks) !== 1) {
            return null;
        }

        $hasil = base64_decode(strtr($teks, '-_', '+/'), true);

        return $hasil === false ? null : $hasil;
    }
}
