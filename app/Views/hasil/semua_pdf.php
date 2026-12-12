<?php
/**
 * Semua hasil satu babak urut prestasi terbaik semua heat untuk mPDF
 * (F17-07, K336, `App\Libraries\Hasil\SemuaHasilBabak::pdf()`), gaya mono
 * resmi seperti daftar heat (`seri/pdf`): kepala "SEMUA HASIL" dan judul
 * acara, satu tabel peringkat gabungan, heat asal, lintasan, peringkat di
 * heat, BIB, nama, sekolah, prestasi, dan tanda lolos Q/q dengan kalimat
 * aturan lolos bila ada (F17-60, K409).
 *
 * @var array<string, mixed> $data  `SemuaHasilBabak::data()`
 * @var string               $judul `SemuaHasilBabak::judul()`
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Istilah;

$lap    = static fn (string $kunci): string => Istilah::laporan($kunci);
$kolom  = $data['kolom'];
$sebut  = $kolom['seri'] === null ? null : CaraStart::label($kolom['seri'], 'laporan');
$beregu = $data['beregu'];
$tampil = [
    'pg'         => [$lap('peringkat'), '12mm'],
    'nomor_dada' => [$lap('bib'), '15mm'],
    'nama'       => [$beregu ? 'Regu' : 'Nama', $beregu ? '' : '52mm'],
    'sekolah'    => [$lap('sekolah'), ''],
    'seri'       => [(string) $sebut, '12mm'],
    'lintasan'   => [CaraStart::singkat($kolom['tempat'], 'laporan'), '12mm'],
    'pl_heat'    => [$lap('peringkat') . ' ' . mb_strtolower((string) $sebut), '16mm'],
    'prestasi'   => [$lap('prestasi'), '24mm'],
];
if ($sebut === null) {
    unset($tampil['seri'], $tampil['pl_heat']);
}
if ($beregu) {
    unset($tampil['nomor_dada']);
}
// Tanda lolos (F17-60, K409); kosong bila babak tanpa tanda atau sakelar dokumen mati.
if ($data['lolos'] !== []) {
    $tampil['lolos'] = ['', '8mm'];
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(9.5) ?>
<style>
    table.data td.info { padding: 0.5mm 0 1.5mm; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala('SEMUA HASIL', $judul) ?>

<?php if ($data['baris'] === []) : ?>
    <p class="kosong">Babak ini belum punya peserta.</p>
<?php else : ?>
    <table class="data">
        <tbody>
            <tr><td class="info" colspan="<?= count($tampil) ?>">
                Urut <?= $data['nomor']['jenis_hasil'] === 'waktu' ? 'waktu tercepat' : 'prestasi terbaik' ?><?= $sebut === null ? '' : ' dari semua ' . esc(mb_strtolower($sebut)) . ' (' . $data['jumlah_seri'] . ')' ?>, bukan peringkat di <?= esc(mb_strtolower((string) ($sebut ?? $lap('heat')))) ?> masing-masing.
            </td></tr>
            <tr>
                <?php foreach ($tampil as [$teks, $mm]) : ?>
                    <th<?= $mm === '' ? '' : ' width="' . $mm . '"' ?>><?= esc($teks) ?></th>
                <?php endforeach ?>
            </tr>
            <?php foreach ($data['baris'] as $b) : ?>
                <tr>
                    <?php foreach (array_keys($tampil) as $k) : ?>
                        <?php if ($k === 'nama') : ?>
                            <?php $anggota = HasilLomba::teksAnggota($b); ?>
                            <td><?= esc($b['nama']) ?><?php if ($anggota !== '') : ?><br><span class="kecil"><?= esc($anggota) ?></span><?php endif ?></td>
                        <?php elseif ($k === 'prestasi') : ?>
                            <td><?= esc(Peringkat::prestasiKode($b['prestasi_teks'], $b['keterangan'], $b['pasal'] ?? null, 'laporan')) ?></td>
                        <?php elseif ($k === 'lolos') : ?>
                            <td class="tebal"><?= esc($data['lolos'][(string) $b['kunci']] ?? '') ?></td>
                        <?php else : ?>
                            <td<?= $k === 'pg' || $k === 'nomor_dada' ? ' class="tebal"' : '' ?>><?= esc((string) ($b[$k] ?? '')) ?></td>
                        <?php endif ?>
                    <?php endforeach ?>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <?php if ($data['aturan_lolos'] !== '') : ?>
        <p class="kecil" data-aturan-lolos><?= esc($data['aturan_lolos']) ?></p>
    <?php endif ?>
<?php endif ?>
</body>
</html>
