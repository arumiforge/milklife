# Huruf resmi

Huruf standar PASI untuk dokumen resmi lomba (K290). Lisensinya ditangani penyelenggara acara; berkas ini hanya dipakai aplikasi untuk membuat PDF, tidak disebar.

| Berkas | Isi |
|---|---|
| `cour.ttf` | Courier New Regular (Monotype) |
| `courbd.ttf` | Courier New Bold |
| `couri.ttf` | Courier New Italic |
| `courbi.ttf` | Courier New Bold Italic |
| `cour.otf` | Courier New Regular, bentuk OpenType CFF. Tidak dipakai mPDF (mPDF hanya membaca TTF) dan tidak ikut image Docker |
| `Caladea-Regular.ttf`, `Caladea-Bold.ttf`, `Caladea-Italic.ttf`, `Caladea-BoldItalic.ttf` | Caladea (The Caladea Project Authors), huruf kaki Buku Acara dan Buku Hasil (K294). Berlisensi SIL Open Font License 1.1, teks lisensinya di `OFL-Caladea.txt` |

Keempat TTF Courier New dipakai semua PDF resmi lewat `PdfHariLomba::opsiHurufResmi()`: lembar juri resmi, lalu Rekap UPP, Buku Acara, dan Buku Hasil (Hasil Lengkap).

Caladea dipakai lewat `BingkaiBuku::opsiHuruf()` (nama mPDF `caladea`), hanya untuk kaki "n | N A M A  A C A R A" kedua buku.

Bila berkas huruf diganti, hapus cache ukurannya di server supaya dibuat ulang: `writable/cache/mpdf/mpdf/ttfontdata/couriernew*` (atau `caladea*`) di volume app.

Folder ini di luar `public/`, jadi berkas huruf tidak bisa diunduh dari web. Jangan pindahkan ke `public/aset/vendor/`.
