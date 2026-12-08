<?php
/**
 * Halaman Rekor publik (`/rekor`, F11-06, K172 butir 3), tata letak
 * Tailwind `publik_tw`. Pengendali: `App\Controllers\RekorController`.
 *
 * Satu tabel per kelompok umur berisi rekor yang berlaku tiap nomor,
 * spesifikasi alat, dan cara pencatatan waktu. Di layar sempit atlet dan
 * sekolah pindah ke bawah nama nomor. Jejak Beranda › Hasil › Rekor dan
 * tabel berbingkai bersama `.tabel-publik` (F14-10, K247 butir 3).
 *
 * Saringan kelompok umur (F15-41, K307 butir 4): chip Semua dan tiap KU
 * menaut ke alamat bersih `rekor` dan `rekor/ku-12` (tanpa skrip); alamat KU
 * hanya menampilkan tabel KU itu. Id bagian `rekor-ku-<urutan>` tetap, jadi
 * jangkar lama `rekor#rekor-ku-0` masih jalan.
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var list<array{kelompok_umur: string, rekor: list<array<string, mixed>>}> $kelompok `Rekor::daftar(true)`
 * @var array<int, string>    $jalur   urutan KU => penggal alamat (`RekorController::penggalKu()`)
 * @var int|null              $dipilih urutan KU dari alamat `rekor/ku-12`, atau null
 */
$kelasChip = 'inline-flex min-h-11 items-center rounded-full border border-gray-300 bg-white px-4 text-sm font-semibold whitespace-nowrap text-gray-800 hover:bg-gray-50 aria-[current=page]:border-primary-700 aria-[current=page]:bg-primary-700 aria-[current=page]:text-white';
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Rekor Kejuaraan – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Rekor kejuaraan per kelompok umur dan nomor lomba, dicatat mulai Seri 2.<?= $this->endSection() ?>

<?= $this->section('kepala') ?>
    <link rel="canonical" href="<?= esc(current_url(), 'attr') ?>">
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Records',
    'judul'   => 'Rekor kejuaraan',
    'ikon'    => 'trophy',
    'teks'    => 'Prestasi terbaik ' . $namaAcara . ' per kelompok umur dan nomor lomba, dicatat mulai Seri 2.',
    'jejak'   => [['Beranda', site_url('/')], ['Hasil', site_url('hasil')], ['Rekor kejuaraan']],
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-10 px-4 py-8 sm:py-10">
    <?php if ($kelompok === []) : ?>
        <div id="rekor-kosong">
            <?= komponen('kosong', [
                'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                'ikon'   => 'hourglass',
                'judul'  => 'Belum ada rekor',
                'teks'   => 'Rekor tercatat setelah hasil Final diterbitkan panitia. Buka lagi halaman ini nanti.',
                'aksi'   => komponen('tombol', ['label' => 'Lihat hasil lomba', 'href' => site_url('hasil'), 'varian' => 'kedua', 'ikon' => 'arrow-left']),
            ]) ?>
        </div>
    <?php else : ?>
        <?= view('seri/_keterangan', ['isi' => '<p>Rekor dicatat per spesifikasi alat dan cara pencatatan waktu. Rekor waktu tangan (dengan stopwatch) dan waktu elektronik dicatat terpisah.</p>'], ['saveData' => false]) ?>
    <?php endif ?>

    <?php if (count($kelompok) > 1) : ?>
        <nav aria-label="Saring kelompok umur" data-chip-rekor>
            <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0">
                <li class="shrink-0"><a href="<?= site_url('rekor') ?>" class="<?= $kelasChip ?>"<?= $dipilih === null ? ' aria-current="page"' : '' ?>>Semua</a></li>
                <?php foreach ($kelompok as $i => $k) : ?>
                    <li class="shrink-0"><a href="<?= esc(site_url('rekor/' . $jalur[$i]), 'attr') ?>" class="<?= $kelasChip ?>"<?= $dipilih === $i ? ' aria-current="page"' : '' ?>><?= esc($k['kelompok_umur']) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>
    <?php endif ?>

    <?php foreach ($kelompok as $i => $k) : ?>
        <?php if ($dipilih !== null && $dipilih !== $i) {
            continue;
        } ?>
        <section aria-labelledby="rekor-ku-<?= $i ?>">
            <h2 class="text-2xl font-extrabold text-primary-900" id="rekor-ku-<?= $i ?>"><?= esc($k['kelompok_umur']) ?></h2>
            <div class="tabel-publik mt-3">
                <div class="tabel-publik-gulir">
                <table class="w-full text-left text-sm text-gray-700" data-tabel-rekor>
                    <caption class="sr-only">Rekor <?= esc($k['kelompok_umur']) ?></caption>
                    <thead class="kepala-tabel-publik">
                        <tr>
                            <th scope="col" class="px-2 py-3 sm:px-3">Nomor</th>
                            <th scope="col" class="px-2 py-3 sm:px-3">Prestasi</th>
                            <th scope="col" class="hidden px-2 py-3 sm:px-3 md:table-cell">Atlet</th>
                            <th scope="col" class="hidden px-2 py-3 sm:px-3 lg:table-cell">Seri</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($k['rekor'] as $r) : ?>
                            <tr class="border-t border-gray-100" data-rekor="<?= $r['id'] ?>">
                                <td class="px-2 py-3 sm:px-3">
                                    <span class="font-semibold text-gray-900"><?= esc($r['nomor']) ?></span>
                                    <?php if ($r['berat_alat'] !== '' || $r['cara'] !== '') : ?>
                                        <span class="block text-gray-500"><?= esc(implode(' · ', array_filter([$r['berat_alat'], $r['cara']]))) ?></span>
                                    <?php endif ?>
                                    <span class="block text-gray-600 md:hidden"><?= esc($r['atlet']) ?> · <?= esc($r['sekolah']) ?></span>
                                </td>
                                <td class="whitespace-nowrap px-2 py-3 font-bold text-gray-900 sm:px-3"><?= esc($r['teks']) ?></td>
                                <td class="hidden px-2 py-3 sm:px-3 md:table-cell">
                                    <span class="font-semibold text-gray-900"><?= esc($r['atlet']) ?></span>
                                    <span class="block text-gray-500"><?= esc($r['sekolah']) ?></span>
                                </td>
                                <td class="hidden whitespace-nowrap px-2 py-3 sm:px-3 lg:table-cell">
                                    <?= esc($r['seri']) ?>
                                    <?php if ($r['tanggal'] !== null) : ?><span class="block text-gray-500"><?= esc(tanggal_id((string) $r['tanggal'])) ?></span><?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
                </div>
            </div>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
