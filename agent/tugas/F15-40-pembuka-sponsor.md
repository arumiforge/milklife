# F15-40 Pembuka halaman depan yang tenang dan bagian Sponsor

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300) |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 14, setelah F15-29, F15-30, dan F15-31 digabung, dan setelah pemilik menyetujui mockup Beranda (K307 butir 5); sejajar dengan F15-37 dan F15-39. Stempel migrasi: `2026-12-08-100000` |
| Keputusan | K314, K315, K307 butir 1, 3, 5; K300 butir 1 dan 6; K191, K179, K180 |

## Tujuan

Layar pertama halaman depan terasa rapi dan premium: judul, satu kalimat, dua tombol, satu foto; dan sponsor acara tampil di semua halaman publik dengan logonya masing-masing.

## Latar

Pembuka sekarang (`beranda/_kepala.php`): foto carousel penuh dengan lapisan biru, art lintasan dan sapuan, logo watermark foto, judul, tagar, keterangan, kotak keadaan, dua tombol, titik slide, keterangan foto, lalu pita fakta tiga kotak. Mockup yang dikirim ke pemilik 8 Desember: `desain/referensi/mockup-k305-k310/mockup-beranda-desktop.webp`, `mockup-beranda-ponsel.webp`, dan `mockup-kolase-urutan-ganti.webp` (gambar dari HTML statis koordinator; susunan di bawah).

## Hasil

- [ ] **Pembuka desktop** dua kolom (kiri 1,05fr, kanan 1fr, jarak 48 px) di atas latar putih berkisi abu-abu sangat tipis (garis `#f1f5f9` tiap 48 px): kiri judul Barlow 800 sekitar 76 px tiga baris (kata terakhir oranye, K83), satu kalimat keterangan dari Pengaturan > Halaman depan, tombol kuas utama (Daftar saat buka, Cek Pendaftaran saat tutup) dan tombol kedua "Lihat jadwal lomba" (atau Hasil saat lomba bila sakelar hasil di atas menyala). **Tanpa lencana tanggal di atas judul dan tanpa baris keadaan di bawah tombol**: tanggal, tempat, dan keadaan hanya di pita fakta. Kanan: **kolase empat kotak berpotongan miring** dalam bidang sekitar 4:3.6 (posisi absolut dalam persen): kotak 1 besar kiri atas (66 % × 64 %), kotak 2 kanan atas (40 % × 44 %), kotak 3 kanan bawah (46 % × 54 %, mulai 46 % dari atas), kotak 4 kiri bawah (56 % × 34 %). Tepi dalam yang bertemu dipotong diagonal sejajar dengan `clip-path: polygon(...)` (kemiringan sekitar 11°, misalnya kotak 1 `polygon(0 0,100% 0,88% 100%,0 100%)`), celah sekitar 8 px; sudut luar bidang membulat 22 px; dua garis miring kecil (oranye dan biru tua, `skewX(-11deg)`) di celah sebagai aksen. `object-fit: cover`, tanpa lapisan warna, art lintasan, dan sapuan. **Tiap kotak berganti fotonya sendiri**: satu kotak tiap 3 detik dengan pudar halus, urutan kotak bergiliran (misalnya 2, 4, 1, 3), bukan semua kotak berganti bersamaan; foto yang sedang tampil tidak dipakai kotak lain; foto kurang dari 4 = kotak dikurangi dengan susunan cadangan (3 kotak atau 1 foto). Tanpa titik slide. **Keterangan foto tersembunyi** dan muncul (pudar + geser kecil, pita biru tua semi-transparan di bawah foto) saat ditunjuk atau difokus; di ponsel saat disentuh, lalu hilang setelah beberapa detik; pembaca layar tetap membaca keterangan sebagai alt/figcaption. Kurangi gerak: foto tidak berganti otomatis. Lalu pita fakta satu kotak bergaris tipis bersekat: Hari lomba ("9–12 Desember 2026"), Lokasi ("Supersoccer Arena, Kudus"), Pendaftaran (keadaan: Buka sampai tanggal, atau Ditutup berwarna abu-abu), dari Data acara. Kepala sudah tanpa lencana "Pendaftaran ditutup" (F15-30, K310) dan hanya berlogo di tengah; periksa bahwa layar pembuka tidak menampilkan tanggal atau keadaan dua kali, dan ruang atas pembuka pas dengan kepala `fixed`.
- [ ] **Ponsel**: kolase empat kotak yang sama (bentuk potongan miring sama, tinggi sekitar 330 px) di atas, lalu judul sekitar 46 px, keterangan, tombol bersusun selebar layar, pita fakta bersusun. Logo di kanan judul ponsel (K191 butir 4) dihapus. Tidak ada informasi yang tampil dua kali di layar pembuka.
- [ ] **Art lain di halaman depan** (K315): pemisah lintasan di antara bagian (`beranda/_pemisah.php`, `pemisah-lintasan.webp`, `garis-lintasan.webp`) dihapus dan diganti jarak antarbagian biasa; bagian Our Athletes (`beranda/_tokoh.php`) tanpa lembar tokoh G10-01, tanpa `tokoh-a`–`tokoh-e`, dan tanpa latar `tekstur-kertas`, isinya tetap. Kartu KU berart dan latar lintasan di belakang kartu KU tetap. Art lain di situs dan panel tidak disentuh.
- [ ] **Tanpa art Codex di pembuka** (K314): `hero-kiri.webp`, `hero-kiri-ponsel.webp`, `hero-sapuan.webp`, `elemen/garis-kecepatan.webp`, `latar-pita.webp`, `pola/pita-sudut.webp` (di pembuka), tokoh cadangan `tokoh-lari|lompat|lempar.webp`, lengkung, dan logo watermark foto tidak dimuat lagi di pembuka; pita fakta tanpa `tekstur-kertas`. Bila belum ada foto, kolom kolase tidak tampil dan teks serta tombol berdiri satu kolom, tanpa tokoh atau art pengganti. Tombol kuas tetap (K300 butir 1). Berkas yang tidak dipakai di tempat lain boleh dihapus beserta ujinya (`HiasanBerandaTest` dan sejenisnya disesuaikan); yang masih dipakai halaman lain dibiarkan. Mode arsip (F15-03) memakai susunan yang sama dengan isi arsip.
- [ ] **Sponsor**: tabel `sponsor` (id, nama, logo, tautan, urutan, tampil, waktu) lewat migrasi `2026-12-08-100000`; Pengaturan > Sponsor (tambah, ubah, hapus dengan konfirmasi, urutkan, sakelar tampil per sponsor, unggah logo PNG/JPG/WEBP/SVG paling besar 1 MB, SVG dibersihkan atau ditolak bila berisi skrip); bagian "Didukung oleh" di `publik_tw.php` tepat di atas kaki di semua halaman publik (tidak di wizard, videotron, bukti): kisi 6 kolom desktop / 3 ponsel, logo tinggi seragam (misalnya 48 px, `object-contain`), alt = nama, tautan opsional di tab baru; bagian tidak tampil bila tidak ada sponsor yang tampil. Logo diunggah admin; repo tidak membawa logo merek sponsor.
- [ ] Teks baru ditulis dengan skill `bahasa-indonesia-plain`.

## Berkas dan uji

`app/Views/beranda/_kepala.php` (pembuka; deret KU tidak diubah), `app/Views/beranda/{_pemisah,_tokoh}.php` (hanya art, K315), `public/aset/js/carousel-beranda.js` bila perlu, `app/Views/tata_letak/publik_tw.php` (hanya menyisipkan bagian sponsor), view sponsor baru, `app/Controllers/Admin/Pengaturan/SponsorController.php` baru, `app/Models/SponsorModel.php`, migrasi `2026-12-08-100000`, rute admin, butir Pengaturan, gaya di `masukan.css`. Uji: `vendor/bin/phpunit --filter "HalamanDepan|Beranda|Sponsor|ModeArsip|HalamanPublik"`, `npm run bangun`.

## Selesai bila

Uji lulus (termasuk unggah logo, urutan, sembunyi, bagian tidak tampil saat kosong); tangkapan layar PR desktop 1440 dan ponsel 390 sesuai mockup yang disetujui, saat pendaftaran buka, ditutup, dan mode arsip. Langkah pasang di PROGRES: migrasi, lalu admin mengunggah logo sponsor di Pengaturan > Sponsor.
