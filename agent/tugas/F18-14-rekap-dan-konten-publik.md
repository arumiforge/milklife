# F18-14 Rekap dan Konten halaman publik bertingkat jelas

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Halaman bertingkat tidak lagi menumpuk tab bergaya sama (K389). Gelombang 6.

## Hasil

- [ ] Rekap (`rekap/index.php:135,150`): tab Rekap / Sekolah per KU / Analitik bergaris bawah; 6 jenis rekap (`Rekap::JENIS`) di Sub menu kanan; Semua / Lunas / Menunggu tombol segmen di baris saringan; alamat tetap.
- [ ] Analitik: 4 tab tingkat dua di Sub menu kanan atau pil, sesuai K389.
- [ ] Konten halaman publik: tab Halaman depan / Bantuan / Galeri / Unduhan / Notifikasi bergaris bawah; 6 pil Halaman depan (`_pil.php`) di Sub menu kanan.
- [ ] Aksi baris Bantuan, Galeri, Unduhan memakai menu ⋮ bila belum (F18-07).
- [ ] Teks bantuan ke Panduan.

## Berkas dan uji

`rekap/index.php`, `analitik/index.php`, `pengaturan/_pil.php` (bila belum diubah F18-08; kerjakan setelahnya), view Konten halaman publik.

Uji: `vendor/bin/phpunit --filter 'Rekap|Analitik|HalamanDepan|Faq|Galeri|Unduhan|Notifikasi'`.

## Selesai bila

Uji lulus; tiap halaman paling banyak satu baris tab di atas isi.

## Catatan

K389.
