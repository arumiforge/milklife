# Huruf resmi

Huruf standar PASI untuk dokumen resmi lomba (K290). Lisensinya ditangani penyelenggara acara; berkas ini hanya dipakai aplikasi untuk membuat PDF, tidak disebar.

| Berkas | Isi | Dipakai |
|---|---|---|
| `cour.ttf` | Courier New Regular (Monotype, versi 2.90) | Huruf mono semua PDF resmi lewat `PdfHariLomba::opsiHurufResmi()`: lembar juri resmi, lalu Rekap UPP, Buku Acara, Buku Hasil, dan PDF Hasil Lengkap |
| `cour.otf` | Courier New Regular, bentuk OpenType CFF | Tidak dipakai mPDF (mPDF hanya membaca TTF); tidak ikut image Docker |
| `courbd.ttf` | Courier New Bold, belum ada | Bagian tebal. Selama belum ada, bagian tebal memakai Regular. Cukup taruh berkasnya di sini, tanpa mengubah kode |

Folder ini di luar `public/`, jadi berkas huruf tidak bisa diunduh dari web. Jangan pindahkan ke `public/aset/vendor/`.
