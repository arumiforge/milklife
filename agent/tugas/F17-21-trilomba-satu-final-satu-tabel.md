# F17-21 Trilomba utuh: satu Final, jadwal ikut komponen, satu tabel

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Trilomba gabungan berisi hasil dari nomor komponennya, jadi tidak punya Penyisihan atau Semi final dan tidak punya jadwal sendiri. Pemilik juga ingin laporan yang cukup satu tabel berisi poin tiap komponen (K346).

## Hasil

- [x] Trilomba utuh hanya satu babak Final: pilihan jenis babak hanya Final di Tambah babak dan Ubah jenis babak; Penyisihan, Semi final, dan Final kedua ditolak di server (`HasilLomba::hanyaFinal()`).
- [x] Babak Trilomba yang punya komponen keluar dari Jadwal publik, Jadwal pertandingan panel, unduhan jadwal, dan Cek Jadwal; untuk Buku Hasil per hari, videotron, saringan Hari dan Sesi, dan pengecekan UPP memakai hari dan jam komponen terakhir (`JadwalPertandingan::semua(true)`, `sisipGabungan()`). Halaman babaknya memberi keterangan, bukan isian jadwal.
- [x] Satu tabel per atlet (prestasi dan poin tiap komponen, total) di Buku Hasil, Hasil Lengkap, dan halaman hasil nomor publik dan panel.
- [x] Menu Unduh panel: PDF dan Excel satu tabel poin tiap komponen; unduhan PDF dan Excel lama tetap. Videotron tidak berubah.

## Berkas dan uji

`HasilLomba`, `JadwalPertandingan`, `BukuHasil`, `UnduhanHasil`, `HasilController`, `JadwalPertandinganController`, `ButirJadwal`, `TampilanVideotron`, view `admin/hasil/nomor.php`, `admin/hasil/babak.php`, `hasil/_tabel_tw.php`, `hasil/buku_hasil_pdf.php`, `hasil/buku_hasil_pdf/_tabel_trilomba.php`.

Uji: `vendor/bin/phpunit --filter 'GabunganNomorTest|BukuHasilTest|TabelSkorTest'`.

## Selesai bila

Uji lulus; di staging, Trilomba putra KU 12 hanya bisa punya Final, tidak tampil di Jadwal, muncul di Buku Hasil hari komponen terakhirnya, dan PDF satu tabel memuat poin 60 m, Lompat Jauh, Tolak Peluru, dan total.
