<?php
/**
 * Pengaturan > Istilah (`/admin/pengaturan/istilah`, F15-12, K273,
 * `Admin\Pengaturan\IstilahController`), tata letak `admin_tw`: tombol paket
 * Indonesia dan Internasional (dengan konfirmasi), lalu satu formulir berisi
 * tabel per kelompok istilah (`Istilah::KELOMPOK`): Istilah, Label web,
 * Label laporan, Dipakai di, dan tombol Kembalikan bawaan per baris
 * (`name="kembalikan" value="<kunci>"`). Ditampilkan ulang dengan isian yang
 * diketik bila ada yang salah; id kotak `web-<kunci>` dan `laporan-<kunci>`
 * sama dengan kunci galat.
 *
 * @var CodeIgniter\View\View                                                $this
 * @var array<string, array{web: string, laporan: string}>                   $isian    label per kunci
 * @var array<string, string>                                                $galat    pesan per kotak
 * @var array<string, list<array{kunci: string, istilah: string, web: string, laporan: string, bawaan: string, panjang: int, dipakai: string, disunting: bool}>> $kelompok
 * @var string|null                                                          $paket    paket yang sama persis dengan label sekarang
 * @var bool                                                                 $bawaan   semua label masih bawaan sistem
 *
 * ikon-sprite: languages rotate-ccw check globe flag
 */

use App\Libraries\Istilah;

$kartu = kelas_kartu();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Istilah<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Istilah<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [
    ['label' => 'Pengaturan', 'alamat' => 'admin/pengaturan'],
    ['label' => 'Istilah'],
]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Ganti sebutan yang dipakai sistem, misalnya BIB menjadi COMP atau Sekolah menjadi TEAM.
        <strong>Label web</strong> tampil di halaman publik, panel, videotron, dan flyer. <strong>Label laporan</strong> tampil di PDF dan Excel resmi.
        Tanya-jawab, pengumuman, dan panduan tidak ikut berubah.
    </p>

    <?php // Cakupan sejak F15-13 dan F15-22: semua keluaran di kolom Dipakai di; data tersimpan, Excel jadwal, dan nama berkas tetap. ?>
    <?php ob_start() ?>
        Label baru langsung dipakai di tempat yang tertulis di kolom <strong>Dipakai di</strong>, setelah Anda menyimpan.
        Yang tidak berubah: data yang sudah tersimpan (misalnya kode DNS hanya berganti sebutan saat ditampilkan), judul kolom Excel jadwal untuk impor dan ekspor, dan nama berkas unduhan.
    <?= komponen('peringatan', ['jenis' => 'info', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'status', 'data-info-istilah' => '']]) ?>

    <section class="<?= $kartu ?> space-y-3" aria-labelledby="judul-paket-istilah">
        <h2 id="judul-paket-istilah" class="flex items-center gap-2 text-lg font-bold text-gray-900"><?= ikon('languages', 'text-primary-700') ?> Paket istilah</h2>
        <p class="text-sm text-gray-600" data-paket-sekarang="<?= esc($paket ?? ($bawaan ? 'bawaan' : 'campuran'), 'attr') ?>">
            <?php if ($paket !== null) : ?>
                Semua label sekarang memakai paket <strong><?= esc(Istilah::PAKET[$paket]) ?></strong>.
            <?php elseif ($bawaan) : ?>
                Semua label sekarang memakai <strong>bawaan sistem</strong>: paket Indonesia, kecuali judul kolom hasil (Peringkat, Tahun lahir, Waktu, Jarak, Tinggi, Poin) yang memakai label Internasional supaya tabel PDF ringkas.
            <?php else : ?>
                Label sekarang campuran: sudah diubah satu per satu.
            <?php endif ?>
            Paket mengisi semua label web dan laporan sekaligus; setelah itu label masih bisa diubah satu per satu.
        </p>
        <div class="flex flex-wrap gap-2">
            <?php foreach (['indonesia' => 'flag', 'internasional' => 'globe'] as $kunciPaket => $ikonPaket) : ?>
                <form action="<?= site_url('admin/pengaturan/istilah/paket') ?>" method="post"
                    data-konfirmasi="<?= esc('Semua label web dan laporan diganti isi paket ' . Istilah::PAKET[$kunciPaket] . '. Label yang sudah diubah satu per satu ikut diganti.', 'attr') ?>"
                    data-konfirmasi-judul="<?= esc('Pakai paket ' . Istilah::PAKET[$kunciPaket] . '?', 'attr') ?>"
                    data-konfirmasi-tombol="<?= esc('Pakai paket ' . Istilah::PAKET[$kunciPaket], 'attr') ?>"
                    data-konfirmasi-jenis="utama">
                    <?= csrf_field() ?>
                    <input type="hidden" name="paket" value="<?= esc($kunciPaket, 'attr') ?>">
                    <?= komponen('tombol', ['label' => 'Pakai paket ' . Istilah::PAKET[$kunciPaket], 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => $ikonPaket, 'atribut' => ['data-paket' => $kunciPaket]]) ?>
                </form>
            <?php endforeach ?>
        </div>
    </section>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/istilah') ?>" method="post" novalidate class="space-y-4" data-formulir-istilah data-formulir-simpan>
        <?= csrf_field() ?>
        <?php // Tombol pertama formulir dipakai saat admin menekan Enter: simpan, bukan Kembalikan bawaan. ?>
        <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Simpan istilah</button>
        <?php foreach ($kelompok as $kunciKelompok => $daftar) : ?>
            <?php if ($daftar === []) {
                continue;
            } ?>
            <section class="space-y-2" aria-labelledby="judul-istilah-<?= esc($kunciKelompok, 'attr') ?>" data-kelompok-istilah="<?= esc($kunciKelompok, 'attr') ?>">
                <h2 id="judul-istilah-<?= esc($kunciKelompok, 'attr') ?>" class="text-lg font-bold text-gray-900"><?= esc(Istilah::KELOMPOK[$kunciKelompok]) ?></h2>
                <div class="relative overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-lembut">
                    <table class="w-full text-left text-sm text-gray-700">
                        <caption class="sr-only">Istilah kelompok <?= esc(Istilah::KELOMPOK[$kunciKelompok]) ?></caption>
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                            <tr>
                                <th scope="col" class="px-3 py-3 sm:px-4">Istilah</th>
                                <th scope="col" class="min-w-44 px-3 py-3 sm:px-4">Label web</th>
                                <th scope="col" class="min-w-44 px-3 py-3 sm:px-4">Label laporan</th>
                                <th scope="col" class="hidden px-3 py-3 sm:px-4 lg:table-cell">Dipakai di</th>
                                <th scope="col" class="px-3 py-3 text-end sm:px-4"><span class="sr-only">Kembalikan bawaan</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar as $baris) : ?>
                                <?php
                                $kunci  = $baris['kunci'];
                                $sel    = static function (string $jenis) use ($kunci, $isian, $galat, $baris): string {
                                    $id    = $jenis . '-' . $kunci;
                                    $salah = isset($galat[$id]);

                                    return '<label for="' . esc($id, 'attr') . '" class="sr-only">' . esc(Istilah::JENIS[$jenis] . ' ' . $baris['istilah']) . '</label>'
                                        . '<input type="text" id="' . esc($id, 'attr') . '" name="' . esc($jenis . '[' . $kunci . ']', 'attr') . '"'
                                        . ' value="' . esc($isian[$kunci][$jenis] ?? $baris[$jenis], 'attr') . '" maxlength="' . $baris['panjang'] . '" required'
                                        . ' class="' . kelas_isian($salah) . '"'
                                        . ($salah ? ' aria-invalid="true" aria-describedby="' . esc($id, 'attr') . '-galat"' : '') . '>'
                                        . ($salah ? '<p id="' . esc($id, 'attr') . '-galat" class="mt-1 text-xs font-medium text-red-700">' . esc($galat[$id]) . '</p>' : '');
                                };
                                ?>
                                <tr class="border-t border-gray-100 align-top" data-istilah="<?= esc($kunci, 'attr') ?>"<?= $baris['disunting'] ? ' data-disunting="1"' : '' ?>>
                                    <th scope="row" class="px-3 py-3 font-semibold text-gray-900 sm:px-4">
                                        <?= esc($baris['istilah']) ?>
                                        <span class="mt-0.5 block text-xs font-normal text-gray-600">Bawaan: <?= esc($baris['bawaan']) ?> · paling banyak <?= $baris['panjang'] ?> huruf</span>
                                    </th>
                                    <td class="px-3 py-2 sm:px-4"><?= $sel('web') ?></td>
                                    <td class="px-3 py-2 sm:px-4"><?= $sel('laporan') ?></td>
                                    <td class="hidden px-3 py-3 text-gray-600 sm:px-4 lg:table-cell"><?= esc($baris['dipakai']) ?></td>
                                    <td class="px-3 py-2 text-end sm:px-4">
                                        <?php if ($baris['disunting']) : ?>
                                            <?= komponen('tombol', ['label' => 'Kembalikan bawaan', 'tipe' => 'submit', 'varian' => 'hantu', 'ukuran' => 'kecil', 'ikon' => 'rotate-ccw', 'atribut' => [
                                                'name'            => 'kembalikan',
                                                'value'           => $kunci,
                                                'aria-label'      => 'Kembalikan ' . $baris['istilah'] . ' ke bawaan ' . $baris['bawaan'],
                                                'data-kembalikan' => $kunci,
                                            ]]) ?>
                                        <?php else : ?>
                                            <span class="text-xs text-gray-500">Bawaan</span>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach ?>

        <div class="flex flex-wrap gap-2">
            <?= komponen('tombol', ['label' => 'Simpan istilah', 'tipe' => 'submit', 'ikon' => 'check']) ?>
        </div>
    </form>
</div>
<?= komponen('bilah_simpan') ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
