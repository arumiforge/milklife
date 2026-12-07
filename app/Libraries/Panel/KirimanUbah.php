<?php

namespace App\Libraries\Panel;

use CodeIgniter\HTTP\IncomingRequest;

/**
 * Kiriman halaman Ubah pendaftaran dan Buat pendaftaran susulan (F15-07,
 * K270 butir 3).
 *
 * `aset/js/admin-ubah-pendaftaran.js` mengirim isian sebagai badan JSON
 * (`Content-Type: application/json`), seperti wizard pendaftaran publik.
 * Badan JSON tidak dibaca PHP sebagai isian formulir, jadi tidak dibatasi
 * `max_input_vars` berapa pun jumlah atletnya. Token CSRF dikirim di kepala
 * `Config\Security::$headerName`.
 *
 * Kiriman formulir biasa (`$_POST`) tetap diterima selama masa peralihan,
 * misalnya tab yang dibuka sebelum pembaruan.
 *
 * Nilai JSON diubah menjadi bentuk kiriman formulir (`sebagaiFormulir()`):
 * teks tetap, angka menjadi teks, `true`/`false` menjadi `'1'`/`'0'`, `null`
 * menjadi teks kosong. Dengan begitu pemeriksaan di `UbahPendaftaran` dan
 * `SimpanPendaftaran` menerima isian yang sama dari kedua jenis kiriman.
 */
final class KirimanUbah
{
    public const PESAN_TIDAK_TERBACA = 'Isian belum terbaca oleh server, jadi belum ada yang disimpan. Muat ulang halaman, lalu ubah lagi.';

    /**
     * Apakah kiriman ini berbadan JSON.
     */
    public static function json(IncomingRequest $request): bool
    {
        return str_contains(strtolower($request->getHeaderLine('Content-Type')), 'application/json');
    }

    /**
     * Isian kiriman dalam bentuk kiriman formulir, atau `null` bila badan
     * JSON tidak terbaca atau bukan objek.
     *
     * @return array<array-key, mixed>|null
     */
    public static function baca(IncomingRequest $request): ?array
    {
        if (! self::json($request)) {
            $post = $request->getPost();

            return is_array($post) ? $post : [];
        }

        try {
            $isi = $request->getJSON(true);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($isi) || ($isi !== [] && array_is_list($isi))) {
            return null;
        }

        /** @var array<array-key, mixed> */
        return self::sebagaiFormulir($isi);
    }

    /**
     * Nilai JSON dalam bentuk kiriman formulir (lihat docblock kelas).
     */
    public static function sebagaiFormulir(mixed $nilai): mixed
    {
        return match (true) {
            is_array($nilai)  => array_map(self::sebagaiFormulir(...), $nilai),
            is_bool($nilai)   => $nilai ? '1' : '0',
            $nilai === null   => '',
            is_scalar($nilai) => (string) $nilai,
            default           => '',
        };
    }
}
