# F15-06 Ubah pendaftaran: penjaga versi

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 6 Desember 2026 |
| Mulai dikerjakan | 13 Desember 2026 (K260 butir 1) |
| Bergantung | F15-05 (berkas yang sama) |
| Keputusan | K270 butir 2 |

## Tujuan

Dua admin, atau satu admin di dua tab, tidak bisa saling menimpa perubahan pendaftaran tanpa sadar. Kalau pendaftaran sudah berubah sejak halaman ubah dibuka, simpan ditolak dengan pesan yang jelas.

## Hasil

- [ ] Halaman ubah membawa isian tersembunyi `versi`. Nilainya sidik (hash) dari data tersimpan yang tampil di formulir, dihitung dari `Panel/Ubah/DataTersimpan`: sekolah, penanggung jawab termasuk foto, atlet, nomor lomba, regu, status, dan total.
- [ ] Sidik **hanya** mencakup data yang bisa diubah lewat formulir ini. Perubahan yang tidak bertabrakan dengan formulir, misalnya kehadiran daftar ulang, hasil lomba, atau catatan juri, tidak boleh membuat simpan ditolak. Tuliskan daftar kolomnya di docblock.
- [ ] Pratinjau dan simpan menghitung ulang sidik. Kalau berbeda, kiriman ditolak tanpa menyimpan apa pun, dengan galat: "Pendaftaran ini sudah diubah sejak halaman ini dibuka (oleh <nama admin> pukul <jam> WIB). Muat ulang halaman untuk melihat data terbaru, lalu ubah lagi." Nama dan jam diambil dari Riwayat admin terakhir untuk pendaftaran ini. Kalau tidak ada, kalimat dalam kurung dihilangkan.
- [ ] Perubahan pendaftaran dari jalur lain juga ikut terjaga, karena sidik dihitung dari data, bukan dari waktu ubah. Contohnya Tandai Lunas, ganti atlet (K188), gabung pendaftaran, dan pendaftaran susulan.
- [ ] Buat pendaftaran susulan (tanpa data tersimpan) tidak memakai `versi`.

## Berkas dan uji

`app/Libraries/Panel/Ubah/DataTersimpan.php` (fungsi sidik), `app/Libraries/Panel/UbahPendaftaran.php` (`periksa`, `simpan` menerima `versi`), `app/Controllers/Admin/PendaftaranController.php`, `app/Views/admin/pendaftaran/ubah.php`.

Uji: `vendor/bin/phpunit --filter "PanelUbahPendaftaran|UbahPendaftaran"`. Uji baru:
- sidik sama untuk data yang sama;
- sidik berubah bila nama atlet, nomor, regu, penanggung jawab, atau status berubah;
- sidik tidak berubah bila kehadiran daftar ulang berubah;
- simpan dengan `versi` lama ditolak dan data tidak berubah;
- pesan menyebut nama admin dari Riwayat.

## Selesai bila

Uji lulus. Di staging, buka halaman ubah yang sama di dua tab, simpan di tab pertama, lalu simpan di tab kedua: tab kedua ditolak dengan pesan di atas, dan perubahan tab pertama tetap ada.

## Catatan

- Pilih sidik dari data, bukan kolom `pendaftaran.diubah_pada`. Kolom itu tidak berubah bila yang diubah hanya baris atlet, dan juga berubah oleh hal yang tidak bertabrakan.
- Penolakan memakai galat biasa (`jalur: 'simpan'`), jadi skrip halaman ubah tidak perlu diubah.
