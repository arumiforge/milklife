# F18-05 Kerangka tiga kolom, laci kanan, Panduan, dan tab bertingkat

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Panel punya kerangka halaman baru: menu kiri, isi, kolom kanan (laci di bawah 1280 px), tempat Panduan, dan tiga gaya navigasi, siap dipakai halaman di gelombang berikutnya (K388, K389). Gelombang 3, setelah F18-04 disetujui.

## Hasil

- [ ] Tata letak `app/Views/tata_letak/admin_tw.php` menerima isi kolom kanan dari view (bagian bernama, misalnya `$this->section('kanan')` atau helper `kolom_kanan([...])`) dengan empat slot berurutan: Sub menu, Panduan, Ringkasan dan keadaan, Tautan terkait dan unduhan; slot kosong tidak tampil; halaman tanpa isi kanan tetap selebar sekarang.
- [ ] ≥1280 px: kolom kanan tetap di samping isi, bisa dilipat; menu kiri tetap bisa diciutkan; kedua pilihan diingat per perangkat (`localStorage`). <1280 px: tombol di kepala halaman ("Panduan", "Menu bagian ini") membuka laci dari kanan, bisa ditutup Esc dan klik luar, fokus terjaga.
- [ ] Komponen laci kanan umum (`komponen('laci', …)`) yang juga dipakai untuk formulir sekunder (Sesi, Impor) dan rincian baris tabel.
- [ ] Pola Panduan: teks bantuan halaman ditulis di slot Panduan; peringatan penting tetap satu baris berwarna di tempat (`komponen('peringatan')`). `panel-ringkas.js` (Selengkapnya) hanya untuk isi sel tabel dan kartu data, bukan paragraf penjelasan.
- [ ] Tab tingkat 1 bergaris bawah (baris tab tata letak, `admin_tw.php:205-213`, dan `komponen('tab')`), pil tingkat 2, dan tombol segmen tingkat 3; halaman lama yang memakai `komponen('tab')` tetap jalan.
- [ ] Juri dan wasit memakai kerangka yang sama (K388 butir 5); tampilan ponsel isian per heat tetap nyaman.
- [ ] Halaman gaya `admin/gaya` menampilkan komponen baru.
- [ ] `agent/ATURAN.md`: baris K174 (l.138, Selengkapnya), K247 (l.194, tab satu gaya), K232 (l.180, pil seragam), dan K305 (l.204) diganti sesuai K388 dan K389.

## Berkas dan uji

`tata_letak/admin_tw.php`, `app/Views/komponen/` (laci, tab, segmen, kolom kanan), `public/aset/tailwind/masukan.css`, skrip baru `public/aset/js/kolom-kanan.js`, `panel-ringkas.js`, `admin/gaya.php`, `agent/ATURAN.md`.

Uji: `vendor/bin/phpunit --filter 'TataLetak|Komponen|Gaya|KepalaKeamanan|MenuAdmin'`; periksa di peramban pada 1440, 1280, 1024, dan 360 px tanpa pelanggaran CSP.

## Selesai bila

Uji lulus; satu halaman contoh (misalnya Akun) memakai kolom kanan dan laci di semua ukuran layar.

## Catatan

K388, K389. Berbagi `admin_tw.php` dengan F18-06 dan F18-07: gelombang 3 dikerjakan berurutan F18-05 lalu F18-06 dan F18-07 sejajar, atau satu agen.
