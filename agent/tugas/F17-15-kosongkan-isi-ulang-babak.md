# F17-15 Kosongkan babak dan Isi ulang dari babak sebelumnya

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Babak (misalnya Semi final) yang terlanjur terisi peserta yang salah bisa dikosongkan, lalu diisi peringkat gabungan terbaik babak sebelumnya (K341).

## Hasil

- [x] `HasilLomba::babakSebelum()`, `kosongkanBabak()`, `isiUlangBabak()`; pemilihan yang lolos dipakai bersama Tambah babak (`pesertaLolos()`).
- [x] Peserta lama dihapus beserta prestasi, heat, lintasan, banyak heat, benih, kode acak, angin per heat, dan kunci daftar heat; rekor dihitung ulang; Riwayat `kosongkan_babak`.
- [x] Halaman babak, bagian Peserta babak: formulir Isi ulang (babak asal, peringkat teratas) dan tombol Kosongkan babak, dengan konfirmasi.

## Berkas dan uji

`app/Libraries/Hasil/HasilLomba.php`, `app/Libraries/Panel/RiwayatAdmin.php`, `app/Controllers/Admin/HasilController.php`, `app/Config/Routes.php`, view `admin/hasil/babak.php`.

Uji: `vendor/bin/phpunit --filter 'KosongkanBabakTest|BantuUrutPeringkatTest'`.

## Selesai bila

Uji lulus; di staging, Semi final yang diisi juara tiap heat bisa diisi ulang dengan 8 tercepat semua heat Penyisihan.
