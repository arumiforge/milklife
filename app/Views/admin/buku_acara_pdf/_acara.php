<?php
/**
 * Isi satu acara di Buku Acara dan lembar acara (F15-18, K277, K294); kepala
 * acara ada di kepala halaman (`_kepala.php`).
 *
 * - Belum dibagi: "Daftar start dicetak setelah pembagian." saja.
 * - Heat dan lintasan: "Heat 1 dari 2 · 18 atlet", kolom Lint., BIB, Nama
 *   atlet, Sekolah, Waktu (d) `________`, Peringkat `_____`.
 * - Start bersama dan lapangan: kolom Urut (kelompok bila lebih dari satu);
 *   lapangan dengan Jarak (m).
 * - Beregu: kotak per regu berisi No., BIB, Nama atlet, Keterangan
 *   (Cadangan). Kepala kotak nama sekolah saja; "– Regu A" hanya bila
 *   sekolah itu punya lebih dari satu regu di nomor itu (K108, F17-05).
 * - Penutup: "Peserta tambahan / susulan" dua baris kosong, "Catatan
 *   petugas", paraf juri, dan paraf wasit.
 *
 * Judul kolom Lint./Urut, BIB, Sekolah, dan Peringkat memakai label laporan
 * Pengaturan > Istilah (F15-22); "Lint." dan "Urut" tetap selama labelnya
 * paket Indonesia.
 *
 * @var array<string, mixed> $a     satu acara `BukuAcara::data()['acara']`
 * @var string               $belum "Daftar start dicetak setelah pembagian."
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Istilah;

$tempat  = CaraStart::singkat($a['tata'] === CaraStart::LINTASAN ? 'Lintasan' : 'Urutan', 'laporan');
$bib     = Istilah::laporan('bib');
$sekolah = Istilah::laporan('sekolah');
$per     = Istilah::laporan('peringkat');
$sebutan = $a['beregu'] ? 'regu' : 'atlet';
$isian   = '________';
$rank    = '_____';
$sel     = static fn (int $mm): string => ' width="' . $mm . 'mm"';
?>
<div data-acara="<?= esc($a['kunci'], 'attr') ?>" data-tata="<?= esc($a['tata'], 'attr') ?>">
<?php if (! $a['dibagi']) : ?>
    <p class="belum" data-belum-dibagi><?= esc($belum) ?></p>
<?php else : ?>
    <?php foreach ($a['seri'] as $s) : ?>
        <h3><?= esc(implode(' · ', array_filter([$s['judul'], count($s['peserta']) . ' ' . $sebutan]))) ?></h3>
        <?php if ($a['beregu']) : ?>
            <?php foreach ($s['peserta'] as $p) : ?>
                <table class="regu" data-regu>
                    <tr class="kepala-regu">
                        <td width="22mm" style="white-space: nowrap;"><?= esc($tempat) ?> <?= $p['tempat'] ?? '–' ?></td>
                        <td colspan="2"><?= esc($p['nama']) ?></td>
                        <td width="52mm" class="kanan"><?= esc($a['hasil']) ?> <?= $isian ?><br><?= esc($per) ?> <?= $rank ?></td>
                    </tr>
                    <tr class="judul-anggota"><td>No.</td><td width="18mm"><?= esc($bib) ?></td><td>Nama atlet</td><td>Keterangan</td></tr>
                    <?php foreach ($p['anggota'] as $i => $m) : ?>
                        <tr class="anggota">
                            <td><?= $i + 1 ?></td>
                            <td><?= esc($m['bib'] === '' ? '–' : $m['bib']) ?></td>
                            <td><?= esc($m['nama']) ?></td>
                            <td><?= $m['cadangan'] ? 'Cadangan' : '' ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($p['anggota'] === []) : ?>
                        <tr class="anggota"><td colspan="4">Anggota belum diisi.</td></tr>
                    <?php endif ?>
                </table>
            <?php endforeach ?>
        <?php else : ?>
            <table class="data" data-daftar-start>
                <thead>
                    <tr>
                        <th<?= $sel(12) ?> class="tengah"><?= esc($tempat) ?></th>
                        <th<?= $sel(14) ?> class="tengah"><?= esc($bib) ?></th>
                        <th>Nama atlet</th>
                        <th<?= $sel(52) ?>><?= esc($sekolah) ?></th>
                        <th<?= $sel(24) ?> class="tengah"><?= esc($a['hasil']) ?></th>
                        <th<?= $sel(20) ?> class="tengah"><?= esc($per) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($s['peserta'] as $p) : ?>
                        <tr>
                            <td class="tengah tebal"><?= $p['tempat'] ?? '–' ?></td>
                            <td class="tengah"><?= esc($p['bib'] === '' ? '–' : $p['bib']) ?></td>
                            <td class="tebal"><?= esc($p['nama']) ?></td>
                            <td><?= esc($p['sekolah']) ?></td>
                            <td class="isian"><?= $isian ?></td>
                            <td class="isian"><?= $rank ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        <?php endif ?>
    <?php endforeach ?>

    <div class="penutup" data-penutup-acara>
        <h3>Peserta tambahan / susulan</h3>
        <table class="data" data-susulan>
            <thead>
                <tr>
                    <th<?= $sel(12) ?> class="tengah"><?= esc($tempat) ?></th>
                    <th<?= $sel(14) ?> class="tengah"><?= esc($bib) ?></th>
                    <th><?= $a['beregu'] ? esc($sekolah) . ' / Regu' : 'Nama atlet' ?></th>
                    <th<?= $sel(52) ?>><?= $a['beregu'] ? 'Anggota' : esc($sekolah) ?></th>
                    <th<?= $sel(24) ?> class="tengah"><?= esc($a['hasil']) ?></th>
                    <th<?= $sel(20) ?> class="tengah"><?= esc($per) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php for ($i = 0; $i < 2; $i++) : ?>
                    <tr><td>&nbsp;</td><td></td><td></td><td></td><td class="isian"><?= $isian ?></td><td class="isian"><?= $rank ?></td></tr>
                <?php endfor ?>
            </tbody>
        </table>
    </div>
    <div class="penutup">
        <p data-catatan-petugas>Catatan petugas: ____________________________________________</p>
        <p>________________________________________________________________</p>
        <table class="paraf" data-paraf>
            <tr>
                <td width="50%">Paraf juri: ____________________</td>
                <td>Paraf wasit: ____________________</td>
            </tr>
        </table>
    </div>
<?php endif ?>
</div>
