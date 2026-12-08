<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pengaturan > Akun juri dan wasit: `/admin/pengaturan/akun-juri` (F11-16,
 * K181, K223), pola halaman daftar data.
 *
 * Admin membuat satu akun per juri atau wasit (pilihan peran saat dibuat),
 * mengganti nama, nama pengguna, atau kata sandinya, dan menghapusnya. Akun
 * juri hanya bisa membuka Lembar juri dan Akun miliknya, akun wasit hanya
 * Isian wasit dan Akun (`AdminFilter`), jadi halaman ini tidak terbuka untuk
 * keduanya.
 *
 * - Hanya baris berperan `juri` atau `wasit` yang bisa diubah atau dihapus di
 *   sini; ID akun admin dijawab "tidak ditemukan". Akun admin tetap dibuat
 *   lewat `php spark admin:buat`. Peran tidak diubah setelah akun dibuat (K181).
 * - Mengganti kata sandi atau menghapus akun mengeluarkan juri atau wasit
 *   yang sedang masuk dengan akun itu pada permintaan berikutnya (K67, `SesiAdmin`).
 * - Kata sandi tidak pernah ditampilkan atau diisi ulang di formulir.
 */
class AkunJuriController extends BaseController
{
    public const ALAMAT = 'admin/pengaturan/akun-juri';

    private AdminModel $akun;

    public function __construct()
    {
        $this->akun = model(AdminModel::class);
    }

    public function index(): string
    {
        return view('admin/pengaturan/akun_juri/index', [
            'daftar' => $this->akun->daftarJuriWasit(),
        ]);
    }

    public function tambah(): string
    {
        $peran = (string) $this->request->getGet('peran');

        return $this->formulir(null, ['nama' => '', 'nama_pengguna' => '', 'peran' => isset(AdminModel::PERAN_TERBATAS[$peran]) ? $peran : AdminModel::PERAN_JURI]);
    }

    public function buat(): ResponseInterface|string
    {
        [$isian, $sandi, $ulangi] = $this->bacaIsian();
        $peran                    = (string) $this->request->getPost('peran');
        $galat                    = $this->periksa($isian, $sandi, $ulangi, true, null);

        if (! isset(AdminModel::PERAN_TERBATAS[$peran])) {
            $galat['peran'] = 'Pilih peran akun: Juri atau Wasit.';
        }

        if ($galat !== []) {
            return $this->formulir(null, $isian + ['peran' => $peran], $galat);
        }

        $berhasil = $this->akun->insert($isian + ['peran' => $peran, 'sandi' => $sandi]);

        if ($berhasil === false) {
            return $this->formulir(null, $isian + ['peran' => $peran], $this->akun->errors());
        }

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Akun dibuat', [], 'sukses', 'Akun ' . self::namaPeran($peran) . ' "' . $isian['nama_pengguna'] . '" sudah dibuat. Berikan nama pengguna dan kata sandinya kepada ' . $isian['nama'] . '.'));
    }

    public function ubah(int $id): RedirectResponse|string
    {
        $juri = $this->akun->cariJuriWasit($id);

        if ($juri === null) {
            return $this->tidakDitemukan();
        }

        return $this->formulir($juri, ['nama' => (string) $juri['nama'], 'nama_pengguna' => (string) $juri['nama_pengguna'], 'peran' => (string) $juri['peran']]);
    }

    public function perbarui(int $id): ResponseInterface|string
    {
        $juri = $this->akun->cariJuriWasit($id);

        if ($juri === null) {
            return $this->tidakDitemukan();
        }

        [$isian, $sandi, $ulangi] = $this->bacaIsian();
        $nama                     = self::namaPeran((string) $juri['peran']);
        $gantiSandi               = $sandi !== '' || $ulangi !== '';
        $galat                    = $this->periksa($isian, $sandi, $ulangi, $gantiSandi, $id);

        if ($galat !== []) {
            return $this->formulir($juri, $isian + ['peran' => (string) $juri['peran']], $galat);
        }

        // Peran tidak ikut diubah (K181).
        $data = $isian + ($gantiSandi ? ['sandi' => $sandi] : []);

        if (! $this->akun->update($id, $data)) {
            return $this->formulir($juri, $isian + ['peran' => (string) $juri['peran']], $this->akun->errors());
        }

        $pesan = 'Akun ' . $nama . ' "' . $isian['nama_pengguna'] . '" sudah diubah.';

        if ($gantiSandi) {
            $pesan .= ' Kata sandinya diganti, jadi ' . $nama . ' yang sedang masuk dengan akun ini diminta masuk lagi dengan kata sandi baru.';
        }

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Akun diubah', [], 'sukses', $pesan));
    }

    public function hapus(int $id): RedirectResponse
    {
        $juri = $this->akun->cariJuriWasit($id);

        if ($juri === null) {
            return $this->tidakDitemukan();
        }

        $this->akun->delete($id);

        $tetap = $juri['peran'] === AdminModel::PERAN_WASIT ? 'Hasil yang sudah diisinya tetap tersimpan.' : 'Foto lembar juri yang sudah diunggahnya tetap tersimpan.';

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Akun dihapus', [], 'sukses', 'Akun ' . self::namaPeran((string) $juri['peran']) . ' "' . $juri['nama_pengguna'] . '" sudah dihapus. ' . $tetap));
    }

    /**
     * "juri" atau "wasit" untuk pesan.
     */
    public static function namaPeran(string $peran): string
    {
        return mb_strtolower(AdminModel::PERAN_TERBATAS[$peran] ?? 'juri');
    }

    /**
     * @return array{0: array{nama: string, nama_pengguna: string}, 1: string, 2: string}
     */
    private function bacaIsian(): array
    {
        return [
            [
                'nama'          => trim((string) $this->request->getPost('nama')),
                'nama_pengguna' => AdminModel::normalkanNamaPengguna((string) $this->request->getPost('nama_pengguna')),
            ],
            (string) $this->request->getPost('sandi'),
            (string) $this->request->getPost('ulangi_sandi'),
        ];
    }

    /**
     * Pesan per kotak; kosong bila semua benar.
     *
     * @param array{nama: string, nama_pengguna: string} $isian
     *
     * @return array<string, string>
     */
    private function periksa(array $isian, string $sandi, string $ulangi, bool $periksaSandi, ?int $idSendiri): array
    {
        $galat = $this->akun->periksaIsian($isian + ($periksaSandi ? ['sandi' => $sandi] : []), false, $idSendiri);

        if ($isian['nama'] === '') {
            $galat['nama'] = 'Nama belum diisi. Tulis nama juri atau wasit, misalnya Pak Budi (juri lompat jauh).';
        }

        if ($periksaSandi && ! isset($galat['sandi']) && $ulangi !== $sandi) {
            $galat['ulangi_sandi'] = 'Kedua kata sandi tidak sama. Ketik kata sandi yang sama di kedua kotak.';
        }

        return $galat;
    }

    /**
     * @param array<string, mixed>|null $juri  akun yang diubah, `null` untuk akun baru
     * @param array<string, string>     $isian nama, nama_pengguna, peran
     * @param array<string, string>     $galat
     */
    private function formulir(?array $juri, array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/akun_juri/formulir', [
            'juri'  => $juri,
            'isian' => $isian,
            'galat' => $galat,
        ]);
    }

    private function tidakDitemukan(): RedirectResponse
    {
        return redirect()->to(self::ALAMAT)->with(
            'pesan_galat',
            'Akun juri atau wasit itu tidak ditemukan, mungkin sudah dihapus. Pilih akun dari daftar di bawah.',
        );
    }
}
