<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\HariLomba\BukuAcara;
use App\Libraries\HariLomba\PilihanBukuAcara;
use App\Libraries\Hasil\BukuLomba;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Unduhan Buku Acara, jadwal cetak, dan lembar acara (F15-18, K277, K283,
 * K294), admin saja. Semua A4 atau F4 (`?kertas=`, K278) dan semua hari atau
 * satu hari (`?hari=2026-12-09`).
 *
 * - `buku`: Buku Acara (sampul, jadwal dengan Hal., daftar start tiap
 *   acara). Buku 170-an halaman dibuat langsung di permintaan ini (sekitar
 *   15–25 detik, dua lintasan), batas waktunya diperpanjang; panitia bisa
 *   mengunduh per hari bila perlu lebih cepat.
 * - `jadwal`: jadwal cetak bergaya buku dengan UPP dan ISHOMA, tanpa Hal.
 * - `lembar`: halaman acara satu babak (atau komponen Trilombanya) setelah
 *   dibagi, sama dengan halaman di buku.
 * - `index` dan `unduh`: menu Buku Acara (F17-36, K362), seperti Buku Lomba.
 *   Halaman `admin/buku-acara` menampilkan tiap hari dengan jumlah acara dan
 *   yang sudah dibagi, lalu formulir pilih hari, kertas, dan pilihan ramping
 *   (`PilihanBukuAcara`). Unduhan
 *   `admin/buku-acara/unduh?hari[]=…&kertas=&selesai=lewati&lewati=belum&paraf=tanpa&catatan=tanpa&susulan=tanpa`;
 *   isian salah dikembalikan ke halaman menu dengan pesan.
 */
class BukuAcaraController extends BaseController
{
    /**
     * Batas waktu pembuatan Buku Acara (detik).
     */
    public const BATAS_WAKTU = 300;

    private const ALAMAT = 'admin/buku-acara';

    public function index(): string
    {
        $buku   = new BukuAcara();
        $hari   = $buku->hari();
        $acara  = $hari === [] ? [] : $buku->data()['acara'];
        $jumlah = [];
        $perHari = [];

        foreach ($acara as $a) {
            $jumlah[$a['tanggal']]['semua'] = ($jumlah[$a['tanggal']]['semua'] ?? 0) + 1;
            $jumlah[$a['tanggal']]['dibagi'] = ($jumlah[$a['tanggal']]['dibagi'] ?? 0) + ($a['dibagi'] ? 1 : 0);
            $jumlah[$a['tanggal']]['selesai'] = ($jumlah[$a['tanggal']]['selesai'] ?? 0) + ($a['ada_hasil'] ? 1 : 0);
            $perHari[$a['tanggal']][] = $a;
        }

        // Hitungan dicetak per pilihan Lewati dan centang bawaan hari (K390 butir 3, K398 butir 1).
        foreach ($hari as $h) {
            $jumlah[$h]['cetak']   = PilihanBukuAcara::jumlahCetak($perHari[$h] ?? []);
            $jumlah[$h]['centang'] = PilihanBukuAcara::centangBawaan($perHari[$h] ?? []);
        }

        return view('admin/buku_acara/index', ['hari' => $hari, 'jumlah' => $jumlah]);
    }

    public function unduh(): RedirectResponse|ResponseInterface
    {
        $buku = new BukuAcara();
        $hari = BukuLomba::pilihHari($this->request->getGet('hari'), $buku->hari());

        if ($hari === null || $hari === []) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', $hari === null ? 'Hari yang dipilih tidak ada di jadwal. Muat ulang halaman lalu pilih lagi.' : 'Pilih minimal satu hari.');
        }

        $pilihan = PilihanBukuAcara::dariPermintaan();
        $data    = $buku->data($hari);

        if ($pilihan->saring($data['acara']) === []) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', $data['acara'] === [] ? 'Belum ada acara di hari yang dipilih.' : 'Tidak ada acara yang bisa dicetak di hari yang dipilih: semua acara belum dibagi atau sudah ada hasilnya. Hapus centang Lewati bila tetap ingin mencetaknya.');
        }

        perpanjang_batas_waktu(self::BATAS_WAKTU);

        return $this->kirim(BukuAcara::pdf($data, KertasPdf::dariPermintaan(), null, $pilihan)['pdf'], BukuAcara::namaBerkas($hari, $pilihan));
    }

    public function buku(): ResponseInterface
    {
        $hari = $this->hari();
        $data = (new BukuAcara())->data($hari);
        $this->pastikanAda($data['hari'], $hari);
        perpanjang_batas_waktu(self::BATAS_WAKTU);

        return $this->kirim(BukuAcara::pdf($data, KertasPdf::dariPermintaan())['pdf'], BukuAcara::namaBerkas($hari));
    }

    public function jadwal(): ResponseInterface
    {
        $hari = $this->hari();
        $data = (new BukuAcara())->data($hari);
        $this->pastikanAda($data['hari'], $hari);

        return $this->kirim(BukuAcara::pdfJadwal($data['hari'], KertasPdf::dariPermintaan()), BukuAcara::namaBerkasJadwal($hari));
    }

    public function lembar(int $babakId): ResponseInterface
    {
        $acara = (new BukuAcara())->acaraBabak($babakId);

        if ($acara === []) {
            throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        }

        return $this->kirim(BukuAcara::pdfLembar($acara, KertasPdf::dariPermintaan()), BukuAcara::namaBerkasLembar($acara, $babakId));
    }

    /**
     * Hari pilihan `?hari=` (Y-m-d), atau `null` untuk semua hari.
     */
    private function hari(): ?string
    {
        $hari = $this->request->getGet('hari');

        if ($hari === null || $hari === '') {
            return null;
        }

        if (! is_string($hari) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hari) !== 1) {
            throw PageNotFoundException::forPageNotFound('Hari tidak dikenal.');
        }

        return $hari;
    }

    /**
     * @param list<array<string, mixed>> $hari
     */
    private function pastikanAda(array $hari, ?string $tanggal): void
    {
        if ($hari === []) {
            throw PageNotFoundException::forPageNotFound($tanggal === null ? 'Belum ada jadwal.' : 'Belum ada jadwal di tanggal ini.');
        }
    }

    private function kirim(string $isi, string $nama): ResponseInterface
    {
        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($isi);
    }
}
