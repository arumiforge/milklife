<?php
/**
 * Daftar peserta per nomor lomba untuk mPDF (F8-03), A4 atau F4 tegak, satu
 * nomor per halaman (`App\Libraries\HariLomba\DaftarPesertaPdf`). Gaya mono
 * resmi (F15-26, K298): tiap halaman berkepala rata tengah "DAFTAR PESERTA"
 * dan nama nomornya, kaki seperti Buku Hasil, judul kolom bergaris titik,
 * tanpa garis sel dan warna. Kolom: No, BIB (K248; judulnya label laporan
 * `Istilah`, F15-12), nama, sekolah, (peran untuk beregu), hadir, dan kolom
 * isian Catatan juri bergaris titik. BIB dan Peran yang kosong di semua baris
 * tidak ditampilkan. Nomor beregu ditulis per regu, inti dulu lalu cadangan.
 * Judul Sekolah, nama nomor (putra/putri), dan KU juga memakai label laporan
 * Istilah (F15-22).
 *
 * @var list<array<string, mixed>> $semua hasil `DaftarPeserta::susun()`
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(9.5) ?>
<style>
    table.data td { padding-top: 1.6mm; padding-bottom: 1.6mm; }
    table.data td.regu { font-weight: bold; padding-top: 3mm; }
</style>
</head>
<body>
<?php if ($semua === []) : ?>
    <?= PdfHariLomba::kepala('DAFTAR PESERTA') ?>
    <p class="kosong">Belum ada nomor lomba.</p>
<?php endif ?>
<?php foreach ($semua as $ke => $daftar) : ?>
    <?php
    $beregu  = $daftar['jenis'] === 'beregu';
    $jumlah  = $beregu ? count($daftar['regu']) . ' regu' : count($daftar['peserta']) . ' atlet';
    $peserta = $beregu ? array_merge([], ...array_column($daftar['regu'], 'anggota')) : $daftar['peserta'];
    $kolom   = PdfHariLomba::kolomTerisi([
        'no'         => ['No', '9mm'],
        'nomor_dada' => [Istilah::laporan('bib'), '16mm'],
        'nama'       => ['Nama', ''],
        'sekolah'    => [Istilah::laporan('sekolah'), ''],
        'peran'      => ['Peran', '20mm'],
        'hadir'      => ['Hadir', '13mm'],
        'catatan'    => ['Catatan juri', $beregu ? '32mm' : '40mm'],
    ], $peserta, null, ['no', 'nama', 'hadir', 'catatan']);

    if (! $beregu) {
        unset($kolom['peran']);
    }
    ?>
    <?= PdfHariLomba::kepala('DAFTAR PESERTA', Istilah::namaNomor($daftar['nama'], '', 'laporan') . ' – ' . Istilah::kelompokUmur($daftar['kelompok_umur'], 'laporan'), $ke) ?>
    <p class="keterangan"><?= esc($jumlah) ?> dari pendaftaran Lunas. Tanda <span class="simbol">&#10003;</span> berarti sudah ditandai Ikut saat daftar ulang; atlet Tidak ikut tidak dicantumkan.</p>
    <table class="data">
        <thead>
            <tr>
                <?php foreach ($kolom as [$teks, $mm]) : ?>
                    <th<?= $mm === '' ? '' : ' width="' . $mm . '"' ?>><?= esc($teks) ?></th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($beregu ? $daftar['regu'] : [['nama' => null, 'anggota' => $daftar['peserta']]] as $regu) : ?>
                <?php if ($regu['nama'] !== null) : ?>
                    <tr><td class="regu" colspan="<?= count($kolom) ?>"><?= esc($regu['nama']) ?></td></tr>
                <?php endif ?>
                <?php foreach ($regu['anggota'] as $i => $p) : ?>
                    <tr>
                        <?php foreach (array_keys($kolom) as $k) : ?>
                            <?php if ($k === 'no') : ?><td><?= $i + 1 ?></td>
                            <?php elseif ($k === 'hadir') : ?><td class="tengah"><span class="simbol"><?= $p['hadir'] ? '&#10003;' : '&#9744;' ?></span></td>
                            <?php elseif ($k === 'catatan') : ?><td class="isian"></td>
                            <?php else : ?><td<?= $k === 'nomor_dada' ? ' class="tebal"' : '' ?>><?= esc((string) ($p[$k] ?? '')) ?></td>
                            <?php endif ?>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            <?php endforeach ?>
            <?php if ($daftar['peserta'] === [] && $daftar['regu'] === []) : ?>
                <tr><td colspan="<?= count($kolom) ?>" class="kosong">Belum ada peserta dari pendaftaran Lunas.</td></tr>
            <?php endif ?>
        </tbody>
    </table>
<?php endforeach ?>
</body>
</html>
