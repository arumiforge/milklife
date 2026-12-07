# F15-25 Tanda hasil di kolom sendiri dan tanpa teks teknis

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba, pengecualian K260 butir 1) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 9; harus terpasang sebelum lomba 9 Desember 07.00 |
| Keputusan | K297, K295, K296, K265, K273 |

## Tujuan

Tabel hasil lebih rapi: sel prestasi hanya berisi angka, CR dan kode DNS/DNF/DQ/NM/r masing-masing di kolomnya sendiri seperti Buku Hasil. Panitia, pengunjung, dan admin tidak pernah melihat teks teknis.

## Latar

Sekarang tabel hasil web tampilan biasa (`hasil/_tabel_tw.php`, dipakai juga panel) menempelkan lencana CR merah dan kode abu-abu di sel prestasi; PDF hasil (`hasil/pdf.php`) menempelkan CR tebal di sel prestasi; Excel hasil (`UnduhanHasil`) menggabungkan CR ke kolom Keterangan; Rekap UPP (`RekapUpp::prestasi()`) menulis "12,34 CR" atau kode di tempat prestasi. Buku Hasil dan lembar resmi sudah punya kolom CR sendiri tanpa judul (K295).

## Hasil

- [ ] Hasil web tampilan biasa dan panel (`hasil/_tabel_tw.php`): sel prestasi hanya prestasi (dan "poin" untuk multi-lomba, rincian komponen tetap di bawahnya). Kolom CR tanpa judul di kanan prestasi, berisi lencana CR yang sama, hanya muncul bila babak itu punya rekor. Kolom **Ket.** (label dari `Istilah`; kunci `keterangan` belum ada, jadi tambahkan dengan bawaan Indonesia "Ket." dan Internasional "Remarks" mengikuti pola K273/K295, dan muncul di Pengaturan > Istilah) berisi kode DNS/DNF/DQ (dengan pasal)/NM/r lewat `Peringkat::teks()`; hanya muncul bila babak itu punya kode. Tetap terbaca di ponsel (kolom tidak terpotong; boleh disembunyikan di layar sempit asal kode tetap terlihat di baris nama, seperti BIB dan sekolah sekarang).
- [ ] PDF hasil (`hasil/pdf.php`): CR kolom sendiri tanpa judul di kanan prestasi (hanya bila ada rekor); kolom Keterangan yang sudah ada tetap untuk kode.
- [ ] Excel hasil (`UnduhanHasil`): CR kolom sendiri (judul kosong atau label CR dari `Istilah`, pilih yang konsisten dengan Buku Hasil), Keterangan hanya kode dan pasal. Semua sel teks seperti sekarang.
- [ ] Rekap UPP (`RekapUpp`, `admin/rekap_upp/index.php` dan `pdf.php`): prestasi tanpa " CR"; CR di kolom sendiri di PDF dan sebagai lencana terpisah di web; kode tanpa prestasi tetap tampil di tempat prestasi bila prestasinya kosong, atau di kolom Ket. bila ada.
- [ ] Buku Hasil, lembar resmi, videotron, dan flyer tidak berubah (uji pembanding yang ada tetap lulus).
- [ ] Tanpa teks teknis (K297 butir 2): periksa web publik, panel, PDF, Excel, flyer, dan videotron. Tidak ada tipe data, nama kolom basis data (`prestasi_teks`, `nomor_lomba_id`), kode internal (`bersama`, `lintasan`, `waktu`, `jarak` ditulis mentah), nilai mentah (`null`, `true`, `false`, `Array`), nama kelas, atau penjelasan cara kerja program di judul kolom, isi sel, pesan, atau keterangan. Cari dengan `grep` di `app/Views`, `app/Libraries/**/Unduhan*.php`, `app/Libraries/Flyer`, dan judul kolom `EksporExcel`; perbaiki yang ditemukan dengan label yang dipakai pengguna. Contoh format isian (`12,34`, `03'38"25`) dan perintah di Pengaturan lanjutan yang memang untuk pengelola teknis (K264, K265) tetap.
- [ ] Uji: tabel web, PDF, dan Excel hasil memisahkan CR dan kode (sel prestasi hanya angka), kolom CR/Ket. tidak muncul bila tidak dipakai, Rekap UPP tanpa " CR" di prestasi; uji yang memeriksa teks lama disesuaikan.

## Berkas dan uji

`app/Views/hasil/{_tabel_tw,pdf}.php`, `app/Libraries/Hasil/{UnduhanHasil,RekapUpp,UnduhanRekapUpp}.php`, `app/Views/admin/rekap_upp/{index,pdf}.php`, `app/Libraries/Istilah.php` bila perlu kunci baru, view dan unduhan lain yang ditemukan saat memeriksa teks teknis. Jangan mengubah `hasil/buku_hasil_pdf/`, `hasil/lembar_resmi/`, `app/Views/layar/`, `layar.js`. Uji: `vendor/bin/phpunit --filter "HasilLomba|HasilPublik|HasilLengkap|BukuHasil|RekapUpp|Rekor|Unduhan|Istilah"`, `npm run bangun`; CI menjalankan semuanya.

## Selesai bila

Uji lulus; tangkapan layar di PR: hasil publik tampilan biasa dengan CR dan DNS di kolomnya sendiri (layar lebar dan ponsel), PDF hasil, satu lembar Excel hasil, dan Rekap UPP PDF. Tangkapan layar tidak diberi catatan teknis.

## Catatan

Pesan pemilik 7 Desember 2026 setelah PR #363 (K297): "cr dan sejenisnya tampil di tabel sebaiknya berbeda kolom saja biar rapi"; pilihan "CR dan kode terpisah" dan "Gelombang 9, sebelum lomba". F15-22 menyentuh Rekap UPP dan panel hasil juga, jadi dikerjakan setelah F15-25 digabung.
