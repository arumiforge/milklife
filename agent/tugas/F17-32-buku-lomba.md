# F17-32 Menu Buku Lomba

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia punya buku hasil lomba per hari, satu atau beberapa hari dalam satu PDF, dengan peringatan dini bila data belum lengkap (K358).

## Hasil

- [x] `Hasil/BukuLomba`: data per hari dari `BukuHasil::data()` (tanpa nomor komponen, termasuk belum terbit), catatan dan peringatan babak, medali sampai hari terakhir, tanpa CR, tembolok sendiri.
- [x] `BukuHasil`: judul hari dan daftar isi per hari, kop dan label "belum ada hasil" dari data, `catatan` babak, `$sampai` untuk medali, `terbit` dan `belum_babak` per nomor.
- [x] `JadwalPertandingan::semua()` kunci `tanpa_prestasi`.
- [x] Menu panel Buku Lomba (`admin/buku-lomba`): centang hari, kertas, isi PDF, unduh satu hari, peringatan per hari.
- [x] Pengaturan > Buku: Sampul Buku Lomba (`Buku.sampul_lomba`), kosong = sampul Buku Hasil.

## Berkas dan uji

`Libraries/Hasil/BukuLomba.php`, `Libraries/Hasil/BukuHasil.php`, `Libraries/Hasil/JadwalPertandingan.php`, `Controllers/Admin/BukuLombaController.php`, `Config/Routes.php`, `Config/Buku.php`, `Libraries/HariLomba/PengaturanBuku.php`, `Libraries/Panel/MenuAdmin.php`, view `admin/buku_lomba/index.php`, `hasil/buku_hasil_pdf.php`, `hasil/buku_hasil_pdf/_daftar_isi.php`, `admin/pengaturan/buku.php`.

Uji: `vendor/bin/phpunit --filter 'BukuLombaTest|BukuHasilTest'`.

## Selesai bila

Uji lulus; di staging Buku Lomba dua hari berisi daftar isi per hari, hari kedua di halaman baru, catatan babak belum terbit, tanpa CR.
