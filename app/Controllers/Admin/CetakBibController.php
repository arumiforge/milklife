<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\HariLomba\CetakBib;
use App\Libraries\HariLomba\GambarBib;
use App\Libraries\HariLomba\TampilanBib;
use App\Libraries\HariLomba\UnduhanZipAlir;
use App\Libraries\HariLomba\ZipAlir;
use App\Libraries\Panel\TabelLarik;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Cetak nomor atlet (BIB) massal (F8-03, K137): `admin/nomor-atlet/cetak`.
 *
 * - `index`: latar BIB (K198, K206) dengan contoh gambar, tabel sekolah
 *   (K216), dan unduhan per kelompok umur (PDF).
 * - `data`: JSON tabel sekolah untuk `tabel-admin.js` (`TabelLarik`: halaman,
 *   cari, urut per kolom dengan urutan nama alami) dengan saringan `ku`
 *   (id kelompok umur) dan `kabupaten`.
 * - `pdf`: `?ku=<id kelompok umur>` atau `?ku=semua`; dua BIB per A4.
 * - `simpanTampilan`: unggah latar (misalnya latar panitia
 *   `data/bib/latar-bib-panitia-seri-2.jpg`), atau hapus latar (kembali ke
 *   BIB polos hitam-putih).
 * - `contoh`: gambar JPG contoh dengan tampilan yang berlaku.
 * - `sekolah`: `<kunci sekolah>/pdf` (PDF) atau `/zip` (gambar JPG per atlet saja).
 * - `semua`: `semua/gambar` (ZIP JPG, satu folder per sekolah) atau
 *   `semua/pdf` (ZIP berisi satu PDF per sekolah); tidak ada ZIP campuran (K216).
 */
class CetakBibController extends BaseController
{
    private const ALAMAT = 'admin/nomor-atlet/cetak';

    public function index(): string
    {
        $bib      = new CetakBib();
        $kelompok = $bib->kelompokUmur();

        $sekolah   = $bib->sekolah();
        $kabupaten = array_values(array_unique(array_filter(array_column($sekolah, 'kabupaten'), static fn (string $k): bool => $k !== '')));
        natcasesort($kabupaten);

        return view('admin/hari_lomba/bib', [
            'kelompokUmur'  => $kelompok,
            'jumlahSemua'   => array_sum(array_column($kelompok, 'atlet')),
            'jumlahSekolah' => count($sekolah),
            'kabupaten'     => array_values($kabupaten),
            'tampilanBib'   => TampilanBib::dariPengaturan(),
        ]);
    }

    /**
     * JSON tabel sekolah (K216): `{draw, recordsTotal, recordsFiltered, data}`.
     * Tiap baris: `kunci`, `nama`, `npsn`, `kabupaten`, `ku` (ringkas, misalnya
     * "KU 8 (3), KU 10 (2)"), dan `atlet`. Tanpa pilihan urut, baris tetap
     * urut nama secara alami (`CetakBib::sekolah()`). `recordsTotal` = semua
     * sekolah; saringan `ku` dan `kabupaten` mengurangi `recordsFiltered`.
     */
    public function data(): ResponseInterface
    {
        $masukan = $this->request->getGet();
        $masukan = is_array($masukan) ? $masukan : [];
        $semua   = (new CetakBib())->sekolah();
        $ku      = (int) (is_string($masukan['ku'] ?? null) ? $masukan['ku'] : 0);
        $kab     = is_string($masukan['kabupaten'] ?? null) ? trim($masukan['kabupaten']) : '';

        $tersaring = array_values(array_filter($semua, static fn (array $s): bool => ($ku === 0 || in_array($ku, array_column($s['kelompok_umur'], 'id'), true))
            && ($kab === '' || $s['kabupaten'] === $kab)));

        $baris = array_map(static fn (array $s): array => [
            'kunci'     => $s['kunci'],
            'nama'      => $s['nama'],
            'npsn'      => $s['npsn'],
            'kabupaten' => $s['kabupaten'],
            'ku'        => implode(', ', array_map(static fn (array $k): string => $k['nama'] . ' (' . $k['atlet'] . ')', $s['kelompok_umur'])),
            'atlet'     => $s['atlet'],
        ], $tersaring);

        $jawaban                 = (new TabelLarik([
            'nama'      => ['cari' => true],
            'npsn'      => ['cari' => true],
            'kabupaten' => ['cari' => true],
            'ku'        => [],
            'atlet'     => ['jenis' => 'angka'],
        ]))->jawab($baris, $masukan);
        $jawaban['recordsTotal'] = count($semua);

        return $this->response->setJSON($jawaban);
    }

    public function pdf(): ResponseInterface
    {
        $bib = new CetakBib();
        $ku  = (string) $this->request->getGet('ku');
        $id  = $ku === 'semua' || $ku === '' ? null : (int) $ku;

        if ($id !== null && $bib->namaKelompokUmur($id) === null) {
            throw PageNotFoundException::forPageNotFound('Kelompok umur tidak ditemukan.');
        }

        // Ratusan halaman bisa butuh waktu lebih lama dari batas bawaan.
        perpanjang_batas_waktu(300);

        return $this->unduhPdf($bib->pdf($id), $bib->namaBerkas($id));
    }

    public function simpanTampilan(): ResponseInterface
    {
        try {
            TampilanBib::simpan($this->request->getFile('latar'), $this->request->getPost('hapus_latar') === '1');
        } catch (RuntimeException $e) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', $e->getMessage());
        }

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Tampilan BIB disimpan', [], 'sukses', 'Tampilan BIB tersimpan. Periksa gambar contoh sebelum mencetak.'));
    }

    public function contoh(): ResponseInterface
    {
        $atlet = (new CetakBib())->atlet(null)[0] ?? ['nomor_dada' => '1001', 'nama' => 'Nama Atlet Contoh', 'sekolah' => 'SD Contoh Karesidenan Pati', 'kelompok_umur' => 'KU 10'];
        $jpg   = (new GambarBib(TampilanBib::dariPengaturan(), TampilanBib::logoPng()))->jpg($atlet, 80);

        return $this->response
            ->setContentType('image/jpeg')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($jpg);
    }

    public function sekolah(string $kunci, string $jenis): ResponseInterface
    {
        $bib     = new CetakBib();
        $sekolah = $bib->satuSekolah($kunci);

        if ($sekolah === null) {
            throw PageNotFoundException::forPageNotFound('Sekolah tidak ditemukan atau belum punya atlet dengan nomor atlet (BIB).');
        }

        if ($jenis === 'pdf') {
            perpanjang_batas_waktu(300);

            return $this->unduhPdf($bib->pdfSekolah($kunci), CetakBib::namaBerkasSekolah($sekolah['nama'], 'pdf'));
        }

        return $this->unduhZip($bib, $kunci, CetakBib::ZIP_GAMBAR, CetakBib::namaBerkasSekolah($sekolah['nama'], 'zip'));
    }

    /**
     * Semua sekolah (K216): `gambar` = ZIP JPG satu folder per sekolah,
     * `pdf` = ZIP berisi satu PDF per sekolah.
     */
    public function semua(string $jenis): ResponseInterface
    {
        $jenis = $jenis === CetakBib::ZIP_PDF ? CetakBib::ZIP_PDF : CetakBib::ZIP_GAMBAR;

        return $this->unduhZip(new CetakBib(), null, $jenis, CetakBib::namaBerkasSemua($jenis));
    }

    private function unduhPdf(string $isi, string $namaBerkas): ResponseInterface
    {
        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaBerkas . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($isi);
    }

    /**
     * ZIP dibuat sambil dikirim (`UnduhanZipAlir`): unduhan mulai sejak berkas
     * pertama, jadi tidak diputus Cloudflare walau butuh beberapa menit.
     * Kunci sesi dilepas lebih dulu supaya admin tetap bisa membuka halaman
     * lain selama ZIP dibuat.
     */
    private function unduhZip(CetakBib $bib, ?string $kunci, string $jenis, string $namaBerkas): ResponseInterface
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        return new UnduhanZipAlir($namaBerkas, static function (ZipAlir $zip) use ($bib, $kunci, $jenis): void {
            // Ribuan gambar bisa butuh beberapa menit.
            @set_time_limit(0);
            $bib->isiZip($zip, $kunci, $jenis);
        });
    }
}
