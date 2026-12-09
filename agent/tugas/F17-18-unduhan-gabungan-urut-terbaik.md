# F17-18 Unduhan hasil nomor: hanya gabungan urut terbaik

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Menu Unduh hasil satu nomor punya pilihan yang hanya berisi hasil gabungan semua heat urut terbaik (K343).

## Hasil

- [x] `UnduhanHasil` bertanda gabungan saja: PDF tanpa tabel per heat, baris gabungan urut `PeringkatGabungan::urut()`; Excel urut terbaik dengan peringkat gabungan; nama berkas `Hasil_gabungan_…`.
- [x] Rute `admin/hasil/nomor/<id>/gabungan/(pdf|excel)`; menu Unduh menampilkannya bila ada babak beberapa heat (`UnduhanHasil::adaGabungan()`).

## Berkas dan uji

`app/Libraries/Hasil/UnduhanHasil.php`, `app/Controllers/Admin/HasilController.php`, `app/Config/Routes.php`, view `admin/hasil/nomor.php`, `hasil/buku_hasil_pdf.php`.

Uji: `vendor/bin/phpunit --filter 'BantuUrutPeringkatTest|HasilLombaTest'`.

## Selesai bila

Uji lulus; di staging, PDF gabungan urut terbaik Penyisihan dua heat berisi satu tabel urut waktu tercepat.
