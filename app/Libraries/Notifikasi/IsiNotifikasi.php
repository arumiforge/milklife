<?php

namespace App\Libraries\Notifikasi;

/**
 * Isian notifikasi dari panel (F12-05, K201): judul, isi, dan tautan
 * opsional ke halaman situs ini.
 *
 *     [$data, $galat] = IsiNotifikasi::periksa(['judul' => 'Jadwal hari kedua', 'isi' => '…', 'tautan' => '/jadwal']);
 *     // $data['tautan'] = 'https://alamat-situs/jadwal' (alamat lengkap) atau null
 */
final class IsiNotifikasi
{
    public const PANJANG_JUDUL  = 60;
    public const PANJANG_ISI    = 180;
    public const PANJANG_TAUTAN = 500;

    /**
     * @param array<string, mixed> $isian
     *
     * @return array{0: array{judul: string, isi: string, tautan: string|null}, 1: array<string, string>}
     */
    public static function periksa(array $isian): array
    {
        $judul  = self::rapikan($isian['judul'] ?? '');
        $isi    = self::rapikan($isian['isi'] ?? '');
        $tautan = trim(is_string($isian['tautan'] ?? null) ? $isian['tautan'] : '');
        $galat  = [];

        if ($judul === '') {
            $galat['judul'] = 'Judul belum diisi.';
        } elseif (mb_strlen($judul) > self::PANJANG_JUDUL) {
            $galat['judul'] = 'Judul paling panjang ' . self::PANJANG_JUDUL . ' huruf. Sekarang ' . mb_strlen($judul) . ' huruf.';
        }

        if ($isi === '') {
            $galat['isi'] = 'Isi notifikasi belum diisi.';
        } elseif (mb_strlen($isi) > self::PANJANG_ISI) {
            $galat['isi'] = 'Isi paling panjang ' . self::PANJANG_ISI . ' huruf. Sekarang ' . mb_strlen($isi) . ' huruf.';
        }

        $alamat = null;

        if ($tautan !== '') {
            $alamat = self::alamatSitus($tautan);

            if ($alamat === null) {
                $galat['tautan'] = 'Tautan harus halaman di situs ini, misalnya ' . site_url('jadwal') . ' atau /jadwal.';
            } elseif (strlen($alamat) > self::PANJANG_TAUTAN) {
                $alamat          = null;
                $galat['tautan'] = 'Tautan terlalu panjang. Pakai alamat yang lebih pendek.';
            }
        }

        return [['judul' => $judul, 'isi' => $isi, 'tautan' => $alamat], $galat];
    }

    /**
     * Alamat lengkap halaman situs ini, atau null bila alamatnya di situs lain.
     * Diterima: alamat lengkap yang host dan foldernya sama dengan
     * `app.baseURL`, atau jalur yang diawali `/`.
     */
    public static function alamatSitus(string $tautan): ?string
    {
        $tautan = trim($tautan);

        if ($tautan === '' || preg_match('/[\s\x00-\x1f\x7f\\\\]/', $tautan) === 1) {
            return null;
        }

        $dasar = parse_url(rtrim((string) config('App')->baseURL, '/') . '/');

        if (! is_array($dasar) || ! isset($dasar['scheme'], $dasar['host'])) {
            return null;
        }

        $akar = $dasar['scheme'] . '://' . $dasar['host'] . (isset($dasar['port']) ? ':' . $dasar['port'] : '');

        if (str_starts_with($tautan, '/') && ! str_starts_with($tautan, '//')) {
            $tautan = $akar . $tautan;
        }

        $bagian = parse_url($tautan);

        if (! is_array($bagian) || ! in_array(strtolower($bagian['scheme'] ?? ''), ['http', 'https'], true)
            || isset($bagian['user']) || isset($bagian['pass'])
            || strtolower($bagian['host'] ?? '') !== strtolower($dasar['host'])
            || ($bagian['port'] ?? null) !== ($dasar['port'] ?? null)
            || ! str_starts_with(($bagian['path'] ?? '/') . '/', $dasar['path'] ?? '/')) {
            return null;
        }

        // Skema mengikuti alamat situs, supaya tautan http:// lama tetap ke https://.
        return $dasar['scheme'] . substr($tautan, strlen((string) $bagian['scheme']));
    }

    /**
     * Isi notifikasi untuk peramban (dibaca service worker `public/sw.js`).
     *
     * @param array{judul: string, isi: string, tautan: string|null} $data
     */
    public static function muatan(array $data): string
    {
        return json_encode([
            'judul'  => $data['judul'],
            'isi'    => $data['isi'],
            'tautan' => $data['tautan'] ?? site_url('/'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * Satu baris teks: spasi berurutan dan baris baru menjadi satu spasi.
     */
    private static function rapikan(mixed $teks): string
    {
        return is_string($teks) ? trim((string) preg_replace('/\s+/u', ' ', $teks)) : '';
    }
}
