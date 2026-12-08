<?php
/**
 * Bagan alur babak satu nomor (F9-08): Penyisihan seri 1…n → (Semifinal) →
 * Final, tiap babak dengan status, banyak yang lolos, dan peserta per seri
 * beserta tanda lolos Q (dipilih panitia, K196). Dipakai halaman publik `jadwal/<id babak>` dan halaman
 * admin Seri dan lintasan per nomor. Tailwind, tanpa JavaScript.
 *
 * Cara start (F15-11, K272): sebutan mengikuti `kolom` tiap babak, yaitu
 * Heat dan lintasan, Kelompok dan urutan (start bersama beberapa kelompok),
 * atau satu daftar urutan (start bersama satu kelompok, lapangan). Babak
 * berperingkat gabungan diberi catatan.
 *
 * Istilah (F15-13): nama babak, judul heat atau kelompok, lintasan, dan
 * tanda lolos Q memakai label web Pengaturan > Istilah.
 *
 * Publik ringkas (F15-33, K303 butir 5): tiap babak hanya nama, jadwal,
 * keadaan, dan jumlah heat dan atlet (`data-ringkas-bagan`); setelah hasil
 * terbit ditambah daftar yang lolos (`data-lolos-bagan`). Daftar nama lengkap
 * per heat hanya di panel admin, karena halaman publik sudah menulisnya di
 * atas bagan.
 *
 *     <?= view('seri/_bagan', ['bagan' => $bagan, 'jenisHasil' => 'waktu', 'publik' => true, 'aktif' => 12], ['saveData' => false]) ?>
 *
 * @var list<array<string, mixed>> $bagan      `SeriLintasan::bagan()`
 * @var string                     $jenisHasil jenis hasil nomor
 * @var bool                       $publik     tautan ke halaman publik (true) atau admin (false)
 * @var int|null                   $aktif      id babak yang sedang dibuka
 * @var bool|null                  $beregu     nomor beregu: jumlah ditulis "regu" (publik)
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Istilah;

// ikon-sprite: clock circle-play circle-check arrow-right arrow-down lock
$warnaStatus = ['belum' => 'abu', 'berlangsung' => 'oranye', 'selesai' => 'hijau'];
$ikonStatus  = ['belum' => 'clock', 'berlangsung' => 'circle-play', 'selesai' => 'circle-check'];
$aktif     ??= null;
$beregu    ??= false;
$jumlah      = count($bagan);
?>
<ol class="grid grid-cols-1 gap-3 lg:auto-cols-fr lg:grid-flow-col lg:grid-cols-none lg:gap-0" data-bagan>
    <?php foreach ($bagan as $i => $b) : ?>
        <?php
        $teksLolos = SeriLintasan::teksLolos($b['tanda'], $b['ke']);
        $alamat    = $publik ? ($b['dikunci'] ? site_url('jadwal/' . $b['id']) : null) : site_url('admin/seri/babak/' . $b['id']);
        $ini       = $aktif === $b['id'];
        $kolom     = $b['kolom'];
        $namaBabak = Istilah::babak($b['nama']);
        $sebutSeri = $kolom['seri'] === null ? '' : mb_strtolower(CaraStart::label($kolom['seri']));
        ?>
        <li class="flex min-w-0 flex-col lg:flex-row" data-bagan-babak="<?= $b['id'] ?>" data-status="<?= esc($b['status'], 'attr') ?>">
            <section class="min-w-0 flex-1 rounded-2xl border <?= $ini ? 'border-gray-200 bg-primary-50' : 'border-gray-200 bg-white' ?> p-4 shadow-lembut" aria-label="<?= esc($namaBabak, 'attr') ?>">
                <header class="flex flex-wrap items-start justify-between gap-2">
                    <h3 class="min-w-0 text-base font-bold break-words text-primary-900">
                        <?php if ($alamat !== null && ! $ini) : ?>
                            <a href="<?= esc($alamat, 'attr') ?>" class="underline hover:text-primary-700"><?= esc($namaBabak) ?></a>
                        <?php else : ?>
                            <?= esc($namaBabak) ?>
                        <?php endif ?>
                    </h3>
                    <?= komponen('lencana', ['label' => JadwalPertandingan::STATUS[$b['status']], 'warna' => $warnaStatus[$b['status']], 'ikon' => $ikonStatus[$b['status']]]) ?>
                </header>
                <p class="mt-1 text-sm text-gray-600">
                    <?= esc(JadwalPertandingan::awalanAcara($b['nomor_acara'] ?? null)) ?><?= $b['tanggal'] === null ? 'Jadwal menyusul' : esc(JadwalPertandingan::namaHari($b['tanggal']) . ($b['jam'] === null ? '' : ', ' . jam_id($b['jam']))) ?>
                    <?php if (! $publik && $b['jumlah_seri'] > 1 && $kolom['seri'] !== null) : ?> · <?= $b['jumlah_seri'] ?> <?= esc($sebutSeri) ?><?php endif ?>
                </p>
                <?php if ($b['peringkat_gabungan']) : ?>
                    <p class="mt-1 text-sm font-semibold text-oranye-800" data-peringkat-gabungan>Peringkat gabungan semua <?= esc($sebutSeri) ?> menurut waktu.</p>
                <?php endif ?>
                <?php if ($teksLolos !== '') : ?>
                    <p class="mt-1 text-sm font-semibold text-gray-800" data-aturan-lolos><?= esc($teksLolos) ?></p>
                <?php endif ?>

                <?php if ($b['seri'] === []) : ?>
                    <p class="mt-3 rounded-lg bg-gray-50 p-3 text-sm text-gray-600">
                        <?= $publik ? 'Daftar peserta diumumkan setelah panitia menyusunnya' . ($i > 0 ? ', biasanya setelah babak sebelumnya selesai.' : '.') : 'Belum ada peserta.' ?>
                    </p>
                <?php elseif ($publik) : ?>
                    <?php
                    // Ringkas (F15-33): jumlah heat dan atlet, lalu yang lolos setelah hasil terbit.
                    $jumlahAtlet = array_sum(array_map('count', $b['seri']));
                    $lolos       = [];

                    foreach ($b['seri'] as $peserta) {
                        foreach ($peserta as $p) {
                            if (isset($b['tanda'][$p['kunci']])) {
                                $lolos[] = $p + ['tanda' => $b['tanda'][$p['kunci']]];
                            }
                        }
                    }

                    $teksJumlah = ($kolom['seri'] === null ? CaraStart::judulSeri($b['cara_start'], $kolom, array_key_first($b['seri'])) : count($b['seri']) . ' ' . $sebutSeri)
                        . ' · ' . $jumlahAtlet . ' ' . ($beregu ? 'regu' : 'atlet');
                    ?>
                    <p class="mt-2 text-sm font-semibold text-primary-900" data-ringkas-bagan><?= esc($teksJumlah) ?></p>
                    <?php if ($lolos !== []) : ?>
                        <p class="mt-3 text-sm font-bold text-green-800">Lolos (<?= count($lolos) ?>)</p>
                        <ul class="mt-1 divide-y divide-gray-100 rounded-lg border border-gray-100" data-lolos-bagan>
                            <?php foreach ($lolos as $p) : ?>
                                <li class="flex items-center gap-2 bg-green-50 px-2 py-1.5 text-sm">
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold break-words text-gray-900"><?= esc($p['nama']) ?></span>
                                        <span class="block truncate text-gray-600"><?= esc($p['sekolah']) ?></span>
                                    </span>
                                    <?php if (($p['prestasi_teks'] ?? '') !== '') : ?><span class="shrink-0 font-semibold text-gray-700"><?= esc($p['prestasi_teks']) ?></span><?php endif ?>
                                    <span class="shrink-0 rounded-md bg-green-700 px-1.5 py-0.5 text-xs font-bold text-white" title="Lolos ke babak berikutnya" data-tanda-lolos="<?= $p['tanda'] ?>"><?= esc(Istilah::kode($p['tanda'])) ?></span>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                <?php else : ?>
                    <div class="mt-3 space-y-3">
                        <?php foreach ($b['seri'] as $nomorSeri => $peserta) : ?>
                            <div>
                                <p class="font-bold tracking-wide text-oranye-700 uppercase <?= $publik ? 'text-sm' : 'text-xs' ?>"><?= esc(CaraStart::judulSeri($b['cara_start'], $kolom, $nomorSeri)) ?></p>
                                <ul class="mt-1 divide-y divide-gray-100 rounded-lg border border-gray-100">
                                    <?php foreach ($peserta as $p) : ?>
                                        <?php $tanda = $b['tanda'][$p['kunci']] ?? null; ?>
                                        <li class="flex items-center gap-2 px-2 py-1.5 text-sm<?= $tanda !== null ? ' bg-green-50' : '' ?>" data-peserta-bagan="<?= esc($p['kunci'], 'attr') ?>">
                                            <span class="w-6 shrink-0 text-center font-bold text-primary-800" title="<?= esc(CaraStart::label($kolom['tempat']), 'attr') ?>"><?= $p['lintasan'] ?? '–' ?></span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block font-semibold break-words text-gray-900"><?= esc($p['nama']) ?></span>
                                                <span class="block truncate text-gray-600 <?= $publik ? 'text-sm' : 'text-xs' ?>"><?= esc($p['sekolah']) ?></span>
                                            </span>
                                            <?php if (($p['prestasi_teks'] ?? '') !== '') : ?><span class="shrink-0 font-semibold text-gray-700 <?= $publik ? 'text-sm' : 'text-xs' ?>"><?= esc($p['prestasi_teks']) ?></span><?php endif ?>
                                            <?php if ($tanda !== null) : ?><span class="shrink-0 rounded-md bg-green-700 px-1.5 py-0.5 text-xs font-bold text-white" title="Lolos ke babak berikutnya" data-tanda-lolos="<?= $tanda ?>"><?= esc(Istilah::kode($tanda)) ?></span><?php endif ?>
                                        </li>
                                    <?php endforeach ?>
                                </ul>
                            </div>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </section>
            <?php if ($i < $jumlah - 1) : ?>
                <span class="flex items-center justify-center py-1 text-gray-400 lg:px-2 lg:py-0" aria-hidden="true">
                    <?= ikon('arrow-down', 'size-5 lg:hidden') ?><?= ikon('arrow-right', 'hidden size-5 lg:block') ?>
                </span>
            <?php endif ?>
        </li>
    <?php endforeach ?>
</ol>
