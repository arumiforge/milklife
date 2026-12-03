<?php

namespace App\Libraries\Hasil;

use App\Libraries\Unggahan;

/**
 * Denah venue (F13-04, K222): tampil di halaman Jadwal publik (bisa
 * diperbesar), ikut Unduhan lewat data bawaan (`DataAwal::UNDUHAN`, dan
 * `data:sesuaikan` untuk server lama), dan bisa diganti admin di
 * Pengaturan > Halaman depan > Halaman Jadwal pertandingan.
 *
 * - Gambar unggahan admin (`setting('Denah.gambar')`, folder
 *   `unggahan/halaman-depan/`) didahulukan.
 * - Bila kosong atau berkasnya hilang dipakai denah bawaan `BAWAAN`
 *   (salinan utuh `sumber/denah/denah-venue-seri-2.webp`).
 * - `null` bila keduanya tidak ada; halaman Jadwal lalu tanpa denah.
 *
 *     DenahVenue::gambar();   // ['alamat' => 'https://…/aset/gambar/jadwal/denah-venue-seri-2.webp?v=…', 'lebar' => 2000, 'tinggi' => 1414, 'unggahan' => false]
 */
final class DenahVenue
{
    /**
     * Denah bawaan, relatif terhadap `public/aset/`.
     */
    public const BAWAAN = 'gambar/jadwal/denah-venue-seri-2.webp';

    /**
     * Asal denah bawaan (tidak dibaca aplikasi; `sumber/` bisa tidak ada di server).
     */
    public const SUMBER = 'sumber/denah/denah-venue-seri-2.webp';

    /**
     * Judul dan keterangan denah di Unduhan (`DataAwal::UNDUHAN`, `data:sesuaikan`).
     */
    public const JUDUL_UNDUHAN = 'Denah venue Seri 2';

    public const KETERANGAN_UNDUHAN = 'Denah Supersoccer Arena, Kudus, untuk hari lomba 9–12 Desember 2026.';

    /**
     * Folder unggahan denah pengganti.
     */
    public const FOLDER = 'halaman-depan';

    /**
     * Sisi terpanjang denah unggahan (cukup tajam untuk diperbesar).
     */
    public const SISI = 2400;

    /**
     * Batas ukuran berkas unggahan.
     */
    public const BATAS = 5 * 1024 * 1024;

    /**
     * Denah yang tampil, atau `null`.
     *
     * @return array{alamat: string, lebar: int, tinggi: int, unggahan: bool}|null
     */
    public static function gambar(): ?array
    {
        $unggahan = new Unggahan();
        $jalur    = (string) setting('Denah.gambar');

        if ($jalur !== '' && $unggahan->ada($jalur)) {
            $ukuran = @getimagesize((string) $unggahan->jalurPenuh($jalur));

            return ['alamat' => base_url($jalur), 'lebar' => (int) ($ukuran[0] ?? 0), 'tinggi' => (int) ($ukuran[1] ?? 0), 'unggahan' => true];
        }

        $penuh = FCPATH . 'aset/' . self::BAWAAN;

        if (! is_file($penuh)) {
            return null;
        }

        $ukuran = @getimagesize($penuh);

        return ['alamat' => aset(self::BAWAAN), 'lebar' => (int) ($ukuran[0] ?? 0), 'tinggi' => (int) ($ukuran[1] ?? 0), 'unggahan' => false];
    }
}
