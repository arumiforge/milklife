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
 * - Beregu: satu baris per regu, kolom Lint./Urut, Sekolah / Regu, hasil,
 *   Peringkat; tanpa anggota (F17-33, K359, mengganti K334 butir 2 untuk
 *   Buku Acara). Nama sekolah saja; "– Regu A" hanya bila sekolah itu punya
 *   lebih dari satu regu di nomor itu (K108, F17-05).
 * - Penutup: "Peserta tambahan / susulan" dua baris kosong, "Catatan
 *   petugas", paraf juri, dan paraf wasit, satu blok yang tidak dipotong
 *   halaman. Menu Buku Acara bisa menghilangkan masing-masing (F17-36, K362,
 *   `PilihanBukuAcara`).
 * - Bersambung (`$garis` diisi, penutup hilang semua): judul acara ditulis di
 *   isi, bukan di kepala halaman: garis `====`, "Acara 102  Tolak Peluru
 *   Putra · KU 12", "Final · 07.00 WIB", garis `====`, dengan penanda
 *   halaman. Judul itu satu blok dengan heat pertama supaya tidak tertinggal
 *   sendiri di bawah halaman.
 *
 * Tiap heat (judul dan tabelnya) satu blok `.utuh`: bila tidak muat di sisa
 * halaman, pindah utuh ke halaman berikutnya; tabel yang lebih panjang dari
 * satu halaman bersambung dengan judul kolom diulang.
 *
 * Judul kolom Lint./Urut, BIB, Sekolah, dan Peringkat memakai label laporan
 * Pengaturan > Istilah (F15-22); "Lint." dan "Urut" tetap selama labelnya
 * paket Indonesia.
 *
 * @var array<string, mixed>                       $a       satu acara `BukuAcara::data()['acara']`
 * @var string                                     $belum   "Daftar start dicetak setelah pembagian."
 * @var App\Libraries\HariLomba\PilihanBukuAcara $pilihan
 * @var string|null                                $garis   "====…" untuk acara bersambung, null = judul di kepala halaman
 */

use App\Libraries\HariLomba\BingkaiBuku;
use App\Libraries\HariLomba\BukuAcara;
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
// Judul acara bersambung (F17-36): dicetak sekali, di blok pertama.
$judul = $garis === null ? '' : '<div class="judul-sambung" data-judul-sambung>' . BingkaiBuku::tanda((string) $a['kunci'])
    . '<div class="garis">' . $garis . '</div><div class="tebal">' . esc(BukuAcara::judulAcara($a)) . '</div><div>' . esc(BukuAcara::babakAcara($a)) . '</div><div class="garis">' . $garis . '</div></div>';
?>
<div data-acara="<?= esc($a['kunci'], 'attr') ?>" data-tata="<?= esc($a['tata'], 'attr') ?>"<?= $garis === null ? '' : ' data-acara-sambung' ?>>
<?php if (! $a['dibagi']) : ?>
    <div class="utuh">
        <?= $judul ?>
        <p class="belum" data-belum-dibagi><?= esc($belum) ?></p>
    </div>
<?php else : ?>
    <?php foreach ($a['seri'] as $s) : ?>
        <?php // Judul heat dan tabelnya satu blok: pindah halaman utuh bila muat satu halaman. ?>
        <div class="utuh">
        <?= $judul ?>
        <?php $judul = '' ?>
        <h3><?= esc(implode(' · ', array_filter([$s['judul'], count($s['peserta']) . ' ' . $sebutan]))) ?></h3>
        <?php if ($a['beregu']) : ?>
            <?php // Beregu cukup nama regu, tanpa anggota (F17-33, K359). ?>
            <table class="data" data-daftar-start data-regu>
                <thead>
                    <tr>
                        <th<?= $sel(12) ?> class="tengah"><?= esc($tempat) ?></th>
                        <th><?= esc($sekolah) ?> / Regu</th>
                        <th<?= $sel(24) ?> class="tengah"><?= esc($a['hasil']) ?></th>
                        <th<?= $sel(20) ?> class="tengah"><?= esc($per) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($s['peserta'] as $p) : ?>
                        <tr>
                            <td class="tengah tebal"><?= $p['tempat'] ?? '–' ?></td>
                            <td class="tebal"><?= esc($p['nama']) ?></td>
                            <td class="isian"><?= $isian ?></td>
                            <td class="isian"><?= $rank ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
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
        </div>
    <?php endforeach ?>

    <?php // Penutup satu blok: susulan, catatan petugas, dan paraf tidak terpisah halaman. ?>
    <?php if ($pilihan->adaPenutup()) : ?>
    <div class="penutup" data-penutup-acara>
        <?php if (! $pilihan->tanpaSusulan) : ?>
        <h3>Peserta tambahan / susulan</h3>
        <table class="data" data-susulan>
            <thead>
                <tr>
                    <th<?= $sel(12) ?> class="tengah"><?= esc($tempat) ?></th>
                    <?php if ($a['beregu']) : ?>
                        <th><?= esc($sekolah) ?> / Regu</th>
                    <?php else : ?>
                        <th<?= $sel(14) ?> class="tengah"><?= esc($bib) ?></th>
                        <th>Nama atlet</th>
                        <th<?= $sel(52) ?>><?= esc($sekolah) ?></th>
                    <?php endif ?>
                    <th<?= $sel(24) ?> class="tengah"><?= esc($a['hasil']) ?></th>
                    <th<?= $sel(20) ?> class="tengah"><?= esc($per) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php for ($i = 0; $i < 2; $i++) : ?>
                    <tr><td>&nbsp;</td><?= $a['beregu'] ? '<td></td>' : '<td></td><td></td><td></td>' ?><td class="isian"><?= $isian ?></td><td class="isian"><?= $rank ?></td></tr>
                <?php endfor ?>
            </tbody>
        </table>
        <?php endif ?>
        <?php if (! $pilihan->tanpaCatatan) : ?>
        <p class="catatan-petugas" data-catatan-petugas>Catatan petugas: ____________________________________________</p>
        <p>________________________________________________________________</p>
        <?php endif ?>
        <?php if (! $pilihan->tanpaParaf) : ?>
        <table class="paraf" data-paraf>
            <tr>
                <td width="50%">Paraf juri: ____________________</td>
                <td>Paraf wasit: ____________________</td>
            </tr>
        </table>
        <?php endif ?>
    </div>
    <?php endif ?>
<?php endif ?>
</div>
