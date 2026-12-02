<?php
/**
 * Cetak nomor atlet (BIB) massal (F8-03, K137, K198, K206), tata letak `admin_tw` (F9-16).
 * Data dari `CetakBibController::index()`.
 *
 * Latar: satu latar unggahan untuk semua BIB (latar panitia ada di
 * `data/bib/latar-bib-panitia-seri-2.jpg`), atau tanpa latar (BIB polos hitam
 * di atas, putih di bawah). Isi dan warna BIB tetap (K206): dua logo,
 * kelompok umur, nomor atlet, nama, dan sekolah.
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{id: int, nama: string, atlet: int}> $kelompokUmur
 * @var int $jumlahSemua
 * @var list<array{kunci: string, nama: string, npsn: string, atlet: int}> $sekolahBib
 * @var App\Libraries\HariLomba\TampilanBib $tampilanBib
 */

use App\Libraries\HariLomba\TampilanBib;
use App\Libraries\Unggahan;

$adaUnggahan = $tampilanBib->unggahan();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Cetak nomor atlet (BIB)<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= view('admin/hari_lomba/_tab', ['aktif' => 'admin/nomor-atlet/cetak'], ['saveData' => false]) ?>

    <div class="flex items-center gap-4">
        <p class="flex-1 text-gray-700">
            Satu nomor atlet (BIB) seukuran setengah A4 mendatar (210 × 148,5 mm). PDF memuat dua BIB per halaman A4. Potong di garis putus-putus.
            Gambar JPG berukuran 2480 × 1754 piksel (300 dpi), satu berkas per atlet, untuk dikirim ke percetakan.
            Isinya kelompok umur di antara dua logo MilkLife Athletics Challenge, nomor atlet sebesar mungkin, lalu nama atlet dan sekolah berukuran kecil. Hanya atlet dari pendaftaran Lunas.
            Urutkan nomor atlet lebih dulu bila perlu (<a class="font-semibold text-primary-700 underline" href="<?= site_url('admin/atlet/nomor-dada') ?>">Urutkan nomor atlet</a>).
        </p>
        <?= gambar_opsional('admin/cetak-bib.webp', ['class' => 'hidden h-20 w-auto shrink-0 sm:block', 'data-gambar-admin' => 'cetak-bib']) ?>
    </div>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-tampilan">
        <h2 class="text-lg font-bold text-gray-900" id="judul-tampilan">Tampilan BIB</h2>
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <div class="min-w-0">
                <p class="mb-2 text-sm text-gray-600">Contoh hasil cetak<?= $jumlahSemua > 0 ? ' (atlet pertama)' : '' ?>:</p>
                <img src="<?= site_url('admin/nomor-atlet/cetak/contoh') ?>?v=<?= esc(md5((string) $tampilanBib->latar), 'attr') ?>"
                    class="h-auto w-full rounded-lg border border-gray-200 bg-white" id="contoh-bib" alt="Contoh nomor atlet (BIB) dengan tampilan yang berlaku" width="2480" height="1754" loading="lazy">
            </div>
            <form action="<?= site_url('admin/nomor-atlet/cetak/tampilan') ?>" method="post" enctype="multipart/form-data" id="form-tampilan-bib" class="min-w-0 space-y-5">
                <?= csrf_field() ?>

                <p class="text-sm text-gray-900" id="keadaan-latar" data-ada-latar="<?= $adaUnggahan ? '1' : '0' ?>">
                    <span class="font-semibold">Latar sekarang:</span>
                    <?= $adaUnggahan ? 'gambar latar yang Anda unggah.' : 'belum ada, jadi BIB dicetak polos (bagian atas hitam, bagian bawah putih).' ?>
                </p>

                <div>
                    <label for="latar" class="mb-1.5 block text-sm font-semibold text-gray-900"><?= $adaUnggahan ? 'Ganti latar' : 'Unggah latar' ?></label>
                    <input type="file" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-primary-700 file:px-4 file:font-semibold file:text-white hover:file:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-primary-100"
                        id="latar" name="latar" accept="image/jpeg,image/png,image/webp"
                        data-ukuran-maksimal="<?= TampilanBib::BATAS_LATAR ?>" aria-describedby="latar-bantuan">
                    <p id="latar-bantuan" class="mt-1.5 text-sm text-gray-600">
                        Satu gambar latar untuk semua BIB. Latar resmi dari panitia adalah berkas <span class="font-semibold">latar-bib-panitia-seri-2.jpg</span>; unggah berkas itu di sini supaya semua BIB memakai latar panitia.
                        JPG, PNG, atau WEBP, paling besar <?= Unggahan::ukuranTeks(TampilanBib::BATAS_LATAR) ?>. Ukuran terbaik 2480 × 1754 piksel (mendatar). Gambar berukuran lain dipotong di bagian tengah supaya pas.
                        Warna tulisan selalu sama: kelompok umur putih, nomor atlet biru tua, nama dan sekolah putih bergaris tepi hitam. Jadi pilih latar yang gelap di bagian atas dan terang di bagian tengah, seperti latar panitia.
                    </p>
                    <?php if ($adaUnggahan) : ?>
                        <label class="mt-2 inline-flex min-h-11 items-center gap-2 text-sm text-gray-900">
                            <input class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" value="1" id="hapus_latar" name="hapus_latar"
                                data-konfirmasi-centang="Latar BIB unggahan akan dihapus dari server saat tampilan disimpan. Latar itu tidak bisa dikembalikan." data-konfirmasi-tombol="Hapus latar">
                            Hapus latar (BIB dicetak polos hitam-putih)
                        </label>
                    <?php endif ?>
                </div>

                <?= komponen('tombol', ['label' => 'Simpan tampilan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
            </form>
        </div>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-sekolah-bib">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-gray-900" id="judul-sekolah-bib">Per sekolah</h2>
            <?php if ($sekolahBib !== []) : ?>
                <?= komponen('tombol', ['label' => 'Unduh semua sekolah (ZIP)', 'href' => site_url('admin/nomor-atlet/cetak/zip'), 'varian' => 'kedua', 'ikon' => 'file-archive', 'atribut' => ['id' => 'unduh-zip-semua']]) ?>
            <?php endif ?>
        </div>
        <?php if ($sekolahBib === []) : ?>
            <p class="text-gray-600" id="bib-sekolah-kosong">Belum ada sekolah yang atletnya sudah punya nomor atlet (BIB).</p>
        <?php else : ?>
            <p class="mb-3 text-sm text-gray-600">
                ZIP sekolah berisi gambar JPG per atlet dan PDF sekolah itu. ZIP semua sekolah berisi satu folder per sekolah
                (<?= count($sekolahBib) ?> sekolah, <?= $jumlahSemua ?> atlet) dan bisa butuh beberapa menit sampai terunduh.
            </p>
            <ul class="divide-y divide-gray-100 border-y border-gray-100" id="daftar-bib-sekolah">
                <?php foreach ($sekolahBib as $s) : ?>
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3" data-sekolah-bib="<?= esc($s['kunci'], 'attr') ?>">
                        <div class="min-w-0 flex-1 basis-48">
                            <p class="font-semibold break-words text-gray-900"><?= esc($s['nama']) ?></p>
                            <p class="text-sm text-gray-600"><?php if ($s['npsn'] !== '') : ?>NPSN <?= esc($s['npsn']) ?> · <?php endif ?><span data-jumlah-atlet><?= $s['atlet'] ?></span> atlet</p>
                        </div>
                        <div class="flex gap-2">
                            <?= komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => site_url('admin/nomor-atlet/cetak/sekolah/' . $s['kunci'] . '/pdf'), 'label' => 'Unduh PDF BIB ' . $s['nama']]) ?>
                            <?= komponen('tombol_unduh', ['jenis' => 'zip', 'href' => site_url('admin/nomor-atlet/cetak/sekolah/' . $s['kunci'] . '/zip'), 'label' => 'Unduh ZIP gambar BIB ' . $s['nama'], 'teks' => 'Unduh ZIP gambar']) ?>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-bib">
        <h2 class="mb-3 text-lg font-bold text-gray-900" id="judul-bib">Per kelompok umur (PDF)</h2>
        <?php if ($jumlahSemua === 0) : ?>
            <p class="text-gray-600" id="bib-kosong">Belum ada atlet dengan nomor atlet (BIB). Nomor atlet dibuat saat pendaftaran ditandai Lunas.</p>
        <?php else : ?>
            <div class="divide-y divide-gray-100 overflow-hidden rounded-xl border border-gray-200" id="daftar-bib">
                <?php foreach ($kelompokUmur as $ku) : ?>
                    <?php if ($ku['atlet'] > 0) : ?>
                        <a class="flex min-h-12 flex-wrap items-center justify-between gap-2 px-4 py-2 hover:bg-gray-50" href="<?= site_url('admin/nomor-atlet/cetak/pdf') ?>?ku=<?= $ku['id'] ?>">
                            <span class="inline-flex items-center gap-2 font-semibold text-primary-800"><?= ikon('file-text', 'size-4') ?><?= esc($ku['nama']) ?></span>
                            <span class="text-sm text-gray-600"><?= $ku['atlet'] ?> atlet · <?= (int) ceil($ku['atlet'] / 2) ?> halaman</span>
                        </a>
                    <?php else : ?>
                        <div class="flex min-h-12 flex-wrap items-center justify-between gap-2 px-4 py-2 text-gray-500">
                            <span><?= esc($ku['nama']) ?></span><span class="text-sm">Belum ada atlet</span>
                        </div>
                    <?php endif ?>
                <?php endforeach ?>
                <a class="flex min-h-12 flex-wrap items-center justify-between gap-2 bg-gray-50 px-4 py-2 hover:bg-gray-100" href="<?= site_url('admin/nomor-atlet/cetak/pdf') ?>?ku=semua">
                    <span class="inline-flex items-center gap-2 font-bold text-primary-800"><?= ikon('file-text', 'size-4') ?>Semua kelompok umur</span>
                    <span class="text-sm text-gray-600"><?= $jumlahSemua ?> atlet · <?= (int) ceil($jumlahSemua / 2) ?> halaman</span>
                </a>
            </div>
            <p class="mt-3 text-sm text-gray-600">Berkas besar butuh beberapa detik sampai terunduh.</p>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
