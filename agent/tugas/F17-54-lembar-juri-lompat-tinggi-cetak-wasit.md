# F17-54 Lembar juri Lompat Tinggi mendatar dan Cetak lembar di Isian wasit

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Lembar juri Lompat Tinggi (F17-49, K377) punya banyak kolom ketinggian, jadi di kertas tegak terpotong menjadi beberapa tabel. Lembar itu dicetak mendatar. Wasit juga bisa mencetak lembar langsung dari halaman babak Isian wasit tanpa lewat halaman Juri (K382).

## Hasil

- [x] `LembarJuri::pdf()` mencetak Lompat Tinggi mendatar (A4 277 mm, F4 310 mm lebar isi; `mendatar()`, `lebarIsi()`); 8 ketinggian × 3 percobaan muat satu tabel. Nomor lain tetap tegak.
- [x] Rute `admin/wasit/babak/<id>/pdf` (`WasitController::pdf()`, memakai `JuriController::jawabPdf()`), terbuka untuk admin dan akun wasit.
- [x] Tombol **Cetak lembar** (menu A4 atau F4) di kartu judul halaman babak Isian wasit, setelah peserta dibagi ke heat.

## Berkas dan uji

`app/Libraries/Hasil/LembarJuri.php`, `app/Views/admin/juri/pdf.php`, `app/Controllers/Admin/JuriController.php`, `app/Controllers/Admin/WasitController.php`, `app/Config/Routes.php`, `app/Views/admin/wasit/babak.php`.

Uji: `vendor/bin/phpunit --filter 'LembarJuriCaraStartTest|LembarJuriTest|WasitTest'`.

## Selesai bila

Uji lulus; PDF lembar juri Lompat Tinggi berukuran A4 mendatar; akun wasit mengunduh lembar dari halaman babaknya.

## Catatan

Keputusan K382. Tanpa migrasi. PR bersama F17-53.
