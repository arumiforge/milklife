<?php
/**
 * Formulir unggah foto lembar satu heat (F13-02, K223), dipakai halaman Juri
 * (`admin/juri`) dan bagian Foto lembar hasil di Isian wasit (`admin/wasit`,
 * F17-45, K373). Tombol Ambil foto dan Pilih dari galeri (`_pilih_foto`,
 * boleh beberapa foto); `aset/js/admin-juri.js` mengecilkan foto ponsel
 * sebelum dikirim (`data-unggah-foto`). Foto tersimpan di `FotoLembarJuri`.
 *
 *     <?= view('admin/juri/_unggah_foto', ['alamat' => 'admin/wasit', 'babakId' => 12, 'seri' => 2, 'judul' => 'Ambil atau pilih foto heat 2', 'label' => 'heat 2'], ['saveData' => false]) ?>
 *
 * @var string      $alamat      `admin/juri` atau `admin/wasit`: rute `<alamat>/babak/<id>/foto`
 * @var int         $babakId
 * @var int         $seri        heat, kelompok, atau 0 (belum dibagi)
 * @var string      $judul       teks di atas tombol, misalnya "Ambil atau pilih foto heat 2"
 * @var string|null $label       teks tambahan tombol untuk pembaca layar, misalnya "heat 2"
 * @var string|null $kueriDaftar saringan daftar yang dibawa (`kembali`, F15-34)
 */

use App\Libraries\Hasil\FotoLembarJuri;

// ikon-sprite: image-plus
$label       ??= '';
$kueriDaftar ??= '';
$id          = 'foto-' . $seri;
?>
<form action="<?= site_url($alamat . '/babak/' . $babakId . '/foto') ?>" method="post" enctype="multipart/form-data" class="space-y-2 rounded-xl border border-gray-200 bg-gray-50 p-3" data-unggah-foto>
    <?= csrf_field() ?>
    <input type="hidden" name="seri" value="<?= $seri ?>">
    <?php if ($kueriDaftar !== '') : ?><input type="hidden" name="kembali" value="<?= esc($alamat . '?' . $kueriDaftar, 'attr') ?>"><?php endif ?>
    <p id="<?= $id ?>-judul" class="text-sm font-semibold text-gray-900"><?= esc($judul) ?></p>
    <?= view('admin/juri/_pilih_foto', ['nama' => 'foto[]', 'namaKamera' => 'foto[]', 'banyak' => true, 'id' => $id, 'label' => $label], ['saveData' => false]) ?>
    <p id="<?= $id ?>-bantuan" class="text-sm text-gray-600">Ambil foto membuka kamera ponsel; Pilih dari galeri memakai foto yang sudah ada. JPG, PNG, atau WEBP, paling besar <?= FotoLembarJuri::BATAS_BITA / 1024 / 1024 ?> MB per foto, paling banyak <?= FotoLembarJuri::SEKALI_UNGGAH ?> foto sekali unggah. Foto besar dikecilkan otomatis.</p>
    <p class="text-sm font-semibold text-primary-800 empty:hidden" role="status" aria-live="polite" data-status-unggah></p>
    <?= komponen('tombol', ['label' => 'Unggah foto', 'tipe' => 'submit', 'ikon' => 'image-plus', 'kelas' => 'w-full sm:w-auto']) ?>
</form>
