# F17-19 Saringan Sesi di Hasil lomba

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Daftar nomor Hasil lomba di panel bisa disaring per sesi lomba (Pagi, Sore), tidak hanya per hari (K344).

## Hasil

- [x] `HasilController::saringanNomor()` menerima `sesi=sesi-<nomor>` (harus di hari terpilih); `saringNomor()` mencocokkan babak lewat `SesiLomba::kunciBaris()`.
- [x] Kotak Sesi di formulir saringan (hanya bila ada sesi), tombol keadaan membawa sesi.

## Berkas dan uji

`app/Controllers/Admin/HasilController.php`, view `admin/hasil/index.php`.

Uji: `vendor/bin/phpunit --filter 'JuriWasitCepatTest'`.

## Selesai bila

Uji lulus; di staging, saringan Rabu + Sore hanya menampilkan nomor yang punya babak di sesi sore.
