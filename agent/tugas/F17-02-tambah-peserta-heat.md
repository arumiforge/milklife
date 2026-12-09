# F17-02 Tambah peserta ke heat yang sudah dibagi

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Atlet yang punya BIB tetapi tidak masuk daftar heat (misalnya baru Lunas atau baru hadir setelah heat dibagi) bisa dimasukkan admin langsung ke heat dan lintasan kosong, tanpa membagi ulang dan tanpa menggeser peserta lain (K331).

## Hasil

- [x] Kartu **Tambah peserta** di halaman heat satu babak (`admin/seri/babak/<id>`), tampil setelah babak dibagi: pilih atlet (urut BIB) atau regu Lunas nomor itu yang belum ada di babak, isi heat dan lintasan (kelompok dan urutan untuk Start bersama, urutan tampil untuk Lapangan), tombol **Tambah ke heat**.
- [x] Kotak heat dan lintasan terisi saran tempat kosong: heat berpeserta paling sedikit, lintasan kosong pertama menurut urutan lintasan unggulan, atau heat baru bila semua penuh.
- [x] Ditolak tanpa mengubah apa pun bila daftar dikunci, cara start belum diatur, atlet tidak dipilih atau bukan calon, tempat di luar batas, atau tempat sudah dipakai (pesan menyebut nama pemakainya).
- [x] Atlet Tidak ikut tidak ditawarkan dan jumlahnya disebut; kartu menyebut status Lunas, nomor lomba atlet, dan Daftar ulang sebagai tempat memeriksa atlet yang tidak muncul.
- [x] Riwayat admin **Tambah peserta heat** di pendaftaran atlet itu.

## Berkas dan uji

`app/Libraries/Hasil/SeriLintasan.php` (`calonTambah()`, `tempatKosong()`, `teksTempat()`, `tambahPeserta()`, `bacaTempat()` dipakai juga oleh `geser()`), `app/Controllers/Admin/SeriController.php` (`babak()`, `tambah()`), `app/Config/Routes.php`, `app/Views/admin/seri/babak.php`, `app/Libraries/Panel/RiwayatAdmin.php`.

Uji: `vendor/bin/phpunit --filter 'SeriLintasanTest|PanelRiwayatAdminTest'`.

## Selesai bila

Uji di atas lulus dan suite lengkap hijau di CI; di staging, atlet yang baru ditandai Lunas setelah heat dibagi bisa ditambahkan ke heat yang dikosongkan tanpa mengubah tempat peserta lain.

## Catatan

- Tanpa migrasi. Langkah admin: buka **Heat dan lintasan** > babaknya, **Buka kunci** bila sudah dikunci, isi kartu **Tambah peserta**, **Kunci daftar heat** lagi, lalu cetak ulang lembar juri heat itu bila sudah dicetak.
- Cara lama tetap ada: **Hasil lomba > babak > Peserta babak** lalu geser.
- Panduan admin hari lomba belum diubah; tambahkan kartu ini saat penutupan Tahap 17 (bagian 2.4 dan tabel masalah "Atlet Tidak ikut masih ada di daftar heat").
