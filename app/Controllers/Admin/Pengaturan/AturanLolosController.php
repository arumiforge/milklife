<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Panel\JendelaPesan;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pengaturan > Aturan lolos: `/admin/pengaturan/aturan-lolos` (F17-57,
 * K406). Siapa yang lolos ke babak berikutnya dari babak beberapa heat:
 * kedatangan teratas tiap heat (Q) ditambah waktu terbaik berikutnya (q),
 * menurut nama dan jarak nomor, jenis babak tujuan, dan banyak heat; dibaca
 * `SeriLintasan` dan `BukuHasil` lewat `AturanLolos::pilih()`.
 *
 * - `index`: daftar aturan urut prioritas, satu baris kosong untuk aturan baru.
 * - `simpan`: periksa (`AturanLolos::periksa()`), urutkan menurut isian
 *   Prioritas, lalu simpan. Baris bercentang Hapus dibuang. Centang Aktif
 *   per aturan dan sakelar utama Pakai aturan lolos (F17-60, K409).
 * - `bawaan`: kembali ke aturan bawaan panitia (`AturanLolos::BAWAAN`).
 *
 * Aturan dipakai sebagai usulan centang di Susun babak berikut dan untuk
 * tanda Q/q di hasil; peserta babak yang sudah disusun tidak berubah.
 */
class AturanLolosController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/aturan-lolos';

    private const PENJELASAN = 'Berlaku untuk usulan di Susun babak berikut dan tanda Q/q di hasil. Peserta babak yang sudah disusun tidak berubah.';

    public function index(): string
    {
        return $this->tampilkan(array_map(AturanLolos::keIsian(...), AturanLolos::semua()));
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

        $periksa = AturanLolos::periksa($isian);

        // Sakelar utama (F17-60, K409); tanpa kiriman = tetap.
        $pakai = $this->request->getPost('pakai');
        $pakai = $pakai === null ? AturanLolos::aktif() : $pakai === '1';

        if ($periksa['galat'] !== []) {
            return $this->tampilkan($isian, $periksa['galat'], $pakai);
        }

        $lama      = AturanLolos::semua();
        $lamaNyala = AturanLolos::aktif();
        AturanLolos::simpan($periksa['aturan']);
        AturanLolos::simpanAktif($pakai);

        $ubah = $lama === $periksa['aturan'] ? [] : [count($periksa['aturan']) . ' aturan tersimpan, urut prioritas, ' . count(array_filter($periksa['aturan'], static fn (array $a): bool => $a['aktif'])) . ' aktif.'];

        if ($lamaNyala !== $pakai) {
            $ubah[] = $pakai ? 'Aturan lolos dipakai lagi.' : 'Aturan lolos tidak dipakai. Yang lolos diambil dari waktu gabungan semua heat.';
        }

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', JendelaPesan::simpan(
            'Aturan lolos disimpan',
            $ubah,
            self::PENJELASAN,
        ));
    }

    public function bawaan(): ResponseInterface
    {
        AturanLolos::simpan(AturanLolos::BAWAAN);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', JendelaPesan::simpan(
            'Aturan bawaan dipakai lagi',
            [count(AturanLolos::BAWAAN) . ' aturan bawaan panitia.'],
            self::PENJELASAN,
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
     * @param list<array<string, string>> $isian
     * @param array<string, string>       $galat `<baris>.<kotak>` => pesan
     */
    private function tampilkan(array $isian, array $galat = [], ?bool $pakai = null): string
    {
        return view('admin/pengaturan/aturan_lolos', [
            'isian'  => array_values($isian),
            'galat'  => $galat,
            'bawaan' => AturanLolos::semua() === AturanLolos::BAWAAN,
            'pakai'  => $pakai ?? AturanLolos::aktif(),
        ]);
    }
}
