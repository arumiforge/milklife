<?php
/**
 * BIB khusus (K268), tata letak `admin_tw`. Data dari `BibKhususController`.
 *
 * - Penjelasan singkat: hanya BIB, di luar sistem pendaftaran, tanpa biaya;
 *   bedanya dengan pendaftaran susulan.
 * - Formulir `#formulir-bib-khusus`: beberapa baris nama, sekolah, dan
 *   kelompok umur (`baris[<i>][…]`). Tanpa JavaScript tampil tiga baris;
 *   `admin-bib-khusus.js` menambah baris (menyalin sekolah dan KU baris
 *   terakhir yang KU-nya dipilih) dan menghapus baris.
 * - `#bib-baru`: BIB yang baru dibuat, dengan ZIP JPG khusus BIB itu.
 * - `#daftar-bib-khusus`: tabel `#tabel-bib-khusus` (`data-tabel-klien`)
 *   dengan centang untuk ZIP dan hapus yang dipilih, unduh JPG, ubah, hapus.
 *
 * ikon-sprite: badge-plus plus x trash-2 pencil file-archive
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{id: int, nama: string, awalan: string, berikutnya: string|null, bisa_dipesan: int}> $ku `BibCadangan::ringkasan()`
 * @var list<array{id: int, nomor_dada: string, nama: string, sekolah: string, kelompok_umur_id: int, kelompok_umur: string, dibuat_pada: string, dibuat_oleh: string, diubah_pada: string}> $daftar
 * @var list<int> $baru id BIB yang baru dibuat
 * @var list<array{nama: string, sekolah: string, ku: int}> $isian
 * @var array<string, string> $galat ringkasan isian salah
 * @var array<int, array<string, string>> $galatBaris
 */

use App\Libraries\Panel\BibKhusus;

$kartu  = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$kepala = 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700';
$alamat = site_url('admin/bib-khusus');
$baruId = array_flip($baru);
$bibBaru = array_values(array_filter($daftar, static fn (array $b): bool => isset($baruId[$b['id']])));

/**
 * Satu baris formulir; `$i` angka atau `__i__` untuk templat JavaScript.
 *
 * @param array{nama: string, sekolah: string, ku: int} $r
 * @param array<string, string>                         $g
 */
$baris = static function (int|string $i, array $r, array $g) use ($ku): string {
    $id    = 'baris-' . $i;
    $nomor = is_int($i) ? $i + 1 : '';
    ob_start();
    ?>
    <li class="grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:grid-cols-12 sm:items-start" data-baris>
        <p class="text-sm font-bold text-gray-900 sm:col-span-12" data-judul-baris>Nama <span data-nomor-baris><?= $nomor ?></span></p>
        <div class="sm:col-span-5">
            <label class="<?= kelas_label() ?>" for="<?= $id ?>-nama">Nama</label>
            <input type="text" class="<?= kelas_isian(isset($g['nama'])) ?>" id="<?= $id ?>-nama" name="baris[<?= $i ?>][nama]" value="<?= esc($r['nama'], 'attr') ?>"
                maxlength="<?= BibKhusus::NAMA_MAKS ?>" autocomplete="off" data-isian="nama"<?= isset($g['nama']) ? ' aria-invalid="true" aria-describedby="' . $id . '-nama-galat"' : '' ?>>
            <?php if (isset($g['nama'])) : ?><p class="mt-1 text-sm text-red-700" id="<?= $id ?>-nama-galat"><?= esc($g['nama']) ?></p><?php endif ?>
        </div>
        <div class="sm:col-span-4">
            <label class="<?= kelas_label() ?>" for="<?= $id ?>-sekolah">Sekolah <span class="font-normal text-gray-600">(boleh kosong)</span></label>
            <input type="text" class="<?= kelas_isian(isset($g['sekolah'])) ?>" id="<?= $id ?>-sekolah" name="baris[<?= $i ?>][sekolah]" value="<?= esc($r['sekolah'], 'attr') ?>"
                maxlength="<?= BibKhusus::SEKOLAH_MAKS ?>" autocomplete="off" data-isian="sekolah"<?= isset($g['sekolah']) ? ' aria-invalid="true" aria-describedby="' . $id . '-sekolah-galat"' : '' ?>>
            <?php if (isset($g['sekolah'])) : ?><p class="mt-1 text-sm text-red-700" id="<?= $id ?>-sekolah-galat"><?= esc($g['sekolah']) ?></p><?php endif ?>
        </div>
        <div class="sm:col-span-3">
            <label class="<?= kelas_label() ?>" for="<?= $id ?>-ku">Kelompok umur</label>
            <div class="flex items-start gap-2">
                <select class="<?= kelas_isian(isset($g['ku'])) ?>" id="<?= $id ?>-ku" name="baris[<?= $i ?>][ku]" data-isian="ku"<?= isset($g['ku']) ? ' aria-invalid="true" aria-describedby="' . $id . '-ku-galat"' : '' ?>>
                    <option value="">Pilih KU</option>
                    <?php foreach ($ku as $k) : ?>
                        <option value="<?= $k['id'] ?>"<?= $r['ku'] === $k['id'] ? ' selected' : '' ?><?= $k['berikutnya'] === null ? ' disabled' : '' ?>>
                            <?= esc($k['nama']) ?><?= $k['berikutnya'] === null ? ' (awalan penuh)' : '' ?>
                        </option>
                    <?php endforeach ?>
                </select>
                <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 focus:outline-none focus:ring-4 focus:ring-gray-100" data-hapus-baris hidden>
                    <?= ikon('x', 'size-5') ?><span class="sr-only">Hapus baris ini</span>
                </button>
            </div>
            <?php if (isset($g['ku'])) : ?><p class="mt-1 text-sm text-red-700" id="<?= $id ?>-ku-galat"><?= esc($g['ku']) ?></p><?php endif ?>
        </div>
    </li>
    <?php

    return (string) ob_get_clean();
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>BIB khusus<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>BIB khusus<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4" id="bib-khusus">
    <section class="<?= $kartu ?> space-y-2" aria-labelledby="judul-tentang-bib-khusus">
        <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-tentang-bib-khusus"><?= ikon('badge-plus', 'size-5 text-primary-700') ?> BIB untuk permintaan khusus panitia</h2>
        <p class="text-sm text-gray-700">
            Buat BIB bernama untuk orang yang tidak terdaftar di web. BIB khusus <strong>hanya gambar BIB</strong>: tidak masuk pendaftaran, rekap, biaya, heat, hasil, klasemen, daftar ulang, atau halaman Peserta.
        </p>
        <p class="text-sm text-gray-700">
            Nomornya melanjutkan nomor terakhir kelompok umur yang dipilih, setelah nomor atlet dan BIB cadangan, jadi tidak dipakai atlet lain. Nama kelompok umur tercetak di atas BIB.
        </p>
        <p class="text-sm text-gray-700">
            Atlet yang ikut lomba tetap didaftarkan lewat <a class="font-semibold text-primary-700 hover:underline" href="<?= site_url('admin/pendaftaran-susulan') ?>">Pendaftaran susulan</a>.
        </p>
    </section>

    <section class="<?= $kartu ?> space-y-4" aria-labelledby="judul-buat-bib-khusus">
        <div>
            <h2 class="text-lg font-bold text-gray-900" id="judul-buat-bib-khusus">Buat BIB khusus</h2>
            <p class="mt-1 text-sm text-gray-600">Isi satu nama per baris, paling banyak <?= BibKhusus::BARIS_MAKS ?> nama sekali buat. Baris yang namanya kosong dilewati.</p>
        </div>

        <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

        <?php if ($ku === []) : ?>
            <?= komponen('kosong', ['padat' => true, 'ikon' => 'badge-plus', 'judul' => 'Belum ada kelompok umur', 'teks' => 'Atur kelompok umur dan awalan nomor atlet (BIB) di Pengaturan > Kelompok umur.']) ?>
        <?php else : ?>
            <form action="<?= $alamat ?>" method="post" class="space-y-3" id="formulir-bib-khusus" data-kirim-sekali>
                <?= csrf_field() ?>
                <ol class="space-y-3" data-daftar-baris data-baris-maks="<?= BibKhusus::BARIS_MAKS ?>">
                    <?php foreach ($isian as $i => $r) : ?>
                        <?= $baris($i, $r, $galatBaris[$i] ?? []) ?>
                    <?php endforeach ?>
                </ol>
                <template data-templat-baris><?= $baris('__i__', ['nama' => '', 'sekolah' => '', 'ku' => 0], []) ?></template>
                <div class="flex flex-wrap items-center gap-2">
                    <?= komponen('tombol', ['label' => 'Buat BIB khusus', 'tipe' => 'submit', 'ikon' => 'badge-plus']) ?>
                    <?= komponen('tombol', ['label' => 'Tambah baris', 'varian' => 'kedua', 'ikon' => 'plus', 'atribut' => ['data-tambah-baris' => true, 'hidden' => true]]) ?>
                    <p class="text-sm text-gray-600" data-pesan-baris aria-live="polite"></p>
                </div>
            </form>
        <?php endif ?>
    </section>

    <?php if ($bibBaru !== []) : ?>
        <section class="scroll-mt-20 space-y-3 rounded-2xl border border-green-200 bg-green-50 p-4 sm:p-5" id="bib-baru" aria-labelledby="judul-bib-baru" tabindex="-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-gray-900" id="judul-bib-baru"><?= count($bibBaru) ?> BIB khusus baru</h2>
                <?= komponen('tombol', ['label' => 'Unduh ZIP JPG BIB baru', 'href' => $alamat . '/zip?' . http_build_query(['id' => array_column($bibBaru, 'id')]), 'ikon' => 'file-archive', 'atribut' => ['id' => 'zip-bib-baru']]) ?>
            </div>
            <ul class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($bibBaru as $b) : ?>
                    <li class="flex items-center gap-3 rounded-xl border border-green-200 bg-white p-3">
                        <span class="text-xl font-extrabold tabular-nums text-gray-900"><?= esc($b['nomor_dada']) ?></span>
                        <span class="min-w-0 flex-1 text-sm">
                            <span class="block truncate font-semibold text-gray-900"><?= esc($b['nama']) ?></span>
                            <span class="block truncate text-gray-600"><?= esc($b['kelompok_umur']) ?><?= $b['sekolah'] !== '' ? ' · ' . esc($b['sekolah']) : '' ?></span>
                        </span>
                        <?= komponen('tombol_unduh', ['jenis' => 'jpg', 'href' => $alamat . '/' . $b['id'] . '/jpg', 'label' => 'Unduh JPG BIB ' . $b['nomor_dada'] . ' ' . $b['nama'], 'atribut' => ['download' => true]]) ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endif ?>

    <section class="<?= $kartu ?> scroll-mt-20 space-y-3" id="daftar-bib-khusus" aria-labelledby="judul-daftar-bib-khusus">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="text-lg font-bold text-gray-900" id="judul-daftar-bib-khusus">Daftar BIB khusus</h2>
                <p class="mt-1 text-sm text-gray-600"><?= $daftar === [] ? 'Belum ada BIB khusus.' : count($daftar) . ' BIB, urut kelompok umur lalu nomor.' ?></p>
            </div>
            <?php if ($daftar !== []) : ?>
                <?= komponen('tombol_unduh', ['jenis' => 'zip', 'href' => $alamat . '/zip', 'label' => 'Unduh ZIP gambar semua BIB khusus', 'teks' => 'Unduh ZIP JPG semua', 'atribut' => ['id' => 'zip-bib-khusus-semua']]) ?>
            <?php endif ?>
        </div>

        <?php if ($daftar === []) : ?>
            <?= komponen('kosong', ['padat' => true,
                'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
                'ikon'   => 'badge-plus',
                'judul'  => 'Belum ada BIB khusus',
                'teks'   => 'Isi nama, sekolah, dan kelompok umur di formulir di atas, lalu tekan Buat BIB khusus.',
            ]) ?>
        <?php else : ?>
            <div class="flex flex-wrap items-center gap-2" data-aksi-pilihan>
                <form action="<?= $alamat ?>/zip" method="get" id="pilih-bib-khusus">
                    <?= komponen('tombol', ['label' => 'Unduh ZIP yang dipilih', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'file-archive', 'atribut' => ['data-butuh-pilihan' => true]]) ?>
                </form>
                <form action="<?= $alamat ?>/hapus" method="post" id="hapus-pilihan-bib-khusus" hidden
                    data-konfirmasi="BIB khusus yang dipilih dihapus. BIB yang sudah dicetak dengan nomor itu jangan dipakai lagi."
                    data-konfirmasi-judul="Hapus BIB khusus yang dipilih?" data-konfirmasi-tombol="Hapus">
                    <?= csrf_field() ?>
                    <?= komponen('tombol', ['label' => 'Hapus yang dipilih', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'ikon' => 'trash-2', 'atribut' => ['data-butuh-pilihan' => true]]) ?>
                </form>
                <p class="text-sm text-gray-600" data-jumlah-pilihan aria-live="polite">Centang BIB untuk mengunduh ZIP beberapa BIB saja.</p>
            </div>

            <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" id="tabel-bib-khusus" data-tabel-klien>
                    <caption class="sr-only">Daftar BIB khusus, urut kelompok umur lalu nomor</caption>
                    <thead class="<?= $kepala ?>">
                        <tr>
                            <th scope="col" class="w-12 px-3 py-3 sm:px-4" data-tanpa-urut>
                                <input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" data-centang-semua="#tabel-bib-khusus" aria-label="Pilih semua BIB khusus">
                            </th>
                            <th scope="col" class="px-3 py-3 sm:px-4">BIB</th>
                            <th scope="col" class="px-3 py-3 sm:px-4">Nama</th>
                            <th scope="col" class="hidden px-3 py-3 sm:px-4 md:table-cell">Sekolah</th>
                            <th scope="col" class="px-3 py-3 sm:px-4" data-saring-kolom>KU</th>
                            <th scope="col" class="hidden px-3 py-3 sm:px-4 lg:table-cell">Dibuat</th>
                            <th scope="col" class="px-3 py-3 text-end sm:px-4" data-tanpa-urut>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $b) : ?>
                            <tr class="scroll-mt-20 border-t border-gray-100 hover:bg-gray-50<?= isset($baruId[$b['id']]) ? ' bg-green-50' : '' ?>" id="bib-<?= $b['id'] ?>" data-bib="<?= esc($b['nomor_dada'], 'attr') ?>">
                                <td class="px-3 py-3 sm:px-4">
                                    <input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" name="id[]" value="<?= $b['id'] ?>" form="pilih-bib-khusus"
                                        id="pilih-<?= $b['id'] ?>" data-pilih-bib aria-label="Pilih BIB <?= esc($b['nomor_dada'], 'attr') ?> <?= esc($b['nama'], 'attr') ?>">
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 font-bold tabular-nums text-gray-900 sm:px-4"><?= esc($b['nomor_dada']) ?></td>
                                <td class="px-3 py-3 sm:px-4" data-tanpa-ringkas>
                                    <span class="font-semibold text-gray-900"><?= esc($b['nama']) ?></span>
                                    <?php if ($b['sekolah'] !== '') : ?>
                                        <span class="block text-xs text-gray-600 md:hidden"><?= esc($b['sekolah']) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="hidden px-3 py-3 sm:px-4 md:table-cell"><?= esc($b['sekolah']) ?></td>
                                <td class="whitespace-nowrap px-3 py-3 sm:px-4"><?= esc($b['kelompok_umur']) ?></td>
                                <td class="hidden px-3 py-3 text-xs text-gray-600 sm:px-4 lg:table-cell" data-tanpa-ringkas>
                                    <?= esc(tanggal_id($b['dibuat_pada'])) ?><?= $b['dibuat_oleh'] !== '' ? '<span class="block">oleh ' . esc($b['dibuat_oleh']) . '</span>' : '' ?>
                                </td>
                                <td class="px-3 py-3 sm:px-4">
                                    <div class="flex justify-end gap-1.5">
                                        <?= komponen('tombol_unduh', ['jenis' => 'jpg', 'href' => $alamat . '/' . $b['id'] . '/jpg', 'label' => 'Unduh JPG BIB ' . $b['nomor_dada'] . ' ' . $b['nama'], 'atribut' => ['download' => true, 'data-unduh-jpg' => $b['id']]]) ?>
                                        <?= komponen('tombol', ['label' => 'Ubah', 'href' => $alamat . '/' . $b['id'] . '/ubah', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'pencil', 'labelKelas' => 'sr-only', 'atribut' => ['aria-label' => 'Ubah BIB ' . $b['nomor_dada'] . ' ' . $b['nama']]]) ?>
                                        <form action="<?= $alamat ?>/hapus" method="post"
                                            data-konfirmasi="<?= esc('BIB khusus ' . $b['nomor_dada'] . ' ' . $b['nama'] . ' dihapus. BIB yang sudah dicetak dengan nomor itu jangan dipakai lagi.', 'attr') ?>"
                                            data-konfirmasi-judul="Hapus BIB khusus?" data-konfirmasi-tombol="Hapus">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id[]" value="<?= $b['id'] ?>">
                                            <?= komponen('tombol', ['label' => 'Hapus', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'ikon' => 'trash-2', 'labelKelas' => 'sr-only', 'atribut' => ['aria-label' => 'Hapus BIB ' . $b['nomor_dada'] . ' ' . $b['nama']]]) ?>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/centang-semua.js') ?>"></script>
<script src="<?= aset('js/admin-bib-khusus.js') ?>"></script>
<?= $this->endSection() ?>
