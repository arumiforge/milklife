<?php

namespace App\Libraries;

/**
 * Kelas Tailwind tombol, satu sumber (K247 butir 1, F14-09).
 *
 * Dipakai `komponen('tombol')` dan konstanta tombol wizard di
 * `Pendaftaran\KelasTampilan`, jadi tombol buatan tangan dan tombol komponen
 * tampil sama. Tombol utama memakai kelas sapuan kuas `tombol-utama-berart`
 * (F10-05, `masukan.css`). Semua ukuran paling sedikit 44 piksel tingginya.
 * Kembaran untuk tombol buatan JS wizard ada di `W.KELAS`
 * (`public/aset/js/pendaftaran/dasar.js`).
 */
final class KelasTombol
{
    /** Kelas dasar semua tombol. */
    public const DASAR = 'inline-flex items-center justify-center gap-2 rounded-lg text-center font-semibold transition-colors focus:outline-none focus:ring-4';

    public const UTAMA = 'tombol-utama-berart focus:ring-primary-300';

    public const ORANYE = 'tombol-utama-berart tombol-berart-oranye focus:ring-oranye-300';

    public const KEDUA = 'border border-gray-300 bg-white text-gray-900 hover:bg-gray-50 hover:text-primary-700 focus:ring-gray-100';

    /** Merah penuh: tindakan final (misalnya tombol Hapus di jendela konfirmasi). */
    public const BAHAYA = 'bg-red-700 text-white hover:bg-red-800 focus:ring-red-300';

    /** Garis merah, teks merah, latar putih: menghapus satu baris. */
    public const BAHAYA_GARIS = 'border border-red-600 bg-white text-red-700 hover:bg-red-50 hover:text-red-800 focus:ring-red-200';

    public const HANTU = 'text-primary-700 hover:bg-primary-100 focus:ring-primary-100';

    public const KECIL = 'min-h-11 px-3 py-1.5 text-sm';

    public const SEDANG = 'min-h-11 px-5 py-2.5 text-sm';

    public const BESAR = 'min-h-12 px-6 py-3 text-base';

    /** @var array<string, string> varian `komponen('tombol')` → kelas */
    public const VARIAN = [
        'utama'        => self::UTAMA,
        'oranye'       => self::ORANYE,
        'kedua'        => self::KEDUA,
        'bahaya'       => self::BAHAYA,
        'bahaya-garis' => self::BAHAYA_GARIS,
        'hantu'        => self::HANTU,
    ];

    /** @var array<string, string> ukuran `komponen('tombol')` → kelas */
    public const UKURAN = [
        'kecil'  => self::KECIL,
        'sedang' => self::SEDANG,
        'besar'  => self::BESAR,
    ];
}
