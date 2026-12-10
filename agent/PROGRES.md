# Progres

Diperbarui: 10 Desember 2026 (F17-01 sampai F17-08 dan F17-10 sampai F17-20 selesai, K330–K345; F17-21 sampai F17-23 Trilomba satu Final dan satu tabel, heat bergiliran lari dan estafet, hasil regu tanpa anggota, K346–K348; F17-24 hasil publik bergaya buku, K349; F17-25 sampai F17-29 aturan bagi babak, kolom babak sebelumnya, sakelar dokumen, unduhan per babak, klasemen sementara beranda, K350–K354; F17-30 pengingat babak belum diperingkat, K355–K356; F17-31 PDF hanya hasil terbaik dan F17-32 Buku Lomba, K357–K358; F17-33 halaman publik ringkas, videotron rapi, buku A4, K359; F17-35 pilihan tampilan unduhan hasil, K361; F17-36 menu Buku Acara ramping, K362; F17-37 Buku Acara tanpa acara yang sudah ada hasilnya, K363; F17-38 kolom sempit di tabel publik, K364; F17-39 ikon unduh publik, panah antar-heat videotron, Daftar atlet tanpa kotak, K365; F17-40 satu tautan semua slide satu hari di videotron, K366; F17-41 kolom peringkat kartu juara sempit, K367; F17-42 ACC panitia hasil babak untuk videotron, Semua slide hari ini tanpa hasil yang belum ada, K368–K369; F17-43 tombol panah kecil di semua layar videotron, K370; F17-44 lolos dari waktu gabungan tanpa Q di babak beberapa heat, K371; F17-34 isian wasit: kamera, format otomatis, tabel di laptop, K360, K372; sisipan #431 kunci sesi dilepas saat menunggu layanan AI; F17-09 Pengecekan Trilomba; F17-45 sampai F17-50 foto lembar hasil wasit, unggah dan unduh berbilah kemajuan, Rekap juara, percobaan bawaan 4, format Lompat Tinggi, Pemeriksaan data Buku Lomba ringkas, K373–K378; deploy Tahap 15 dan 16 terpasang di staging dan produksi, F17-51 tindak lanjut kecil Tahap 16, K379; F17-52 catatan deploy dan pcntl, K380; F17-53 sampai F17-55 rekap juara rapi, lembar juri Lompat Tinggi mendatar dan Cetak lembar wasit, tautan masuk, K381–K383)

## Sedang berjalan

### Tahap 17 — Tambalan selama lomba

| Tugas | Status | Catatan |
|---|---|---|
| F17-01 Hasil gabungan Trilomba dari nomor komponen ([berkas](tugas/F17-01-gabungan-trilomba.md), K330) | selesai | #422. Satu migrasi `2026-12-09-120000_TambahGabungNomor`. Langkah admin setelah deploy ada di berkas tugas bagian Catatan. Harus terpasang sebelum UPP 16.00 Rabu 9 Desember. |
| F17-02 Tambah peserta ke heat yang sudah dibagi ([berkas](tugas/F17-02-tambah-peserta-heat.md), K331) | selesai | #423. Tanpa migrasi. Kartu **Tambah peserta** di halaman heat satu babak; daftar harus belum dikunci. |
| F17-03 Atlet belum masuk heat dan kode acak berpola ([berkas](tugas/F17-03-tertinggal-kode-acak.md), K332) | selesai | #424. Satu migrasi `2026-12-09-130000_TambahKodeAcakBabak` (kolom `babak.kode_acak`). |
| F17-04 Lintasan babak pertama berurutan dan Kanga's Escape 4 per heat ([berkas](tugas/F17-04-lintasan-berurutan-kanga.md), K333) | selesai | #425. Tanpa migrasi. Satu PR bersama F17-05 dan F17-06 atas permintaan pemilik. Setelah deploy: Lintasan per heat 4 untuk Kanga's Escape dan Formula 1 di Pengaturan > Nomor lomba, lalu bagi ulang babak yang belum dikunci. |
| F17-05 Anggota regu di Buku Acara, daftar heat, dan videotron ([berkas](tugas/F17-05-anggota-regu-buku-acara.md), K334) | selesai | #425. Tanpa migrasi. PR bersama F17-04. Buku Acara dicetak ulang bila perlu. |
| F17-06 Videotron hasil satu hari berganti sendiri ([berkas](tugas/F17-06-videotron-hasil-satu-hari.md), K335) | selesai | #425. Tanpa migrasi. PR bersama F17-04. Tautan `/layar/hari/<tanggal>`. |
| F17-07 Peringkat gabungan semua heat dan halaman Semua hasil ([berkas](tugas/F17-07-peringkat-gabungan-semua-heat.md), K336) | selesai | #426. Tanpa migrasi. Setelah deploy: `php spark hasil:peringkat-gabungan --cek`, lalu tanpa `--cek`; matikan Tidak dilombakan pada nomor gabungan Trilomba Putra dan Putri KU 12. |
| F17-08 Pindai lembar wasit, cari atlet, Isian wasit ramah ponsel ([berkas](tugas/F17-08-scan-isian-wasit.md), K345) | selesai | #428. Tanpa migrasi. Pengaturan baru `Asisten.model_pindai` (kosong = model Sobat). Setelah deploy: isi Model pindai lembar wasit bila model Sobat tidak membaca gambar, coba foto lembar rekap contoh di staging. |
| F17-09 Menu Pengecekan Trilomba ([berkas](tugas/F17-09-pengecekan-trilomba.md)) | selesai | #447. Tanpa migrasi. Tab Hasil lomba > Pengecekan Trilomba (`admin/hasil/trilomba`) dan ringkasan di Pengecekan; hanya membaca, cara menggabungkan tidak berubah. Setelah deploy: buka kartu Trilomba putra dan putri KU 12. |
| F17-10 Klasemen sementara sampai semua nomor selesai ([berkas](tugas/F17-10-klasemen-sementara.md), K337) | selesai | Tanpa migrasi. Satu PR bersama F17-11 sampai F17-20. Pengaturan baru `Klasemen.status` (bawaan Otomatis). |
| F17-11 Percobaan Lompat Jauh dan Tolak Peluru, kotak percobaan Trilomba ([berkas](tugas/F17-11-percobaan-lj-tp.md), K338) | selesai | PR bersama F17-10. Setelah deploy: tindakan massal Pengaturan > Nomor lomba, percobaan 4 untuk Lompat Jauh dan Tolak Peluru individu, 2 untuk komponen Trilomba. |
| F17-12 Hasil Lengkap per nomor bisa dibuka-tutup ([berkas](tugas/F17-12-hasil-lengkap-per-nomor.md), K339) | selesai | Tanpa migrasi. PR bersama F17-10. |
| F17-13 Tabel Jadwal publik: Daftar heat dan Lihat hasil kolom sendiri ([berkas](tugas/F17-13-kolom-tautan-jadwal.md), K340) | selesai | Tanpa migrasi. PR bersama F17-10. |
| F17-14 Tambah babak dari peringkat teratas memakai peringkat gabungan ([berkas](tugas/F17-14-lolos-peringkat-gabungan.md), K336) | selesai | Tanpa migrasi. PR bersama F17-10. |
| F17-15 Kosongkan babak dan Isi ulang dari babak sebelumnya ([berkas](tugas/F17-15-kosongkan-isi-ulang-babak.md), K341) | selesai | Tanpa migrasi. PR bersama F17-10. Setelah deploy: Semi final yang terlanjur diisi juara tiap heat diisi ulang dari Penyisihan. |
| F17-16 Klasemen metode Medali tanpa kolom poin ([berkas](tugas/F17-16-poin-klasemen-medali.md), K342) | selesai | Tanpa migrasi. PR bersama F17-10. |
| F17-17 Centang semua di Peserta babak ([berkas](tugas/F17-17-centang-semua-peserta-babak.md), K341) | selesai | Tanpa migrasi. PR bersama F17-10. |
| F17-18 Unduhan hasil nomor hanya gabungan urut terbaik ([berkas](tugas/F17-18-unduhan-gabungan-urut-terbaik.md), K343) | selesai | Tanpa migrasi. PR bersama F17-10. |
| F17-19 Saringan Sesi di Hasil lomba ([berkas](tugas/F17-19-saringan-sesi-hasil-lomba.md), K344) | selesai | Tanpa migrasi. PR bersama F17-10. |
| F17-21 Trilomba utuh: satu Final, jadwal ikut komponen, satu tabel ([berkas](tugas/F17-21-trilomba-satu-final-satu-tabel.md), K346) | selesai | #429. Tanpa migrasi. Satu PR bersama F17-22 dan F17-23. |
| F17-22 Babak lanjutan lari dan estafet bergiliran ([berkas](tugas/F17-22-heat-bergiliran-lari-estafet.md), K347) | selesai | #429. Tanpa migrasi. PR bersama F17-21. Setelah deploy: Semi final yang sudah dibagi dan belum dikunci, bagi ulang. |
| F17-23 Hasil regu tanpa nama anggota ([berkas](tugas/F17-23-hasil-regu-tanpa-anggota.md), K348) | selesai | #429. Tanpa migrasi. PR bersama F17-21. |
| F17-24 Hasil publik tanpa komponen Trilomba, kartu dipisah, Hasil Lengkap bergaya buku ([berkas](tugas/F17-24-hasil-publik-buku.md), K349) | selesai | #430. Tanpa migrasi. |
| F17-25 Menu Aturan bagi babak ([berkas](tugas/F17-25-aturan-bagi-babak.md), K350) | selesai | #430. Tanpa migrasi. PR bersama F17-24. Setelah deploy: Final yang sudah dibagi dan belum dikunci, bagi ulang supaya lintasan 4, 5, 3, 6, 2, 7, 1, 8 dipakai. |
| F17-26 Peringkat dan hasil babak sebelumnya di halaman heat ([berkas](tugas/F17-26-kolom-babak-sebelumnya.md), K352) | selesai | #430. Tanpa migrasi. PR bersama F17-24. |
| F17-27 Sakelar tanda CR dan teks peringkat gabungan di dokumen ([berkas](tugas/F17-27-sakelar-dokumen-hasil.md), K351) | selesai | #430. Tanpa migrasi. PR bersama F17-24. |
| F17-28 Unduhan per babak dan babak buka-tutup ([berkas](tugas/F17-28-unduhan-per-babak.md), K353) | selesai | #430. Tanpa migrasi. PR bersama F17-24. |
| F17-29 Klasemen sementara sampai semua nomor selesai, kartu beranda ([berkas](tugas/F17-29-klasemen-sementara-beranda.md), K354) | selesai | #430. Tanpa migrasi. PR bersama F17-24. |
| F17-30 Pengingat babak belum diperingkat, beranda tanpa cara mengurutkan ([berkas](tugas/F17-30-pengingat-belum-diperingkat.md), K355, K356) | selesai | #432. Tanpa migrasi. |
| F17-31 PDF hanya hasil terbaik untuk nomor berpercobaan ([berkas](tugas/F17-31-hanya-hasil-terbaik.md), K357) | selesai | #433. Tanpa migrasi. |
| F17-32 Menu Buku Lomba ([berkas](tugas/F17-32-buku-lomba.md), K358) | selesai | #433. Tanpa migrasi. PR bersama F17-31. Setelah deploy: unggah Sampul Buku Lomba di Pengaturan > Buku bila tidak memakai sampul Buku Hasil. |
| F17-35 Halaman publik ringkas, videotron rapi, buku A4 ([berkas](tugas/F17-35-publik-rapi-videotron-buku-a4.md), K361) | selesai | #435. Tanpa migrasi. Tanya-jawab bawaan baru hanya untuk tabel `faq` kosong; di produksi tambahkan lewat Pengaturan > Bantuan bila perlu. |
| F17-34 Isian wasit: kamera, tampilan ponsel, format otomatis, tabel di laptop ([berkas](tugas/F17-34-isian-wasit-kamera-tabel.md), K360, K372) | selesai | #445. Tanpa migrasi. 5 angka dibaca menit (K372). Setelah deploy: coba Ambil foto di ponsel wasit dan tabel isian di laptop. |
| F17-35 Pilihan tampilan unduhan hasil: final saja, gabungan saja, 8 besar, juara 1–3, tanpa tanda lolos ([berkas](tugas/F17-35-pilihan-tampilan-unduhan.md), K361) | selesai | #434. Tanpa migrasi. |
| F17-36 Menu Buku Acara satu atau beberapa hari, ramping ([berkas](tugas/F17-36-menu-buku-acara.md), K362) | selesai | #436. Tanpa migrasi. |
| F17-37 Buku Acara tanpa acara yang sudah ada hasilnya ([berkas](tugas/F17-37-buku-acara-tanpa-acara-selesai.md), K363) | selesai | #437. Tanpa migrasi. |
| F17-38 Kolom angka dan nomor di tabel publik selebar isinya ([berkas](tugas/F17-38-kolom-sempit-tabel-publik.md), K364) | selesai | #438. Tanpa migrasi. Jadwal, Cek Jadwal, lembar hasil, klasemen, Cek Pendaftaran. |
| F17-39 Ikon unduh publik tanpa bingkai, panah antar-heat di videotron, Daftar atlet tanpa kotak kosong ([berkas](tugas/F17-39-unduh-ikon-panah-videotron.md), K365) | selesai | #439. Tanpa migrasi. |
| F17-40 Satu tautan semua slide satu hari di videotron: Daftar atlet dan hasil, Hasil saja ([berkas](tugas/F17-40-tautan-satu-hari-videotron.md), K366) | selesai | #440. Tanpa migrasi. |
| F17-41 Kolom peringkat kartu juara selebar angkanya ([berkas](tugas/F17-41-kolom-peringkat-kartu-juara.md), K367) | selesai | #441. Tanpa migrasi. Hasil dan beranda. |
| F17-42 ACC panitia hasil babak untuk videotron; Semua slide hari ini tanpa hasil yang belum ada ([berkas](tugas/F17-42-acc-panitia-videotron.md), K368, K369) | selesai | #442. Satu migrasi `2026-12-10-100000_TambahAccPanitiaBabak` (kolom `babak.acc_panitia_pada`). |
| F17-43 Tombol panah kecil Sebelumnya/Berikutnya di pojok kanan bawah semua layar videotron ([berkas](tugas/F17-43-panah-kecil-videotron.md), K370) | selesai | #443. Tanpa migrasi. |
| F17-44 Babak beberapa heat lolos dari waktu gabungan: semua tanda q, tanpa Q, di dokumen dan halaman ([berkas](tugas/F17-44-lolos-gabungan-tanpa-q.md), K371) | selesai | #444. Tanpa migrasi. |
| F17-20 Kotak Hasil gabungan hanya di Trilomba utuh ([berkas](tugas/F17-20-penjaga-hasil-gabungan.md), K330) | selesai | Tanpa migrasi. PR bersama F17-10. Setelah deploy: pilih komponen di Trilomba putra dan putri KU 12, bukan di nomor komponennya. |
| F17-45 Wasit mengunggah foto lembar hasil, terpisah dari Pindai lembar ([berkas](tugas/F17-45-foto-lembar-wasit.md), K373) | selesai | #449. Tanpa migrasi. Satu PR bersama F17-46 sampai F17-50 (satu cabang sesi). Setelah deploy: akun wasit coba unggah, ganti, hapus foto di Isian wasit. |
| F17-46 Unggah dan unduh di latar dengan bilah kemajuan ([berkas](tugas/F17-46-bilah-kemajuan-unggah-unduh.md), K374) | selesai | #449. Tanpa migrasi. PR bersama F17-45. Setelah deploy: `php spark aset:minify`, coba unggah foto lembar juri dan unduh Buku Hasil. |
| F17-47 Rekap juara per kelompok klasemen, panel dan publik ([berkas](tugas/F17-47-rekap-juara.md), K375) | selesai | #449. Tanpa migrasi. PR bersama F17-45. Pengaturan baru `RekapJuara.nama` (bawaan nama KU). Label tautan baris UPP di Jadwal pertandingan kini Rekap UPP. |
| F17-48 Banyak percobaan bawaan 4, Trilomba 3, sampai 10 ([berkas](tugas/F17-48-banyak-percobaan.md), K376) | selesai | #449. PR bersama F17-45. Satu migrasi `2026-12-10-150000_UbahPercobaanTrilomba` (komponen Trilomba 2 → 3). Setelah deploy: periksa Banyak percobaan di Pengaturan > Nomor lomba (kosong = 4, Trilomba 3). |
| F17-49 Lompat Tinggi: ketinggian, percobaan O/X, best dan peringkat otomatis ([berkas](tugas/F17-49-format-lompat-tinggi.md), K377) | selesai | #449. PR bersama F17-45. Satu migrasi `2026-12-10-160000_TambahAturanLompatTinggi`. Setelah deploy: isi Banyak ketinggian dan Percobaan tiap ketinggian bila bukan 8 dan 3; wasit menulis ketinggian di kepala kolom (formulir Daftar ketinggian lama hilang). |
| F17-50 Pemeriksaan data Buku Lomba dua kolom dan ringkas ([berkas](tugas/F17-50-pemeriksaan-buku-lomba.md), K378) | selesai | #449. Tanpa migrasi. PR bersama F17-45. |
| F17-51 Tindak lanjut kecil Tahap 16: riwayat admin cara start satu nomor, uji Istilah mandiri, komentar CSS ([berkas](tugas/F17-51-tindak-lanjut-tahap-16.md), K379) | selesai | #451. Tanpa migrasi, tanpa perubahan tampilan. |
| F17-52 `mlk deploy` tidak berhenti karena berkas catatan deploy, ekstensi pcntl di image ([berkas](tugas/F17-52-log-deploy-pcntl.md), K380) | selesai | #452. Tanpa migrasi. Panduan pemasangan produksi revisi 32. Pemilik sudah memperbaiki pemilik berkas catatan deploy dan menjalankan `pembaruan:periksa` produksi (semua beres) 10 Desember. Setelah deploy berikutnya: `mlk produksi exec app php -m \| grep pcntl`. |
| F17-53 Rekap juara: regu hanya sekolah, kolom Prestasi, tanpa tanda r dan keadaan terbit di PDF ([berkas](tugas/F17-53-rekap-juara-rapi.md), K381) | menunggu tinjauan | Tanpa migrasi. Satu PR bersama F17-54 dan F17-55 (satu cabang sesi). |
| F17-54 Lembar juri Lompat Tinggi mendatar, Cetak lembar di Isian wasit ([berkas](tugas/F17-54-lembar-juri-lompat-tinggi-cetak-wasit.md), K382) | menunggu tinjauan | Tanpa migrasi. PR bersama F17-53. |
| F17-55 Tautan masuk panel (magic link) ([berkas](tugas/F17-55-tautan-masuk.md), K383) | menunggu tinjauan | PR bersama F17-53. Satu migrasi `2026-12-10-170000_BuatTabelTautanMasuk` (tabel `tautan_masuk`). Setelah deploy: `php spark aset:minify`, lalu coba Pengaturan > Tautan masuk untuk akun wasit di staging dan buka tautannya di ponsel. |

Sisipan Tahap 17 tanpa berkas tugas: #431 melepas kunci sesi selama menunggu layanan AI (Coba sambungan Sobat, tanya Sobat, Pindai lembar), supaya tab panel lain di peramban yang sama tidak ikut menunggu. Tanpa migrasi.

Deploy Tahap 15 dan 16 sudah terpasang di staging dan produksi (K379); tinggal butir Tahap 15 setelah lomba selesai 12 Desember.

### Tahap 16 (selesai)

Tahap 16 — Tampilan hari lomba dan panel admin ringkas **selesai 8 Desember 2026** dan dipindah ke [`agent/arsip/tahap-16.md`](arsip/tahap-16.md). Dikerjakan selama lomba sebagai pengecualian pemilik (K317): F16-01 sampai F16-09 dan F16-11 (#405–#418), sisipan K328 menu bawah ponsel (#417), penutupan F16-10. Deploy sekali kapan pun (K327): lihat **Daftar periksa deploy Tahap 16** di bagian Berikutnya.

Tujuh pilihan pelaksanaan Tahap 16 (F16-02, F16-04 sampai F16-09) **disetujui pemilik 8 Desember 2026 apa adanya (K329)**; tidak ada tugas baru.

Tindak lanjut kecil dari catatan gelombang 1 (komentar "kaki tiga kolom" di blok F15-31 `masukan.css`, `HasilCaraStartTest::testJudulSeriDanTempatHasil` yang bergantung urutan uji, riwayat admin saat cara start satu nomor diganti) dikerjakan di F17-51.

### Tahap 15 (selesai)

Tahap 15 — Setelah lomba Seri 2 **selesai 8 Desember 2026**: [`agent/arsip/tahap-15.md`](arsip/tahap-15.md). Semua PR Tahap 15 terpasang di staging dan produksi (K379); butir 10 **Daftar periksa deploy Tahap 15** (Mode arsip, Ringkasan) menunggu lomba selesai 12 Desember.

### Prompt sesi berikutnya

Salin ke satu sesi baru (bila pemilik membawa permintaan baru, atau setelah lomba selesai 12 Desember):

```
Lanjutkan repo arumiforge/milklife. Baca CLAUDE.md, agent/PROGRES.md, dan agent/ALUR-KERJA.md. Tanyakan ke pemilik apakah deploy Tahap 17 sudah dijalankan dan, bila lomba sudah selesai 12 Desember, apakah butir 10 Daftar periksa deploy Tahap 15 (Mode arsip, Ringkasan, Laporan akhir) sudah dikerjakan; bila sudah, centang di PROGRES dan catat temuan staging atau produksi. Lalu tanyakan permintaan berikutnya, rencanakan sebagai tugas (berkas di agent/tugas/, keputusan di agent/KEPUTUSAN.md), dan kerjakan satu tugas satu PR (judul dan isi bahasa Inggris, commit sebagai Arumi Studios tanpa atribusi AI). Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

## Berikutnya

### Daftar periksa deploy Tahap 15 (pemilik)

**Butir 1–9 dijalankan pemilik di staging dan produksi, dilaporkan 10 Desember 2026 (K379); pemilik tidak melaporkan temuan staging atau produksi.** Butir 10 dikerjakan setelah lomba selesai 12 Desember.

Satu kali deploy memasang semua PR Tahap 15. Waktu: malam 8 Desember, sebelum lomba 9 Desember 07.00 (F15-09 Cara start harus terpasang sebelum 1000 m KU 12). Bila tidak sempat, pasang pada malam hari setelah lomba hari itu, karena halaman Jadwal pertandingan per hari (F15-36) dan penjaga versi menolak tab yang dibuka sebelum deploy sekali (muat ulang halamannya). Rincian di panduan pemasangan produksi revisi 30 bagian 10 (`dokumen/pdf/panduan-pemasangan-produksi.pdf`). Kerjakan di staging dulu, lalu produksi.

1. [x] `mlk deploy staging`. Perintah ini menjalankan `migrate --all`. Migrasi Tahap 15, semuanya hanya menambah tabel atau kolom:
   - [x] `2026-12-04-200000_TambahAlbumFotoGaleri` (F15-01: kolom album foto di `galeri`, tabel `galeri_foto` dan `galeri_r2`)
   - [x] `2026-12-04-210000_BuatTabelBibKhusus` (F15-05 BIB khusus: tabel `bib_khusus`)
   - [x] `2026-12-07-100000_TambahCaraStartNomor` (F15-09: kolom `nomor_lomba.cara_start`)
   - [x] `2026-12-07-140000_TambahIsianLaporan` (F15-14: kolom angin dan ketinggian di `babak` dan `hasil`)
   - [x] `2026-12-08-100000_BuatTabelSponsor` (F15-40: tabel `sponsor`)

   Periksa dengan `mlk staging spark migrate:status`. Dua yang pertama mungkin sudah jalan saat #336 dipasang 6 Desember; `migrate --all` hanya menjalankan yang belum.
2. [x] `mlk staging spark jadwal:awal --timpa`: memasang jadwal FIKS dengan UPP panitia, urut jam, kode 101–187 (F15-08, F15-20, K288, K289). Perintah menampilkan rencana lengkap dulu dan menanyakan setiap babak yang berubah struktur (y/n); babak yang sudah terbit tidak disentuh. Jangan tekan **Beri kode** sesudahnya. Lalu `mlk staging spark pembaruan:periksa` sampai tidak ada `[PERLU]`.
3. [x] **Hari lomba > Jadwal pertandingan**: bila kotak **Langkah berikutnya** menandai Lempar Lembing Putri KU 15 di dua UPP, hapus centangnya dari **UPP Jumat 16.00** (nomor itu hanya di UPP Jumat 11 Desember 10.30, K293).
4. [x] **Pengaturan > Nomor lomba**: isi **Cara start** semua nomor sebelum membagi heat (F15-09); nomor yang belum diisi bertanda "Cara start belum diatur".
5. [x] Pengaturan panel lain:
   - [x] **Pengaturan > Istilah**: tanpa isian, judul kolom memakai bawaan Rank, Time, Distance, Points; tekan **Pakai paket Indonesia** bila panitia ingin Per. dan Poin (F15-13, F15-22, K295).
   - [x] **Hasil > Videotron**: bila dulu ada gambar latar unggahan, centang **Hapus gambar latar** lalu simpan; pilih **Rasio slide** sesuai videotron arena (bawaan 16:9) (F15-23).
   - [x] **Pengaturan > Buku**: sampul, logo kiri dan kanan, kota, teks kaki, penanda tangan dan gambar tanda tangan Buku Acara dan Buku Hasil bila panitia mau (F15-15, F15-18).
   - [x] **Situs > Konten halaman publik > Galeri**: bila memakai R2, isi bucket foto, domain, dan folder (token Cadangan perlu izin Object Read & Write untuk bucket itu); tanpa R2 foto disimpan di server (F15-01).
   - [x] **Pengaturan > Sponsor**: unggah logo sponsor (PNG/JPG/WEBP/SVG, paling besar 1 MB); bagian "Didukung oleh" baru tampil setelah ada sponsor yang tampil (F15-40).
6. [x] Folder yang harus bisa ditulisi www-data (dibuat sendiri saat pertama dipakai): `public/unggahan/galeri/` (foto Galeri selama R2 belum diatur), `public/unggahan/sponsor/` (logo sponsor), dan `public/unggahan/buku/` (gambar Pengaturan > Buku), semuanya di volume `unggahan`, serta `writable/cache/buku-hasil/`. Berkas tugas F15-04 menulis `writable/unggahan/galeri/`, tetapi kode menyimpan foto di `public/unggahan/galeri/`. Bila unggah atau unduh gagal karena izin: `mlk <lingkungan> exec -u root app chown -R www-data:www-data /app/writable /app/public/unggahan`.
7. [x] Periksa staging:
   - [x] Ubah pendaftaran dengan banyak atlet (60 atau lebih): hapus satu atlet, pastikan namanya tampil di jendela konfirmasi, atlet lain utuh, dan kiriman di Network peramban `application/json` (F15-05 hapus eksplisit, F15-07).
   - [x] Buka halaman ubah yang sama di dua tab, simpan di tab pertama lalu di tab kedua: tab kedua ditolak dengan "Pendaftaran ini sudah diubah sejak halaman ini dibuka …" (F15-06). Hal yang sama di Jadwal pertandingan per hari (F15-36).
   - [x] `/layar` (tab hari, Cari acara, Sekarang, Pratinjau), Isian wasit (Isi peringkat dari prestasi, isian angin dan O/X/P), Rekap UPP, Unduh Buku Acara dan Buku Hasil (A4/F4), `/hasil/lengkap`, BIB khusus (buat satu, unduh JPG, hapus), dasbor kartu Hari ini, menu admin baru, Sobat di ponsel Android dan iPhone (kotak tanya di atas keyboard, F15-42).
8. [x] `mlk deploy produksi`, lalu langkah 1–6 di produksi (`mlk produksi spark …`). Cloudflare tidak perlu dibersihkan (alamat aset bersidik isi berkas, K253).
9. [x] Beri tahu:
   - [x] panitia: Kode web hari 1 (108–110), hari 3 sore, dan hari 4 (172, 173, 176–187) berbeda dengan buku cetakan panitia revisi 2 (K275, K284, K288);
   - [x] operator videotron: kirim ulang `/layar` (tab hari, Cari, Sekarang, Pratinjau; tautan lama tetap jalan);
   - [x] wasit: tombol **Isi peringkat dari prestasi** hanya mengisi kotak, peringkat yang disimpan tetap keputusan wasit (K299);
   - [x] admin: tab panel yang dibuka sebelum deploy ditolak sekali, muat ulang halaman. Panduan admin hari lomba revisi 21 (`dokumen/pdf/panduan-admin-hari-lomba.pdf`) siap dibagikan.
10. [ ] **Setelah lomba selesai 12 Desember** (bukan sebelumnya):
    - [ ] **Pengaturan > Data acara > Mode arsip**: nyalakan **Mode arsip menyala**, isi ucapan terima kasih atau biarkan kosong untuk ucapan bawaan, lihat **Pratinjau**, lalu simpan (F15-03). Mematikannya mengembalikan web seperti semula.
    - [ ] **Hasil > Laporan akhir**: nyalakan **Tampilkan halaman Ringkasan** lalu **Simpan** supaya `/ringkasan` terbuka untuk umum (bawaan mati, 404) (F15-02); unduh Laporan akhir PDF dan Excel untuk panitia.

### Daftar periksa deploy Tahap 16 (pemilik)

**Selesai: dijalankan pemilik di staging dan produksi, dilaporkan 10 Desember 2026 (K379); pemilik tidak melaporkan temuan staging atau produksi.**

Satu kali deploy kapan pun setelah Tahap 16 selesai (K327); boleh bersamaan dengan deploy Tahap 15 di atas, karena `mlk deploy` memasang isi `main` dan menjalankan semua migrasi yang belum. Rincian di panduan pemasangan produksi revisi 31 bagian 10. Kerjakan di staging dulu, lalu produksi.

1. [x] `mlk deploy staging`. Migrasi Tahap 16 hanya satu dan hanya menambah tabel:
   - [x] `2026-12-09-100000_BuatTabelLangkahDasbor` (F16-07: tabel `langkah_dasbor`). Periksa dengan `mlk staging spark migrate:status`.
2. [x] Buka **Dasbor** sekali: langkah **Tahap berikutnya** terisi sendiri (delapan langkah lama). Ubah, urutkan, atau tambah langkah di **Pengaturan > Tahap dasbor** bila perlu (F16-07).
3. [x] **Pengaturan > Halaman depan**, pil **Tombol dan menu**: periksa pilihan tombol kepala, tombol hero, dan tempat butir menu; bawaan **Otomatis** mengikuti keadaan pendaftaran dan masa lomba (F16-02).
4. [x] **Pengaturan > Istilah**, kelompok Jadwal: isi UPP dan ISHOMA bila panitia ingin sebutan lain (F16-05).
5. [x] **Pengaturan > Nomor lomba**: isi **Cara start** nomor yang belum diatur sekaligus lewat saringan dan kotak centang (F16-11).
6. [x] Periksa staging:
   - [x] Halaman publik di ponsel: kapsul kepala bergradasi saat digulir, kaki putih empat kolom, Sponsor rata tengah (F16-01); menu bawah masa lomba Beranda, Jadwal, Hasil, Bantuan, Bagikan (K328).
   - [x] `/cek-jadwal`: cari nama atlet atau sekolah, hasil 30 pertama dengan ajakan mempersempit pencarian (F16-03).
   - [x] Halaman Jadwal: **Unduh** PDF dan JPG per hari tanpa ZIP; hari dengan banyak gambar memberi beberapa JPG (F16-04).
   - [x] Panel: simpan satu pengaturan (jendela pesan mendaftar yang berubah), Daftar ulang **Ikut** (pesan singkat yang hilang sendiri), galat isian tetap kotak merah (F16-06); pil di Pengaturan yang penuh (F16-09); tabel ringkas berhalaman 24 (F16-08).
7. [x] `mlk deploy produksi`, lalu langkah 2–5 di produksi. Cloudflare tidak perlu dibersihkan (K253).
8. [x] Beri tahu admin: pesan simpan kini muncul di jendela; tekan **Tutup** atau Esc. Panduan admin hari lomba revisi 22 (`dokumen/pdf/panduan-admin-hari-lomba.pdf`) siap dibagikan.

### Lainnya

- **Langkah panel tanpa kode** (panitia): nyalakan halaman Jadwal (produksi 7 Desember menjawab 404 di `/jadwal`) dan, saat lomba, sakelar "Tampilkan hasil di atas (hari lomba)"; perbaiki teks tahap "REGISTRASI ULANG, PENGAMBILAN NOMER BIB dan ID CARD" (NOMER → NOMOR, huruf besar-kecil) dan spasi sebelum tanda baca ("online .", "ulang :") di data acara; ganti teks kaki "Developed by : Mr. F" bila perlu; langkah panel K302 butir 6.
- Ditunda tanpa berkas tugas: unduhan Word Rekap UPP (K291). Kolom Tanggal Daftar dan Waktu Lunas di Excel pendaftaran masih bentuk basis data (`2026-11-02 10:22:33`); ubah bila pemilik meminta (catatan F15-25).
- Lomba 9–12 Desember 2026 (K186); Tahap 15 dan Tahap 16 sudah ditutup (Tahap 16 dikerjakan selama lomba, K317).

## Selesai

- Tahap 0 — Fondasi: [`arsip/tahap-0.md`](arsip/tahap-0.md).
- Tahap 1 — Kerangka: [`arsip/tahap-1.md`](arsip/tahap-1.md).
- Tahap 2 — Pengaturan: [`arsip/tahap-2.md`](arsip/tahap-2.md).
- Tahap 3 — Halaman depan: [`arsip/tahap-3.md`](arsip/tahap-3.md).
- Tahap 4 — Pendaftaran: [`arsip/tahap-4.md`](arsip/tahap-4.md).
- Tahap 5 — Bukti dan cek: [`arsip/tahap-5.md`](arsip/tahap-5.md). Selesai 12 November 2026, lebih dulu dari Tahap 4; uji gabungan wizard → cek → bukti dijalankan penutupan Tahap 4.
- Tahap 6 — Panel data: [`arsip/tahap-6.md`](arsip/tahap-6.md). Selesai 12 November 2026; F6-01 sampai F6-07 (#47, #50, #49, #51, #52, #54, #53) dan penutupan F6-08.
- Tahap 7 — Penyelesaian: [`arsip/tahap-7.md`](arsip/tahap-7.md). Selesai 18 November 2026; F7-01 sampai F7-06 dan tugas sisipan F7-08 sampai F7-33, penutupan F7-07.
- Tahap 8 — Hari lomba dan hasil: [`arsip/tahap-8.md`](arsip/tahap-8.md). Selesai 18 November 2026; F8-01 sampai F8-05 dan F8-07 (#102, #103, #104, #113, #114, #107), penutupan F8-06 bersama F7-06.
- Tahap 9 — Rombak tampilan dan fitur publik hari lomba: [`arsip/tahap-9.md`](arsip/tahap-9.md). Selesai 22 November 2026; F9-01 sampai F9-17 dan F9-19 (#121–#150), penutupan F9-18 (#151).
- Tahap 10 — Identitas visual anime, panel admin, dan data terbaru: [`arsip/tahap-10.md`](arsip/tahap-10.md). Selesai 22 November 2026; F10-01 sampai F10-10, F10-12, F10-13 (#172–#203) dan gambar G10-01 sampai G10-13, penutupan F10-11.
- Tahap 11 — Pelajaran hasil Seri 1: [`arsip/tahap-11.md`](arsip/tahap-11.md). Selesai 23 November 2026; F11-01 sampai F11-07 dan F11-09 sampai F11-12 (#211–#224), penutupan F11-08. Gambar G11-01 (kartu kelompok umur, #236) dan G11-02 (latar hero kiri, #237) dari Codex dipasang 24 November 2026; PR #230 dan #231 dari brief lama ditutup.
- Tugas sisipan Tahap 11 setelah penutupan: F11-15 kartu KU dan pita fakta halaman depan (K179), F11-16 peran juri (K181, #234), F11-17 migrasi server ke Docker (K182, #235), F11-18 tunnel Cloudflare di host VPS (K184, #241), F11-19 pemeriksaan pembaruan untuk data pindahan (K185, #242), F11-20 data awal sesuai isian panitia di produksi (K186, #244), F11-21 salinan cadangan R2 diatur di panel (K187, #243), F11-23 perintah `mlk deploy` dan `mlk pasang` (K189, #245), F11-24 foto hero baru, slideshow 3 detik, dan logo di kanan judul ponsel (K191, #250), F11-25 videotron bergaya baru dan sebutan Heat atau Seri (K192, #251), F11-22 ganti atlet seperti Seri 1 dengan dua sakelar (K188, #246), F11-26 pemeriksaan server `mlk periksa` dan Setup script cloud (K193, #253).
- Tahap 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup: [`arsip/tahap-12.md`](arsip/tahap-12.md). Selesai 2 Desember 2026; F12-01 sampai F12-11 (#256–#268), penutupan #270. Gambar G12-01 avatar atlet dari Codex digabung 4 Desember 2026 (#290).
- Tahap 13 — Hari lomba Seri 2: [`arsip/tahap-13.md`](arsip/tahap-13.md). Selesai 3 Desember 2026; F13-01 sampai F13-07 dan F13-09 (#274–#281), penutupan F13-08; tugas sisipan F13-10 sampai F13-14 (#283, #285–#288) dan penutupan F13-15.
- Tahap 14 — Penyempurnaan sebelum hari lomba Seri 2: [`arsip/tahap-14.md`](arsip/tahap-14.md). Selesai 4 Desember 2026; F14-01 sampai F14-19 (#292–#322) dan gambar G14-01 (#312), G14-02 (#311), dan G14-03 (#324); sisipan #303, #307, #313.
- Tahap 15 — Setelah lomba Seri 2 (dikerjakan sebelum lomba): [`arsip/tahap-15.md`](arsip/tahap-15.md). Selesai 8 Desember 2026 (K316); F15-01 sampai F15-42 tanpa F15-21 (digabung ke F15-15), termasuk dua berkas F15-05 (BIB khusus #335 dan ubah pendaftaran hapus eksplisit #372), PR #334–#399; sisipan K261–K269 (#327–#332, #336) dan K288–K290 (#351); penutupan F15-04.
- Tahap 16 — Tampilan hari lomba dan panel admin ringkas: [`arsip/tahap-16.md`](arsip/tahap-16.md). Selesai 8 Desember 2026; F16-01 sampai F16-09 dan F16-11 (#405–#418), sisipan K328 (#417), penutupan F16-10.

## Menunggu pemilik

- Setelah lomba selesai 12 Desember: butir 10 Daftar periksa deploy Tahap 15 (Mode arsip, halaman Ringkasan, unduh Laporan akhir).
- Deploy Tahap 17 (PR #422 dan seterusnya) bila belum ikut terpasang: `mlk deploy staging` lalu produksi, dan langkah "Setelah deploy" di kolom Catatan tabel Tahap 17 (agen tidak punya akses ke VPS, K182).
- Pemeriksaan di perangkat nyata yang tidak bisa dilakukan agen: kotak tanya Sobat di Android dan iPhone (F15-42), unggah foto Galeri ke R2 sungguhan (F15-01), dan videotron arena dengan rasio selain 16:9 (F15-23).
- Temuan F11-26 dari luar server yang belum tercatat diperbaiki: `http://mac2026.web.id/` belum dialihkan ke `https://` dan staging belum mengirim `X-Robots-Tag: noindex`. Periksa dengan `sudo mlk periksa` di VPS.
