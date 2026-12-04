<?php
/**
 * Daftar album Galeri (`GET /admin/pengaturan/galeri`, F9-06; album foto
 * F15-01, K267), tata letak `admin_tw`: sakelar halaman Galeri publik, daftar
 * album (album foto dan album tautan) dengan sampul dan tombol Foto, Naik,
 * Turun, Ubah, Sembunyikan/Tampilkan, dan Hapus (dengan konfirmasi), lalu
 * Penyimpanan foto (bucket Cloudflare R2).
 *
 * @var CodeIgniter\View\View       $this
 * @var list<array<string, mixed>>  $album      semua album menurut urutan
 * @var bool                        $tampil     sakelar `Galeri.tampil`
 * @var App\Libraries\Unggahan      $unggahan
 * @var array<int, int>             $jumlahFoto id album foto => jumlah foto
 * @var array<int, string|null>     $sampulFoto id album foto => alamat sampul kecil
 * @var array{bucket: string, domain: string, folder: string, diubah_pada: string|null}|null $r2
 * @var bool                        $adaKunciR2 kunci akses di Pengaturan > Cadangan sudah diatur
 * @var array<string, string>       $isianR2
 * @var array<string, string>       $galatR2
 */

use App\Models\GaleriModel;

$alamat   = static fn (string $jalur = ''): string => site_url('admin/pengaturan/galeri' . ($jalur !== '' ? '/' . $jalur : ''));
$terakhir = count($album) - 1;
$penuh    = count($album) >= GaleriModel::BATAS;
// ikon-sprite: arrow-up arrow-down eye eye-off link-2-off images external-link cloud hard-drive
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Galeri<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Galeri<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <?php ob_start() ?>
            Ada dua jenis album. <strong class="font-semibold">Album foto</strong> berisi foto yang Anda unggah ke web ini dan dibuka pengunjung di halaman Galeri.
            <strong class="font-semibold">Album tautan</strong> berisi sampul dan tautan ke album Instagram atau Google Drive panitia, yang dibuka di tab baru.
            Album kosong, album tanpa tautan, dan album yang disembunyikan tidak tampil untuk umum.
    <?= komponen('peringatan', ['jenis' => 'info', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'note']]) ?>

    <section id="sakelar-galeri" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-sakelar-galeri">
        <h2 id="judul-sakelar-galeri" class="text-lg font-bold text-gray-900">Halaman Galeri</h2>
        <p class="mt-1 text-sm text-gray-600">
            Bila dimatikan, alamat /galeri tidak bisa dibuka dan menu Galeri tidak tampil di halaman depan.
            <?php if ($tampil) : ?>
                Lihat di <a href="<?= site_url('galeri') ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary-700 underline">halaman Galeri</a>.
            <?php endif ?>
        </p>
        <form action="<?= $alamat('tampil') ?>" method="post" class="mt-3 flex flex-wrap items-center gap-3">
            <?= csrf_field() ?>
            <?= komponen('sakelar', ['label' => 'Tampilkan halaman Galeri', 'nama' => 'tampil_galeri', 'centang' => $tampil]) ?>
            <?= komponen('tombol', ['label' => 'Simpan sakelar Galeri', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'check']) ?>
        </form>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="daftar-album" aria-labelledby="judul-daftar-album">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-daftar-album" class="flex flex-wrap items-center gap-2 text-lg font-bold text-gray-900">
                    <?= ikon('images', 'text-primary-700') ?>
                    Album
                    <?= komponen('lencana', ['label' => (string) count($album), 'warna' => 'abu']) ?>
                </h2>
                <p class="mt-1 text-sm text-gray-600">Urutan di sini sama dengan urutan di halaman Galeri.</p>
            </div>
            <?php if (! $penuh) : ?>
                <div class="flex flex-wrap gap-2">
                    <?= komponen('tombol', ['label' => 'Tambah album foto', 'href' => $alamat('tambah'), 'ikon' => 'image-plus']) ?>
                    <?= komponen('tombol', ['label' => 'Tambah album tautan', 'href' => $alamat('tambah') . '?jenis=tautan', 'ikon' => 'link', 'varian' => 'kedua']) ?>
                </div>
            <?php endif ?>
        </div>

        <?php if ($album === []) : ?>
            <p class="text-sm text-gray-600">Belum ada album. Tekan <strong class="font-semibold text-gray-900">Tambah album foto</strong> untuk membuat album pertama.</p>
        <?php else : ?>
            <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" data-tabel-klien>
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-end">No</th>
                            <th scope="col" class="px-4 py-3">Sampul</th>
                            <th scope="col" class="px-4 py-3">Album</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($album as $i => $baris) : ?>
                            <?php
                            $id     = (int) $baris['id'];
                            $aktif  = (int) $baris['aktif'] === 1;
                            $judul  = (string) $baris['judul'];
                            $tautan = (string) $baris['tautan'];
                            $foto   = $baris['jenis'] === GaleriModel::JENIS_FOTO;
                            $jumlah = $jumlahFoto[$id] ?? 0;
                            $sampul = $foto
                                ? ($sampulFoto[$id] ?? null)
                                : (is_string($baris['sampul']) && $unggahan->ada($baris['sampul']) ? base_url($baris['sampul']) : null);
                            ?>
                            <tr id="album-<?= $id ?>" data-album="<?= $id ?>" class="border-t border-gray-100<?= $aktif ? '' : ' text-gray-500' ?>">
                                <td class="px-4 py-3 text-end align-top text-gray-500"><?= $i + 1 ?></td>
                                <td class="px-4 py-3 align-top">
                                    <?php if ($sampul !== null) : ?>
                                        <img src="<?= esc($sampul, 'attr') ?>" alt="" width="96" height="64" class="h-16 w-24 max-w-none rounded-lg border border-gray-200 object-cover" loading="lazy">
                                    <?php else : ?>
                                        <span class="inline-flex h-16 w-24 items-center justify-center rounded-lg bg-gray-100 text-gray-500"><?= ikon('image', 'size-6', 'Tanpa sampul') ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="min-w-48 px-4 py-3 align-top">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold break-words <?= $aktif ? 'text-gray-900' : 'text-gray-500' ?>"><?= esc($judul) ?></span>
                                        <?php if (! $aktif) : ?>
                                            <?= komponen('lencana', ['label' => 'Disembunyikan', 'warna' => 'abu', 'ikon' => 'eye-off']) ?>
                                        <?php endif ?>
                                        <?php if ($foto) : ?>
                                            <?= komponen('lencana', ['label' => $jumlah . ' foto', 'warna' => $jumlah > 0 ? 'biru' : 'kuning', 'ikon' => 'images', 'atribut' => ['data-jumlah-foto' => $jumlah]]) ?>
                                        <?php elseif ($tautan === '') : ?>
                                            <?= komponen('lencana', ['label' => 'Belum ada tautan', 'warna' => 'kuning', 'ikon' => 'link-2-off', 'atribut' => ['data-tanpa-tautan' => true]]) ?>
                                        <?php else : ?>
                                            <?= komponen('lencana', ['label' => 'Tautan', 'warna' => 'abu', 'ikon' => 'external-link']) ?>
                                        <?php endif ?>
                                    </div>
                                    <?php if ($foto && is_string($baris['slug'])) : ?>
                                        <a class="mt-1 block text-sm break-all text-primary-700 hover:underline" href="<?= site_url('galeri/' . $baris['slug']) ?>" target="_blank" rel="noopener noreferrer">/galeri/<?= esc($baris['slug']) ?></a>
                                    <?php elseif ($tautan !== '') : ?>
                                        <a class="mt-1 block text-sm break-all text-primary-700 hover:underline" href="<?= esc($tautan, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($tautan) ?></a>
                                    <?php endif ?>
                                    <?php if ((string) $baris['keterangan'] !== '') : ?>
                                        <span class="mt-1 block text-sm text-gray-600"><?= esc((string) $baris['keterangan']) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <?php foreach (['naik' => ['arrow-up', 'Naikkan', $i === 0], 'turun' => ['arrow-down', 'Turunkan', $i === $terakhir]] as $arah => [$ikon, $label, $mati]) : ?>
                                            <form action="<?= $alamat($id . '/' . $arah) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <?= komponen('tombol', ['label' => '', 'ikon' => $ikon, 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-w-11', 'nonaktif' => $mati, 'atribut' => ['title' => $label, 'aria-label' => $label . ' ' . $judul]]) ?>
                                            </form>
                                        <?php endforeach ?>
                                        <?php if ($foto) : ?>
                                            <?= komponen('tombol', ['label' => 'Foto', 'href' => $alamat($id . '/foto'), 'ikon' => 'images', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Kelola foto ' . $judul]]) ?>
                                        <?php endif ?>
                                        <?= komponen('tombol', ['label' => 'Ubah', 'href' => $alamat($id . '/ubah'), 'ikon' => 'pencil', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Ubah ' . $judul]]) ?>
                                        <form action="<?= $alamat($id . '/aktif') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <?= komponen('tombol', ['label' => $aktif ? 'Sembunyikan' : 'Tampilkan', 'ikon' => $aktif ? 'eye-off' : 'eye', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => ($aktif ? 'Sembunyikan ' : 'Tampilkan ') . $judul]]) ?>
                                        </form>
                                        <form action="<?= $alamat($id . '/hapus') ?>" method="post"
                                            data-konfirmasi="<?= esc($foto
                                                ? 'Album "' . $judul . '" dan ' . $jumlah . ' fotonya akan dihapus, termasuk berkasnya di penyimpanan. Tindakan ini tidak bisa dibatalkan. Bila hanya ingin menyembunyikannya, tekan Sembunyikan.'
                                                : 'Album "' . $judul . '" dan sampulnya akan dihapus. Foto di Instagram atau Google Drive tidak ikut terhapus. Tindakan ini tidak bisa dibatalkan. Bila hanya ingin menyembunyikannya, tekan Sembunyikan.', 'attr') ?>"
                                            data-konfirmasi-judul="Hapus album?"
                                            data-konfirmasi-tombol="Hapus album">
                                            <?= csrf_field() ?>
                                            <?= komponen('tombol', ['label' => 'Hapus', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Hapus ' . $judul]]) ?>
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

    <?= view('admin/pengaturan/galeri/_penyimpanan', ['r2' => $r2, 'adaKunciR2' => $adaKunciR2, 'isian' => $isianR2, 'galat' => $galatR2], ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
