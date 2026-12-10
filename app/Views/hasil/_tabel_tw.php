<?php
/**
 * Tabel hasil satu babak (hanya baca) untuk halaman publik (F9-03) dan
 * halaman nomor admin (F9-16). Juara I–III babak Final diberi latar kuning dan
 * `data-juara`. Di layar sempit kolom sekolah pindah ke bawah nama.
 *
 * Hasil apa adanya (F12-02, K197): urut peringkat isian juri (`hasilBabak()`),
 * dengan seri, lintasan, dan urutan tiba isian di bawah nama.
 *
 * @var array<string, mixed> $nomor `HasilLomba::nomor()`
 * @var array<string, mixed> $babak satu butir `HasilLomba::semuaBabak()`
 * @var bool|null            $admin dipakai halaman admin (tidak mengubah isi sejak K197); kepala
 *                                 tabel tetap abu-abu di panel, gradasi merek di halaman publik (K247)
 *
 * Judul kolom, kode keterangan, tanda CR, dan sebutan heat/lintasan memakai
 * label web Pengaturan > Istilah (F15-13, K273); "Per." tetap selama label
 * Peringkat paket Indonesia. Di halaman publik tabel memakai
 * bingkai dan kepala bersama `.tabel-publik` (F14-10).
 *
 * Tanda hasil (F15-25, K297, K298): sel prestasi berisi prestasi (dan "poin"
 * multi-lomba) lalu kode DNS/DNF/DQ/NM/r bila ada (`Peringkat::prestasiKode()`).
 * CR di kolom sendiri tanpa judul di kanan prestasi, hanya bila babak itu
 * punya rekor.
 *
 * Trilomba utuh (F17-21, K346): kolom prestasi dan poin tiap komponen
 * sebaris, lalu Total poin; di layar sempit tabel digeser ke samping.
 * Multi-lomba satu komponen tetap menulis rinciannya di bawah prestasi.
 *
 * Cara start (F15-11, K272): tempat di bawah nama "Heat 2 · Lint. 4" untuk
 * Heat dan lintasan, "Kelompok 2 · Urut 5" untuk start bersama beberapa
 * kelompok, "Urut 3" untuk start bersama satu daftar dan lapangan. Babak
 * berperingkat gabungan (Final beberapa heat) diberi catatan di atas tabel.
 *
 * Lompat Tinggi (F17-49, K377): tanda O/X tiap ketinggian sebaris di bawah
 * nama, "1,10 O · 1,15 XO · 1,20 XXX"; prestasi = ketinggian terbaik.
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\LompatTinggi;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Hasil\Rekor;
use App\Libraries\Istilah;

$admin ??= false;

$beregu   = $nomor['jenis'] === 'beregu';
$tinggi   = LompatTinggi::adalah($nomor);
$tampil   = CaraStart::tampilHasil($nomor, $babak);
$lapangan = static fn (array $h): string => implode(' · ', array_filter([
    CaraStart::teksTempat($tampil['kolom'], $h),
    ($h['urutan_tiba'] ?? null) === null ? '' : 'Tiba ' . $h['urutan_tiba'],
]));
$adaRekor = array_filter($babak['hasil'], static fn (array $h): bool => ! empty($h['rekor'])) !== [];
$komponen = HasilLomba::hanyaFinal($nomor) ? array_values((array) $nomor['komponen']) : [];
$kolom    = ($beregu ? 3 : 5) + ($adaRekor ? 1 : 0) + 2 * count($komponen);
$sel      = 'whitespace-nowrap px-2 py-3 sm:px-3';
?>
<?php if ($tampil['gabungan']) : ?>
    <p class="mb-2 text-sm font-semibold text-oranye-800" data-peringkat-gabungan>Peringkat gabungan <?= $tampil['jumlah_seri'] ?> <?= $tampil['sebutan'] ?> menurut waktu.</p>
<?php endif ?>
<div class="<?= $admin ? 'relative overflow-x-auto rounded-xl border border-gray-200' : 'tabel-publik' ?>" data-tabel-hasil>
    <div class="<?= $admin ? '' : 'tabel-publik-gulir' ?>">
    <table class="w-full text-left text-sm text-gray-700">
        <caption class="sr-only">Hasil <?= esc(Istilah::babak($babak['nama'])) ?></caption>
        <thead class="<?= $admin ? 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700' : 'kepala-tabel-publik' ?>">
            <tr>
                <th scope="col" class="w-px whitespace-nowrap px-2 py-3 sm:px-3 text-center"><?= esc(Istilah::atau('peringkat', 'Per.')) ?></th>
                <?php if (! $beregu) : ?><th scope="col" class="hidden w-px whitespace-nowrap px-2 py-3 sm:px-3 sm:table-cell"><?= esc(Istilah::web('bib')) ?></th><?php endif ?>
                <th scope="col" class="px-2 py-3 sm:px-3"><?= $beregu ? 'Regu' : 'Nama' ?></th>
                <?php if (! $beregu) : ?><th scope="col" class="hidden px-2 py-3 sm:px-3 md:table-cell"><?= esc(Istilah::web('sekolah')) ?></th><?php endif ?>
                <?php foreach ($komponen as $k) : ?>
                    <th scope="col" class="<?= $sel ?>" data-kolom-komponen><?= esc($k['nama']) ?></th>
                    <th scope="col" class="<?= $sel ?>"><?= esc(Istilah::web('poin')) ?><span class="sr-only"> <?= esc($k['nama']) ?></span></th>
                <?php endforeach ?>
                <th scope="col" class="w-px whitespace-nowrap px-2 py-3 sm:px-3"><?= $komponen === [] ? esc(Istilah::web('prestasi')) : 'Total ' . esc(mb_strtolower(Istilah::web('poin'))) ?></th>
                <?php if ($adaRekor) : ?><th scope="col" class="px-1 py-3 sm:px-2" data-kolom-rekor><span class="sr-only"><?= Rekor::ARTI_TANDA ?></span></th><?php endif ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($babak['hasil'] as $h) : ?>
                <?php $juara = $babak['final'] && $h['peringkat'] !== null && $h['peringkat'] <= 3; ?>
                <tr class="border-t border-gray-100 <?= $juara ? 'bg-yellow-50' : 'bg-white' ?>"<?= $juara ? ' data-juara="' . (int) $h['peringkat'] . '"' : '' ?>>
                    <td class="px-2 py-3 sm:px-3 text-center font-bold text-gray-900"><?= $h['peringkat'] ?? '–' ?></td>
                    <?php if (! $beregu) : ?><td class="hidden whitespace-nowrap px-2 py-3 sm:px-3 font-semibold sm:table-cell"><?= esc((string) $h['nomor_dada']) ?></td><?php endif ?>
                    <td class="px-2 py-3 sm:px-3">
                        <span class="font-semibold text-gray-900"><?= esc($h['nama']) ?></span>
                        <?php if (! $beregu) : ?><span class="block text-gray-500 md:hidden"><span class="sm:hidden"><?= esc(Istilah::web('bib')) ?> <?= esc((string) $h['nomor_dada']) ?> · </span><?= esc($h['sekolah']) ?></span><?php endif ?>
                        <?php if ($lapangan($h) !== '') : ?><span class="block text-gray-500 <?= $admin ? 'text-xs' : 'text-sm' ?>" data-lapangan><?= esc($lapangan($h)) ?></span><?php endif ?>
                        <?php if ($tinggi && is_array($h['ketinggian'] ?? null) && $h['ketinggian'] !== []) : ?>
                            <?php // Lompat Tinggi (F17-49, K377): tanda O/X tiap ketinggian, ringkas sebaris. ?>
                            <span class="block text-gray-500 tabular-nums <?= $admin ? 'text-xs' : 'text-sm' ?>" data-ketinggian><span class="sr-only">Ketinggian: </span><?= esc(LompatTinggi::ringkasan($h['ketinggian'])) ?></span>
                        <?php endif ?>
                    </td>
                    <?php if (! $beregu) : ?><td class="hidden px-2 py-3 sm:px-3 md:table-cell"><?= esc($h['sekolah']) ?></td><?php endif ?>
                    <?php foreach (array_keys($komponen) as $i) : ?>
                        <?php $r = $h['rincian'][$i] ?? ['prestasi' => '', 'poin' => 0]; ?>
                        <td class="<?= $sel ?>" data-komponen-nilai><?= $r['prestasi'] === '' ? '–' : esc($r['prestasi']) ?></td>
                        <td class="<?= $sel ?>" data-komponen-poin><?= (int) $r['poin'] ?></td>
                    <?php endforeach ?>
                    <td class="whitespace-nowrap px-2 py-3 sm:px-3 font-semibold text-gray-900">
                        <span data-prestasi><?= esc(Peringkat::prestasiKode($h['prestasi_teks'] . ($h['prestasi_teks'] !== '' && ($h['rincian'] ?? []) !== [] ? ' poin' : ''), $h['keterangan'], $h['pasal'] ?? null)) ?></span>
                        <?php if ($komponen === [] && ($h['rincian'] ?? []) !== []) : ?>
                            <?php // Poin multi-lomba (F9-10): prestasi dan poin tiap komponen. ?>
                            <ul class="mt-1 whitespace-normal font-normal text-gray-500 <?= $admin ? 'text-xs' : 'text-sm' ?>" data-rincian-poin>
                                <?php foreach ($h['rincian'] as $r) : ?>
                                    <li><?= esc($r['nama']) ?> <?= $r['prestasi'] === '' ? '– (0)' : esc($r['prestasi']) . ' (' . $r['poin'] . ')' ?></li>
                                <?php endforeach ?>
                            </ul>
                        <?php endif ?>
                    </td>
                    <?php if ($adaRekor) : ?><td class="px-1 py-3 sm:px-2"><?= ! empty($h['rekor']) ? '<abbr title="' . Rekor::ARTI_TANDA . '" class="no-underline" data-rekor>' . komponen('lencana', ['label' => Istilah::kode(Rekor::TANDA), 'warna' => 'merah']) . '</abbr>' : '' ?></td><?php endif ?>
                </tr>
            <?php endforeach ?>
            <?php if ($babak['hasil'] === []) : ?>
                <tr><td colspan="<?= $kolom ?>" class="px-3 py-6 text-center text-gray-500">Belum ada peserta.</td></tr>
            <?php endif ?>
        </tbody>
    </table>
    </div>
</div>
