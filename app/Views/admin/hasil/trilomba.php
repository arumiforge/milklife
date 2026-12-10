<?php
/**
 * Pengecekan Trilomba (F17-09), tab Hasil lomba, tata letak `admin_tw`.
 * Data dari `PengecekanTrilombaController::index()`.
 *
 * Satu kartu per nomor gabungan Trilomba (`PengecekanTrilomba::semua()`):
 * lencana keadaan, lalu daftar langkah dengan ikon beres atau perlu
 * tindakan, pesan, rincian, dan tautan ke halaman tempat memperbaikinya.
 *
 * Penanda uji: `[data-kartu-trilomba="<id nomor>"][data-beres]`, langkah
 * `li[data-langkah][data-beres]`, kosong `[data-trilomba-kosong]`.
 *
 * ikon-sprite: circle-check circle-alert arrow-right
 *
 * @var CodeIgniter\View\View                                                                                                                                                                                          $this
 * @var list<array{nomor: array<string, mixed>, judul: string, langkah: list<array{kunci: string, judul: string, beres: bool, pesan: string, rincian: list<string>, tautan: list<array{label: string, alamat: string}>}>, beres: bool, perlu: int}> $kartu
 */

$kelasKartu = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pengecekan Trilomba<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="max-w-prose text-gray-700">
        Periksa langkah Trilomba yang komponennya dilombakan sebagai nomor sendiri: 60 m, Lompat Jauh, dan Tolak Peluru digabung ke nomor Trilomba yang menghitung total poin.
        Buka tautan di langkah yang belum beres untuk memperbaikinya.
    </p>

    <?php if ($kartu === []) : ?>
        <section class="<?= $kelasKartu ?>" data-trilomba-kosong>
            <p class="text-gray-700">Belum ada nomor Trilomba yang komponennya dilombakan sendiri. Nomor Trilomba muncul di sini setelah ada nomor komponen dengan tabel skor yang sama di kelompok umur dan kategori yang sama.</p>
        </section>
    <?php else : ?>
        <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-2">
            <?php foreach ($kartu as $k) : ?>
                <?php $id = (int) $k['nomor']['id'] ?>
                <section class="<?= $kelasKartu ?>" aria-labelledby="judul-trilomba-<?= $id ?>" data-kartu-trilomba="<?= $id ?>" data-beres="<?= $k['beres'] ? 'ya' : 'tidak' ?>">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <h2 id="judul-trilomba-<?= $id ?>" class="me-auto text-lg font-bold text-gray-900">
                            <a class="underline hover:no-underline" href="<?= site_url('admin/hasil/nomor/' . $id) ?>"><?= esc($k['judul']) ?></a>
                        </h2>
                        <?= $k['beres']
                            ? komponen('lencana', ['label' => 'Semua beres', 'warna' => 'hijau', 'ikon' => 'circle-check'])
                            : komponen('lencana', ['label' => $k['perlu'] . ' perlu tindakan', 'warna' => 'kuning', 'ikon' => 'circle-alert']) ?>
                    </div>

                    <?php // Pesan langkah adalah petunjuk: tidak dipotong panel-ringkas.js. ?>
                    <ol class="divide-y divide-gray-200 border-t border-gray-200" data-tanpa-ringkas>
                        <?php foreach ($k['langkah'] as $l) : ?>
                            <li class="flex gap-3 py-3" data-langkah="<?= esc($l['kunci'], 'attr') ?>" data-beres="<?= $l['beres'] ? 'ya' : 'tidak' ?>">
                                <?= $l['beres'] ? ikon('circle-check', 'mt-0.5 size-6 shrink-0 text-green-600') : ikon('circle-alert', 'mt-0.5 size-6 shrink-0 text-yellow-500') ?>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-gray-900"><?= esc($l['judul']) ?><span class="sr-only">: <?= $l['beres'] ? 'beres' : 'perlu tindakan' ?>.</span></p>
                                    <p class="text-sm <?= $l['beres'] ? 'text-gray-600' : 'text-gray-800' ?>"><?= esc($l['pesan']) ?></p>
                                    <?php if ($l['rincian'] !== []) : ?>
                                        <ul class="mt-1 list-disc space-y-0.5 ps-5 text-sm text-gray-800">
                                            <?php foreach ($l['rincian'] as $r) : ?>
                                                <li><?= esc($r) ?></li>
                                            <?php endforeach ?>
                                        </ul>
                                    <?php endif ?>
                                    <?php if ($l['tautan'] !== []) : ?>
                                        <p class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                            <?php foreach ($l['tautan'] as $t) : ?>
                                                <?php [$jalur, $jangkar] = array_pad(explode('#', $t['alamat'], 2), 2, '') ?>
                                                <a class="inline-flex items-center gap-1 font-semibold text-primary-700 underline hover:no-underline" href="<?= site_url($jalur) . ($jangkar !== '' ? '#' . esc($jangkar, 'attr') : '') ?>"><?= esc($t['label']) ?><?= ikon('arrow-right', 'size-4') ?></a>
                                            <?php endforeach ?>
                                        </p>
                                    <?php endif ?>
                                </div>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </section>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
