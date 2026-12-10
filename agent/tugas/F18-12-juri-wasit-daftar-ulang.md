# F18-12 Juri dan wasit, Daftar ulang

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Halaman juri dan wasit memakai pola panel baru, dan Daftar peserta bisa diunduh banyak nomor sekaligus (K388 butir 5, K392 butir 3). Gelombang 5.

## Hasil

- [ ] Lembar juri, Isian wasit (daftar dan per heat), Rekap UPP tidak termasuk (sudah di Hasil): saringan dan Panduan di kolom kanan (laci di ponsel); pindai, foto lembar, Cetak lembar, dan kamera tetap bekerja di ponsel; bilah menempel `wasit/babak.php:617` tetap atau digantikan F18-06.
- [ ] Daftar peserta (`hari_lomba/daftar_peserta.php:33-48`): kotak centang per nomor dan Pilih semua per KU; bilah "Unduh n nomor terpilih" dengan PDF dan Excel, satu berkas ZIP; unduh semua per KU tetap; unduhan memakai kotak kemajuan K374.
- [ ] Rekap kehadiran (`public/aset/js/daftar-ulang-rekap.js:73-107`, `RekapDaftarUlang::batal()` l.290-325): Batalkan BIB diambil, Batalkan Ikut, dan Batalkan Tidak ikut masuk menu ⋮ baris, konfirmasi tetap (K396 butir 4).
- [ ] Teks bantuan Daftar ulang dan Rekap kehadiran ke Panduan.

## Berkas dan uji

`juri/*`, `wasit/*`, `hari_lomba/daftar_peserta.php`, `DaftarPesertaController.php` (unduhan ZIP baru, `Routes.php`), `hari_lomba/daftar_ulang*.php`.

Uji: `vendor/bin/phpunit --filter 'Juri|Wasit|DaftarPeserta|DaftarUlang'`; periksa di ponsel 360 px.

## Selesai bila

Uji lulus; ZIP berisi nomor terpilih; juri dan wasit tetap nyaman di ponsel.

## Catatan

K388 butir 5, K392 butir 3, K396 butir 4.
