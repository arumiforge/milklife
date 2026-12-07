# F15-19 Videotron seperti slide: satu tautan satu tampilan

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 2, setelah F15-09, sejajar dengan F15-10 dan F15-11; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-09 (Cara start) |
| Keputusan | K280, K272 |

## Tujuan

Operator videotron vendor cukup membuka daftar `/layar`, mencari acara, lalu mengeklik tautan yang dibutuhkan: daftar atlet sebelum lomba, hasil setelah lomba. Setiap tautan satu tampilan tetap, seperti satu slide.

## Latar

Sekarang (`TampilanVideotron`, `PapanVideotron`, `LayarController`, `app/Views/layar/`): tautan per heat (daftar start setelah dikunci), per sesi, per klasemen, per KU, per nomor, papan putar `/layar/putar`; tabel panjang dibagi `?halaman=` tetapi halamannya tidak didaftar terpisah, dan tautan hanya muncul bila datanya siap.

## Hasil

- [ ] Daftar `/layar` dikelompokkan per hari (urut tanggal) lalu per acara urut jam lalu kode jadwal (K284): "101 · Lari 1000 m Putri · KU 12 · Final". Tiap acara berisi dua kelompok tautan: **Daftar atlet** dan **Hasil**. Tautan dibuka di tab baru dan bernomor seperti sekarang.
- [ ] Daftar atlet mengikuti Cara start (F15-09): satu tautan per heat untuk Heat dan lintasan, per kelompok untuk Start bersama, satu daftar untuk Lapangan. Hasil: satu tautan per heat, lalu satu tautan **peringkat gabungan** babak; Final berisi juara (urut peringkat isian juri, K197). Nomor beregu menampilkan sekolah + regu.
- [ ] **Paling banyak 8 baris per tampilan.** Daftar atau hasil yang lebih panjang dibagi menjadi beberapa tampilan, dan **setiap halaman didaftar sebagai tautan tersendiri** ("Daftar atlet 1/4", "2/4", …; "Hasil gabungan 1/3", …). Tidak ada pergantian halaman otomatis di tautan mana pun selain `/layar/putar`.
- [ ] **Semua tautan selalu ada dan bisa diklik**, juga sebelum heat dikunci atau hasil terbit. Tampilan yang belum siap menampilkan judul acaranya dan satu keterangan besar "Daftar atlet belum ada" atau "Hasil belum ada", lalu berisi sendiri begitu data siap (pembaruan diam-diam). Jumlah halaman yang belum diketahui didaftar sebagai satu tautan "1/1" sampai datanya ada. Hasil hanya dari babak terbit; daftar atlet hanya dari heat yang dikunci (privasi dan aturan K140 butir 8 tetap).
- [ ] Klasemen juara umum per KU, tampilan per sesi, per KU, dan papan putar tetap ada di bagian bawah daftar dengan aturan 8 baris dan tautan per halaman yang sama (kecuali papan putar).
- [ ] Alamat lama `/layar/seri|heat|sesi|klasemen|kelompok-umur|nomor/…` tetap berfungsi atau dialihkan ke alamat baru yang setara, supaya tautan yang sudah dibagikan ke vendor tidak mati.
- [ ] Gaya layar tidak berubah (K234, K192): kepala tanpa jam dan nama acara, logo kanan di kotak heat, baris putih huruf biru tua kapital, latar dari Pengaturan > Videotron, tata letak cair. Sakelar tampil tetap.
- [ ] Panduan admin hari lomba: bagian videotron disesuaikan (bisa ditulis di penutupan F15-04).

## Berkas dan uji

`app/Libraries/Hasil/{TampilanVideotron,PapanVideotron}.php`, `app/Controllers/LayarController.php`, `app/Views/layar/*`, `app/Config/Routes.php`, JavaScript layar di `public/aset/js/`, uji Playwright videotron yang ada. Uji: `vendor/bin/phpunit --filter "Videotron|Layar"` dan Playwright videotron (`--trace off`).

## Selesai bila

Uji lulus; daftar `/layar` dari data uji menampilkan untuk 1000 m (30 atlet, start bersama) tautan Daftar atlet 1/4 sampai 4/4 dan Hasil gabungan 1/4 sampai 4/4, untuk 60 m tautan per heat dan gabungan, semua bisa diklik sebelum data siap; tangkapan layar di PR.
