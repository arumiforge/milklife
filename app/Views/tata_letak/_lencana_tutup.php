<?php
/**
 * Lencana "Pendaftaran ditutup" di menu publik (F12-04, K199 butir 2), di
 * tempat tombol Daftar setelah pendaftaran ditutup (`MenuPublik::ditutup()`).
 * Keadaan, bukan tombol: tidak bisa ditekan, bergaris putus-putus dengan ikon
 * gembok, jadi tidak tampak seperti tombol nonaktif yang rusak.
 *
 * @var bool|null $blok selebar wadah (laci ponsel)
 */
?>
<span class="<?= ! empty($blok) ? 'flex w-full justify-center' : 'inline-flex' ?> min-h-11 items-center gap-2 rounded-lg border border-dashed border-primary-300 bg-primary-50 px-4 text-sm font-semibold text-primary-900" data-lencana-tutup>
    <?= ikon('lock', 'size-4 text-oranye-600') ?>Pendaftaran ditutup
</span>
