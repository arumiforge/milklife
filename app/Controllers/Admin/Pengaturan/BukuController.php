<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\HariLomba\PengaturanBuku;
use App\Libraries\Unggahan;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;

/**
 * Pengaturan > Buku (F15-18, K294): sampul Buku Acara dan Buku Hasil, teks
 * kaki, logo kop Buku Hasil, kota, dan sampai dua penanda tangan. Kunci
 * `Buku.*` (`Config\Buku`), dibaca lewat `PengaturanBuku`. Gambar disimpan
 * apa adanya (JPG atau PNG; tanda tangan hanya PNG) di `unggahan/buku/`.
 */
class BukuController extends BaseController
{
    public function index(): string
    {
        return $this->tampilkan(PengaturanBuku::semua());
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $tersimpan = PengaturanBuku::semua();
        $isian     = $tersimpan;
        $galat     = [];

        foreach (PengaturanBuku::TEKS as $kunci => [$label, $panjang]) {
            $teks = trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost($kunci)));

            if (mb_strlen($teks) > $panjang) {
                $galat[$kunci] = $label . ' paling banyak ' . $panjang . ' huruf. Sekarang ' . mb_strlen($teks) . ' huruf.';
            }

            $isian[$kunci] = $teks;
        }

        $unggahan = new Unggahan();
        $baru     = [];

        foreach (PengaturanBuku::GAMBAR as $kunci => [$label, $hanyaPng]) {
            $berkas = $this->request->getFile($kunci);

            if (! Unggahan::dipilih($berkas)) {
                continue;
            }

            $pesan = $unggahan->periksaDengan($berkas, self::jenis($hanyaPng), PengaturanBuku::BATAS_GAMBAR, 'gambar');

            if ($pesan !== null) {
                $galat[$kunci] = $label . ': ' . $pesan;
            } else {
                $baru[$kunci] = $berkas;
            }
        }

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat);
        }

        // Gambar baru disimpan dulu; bila satu gagal, yang sudah tersimpan dibuang lagi.
        $jalurBaru = [];

        foreach ($baru as $kunci => $berkas) {
            try {
                $jalurBaru[$kunci] = $unggahan->simpanDengan($berkas, PengaturanBuku::FOLDER, self::jenis(PengaturanBuku::GAMBAR[$kunci][1]), PengaturanBuku::BATAS_GAMBAR, 'gambar');
            } catch (RuntimeException $e) {
                array_map($unggahan->hapus(...), $jalurBaru);

                return $this->tampilkan($isian, [$kunci => PengaturanBuku::GAMBAR[$kunci][0] . ': ' . $e->getMessage()]);
            }
        }

        foreach (PengaturanBuku::TEKS as $kunci => $_) {
            setting('Buku.' . $kunci, $isian[$kunci]);
        }

        // Gambar baru mengalahkan centang "Hapus"; berkas lama dibuang setelah pengaturan berubah.
        foreach (array_keys(PengaturanBuku::GAMBAR) as $kunci) {
            $lama = $tersimpan[$kunci];

            if (isset($jalurBaru[$kunci])) {
                setting('Buku.' . $kunci, $jalurBaru[$kunci]);
            } elseif ($this->request->getPost('hapus_' . $kunci) === '1') {
                setting('Buku.' . $kunci, '');
            } else {
                continue;
            }

            if ($lama !== '') {
                $unggahan->hapus($lama);
            }
        }

        return redirect()->to('admin/pengaturan/buku')->with('pesan_sukses', 'Pengaturan buku tersimpan.');
    }

    /**
     * Jenis gambar yang diterima: semua (JPG, PNG) atau hanya PNG.
     *
     * @return array<string, list<string>>
     */
    private static function jenis(bool $hanyaPng): array
    {
        return $hanyaPng ? ['png' => PengaturanBuku::JENIS_GAMBAR['png']] : PengaturanBuku::JENIS_GAMBAR;
    }

    /**
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     */
    private function tampilkan(array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/buku', [
            'isian'     => $isian,
            'galat'     => $galat,
            'tersimpan' => PengaturanBuku::semua(),
            'kakiAwal'  => mb_strtoupper(AcaraController::namaTampil()),
        ]);
    }
}
