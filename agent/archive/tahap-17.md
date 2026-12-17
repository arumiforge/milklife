# Arsip Tahap 17 — Tambalan selama lomba

Selesai: 12 Desember 2026 (diarsipkan 15 Desember 2026, K414)

Tahap 17 berisi tambalan yang diminta pemilik selama lomba Seri 2 (9–12 Desember 2026, K186), digabung sebagai pengecualian K260: kebutuhan meja hasil, wasit, videotron, dan buku dokumen yang muncul di lapangan. Tugas dikerjakan sesi demi sesi, satu tugas satu PR (beberapa tugas kecil digabung dalam satu PR), dan dipasang begitu hijau. Deploy sampai #455 dijalankan pemilik 10 Desember (K386); F17-56 (#457) dan F17-57 sampai F17-60 (#468–#471) terpasang kemudian (K386, K410). Sisipan #473 hanya mengubah uji.

| Tugas | PR | K | Migrasi |
|---|---|---|---|
| F17-01 Hasil gabungan Trilomba dari nomor komponen | #422 | K330 | `2026-12-09-120000_TambahGabungNomor` |
| F17-02 Tambah peserta ke heat yang sudah dibagi | #423 | K331 | — |
| F17-03 Atlet belum masuk heat, kode acak berpola | #424 | K332 | `2026-12-09-130000_TambahKodeAcakBabak` |
| F17-04 Lintasan babak pertama berurutan, Kanga's Escape 4 per heat; F17-05 anggota regu di Buku Acara, daftar heat, videotron; F17-06 videotron hasil satu hari (`/layar/hari/<tanggal>`) | #425 | K333–K335 | — |
| F17-07 Peringkat gabungan semua heat, halaman Semua hasil | #426 | K336 | — |
| F17-10 sampai F17-20: klasemen sementara (`Klasemen.status`), percobaan LJ/TP, Hasil Lengkap buka-tutup, kolom tautan Jadwal, lolos dari peringkat gabungan, kosongkan dan isi ulang babak, klasemen Medali tanpa poin, centang semua peserta babak, unduhan gabungan urut terbaik, saringan Sesi, kotak Hasil gabungan hanya di Trilomba utuh | #427 | K330, K336–K344 | — |
| F17-08 Pindai lembar wasit (`Asisten.model_pindai`), cari atlet, Isian wasit ramah ponsel | #428 | K345 | — |
| F17-21 Trilomba satu Final satu tabel; F17-22 heat bergiliran lari dan estafet; F17-23 hasil regu tanpa anggota | #429 | K346–K348 | — |
| F17-24 sampai F17-29: hasil publik bergaya buku, Aturan bagi babak, kolom babak sebelumnya, sakelar dokumen hasil, unduhan per babak, klasemen sementara di beranda | #430 | K349–K354 | — |
| Sisipan: kunci sesi dilepas selama menunggu layanan AI | #431 | — | — |
| F17-30 Pengingat babak belum diperingkat | #432 | K355, K356 | — |
| F17-31 PDF hanya hasil terbaik; F17-32 menu Buku Lomba | #433 | K357, K358 | — |
| F17-33 Halaman publik ringkas, videotron rapi, buku A4 | #435 | K359 | — |
| F17-35 Pilihan tampilan unduhan hasil | #434 | K361 | — |
| F17-36 sampai F17-44: menu Buku Acara, Buku Acara tanpa acara selesai, kolom sempit tabel publik, ikon unduh dan panah videotron, satu tautan semua slide satu hari, kolom peringkat kartu juara, ACC panitia untuk videotron, panah kecil videotron, lolos gabungan tanpa Q | #436–#444 | K362–K371 | F17-42: `2026-12-10-100000_TambahAccPanitiaBabak` |
| F17-34 Isian wasit: kamera, format otomatis, tabel di laptop | #445 | K360, K372 | — |
| F17-09 Menu Pengecekan Trilomba | #447 | — | — |
| F17-45 sampai F17-50: foto lembar wasit, bilah kemajuan unggah/unduh, Rekap juara (`RekapJuara.nama`), banyak percobaan bawaan 4 (Trilomba 3), format Lompat Tinggi, Pemeriksaan data Buku Lomba | #449 | K373–K378 | `2026-12-10-150000_UbahPercobaanTrilomba`, `2026-12-10-160000_TambahAturanLompatTinggi` |
| F17-51 Tindak lanjut kecil Tahap 16 | #451 | K379 | — |
| F17-52 `mlk deploy` tidak berhenti karena catatan deploy, pcntl di image (panduan pemasangan revisi 32) | #452 | K380 | — |
| F17-53 Rekap juara rapi; F17-54 lembar juri Lompat Tinggi mendatar, Cetak lembar di Isian wasit; F17-55 tautan masuk panel | #455 | K381–K383 | `2026-12-10-170000_BuatTabelTautanMasuk` |
| F17-56 Rekap perolehan medali per sekolah (tab Per sekolah di Rekap juara, hanya panel) | #457 | K385 | — |
| Sisipan: nama tanpa karakter tak terlihat | #461 | K399 | `2026-12-11-100000_BersihkanKarakterTakTerlihat` |
| Sisipan: Tanding ulang Lompat Tinggi untuk prestasi sama di 3 besar | #462 | K400 | `2026-12-11-120000_TambahTandingUlang` |
| Sisipan: nama tanpa emoji | #463 | K401 | `2026-12-11-140000_BuangEmojiNama` |
| Sisipan: kelompok umur Tidak masuk klasemen | #464 | K402 | — |
| Sisipan: videotron tanpa "Heat 1" untuk babak satu heat | #465 | K403 | — |
| Sisipan: prestasi juara di kartu halaman Hasil | #466 | K404 | — |
| Sisipan: tab Juara umum di Rekap juara | #467 | K405 | — |
| F17-57 Aturan lolos ke Final lari 60–400 m (Q tiap heat + q waktu terbaik), Pengaturan > Aturan lolos | #468 | K406 | — |
| F17-58 Isi ulang dan Tambah babak menurut aturan lolos | #469 | K407 | — |
| F17-59 Kolom Lolos (Q/q) di Excel hasil | #470 | K408 | — |
| F17-60 Aturan lolos dan aturan bagi babak bisa dimatikan, sakelar dokumen tanda Q/q, kolom Lolos di Semua hasil babak | #471 | K409 | — |
| Sisipan: uji Backup data aman dijalankan paralel (`PaketPendaftaran::gantiFolderSementara()`) | #473 | — | — |

Langkah setelah lomba yang dilaporkan pemilik selesai 15 Desember 2026 (K410): peringkat dua Trilomba gabungan KU 12, Mode arsip menyala, halaman Ringkasan terbuka, Laporan akhir PDF dan Excel diunduh.
