<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Denah venue di halaman Jadwal publik (F13-04, K222), diganti di
 * Pengaturan > Halaman depan > Halaman Jadwal pertandingan.
 *
 * Nilai di sini hanya nilai awal; baca dan tulis lewat `setting('Denah.<kunci>')`,
 * atau lewat `App\Libraries\Hasil\DenahVenue`.
 */
class Denah extends BaseConfig
{
    /**
     * Gambar denah unggahan admin, jalur relatif `unggahan/halaman-depan/….webp`;
     * kosong = denah bawaan `public/aset/gambar/jadwal/denah-venue-seri-2.webp`
     * (salinan utuh `sumber/denah/denah-venue-seri-2.webp`).
     */
    public string $gambar = '';

    /**
     * Penanda: denah bawaan sudah ditambahkan ke Unduhan oleh `data:sesuaikan`
     * (sekali saja, supaya tidak muncul lagi setelah dihapus admin).
     */
    public bool $unduhan_dipasang = false;
}
