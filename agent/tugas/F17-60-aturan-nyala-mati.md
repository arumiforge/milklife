# F17-60 Aturan nyala/mati dan Q/q di Semua hasil babak

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 12 Desember 2026 |

## Tujuan

Aturan lolos, aturan bagi babak, dan tanda Q/q di dokumen bisa dinyalakan dan dimatikan; halaman dan PDF Semua hasil babak menampilkan Q/q (K409).

## Hasil

- [x] Centang **Aktif** tiap aturan di Pengaturan > Aturan lolos dan Aturan bagi babak (kunci `aktif`, `AturanBagi::aktifIsian()`); yang mati dilewati `pilih()` dan `AturanBagi::untukNomor()`, ditandai Tidak aktif.
- [x] Sakelar utama **Pakai aturan lolos** (`LolosBabak.aktif`, `AturanLolos::aktif()`): mati = `pilih()` tanpa aturan, kembali ke waktu gabungan (K371).
- [x] Sakelar dokumen **Tampilkan tanda lolos Q dan q** (`DokumenHasil.tanda_lolos`) di Pengaturan > Hasil: Buku Hasil dan PDF hasil nomor (`DokumenHasil::bersihkan()`), Excel hasil nomor, PDF dan Excel Semua hasil babak, keterangan lolos daftar heat PDF (`SeriLintasan::untukUnduhan()`).
- [x] Kolom **Lolos** dan kalimat aturan lolos di halaman panel dan PDF Semua hasil babak (`SemuaHasilBabak::data()['lolos']`, `['aturan_lolos']`).

## Berkas dan uji

`app/Libraries/Hasil/AturanLolos.php`, `AturanBagi.php`, `DokumenHasil.php`, `SemuaHasilBabak.php`, `UnduhanHasil.php`, `SeriLintasan.php`, `BukuHasil.php`; `Config/LolosBabak.php`, `Config/DokumenHasil.php`; controller `Admin/Pengaturan/AturanLolosController`, `AturanBagiController`, `MetodeKlasemenController`; view `admin/pengaturan/aturan_lolos.php`, `aturan_bagi.php`, `hasil.php`, `admin/hasil/semua.php`, `hasil/semua_pdf.php`.

Uji: `vendor/bin/phpunit --filter 'SakelarAturanLolosTest|HasilAturanLolosTest|HasilPembagiSeriTest|HasilLengkapTest|ExcelTandaLolosTest'`.

## Selesai bila

Uji lulus; di staging, mematikan aturan 2 heat membuat Final Lari 60 m dari 2 heat bertanda q semua, dan mematikan tanda lolos dokumen menghapus Q/q dari PDF dan Excel tetapi tidak dari web.

## Catatan

- Tanpa migrasi. Sakelar baru tersimpan lewat `setting()`; bawaan nyala.
