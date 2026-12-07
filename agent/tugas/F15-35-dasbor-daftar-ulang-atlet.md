# F15-35 Dasbor hari lomba, Daftar ulang cari sekolah, kolom Ikut di Atlet, aksi massal terlipat

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap; aman dipasang di sela hari lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 13, sejajar dengan F15-31 dan F15-36 |
| Keputusan | K304 butir 4 dan 6; K308 (placeholder Daftar ulang) |

## Tujuan

Saat lomba, dasbor admin langsung menunjukkan pekerjaan hari itu, dan petugas meja daftar ulang serta admin atlet menemukan sekolah dan keadaan daftar ulang dengan cepat.

## Latar

Audit kode 7 Desember: Dasbor (`admin/dasbor.php`) menaruh kartu pendaftaran dan uang dulu (sekitar baris 160), kartu persiapan lomba jauh di bawah (sekitar baris 280), tanpa angka babak yang menunggu hasil. Daftar ulang (`DaftarUlangController`, sekitar baris 84) hanya menerima QR atau ID; bila tidak ketemu, petugas diarahkan ke Pendaftaran. Daftar Atlet tanpa kolom atau saringan daftar ulang. Bilah aksi massal Pendaftaran selalu tampil (`admin/pendaftaran/index.php` sekitar baris 100).

## Hasil

- [ ] **Dasbor**: setelah pendaftaran ditutup, kartu persiapan dan hari lomba tampil paling atas, lalu kartu baru **Hari ini**: jumlah babak hari ini, yang hasilnya belum diisi, sudah diisi belum terbit, dan terbit, masing-masing bertautan ke Hasil lomba tersaring (saringan alamat dari F15-34; bila F15-34 belum digabung, tautkan ke daftar Hasil lomba tanpa saringan dan catat di PR). Kartu pendaftaran dan uang pindah ke bawah. Selama pendaftaran buka susunan tetap.
- [ ] **Daftar ulang cari sekolah**: isian yang sama menerima nama sekolah (paling sedikit 3 huruf); bila cocok lebih dari satu pendaftaran, tampil daftar pilihan (sekolah, ID, jumlah atlet, keadaan daftar ulang) lalu petugas memilih satu; QR dan ID tetap seperti sekarang.
- [ ] **Atlet**: kolom **Daftar ulang** (Ikut / Belum) dan saringan yang sama, juga di unduhan Excel dan PDF dengan saringan sama (F12-08).
- [ ] **Pendaftaran**: bilah Tandai Lunas, Kembalikan ke Menunggu, dan Hapus tersembunyi sampai ada baris dicentang, lalu muncul lengket di bawah layar dengan jumlah terpilih; aturan dan konfirmasi K76 tetap.
- [ ] **Placeholder Daftar ulang** (K308): catatan "Misalnya: diwakili guru olahraga" diperpendek supaya muat di kolom sempit (misalnya "Diwakili guru"), placeholder isian cari baru juga singkat (misalnya "ID atau nama sekolah"). Aturan potong "…" dibuat F15-31.

## Berkas dan uji

`app/Controllers/Admin/{DasborController,DaftarUlangController,AtletController,PendaftaranController}.php`, `app/Views/admin/dasbor.php`, `app/Views/admin/hari_lomba/daftar_ulang.php`, `app/Views/admin/atlet/index.php`, `app/Views/admin/pendaftaran/index.php`, `public/aset/js/{daftar-ulang,admin-pendaftaran}.js`. Jangan menyentuh `tabel-admin.js` (F15-34) kecuali benar-benar perlu; jangan menyentuh Jadwal pertandingan (F15-36). Uji: `vendor/bin/phpunit --filter "Dasbor|DaftarUlang|Atlet|Pendaftaran"`, `npm run bangun`.

## Selesai bila

Uji lulus, termasuk uji baru: susunan dasbor buka dan tutup, cari sekolah daftar ulang (satu cocok langsung terbuka, banyak cocok menampilkan pilihan, tidak ketemu), saringan Daftar ulang di Atlet dan Excel. Tangkapan layar PR dasbor saat ditutup dan daftar ulang dengan pilihan sekolah.
