<?php
/**
 * Semua hasil satu babak dari semua heat atau kelompok, urut prestasi
 * terbaik (F17-07, K336). Tabel peringkat gabungan, heat asal, lintasan,
 * peringkat di heat, BIB, nama, sekolah, prestasi, dan tanda lolos Q/q
 * dengan kalimat aturan lolos bila ada (F17-60, K409); unduh PDF dan Excel
 * dengan urutan yang sama. Babak berperingkat gabungan yang peringkat
 * tersimpannya belum sama (hasil sebelum K336) diberi tombol Terapkan.
 *
 * @var array<string, mixed> $data  `SemuaHasilBabak::data()`
 * @var string               $judul `SemuaHasilBabak::judul()`
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Istilah;

$babak  = $data['babak'];
$nomor  = Istilah::nomor($data['nomor']);
$kolom  = $data['kolom'];
$sebut  = $kolom['seri'] === null ? null : CaraStart::label($kolom['seri']);
$beregu = $data['beregu'];
$waktu  = $data['nomor']['jenis_hasil'] === 'waktu';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Semua hasil <?= esc(Istilah::babak($babak['nama'])) ?> <?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?><?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Hasil lomba', 'alamat' => 'admin/hasil'], ['label' => $nomor['nama'] . ' ' . $nomor['kelompok_umur'], 'alamat' => 'admin/hasil/nomor/' . $data['nomor']['id']], ['label' => Istilah::babak($babak['nama']), 'alamat' => 'admin/hasil/babak/' . $babak['id']], ['label' => 'Semua hasil']]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4" data-halaman-semua-hasil>
    <div class="flex flex-wrap items-start gap-4">
        <div class="min-w-0 flex-1 basis-72">
            <h2 class="text-lg font-bold break-words text-gray-900"><?= esc($judul) ?></h2>
            <p class="text-sm text-gray-700">
                Urut <?= $waktu ? 'waktu tercepat' : 'prestasi terbaik' ?><?= $sebut === null ? '' : ' dari semua ' . esc(mb_strtolower($sebut)) . ' (' . $data['jumlah_seri'] . ')' ?>, bukan peringkat di <?= esc(mb_strtolower($sebut ?? 'heat')) ?> masing-masing.
                <?= $data['otomatis'] ? 'Babak ini berperingkat gabungan: urutan ini juga peringkat resminya.' : 'Pakai urutan ini untuk memilih yang lolos ke babak berikutnya.' ?>
            </p>
        </div>
        <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh semua hasil ' . $judul, 'butir' => [
            ['jenis' => 'pdf', 'href' => site_url('admin/hasil/babak/' . $babak['id'] . '/semua/pdf')],
            ['jenis' => 'excel', 'href' => site_url('admin/hasil/babak/' . $babak['id'] . '/semua/excel')],
        ]]) ?>
    </div>

    <?php if ($data['otomatis'] && $data['beda'] > 0) : ?>
        <section class="flex flex-wrap items-center gap-3 rounded-2xl border border-yellow-300 bg-yellow-50 p-4" data-peringkat-belum-sama>
            <p class="min-w-0 flex-1 basis-64 text-sm text-yellow-900"><?= $data['beda'] ?> peringkat tersimpan belum sama dengan urutan prestasi, misalnya hasil yang diisi sebelum peringkat gabungan dihitung sistem. Terapkan supaya juara dan klasemen memakai urutan ini.</p>
            <form action="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/semua/terapkan') ?>" method="post">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Terapkan peringkat gabungan', 'tipe' => 'submit', 'ikon' => 'list-ordered']) ?>
            </form>
        </section>
    <?php endif ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-label="Semua hasil urut terbaik">
        <?php if ($data['baris'] === []) : ?>
            <p class="text-gray-600">Babak ini belum punya peserta.</p>
        <?php else : ?>
            <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" data-tabel-semua-hasil>
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="w-px whitespace-nowrap px-3 py-3 text-center"><?= esc(Istilah::atau('peringkat', 'Per.')) ?></th>
                            <th scope="col" class="px-3 py-3"><?= $beregu ? 'Regu' : 'Atlet' ?></th>
                            <?php if ($sebut !== null) : ?>
                                <th scope="col" class="w-px whitespace-nowrap px-3 py-3 text-center"><?= esc($sebut) ?></th>
                            <?php endif ?>
                            <th scope="col" class="w-px whitespace-nowrap px-3 py-3 text-center"><?= esc(CaraStart::singkat($kolom['tempat'])) ?></th>
                            <?php if ($sebut !== null) : ?>
                                <th scope="col" class="w-px whitespace-nowrap px-3 py-3 text-center"><?= esc(Istilah::atau('peringkat', 'Per.')) ?> di <?= esc(mb_strtolower($sebut)) ?></th>
                            <?php endif ?>
                            <th scope="col" class="px-3 py-3"><?= esc(Istilah::web('prestasi')) ?></th>
                            <?php if ($data['lolos'] !== []) : ?>
                                <th scope="col" class="w-px whitespace-nowrap px-3 py-3 text-center">Lolos</th>
                            <?php endif ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['baris'] as $b) : ?>
                            <?php $anggota = HasilLomba::teksAnggota($b); ?>
                            <tr class="border-t border-gray-100 align-top" data-baris-semua="<?= $b['id'] ?>">
                                <td class="px-3 py-3 text-center text-base font-bold text-gray-900 tabular-nums" data-pg><?= $b['pg'] === null ? '–' : $b['pg'] ?></td>
                                <td class="min-w-48 px-3 py-3">
                                    <?php if (! $beregu && $b['nomor_dada'] !== null) : ?><span class="font-semibold text-gray-600"><?= esc((string) $b['nomor_dada']) ?></span><?php endif ?>
                                    <span class="font-semibold break-words text-gray-900"><?= esc($b['nama']) ?></span>
                                    <span class="block text-sm break-words text-gray-600"><?= esc($b['sekolah']) ?></span>
                                    <?php if ($anggota !== '') : ?><span class="block text-xs break-words text-gray-600"><?= esc($anggota) ?></span><?php endif ?>
                                </td>
                                <?php if ($sebut !== null) : ?>
                                    <td class="px-3 py-3 text-center tabular-nums"><?= $b['seri'] === null ? '–' : $b['seri'] ?></td>
                                <?php endif ?>
                                <td class="px-3 py-3 text-center tabular-nums"><?= $b['lintasan'] === null ? '–' : $b['lintasan'] ?></td>
                                <?php if ($sebut !== null) : ?>
                                    <td class="px-3 py-3 text-center tabular-nums"><?= $b['pl_heat'] === null ? '–' : $b['pl_heat'] ?></td>
                                <?php endif ?>
                                <td class="whitespace-nowrap px-3 py-3 font-semibold text-gray-900 tabular-nums"><?= esc(Peringkat::prestasiKode($b['prestasi_teks'], $b['keterangan'], $b['pasal'] ?? null)) ?: '–' ?></td>
                                <?php if ($data['lolos'] !== []) : ?>
                                    <?php $tanda = $data['lolos'][(string) $b['kunci']] ?? ''; ?>
                                    <td class="px-3 py-3 text-center" data-tanda-lolos><?= $tanda === '' ? '' : komponen('lencana', ['label' => $tanda, 'warna' => 'hijau']) ?></td>
                                <?php endif ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php if ($data['aturan_lolos'] !== '') : ?>
                <p class="mt-2 text-sm text-gray-700" data-aturan-lolos><?= esc($data['aturan_lolos']) ?></p>
            <?php endif ?>
            <p class="mt-2 text-xs text-gray-600"><?= $waktu ? 'Waktu sama dari heat berbeda berperingkat sama; di heat yang sama diurutkan menurut kedatangan.' : 'Prestasi sama berperingkat sama.' ?> DNS, DNF, DQ, dan NM tanpa peringkat di akhir daftar.</p>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>
