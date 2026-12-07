<?php
/**
 * Tab Ganti atlet (F14-17, K256): riwayat dari tabel `atlet_diganti`,
 * terbaru di atas. Tabel `#tabel-ganti-atlet` dengan saringan KU, sekolah,
 * dan asal BIB baru; Excel `#excel-ganti-atlet`.
 *
 * ikon-sprite: arrow-left-right arrow-right
 *
 * @var list<array<string, mixed>> $baris `DaftarCadanganPengganti::gantiAtlet()`
 */

use App\Libraries\Istilah;

$kartu  = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$kepala = 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700';
?>
<section class="<?= $kartu ?> space-y-3" aria-labelledby="judul-ganti-atlet">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1 basis-64">
            <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-ganti-atlet"><?= ikon('arrow-left-right', 'size-5 text-primary-700') ?> Riwayat ganti atlet</h2>
            <p class="mt-1 text-sm text-gray-600">Atlet yang diganti lewat tombol Ganti di rincian pendaftaran Lunas, terbaru di atas. BIB baru dari cadangan ditandai.</p>
        </div>
        <?php if ($baris !== []) : ?>
            <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/cadangan-pengganti/ganti-atlet/excel'), 'label' => 'Unduh Excel riwayat ganti atlet', 'atribut' => ['id' => 'excel-ganti-atlet']]) ?>
        <?php endif ?>
    </div>

    <?php if ($baris === []) : ?>
        <?= komponen('kosong', ['padat' => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'   => 'arrow-left-right',
            'judul'  => 'Belum ada atlet yang diganti',
            'teks'   => 'Ganti atlet dari rincian pendaftaran Lunas. Setiap penggantian tercatat di sini.',
        ]) ?>
    <?php else : ?>
        <div class="relative overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-left text-sm text-gray-700" id="tabel-ganti-atlet" data-tabel-klien>
                <caption class="sr-only">Riwayat ganti atlet, terbaru di atas</caption>
                <thead class="<?= $kepala ?>">
                    <tr>
                        <th scope="col" class="px-3 py-3 text-end sm:px-4" data-bentuk="nomor">No</th>
                        <th scope="col" class="hidden px-3 py-3 sm:px-4 lg:table-cell">Waktu</th>
                        <th scope="col" class="hidden px-3 py-3 sm:px-4 md:table-cell" data-saring-kolom><?= esc(Istilah::web('sekolah')) ?></th>
                        <th scope="col" class="px-3 py-3 sm:px-4" data-saring-kolom>KU</th>
                        <th scope="col" class="px-3 py-3 sm:px-4">Atlet lama</th>
                        <th scope="col" class="px-3 py-3 sm:px-4">Atlet baru</th>
                        <th scope="col" class="hidden px-3 py-3 sm:table-cell sm:px-4" data-saring-kolom="BIB baru"><?= esc(Istilah::web('bib')) ?> baru dari</th>
                        <th scope="col" class="hidden px-3 py-3 sm:px-4 lg:table-cell" data-saring-kolom>Admin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($baris as $i => $b) : ?>
                        <tr class="border-t border-gray-100 align-top hover:bg-gray-50" data-ganti="<?= (int) $b['id'] ?>">
                            <td class="px-3 py-3 text-end text-gray-500 sm:px-4"><?= $i + 1 ?></td>
                            <td class="hidden whitespace-nowrap px-3 py-3 sm:px-4 lg:table-cell" data-order="<?= esc($b['waktu_urut'], 'attr') ?>"><?= esc($b['waktu']) ?></td>
                            <td class="hidden px-3 py-3 sm:px-4 md:table-cell">
                                <a class="text-primary-700 hover:underline" href="<?= site_url('admin/pendaftaran/' . $b['pendaftaran_id']) ?>"><?= esc($b['sekolah']) ?></a><?= $b['susulan'] === '' ? '' : ' ' . komponen('lencana', ['label' => 'Susulan', 'warna' => 'abu', 'atribut' => ['data-susulan' => '1']]) ?>
                                <span class="block text-xs text-gray-600"><?= esc($b['id_pendaftaran']) ?></span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4"><?= esc($b['ku']) ?></td>
                            <td class="px-3 py-3 sm:px-4" data-tanpa-ringkas>
                                <span class="text-gray-900"><?= esc($b['atlet_lama']) ?></span>
                                <span class="block text-xs tabular-nums text-gray-600"><?= esc(Istilah::web('bib')) ?> <?= esc($b['bib_lama'] === '' ? '-' : $b['bib_lama']) ?></span>
                                <span class="block text-xs text-gray-600 md:hidden"><?= esc($b['sekolah']) ?></span>
                            </td>
                            <td class="px-3 py-3 sm:px-4" data-tanpa-ringkas>
                                <span class="font-semibold text-gray-900"><?= esc($b['atlet_baru']) ?></span>
                                <span class="block text-xs tabular-nums text-gray-600"><?= esc(Istilah::web('bib')) ?> <?= esc($b['bib_baru'] === '' ? '-' : $b['bib_baru']) ?></span>
                                <span class="block text-xs text-gray-600 lg:hidden"><?= esc($b['waktu']) ?></span>
                            </td>
                            <td class="hidden whitespace-nowrap px-3 py-3 sm:table-cell sm:px-4" data-saring="<?= $b['cadangan'] ? 'Cadangan' : 'Nomor baru' ?>">
                                <?= komponen('lencana', ['label' => $b['cadangan'] ? 'Cadangan' : 'Nomor baru', 'warna' => $b['cadangan'] ? 'hijau' : 'abu']) ?>
                            </td>
                            <td class="hidden px-3 py-3 sm:px-4 lg:table-cell"><?= esc($b['admin']) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
