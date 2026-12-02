<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Controllers\JadwalController;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\Unggahan;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use Throwable;

/**
 * Jadwal pertandingan di panel admin (F9-07): `admin/jadwal-pertandingan`.
 *
 * - `index`: semua babak dalam satu tabel (urut jadwal, yang belum dijadwalkan
 *   di akhir) dengan isian tanggal (pemilih tanggal Flowbite berbahasa
 *   Indonesia), jam mulai, dan lokasi; alat "Isi berurutan"; sakelar tampil
 *   untuk umum; unduhan PDF per hari.
 * - `simpan`: simpan semua baris sekaligus; bila ada yang salah tidak ada yang tersimpan.
 * - `nomorAcara`: beri nomor acara semua babak terjadwal berurutan mulai
 *   nomor awal (F11-07).
 * - `simpanBabak`: isian jadwal satu babak dari halaman hasil babak.
 * - `pdf`: jadwal satu hari, juga selama halaman publik belum dibuka.
 * - Excel panitia (F12-11, K208): `excel` (jadwal satu baris per seri),
 *   `contoh` (berkas kosong), `unggah` (baca berkas lalu ke pratinjau),
 *   `pratinjau` (baris baru, berubah, sama, dan bermasalah), `simpanImpor`,
 *   dan `batalImpor`. Isi berkas yang sudah dibaca disimpan di sesi admin
 *   sampai disimpan atau dibatalkan; berkasnya sendiri tidak disimpan.
 * - `sesi`: nama dan jam mulai dua sesi per hari serta jam UPP (K209).
 */
class JadwalPertandinganController extends BaseController
{
    /**
     * Kunci sesi admin untuk isi Excel yang menunggu disimpan.
     */
    private const KUNCI_IMPOR = 'impor_jadwal';

    public function index(): string
    {
        $jadwal = new JadwalPertandingan();

        return view('admin/jadwal_pertandingan/index', [
            'babak'  => $jadwal->semua(),
            // Sesi dan UPP (F12-11, K209).
            'sesi'       => SesiLomba::pengaturan(),
            'galatSesi'  => (array) (session('galat_sesi') ?? []),
            'isianSesi'  => (array) (session('isian_sesi') ?? []),
            'adaImpor'   => is_array(session(self::KUNCI_IMPOR)),
            'hari'   => array_keys($jadwal->perHari()),
            'tampil' => JadwalController::tampil(),
            'kini'   => new DateTimeImmutable('now'),
            'galat'  => (array) (session('galat_jadwal') ?? []),
            'isian'  => (array) (session('isian_jadwal') ?? []),
            // Nomor acara (F11-07).
            'acaraAwal' => (string) (session('isian_acara_awal') ?? setting('NomorAcara.awal') ?? 101),
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $isian = $this->request->getPost('babak');
        $isian = is_array($isian) ? $isian : [];
        $galat = (new JadwalPertandingan())->simpanBanyak($isian);

        if ($galat !== []) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#jadwal-babak-' . array_key_first($galat))
                ->with('galat_jadwal', $galat)
                ->with('isian_jadwal', $isian)
                ->with('pesan_galat', 'Jadwal belum tersimpan: ' . count($galat) . ' babak isiannya belum benar. Perbaiki yang ditandai merah, lalu simpan lagi.');
        }

        return redirect()->to('admin/jadwal-pertandingan')->with('pesan_sukses', 'Jadwal pertandingan tersimpan.');
    }

    public function nomorAcara(): RedirectResponse
    {
        $jadwal    = new JadwalPertandingan();
        $terjadwal = count(array_filter($jadwal->semua(), static fn (array $b): bool => $b['tanggal'] !== null));
        $isian     = $this->request->getPost('awal');
        $periksa   = JadwalPertandingan::periksaAwal($isian, $terjadwal);

        if ($periksa['awal'] === null) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#nomor-acara')
                ->with('isian_acara_awal', is_string($isian) ? $isian : '')
                ->with('pesan_galat', 'Nomor acara belum diberi. ' . $periksa['galat']);
        }

        if ($terjadwal === 0) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#nomor-acara')
                ->with('pesan_galat', 'Belum ada babak yang punya tanggal. Isi tanggal babak dan simpan jadwal dulu, lalu beri nomor acara.');
        }

        $jumlah = $jadwal->beriNomorAcara($periksa['awal']);

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#nomor-acara')
            ->with('pesan_sukses', $jumlah . ' babak terjadwal diberi nomor acara ' . $periksa['awal'] . ' sampai ' . ($periksa['awal'] + $jumlah - 1) . '.');
    }

    public function simpanBabak(int $id): RedirectResponse
    {
        if ((new HasilLomba())->babak($id) === null) {
            throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        }

        $isian = [
            'tanggal'   => $this->request->getPost('tanggal'),
            'jam_mulai' => $this->request->getPost('jam_mulai'),
            'lokasi'    => $this->request->getPost('lokasi'),
        ];

        // Isian nomor acara (F11-07); formulir lama tanpa kotak ini tidak mengubahnya.
        if ($this->request->getPost('nomor_acara') !== null) {
            $isian['nomor_acara'] = $this->request->getPost('nomor_acara');
        }
        $galat = (new JadwalPertandingan())->simpan($id, $isian);

        if ($galat !== []) {
            return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#jadwal-babak')
                ->with('galat_jadwal_babak', $galat)
                ->with('isian_jadwal_babak', $isian)
                ->with('pesan_galat', 'Jadwal babak belum tersimpan. ' . implode(' ', $galat));
        }

        return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#jadwal-babak')->with('pesan_sukses', 'Jadwal babak tersimpan.');
    }

    /**
     * Excel jadwal berformat panitia: satu baris per seri, urut tanggal dan waktu.
     */
    public function excel(): DownloadResponse
    {
        return JadwalExcel::ekspor((new JadwalPertandingan())->semua())->unduh('Jadwal_pertandingan_' . date('Ymd') . '.xlsx');
    }

    /**
     * Contoh berkas kosong dengan judul kolom yang sama dan lembar Petunjuk.
     */
    public function contoh(): DownloadResponse
    {
        return JadwalExcel::contoh()->unduh('Contoh_jadwal_pertandingan.xlsx');
    }

    public function unggah(): RedirectResponse
    {
        $kembali = site_url('admin/jadwal-pertandingan') . '#excel-jadwal';
        $berkas  = $this->request->getFile('berkas');

        // Berkas sementara dari PHP; hanya dibaca, tidak disimpan.
        if (! $berkas instanceof UploadedFile || ! Unggahan::dipilih($berkas) || $berkas->getError() !== UPLOAD_ERR_OK || ! is_file($berkas->getTempName())) {
            return redirect()->to($kembali)->with('pesan_galat', 'Berkas Excel belum dipilih. Pilih berkas jadwal (.xlsx), lalu tekan Unggah dan periksa.');
        }

        if (! in_array(strtolower($berkas->getClientExtension()), JadwalExcel::EKSTENSI, true) || $berkas->getSize() > JadwalExcel::UKURAN_MAKSIMAL) {
            return redirect()->to($kembali)->with('pesan_galat', 'Berkas harus Excel (.xlsx atau .xls) atau .csv, paling besar 2 MB.');
        }

        $baca = JadwalExcel::bacaBerkas($berkas->getTempName(), self::tahunAcara());

        if ($baca['galat'] !== null) {
            return redirect()->to($kembali)->with('pesan_galat', 'Jadwal belum dibaca. ' . $baca['galat']);
        }

        session()->set(self::KUNCI_IMPOR, [
            'nama'  => mb_substr($berkas->getClientName(), 0, 120),
            'baris' => $baca['baris'],
        ]);

        return redirect()->to('admin/jadwal-pertandingan/impor');
    }

    public function pratinjau(): RedirectResponse|string
    {
        $impor = session(self::KUNCI_IMPOR);

        if (! is_array($impor) || ! is_array($impor['baris'] ?? null)) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#excel-jadwal')->with('pesan_galat', 'Belum ada berkas Excel yang menunggu disimpan. Unggah berkas jadwal dulu.');
        }

        $rencana = (new ImporJadwal())->rencana($impor['baris']);

        return view('admin/jadwal_pertandingan/impor', [
            'nama'      => (string) ($impor['nama'] ?? ''),
            'baris'     => $rencana['baris'],
            'ringkasan' => $rencana['ringkasan'],
            'babakBaru' => count(array_filter($rencana['babak'], static fn (array $b): bool => $b['babak_id'] === null)),
        ]);
    }

    public function simpanImpor(): RedirectResponse
    {
        $impor = session(self::KUNCI_IMPOR);

        if (! is_array($impor) || ! is_array($impor['baris'] ?? null)) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#excel-jadwal')->with('pesan_galat', 'Belum ada berkas Excel yang menunggu disimpan. Unggah berkas jadwal dulu.');
        }

        try {
            $jumlah = (new ImporJadwal())->simpan($impor['baris']);
        } catch (Throwable $e) {
            log_message('error', 'Impor jadwal gagal: ' . $e->getMessage());

            return redirect()->to('admin/jadwal-pertandingan/impor')->with('pesan_galat', 'Jadwal belum tersimpan dan tidak ada yang berubah. Coba simpan lagi. Bila masih gagal, muat ulang halaman lalu unggah berkasnya lagi.');
        }

        session()->remove(self::KUNCI_IMPOR);

        if ($jumlah['baris'] === 0) {
            return redirect()->to('admin/jadwal-pertandingan')->with('pesan_sukses', 'Tidak ada yang diubah: semua baris sudah sama dengan jadwal web' . ($jumlah['dilewati'] > 0 ? ' atau bermasalah.' : '.'));
        }

        $pesan = $jumlah['baris'] . ' baris jadwal dari Excel tersimpan';
        $pesan .= $jumlah['babak_baru'] > 0 ? ', termasuk ' . $jumlah['babak_baru'] . ' babak baru.' : '.';
        $pesan .= $jumlah['dilewati'] > 0 ? ' ' . $jumlah['dilewati'] . ' baris bermasalah dilewati.' : '';

        return redirect()->to('admin/jadwal-pertandingan')->with('pesan_sukses', $pesan);
    }

    public function batalImpor(): RedirectResponse
    {
        session()->remove(self::KUNCI_IMPOR);

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#excel-jadwal')->with('pesan_sukses', 'Unggahan Excel dibatalkan. Jadwal tidak berubah.');
    }

    /**
     * Nama dan jam mulai dua sesi per hari, serta jam UPP (K209).
     */
    public function sesi(): RedirectResponse
    {
        $isian   = [];

        foreach (['nama1', 'jam1', 'nama2', 'jam2', 'jam_upp'] as $kunci) {
            $nilai         = $this->request->getPost($kunci);
            $isian[$kunci] = is_string($nilai) ? $nilai : '';
        }

        $periksa = SesiLomba::periksa($isian);

        if ($periksa['galat'] !== []) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#sesi-lomba')
                ->with('galat_sesi', $periksa['galat'])
                ->with('isian_sesi', $isian)
                ->with('pesan_galat', 'Sesi belum tersimpan. Perbaiki isian yang ditandai merah.');
        }

        SesiLomba::simpan($periksa['data']);

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#sesi-lomba')->with('pesan_sukses', 'Sesi lomba tersimpan.');
    }

    public function pdf(string $tanggal): ResponseInterface
    {
        $perHari = (new JadwalPertandingan())->perHari();

        if (! isset($perHari[$tanggal])) {
            throw PageNotFoundException::forPageNotFound('Belum ada babak di tanggal ini.');
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanJadwal::namaBerkas($tanggal) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody((new UnduhanJadwal($tanggal, $perHari[$tanggal]))->pdf());
    }

    /**
     * Tahun untuk tanggal Excel tanpa tahun ("9 Des"): tahun mulai acara, atau tahun ini.
     */
    private static function tahunAcara(): int
    {
        $mulai = setting('Acara.tanggal_mulai');

        return is_string($mulai) && preg_match('/^(\d{4})-/', $mulai, $c) === 1 ? (int) $c[1] : (int) date('Y');
    }
}
