# F13-14 Jendela keputusan panitia diatur admin dan daftar jendela bisa dinyalakan atau dimatikan

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 3 Desember 2026 |

## Tujuan

Isi jendela "Keputusan resmi panitia" tidak lagi tertulis tetap di kode, dan admin bisa menyalakan atau mematikan tiap jendela untuk pengunjung (K235).

## Hasil

- [ ] Judul, isi, dan tulisan tombol jendela keputusan disimpan di pengaturan dan bisa disunting admin; bawaan sama dengan teks sekarang (`InfoPeserta::KEPUTUSAN_JUDUL`, `InfoPeserta::KEPUTUSAN`).
- [ ] Teks keputusan tetap di Cek Pendaftaran dan Bantuan ikut memakai isi yang disunting.
- [ ] Satu daftar jendela pengunjung di panel (jendela keputusan panitia dan jendela pengumuman), masing-masing dengan sakelar Aktif/Nonaktif, tombol sunting, dan Riwayat.
- [ ] Aturan tampil tetap: keputusan sekali per jam di halaman depan dan setiap hasil di Cek Pendaftaran (K226); pengumuman sekali per versi dan tidak bersamaan dengan jendela keputusan (K202). Mengubah isi keputusan membuatnya tampil lagi untuk pengunjung.
- [ ] Data server yang sudah berjalan: bawaan terpasang lewat migrasi atau `data:sesuaikan` tanpa mengubah tampilan sebelum admin menyunting.
- [ ] Uji terdampak disesuaikan; jendela dicoba di 1366 px dan 390 px.

## Berkas

`app/Libraries/InfoPeserta.php`, `app/Views/tata_letak/_jendela_keputusan.php`, `public/aset/js/jendela-keputusan.js`, `app/Views/cek_pendaftaran.php`, `app/Views/bantuan/index.php`, `app/Controllers/Admin/Pengaturan/PengumumanController.php`, `app/Views/admin/pengaturan/pengumuman.php`, `app/Libraries/Pengumuman/JendelaPengumuman.php`.

## Selesai bila

Uji terdampak lulus; jendela disunting, dimatikan, dan dinyalakan lagi di panel lalu dicoba di halaman depan dan Cek Pendaftaran.

## Catatan

Pesan pemilik 3 Desember 2026: "popup keputusan resmi panitia itu bukan hardcode, tapi bisa diubah juga lewat admin. daftar popup bisa di non aktifkan atau aktif." (K235).
