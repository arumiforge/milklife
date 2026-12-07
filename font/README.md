# Huruf resmi

Huruf standar PASI untuk dokumen resmi lomba (K290). Lisensinya ditangani penyelenggara acara; berkas ini hanya dipakai aplikasi untuk membuat PDF, tidak disebar.

| Berkas | Isi |
|---|---|
| `cour.ttf` | Courier New Regular (Monotype) |
| `courbd.ttf` | Courier New Bold |
| `couri.ttf` | Courier New Italic |
| `courbi.ttf` | Courier New Bold Italic |
| `cour.otf` | Courier New Regular, bentuk OpenType CFF. Tidak dipakai mPDF (mPDF hanya membaca TTF) dan tidak ikut image Docker |

Keempat TTF dipakai semua PDF resmi lewat `PdfHariLomba::opsiHurufResmi()`: lembar juri resmi, lalu Rekap UPP, Buku Acara, Buku Hasil, dan PDF Hasil Lengkap.

Bila berkas huruf diganti, hapus cache ukurannya di server supaya dibuat ulang: `writable/cache/mpdf/mpdf/ttfontdata/couriernew*` di volume app.

Folder ini di luar `public/`, jadi berkas huruf tidak bisa diunduh dari web. Jangan pindahkan ke `public/aset/vendor/`.
