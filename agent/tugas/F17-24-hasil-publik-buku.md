# F17-24 Hasil publik tanpa komponen Trilomba, kartu dipisah, Hasil Lengkap bergaya buku

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Pengunjung tidak lagi melihat nomor komponen Trilomba yang tidak punya juara, langsung tahu nomor mana yang sudah punya juara, dan membaca Hasil Lengkap seperti buku dengan daftar isi di samping (K349).

## Hasil

- [x] Nomor komponen Trilomba keluar dari halaman Hasil (kartu, Terbaru), Hasil Lengkap, Buku Hasil PDF publik, dan Baru diterbitkan halaman depan; nomor Event publik rapat (`BukuHasil::data(…, $tanpaKomponen)`, `HasilLomba::tanpaKomponen()`, `idKomponen()`).
- [x] `hasil/<id>` dan `hasil/<id>/(pdf|excel)` nomor komponen dialihkan ke Trilomba gabungan bila terbit, selain itu tidak ditemukan; Lihat hasil di Jadwal publik menaut ke Trilomba gabungan, Hasil menyusul sebelum terbit.
- [x] Buku Hasil PDF publik bertembolok sendiri (`buku-hasil-publik_…`), panel tetap lengkap.
- [x] Halaman Hasil: per KU bagian Sudah ada juara, Juara belum ditetapkan, Tidak dilombakan.
- [x] Hasil Lengkap: dua kolom di layar lebar (daftar isi lengket dan bisa digulir, cari dan Buka/Tutup semua di bawahnya, lembar tanpa batas `max-w-5xl`), daftar isi urut nomor, menyala mengikuti bagian yang dibaca, pencarian ikut menyaring daftar isi.

## Berkas dan uji

`HasilController`, `JadwalController`, `HasilLomba`, `BukuHasil`, `LembarResmi` (`daftarPerHari()` dihapus), `IsiHalamanDepan`, view `hasil/index.php`, `hasil/lengkap.php`, `hasil/lembar_resmi/_bingkai.php`, `jadwal/index.php`, `public/aset/js/hasil-publik.js`, blok F17-24 `public/aset/tailwind/masukan.css`.

Uji: `vendor/bin/phpunit --filter 'GabunganNomorTest|HasilLengkapTest'`.

## Selesai bila

Uji lulus; di staging, Trilomba putra KU 12 tampil di Hasil tanpa nomor komponennya, `hasil/<id komponen>` membuka Trilomba, dan Hasil Lengkap di laptop menampilkan daftar isi di kiri yang menyala saat digulir.

## Catatan

- Tanpa migrasi. Nomor Event di Hasil Lengkap dan Buku Hasil publik bisa berbeda dari Buku Hasil panel karena komponen tidak dihitung.
