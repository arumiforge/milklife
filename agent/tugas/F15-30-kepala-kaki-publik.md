# F15-30 Kepala logo tengah yang berubah saat digulir dan kaki tiga kolom di halaman publik

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 12, setelah F15-29 digabung (gaya halaman depan dan ruang bawah kaki), sejajar dengan F15-32 dan F15-33 |
| Keputusan | K310 (menggantikan susunan bilah K300 butir 4); K300 butir 4, 6, dan 7; K154, K168, K230 |

## Tujuan

Halaman publik punya kepala yang tenang dengan logo di tengah dan berubah menjadi kapsul melayang saat digulir, dan kaki halaman yang lengkap dan rapi tempat Masuk panitia, media sosial, kontak, dan logo sponsor berada.

## Latar

Sekarang layar lg ke atas punya dua bilah: bilah utilitas biru tua (Aktifkan notifikasi, Bagikan, Unduhan, Bantuan, Tanya panitia, Masuk panitia, ikon media sosial; butirnya dipilih admin di Pengaturan > Halaman Depan, K154) dan menu putih (Beranda, Peserta, Cek Pendaftaran, tombol "Pendaftaran ditutup" bergaris yang tampak bisa diklik). Kaki satu baris berisi teks kaki ("Developed by : Mr. F" di produksi) dan logo Djarum, dengan pita abu-abu kosong di atasnya.

## Hasil

- [ ] **Kepala logo tengah, posisi atas** (layar lg ke atas, `tata_letak/publik_tw.php`; mockup `mockup-header-desktop.png` yang disetujui pemilik): bilah `fixed` penuh tanpa garis dan tanpa latar (menyatu dengan halaman), tinggi bilah sekitar 84 px (tidak ikut membesar karena logo), kisi tiga kolom `1fr auto 1fr` dalam wadah 1200 px. Kiri: Beranda, Jadwal, Hasil, Peserta, Bantuan (butir yang halamannya mati tidak tampil; urutan dari `App\Libraries\MenuPublik`; butir aktif tebal biru tua, `aria-current`). Tengah: **hanya logo acara, besar dan jelas** (`logo.webp` sekitar 104 px, rata atas di bilah dan menjuntai ke bawah bilah seperti lencana, bayangan halus `drop-shadow`, tidak menambah tinggi bilah, tautan ke Beranda, alt nama acara), tanpa tulisan nama dan seri. Kanan: tombol Cek Pendaftaran (biru tua), saat pendaftaran buka ditambah tombol Daftar, lalu tombol **Lainnya** (putih bergaris) yang membuka menu turun berisi Unduhan, Galeri (bila menyala), Tanya panitia (WA), Bagikan (membuka panel Bagikan yang ada), Aktifkan notifikasi, dan Pasang aplikasi (bila belum terpasang). Menu turun bisa dipakai dengan papan ketik (Esc menutup, fokus kembali ke tombol), `aria-expanded`, dan tertutup saat klik di luar. **Tanpa lencana "Pendaftaran ditutup"** di kepala (K310 butir 4).
- [ ] **Kapsul saat digulir**: setelah halaman digulir lebih dari sekitar 24 px (skrip kecil dengan `IntersectionObserver` pada penanda di atas halaman atau `scroll` ber-`requestAnimationFrame`, menambah kelas pada kepala), bilah menyusut menjadi kapsul melayang: lebar paling banyak sekitar 1040 px di tengah, 12 px dari atas, tinggi sekitar 60 px, latar biru tua semi-transparan (`rgba(11,31,68,.86)`) dengan `backdrop-blur`, sudut bulat penuh, bayangan halus; teks menu terang (aktif putih), logo tetap besar sekitar 76 px dan menjuntai keluar dari tepi bawah kapsul (bayangan halus `drop-shadow`), Cek Pendaftaran putih berteks biru tua, Lainnya bergaris putih tipis, keduanya bulat penuh. Transisi sekitar 0,35 detik; tanpa transisi bila kurangi gerak. Kembali ke bilah penuh saat halaman di atas lagi. Tanpa JavaScript kepala tetap tampil dalam bentuk posisi atas berlatar putih. Kontras teks AA di kedua keadaan, juga di atas foto.
- [ ] **Bilah utilitas biru dihapus.** Pilihan butir bilah atas di Pengaturan > Halaman Depan (K154) dipakai untuk isi menu Lainnya; butir Masuk panitia dan media sosial tidak lagi di bilah atas. Teks bantuan pengaturan disesuaikan. Tanpa migrasi.
- [ ] **Tablet dan ponsel** (di bawah lg; mockup `mockup-header-ponsel.png`): kepala tinggi sekitar 72 px, kisi `44px 1fr 44px`: slot kiri kosong, **logo di tengah** sekitar 84 px yang menjuntai ke bawah bilah, tombol menu di kanan membuka laci kanan (K168). Setelah digulir menjadi kapsul putih semi-transparan berkabur 8–10 px dari tepi, tinggi sekitar 56 px, logo sekitar 66 px yang menjuntai keluar dari tepi bawah kapsul, tombol menu biru tua berikon putih. Menu bawah (K230) tetap. Laci tetap berisi Masuk panitia.
- [ ] **Kaki tiga kolom** berlatar biru tua (`primary-900` atau warna biru tua yang ada) dengan teks terang, kontras WCAG AA: (1) nama acara, seri, dan logo penyelenggara/sponsor utuh (logo kaki yang ada, K84, di atas latar terang kecil bila logonya gelap); (2) tautan publik yang menyala dan **Masuk panitia**; (3) kontak WA narahubung, ikon media sosial dari Pengaturan > Kontak, dan "© 2026 <nama acara>". Teks kaki admin (`IsiHalamanDepan::kaki()`) tampil kecil di baris paling bawah. Di ponsel bersusun dan rata tengah (K168 butir 9), dengan ruang bawah untuk menu bawah dan tombol Sobat.
- [ ] Pita abu-abu kosong di atas kaki dihapus (periksa jarak bawah `main` dan pemisah terakhir di semua halaman publik).
- [ ] Isi pertama halaman diberi ruang atas setinggi bilah penuh (kepala `fixed`) dan tidak tertimpa ujung logo yang menjuntai (periksa judul pertama Jadwal, Hasil, Peserta, Bantuan di desktop dan ponsel), dan jangkar serta judul yang dilompati tidak tertutup kapsul: `scroll-margin-top` setinggi kapsul ditambah jarak untuk target jangkar publik.
- [ ] Halaman yang tidak memakai kepala publik (wizard, videotron, bukti, panel) tidak berubah.

## Berkas dan uji

`app/Views/tata_letak/publik_tw.php`, `app/Views/tata_letak/{_merek,_lencana_tutup}.php` bila perlu (lencana tutup tidak dipakai lagi di kepala; di laci ponsel tetap), skrip kecil kepala `public/aset/js/kepala-publik.js` (baru) atau di `menu-publik.js`, `App\Libraries\MenuPublik`, `IsiHalamanDepan::kaki()` (data saja), `app/Views/admin/pengaturan/halaman_depan*` dan `public/aset/js/admin-pengaturan-halaman-depan.js` (teks), `public/aset/js/menu-publik.js`, gaya kepala dan kaki di `public/aset/tailwind/masukan.css` (bagian sendiri). Jangan menyentuh `komponen/tombol.php`, `_asisten.php`, `_aplikasi_publik.php` (F15-31) dan `beranda/` (F15-29). Uji: `vendor/bin/phpunit --filter "HalamanPublik|MenuPublik|TataLetak|BerandaPengaturan"`, `npm run bangun`.

## Selesai bila

Uji lulus (uji yang memeriksa `data-bilah-atas` diperbarui ke penanda baru); tangkapan layar PR desktop 1440 (bilah, menu Lainnya terbuka, kaki) dan ponsel 390 (kaki); pemeriksaan papan ketik menu Lainnya.

## Catatan

Teks kaki "Developed by : Mr. F" adalah isian admin; panitia boleh menggantinya di panel.
