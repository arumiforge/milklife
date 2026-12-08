<?php
/**
 * Foto satu album foto Galeri (`GET /admin/pengaturan/galeri/<id>/foto`,
 * F15-01, K267), tata letak `admin_tw`.
 *
 * - Unggah: kotak berkas banyak (`foto[]`). `admin-galeri-foto.js` mengecilkan
 *   foto di atas 2 MB di peramban (`KecilkanFoto`), lalu mengirim satu per
 *   satu dengan antrean dan pesan per berkas. Tanpa JavaScript, formulir
 *   biasa mengirim semuanya sekaligus.
 * - Daftar foto: satu formulir untuk keterangan semua foto; tombol per foto
 *   (Naik, Turun, Jadikan sampul, Sembunyikan/Tampilkan, Hapus) dan tombol
 *   Hapus yang dicentang memakai `formaction` di formulir yang sama.
 *
 * @var CodeIgniter\View\View       $this
 * @var array<string, mixed>        $album
 * @var list<array<string, mixed>>  $foto        semua foto menurut urutan
 * @var int|null                    $sampulId    foto yang dipakai sebagai sampul sekarang
 * @var string                      $penyimpanan `r2` atau `lokal` untuk foto baru
 * @var array{bucket: string, domain: string, folder: string, diubah_pada: string|null}|null $r2
 * @var string                      $teksJenis   jenis berkas yang diterima
 * @var bool                        $heic        server bisa membaca HEIC
 */

use App\Libraries\Galeri\OlahFoto;
use App\Libraries\Galeri\PenyimpananGaleri;
use App\Libraries\Unggahan;
use App\Models\GaleriFotoModel;

$id       = (int) $album['id'];
$judul    = (string) $album['judul'];
$alamat   = static fn (string $jalur = ''): string => site_url('admin/pengaturan/galeri/' . $id . '/foto' . ($jalur !== '' ? '/' . $jalur : ''));
$jumlah   = count($foto);
$penuh    = $jumlah >= GaleriFotoModel::BATAS;
$terakhir = $jumlah - 1;
$kartu    = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$terima   = 'image/jpeg,image/png,image/webp' . ($heic ? ',image/heic,image/heif,.heic,.heif' : '');
// ikon-sprite: arrow-up arrow-down eye eye-off star trash-2 upload image-plus arrow-down-a-z cloud hard-drive external-link pencil check circle-alert circle-check loader-circle
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Foto <?= esc($judul) ?><?= $this->endSection() ?>

<?= $this->section('daftar') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Galeri<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <section class="<?= $kartu ?>" aria-labelledby="judul-album-foto">
        <a href="<?= site_url('admin/pengaturan/galeri') ?>" class="mb-2 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primary-700 hover:underline"><?= ikon('arrow-left', 'size-4') ?> Semua album</a>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-album-foto" class="flex flex-wrap items-center gap-2 text-lg font-bold text-gray-900 break-words">
                    <?= ikon('images', 'text-primary-700') ?>
                    <?= esc($judul) ?>
                    <?= komponen('lencana', ['label' => $jumlah . ' / ' . GaleriFotoModel::BATAS . ' foto', 'warna' => $penuh ? 'kuning' : 'abu', 'atribut' => ['data-jumlah-album' => $jumlah]]) ?>
                    <?php if ((int) $album['aktif'] !== 1) : ?>
                        <?= komponen('lencana', ['label' => 'Album disembunyikan', 'warna' => 'abu', 'ikon' => 'eye-off']) ?>
                    <?php endif ?>
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    Alamat untuk umum:
                    <a class="font-semibold break-all text-primary-700 hover:underline" href="<?= site_url('galeri/' . $album['slug']) ?>" target="_blank" rel="noopener noreferrer">/galeri/<?= esc((string) $album['slug']) ?></a>.
                    Album tampil setelah berisi foto dan halaman Galeri dinyalakan.
                </p>
            </div>
            <?= komponen('tombol', ['label' => 'Ubah album', 'href' => site_url('admin/pengaturan/galeri/' . $id . '/ubah'), 'ikon' => 'pencil', 'varian' => 'kedua', 'ukuran' => 'kecil']) ?>
        </div>
    </section>

    <section id="unggah-foto" class="<?= $kartu ?>" aria-labelledby="judul-unggah-foto">
        <h2 id="judul-unggah-foto" class="flex items-center gap-2 text-lg font-bold text-gray-900"><?= ikon('image-plus', 'text-primary-700') ?> Unggah foto</h2>
        <p class="mt-1 text-sm text-gray-600" data-tempat-simpan="<?= esc($penyimpanan, 'attr') ?>">
            <?php if ($penyimpanan === PenyimpananGaleri::R2 && $r2 !== null) : ?>
                Foto disimpan di Cloudflare R2 dan dibuka pengunjung dari https://<?= esc($r2['domain']) ?>.
            <?php else : ?>
                Foto disimpan di server web ini. Supaya lebih cepat untuk banyak pengunjung, atur
                <a class="font-semibold text-primary-700 underline" href="<?= site_url('admin/pengaturan/galeri#penyimpanan-foto') ?>">Penyimpanan foto di Cloudflare R2</a>.
            <?php endif ?>
        </p>

        <?php if ($penuh) : ?>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'kelas' => 'mt-3', 'isi' => 'Album ini sudah berisi ' . GaleriFotoModel::BATAS . ' foto, jadi tidak bisa ditambah lagi. Buat album baru untuk foto berikutnya.']) ?>
        <?php else : ?>
            <form action="<?= $alamat('unggah') ?>" method="post" enctype="multipart/form-data" class="mt-4" data-unggah-foto
                data-batas="<?= OlahFoto::BATAS ?>" data-sisi="2560" data-sisa="<?= GaleriFotoModel::BATAS - $jumlah ?>">
                <?= csrf_field() ?>
                <label for="pilih-foto" class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50 px-4 py-8 text-center transition hover:border-primary-400 hover:bg-primary-50 focus-within:ring-4 focus-within:ring-primary-200" data-area-jatuh>
                    <?= ikon('upload', 'size-8 text-primary-700') ?>
                    <span class="font-semibold text-gray-900">Pilih foto atau tarik ke sini</span>
                    <span class="text-sm text-gray-600" id="pilih-foto-bantuan">
                        <?= esc($teksJenis) ?>. Boleh banyak sekaligus, paling banyak <?= GaleriFotoModel::BATAS ?> foto per album.
                        Setiap foto paling besar <?= esc(Unggahan::ukuranTeks(OlahFoto::BATAS)) ?>; foto yang lebih besar dikecilkan dulu di peramban sebelum dikirim.
                        Lokasi dan data kamera di dalam foto dibuang.
                    </span>
                    <input type="file" id="pilih-foto" name="foto[]" accept="<?= esc($terima, 'attr') ?>" multiple class="sr-only" aria-describedby="pilih-foto-bantuan">
                </label>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <?= komponen('tombol', ['label' => 'Unggah foto', 'tipe' => 'submit', 'ikon' => 'upload', 'atribut' => ['data-tombol-unggah' => true]]) ?>
                    <p class="text-sm text-gray-600" data-ringkasan-pilihan aria-live="polite"></p>
                </div>
                <div class="mt-4 hidden" data-antrean-wadah>
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-gray-900" data-antrean-status role="status" aria-live="polite"></p>
                        <a href="<?= $alamat() ?>#daftar-foto" class="hidden min-h-11 items-center text-sm font-semibold text-primary-700 underline" data-muat-ulang>Lihat foto yang masuk</a>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200" aria-hidden="true"><div class="h-full w-0 rounded-full bg-primary-600 transition-[width]" data-antrean-batang></div></div>
                    <ul class="mt-3 max-h-80 space-y-1 overflow-y-auto text-sm" data-antrean-daftar></ul>
                </div>
            </form>
        <?php endif ?>
    </section>

    <section id="daftar-foto" class="<?= $kartu ?>" aria-labelledby="judul-daftar-foto">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-daftar-foto" class="text-lg font-bold text-gray-900">Foto di album</h2>
                <p class="mt-1 text-sm text-gray-600">Urutan di sini sama dengan urutan di halaman Galeri. Keterangan tampil di bawah foto; boleh kosong.</p>
            </div>
        </div>

        <?php if ($foto === []) : ?>
            <p class="mt-3 text-sm text-gray-600" data-foto-kosong>Belum ada foto. Unggah foto lewat kotak di atas.</p>
        <?php else : ?>
            <form action="<?= $alamat('simpan') ?>" method="post" class="mt-4" data-daftar-foto-admin>
                <?= csrf_field() ?>
                <div class="sticky top-0 z-10 -mx-1 mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white/95 p-2 backdrop-blur">
                    <label class="inline-flex min-h-11 items-center gap-2 px-2 text-sm font-medium text-gray-900">
                        <input type="checkbox" class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" data-pilih-semua> Pilih semua
                    </label>
                    <?= komponen('tombol', ['label' => 'Hapus yang dicentang', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'ikon' => 'trash-2', 'atribut' => [
                        'formaction'      => $alamat('hapus'),
                        'data-tanya'      => 'Foto yang dicentang akan dihapus beserta berkasnya. Tindakan ini tidak bisa dibatalkan.',
                        'data-tanya-judul' => 'Hapus foto?',
                        'data-tanya-tombol' => 'Hapus foto',
                        'data-butuh-pilihan' => true,
                    ]]) ?>
                    <?= komponen('tombol', ['label' => 'Urutkan menurut nama berkas', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'arrow-down-a-z', 'atribut' => [
                        'formaction'        => $alamat('urutkan-nama'),
                        'data-tanya'        => 'Urutan semua foto diganti menurut nama berkas aslinya, A sampai Z. Keterangan yang belum disimpan akan hilang.',
                        'data-tanya-judul'  => 'Urutkan foto?',
                        'data-tanya-tombol' => 'Urutkan',
                        'data-tanya-jenis'  => 'utama',
                    ]]) ?>
                    <span class="grow"></span>
                    <?= komponen('tombol', ['label' => 'Simpan keterangan', 'tipe' => 'submit', 'ukuran' => 'kecil', 'ikon' => 'check']) ?>
                </div>

                <?php /* Lebih dari 24 foto dibagi per halaman (K324 butir 3, tabel-admin.js); 24 supaya kisi 2 dan 3 kolom penuh. */ ?>
                <ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" data-daftar-berhalaman data-panjang="24">
                    <?php foreach ($foto as $i => $f) : ?>
                        <?php
                        $idFoto = (int) $f['id'];
                        $aktif  = (int) $f['aktif'] === 1;
                        $kecil  = GaleriFotoModel::alamat($f, 'kecil');
                        $nama   = (string) $f['nama_asli'] !== '' ? (string) $f['nama_asli'] : 'Foto ' . ($i + 1);
                        ?>
                        <li id="foto-<?= $idFoto ?>" class="flex min-w-0 flex-col overflow-hidden rounded-xl border <?= $aktif ? 'border-gray-200' : 'border-dashed border-gray-300 bg-gray-50' ?>" data-foto-admin="<?= $idFoto ?>">
                            <div class="relative aspect-[4/3] bg-gray-100">
                                <?php if ($kecil !== null) : ?>
                                    <img src="<?= esc($kecil, 'attr') ?>" alt="" width="480" height="360" loading="lazy" decoding="async" class="size-full object-cover<?= $aktif ? '' : ' opacity-50' ?>">
                                <?php else : ?>
                                    <span class="flex size-full items-center justify-center p-4 text-center text-sm text-gray-600">Foto di Cloudflare R2 tidak tampil karena penyimpanan foto belum diatur.</span>
                                <?php endif ?>
                                <label class="absolute start-2 top-2 inline-flex size-11 cursor-pointer items-center justify-center rounded-lg bg-white/90 shadow">
                                    <input type="checkbox" name="pilih[]" value="<?= $idFoto ?>" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" data-pilih-foto>
                                    <span class="sr-only">Pilih <?= esc($nama) ?></span>
                                </label>
                                <span class="absolute end-2 top-2 flex flex-wrap justify-end gap-1">
                                    <span class="rounded-md bg-gray-900/80 px-2 py-0.5 text-xs font-semibold text-white"><?= $i + 1 ?></span>
                                    <?php if ($sampulId === $idFoto) : ?>
                                        <?= komponen('lencana', ['label' => 'Sampul', 'warna' => 'emas', 'ikon' => 'star', 'atribut' => ['data-sampul' => true]]) ?>
                                    <?php endif ?>
                                    <?php if (! $aktif) : ?>
                                        <?= komponen('lencana', ['label' => 'Disembunyikan', 'warna' => 'abu', 'ikon' => 'eye-off']) ?>
                                    <?php endif ?>
                                </span>
                            </div>
                            <div class="flex flex-1 flex-col gap-2 p-3">
                                <p class="truncate text-xs text-gray-500" title="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?> · <?= (int) $f['lebar'] ?> × <?= (int) $f['tinggi'] ?> · <?= esc(Unggahan::ukuranTeks((int) $f['ukuran'])) ?></p>
                                <label for="keterangan-<?= $idFoto ?>" class="sr-only">Keterangan foto <?= $i + 1 ?></label>
                                <textarea id="keterangan-<?= $idFoto ?>" name="keterangan[<?= $idFoto ?>]" rows="2" maxlength="<?= GaleriFotoModel::PANJANG_KETERANGAN ?>"
                                    placeholder="Keterangan foto (boleh kosong)" class="<?= kelas_isian(false, 'min-h-16 resize-y') ?>"><?= esc((string) $f['keterangan']) ?></textarea>
                                <div class="mt-auto flex flex-wrap gap-1.5">
                                    <?php foreach (['naik' => ['arrow-up', 'Majukan', $i === 0], 'turun' => ['arrow-down', 'Mundurkan', $i === $terakhir]] as $arah => [$ikon, $label, $mati]) : ?>
                                        <?= komponen('tombol', ['label' => '', 'ikon' => $ikon, 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-w-11', 'nonaktif' => $mati, 'atribut' => ['formaction' => $alamat($idFoto . '/' . $arah), 'title' => $label, 'aria-label' => $label . ' foto ' . ($i + 1)]]) ?>
                                    <?php endforeach ?>
                                    <?php if ($sampulId !== $idFoto) : ?>
                                        <?= komponen('tombol', ['label' => 'Jadikan sampul', 'ikon' => 'star', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['formaction' => $alamat($idFoto . '/sampul'), 'aria-label' => 'Jadikan foto ' . ($i + 1) . ' sampul album']]) ?>
                                    <?php endif ?>
                                    <?= komponen('tombol', ['label' => '', 'ikon' => $aktif ? 'eye-off' : 'eye', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-w-11', 'atribut' => ['formaction' => $alamat($idFoto . '/aktif'), 'title' => $aktif ? 'Sembunyikan' : 'Tampilkan', 'aria-label' => ($aktif ? 'Sembunyikan' : 'Tampilkan') . ' foto ' . ($i + 1)]]) ?>
                                    <?= komponen('tombol', ['label' => '', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'kelas' => 'min-w-11', 'atribut' => [
                                        'formaction'        => $alamat($idFoto . '/hapus'),
                                        'title'             => 'Hapus',
                                        'aria-label'        => 'Hapus foto ' . ($i + 1),
                                        'data-tanya'        => 'Foto ' . ($i + 1) . ' akan dihapus beserta berkasnya. Tindakan ini tidak bisa dibatalkan. Bila hanya ingin menyembunyikannya, tekan tombol mata.',
                                        'data-tanya-judul'  => 'Hapus foto?',
                                        'data-tanya-tombol' => 'Hapus foto',
                                    ]]) ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ol>

                <div class="mt-4 flex justify-end">
                    <?= komponen('tombol', ['label' => 'Simpan keterangan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
                </div>
            </form>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/kecilkan-foto.js') ?>"></script>
<script src="<?= aset('js/admin-galeri-foto.js') ?>"></script>
<?= $this->endSection() ?>
