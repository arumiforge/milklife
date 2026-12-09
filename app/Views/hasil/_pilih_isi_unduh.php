<?php
/**
 * Pilihan isi unduhan PDF (F17-31, K357): "Dengan percobaan" (bawaan) atau
 * "Hanya hasil terbaik" (tanpa seri percobaan lompat dan lempar dan tanpa
 * tabel ketinggian Lompat Tinggi). Dipasang sebagai `?isi=terbaik` ke tautan
 * PDF di dalam `#<sasaran>` oleh `aset/js/pilih-babak-unduh.js`; Excel memang
 * tanpa percobaan. Tanpa skrip, PDF berisi percobaan.
 *
 *     <?= view('hasil/_pilih_isi_unduh', ['sasaran' => 'unduh-hasil', 'id' => 'isi-unduh-hasil']) ?>
 *
 * @var string    $sasaran id pembungkus tautan unduhan
 * @var string    $id      id kotak pilihan
 * @var bool|null $padat   tanpa label terlihat (label untuk pembaca layar saja)
 */

use App\Libraries\Hasil\BukuHasil;
?>
<div class="flex items-center gap-2" data-pilih-isi-wadah>
    <label for="<?= esc($id, 'attr') ?>" class="<?= ! empty($padat) ? 'sr-only' : 'text-sm font-semibold whitespace-nowrap text-gray-700' ?>">Isi PDF</label>
    <select id="<?= esc($id, 'attr') ?>" class="<?= str_replace('w-full', 'w-auto', kelas_isian()) ?> py-2 pe-8 lg:min-h-9" data-pilih-babak-unduh="<?= esc($sasaran, 'attr') ?>" data-pilih-param="isi" data-pilih-akhir="pdf" data-pilih-isi-unduh>
        <option value="">Dengan percobaan</option>
        <option value="<?= BukuHasil::ISI_TERBAIK ?>">Hanya hasil terbaik</option>
    </select>
</div>
