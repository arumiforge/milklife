<?php
/**
 * Rekap kehadiran daftar ulang (F12-01, K195), tata letak `admin_tw`. Data
 * dari `DaftarUlangController::rekap()`.
 *
 * Kartu angka (`#angka-daftar-ulang [data-angka]`), lalu pilihan Per sekolah
 * / Per atlet (`data-jenis-rekap`) dengan tabel sisi server
 * (`admin/daftar-ulang/rekap/<jenis>/data`, `tabel-admin.js`), saringan,
 * Excel, PDF, dan untuk per sekolah daftar hadir PDF dengan kolom tanda
 * tangan. Tautan PDF mengikuti saringan tautan Excel
 * (`aset/js/daftar-ulang-rekap.js`).
 *
 * Batal dari rekap (F13-06, K224 butir 1): kolom Daftar ulang (per sekolah)
 * dan Verifikasi (per atlet) berisi tombol "Batalkan BIB diambil" /
 * "Batalkan Ikut" / "Batalkan Tidak ikut" dari kunci JSON `batal`, dengan
 * dialog `konfirmasi.js`; token CSRF dari `data-csrf-*` tabel, ikon dari
 * `<template data-ikon-batal>`. Kolom digabung (ID pendaftaran, NPSN, dan
 * kabupaten di bawah nama sekolah; KU dan putra/putri di bawah nama atlet;
 * waktu dan pengambil di kolom status) supaya nama
 * sekolah utuh dan kolom status terlihat di 1366 piksel. Excel dan PDF tetap
 * memuat semua kolom.
 *
 * ikon-sprite: school ticket-check circle-dashed users user-check user-x circle-help printer undo-2
 *
 * @var CodeIgniter\View\View                          $this
 * @var string                                         $jenis        sekolah | atlet
 * @var array<string, int>                             $angka        `RekapDaftarUlang::angka()`
 * @var list<string>                                   $kabupaten
 * @var list<array{id: int|string, nama: string}>      $kelompokUmur
 */

use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\HariLomba\RekapDaftarUlang;
use App\Libraries\Istilah;
use App\Libraries\PesertaPublik;

$atlet   = $jenis === 'atlet';
$dasar   = 'admin/daftar-ulang/rekap/' . $jenis;
$label   = kelas_label();
$pilihan = kelas_isian();
$angkaId = static fn (int $n): string => number_format($n, 0, ',', '.');
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?><?= $atlet ? 'Rekap kehadiran per atlet' : 'Rekap kehadiran' ?><?= $this->endSection() ?>
<?php // Tindakan berulang hari lomba: galat tetap kotak di atas isi, bukan jendela (F16-06, K322). ?>
<?= $this->section('pesan_singkat') ?>1<?= $this->endSection() ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<template data-ikon-batal><?= ikon('undo-2', 'size-4 shrink-0') ?></template>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <section aria-labelledby="judul-angka" id="angka-daftar-ulang">
        <h2 id="judul-angka" class="sr-only">Angka daftar ulang</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <?php foreach ([
                'sekolah'     => ['Sekolah Lunas', 'school'],
                'sudah'       => ['Sudah daftar ulang', 'ticket-check'],
                'belum'       => ['Belum daftar ulang', 'circle-dashed'],
                'ikut'        => ['Atlet ikut', 'user-check'],
                'tidak'       => ['Atlet tidak ikut', 'user-x'],
                'belum_atlet' => ['Atlet belum diverifikasi', 'circle-help'],
            ] as $kunci => [$teks, $ikon]) : ?>
                <?php // Kartu angka panel (K305 butir 3): label kiri, ikon polos abu-abu kanan atas. ?>
                <div class="rounded-xl border border-gray-200 bg-white p-3 sm:px-4" data-angka="<?= $kunci ?>">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm font-medium text-gray-600"><?= esc($teks) ?></p>
                        <?= ikon($ikon, 'size-5 shrink-0 text-gray-500') ?>
                    </div>
                    <p class="mt-1 text-2xl font-bold text-gray-900 tabular-nums" data-nilai><?= $angkaId($angka[$kunci]) ?></p>
                </div>
            <?php endforeach ?>
        </div>
        <p class="mt-2 text-sm text-gray-600">
            Dari <?= $angkaId($angka['atlet']) ?> atlet di pendaftaran Lunas. Atlet Tidak ikut keluar dari pembagian heat dan daftar peserta; datanya tetap tersimpan.
        </p>
    </section>

    <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-label="<?= $atlet ? 'Rekap per atlet' : 'Rekap per sekolah' ?>">
        <?= komponen('tab', [
            'label'   => 'Jenis rekap kehadiran',
            'susun'   => 'lipat',
            'atribut' => ['data-jenis-rekap' => true],
            'butir'   => [
                ['label' => 'Per sekolah', 'href' => site_url('admin/daftar-ulang/rekap'), 'aktif' => $jenis === 'sekolah'],
                ['label' => 'Per atlet', 'href' => site_url('admin/daftar-ulang/rekap/atlet'), 'aktif' => $jenis === 'atlet'],
            ],
        ]) ?>

        <?php /* Tombol di sel terakhir kisi saringan, bukan baris sendiri (K324 butir 2). */ ?>
        <form id="saringan-daftar-ulang" class="grid grid-cols-2 items-end gap-3 <?= $atlet ? 'sm:grid-cols-3 xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]' : 'lg:grid-cols-[repeat(3,minmax(0,1fr))_auto]' ?>" role="search" aria-label="Saring rekap kehadiran" data-saringan-tabel>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-status">Daftar ulang</label>
                <select class="<?= $pilihan ?>" id="saring-status" name="status">
                    <option value="">Semua</option>
                    <?php foreach (RekapDaftarUlang::STATUS_SEKOLAH as $kode => $teks) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($teks) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <?php if ($atlet) : ?>
                <div class="min-w-0">
                    <label class="<?= $label ?>" for="saring-ikut">Verifikasi atlet</label>
                    <select class="<?= $pilihan ?>" id="saring-ikut" name="ikut">
                        <option value="">Semua</option>
                        <?php foreach (AtletIkut::LABEL as $kode => $teks) : ?>
                            <option value="<?= esc($kode, 'attr') ?>"><?= esc($teks) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
            <?php endif ?>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-kelompok-umur">Kelompok umur</label>
                <select class="<?= $pilihan ?>" id="saring-kelompok-umur" name="kelompok_umur">
                    <option value="">Semua</option>
                    <?php foreach ($kelompokUmur as $ku) : ?>
                        <option value="<?= (int) $ku['id'] ?>"><?= esc($ku['nama']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <?php if ($atlet) : ?>
                <div class="min-w-0">
                    <label class="<?= $label ?>" for="saring-jenis-kelamin">Putra/putri</label>
                    <select class="<?= $pilihan ?>" id="saring-jenis-kelamin" name="jenis_kelamin">
                        <option value="">Semua</option>
                        <?php foreach (PesertaPublik::JENIS_KELAMIN as $kode => $teks) : ?>
                            <option value="<?= esc($kode, 'attr') ?>"><?= esc($teks) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
            <?php endif ?>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-kabupaten">Kabupaten</label>
                <select class="<?= $pilihan ?>" id="saring-kabupaten" name="kabupaten">
                    <option value="">Semua</option>
                    <?php foreach ($kabupaten as $kab) : ?>
                        <option value="<?= esc($kab, 'attr') ?>"><?= esc($kab) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="flex min-w-0 flex-wrap items-center gap-2" data-tombol-aksi>
                <?= komponen('tombol', ['label' => 'Kosongkan', 'tipe' => 'reset', 'varian' => 'kedua', 'ikon' => 'circle-x']) ?>
                <?php // Satu tombol Unduh bermenu (K305 butir 5): Excel, PDF, dan daftar hadir PDF ikut saringan tabel. ?>
                <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh rekap daftar ulang', 'butir' => array_merge([
                    ['jenis' => 'excel', 'href' => site_url($dasar . '/excel'), 'atribut' => ['id' => 'excel-daftar-ulang']],
                    ['jenis' => 'pdf', 'href' => site_url($dasar . '/pdf'), 'atribut' => ['id' => 'pdf-daftar-ulang', 'data-ikut-saringan' => '#excel-daftar-ulang']],
                ], $atlet ? [] : [
                    ['jenis' => 'pdf', 'href' => site_url('admin/daftar-ulang/daftar-hadir/pdf'), 'teks' => 'Daftar hadir', 'atribut' => ['id' => 'pdf-daftar-hadir', 'data-ikut-saringan' => '#excel-daftar-ulang']],
                ])]) ?>
            </div>
        </form>

        <?php if ($atlet) : ?>
            <table id="tabel-daftar-ulang" class="w-full" data-tabel-admin
                data-alamat="<?= site_url($dasar . '/data') ?>"
                data-saringan="#saringan-daftar-ulang" data-excel="#excel-daftar-ulang"
                data-rekap="atlet" data-csrf-nama="<?= esc(csrf_token(), 'attr') ?>" data-csrf-nilai="<?= esc(csrf_hash(), 'attr') ?>"
                data-kosong="Belum ada atlet dari pendaftaran Lunas."
                data-kosong-saring="Tidak ada atlet yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.">
                <caption class="sr-only">Rekap kehadiran per atlet</caption>
                <thead>
                    <tr>
                        <th data-bentuk="nomor" class="text-end">No</th>
                        <?php /* Kolom pendek selebar isinya (K324 butir 1); nama dan sekolah mengambil sisa. */ ?>
                        <th data-kolom="nomor_dada" class="w-px whitespace-nowrap"><?= esc(Istilah::web('bib')) ?></th>
                        <th data-kolom="nama" data-bentuk="atletRekap">Nama</th>
                        <th data-kolom="nomor_lomba" data-urut="tidak">Nomor lomba</th>
                        <th data-kolom="nama_sekolah" data-bentuk="sekolahAtletRekap"><?= esc(Istilah::web('sekolah')) ?></th>
                        <th data-kolom="keadaan" data-bentuk="verifikasiRekap" class="w-px">Verifikasi</th>
                        <th data-kolom="status" data-bentuk="statusDaftarUlang" class="w-px whitespace-nowrap"><?= esc(Istilah::web('bib')) ?> sekolah</th>
                    </tr>
                </thead>
            </table>
        <?php else : ?>
            <table id="tabel-daftar-ulang" class="w-full" data-tabel-admin
                data-alamat="<?= site_url($dasar . '/data') ?>"
                data-saringan="#saringan-daftar-ulang" data-excel="#excel-daftar-ulang"
                data-rekap="sekolah" data-csrf-nama="<?= esc(csrf_token(), 'attr') ?>" data-csrf-nilai="<?= esc(csrf_hash(), 'attr') ?>"
                data-kosong="Belum ada sekolah dengan pendaftaran Lunas."
                data-kosong-saring="Tidak ada sekolah yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.">
                <caption class="sr-only">Rekap kehadiran per sekolah</caption>
                <thead>
                    <tr>
                        <th data-bentuk="nomor" class="text-end">No</th>
                        <th data-kolom="nama_sekolah" data-bentuk="sekolahRekap"><?= esc(Istilah::web('sekolah')) ?></th>
                        <th data-kolom="jumlah_atlet" class="w-px whitespace-nowrap text-end">Atlet</th>
                        <th data-kolom="jumlah_ikut" class="w-px whitespace-nowrap text-end">Ikut</th>
                        <th data-kolom="jumlah_tidak" class="w-px whitespace-nowrap text-end">Tidak ikut</th>
                        <th data-kolom="jumlah_belum" class="w-px whitespace-nowrap text-end">Belum</th>
                        <th data-kolom="bib_diambil_pada" data-bentuk="bibRekap" class="w-px">Daftar ulang</th>
                    </tr>
                </thead>
            </table>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/daftar-ulang-rekap.js') ?>"></script>
<?= $this->endSection() ?>
