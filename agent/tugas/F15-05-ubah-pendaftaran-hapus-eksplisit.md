# F15-05 Ubah pendaftaran: hapus eksplisit dan kiriman ramping

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 6 Desember 2026 |
| Mulai dikerjakan | 13 Desember 2026 (K260 butir 1), kecuali pemilik memintanya lebih awal |
| Keputusan | K270 butir 1 |

## Tujuan

Mengubah pendaftaran tidak pernah lagi menghapus atlet atau penanggung jawab karena datanya tidak ikut terkirim. Yang terhapus hanya kartu yang memang ditekan **Hapus** oleh admin. Jendela konfirmasi juga menyebut siapa saja yang akan dihapus.

Latar: PR #336 (K269). Formulir mengirim sekitar 30 isian per atlet. Kiriman yang terpotong `max_input_vars` sempat menjadi simpan sungguhan dengan atlet terakhir hilang. Sekarang server menolak kiriman yang terpotong, tetapi aturan "tidak terkirim berarti dihapus" (`UbahPendaftaran`, docblock baris 43) masih berbahaya bagi sebab lain: skrip bermasalah, tab lama, atau kiriman yang rusak.

## Hasil

- [ ] Kartu atlet atau penanggung jawab **tersimpan** yang ditekan **Hapus** tidak lagi dibuang dari halaman. Kartunya diciutkan menjadi satu baris "Atlet <nama> akan dihapus saat disimpan." dengan tombol **Batalkan**, dan formulir mengirim `hapus_atlet[]=<id>` atau `hapus_pj[]=<id>`. Kartu baru (belum tersimpan) tetap langsung hilang.
- [ ] Server (`UbahPendaftaran` dan `Panel/Ubah/*`): baris tersimpan yang **tidak ada di kiriman dan tidak ada di daftar hapus** membuat kiriman ditolak dengan galat "Data <nama> tidak ikut terkirim. Muat ulang halaman, lalu ubah lagi." Tidak ada yang disimpan.
- [ ] Server juga menolak `id` di daftar hapus yang bukan milik pendaftaran ini, dan `id` yang ada di kiriman sekaligus di daftar hapus.
- [ ] Pilihan regu dan inti/cadangan (`atlet[k][regu][<id>][…]`) untuk nomor beregu yang **tidak dicentang** dimatikan (`disabled`) oleh skrip, jadi tidak terkirim. Dengan begitu, atlet tanpa nomor beregu hanya mengirim sekitar 8 isian. Server tetap mengabaikan isian regu untuk nomor yang tidak dipilih; pastikan dengan uji.
- [ ] Kalimat konfirmasi (`StatusUbah::kalimatKonfirmasi`) menyebut jumlah dan nama yang akan dihapus, misalnya "2 atlet akan dihapus: SITI KARANGAN, BUDI CONTOH." Ini ditambahkan sebelum kalimat lain (K32, K59).
- [ ] Riwayat admin tetap mencatat atlet dan penanggung jawab yang dihapus, seperti sekarang.
- [ ] Buat pendaftaran susulan (F14-18, skrip yang sama) tetap berjalan. Formulir itu tidak punya baris tersimpan, jadi daftar hapusnya selalu kosong.

## Berkas dan uji

`app/Libraries/Panel/UbahPendaftaran.php`, `app/Libraries/Panel/Ubah/{MasukanUbah,RencanaUbah,StatusUbah,TulisUbah}.php` (sesuaikan dengan yang benar-benar menangani baris yang dihapus), `app/Controllers/Admin/PendaftaranController.php` (`perbarui`: baca `hapus_atlet`, `hapus_pj`), `app/Views/admin/pendaftaran/ubah.php`, `public/aset/js/admin-ubah-pendaftaran.js`.

Uji: `vendor/bin/phpunit --filter "PanelUbahPendaftaran|UbahPendaftaran|PendaftaranSusulan"`. Uji baru:
- kiriman tanpa salah satu atlet tersimpan dan tanpa `hapus_atlet` ditolak, dan data di basis data utuh;
- `hapus_atlet` menghapus atlet itu, termasuk nomor dada dan regunya, seperti penghapusan sekarang;
- `id` asing atau ganda di daftar hapus ditolak;
- kalimat konfirmasi menyebut nama yang dihapus;
- isian regu nomor yang tidak dipilih diabaikan.

Untuk skrip, uji Playwright sementara seperti di PR #336 (halaman ubah asli dengan jawaban server tiruan) sudah cukup dan tidak wajib masuk CI: Hapus lalu Batalkan, isian regu tersembunyi tidak ikut di `FormData`.

## Selesai bila

Semua uji di atas lulus. Di staging, pendaftaran dengan banyak atlet bisa diubah. Menghapus satu atlet menampilkan namanya di jendela konfirmasi, dan atlet lain tetap utuh.

## Catatan

- Jangan menghapus pengaman `max_input_vars` dari `BatasUnggahFilter` (K269). Tugas ini menambah lapisan, tidak menggantikannya.
- F15-06 (penjaga versi) dan F15-07 (kiriman JSON) menyentuh berkas yang sama. Kerjakan berurutan: F15-05, lalu F15-06, lalu F15-07.
