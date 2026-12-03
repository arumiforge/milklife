<?php
/**
 * Isi kolom Keadaan di tabel Atlet ditolak (K116, K117), dirender
 * `AtletDitolakController::data()` per baris dan dikirim sebagai HTML
 * (bentuk `html` di `tabel-admin.js`). Ditulis di view supaya kelasnya ikut
 * dibangun ke `tw.css` (F9-15). Penanda uji: `data-keadaan-ulang="belum|sudah"`.
 *
 * @var string|null $ulangId     ID pendaftaran baru bila atlet sudah didaftarkan ulang
 * @var string|null $ulangAlamat alamat rincian pendaftaran baru
 */

$sudah = ($ulangId ?? null) !== null;
?>
<?php if (! $sudah) : ?>
<?= komponen('lencana', ['label' => 'Belum didaftarkan ulang', 'warna' => 'kuning', 'kelas' => 'whitespace-nowrap', 'atribut' => ['data-keadaan-ulang' => 'belum']]) ?>
<?php else : ?>
<?= komponen('lencana', ['label' => 'Sudah didaftarkan ulang', 'warna' => 'hijau', 'kelas' => 'whitespace-nowrap', 'atribut' => ['data-keadaan-ulang' => 'sudah']]) ?><div class="mt-1 text-xs whitespace-nowrap"><a class="font-semibold text-primary-700 hover:underline" href="<?= esc((string) $ulangAlamat, 'attr') ?>"><?= esc((string) $ulangId) ?></a></div>
<?php endif ?>
