<?php
/**
 * Hasil satu babak di Buku Hasil (F15-15, K274, K294), gaya contoh Hasil
 * POPDA: "Hasil – Penyisihan – Rabu 09/12/26 – Kode 113", kalimat aturan
 * lolos bila ada Q/q, lalu isinya menurut `tata`:
 *
 * - `lintasan` dan `bersama`: tabel per heat atau kelompok (PL urut isian
 *   juri, angin per heat bila diisi, Q/q), lalu peringkat gabungan; satu
 *   heat = satu tabel. Angin selalu di atas tabelnya, sebaris dengan judul
 *   heat atau sendiri bila hanya satu heat (gaya Hy-Tek, K295). Regu hanya sekolah + regu di tabel heat, anggota di
 *   tabel gabungan.
 * - `lapangan`: satu daftar, lalu seri percobaan 1–n (sampai 10, K376)
 *   dengan angin per lompatan bila diisi.
 * - `tinggi`: satu daftar, lalu tabel Lompat Tinggi (K377): kolom tiap
 *   ketinggian (judul cm) berisi tanda O/X, lalu terbaik dan peringkat;
 *   ketinggian yang tidak muat (`$perBaris`) bersambung di tabel berikutnya.
 *   Kolom Tanding ulang (K400) sebelum peringkat bila ada baris yang terisi.
 * - `multi` (Trilomba): Trilomba utuh satu tabel sebaris per atlet
 *   (`satu_tabel`, F17-21, K346: prestasi dan poin tiap komponen, total);
 *   selain itu, dan unduhan nomor biasa, tabel tiap komponen dengan poin,
 *   lalu rekap juara (total poin, rincian prestasi dan poin per komponen).
 *
 * Pindah halaman: tiap tabel satu blok dengan judulnya (heat, gabungan,
 * komponen, seri percobaan, ketinggian); blok pertama juga membawa judul
 * babak dan `$awal` (garis dan judul nomor di babak pertama). Blok sampai
 * `BukuHasil::BARIS_UTUH` baris cetak berkelas `utuh` (tidak dipotong
 * halaman bila muat satu halaman); blok lebih panjang bersambung dengan
 * judul kolom diulang.
 *
 * @var array<string, mixed> $b        satu babak `BukuHasil::data()['event'][…]['babak']`
 * @var int                  $perBaris ketinggian per baris tabel Lompat Tinggi
 * @var string|null          $awal     HTML sebelum judul babak (garis dan judul nomor, Buku Hasil)
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Istilah;

$peringkat = Istilah::laporan('peringkat');
$lebarPl   = BukuHasil::lebarKolom($peringkat, 10);
$tahun     = Istilah::laporan('tahun_lahir');

$tabel = static fn (array $baris, array $opsi = []): string => view('hasil/buku_hasil_pdf/_tabel', $opsi + [
    'baris' => $baris, 'beregu' => $b['beregu'], 'prestasi' => $b['prestasi'], 'tanda' => false, 'anggota' => true, 'rincian' => false,
], ['saveData' => false, 'debug' => false]);
$adaTanda = static fn (array $baris): bool => array_filter(array_column($baris, 'tanda')) !== [];
$angin    = static fn (string $a): string => $a === '' ? '' : Istilah::laporan('angin') . ': ' . $a;

// Judul babak, kalimat aturan lolos, dan catatan pemeriksaan Buku Lomba (F17-32, K358):
// belum terbit, prestasi atau peringkat belum lengkap.
$kepala = '<div class="judul-babak tebal">' . esc($b['judul']) . '</div>'
    . ($b['aturan'] === '' ? '' : '<div class="aturan" data-aturan-lolos>' . esc($b['aturan']) . '</div>')
    . (($b['catatan'] ?? '') === '' ? '' : '<div class="aturan" data-catatan-babak>Catatan: ' . esc($b['catatan']) . '</div>');
$awal ??= '';
$ke   = 0;
// Buka blok satu tabel dengan judulnya; blok pertama membawa $awal dan judul babak.
$blok = static function (int $baris) use (&$ke, $awal, $kepala): string {
    $html = '<div' . ($baris <= BukuHasil::BARIS_UTUH ? ' class="utuh"' : '') . '>' . ($ke === 0 ? $awal . $kepala : '');
    $ke++;

    return $html;
};
?>
<div data-babak="<?= $b['id'] ?>" data-tata="<?= esc($b['tata'], 'attr') ?>">

<?php if ($b['tata'] === CaraStart::LINTASAN || $b['tata'] === CaraStart::BERSAMA) : ?>
    <?php if ($b['heat'] !== []) : ?>
        <?php foreach ($b['heat'] as $h) : ?>
            <?= $blok(BukuHasil::barisCetak($h['baris'])) ?>
            <h4 data-heat><?= esc($h['judul']) ?><?= $h['angin'] === '' ? '' : '&nbsp;&nbsp; ' . esc($angin($h['angin'])) ?></h4>
            <?= $tabel($h['baris'], ['tanda' => $adaTanda($h['baris']), 'anggota' => false]) ?>
            </div>
        <?php endforeach ?>
        <?= $blok(BukuHasil::barisCetak($b['baris'], true)) ?>
        <?php if ($b['gabungan'] !== '') : ?><h4 class="gabungan" data-gabungan><?= esc($b['gabungan']) ?></h4><?php endif ?>
        <?= $tabel($b['baris'], ['tanda' => $adaTanda($b['baris'])]) ?>
        </div>
    <?php else : ?>
        <?php // Unduhan gabungan saja (F17-18): tanpa tabel per heat, judul gabungan tetap. ?>
        <?= $blok(BukuHasil::barisCetak($b['baris'], true)) ?>
        <?php if ($b['gabungan'] !== '') : ?><h4 class="gabungan" data-gabungan><?= esc($b['gabungan']) ?></h4><?php endif ?>
        <?php if ($b['angin'] !== '') : ?><h4 data-angin><?= esc($angin($b['angin'])) ?></h4><?php endif ?>
        <?= $tabel($b['baris'], ['tanda' => $adaTanda($b['baris'])]) ?>
        </div>
    <?php endif ?>

<?php elseif ($b['tata'] === 'multi' && $b['satu_tabel']) : ?>
    <?php // Trilomba utuh: satu tabel sebaris per atlet (F17-21, K346); nama dan sekolah sering dua baris. ?>
    <?= $blok(2 * BukuHasil::barisCetak($b['baris'])) ?>
    <?= view('hasil/buku_hasil_pdf/_tabel_trilomba', ['b' => $b], ['saveData' => false, 'debug' => false]) ?>
    </div>

<?php elseif ($b['tata'] === 'multi') : ?>
    <?php foreach ($b['komponen'] as $i => $k) : ?>
        <?= $blok(BukuHasil::barisCetak($k['baris'])) ?>
        <h4 data-komponen>#<?= $i + 1 ?> <?= esc($k['nama']) ?><?= $k['kode'] === null ? '' : ' – Kode ' . $k['kode'] ?></h4>
        <table class="hasil" data-tabel-komponen>
            <thead>
                <tr>
                    <th width="14mm"><?= esc(Istilah::laporan('bib')) ?></th>
                    <th width="46mm" class="lentur">Nama atlet</th>
                    <th width="<?= BukuHasil::lebarKolom($tahun, 9) ?>mm"><?= esc($tahun) ?></th>
                    <th class="lentur"><?= esc(Istilah::laporan('sekolah')) ?></th>
                    <th width="<?= BukuHasil::lebarKolom($k['label'], 18) ?>mm"><?= esc($k['label']) ?></th>
                    <th width="<?= BukuHasil::lebarKolom(Istilah::laporan('poin'), 16) ?>mm"><?= esc(Istilah::laporan('poin')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($k['baris'] as $r) : ?>
                    <tr>
                        <td><?= esc($r['bib']) ?></td>
                        <td class="lentur"><?= esc($r['nama']) ?></td>
                        <td><?= esc($r['yr']) ?></td>
                        <td class="lentur"><?= esc($r['sekolah']) ?></td>
                        <td><?= esc($r['nilai']) ?></td>
                        <td><?= $r['poin'] ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        </div>
    <?php endforeach ?>
    <?= $blok(BukuHasil::barisCetak($b['baris'], true, true)) ?>
    <h4 class="gabungan" data-rekap-multi>Hasil juara</h4>
    <?= $tabel($b['baris'], ['rincian' => true]) ?>
    </div>

<?php else : ?>
    <?= $blok(BukuHasil::barisCetak($b['baris'], true)) ?>
    <?= $tabel($b['baris']) ?>
    </div>
    <?php if ($b['percobaan'] > 0) : ?>
        <?php // Percobaan berangin per lompatan dua baris cetak. ?>
        <?php $berangin = array_filter($b['baris'], static fn (array $r): bool => array_filter((array) ($r['angin'] ?? []), static fn ($a): bool => (string) $a !== '') !== []) !== []; ?>
        <?= $blok(BukuHasil::barisCetak($b['baris']) * ($berangin ? 2 : 1)) ?>
        <h4 data-seri-percobaan>Seri percobaan</h4>
        <table class="hasil" data-tabel-percobaan>
            <thead>
                <tr>
                    <th width="<?= $lebarPl ?>mm"><?= esc($peringkat) ?></th>
                    <th class="lentur">Nama atlet</th>
                    <?php // Lebih dari 6 percobaan (sampai 10, K376): kolom menyempit supaya muat A4 tegak. ?>
                    <?php for ($i = 1; $i <= $b['percobaan']; $i++) : ?><th width="<?= $b['percobaan'] > 6 ? 13 : 16 ?>mm" class="coba"><?= $i ?></th><?php endfor ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($b['baris'] as $r) : ?>
                    <tr<?= $r['juara'] ? ' class="juara"' : '' ?>>
                        <td><?= $r['pl'] ?? '--' ?></td>
                        <td class="lentur"><?= esc($r['nama']) ?></td>
                        <?php for ($i = 0; $i < $b['percobaan']; $i++) : ?>
                            <td class="coba"><?= esc($r['percobaan'][$i] ?? '') ?><?php if (($r['angin'][$i] ?? '') !== '') : ?><br><span class="kecil" data-angin-lompatan><?= esc($r['angin'][$i]) ?></span><?php endif ?></td>
                        <?php endfor ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        </div>
    <?php endif ?>
    <?php if ($b['ketinggian'] !== []) : ?>
        <?php
        // Tabel Lompat Tinggi (K377): satu kolom per ketinggian (judul = cm) berisi tanda O/X,
        // lalu terbaik dan peringkat di potongan terakhir; ketinggian yang tidak muat sebaris pindah ke tabel berikutnya.
        $potongan = array_chunk($b['ketinggian'], $perBaris);
        $akhir    = count($potongan) - 1;
        // Tanding ulang (K400): kolom hanya bila ada yang terisi.
        $adaUlang = array_filter(array_column($b['baris'], 'ulang'), static fn ($u): bool => $u !== '') !== [];
        ?>
        <?php foreach ($potongan as $p => $tinggi) : ?>
            <?= $blok(BukuHasil::barisCetak($b['baris'])) ?>
            <h4 data-ketinggian>Ketinggian (cm)<?= $akhir > 0 ? ' ' . ($p + 1) . '/' . ($akhir + 1) : '' ?></h4>
            <table class="hasil" data-tabel-ketinggian>
                <thead>
                    <tr>
                        <th class="lentur">Nama atlet</th>
                        <?php foreach ($tinggi as $cm) : ?><th width="13mm" class="coba"><?= $cm ?></th><?php endforeach ?>
                        <?php if ($p === $akhir) : ?>
                            <th width="<?= BukuHasil::lebarKolom($b['prestasi'], 18) ?>mm" data-kolom-terbaik><?= esc($b['prestasi']) ?></th>
                            <?php if ($adaUlang) : ?><th width="18mm" data-kolom-tanding-ulang>Tanding ulang</th><?php endif ?>
                            <th width="<?= $lebarPl ?>mm"><?= esc($peringkat) ?></th>
                        <?php endif ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($b['baris'] as $r) : ?>
                        <tr<?= $r['juara'] ? ' class="juara"' : '' ?>>
                            <td class="lentur"><?= esc($r['nama']) ?></td>
                            <?php foreach ($tinggi as $cm) : ?><td class="coba"><?= esc($r['tinggi'][$cm] ?? '') ?></td><?php endforeach ?>
                            <?php if ($p === $akhir) : ?>
                                <td><?= esc($r['prestasi']) ?></td>
                                <?php if ($adaUlang) : ?><td><?= $r['ulang'] === '' ? '' : esc($r['ulang']) ?></td><?php endif ?>
                                <td><?= $r['pl'] ?? '--' ?></td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            </div>
        <?php endforeach ?>
    <?php endif ?>
<?php endif ?>
<?php if ($ke === 0) : ?><?= $awal . $kepala ?><?php endif ?>
</div>
