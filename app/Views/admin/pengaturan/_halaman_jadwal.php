<?php
/**
 * Sakelar halaman Jadwal pertandingan publik (F9-07) di Pengaturan > Halaman depan,
 * dan denah venue yang tampil di halaman itu (F13-04, K222).
 *
 * Formulir sendiri, langsung tersimpan ke `HalamanDepan.tampil_jadwal` lewat
 * `Admin\Pengaturan\HalamanJadwalController`. Bawaan mati: `/jadwal` 404 dan
 * butir menu Jadwal tidak tampil sampai admin menyalakannya. Agenda di halaman
 * depan tidak terpengaruh. Tata letak `admin_tw`.
 *
 * Denah: pratinjau denah yang tampil (`DenahVenue::gambar()`), formulir
 * unggah pengganti, dan tombol kembali ke denah bawaan bila admin sudah
 * menggantinya (`HalamanJadwalController::denah()`).
 */

use App\Controllers\JadwalController;
use App\Libraries\Hasil\DenahVenue;

$tampilJadwal = JadwalController::tampil();
$denah        = DenahVenue::gambar();

// ikon-sprite: upload rotate-ccw
?>
<section id="halaman-jadwal" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-halaman-jadwal">
    <h2 id="judul-halaman-jadwal" class="text-lg font-bold text-gray-900">Halaman Jadwal pertandingan</h2>
    <p class="mb-3 mt-1 text-sm text-gray-600">
        Jam mulai setiap babak per hari, dengan status Belum mulai, Berlangsung, atau Selesai dan tautan ke hasil.
        Isi jadwalnya di <a href="<?= site_url('admin/jadwal-pertandingan') ?>" class="font-semibold text-primary-700 underline">Jadwal pertandingan</a>.
        Agenda di halaman depan tetap tampil seperti biasa.
        <?php if ($tampilJadwal) : ?>
            Lihat di <a href="<?= site_url('jadwal') ?>" target="_blank" rel="noopener" class="font-semibold text-primary-700 underline">halaman Jadwal</a>.
        <?php endif ?>
    </p>
    <form action="<?= site_url('admin/pengaturan/halaman-depan/jadwal') ?>" method="post" class="space-y-3">
        <?= csrf_field() ?>
        <div>
            <label for="tampil_jadwal" class="inline-flex min-h-11 cursor-pointer items-center gap-3">
                <input type="checkbox" role="switch" id="tampil_jadwal" name="tampil_jadwal" value="1" class="peer sr-only"
                    aria-describedby="tampil_jadwal-bantuan"<?= $tampilJadwal ? ' checked' : '' ?>>
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition-colors after:absolute after:start-[2px] after:top-[2px] after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-primary-700 peer-checked:after:translate-x-full peer-focus-visible:ring-4 peer-focus-visible:ring-primary-300 rtl:peer-checked:after:-translate-x-full" aria-hidden="true"></span>
                <span class="text-sm font-semibold text-gray-900">Tampilkan halaman Jadwal pertandingan</span>
            </label>
            <p id="tampil_jadwal-bantuan" class="text-sm text-gray-600">
                Bila dimatikan, alamat /jadwal tidak bisa dibuka dan menu Jadwal tidak tampil.
            </p>
        </div>
        <?= komponen('tombol', ['label' => 'Simpan sakelar Jadwal', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'check']) ?>
    </form>

    <div class="mt-5 border-t border-gray-200 pt-4" data-denah-pengaturan>
        <h3 class="text-base font-bold text-gray-900">Denah venue</h3>
        <p class="mt-1 text-sm text-gray-600">
            Tampil di bawah jadwal dan bisa diperbesar pengunjung.
            <?= $denah !== null && $denah['unggahan'] ? 'Sekarang memakai denah yang Anda unggah.' : 'Sekarang memakai denah bawaan Seri 2.' ?>
            Denah di Unduhan diganti terpisah di <a href="<?= site_url('admin/pengaturan/unduhan') ?>" class="font-semibold text-primary-700 underline">Pengaturan &gt; Unduhan</a>.
        </p>
        <div class="mt-3 grid gap-4 md:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] md:items-start">
            <?php if ($denah !== null) : ?>
                <a href="<?= esc($denah['alamat'], 'attr') ?>" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                    <img src="<?= esc($denah['alamat'], 'attr') ?>" alt="Denah venue yang tampil di halaman Jadwal" class="h-auto w-full" loading="lazy"<?= $denah['lebar'] > 0 ? ' width="' . $denah['lebar'] . '" height="' . $denah['tinggi'] . '"' : '' ?>>
                </a>
            <?php else : ?>
                <p class="rounded-xl border border-dashed border-gray-300 p-4 text-sm text-gray-600">Belum ada denah.</p>
            <?php endif ?>
            <div class="space-y-3">
                <form action="<?= site_url('admin/pengaturan/halaman-depan/jadwal/denah') ?>" method="post" enctype="multipart/form-data" class="space-y-3">
                    <?= csrf_field() ?>
                    <div>
                        <label for="denah" class="mb-1.5 block text-sm font-semibold text-gray-900">Ganti denah</label>
                        <input type="file" id="denah" name="denah" accept="image/jpeg,image/png,image/webp" aria-describedby="denah-bantuan" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-gray-800 file:px-4 file:font-semibold file:text-white hover:file:bg-gray-700 focus:outline-none focus:ring-4 focus:ring-primary-100">
                        <p id="denah-bantuan" class="mt-1 text-sm text-gray-600">JPG, PNG, atau WebP, paling besar 5 MB. Gambar disimpan sebagai WebP dengan sisi terpanjang <?= number_format(DenahVenue::SISI, 0, ',', '.') ?> piksel.</p>
                    </div>
                    <?= komponen('tombol', ['label' => 'Simpan denah', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'upload']) ?>
                </form>
                <?php if ($denah !== null && $denah['unggahan']) : ?>
                    <form action="<?= site_url('admin/pengaturan/halaman-depan/jadwal/denah') ?>" method="post" data-konfirmasi="Denah unggahan dihapus dan halaman Jadwal kembali memakai denah bawaan Seri 2." data-konfirmasi-judul="Pakai denah bawaan?" data-konfirmasi-tombol="Pakai denah bawaan">
                        <?= csrf_field() ?>
                        <input type="hidden" name="hapus_denah" value="1">
                        <?= komponen('tombol', ['label' => 'Pakai denah bawaan', 'tipe' => 'submit', 'varian' => 'hantu', 'ikon' => 'rotate-ccw']) ?>
                    </form>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>
