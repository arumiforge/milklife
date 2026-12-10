# F17-45 Wasit mengunggah foto lembar hasil, terpisah dari Pindai lembar

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Akun wasit bisa menyimpan foto lembar hasil per heat seperti akun juri, di bagian yang terpisah dari Pindai lembar (K373).

## Hasil

- [ ] Isian wasit tiap heat punya bagian **Foto lembar hasil** (Ambil foto, Pilih dari galeri, boleh beberapa) yang menyimpan foto ke tabel `foto_lembar_juri` heat itu; tampil juga di halaman Juri dan admin.
- [ ] Wasit bisa Ganti dan Hapus foto unggahannya sendiri; admin semua foto (aturan sama dengan juri).
- [ ] Rute di bawah `admin/wasit/…` supaya akun wasit tidak perlu membuka `admin/juri/…` selain melihat foto; `AdminFilter::bolehUntuk()` tetap ketat.
- [ ] Bagian **Pindai lembar** tetap terpisah, judul dan teksnya jelas bahwa foto pindai tidak disimpan.
- [ ] Riwayat admin mencatat unggah, ganti, hapus seperti juri.

## Berkas dan uji

`app/Controllers/Admin/WasitController.php`, `JuriController.php` (pakai bersama logika unggah), `app/Config/Routes.php`, `app/Filters/AdminFilter.php`, `app/Views/admin/wasit/babak.php`, `admin/juri/_foto_seri.php`, `public/aset/js/admin-juri.js` (bila perlu dimuat di halaman wasit), `app/Libraries/Hasil/FotoLembarJuri.php`.

Uji: `vendor/bin/phpunit --filter 'FotoLembarJuriTest|WasitTest|JuriWasit|PeranJuri'`.

## Selesai bila

Uji lulus; akun wasit mengunggah, mengganti, dan menghapus foto di Isian wasit, foto tampil di halaman Juri.

## Catatan

Keputusan K373.
