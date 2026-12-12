# F17-58 Isi ulang dan Tambah babak menurut aturan lolos

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 12 Desember 2026 |

## Tujuan

Isi ulang dari babak sebelumnya dan Tambah babak bisa mengisi peserta menurut aturan lolos (kedatangan teratas tiap heat Q + waktu terbaik q, K406), tidak hanya peringkat teratas (K407).

## Hasil

- [x] `HasilLomba::pesertaLolos()` dengan jenis babak tujuan memakai `pesertaLolosAturan()`: aturan dari `AturanLolos::pilih()`, yang lolos dari `AturanLolos::tentukan()`; ditolak bila prestasi sama di batas, hasil belum lengkap, atau tanpa aturan.
- [x] `isiUlangBabak(…, $aturan)` dan pilihan **Cara lolos** di kotak Isi ulang (`admin/hasil/babak.php`), pilihan awal aturan bila babak asal punya aturan; pesan dan Riwayat menyebut "n Q + m q menurut aturan lolos".
- [x] Isian peserta **Menurut aturan lolos dari babak lain** (`ISI_BABAK['aturan']`) di Tambah babak (`admin/hasil/nomor.php`), hanya bila ada aturan, menjadi pilihan awal; daftar aturan yang berlaku (`HasilController::aturanTambah()`).

## Berkas dan uji

`app/Libraries/Hasil/HasilLomba.php`, `Controllers/Admin/HasilController.php`, view `admin/hasil/babak.php`, `admin/hasil/nomor.php`.

Uji: `vendor/bin/phpunit --filter 'IsiUlangAturanLolosTest|KosongkanBabakTest|HasilLombaTest'`.

## Selesai bila

Uji lulus; di staging, Isi ulang Final Lari 60 m dari Penyisihan 2 heat dengan Menurut aturan lolos mengisi 3 teratas tiap heat dan 2 waktu terbaik berikutnya.

## Catatan

- Tanpa migrasi. Mengikuti K406; prestasi sama di batas diputuskan panitia di Susun babak berikut.
