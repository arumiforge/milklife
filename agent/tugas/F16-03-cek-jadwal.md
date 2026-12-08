# F16-03 Halaman Cek Jadwal: cari jadwal atlet

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 1, sejajar dengan F16-11 dan F16-01 |
| Keputusan | K319 butir 1, K317; K303, K266, K225, K244, F15-33, F15-41 |

## Tujuan

Orang tua, guru, dan atlet mengetik nama, BIB, atau sekolah lalu langsung melihat kapan dan di mana atlet itu bertanding.

## Hasil

- [ ] Rute publik `cek-jadwal` (GET), Tailwind `publik_tw`, pita judul bersama (`_judul_halaman_tw`), 404 selama sakelar `HalamanDepan.tampil_jadwal` mati. Alamat cari `?cari=` tetap bisa dibagikan (ikuti pola alamat bersih F15-41 bila ada aturan untuk kueri cari).
- [ ] Satu kotak cari (nama atlet, BIB, atau nama sekolah; paling sedikit 3 huruf untuk nama dan sekolah, BIB angka berapa pun), tombol Cari; tanpa skrip tetap jalan.
- [ ] Hasil per atlet (paling banyak sekitar 30 atlet, lebih dari itu diminta mempersempit pencarian): nama, BIB, sekolah, KU, Putra/Putri; lalu daftar acaranya urut hari, jam, kode: hari, jam, kode acara, nomor lomba, babak, **heat dan lintasan** (hanya bila heat sudah dikunci; selain itu "Heat belum dibagi"), keadaan (akan datang, berlangsung, selesai), tautan ke halaman heat `jadwal/<id babak>` (bila sakelar `tampil_seri` menyala) dan ke hasil bila sudah terbit. Nomor beregu tampil lewat anggotanya (inti dan cadangan).
- [ ] Data: hanya pendaftaran Lunas dan atlet yang tidak berstatus Tidak ikut (sama dengan Buku Acara, F15-18); tanpa NISN, tanggal lahir, dan kata "Lunas" (K225). Pustaka murni untuk menyusun hasil (misalnya `App\Libraries\Hasil\CariJadwalAtlet`) dengan uji basis data.
- [ ] Pembatas permintaan per IP (`throttler`, misalnya 60 pencarian per menit); permintaan yang ditolak mendapat pesan polos.
- [ ] Ponsel: kartu per atlet, acara sebagai baris ringkas; desktop: tabel `tabel-publik`. Keadaan kosong memakai `komponen('kosong')` dengan saran ("Periksa ejaan nama atau coba nama sekolah").
- [ ] Tautan **Cek Jadwal** di halaman Jadwal publik (dekat judul atau chip KU) menuju halaman ini. Tombol kepala dan hero diatur F16-02, bukan di sini.
- [ ] Sobat MilkLife tidak perlu diubah; bila mudah, jawaban Sobat soal jadwal atlet boleh menyebut halaman ini.
- [ ] Teks dengan skill `bahasa-indonesia-plain`.

## Berkas dan uji

Pengendali baru `app/Controllers/CekJadwalController.php`, pustaka baru, view `app/Views/cek_jadwal/*`, rute di `app/Config/Routes.php` (satu baris; konflik baris dengan gelombang yang sama dirapikan koordinator), tautan di `app/Views/jadwal/index.php` hanya satu baris di dekat judul (F16-04 menyentuh bagian unduh berkas ini di gelombang 2; jangan ubah bagian unduh). Gaya dengan utilitas Tailwind, tanpa blok `masukan.css` baru bila bisa. Uji: f/b baru `CekJadwalTest`, `vendor/bin/phpunit --filter "CekJadwal|Jadwal"`, `npm run bangun`.

## Selesai bila

Uji lulus (cari nama, BIB, sekolah; regu; atlet Tidak ikut tidak tampil; heat belum dikunci; 404 saat Jadwal mati; batas permintaan); tangkapan layar ponsel 390 dan desktop 1440.
