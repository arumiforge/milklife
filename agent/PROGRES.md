# Progres

Diperbarui: 15 Desember 2026 (Tahap 18 gelombang 1 sampai 3 digabung; batas konteks K416)

Lomba Seri 2 9–12 Desember 2026 (K186) sudah selesai; Mode arsip menyala (K410). Tahap 18 dikerjakan biasa, bukan lagi pengecualian K260 (K411).

## Sedang berjalan

### Tahap 18 — Panel admin tertata

Telaah audit UI/UX panel admin dan wawancara pemilik 10 Desember 2026 (K387–K394), ditambah audit ulang 11 Desember (K395–K398). Gelombang 1 dan 2 dikerjakan sekaligus (K411); tiap PR digabung begitu CI hijau dan tiap gelombang dipasang begitu hijau (K387 butir 4). Paling banyak tiga tugas sejajar (K212), dan tugas yang berbagi berkas tidak berjalan sejajar; contoh F18-04 disetujui 15 Desember 2026 (K415). Gelombang 1 sampai 3 selesai; sisipan #484 membuat nama nomor berhuruf kapital di Cek Pendaftaran dan halaman rincian. Tidak ada migrasi; pasang dengan `npm run bangun` dan `php spark aset:minify`, dan `writable/cache` harus bisa ditulis (pratinjau BIB F18-18).

| Gel. | Tugas | Status | K |
|---|---|---|---|
| 1 | [F18-01](tugas/F18-01-perbaikan-cepat-hasil-juri.md) Perbaikan cepat Hasil, juri, dan buku | selesai (#475) | K390, K391, K394 |
| 1 | [F18-02](tugas/F18-02-komponen-bersama-bib.md) Komponen bersama: dropdown, bagian lipat, pilih berkas, angka, Urutkan BIB | selesai (#476) | K390, K394 |
| 1 | [F18-03](tugas/F18-03-perbaikan-kecil-pengaturan.md) Perbaikan kecil Pengaturan | selesai (#478) | K394 |
| 1 | [F18-18](tugas/F18-18-pengaman-pendaftaran-lunas.md) Pengaman pendaftaran Lunas, rekor, pratinjau BIB cadangan | selesai (#480) | K396, K398 |
| 1 | [F18-19](tugas/F18-19-hitungan-babak-trilomba.md) Hitungan babak Trilomba gabungan, kartu Belum diverifikasi (setelah F18-02) | selesai (#483) | K397, K398 |
| 1 | [F18-21](tugas/F18-21-tanggal-excel-pendaftaran.md) Tanggal daftar dan Waktu lunas berformat Indonesia di unduhan pendaftaran | selesai (#479) | K413 |
| 2 (bersama 1) | [F18-04](tugas/F18-04-contoh-tampilan-html.md) Contoh tampilan HTML tata letak baru | selesai (#477, K415) | K387–K391, K411 |
| 2 (bersama 1) | [F18-20](tugas/F18-20-putra-putri-kapital.md) Putra, Putri, Mix berhuruf kapital di judul dan tabel | selesai (#481) | K398, K411 |
| 3 | [F18-05](tugas/F18-05-kerangka-tiga-kolom-laci.md) Kerangka tiga kolom, laci kanan, Panduan, tab bertingkat | selesai (#485) | K388, K389 |
| 3 | [F18-06](tugas/F18-06-bilah-simpan-menempel.md) Bilah simpan menempel (setelah F18-05) | selesai (#486) | K391 |
| 3 | [F18-07](tugas/F18-07-menu-aksi-baris.md) Menu aksi ⋮ (setelah F18-05) | selesai (#487) | K391 |
| 4 | [F18-08](tugas/F18-08-pengaturan-tertata.md) Pengaturan tertata | rencana | K388–K390 |
| 4 | [F18-09](tugas/F18-09-dokumen-dan-cetak.md) Dokumen & Cetak, Rekap UPP di Hasil | rencana | K390 |
| 5 | [F18-10](tugas/F18-10-jadwal-pertandingan-ringkas.md) Jadwal pertandingan berfokus ke tabel | rencana | K392 |
| 5 | [F18-11](tugas/F18-11-heat-dan-isi-hasil.md) Heat dan lintasan, Isi hasil | rencana | K391, K392 |
| 5 | [F18-12](tugas/F18-12-juri-wasit-daftar-ulang.md) Juri dan wasit, Daftar ulang | rencana | K388, K392 |
| 6 | [F18-13](tugas/F18-13-tabel-lebar-ramping.md) Tabel lebar ramping | rencana | K391 |
| 6 | [F18-14](tugas/F18-14-rekap-dan-konten-publik.md) Rekap dan Konten halaman publik | rencana | K389 |
| 6 | [F18-15](tugas/F18-15-dasbor-menurut-tahap.md) Dasbor menurut tahap acara | rencana | K392 |
| 7 | [F18-16](tugas/F18-16-ctrl-k-cari-semua.md) Ctrl K mencari semua | rencana | K393 |
| 7 | [F18-17](tugas/F18-17-panduan-admin-dan-penutupan.md) Panduan admin dan penutupan tahap | rencana | K387 |

### Prompt sesi berikutnya

Salin ke satu sesi baru:

```
Lanjutkan repo arumiforge/milklife. Baca CLAUDE.md, agent/PROGRES.md, dan agent/ALUR-KERJA.md. Kerjakan Tahap 18 gelombang 4: F18-08 dan F18-09, memakai contoh F18-04 (K415) dan komponen F18-05 sampai F18-07. Paling banyak tiga sub-agen sekaligus, tugas yang berbagi berkas tidak sejajar, satu tugas satu PR, judul dan isi bahasa Inggris, commit sebagai Arumi Studios tanpa atribusi AI. Patuhi batas konteks K416: tiap tugas paling banyak 200 ribu token, sesi paling banyak 250 ribu; bila hampir lewat, dorong cabang dan serahkan ke sesi baru. Gabungkan tiap PR begitu CI hijau dan tidak berkonflik. Bila konteks masih cukup, lanjut gelombang 5 (F18-10, F18-11, F18-12). Setelah selesai, perbarui status di PROGRES dan tampilkan prompt sesi berikutnya.
```

## Menunggu pemilik

- Pasang tiap gelombang Tahap 18 di produksi begitu PR-nya hijau dan digabung (K387 butir 4); agen menulis migrasi dan langkah pasang di PROGRES bila ada.

## Selesai

Ringkasan tiap tahap di `agent/arsip/tahap-<n>.md`. Berkas tugas Tahap 0–17 dan draf rencana di `dokumen/draf/` sudah dihapus (K384, K414); isinya di riwayat git.

| Tahap | Selesai | Arsip |
|---|---|---|
| 0 Fondasi, 1 Kerangka | 10–11 November 2026 | [0](arsip/tahap-0.md), [1](arsip/tahap-1.md) |
| 2 Pengaturan, 3 Halaman depan, 4 Pendaftaran, 5 Bukti dan cek, 6 Panel data | 12 November 2026 | [2](arsip/tahap-2.md), [3](arsip/tahap-3.md), [4](arsip/tahap-4.md), [5](arsip/tahap-5.md), [6](arsip/tahap-6.md) |
| 7 Penyelesaian, 8 Hari lomba dan hasil | 18 November 2026 | [7](arsip/tahap-7.md), [8](arsip/tahap-8.md) |
| 9 Rombak tampilan, 10 Identitas visual anime | 22 November 2026 | [9](arsip/tahap-9.md), [10](arsip/tahap-10.md) |
| 11 Pelajaran hasil Seri 1 (dan sisipan F11-15 sampai F11-26) | 23 November 2026 | [11](arsip/tahap-11.md) |
| 12 Daftar ulang, hasil apa adanya | 2 Desember 2026 | [12](arsip/tahap-12.md) |
| 13 Hari lomba Seri 2 | 3 Desember 2026 | [13](arsip/tahap-13.md) |
| 14 Penyempurnaan sebelum hari lomba | 4 Desember 2026 | [14](arsip/tahap-14.md) |
| 15 Setelah lomba Seri 2 (dikerjakan sebelum lomba; deploy butir 1–9 terpasang, K379) | 8 Desember 2026 | [15](arsip/tahap-15.md) |
| 16 Tampilan hari lomba dan panel admin ringkas (deploy terpasang, K379) | 8 Desember 2026 | [16](arsip/tahap-16.md) |
| 17 Tambalan selama lomba (deploy terpasang, K386, K410) | 12 Desember 2026 | [17](arsip/tahap-17.md) |
