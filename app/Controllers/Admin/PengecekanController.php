<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\DataKelengkapan;
use App\Libraries\Hasil\PengecekanTrilomba;

/**
 * Pengecekan (K102): keadaan pendaftaran, daftar centang kelengkapan
 * pengaturan (rancangan 6.1), gambar kepala halaman depan, dan ringkasan
 * Pengecekan Trilomba (F17-09). Sebelumnya bagian dasbor; dipindah supaya
 * dasbor berisi ringkasan data dan grafik.
 */
class PengecekanController extends BaseController
{
    public function index(): string
    {
        $data        = new DataKelengkapan();
        $kelengkapan = $data->kelengkapan();
        $pendaftaran = $data->bukaTutup();

        $mulai        = BukaTutupPendaftaran::bacaWaktu(setting('Pendaftaran.mulai'));
        $akhir        = BukaTutupPendaftaran::bacaWaktu(setting('Pendaftaran.akhir'));
        $manualSampai = BukaTutupPendaftaran::bacaWaktu(setting('Pendaftaran.buka_manual_sampai'));

        return view('admin/pengecekan', [
            'butir'         => $kelengkapan->butir(),
            'jumlahLengkap' => $kelengkapan->jumlahLengkap(),
            'semuaLengkap'  => $kelengkapan->lengkap(),
            'keadaan'       => $pendaftaran->keadaan(),
            'labelKeadaan'  => $pendaftaran->label(),
            'kalimat'       => $pendaftaran->kalimat(),
            'lewatManual'   => $pendaftaran->lewatManual(),
            'jadwal'        => $mulai !== null && $akhir !== null
                ? tanggal_id($mulai, true) . ' sampai ' . tanggal_id($akhir, true)
                : '',
            'bukaManual' => (bool) setting('Pendaftaran.buka_manual')
                ? ($manualSampai !== null ? 'Menyala sampai ' . tanggal_id($manualSampai, true) : 'Menyala, tetapi batas waktunya belum diisi')
                : 'Tidak dipakai',
            'gambarKepala' => (string) setting('HalamanDepan.gambar_kepala'),
            // Ringkasan Pengecekan Trilomba (F17-09); kartu hanya bila ada nomor gabungan.
            'trilomba' => PengecekanTrilomba::ringkas((new PengecekanTrilomba())->semua()),
        ]);
    }
}
