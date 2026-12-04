<?php
/**
 * Teks berjalan satu baris (F12-06, K202), di bawah kepala halaman publik
 * (`tata_letak/publik_tw`) dan di pratinjau Pengaturan > Teks berjalan.
 *
 * Perilaku di `aset/js/teks-berjalan.js`: satu butir tampil pada satu waktu.
 * Butir yang lebih panjang dari lebar layar bergeser sampai ujungnya terbaca,
 * butir pendek diam beberapa detik, lalu butir berikutnya. Tanpa tombol
 * Berikutnya dan Jeda (K230): ketuk atau klik bilah untuk menjeda dan ketuk
 * lagi untuk menjalankan lagi, dengan tanda "Dijeda" di ujung kanan
 * (`[data-teks-berjalan-baris]`, K238); berhenti juga selama ditunjuk
 * tetikus atau difokus. Bila pengunjung memilih kurangi gerak, teks tidak
 * bergeser dan semua butir tampil bersusun. Tanpa JavaScript hanya butir
 * pertama yang tampil.
 *
 * @var list<array{id: int, teks: string, alamat: string, luar: bool}> $butir `TeksBerjalanModel::publik()`
 */

if ($butir === []) {
    return;
}
?>
<div class="teks-berjalan border-b border-primary-950 bg-primary-900 text-white" role="region" aria-label="Pengumuman singkat" data-teks-berjalan>
    <div class="mx-auto flex max-w-screen-xl items-center gap-2 px-4" data-teks-berjalan-baris>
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
    </div>
</div>
