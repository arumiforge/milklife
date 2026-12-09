# F17-17 Centang semua di Peserta babak

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Peserta babak bisa dicentang atau dikosongkan sekaligus (K341 butir 2).

## Hasil

- [x] Tombol Centang semua dan Kosongkan centang beserta hitungan yang dicentang, tersembunyi tanpa skrip (`admin-hasil-babak.js`).

## Berkas dan uji

View `admin/hasil/babak.php`, `public/aset/js/admin-hasil-babak.js`.

Uji: `vendor/bin/phpunit --filter 'KosongkanBabakTest'`.

## Selesai bila

Uji lulus; di staging, Centang semua mencentang semua calon peserta dan hitungannya berubah.
