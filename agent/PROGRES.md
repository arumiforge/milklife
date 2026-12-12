# Progres

Diperbarui: 12 Desember 2026 (F17-01 sampai F17-56 selesai, terakhir #457, K330–K385; F17-57 aturan lolos ke Final selesai #468, K406; F17-58 Isi ulang menurut aturan lolos selesai #469, K407; F17-59 kolom Lolos di Excel hasil selesai #470, K408; F17-60 aturan nyala/mati dan Q/q di Semua hasil babak selesai #471, K409; sisipan uji paralel Backup data menunggu tinjauan #473; pembersihan dokumen agen K384; deploy Tahap 17 termasuk F17-56 terpasang, K386; Tahap 18 direncanakan, K387–K394; audit ulang 11 Desember, K395–K398)

Lomba 9–12 Desember 2026 (K186). Selama lomba yang masuk `main` hanya dokumen agen dan pengecualian pemilik; tugas Tahap 17 dan Tahap 18 (K387) adalah pengecualian itu.

## Sedang berjalan

### Tahap 18 — Panel admin tertata

Telaah audit UI/UX panel admin dan wawancara pemilik 10 Desember 2026 (K387–K394), ditambah audit ulang 11 Desember (K395–K398). Dikerjakan selama lomba sebagai pengecualian K260; tiap gelombang dipasang begitu hijau dan digabung (K387 butir 4). Paling banyak tiga tugas sejajar per gelombang (K212); gelombang 3 menunggu pemilik menyetujui contoh F18-04.

| Gel. | Tugas | Status | K |
|---|---|---|---|
| 1 | [F18-01](tugas/F18-01-perbaikan-cepat-hasil-juri.md) Perbaikan cepat Hasil, juri, dan buku | rencana | K390, K391, K394 |
| 1 | [F18-02](tugas/F18-02-komponen-bersama-bib.md) Komponen bersama: dropdown, bagian lipat, pilih berkas, angka, Urutkan BIB | rencana | K390, K394 |
| 1 | [F18-03](tugas/F18-03-perbaikan-kecil-pengaturan.md) Perbaikan kecil Pengaturan | rencana | K394 |
| 1 | [F18-18](tugas/F18-18-pengaman-pendaftaran-lunas.md) Pengaman pendaftaran Lunas, rekor, pratinjau BIB cadangan | rencana | K396, K398 |
| 1 | [F18-19](tugas/F18-19-hitungan-babak-trilomba.md) Hitungan babak Trilomba gabungan, kartu Belum diverifikasi (setelah F18-02) | rencana | K397, K398 |
| 2 | [F18-04](tugas/F18-04-contoh-tampilan-html.md) Contoh tampilan HTML tata letak baru | rencana | K387–K391 |
| 2 | [F18-20](tugas/F18-20-putra-putri-kapital.md) Putra, Putri, Mix berhuruf kapital di judul dan tabel | rencana | K398 |
| 3 | [F18-05](tugas/F18-05-kerangka-tiga-kolom-laci.md) Kerangka tiga kolom, laci kanan, Panduan, tab bertingkat | rencana | K388, K389 |
| 3 | [F18-06](tugas/F18-06-bilah-simpan-menempel.md) Bilah simpan menempel (setelah F18-05) | rencana | K391 |
| 3 | [F18-07](tugas/F18-07-menu-aksi-baris.md) Menu aksi ⋮ (setelah F18-05) | rencana | K391 |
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

### Tahap 17 — Tambalan selama lomba

Semua tugas di bawah **selesai**, kecuali sisipan uji paralel Backup data (#473, menunggu tinjauan; hanya uji, tidak perlu dipasang). F17-57 (#468), F17-58 (#469), F17-59 (#470), dan F17-60 (#471) belum terpasang di produksi: pasang bersama, tanpa migrasi. Berkas tugas di `agent/tugas/F17-*.md`; keputusan di `agent/KEPUTUSAN.md`.

| Tugas | PR | K | Migrasi |
|---|---|---|---|
| [F17-01](tugas/F17-01-gabungan-trilomba.md) Hasil gabungan Trilomba dari nomor komponen | #422 | K330 | `2026-12-09-120000_TambahGabungNomor` |
| [F17-02](tugas/F17-02-tambah-peserta-heat.md) Tambah peserta ke heat yang sudah dibagi | #423 | K331 | — |
| [F17-03](tugas/F17-03-tertinggal-kode-acak.md) Atlet belum masuk heat, kode acak berpola | #424 | K332 | `2026-12-09-130000_TambahKodeAcakBabak` |
| [F17-04](tugas/F17-04-lintasan-berurutan-kanga.md) Lintasan babak pertama berurutan, Kanga's Escape 4 per heat; [F17-05](tugas/F17-05-anggota-regu-buku-acara.md) anggota regu di Buku Acara, daftar heat, videotron; [F17-06](tugas/F17-06-videotron-hasil-satu-hari.md) videotron hasil satu hari (`/layar/hari/<tanggal>`) | #425 | K333–K335 | — |
| [F17-07](tugas/F17-07-peringkat-gabungan-semua-heat.md) Peringkat gabungan semua heat, halaman Semua hasil | #426 | K336 | — |
| [F17-10](tugas/F17-10-klasemen-sementara.md), [F17-11](tugas/F17-11-percobaan-lj-tp.md), [F17-12](tugas/F17-12-hasil-lengkap-per-nomor.md), [F17-13](tugas/F17-13-kolom-tautan-jadwal.md), [F17-14](tugas/F17-14-lolos-peringkat-gabungan.md), [F17-15](tugas/F17-15-kosongkan-isi-ulang-babak.md), [F17-16](tugas/F17-16-poin-klasemen-medali.md), [F17-17](tugas/F17-17-centang-semua-peserta-babak.md), [F17-18](tugas/F17-18-unduhan-gabungan-urut-terbaik.md), [F17-19](tugas/F17-19-saringan-sesi-hasil-lomba.md), [F17-20](tugas/F17-20-penjaga-hasil-gabungan.md): klasemen sementara (`Klasemen.status`), percobaan LJ/TP, Hasil Lengkap buka-tutup, kolom tautan Jadwal, lolos dari peringkat gabungan, kosongkan dan isi ulang babak, klasemen Medali tanpa poin, centang semua peserta babak, unduhan gabungan urut terbaik, saringan Sesi, kotak Hasil gabungan hanya di Trilomba utuh | #427 | K330, K336–K344 | — |
| [F17-08](tugas/F17-08-scan-isian-wasit.md) Pindai lembar wasit (`Asisten.model_pindai`), cari atlet, Isian wasit ramah ponsel | #428 | K345 | — |
| [F17-21](tugas/F17-21-trilomba-satu-final-satu-tabel.md) Trilomba satu Final satu tabel; [F17-22](tugas/F17-22-heat-bergiliran-lari-estafet.md) heat bergiliran lari dan estafet; [F17-23](tugas/F17-23-hasil-regu-tanpa-anggota.md) hasil regu tanpa anggota | #429 | K346–K348 | — |
| [F17-24](tugas/F17-24-hasil-publik-buku.md), [F17-25](tugas/F17-25-aturan-bagi-babak.md), [F17-26](tugas/F17-26-kolom-babak-sebelumnya.md), [F17-27](tugas/F17-27-sakelar-dokumen-hasil.md), [F17-28](tugas/F17-28-unduhan-per-babak.md), [F17-29](tugas/F17-29-klasemen-sementara-beranda.md): hasil publik bergaya buku, Aturan bagi babak, kolom babak sebelumnya, sakelar dokumen hasil, unduhan per babak, klasemen sementara di beranda | #430 | K349–K354 | — |
| Sisipan: kunci sesi dilepas selama menunggu layanan AI | #431 | — | — |
| [F17-30](tugas/F17-30-pengingat-belum-diperingkat.md) Pengingat babak belum diperingkat | #432 | K355, K356 | — |
| [F17-31](tugas/F17-31-hanya-hasil-terbaik.md) PDF hanya hasil terbaik; [F17-32](tugas/F17-32-buku-lomba.md) menu Buku Lomba | #433 | K357, K358 | — |
| [F17-33](tugas/F17-33-publik-rapi-videotron-buku-a4.md) Halaman publik ringkas, videotron rapi, buku A4 | #435 | K359 | — |
| [F17-35](tugas/F17-35-pilihan-tampilan-unduhan.md) Pilihan tampilan unduhan hasil | #434 | K361 | — |
| [F17-36](tugas/F17-36-menu-buku-acara.md) menu Buku Acara; [F17-37](tugas/F17-37-buku-acara-tanpa-acara-selesai.md) Buku Acara tanpa acara selesai; [F17-38](tugas/F17-38-kolom-sempit-tabel-publik.md) kolom sempit tabel publik; [F17-39](tugas/F17-39-unduh-ikon-panah-videotron.md) ikon unduh dan panah videotron; [F17-40](tugas/F17-40-tautan-satu-hari-videotron.md) satu tautan semua slide satu hari; [F17-41](tugas/F17-41-kolom-peringkat-kartu-juara.md) kolom peringkat kartu juara; [F17-42](tugas/F17-42-acc-panitia-videotron.md) ACC panitia untuk videotron; [F17-43](tugas/F17-43-panah-kecil-videotron.md) panah kecil videotron; [F17-44](tugas/F17-44-lolos-gabungan-tanpa-q.md) lolos gabungan tanpa Q | #436–#444 | K362–K371 | F17-42: `2026-12-10-100000_TambahAccPanitiaBabak` |
| [F17-34](tugas/F17-34-isian-wasit-kamera-tabel.md) Isian wasit: kamera, format otomatis, tabel di laptop | #445 | K360, K372 | — |
| [F17-09](tugas/F17-09-pengecekan-trilomba.md) Menu Pengecekan Trilomba | #447 | — | — |
| [F17-45](tugas/F17-45-foto-lembar-wasit.md), [F17-46](tugas/F17-46-bilah-kemajuan-unggah-unduh.md), [F17-47](tugas/F17-47-rekap-juara.md), [F17-48](tugas/F17-48-banyak-percobaan.md), [F17-49](tugas/F17-49-format-lompat-tinggi.md), [F17-50](tugas/F17-50-pemeriksaan-buku-lomba.md): foto lembar wasit, bilah kemajuan unggah/unduh, Rekap juara (`RekapJuara.nama`), banyak percobaan bawaan 4 (Trilomba 3), format Lompat Tinggi, Pemeriksaan data Buku Lomba | #449 | K373–K378 | `2026-12-10-150000_UbahPercobaanTrilomba`, `2026-12-10-160000_TambahAturanLompatTinggi` |
| [F17-51](tugas/F17-51-tindak-lanjut-tahap-16.md) Tindak lanjut kecil Tahap 16 | #451 | K379 | — |
| [F17-52](tugas/F17-52-log-deploy-pcntl.md) `mlk deploy` tidak berhenti karena catatan deploy, pcntl di image (panduan pemasangan revisi 32) | #452 | K380 | — |
| [F17-53](tugas/F17-53-rekap-juara-rapi.md) Rekap juara rapi; [F17-54](tugas/F17-54-lembar-juri-lompat-tinggi-cetak-wasit.md) lembar juri Lompat Tinggi mendatar, Cetak lembar di Isian wasit; [F17-55](tugas/F17-55-tautan-masuk.md) tautan masuk panel | #455 | K381–K383 | `2026-12-10-170000_BuatTabelTautanMasuk` |
| [F17-56](tugas/F17-56-rekap-medali-sekolah.md) Rekap perolehan medali per sekolah (tab Per sekolah di Rekap juara, hanya panel) | #457 | K385 | — |
| Sisipan: nama tanpa karakter tak terlihat (kotak dan nama dobel di Buku Acara) | #461 | K399 | `2026-12-11-100000_BersihkanKarakterTakTerlihat` |
| Sisipan: Tanding ulang Lompat Tinggi untuk prestasi sama di 3 besar | #462 | K400 | `2026-12-11-120000_TambahTandingUlang` |
| Sisipan: nama tanpa emoji (kotak dan nama dobel di Buku Acara) | #463 | K401 | `2026-12-11-140000_BuangEmojiNama` |
| Sisipan: kelompok umur Tidak masuk klasemen di Aturan klasemen | #464 | K402 | — |
| Sisipan: videotron tanpa "Heat 1" untuk babak satu heat | #465 | K403 | — |
| Sisipan: prestasi juara di kartu halaman Hasil | #466 | K404 | — |
| Sisipan: tab Juara umum (tiga besar tiap klasemen) di Rekap juara | #467 | K405 | — |
| [F17-57](tugas/F17-57-aturan-lolos-final.md) Aturan lolos ke Final lari 60–400 m: kedatangan teratas tiap heat (Q) + waktu terbaik (q), Pengaturan > Aturan lolos | #468 | K406 | — |
| [F17-58](tugas/F17-58-isi-ulang-aturan-lolos.md) Isi ulang dan Tambah babak menurut aturan lolos | #469 | K407 | — |
| [F17-59](tugas/F17-59-excel-kolom-lolos.md) Kolom Lolos (Q/q) di Excel hasil nomor dan Semua hasil babak, sama dengan PDF | #470 | K408 | — |
| [F17-60](tugas/F17-60-aturan-nyala-mati.md) Aturan lolos dan aturan bagi babak bisa dimatikan (Aktif, sakelar utama), sakelar dokumen tanda Q/q, kolom Lolos di halaman dan PDF Semua hasil babak | #471 | K409 | — |
| Sisipan: uji Backup data aman dijalankan paralel (`composer uji:cepat`). `PanelPaketPendaftaranTest` dan `PengaturanCadanganTest` kini memakai folder zip sementara sendiri (`PaketPendaftaran::gantiFolderSementara()`), jadi tidak lagi saling menghapus zip. Produksi tetap di `writable/cache/ekspor` | #473 | — | — |

### Deploy Tahap 17

Daftar periksa deploy Tahap 17 (PR sampai #455: enam migrasi, `aset:minify`, pcntl, Trilomba gabungan, pengaturan nomor lomba, bagi ulang babak, coba di staging, kabar ke wasit) dijalankan pemilik dan dilaporkan selesai 10 Desember 2026; F17-56 (#457) juga sudah terpasang di produksi (K386). Tidak ada deploy Tahap 17 yang tersisa.

### Prompt sesi berikutnya

Salin ke satu sesi baru (bila pemilik membawa permintaan baru, atau setelah lomba selesai 12 Desember):

```
Lanjutkan repo arumiforge/milklife. Baca CLAUDE.md, agent/PROGRES.md, dan agent/ALUR-KERJA.md. Kerjakan gelombang Tahap 18 berikutnya yang masih berstatus rencana (mulai gelombang 1: F18-01, F18-02, F18-03, F18-18, lalu F18-19 setelah F18-02, paling banyak tiga sub-agen sekaligus, satu tugas satu PR, judul dan isi bahasa Inggris, commit sebagai Arumi Studios tanpa atribusi AI). Gelombang 3 baru dimulai setelah pemilik menyetujui contoh F18-04. Sebelum mulai, tanyakan ke pemilik apakah PR yang digabung sudah terpasang dan, bila lomba sudah selesai 12 Desember, apakah langkah setelah lomba (Mode arsip, Ringkasan, Laporan akhir) sudah dikerjakan. Setelah selesai, perbarui status di PROGRES dan tampilkan prompt sesi berikutnya.
```

## Menunggu pemilik

- **Segera, hari lomba**: isi Peringkat di Isi hasil kedua Trilomba gabungan KU 12 (putra dan putri), misalnya dengan **Isi peringkat dari prestasi**. Keduanya sudah terbit tetapi pesertanya belum berperingkat, jadi Rekap juara dan klasemen belum punya juara untuk nomor itu (K330 butir 4, K395 butir 4).
- **Setelah lomba selesai 12 Desember** (butir 10 daftar periksa deploy Tahap 15, bukan sebelumnya):
  - [ ] **Pengaturan > Data acara > Mode arsip**: nyalakan **Mode arsip menyala**, isi ucapan terima kasih atau biarkan kosong untuk ucapan bawaan, lihat **Pratinjau**, lalu simpan (F15-03). Mematikannya mengembalikan web seperti semula.
  - [ ] **Hasil > Laporan akhir**: nyalakan **Tampilkan halaman Ringkasan** lalu **Simpan** supaya `/ringkasan` terbuka untuk umum (bawaan mati, 404) (F15-02); unduh Laporan akhir PDF dan Excel untuk panitia.
- Pemeriksaan di perangkat nyata yang tidak bisa dilakukan agen: kotak tanya Sobat di Android dan iPhone (F15-42), unggah foto Galeri ke R2 sungguhan (F15-01), videotron arena dengan rasio selain 16:9 (F15-23).
- Temuan F11-26 dari luar server yang belum tercatat diperbaiki: `http://mac2026.web.id/` belum dialihkan ke `https://` dan staging belum mengirim `X-Robots-Tag: noindex`. Periksa dengan `sudo mlk periksa` di VPS.
- Langkah panel tanpa kode (panitia), bila belum: halaman Jadwal menyala dan, saat lomba, sakelar "Tampilkan hasil di atas (hari lomba)"; teks tahap "REGISTRASI ULANG, PENGAMBILAN NOMER BIB dan ID CARD" (NOMER → NOMOR, huruf besar-kecil) dan spasi sebelum tanda baca ("online .", "ulang :") di data acara; teks kaki "Developed by : Mr. F"; langkah panel K302 butir 6.
- Ditunda tanpa berkas tugas: unduhan Word Rekap UPP (K291); kolom Tanggal Daftar dan Waktu Lunas di Excel pendaftaran masih bentuk basis data (`2026-11-02 10:22:33`), ubah bila pemilik meminta (catatan F15-25).

## Selesai

Ringkasan tiap tahap di `agent/arsip/tahap-<n>.md`. Berkas tugas Tahap 0–16 dan draf rencana di `dokumen/draf/` sudah dihapus (K384); isinya di riwayat git.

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
