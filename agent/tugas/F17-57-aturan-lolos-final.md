# F17-57 Aturan lolos ke Final: kedatangan tiap heat (Q) + waktu terbaik (q)

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 12 Desember 2026 |

## Tujuan

Panitia tidak lagi menghitung sendiri siapa yang lolos ke Final lari 60–400 m dari babak beberapa heat: Susun babak berikut mengusulkan kedatangan teratas tiap heat (Q) dan waktu terbaik (q) menurut aturan yang bisa diubah di panel (K406).

## Hasil

- [x] `Config/LolosBabak` (`aturan` JSON, kosong = bawaan) dan `Hasil/AturanLolos` (`semua()`, `simpan()`, `pilih()`, `cocok()`, `jarak()`, `tentukan()`, `periksa()`, `keIsian()`, `teks()`, `teksLolos()`, `BAWAAN`).
- [x] Pengaturan > Aturan lolos (`admin/pengaturan/aturan-lolos`, simpan, Pakai aturan bawaan) di kelompok Hasil lomba.
- [x] Susun babak berikut: kotak aturan per jenis babak tujuan, tanda Q/q usulan per calon, centang awal dari usulan bila babak tujuan kosong, tombol Centang menurut aturan, waktu sama di batas ditandai Prestasi sama dan tidak dicentang (`SeriLintasan::usulLolos()`, `susun-babak.js`).
- [x] Tanda lolos Q untuk kedatangan 1 sampai n di heat, q sisanya, kalimat `aturan_lolos` (`SeriLintasan::lolosDari()`, `BukuHasil::pasangTanda()`); tanpa aturan tetap semua q (K371).

## Berkas dan uji

`app/Config/LolosBabak.php`, `Libraries/Hasil/AturanLolos.php`, `SeriLintasan.php`, `BukuHasil.php`, `Controllers/Admin/Pengaturan/AturanLolosController.php`, `BerandaPengaturanController.php`, `Admin/SeriController.php`, `Config/Routes.php`, view `admin/pengaturan/aturan_lolos.php`, `admin/pengaturan/index.php`, `admin/seri/susun.php`, `public/aset/js/susun-babak.js`.

Uji: `vendor/bin/phpunit --filter 'HasilAturanLolosTest|SeriLintasanTest|BukuHasilTest|HasilLengkapTest|TampilanHasilTest|BerandaPengaturanTest'`.

## Selesai bila

Uji lulus; di staging, Susun babak berikut Lari 60 m dari Penyisihan 2 heat ke Final mencentang 3 teratas tiap heat (Q) dan 2 waktu terbaik berikutnya (q).

## Catatan

- Tanpa migrasi (pengaturan di tabel `settings`). Final yang sudah disusun tidak berubah; tanda Q/q di hasil langsung mengikuti aturan.
- Isi ulang dari babak sebelumnya (K341) tetap memakai peringkat teratas, tanpa aturan lolos.
