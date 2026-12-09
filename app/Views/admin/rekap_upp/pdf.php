<?php
/**
 * Rekap juara UPP untuk mPDF (F15-17, K276), A4 atau F4 tegak
 * (`UnduhanRekapUpp::pdf()`): satu UPP, atau semua UPP satu hari dengan tiap
 * UPP mulai halaman baru dan nomor halaman mulai lagi.
 *
 * Lembar resmi mono (K290) seperti Buku Acara panitia Seri 2: Courier New,
 * hitam-putih. Kepala rata tengah di setiap halaman: nama acara, seri dan
 * tahun, "REKAP JUARA UPP", hari dan jam, lalu garis tebal. Kaki seperti
 * semua PDF hari lomba "n | N A M A  A C A R A" (F15-26), nomor per UPP. Judul kolom bergaris titik. Per nomor: "1. Lari 1000 m
 * Putri · KU 12 (Kode 101)" dan tanda "[Hasil belum lengkap]", lalu tabel
 * Juara, BIB, Nama, Sekolah, Prestasi (dengan kode bila ada, K298), [CR],
 * Paraf (CR tanpa judul hanya bila nomor itu punya rekor, F15-25, K297);
 * nomor beregu berisi sekolah +
 * regu lalu anggota (cadangan bertanda). Juara umum per KU di akhir bila ada.
 *
 * Istilah (F15-22, K273): judul nomor (putra/putri, KU), judul kolom BIB,
 * Sekolah, Prestasi, Poin, kode keterangan, CR, "JUARA UMUM", dan sebutan UPP
 * (K321) memakai
 * label laporan Pengaturan > Istilah.
 *
 * @var list<array<string, mixed>> $rekap `RekapUpp::rekap()`
 * @var list<string>               $acara `UnduhanRekapUpp::kepalaAcara()`
 */

use App\Libraries\HariLomba\BingkaiBuku;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\RekapUpp;
use App\Libraries\Hasil\Rekor;
use App\Libraries\Hasil\UnduhanRekapUpp;
use App\Libraries\Istilah;

$lebar = static fn (?int $mm): string => $mm === null ? '' : ' width="' . $mm . 'mm"';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: couriernew; font-size: <?= UnduhanRekapUpp::UKURAN_HURUF ?>pt; color: #000000; }
    .kepala { text-align: center; line-height: 1.25; }
    .tebal { font-weight: bold; }
    .isi-upp { margin: 0 0 2mm; }
    h2 { font-family: couriernew; font-size: 10.5pt; font-weight: bold; margin: 5mm 0 1.5mm; }
    h3 { font-family: couriernew; font-size: 10.5pt; font-weight: bold; margin: 3mm 0 1mm; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { border-bottom: 0.3mm dotted #000000; padding: 1.2mm 1.5mm; text-align: left; font-weight: bold; }
    table.data td { border-bottom: 0.15mm solid #000000; padding: 2.2mm 1.5mm; vertical-align: top; }
    table.data td.anggota { border-bottom: none; padding: 0.4mm 1.5mm; font-size: 9pt; }
    table.data tr.akhir td.anggota { border-bottom: 0.15mm solid #000000; padding-bottom: 1.6mm; }
    table.data td.paraf { border-left: 0.15mm solid #000000; }
    table.data tr.induk td { border-bottom: none; padding-bottom: 0.6mm; }
    table.data tr.induk td.paraf { border-bottom: 0.15mm solid #000000; }
    table.data .tengah { text-align: center; }
</style>
</head>
<body>
<?= BingkaiBuku::kaki() ?>

<?php foreach ($rekap as $ke => $r) : ?>
<htmlpageheader name="kepala<?= $ke ?>">
<div class="kepala" style="font-family: couriernew; font-size: <?= UnduhanRekapUpp::UKURAN_HURUF ?>pt; border-bottom: 0.6mm solid #000000; padding-bottom: 1.5mm;">
    <?php foreach ($acara as $baris) : ?><div class="tebal"><?= esc($baris) ?></div><?php endforeach ?>
    <div class="tebal" style="padding-top: 3mm;"><?= esc(RekapUpp::kepala('laporan')) ?></div>
    <div style="font-size: 9pt;"><?= esc($r['waktu']) ?> WIB</div>
</div>
</htmlpageheader>
<?php if ($ke === 0) : ?>
<sethtmlpageheader name="kepala0" value="on" show-this-page="1" />
<sethtmlpagefooter name="kaki" value="on" />
<?php else : ?>
<pagebreak odd-header-name="html_kepala<?= $ke ?>" odd-header-value="on" odd-footer-name="html_kaki" odd-footer-value="on" resetpagenum="1" />
<?php endif ?>

<?php if (trim((string) $r['butir']['isi']) !== '') : ?>
    <p class="isi-upp"><?= esc(Istilah::laporan('upp')) ?>: <?= esc($r['butir']['isi']) ?></p>
<?php endif ?>
<?php if ($r['nomor'] === [] && $r['juara_umum'] === null) : ?>
    <p><?= esc(Istilah::laporan('upp')) ?> ini belum berisi nomor lomba.</p>
<?php endif ?>

<?php foreach ($r['nomor'] as $n) : ?>
    <?php
    $kolom       = UnduhanRekapUpp::kolom($n['juara']);
    $adaRekor    = isset($kolom[UnduhanRekapUpp::KOLOM_REKOR]);
    $jumlahKolom = count($kolom);
    ?>
    <h2><?= $n['urut'] ?>. <?= esc($n['judul_laporan']) ?><?= $n['lengkap'] ? '' : '  [' . RekapUpp::BELUM_LENGKAP . ']' ?><?= $n['dilombakan'] ? '' : '  [' . esc($n['keterangan'] === '' ? 'Tidak dilombakan.' : $n['keterangan']) . ']' ?></h2>
    <table class="data" data-nomor="<?= (int) $n['nomor_id'] ?>">
        <thead>
            <tr>
                <?php foreach ($kolom as $teks => $mm) : ?>
                    <th<?= $lebar($mm) ?><?= in_array((string) $teks, ['Juara', 'BIB', 'Prestasi', UnduhanRekapUpp::KOLOM_REKOR], true) ? ' class="tengah"' : '' ?>><?= esc(UnduhanRekapUpp::judulKolom((string) $teks)) ?></th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
            <?php if ($n['juara'] === []) : ?>
                <tr><td colspan="<?= $jumlahKolom ?>">Belum ada juara.</td></tr>
            <?php endif ?>
            <?php foreach ($n['juara'] as $j) : ?>
                <?php $adaAnggota = $j['anggota'] !== [] ?>
                <tr<?= $adaAnggota ? ' class="induk"' : '' ?>>
                    <td class="tengah tebal"><?= (int) $j['peringkat'] ?></td>
                    <td class="tengah"><?= esc($j['bib']) ?></td>
                    <?php if ($n['beregu']) : ?>
                        <td colspan="2" class="tebal"><?= esc($j['nama']) ?></td>
                    <?php else : ?>
                        <td class="tebal"><?= esc($j['nama']) ?></td>
                        <td><?= esc($j['sekolah']) ?></td>
                    <?php endif ?>
                    <td class="tengah"><?= esc($j['prestasi_laporan']) ?></td>
                    <?php if ($adaRekor) : ?><td class="tengah tebal" data-rekor><?= $j['rekor'] ? esc(Istilah::kode(Rekor::TANDA, 'laporan')) : '' ?></td><?php endif ?>
                    <td class="paraf"<?= $adaAnggota ? ' rowspan="' . (count($j['anggota']) + 1) . '"' : '' ?>></td>
                </tr>
                <?php foreach ($j['anggota'] as $i => $a) : ?>
                    <tr<?= $i === count($j['anggota']) - 1 ? ' class="akhir"' : '' ?>>
                        <td class="anggota"></td>
                        <td class="anggota tengah"><?= esc($a['bib']) ?></td>
                        <td class="anggota" colspan="2">- <?= esc($a['nama']) ?><?= $a['cadangan'] ? ' (cadangan)' : '' ?></td>
                        <td class="anggota"></td>
                        <?php if ($adaRekor) : ?><td class="anggota"></td><?php endif ?>
                    </tr>
                <?php endforeach ?>
            <?php endforeach ?>
        </tbody>
    </table>
<?php endforeach ?>

<?php if ($r['juara_umum'] !== null) : ?>
    <?php $poin = $r['juara_umum']['metode'] === Klasemen::POIN; $kolomJu = UnduhanRekapUpp::kolomJuaraUmum($poin) ?>
    <h2><?= esc(mb_strtoupper(Istilah::laporan('juara_umum'))) ?></h2>
    <?php if ($r['juara_umum']['klasemen'] === []) : ?><p>Belum ada juara umum.</p><?php endif ?>
    <?php foreach ($r['juara_umum']['klasemen'] as $k) : ?>
        <h3><?= esc(Istilah::kelompokUmur((string) $k['label'], 'laporan')) ?></h3>
        <table class="data" data-juara-umum>
            <thead>
                <tr>
                    <?php foreach ($kolomJu as $teks => $mm) : ?>
                        <th<?= $lebar($mm) ?><?= $teks === 'Sekolah' || $teks === 'Paraf' ? '' : ' class="tengah"' ?>><?= esc(UnduhanRekapUpp::judulKolom($teks)) ?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($k['baris'] as $b) : ?>
                    <?php $isi = UnduhanRekapUpp::barisJuaraUmum($b, $poin); $akhir = count($isi) - 1 ?>
                    <tr>
                        <?php foreach ($isi as $i => $teks) : ?>
                            <td class="<?= $i === 0 ? 'tengah tebal' : ($i === 1 ? '' : ($i === $akhir ? 'paraf' : 'tengah')) ?>"><?= esc($teks) ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endforeach ?>
<?php endif ?>
<?php endforeach ?>
</body>
</html>
