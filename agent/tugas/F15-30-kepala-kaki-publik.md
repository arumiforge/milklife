# F15-30 Kepala satu bilah dan kaki tiga kolom di halaman publik

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 12, setelah F15-29 digabung (gaya halaman depan dan ruang bawah kaki), sejajar dengan F15-32 dan F15-33 |
| Keputusan | K300 butir 4, 6, dan 7; K154, K168, K230 |

## Tujuan

Halaman publik di layar lebar punya satu bilah atas yang ramping dan tidak sesak, dan kaki halaman yang lengkap dan rapi tempat Masuk panitia, media sosial, kontak, dan logo sponsor berada.

## Latar

Sekarang layar lg ke atas punya dua bilah: bilah utilitas biru tua (Aktifkan notifikasi, Bagikan, Unduhan, Bantuan, Tanya panitia, Masuk panitia, ikon media sosial; butirnya dipilih admin di Pengaturan > Halaman Depan, K154) dan menu putih (Beranda, Peserta, Cek Pendaftaran, tombol "Pendaftaran ditutup" bergaris yang tampak bisa diklik). Kaki satu baris berisi teks kaki ("Developed by : Mr. F" di produksi) dan logo Djarum, dengan pita abu-abu kosong di atasnya.

## Hasil

- [ ] **Satu bilah** di layar lg ke atas (`tata_letak/publik_tw.php`), tinggi 64–72 px, lengket di atas, latar putih semi-transparan berkabur (`backdrop-blur`), garis bawah tipis. Kiri: merek (`_merek.php`). Tengah: Beranda, Jadwal, Hasil, Peserta, Bantuan (butir yang halamannya mati tidak tampil; urutan dari `App\Libraries\MenuPublik`). Kanan: tombol Cek Pendaftaran; saat pendaftaran buka tombol Daftar seperti sekarang, saat ditutup **lencana abu-abu bergembok "Pendaftaran ditutup"** yang bukan tautan atau tombol (lencana ini tidak tampil di halaman depan karena pita fakta pembuka sudah menampilkan keadaan pendaftaran, K307: informasi tidak diulang dalam satu layar); lalu tombol **Lainnya** yang membuka menu turun berisi Unduhan, Galeri (bila menyala), Tanya panitia (WA), Bagikan (membuka panel Bagikan yang ada), Aktifkan notifikasi, dan Pasang aplikasi (bila belum terpasang). Menu turun bisa dipakai dengan papan ketik (Esc menutup, fokus kembali ke tombol), `aria-expanded`, dan tertutup saat klik di luar.
- [ ] **Bilah utilitas biru dihapus.** Pilihan butir bilah atas di Pengaturan > Halaman Depan (K154) dipakai untuk isi menu Lainnya; butir Masuk panitia dan media sosial tidak lagi di bilah atas. Teks bantuan pengaturan disesuaikan. Tanpa migrasi.
- [ ] Tablet dan ponsel (di bawah lg) tetap: kepala dengan tombol menu kanan, laci kanan (K168), menu bawah (K230). Laci tetap berisi Masuk panitia.
- [ ] **Kaki tiga kolom** berlatar biru tua (`primary-900` atau warna biru tua yang ada) dengan teks terang, kontras WCAG AA: (1) nama acara, seri, dan logo penyelenggara/sponsor utuh (logo kaki yang ada, K84, di atas latar terang kecil bila logonya gelap); (2) tautan publik yang menyala dan **Masuk panitia**; (3) kontak WA narahubung, ikon media sosial dari Pengaturan > Kontak, dan "© 2026 <nama acara>". Teks kaki admin (`IsiHalamanDepan::kaki()`) tampil kecil di baris paling bawah. Di ponsel bersusun dan rata tengah (K168 butir 9), dengan ruang bawah untuk menu bawah dan tombol Sobat.
- [ ] Pita abu-abu kosong di atas kaki dihapus (periksa jarak bawah `main` dan pemisah terakhir di semua halaman publik).
- [ ] Jangkar dan judul yang dilompati tidak tertutup bilah lengket: `scroll-margin-top` setinggi bilah untuk target jangkar publik.
- [ ] Halaman yang tidak memakai kepala publik (wizard, videotron, bukti, panel) tidak berubah.

## Berkas dan uji

`app/Views/tata_letak/publik_tw.php`, `app/Views/tata_letak/{_merek,_lencana_tutup}.php` bila perlu, `App\Libraries\MenuPublik`, `IsiHalamanDepan::kaki()` (data saja), `app/Views/admin/pengaturan/halaman_depan*` dan `public/aset/js/admin-pengaturan-halaman-depan.js` (teks), `public/aset/js/menu-publik.js`, gaya kepala dan kaki di `public/aset/tailwind/masukan.css` (bagian sendiri). Jangan menyentuh `komponen/tombol.php`, `_asisten.php`, `_aplikasi_publik.php` (F15-31) dan `beranda/` (F15-29). Uji: `vendor/bin/phpunit --filter "HalamanPublik|MenuPublik|TataLetak|BerandaPengaturan"`, `npm run bangun`.

## Selesai bila

Uji lulus (uji yang memeriksa `data-bilah-atas` diperbarui ke penanda baru); tangkapan layar PR desktop 1440 (bilah, menu Lainnya terbuka, kaki) dan ponsel 390 (kaki); pemeriksaan papan ketik menu Lainnya.

## Catatan

Teks kaki "Developed by : Mr. F" adalah isian admin; panitia boleh menggantinya di panel.
