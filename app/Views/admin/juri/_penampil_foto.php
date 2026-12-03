<?php
/**
 * Penampil foto lembar juri (F13-02, K223), satu per halaman, dibuka
 * `aset/js/admin-juri.js` saat gambar kecil `[data-foto-juri]` ditekan.
 * Di ponsel memenuhi layar; di layar lebar menjadi panel di samping
 * (kanan, bisa dipindah ke kiri) yang tidak menutup kartu isian, jadi wasit
 * bisa mengetik sambil membaca foto. Tombol: Sebelumnya, Berikutnya, Putar,
 * Perbesar, Pindah sisi, Buka di tab baru, Tutup (juga tombol Esc).
 */

// ikon-sprite: chevron-left chevron-right rotate-cw zoom-in panel-left external-link x
$tombol = 'inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-white hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-white';
?>
<dialog id="penampil-foto" aria-labelledby="penampil-foto-judul" data-penampil-foto data-sisi="kanan"
    class="fixed inset-0 z-50 m-0 hidden h-full max-h-none w-full max-w-none flex-col bg-gray-950 p-0 text-white open:flex lg:inset-auto lg:top-20 lg:right-4 lg:bottom-4 lg:h-auto lg:w-[42vw] lg:rounded-2xl lg:shadow-angkat lg:data-[sisi=kiri]:right-auto lg:data-[sisi=kiri]:left-4 backdrop:bg-gray-950/70">
    <div class="flex items-center gap-1 border-b border-white/15 px-2 py-1">
        <p id="penampil-foto-judul" class="min-w-0 flex-1 truncate px-2 text-sm font-semibold" data-penampil-judul>Foto lembar juri</p>
        <button type="button" class="<?= $tombol ?>" data-penampil="sebelum" aria-label="Foto sebelumnya"><?= ikon('chevron-left', 'size-5') ?></button>
        <button type="button" class="<?= $tombol ?>" data-penampil="berikut" aria-label="Foto berikutnya"><?= ikon('chevron-right', 'size-5') ?></button>
        <button type="button" class="<?= $tombol ?>" data-penampil="putar" aria-label="Putar foto"><?= ikon('rotate-cw', 'size-5') ?></button>
        <button type="button" class="<?= $tombol ?>" data-penampil="besar" aria-label="Perbesar atau perkecil foto" aria-pressed="false"><?= ikon('zoom-in', 'size-5') ?></button>
        <button type="button" class="<?= $tombol ?> hidden lg:inline-flex" data-penampil="sisi" aria-label="Pindahkan panel foto ke sisi lain"><?= ikon('panel-left', 'size-5') ?></button>
        <a href="#" target="_blank" rel="noopener" class="<?= $tombol ?>" data-penampil-tautan aria-label="Buka foto di tab baru"><?= ikon('external-link', 'size-5') ?></a>
        <button type="button" class="<?= $tombol ?>" data-penampil="tutup" aria-label="Tutup foto"><?= ikon('x', 'size-5') ?></button>
    </div>
    <div class="group/foto min-h-0 flex-1 overflow-auto" data-penampil-wadah data-besar="tidak">
        <img src="data:," alt="" data-penampil-gambar data-putar="0"
            class="mx-auto block h-full w-full object-contain transition-transform group-data-[besar=ya]/foto:h-auto group-data-[besar=ya]/foto:w-auto group-data-[besar=ya]/foto:max-w-none data-[putar=90]:rotate-90 data-[putar=180]:rotate-180 data-[putar=270]:-rotate-90">
    </div>
</dialog>
