<?php
/**
 * Keterangan saat pendaftaran belum terbuka (rancangan 6.1). Ilustrasi G9-04
 * `pendaftaran-tutup.webp` bila berkasnya ada, selain itu ikon (`komponen('kosong')`).
 *
 * Setelah pendaftaran ditutup (F12-04, K199 butir 2) tampil panel sorotan
 * sendiri (`data-sorot-tutup="pendaftaran"`): lencana gembok "Pendaftaran
 * sudah ditutup", kalimat keadaan, pengingat bukti cetak, dan ajakan yang
 * masih berguna (Cek Pendaftaran, Tahap berikutnya, Bantuan).
 *
 * Saat mode arsip (F15-03) panel yang sama berjudul "Seri 2 sudah selesai":
 * pendaftaran dan daftar ulang ditutup, bukti tetap bisa dibuka di Cek
 * Pendaftaran, dan ajakannya Cek Pendaftaran, Hasil lomba, dan Bantuan
 * (`data-sorot-arsip="pendaftaran"`).
 *
 * @var App\Libraries\BukaTutupPendaftaran $bukaTutup
 */

use App\Libraries\InfoPeserta;
use App\Libraries\ModeArsip;

// ikon-sprite: calendar-clock calendar-x hourglass
$ikon = match ($bukaTutup->keadaan()) {
    $bukaTutup::BELUM_DIBUKA => 'calendar-clock',
    $bukaTutup::DITUTUP      => 'calendar-x',
    default                  => 'hourglass',
};
$ilustrasi = gambar_opsional('keadaan/pendaftaran-tutup.webp', ['class' => 'h-36 w-auto sm:h-40']);
$arsip     = $bukaTutup->arsip();
?>
<div class="pendaftaran-tertutup mt-8" data-pendaftaran-tertutup>
    <?php if ($bukaTutup->keadaan() === $bukaTutup::DITUTUP) : ?>
        <div class="overflow-hidden rounded-2xl border-2 border-primary-900 bg-white shadow-angkat" data-sorot-tutup="pendaftaran"<?= $arsip ? ' data-sorot-arsip="pendaftaran"' : '' ?>>
            <div class="latar-gradasi-biru flex flex-col items-center gap-4 px-6 py-8 text-center text-white sm:flex-row sm:text-start">
                <?php if ($ilustrasi !== '') : ?>
                    <?= $ilustrasi ?>
                <?php else : ?>
                    <span class="inline-flex size-16 shrink-0 items-center justify-center rounded-full bg-oranye-500" aria-hidden="true"><?= ikon('lock', 'size-8') ?></span>
                <?php endif ?>
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-oranye-600 px-3 py-1 text-xs font-bold uppercase tracking-wide text-white"><?= ikon('lock', 'size-3.5') ?><?= esc($bukaTutup->label()) ?></span>
                    <?php if ($arsip) : ?>
                        <h2 class="mt-3 font-tampilan text-3xl font-extrabold uppercase italic leading-none sm:text-4xl"><?= esc(ModeArsip::judul()) ?></h2>
                        <p class="mt-2 text-primary-100">Pendaftaran dan daftar ulang sudah ditutup. Terima kasih sudah ikut. Data sekolah dan bukti pendaftaran tetap bisa dilihat di Cek Pendaftaran.</p>
                    <?php else : ?>
                        <h2 class="mt-3 font-tampilan text-3xl font-extrabold uppercase italic leading-none sm:text-4xl"><?= esc(InfoPeserta::TUTUP_JUDUL) ?></h2>
                        <p class="mt-2 text-primary-100"><?= esc($bukaTutup->kalimat()) ?> Formulir pendaftaran tidak bisa diisi lagi. Sekolah yang sudah mendaftar tetap ikut sesuai tahap berikutnya.</p>
                    <?php endif ?>
                </div>
            </div>
            <div class="space-y-5 p-5 sm:p-6">
                <div class="flex gap-3 rounded-xl border border-oranye-200 bg-oranye-50 p-4" role="note" data-pengingat-cetak>
                    <?= ikon('printer', 'mt-0.5 size-5 shrink-0 text-oranye-700') ?>
                    <p class="text-gray-800"><strong class="text-gray-900"><?= esc(InfoPeserta::CETAK_JUDUL) ?>.</strong> <?= esc(InfoPeserta::CETAK_TEKS) ?></p>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <?= komponen('tombol', ['label' => 'Cek Pendaftaran', 'href' => site_url('cek-pendaftaran'), 'varian' => 'oranye', 'ukuran' => 'besar', 'ikon' => 'search']) ?>
                    <?php if ($arsip) : ?>
                        <?= komponen('tombol', ['label' => 'Hasil lomba', 'href' => site_url('hasil'), 'varian' => 'kedua', 'ukuran' => 'besar', 'ikon' => 'trophy']) ?>
                    <?php else : ?>
                        <?= komponen('tombol', ['label' => 'Lihat tahap berikutnya', 'href' => site_url('/') . '#tahap-berikutnya', 'varian' => 'kedua', 'ukuran' => 'besar', 'ikon' => 'calendar-days']) ?>
                    <?php endif ?>
                    <?= komponen('tombol', ['label' => 'Bantuan', 'href' => site_url('bantuan'), 'varian' => 'hantu', 'ukuran' => 'besar', 'ikon' => 'circle-help']) ?>
                </div>
            </div>
        </div>
    <?php else : ?>
        <?= komponen('kosong', [
            'gambar' => 'gambar/keadaan/pendaftaran-tutup.webp',
            'ikon'   => $ikon,
            'judul'  => $bukaTutup->label(),
            'teks'   => $bukaTutup->kalimat() . ' Formulir pendaftaran hanya bisa diisi saat pendaftaran dibuka.',
            'aksi'   => komponen('tombol', ['label' => 'Kembali ke beranda', 'href' => site_url('/'), 'varian' => 'kedua', 'ikon' => 'arrow-left']),
        ]) ?>
    <?php endif ?>
</div>
