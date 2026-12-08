<?php
/**
 * Halaman Peserta publik (`/peserta`, F9-12), tata letak Tailwind `publik_tw`.
 *
 * Formulir saringan memakai GET, jadi tanpa JavaScript halaman tetap bisa
 * dicari dan dibuka per halaman (render server; server mengalihkan kirimannya
 * ke alamat bersih dengan 301). Dengan JavaScript, `aset/js/peserta.js`
 * menyusun alamat bersih (F15-41, K307 butir 4: `/peserta/ku-10/putri/2`,
 * `?cari=` hanya bila diisi) dari `data-penggal` pilihan dan memintanya
 * sebagai potongan HTML (`peserta/_hasil`) saat mengetik, memilih, atau
 * berpindah halaman, tanpa memuat ulang halaman; alamat peramban, tautan
 * `canonical`, dan panel Bagikan ikut berganti dan tombol Kembali memulihkan
 * saringan (K244).
 *
 * Pita judul bersama `tata_letak/_judul_halaman_tw`; formulir saringan di
 * bawahnya (F14-10, K247 butir 3).
 *
 * Isi hanya nama, sekolah, nomor atlet, kelompok umur, putra/putri, dan nomor
 * lomba dari pendaftaran Lunas (`App\Libraries\PesertaPublik`; teks halaman
 * menyebutnya "terverifikasi", K225), tanpa avatar (K244).
 *
 * Kalimat jumlah hasil (`[data-keterangan-peserta]`, `aria-live`) dan tombol
 * "Hapus saringan" (tombol kedua, hanya bila ada saringan) ada di luar
 * potongan, jadi tetap di tempatnya saat hasil berganti.
 * Kalimat itu tujuan gulir saat berpindah halaman, jadi memakai
 * `.target-jangkar` (`scroll-margin-top`, F15-33) supaya tidak tertutup kepala
 * lengket. Lencana nomor lomba bertautan dan paginasi bernomor ada di
 * `peserta/_kartu` dan `peserta/_hasil` (K303 butir 7). Petunjuk cari
 * terlipat di `seri/_keterangan` (K313).
 *
 * Ilustrasi nomor lomba G9-05 (K144, F9-17): saat saringan Nomor lomba
 * dipilih, gambarnya tampil di bawah formulir. Nama nomor dipetakan ke berkas
 * oleh `IlustrasiBeranda::nomor()` (milik F9-03), gambar putra atau putri
 * sesuai kategori nomor bila ada (K243); pilihan tanpa berkas tidak diberi
 * gambar (K41). Alamatnya di `data-gambar` tiap `<option>`.
 *
 * Istilah (F15-13): BIB, Kelompok umur, Putra/putri, nama kelompok umur
 * (KU), dan kata kategori di nama nomor memakai label web Pengaturan >
 * Istilah. Nilai saringan (`ku`, `jk`, `nomor`), penggal alamat, dan alamat
 * ilustrasi tetap.
 *
 * @var CodeIgniter\View\View $this
 * @var string $namaAcara
 * @var array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
 * @var list<array{id: int, nama: string, nomor: list<array{id: int, nama: string, kategori: string}>}> $pilihan
 * @var array{ku: array<int, string>, nomor: array<int, array{ku: int, penggal: string}>} $peta `PesertaPublik::peta()`
 * @var array{baris: list<array<string, mixed>>, total: int, halaman: int, jumlah_halaman: int, per_halaman: int}|null $hasil null bila pembatas laju menolak
 */

use App\Libraries\AlamatBersih;
use App\Libraries\IlustrasiBeranda;
use App\Libraries\Istilah;
use App\Libraries\PesertaPublik;

$kelasPilihan = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
$disaring     = PesertaPublik::disaring($saring);

// Ilustrasi G9-05 per nomor lomba (id => alamat), hanya yang berkasnya ada.
$gambarNomor = [];
$namaNomor   = [];

foreach ($pilihan as $ku) {
    foreach ($ku['nomor'] as $n) {
        $namaNomor[$n['id']] = Istilah::namaNomor($n['nama'], $n['kategori'] ?? '');
        $alamat              = IlustrasiBeranda::nomor($n['nama'], $n['kategori'] ?? null);

        if ($alamat !== null) {
            $gambarNomor[$n['id']] = $alamat;
        }
    }
}
$gambarTerpilih = $saring['nomor'] === null ? null : ($gambarNomor[$saring['nomor']] ?? null);
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Peserta – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Daftar atlet dari sekolah yang pendaftarannya sudah terverifikasi, lengkap dengan nomor atlet.<?= $this->endSection() ?>

<?= $this->section('kepala') ?>
    <meta name="robots" content="noindex">
    <link rel="canonical" href="<?= esc(site_url(PesertaPublik::jalur($saring, $peta, $saring['halaman'])), 'attr') ?>" data-kanonis>
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Meet the Athletes',
    'judul'   => 'Peserta',
    'ikon'    => 'users',
    'id'      => 'judul-peserta',
    'gambar'  => 'judul/peserta.webp',
    'teks'    => 'Atlet dari sekolah yang pendaftarannya sudah terverifikasi.',
], ['saveData' => false]) ?>

<section class="border-b border-gray-200 bg-white" aria-label="Cari peserta">
    <div class="mx-auto max-w-screen-xl px-4 py-6">
        <form action="<?= site_url('peserta') ?>" method="get" class="grid gap-4 md:grid-cols-12 md:items-end" role="search" data-saring-peserta>
            <div class="md:col-span-12 lg:col-span-5">
                <label for="cari-peserta" class="mb-1.5 block text-sm font-semibold text-gray-900">Cari nama, sekolah, atau <?= esc(Istilah::web('bib')) ?></label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-gray-500"><?= ikon('search', 'size-5') ?></span>
                    <input type="search" id="cari-peserta" name="cari" value="<?= esc($saring['q'], 'attr') ?>" maxlength="<?= PesertaPublik::PANJANG_CARI ?>" class="block min-h-12 w-full rounded-xl border border-gray-300 bg-white ps-11 pe-4 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100" placeholder="Nama, sekolah, atau <?= esc(Istilah::web('bib'), 'attr') ?>" autocomplete="off" enterkeyhint="search">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 md:col-span-9 md:grid-cols-3 lg:col-span-5">
                <div>
                    <label for="saring-ku" class="mb-1.5 block text-sm font-semibold text-gray-900"><?= esc(Istilah::web('kelompok_umur')) ?></label>
                    <select id="saring-ku" name="ku" class="<?= $kelasPilihan ?>">
                        <option value="">Semua</option>
                        <?php foreach ($pilihan as $ku) : ?>
                            <option value="<?= $ku['id'] ?>" data-penggal="<?= esc($peta['ku'][$ku['id']] ?? '', 'attr') ?>"<?= $saring['ku'] === $ku['id'] ? ' selected' : '' ?>><?= esc(Istilah::kelompokUmur($ku['nama'])) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div>
                    <label for="saring-jk" class="mb-1.5 block text-sm font-semibold text-gray-900"><?= esc(Istilah::web('putra') . '/' . Istilah::atau('putri', 'putri')) ?></label>
                    <select id="saring-jk" name="jk" class="<?= $kelasPilihan ?>">
                        <option value="">Semua</option>
                        <?php foreach (PesertaPublik::JENIS_KELAMIN as $kode => $label) : ?>
                            <option value="<?= $kode ?>" data-penggal="<?= AlamatBersih::jenisKelamin($kode) ?>"<?= $saring['jk'] === $kode ? ' selected' : '' ?>><?= esc(['L' => Istilah::web('putra'), 'P' => Istilah::web('putri')][$kode] ?? $label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-span-2 md:col-span-1">
                    <label for="saring-nomor" class="mb-1.5 block text-sm font-semibold text-gray-900">Nomor lomba</label>
                    <select id="saring-nomor" name="nomor" class="<?= $kelasPilihan ?>">
                        <option value="">Semua</option>
                        <?php foreach ($pilihan as $ku) : ?>
                            <optgroup label="<?= esc(Istilah::kelompokUmur($ku['nama']), 'attr') ?>" data-ku="<?= $ku['id'] ?>">
                                <?php foreach ($ku['nomor'] as $n) : ?>
                                    <option value="<?= $n['id'] ?>" data-penggal="<?= esc($peta['nomor'][$n['id']]['penggal'] ?? '', 'attr') ?>"<?= $saring['nomor'] === $n['id'] ? ' selected' : '' ?><?= isset($gambarNomor[$n['id']]) ? ' data-gambar="' . esc($gambarNomor[$n['id']], 'attr') . '"' : '' ?>><?= esc($namaNomor[$n['id']]) ?></option>
                                <?php endforeach ?>
                            </optgroup>
                        <?php endforeach ?>
                    </select>
                </div>
            </div>
            <div class="flex md:col-span-3 lg:col-span-2">
                <?= komponen('tombol', ['label' => 'Cari', 'tipe' => 'submit', 'ikon' => 'search', 'kelas' => 'flex-1', 'atribut' => ['data-tombol-cari' => '']]) ?>
            </div>
        </form>
        <?= view('seri/_keterangan', ['isi' => '<p>Cari nama, sekolah, atau nomor atlet (' . esc(Istilah::web('bib')) . ') untuk melihat nomor lombanya. Ketuk nomor lomba untuk membuka daftar ' . esc(mb_strtolower(Istilah::web('heat'))) . ' atau hasilnya, bila sudah diumumkan.</p>', 'kelas' => 'mt-2'], ['saveData' => false]) ?>

        <?php if ($gambarNomor !== []) : ?>
            <div class="mt-5 flex items-center gap-4 rounded-2xl bg-primary-50 p-3 pe-5<?= $gambarTerpilih === null ? ' hidden' : '' ?>" data-ilustrasi-nomor>
                <img<?= $gambarTerpilih === null ? '' : ' src="' . esc($gambarTerpilih, 'attr') . '"' ?> alt="" width="512" height="512" class="size-16 shrink-0 sm:size-20" data-gambar-nomor>
                <p class="min-w-0">
                    <span class="block text-xs font-semibold tracking-wide text-primary-700 uppercase">Nomor lomba</span>
                    <span class="block text-lg font-bold break-words text-primary-900" data-nama-nomor><?= esc($gambarTerpilih === null ? '' : ($namaNomor[$saring['nomor']] ?? '')) ?></span>
                </p>
            </div>
        <?php endif ?>
    </div>
</section>

<div class="mx-auto max-w-screen-xl px-4 py-6" data-daftar-peserta>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <p class="target-jangkar min-h-6 text-sm font-semibold text-gray-700 focus:outline-none" tabindex="-1" aria-live="polite" data-keterangan-peserta><?= esc(PesertaPublik::keterangan($hasil, $disaring)) ?></p>
        <?= komponen('tombol', ['label' => 'Hapus saringan', 'href' => site_url('peserta'), 'varian' => 'kedua', 'ikon' => 'x', 'atribut' => ['hidden' => ! $disaring, 'data-hapus-saringan' => '']]) ?>
    </div>

    <div class="mb-4" hidden data-pesan-galat>
        <?= komponen('peringatan', ['jenis' => 'bahaya', 'isi' => 'Daftar peserta gagal dimuat. Periksa sambungan internet, lalu coba lagi.']) ?>
    </div>

    <div hidden data-kerangka-peserta>
        <?= komponen('kerangka', ['jenis' => 'tabel', 'baris' => 8, 'label' => 'Memuat daftar peserta…']) ?>
    </div>

    <?= view('peserta/_hasil', ['saring' => $saring, 'hasil' => $hasil, 'peta' => $peta], ['saveData' => false]) ?>

    <p class="mt-8 text-sm text-gray-600">
        Nama atau nomor lomba salah? Hubungi panitia lewat halaman <a href="<?= site_url('bantuan') ?>" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">Bantuan</a>.
    </p>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/peserta.js') ?>"></script>
<?= $this->endSection() ?>
