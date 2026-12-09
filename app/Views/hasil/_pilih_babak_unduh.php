<?php
/**
 * Pilihan babak untuk unduhan (F17-28, K353): "Semua babak" atau satu babak
 * (Penyisihan, Semi final, Final). Pilihan dipasang sebagai `?babak=<id>` ke
 * semua tautan unduhan di dalam `#<sasaran>` oleh `aset/js/pilih-babak-unduh.js`;
 * tanpa skrip, unduhan berisi semua babak. Hanya tampil bila nomor punya
 * lebih dari satu babak.
 *
 *     <?= view('hasil/_pilih_babak_unduh', ['babak' => $babak, 'sasaran' => 'unduh-hasil', 'id' => 'babak-unduh-hasil']) ?>
 *
 * @var list<array<string, mixed>> $babak   babak nomor (`id`, `nama`, `final`)
 * @var string                     $sasaran id pembungkus tautan unduhan
 * @var string                     $id      id kotak pilihan
 * @var bool|null                  $padat   tanpa label terlihat (label untuk pembaca layar saja)
 */

use App\Libraries\Istilah;

if (count($babak) < 2) {
    return;
}
?>
<div class="flex items-center gap-2" data-pilih-babak-wadah>
    <label for="<?= esc($id, 'attr') ?>" class="<?= ! empty($padat) ? 'sr-only' : 'text-sm font-semibold whitespace-nowrap text-gray-700' ?>">Babak yang diunduh</label>
    <select id="<?= esc($id, 'attr') ?>" class="<?= str_replace('w-full', 'w-auto', kelas_isian()) ?> py-2 pe-8 lg:min-h-9" data-pilih-babak-unduh="<?= esc($sasaran, 'attr') ?>">
        <option value="">Semua babak</option>
        <?php foreach ($babak as $b) : ?>
            <option value="<?= (int) $b['id'] ?>"><?= esc(Istilah::babak((string) $b['nama'])) ?> saja</option>
        <?php endforeach ?>
    </select>
</div>
