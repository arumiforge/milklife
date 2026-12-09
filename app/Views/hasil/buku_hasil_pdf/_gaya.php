<?php
/**
 * Gaya Buku Hasil untuk mPDF (F15-15, `App\Libraries\Hasil\BukuHasil`): CSS
 * saja, ditulis sekali per berkas. Gaya contoh Hasil POPDA (keluaran Hy-Tek):
 * Courier New hitam-putih berjarak sama (K290), judul kolom bergaris bawah,
 * tanpa garis sel dan tanpa warna latar; juara 1–3 tebal; angka rata kiri (K295).
 *
 * Skala huruf sama dengan Buku Acara: isi, tabel, judul, dan kop satu
 * ukuran (judul tebal); catatan kecil (angin per lompatan, rincian Trilomba)
 * satu ukuran. `.utuh` membuat judul dan tabelnya tidak dipotong halaman
 * bila muat satu halaman.
 *
 * @var float|int $ukuran ukuran huruf isi (pt)
 * @var float|int $kecil  ukuran huruf catatan kecil (pt)
 */
?>
body { font-family: couriernew; font-size: <?= $ukuran ?>pt; color: #000000; }
p { margin: 0 0 1.5mm; }
.tebal { font-weight: bold; }
.tengah { text-align: center; }
.kanan { text-align: right; }
.kecil { font-size: <?= $kecil ?>pt; }
.utuh { page-break-inside: avoid; }
.garis { white-space: nowrap; margin: 2mm 0 1mm; }
.kop-baris { font-weight: bold; text-align: center; line-height: 1.3; }
.judul-nomor { font-weight: bold; margin: 1mm 0 1.5mm; }
.judul-babak { margin: 2.5mm 0 1mm; }
.aturan { margin: 0 0 1.5mm; }
h4 { font-family: couriernew; font-size: <?= $ukuran ?>pt; font-weight: normal; margin: 2.5mm 0 0.8mm; }
h4.gabungan { font-weight: bold; }
table.hasil { width: 100%; border-collapse: collapse; }
table.hasil th { border-bottom: 0.3mm solid #000000; padding: 0.6mm 1mm; text-align: left; font-weight: normal; vertical-align: bottom; }
table.hasil td { padding: 0.5mm 1mm; vertical-align: top; }
table.hasil tr.juara td { font-weight: bold; }
table.hasil th.komponen { text-align: center; border-bottom: 0.2mm solid #000000; }
table.hasil td.anggota { padding: 0 1mm 1.2mm; }
table.anggota { width: 100%; border-collapse: collapse; }
table.anggota td { padding: 0 1mm 0 0; vertical-align: top; }
table.hasil td.rincian { padding: 0 1mm 1.2mm; }
table.hasil th.coba, table.hasil td.coba { text-align: center; }
table.daftar { width: 100%; border-collapse: collapse; }
table.daftar td { padding: 0.7mm 1mm; vertical-align: top; }
table.daftar td.hal { text-align: right; white-space: nowrap; }
table.kop { width: 100%; border-collapse: collapse; }
table.kop td { vertical-align: middle; padding: 0; }
table.ttd { width: 100%; border-collapse: collapse; margin-top: 4mm; }
table.ttd td { text-align: center; vertical-align: top; padding: 0 2mm; }
table.ttd td.ruang-ttd { height: 30mm; vertical-align: middle; }
.jabatan-ttd { padding-bottom: 3mm; }
.nama-ttd { padding-top: 3mm; }
