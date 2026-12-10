<?php

namespace App\Controllers;

use App\Libraries\IsiHalamanDepan;
use App\Libraries\Hasil\PapanVideotron;
use App\Libraries\Hasil\TampilanVideotron;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Videotron (F9-13, K141, F11-09, K173), tanpa masuk.
 *
 * - `/layar`: daftar tautan tampilan untuk operator videotron vendor: per
 *   hari dan acara (Daftar atlet dan Hasil), lalu per sesi, klasemen,
 *   kelompok umur, dan nomor lomba (`App\Libraries\Hasil\TampilanVideotron::daftar()`).
 * - `/layar/<jenis>/…/<halaman>` (`atlet`, `hasil`, `sesi`, `klasemen`,
 *   `kelompok-umur`, `nomor`; alamat lama `seri`/`heat` dan alamat tanpa
 *   halaman tetap jalan): satu tampilan tetap layar penuh, paling banyak
 *   delapan baris, yang tidak berganti sendiri (F15-19, K280).
 *   Isinya dari JSON `/layar/data/<jenis>/…/<halaman>`, diambil ulang diam-diam setiap
 *   `SEGAR_DETIK` supaya hasil baru masuk tanpa memuat ulang.
 * - `/layar/rangkaian/<tanggal>/<daftar-hasil|hasil>`: satu tautan semua
 *   slide satu hari (F17-40, K366): dialihkan ke slide pertama hari itu
 *   dengan `?rangkaian=`, lalu panah dan Page Up/Down pindah ke slide
 *   sebelum atau sesudahnya, juga ke acara lain.
 * - `/layar/putar`: papan putar lama (hasil terbaru, juara umum, sedang
 *   berlangsung, jadwal berikutnya bergantian) dari JSON `/layar/data`.
 *
 * Semua tampilan digambar `public/aset/js/layar.js`.
 *
 * - Hanya data terbit (`PapanVideotron`, `TampilanVideotron`).
 * - Selama sakelar `Videotron.tampil` mati (bawaan), semua alamat 404.
 * - JSON ditembolok di server `TEMBOLOK_DETIK` dan boleh ditembolok
 *   peramban/proksi sebentar; `ETag` membuat pengambilan ulang tanpa
 *   perubahan cukup dijawab 304. Batas `BATAS_PERMINTAAN` per alamat IP.
 * - Gaya slide panitia Seri 1 (K296): logo acara di kiri atas
 *   (`IsiHalamanDepan::logoBesar()`), satu judul di tengah, 8 bilah. Latar:
 *   gambar unggahan admin di Pengaturan > Videotron (K173) untuk semua slide;
 *   bila kosong, gradien bawaan oranye atau biru dari `latar` di data.
 * - Rasio slide (K296 butir 5): Pengaturan > Videotron atau `?rasio=` untuk
 *   satu tautan (`PapanVideotron::rasio()`), di `data-rasio`.
 * - `?pratinjau=1`: gambar kecil di daftar `/layar` (K296 butir 7), tanpa
 *   pengambilan data berkala dan tanpa tombol layar penuh (`data-pratinjau`).
 * - Istilah Pengaturan > Istilah (F15-13) ikut di JSON (`istilah`) untuk
 *   tampilan tetap dan papan putar (`TampilanVideotron::denganIstilah()`).
 */
class LayarController extends BaseController
{
    public const SEGAR_DETIK = 30;

    public const TEMBOLOK_DETIK = 10;

    public const KUNCI_TEMBOLOK = 'layar-data';

    public const KUNCI_TEMBOLOK_DAFTAR = 'layar-daftar-slide';

    /**
     * Awalan kunci tembolok tampilan tetap; diikuti md5 jenis dan argumennya.
     */
    public const AWALAN_TEMBOLOK_TAMPILAN = 'layar-slide-';

    /**
     * Permintaan data paling banyak per alamat IP per menit (satu layar
     * meminta dua kali per menit), dihitung bersama untuk semua tampilan.
     */
    public const BATAS_PERMINTAAN = 120;

    /**
     * Halaman daftar tampilan untuk operator videotron.
     */
    public function index(): ResponseInterface
    {
        $this->pastikanTampil();

        $daftar = cache(self::KUNCI_TEMBOLOK_DAFTAR);

        if (! is_array($daftar) || ! isset($daftar['hari'], $daftar['sesi'])) {
            $daftar = (new TampilanVideotron())->daftar();
            cache()->save(self::KUNCI_TEMBOLOK_DAFTAR, $daftar, self::TEMBOLOK_DETIK);
        }

        return $this->response
            ->setHeader('X-Robots-Tag', 'noindex')
            ->setBody(view('layar/daftar', [
                'daftar'    => $daftar,
                'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
                // Rasio gambar kecil pratinjau sama dengan slide (K296 butir 7).
                'rasio'     => PapanVideotron::rasio(),
            ]));
    }

    /**
     * Papan putar lama (F9-13).
     */
    public function putar(): ResponseInterface
    {
        $this->pastikanTampil();

        return $this->halamanLayar($this->dataTembolok(), site_url('layar/data'));
    }

    public function data(): ResponseInterface
    {
        $this->pastikanTampil();

        return $this->jawabData(fn (): array => $this->dataTembolok());
    }

    /**
     * Satu tampilan tetap, misalnya `layar/atlet/12/2/1` atau `layar/klasemen/A`.
     * `heat` sama dengan alamat lama `seri` (F13-11); tanpa nomor halaman
     * dipakai `?halaman=` atau halaman 1 (F15-19).
     */
    public function tampil(string $jenis, string ...$argumen): ResponseInterface
    {
        $this->pastikanTampil();
        [$jenis, $argumen, $halaman] = $this->alamatTampilan($jenis, $argumen);

        $rangkaian = $this->rangkaianDiminta();

        return $this->halamanLayar(
            $this->dataTampilanTembolok($jenis, $argumen, $halaman, $rangkaian),
            site_url('layar/data/' . $jenis . '/' . implode('/', array_map('rawurlencode', $argumen)) . '/' . $halaman) . ($rangkaian === null ? '' : '?rangkaian=' . $rangkaian),
        );
    }

    /**
     * Satu tautan semua slide satu hari (F17-40, K366): alihkan ke slide
     * pertama dengan `?rangkaian=<jenis>`; parameter lain (`?rasio=`, `?skala=`)
     * ikut. 404 bila tanggalnya salah atau hari itu tanpa acara.
     */
    public function rangkaian(string $tanggal, string $jenis): ResponseInterface
    {
        $this->pastikanTampil();
        $deret = (new TampilanVideotron())->deretHari($tanggal, $jenis);

        if ($deret === null || $deret === []) {
            throw PageNotFoundException::forPageNotFound();
        }

        $kueri              = $this->request->getGet();
        $kueri['rangkaian'] = $jenis;

        return redirect()->to(site_url($deret[0]) . '?' . http_build_query($kueri));
    }

    public function dataTampilan(string $jenis, string ...$argumen): ResponseInterface
    {
        $this->pastikanTampil();
        [$jenis, $argumen, $halaman] = $this->alamatTampilan($jenis, $argumen);

        $rangkaian = $this->rangkaianDiminta();

        return $this->jawabData(fn (): array => $this->dataTampilanTembolok($jenis, $argumen, $halaman, $rangkaian));
    }

    /**
     * @param list<string> $argumen
     *
     * @return array{0: string, 1: list<string>, 2: int}
     */
    private function alamatTampilan(string $jenis, array $argumen): array
    {
        $urai = TampilanVideotron::uraiAlamat($jenis, $argumen, $this->request->getGet('halaman'));

        if ($urai === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $urai;
    }

    /**
     * `?rangkaian=` dari tautan satu hari (F17-40, K366) bila sah, selain itu `null`.
     */
    private function rangkaianDiminta(): ?string
    {
        $r = $this->request->getGet('rangkaian');

        return is_string($r) && isset(TampilanVideotron::RANGKAIAN[$r]) ? $r : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function halamanLayar(array $data, string $sumber): ResponseInterface
    {
        // Logo acara di kiri atas slide (K296 butir 1).
        try {
            $logo = IsiHalamanDepan::logoBesar((new IsiHalamanDepan())->tampilan());
        } catch (Throwable) {
            $logo = IsiHalamanDepan::logoBesar([]);
        }

        $latar = PapanVideotron::latar();

        return $this->response
            ->setHeader('X-Robots-Tag', 'noindex')
            ->setBody(view('layar/index', [
                'data'      => $data,
                'sumber'    => $sumber,
                // Latar unggahan admin (K173) menggantikan gradien bawaan di semua slide.
                'latar'     => $latar === null ? null : base_url($latar),
                'logo'      => $logo['alamat'] ?? null,
                'rasio'     => PapanVideotron::rasio($this->request->getGet('rasio')),
                'pratinjau' => $this->request->getGet('pratinjau') === '1',
                'segar'     => self::SEGAR_DETIK,
            ]));
    }

    /**
     * JSON data layar dengan batas permintaan, tembolok, dan `ETag`.
     *
     * @param callable(): array<string, mixed> $ambil
     */
    private function jawabData(callable $ambil): ResponseInterface
    {
        $this->response->setHeader('X-Robots-Tag', 'noindex');

        if (! service('throttler')->check('layar-' . hash('sha256', $this->request->getIPAddress()), self::BATAS_PERMINTAAN, MINUTE)) {
            return $this->response->setStatusCode(429)->setHeader('Retry-After', '60')
                ->setJSON(['pesan' => 'Terlalu banyak permintaan. Layar mencoba lagi sebentar lagi.']);
        }

        $data = $ambil();
        $etag = '"' . $data['versi'] . '"';

        $this->response
            ->removeHeader('Cache-Control')
            ->setHeader('Cache-Control', 'public, max-age=' . self::TEMBOLOK_DETIK)
            ->setHeader('ETag', $etag);

        if (in_array($etag, array_map('trim', explode(',', $this->request->getHeaderLine('If-None-Match'))), true)) {
            return $this->response->setStatusCode(304)->setBody('');
        }

        return $this->response->setJSON($data);
    }

    /**
     * Isi tampilan tetap dari tembolok; 404 bila alamatnya tidak sah.
     *
     * @param list<string> $argumen
     *
     * @return array<string, mixed>
     */
    private function dataTampilanTembolok(string $jenis, array $argumen, int $halaman, ?string $rangkaian = null): array
    {
        $kunci = self::AWALAN_TEMBOLOK_TAMPILAN . md5($jenis . '/' . implode('/', $argumen) . '/' . $halaman . '?' . $rangkaian);
        $data  = cache($kunci);

        if (! is_array($data) || ! isset($data['versi'])) {
            $data = (new TampilanVideotron())->tampilan($jenis, $argumen, $halaman, $rangkaian);

            if ($data === null) {
                throw PageNotFoundException::forPageNotFound();
            }

            cache()->save($kunci, $data, self::TEMBOLOK_DETIK);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTembolok(): array
    {
        $data = cache(self::KUNCI_TEMBOLOK);

        if (! is_array($data) || ! isset($data['versi'])) {
            // Nama nomor, kelompok umur, babak, dan judul kolom memakai istilah (F15-13).
            $data = TampilanVideotron::denganIstilah((new PapanVideotron())->data());
            cache()->save(self::KUNCI_TEMBOLOK, $data, self::TEMBOLOK_DETIK);
        }

        return $data;
    }

    private function pastikanTampil(): void
    {
        if (! PapanVideotron::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }
}
