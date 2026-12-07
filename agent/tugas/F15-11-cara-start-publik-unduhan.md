# F15-11 Cara start: publik, videotron, PDF, dan Excel

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 2, setelah F15-09, sejajar dengan F15-10; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-09 |
| Keputusan | K272 butir 5, K278 |

## Tujuan

Daftar start dan hasil di halaman publik, flyer, PDF, dan Excel (videotron di F15-19, K280) mengikuti cara start setiap nomor.

## Hasil

- [ ] Publik (daftar heat dan bagan `seri/*`, hasil per nomor): Start bersama tampil sebagai satu daftar (atau per kelompok) tanpa lintasan; Lapangan sebagai urutan tampil; Heat dan lintasan tidak berubah.
- [ ] PDF dan Excel daftar start (`UnduhanSeri`) dan hasil (`UnduhanHasil`): kolom Heat/Lint. hanya untuk Heat dan lintasan; Kelompok/Urut untuk start bersama; Urut untuk lapangan.
- [ ] Flyer daftar start per heat (`UnduhanFlyer`) mengikuti hal yang sama.
- [ ] Final dengan beberapa heat menampilkan peringkat gabungan.

## Berkas dan uji

`app/Libraries/Hasil/{UnduhanSeri,UnduhanHasil}.php`, `app/Libraries/Flyer/UnduhanFlyer.php`, `app/Views/seri/{_bagan,babak,pdf}.php`, `app/Views/hasil/{_tabel_tw,pdf,nomor}.php`. Uji: `vendor/bin/phpunit --filter "UnduhanSeri|UnduhanHasil|Flyer|SeriPublik|HasilPublik"`.

## Selesai bila

Uji lulus; di peramban halaman publik, PDF, dan Excel 1000 m tanpa kolom lintasan.
