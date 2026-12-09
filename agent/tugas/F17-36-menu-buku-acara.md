# F17-36 Menu Buku Acara satu atau beberapa hari, ramping

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia bisa mencetak Buku Acara per hari atau beberapa hari sekaligus, dan lebih ramping: tanpa acara yang belum dibagi, tanpa paraf, catatan petugas, dan peserta tambahan / susulan (K362).

## Hasil

- [x] `HariLomba/PilihanBukuAcara`: empat pilihan dari `?lewati=belum&paraf=tanpa&catatan=tanpa&susulan=tanpa`, nilai lain diabaikan; tanpa parameter = buku lengkap.
- [x] `BukuAcara::data()` satu atau beberapa hari, `hari()`; `pdf()` menerima pilihan: acara belum dibagi dilewati (Hal. kosong di jadwal), penutup tanpa susulan, catatan, atau paraf.
- [x] Penutup hilang semua: acara bersambung di halaman yang sama, judul acara di isi dipisah garis `====`, satu blok dengan heat pertamanya; hari baru halaman baru; Hal. dari penanda di judul.
- [x] Menu panel Hari lomba > Buku Acara (`admin/buku-acara`): centang hari dengan jumlah acara dan yang sudah dibagi, Unduh hari ini saja, kertas, empat centang bawaan dicentang; unduhan `admin/buku-acara/unduh`, isian salah atau tanpa acara tercetak kembali dengan pesan.
- [x] Tombol Unduh Buku Acara di Jadwal pertandingan dan Hasil lomba tetap buku lengkap.
- [x] Nama berkas `BukuAcara_Ramping_20261209-20261210_…` bila ada pilihan.

## Berkas dan uji

`Libraries/HariLomba/PilihanBukuAcara.php`, `Libraries/HariLomba/BukuAcara.php`, `Controllers/Admin/BukuAcaraController.php`, `Config/Routes.php`, `Libraries/Panel/MenuAdmin.php`, view `admin/buku_acara/index.php`, `admin/buku_acara_pdf/_acara.php`, `admin/buku_acara_pdf/_gaya.php`.

Uji: `vendor/bin/phpunit --filter BukuAcaraTest`.

## Selesai bila

Uji lulus; di staging Buku Acara dua hari ramping tanpa acara belum dibagi, acara bersambung di halaman yang sama, Hal. di jadwal menunjuk halaman judul acara.
