# F17-28 Unduhan per babak dan babak buka-tutup

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia dan pengunjung bisa mengunduh hasil atau daftar heat satu babak saja (Penyisihan, Semi final, atau Final), dan halaman hasil nomor di panel tidak terlalu panjang (K353).

## Hasil

- [x] `UnduhanHasil::pilihBabak()` dan `?babak=<id>` di `admin/hasil/nomor/<id>/(pdf|excel)`, `…/gabungan/…`, `…/satu-tabel/…`, `hasil/<id>/(pdf|excel)`, `admin/seri/nomor/<id>/(pdf|excel)`; nama babak di judul dan nama berkas; babak lain ditolak 404.
- [x] Pilihan babak `hasil/_pilih_babak_unduh.php` dan `public/aset/js/pilih-babak-unduh.js` (memasang `?babak=` ke tautan PDF dan Excel), hanya bila lebih dari satu babak.
- [x] Admin > Hasil lomba > nomor: tabel tiap babak `<details data-isi-babak>`, babak terakhir terbuka, Buka semua dan Tutup semua (`buka-tutup-babak.js`).

## Berkas dan uji

`UnduhanHasil.php`, `HasilController` (publik dan admin), `Admin/SeriController::unduhNomor()`, view `admin/hasil/nomor.php`, `admin/seri/nomor.php`, `hasil/nomor.php`, `hasil/_pilih_babak_unduh.php`, JS `pilih-babak-unduh.js`, `buka-tutup-babak.js`.

Uji: `vendor/bin/phpunit --filter testUnduhSatuBabakDanBabakBukaTutup`.

## Selesai bila

Uji lulus; di staging, memilih "Final saja" lalu Unduh > PDF menghasilkan PDF hanya babak Final.
