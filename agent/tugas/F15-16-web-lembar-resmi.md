# F15-16 Web: hasil bergaya lembar resmi dan halaman Hasil Lengkap

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 6; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-15 (susunan data dan huruf) |
| Keputusan | K274 butir 6, K278 |

## Tujuan

Pengunjung melihat hasil di web dengan bentuk yang sama dengan PDF Buku Hasil (Hasil Lengkap, F15-15, K294), dan bisa membuka seluruh hasil lomba di satu halaman.

## Hasil

- [ ] Halaman hasil per nomor **bawaan bergaya lembar resmi** (Courier New yang terpasang di perangkat pengunjung, cadangan `monospace`, tanpa berkas huruf di web karena lisensinya bukan untuk disebar, K290; susunan sama dengan PDF F15-15), dengan tombol **Tampilan biasa** yang membuka tampilan sekarang; pilihan pengunjung diingat di peramban.
- [ ] Halaman publik **Hasil Lengkap** (misalnya `/hasil/lengkap`): semua nomor terbit berurutan, daftar isi per hari, tombol unduh Buku Hasil (PDF, F15-15); ikut sakelar halaman Hasil yang ada.
- [ ] Ponsel: lembar resmi tetap utuh dalam bingkai yang bisa digeser ke samping, dengan petunjuk geser; tidak ada kolom yang disembunyikan.
- [ ] Huruf dimuat sendiri (`@font-face`, tanpa CDN), alamat aset bersidik isi (K253).
- [ ] Videotron dan flyer tidak berubah.

## Berkas dan uji

`app/Views/hasil/{nomor,index}.php`, view baru lembar resmi yang memakai ulang data F15-15, `app/Controllers/HasilController.php` (publik), `app/Config/Routes.php`, `app/Libraries/MenuPublik.php`, CSS sumber Tailwind. Uji: `vendor/bin/phpunit --filter "HasilPublik|HasilLengkap|MenuPublik"`, dan uji peramban di lebar ponsel dan desktop.

## Selesai bila

Uji lulus; tangkapan layar desktop dan ponsel di PR; tombol beralih bekerja; halaman Hasil Lengkap hanya berisi nomor terbit.
