# F18-08 Pengaturan tertata: hub tanpa ganda, Sistem & akun, Sub menu kanan

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Pengaturan hanya berisi aturan sistem, mudah dicari, dan tanpa 21 pil di atas setiap halaman (K390 butir 1, K388, K389). Gelombang 4.

## Hasil

- [ ] Hub `/admin/pengaturan` (`BerandaPengaturanController::daftarHalaman()` l.127-153, `pengaturan/index.php:34`) tidak lagi memuat Videotron, Halaman depan, Bantuan, Galeri, dan Unduhan; satu baris penunjuk "Konten halaman publik dan Videotron ada di menu samping" dengan tautan.
- [ ] Kelompok baru **Sistem & akun**: Tautan masuk, Istilah, Tahap dasbor, Akun (Tautan masuk, Istilah, Tahap dasbor keluar dari "Hasil lomba").
- [ ] Pil atas `pengaturan/_navigasi.php` (dipakai ±42 view) diganti Sub menu kolom kanan berkelompok seperti hub, halaman aktif ditandai; pil K325 di dalam halaman (Halaman depan, Pengumuman, Cadangan, Buku, Pendaftaran, Sobat MilkLife) pindah ke Sub menu kanan sebagai anak halaman aktif; alamat `?tab=` tetap.
- [ ] Teks bantuan tiap halaman Pengaturan pindah ke Panduan (K388 butir 4); peringatan tetap satu baris.
- [ ] Bilah simpan menempel (F18-06) aktif di semua formulir Pengaturan.
- [ ] `agent/ATURAN.md` baris K325 dan submenu Pengaturan (l.126) disesuaikan.

## Berkas dan uji

`BerandaPengaturanController.php`, `pengaturan/index.php`, `pengaturan/_navigasi.php`, `_pil.php`, view halaman Pengaturan (teks bantuan), `MenuAdmin::anakPengaturan()` bila perlu (berbagi dengan F18-09: kerjakan berurutan atau sepakati bagian), `agent/ATURAN.md`.

Uji: `vendor/bin/phpunit --filter 'Pengaturan|MenuAdmin|PilPengaturan'`. Tes tidak mengunci jumlah kartu (ALUR-KERJA butir 6).

## Selesai bila

Uji lulus; hub tanpa kartu ganda; setiap halaman Pengaturan tanpa pil atas, dengan Sub menu kanan.

## Catatan

K388, K389, K390 butir 1.
