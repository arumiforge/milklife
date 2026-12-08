<?php
/**
 * Lencana "Pendaftaran ditutup" di laci ponsel (F12-04, K199 butir 2), di
 * tempat tombol Daftar setelah pendaftaran ditutup (`MenuPublik::ditutup()`).
 * Tidak lagi tampil di kepala halaman (K310 butir 4, F15-30).
 * Keadaan, bukan tombol: tidak bisa ditekan, bergaris putus-putus dengan ikon
 * gembok, jadi tidak tampak seperti tombol nonaktif yang rusak.
 *
 * Saat mode arsip (F15-03) berbunyi "Lomba selesai" dengan ikon bendera.
 *
 * @var bool|null $blok selebar wadah (laci ponsel)
 */

$arsip = App\Libraries\ModeArsip::aktif();
?>
<span class="<?= ! empty($blok) ? 'flex w-full justify-center' : 'inline-flex' ?> min-h-11 items-center gap-2 rounded-lg border border-dashed border-primary-300 bg-primary-50 px-4 text-sm font-semibold text-primary-900" data-lencana-tutup>
    <?php if ($arsip) : ?>
        <?= ikon('flag', 'size-4 text-oranye-600') ?>Lomba selesai
    <?php else : ?>
        <?= ikon('lock', 'size-4 text-oranye-600') ?>Pendaftaran ditutup
    <?php endif ?>
</span>
