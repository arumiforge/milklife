<?php

namespace App\Controllers;

use App\Libraries\AlamatBersih;
use App\Libraries\Hasil\Rekor;
use App\Libraries\IsiHalamanDepan;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Halaman Rekor publik (`/rekor`, F11-06, K172 butir 3): rekor kejuaraan
 * yang berlaku per kelompok umur, nomor, spesifikasi alat, dan cara
 * pencatatan waktu. Selama sakelar `Rekor.tampil` mati (bawaan), halaman 404.
 *
 * Saringan kelompok umur dengan alamat bersih (F15-41, K307 butir 4):
 * `rekor/ku-12` hanya menampilkan rekor KU 12; penggal yang tidak ada 404.
 */
class RekorController extends BaseController
{
    /**
     * @param string|null $penggal kelompok umur dari alamat bersih, misalnya `ku-12`
     */
    public function index(?string $penggal = null): string
    {
        if (! Rekor::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }

        $kelompok = (new Rekor())->daftar(true);
        $jalur    = self::penggalKu($kelompok);
        $dipilih  = $penggal === null ? null : array_search($penggal, $jalur, true);

        if ($dipilih === false) {
            throw PageNotFoundException::forPageNotFound('Belum ada rekor untuk kelompok umur ini.');
        }

        return view('rekor/index', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'kelompok'  => $kelompok,
            'jalur'     => $jalur,
            'dipilih'   => $dipilih,
        ]);
    }

    /**
     * Penggal alamat bersih tiap kelompok umur Rekor: indeks => `ku-12`.
     *
     * @param list<array{kelompok_umur: string}> $kelompok
     *
     * @return array<int, string>
     */
    public static function penggalKu(array $kelompok): array
    {
        $hasil = [];

        foreach ($kelompok as $i => $k) {
            $penggal   = AlamatBersih::kelompokUmur((string) $k['kelompok_umur']);
            $hasil[$i] = in_array($penggal, $hasil, true) ? $penggal . '-' . ($i + 1) : $penggal;
        }

        return $hasil;
    }
}
