<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\DataKelengkapan;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RingkasanDasbor;
use App\Libraries\Panel\TahapBerikutnya;
use App\Models\UsulanNamaSekolahModel;
use CodeIgniter\I18n\Time;

/**
 * Dasbor panel admin (K102): kartu ringkasan data (`Rekap::ringkasan()` dan
 * `RingkasanDasbor::angka()`) dan keadaan kosong pendaftaran. Grafik ada di
 * halaman Analitik (F13-13, `AnalitikController`); dasbor menautkannya. Keadaan pendaftaran, kelengkapan pengaturan,
 * dan gambar kepala ada di Pengecekan (`PengecekanController`); dasbor hanya
 * menampilkan lencana keadaan dan peringatan bila pengaturan belum lengkap.
 *
 * F12-07 (K203): kartu atlet unik per kelompok umur (`Rekap::ringkasanAtlet()`,
 * semua dan Lunas), angka persiapan lomba (`RingkasanDasbor::persiapan()`),
 * dan kartu Tahap berikutnya (`TahapBerikutnya`) selama pendaftaran tutup.
 *
 * F15-35 (K304 butir 4): setelah pendaftaran ditutup, Tahap berikutnya dan
 * Persiapan lomba naik ke atas, disusul kartu Hari ini (`hariIni()`: babak
 * hari ini menurut keadaan hasilnya, bertautan ke Hasil lomba tersaring
 * `admin/hasil?hari=&keadaan=` dari F15-34); kartu pendaftaran dan uang di
 * bawah. Selama pendaftaran belum tutup susunannya tetap.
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
        $ditutup     = $keadaan === BukaTutupPendaftaran::DITUTUP;
        $tanggal     = Time::now()->format('Y-m-d');

        return view('admin/dasbor', [
            'angka'         => $rekap->ringkasan(),
            'tambahan'      => $tambahan,
            'persiapan'     => $persiapan,
            'atletUnik'     => $rekap->ringkasanAtlet(),
            'atletLunas'    => $rekap->ringkasanAtlet('lunas'),
            'langkah'       => $ditutup ? (new TahapBerikutnya())->langkah($persiapan, $tambahan['bukti_baru']) : [],
            'hariIni'       => $ditutup ? self::hariIni((new JadwalPertandingan())->semua(), $tanggal) : null,
            'keadaan'       => $keadaan,
            'labelKeadaan'  => $pendaftaran->label(),
            'kalimat'       => $pendaftaran->kalimat(),
            'semuaLengkap'  => $kelengkapan->lengkap(),
            'jumlahLengkap' => $kelengkapan->jumlahLengkap(),
            'jumlahButir'   => count($kelengkapan->butir()),
            'usulanNama'    => model(UsulanNamaSekolahModel::class)->jumlahMenunggu(),
        ]);
    }

    /**
     * Babak satu tanggal menurut keadaan hasilnya (murni, F15-35), sama
     * dengan keadaan saringan Hasil lomba (`HasilController::KEADAAN_NOMOR`):
     * `terbit` (hasil nomornya terbit), `diisi` (ada baris hasil terisi,
     * belum terbit), atau `belum`.
     *
     * @param list<array<string, mixed>> $babak `JadwalPertandingan::semua()`
     *
     * @return array{tanggal: string, babak: int, belum: int, diisi: int, terbit: int}
     */
    public static function hariIni(array $babak, string $tanggal): array
    {
        $jumlah = ['tanggal' => $tanggal, 'babak' => 0, 'belum' => 0, 'diisi' => 0, 'terbit' => 0];

        foreach ($babak as $b) {
            if ($b['tanggal'] !== $tanggal) {
                continue;
            }

            $jumlah['babak']++;
            $jumlah[match (true) {
                (bool) $b['terbit']    => 'terbit',
                (bool) $b['ada_hasil'] => 'diisi',
                default                => 'belum',
            }]++;
        }

        return $jumlah;
    }
}
