<?php
/**
 * Deretan pil halaman Pengaturan yang penuh (F16-09, K325), di bawah judul
 * dan keterangan halaman, di atas isi pil yang dibuka.
 *
 *     <?= view('admin/pengaturan/_pil', ['pil' => $pil, 'pilAktif' => $pilAktif, 'labelPil' => 'Bagian halaman depan'], ['saveData' => false]) ?>
 *
 * Gaya sama dengan tab menu panel (`komponen('tab')`, K247 butir 4); garis
 * bawah memisahkannya dari isi pil, dan tab menu atau navigasi pengaturan di
 * atasnya tetap baris sendiri. Setiap pil berupa tautan `?tab=<kunci>`, jadi
 * tanpa JavaScript tetap jalan; `pil-pengaturan.js` hanya mengarahkan
 * tautan lama berjangkar (`…#salinan-r2`) ke pil yang memuat jangkar itu.
 * Pil aktif ditandai `aria-current="true"`; penanda uji `data-pil-pengaturan`
 * pada pembungkus dan `data-pil="<kunci>"` pada setiap tab.
 *
 * @var App\Libraries\Panel\PilPengaturan $pil
 * @var string                            $pilAktif
 * @var string                            $labelPil nama deretan untuk pembaca layar
 */
?>
<div class="border-b border-gray-200 pb-3" data-pil-pengaturan="<?= esc($pilAktif, 'attr') ?>">
    <?= komponen('tab', [
        'label' => $labelPil,
        'susun' => 'geser_lipat',
        'kini'  => 'true',
        'butir' => $pil->butir($pilAktif),
    ]) ?>
</div>
<script src="<?= aset('js/pil-pengaturan.js') ?>"></script>
