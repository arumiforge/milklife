<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\SvgAman;
use App\Libraries\Unggahan;
use App\Models\SponsorModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Pengaturan > Sponsor: `/admin/pengaturan/sponsor` (F15-40), untuk tabel
 * `sponsor`.
 *
 * - `index`: formulir tambah sponsor dan daftar sponsor.
 * - `buat`, `ubah`, `perbarui`: nama, logo (PNG, JPG, WEBP, atau SVG aman,
 *   paling besar 1 MB), tautan `https://` opsional, dan sakelar tampil.
 * - `hapus`: dengan konfirmasi; berkas logonya ikut dihapus.
 * - `pindah`: tombol Naik/Turun; `tampil`: Sembunyikan/Tampilkan.
 *
 * Logo raster dikecilkan sampai sisi terpanjang `SponsorModel::SISI_LOGO`.
 * SVG yang berisi skrip, atribut peristiwa, atau tautan ke luar ditolak
 * (`SvgAman`). Sponsor yang tampil muncul di bagian "Didukung oleh" di atas
 * kaki halaman publik (`tata_letak/_sponsor`).
 */
class SponsorController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/sponsor';

    private SponsorModel $sponsor;

    public function __construct()
    {
        $this->sponsor = model(SponsorModel::class);
    }

    public function index(): string
    {
        return $this->tampilkanDaftar(['nama' => '', 'tautan' => '']);
    }

    public function buat(): ResponseInterface|string
    {
        if ($this->sponsor->countAllResults() >= SponsorModel::BATAS) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Sudah ada ' . SponsorModel::BATAS . ' sponsor. Hapus sponsor yang tidak dipakai dulu, lalu tambahkan yang baru.');
        }

        $isian          = $this->isianFormulir();
        [$data, $galat] = SponsorModel::periksa($isian + ['tampil' => '1']);
        $berkas         = $this->request->getFile('logo');

        if (! Unggahan::dipilih($berkas)) {
            $galat['logo'] = 'Logo belum dipilih. Pilih berkas PNG, JPG, WEBP, atau SVG, paling besar 1 MB.';
        } elseif (($pesan = $this->periksaLogo($berkas)) !== null) {
            $galat['logo'] = $pesan;
        }

        if ($galat !== []) {
            return $this->tampilkanDaftar($isian, $galat);
        }

        try {
            $data['logo'] = $this->simpanLogo($berkas);
        } catch (RuntimeException $e) {
            return $this->tampilkanDaftar($isian, ['logo' => $e->getMessage()]);
        }

        $data['urutan'] = $this->sponsor->urutanBerikutnya();
        $id             = (int) $this->sponsor->insert($data);

        return redirect()->to(self::ALAMAT . '#sponsor-' . $id)->with('pesan_jendela', pesan_jendela('Sponsor ditambahkan', [], 'sukses', 'Sponsor "' . $data['nama'] . '" ditambahkan di urutan terakhir.'));
    }

    public function ubah(int $id): ResponseInterface|string
    {
        $baris = $this->sponsor->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        return $this->tampilkanFormulir($baris, [
            'nama'   => (string) $baris['nama'],
            'tautan' => (string) $baris['tautan'],
            'tampil' => (int) $baris['tampil'] === 1 ? '1' : '',
        ]);
    }

    public function perbarui(int $id): ResponseInterface|string
    {
        $baris = $this->sponsor->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $isian          = $this->isianFormulir() + ['tampil' => $this->request->getPost('tampil') === '1' ? '1' : ''];
        [$data, $galat] = SponsorModel::periksa($isian);
        $berkas         = $this->request->getFile('logo');
        $logoBaru       = Unggahan::dipilih($berkas);

        if ($logoBaru && ($pesan = $this->periksaLogo($berkas)) !== null) {
            $galat['logo'] = $pesan;
        }

        if ($galat !== []) {
            return $this->tampilkanFormulir($baris, $isian, $galat);
        }

        if ($logoBaru) {
            try {
                $data['logo'] = $this->simpanLogo($berkas);
            } catch (RuntimeException $e) {
                return $this->tampilkanFormulir($baris, $isian, ['logo' => $e->getMessage()]);
            }
        }

        $this->sponsor->update($id, $data);

        if ($logoBaru) {
            (new Unggahan())->hapus((string) $baris['logo']);
        }

        return redirect()->to(self::ALAMAT . '#sponsor-' . $id)->with('pesan_jendela', pesan_jendela('Sponsor diubah', [], 'sukses', 'Perubahan sponsor "' . $data['nama'] . '" tersimpan.'));
    }

    public function hapus(int $id): RedirectResponse
    {
        $baris = $this->sponsor->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $this->sponsor->delete($id);
        (new Unggahan())->hapus((string) $baris['logo']);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Sponsor dihapus', [], 'sukses', 'Sponsor "' . $baris['nama'] . '" sudah dihapus.'));
    }

    /**
     * Naik atau turun satu tempat.
     */
    public function pindah(int $id, string $arah): RedirectResponse
    {
        if (! is_array($this->sponsor->find($id))) {
            return $this->tidakDitemukan();
        }

        try {
            $pindah = $this->sponsor->pindah($id, $arah);
        } catch (RuntimeException) {
            return redirect()->to(self::ALAMAT . '#sponsor-' . $id)->with('pesan_galat', 'Urutan belum tersimpan. Coba sekali lagi.');
        }

        if (! $pindah) {
            return redirect()->to(self::ALAMAT . '#sponsor-' . $id)->with(
                'pesan_galat',
                $arah === 'naik' ? 'Sponsor ini sudah paling atas.' : 'Sponsor ini sudah paling bawah.',
            );
        }

        return redirect()->to(self::ALAMAT . '#sponsor-' . $id)->with('pesan_sukses', 'Urutan sponsor diubah.');
    }

    /**
     * Tampilkan atau sembunyikan dari halaman publik.
     */
    public function tampil(int $id): RedirectResponse
    {
        $baris = $this->sponsor->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $tampil = (int) $baris['tampil'] === 1 ? 0 : 1;
        $this->sponsor->update($id, ['tampil' => $tampil]);

        return redirect()->to(self::ALAMAT . '#sponsor-' . $id)->with(
            'pesan_sukses',
            'Sponsor "' . $baris['nama'] . '" ' . ($tampil === 1 ? 'tampil lagi.' : 'disembunyikan.'),
        );
    }

    /**
     * Pesan galat logo, atau `null` bila sah. SVG juga diperiksa isinya.
     */
    private function periksaLogo(UploadedFile $berkas): ?string
    {
        $pesan = (new Unggahan())->periksaDengan($berkas, SponsorModel::JENIS_LOGO, SponsorModel::BATAS_LOGO, 'logo');

        if ($pesan !== null) {
            return $pesan;
        }

        if (@getimagesize($berkas->getTempName()) !== false) {
            return null;
        }

        return SvgAman::periksa((string) file_get_contents($berkas->getTempName()));
    }

    /**
     * Simpan logo yang sudah lolos `periksaLogo()` dan kembalikan jalurnya.
     *
     * @throws RuntimeException Bila gagal disimpan.
     */
    private function simpanLogo(UploadedFile $berkas): string
    {
        $unggahan = new Unggahan();
        $jalur    = $unggahan->simpanDengan($berkas, SponsorModel::FOLDER, SponsorModel::JENIS_LOGO, SponsorModel::BATAS_LOGO, 'logo');
        $penuh    = $unggahan->jalurPenuh($jalur);

        if ($penuh !== null && ! str_ends_with($jalur, '.svg')) {
            Unggahan::kecilkanGambar($penuh, SponsorModel::SISI_LOGO);
        }

        return $jalur;
    }

    /**
     * @return array{nama: string, tautan: string}
     */
    private function isianFormulir(): array
    {
        $nama   = $this->request->getPost('nama');
        $tautan = $this->request->getPost('tautan');

        return [
            'nama'   => is_string($nama) ? trim($nama) : '',
            'tautan' => is_string($tautan) ? trim($tautan) : '',
        ];
    }

    /**
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     */
    private function tampilkanDaftar(array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/sponsor/index', [
            'sponsor' => $this->sponsor->semua(),
            'isian'   => $isian,
            'galat'   => $galat,
        ]);
    }

    /**
     * @param array<string, mixed>  $baris
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     */
    private function tampilkanFormulir(array $baris, array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/sponsor/formulir', [
            'baris' => $baris,
            'isian' => $isian,
            'galat' => $galat,
        ]);
    }

    private function tidakDitemukan(): RedirectResponse
    {
        return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Sponsor itu tidak ditemukan, mungkin sudah dihapus. Pilih dari daftar di bawah.');
    }
}
