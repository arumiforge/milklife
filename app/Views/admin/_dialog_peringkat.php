<?php
/**
 * Dialog peringkat berbeda dari urutan prestasi (F15-27, K299), satu per
 * halaman Isian wasit dan isian hasil admin. Dibuka `aset/js/urut-peringkat.js`
 * (`UrutPeringkat.tanya()`) sebelum menyimpan; daftar atlet diisi skrip.
 * Tetap simpan menyimpan apa adanya, karena rekap wasit adalah hasil final;
 * Periksa lagi menutup dialog tanpa menyimpan.
 */

use App\Libraries\Hasil\UrutPeringkat;

?>
<dialog id="dialog-peringkat" aria-labelledby="dialog-peringkat-judul" aria-describedby="dialog-peringkat-isi" data-dialog-peringkat data-judul-beda="<?= esc(UrutPeringkat::JUDUL_BEDA, 'attr') ?>"
    class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-2xl bg-white p-0 text-gray-900 shadow-angkat backdrop:bg-gray-950/60">
    <div class="space-y-3 p-4 sm:p-5">
        <h2 id="dialog-peringkat-judul" class="flex items-center gap-2 text-lg font-bold"><?= ikon('triangle-alert', 'size-5 shrink-0 text-yellow-600') ?>Periksa peringkat</h2>
        <div id="dialog-peringkat-isi" class="space-y-2 text-sm text-gray-700">
            <p class="font-semibold text-gray-900"><?= esc(UrutPeringkat::JUDUL_BEDA) ?></p>
            <ul class="max-h-64 list-disc space-y-1 overflow-y-auto ps-5" data-daftar-beda></ul>
            <p>Peringkat yang disimpan adalah keputusan wasit. Pilih Tetap simpan bila memang begitu, atau Periksa lagi untuk membetulkannya.</p>
        </div>
        <div class="flex flex-wrap justify-end gap-2">
            <?= komponen('tombol', ['label' => 'Periksa lagi', 'varian' => 'kedua', 'atribut' => ['data-jawab-peringkat' => 'periksa']]) ?>
            <?= komponen('tombol', ['label' => 'Tetap simpan', 'ikon' => 'save', 'atribut' => ['data-jawab-peringkat' => 'simpan']]) ?>
        </div>
    </div>
</dialog>
