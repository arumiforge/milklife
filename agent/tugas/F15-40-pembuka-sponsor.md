# F15-40 Pembuka halaman depan yang tenang dan bagian Sponsor

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300) |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 14, setelah F15-29, F15-30, dan F15-31 digabung, dan setelah pemilik menyetujui mockup Beranda (K307 butir 5); sejajar dengan F15-37 dan F15-39. Stempel migrasi: `2026-12-08-100000` |
| Keputusan | K307 butir 1, 3, 5; K300 butir 1 dan 6; K191, K179, K180 |

## Tujuan

Layar pertama halaman depan terasa rapi dan premium: judul, satu kalimat, dua tombol, satu foto; dan sponsor acara tampil di semua halaman publik dengan logonya masing-masing.

## Latar

Pembuka sekarang (`beranda/_kepala.php`): foto carousel penuh dengan lapisan biru, art lintasan dan sapuan, logo watermark foto, judul, tagar, keterangan, kotak keadaan, dua tombol, titik slide, keterangan foto, lalu pita fakta tiga kotak. Mockup yang dikirim ke pemilik 8 Desember: `mockup-beranda-desktop.png` dan `mockup-beranda-ponsel.png` (HTML statis koordinator, tidak masuk repo; susunan di bawah).

## Hasil

- [ ] **Pembuka desktop** dua kolom (kiri 1,05fr, kanan 1fr, jarak 48 px) di atas latar putih berkisi abu-abu sangat tipis (garis `#f1f5f9` tiap 48 px): kiri lencana bulat "9–12 Desember 2026 · Supersoccer Arena, Kudus" (dari Data acara), judul Barlow 800 sekitar 76 px tiga baris (kata terakhir oranye, K83), satu kalimat keterangan dari Pengaturan > Halaman depan, tombol kuas utama (Daftar saat buka, Cek Pendaftaran saat tutup) dan tombol kedua "Lihat jadwal lomba" (atau Hasil saat lomba bila sakelar hasil di atas menyala), satu baris keadaan kecil berikon gembok. Kanan: **kolase** kisi 3 kolom × 3 baris (kolom 1fr 1fr 0,9fr; baris sekitar 150, 150, 140 px; jarak 10 px): satu kotak besar 2×2, satu kecil kanan atas, satu tinggi kanan bawah, dua kecil di bawah kotak besar; tiap kotak bersudut 16 px, garis `gray-200`, bayangan halus, `object-fit: cover`, tanpa lapisan warna dan hiasan. Foto carousel tetap berganti: kotak bergiliran mengganti fotonya dengan pudar halus, satu kotak tiap 3 detik (K191), foto tidak tampil ganda bersamaan; jumlah foto kurang dari 5 = kotak dikurangi dengan susunan cadangan. **Keterangan foto tersembunyi** dan muncul (pudar + geser kecil, pita biru tua semi-transparan di bawah foto) saat ditunjuk atau difokus; di ponsel saat disentuh, lalu hilang setelah beberapa detik; pembaca layar tetap membaca keterangan sebagai alt/figcaption. Kurangi gerak: foto tidak berganti otomatis. Titik slide kecil di bawah kolase. Lalu pita fakta satu kotak bergaris tipis bersekat: Hari lomba, Lokasi, Peserta (angka atlet dan sekolah terverifikasi; bila belum ada, Pendaftaran dan batasnya).
- [ ] **Ponsel**: kolase empat kotak (satu besar, dua kanan, satu bawah) di atas, lalu lencana, judul sekitar 46 px, keterangan, tombol bersusun selebar layar, keadaan, pita fakta bersusun. Logo di kanan judul ponsel (K191 butir 4) dihapus.
- [ ] Art hero lama (`hero-kiri`, `hero-sapuan`, `latar-pita`, lengkung) tidak dimuat lagi di pembuka; berkasnya dibiarkan bila dipakai tempat lain. Mode arsip (F15-03) memakai susunan yang sama dengan isi arsip.
- [ ] **Sponsor**: tabel `sponsor` (id, nama, logo, tautan, urutan, tampil, waktu) lewat migrasi `2026-12-08-100000`; Pengaturan > Sponsor (tambah, ubah, hapus dengan konfirmasi, urutkan, sakelar tampil per sponsor, unggah logo PNG/JPG/WEBP/SVG paling besar 1 MB, SVG dibersihkan atau ditolak bila berisi skrip); bagian "Didukung oleh" di `publik_tw.php` tepat di atas kaki di semua halaman publik (tidak di wizard, videotron, bukti): kisi 6 kolom desktop / 3 ponsel, logo tinggi seragam (misalnya 48 px, `object-contain`), alt = nama, tautan opsional di tab baru; bagian tidak tampil bila tidak ada sponsor yang tampil. Logo diunggah admin; repo tidak membawa logo merek sponsor.
- [ ] Teks baru ditulis dengan skill `bahasa-indonesia-plain`.

## Berkas dan uji

`app/Views/beranda/_kepala.php` (pembuka; deret KU tidak diubah), `public/aset/js/carousel-beranda.js` bila perlu, `app/Views/tata_letak/publik_tw.php` (hanya menyisipkan bagian sponsor), view sponsor baru, `app/Controllers/Admin/Pengaturan/SponsorController.php` baru, `app/Models/SponsorModel.php`, migrasi `2026-12-08-100000`, rute admin, butir Pengaturan, gaya di `masukan.css`. Uji: `vendor/bin/phpunit --filter "HalamanDepan|Beranda|Sponsor|ModeArsip|HalamanPublik"`, `npm run bangun`.

## Selesai bila

Uji lulus (termasuk unggah logo, urutan, sembunyi, bagian tidak tampil saat kosong); tangkapan layar PR desktop 1440 dan ponsel 390 sesuai mockup yang disetujui, saat pendaftaran buka, ditutup, dan mode arsip. Langkah pasang di PROGRES: migrasi, lalu admin mengunggah logo sponsor di Pengaturan > Sponsor.
