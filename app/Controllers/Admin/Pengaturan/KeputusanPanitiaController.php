<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Pengumuman\JendelaKeputusan;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Jendela "Keputusan resmi panitia" di Pengaturan > Pengumuman (F13-14, K235):
 * `/admin/pengaturan/pengumuman/keputusan`.
 *
 * - `index`, `simpan`: judul, isi (teks biasa, satu paragraf per baris), dan
 *   tulisan tombol. Bawaan dari `InfoPeserta` selama belum disunting.
 * - `bawaan`: kembali ke teks bawaan.
 * - `tampil`: sakelar jendela di halaman depan dan Cek Pendaftaran (bawaan
 *   menyala). Teks tetap di Cek Pendaftaran dan Bantuan tidak ikut sakelar.
 *
 * Setiap perubahan dicatat di Riwayat (`RiwayatAdmin::JENDELA_UBAH`,
 * `RiwayatAdmin::JENDELA_TAMPIL`). Simpan, bawaan, dan sakelar kembali ke
 * pil Jendela untuk pengunjung (`pengumuman?tab=jendela`, F16-09).
 */
class KeputusanPanitiaController extends BaseController
{
    public const ALAMAT = 'admin/pengaturan/pengumuman/keputusan';

    public function index(): string
    {
        $p = JendelaKeputusan::pengaturan();

        return $this->tampilkan(['judul' => $p['judul'], 'isi' => $p['isi'], 'tombol' => $p['tombol']]);
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $teks  = fn (string $kotak): string => is_string($nilai = $this->request->getPost($kotak)) ? $nilai : '';
        $satu  = static fn (string $nilai): string => trim((string) preg_replace('/\s+/u', ' ', $nilai));
        $isian = [
            'judul'  => $satu($teks('judul')),
            'isi'    => implode("\n", JendelaKeputusan::paragraf($teks('isi_teks'))),
            'tombol' => $satu($teks('tombol')),
        ];
        $galat = $this->periksa($isian);

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat);
        }

        $lama = JendelaKeputusan::pengaturan();

        foreach (['judul', 'isi', 'tombol'] as $kunci) {
            setting('KeputusanPanitia.' . $kunci, $isian[$kunci]);
        }

        $berubah = [];

        foreach (['judul' => 'judul', 'isi' => 'isi', 'tombol' => 'tulisan tombol'] as $kunci => $nama) {
            if ($lama[$kunci] !== $isian[$kunci]) {
                $berubah[] = $nama;
            }
        }

        (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::JENDELA_UBAH, $berubah === []
            ? 'Jendela "Keputusan resmi panitia" disimpan tanpa perubahan.'
            : 'Jendela "Keputusan resmi panitia" diubah: ' . implode(', ', $berubah) . '. Judul sekarang "' . $isian['judul'] . '".');

        $pesan = 'Keputusan resmi panitia tersimpan. Teks di Cek Pendaftaran dan Bantuan ikut berubah.';

        if (array_intersect($berubah, ['judul', 'isi']) !== []) {
            $pesan .= ' Pengunjung halaman depan melihat jendelanya lagi.';
        }

        if (! $lama['tampil']) {
            $pesan .= ' Jendelanya masih nonaktif; aktifkan di daftar jendela bila ingin tampil.';
        }

        return redirect()->to(PengumumanController::pil()->alamat('jendela'))->with('pesan_jendela', pesan_jendela('Keputusan resmi panitia disimpan', [], 'sukses', $pesan));
    }

    /**
     * Kembali ke teks bawaan (`JendelaKeputusan::bawaan()`).
     */
    public function bawaan(): RedirectResponse
    {
        foreach (['judul', 'isi', 'tombol'] as $kunci) {
            setting()->forget('KeputusanPanitia.' . $kunci);
        }

        (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::JENDELA_UBAH, 'Jendela "Keputusan resmi panitia" kembali ke teks bawaan.');

        return redirect()->to(PengumumanController::pil()->alamat('jendela'))->with('pesan_jendela', pesan_jendela('Keputusan resmi panitia dikembalikan', [], 'sukses', 'Keputusan resmi panitia kembali ke teks bawaan.'));
    }

    /**
     * Aktifkan atau nonaktifkan jendela.
     */
    public function tampil(): RedirectResponse
    {
        $tampil = $this->request->getPost('tampil') === '1';

        if ($tampil === JendelaKeputusan::aktif()) {
            return redirect()->to(PengumumanController::pil()->alamat('jendela'))->with('pesan_sukses', $tampil ? 'Jendela keputusan panitia sudah aktif.' : 'Jendela keputusan panitia sudah nonaktif.');
        }

        setting('KeputusanPanitia.tampil', $tampil);
        (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::JENDELA_TAMPIL, $tampil
            ? 'Jendela "Keputusan resmi panitia" diaktifkan.'
            : 'Jendela "Keputusan resmi panitia" dinonaktifkan.');

        return redirect()->to(PengumumanController::pil()->alamat('jendela'))->with('pesan_sukses', $tampil
            ? 'Jendela keputusan panitia aktif lagi di halaman depan dan Cek Pendaftaran.'
            : 'Jendela keputusan panitia dinonaktifkan. Teks tetapnya masih tampil di Cek Pendaftaran dan Bantuan.');
    }

    /**
     * @param array{judul: string, isi: string, tombol: string} $isian
     *
     * @return array<string, string>
     */
    private function periksa(array $isian): array
    {
        $galat   = [];
        $panjang = JendelaKeputusan::PANJANG;

        if ($isian['judul'] === '') {
            $galat['judul'] = 'Judul belum diisi. Tulis judul singkat, misalnya "Keputusan resmi panitia".';
        } elseif (mb_strlen($isian['judul']) > $panjang['judul']) {
            $galat['judul'] = 'Judul terlalu panjang. Persingkat menjadi paling banyak ' . $panjang['judul'] . ' huruf.';
        }

        $paragraf = JendelaKeputusan::paragraf($isian['isi']);

        if ($paragraf === []) {
            $galat['isi_teks'] = 'Isi belum diisi. Tulis keputusan panitia, satu paragraf per baris.';
        } elseif (mb_strlen($isian['isi']) > $panjang['isi']) {
            $galat['isi_teks'] = 'Isi terlalu panjang (' . mb_strlen($isian['isi']) . ' huruf). Persingkat menjadi paling banyak ' . $panjang['isi'] . ' huruf.';
        } elseif (count($paragraf) > JendelaKeputusan::PARAGRAF_MAKS) {
            $galat['isi_teks'] = 'Isi terlalu banyak paragraf (' . count($paragraf) . '). Gabungkan menjadi paling banyak ' . JendelaKeputusan::PARAGRAF_MAKS . ' baris.';
        }

        if ($isian['tombol'] === '') {
            $galat['tombol'] = 'Tulisan tombol belum diisi, misalnya "Saya mengerti".';
        } elseif (mb_strlen($isian['tombol']) > $panjang['tombol']) {
            $galat['tombol'] = 'Tulisan tombol terlalu panjang. Persingkat menjadi paling banyak ' . $panjang['tombol'] . ' huruf.';
        }

        return $galat;
    }

    /**
     * @param array{judul: string, isi: string, tombol: string} $isian
     * @param array<string, string>                              $galat
     */
    private function tampilkan(array $isian, array $galat = []): string
    {
        $p = JendelaKeputusan::pengaturan();

        return view('admin/pengaturan/keputusan_panitia', [
            'isian'     => $isian,
            'galat'     => $galat,
            'aktif'     => $p['tampil'],
            'disunting' => $p['disunting'],
            'bawaan'    => JendelaKeputusan::bawaan(),
        ]);
    }
}
