# F17-12 Hasil Lengkap per nomor bisa dibuka-tutup

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Halaman Hasil Lengkap tetap pendek walau hasilnya banyak: tiap nomor satu bagian buka-tutup, ada pencarian (K339).

## Hasil

- [x] Tiap nomor `<details>` tertutup bawaan berjudul Event n, nama nomor, dan babaknya; lembar resmi nomor itu di dalamnya; kop lembar di atas.
- [x] Kotak cari nomor, atlet, atau sekolah; tombol Buka semua dan Tutup semua (butuh skrip, tersembunyi tanpa skrip).
- [x] Tautan daftar isi dan Kembali ke daftar isi tetap bekerja (membuka bagian tujuan).

## Berkas dan uji

`app/Views/hasil/lengkap.php`, `app/Views/hasil/lembar_resmi/_bingkai.php`, `public/aset/js/hasil-publik.js`.

Uji: `vendor/bin/phpunit --filter HasilLengkapTest`.

## Selesai bila

Uji lulus; di staging, Hasil Lengkap hari lomba tampil sebagai daftar nomor tertutup dan cari nama atlet menyaring nomornya.

## Catatan

- Tanpa migrasi. Buku Hasil PDF tidak berubah.
