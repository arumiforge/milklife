# F15-36 Jadwal pertandingan admin per hari dengan penjaga versi

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 13, sejajar dengan F15-31 dan F15-35; pasang di malam hari setelah lomba hari itu selesai atau setelah 12 Desember, dan beri tahu panitia (K304 butir 5) |
| Keputusan | K304 butir 5; K270 (pola penjaga versi F15-06) |

## Tujuan

Admin mengubah jadwal satu hari tanpa membuka formulir empat hari sekaligus, dan perubahan jam oleh admin lain tidak pernah tertimpa diam-diam oleh tab lama.

## Latar

Audit kode 7 Desember: `admin/jadwal_pertandingan/index.php` (sekitar baris 293–371, perulangan hari sekitar baris 334) menulis semua babak dan butir empat hari dalam satu formulir yang semua barisnya bisa diubah; satu tombol "Simpan jadwal" mengirim semua baris. `JadwalPertandingan::simpanJadwal` (sekitar baris 446–496) melewati baris yang sama dengan basis data, tetapi tanpa pemeriksaan versi.

## Hasil

- [ ] **Tab hari** di Jadwal pertandingan (gaya tab panel `komponen('tab')`, K247); bawaan hari ini selama lomba, selain itu hari pertama; tab ada di alamat. Formulir dan tombol Simpan hanya berisi baris hari yang tampil; bagian sesi, UPP, unduhan, dan sakelar publik tetap.
- [ ] **Penjaga versi per hari**: formulir membawa sidik data hari itu (seperti `versi` F15-06); simpan ditolak bila jadwal hari itu sudah berubah sejak halaman dibuka, dengan pesan "Jadwal hari ini sudah diubah sejak halaman ini dibuka (oleh <admin> pukul <jam> WIB). Muat ulang halaman, lalu ubah lagi." Perubahan dari impor Excel dan `jadwal:awal --timpa` ikut mengubah versi.
- [ ] Kiriman hanya memuat baris hari itu; baris hari lain tidak pernah diubah oleh simpanan satu hari (uji).
- [ ] Riwayat admin mencatat simpanan seperti sekarang.

## Berkas dan uji

`app/Controllers/Admin/JadwalPertandinganController.php`, `app/Libraries/Hasil/JadwalPertandingan.php`, `app/Views/admin/jadwal_pertandingan/{index,_baris}.php`, `public/aset/js/admin-jadwal-pertandingan.js`. Uji: `vendor/bin/phpunit --filter "JadwalPertandingan|JadwalAwal"`, `npm run bangun`.

## Selesai bila

Uji lulus, termasuk uji baru: simpan satu hari tidak menyentuh hari lain; dua tab, tab pertama menyimpan, tab kedua ditolak dan perubahan tab pertama tetap. Langkah pemasangan ditulis di PROGRES: tab yang dibuka sebelum deploy ikut ditolak sekali, muat ulang.
