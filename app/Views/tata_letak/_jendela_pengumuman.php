<?php
/**
 * Jendela pengumuman di tengah halaman (F12-06, K202): `<dialog>` modal yang
 * dibuka `aset/js/jendela-pengumuman.js`. Di halaman publik
 * (`tata_letak/publik_tw`) terbuka sendiri sekali per versi per pengunjung;
 * di Pengaturan > Pengumuman (`$pratinjau` true) dibuka tombol Pratinjau.
 *
 * Video sematan baru dimuat saat jendela terbuka (`data-src`) dan dilepas
 * saat ditutup; video unggahan dijeda saat ditutup.
 *
 * @var array<string, mixed> $data      `JendelaPengumuman::data()`
 * @var bool|null            $pratinjau
 */

use App\Libraries\Pengumuman\JendelaPengumuman;

$pratinjau ??= false;
$judul      = (string) $data['judul'];
?>
<dialog id="jendela-pengumuman" class="jendela-pengumuman m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border-0 bg-white p-0 text-gray-900 shadow-angkat backdrop:bg-primary-950/70" aria-labelledby="jendela-pengumuman-judul"
    data-jendela-pengumuman data-versi="<?= esc($data['versi'], 'attr') ?>" data-kunci="<?= esc(JendelaPengumuman::KUNCI_PENYIMPANAN, 'attr') ?>"<?= $pratinjau ? ' data-pratinjau' : '' ?>>
    <div class="jendela-pengumuman-bingkai flex flex-col">
        <div class="flex items-start justify-between gap-3 border-b border-gray-200 px-5 py-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-oranye-100 text-oranye-700"><?= ikon('megaphone', 'size-5') ?></span>
                <h2 id="jendela-pengumuman-judul" class="min-w-0 break-words text-lg font-bold leading-snug text-primary-900 sm:text-xl"><?= esc($judul) ?></h2>
            </div>
            <form method="dialog">
                <button type="submit" class="-me-2 -mt-1 inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" data-jendela-pengumuman-tutup>
                    <?= ikon('x', 'size-5', 'Tutup pengumuman') ?>
                </button>
            </form>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4" data-jendela-pengumuman-isi>
            <?php if ($data['media'] === 'gambar') : ?>
                <img src="<?= esc($data['gambar'], 'attr') ?>" alt="<?= esc($data['keterangan_media'], 'attr') ?>" loading="lazy" decoding="async" class="mx-auto block h-auto max-h-[55vh] w-auto max-w-full rounded-lg" data-jendela-gambar>
            <?php elseif ($data['media'] === 'video') : ?>
                <video class="block aspect-video w-full rounded-lg bg-gray-950" controls preload="none" playsinline<?= $data['keterangan_media'] !== '' ? ' aria-label="' . esc($data['keterangan_media'], 'attr') . '"' : '' ?> data-jendela-video>
                    <source src="<?= esc($data['video']['alamat'], 'attr') ?>" type="<?= esc($data['video']['jenis'], 'attr') ?>">
                    <a href="<?= esc($data['video']['alamat'], 'attr') ?>">Unduh videonya</a>
                </video>
            <?php elseif ($data['media'] === 'sematan') : ?>
                <div class="aspect-video w-full overflow-hidden rounded-lg bg-gray-950">
                    <iframe class="size-full" data-src="<?= esc($data['sematan'], 'attr') ?>" title="<?= esc('Video ' . $data['penyedia'] . ': ' . ($data['keterangan_media'] !== '' ? $data['keterangan_media'] : $judul), 'attr') ?>"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" data-jendela-sematan></iframe>
                </div>
            <?php endif ?>

            <?php if ($data['isi_html'] !== '') : ?>
                <div class="format format-primary max-w-none text-gray-700" data-jendela-teks><?= $data['isi_html'] ?></div>
            <?php endif ?>

            <?php if ($data['media'] === 'berkas') : ?>
                <?php $berkas = $data['berkas']; ?>
                <div class="flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3" data-jendela-berkas>
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg bg-white text-primary-700 shadow-lembut"><?= ikon('file-text', 'size-5') ?></span>
                    <span class="min-w-0 flex-1">
                        <span class="block break-words font-semibold text-gray-900"><?= esc($berkas['nama']) ?></span>
                        <span class="block text-sm text-gray-600"><?= esc($berkas['jenis']) ?>, <?= esc($berkas['ukuran']) ?></span>
                    </span>
                    <span class="flex flex-wrap gap-2">
                        <?php if ($berkas['lihat']) : ?>
                            <?= komponen('tombol', ['label' => 'Lihat', 'href' => $berkas['alamat'], 'ikon' => 'eye', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['target' => '_blank', 'rel' => 'noopener', 'aria-label' => 'Lihat ' . $berkas['nama'] . ' (di tab baru)']]) ?>
                        <?php endif ?>
                        <?= komponen('tombol', ['label' => 'Unduh', 'href' => $berkas['alamat'], 'ikon' => 'download', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['download' => $berkas['nama_simpan'], 'aria-label' => 'Unduh ' . $berkas['nama']]]) ?>
                    </span>
                </div>
            <?php endif ?>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 px-5 py-3">
            <form method="dialog">
                <?= komponen('tombol', ['label' => 'Tutup', 'tipe' => 'submit', 'varian' => 'kedua', 'kelas' => 'min-h-11']) ?>
            </form>
            <?php if ($data['tombol'] !== null) : ?>
                <?= komponen('tombol', [
                    'label'     => $data['tombol']['teks'],
                    'href'      => $data['tombol']['alamat'],
                    'varian'    => 'oranye',
                    'ikon'      => $data['tombol']['luar'] ? 'external-link' : 'arrow-right',
                    'ikonKanan' => true,
                    'kelas'     => 'min-h-11',
                    'atribut'   => $data['tombol']['luar'] ? ['target' => '_blank', 'rel' => 'noopener noreferrer', 'aria-label' => $data['tombol']['teks'] . ' (di tab baru)', 'data-jendela-tindakan' => '1'] : ['data-jendela-tindakan' => '1'],
                ]) ?>
            <?php endif ?>
        </div>
    </div>
</dialog>
