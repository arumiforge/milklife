<?php
/**
 * Isi PDF laporan akhir panitia (F15-02), diubah mPDF oleh
 * `App\Libraries\Panel\LaporanAkhirPdf`. CSS ditulis di sini karena mPDF
 * tidak memuat berkas tema; warnanya sama dengan rekap PDF dan grafik
 * Analitik. Grafik berupa SVG di `var:grafik_<kunci>` (`GrafikSvg`).
 *
 * @var array<string, mixed> $laporan   `RingkasanSeri::laporan()`
 * @var list<string>         $grafik    nama gambar grafik yang ada, `grafik_<kunci>`
 * @var string               $namaAcara nama acara berhuruf besar
 * @var string               $seriTahun 'Seri 2 Tahun 2026'
 * @var bool                 $logo      logo persegi ada (`var:logo`)
 */

$r       = $laporan['ringkas'];
$angka   = static fn (int $n): string => number_format($n, 0, ',', '.');
$romawi  = [1 => 'I', 2 => 'II', 3 => 'III'];
$adaGbr  = static fn (string $kunci): bool => in_array('grafik_' . $kunci, $grafik, true);
$sel     = static function (array $kolom, mixed $nilai): string {
    if ($nilai === null || $nilai === '') {
        return '<td></td>';
    }

    return match ($kolom['jenis']) {
        'rupiah' => '<td class="angka">' . esc(rupiah((int) $nilai)) . '</td>',
        'angka'  => '<td class="angka">' . number_format((int) $nilai, 0, ',', '.') . '</td>',
        default  => '<td>' . esc((string) $nilai) . '</td>',
    };
};
$tabel = static function (array $t, array $buang = []) use ($sel): string {
    $kolom = array_diff_key($t['kolom'], array_flip($buang));

    if ($t['baris'] === []) {
        return '<div class="kosong">Belum ada data.</div>';
    }

    $html = '<table class="data"><thead><tr>';

    foreach ($kolom as $k) {
        $html .= '<th' . ($k['jenis'] === 'teks' ? '' : ' class="angka"') . '>' . esc($k['judul']) . '</th>';
    }

    $html .= '</tr></thead><tbody>';

    foreach ($t['baris'] as $b) {
        $html .= '<tr>';

        foreach ($kolom as $kunci => $k) {
            $html .= $sel($k, $b[$kunci] ?? null);
        }

        $html .= '</tr>';
    }

    if (($t['jumlah'] ?? null) !== null) {
        $html .= '<tr class="jumlah">';

        foreach ($kolom as $kunci => $k) {
            $html .= $sel($k, $t['jumlah'][$kunci] ?? null);
        }

        $html .= '</tr>';
    }

    return $html . '</tbody></table>';
};
$gbr = static fn (string $kunci, string $lebar = '100%'): string => '<img src="var:grafik_' . $kunci . '" style="width: ' . $lebar . '">';
$kartu = [
    ['Pendaftaran Lunas', $angka($r['pendaftaran']), $r['susulan'] > 0 ? 'termasuk ' . $angka($r['susulan']) . ' susulan' : ''],
    ['Sekolah', $angka($r['sekolah']), $angka($r['kabupaten']) . ' kabupaten'],
    ['Atlet', $angka($r['atlet']), $angka($r['putra']) . ' putra, ' . $angka($r['putri']) . ' putri'],
    ['Entri nomor lomba', $angka($r['entri']), ''],
    ['Atlet hadir', $angka($r['hadir']), $angka($r['daftar_ulang']) . ' pendaftaran daftar ulang'],
    ['Nomor terbit', $angka($r['nomor_terbit']), 'dari ' . $angka($r['nomor_dilombakan']) . ' nomor dilombakan'],
    ['Juara I–III', $angka($r['juara']), 'dari nomor terbit'],
    ['Rekor baru (CR)', $angka($r['rekor']), ''],
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 8.5pt; color: #1b2433; }
    .kepala td { vertical-align: middle; }
    .judul { text-align: center; color: #021F7B; }
    .nama-acara { font-size: 16pt; font-weight: bold; }
    .seri-tahun { font-size: 11pt; font-weight: bold; color: #1b2433; }
    .judul-laporan { font-size: 14pt; font-weight: bold; color: #E85F31; text-align: center; margin-top: 2mm; }
    h1 { font-size: 12pt; color: #021F7B; margin: 6mm 0 1.5mm; border-bottom: 0.4mm solid #021F7B; padding-bottom: 1mm; }
    h2 { font-size: 10pt; color: #021F7B; margin: 4mm 0 1mm; }
    .keterangan { color: #5B6475; margin-bottom: 2mm; }
    table.kartu { width: 100%; border-collapse: separate; border-spacing: 1.5mm; }
    table.kartu td { border: 0.3mm solid #D6DEEA; background: #F5F8FC; padding: 2mm; vertical-align: top; width: 25%; }
    .kartu-label { color: #5B6475; font-size: 8pt; }
    .kartu-nilai { color: #021F7B; font-size: 15pt; font-weight: bold; }
    .kartu-ket { color: #5B6475; font-size: 7.5pt; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 2mm; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 1.2mm; }
    table.data td { border-bottom: 0.2mm solid #D6DEEA; padding: 1mm 1.2mm; vertical-align: top; }
    table.data .angka { text-align: right; white-space: nowrap; }
    table.data tr.jumlah td { font-weight: bold; border-top: 0.4mm solid #021F7B; border-bottom: none; }
    .grafik { margin: 1mm 0 3mm; }
    .grafik-judul { font-weight: bold; color: #1b2433; }
    .grafik-ket { color: #5B6475; font-size: 7.5pt; }
    .juara-umum td.peringkat { font-weight: bold; color: #021F7B; }
    .kosong { color: #5B6475; padding: 3mm 0; }
</style>
</head>
<body>

<table class="kepala" width="100%">
    <tr>
        <td width="24mm"><?php if ($logo) : ?><img src="var:logo" height="20mm"><?php endif ?></td>
        <td class="judul">
            <div class="nama-acara"><?= esc($namaAcara) ?></div>
            <?php if ($seriTahun !== '') : ?><div class="seri-tahun"><?= esc($seriTahun) ?></div><?php endif ?>
            <div class="judul-laporan">LAPORAN AKHIR</div>
        </td>
        <td width="24mm"></td>
    </tr>
</table>
<div class="keterangan" style="text-align: center">Dicetak <?= esc(tanggal_id(date('Y-m-d H:i:s'), true)) ?>. <?= esc($laporan['catatan']) ?></div>

<h1>Angka utama</h1>
<table class="kartu">
    <?php foreach (array_chunk($kartu, 4) as $baris) : ?>
        <tr>
            <?php foreach ($baris as [$label, $nilai, $ket]) : ?>
                <td><div class="kartu-label"><?= esc($label) ?></div><div class="kartu-nilai"><?= esc($nilai) ?></div><div class="kartu-ket"><?= esc($ket) ?></div></td>
            <?php endforeach ?>
        </tr>
    <?php endforeach ?>
</table>

<h1>Peserta</h1>
<?php if ($adaGbr('atlet_ku')) : ?>
    <div class="grafik"><div class="grafik-judul"><?= esc($laporan['grafik']['atlet_ku']['judul']) ?></div><?= $gbr('atlet_ku') ?></div>
<?php endif ?>
<?= $tabel($laporan['tabel']['atlet_ku']) ?>
<?php foreach (['sekolah_jenjang', 'sekolah_kabupaten'] as $kunci) : ?>
    <h2><?= esc($laporan['tabel'][$kunci]['judul']) ?></h2>
    <?php if ($adaGbr($kunci)) : ?><div class="grafik"><?= $gbr($kunci, '75%') ?></div><?php endif ?>
    <?= $tabel($laporan['tabel'][$kunci]) ?>
<?php endforeach ?>
<div class="keterangan">Daftar semua sekolah ada di Excel laporan akhir, lembar Sekolah.</div>

<h1>Daftar ulang dan kehadiran</h1>
<?php foreach (['kehadiran', 'daftar_ulang'] as $kunci) : ?>
    <?php if ($adaGbr($kunci)) : ?>
        <div class="grafik"><div class="grafik-judul"><?= esc($laporan['grafik'][$kunci]['judul']) ?></div><div class="grafik-ket"><?= esc($laporan['grafik'][$kunci]['keterangan']) ?></div><?= $gbr($kunci, '75%') ?></div>
    <?php endif ?>
<?php endforeach ?>
<?= $tabel($laporan['tabel']['kehadiran']) ?>

<h1>Juara umum</h1>
<?php if ($laporan['juara_umum'] === []) : ?>
    <div class="kosong">Belum ada juara umum. Juara umum dihitung dari nomor yang hasil Final-nya sudah terbit.</div>
<?php else : ?>
    <table class="data juara-umum">
        <thead><tr><th>Klasemen</th><th>Juara umum</th><th>Sekolah</th><th class="angka">Emas</th><th class="angka">Perak</th><th class="angka">Perunggu</th><?php if (! empty($laporan['tampil_poin'])) : ?><th class="angka">Poin</th><?php endif ?></tr></thead>
        <tbody>
            <?php foreach ($laporan['juara_umum'] as $k) : ?>
                <?php foreach ($k['juara'] as $j) : ?>
                    <tr>
                        <td><?= esc($k['label']) ?></td>
                        <td class="peringkat"><?= $romawi[$j['juara_umum']] ?? $j['juara_umum'] ?></td>
                        <td><?= esc($j['sekolah']) ?></td>
                        <td class="angka"><?= $j['emas'] ?></td>
                        <td class="angka"><?= $j['perak'] ?></td>
                        <td class="angka"><?= $j['perunggu'] ?></td>
                        <?php if (! empty($laporan['tampil_poin'])) : ?><td class="angka"><?= $j['poin'] ?></td><?php endif ?>
                    </tr>
                <?php endforeach ?>
            <?php endforeach ?>
        </tbody>
    </table>
<?php endif ?>

<h1>Juara per nomor lomba</h1>
<div class="keterangan"><?= esc($laporan['tabel']['juara']['keterangan']) ?> Hasil lengkap semua babak ada di Buku Hasil (menu Hasil lomba) dan halaman Hasil Lengkap: <?= esc(site_url('hasil/lengkap')) ?>.</div>
<?= $tabel($laporan['tabel']['juara']) ?>

<h1>Rekor baru (CR)</h1>
<?php if ($laporan['tabel']['rekor']['baris'] === []) : ?>
    <div class="kosong">Tidak ada rekor kejuaraan baru dari hasil yang sudah terbit.</div>
<?php else : ?>
    <?= $tabel($laporan['tabel']['rekor']) ?>
<?php endif ?>

<h1>Pemakaian web</h1>
<table class="kartu">
    <tr>
        <td><div class="kartu-label">Pengunjung</div><div class="kartu-nilai"><?= $angka($r['pengunjung']) ?></div><div class="kartu-ket">jumlah pengunjung harian</div></td>
        <td><div class="kartu-label">Halaman dibuka</div><div class="kartu-nilai"><?= $angka($r['kunjungan']) ?></div><div class="kartu-ket">halaman publik</div></td>
        <td><div class="kartu-label">Pertanyaan ke Sobat</div><div class="kartu-nilai"><?= $angka($r['sobat']) ?></div><div class="kartu-ket"><?= $angka($r['sobat_lengkap']) ?> dijawab lengkap</div></td>
        <td><div class="kartu-label">Berlangganan notifikasi</div><div class="kartu-nilai"><?= $angka($r['notifikasi']) ?></div><div class="kartu-ket">perangkat</div></td>
    </tr>
</table>
<?php if ($adaGbr('pemakaian')) : ?>
    <div class="grafik"><div class="grafik-judul"><?= esc($laporan['grafik']['pemakaian']['judul']) ?></div><div class="grafik-ket"><?= esc($laporan['grafik']['pemakaian']['keterangan']) ?></div><?= $gbr('pemakaian') ?></div>
<?php endif ?>
<div class="keterangan">Pemasangan aplikasi tidak dicatat web. Rincian per hari ada di Excel laporan akhir.</div>

<h1>Keuangan</h1>
<table class="kartu">
    <tr>
        <td><div class="kartu-label">Tagihan</div><div class="kartu-nilai"><?= esc(rupiah($r['tagihan'])) ?></div></td>
        <td><div class="kartu-label">Lunas</div><div class="kartu-nilai"><?= esc(rupiah($r['lunas'])) ?></div></td>
        <td><div class="kartu-label">Belum dibayar</div><div class="kartu-nilai"><?= esc(rupiah($r['belum'])) ?></div></td>
    </tr>
</table>
<div class="keterangan">Pendaftaran susulan tidak dihitung dalam uang; pembayarannya diurus panitia di luar sistem.</div>
<?php if ($adaGbr('keuangan')) : ?>
    <div class="grafik"><div class="grafik-judul"><?= esc($laporan['grafik']['keuangan']['judul']) ?></div><?= $gbr('keuangan') ?></div>
<?php endif ?>
<?= $tabel($laporan['tabel']['keuangan']) ?>

</body>
</html>
