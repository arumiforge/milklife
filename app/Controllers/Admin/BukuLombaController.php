<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\BukuLomba;
use App\Libraries\KertasPdf;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Buku Lomba (F17-32, K358), hanya panel admin: hasil lomba per hari dalam
 * satu PDF, satu hari atau beberapa hari sekaligus. Halaman `admin/buku-lomba`
 * menampilkan tiap hari dengan jumlah nomor berhasil dan peringatan babak
 * yang belum siap (belum ada hasil, belum terbit, prestasi atau peringkat
 * belum lengkap), lalu formulir pilih hari, kertas, dan isi PDF. Unduhan
 * `admin/buku-lomba/pdf?hari[]=…&kertas=&isi=terbaik`. Isi dan bentuk PDF di
 * `App\Libraries\Hasil\BukuLomba`.
 */
class BukuLombaController extends BaseController
{
    private const ALAMAT = 'admin/buku-lomba';

    public function index(): string
    {
        $buku = new BukuLomba();
        $hari = $buku->hari();
        $data = $hari === [] ? null : $buku->data($hari);
        $isi  = [];

        foreach ($data['event'] ?? [] as $e) {
            if ($e['babak'] !== []) {
                $isi[$e['hari']] = ($isi[$e['hari']] ?? 0) + 1;
            }
        }

        return view('admin/buku_lomba/index', [
            'hari'       => $hari,
            'jumlahIsi'  => $isi,
            'peringatan' => $data['peringatan'] ?? [],
        ]);
    }

    public function pdf(): RedirectResponse|ResponseInterface
    {
        $buku = new BukuLomba();
        $hari = BukuLomba::pilihHari($this->request->getGet('hari'), $buku->hari());

        if ($hari === null || $hari === []) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', $hari === null ? 'Hari yang dipilih tidak ada di jadwal. Muat ulang halaman lalu pilih lagi.' : 'Pilih minimal satu hari.');
        }

        // Hanya hasil terbaik, tanpa seri percobaan (F17-31, K357).
        $terbaik = BukuHasil::pilihTerbaik($this->request->getGet('isi'));
        $data    = $buku->data($hari, $terbaik);

        if (array_filter($data['event'], static fn (array $e): bool => $e['babak'] !== []) === []) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Belum ada hasil di hari yang dipilih.');
        }

        perpanjang_batas_waktu(HasilController::BATAS_WAKTU_BUKU);

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . BukuLomba::namaBerkas($hari, $terbaik) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(BukuLomba::pdfTersimpan($data, KertasPdf::dariPermintaan(), $terbaik));
    }
}
