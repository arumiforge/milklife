# F13-09 Halaman publik: Our Athletes, istilah Lunas, jendela, dan ajakan pasang aplikasi

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Halaman publik setelah pendaftaran selesai terasa hidup dan elegan, jendela selalu terbaca, dan pengunjung diajak memasang aplikasi (K225–K228).

## Hasil

- [x] **Our Athletes** (`beranda/_tokoh.php`): gelembung bergantian (avatar `komponen('avatar')`, nama, sekolah, KU, satu nomor lomba) dari atlet acak pendaftaran Lunas yang tidak bertanda Tidak ikut, jumlah terbatas (misalnya 12, diacak per muat dan disimpan singkat di cache), animasi halus yang mati bila `prefers-reduced-motion`; angka ringkas (atlet, sekolah, nomor lomba) dan tautan ke Peserta; ilustrasi tetap. Tanpa data pribadi lain (NISN, tanggal lahir).
- [x] **Istilah**: "Lunas" tidak tampil di halaman publik umum (halaman depan, Peserta, lencana, wizard, dan lainnya) → "Terverifikasi" atau kalimat tanpa status; tetap di Cek Pendaftaran, bukti PDF, dan admin (K225). Uji yang mencari teks lama disesuaikan.
- [x] **Cek Pendaftaran tanpa avatar** (K229): komponen avatar dibuang dari kartu/tabel atlet Cek Pendaftaran; uji disesuaikan.
- [x] **Jendela keputusan**: halaman depan sekali per jam (simpan waktu, bukan tanggal) (K226).
- [x] **Kontras tombol**: semua tombol di jendela keputusan, pengumuman, dan banner aplikasi terbaca di 1366 px dan 390 px; varian berart punya warna latar padat di bawah gambar kuas, dan teks tidak pernah putih di atas putih/transparan (periksa juga saat gambar kuas tidak ada, hover, fokus, dan mode gelap bila ada).
- [x] **Pasang aplikasi**: tombol menu tampil di semua halaman publik bila didukung; banner kecil di bawah layar setelah jendela pertama ditutup (atau saat buka bila tidak ada jendela), "Pasang" / "Nanti" (3 hari), tidak tampil bila sudah dipasang (`display-mode: standalone`), iPhone menampilkan petunjuk; kartu ajakan di halaman depan, Jadwal, dan Hasil (K227).

## Berkas dan uji

`app/Views/beranda/_tokoh.php`, `_angka.php`, `beranda.php`, pustaka data beranda, `app/Views/komponen/lencana.php`, `app/Views/peserta/*`, `app/Views/cek_pendaftaran/*`, `app/Views/pendaftaran/*`, `app/Views/tata_letak/_jendela_*.php`, `_aplikasi_publik.php`, `publik_tw.php`, `public/aset/js/jendela-keputusan.js`, `aplikasi.js`, `public/aset/tailwind/masukan.css` (blok tombol berart), view Jadwal/Hasil publik (kartu ajakan saja). Uji: `--filter 'Beranda|HalamanDepan|Peserta|Lencana|Jendela|Aplikasi|Pwa|PublikTutup'`.

## Selesai bila

Uji terdampak lulus; halaman depan, Peserta, Jadwal, Hasil dicoba di 1366 px dan 390 px (jendela, banner, gelembung).

## Catatan

Gelombang 3 (setelah F13-03 dan F13-04 tergabung, karena menyentuh beranda dan Jadwal publik). Avatar art: brief Codex `desain/tugas/G12-01-avatar-atlet.md` sudah sesuai permintaan pemilik (unik per KU dan jenis kelamin, gaya art publik); gambar belum dikirim Codex. K204, K225–K229.
