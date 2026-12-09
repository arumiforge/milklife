<?php
/**
 * Gaya Buku Acara, jadwal cetak, dan lembar acara untuk mPDF (F15-18,
 * `App\Libraries\HariLomba\BukuAcara`): CSS saja, ditulis sekali per berkas.
 * Lembar resmi mono hitam-putih (K290): Courier New, garis tipis tanpa warna
 * latar, judul kolom bergaris titik seperti Rekap UPP (K291).
 *
 * Skala huruf sama dengan Buku Hasil: isi, tabel, judul heat, dan kop satu
 * ukuran (judul tebal); catatan kecil satu ukuran. Pindah halaman: `.utuh`
 * (judul heat dan tabelnya) dan `.penutup` tidak dipotong bila muat satu
 * halaman; baris sesi jadwal tidak tertinggal di bawah halaman dan catatan
 * "Waktu dalam WIB." ikut baris terakhir tabel. Acara bersambung (F17-36):
 * `.judul-sambung` judul acara di isi, berjarak dari acara sebelumnya.
 *
 * @var float|int $ukuran ukuran huruf isi (pt)
 * @var float|int $kecil  ukuran huruf catatan kecil (pt)
 */
?>
body { font-family: couriernew; font-size: <?= $ukuran ?>pt; color: #000000; }
.tebal { font-weight: bold; }
.tengah { text-align: center; }
.kanan { text-align: right; }
.kecil { font-size: <?= $kecil ?>pt; }
p { margin: 0 0 1.5mm; }
table.data { width: 100%; border-collapse: collapse; }
table.data th { border-top: 0.3mm solid #000000; border-bottom: 0.3mm dotted #000000; padding: 1.2mm 1.2mm; text-align: left; font-weight: bold; vertical-align: bottom; }
table.data td { border-bottom: 0.15mm solid #000000; padding: 1.6mm 1.2mm; vertical-align: top; }
table.data tr.sesi { page-break-after: avoid; }
table.data tr.sesi td { border-bottom: 0.3mm solid #000000; padding: 2.5mm 1.2mm 1mm; font-weight: bold; }
table.data tr.upp td { border-top: 0.4mm solid #000000; border-bottom: 0.4mm solid #000000; font-weight: bold; }
table.data tr.ishoma td { text-align: center; font-weight: bold; padding: 2mm 1.2mm; }
table.data td.isian { white-space: nowrap; text-align: center; }
table.data tr.catatan { page-break-before: avoid; }
table.data tr.catatan td { border-bottom: none; padding: 1.5mm 0 0; font-size: <?= $kecil ?>pt; }
h3 { font-family: couriernew; font-size: <?= $ukuran ?>pt; font-weight: bold; margin: 3.5mm 0 1.2mm; }
.upp-ringkas { margin-top: 5mm; page-break-inside: avoid; }
.upp-ringkas td { padding: 0.8mm 1.2mm; vertical-align: top; }
.belum { margin-top: 6mm; }
.utuh { page-break-inside: avoid; }
.penutup { margin-top: 5mm; page-break-inside: avoid; }
.catatan-petugas { margin-top: 5mm; }
table.paraf { width: 100%; margin-top: 7mm; }
table.paraf td { padding: 0; }
.judul-sambung { margin-top: 6mm; line-height: 1.3; }
.judul-sambung .garis { white-space: nowrap; }
