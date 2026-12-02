# F13-04 Jadwal: sesi bebas, UPP dan ISHOMA, isi berurutan, data awal Seri 2, denah

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Jadwal di web sama dengan jadwal panitia 4 hari dan mudah disunting panitia tanpa menebak (K218–K222).

## Hasil

- [ ] **Sesi per hari** (tabel baru, migrasi `2026-12-03-000200`): tanggal, keterangan (Pagi/Sore), jam mulai; jumlah bebas per hari; nomor sesi otomatis berurutan lintas hari (Sesi 1 … Sesi N menurut tanggal lalu jam). Babak masuk sesi menurut jam mulainya. Pengaturan lama `SesiLomba.*` dipindah ke sesi per hari saat migrasi atau diabaikan dengan aman.
- [ ] **Butir jadwal** (tabel baru): jenis UPP / ISHOMA / komponen Trilomba, tanggal, jam, nomor acara (komponen), teks bebas, daftar nomor lomba (UPP, dari hari mana pun). Tambah, ubah, hapus di `admin/jadwal-pertandingan`; tampil menurut jam di jadwal admin, publik, PDF, dan Excel unduhan (Excel unggahan tetap satu baris per seri; butir diabaikan atau punya lembar sendiri). UPP otomatis K209 dihapus.
- [ ] **Isi berurutan**: kotak centang per babak, per sesi, per hari, dan "Centang semua", jumlah yang dicentang tampil menempel di tombol; tombol nonaktif dengan alasan bila belum ada yang dicentang.
- [ ] **Validasi dan petunjuk**: jam (isian jam F13-03), tanggal di dalam rentang lomba, nomor acara bentrok (kecuali baris Pa/Pi yang disengaja), **"jam tidak urut"** menurut nomor acara, babak tanpa tanggal, UPP tanpa isi; pesan menyebut baris dan langkah berikutnya; kotak "Langkah berikutnya" di atas halaman.
- [ ] **Tata letak ringkas**: satu babak satu baris tabel (desktop) dan kartu ringkas (ponsel); tombol PDF per hari berlabel nama hari; halaman tidak lagi 12.000 px.
- [ ] **Data awal Seri 2**: `data/jadwal/jadwal-seri-2.json` dari `sumber/jadwal-seri-2/` dengan tafsiran K218 (9 Desember; 40 M KU12 = Final 40 m KU 8; nomor acara 101–184 urut baris; Pa/Pi dua babak bernomor sama; jam apa adanya; Lempar Turbo = Turbo Throw, Kanga Escape = Kanga's Escape; Tri Lomba = satu babak Final Trilomba + butir komponen K221; sesi Sesi 1–8 Pagi/Sore; UPP dan ISHOMA persis gambar). Perintah `php spark jadwal:awal` (`--ya`) mengisi babak, sesi, dan butir; aman diulang; tidak menimpa babak yang sudah berhasil/terkunci (laporkan yang dilewati); `pembaruan:periksa` menyarankannya bila jadwal masih kosong.
- [ ] **Denah (K222)**: `sumber/denah/denah-venue-seri-2.webp` disalin ke lokasi aset/unggahan bawaan; tampil di halaman Jadwal publik (gambar bisa diperbesar), masuk Unduhan (lewat data bawaan/`data:sesuaikan`), bisa diganti di Pengaturan > Halaman jadwal.

## Berkas dan uji

`app/Libraries/Hasil/JadwalPertandingan.php`, `SesiLomba.php`, `UnduhanJadwal.php`, `JadwalExcel.php`, `ImporJadwal.php`, `app/Config/SesiLomba.php`, `app/Controllers/Admin/JadwalPertandinganController.php`, `app/Controllers/JadwalController.php`, `app/Controllers/Admin/Pengaturan/HalamanJadwalController.php`, `app/Views/admin/jadwal_pertandingan/*`, `app/Views/jadwal/*`, `app/Views/admin/pengaturan/_halaman_jadwal.php`, `public/aset/js/admin-jadwal-pertandingan.js`, baru `app/Commands/JadwalAwal.php`, `data/jadwal/`, `app/Commands/PeriksaPembaruan.php`, `app/Commands/SesuaikanData.php` (denah di Unduhan), rute grup `jadwal-pertandingan`. **Jangan ubah** `HasilLomba.php` dan `app/Views/admin/hasil/*` (F13-05). Uji: `--filter 'Jadwal|ImporJadwalPanitia|JadwalExcelSesi|SesiLomba|PeriksaPembaruan|SesuaikanData|Videotron'`.

## Selesai bila

Uji terdampak lulus; `jadwal:awal` di basis data hasil `data:awal` menghasilkan 84 baris jadwal (sesuai K218) dan jadwal publik 4 hari sama dengan gambar; dicoba 1366 px dan 390 px.

## Catatan

Gelombang 2, setelah F13-03. Videotron tetap Pagi/Siang/Sore (K173) kecuali mudah memakai sesi baru. K208, K209, K218–K222.
