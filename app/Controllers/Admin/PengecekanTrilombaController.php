<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\PengecekanTrilomba;

/**
 * Pengecekan Trilomba (F17-09): `admin/hasil/trilomba`, tab di Hasil lomba.
 * Satu kartu per nomor gabungan Trilomba dengan daftar langkah yang sudah
 * beres atau perlu tindakan beserta tautannya (`PengecekanTrilomba`).
 * Hanya membaca; tindakan dikerjakan di halaman tujuan tautannya.
 */
class PengecekanTrilombaController extends BaseController
{
    public function index(): string
    {
        return view('admin/hasil/trilomba', [
            'kartu' => (new PengecekanTrilomba())->semua(),
        ]);
    }
}
