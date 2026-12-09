# F17-22 Babak lanjutan lari dan estafet dibagi bergiliran

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Bagi otomatis Semi final dari Penyisihan mengikuti aturan panitia: bila 2 heat, heat 1 berisi peringkat 1, 3, 5, …, 15 dan heat 2 berisi 2, 4, …, 16 (peringkat gabungan Penyisihan). Sebelumnya pola zig-zag (1, 4, 5, 8 / 2, 3, 6, 7) (K347).

## Hasil

- [x] `PembagiSeri::bagiBergiliran()`: heat bergiliran lurus (3 heat = 1, 4, 7 / 2, 5, 8 / 3, 6, 9), lintasan tiap heat diacak 1 sampai jumlah peserta.
- [x] Hanya nomor bernama Lari atau Estafet berhasil waktu (`pakaiBergiliran()`); Kanga's Escape, Formula 1, dan lainnya tetap zig-zag dengan urutan lintasan unggulan.
- [x] Dipakai Susun babak berikut dan Bagi otomatis babak lanjutan; pesan sukses dan Aturan heat nomor ini menjelaskannya.

## Berkas dan uji

`app/Libraries/Hasil/PembagiSeri.php`, `SeriLintasan.php`, view `admin/seri/nomor.php`.

Uji: `vendor/bin/phpunit --filter 'HasilPembagiSeriTest|SeriLintasanTest'`.

## Selesai bila

Uji lulus; di staging, Semi final 16 pelari dua heat berisi peringkat ganjil dan genap dengan lintasan 1–8 diacak.

## Catatan

Semi final yang sudah dibagi dengan pola lama dan belum dikunci atau berisi hasil dibagi ulang lewat Bagi otomatis.
