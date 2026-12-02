<?php
/**
 * Teks berjalan satu baris (F12-06, K202), di bawah kepala halaman publik
 * (`tata_letak/publik_tw`) dan di pratinjau Pengaturan > Teks berjalan.
 *
 * Perilaku di `aset/js/teks-berjalan.js`: satu butir tampil pada satu waktu.
 * Butir yang lebih panjang dari lebar layar bergeser sampai ujungnya terbaca,
 * butir pendek diam beberapa detik, lalu butir berikutnya. Berhenti saat
 * ditunjuk tetikus, difokus, atau tombol Jeda ditekan. Bila pengunjung
 * memilih kurangi gerak, teks tidak bergeser dan boleh dua baris; butir
 * berganti lewat tombol Berikutnya. Tanpa JavaScript hanya butir pertama
 * yang tampil.
 *
 * @var list<array{id: int, teks: string, alamat: string, luar: bool}> $butir `TeksBerjalanModel::publik()`
 */

if ($butir === []) {
    return;
}

$tombol = 'inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-white/90 hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white';
?>
<div class="teks-berjalan border-b border-primary-950 bg-primary-900 text-white" role="region" aria-label="Pengumuman singkat" data-teks-berjalan>
    <div class="mx-auto flex max-w-screen-xl items-center gap-2 px-4">
        <?= ikon('megaphone', 'size-4 shrink-0 text-oranye-400') ?>
        <div class="teks-berjalan-jendela min-w-0 flex-1" aria-live="off" data-teks-berjalan-jendela>
            <ul class="teks-berjalan-daftar">
                <?php foreach ($butir as $b) : ?>
                    <li class="teks-berjalan-butir text-sm font-semibold" data-teks-berjalan-butir>
                        <span class="teks-berjalan-isi" data-teks-berjalan-isi>
                            <?php if ($b['alamat'] !== '') : ?>
                                <a href="<?= esc($b['alamat'], 'attr') ?>" class="underline decoration-oranye-400 decoration-2 underline-offset-4 hover:text-oranye-100"<?= $b['luar'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= esc($b['teks']) ?><?= $b['luar'] ? '<span class="sr-only"> (di tab baru)</span>' : '' ?></a>
                            <?php else : ?>
                                <?= esc($b['teks']) ?>
                            <?php endif ?>
                        </span>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
        <span class="sr-only" data-teks-berjalan-posisi></span>
        <?php if (count($butir) > 1) : ?>
            <button type="button" class="<?= $tombol ?>" hidden data-teks-berjalan-berikutnya>
                <?= ikon('chevron-right', 'size-5', 'Teks berikutnya') ?>
            </button>
        <?php endif ?>
        <button type="button" class="<?= $tombol ?>" hidden data-teks-berjalan-jeda>
            <span data-ikon-jeda><?= ikon('pause', 'size-4', 'Jeda teks berjalan') ?></span>
            <span hidden data-ikon-lanjut><?= ikon('play', 'size-4', 'Lanjutkan teks berjalan') ?></span>
        </button>
    </div>
</div>
