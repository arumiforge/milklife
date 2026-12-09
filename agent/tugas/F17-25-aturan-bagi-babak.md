# F17-25 Menu Aturan bagi babak

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia mengatur sendiri cara peserta Semi final dan Final dibagi ke heat dan lintasan, tanpa menunggu perubahan kode (K350, menggantikan aturan tertanam K347).

## Hasil

- [x] `Config/BagiBabak` (`aturan` JSON, kosong = bawaan) dan `Hasil/AturanBagi` (`semua()`, `simpan()`, `pilih()`, `cocok()`, `untukNomor()`, `periksa()`, `teks()`, `teksLintasan()`, `BAWAAN`).
- [x] `PembagiSeri::bagiAturan()` (heat bergiliran atau zig-zag; lintasan acak, tetap, atau kelompok diundi) dan `kelompokAturan()`; `bagiBergiliran()` dan `pakaiBergiliran()` dihapus.
- [x] `SeriLintasan::bagiLanjutan()` dipakai Bagi otomatis babak lanjutan dan Susun babak berikut; mode `aturan` dengan nama aturan di pesan sukses.
- [x] Pengaturan > Aturan bagi babak (`admin/pengaturan/aturan-bagi`, simpan, Pakai aturan bawaan) di kelompok Hasil lomba.
- [x] Halaman Heat nomor menyebut aturan yang berlaku dengan tautan ke pengaturannya.

## Berkas dan uji

`app/Config/BagiBabak.php`, `Libraries/Hasil/AturanBagi.php`, `PembagiSeri.php`, `SeriLintasan.php`, `Controllers/Admin/Pengaturan/AturanBagiController.php`, `BerandaPengaturanController.php`, `Config/Routes.php`, view `admin/pengaturan/aturan_bagi.php`, `admin/seri/nomor.php`.

Uji: `vendor/bin/phpunit --filter 'HasilPembagiSeriTest|SeriLintasanTest|BerandaPengaturanTest'`.

## Selesai bila

Uji lulus; di staging, Susun babak berikut Lari 60 m ke Final satu heat menaruh peringkat 1 di lintasan 4 dan peringkat 5 di lintasan 2.

## Catatan

- Tanpa migrasi (pengaturan di tabel `settings`). Final dan Semi final yang sudah dibagi tidak berubah; bagi ulang bila perlu.
