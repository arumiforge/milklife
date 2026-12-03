# F13-11 Istilah Heat di semua tempat dan videotron dirapikan

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 3 Desember 2026 |

## Tujuan

Pembagian babak disebut **Heat** di semua tempat (K231), istilah yang kurang dikenal diganti kata akrab dengan penjelasan singkat, dan videotron lebih rapi (K234).

## Hasil

- [ ] **Heat di semua tempat**: "Seri dan lintasan" menjadi "Heat dan lintasan" (menu, judul, jejak halaman), "seri 1" menjadi "heat 1", "Bagi seri", "Kunci daftar seri", "Banyak seri", unduhan per hari, dan seterusnya, di panel, halaman publik, PDF, Excel, videotron, dan jawaban bawaan Bantuan. Nama acara "Seri 2 – 2026", nama kode, kolom basis data, dan alamat (`admin/seri`, `layar/seri`) tetap.
- [ ] Pilihan Heat atau Seri di Pengaturan > Videotron (K192) dihapus; selalu Heat.
- [ ] Jawaban bawaan Bantuan yang menyebut seri diganti lewat `data:sesuaikan`, hanya bila belum disunting admin; `pembaruan:periksa` mengenalinya.
- [ ] **Istilah akrab**: "benih acak" dan istilah lain yang kurang dikenal (misalnya unggulan, pemecah seri, tembolok) diganti kata akrab, boleh tidak baku, dengan penjelasan satu kalimat bila maknanya tidak jelas.
- [ ] **Videotron per heat**: daftar start dan hasil per heat ada dan tercantum di daftar `/layar`.
- [ ] **Kepala layar** tanpa tulisan "MilkLife Athletics Challenge" dan "Seri 2 – 2026"; logo acara di kanan dalam kotak heat.
- [ ] **Daftar videotron**: nomor urut otomatis, tautan dibuka di tab baru, lebih ringkas, sesi pagi dan siang berdampingan kiri-kanan di desktop (ponsel satu kolom); halaman videotron dipoles.
- [ ] Uji terdampak dan uji videotron Playwright disesuaikan.

## Selesai bila

Uji terdampak lulus; panel Heat dan lintasan, Jadwal publik, daftar `/layar`, dan satu layar heat dicoba di 1366 px dan 390 px tanpa geser mendatar dan tanpa galat CSP.

## Catatan

Pesan pemilik 3 Desember 2026 (K231, K234). Dikerjakan sub-agen bersamaan dengan F13-13; menu admin hanya diubah satu label agar mudah digabung.
