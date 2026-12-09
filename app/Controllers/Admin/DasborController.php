<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\DataKelengkapan;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RingkasanDasbor;
use App\Libraries\Panel\TahapBerikutnya;
use App\Models\LangkahDasborModel;
use App\Models\UsulanNamaSekolahModel;
use CodeIgniter\HTTP\RedirectResponse;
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
 *
 * F16-07 (K323): langkah Tahap berikutnya dibaca dari `langkah_dasbor`
 * (`LangkahDasborModel`, diatur di Pengaturan > Tahap dasbor). Kartunya
 * tampil setelah pendaftaran ditutup, atau lebih awal bila admin sudah
 * mengisi langkah sendiri (`TahapBerikutnya::tampil()`). Tombol Tandai
 * selesai / Batalkan per langkah dikirim ke `langkah()`.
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
        $baris       = model(LangkahDasborModel::class)->semua();
        $tampilTahap = TahapBerikutnya::tampil($ditutup, $baris);

        return view('admin/dasbor', [
            'angka'         => $rekap->ringkasan(),
            'tambahan'      => $tambahan,
            'persiapan'     => $persiapan,
            'atletUnik'     => $rekap->ringkasanAtlet(),
            'atletLunas'    => $rekap->ringkasanAtlet('lunas'),
            'langkah'       => $tampilTahap ? (new TahapBerikutnya())->langkah($baris, $persiapan, $tambahan['bukti_baru']) : [],
            // Trilomba gabungan ikut hari komponen terakhirnya, sama dengan Hasil lomba (F17-21, F17-30).
            'hariIni'       => $ditutup ? self::hariIni((new JadwalPertandingan())->semua(true), $tanggal) : null,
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
     * Tombol di kartu Tahap berikutnya: `POST admin/dasbor/langkah/<id>/selesai`
     * (Tandai selesai) atau `…/batal` (Batalkan), lalu kembali ke kartunya.
     * Aturan keadaan barunya di `TahapBerikutnya::keadaanSetelah()`.
     */
    public function langkah(int $id, string $aksi): RedirectResponse
    {
        $model  = model(LangkahDasborModel::class);
        $baris  = $model->find($id);
        $tujuan = 'admin/dasbor#tahap-berikutnya';

        if (! is_array($baris)) {
            return redirect()->to($tujuan)->with('pesan_galat', 'Langkah itu tidak ditemukan, mungkin sudah dihapus. Muat ulang dasbor lalu coba lagi.');
        }

        $ringkasan = new RingkasanDasbor();
        $butir     = (new TahapBerikutnya())->langkah([$baris], $ringkasan->persiapan(), $ringkasan->angka()['bukti_baru'])[0];
        $keadaan   = TahapBerikutnya::keadaanSetelah($aksi, $butir['otomatis_selesai']);
        $judul     = '"' . $butir['judul'] . '"';

        $model->update($id, ['keadaan' => $keadaan]);

        return redirect()->to($tujuan)->with('pesan_sukses', $aksi === 'selesai'
            ? 'Langkah ' . $judul . ' ditandai selesai.'
            : 'Tanda selesai langkah ' . $judul . ' dibatalkan.');
    }

    /**
     * Babak satu tanggal menurut keadaan hasilnya (murni, F15-35), sama
     * dengan keadaan saringan Hasil lomba (`HasilController::KEADAAN_NOMOR`):
     * `terbit` (hasil nomornya terbit), `diisi` (ada baris hasil terisi,
     * belum terbit), atau `belum`.
     *
     * `tanpa_peringkat` (F17-30, K355): babak hari itu yang punya baris
     * berprestasi tanpa peringkat (kunci `tanpa_peringkat` di
     * `JadwalPertandingan::semua()`), terbit atau belum, urut jadwal.
     *
     * @param list<array<string, mixed>> $babak `JadwalPertandingan::semua()`
     *
     * @return array{tanggal: string, babak: int, belum: int, diisi: int, terbit: int, tanpa_peringkat: list<array{id: int, nomor: string, babak: string, jam: string|null, baris: int}>}
     */
    public static function hariIni(array $babak, string $tanggal): array
    {
        $jumlah = ['tanggal' => $tanggal, 'babak' => 0, 'belum' => 0, 'diisi' => 0, 'terbit' => 0, 'tanpa_peringkat' => []];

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

            if ((int) ($b['tanpa_peringkat'] ?? 0) > 0) {
                $jumlah['tanpa_peringkat'][] = [
                    'id'    => (int) $b['id'],
                    'nomor' => trim((string) ($b['nomor_lengkap'] ?? '') . ' ' . (string) ($b['kelompok_umur'] ?? '')),
                    'babak' => (string) ($b['babak'] ?? ''),
                    'jam'   => isset($b['jam']) ? (string) $b['jam'] : null,
                    'baris' => (int) $b['tanpa_peringkat'],
                ];
            }
        }

        return $jumlah;
    }
}
