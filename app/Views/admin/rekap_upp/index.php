<?php
/**
 * Rekap juara per UPP (F15-17, K276), tata letak Tailwind `admin_tw`. Data
 * dari `Admin\RekapUppController::index()`.
 *
 * Tab hari, lalu tab UPP hari itu (jam), lalu rekap UPP yang dipilih dalam
 * tampilan besar bergaya mono (`font-resmi`, Courier New dari perangkat
 * pengunjung; K290) untuk dibaca pembawa acara di ponsel: per nomor juara
 * 1–3 dengan BIB, nama, sekolah, dan prestasi (dengan kode bila ada, K298;
 * CR sebagai lencana terpisah, F15-25); nomor beregu dengan anggota;
 * tanda "Hasil belum lengkap"; juara umum per KU di UPP yang memuatnya.
 * Juara diambil dari hasil Final yang sudah diisi walau belum terbit.
 *
 * Unduhan: PDF UPP ini dan PDF semua UPP hari itu (A4 atau F4).
 *
 * Istilah (F15-22): judul nomor, BIB, kode, CR, juara umum, dan KU memakai
 * label web Pengaturan > Istilah; teks penjelasan tetap (K273 butir 5).
 * Sebutan UPP (judul, tab, tombol, pesan) dari Istilah kelompok Jadwal (K321).
 *
 * @var CodeIgniter\View\View                     $this
 * @var array<string, list<array<string, mixed>>> $perHari `RekapUpp::perHari()`
 * @var string|null                               $hari    'Y-m-d' yang dibuka
 * @var array<string, mixed>|null                 $rekap   `RekapUpp::rekap()` UPP yang dibuka
 */

use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\RekapUpp;
use App\Libraries\Hasil\Rekor;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Istilah;

// ikon-sprite: award calendar-clock file-text triangle-alert
$idPilih = $rekap['butir']['id'] ?? null;
// Sebutan UPP dari Pengaturan > Istilah (K321).
$upp = Istilah::web('upp');
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Rekap <?= esc($upp) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-sm text-gray-700">
        Juara 1–3 setiap nomor di <?= esc(ButirJadwal::judul(['jenis' => 'upp'])) ?> untuk panitia dan pembawa acara. Juara diambil dari hasil Final yang sudah diisi, walau belum diterbitkan. Halaman ini hanya untuk panitia.
        <?= esc($upp) ?> dan nomornya diatur di <a href="<?= site_url('admin/jadwal-pertandingan') ?>" class="font-semibold text-primary-700 underline">Jadwal pertandingan</a>.
    </p>

    <?php if ($perHari === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'award', 'judul' => 'Belum ada ' . $upp, 'teks' => 'Tambahkan ' . $upp . ' beserta nomor lombanya di Jadwal pertandingan, lalu kembali ke sini.', 'aksi' => komponen('tombol', ['label' => 'Buka jadwal pertandingan', 'href' => site_url('admin/jadwal-pertandingan'), 'ikon' => 'calendar-clock'])]) ?>
    <?php else : ?>
        <?= komponen('tab', [
            'label'   => 'Hari ' . $upp,
            'butir'   => array_map(static fn (string $t): array => ['label' => JadwalPertandingan::namaHari($t), 'href' => site_url('admin/rekap-upp?hari=' . $t), 'aktif' => $t === $hari], array_keys($perHari)),
            'atribut' => ['data-tab-hari-upp' => true],
        ]) ?>

        <?php if ($hari !== null && isset($perHari[$hari])) : ?>
            <div class="flex flex-wrap items-center gap-2">
                <?= komponen('tab', [
                    'label'   => $upp . ' ' . JadwalPertandingan::namaHari($hari),
                    'susun'   => 'lipat',
                    'butir'   => array_map(static fn (array $u): array => ['label' => $upp . ' ' . ($u['jam'] === null ? 'tanpa jam' : SesiLomba::tulisJam($u['jam'])), 'href' => site_url('admin/rekap-upp?upp=' . $u['id']), 'aktif' => $u['id'] === $idPilih], $perHari[$hari]),
                    'atribut' => ['data-tab-upp' => true],
                ]) ?>
                <span class="flex-1"></span>
                <?= komponen('tombol_pdf', ['href' => site_url('admin/rekap-upp/' . $hari . '/pdf'), 'tombol' => ['label' => 'PDF semua ' . $upp . ' hari ini', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'file-text', 'atribut' => ['data-pdf-hari' => true]]]) ?>
            </div>
        <?php endif ?>

        <?php if ($rekap !== null) : ?>
            <?php $butir = $rekap['butir'] ?>
            <article class="rounded-kartu border border-gray-300 bg-white p-4 font-resmi text-gray-900 sm:p-6" data-rekap-upp="<?= (int) $butir['id'] ?>">
                <header class="border-y-2 border-double border-gray-900 py-2 text-center">
                    <p class="text-lg font-bold sm:text-xl"><?= esc($rekap['judul']) ?></p>
                    <?php if (trim((string) $butir['isi']) !== '') : ?><p class="mt-1 text-base"><?= esc($butir['isi']) ?></p><?php endif ?>
                </header>

                <div class="mt-3 flex flex-wrap gap-2 font-sans" role="group" aria-label="Unduh rekap <?= esc($upp, 'attr') ?> ini">
                    <?= komponen('tombol_pdf', ['href' => site_url('admin/rekap-upp/' . $butir['id'] . '/pdf'), 'tombol' => ['label' => 'PDF', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'file-text', 'atribut' => ['data-pdf-upp' => true]]]) ?>
                </div>

                <?php if ($rekap['nomor'] === [] && $rekap['juara_umum'] === null) : ?>
                    <p class="mt-4 text-lg"><?= esc($upp) ?> ini belum berisi nomor lomba. <a href="<?= site_url('admin/jadwal-pertandingan/butir/' . $butir['id']) ?>" class="font-sans font-semibold text-primary-700 underline">Ubah isi <?= esc($upp) ?></a></p>
                <?php endif ?>

                <?php foreach ($rekap['nomor'] as $n) : ?>
                    <section class="mt-6" data-nomor-upp="<?= (int) $n['nomor_id'] ?>">
                        <h2 class="text-lg leading-snug font-bold sm:text-xl"><?= $n['urut'] ?>. <?= esc($n['judul']) ?></h2>
                        <?php if (! $n['dilombakan']) : ?>
                            <p class="mt-1 inline-flex items-center gap-1 rounded bg-gray-100 px-2 py-0.5 font-sans text-sm font-semibold text-gray-800" data-tidak-dilombakan><?= esc($n['keterangan'] === '' ? 'Tidak dilombakan.' : $n['keterangan']) ?></p>
                        <?php endif ?>
                        <?php if (($n['dari_komponen'] ?? []) !== []) : ?>
                            <p class="mt-1 font-sans text-sm text-gray-700" data-dari-komponen>Juara dari total poin gabungan. Komponen di daftar ini: <?= esc(implode(', ', $n['dari_komponen'])) ?>.</p>
                        <?php endif ?>
                        <?php if (! $n['lengkap']) : ?>
                            <p class="mt-1 inline-flex items-center gap-1 rounded bg-yellow-100 px-2 py-0.5 font-sans text-sm font-semibold text-yellow-900" data-belum-lengkap><?= ikon('triangle-alert', 'size-4 shrink-0') ?><?= RekapUpp::BELUM_LENGKAP ?><?= $n['final'] ? '' : ': babak Final belum ada' ?></p>
                        <?php endif ?>
                        <?php if ($n['upp_lain'] !== []) : ?>
                            <p class="mt-1 rounded bg-yellow-100 px-2 py-0.5 font-sans text-sm font-semibold text-yellow-900" data-upp-lain><?= ikon('triangle-alert', 'mr-1 inline size-4 align-[-0.2em]') ?>Juga ada di <?= esc(implode(', ', $n['upp_lain'])) ?>. Satu nomor hanya di satu <?= esc($upp) ?>: <a href="<?= site_url('admin/jadwal-pertandingan/butir/' . $butir['id']) ?>" class="underline">hapus dari salah satunya</a>.</p>
                        <?php endif ?>
                        <?php if ($n['juara'] === []) : ?>
                            <p class="mt-2 text-base text-gray-700">Belum ada juara.</p>
                        <?php else : ?>
                            <ol class="mt-2 divide-y divide-gray-300 border-y border-gray-900">
                                <?php foreach ($n['juara'] as $j) : ?>
                                    <li class="grid grid-cols-[3.5rem_minmax(0,1fr)] gap-x-3 py-2.5" data-juara="<?= (int) $j['peringkat'] ?>">
                                        <span class="text-2xl font-bold">#<?= (int) $j['peringkat'] ?></span>
                                        <div class="min-w-0">
                                            <p class="text-xl leading-snug font-bold break-words"><?= esc($j['nama']) ?></p>
                                            <?php if (! $n['beregu']) : ?><p class="text-base break-words"><?= esc($j['sekolah']) ?></p><?php endif ?>
                                            <p class="text-base text-gray-700"><?= $j['bib'] !== '' ? esc(Istilah::web('bib')) . ' ' . esc($j['bib']) . ' · ' : '' ?><span data-prestasi><?= esc($j['prestasi'] === '' ? 'prestasi belum diisi' : $j['prestasi']) ?></span><?php if ($j['rekor']) : ?> <abbr title="<?= Rekor::ARTI_TANDA ?>" class="font-sans no-underline" data-rekor><?= komponen('lencana', ['label' => Istilah::kode(Rekor::TANDA), 'warna' => 'merah']) ?></abbr><?php endif ?></p>
                                            <?php if ($j['anggota'] !== []) : ?>
                                                <ul class="mt-1 text-base" data-anggota>
                                                    <?php foreach ($j['anggota'] as $a) : ?>
                                                        <li><?= $a['bib'] !== '' ? esc($a['bib']) . ' ' : '' ?><?= esc($a['nama']) ?><?= $a['cadangan'] ? ' <span class="text-gray-600">(cadangan)</span>' : '' ?></li>
                                                    <?php endforeach ?>
                                                </ul>
                                            <?php endif ?>
                                        </div>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                        <?php endif ?>
                    </section>
                <?php endforeach ?>

                <?php if ($rekap['juara_umum'] !== null) : ?>
                    <?php $poin = $rekap['juara_umum']['metode'] === Klasemen::POIN ?>
                    <section class="mt-8" data-juara-umum-upp>
                        <h2 class="border-y-2 border-double border-gray-900 py-1 text-center text-lg font-bold sm:text-xl"><?= esc(mb_strtoupper(Istilah::web('juara_umum'))) ?></h2>
                        <?php if ($rekap['juara_umum']['klasemen'] === []) : ?><p class="mt-2 text-base">Belum ada juara umum.</p><?php endif ?>
                        <?php foreach ($rekap['juara_umum']['klasemen'] as $k) : ?>
                            <h3 class="mt-4 text-lg font-bold"><?= esc(Istilah::kelompokUmur((string) $k['label'])) ?></h3>
                            <ol class="mt-1 divide-y divide-gray-300 border-y border-gray-900">
                                <?php foreach ($k['baris'] as $b) : ?>
                                    <li class="grid grid-cols-[3.5rem_minmax(0,1fr)] gap-x-3 py-2" data-juara-umum="<?= (int) $b['juara_umum'] ?>">
                                        <span class="text-2xl font-bold">#<?= (int) $b['juara_umum'] ?></span>
                                        <div class="min-w-0">
                                            <p class="text-xl leading-snug font-bold break-words"><?= esc($b['sekolah']) ?></p>
                                            <p class="text-base text-gray-700">Juara I <?= (int) $b['emas'] ?> · II <?= (int) $b['perak'] ?> · III <?= (int) $b['perunggu'] ?><?= $poin ? ' · ' . (int) $b['poin'] . ' poin' : '' ?></p>
                                        </div>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                        <?php endforeach ?>
                    </section>
                <?php endif ?>
            </article>
        <?php endif ?>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
