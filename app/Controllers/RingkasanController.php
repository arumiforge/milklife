<?php

namespace App\Controllers;

use App\Libraries\IsiHalamanDepan;
use App\Libraries\Panel\RingkasanSeri;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Halaman ringkasan seri publik `/ringkasan` (F15-02, K260 butir 3): angka
 * utama (atlet, sekolah, nomor lomba terbit, kehadiran), juara umum, dan
 * tautan ke Hasil, Hasil Lengkap, Klasemen, dan Galeri. Data dari
 * `RingkasanSeri::publik()`: tanpa uang, NISN, atau data pribadi selain nama
 * sekolah juara umum yang sudah tampil di Klasemen; hasil hanya dari nomor
 * yang sudah terbit.
 *
 * Selama sakelar `Ringkasan.tampil` mati (bawaan) halaman menjawab 404 dan
 * butir menunya tidak tampil (`App\Libraries\MenuPublik::bilahAtas()`).
 * Sakelarnya ada di panel, menu Laporan akhir.
 */
class RingkasanController extends BaseController
{
    public static function tampil(): bool
    {
        return (bool) setting('Ringkasan.tampil');
    }

    public function index(): string
    {
        if (! self::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('ringkasan/index', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'data'      => (new RingkasanSeri())->publik(),
            'galeri'    => GaleriController::tampil(),
        ]);
    }
}
