# F17-23 Hasil regu tanpa nama anggota

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Hasil nomor beregu cukup menulis nama sekolah atau regu, baik di tabel heat maupun peringkat gabungan, tanpa nama atlet (K348).

## Hasil

- [x] Unduhan PDF hasil, Buku Hasil, dan Hasil Lengkap tanpa baris anggota; nama regu dari `HasilLomba::namaRegu()` ("– Regu A" hanya bila sekolah punya dua regu).
- [x] Excel hasil tanpa kolom Anggota.
- [x] Halaman hasil web publik dan panel, Rekap UPP, dan slide hasil videotron tanpa anggota.
- [x] Daftar heat, Buku Acara, dan videotron daftar atlet tetap menulis anggota (K334).

## Berkas dan uji

`BukuHasil`, `UnduhanHasil`, `RekapUpp`, `PapanVideotron`, view `hasil/_tabel_tw.php`.

Uji: `vendor/bin/phpunit --filter 'BukuHasilTest|HasilLombaTest|RekapUppTest|Videotron'`.

## Selesai bila

Uji lulus; di staging, PDF dan Excel hasil Estafet dan Kanga's Escape hanya berisi nama sekolah atau regu.
