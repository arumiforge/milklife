<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\HariLomba\CetakBib;
use App\Libraries\HariLomba\GambarBib;
use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\HariLomba\TampilanBib;
use App\Libraries\HariLomba\UnduhanZipAlir;
use App\Libraries\HariLomba\ZipAlir;
use App\Libraries\Panel\BibCadangan;
use App\Libraries\Panel\BibKhusus;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * BIB khusus (K268): `admin/bib-khusus`, menu Hari lomba.
 *
 * BIB bernama untuk permintaan khusus panitia, di luar sistem pendaftaran
 * dan tanpa biaya (`BibKhusus`). Berbeda dari pendaftaran susulan (K258),
 * yang tetap masuk sistem.
 *
 * - `index`: formulir beberapa nama sekaligus (nama, sekolah, kelompok umur
 *   per baris) dan daftar BIB khusus dengan unduh JPG, ubah, dan hapus.
 * - `buat`: POST `baris[<i>][nama|sekolah|ku]`; baris yang namanya kosong
 *   dilewati. Isian salah = formulir tampil ulang.
 * - `formUbah`, `ubah`: `(:num)/ubah`; KU yang berubah = nomor baru.
 * - `hapus`: POST `id[]` (satu atau beberapa).
 * - `jpg`: `(:num)/jpg`, gambar BIB dengan tampilan Cetak BIB.
 * - `zip`: `zip` semua (folder per KU) atau `zip?id[]=…` yang dipilih atau
 *   yang baru dibuat.
 *
 * Hanya akun admin; akun juri dan wasit ditolak `AdminFilter`.
 */
class BibKhususController extends BaseController
{
    public const ALAMAT = 'admin/bib-khusus';

    /**
     * Baris kosong formulir buat tanpa JavaScript.
     */
    private const BARIS_AWAL = 3;

    private const PESAN_SIBUK = 'BIB khusus belum tersimpan karena data nomor atlet sedang dipakai, misalnya ada pendaftaran yang sedang ditandai Lunas. Tunggu sebentar, lalu coba lagi.';

    public function index(): string
    {
        return $this->halaman();
    }

    public function buat(): ResponseInterface|string
    {
        $kiriman = $this->request->getPost('baris');
        $baris   = [];

        foreach (is_array($kiriman) ? array_slice($kiriman, 0, BibKhusus::BARIS_MAKS + 1) : [] as $isian) {
            if (! is_array($isian)) {
                continue;
            }

            $r = BibKhusus::rapikan($isian);

            // Baris tanpa nama dilewati, walau sekolah dan KU-nya terisi (disalin "Tambah baris").
            if ($r['nama'] !== '') {
                $baris[] = $r;
            }
        }

        if ($baris === []) {
            return $this->halaman(isian: [], galat: ['baris-0-nama' => 'Isi paling sedikit satu nama.'], galatBaris: [0 => ['nama' => 'Isi paling sedikit satu nama.']]);
        }

        try {
            $hasil = (new BibKhusus())->buat($baris);
        } catch (DatabaseException $e) {
            log_message('error', 'BIB khusus gagal dibuat: {pesan}', ['pesan' => $e->getMessage()]);

            $hasil = ['berhasil' => false, 'pesan' => self::PESAN_SIBUK, 'id' => [], 'nomor' => [], 'galat' => []];
        }

        if (! $hasil['berhasil']) {
            $ringkas = [];

            foreach ($hasil['galat'] as $i => $kolom) {
                foreach ($kolom as $k => $pesan) {
                    $ringkas['baris-' . $i . '-' . $k] = 'Baris ' . ($i + 1) . ': ' . $pesan;
                }
            }

            return $this->halaman(isian: $baris, galat: $ringkas === [] ? ['umum' => $hasil['pesan']] : $ringkas, galatBaris: $hasil['galat']);
        }

        return redirect()->to(self::ALAMAT . '#bib-baru')
            ->with('pesan_jendela', pesan_jendela('BIB khusus dibuat', [], 'sukses', $hasil['pesan']))
            ->with('bib_khusus_baru', $hasil['id']);
    }

    public function formUbah(int $id): string
    {
        return $this->halamanUbah($this->cari($id));
    }

    public function ubah(int $id): ResponseInterface|string
    {
        $bib   = $this->cari($id);
        $isian = BibKhusus::rapikan([
            'nama'    => $this->request->getPost('nama'),
            'sekolah' => $this->request->getPost('sekolah'),
            'ku'      => $this->request->getPost('ku'),
        ]);

        try {
            $hasil = (new BibKhusus())->ubah($id, $isian);
        } catch (DatabaseException $e) {
            log_message('error', 'BIB khusus gagal diubah: {pesan}', ['pesan' => $e->getMessage()]);

            $hasil = ['berhasil' => false, 'pesan' => self::PESAN_SIBUK, 'id' => [], 'nomor' => [], 'galat' => []];
        }

        if (! $hasil['berhasil']) {
            return $this->halamanUbah($bib, $isian, $hasil['galat'][0] ?? ['umum' => $hasil['pesan']]);
        }

        return redirect()->to(self::ALAMAT . '#bib-' . $id)->with('pesan_jendela', pesan_jendela('BIB khusus diubah', [], 'sukses', $hasil['pesan']));
    }

    public function hapus(): RedirectResponse
    {
        $kiriman = $this->request->getPost('id');
        $id      = array_map(intval(...), array_filter(is_array($kiriman) ? $kiriman : [$kiriman], is_numeric(...)));

        try {
            $hasil = (new BibKhusus())->hapus(array_values($id));
        } catch (DatabaseException $e) {
            log_message('error', 'BIB khusus gagal dihapus: {pesan}', ['pesan' => $e->getMessage()]);

            $hasil = ['berhasil' => false, 'pesan' => self::PESAN_SIBUK];
        }

        return $hasil['berhasil']
            ? redirect()->to(self::ALAMAT . '#daftar-bib-khusus')->with('pesan_jendela', pesan_jendela('BIB khusus dihapus', [], 'sukses', $hasil['pesan']))
            : redirect()->to(self::ALAMAT . '#daftar-bib-khusus')->with('pesan_galat', $hasil['pesan']);
    }

    /**
     * Gambar JPG satu BIB khusus (dibuka di halaman; tautan `download`
     * menyimpannya dengan nama `BIB_Khusus_<nomor>_<nama>.jpg`).
     */
    public function jpg(int $id): ResponseInterface
    {
        $bib = $this->cari($id);

        return $this->response
            ->setContentType('image/jpeg')
            ->setHeader('Content-Disposition', 'inline; filename="' . self::namaBerkas($bib) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(self::gambar()->jpg(self::untukGambar($bib)));
    }

    /**
     * ZIP gambar JPG: semua BIB khusus (satu folder per KU), atau yang
     * dipilih (`id[]=…` atau `id=1,2,3`) langsung di akar ZIP.
     */
    public function zip(): ResponseInterface
    {
        $minta = $this->request->getGet('id');
        $id    = null;

        if ($minta !== null && $minta !== '') {
            $id = array_values(array_unique(array_map(intval(...), array_filter(is_array($minta) ? $minta : explode(',', (string) $minta), is_numeric(...)))));
        }

        $daftar = (new BibKhusus())->daftar($id);

        if ($id !== null && $daftar === []) {
            throw PageNotFoundException::forPageNotFound('BIB khusus yang dipilih tidak ditemukan.');
        }

        $nama = 'BIB_Khusus_' . ($id === null ? 'Semua' : count($daftar) . '_BIB') . PdfHariLomba::akhiranBerkas() . '.zip';

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        return new UnduhanZipAlir($nama, static function (ZipAlir $zip) use ($daftar, $id): void {
            @set_time_limit(0);

            if ($daftar === []) {
                $zip->tambah('BACA.txt', 'Belum ada BIB khusus.');

                return;
            }

            $gambar = self::gambar();

            foreach ($daftar as $b) {
                $folder = $id === null ? CetakBib::namaFolder($b['kelompok_umur']) . '/' : '';
                $zip->tambah($folder . self::namaBerkas($b), $gambar->jpg(self::untukGambar($b)));
            }
        });
    }

    /**
     * @param list<array{nama: string, sekolah: string, ku: int}>|null $isian      isian yang ditampilkan ulang
     * @param array<string, string>                                    $galat      ringkasan (id kotak => pesan)
     * @param array<int, array<string, string>>                        $galatBaris indeks baris => kolom => pesan
     */
    private function halaman(?array $isian = null, array $galat = [], array $galatBaris = []): string
    {
        $baru  = session()->getFlashdata('bib_khusus_baru');
        $baru  = is_array($baru) ? array_map(intval(...), $baru) : [];
        $isian ??= [];

        while (count($isian) < self::BARIS_AWAL) {
            $isian[] = ['nama' => '', 'sekolah' => '', 'ku' => 0];
        }

        return view('admin/bib_khusus/index', [
            'ku'         => (new BibCadangan())->ringkasan(),
            'daftar'     => (new BibKhusus())->daftar(),
            'baru'       => $baru,
            'isian'      => $isian,
            'galat'      => $galat,
            'galatBaris' => $galatBaris,
        ]);
    }

    /**
     * @param array<string, mixed>                              $bib
     * @param array{nama: string, sekolah: string, ku: int}|null $isian
     * @param array<string, string>                             $galat
     */
    private function halamanUbah(array $bib, ?array $isian = null, array $galat = []): string
    {
        return view('admin/bib_khusus/ubah', [
            'bib'   => $bib,
            'isian' => $isian ?? ['nama' => $bib['nama'], 'sekolah' => $bib['sekolah'], 'ku' => $bib['kelompok_umur_id']],
            'ku'    => (new BibCadangan())->ringkasan(),
            'galat' => $galat,
        ]);
    }

    /**
     * @return array{id: int, nomor_dada: string, nama: string, sekolah: string, kelompok_umur_id: int, kelompok_umur: string, dibuat_pada: string, dibuat_oleh: string, diubah_pada: string}
     */
    private function cari(int $id): array
    {
        $bib = (new BibKhusus())->daftar([$id])[0] ?? null;

        if ($bib === null) {
            throw PageNotFoundException::forPageNotFound('BIB khusus ini tidak ditemukan. Mungkin sudah dihapus.');
        }

        return $bib;
    }

    private static function gambar(): GambarBib
    {
        return new GambarBib(TampilanBib::dariPengaturan(), TampilanBib::logoPng());
    }

    /**
     * @param array{nomor_dada: string, nama: string, sekolah: string, kelompok_umur: string} $bib
     *
     * @return array{nomor_dada: string, kelompok_umur: string, nama: string, sekolah: string}
     */
    private static function untukGambar(array $bib): array
    {
        return ['nomor_dada' => $bib['nomor_dada'], 'kelompok_umur' => $bib['kelompok_umur'], 'nama' => $bib['nama'], 'sekolah' => $bib['sekolah']];
    }

    /**
     * `BIB_Khusus_2046_Nama Atlet.jpg` (karakter aman, `CetakBib::namaFolder()`).
     *
     * @param array{nomor_dada: string, nama: string} $bib
     */
    private static function namaBerkas(array $bib): string
    {
        return 'BIB_Khusus_' . $bib['nomor_dada'] . '_' . CetakBib::namaFolder($bib['nama']) . '.jpg';
    }
}
