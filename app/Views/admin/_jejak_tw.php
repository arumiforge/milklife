<?php
/**
 * Jejak navigasi (breadcrumb, K117) untuk halaman admin bertampilan baru
 * (`admin_tw`, Tahap 9), dengan data:
 *
 *     <?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [
 *         ['label' => 'Hasil lomba', 'alamat' => 'admin/hasil'],
 *         ['label' => 'Lari 60 m'],            // butir terakhir: halaman ini, tanpa alamat
 *     ]], ['saveData' => false]) ?><?= $this->endSection() ?>
 *
 * Jejak selalu dimulai teks "Dasbor" tanpa ikon rumah (K174 butir 2): butir
 * Dasbor ditambahkan di sini, jadi view tidak menulisnya. Di Dasbor sendiri
 * jejaknya hanya "Dasbor".
 *
 * Jejak tampil di kepala halaman (`tata_letak/admin_tw`, F15-37) dalam satu
 * baris dengan pemisah "/" (gaya mockup K305); butir panjang dipotong. Di
 * ponsel hanya tampil satu tautan "kembali" ke butir sebelum terakhir (bisa
 * Dasbor); di Dasbor tampil jejak utuhnya.
 *
 * @var list<array{label: string, alamat?: string|null}> $jejak
 */

use App\Libraries\SesiAdmin;

$jejak = array_values($jejak ?? []);
// Akun juri dan wasit tidak punya Dasbor; jejaknya dimulai dari Lembar juri
// atau Isian wasit (F11-16, K223).
$awal = match (true) {
    SesiAdmin::juri()  => ['label' => 'Lembar juri', 'alamat' => 'admin/juri'],
    SesiAdmin::wasit() => ['label' => 'Isian wasit', 'alamat' => 'admin/wasit'],
    default            => ['label' => 'Dasbor', 'alamat' => 'admin/dasbor'],
};

if ($jejak === [] || mb_strtolower($jejak[0]['label']) !== mb_strtolower($awal['label'])) {
    array_unshift($jejak, $awal);
}

$induk = count($jejak) > 1 ? $jejak[count($jejak) - 2] : null;
?>
<nav class="min-w-0 text-sm" aria-label="Jejak navigasi" data-jejak>
    <?php if ($induk !== null && ($induk['alamat'] ?? null) !== null) : ?>
        <a class="inline-flex min-h-11 max-w-full items-center gap-1 font-medium text-slate-700 hover:text-slate-900 md:hidden" href="<?= site_url($induk['alamat']) ?>" data-jejak-kembali>
            <?= ikon('chevron-left', 'size-4 shrink-0') ?><span class="truncate"><?= esc($induk['label']) ?></span>
        </a>
    <?php endif ?>
    <ol class="<?= $induk !== null ? 'hidden md:flex' : 'flex' ?> min-w-0 items-center gap-x-2 text-gray-500">
        <?php foreach ($jejak as $i => $butir) : ?>
            <?php $akhir = $i === count($jejak) - 1; ?>
            <li class="flex min-w-0 items-center gap-2<?= $i > 0 ? " before:text-gray-300 before:content-['/']" : '' ?><?= $akhir ? '' : ' shrink-0' ?>">
                <?php if ($akhir || ($butir['alamat'] ?? null) === null) : ?>
                    <span class="inline-flex min-h-11 min-w-0 items-center<?= $akhir ? ' font-medium text-slate-900' : '' ?>"<?= $akhir ? ' aria-current="page"' : '' ?>><span class="truncate"><?= esc($butir['label']) ?></span></span>
                <?php else : ?>
                    <a class="inline-flex min-h-11 items-center whitespace-nowrap text-gray-500 hover:text-slate-900 hover:underline" href="<?= site_url($butir['alamat']) ?>"><?= esc($butir['label']) ?></a>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ol>
</nav>
