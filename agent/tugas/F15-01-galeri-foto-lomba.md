# F15-01 Galeri foto lomba

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 4 Desember 2026 |
| Mulai dikerjakan | 13 Desember 2026 (K260 butir 1) |
| Keputusan | K260 butir 2, melengkapi K140 butir 11 (F9-06) |

## Tujuan

Admin mengunggah foto lomba langsung ke web, dikelompokkan per hari lomba, dan pengunjung melihatnya di `/galeri` dalam kisi dengan penampil layar penuh. Album bertautan Instagram atau Google Drive yang sudah ada tetap dipakai.

## Hasil

- [ ] Migrasi (tambah saja): tabel foto galeri (album atau hari lomba, jalur berkas, ukuran, urutan, keterangan opsional, sembunyikan, waktu unggah). Album lama tetap seperti sekarang.
- [ ] Pengaturan > Galeri: album bisa berupa **tautan luar** (seperti sekarang) atau **album foto** per hari lomba. Unggah banyak foto sekaligus (JPG, PNG, WebP, HEIC bila Imagick mendukung) lewat `App\Libraries\Unggahan`; web mengecilkan ke sisi panjang 1600 piksel dan pratinjau 480 piksel dalam WebP (pakai `VarianFoto` bila cocok), membuang metadata EXIF termasuk lokasi. Atur urutan, sembunyikan, hapus, dan pilih sampul.
- [ ] Batas yang jelas di pesan: **setiap berkas foto paling besar 2 MB** (K260 butir 2; berkas lebih besar ditolak dengan pesan berisi nama berkas dan batasnya, berkas lain dalam unggahan yang sama tetap masuk) dan jumlah foto per album (usulkan angka di PR). Unggahan tercatat di Riwayat admin.
- [ ] `/galeri`: album foto membuka halaman album `/galeri/<slug>` dengan kisi pratinjau (`loading="lazy"`, ukuran tetap supaya tidak bergeser) dan penampil layar penuh yang bisa digeser, ditutup dengan Esc, dan punya tombol sebelumnya/berikutnya dengan nama aksesibel. Album tautan tetap membuka tab baru.
- [ ] Sakelar `Galeri.tampil` tetap berlaku. Berkas foto di `writable/unggahan/galeri/` ikut `cadangan:buat` (periksa `app/Libraries/Cadangan/`).
- [ ] Teks UI mengikuti `.claude/skills/bahasa-indonesia-plain/SKILL.md`.

## Berkas dan uji

`app/Controllers/GaleriController.php`, `app/Models/GaleriModel.php`, `app/Libraries/Galeri/`, Pengaturan > Galeri di `app/Controllers/Admin/Pengaturan/`, view `galeri/`, `app/Config/Routes.php`, migrasi baru. Uji `--filter "Galeri|Unggahan|Cadangan"`: unggah dan pengecilan, EXIF terbuang, album tersembunyi dan foto tersembunyi tidak tampil, sakelar mati = 404, akses admin saja.
