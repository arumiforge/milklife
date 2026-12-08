<?php
/**
 * Satu atlet di halaman Cek Jadwal (F16-03): kepala kartu (nama, BIB,
 * sekolah, KU, putra/putri), lalu acaranya urut hari, jam, dan kode.
 *
 * - Ponsel: tiap acara satu baris ringkas (hari dan jam di kiri; kode, nomor
 *   lomba, babak, heat dan lintasan, keadaan, dan tautan di kanan).
 * - Layar lebar (`md`): tabel `.tabel-publik` (F14-10).
 * - Heat dan lintasan hanya bila daftar heat sudah dikunci; selain itu
 *   "Heat belum dibagi". Komponen lapangan Trilomba merujuk ke halaman heat.
 * - Nomor beregu menulis nama regu dan tanda Cadangan.
 * - Label putra/putri, KU, babak, BIB, dan heat dari Pengaturan > Istilah (F15-13).
 *
 * @var array{id: int, nama: string, bib: string|null, sekolah: string, kelompok_umur: string, jenis_kelamin: string, acara: list<array<string, mixed>>} $atlet
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Istilah;

// ikon-sprite: clock circle-play circle-check list-ordered trophy map-pin users-round
$warnaStatus = ['belum' => 'abu', 'berlangsung' => 'oranye', 'selesai' => 'hijau'];
$ikonStatus  = ['belum' => 'clock', 'berlangsung' => 'circle-play', 'selesai' => 'circle-check'];
$heat        = Istilah::web('heat');
$idJudul     = 'atlet-' . $atlet['id'];
$kelamin     = $atlet['jenis_kelamin'] === 'P' ? Istilah::web('putri') : Istilah::web('putra');

// "Rabu, 9 Des" dari tanggal; `null` = belum dijadwalkan.
$hari = static function (?string $tanggal): string {
    if ($tanggal === null) {
        return 'Hari menyusul';
    }

    [$nama, $sisa] = array_pad(explode(', ', JadwalPertandingan::namaHari($tanggal), 2), 2, '');
    $bagian        = explode(' ', $sisa);

    return $nama . ', ' . ($bagian[0] ?? '') . ' ' . mb_substr($bagian[1] ?? '', 0, 3);
};

$judulAcara = static fn (array $a): string => $a['nomor'] . ($a['komponen'] === null ? '' : ' – ' . $a['komponen']);

$rincian = static fn (array $a): string => implode(' · ', array_filter([
    in_array($a['kategori'], ['putra', 'putri', 'mix'], true) ? Istilah::atau((string) $a['kategori'], (string) $a['jenis_kelamin']) : (string) $a['jenis_kelamin'],
    Istilah::kelompokUmur((string) $a['kelompok_umur']),
    Istilah::babak((string) $a['babak']),
]));

$regu = static fn (array $a): string => $a['regu'] === null ? '' : '<span class="inline-flex items-center gap-1 text-sm text-gray-700" data-regu>' . ikon('users-round', 'size-4 shrink-0')
    . 'Regu ' . esc($a['regu']['nama']) . ($a['regu']['cadangan'] ? ' · <span class="font-semibold" data-cadangan>Cadangan</span>' : '') . '</span>';

$tempat = static function (array $a) use ($heat): string {
    if ($a['tempat'] !== null) {
        return '<span class="font-bold text-primary-900" data-tempat>' . esc($a['tempat']) . '</span>';
    }

    if ($a['lapangan']) {
        return '<span class="text-gray-700" data-tempat-lapangan>Urutan tampil di halaman ' . esc(mb_strtolower($heat)) . '</span>';
    }

    return '<span class="text-gray-600" data-heat-belum>' . esc($heat) . ' belum dibagi</span>';
};

$tautan = static function (array $a) use ($heat, $judulAcara): string {
    $kelas = 'inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-primary-700 hover:bg-primary-100 hover:underline';
    $nama  = '<span class="sr-only"> ' . esc($judulAcara($a) . ' ' . Istilah::babak((string) $a['babak'])) . '</span>';
    $html  = '';

    if ($a['alamat_heat'] !== null) {
        $html .= '<a href="' . esc($a['alamat_heat'], 'attr') . '" class="' . $kelas . '" data-tautan-heat>' . ikon('list-ordered', 'size-4') . 'Daftar ' . esc(mb_strtolower($heat)) . $nama . '</a>';
    }

    if ($a['alamat_hasil'] !== null) {
        $html .= '<a href="' . esc($a['alamat_hasil'], 'attr') . '" class="' . $kelas . '" data-tautan-hasil>' . ikon('trophy', 'size-4') . 'Lihat hasil' . $nama . '</a>';
    }

    return $html;
};

$lencana = static fn (array $a): string => komponen('lencana', ['label' => JadwalPertandingan::STATUS[$a['status']], 'warna' => $warnaStatus[$a['status']], 'ikon' => $ikonStatus[$a['status']]]);
?>
<article class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="<?= $idJudul ?>" data-atlet="<?= $atlet['id'] ?>">
    <header class="flex flex-wrap items-start gap-x-4 gap-y-2 border-b border-gray-100 bg-primary-50 p-4 sm:px-5">
        <div class="min-w-0 flex-1">
            <h2 id="<?= $idJudul ?>" class="text-lg font-bold break-words text-primary-900 sm:text-xl" data-nama-atlet><?= esc($atlet['nama']) ?></h2>
            <p class="mt-0.5 text-sm break-words text-gray-700" data-sekolah><?= esc($atlet['sekolah']) ?></p>
            <p class="mt-0.5 text-sm text-gray-700"><?= esc(Istilah::kelompokUmur($atlet['kelompok_umur'])) ?> · <?= esc($kelamin) ?></p>
        </div>
        <?php if ($atlet['bib'] !== null) : ?>
            <p class="shrink-0 rounded-xl border border-primary-200 bg-white px-3 py-1 text-center leading-tight" data-bib>
                <span class="block text-xs font-semibold tracking-wide text-gray-600 uppercase"><?= esc(Istilah::web('bib')) ?></span>
                <span class="block text-xl font-extrabold text-primary-900 tabular-nums"><?= esc($atlet['bib']) ?></span>
            </p>
        <?php endif ?>
    </header>

    <?php if ($atlet['acara'] === []) : ?>
        <p class="p-4 text-sm text-gray-600 sm:px-5" data-acara-kosong>Jadwal acara atlet ini belum diumumkan.</p>
    <?php else : ?>
        <ol class="divide-y divide-gray-100 md:hidden" aria-label="Acara <?= esc($atlet['nama'], 'attr') ?>" data-daftar-acara>
            <?php foreach ($atlet['acara'] as $a) : ?>
                <li class="flex gap-3 p-4 <?= $a['status'] === 'berlangsung' ? 'bg-oranye-50' : '' ?>" data-acara="<?= esc($a['kunci'], 'attr') ?>" data-status="<?= $a['status'] ?>">
                    <div class="w-20 shrink-0 leading-tight">
                        <p class="text-xs font-semibold text-gray-600"><?= esc($hari($a['tanggal'])) ?></p>
                        <p class="text-lg font-extrabold text-oranye-700 tabular-nums"><?= $a['jam'] === null ? '<span class="text-sm font-semibold text-gray-600">Jam menyusul</span>' : esc(jam_id($a['jam'])) ?></p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <?php if ($a['kode'] !== null) : ?><p class="text-xs font-bold tracking-wide text-primary-700 uppercase" data-kode><?= esc(JadwalPertandingan::labelAcara($a['kode'])) ?></p><?php endif ?>
                        <p class="font-bold break-words text-gray-900"><?= esc($judulAcara($a)) ?></p>
                        <p class="text-sm text-gray-700"><?= esc($rincian($a)) ?></p>
                        <?= $regu($a) ?>
                        <p class="mt-1 text-sm"><?= $tempat($a) ?></p>
                        <?php if ($a['lokasi'] !== '') : ?><p class="mt-0.5 flex items-center gap-1 text-sm text-gray-600"><?= ikon('map-pin', 'size-4 shrink-0') ?><span class="break-words"><?= esc($a['lokasi']) ?></span></p><?php endif ?>
                        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">
                            <?= $lencana($a) ?>
                            <?= $tautan($a) ?>
                        </div>
                    </div>
                </li>
            <?php endforeach ?>
        </ol>

        <div class="tabel-publik hidden rounded-none border-0 shadow-none md:block">
            <div class="tabel-publik-gulir">
                <table class="w-full min-w-[56rem] table-fixed text-left text-sm text-gray-800" data-tabel-acara>
                    <caption class="sr-only">Jadwal <?= esc($atlet['nama']) ?></caption>
                    <thead class="kepala-tabel-publik">
                        <tr>
                            <th scope="col" class="w-32 px-4 py-3 font-bold">Hari</th>
                            <th scope="col" class="w-24 px-4 py-3 font-bold">Waktu</th>
                            <th scope="col" class="w-20 px-4 py-3 font-bold">Kode</th>
                            <th scope="col" class="px-4 py-3 font-bold">Nomor lomba</th>
                            <th scope="col" class="w-48 px-4 py-3 font-bold"><?= esc($heat) ?> dan <?= esc(mb_strtolower(Istilah::atau('lintasan', 'Lintasan'))) ?></th>
                            <th scope="col" class="w-36 px-4 py-3 font-bold">Status</th>
                            <th scope="col" class="w-40 px-4 py-3 font-bold"><span class="sr-only">Tautan</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($atlet['acara'] as $a) : ?>
                            <tr class="<?= $a['status'] === 'berlangsung' ? 'bg-oranye-50' : 'odd:bg-white even:bg-primary-50' ?>" data-acara="<?= esc($a['kunci'], 'attr') ?>" data-status="<?= $a['status'] ?>">
                                <td class="px-4 py-3 font-semibold whitespace-nowrap"><?= esc($hari($a['tanggal'])) ?></td>
                                <td class="px-4 py-3 text-base font-extrabold whitespace-nowrap text-oranye-700 tabular-nums"><?= $a['jam'] === null ? '<span class="text-sm font-semibold text-gray-600">Menyusul</span>' : esc(jam_id($a['jam'])) ?></td>
                                <td class="px-4 py-3 font-bold text-gray-900"><?= $a['kode'] ?? '–' ?></td>
                                <td class="px-4 py-3">
                                    <span class="block font-bold text-gray-900"><?= esc($judulAcara($a)) ?></span>
                                    <span class="block text-gray-700"><?= esc($rincian($a)) ?></span>
                                    <?= $regu($a) ?>
                                    <?php if ($a['lokasi'] !== '') : ?><span class="mt-0.5 flex items-center gap-1 text-xs text-gray-600"><?= ikon('map-pin', 'size-3.5 shrink-0') ?><?= esc($a['lokasi']) ?></span><?php endif ?>
                                </td>
                                <td class="px-4 py-3"><?= $tempat($a) ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?= $lencana($a) ?></td>
                                <td class="px-4 py-2"><div class="flex flex-wrap justify-end gap-1"><?= $tautan($a) ?></div></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif ?>
</article>
