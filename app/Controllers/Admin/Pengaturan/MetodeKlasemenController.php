<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Hasil\DokumenHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\MetodeKlasemen;
use App\Libraries\Panel\JendelaPesan;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pengaturan > Hasil (F9-11, K140 butir 7a; F11-02, K172 butir 2):
 * `GET|POST /admin/pengaturan/hasil`.
 *
 * - Metode klasemen juara umum: **Medali** (bawaan, juknis bagian 11) atau
 *   **Poin per peringkat** dengan poin peringkat 1–8 yang bisa diubah (bawaan
 *   7-5-4-3-2-1-0-0). Disimpan di `Klasemen.metode` dan `Klasemen.poin`.
 * - Susunan klasemen: setiap kelompok umur diberi nomor klasemen; kelompok
 *   umur bernomor sama digabung (misalnya KU 8 dan KU 10). Disimpan di
 *   `Klasemen.gabungan`. Bila isian `klasemen` tidak dikirim, gabungan lama
 *   tidak berubah.
 *
 * - Isi dokumen hasil (F17-27, K351): tanda CR dan teks "Peringkat gabungan
 *   semua heat" di dokumen (`DokumenHasil`, `DokumenHasil.*`).
 *
 * Dibaca `HasilLomba::klasemen()` untuk halaman klasemen admin, publik,
 * unduhan, videotron, dan FAQ.
 */
class MetodeKlasemenController extends BaseController
{
    /**
     * Label sakelar di jendela perubahan.
     */
    private const NYALA = ['1' => 'Tampil', '0' => 'Tidak tampil'];

    /**
     * Sakelar isi dokumen hasil sebagai '1'/'0' untuk jendela perubahan (F17-27).
     *
     * @return array{tanda_rekor: string, teks_gabungan: string}
     */
    private static function sakelarDokumen(): array
    {
        return ['tanda_rekor' => DokumenHasil::tandaRekor() ? '1' : '0', 'teks_gabungan' => DokumenHasil::teksGabungan() ? '1' : '0'];
    }

    public function index(): string
    {
        return $this->tampilkan(MetodeKlasemen::metode(), array_map('strval', MetodeKlasemen::poin()), self::nomorKlasemen(MetodeKlasemen::susunan()));
    }

    public function simpan(): ResponseInterface|string
    {
        $metode   = trim((string) $this->request->getPost('metode'));
        $poin     = $this->request->getPost('poin');
        $poin     = is_array($poin) ? array_values(array_map(static fn (mixed $p): string => is_scalar($p) ? trim((string) $p) : '', $poin)) : [];
        $galat    = MetodeKlasemen::periksa($metode, $poin);
        $isianKu  = $this->request->getPost('klasemen');
        $gabungan = null;
        $nomor    = self::nomorKlasemen(MetodeKlasemen::susunan());

        if (is_array($isianKu)) {
            $periksa  = MetodeKlasemen::periksaGabungan($isianKu, array_keys($nomor));
            $galat   += $periksa['galat'];
            $gabungan = $periksa['gabungan'];

            foreach (array_keys($nomor) as $id) {
                $nomor[$id] = is_scalar($isianKu[$id] ?? null) ? trim((string) $isianKu[$id]) : '';
            }
        }

        if ($galat !== []) {
            return $this->tampilkan($metode, $poin, $nomor, $galat);
        }

        $lama = ['metode' => MetodeKlasemen::metode(), 'poin' => MetodeKlasemen::poin(), 'gabungan' => (string) json_encode(MetodeKlasemen::susunan()), 'status' => MetodeKlasemen::status()] + self::sakelarDokumen();

        MetodeKlasemen::simpan($metode, $poin);

        if ($this->statusKiriman() !== null) {
            MetodeKlasemen::simpanStatus((string) $this->statusKiriman());
        }

        if ($gabungan !== null) {
            MetodeKlasemen::simpanGabungan($gabungan);
        }

        // Isi dokumen hasil (F17-27, K351); hanya bila bagiannya ikut terkirim.
        if ($this->request->getPost('dokumen') === '1') {
            DokumenHasil::simpan($this->request->getPost('tanda_rekor') === '1', $this->request->getPost('teks_gabungan') === '1');
        }

        $baru = ['metode' => MetodeKlasemen::metode(), 'poin' => MetodeKlasemen::poin(), 'gabungan' => (string) json_encode(MetodeKlasemen::susunan()), 'status' => MetodeKlasemen::status()] + self::sakelarDokumen();

        return redirect()->to('admin/pengaturan/hasil')->with('pesan_jendela', JendelaPesan::simpan(
            'Pengaturan hasil disimpan',
            JendelaPesan::perubahan($lama, $baru, [
                'metode'   => ['Metode klasemen', Klasemen::METODE],
                'poin'     => 'Poin per peringkat',
                'gabungan' => ['Gabungan kelompok umur di klasemen', 'ringkas'],
                'status'   => ['Status klasemen', Klasemen::STATUS],
                'tanda_rekor'   => ['Tanda CR di dokumen', self::NYALA],
                'teks_gabungan' => ['Teks peringkat gabungan di dokumen', self::NYALA],
            ]),
            'Metode klasemen: ' . Klasemen::METODE[$metode] . '.',
        ));
    }

    /**
     * Nomor klasemen (mulai 1) per id kelompok umur, urut kelompok umur.
     *
     * @param list<array{kunci: string, label: string, kelompok_umur_id: list<int>}> $susunan
     *
     * @return array<int, string>
     */
    private static function nomorKlasemen(array $susunan): array
    {
        $nomor = [];

        foreach ($susunan as $i => $s) {
            foreach ($s['kelompok_umur_id'] as $id) {
                $nomor[$id] = (string) ($i + 1);
            }
        }

        $urut = [];

        foreach (self::kelompokUmur() as $id => $nama) {
            $urut[$id] = $nomor[$id] ?? '';
        }

        return $urut;
    }

    /**
     * @return array<int, string> id => nama, urutan Pengaturan > Kelompok umur
     */
    private static function kelompokUmur(): array
    {
        return array_map('strval', array_column(db_connect()->table('kelompok_umur')->select('id, nama')->orderBy('urutan')->orderBy('id')->get()->getResultArray(), 'nama', 'id'));
    }

    /**
     * @param list<string>          $poin
     * @param array<int, string>    $nomor nomor klasemen per id kelompok umur
     * @param array<string, string> $galat
     */
    private function tampilkan(string $metode, array $poin, array $nomor, array $galat = []): string
    {
        return view('admin/pengaturan/hasil', [
            'metode'       => $metode,
            'poin'         => array_pad(array_slice($poin, 0, Klasemen::PERINGKAT_POIN), Klasemen::PERINGKAT_POIN, ''),
            'kelompokUmur' => self::kelompokUmur(),
            'nomor'        => $nomor,
            'susunan'      => MetodeKlasemen::susunan(),
            'galat'        => $galat,
            // Status klasemen dan nomor yang belum selesai (F17-10, K337).
            'status'       => $this->statusKiriman() ?? MetodeKlasemen::status(),
            'belum'        => (new HasilLomba())->nomorBelumSelesai(),
            'dokumen'      => [
                'tanda_rekor'   => $this->request->getPost('dokumen') === '1' ? $this->request->getPost('tanda_rekor') === '1' : DokumenHasil::tandaRekor(),
                'teks_gabungan' => $this->request->getPost('dokumen') === '1' ? $this->request->getPost('teks_gabungan') === '1' : DokumenHasil::teksGabungan(),
            ],
        ]);
    }

    /**
     * Status klasemen yang dikirim formulir, atau null bila tidak dikirim atau tidak sah.
     */
    private function statusKiriman(): ?string
    {
        $status = $this->request->getPost('status_klasemen');

        return is_string($status) && isset(Klasemen::STATUS[$status]) ? $status : null;
    }
}
