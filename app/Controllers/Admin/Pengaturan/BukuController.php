<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\HariLomba\PengaturanBuku;
use App\Libraries\Panel\JendelaPesan;
use App\Libraries\Panel\PilPengaturan;
use App\Libraries\Unggahan;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;

/**
 * Pengaturan > Buku (F15-18, K294): sampul Buku Acara dan Buku Hasil, teks
 * kaki, logo kop Buku Hasil, kota, dan sampai dua penanda tangan. Kunci
 * `Buku.*` (`Config\Buku`), dibaca lewat `PengaturanBuku`. Gambar disimpan
 * apa adanya (JPG atau PNG; tanda tangan hanya PNG) di `unggahan/buku/`.
 *
 * Pil (F16-09, K325, `PIL`, `?tab=<kunci>`): Sampul, Kop dan logo, Kaki
 * halaman, Tanda tangan. Formulir membawa isian tersembunyi `tab`; yang
 * diperiksa dan disimpan hanya isian pil itu. Kiriman tanpa `tab` menyimpan
 * semua isian seperti sebelumnya. Simpan kembali ke pil yang sama; isian
 * salah membuka pil tempat isian itu.
 */
class BukuController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/buku';

    /**
     * Pil halaman: kunci => label, isian (kunci `PengaturanBuku::TEKS` dan `GAMBAR`), id bagian.
     *
     * @var array<string, array{label: string, isian?: list<string>, jangkar?: list<string>}>
     */
    public const PIL = [
        'sampul' => [
            'label'   => 'Sampul',
            'isian'   => ['sampul_acara', 'sampul_hasil', 'sampul_lomba'],
            'jangkar' => ['sampul'],
        ],
        'kop' => [
            'label'   => 'Kop dan logo',
            'isian'   => ['logo_kiri', 'logo_kanan'],
            'jangkar' => ['logo-kop'],
        ],
        'kaki' => [
            'label'   => 'Kaki halaman',
            'isian'   => ['kaki'],
            'jangkar' => ['kaki-halaman'],
        ],
        'ttd' => [
            'label'   => 'Tanda tangan',
            'isian'   => ['kota', 'ttd1_jabatan', 'ttd1_nama', 'ttd1_gambar', 'ttd2_jabatan', 'ttd2_nama', 'ttd2_gambar'],
            'jangkar' => ['tanda-tangan'],
        ],
    ];

    public static function pil(): PilPengaturan
    {
        return new PilPengaturan(self::ALAMAT, self::PIL);
    }

    public function index(): string
    {
        return $this->tampilkan(PengaturanBuku::semua());
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $tersimpan = PengaturanBuku::semua();
        $isian     = $tersimpan;
        $galat     = [];
        $pil       = self::pil();
        $kirim     = $pil->dikirim();

        // Isian pil lain tidak ikut kiriman: tidak diperiksa dan tidak disimpan ulang.
        $ikut = static fn (string $kunci): bool => $kirim === null || in_array($kunci, $pil->isian($kirim), true);

        foreach (PengaturanBuku::TEKS as $kunci => [$label, $panjang]) {
            if (! $ikut($kunci)) {
                continue;
            }

            $teks = trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost($kunci)));

            if (mb_strlen($teks) > $panjang) {
                $galat[$kunci] = $label . ' paling banyak ' . $panjang . ' huruf. Sekarang ' . mb_strlen($teks) . ' huruf.';
            }

            $isian[$kunci] = $teks;
        }

        $unggahan = new Unggahan();
        $baru     = [];

        foreach (PengaturanBuku::GAMBAR as $kunci => [$label, $hanyaPng]) {
            $berkas = $ikut($kunci) ? $this->request->getFile($kunci) : null;

            if (! Unggahan::dipilih($berkas)) {
                continue;
            }

            $pesan = $unggahan->periksaDengan($berkas, self::jenis($hanyaPng), PengaturanBuku::BATAS_GAMBAR, 'gambar');

            if ($pesan !== null) {
                $galat[$kunci] = $label . ': ' . $pesan;
            } else {
                $baru[$kunci] = $berkas;
            }
        }

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat, $pil->pilGalat($galat, $kirim));
        }

        // Gambar baru disimpan dulu; bila satu gagal, yang sudah tersimpan dibuang lagi.
        $jalurBaru = [];

        foreach ($baru as $kunci => $berkas) {
            try {
                $jalurBaru[$kunci] = $unggahan->simpanDengan($berkas, PengaturanBuku::FOLDER, self::jenis(PengaturanBuku::GAMBAR[$kunci][1]), PengaturanBuku::BATAS_GAMBAR, 'gambar');
            } catch (RuntimeException $e) {
                array_map($unggahan->hapus(...), $jalurBaru);

                $galat = [$kunci => PengaturanBuku::GAMBAR[$kunci][0] . ': ' . $e->getMessage()];

                return $this->tampilkan($isian, $galat, $pil->pilGalat($galat, $kirim));
            }
        }

        foreach (PengaturanBuku::TEKS as $kunci => $_) {
            if ($ikut($kunci)) {
                setting('Buku.' . $kunci, $isian[$kunci]);
            }
        }

        // Gambar baru mengalahkan centang "Hapus"; berkas lama dibuang setelah pengaturan berubah.
        foreach (array_keys(PengaturanBuku::GAMBAR) as $kunci) {
            $lama = $tersimpan[$kunci];

            if (! $ikut($kunci)) {
                continue;
            }

            if (isset($jalurBaru[$kunci])) {
                setting('Buku.' . $kunci, $jalurBaru[$kunci]);
            } elseif ($this->request->getPost('hapus_' . $kunci) === '1') {
                setting('Buku.' . $kunci, '');
            } else {
                continue;
            }

            if ($lama !== '') {
                $unggahan->hapus($lama);
            }
        }

        $label = array_map(static fn (array $teks): string => $teks[0], PengaturanBuku::TEKS)
            + array_map(static fn (array $gambar): array => [$gambar[0], 'ringkas'], PengaturanBuku::GAMBAR);

        return redirect()->to($kirim === null ? self::ALAMAT : $pil->alamat($kirim))->with('pesan_jendela', JendelaPesan::simpan(
            'Pengaturan buku disimpan',
            JendelaPesan::perubahan($tersimpan, PengaturanBuku::semua(), $label),
        ));
    }

    /**
     * Jenis gambar yang diterima: semua (JPG, PNG) atau hanya PNG.
     *
     * @return array<string, list<string>>
     */
    private static function jenis(bool $hanyaPng): array
    {
        return $hanyaPng ? ['png' => PengaturanBuku::JENIS_GAMBAR['png']] : PengaturanBuku::JENIS_GAMBAR;
    }

    /**
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     * @param string|null           $pilAktif pil yang dibuka; `null` = dari `?tab=`
     */
    private function tampilkan(array $isian, array $galat = [], ?string $pilAktif = null): string
    {
        $pil = self::pil();

        return view('admin/pengaturan/buku', [
            'pil'       => $pil,
            'pilAktif'  => $pil->aktif($pilAktif),
            'isian'     => $isian,
            'galat'     => $galat,
            'tersimpan' => PengaturanBuku::semua(),
            'kakiAwal'  => mb_strtoupper(AcaraController::namaTampil()),
        ]);
    }
}
