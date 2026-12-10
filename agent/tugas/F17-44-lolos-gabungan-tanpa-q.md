# F17-44 Babak beberapa heat lolos dari waktu gabungan, tanpa Q

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Semi final atau Final dari babak beberapa heat diisi menurut waktu gabungan semua heat, bukan terbaik tiap heat. Tanda lolos dan kalimat aturan di dokumen mengikutinya: semua q, Q = 0 (K371).

## Hasil

- [x] Logika lolos diperiksa: calon Susun babak berikut dan Peringkat teratas dari babak lain sudah memakai peringkat gabungan semua heat (K336). Tidak ada perubahan.
- [x] `BukuHasil::pasangTanda()`: babak beberapa heat menandai semua yang lolos q, kalimat dari istilah baru `aturan_lolos_gabungan` ("Lolos ke babak berikutnya: {m} prestasi terbaik gabungan semua heat (q)."). Babak satu heat tetap menebak n terbaik (Q) dan m berikutnya (q). Berlaku untuk Buku Hasil (PDF), Hasil Lengkap, dan unduhan hasil yang memakai data Buku Hasil.
- [x] `SeriLintasan::lolosDari()`: babak berperingkat gabungan memberi tanda q, bukan Q. Berlaku untuk halaman heat admin dan publik, bagan, dan videotron. Catatan "Tanda … berarti lolos ke …" di halaman heat admin memakai tanda yang dipakai.
- [x] Istilah internasional: "Qualifying: the {m} best of all heats combined (q) advance."

## Berkas dan uji

`app/Libraries/Hasil/BukuHasil.php`, `app/Libraries/Hasil/SeriLintasan.php`, `app/Libraries/Istilah.php`, `app/Views/admin/seri/babak.php`.

Uji: `BukuHasilTest::testTandaLolosSatuHeatQBeberapaHeatHanyaQKecil`, `testHeatGabunganTandaLolosDanAngin`, `testIstilahInternasional`, `HasilLengkapTest`, `TampilanHasilTest`, `SeriLintasanTest`.

## Selesai bila

Uji lulus; di staging Buku Hasil penyisihan Formula 1 beberapa heat menulis "Lolos ke babak berikutnya: n prestasi terbaik gabungan semua heat (q)." dan semua yang lolos bertanda q.

## Catatan

Permintaan pemilik 10 Desember 2026: "kanga, formula 1: semi final atau final menggunakan waktu terbaik gabungan, jadi waktu semua heat, lalu ambil rankingnya untuk lolos babak berikutnya. aturan mengambil waktu terbaik tiap heat tidak berlaku. cek logika yang ada. juga di dokumen expornya", "teks 1 terbaik tiap heat (Q) dan 3 prestasi terbaik berikutnya (q), harusnya Q itu 0, karena diambil dari q". Pilihan pemilik: semua nomor ber-heat; kalimat hanya q.

Tanpa migrasi.
