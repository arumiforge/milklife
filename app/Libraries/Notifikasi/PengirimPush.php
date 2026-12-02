<?php

namespace App\Libraries\Notifikasi;

/**
 * Pengirim notifikasi ke layanan push (F12-05). Bawaannya `PengirimWebPush`
 * (pustaka `minishlink/web-push`), diambil lewat `service('pengirimPush')`
 * supaya uji bisa menggantinya dengan tiruan (`Services::injectMock()`).
 */
interface PengirimPush
{
    public const TERKIRIM    = 'terkirim';
    public const KEDALUWARSA = 'kedaluwarsa';
    public const GAGAL       = 'gagal';

    /**
     * Kirim satu muatan ke banyak langganan sekaligus.
     *
     * @param list<array{id: int, endpoint: string, p256dh: string, auth: string}> $langganan
     *
     * @return array<int, string> id langganan => `TERKIRIM`, `KEDALUWARSA` (404/410, dihapus pemanggil), atau `GAGAL`
     */
    public function kirim(array $langganan, string $muatan): array;
}
