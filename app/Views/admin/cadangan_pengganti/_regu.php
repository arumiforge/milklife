<?php
/**
 * Tab Cadangan regu (F14-17, K256): anggota berperan Cadangan di nomor lomba
 * beregu, hanya pendaftaran Lunas. Tabel `#tabel-cadangan-regu` dengan
 * saringan nomor lomba, KU, sekolah, dan keadaan daftar ulang; Excel
 * `#excel-cadangan-regu`.
 *
 * ikon-sprite: users-round
 *
 * @var list<array<string, mixed>> $baris `DaftarCadanganPengganti::regu()`
 */

use App\Libraries\Istilah;

$kartu  = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$kepala = 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700';
$warna  = ['ikut' => 'hijau', 'tidak_ikut' => 'merah', 'belum' => 'abu'];
?>
<section class="<?= $kartu ?> space-y-3" aria-labelledby="judul-cadangan-regu">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1 basis-64">
            <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-cadangan-regu"><?= ikon('users-round', 'size-5 text-primary-700') ?> Cadangan regu</h2>
            <p class="mt-1 text-sm text-gray-600">Anggota cadangan setiap regu di nomor lomba beregu, misalnya estafet. Hanya pendaftaran Lunas. Keadaan diambil dari daftar ulang.</p>
        </div>
        <?php if ($baris !== []) : ?>
            <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/cadangan-pengganti/regu/excel'), 'label' => 'Unduh Excel cadangan regu', 'atribut' => ['id' => 'excel-cadangan-regu']]) ?>
        <?php endif ?>
    </div>

    <?php if ($baris === []) : ?>
        <?= komponen('kosong', ['padat' => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'   => 'users-round',
            'judul'  => 'Belum ada cadangan regu',
            'teks'   => 'Anggota cadangan tampil di sini setelah pendaftaran yang punya regu dengan anggota cadangan ditandai Lunas.',
        ]) ?>
    <?php else : ?>
        <div class="relative overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-left text-sm text-gray-700" id="tabel-cadangan-regu" data-tabel-klien>
                <caption class="sr-only">Anggota cadangan regu per nomor lomba beregu</caption>
                <thead class="<?= $kepala ?>">
                    <tr>
                        <th scope="col" class="px-3 py-3 text-end sm:px-4" data-bentuk="nomor">No</th>
                        <th scope="col" class="px-3 py-3 sm:px-4" data-saring-kolom>Nomor lomba</th>
                        <th scope="col" class="px-3 py-3 sm:px-4" data-saring-kolom>KU</th>
                        <th scope="col" class="hidden px-3 py-3 sm:table-cell sm:px-4">Regu</th>
                        <th scope="col" class="px-3 py-3 sm:px-4">Nama</th>
                        <th scope="col" class="hidden px-3 py-3 sm:px-4 md:table-cell" data-saring-kolom><?= esc(Istilah::web('sekolah')) ?></th>
                        <th scope="col" class="px-3 py-3 sm:px-4"><?= esc(Istilah::web('bib')) ?></th>
                        <th scope="col" class="px-3 py-3 sm:px-4" data-saring-kolom>Keadaan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($baris as $i => $b) : ?>
                        <tr class="border-t border-gray-100 hover:bg-gray-50" data-nomor-lomba="<?= (int) $b['nomor_lomba_id'] ?>">
                            <td class="px-3 py-3 text-end text-gray-500 sm:px-4"><?= $i + 1 ?></td>
                            <td class="px-3 py-3 sm:px-4"><?= esc($b['nomor_lomba']) ?></td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4"><?= esc($b['ku']) ?></td>
                            <td class="hidden whitespace-nowrap px-3 py-3 sm:table-cell sm:px-4"><?= esc($b['regu']) ?></td>
                            <td class="px-3 py-3 sm:px-4" data-tanpa-ringkas>
                                <span class="font-semibold text-gray-900"><?= esc($b['nama']) ?></span>
                                <span class="block text-xs text-gray-600 md:hidden"><span class="sm:hidden"><?= esc($b['regu']) ?> · </span><?= esc($b['sekolah']) ?></span>
                            </td>
                            <td class="hidden px-3 py-3 sm:px-4 md:table-cell">
                                <a class="text-primary-700 hover:underline" href="<?= site_url('admin/pendaftaran/' . $b['pendaftaran_id']) ?>"><?= esc($b['sekolah']) ?></a><?= $b['susulan'] === '' ? '' : ' ' . komponen('lencana', ['label' => 'Susulan', 'warna' => 'abu', 'atribut' => ['data-susulan' => '1']]) ?>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 font-semibold tabular-nums text-gray-900 sm:px-4"><?= esc($b['nomor_dada'] === '' ? '-' : $b['nomor_dada']) ?></td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4" data-saring="<?= esc($b['keadaan'], 'attr') ?>">
                                <?= komponen('lencana', ['label' => $b['keadaan'], 'warna' => $warna[$b['kunci_keadaan']] ?? 'abu']) ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
