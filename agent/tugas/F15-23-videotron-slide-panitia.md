# F15-23 Videotron bergaya slide panitia: judul sederhana, 8 bilah, rasio, dan pratinjau

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba, pengecualian K260 butir 1) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 8, sejajar dengan F15-24; harus terpasang sebelum lomba 9 Desember 07.00 |
| Keputusan | K296 (butir 1–7), K280, K231, K273 |

## Tujuan

Setiap tautan `/layar` tampil persis seperti slide videotron panitia Seri 1, tetapi rapi: logo kiri, satu judul di tengah, 8 bilah biru tua dengan kotak prestasi di kanan, latar oranye untuk hasil dan biru untuk daftar atlet, rasio tetap 16:9. Operator melihat pratinjau setiap slide di daftar `/layar`.

## Latar

Contoh panitia: PDF "Hasil Pertandingan Day 1 MLAC" Seri 1 (22 slide 16:9) dan dua templat kosong (oranye dan biru) yang dikirim pemilik 7 Desember 2026. Tidak masuk repo; ukuran di bawah diambil dari slide itu dan dari mockup yang disetujui pemilik. Isi, tautan, aturan 8 baris, dan pembaruan diam-diam dari F15-19 (K280) tetap; yang berubah gaya, rasio, dan pratinjau.

Ukuran acuan (persen tinggi slide `h` dan lebar slide `w`, tata letak cair dengan unit kontainer):

- Kepala tinggi 16 % h. Logo kiri: kiri 2 % w, atas 1,6 % h, tinggi 12,5 % h. Judul tengah horizontal dan vertikal di kepala, putih, tebal 800, kapital, 5,6 % h, satu baris, lebar paling besar 72 % w; mengecil sampai muat.
- Tabel: kiri dan kanan 1 % w, atas 16,4 % h, bawah 2,6 % h; 8 baris sama tinggi, celah 0,9 % h, garis terang di bawah tiap bilah (putih 85 % untuk latar oranye; biru muda untuk latar biru).
- Bilah `#203a7e`, huruf putih tebal 700 kapital 3,7 % h, tinggi baris 1,08. Kolom perorangan: 5 % w (peringkat/lintasan/urutan, tengah), 8 % w (BIB, tengah, angka tabular), nama 1fr, sekolah 1fr, kotak 14 % w; jarak kolom 1 % w, kanan 1,4 % w. Beregu: 5 % w, sekolah + regu 1fr, kotak 14 % w.
- Kotak tinggi 70 % bilah, sudut 1 % h, `#9ccbee`, huruf `#0f2050` tebal 800 `min(4 % h, 2,3 % w)` angka tabular; kode tanpa prestasi merah `#c81e1e`.
- Latar bawaan: oranye `linear-gradient(180deg, #e05a33, #e66a30 55%, #f6a51e)`, biru `linear-gradient(180deg, #26449a, #2a6cba 55%, #27a6e0)`.

## Hasil

- [ ] Kepala (K296 butir 1): logo acara (logo unggahan atau bawaan, seperti sekarang) di kiri atas dan satu judul di tengah: `HASIL` atau `DAFTAR ATLET` + nama nomor + ` - ` + Putra/Putri/Mix + KU + babak, kapital, misalnya `HASIL LARI 1000 M - PUTRI KU 12 FINAL`. Babak selalu ditulis; heat, kelompok, dan nomor halaman tidak ditulis; label Putra/Putri/Mix/KU/babak mengikuti Pengaturan > Istilah (K273). Klasemen: `KLASEMEN JUARA UMUM KU 8 DAN KU 10`; per KU dan per sesi memakai judul yang setara. Pil, huruf miring, dan logo kanan dihapus. Judul panjang mengecil supaya satu baris dan tidak menimpa logo.
- [ ] Tabel (butir 3 dan 4): selalu 8 bilah sesuai ukuran acuan, tanpa judul kolom dan tanpa garis kolom, isi rata tengah vertikal. Hasil: kolom pertama peringkat angka polos (kosong bila tanpa peringkat). Daftar atlet: lintasan untuk Heat dan lintasan, urutan untuk Start bersama dan Lapangan (K272). Kotak kanan selalu ada: berisi prestasi di Hasil (lapangan tanpa satuan, waktu dari server sesuai F15-24), kosong di Daftar atlet, dan kosong di bilah sisa bila baris kurang dari 8. Tanpa tanda Q/q, CR, dan lencana medali; DNS/DNF/DQ/NM (label Istilah) tampil merah di kotak. Nomor beregu: kolom pertama, sekolah + regu, kotak.
- [ ] Teks panjang: nama dan sekolah paling banyak 2 baris, lalu huruf sel itu mengecil sampai muat (batas bawah boleh sampai sekitar 2 % h); tidak ada teks terpotong atau tumpang tindih di rasio mana pun. Judul dan kotak juga mengecil bila perlu.
- [ ] Klasemen juara umum per KU: kolom peringkat polos, sekolah, emas, perak, perunggu, lalu kotak berisi jumlah; aturan 8 bilah sama. Papan putar `/layar/putar` memakai gaya yang sama (boleh berganti otomatis, K280).
- [ ] Latar (butir 2): bawaan gradien oranye untuk Hasil, klasemen, dan per KU; biru untuk Daftar atlet dan per sesi. Gambar unggahan di Pengaturan > Videotron tetap ada dan menggantikan bawaan di semua slide. Pilihan latar bawaan lama (sapuan kuas diam, adegan Three.js, biru tua polos) dan pengaturannya dihapus; Three.js dan potongan gambar G9-06 yang tidak dipakai lagi dibuang dari halaman layar (berkas vendor boleh tetap bila dipakai di tempat lain). Teks bantuan unggahan disesuaikan.
- [ ] Rasio (butir 5): slide berukuran tetap 16:9 di tengah layar berapa pun ukurannya, sisa layar hitam. Pengaturan > Videotron punya pilihan rasio **16:9 (bawaan), 4:3, 21:9, 32:9, 9:16 tegak, Penuh (ikuti layar)**; disimpan di pengaturan yang ada (tanpa migrasi bila pengaturan berupa kunci-nilai) dan berlaku untuk semua tautan. `?rasio=16:9|4:3|21:9|32:9|9:16|penuh` menimpa untuk satu tautan. Di 9:16 kolom tetap terbaca (huruf mengecil, sekolah boleh di bawah nama). Parameter lama `?susunan=` dan `?baris=` dihapus atau diabaikan; `?skala=` boleh tetap.
- [ ] Pratinjau (butir 7): setiap tautan slide di daftar `/layar` menampilkan gambar kecil slide itu (rasio sesuai pengaturan), dimuat hanya saat masuk layar (misalnya `iframe loading="lazy"` ke alamat slide dengan `?pratinjau=1` yang mematikan pengambilan data berkala, atau gambaran HTML dari data yang sama). Klik gambar atau teks membuka slide di tab baru, bernomor seperti sekarang. Daftar tetap ringan dibuka dengan ratusan slide (periksa di data uji: tanpa ratusan permintaan sekaligus).
- [ ] Tampilan kosong (heat belum dikunci, hasil belum terbit): kepala lengkap, 8 bilah kosong dengan kotak kosong, ditambah satu keterangan besar "Daftar atlet belum ada" atau "Hasil belum ada" di tengah tabel; isi muncul sendiri saat data siap (K280).
- [ ] Alamat dan tautan lama tetap jalan (K280). Sakelar tampil tetap.
- [ ] `alat/uji-layar.mjs` dan uji PHP diperbarui: 8 bilah selalu ada, judul tanpa heat dan pil, kotak kosong di daftar atlet, rasio 16:9 di layar 3840 × 1080 dan 1080 × 1920 (slide tidak meregang), pilihan rasio dan `?rasio=`, pratinjau `?pratinjau=1` tanpa pengambilan berkala, tidak ada teks keluar atau terpotong di semua ukuran uji.
- [ ] Panduan admin hari lomba: bagian videotron menyebut rasio, latar unggahan, dan pratinjau (boleh dicatat untuk penutupan F15-04 bila tidak sempat).

## Berkas dan uji

`app/Libraries/Hasil/{TampilanVideotron,PapanVideotron}.php`, `app/Controllers/LayarController.php`, `app/Controllers/Admin/Pengaturan/VideotronController.php`, `app/Config/Videotron.php`, `app/Views/layar/{index,daftar}.php`, `app/Views/admin/pengaturan/videotron.php`, `public/aset/js/{layar,layar-daftar}.js`, CSS Tailwind layar, `alat/uji-layar.mjs`. Jangan mengubah `Prestasi::tulis()` (milik F15-24); videotron memakai teks prestasi dari server apa adanya. Uji: `vendor/bin/phpunit --filter "Videotron|Layar"`, `npm run uji:layar` (Playwright, `--trace off` bila lewat test runner), `npm run bangun`.

## Selesai bila

Uji lulus; tangkapan layar 1920 × 1080 di PR untuk hasil lari (8 baris, satu DNF), daftar atlet heat (6 atlet + 2 bilah kosong berkotak), hasil beregu, hasil lapangan, klasemen, tampilan kosong, rasio 4:3 dan 9:16, serta daftar `/layar` dengan pratinjau; semuanya sesuai ukuran acuan dan mockup yang disetujui pemilik.

## Catatan

Mockup disetujui pemilik 7 Desember 2026 (K296). Bila latar unggahan lama sudah ada di server, latar itu tetap dipakai; setelah deploy, admin menghapusnya di Pengaturan > Videotron bila ingin latar contoh panitia (tulis di PROGRES sebagai langkah pemasangan).
