<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Istilah;
use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pengaturan > Istilah (F15-12, K273): `/admin/pengaturan/istilah`.
 *
 * - `index`: tabel berkelompok (`Istilah::KELOMPOK`) dengan Label web dan
 *   Label laporan setiap istilah.
 * - `simpan`: simpan semua label. Tombol "Kembalikan bawaan" di setiap baris
 *   mengirim formulir yang sama dengan `kembalikan=<kunci>`: label baris itu
 *   kembali ke bawaan sistem (`Istilah::bawaan()`), label lain yang sudah diketik ikut tersimpan.
 * - `paket`: isi semua label dengan paket Indonesia atau Internasional.
 *
 * Setiap perubahan dicatat di Riwayat (`RiwayatAdmin::ISTILAH`).
 */
class IstilahController extends BaseController
{
    public const ALAMAT = 'admin/pengaturan/istilah';

    public function index(): string
    {
        return $this->tampilkan(Istilah::labelSekarang());
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $lama       = Istilah::labelSekarang();
        $kembalikan = (string) $this->request->getPost('kembalikan');
        $isian      = [];
        $galat      = [];

        foreach ($lama as $kunci => $label) {
            foreach (array_keys(Istilah::JENIS) as $jenis) {
                $kiriman = $this->request->getPost($jenis);
                $nilai   = is_array($kiriman) && isset($kiriman[$kunci]) && is_string($kiriman[$kunci])
                    ? Istilah::rapikan($kiriman[$kunci])
                    : $label[$jenis];

                if ($kunci === $kembalikan) {
                    $nilai = Istilah::bawaan($kunci);
                }

                $isian[$kunci][$jenis] = $nilai;
                $pesan                 = Istilah::periksa($kunci, $nilai);

                if ($pesan !== null) {
                    $galat[$jenis . '-' . $kunci] = Istilah::JENIS[$jenis] . ' ' . Istilah::DAFTAR[$kunci]['istilah'] . ' ' . $pesan;
                }
            }
        }

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat);
        }

        $berubah = self::perubahan($lama, $isian);

        if ($berubah === []) {
            return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Istilah disimpan', [], 'sukses', 'Tidak ada istilah yang berubah.'));
        }

        Istilah::simpan($isian);
        (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::ISTILAH, 'Istilah diubah: ' . implode('; ', $berubah) . '.');

        $pesan = isset(Istilah::DAFTAR[$kembalikan]) && count($berubah) === 1
            ? 'Istilah ' . Istilah::DAFTAR[$kembalikan]['istilah'] . ' kembali ke bawaan.'
            : count($berubah) . ' istilah berubah.';

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Istilah disimpan', $berubah, 'sukses', $pesan));
    }

    /**
     * Pakai paket Indonesia atau Internasional untuk semua label.
     */
    public function paket(): RedirectResponse
    {
        $paket = (string) $this->request->getPost('paket');

        if (! isset(Istilah::PAKET[$paket])) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Paket istilah tidak dikenal. Pilih Pakai paket Indonesia atau Pakai paket Internasional.');
        }

        $lama = Istilah::labelSekarang();
        Istilah::pakaiPaket($paket);
        $berubah = self::perubahan($lama, Istilah::labelSekarang());
        $nama    = Istilah::PAKET[$paket];

        if ($berubah === []) {
            return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Paket ' . $nama . ' dipakai', [], 'sukses', 'Semua istilah sudah memakai paket ' . $nama . '. Tidak ada yang berubah.'));
        }

        (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::ISTILAH, 'Paket istilah ' . $nama . ' dipakai: ' . count($berubah) . ' istilah berubah.');

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Paket ' . $nama . ' dipakai', $berubah, 'sukses', 'Semua label web dan laporan memakai paket ' . $nama . '. Label masih bisa diubah satu per satu.'));
    }

    /**
     * Kalimat perubahan per istilah, misalnya `BIB (nomor atlet): web "BIB" menjadi "COMP"`.
     *
     * @param array<string, array{web: string, laporan: string}> $lama
     * @param array<string, array{web: string, laporan: string}> $baru
     *
     * @return list<string>
     */
    private static function perubahan(array $lama, array $baru): array
    {
        $hasil = [];

        foreach ($lama as $kunci => $label) {
            $bagian = [];

            foreach (['web' => 'web', 'laporan' => 'laporan'] as $jenis => $nama) {
                if ($label[$jenis] !== $baru[$kunci][$jenis]) {
                    $bagian[] = $nama . ' "' . $label[$jenis] . '" menjadi "' . $baru[$kunci][$jenis] . '"';
                }
            }

            if ($bagian !== []) {
                $hasil[] = Istilah::DAFTAR[$kunci]['istilah'] . ': ' . implode(', ', $bagian);
            }
        }

        return $hasil;
    }

    /**
     * @param array<string, array{web: string, laporan: string}> $isian
     * @param array<string, string>                              $galat
     */
    private function tampilkan(array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/istilah', [
            'isian'    => $isian,
            'galat'    => $galat,
            'kelompok' => Istilah::semua(),
            'paket'    => Istilah::paketSekarang(),
            'bawaan'   => Istilah::masihBawaan(),
        ]);
    }
}
