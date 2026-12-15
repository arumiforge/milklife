<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\HariLomba\CetakBib;
use App\Libraries\HariLomba\GambarBib;
use App\Libraries\HariLomba\TampilanBib;
use App\Libraries\HariLomba\UnduhanZipAlir;
use App\Libraries\HariLomba\ZipAlir;
use App\Libraries\Panel\BibCadangan;
use App\Libraries\Panel\DaftarCadanganPengganti;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Unggahan;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Cadangan dan pengganti (F14-17, K256): `admin/cadangan-pengganti`, tiga tab
 * dengan alamat sendiri.
 *
 * - `index` (BIB cadangan): kartu per KU (dipesan, dipakai, sisa) dengan
 *   isian pesan dan lepas, tabel semua BIB cadangan, unduh PDF dan ZIP JPG
 *   cadangan yang belum dipakai per KU dan semua (`bib/pdf`, `bib/zip`,
 *   `?ku=<id>` atau `?ku=semua`), dan gambar contoh (`bib/contoh`): JPG
 *   kecil selebar `LEBAR_CONTOH` piksel yang disimpan sementara di
 *   `writable/cache` sampai latar, logo, atau nomor contohnya berubah (K398
 *   butir 7); cetak PDF dan ZIP tetap ukuran penuh.
 * - `tambah`, `lepas`: POST `ku` dan `jumlah` (`BibCadangan`).
 * - `regu` (Cadangan regu): anggota berperan cadangan di nomor beregu.
 * - `gantiAtlet` (Ganti atlet): riwayat `atlet_diganti`.
 * - `excel`: `bib|regu|ganti-atlet/excel`, semua baris tab itu.
 *
 * Hanya akun admin; akun juri dan wasit ditolak `AdminFilter`.
 */
class CadanganPenggantiController extends BaseController
{
    public const ALAMAT = 'admin/cadangan-pengganti';

    /**
     * Lebar gambar contoh BIB cadangan di halaman (piksel); cetak tetap 2480 piksel.
     */
    public const LEBAR_CONTOH = 800;

    /**
     * Awalan berkas contoh di `writable/cache`, diikuti kunci tampilan.
     */
    public const BERKAS_CONTOH = 'contoh-bib-cadangan-';

    public function index(): string
    {
        return view('admin/cadangan_pengganti/index', [
            'tab'       => 'bib',
            'ringkasan' => (new BibCadangan())->ringkasan(),
            'baris'     => (new DaftarCadanganPengganti())->bib(),
        ]);
    }

    public function regu(): string
    {
        return view('admin/cadangan_pengganti/index', [
            'tab'   => 'regu',
            'baris' => (new DaftarCadanganPengganti())->regu(),
        ]);
    }

    public function gantiAtlet(): string
    {
        return view('admin/cadangan_pengganti/index', [
            'tab'   => 'ganti-atlet',
            'baris' => (new DaftarCadanganPengganti())->gantiAtlet(),
        ]);
    }

    public function tambah(): RedirectResponse
    {
        return $this->ubah(true);
    }

    public function lepas(): RedirectResponse
    {
        return $this->ubah(false);
    }

    public function excel(string $tab): DownloadResponse
    {
        $daftar = new DaftarCadanganPengganti();

        [$judul, $kolom, $baris, $berkas] = match ($tab) {
            'regu'        => ['Cadangan regu', DaftarCadanganPengganti::KOLOM_REGU, $daftar->regu(), 'Cadangan_Regu_'],
            'ganti-atlet' => ['Ganti atlet', DaftarCadanganPengganti::KOLOM_GANTI, $daftar->gantiAtlet(), 'Ganti_Atlet_'],
            default       => ['BIB cadangan', DaftarCadanganPengganti::KOLOM_BIB, $daftar->bib(), 'BIB_Cadangan_'],
        };

        return (new EksporExcel($judul, ['no' => ['judul' => 'No', 'jenis' => 'angka']] + $kolom))
            ->tambahBaris(array_map(static fn (array $b, int $i): array => ['no' => $i + 1] + $b, $baris, array_keys($baris)))
            ->unduh($berkas . date('Ymd_His'));
    }

    /**
     * BIB cadangan yang belum dipakai: `pdf` (dua per A4) atau `zip` (JPG).
     */
    public function cetak(string $jenis): ResponseInterface
    {
        $bib  = new CetakBib();
        $ku   = (string) $this->request->getGet('ku');
        $id   = $ku === 'semua' || $ku === '' ? null : (int) $ku;
        $nama = $id === null ? null : $bib->namaKelompokUmur($id);

        if ($id !== null && $nama === null) {
            throw PageNotFoundException::forPageNotFound('Kelompok umur tidak ditemukan.');
        }

        if ($jenis === 'pdf') {
            perpanjang_batas_waktu(300);

            return $this->response
                ->setContentType('application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . CetakBib::namaBerkasCadangan($nama, 'pdf') . '"')
                ->setHeader('Cache-Control', 'no-store')
                ->setBody($bib->pdfCadangan($id));
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        return new UnduhanZipAlir(CetakBib::namaBerkasCadangan($nama, 'zip'), static function (ZipAlir $zip) use ($bib, $id): void {
            @set_time_limit(0);
            $bib->isiZipCadangan($zip, $id);
        });
    }

    /**
     * Gambar JPG contoh BIB cadangan dengan tampilan yang berlaku, selebar
     * `LEBAR_CONTOH` (K398 butir 7). Gambar dibuat sekali lalu disimpan di
     * `writable/cache`; kuncinya berubah bila latar, logo, atau nomor dan
     * kelompok umur contohnya berubah, dan berkas lama dihapus.
     */
    public function contoh(): ResponseInterface
    {
        $contoh   = (new CetakBib())->cadangan(null)[0] ?? ['nomor_dada' => '1051', 'kelompok_umur' => 'KU 10', 'cadangan' => true];
        $tampilan = TampilanBib::dariPengaturan();
        $berkas   = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . self::BERKAS_CONTOH . self::kunciContoh($tampilan, $contoh) . '.jpg';
        $jpg      = is_file($berkas) ? (string) @file_get_contents($berkas) : '';

        if ($jpg === '') {
            $jpg = self::kecilkan((new GambarBib($tampilan, TampilanBib::logoPng()))->jpg($contoh, 90));
            self::simpanContoh($berkas, $jpg);
        }

        return $this->response->setContentType('image/jpeg')->setHeader('Cache-Control', 'no-store')->setBody($jpg);
    }

    /**
     * Kunci berkas contoh: jalur, waktu ubah, dan ukuran latar dan logo,
     * nomor dan kelompok umur contoh, dan versi tata letak `GambarBib`.
     *
     * @param array<string, mixed> $contoh
     */
    private static function kunciContoh(TampilanBib $tampilan, array $contoh): string
    {
        $tanda = static fn (?string $jalur): string => $jalur !== null && is_file($jalur) ? $jalur . ':' . filemtime($jalur) . ':' . filesize($jalur) : '-';
        $logo  = (TampilanBib::$folderLogo ?? FCPATH . 'aset' . DIRECTORY_SEPARATOR . 'gambar' . DIRECTORY_SEPARATOR . 'bib' . DIRECTORY_SEPARATOR) . TampilanBib::LOGO;

        return md5(implode('|', [
            $tampilan->latar === null ? '-' : $tanda((new Unggahan())->jalurPenuh($tampilan->latar)),
            $tanda($logo),
            $tanda((string) (new \ReflectionClass(GambarBib::class))->getFileName()),
            (string) $contoh['nomor_dada'],
            (string) $contoh['kelompok_umur'],
            (string) self::LEBAR_CONTOH,
        ]));
    }

    /**
     * JPG penuh dikecilkan menjadi selebar `LEBAR_CONTOH`.
     */
    private static function kecilkan(string $jpg): string
    {
        $besar = @imagecreatefromstring($jpg);

        if ($besar === false) {
            return $jpg;
        }

        $kecil = imagescale($besar, self::LEBAR_CONTOH, -1, IMG_BICUBIC);
        imagedestroy($besar);

        if ($kecil === false) {
            return $jpg;
        }

        ob_start();
        imagejpeg($kecil, null, 82);
        imagedestroy($kecil);

        return (string) ob_get_clean();
    }

    /**
     * Simpan contoh baru dan hapus contoh lama. Gagal menyimpan tidak
     * menggagalkan halaman; gambar tetap dikirim.
     */
    private static function simpanContoh(string $berkas, string $jpg): void
    {
        foreach (glob(dirname($berkas) . DIRECTORY_SEPARATOR . self::BERKAS_CONTOH . '*.jpg') ?: [] as $lama) {
            @unlink($lama);
        }

        $sementara = $berkas . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (@file_put_contents($sementara, $jpg) !== false && ! @rename($sementara, $berkas)) {
            @unlink($sementara);
        }
    }

    private function ubah(bool $tambah): RedirectResponse
    {
        $ku     = (int) $this->request->getPost('ku');
        $isian  = trim((string) $this->request->getPost('jumlah'));
        $jumlah = preg_match('/^\d{1,4}$/D', $isian) === 1 ? (int) $isian : 0;
        $bib    = new BibCadangan();

        try {
            $hasil = $tambah ? $bib->tambah($ku, $jumlah) : $bib->lepas($ku, $jumlah);
        } catch (DatabaseException $e) {
            log_message('error', 'BIB cadangan gagal disimpan: {pesan}', ['pesan' => $e->getMessage()]);

            $hasil = ['berhasil' => false, 'pesan' => 'BIB cadangan belum ' . ($tambah ? 'dipesan' : 'dilepas') . ' karena data nomor atlet sedang dipakai, misalnya ada pendaftaran yang sedang ditandai Lunas. Tunggu sebentar, lalu coba lagi.'];
        }

        return redirect()->to(self::ALAMAT . '#ku-' . $ku)->with($hasil['berhasil'] ? 'pesan_sukses' : 'pesan_galat', $hasil['pesan']);
    }
}
