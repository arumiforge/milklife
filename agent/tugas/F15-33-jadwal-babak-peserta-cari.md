# F15-33 Jadwal, halaman babak, Peserta, dan cari atlet

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 12, sejajar dengan F15-30 dan F15-32 |
| Keputusan | K303 butir 4, 5, 6, 7, 8, 9; K266 |

## Tujuan

Orang tua langsung melihat acara yang sedang berlangsung, menemukan nama anaknya di heat dan hasil, dan berpindah dari Peserta ke heat atau hasil nomor lombanya dengan satu ketukan.

## Latar

Audit kode 7 Desember: `/jadwal/<hari>` 25–45 baris per hari tanpa saring KU atau lompat ke acara sekarang; baris yang sedang berlangsung hanya diwarnai di tabel desktop. `/jadwal/<id>` menulis setiap heat (sampai sekitar 6 heat, 60 nama) lalu "Alur babak" (`seri/_bagan.php`) menulis semua babak dengan semua nama lagi, sehingga halaman ponsel bisa lebih dari 130 baris. Peserta: lencana nomor lomba hanya teks, paginasi hanya Sebelumnya/Berikutnya.

## Hasil

- [ ] **Jadwal**: tombol **Sekarang** (tampil hanya pada hari lomba di tab hari ini) menggulir ke acara yang sedang berlangsung, atau acara berikutnya, dan menyorotnya di kartu ponsel dan tabel desktop; chip saring KU (Semua, KU 8 … KU 18) menyembunyikan baris KU lain tanpa memuat ulang, baris UPP dan ISHOMA tetap tampil. Kartu ponsel acara yang sedang berlangsung diberi sorotan yang sama dengan baris desktop.
- [ ] **Halaman babak** (`seri/babak.php`, `seri/_bagan.php`): "Alur babak" hanya menulis tiap babak (nama, jam, keadaan, jumlah atlet atau heat) dan, setelah hasil terbit, yang lolos; daftar nama lengkap tidak diulang. Ada tautan lompat antar-heat bila heat lebih dari 2.
- [ ] **Cari atlet** di halaman babak dan halaman hasil satu nomor (`hasil/nomor.php`): satu kotak cari nama, BIB, atau sekolah yang menyorot baris yang cocok, membuka heat yang tertutup, dan menggulir ke kecocokan pertama, dengan jumlah kecocokan ("2 atlet ditemukan") dan tombol berikutnya; satu skrip bersama (misalnya `public/aset/js/cari-atlet.js`). Tanpa skrip kotak tidak tampil.
- [ ] **Peserta**: lencana nomor lomba di kartu dan tabel menaut ke halaman babak terdekat nomor itu (atau hasil bila sudah terbit); paginasi bernomor dengan elipsis (1 2 3 … 83), Sebelumnya dan Berikutnya, halaman aktif `aria-current`, alamat tetap memakai kueri saringan yang ada.
- [ ] Kartu ajakan pasang aplikasi di `jadwal/index.php` dihapus (K300 butir 3).
- [ ] Target jangkar di halaman ini memakai `scroll-margin-top`.

## Berkas dan uji

`app/Views/jadwal/index.php`, `JadwalController` (data saja), `app/Views/seri/{babak,_bagan}.php`, `SeriController` (publik) bila perlu, `app/Views/hasil/nomor.php` (hanya kotak cari), `app/Views/peserta/{index,_hasil,_kartu}.php`, `App\Libraries\PesertaPublik` (tautan nomor dan paginasi), JS baru `cari-atlet.js` dan tambahan di `tabel-publik.js` atau `peserta.js`, gaya bagian sendiri `masukan.css`. Jangan menyentuh `hasil/{index,lengkap,klasemen}.php` (F15-32). Uji: `vendor/bin/phpunit --filter "Jadwal|Seri|Peserta|HasilLomba"`, `npm run bangun`.

## Selesai bila

Uji lulus, termasuk uji baru: Alur babak tanpa nama atlet, lencana Peserta bertautan, paginasi bernomor; tangkapan layar PR ponsel 390: Jadwal dengan Sekarang dan chip KU, halaman babak dengan cari menemukan satu atlet, Peserta dengan paginasi.
