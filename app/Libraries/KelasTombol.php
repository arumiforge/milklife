<?php

namespace App\Libraries;

/**
 * Kelas Tailwind tombol, satu sumber (K247 butir 1, F14-09).
 *
 * Dipakai `komponen('tombol')` dan konstanta tombol wizard di
 * `Pendaftaran\KelasTampilan`, jadi tombol buatan tangan dan tombol komponen
 * tampil sama. Semua tombol bersudut 10 piksel dan paling sedikit 44 piksel
 * tingginya (K300 butir 1, K247). Varian utama dan oranye berlatar penuh dari
 * kelas `tombol-utama-berart` (`masukan.css`): biru tua, atau oranye-600 untuk
 * teks putih (K237 butir 5). Sapuan kuas G10-11 hanya ditambah lewat `KUAS`
 * (`'gaya' => 'kuas'` di `komponen('tombol')`), dan hanya dipakai tombol
 * pembuka halaman depan (`beranda/_kepala.php`).
 * Kembaran untuk tombol buatan JS wizard ada di `W.KELAS`
 * (`public/aset/js/pendaftaran/dasar.js`).
 *
 * Panel admin (K305 butir 5, F15-38) memakai varian panel: sudut 8 px, tinggi
 * 44 px di ponsel dan 36 px mulai `lg`, ikon 16 px berjarak 8 px; utama biru
 * tua padat, kedua putih bergaris `gray-200`, hantu tanpa garis, bahaya-garis
 * putih bergaris merah muda berteks merah, bahaya merah padat. Komponen
 * memilihnya sendiri bila halaman yang dibuka ada di bawah `admin/`
 * (`panel()`), atau lewat `'panel' => true|false`.
 */
final class KelasTombol
{
    /** Kelas dasar semua tombol. */
    public const DASAR = 'inline-flex items-center justify-center gap-2 rounded-[10px] text-center font-semibold transition-colors focus:outline-none focus:ring-4';

    public const UTAMA = 'tombol-utama-berart focus:ring-primary-300';

    public const ORANYE = 'tombol-utama-berart tombol-berart-oranye focus:ring-oranye-300';

    public const KEDUA = 'border border-gray-300 bg-white text-gray-900 hover:bg-gray-50 hover:text-primary-700 focus:ring-gray-100';

    /** Merah penuh: tindakan final (misalnya tombol Hapus di jendela konfirmasi). */
    public const BAHAYA = 'bg-red-700 text-white hover:bg-red-800 focus:ring-red-300';

    /** Garis merah, teks merah, latar putih: menghapus satu baris. */
    public const BAHAYA_GARIS = 'border border-red-600 bg-white text-red-700 hover:bg-red-50 hover:text-red-800 focus:ring-red-200';

    /** Tanpa garis; latar abu-abu muda saat ditunjuk. */
    public const HANTU = 'text-primary-700 hover:bg-gray-100 focus:ring-gray-100';

    /**
     * Sapuan kuas G10-11 di belakang varian utama atau oranye (K300 butir 1):
     * hanya tombol pembuka halaman depan. Tanpa gambar kuas tombol tetap
     * berlatar penuh, jadi teks putih selalu terbaca (K226).
     */
    public const KUAS = 'tombol-kuas';

    public const KECIL = 'min-h-11 px-3 py-1.5 text-sm';

    public const SEDANG = 'min-h-11 px-5 py-2.5 text-sm';

    public const BESAR = 'min-h-12 px-6 py-3 text-base';

    /**
     * Ringkas (K324 butir 1, F16-08): tombol di dalam sel tabel dan baris
     * daftar. 44 px di layar sentuh, 36 px mulai `lg` bila penunjuknya halus
     * (tetikus); tidak berganti baris.
     */
    public const RINGKAS = 'min-h-11 whitespace-nowrap px-2.5 py-1 text-sm lg:pointer-fine:min-h-9';

    /** Kelas dasar tombol panel admin (K305 butir 5): sudut 8 px, ikon 16 px. */
    public const DASAR_PANEL = 'inline-flex items-center justify-center gap-2 rounded-lg text-center font-semibold transition-colors focus:outline-none focus:ring-4';

    /** @var array<string, string> varian panel admin → kelas (K305 butir 5) */
    public const VARIAN_PANEL = [
        'utama'        => 'bg-primary-900 text-white hover:bg-primary-800 focus:ring-primary-300',
        'oranye'       => 'bg-primary-900 text-white hover:bg-primary-800 focus:ring-primary-300',
        'kedua'        => 'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50 focus:ring-gray-100',
        'bahaya'       => 'bg-red-700 text-white hover:bg-red-800 focus:ring-red-300',
        'bahaya-garis' => 'border border-red-200 bg-white text-red-700 hover:bg-red-50 hover:text-red-800 focus:ring-red-100',
        'hantu'        => 'text-gray-700 hover:bg-gray-100 hover:text-gray-900 focus:ring-gray-100',
    ];

    /**
     * @var array<string, string> ukuran panel admin → kelas: 44 px di ponsel, 36 px (kecil 32 px) mulai `lg`;
     *                            `ringkas` untuk sel tabel dan baris daftar (K324)
     */
    public const UKURAN_PANEL = [
        'ringkas' => self::RINGKAS,
        'kecil'   => 'min-h-11 px-3 py-1.5 text-sm lg:min-h-8 lg:py-1',
        'sedang'  => 'min-h-11 px-3.5 py-2 text-sm lg:min-h-9 lg:py-1.5',
        'besar'   => 'min-h-12 px-5 py-2.5 text-base lg:min-h-10',
    ];

    /** Ikon tombol panel: 16 px. */
    public const IKON_PANEL = 'size-4 shrink-0';

    /**
     * Apakah halaman yang sedang dibuka bagian panel admin (`admin/…`)?
     * Komponen tombol, lencana, kartu, peringatan, dan tombol unduh memakai
     * gaya panel (K305) bila benar.
     */
    public static function panel(): bool
    {
        try {
            $permintaan = service('request');
        } catch (\Throwable) {
            return false;
        }

        if (! $permintaan instanceof \CodeIgniter\HTTP\IncomingRequest) {
            return false;
        }

        $alamat = $permintaan->getUri();
        $jalur  = trim($alamat instanceof \CodeIgniter\HTTP\SiteURI ? $alamat->getRoutePath() : $alamat->getPath(), '/');

        return $jalur === 'admin' || str_starts_with($jalur, 'admin/');
    }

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
        'ringkas' => self::RINGKAS,
        'kecil'   => self::KECIL,
        'sedang'  => self::SEDANG,
        'besar'   => self::BESAR,
    ];
}
