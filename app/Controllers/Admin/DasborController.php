<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\DataKelengkapan;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RingkasanDasbor;
use App\Libraries\Panel\TahapBerikutnya;
use App\Models\UsulanNamaSekolahModel;

/**
 * Dasbor panel admin (K102): kartu ringkasan data (`Rekap::ringkasan()` dan
 * `RingkasanDasbor::angka()`), grafik (`RingkasanDasbor::grafik()`), dan
 * keadaan kosong pendaftaran. Keadaan pendaftaran, kelengkapan pengaturan,
 * dan gambar kepala ada di Pengecekan (`PengecekanController`); dasbor hanya
 * menampilkan lencana keadaan dan peringatan bila pengaturan belum lengkap.
 *
 * F12-07 (K203): kartu atlet unik per kelompok umur (`Rekap::ringkasanAtlet()`,
 * semua dan Lunas), angka persiapan lomba (`RingkasanDasbor::persiapan()`),
 * dan kartu Tahap berikutnya (`TahapBerikutnya`) selama pendaftaran tutup.
 */
class DasborController extends BaseController
{
    public function index(): string
    {
        $data        = new DataKelengkapan();
        $kelengkapan = $data->kelengkapan();
        $pendaftaran = $data->bukaTutup();
        $ringkasan   = new RingkasanDasbor();
        $rekap       = new Rekap();
        $tambahan    = $ringkasan->angka();
        $persiapan   = $ringkasan->persiapan();
        $keadaan     = $pendaftaran->keadaan();

        return view('admin/dasbor', [
            'angka'         => $rekap->ringkasan(),
            'tambahan'      => $tambahan,
            'persiapan'     => $persiapan,
            'atletUnik'     => $rekap->ringkasanAtlet(),
            'atletLunas'    => $rekap->ringkasanAtlet('lunas'),
            'langkah'       => $keadaan === BukaTutupPendaftaran::DITUTUP ? (new TahapBerikutnya())->langkah($persiapan, $tambahan['bukti_baru']) : [],
            'grafik'        => $ringkasan->grafik(),
            'keadaan'       => $keadaan,
            'labelKeadaan'  => $pendaftaran->label(),
            'kalimat'       => $pendaftaran->kalimat(),
            'semuaLengkap'  => $kelengkapan->lengkap(),
            'jumlahLengkap' => $kelengkapan->jumlahLengkap(),
            'jumlahButir'   => count($kelengkapan->butir()),
            'usulanNama'    => model(UsulanNamaSekolahModel::class)->jumlahMenunggu(),
        ]);
    }
}
