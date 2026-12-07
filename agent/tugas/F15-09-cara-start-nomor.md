# F15-09 Cara start per nomor: pengaturan dan pembagian

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 1, sejajar dengan F15-08; harus terpasang sebelum 9 Desember 07.00; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Keputusan | K272, K278 |

## Tujuan

Admin menentukan cara start setiap nomor, sehingga 1000 m, 1500 m, dan Jalan Cepat tidak lagi dipecah ke heat 8 lintasan, dan nomor lapangan selalu satu daftar urutan tampil.

## Latar

`PembagiSeri::pakaiLintasan()` sekarang memberi heat dan lintasan ke semua nomor berjenis hasil waktu (bawaan 8, paling banyak 12 lintasan), jadi 30 atlet 1000 m menjadi 4 heat. Nomor lapangan sudah tanpa lintasan (kelompok `tempat_per_seri`, 0 = satu kelompok).

## Hasil

- [ ] Migrasi: kolom `nomor_lomba.cara_start` (`lintasan`, `bersama`, `lapangan`, kosong = belum diatur). Tidak ada tebakan dari nama (K272 butir 2); ikut paket pindah server (`PaketPendaftaran`) dan cadangan.
- [ ] Pengaturan > Nomor lomba: pilihan **Cara start** dengan penjelasan singkat dan contoh. Daftar nomor memberi tanda "Cara start belum diatur".
- [ ] Pembagian: nomor belum diatur tidak bisa dibagi (pesan menunjuk Pengaturan > Nomor lomba). **Heat dan lintasan** = perilaku sekarang (batas 3 atlet satu sekolah, urutan lintasan unggulan, Q/q). **Start bersama** = satu daftar tanpa lintasan, urutan start urut BIB; admin boleh memilih jumlah kelompok (bawaan 1); tanpa batas sekolah dan tanpa Q/q. **Lapangan** = satu daftar urutan tampil diacak berbenih, tanpa pembagian kelompok.
- [ ] Komponen 60 m Trilomba memakai heat dan lintasan; Lompat Jauh dan Tolak Peluru Trilomba memakai urutan tampil (periksa bagaimana komponen dibagi sekarang).
- [ ] Final yang dibagi lebih dari satu heat (misalnya 400 m dan 800 m dengan lebih dari 8 peserta) ditandai "peringkat gabungan semua heat" di panel; juri tetap mengisi peringkat (K197).
- [ ] Mengganti cara start nomor yang babaknya sudah dibagi: ditolak bila ada daftar dikunci atau hasil; bila belum, pembagian lama dihapus setelah konfirmasi.
- [ ] Ganti atlet (K188) dan daftar ulang Tidak ikut tetap bekerja di ketiga cara start.
- [ ] Daftar start di panel (Daftar heat, `admin/seri`) menampilkan kolom sesuai cara start: Heat dan Lintasan, atau Kelompok dan Urutan, atau Urutan saja.

## Berkas dan uji

Migrasi baru, `app/Models/NomorLombaModel.php`, `app/Views/admin/pengaturan/nomor_lomba/formulir.php`, `app/Libraries/Hasil/PembagiSeri.php`, `app/Libraries/Hasil/SeriLintasan.php`, `app/Libraries/Hasil/HasilLomba.php`, `app/Controllers/Admin/SeriController.php`, `app/Views/admin/seri/{nomor,babak,susun}.php`, `app/Libraries/Panel/PaketPendaftaran.php`. Uji: `vendor/bin/phpunit --filter "PembagiSeri|SeriLintasan|NomorLomba|PaketPendaftaran|GantiAtlet"`.

## Selesai bila

Uji lulus; di peramban, 1000 m dengan 30 atlet dibagi menjadi satu daftar tanpa lintasan, Lompat Jauh satu daftar urutan tampil, 60 m tetap heat dan lintasan, dan nomor tanpa cara start tidak bisa dibagi.

## Catatan

Setelah migrasi produksi, admin wajib mengisi cara start semua nomor sebelum membagi heat; masukkan langkah ini ke daftar deploy di PROGRES. F15-10 dan F15-11 bergantung pada tugas ini.
