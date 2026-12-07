# F15-11 Cara start: publik, videotron, PDF, dan Excel

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Setelah F15-09 digabung, sejajar dengan F15-10 (berkasnya tidak sama); digabung sebelum lomba, pengecualian K260 butir 1 |
| Bergantung | F15-09 |
| Keputusan | K272 butir 5 |

## Tujuan

Daftar start dan hasil di halaman publik, videotron, flyer, PDF, dan Excel mengikuti cara start setiap nomor.

## Hasil

- [ ] Publik (daftar heat dan bagan `seri/*`, hasil per nomor): Start bersama tampil sebagai satu daftar (atau per kelompok) tanpa lintasan; Lapangan sebagai urutan tampil; Heat dan lintasan tidak berubah.
- [ ] Videotron `/layar`: daftar tautan menyebut satu tampilan per kelompok untuk start bersama (bukan per heat) dan satu tampilan untuk lapangan; tabel panjang tetap dibagi `?halaman=`.
- [ ] PDF dan Excel daftar start (`UnduhanSeri`) dan hasil (`UnduhanHasil`): kolom Heat/Lint. hanya untuk Heat dan lintasan; Kelompok/Urut untuk start bersama; Urut untuk lapangan.
- [ ] Flyer daftar start per heat (`UnduhanFlyer`) mengikuti hal yang sama.
- [ ] Final dengan beberapa heat menampilkan peringkat gabungan.

## Berkas dan uji

`app/Libraries/Hasil/{UnduhanSeri,UnduhanHasil,TampilanVideotron,PapanVideotron}.php`, `app/Libraries/Flyer/UnduhanFlyer.php`, `app/Views/seri/{_bagan,babak,pdf}.php`, `app/Views/hasil/{_tabel_tw,pdf,nomor}.php`, `app/Views/layar/*`. Uji: `vendor/bin/phpunit --filter "UnduhanSeri|UnduhanHasil|Videotron|Layar|Flyer|SeriPublik|HasilPublik"`.

## Selesai bila

Uji lulus; di peramban halaman publik, `/layar`, PDF, dan Excel 1000 m tanpa kolom lintasan.
