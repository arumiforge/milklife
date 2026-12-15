<?php
/**
 * Bilah simpan menempel di bawah layar panel admin (F18-06, K391 butir 1;
 * contoh F18-04 disetujui apa adanya, K415: tombol Simpan saja, tanpa
 * Batalkan perubahan). Diatur `aset/js/bilah-simpan.js` (dimuat `admin_tw`).
 *
 * Satu bilah per halaman, di luar formulir; formulirnya diberi
 * `data-formulir-simpan` (pilihan `data-label-simpan="Simpan jadwal"`):
 *
 *     <form action="…" method="post" novalidate data-formulir-simpan> … </form>
 *     <?= komponen('bilah_simpan') ?>
 *
 * Penanda "Diubah" di judul bagian formulir (`data-bagian-formulir` pada
 * pembungkus bagian):
 *
 *     <h2 …>Status klasemen</h2><?= komponen('bilah_simpan', ['tanda' => true]) ?>
 *
 * Bilah dan penanda tersembunyi (`hidden`) sampai ada isian yang diubah.
 * Gaya posisi di blok "F18-06 bilah simpan" `masukan.css`: di atas menu bawah
 * ponsel, di layar lebar di antara menu samping dan kolom kanan.
 *
 * @var bool|null $tanda true: hanya penanda "Diubah" untuk judul bagian
 */
?>
<?php if (! empty($tanda)) : ?>
<span hidden data-tanda-diubah><?= komponen('lencana', ['label' => 'Diubah', 'warna' => 'kuning']) ?></span>
<?php else : ?>
<div class="bilah-simpan" role="region" aria-label="Perubahan belum disimpan" hidden data-bilah-simpan>
    <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-2 ps-4 shadow-lg">
        <span class="size-2 shrink-0 rounded-full bg-yellow-400" aria-hidden="true"></span>
        <p class="min-w-0 flex-1 text-sm font-semibold text-gray-900">Ada perubahan belum disimpan</p>
        <?= komponen('tombol', [
            'labelHtml' => '<span data-bilah-simpan-label>Simpan</span>',
            'ikon'      => 'check',
            'atribut'   => ['data-bilah-simpan-tombol' => true],
        ]) ?>
    </div>
</div>
<?php endif ?>
