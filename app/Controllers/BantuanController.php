<?php

namespace App\Controllers;

use App\Libraries\Bantuan\IsiBantuan;
use App\Libraries\IsiHalamanDepan;

/**
 * Halaman publik Bantuan (`/bantuan`, F9-04): pencarian langsung, kategori
 * tanya-jawab, panduan bergambar langkah pendaftaran, dan tombol WA panitia.
 * Isinya dikelola admin di Pengaturan > Bantuan
 * (`App\Controllers\Admin\Pengaturan\FaqController`).
 */
class BantuanController extends BaseController
{
    public function index(): string
    {
        $isi   = new IsiBantuan();
        $depan = new IsiHalamanDepan();

        return view('bantuan/index', [
            'namaAcara' => $depan->acara()['nama'],
            // Informasi terbaru setelah pendaftaran ditutup (F12-04, K199, K200).
            'bukaTutup' => $depan->bukaTutup(),
            'waPanitia' => $depan->waPanitia(),
            'kategori'  => $isi->kategori(),
            'panduan'   => IsiBantuan::panduan(),
            'kontak'    => IsiBantuan::kontak(),
            'kepala'    => IsiBantuan::gambar(IsiBantuan::FOLDER_KATEGORI . 'kepala-bantuan.webp'),
            'gambarWa'  => IsiBantuan::gambar(IsiBantuan::FOLDER_KATEGORI . 'tanya-panitia.webp'),
        ]);
    }
}
