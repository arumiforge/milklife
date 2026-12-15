<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Panel\RingkasanDasbor;
use App\Libraries\Panel\TahapBerikutnya;
use App\Libraries\Panel\TujuanLangkah;
use App\Models\LangkahDasborModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Pengaturan > Tahap dasbor: `/admin/pengaturan/tahap-dasbor` (F16-07, K323),
 * untuk tabel `langkah_dasbor` yang mengisi kartu Tahap berikutnya di dasbor.
 *
 * - `index`: formulir tambah langkah dan daftar langkah, masing-masing dengan
 *   keadaan yang tampil di dasbor sekarang.
 * - `buat`, `ubah`, `perbarui`, `hapus` (dengan konfirmasi): judul,
 *   keterangan, tanggal, tautan panel, pemicu, dan keadaan
 *   Otomatis/Selesai/Belum (`LangkahDasborModel::periksa()`). Tautan dipilih
 *   dari daftar berlabel menurut menu (`tujuan`, `TujuanLangkah`) atau
 *   diketik lewat "Jalur lain" (`tautan`, F18-03, K394).
 * - `pindah`: tombol Naik/Turun.
 *
 * Seperti semua halaman Pengaturan, hanya akun admin yang bisa membukanya
 * (`AdminFilter`: akun juri dan wasit dibatasi ke halaman perannya).
 */
class TahapDasborController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/tahap-dasbor';

    private LangkahDasborModel $langkah;

    public function __construct()
    {
        $this->langkah = model(LangkahDasborModel::class);
    }

    public function index(): string
    {
        return $this->tampilkanDaftar(self::isianKosong());
    }

    public function buat(): ResponseInterface|string
    {
        $isian = $this->isianFormulir();

        if (count($this->langkah->semua()) >= LangkahDasborModel::BATAS) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Sudah ada ' . LangkahDasborModel::BATAS . ' langkah. Hapus langkah yang tidak dipakai dulu, lalu tambahkan langkah baru.');
        }

        [$data, $galat] = LangkahDasborModel::periksa($isian);

        if ($galat !== []) {
            return $this->tampilkanDaftar($isian, $galat);
        }

        $data['urutan'] = $this->langkah->urutanBerikutnya();
        $id             = (int) $this->langkah->insert($data);

        return redirect()->to(self::ALAMAT . '#langkah-' . $id)->with('pesan_jendela', pesan_jendela('Langkah ditambahkan', [], 'sukses', 'Langkah "' . $data['judul'] . '" ditambahkan di urutan terakhir.'));
    }

    public function ubah(int $id): ResponseInterface|string
    {
        $baris = $this->langkah->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        return $this->tampilkanFormulir($baris, [
            'judul'      => (string) $baris['judul'],
            'keterangan' => (string) $baris['keterangan'],
            'tanggal'    => (string) ($baris['tanggal'] ?? ''),
            'tautan'     => (string) ($baris['tautan'] ?? ''),
            'pemicu'     => (string) ($baris['pemicu'] ?? ''),
            'keadaan'    => (string) $baris['keadaan'],
        ]);
    }

    public function perbarui(int $id): ResponseInterface|string
    {
        $baris = $this->langkah->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $isian          = $this->isianFormulir();
        [$data, $galat] = LangkahDasborModel::periksa($isian);

        if ($galat !== []) {
            return $this->tampilkanFormulir($baris, $isian, $galat);
        }

        $this->langkah->update($id, $data);

        return redirect()->to(self::ALAMAT . '#langkah-' . $id)->with('pesan_jendela', pesan_jendela('Langkah diubah', [], 'sukses', 'Perubahan langkah "' . $data['judul'] . '" tersimpan.'));
    }

    public function hapus(int $id): RedirectResponse
    {
        $baris = $this->langkah->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $this->langkah->delete($id);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Langkah dihapus', [], 'sukses', 'Langkah "' . $baris['judul'] . '" sudah dihapus.'));
    }

    /**
     * Naik atau turun satu tempat.
     */
    public function pindah(int $id, string $arah): RedirectResponse
    {
        if (! is_array($this->langkah->find($id))) {
            return $this->tidakDitemukan();
        }

        try {
            $pindah = $this->langkah->pindah($id, $arah);
        } catch (RuntimeException) {
            return redirect()->to(self::ALAMAT . '#langkah-' . $id)->with('pesan_galat', 'Urutan belum tersimpan. Coba sekali lagi.');
        }

        if (! $pindah) {
            return redirect()->to(self::ALAMAT . '#langkah-' . $id)->with(
                'pesan_galat',
                $arah === 'naik' ? 'Langkah ini sudah paling atas.' : 'Langkah ini sudah paling bawah.',
            );
        }

        return redirect()->to(self::ALAMAT . '#langkah-' . $id)->with('pesan_sukses', 'Urutan langkah diubah.');
    }

    /**
     * @return array<string, string>
     */
    private static function isianKosong(): array
    {
        return ['judul' => '', 'keterangan' => '', 'tanggal' => '', 'tautan' => '', 'pemicu' => '', 'keadaan' => TahapBerikutnya::OTOMATIS];
    }

    /**
     * Isian formulir. Pilihan `tujuan` (halaman menu atau Tanpa tautan)
     * menggantikan `tautan`; `tautan` yang diketik hanya dipakai untuk
     * "Jalur lain" atau bila `tujuan` tidak dikirim.
     *
     * @return array<string, string>
     */
    private function isianFormulir(): array
    {
        $isian = [];

        foreach (array_keys(self::isianKosong()) as $kunci) {
            $nilai         = $this->request->getPost($kunci);
            $isian[$kunci] = is_string($nilai) ? trim($nilai) : '';
        }

        $tujuan = $this->request->getPost('tujuan');

        if (is_string($tujuan) && trim($tujuan) !== TujuanLangkah::LAIN) {
            $isian['tautan'] = trim($tujuan);
        }

        return $isian;
    }

    /**
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     */
    private function tampilkanDaftar(array $isian, array $galat = []): string
    {
        $baris     = $this->langkah->semua();
        $ringkasan = new RingkasanDasbor();
        $butir     = (new TahapBerikutnya())->langkah($baris, $ringkasan->persiapan(), $ringkasan->angka()['bukti_baru']);

        return view('admin/pengaturan/tahap_dasbor/index', [
            'baris' => $baris,
            'butir' => array_column($butir, null, 'id'),
            'isian' => $isian,
            'galat' => $galat,
        ]);
    }

    /**
     * @param array<string, mixed>  $baris
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     */
    private function tampilkanFormulir(array $baris, array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/tahap_dasbor/formulir', [
            'baris' => $baris,
            'isian' => $isian,
            'galat' => $galat,
        ]);
    }

    private function tidakDitemukan(): RedirectResponse
    {
        return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Langkah itu tidak ditemukan, mungkin sudah dihapus. Pilih dari daftar di bawah.');
    }
}
