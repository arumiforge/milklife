# F17-35 Pilihan tampilan unduhan hasil

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia dan pengunjung bisa mengunduh hasil yang lebih ringkas: hanya final, hanya tabel gabungan tanpa tabel per heat, hanya 8 besar atau juara 1–3, dan tanpa tanda lolos (K361).

## Hasil

- [x] `TampilanHasil`: pilihan dari `?tahap=final&heat=gabungan&baris=8|3&lolos=tanpa`, nilai tak dikenal diabaikan; Juara 1–3 berarti final dan gabungan saja, 8 besar berarti gabungan saja.
- [x] Final saja: babak bertanda final; final belum ada hasil atau belum dibuat ditulis di daftar isi; di buku per hari, final di hari lain dilewati.
- [x] Batas peringkat termasuk peringkat sama, tanpa peserta tak berperingkat; tabel komponen Trilomba ikut tersaring; babak tanpa peserta berperingkat tidak dicetak ("belum berperingkat" di daftar isi).
- [x] Buku Hasil panel dan publik, Buku Lomba (isian formulir dan tombol per hari), unduhan nomor publik (PDF dan Excel, tanpa kotak Babak); nama berkas dan tembolok ikut pilihan; daftar isi menulis pilihan yang dipakai.
- [x] View `hasil/_pilih_tampilan_unduh.php`; di publik di dalam tombol buka-tutup Pilihan isi yang terbuka di baris sendiri.

## Berkas dan uji

`Libraries/Hasil/TampilanHasil.php`, `Libraries/Hasil/BukuHasil.php`, `Libraries/Hasil/BukuLomba.php`, `Libraries/Hasil/UnduhanHasil.php`, `Controllers/HasilController.php`, `Controllers/Admin/HasilController.php`, `Controllers/Admin/BukuLombaController.php`, view `hasil/_pilih_tampilan_unduh.php`, `hasil/buku_hasil_pdf/_daftar_isi.php`, `admin/hasil/index.php`, `admin/buku_lomba/index.php`, `hasil/lengkap.php`, `hasil/nomor.php`, `public/aset/js/pilih-babak-unduh.js`.

Uji: `vendor/bin/phpunit --filter 'TampilanHasilTest|BukuHasilTest|BukuLombaTest|HasilLengkapTest'`.

## Selesai bila

Uji lulus; di staging Buku Hasil dengan Final saja dan Juara 1–3 hanya berisi tiga teratas tiap final, dan Lari 60 m penyisihan dengan Gabungan saja tanpa tabel per heat.
