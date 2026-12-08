# F16-11 Cara start banyak nomor sekaligus

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 1 (paling mendesak: cara start harus terisi sebelum heat dibagi), sejajar dengan F16-01 dan F16-03; sebelum F16-08 (berkas `nomor_lomba/index.php` yang sama) |
| Keputusan | K326, K317; K272, F15-09 |

## Tujuan

Admin mengisi atau mengganti cara start puluhan nomor lomba dalam satu langkah, bukan membuka formulir nomor satu per satu.

## Latar

Cara start (`nomor_lomba.cara_start`: `lintasan`, `bersama`, `lapangan`, `App\Libraries\Hasil\CaraStart`) hanya bisa diisi di formulir ubah satu nomor (`Admin/Pengaturan/NomorLombaController`). Penggantian ditolak bila nomor sudah punya hasil atau daftar heat dikunci, dan harus dikonfirmasi ("Hapus pembagian heat lama") bila heat sudah dibagi (sekitar baris 303–314, `SeriLintasan::pembagianNomor()`). Daftar Pengaturan > Nomor lomba (`admin/pengaturan/nomor_lomba/index.php`) menulis "Cara start belum diatur" per baris dan ringkasan jumlah nomor tanpa cara start.

## Hasil

- [ ] **Pilih nomor** di daftar Pengaturan > Nomor lomba: kolom kotak centang per baris, centang "Pilih semua yang tampil" di kepala (mengikuti saringan aktif, semua halaman tabel, bukan hanya halaman yang terlihat), jumlah terpilih. Saringan tambahan **Cara start** (Belum diatur, Heat dan lintasan, Start bersama, Lapangan) dan cari nama nomor (misalnya "60 m" memilih semua 60 m di semua KU) supaya pilihan cepat. Tetap pilihan admin, bukan tebakan sistem (K272).
- [ ] **Bilah tindakan** muncul saat ada yang dicentang (menempel di bawah layar atau di atas tabel): pilihan cara start, centang "Hapus pembagian heat lama bila nomor sudah dibagi", tombol **Terapkan ke N nomor** dengan jendela konfirmasi (`konfirmasi.js`) yang menyebut jumlah dan cara start.
- [ ] **Server** (POST, CSRF, hanya akun admin): aturan per nomor sama dengan formulir satu nomor, dipindah ke satu tempat bersama (misalnya metode di pustaka `CaraStart` atau layanan baru) supaya keduanya memakai aturan yang sama: nomor ber-hasil atau berheat dikunci **dilewati**; nomor yang sudah dibagi dilewati kecuali centang hapus pembagian; nomor yang cara start-nya sudah sama dilewati tanpa dihitung sebagai galat. Tiap nomor berhasil dicatat di riwayat tindakan admin (F8-01).
- [ ] **Ringkasan hasil**: "28 nomor diubah ke Heat dan lintasan. 3 nomor dilewati:" lalu daftar nomor yang dilewati dengan alasannya (sudah punya hasil, daftar heat dikunci, sudah dibagi). Bila F16-06 sudah digabung, tampil di jendela pesan; bila belum, di kotak pesan biasa, lalu F16-06 memindahkannya.
- [ ] Tanpa JavaScript: centang dan formulir tetap jalan untuk baris di halaman yang tampil.
- [ ] Teks dengan skill `bahasa-indonesia-plain`.

## Berkas dan uji

`app/Controllers/Admin/Pengaturan/NomorLombaController.php` (aksi baru dan aturan bersama), `app/Libraries/Hasil/CaraStart.php` atau pustaka baru, `app/Views/admin/pengaturan/nomor_lomba/index.php`, JS baru (misalnya `public/aset/js/pilih-massal.js`, ditulis umum supaya bisa dipakai tabel lain), rute POST di `app/Config/Routes.php`. Jangan mengubah lebar kolom atau halaman tabel ini selain kolom centang (itu F16-08). Uji: `vendor/bin/phpunit --filter "NomorLomba|CaraStart|SeriLintasan"`, `npm run bangun`.

## Selesai bila

Uji lulus (ubah banyak nomor; lewati nomor ber-hasil dan berheat dikunci; nomor sudah dibagi dengan dan tanpa centang hapus pembagian; akun juri/wasit ditolak; aturan formulir satu nomor tetap sama); tangkapan layar bilah tindakan dan ringkasan hasil.
