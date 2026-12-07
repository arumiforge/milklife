<?php
/**
 * Hasil satu nomor lomba untuk mPDF (F8-04), A4 atau F4 tegak, semua babak
 * berurutan dengan Final paling akhir (`App\Libraries\Hasil\UnduhanHasil`).
 * Kepala kiri "HASIL LOMBA" dan nama nomornya, kanan logo; kaki nama acara dan
 * "hal : 1/2" (F14-04, K241).
 *
 * Cara start (F15-11, K272): kolom Heat dan Lint. hanya untuk Heat dan
 * lintasan, Kelompok (bila lebih dari satu) dan Urut untuk start bersama,
 * Urut untuk lapangan. Babak berperingkat gabungan diberi catatan.
 *
 * Judul kolom, nama nomor, nama babak, kode keterangan, dan tanda CR memakai
 * label laporan Pengaturan > Istilah (F15-13, K273); "Per." dan "Lint."
 * tetap selama labelnya paket Indonesia. Lebar kolom sempit mengikuti
 * panjang labelnya supaya judul tidak turun baris.
 *
 * CR di kolom sendiri tanpa judul di kanan prestasi, hanya di babak yang
 * punya rekor; kode DNS/DNF/DQ/NM/r di kolom Ket. (F15-25, K297).
 *
 * @var array<string, mixed>       $nomor     `HasilLomba::nomor()`
 * @var list<array<string, mixed>> $babak     `HasilLomba::semuaBabak()`
 * @var bool                       $logo      logo persegi ada (`var:logo`)
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Hasil\Rekor;
use App\Libraries\Istilah;

$nomor  = Istilah::nomor($nomor, 'laporan');
// Lebar kolom (mm) yang memuat judulnya: DejaVu Sans 9 pt tebal kira-kira 2 mm per huruf.
$lebar  = static fn (string $judul, int $minimal): int => max($minimal, (int) ceil(mb_strlen($judul) * 2 + 3));
$judul  = [
    'peringkat' => Istilah::atau('peringkat', 'Per.', 'laporan'),
    'bib'       => Istilah::laporan('bib'),
    'sekolah'   => Istilah::laporan('sekolah'),
    'prestasi'  => Istilah::laporan('prestasi'),
    'ket'       => Istilah::laporan('keterangan'),
];
$beregu = $nomor['jenis'] === 'beregu';
// Rekor kejuaraan (F11-06): legenda CR hanya bila ada hasil yang membuat rekor.
$adaRekor = false;

foreach ($babak as $b) {
    $adaRekor = $adaRekor || in_array(true, array_column($b['hasil'], 'rekor'), true);
}
// Hasil lapangan apa adanya (F12-02, K197): seri, lintasan, dan urutan tiba isian juri.
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 9pt; color: #1b2433; }
    h2 { font-size: 11pt; color: #021F7B; margin: 5mm 0 1.5mm; }
    .keterangan { color: #5B6475; margin-bottom: 2mm; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 1.5mm; }
    table.data td { border: 0.2mm solid #B9C3D3; padding: 1.8mm 1.5mm; vertical-align: top; }
    tr.juara td { background: #FFF4E5; }
    .tengah { text-align: center; }
    .tebal { font-weight: bold; }
    .anggota { color: #5B6475; font-size: 8pt; }
    .kosong { color: #5B6475; text-align: center; padding: 6mm 0; }
    .gabungan { color: #9A3412; font-weight: bold; margin-bottom: 1.5mm; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala('HASIL LOMBA', $nomor['nama'] . ' – ' . $nomor['kelompok_umur'], $logo) ?>
<div class="keterangan">Jenis hasil: <?= esc(JenisHasil::LABEL[$nomor['jenis_hasil']]) ?>. <?= esc(Peringkat::legenda($nomor['jenis_hasil'], 'laporan')) ?><?= ! empty($nomor['waktu_tangan']) ? ' ' . esc(App\Libraries\Hasil\Prestasi::TANDA_TANGAN) : '' ?><?= $adaRekor ? ' ' . esc(Istilah::kode(Rekor::TANDA, 'laporan')) . ' = ' . Rekor::ARTI_TANDA . '.' : '' ?></div>
<?php if ($babak === []) : ?>
    <div class="kosong">Belum ada babak.</div>
<?php endif ?>
<?php foreach ($babak as $b) : ?>
    <?php
    $tampil     = CaraStart::tampilHasil($nomor, $b, 'laporan');
    $adaSeri    = $tampil['kolom']['seri'] !== null;
    $rekorBabak = in_array(true, array_map(static fn (array $h): bool => ! empty($h['rekor']), $b['hasil']), true);
    $kolom      = ($beregu ? 6 : 8) + ($adaSeri ? 1 : 0) + ($rekorBabak ? 1 : 0);
    ?>
    <h2><?= esc(JadwalPertandingan::awalanAcara($b['nomor_acara'] ?? null)) ?><?= esc(Istilah::babak($b['nama'], 'laporan')) ?><?= $b['final'] ? ' (' . esc(Istilah::laporan('final')) . ')' : '' ?></h2>
    <?php if ($tampil['gabungan']) : ?>
        <div class="gabungan">Peringkat gabungan <?= $tampil['jumlah_seri'] ?> <?= $tampil['sebutan'] ?> menurut waktu.</div>
    <?php endif ?>
    <table class="data">
        <thead>
            <tr>
                <th width="<?= $lebar($judul['peringkat'], 10) ?>mm"><?= esc($judul['peringkat']) ?></th>
                <?php if ($adaSeri) : ?><?php $seri = CaraStart::label($tampil['kolom']['seri'], 'laporan') ?><th width="<?= $lebar($seri, $tampil['kolom']['seri'] === 'Heat' ? 10 : 16) ?>mm"><?= esc($seri) ?></th><?php endif ?>
                <?php $tempat = CaraStart::singkat($tampil['kolom']['tempat'], 'laporan') ?><th width="<?= $lebar($tempat, 10) ?>mm"><?= esc($tempat) ?></th>
                <th width="10mm">Tiba</th>
                <?php if (! $beregu) : ?><th width="<?= $lebar($judul['bib'], 17) ?>mm"><?= esc($judul['bib']) ?></th><?php endif ?>
                <th><?= $beregu ? 'Regu' : 'Nama' ?></th>
                <?php if (! $beregu) : ?><th><?= esc($judul['sekolah']) ?></th><?php endif ?>
                <th width="<?= $nomor['jenis_hasil'] === JenisHasil::MULTI ? '38mm' : '24mm' ?>"><?= esc($judul['prestasi']) ?></th>
                <?php if ($rekorBabak) : ?><th width="<?= $lebar(Istilah::kode(Rekor::TANDA, 'laporan'), 9) ?>mm"></th><?php endif ?>
                <th width="<?= $lebar($judul['ket'], 22) ?>mm"><?= esc($judul['ket']) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($b['hasil'] as $h) : ?>
                <tr<?= $b['final'] && $h['peringkat'] !== null && $h['peringkat'] <= 3 ? ' class="juara"' : '' ?>>
                    <td class="tengah tebal"><?= $h['peringkat'] ?? '' ?></td>
                    <?php if ($adaSeri) : ?><td class="tengah"><?= $h['seri'] ?? '' ?></td><?php endif ?>
                    <td class="tengah"><?= $h['lintasan'] ?? '' ?></td>
                    <td class="tengah"><?= $h['urutan_tiba'] ?? '' ?></td>
                    <?php if (! $beregu) : ?><td class="tebal"><?= esc((string) $h['nomor_dada']) ?></td><?php endif ?>
                    <td>
                        <?= esc($h['nama']) ?>
                        <?php if ($beregu && $h['anggota'] !== []) : ?><div class="anggota"><?= esc(implode(', ', $h['anggota'])) ?></div><?php endif ?>
                    </td>
                    <?php if (! $beregu) : ?><td><?= esc($h['sekolah']) ?></td><?php endif ?>
                    <td>
                        <?= esc($h['prestasi_teks']) ?>
                        <?php foreach ($h['rincian'] ?? [] as $r) : ?><div class="anggota"><?= esc($r['nama']) ?> <?= $r['prestasi'] === '' ? '– (0)' : esc($r['prestasi']) . ' (' . $r['poin'] . ')' ?></div><?php endforeach ?>
                    </td>
                    <?php if ($rekorBabak) : ?><td class="tebal" data-rekor><?= ! empty($h['rekor']) ? esc(Istilah::kode(Rekor::TANDA, 'laporan')) : '' ?></td><?php endif ?>
                    <td><?= esc(Peringkat::teks($h['keterangan'], $h['pasal'] ?? null, 'laporan')) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if ($b['hasil'] === []) : ?>
                <tr><td colspan="<?= $kolom ?>" class="kosong">Belum ada peserta.</td></tr>
            <?php endif ?>
        </tbody>
    </table>
<?php endforeach ?>
</body>
</html>
