# F15-05 BIB khusus

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 4 Desember 2026 |
| Mulai dikerjakan | 4 Desember 2026, sebelum lomba (K268, pengecualian K260 butir 1) |
| Keputusan | K268, melengkapi K256 (BIB cadangan) dan K258 (pendaftaran susulan) |

## Tujuan

Permintaan khusus panitia: BIB bernama untuk orang yang tidak terdaftar di web. Berbeda dari pendaftaran susulan (K258), yang tetap masuk sistem tanpa biaya, BIB khusus **hanya BIB**: tidak ada pendaftaran atau atlet, jadi tidak masuk biaya, rekap, dasbor, analitik, heat, daftar peserta, hasil, klasemen, daftar ulang, atau halaman Peserta. Nomornya tetap dari urutan BIB kelompok umur yang dipilih supaya tidak bentrok dengan atlet.

## Hasil

- [x] Migrasi (tambah tabel saja) `2026-12-04-210000_BuatTabelBibKhusus`: `bib_khusus` (KU, nomor BIB unik, nama, sekolah boleh kosong, waktu dan admin pembuat, waktu diubah), FK KU `RESTRICT`.
- [x] Menu **BIB khusus** di kelompok Hari lomba setelah Cadangan dan pengganti, hanya akun admin (juri dan wasit ditolak `AdminFilter`).
- [x] Formulir beberapa nama sekaligus (paling banyak 50): nama, sekolah, KU per baris. Tanpa skrip tiga baris; dengan skrip "Tambah baris" menyalin sekolah dan KU baris terakhir yang KU-nya dipilih. Baris tanpa nama dilewati; isian salah tampil ulang per baris.
- [x] Nomor melanjutkan nomor terakhir KU (terbesar dari penghitung awalan, `atlet`, `bib_cadangan`, dan `bib_khusus`) dengan kunci awalan yang sama seperti Lunas (`StatusPembayaran::kunciMilik()`), lalu `nomor_terakhir` naik. Satu KU tidak muat = tidak ada yang dibuat. Lunas, BIB cadangan, dan ringkasan cadangan ikut memperhitungkan `bib_khusus`.
- [x] BIB dicetak dengan `GambarBib` (latar Cetak BIB): nama KU di atas, nomor, nama dan sekolah. Unduh JPG per BIB, ZIP BIB yang baru dibuat, ZIP yang dicentang (lintas halaman tabel), dan ZIP semua (folder per KU).
- [x] Ubah nama dan sekolah tanpa mengubah nomor; ganti KU = nomor baru di KU itu. Hapus satu atau yang dicentang. Nomor yang dihapus atau ditinggalkan hanya kembali bila nomor teratas awalannya (`NomorDada::turunkan()`, juga dipakai `BibCadangan::lepas()`).
- [x] **Urutkan BIB** ditolak selama ada BIB khusus (nomornya sudah tercetak dengan nama); `nomor-dada:reset` ikut menghapus BIB khusus.
- [x] Semua tindakan tercatat di Riwayat (`RiwayatAdmin::BIB_KHUSUS`).
- [x] Panduan admin hari lomba revisi 13 dan rancangan web revisi 61.
- [x] Teks UI mengikuti `.claude/skills/bahasa-indonesia-plain/SKILL.md`.

Catatan deploy: jalankan migrasi (`php spark migrate`, sudah di `mlk deploy`).

## Berkas dan uji

`app/Controllers/Admin/BibKhususController.php`, `app/Libraries/Panel/BibKhusus.php`, `NomorDada`, `BibCadangan`, `StatusPembayaran`, `UrutkanNomorDada`, `RiwayatAdmin`, `MenuAdmin`, `app/Commands/ResetNomorDada.php`, view `admin/bib_khusus/`, `public/aset/js/admin-bib-khusus.js`, migrasi baru. Uji `--filter "BibKhusus|BibCadangan|CadanganPengganti|UrutkanNomorDada|NomorDada|MigrasiStruktur|JejakHalamanAdmin"`.
