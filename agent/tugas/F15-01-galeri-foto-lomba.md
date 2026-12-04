# F15-01 Galeri foto lomba

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 4 Desember 2026 |
| Mulai dikerjakan | 4 Desember 2026, sebelum lomba (K267, pengecualian K260 butir 1) |
| Keputusan | K260 butir 2, K267, melengkapi K140 butir 11 (F9-06) |

## Tujuan

Admin mengunggah foto lomba langsung ke web, dikelompokkan per album berjudul bebas, dan pengunjung melihatnya di penampil di dalam halaman album. Foto disimpan di Cloudflare R2 dan tampil lewat domain publik (K267). Album bertautan Instagram atau Google Drive yang sudah ada tetap dipakai.

## Hasil

- [x] Migrasi (tambah saja) `2026-12-04-200000_TambahAlbumFotoGaleri`: kolom `galeri.jenis` (`tautan`/`foto`, bawaan `tautan`), `galeri.slug` (unik), `galeri.sampul_foto`; tabel `galeri_foto` (album, penyimpanan `lokal`/`r2`, kunci berkas, nama asli, lebar, tinggi, ukuran, keterangan, urutan, aktif) dan `galeri_r2` (bucket, domain, folder). Album lama tetap album tautan.
- [x] Pengaturan > Galeri: "Tambah album foto" (bawaan) dan "Tambah album tautan". Halaman Foto per album: unggah banyak foto sekaligus (JPG, PNG, WebP; HEIC bila Imagick mendukung), keterangan per foto, urutan (naik/turun, urutkan menurut nama berkas), sembunyikan, jadikan sampul, hapus satu atau yang dicentang. Server membuat WebP 1600 dan 480 piksel lewat Intervention Image (GD), memutar sesuai orientasi kamera, dan membuang EXIF termasuk lokasi.
- [x] Batas: **setiap berkas paling besar 2 MB** di server; foto yang lebih besar dikecilkan dulu di peramban (`kecilkan-foto.js`, sisi 2560 piksel). Berkas yang ditolak disebut namanya, berkas lain tetap masuk. **300 foto per album.** Unggahan beruntun tercatat sebagai satu baris Riwayat admin (`RiwayatAdmin::catatGabung()`), hapus dan pengaturan R2 juga tercatat.
- [x] Penyimpanan (K267): Cloudflare R2 lewat Flysystem (adapter AsyncAws S3), ID akun dan kunci akses dari Pengaturan > Cadangan; admin mengisi bucket, domain publik, dan folder di Pengaturan > Galeri. Saat disimpan web menulis `uji-galeri.txt` lalu membacanya lewat domain; bila domain belum aktif, pengaturan tetap tersimpan dengan peringatan. Tanpa R2, foto disimpan di `public/unggahan/galeri/`. Hapus foto atau album ikut menghapus berkasnya; di R2 hanya objek di folder server ini.
- [x] `/galeri`: kartu album foto membuka `/galeri/<slug>` (badge jumlah foto); album tautan tetap membuka tab baru. Halaman album: penampil di dalam halaman (foto besar, sebelumnya/berikutnya, keterangan, "n / N", daftar pratinjau di kanan dan di bawah pada ponsel, putar otomatis, layar penuh dengan Esc, unduh lewat server, bagikan), panah papan ketik dan geser layar sentuh; tanpa skrip semua tetap tautan `/galeri/<slug>/<id>`.
- [x] Sakelar `Galeri.tampil` tetap berlaku (404). Foto di server ikut cadangan lengkap (folder `galeri`); foto di R2 tidak ikut cadangan, `galeri_r2` tidak ikut cadangan dan album foto tidak ikut paket pendaftaran.
- [x] Teks UI mengikuti `.claude/skills/bahasa-indonesia-plain/SKILL.md`.

Catatan deploy: jalankan migrasi (`php spark migrate`, sudah di `mlk deploy`). Untuk R2: buat bucket foto terpisah, hubungkan custom domain, dan beri token Cadangan izin Object Read & Write untuk bucket itu (panduan pemasangan produksi, bagian Galeri).

## Berkas dan uji

`app/Controllers/GaleriController.php`, `app/Models/GaleriModel.php`, `app/Libraries/Galeri/`, Pengaturan > Galeri di `app/Controllers/Admin/Pengaturan/`, view `galeri/`, `app/Config/Routes.php`, migrasi baru. Uji `--filter "Galeri|Unggahan|Cadangan"`: unggah dan pengecilan, EXIF terbuang, album tersembunyi dan foto tersembunyi tidak tampil, sakelar mati = 404, akses admin saja. `GaleriFotoTest` mengganti R2 dengan sistem berkas di memori (`PenyimpananGaleri::gantiUntukUji()`).
