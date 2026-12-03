<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Panel\Analitik;
use App\Libraries\Panel\AnalitikSaringan;
use App\Libraries\Panel\EksporExcel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Analitik admin (F13-13): grafik dan tabel lengkap per bagian, terpisah
 * dari Dasbor. Halaman `admin/analitik` hanya memuat kerangka dan
 * saringan; data tiap bagian diambil `aset/js/analitik.js` dari
 * `admin/analitik/<bagian>/data` saat tabnya dibuka. Setiap tabel bisa
 * diunduh sebagai Excel (`…/<bagian>/excel?tabel=<kunci>`), atau semua tabel
 * satu bagian sekaligus (tanpa `tabel`, satu sheet per tabel). Saringan
 * `ku`, `jk`, `kabupaten` dari alamat berlaku untuk semuanya.
 *
 * Hanya akun admin; akun juri dan wasit ditolak `AdminFilter`.
 */
class AnalitikController extends BaseController
{
    public function index(): string
    {
        $analitik = new Analitik();
        $pilihan  = $analitik->pilihan();

        return view('admin/analitik/index', [
            'pilihan'  => $pilihan,
            'saringan' => AnalitikSaringan::dari($this->masukan(), $pilihan),
        ]);
    }

    public function data(string $bagian): ResponseInterface
    {
        $analitik = new Analitik();

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON($analitik->data($bagian, AnalitikSaringan::dari($this->masukan(), $analitik->pilihan()), $this->request->getGet('segar') === '1'));
    }

    public function excel(string $bagian): DownloadResponse
    {
        $analitik = new Analitik();
        $s        = AnalitikSaringan::dari($this->masukan(), $analitik->pilihan());
        $data     = $analitik->data($bagian, $s);
        $kunci    = $this->request->getGet('tabel');
        $tabel    = is_string($kunci) && $kunci !== '' ? array_intersect_key($data['tabel'], [$kunci => true]) : $data['tabel'];

        if ($tabel === []) {
            throw PageNotFoundException::forPageNotFound('Tabel analitik tidak ditemukan.');
        }

        $excel = null;
        $nama  = [];

        foreach ($tabel as $t) {
            $judul = self::judulLembar($t['judul'], $nama);
            $lembar = (new EksporExcel($judul, $t['kolom']))->tambahBaris($t['baris']);

            if ($t['jumlah'] !== null) {
                $lembar->tambahBaris([$t['jumlah']]);
            }

            $excel = $excel === null ? $lembar : $excel->tambahLembar($lembar);
        }

        $berkas = 'Analitik_' . str_replace(' ', '_', ucwords(count($tabel) === 1 ? (string) reset($tabel)['judul'] : Analitik::BAGIAN[$bagian]));

        return $excel->unduh($berkas . '_' . date('Ymd_His'));
    }

    /**
     * Nama sheet paling banyak 31 huruf dan tidak kembar dalam satu berkas.
     *
     * @param list<string> $sudah
     */
    private static function judulLembar(string $judul, array &$sudah): string
    {
        $dasar = rtrim(mb_substr((string) preg_replace('/[\\\\\/\?\*:\[\]×]+/u', ' ', $judul), 0, 28));
        $hasil = $dasar;

        for ($i = 2; in_array(mb_strtolower($hasil), $sudah, true); $i++) {
            $hasil = $dasar . ' ' . $i;
        }

        $sudah[] = mb_strtolower($hasil);

        return $hasil;
    }

    /**
     * @return array<string, mixed>
     */
    private function masukan(): array
    {
        $masukan = $this->request->getGet();

        return is_array($masukan) ? $masukan : [];
    }
}
