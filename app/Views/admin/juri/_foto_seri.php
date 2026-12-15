<?php
/**
 * Foto lembar juri satu heat (F13-02, K223): gambar kecil yang membuka
 * penampil foto (`admin/juri/_penampil_foto`, `aset/js/admin-juri.js`);
 * tanpa skrip, tautannya membuka foto di tab baru. Bila `$ubah` mengizinkan,
 * tiap foto punya Ganti dan Hapus. Ganti memakai tombol Ambil foto (kotak
 * `foto_kamera`) dan Pilih dari galeri (kotak `foto`), `_pilih_foto` (F17-34).
 * Formulir Ganti dan Hapus dikirim ke halaman `$alamat` (Lembar juri atau
 * Isian wasit, F17-45), supaya akun wasit tidak perlu rute `admin/juri`.
 *
 * @var list<array<string, mixed>> $foto  `FotoLembarJuri::perSeri()[seri]`
 * @var string                     $judul nama heat untuk teks alternatif, misalnya "Seri 2"
 * @var string                     $galeri kunci kelompok foto untuk tombol Sebelumnya/Berikutnya
 * @var Closure|null               $ubah  fn (array $foto): bool, `null` = hanya lihat
 * @var string|null                $alamat halaman tujuan Ganti dan Hapus: `admin/juri` (bawaan) atau `admin/wasit`
 */

use App\Libraries\Hasil\FotoLembarJuri;

// ikon-sprite: image refresh-cw trash-2 upload
$ubah   ??= null;
$alamat ??= 'admin/juri';
?>
<?php if ($foto === []) : ?>
    <p class="text-sm text-gray-600" data-foto-kosong>Belum ada foto lembar juri untuk <?= esc(mb_strtolower($judul)) ?>.</p>
<?php else : ?>
    <ul class="flex flex-wrap gap-3" aria-label="Foto lembar juri <?= esc($judul, 'attr') ?>">
        <?php foreach ($foto as $i => $f) : ?>
            <?php
            $skala  = $f['lebar'] > 0 && $f['tinggi'] > 0 ? min(1, FotoLembarJuri::SISI_KECIL / max($f['lebar'], $f['tinggi'])) : 1;
            $lebar  = max(1, (int) round($f['lebar'] * $skala));
            $tinggi = max(1, (int) round($f['tinggi'] * $skala));
            $teks   = 'Foto ' . ($i + 1) . ' ' . $judul . ', unggahan ' . $f['nama_pengunggah'] . ' pukul ' . jam_id($f['diunggah_pada']);
            ?>
            <li class="w-32 sm:w-36" data-foto-id="<?= $f['id'] ?>">
                <a href="<?= site_url('admin/juri/foto/' . $f['id']) ?>" target="_blank" rel="noopener"
                    class="block overflow-hidden rounded-lg border border-gray-200 bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                    data-foto-juri data-galeri="<?= esc($galeri, 'attr') ?>" data-judul="<?= esc($teks, 'attr') ?>">
                    <img src="<?= site_url('admin/juri/foto/' . $f['id']) ?>?ukuran=kecil" width="<?= $lebar ?>" height="<?= $tinggi ?>" loading="lazy" alt="<?= esc($teks, 'attr') ?>" class="aspect-[3/4] h-auto w-full object-cover">
                </a>
                <p class="mt-1 truncate text-xs text-gray-600"><?= esc($f['nama_pengunggah']) ?> · <?= esc(jam_id($f['diunggah_pada'])) ?></p>
                <?php if ($ubah !== null && $ubah($f)) : ?>
                    <details class="mt-1">
                        <summary class="lipat flex min-h-11 cursor-pointer list-none items-center gap-1 text-sm font-semibold text-primary-700"><?= ikon('refresh-cw', 'size-4') ?> Ganti<span class="sr-only"> foto <?= $i + 1 ?></span></summary>
                        <form action="<?= site_url($alamat . '/foto/' . $f['id'] . '/ganti') ?>" method="post" enctype="multipart/form-data" class="mt-1 space-y-2" data-unggah-foto>
                            <?= csrf_field() ?>
                            <?= view('admin/juri/_pilih_foto', ['nama' => 'foto', 'namaKamera' => 'foto_kamera', 'id' => 'ganti-' . $f['id'], 'label' => 'pengganti foto ' . ($i + 1), 'kecil' => true], ['saveData' => false]) ?>
                            <p class="text-xs font-semibold text-primary-800 empty:hidden" role="status" aria-live="polite" data-status-unggah></p>
                            <?= komponen('tombol', ['label' => 'Kirim', 'tipe' => 'submit', 'ukuran' => 'kecil', 'varian' => 'kedua', 'ikon' => 'upload', 'kelas' => 'w-full']) ?>
                        </form>
                    </details>
                    <form action="<?= site_url($alamat . '/foto/' . $f['id'] . '/hapus') ?>" method="post"
                        data-konfirmasi="<?= esc('Foto ' . ($i + 1) . ' ' . $judul . ' akan dihapus dan tidak bisa dikembalikan.', 'attr') ?>"
                        data-konfirmasi-judul="Hapus foto?" data-konfirmasi-tombol="Hapus foto">
                        <?= csrf_field() ?>
                        <?= komponen('tombol', ['labelHtml' => 'Hapus<span class="sr-only"> foto ' . ($i + 1) . '</span>', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil']) ?>
                    </form>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
