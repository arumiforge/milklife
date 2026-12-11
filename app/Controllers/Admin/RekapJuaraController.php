<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\MetodeKlasemen;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\RekapJuaraUmum;
use App\Libraries\Hasil\RekapMedaliSekolah;
use App\Libraries\Hasil\UnduhanRekapJuara;
use App\Libraries\Hasil\UnduhanRekapJuaraUmum;
use App\Libraries\Hasil\UnduhanRekapMedaliSekolah;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Rekap juara per kelompok di panel admin (F17-47, K375): `admin/rekap-juara`.
 * Semua nomor yang punya juara di babak Final, termasuk yang belum terbit
 * (diberi tanda). Ubah nama kelompok (`POST admin/rekap-juara/nama`), unduh
 * PDF dan Excel semua kelompok atau satu kelompok (`?kelompok=ku-1-2`).
 *
 * Tab **Per sekolah** (F17-56, K385): `admin/rekap-juara/sekolah`, perolehan
 * medali semua sekolah per kelompok urut klasemen, isi lengkap atau
 * `?isi=ringkasan`, unduh PDF dan Excel (`admin/rekap-juara/sekolah/pdf`).
 *
 * Tab **Juara umum** (K405): `admin/rekap-juara/juara-umum`, tiga sekolah
 * teratas tiap klasemen, unduh PDF dan Excel semua klasemen atau satu
 * (`admin/rekap-juara/juara-umum/pdf?kelompok=ku-1-2`).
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
     * Tab Per sekolah: perolehan medali tiap sekolah (F17-56, K385).
     */
    public function sekolah(): string
    {
        return view('admin/hasil/rekap_medali_sekolah', [
            'kelompok' => (new RekapMedaliSekolah())->data(),
            'isi'      => RekapMedaliSekolah::isi($this->request->getGet('isi')),
        ]);
    }

    public function unduhSekolah(string $jenis): ResponseInterface
    {
        $semua   = (new RekapMedaliSekolah())->data();
        $diminta = $this->request->getGet('kelompok');
        $pilihan = RekapJuara::pilih($semua, $diminta) ?? throw PageNotFoundException::forPageNotFound('Kelompok rekap medali tidak ditemukan.');
        $satu    = $diminta === null || $diminta === '' ? null : $pilihan;
        $isi     = RekapMedaliSekolah::isi($this->request->getGet('isi'));
        // Semua kelompok: hanya kelompok yang punya sekolah peserta.
        $unduhan = new UnduhanRekapMedaliSekolah($satu ?? RekapMedaliSekolah::berisi($semua), $isi);

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanRekapMedaliSekolah::namaBerkas('xlsx', $satu, $isi));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanRekapMedaliSekolah::namaBerkas('pdf', $satu, $isi) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Tab Juara umum: tiga besar tiap klasemen (K405).
     */
    public function juaraUmum(): string
    {
        return view('admin/hasil/rekap_juara_umum', [
            'kelompok' => (new RekapJuaraUmum())->data(),
        ]);
    }

    public function unduhJuaraUmum(string $jenis): ResponseInterface
    {
        $semua   = (new RekapJuaraUmum())->data();
        $diminta = $this->request->getGet('kelompok');
        $pilihan = RekapJuara::pilih($semua, $diminta) ?? throw PageNotFoundException::forPageNotFound('Klasemen rekap juara umum tidak ditemukan.');
        $satu    = $diminta === null || $diminta === '' ? null : $pilihan;
        // Semua klasemen: hanya klasemen yang sudah punya juara.
        $unduhan = new UnduhanRekapJuaraUmum($satu ?? RekapJuaraUmum::berisi($semua));

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanRekapJuaraUmum::namaBerkas('xlsx', $satu));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanRekapJuaraUmum::namaBerkas('pdf', $satu) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Simpan nama kelompok. Kosong = kembali ke nama kelompok umurnya.
     */
    public function simpanNama(): RedirectResponse
    {
        $isian   = $this->request->getPost('nama');
        $periksa = RekapJuara::periksaNama(is_array($isian) ? $isian : [], MetodeKlasemen::susunanRekap(), RekapJuara::namaTersimpan());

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
