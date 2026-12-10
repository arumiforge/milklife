<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\MetodeKlasemen;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\UnduhanRekapJuara;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Rekap juara per kelompok di panel admin (F17-47, K375): `admin/rekap-juara`.
 * Semua nomor yang punya juara di babak Final, termasuk yang belum terbit
 * (diberi tanda). Ubah nama kelompok (`POST admin/rekap-juara/nama`), unduh
 * PDF dan Excel semua kelompok atau satu kelompok (`?kelompok=ku-1-2`).
 */
class RekapJuaraController extends BaseController
{
    public function index(): string
    {
        return view('admin/hasil/rekap_juara', [
            'kelompok' => (new RekapJuara())->data(),
            'galat'    => (array) (session('galat') ?? []),
        ]);
    }

    public function unduh(string $jenis): ResponseInterface
    {
        $semua   = (new RekapJuara())->data();
        $diminta = $this->request->getGet('kelompok');
        $pilihan = RekapJuara::pilih($semua, $diminta) ?? throw PageNotFoundException::forPageNotFound('Kelompok rekap juara tidak ditemukan.');
        $satu    = $diminta === null || $diminta === '' ? null : $pilihan;
        // Semua kelompok: hanya kelompok yang sudah punya juara.
        $unduhan = new UnduhanRekapJuara($satu ?? RekapJuara::berisi($semua), false);

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanRekapJuara::namaBerkas('xlsx', $satu));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanRekapJuara::namaBerkas('pdf', $satu) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Simpan nama kelompok. Kosong = kembali ke nama kelompok umurnya.
     */
    public function simpanNama(): RedirectResponse
    {
        $isian   = $this->request->getPost('nama');
        $periksa = RekapJuara::periksaNama(is_array($isian) ? $isian : [], MetodeKlasemen::susunan(), RekapJuara::namaTersimpan());

        if ($periksa['galat'] !== []) {
            return redirect()->to('admin/rekap-juara')->withInput()->with('galat', $periksa['galat'])
                ->with('pesan_galat', 'Nama belum disimpan. ' . implode(' ', $periksa['galat']));
        }

        RekapJuara::simpanNama($periksa['nama']);

        return redirect()->to('admin/rekap-juara')->with('pesan_sukses', $periksa['berubah'] === []
            ? 'Tidak ada nama yang berubah.'
            : 'Nama rekap juara disimpan: ' . implode(', ', $periksa['berubah']) . '.');
    }
}
