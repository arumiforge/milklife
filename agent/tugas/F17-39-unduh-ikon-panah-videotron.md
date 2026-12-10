# F17-39 Ikon unduh publik tanpa bingkai, panah antar-heat di videotron, Daftar atlet tanpa kotak kosong

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Unduhan di web publik cukup ikon tanpa bingkai tombol; operator videotron bisa pindah heat dengan papan ketik atau remote presentasi; slide Daftar atlet tanpa kolom kotak kosong di kanan (K365).

## Hasil

- [x] Jadwal: baris Unduh berisi ikon PDF (pilihan kertas tetap) dan ikon JPG; menu beberapa gambar dibuka dari ikon JPG berpanah. Nama lengkap di `aria-label`, label kecil saat disentuh kursor.
- [x] `komponen('tombol_unduh')` di web publik (Jadwal, hasil nomor, Klasemen): ikon `size-7` tanpa garis dan latar, latar abu tipis saat disentuh kursor, area sentuh 44 px. Panel admin tidak berubah.
- [x] Videotron tampilan tetap: data JSON membawa `navigasi.sebelum`/`navigasi.sesudah` (`TampilanVideotron::navigasi()`). Daftar atlet dan Hasil satu acara mengikuti deret tombol di daftar `/layar` (halaman berikutnya, lalu heat berikutnya; Hasil sampai Hasil gabungan); tampilan lain per halaman; tidak memutar di ujung. Alamat lama `heat`/`seri` hanya halamannya sendiri; rangkaian satu hari `navigasi` kosong (punya putaran sendiri).
- [x] `layar.js`: di tampilan tetap Panah kanan, Page Down, Spasi membuka `navigasi.sesudah`; Panah kiri, Page Up membuka `navigasi.sebelum`; parameter alamat (`?rasio=`, `?skala=`) ikut.
- [x] Slide Daftar atlet (berisi dan kosong) tanpa sel `vt-kotak`; `data-tanpa-kotak` memberi nama dan sekolah sisa lebarnya, juga di slide tegak.

## Berkas dan uji

`app/Views/komponen/tombol_unduh.php`, `app/Views/jadwal/index.php`, `app/Libraries/Hasil/TampilanVideotron.php`, `public/aset/js/layar.js`, `public/aset/tailwind/masukan.css` (blok F15-23 videotron), `alat/uji-layar.mjs`.

Uji: `vendor/bin/phpunit --filter '/(TampilanVideotronTest|PapanVideotronTest|FlyerJpgTest|HasilLombaTest|KomponenTampilanTest|KertasPdfTest|JadwalPertandinganTest|PdfKertasKepalaKakiTest)/'`, `npm run uji:layar`.

## Selesai bila

Uji lulus; di staging tampilan tetap Daftar atlet heat 1 pindah ke heat 2 dengan panah kanan, slidenya tanpa kotak kosong di kanan, dan ikon unduh Jadwal tanpa bingkai.

## Catatan

Permintaan pemilik 10 Desember 2026: "publik unduhan tombol jpg pdf, sebaiknya cukup ikon tanpa button. videotron antar heat bisa berpindah dengan arrow, cek logika sekarang tidak bisa, juga untuk daftar atlet ketika mau mulai tidak ada kotak isian kosong di kolom terakhir."

Logika lama: `layar.js` sengaja mengabaikan panah di tampilan tetap (K280, satu tautan satu tampilan); panah hanya berlaku di papan putar dan Semua hasil hari ini.

Tombol berteks Unduh Buku Hasil di Hasil Lengkap tidak diubah (bukan tombol PDF/JPG berlabel format).
