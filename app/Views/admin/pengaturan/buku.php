<?php
/**
 * Pengaturan > Buku (F15-18, K294, `Admin\Pengaturan\BukuController`):
 * sampul Buku Acara dan Buku Hasil, teks kaki, logo kop Buku Hasil, kota,
 * dan dua penanda tangan. Tata letak `admin_tw`.
 *
 * Pil (F16-09, K325, `BukuController::PIL`): Sampul, Kop dan logo, Kaki
 * halaman, Tanda tangan; hanya pil yang dibuka yang dirender, formulir
 * membawa isian tersembunyi `tab`.
 *
 * @var CodeIgniter\View\View  $this
 * @var App\Libraries\Panel\PilPengaturan $pil
 * @var string                 $pilAktif
 * @var array<string, string>  $isian      nilai di formulir (teks dan jalur gambar)
 * @var array<string, string>  $galat
 * @var array<string, string>  $tersimpan  nilai tersimpan (`PengaturanBuku::semua()`)
 * @var string                 $kakiAwal   teks kaki bila isian kosong (nama acara)
 */

use App\Libraries\HariLomba\PengaturanBuku;
use App\Libraries\Unggahan;

$kartu = kelas_kartu();

/**
 * Isian teks satu baris.
 */
$teks = static function (string $kunci, string $bantuan = '', string $contoh = '') use ($isian, $galat): string {
    [$label, $panjang] = PengaturanBuku::TEKS[$kunci];
    $salah = isset($galat[$kunci]);
    $html  = '<div><label for="' . $kunci . '" class="' . kelas_label() . '">' . esc($label) . '</label>'
        . '<input type="text" class="' . kelas_isian($salah) . '" id="' . $kunci . '" name="' . $kunci . '" maxlength="' . $panjang . '"'
        . ' value="' . esc($isian[$kunci], 'attr') . '"' . ($contoh !== '' ? ' placeholder="' . esc($contoh, 'attr') . '"' : '')
        . ($salah ? ' aria-invalid="true"' : '') . ' aria-describedby="' . $kunci . '-bantuan' . ($salah ? ' ' . $kunci . '-galat' : '') . '">';

    if ($salah) {
        $html .= '<p id="' . $kunci . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kunci]) . '</p>';
    }

    return $html . '<p id="' . $kunci . '-bantuan" class="mt-1.5 text-sm text-gray-600">' . esc($bantuan !== '' ? $bantuan : 'Paling banyak ' . $panjang . ' huruf.') . '</p></div>';
};

/**
 * Unggah gambar dengan pratinjau dan centang hapus.
 */
$gambar = static function (string $kunci, string $bantuan) use ($tersimpan, $galat): string {
    [$label, $hanyaPng] = PengaturanBuku::GAMBAR[$kunci];
    $ada   = $tersimpan[$kunci] !== '' && (new Unggahan())->ada($tersimpan[$kunci]);
    $salah = isset($galat[$kunci]);
    $html  = '<div data-gambar-buku="' . $kunci . '">';

    if ($ada) {
        $html .= '<div class="mb-2 flex h-32 w-full max-w-xs items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50 p-1">'
            . '<img src="' . esc(base_url($tersimpan[$kunci]), 'attr') . '" alt="' . esc($label . ' saat ini', 'attr') . '" class="max-h-full max-w-full object-contain"></div>';
    }

    $html .= '<label for="' . $kunci . '" class="' . kelas_label() . '">' . esc(($ada ? 'Ganti ' : 'Unggah ') . lcfirst($label)) . '</label>'
        . '<input type="file" class="block w-full max-w-md cursor-pointer rounded-lg border text-sm file:me-3 file:min-h-11 file:border-0 file:bg-gray-100 file:px-4 file:font-semibold file:text-gray-900 hover:file:bg-gray-200 '
        . ($salah ? 'border-red-500 bg-red-50 text-red-900' : 'border-gray-300 bg-white text-gray-900') . '" id="' . $kunci . '" name="' . $kunci . '"'
        . ' accept="' . ($hanyaPng ? 'image/png' : 'image/jpeg,image/png') . '" data-ukuran-maksimal="' . PengaturanBuku::BATAS_GAMBAR . '"'
        . ($salah ? ' aria-invalid="true"' : '') . ' aria-describedby="' . $kunci . '-bantuan' . ($salah ? ' ' . $kunci . '-galat' : '') . '">';

    if ($salah) {
        $html .= '<p id="' . $kunci . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kunci]) . '</p>';
    }

    $html .= '<p id="' . $kunci . '-bantuan" class="mt-1.5 text-sm text-gray-600">' . esc(($hanyaPng ? 'PNG' : 'JPG atau PNG') . ', paling besar '
        . Unggahan::ukuranTeks(PengaturanBuku::BATAS_GAMBAR) . '. ' . $bantuan) . '</p>';

    if ($ada) {
        $html .= '<label class="mt-1 inline-flex min-h-11 items-center gap-2" for="hapus_' . $kunci . '">'
            . '<input class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" value="1" id="hapus_' . $kunci . '" name="hapus_' . $kunci . '"'
            . ' data-konfirmasi-centang="' . esc(lcfirst($label) . ' dihapus dari server saat pengaturan disimpan.', 'attr') . '" data-konfirmasi-tombol="Hapus gambar">'
            . '<span class="text-sm text-gray-900">Hapus ' . esc(lcfirst($label)) . '</span></label>';
    }

    return $html . '</div>';
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pengaturan buku<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Buku<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Pengaturan Buku Acara dan Buku Hasil yang dicetak untuk petugas. Buku Acara diunduh di
        <a href="<?= site_url('admin/jadwal-pertandingan') ?>" class="font-semibold text-primary-700 underline">Jadwal pertandingan</a>.
    </p>

    <?= view('admin/pengaturan/_pil', ['pil' => $pil, 'pilAktif' => $pilAktif, 'labelPil' => 'Bagian pengaturan buku'], ['saveData' => false]) ?>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/buku') ?>" method="post" enctype="multipart/form-data" novalidate class="space-y-4" data-pengaturan-buku>
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="<?= esc($pilAktif, 'attr') ?>">

        <?php if ($pilAktif === 'sampul') : ?>
            <section id="sampul" class="<?= $kartu ?> space-y-4" aria-labelledby="judul-sampul">
                <div>
                    <h2 id="judul-sampul" class="text-lg font-bold text-gray-900">Sampul</h2>
                    <p class="mt-1 text-sm text-gray-600">Halaman pertama buku, satu halaman penuh. Bila kosong, buku langsung mulai dari isi.</p>
                </div>
                <div class="grid items-start gap-4 lg:grid-cols-2">
                    <?= $gambar('sampul_acara', 'Gambar tegak seukuran kertas, misalnya 2480 × 3508 piksel untuk A4.') ?>
                    <?= $gambar('sampul_hasil', 'Gambar tegak seukuran kertas, misalnya 2480 × 3508 piksel untuk A4.') ?>
                    <?= $gambar('sampul_lomba', 'Untuk Buku Lomba per hari. Bila kosong, dipakai sampul Buku Hasil.') ?>
                </div>
            </section>
        <?php elseif ($pilAktif === 'kop') : ?>
            <section id="logo-kop" class="<?= $kartu ?> space-y-4" aria-labelledby="judul-logo">
                <div>
                    <h2 id="judul-logo" class="text-lg font-bold text-gray-900">Logo kop Buku Hasil</h2>
                    <p class="mt-1 text-sm text-gray-600">Logo di kiri dan kanan kop setiap halaman Buku Hasil.</p>
                </div>
                <div class="grid items-start gap-4 lg:grid-cols-2">
                    <?= $gambar('logo_kiri', 'Tampil di kiri kop tiap halaman.') ?>
                    <?= $gambar('logo_kanan', 'Tampil di kanan kop tiap halaman.') ?>
                </div>
            </section>
        <?php elseif ($pilAktif === 'kaki') : ?>
            <section id="kaki-halaman" class="<?= $kartu ?> max-w-3xl space-y-4" aria-labelledby="judul-kaki">
                <div>
                    <h2 id="judul-kaki" class="text-lg font-bold text-gray-900">Kaki halaman</h2>
                    <p class="mt-1 text-sm text-gray-600">Tercetak di bawah tiap halaman Buku Acara dan Buku Hasil, contoh: <span class="font-semibold italic"><?= esc('12 | ' . $kakiAwal) ?></span>.</p>
                </div>
                <?= $teks('kaki', 'Paling banyak 60 huruf. Bila kosong, memakai nama acara. Dicetak huruf besar.', $kakiAwal) ?>
            </section>
        <?php else : ?>
            <section id="tanda-tangan" class="<?= $kartu ?> space-y-4" aria-labelledby="judul-ttd">
                <div>
                    <h2 id="judul-ttd" class="text-lg font-bold text-gray-900">Tanda tangan Buku Hasil</h2>
                    <p class="mt-1 text-sm text-gray-600">Paling banyak dua penanda tangan. Penanda tangan tanpa jabatan dan nama tidak dicetak.</p>
                </div>
                <div class="max-w-md">
                    <?= $teks('kota', '', 'Surakarta') ?>
                </div>
                <div class="grid items-start gap-4 lg:grid-cols-2">
                    <?php foreach ([1, 2] as $i) : ?>
                        <fieldset class="min-w-0 space-y-3 rounded-lg border border-gray-200 p-3">
                            <legend class="px-1 text-sm font-bold text-gray-900">Penanda tangan <?= $i ?></legend>
                            <?= $teks('ttd' . $i . '_jabatan', '', $i === 1 ? 'Technical Delegate' : 'Ketua Panitia') ?>
                            <?= $teks('ttd' . $i . '_nama') ?>
                            <?= $gambar('ttd' . $i . '_gambar', 'Boleh kosong. Pakai latar transparan supaya tidak menutup tulisan.') ?>
                        </fieldset>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endif ?>

        <?= komponen('tombol', ['label' => 'Simpan ' . mb_strtolower($pil->label($pilAktif)), 'tipe' => 'submit', 'ikon' => 'check']) ?>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
