# F17-31 PDF hanya hasil terbaik untuk nomor berpercobaan

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia bisa mengunduh PDF hasil tanpa seri percobaan, hanya hasil terbaik tiap atlet (K357).

## Hasil

- [x] `BukuHasil::hanyaTerbaik()`, `pilihTerbaik()`, `adaPercobaan()`; Lompat Tinggi ikut tanpa tabel ketinggian.
- [x] `?isi=terbaik` di PDF hasil nomor panel dan publik (hanya nomor berpercobaan), Buku Hasil panel dan publik, dan Buku Lomba; nama berkas dan tembolok sendiri.
- [x] Pilihan Isi PDF `hasil/_pilih_isi_unduh.php` lewat `pilih-babak-unduh.js` (parameter dan akhiran alamat bisa diatur, sasaran boleh beberapa id).

## Berkas dan uji

`Libraries/Hasil/BukuHasil.php`, `Libraries/Hasil/UnduhanHasil.php`, `Controllers/HasilController.php`, `Controllers/Admin/HasilController.php`, view `hasil/_pilih_isi_unduh.php`, `admin/hasil/nomor.php`, `admin/hasil/index.php`, `hasil/nomor.php`, `hasil/lengkap.php`, `public/aset/js/pilih-babak-unduh.js`.

Uji: `vendor/bin/phpunit --filter 'BukuHasilTest|HasilLengkapTest'`.

## Selesai bila

Uji lulus; di staging PDF Lompat Jauh dengan Hanya hasil terbaik tanpa bagian Seri percobaan.
