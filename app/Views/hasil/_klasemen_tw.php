<?php
/**
 * Tabel klasemen sekolah per kelompok umur (F11-02) untuk halaman publik (F9-03) dan panel
 * admin (F9-16, `admin` = tanda "belum terbit" pada piala dari nomor yang
 * belum diterbitkan). Rincian piala tiap sekolah bisa dibuka
 * (`<details>`); juara umum I–III diberi latar kuning dan `data-juara-umum`.
 *
 * Gambar G9-06 hanya bila berkasnya ada (F9-19): piala kecil di judul tiap
 * klasemen (`layar/piala.webp`) dan medali emas, perak, atau perunggu di
 * samping lencana juara umum (`layar/medali-*.webp`).
 *
 * Klasemen sementara (F17-10, K337): selama ada nomor yang belum selesai, atau
 * admin menahannya, tidak ada juara umum. Catatan `data-klasemen-sementara`
 * hanya di panel admin; web publik cukup judul "Klasemen sementara" dan
 * penjelasannya di Bantuan (F17-33, K359).
 *
 * Kolom poin hanya pada metode Poin, ditebalkan dan tampil di ponsel; metode
 * Medali cukup juara I, II, dan III tanpa kolom poin (F17-16, K342,
 * menggantikan "kolom poin selalu tampil" F9-11).
 *
 * Halaman publik ringkas (F15-32, K303 butir 3; bukan panel admin): tiap
 * bagian bertanda `data-klasemen-jenjang`, baris ber-`data-cari` (nama
 * sekolah huruf kecil) untuk kotak Cari sekolah, baris ke-11 dan seterusnya
 * bertanda `data-baris-lebih`, dan tombol "Lihat semua (<n> sekolah)"
 * (tersembunyi sampai `aset/js/hasil-publik.js` siap). Tanpa skrip semua
 * baris dan semua tabel tampil bersusun.
 *
 * @var array<string, array<string, mixed>> $klasemen `HasilLomba::klasemen()`
 * @var string                              $metode   `Klasemen::MEDALI` atau `Klasemen::POIN`
 * @var bool|null                           $admin
 */

use App\Libraries\Hasil\Klasemen;
use App\Libraries\Istilah;

$romawi     = [1 => 'I', 2 => 'II', 3 => 'III'];
$medali     = Klasemen::NAMA_MEDALI;
$piala      = gambar_opsional('layar/piala.webp', ['class' => 'size-8 shrink-0 object-contain', 'data-piala-klasemen' => true]);
$metodePoin = ($metode ?? Klasemen::MEDALI) === Klasemen::POIN;
$admin ??= false;
// Baris yang tampil sebelum "Lihat semua" di halaman publik (K303 butir 3).
$batasBaris = 10;
$kataSekolah = mb_strtolower(Istilah::web('sekolah'));
// Judul kolom, juara umum, dan nama KU/nomor memakai label web Pengaturan > Istilah (F15-13).
// Kolom I, II, III tetap selama label Emas, Perak, Perunggu paket Indonesia.
$kolomMedali = static fn (string $kunci, string $romawi): string => ($label = Istilah::atau($kunci, '')) === '' ? '<span class="sr-only">Juara </span>' . $romawi : esc($label);
?>
<?php foreach ($klasemen as $jenjang) : ?>
    <?php $lebih = ! $admin && count($jenjang['baris']) > $batasBaris; ?>
    <section class="<?= $admin ? 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-6' : '' ?>" aria-labelledby="klasemen-<?= esc($jenjang['kunci'], 'attr') ?>"<?= $admin ? '' : ' data-klasemen-jenjang="' . esc($jenjang['kunci'], 'attr') . '"' ?>>
        <h2 class="<?= $piala === '' ? '' : 'flex items-center gap-2 ' ?>text-xl font-extrabold text-primary-900" id="klasemen-<?= esc($jenjang['kunci'], 'attr') ?>"><?= $piala ?><?= esc(Istilah::kelompokUmur($jenjang['label'])) ?></h2>
        <?php if ($admin && ! empty($jenjang['sementara'])) : ?>
            <?php // Klasemen sementara tanpa juara umum (F17-10, K337); catatannya hanya di panel, web publik cukup judul halaman (F17-33, K359). ?>
            <p class="mt-2 flex items-start gap-2 rounded-xl border border-oranye-200 bg-oranye-50 px-3 py-2 text-sm text-oranye-900" data-klasemen-sementara="<?= (int) $jenjang['belum'] ?>"><?= ikon('hourglass', 'mt-0.5 size-4 shrink-0') ?><span><?= esc(Klasemen::teksSementara($jenjang)) ?></span></p>
        <?php endif ?>
        <div class="mt-4 <?= $admin ? 'relative overflow-x-auto rounded-xl border border-gray-200' : 'tabel-publik' ?>" data-tabel-klasemen>
            <div class="<?= $admin ? '' : 'tabel-publik-gulir' ?>">
            <table class="w-full text-left text-sm text-gray-700">
                <thead class="<?= $admin ? 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700' : 'kepala-tabel-publik' ?>">
                    <tr>
                        <th scope="col" class="w-px whitespace-nowrap px-2 py-3 text-center sm:px-3"><?= esc(Istilah::atau('peringkat', 'Per.')) ?></th>
                        <th scope="col" class="px-2 py-3 sm:px-3"><?= esc(Istilah::web('sekolah')) ?></th>
                        <th scope="col" class="w-14 whitespace-nowrap px-2 py-3 text-center sm:px-3"><?= $kolomMedali('emas', 'I') ?></th>
                        <th scope="col" class="w-14 whitespace-nowrap px-2 py-3 text-center sm:px-3"><?= $kolomMedali('perak', 'II') ?></th>
                        <th scope="col" class="w-14 whitespace-nowrap px-2 py-3 text-center sm:px-3"><?= $kolomMedali('perunggu', 'III') ?></th>
                        <th scope="col" class="hidden w-px whitespace-nowrap px-2 py-3 text-center sm:px-3 sm:table-cell">Jumlah</th>
                        <?php if ($metodePoin) : ?><th scope="col" class="w-px whitespace-nowrap px-2 py-3 text-center sm:px-3" data-kolom="poin"><?= esc(Istilah::web('poin')) ?></th><?php endif ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jenjang['baris'] as $i => $b) : ?>
                        <tr class="border-t border-gray-100 align-top <?= $b['juara_umum'] !== null ? 'bg-yellow-50' : 'bg-white' ?>"<?= $b['juara_umum'] !== null ? ' data-juara-umum="' . (int) $b['juara_umum'] . '"' : '' ?><?= $admin ? '' : ' data-baris-klasemen data-cari="' . esc(mb_strtolower((string) $b['sekolah']), 'attr') . '"' . ($i >= $batasBaris ? ' data-baris-lebih' : '') ?>>
                            <td class="px-2 py-3 text-center sm:px-3 font-bold text-gray-900"><?= $b['peringkat'] ?></td>
                            <td class="px-2 py-3 sm:px-3">
                                <span class="font-semibold break-words text-gray-900"><?= esc($b['sekolah']) ?></span>
                                <?php if ($b['juara_umum'] !== null) : ?>
                                    <?= gambar_opsional('layar/medali-' . $medali[$b['juara_umum']] . '.webp', ['class' => 'inline-block size-6 align-middle', 'data-medali-juara-umum' => (int) $b['juara_umum']]) ?>
                                    <?= komponen('lencana', ['label' => Istilah::web('juara_umum') . ' ' . $romawi[$b['juara_umum']], 'warna' => $medali[$b['juara_umum']] ?? 'kuning']) ?>
                                <?php endif ?>
                                <?php if ($b['piala'] === []) : ?>
                                    <span class="mt-1 block text-sm text-gray-600">Tanpa piala; poin dari peringkat 4–<?= Klasemen::PERINGKAT_POIN ?></span>
                                <?php else : ?>
                                    <details class="mt-1 text-gray-600">
                                        <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-semibold text-primary-700">Rincian <?= $b['jumlah'] ?> piala</summary>
                                        <ul class="mb-1 list-disc space-y-0.5 ps-5 text-sm">
                                            <?php foreach ($b['piala'] as $p) : ?>
                                                <li>Juara <?= $romawi[$p['peringkat']] ?> <?= esc(Istilah::kelompokUmur((string) $p['kelompok_umur']) . ' ' . Istilah::namaNomor((string) $p['nomor'])) ?> – <?= esc($p['nama']) ?><?php if ($admin && empty($p['terbit'])) : ?> <?= komponen('lencana', ['label' => 'belum terbit', 'warna' => 'abu']) ?><?php endif ?></li>
                                            <?php endforeach ?>
                                        </ul>
                                    </details>
                                <?php endif ?>
                            </td>
                            <td class="px-2 py-3 text-center sm:px-3 font-semibold"><?= $b['emas'] ?></td>
                            <td class="px-2 py-3 text-center sm:px-3 font-semibold"><?= $b['perak'] ?></td>
                            <td class="px-2 py-3 text-center sm:px-3 font-semibold"><?= $b['perunggu'] ?></td>
                            <td class="hidden px-2 py-3 text-center sm:px-3 font-bold sm:table-cell"><?= $b['jumlah'] ?></td>
                            <?php if ($metodePoin) : ?><td class="font-extrabold text-gray-900 px-2 py-3 text-center sm:px-3"><?= $b['poin'] ?></td><?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php if ($lebih) : ?>
            <?php // Tombol Lihat semua hanya dengan JavaScript; tanpa skrip semua baris sudah tampil. ?>
            <div class="mt-3" hidden data-alat-lihat-semua>
                <?= komponen('tombol', ['labelHtml' => '<span data-label-tombol>' . esc('Lihat semua (' . count($jenjang['baris']) . ' ' . $kataSekolah . ')') . '</span>', 'varian' => 'kedua', 'ikon' => 'chevrons-down', 'atribut' => ['aria-expanded' => 'false', 'data-lihat-semua' => count($jenjang['baris']), 'data-label-ringkas' => 'Tampilkan ' . $batasBaris . ' teratas']]) ?>
            </div>
        <?php endif ?>
    </section>
<?php endforeach ?>
