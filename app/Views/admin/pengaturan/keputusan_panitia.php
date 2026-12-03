<?php
/**
 * Ubah jendela "Keputusan resmi panitia" (`/admin/pengaturan/pengumuman/keputusan`,
 * F13-14, K235, `Admin\Pengaturan\KeputusanPanitiaController`), tata letak
 * `admin_tw`: judul, isi teks biasa (satu paragraf per baris, paragraf
 * pertama tebal), dan tulisan tombol; lalu tombol kembali ke teks bawaan.
 * Ditampilkan ulang dengan isian yang diketik bila ada yang salah.
 *
 * @var CodeIgniter\View\View                              $this
 * @var array{judul: string, isi: string, tombol: string}  $isian
 * @var array<string, string>                              $galat     pesan per kotak
 * @var bool                                               $aktif     sakelar jendela
 * @var bool                                               $disunting teks tersimpan beda dengan bawaan
 * @var array{judul: string, isi: string, tombol: string}  $bawaan
 *
 * ikon-sprite: rotate-ccw check x info megaphone
 */

use App\Libraries\Pengumuman\JendelaKeputusan;

$kartu      = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$label      = 'mb-1.5 block text-sm font-semibold text-gray-900';
$bantuan    = 'mt-1.5 text-sm text-gray-600';
$kelasIsian = static fn (string $kotak): string => 'block w-full rounded-lg border p-2.5 text-base focus:ring-4 sm:text-sm '
    . (isset($galat[$kotak])
        ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100'
        : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100');
$uraian = static fn (string $kotak): string => ' aria-describedby="' . $kotak . '-bantuan' . (isset($galat[$kotak]) ? ' ' . $kotak . '-galat' : '') . '"'
    . (isset($galat[$kotak]) ? ' aria-invalid="true"' : '');
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
$panjang = JendelaKeputusan::PANJANG;
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Ubah keputusan resmi panitia<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Keputusan resmi panitia<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [
    ['label' => 'Pengaturan', 'alamat' => 'admin/pengaturan'],
    ['label' => 'Pengumuman', 'alamat' => 'admin/pengaturan/pengumuman'],
    ['label' => 'Keputusan resmi panitia'],
]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Jendela ini muncul di halaman depan sekali per jam untuk setiap pengunjung, dan di Cek Pendaftaran setiap kali hasil cek tampil.
        Judul dan isinya juga tampil tetap di Cek Pendaftaran dan Bantuan. Setelah judul atau isi diubah, pengunjung halaman depan melihat jendelanya lagi.
    </p>

    <?php if (! $aktif) : ?>
        <div class="flex items-start gap-2 rounded-xl border border-yellow-200 bg-yellow-50 p-3 text-sm text-yellow-900" role="status" data-keputusan-nonaktif>
            <?= ikon('info', 'mt-0.5 size-4 shrink-0') ?>
            <span>Jendela ini sedang nonaktif. Teks tetapnya masih tampil di Cek Pendaftaran dan Bantuan. Aktifkan lagi di <a class="font-semibold underline" href="<?= site_url('admin/pengaturan/pengumuman#jendela-pengunjung') ?>">daftar jendela</a>.</span>
        </div>
    <?php endif ?>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/pengumuman/keputusan') ?>" method="post" novalidate class="space-y-4" data-formulir-keputusan>
        <?= csrf_field() ?>
        <section class="<?= $kartu ?> space-y-5" aria-labelledby="judul-isi-keputusan">
            <h2 id="judul-isi-keputusan" class="flex items-center gap-2 text-lg font-bold text-gray-900"><?= ikon('megaphone', 'text-primary-700') ?> Isi jendela</h2>
            <div>
                <label for="judul" class="<?= $label ?>">Judul</label>
                <input type="text" class="<?= $kelasIsian('judul') ?>" id="judul" name="judul" value="<?= esc($isian['judul'], 'attr') ?>" maxlength="<?= $panjang['judul'] ?>" required<?= $uraian('judul') ?>>
                <p id="judul-bantuan" class="<?= $bantuan ?>">Wajib diisi, paling banyak <?= $panjang['judul'] ?> huruf. Bawaan: "<?= esc($bawaan['judul']) ?>".</p>
                <?= $pesan('judul') ?>
            </div>
            <div>
                <label for="isi_teks" class="<?= $label ?>">Isi</label>
                <textarea class="<?= $kelasIsian('isi_teks') ?>" id="isi_teks" name="isi_teks" rows="6" maxlength="<?= $panjang['isi'] ?>" required<?= $uraian('isi_teks') ?>><?= esc($isian['isi']) ?></textarea>
                <p id="isi_teks-bantuan" class="<?= $bantuan ?>">
                    Wajib diisi, paling banyak <?= $panjang['isi'] ?> huruf dan <?= JendelaKeputusan::PARAGRAF_MAKS ?> baris.
                    Satu baris menjadi satu paragraf; baris pertama ditulis tebal. Teks biasa saja, tanpa tautan atau format.
                </p>
                <?= $pesan('isi_teks') ?>
            </div>
            <div>
                <label for="tombol" class="<?= $label ?>">Tulisan tombol</label>
                <input type="text" class="<?= $kelasIsian('tombol') ?> max-w-sm" id="tombol" name="tombol" value="<?= esc($isian['tombol'], 'attr') ?>" maxlength="<?= $panjang['tombol'] ?>" required<?= $uraian('tombol') ?>>
                <p id="tombol-bantuan" class="<?= $bantuan ?>">Tombol yang menutup jendela, paling banyak <?= $panjang['tombol'] ?> huruf. Bawaan: "<?= esc($bawaan['tombol']) ?>".</p>
                <?= $pesan('tombol') ?>
            </div>
        </section>

        <div class="flex flex-wrap gap-2">
            <?= komponen('tombol', ['label' => 'Simpan keputusan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
            <?= komponen('tombol', ['label' => 'Batal', 'href' => site_url('admin/pengaturan/pengumuman#jendela-pengunjung'), 'varian' => 'kedua', 'ikon' => 'x']) ?>
        </div>
    </form>

    <?php if ($disunting) : ?>
        <section class="<?= $kartu ?>" aria-labelledby="judul-bawaan-keputusan">
            <h2 id="judul-bawaan-keputusan" class="text-lg font-bold text-gray-900">Teks bawaan</h2>
            <p class="mt-1 text-sm text-gray-600">Kembalikan judul, isi, dan tulisan tombol ke teks awal dari panitia.</p>
            <form action="<?= site_url('admin/pengaturan/pengumuman/keputusan/bawaan') ?>" method="post" class="mt-3"
                data-konfirmasi="Judul, isi, dan tulisan tombol yang sekarang diganti teks bawaan. Pengunjung halaman depan melihat jendelanya lagi."
                data-konfirmasi-judul="Kembali ke teks bawaan?"
                data-konfirmasi-tombol="Pakai teks bawaan"
                data-konfirmasi-jenis="utama">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Pakai teks bawaan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'rotate-ccw', 'atribut' => ['data-keputusan-bawaan' => '1']]) ?>
            </form>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
