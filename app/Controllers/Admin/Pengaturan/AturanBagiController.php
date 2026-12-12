<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Hasil\AturanBagi;
use App\Libraries\Panel\JendelaPesan;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pengaturan > Aturan bagi babak: `/admin/pengaturan/aturan-bagi` (F17-25,
 * K350). Aturan pembagian heat dan lintasan babak lanjutan (Semi final,
 * Final, dan lainnya) menurut nama nomor, jenis babak, dan banyak heat;
 * dibaca `SeriLintasan` lewat `AturanBagi::pilih()`.
 *
 * - `index`: daftar aturan urut prioritas, satu baris kosong untuk aturan baru.
 * - `simpan`: periksa (`AturanBagi::periksa()`), urutkan menurut isian
 *   Prioritas, lalu simpan. Baris bercentang Hapus dibuang.
 * - `bawaan`: kembali ke aturan bawaan panitia (`AturanBagi::BAWAAN`).
 *
 * Aturan berlaku untuk Bagi otomatis dan Susun babak berikut berikutnya;
 * daftar heat yang sudah dibagi tidak berubah.
 */
class AturanBagiController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/aturan-bagi';

    public function index(): string
    {
        return $this->tampilkan(array_map(self::keIsian(...), AturanBagi::semua()));
    }

    public function simpan(): ResponseInterface|string
    {
        $kiriman = $this->request->getPost('aturan');
        $isian   = [];

        foreach (is_array($kiriman) ? array_values($kiriman) : [] as $i => $b) {
            if (is_array($b)) {
                $isian[] = array_map(static fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '', $b) + ['_asal' => (string) $i];
            }
        }

        // Urutan dari isian Prioritas; kosong = tetap di tempatnya.
        usort($isian, static fn (array $x, array $y): int => [self::posisi($x), (int) $x['_asal']] <=> [self::posisi($y), (int) $y['_asal']]);

        $periksa = AturanBagi::periksa($isian);

        if ($periksa['galat'] !== []) {
            return $this->tampilkan($isian, $periksa['galat']);
        }

        $lama = AturanBagi::semua();
        AturanBagi::simpan($periksa['aturan']);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', JendelaPesan::simpan(
            'Aturan bagi babak disimpan',
            $lama === $periksa['aturan'] ? [] : [count($periksa['aturan']) . ' aturan tersimpan, urut prioritas, ' . count(array_filter($periksa['aturan'], static fn (array $a): bool => $a['aktif'])) . ' aktif.'],
            'Berlaku untuk Bagi otomatis dan Susun babak berikut sesudah ini. Daftar heat yang sudah dibagi tidak berubah.',
        ));
    }

    public function bawaan(): ResponseInterface
    {
        AturanBagi::simpan(AturanBagi::BAWAAN);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', JendelaPesan::simpan(
            'Aturan bawaan dipakai lagi',
            [count(AturanBagi::BAWAAN) . ' aturan bawaan panitia.'],
            'Berlaku untuk Bagi otomatis dan Susun babak berikut sesudah ini.',
        ));
    }

    /**
     * @param array<string, string> $b
     */
    private static function posisi(array $b): int
    {
        $teks = $b['posisi'] ?? '';

        return ctype_digit($teks) ? (int) $teks : (int) $b['_asal'] + 1;
    }

    /**
     * Aturan tersimpan sebagai isian formulir.
     *
     * @param array<string, mixed> $a
     *
     * @return array<string, string>
     */
    private static function keIsian(array $a): array
    {
        return [
            'nama'     => (string) $a['nama'],
            'kata'     => (string) $a['kata'],
            'babak'    => (string) $a['babak'],
            'heat_min' => (string) $a['heat_min'],
            'heat_max' => $a['heat_max'] === null ? '' : (string) $a['heat_max'],
            'heat'     => (string) $a['heat'],
            'lintasan' => (string) $a['lintasan'],
            'urutan'   => (string) $a['urutan'],
            'aktif'    => AturanBagi::aktifIsian($a) ? '1' : '0',
        ];
    }

    /**
     * @param list<array<string, string>> $isian
     * @param array<string, string>       $galat `<baris>.<kotak>` => pesan
     */
    private function tampilkan(array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/aturan_bagi', [
            'isian'   => array_values($isian),
            'galat'   => $galat,
            'bawaan'  => AturanBagi::semua() === AturanBagi::BAWAAN,
        ]);
    }
}
