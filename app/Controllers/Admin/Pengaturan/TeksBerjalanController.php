<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Models\TeksBerjalanModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Pengaturan > Teks berjalan: `/admin/pengaturan/teks-berjalan` (F12-06, K202),
 * untuk tabel `teks_berjalan`.
 *
 * - `index`: sakelar, formulir tambah butir, dan daftar butir.
 * - `tampil`: sakelar teks berjalan di halaman publik (`TeksBerjalan.tampil`, bawaan mati).
 * - `buat`, `ubah`, `perbarui`, `hapus`: butir teks (≤ 200 huruf) dan tautan opsionalnya.
 * - `pindah`: tombol Naik/Turun; `aktif`: Sembunyikan/Tampilkan.
 *
 * Teksnya tampil satu baris di bawah kepala halaman publik
 * (`tata_letak/_teks_berjalan`, `aset/js/teks-berjalan.js`).
 */
class TeksBerjalanController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/teks-berjalan';

    private TeksBerjalanModel $butir;

    public function __construct()
    {
        $this->butir = model(TeksBerjalanModel::class);
    }

    public function index(): string
    {
        return $this->tampilkanDaftar(['teks' => '', 'tautan' => '']);
    }

    /**
     * Sakelar teks berjalan di halaman publik.
     */
    public function tampil(): RedirectResponse
    {
        $tampil = $this->request->getPost('tampil') === '1';
        setting('TeksBerjalan.tampil', $tampil);

        if (! $tampil) {
            return redirect()->to(self::ALAMAT . '#sakelar-teks-berjalan')->with('pesan_sukses', 'Teks berjalan disembunyikan dari halaman publik.');
        }

        $pesan = 'Teks berjalan sekarang tampil di halaman publik.';

        if ($this->butir->publik() === []) {
            $pesan .= ' Belum ada teks yang tampil. Tambahkan teks di bawah supaya baris ini muncul.';
        }

        return redirect()->to(self::ALAMAT . '#sakelar-teks-berjalan')->with('pesan_sukses', $pesan);
    }

    public function buat(): ResponseInterface|string
    {
        $isian = $this->isianFormulir();

        if ($this->butir->countAllResults() >= TeksBerjalanModel::BATAS) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Sudah ada ' . TeksBerjalanModel::BATAS . ' teks. Hapus teks yang tidak dipakai dulu, lalu tambahkan teks baru.');
        }

        [$data, $galat] = TeksBerjalanModel::periksa($isian + ['aktif' => '1']);

        if ($galat !== []) {
            return $this->tampilkanDaftar($isian, $galat);
        }

        $data['urutan'] = $this->butir->urutanBerikutnya();
        $id             = (int) $this->butir->insert($data);

        return redirect()->to(self::ALAMAT . '#butir-' . $id)->with('pesan_jendela', pesan_jendela('Teks berjalan ditambahkan', [], 'sukses', $this->pesanTersimpan('Teks ditambahkan di urutan terakhir.')));
    }

    public function ubah(int $id): ResponseInterface|string
    {
        $baris = $this->butir->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        return $this->tampilkanFormulir($baris, [
            'teks'   => (string) $baris['teks'],
            'tautan' => (string) $baris['tautan'],
            'aktif'  => (int) $baris['aktif'] === 1 ? '1' : '',
        ]);
    }

    public function perbarui(int $id): ResponseInterface|string
    {
        $baris = $this->butir->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $isian          = $this->isianFormulir() + ['aktif' => $this->request->getPost('aktif') === '1' ? '1' : ''];
        [$data, $galat] = TeksBerjalanModel::periksa($isian);

        if ($galat !== []) {
            return $this->tampilkanFormulir($baris, $isian, $galat);
        }

        $this->butir->update($id, $data);

        return redirect()->to(self::ALAMAT . '#butir-' . $id)->with('pesan_jendela', pesan_jendela('Teks berjalan diubah', [], 'sukses', $this->pesanTersimpan('Perubahan teks tersimpan.')));
    }

    public function hapus(int $id): RedirectResponse
    {
        $baris = $this->butir->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $this->butir->delete($id);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Teks berjalan dihapus', [], 'sukses', 'Teks "' . self::ringkas((string) $baris['teks']) . '" sudah dihapus.'));
    }

    /**
     * Naik atau turun satu tempat.
     */
    public function pindah(int $id, string $arah): RedirectResponse
    {
        if (! is_array($this->butir->find($id))) {
            return $this->tidakDitemukan();
        }

        try {
            $pindah = $this->butir->pindah($id, $arah);
        } catch (RuntimeException) {
            return redirect()->to(self::ALAMAT . '#butir-' . $id)->with('pesan_galat', 'Urutan belum tersimpan. Coba sekali lagi.');
        }

        if (! $pindah) {
            return redirect()->to(self::ALAMAT . '#butir-' . $id)->with(
                'pesan_galat',
                $arah === 'naik' ? 'Teks ini sudah paling atas.' : 'Teks ini sudah paling bawah.',
            );
        }

        return redirect()->to(self::ALAMAT . '#butir-' . $id)->with('pesan_sukses', 'Urutan teks diubah.');
    }

    /**
     * Tampilkan atau sembunyikan dari halaman publik.
     */
    public function aktif(int $id): RedirectResponse
    {
        $baris = $this->butir->find($id);

        if (! is_array($baris)) {
            return $this->tidakDitemukan();
        }

        $aktif = (int) $baris['aktif'] === 1 ? 0 : 1;
        $this->butir->update($id, ['aktif' => $aktif]);

        return redirect()->to(self::ALAMAT . '#butir-' . $id)->with(
            'pesan_sukses',
            'Teks "' . self::ringkas((string) $baris['teks']) . '" ' . ($aktif === 1 ? 'tampil lagi.' : 'disembunyikan.'),
        );
    }

    /**
     * Pesan sukses, ditambah pengingat bila sakelar masih mati.
     */
    private function pesanTersimpan(string $pesan): string
    {
        return TeksBerjalanModel::tampil()
            ? $pesan
            : $pesan . ' Teks berjalan belum tampil untuk umum sampai sakelarnya dinyalakan.';
    }

    /**
     * Potongan awal teks untuk pesan.
     */
    private static function ringkas(string $teks): string
    {
        return mb_strlen($teks) > 50 ? rtrim(mb_substr($teks, 0, 50)) . '…' : $teks;
    }

    /**
     * @return array{teks: string, tautan: string}
     */
    private function isianFormulir(): array
    {
        $teks   = $this->request->getPost('teks');
        $tautan = $this->request->getPost('tautan');

        return [
            'teks'   => is_string($teks) ? trim($teks) : '',
            'tautan' => is_string($tautan) ? trim($tautan) : '',
        ];
    }

    /**
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     */
    private function tampilkanDaftar(array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/teks_berjalan/index', [
            'butir'   => $this->butir->semua(),
            'publik'  => $this->butir->publik(),
            'tampil'  => TeksBerjalanModel::tampil(),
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
        return view('admin/pengaturan/teks_berjalan/formulir', [
            'baris' => $baris,
            'isian' => $isian,
            'galat' => $galat,
        ]);
    }

    private function tidakDitemukan(): RedirectResponse
    {
        return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Teks itu tidak ditemukan, mungkin sudah dihapus. Pilih dari daftar di bawah.');
    }
}
