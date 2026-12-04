# F14-05 Perbaikan UI/UX publik, wizard, dan halaman Peserta

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Menerapkan saran UI/UX dan aksesibilitas yang tersisa, ketuk untuk menjeda, dan halaman Peserta yang lebih lancar (K237 butir 2, 4, 5, 6; K238; K244).

## Hasil

- [ ] `docker/Caddyfile`: aset `/aset/*` dengan kueri `v=` dikirim `Cache-Control: public, max-age=31536000, immutable`; aset lain di `/aset/` `max-age=86400`. `public/.htaccess` mendapat aturan setara bila memungkinkan.
- [ ] Wizard (`public/aset/js/pendaftaran/langkah.js` dan view langkah): `tandaiIsian` memberi `aria-invalid="true"` dan menautkan pesan lewat `aria-describedby` (id unik); fokus pindah ke isian salah pertama; butir ringkasan galat menjadi tautan ke isiannya; semua dibersihkan saat galat hilang; isian wajib bertanda `aria-required="true"`.
- [ ] Lencana putih di atas oranye memakai `bg-oranye-600` (`pendaftaran/_tertutup.php`, `bantuan/index.php`, dan tempat lain yang sama).
- [ ] Kelas tombol kecil di `app/Libraries/Pendaftaran/KelasTampilan.php` paling sedikit `min-h-11`; label menu bawah ponsel 12 px.
- [ ] Ketuk untuk menjeda carousel pembuka (`carousel-beranda.js`) dan teks berjalan (`teks-berjalan.js`, `_teks_berjalan.php`): ketuk/klik menjeda dan menjalankan lagi, tanpa tombol, tanda kecil "Dijeda" (bisa dibaca pembaca layar lewat `aria-live` sopan). Berhenti saat ditunjuk/difokus dan kurangi gerak tetap. Pola ini dipakai ulang F14-06; tulis di Catatan pelaksana nama atribut dan fungsinya.
- [ ] Halaman Peserta: avatar atlet dihapus dari daftar; saringan (pencarian, KU, jenis kelamin, nomor, sekolah, halaman) bekerja tanpa muat ulang lewat `fetch` ke alamat yang sama yang mengembalikan potongan HTML, alamat diperbarui dengan `history.replaceState` (pencarian) atau `pushState` (pilihan), tombol Kembali memulihkan saringan; tanpa JavaScript tetap formulir biasa. Tombol "Hapus saringan" berbentuk sama dengan tombol sekunder lain, hanya tampil bila ada saringan, dan mengosongkan saringan tanpa muat ulang. Jumlah hasil diumumkan lewat `aria-live`.
- [ ] Uji terdampak disesuaikan; halaman dicoba di 1366 px dan 390 px.

## Berkas dan uji

`docker/Caddyfile`, `public/.htaccess`, `public/aset/js/pendaftaran/langkah.js`, view wizard di `app/Views/pendaftaran/`, `app/Views/bantuan/index.php`, `app/Libraries/Pendaftaran/KelasTampilan.php`, `app/Views/tata_letak/_menu_bawah_publik.php`, `public/aset/js/carousel-beranda.js`, `public/aset/js/teks-berjalan.js`, `app/Views/tata_letak/_teks_berjalan.php`, `app/Views/peserta/`, `public/aset/js/peserta.js`, `app/Controllers/PesertaController.php`, `app/Libraries/PesertaPublik.php`. Jangan menyentuh `IlustrasiBeranda.php` (F14-08) dan `beranda/_tokoh.php` (F14-06). Uji `--filter "Peserta|Pendaftaran|Beranda|TeksBerjalan"`.

## Selesai bila

Uji terdampak lulus; saringan Peserta dicoba dengan tombol Kembali dan tanpa JavaScript.

## Catatan

Pesan pemilik 4 Desember 2026: "perbaikan ui ux dan aksesibilitas no 1–7 semua", "jaga carousel ketuk untuk menjeda", "hilangkan avatar atlet di halaman peserta", "perbaiki tampilan tombol hapus saringan, halaman masih ?q=, lebih seamless".
