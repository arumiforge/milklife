# F17-59 Kolom Lolos (Q/q) di Excel hasil

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 12 Desember 2026 |

## Tujuan

Excel hasil nomor dan Excel Semua hasil babak menampilkan tanda lolos Q/q seperti PDF, menurut aturan lolos (K406, K408).

## Hasil

- [x] `BukuHasil::tandaLolos($data)`: id babak → kunci peserta → tanda, dari data yang sama dengan PDF (ikut aturan lolos, Istilah, dan pilihan tanpa tanda lolos).
- [x] `UnduhanHasil::excel()`: kolom **Lolos** paling akhir di lembar babak yang punya tanda (semua babak, satu babak, gabungan saja, panel dan publik).
- [x] `SemuaHasilBabak::excel()`: kolom **Lolos** paling akhir bila babak punya tanda.

## Berkas dan uji

`app/Libraries/Hasil/BukuHasil.php`, `UnduhanHasil.php`, `SemuaHasilBabak.php`.

Uji: `vendor/bin/phpunit --filter 'ExcelTandaLolosTest|HasilLombaTest|HasilLengkapTest|TampilanHasilTest'`.

## Selesai bila

Uji lulus; di staging, Excel hasil Lari 60 m dengan Penyisihan 2 heat menulis Q untuk 3 kedatangan teratas tiap heat dan q untuk 2 waktu terbaik berikutnya, sama dengan PDF.

## Catatan

- Tanpa migrasi. PDF Semua hasil babak tetap tanpa Q/q.
