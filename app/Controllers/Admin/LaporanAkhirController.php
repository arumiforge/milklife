<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Controllers\RingkasanController;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\LaporanAkhirPdf;
use App\Libraries\Panel\RingkasanSeri;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Laporan akhir panitia (F15-02, K260 butir 3), hanya akun admin (akun juri
 * dan wasit ditolak `AdminFilter`). Halaman `admin/laporan-akhir` berisi
 * tombol unduh, sakelar halaman ringkasan publik, dan pratinjau yang
 * digambar `aset/js/analitik.js` dari `admin/laporan-akhir/data` (bentuk
 * satu bagian Analitik). Data dari `RingkasanSeri::laporan()`.
 *
 * - `pdf`: ringkasan dan grafik, logo acara, A4 atau F4 (`?kertas=`).
 * - `excel`: satu lembar per tabel (sekolah, atlet per KU, kehadiran, juara
 *   per nomor, klasemen, …), atau satu tabel dengan `?tabel=<kunci>`.
 * - `tampil` (POST): sakelar `Ringkasan.tampil` halaman `/ringkasan`.
 */
class LaporanAkhirController extends BaseController
{
    public const ALAMAT = 'admin/laporan-akhir';

    public function index(): string
    {
        return view('admin/laporan_akhir/index', [
            'tampil'    => RingkasanController::tampil(),
            'adaTerbit' => (new HasilLomba())->adaTerbit(),
        ]);
    }

    public function data(): ResponseInterface
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON((new RingkasanSeri())->laporan($this->request->getGet('segar') === '1'));
    }

    public function pdf(): ResponseInterface
    {
        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . LaporanAkhirPdf::namaBerkas() . '"')
            ->setBody((new LaporanAkhirPdf((new RingkasanSeri())->laporan(true)))->pdf(KertasPdf::dariPermintaan()));
    }

    public function excel(): DownloadResponse
    {
        $data  = (new RingkasanSeri())->laporan($this->request->getGet('tabel') === null);
        $kunci = $this->request->getGet('tabel');
        $tabel = is_string($kunci) && $kunci !== '' ? array_intersect_key($data['tabel'], [$kunci => true]) : $data['tabel'];

        if ($tabel === []) {
            throw PageNotFoundException::forPageNotFound('Tabel laporan akhir tidak ditemukan.');
        }

        $excel = null;
        $nama  = [];

        foreach ($tabel as $t) {
            $lembar = (new EksporExcel(AnalitikController::judulLembar($t['judul'], $nama), $t['kolom']))->tambahBaris($t['baris']);

            if ($t['jumlah'] !== null) {
                $lembar->tambahBaris([$t['jumlah']]);
            }

            $excel = $excel === null ? $lembar : $excel->tambahLembar($lembar);
        }

        $judul = count($tabel) === 1 ? str_replace(' ', '_', ucwords((string) reset($tabel)['judul'])) : 'Laporan_Akhir';

        return $excel->unduh($judul . '_' . date('Ymd_His'));
    }

    public function tampil(): RedirectResponse
    {
        // Kotak centang: isian tersembunyi `0` dikirim lebih dulu (komponen sakelar).
        $tampil = $this->request->getPost('tampil_ringkasan') === '1';

        setting('Ringkasan.tampil', $tampil);
        cache()->delete('ringkasan_publik');

        return redirect()->to(self::ALAMAT . '#sakelar-ringkasan')
            ->with('pesan_sukses', $tampil ? 'Halaman Ringkasan sekarang tampil untuk umum.' : 'Halaman Ringkasan disembunyikan.');
    }
}
