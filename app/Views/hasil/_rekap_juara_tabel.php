<?php
/**
 * Tabel rekap juara satu kelompok (F17-47, K375): satu tabel per nomor lomba
 * (`data-rekap-nomor`) berkolom No, BIB, Nama, Sekolah, Prestasi, dan Juara.
 * Nomor beregu tanpa kolom BIB dan Nama: Sekolah sudah berisi nama sekolah
 * dan regunya (K381). Panel admin (`admin`) memberi tanda "belum terbit"; halaman
 * publik memakai gaya tabel publik bersama (`tabel-publik`, F14-10).
 *
 * @var list<array<string, mixed>> $nomor `RekapJuara::data()[…]['nomor']`
 * @var bool|null                  $admin
 */

use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\UnduhanRekapJuara;

$admin ??= false;
$kolom = UnduhanRekapJuara::kolom('web');
$sel   = 'px-2 py-2.5 sm:px-3';
?>
<?php foreach ($nomor as $n) : ?>
    <?php $regu = $n['baris'] !== [] && array_filter($n['baris'], static fn (array $b): bool => ! $b['beregu']) === []; ?>
    <div data-rekap-nomor="<?= (int) $n['id'] ?>">
        <h3 class="flex flex-wrap items-center gap-2 font-bold text-gray-900">
            <span><?= esc(UnduhanRekapJuara::judulNomor($n)) ?></span>
            <?php if ($admin && ! $n['terbit']) : ?><?= komponen('lencana', ['label' => 'belum terbit', 'warna' => 'abu']) ?><?php endif ?>
        </h3>
        <div class="mt-2 <?= $admin ? 'relative overflow-x-auto rounded-xl border border-gray-200' : 'tabel-publik' ?>">
            <div class="<?= $admin ? '' : 'tabel-publik-gulir' ?>">
            <table class="w-full text-left text-sm text-gray-700">
                <thead class="<?= $admin ? 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700' : 'kepala-tabel-publik' ?>">
                    <tr>
                        <th scope="col" class="w-px whitespace-nowrap text-center <?= $sel ?>"><?= esc($kolom['no']) ?></th>
                        <?php if (! $regu) : ?>
                            <th scope="col" class="w-px whitespace-nowrap <?= $sel ?>"><?= esc($kolom['bib']) ?></th>
                            <th scope="col" class="<?= $sel ?>"><?= esc($kolom['nama']) ?></th>
                        <?php endif ?>
                        <th scope="col" class="<?= $sel ?>"><?= esc($kolom['sekolah']) ?></th>
                        <th scope="col" class="w-px whitespace-nowrap <?= $sel ?>"><?= esc($kolom['prestasi']) ?></th>
                        <th scope="col" class="w-px whitespace-nowrap text-center <?= $sel ?>"><?= esc($kolom['juara']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($n['baris'] as $b) : ?>
                        <tr class="border-t border-gray-100 bg-white align-top" data-juara="<?= (int) $b['juara'] ?>">
                            <td class="text-center tabular-nums <?= $sel ?>"><?= (int) $b['no'] ?></td>
                            <?php if (! $regu) : ?>
                                <td class="whitespace-nowrap tabular-nums <?= $sel ?>" data-bib><?= esc($b['bib']) ?></td>
                                <td class="font-semibold break-words text-gray-900 <?= $sel ?>" data-nama><?= esc($b['nama']) ?></td>
                            <?php endif ?>
                            <td class="break-words <?= $regu ? 'font-semibold text-gray-900 ' : '' ?><?= $sel ?>" data-sekolah><?= esc($b['sekolah']) ?></td>
                            <td class="whitespace-nowrap tabular-nums <?= $sel ?>" data-prestasi><?= esc(RekapJuara::teksPrestasi($b)) ?></td>
                            <td class="text-center font-bold tabular-nums text-gray-900 <?= $sel ?>"><?= (int) $b['juara'] ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
<?php endforeach ?>
