<?php
/**
 * PDF daftar ulang untuk mPDF (F12-01), A4 atau F4 mendatar
 * (`App\Libraries\HariLomba\DaftarUlangPdf`): rekap per sekolah, rekap per
 * atlet, atau daftar hadir pengambilan BIB dengan kolom tanda tangan. Gaya
 * mono resmi (F15-26, K298): kepala rata tengah judulnya dan waktu cetak,
 * kaki seperti Buku Hasil, judul kolom bergaris titik, tanpa garis sel dan
 * warna. Kolom data yang kosong di semua baris tidak ditampilkan; kolom isian
 * daftar hadir (Nama pengambil, Waktu, Tanda tangan) selalu ada, bergaris
 * titik.
 *
 * Judul kolom BIB, KU, Putra/Putri, dan Sekolah memakai label laporan
 * Pengaturan > Istilah (F15-22); isi KU dan putra/putri sudah berlabel dari
 * `RekapDaftarUlang::barisEkspor()`.
 *
 * @var string                     $jenis      sekolah | atlet | hadir
 * @var string                     $judul
 * @var list<array<string, mixed>> $baris      `RekapDaftarUlang::barisEkspor()`
 * @var string                     $keterangan saringan yang dipakai, boleh kosong
 * @var string                     $dicetak    waktu cetak
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;

// Kunci => [judul, lebar, isi sel]; `no` diisi urutan baris.
$teks    = static fn (string $k): Closure => static fn (array $b): string => (string) ($b[$k] ?? '');
$angka   = static fn (string $k): Closure => static fn (array $b): string => (string) (int) ($b[$k] ?? 0);
$bib     = Istilah::laporan('bib');
$sekolah = Istilah::laporan('sekolah');
$kolom   = [
    'sekolah' => [
        'no'               => ['No', '8mm', null],
        'nama_sekolah'     => [$sekolah, '', $teks('nama_sekolah')],
        'npsn'             => ['NPSN', '20mm', $teks('npsn')],
        'id_pendaftaran'   => ['ID pendaftaran', '32mm', $teks('id_pendaftaran')],
        'kabupaten'        => ['Kabupaten', '30mm', $teks('kabupaten')],
        'jumlah_atlet'     => ['Atlet', '13mm', $angka('jumlah_atlet')],
        'jumlah_ikut'      => ['Ikut', '12mm', $angka('jumlah_ikut')],
        'jumlah_tidak'     => ['Tidak ikut', '18mm', $angka('jumlah_tidak')],
        'jumlah_belum'     => ['Belum', '13mm', $angka('jumlah_belum')],
        'bib_diambil_pada' => [$bib . ' diambil', '38mm', static fn (array $b): string => (string) $b['bib_diambil_pada'] !== '' ? (string) $b['bib_diambil_pada'] : 'Belum'],
        'nama_pengambil'   => ['Pengambil', '32mm', $teks('nama_pengambil')],
    ],
    'atlet' => [
        'no'            => ['No', '8mm', null],
        'nomor_dada'    => [$bib, '13mm', $teks('nomor_dada')],
        'nama'          => ['Nama', '', $teks('nama')],
        'kelompok_umur' => [Istilah::laporan('ku'), '16mm', $teks('kelompok_umur')],
        'jenis_kelamin' => [Istilah::laporan('putra') . '/' . Istilah::laporan('putri'), '20mm', $teks('jenis_kelamin')],
        'nomor_lomba'   => ['Nomor lomba', '58mm', $teks('nomor_lomba')],
        'nama_sekolah'  => [$sekolah, '52mm', $teks('nama_sekolah')],
        'keadaan'       => ['Verifikasi', '24mm', $teks('keadaan')],
        'status'        => [$bib . ' sekolah', '20mm', static fn (array $b): string => str_starts_with((string) $b['status'], 'Sudah') ? 'Sudah' : 'Belum'],
    ],
    'hadir' => [
        'no'               => ['No', '8mm', null],
        'nama_sekolah'     => [$sekolah, '', $teks('nama_sekolah')],
        'npsn'             => ['NPSN', '20mm', $teks('npsn')],
        'id_pendaftaran'   => ['ID pendaftaran', '32mm', $teks('id_pendaftaran')],
        'jumlah_atlet'     => ['Atlet', '13mm', $angka('jumlah_atlet')],
        'nama_pengambil'   => ['Nama pengambil', '50mm', $teks('nama_pengambil')],
        'bib_diambil_pada' => ['Waktu', '32mm', $teks('bib_diambil_pada')],
        'tanda_tangan'     => ['Tanda tangan', '40mm', static fn (array $b): string => ''],
    ],
][$jenis] ?? [];
$isian = $jenis === 'hadir' ? ['nama_pengambil', 'bib_diambil_pada', 'tanda_tangan'] : [];
$kolom = PdfHariLomba::kolomTerisi($kolom, $baris, static fn (array $b, string $k): string => $kolom[$k][2] === null ? '1' : $kolom[$k][2]($b), $isian);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(8.5) ?>
<style>
    table.hadir td { padding-top: 4mm; padding-bottom: 1.5mm; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala(mb_strtoupper($judul), 'Dicetak ' . $dicetak) ?>
<p class="keterangan">
    <?= count($baris) ?> <?= $jenis === 'atlet' ? 'atlet' : 'sekolah' ?> dari pendaftaran Lunas<?= $keterangan !== '' ? ' · ' . esc($keterangan) : '' ?>.
</p>
<table class="data<?= $jenis === 'hadir' ? ' hadir' : '' ?>">
    <thead>
        <tr>
            <?php foreach ($kolom as [$label, $lebar]) : ?>
                <th<?= $lebar !== '' ? ' width="' . $lebar . '"' : '' ?>><?= esc($label) ?></th>
            <?php endforeach ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($baris as $i => $b) : ?>
            <tr>
                <?php foreach ($kolom as $k => [, , $isi]) : ?>
                    <td<?= in_array($k, $isian, true) ? ' class="isian"' : ($k === 'nomor_dada' ? ' class="tebal"' : '') ?>><?= $isi === null ? $i + 1 : esc($isi($b)) ?></td>
                <?php endforeach ?>
            </tr>
        <?php endforeach ?>
        <?php if ($baris === []) : ?>
            <tr><td colspan="<?= max(1, count($kolom)) ?>" class="kosong">Tidak ada data yang cocok dengan saringan.</td></tr>
        <?php endif ?>
    </tbody>
</table>
</body>
</html>
