<?php
/**
 * Hasil satu babak di Buku Hasil (F15-15, K274, K294), gaya contoh Hasil
 * POPDA: "Hasil – Penyisihan – Rabu 09/12/26 – Kode 113", kalimat aturan
 * lolos bila ada Q/q, lalu isinya menurut `tata`:
 *
 * - `lintasan` dan `bersama`: tabel per heat atau kelompok (PL urut isian
 *   juri, angin per heat bila diisi, Q/q), lalu peringkat gabungan; satu
 *   heat = satu tabel. Regu hanya sekolah + regu di tabel heat, anggota di
 *   tabel gabungan.
 * - `lapangan`: satu daftar, lalu seri percobaan 1–6 dengan angin per
 *   lompatan bila diisi.
 * - `tinggi`: satu daftar, lalu tabel ketinggian (cm) dengan tanda O/X/P.
 * - `multi` (Trilomba): tabel tiap komponen dengan poin, lalu rekap juara
 *   (total poin, rincian prestasi dan poin per komponen).
 *
 * @var array<string, mixed> $b        satu babak `BukuHasil::data()['event'][…]['babak']`
 * @var int                  $perBaris ketinggian per baris tabel Lompat Tinggi
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Istilah;

$tabel = static fn (array $baris, array $opsi = []): string => view('hasil/buku_hasil_pdf/_tabel', $opsi + [
    'baris' => $baris, 'beregu' => $b['beregu'], 'prestasi' => $b['prestasi'], 'tanda' => false, 'anggota' => true, 'rincian' => false,
], ['saveData' => false, 'debug' => false]);
$adaTanda = static fn (array $baris): bool => array_filter(array_column($baris, 'tanda')) !== [];
$angin    = static fn (string $a): string => $a === '' ? '' : Istilah::laporan('angin') . ': ' . $a;
?>
<div data-babak="<?= $b['id'] ?>" data-tata="<?= esc($b['tata'], 'attr') ?>">
<div class="judul-babak tebal"><?= esc($b['judul']) ?></div>
<?php if ($b['aturan'] !== '') : ?><div class="aturan" data-aturan-lolos><?= esc($b['aturan']) ?></div><?php endif ?>

<?php if ($b['tata'] === CaraStart::LINTASAN || $b['tata'] === CaraStart::BERSAMA) : ?>
    <?php if ($b['heat'] !== []) : ?>
        <?php foreach ($b['heat'] as $h) : ?>
            <h4 data-heat><?= esc($h['judul']) ?><?= $h['angin'] === '' ? '' : '&nbsp;&nbsp; ' . esc($angin($h['angin'])) ?></h4>
            <?= $tabel($h['baris'], ['tanda' => $adaTanda($h['baris']), 'anggota' => false]) ?>
        <?php endforeach ?>
        <h4 class="gabungan" data-gabungan><?= esc($b['gabungan']) ?></h4>
        <?= $tabel($b['baris'], ['tanda' => $adaTanda($b['baris'])]) ?>
    <?php else : ?>
        <?= $tabel($b['baris'], ['tanda' => $adaTanda($b['baris'])]) ?>
        <?php if ($b['angin'] !== '') : ?><div class="angin" data-angin><?= esc($angin($b['angin'])) ?></div><?php endif ?>
    <?php endif ?>

<?php elseif ($b['tata'] === 'multi') : ?>
    <?php foreach ($b['komponen'] as $i => $k) : ?>
        <h4 data-komponen>#<?= $i + 1 ?> <?= esc($k['nama']) ?><?= $k['kode'] === null ? '' : ' – Kode ' . $k['kode'] ?></h4>
        <table class="hasil" data-tabel-komponen>
            <thead>
                <tr>
                    <th width="14mm"><?= esc(Istilah::laporan('bib')) ?></th>
                    <th width="46mm">Nama atlet</th>
                    <th width="13mm"><?= esc(Istilah::laporan('tahun_lahir')) ?></th>
                    <th><?= esc(Istilah::laporan('sekolah')) ?></th>
                    <th width="24mm" class="kanan"><?= esc($k['label']) ?></th>
                    <th width="18mm" class="kanan"><?= esc(Istilah::laporan('poin')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($k['baris'] as $r) : ?>
                    <tr>
                        <td><?= esc($r['bib']) ?></td>
                        <td><?= esc($r['nama']) ?></td>
                        <td><?= esc($r['yr']) ?></td>
                        <td><?= esc($r['sekolah']) ?></td>
                        <td class="kanan"><?= esc($r['nilai']) ?></td>
                        <td class="kanan"><?= $r['poin'] ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endforeach ?>
    <h4 class="gabungan" data-rekap-multi>Hasil juara</h4>
    <?= $tabel($b['baris'], ['rincian' => true]) ?>

<?php else : ?>
    <?= $tabel($b['baris']) ?>
    <?php if ($b['percobaan'] > 0) : ?>
        <h4 data-seri-percobaan>Seri percobaan</h4>
        <table class="hasil" data-tabel-percobaan>
            <thead>
                <tr>
                    <th width="21mm"><?= esc(Istilah::laporan('peringkat')) ?></th>
                    <th>Nama atlet</th>
                    <?php for ($i = 1; $i <= $b['percobaan']; $i++) : ?><th width="16mm" class="coba"><?= $i ?></th><?php endfor ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($b['baris'] as $r) : ?>
                    <tr<?= $r['juara'] ? ' class="juara"' : '' ?>>
                        <td><?= $r['pl'] ?? '--' ?></td>
                        <td><?= esc($r['nama']) ?></td>
                        <?php for ($i = 0; $i < $b['percobaan']; $i++) : ?>
                            <td class="coba"><?= esc($r['percobaan'][$i] ?? '') ?><?php if (($r['angin'][$i] ?? '') !== '') : ?><br><span class="kecil" data-angin-lompatan><?= esc($r['angin'][$i]) ?></span><?php endif ?></td>
                        <?php endfor ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
    <?php if ($b['ketinggian'] !== []) : ?>
        <?php foreach (array_chunk($b['ketinggian'], $perBaris) as $tinggi) : ?>
            <h4 data-ketinggian>Ketinggian (cm)</h4>
            <table class="hasil" data-tabel-ketinggian>
                <thead>
                    <tr>
                        <th width="21mm"><?= esc(Istilah::laporan('peringkat')) ?></th>
                        <th>Nama atlet</th>
                        <?php foreach ($tinggi as $cm) : ?><th width="13mm" class="coba"><?= $cm ?></th><?php endforeach ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($b['baris'] as $r) : ?>
                        <tr<?= $r['juara'] ? ' class="juara"' : '' ?>>
                            <td><?= $r['pl'] ?? '--' ?></td>
                            <td><?= esc($r['nama']) ?></td>
                            <?php foreach ($tinggi as $cm) : ?><td class="coba"><?= esc($r['tinggi'][$cm] ?? '') ?></td><?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        <?php endforeach ?>
    <?php endif ?>
<?php endif ?>
</div>
