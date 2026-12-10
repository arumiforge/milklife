# F18-10 Jadwal pertandingan berfokus ke tabel

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Halaman Jadwal pertandingan langsung menampilkan jadwal per hari; alat yang jarang dipakai dibuka dari tombol (K392 butir 1). Gelombang 5.

## Hasil

- [ ] Isi halaman: tab hari dan tabel jadwal.
- [ ] Tombol di kepala halaman **Sesi & UPP**, **Impor Excel**, **Beri kode** membuka laci kanan (F18-05) berisi Sesi lomba CRUD (l.251-260), UPP/ISHOMA/komponen Trilomba (l.263-272), Excel jadwal panitia (l.274-295), dan Beri kode berurutan (l.297-313); kirim formulir di laci kembali ke halaman dengan laci yang sama bila ada galat.
- [ ] Kolom kanan: sakelar Tampil untuk umum (l.190-206), menu Unduh jadwal (l.210-227), tautan Dokumen & Cetak, Panduan (petunjuk l.179 dan teks bantuan lain).
- [ ] Bilah simpan menempel (F18-06) menggantikan bilah buatan halaman (l.400) bila setara.

## Berkas dan uji

`app/Views/admin/jadwal_pertandingan/index.php` (mungkin dipecah ke parsial), `JadwalPertandinganController.php`, skrip halaman.

Uji: `vendor/bin/phpunit --filter 'JadwalPertandingan|SesiLomba|ImporJadwal|BeriKode'`.

## Selesai bila

Uji lulus; tabel jadwal tampil paling atas; semua alat tetap bisa dipakai dari laci.

## Catatan

K392 butir 1.
