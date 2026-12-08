# Progres

Diperbarui: 8 Desember 2026 (Tahap 16 selesai dan diarsipkan, F16-10)

## Sedang berjalan

Tidak ada tahap yang sedang dikerjakan. Menunggu deploy Tahap 15 dan 16 serta jawaban pemilik atas butir konfirmasi Tahap 16.

### Tahap 16 (selesai)

Tahap 16 — Tampilan hari lomba dan panel admin ringkas **selesai 8 Desember 2026** dan dipindah ke [`agent/arsip/tahap-16.md`](arsip/tahap-16.md). Dikerjakan selama lomba sebagai pengecualian pemilik (K317): F16-01 sampai F16-09 dan F16-11 (#405–#418), sisipan K328 menu bawah ponsel (#417), penutupan F16-10. Deploy sekali kapan pun (K327): lihat **Daftar periksa deploy Tahap 16** di bagian Berikutnya.

**Untuk dikonfirmasi pemilik** (pilihan sub-agen yang berbeda dari bunyi keputusan; bila pemilik setuju, cukup dicatat; bila tidak, jadi tugas kecil):

1. Tombol dan menu (F16-02, K319): (a) selama pendaftaran dibuka dan Jadwal menyala, tombol hero kedua tetap "Lihat jadwal lomba", bukan Cek Pendaftaran seperti bunyi K319 butir 2; (b) pilihan tombol kepala hanya mengganti tombol Cek, Daftar tetap di sebelahnya selama pendaftaran dibuka; (c) mode arsip: hero mengabaikan pilihan admin, kepala dan menu tetap mengikuti; (d) Bagikan, notifikasi, dan Pasang aplikasi hanya bisa Lainnya atau Sembunyi; (e) pada Otomatis, butir yang sudah menjadi tombol kepala disembunyikan dari menu.
2. Unduh jadwal JPG (F16-04, K320): hari dengan satu gambar bernama `jadwal-<hari>.jpg` tanpa `-1`.
3. UPP di Buku Acara (F16-05, K321): judul ringkasan tetap "Upacara Penghormatan Pemenang" selama kepanjangan UPP di Istilah masih bawaan; keluaran lain memakai "upacara penyerahan piala".
4. Jendela pesan (F16-06, K322): (a) bila jendela dan galat datang bersama, galat tampil sebagai kotak di bawah jendela; (b) jendela pendaftaran massal menjadi peringatan kuning bila sebagian baris tidak berubah.
5. Tahap dasbor (F16-07, K323): delapan langkah lama (termasuk klasemen), bukan tujuh; tanggal langkah disalin dari Agenda sekali dan tidak mengikuti ubahan Agenda sesudahnya.
6. Tabel ringkas (F16-08, K324): 24 per halaman (bukan 25) supaya kisi 2 dan 3 kolom penuh; Daftar peserta hari lomba tidak berhalaman.
7. Pil Pengaturan (F16-09, K325): nama dan pengelompokan pil sedikit berbeda dari berkas tugas (lihat arsip Tahap 16, catatan gelombang 3).

Tindak lanjut kecil yang belum dikerjakan (dari catatan gelombang 1): komentar "kaki tiga kolom" di blok F15-31 `masukan.css`; `HasilCaraStartTest::testJudulSeriDanTempatHasil` bisa gagal bergantung urutan uji; ubah satu nomor belum mencatat riwayat admin saat cara start diganti.

### Tahap 15 (selesai)

Tahap 15 — Setelah lomba Seri 2 **selesai 8 Desember 2026**: [`agent/arsip/tahap-15.md`](arsip/tahap-15.md). Semua PR Tahap 15 kecuali #336 belum tercatat terpasang di server: lihat **Daftar periksa deploy Tahap 15** di bagian Berikutnya.

### Prompt sesi berikutnya

Salin ke satu sesi baru (setelah pemilik menjawab butir konfirmasi Tahap 16):

```
Kerjakan tindak lanjut Tahap 16 repo arumiforge/milklife. Baca CLAUDE.md, agent/PROGRES.md, dan agent/ALUR-KERJA.md. Tanyakan ke pemilik tujuh butir "Untuk dikonfirmasi pemilik" Tahap 16 di PROGRES yang belum dijawab, catat jawabannya di agent/KEPUTUSAN.md (K baru) dan agent/ATURAN.md bila aturannya berubah. Butir yang ditolak pemilik dikerjakan sebagai tugas kecil, satu tugas satu PR (judul dan isi bahasa Inggris, commit sebagai Arumi Studios tanpa atribusi AI); jalankan uji yang terkena, tunggu CI hijau, gabungkan bila pemilik meminta, perbarui PROGRES. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

## Berikutnya

### Daftar periksa deploy Tahap 15 (pemilik)

Satu kali deploy memasang semua PR Tahap 15. Waktu: malam 8 Desember, sebelum lomba 9 Desember 07.00 (F15-09 Cara start harus terpasang sebelum 1000 m KU 12). Bila tidak sempat, pasang pada malam hari setelah lomba hari itu, karena halaman Jadwal pertandingan per hari (F15-36) dan penjaga versi menolak tab yang dibuka sebelum deploy sekali (muat ulang halamannya). Rincian di panduan pemasangan produksi revisi 30 bagian 10 (`dokumen/pdf/panduan-pemasangan-produksi.pdf`). Kerjakan di staging dulu, lalu produksi.

1. [ ] `mlk deploy staging`. Perintah ini menjalankan `migrate --all`. Migrasi Tahap 15, semuanya hanya menambah tabel atau kolom:
   - [ ] `2026-12-04-200000_TambahAlbumFotoGaleri` (F15-01: kolom album foto di `galeri`, tabel `galeri_foto` dan `galeri_r2`)
   - [ ] `2026-12-04-210000_BuatTabelBibKhusus` (F15-05 BIB khusus: tabel `bib_khusus`)
   - [ ] `2026-12-07-100000_TambahCaraStartNomor` (F15-09: kolom `nomor_lomba.cara_start`)
   - [ ] `2026-12-07-140000_TambahIsianLaporan` (F15-14: kolom angin dan ketinggian di `babak` dan `hasil`)
   - [ ] `2026-12-08-100000_BuatTabelSponsor` (F15-40: tabel `sponsor`)

   Periksa dengan `mlk staging spark migrate:status`. Dua yang pertama mungkin sudah jalan saat #336 dipasang 6 Desember; `migrate --all` hanya menjalankan yang belum.
2. [ ] `mlk staging spark jadwal:awal --timpa`: memasang jadwal FIKS dengan UPP panitia, urut jam, kode 101–187 (F15-08, F15-20, K288, K289). Perintah menampilkan rencana lengkap dulu dan menanyakan setiap babak yang berubah struktur (y/n); babak yang sudah terbit tidak disentuh. Jangan tekan **Beri kode** sesudahnya. Lalu `mlk staging spark pembaruan:periksa` sampai tidak ada `[PERLU]`.
3. [ ] **Hari lomba > Jadwal pertandingan**: bila kotak **Langkah berikutnya** menandai Lempar Lembing Putri KU 15 di dua UPP, hapus centangnya dari **UPP Jumat 16.00** (nomor itu hanya di UPP Jumat 11 Desember 10.30, K293).
4. [ ] **Pengaturan > Nomor lomba**: isi **Cara start** semua nomor sebelum membagi heat (F15-09); nomor yang belum diisi bertanda "Cara start belum diatur".
5. [ ] Pengaturan panel lain:
   - [ ] **Pengaturan > Istilah**: tanpa isian, judul kolom memakai bawaan Rank, Time, Distance, Points; tekan **Pakai paket Indonesia** bila panitia ingin Per. dan Poin (F15-13, F15-22, K295).
   - [ ] **Hasil > Videotron**: bila dulu ada gambar latar unggahan, centang **Hapus gambar latar** lalu simpan; pilih **Rasio slide** sesuai videotron arena (bawaan 16:9) (F15-23).
   - [ ] **Pengaturan > Buku**: sampul, logo kiri dan kanan, kota, teks kaki, penanda tangan dan gambar tanda tangan Buku Acara dan Buku Hasil bila panitia mau (F15-15, F15-18).
   - [ ] **Situs > Konten halaman publik > Galeri**: bila memakai R2, isi bucket foto, domain, dan folder (token Cadangan perlu izin Object Read & Write untuk bucket itu); tanpa R2 foto disimpan di server (F15-01).
   - [ ] **Pengaturan > Sponsor**: unggah logo sponsor (PNG/JPG/WEBP/SVG, paling besar 1 MB); bagian "Didukung oleh" baru tampil setelah ada sponsor yang tampil (F15-40).
6. [ ] Folder yang harus bisa ditulisi www-data (dibuat sendiri saat pertama dipakai): `public/unggahan/galeri/` (foto Galeri selama R2 belum diatur), `public/unggahan/sponsor/` (logo sponsor), dan `public/unggahan/buku/` (gambar Pengaturan > Buku), semuanya di volume `unggahan`, serta `writable/cache/buku-hasil/`. Berkas tugas F15-04 menulis `writable/unggahan/galeri/`, tetapi kode menyimpan foto di `public/unggahan/galeri/`. Bila unggah atau unduh gagal karena izin: `mlk <lingkungan> exec -u root app chown -R www-data:www-data /app/writable /app/public/unggahan`.
7. [ ] Periksa staging:
   - [ ] Ubah pendaftaran dengan banyak atlet (60 atau lebih): hapus satu atlet, pastikan namanya tampil di jendela konfirmasi, atlet lain utuh, dan kiriman di Network peramban `application/json` (F15-05 hapus eksplisit, F15-07).
   - [ ] Buka halaman ubah yang sama di dua tab, simpan di tab pertama lalu di tab kedua: tab kedua ditolak dengan "Pendaftaran ini sudah diubah sejak halaman ini dibuka …" (F15-06). Hal yang sama di Jadwal pertandingan per hari (F15-36).
   - [ ] `/layar` (tab hari, Cari acara, Sekarang, Pratinjau), Isian wasit (Isi peringkat dari prestasi, isian angin dan O/X/P), Rekap UPP, Unduh Buku Acara dan Buku Hasil (A4/F4), `/hasil/lengkap`, BIB khusus (buat satu, unduh JPG, hapus), dasbor kartu Hari ini, menu admin baru, Sobat di ponsel Android dan iPhone (kotak tanya di atas keyboard, F15-42).
8. [ ] `mlk deploy produksi`, lalu langkah 1–6 di produksi (`mlk produksi spark …`). Cloudflare tidak perlu dibersihkan (alamat aset bersidik isi berkas, K253).
9. [ ] Beri tahu:
   - [ ] panitia: Kode web hari 1 (108–110), hari 3 sore, dan hari 4 (172, 173, 176–187) berbeda dengan buku cetakan panitia revisi 2 (K275, K284, K288);
   - [ ] operator videotron: kirim ulang `/layar` (tab hari, Cari, Sekarang, Pratinjau; tautan lama tetap jalan);
   - [ ] wasit: tombol **Isi peringkat dari prestasi** hanya mengisi kotak, peringkat yang disimpan tetap keputusan wasit (K299);
   - [ ] admin: tab panel yang dibuka sebelum deploy ditolak sekali, muat ulang halaman. Panduan admin hari lomba revisi 21 (`dokumen/pdf/panduan-admin-hari-lomba.pdf`) siap dibagikan.
10. [ ] **Setelah lomba selesai 12 Desember** (bukan sebelumnya):
    - [ ] **Pengaturan > Data acara > Mode arsip**: nyalakan **Mode arsip menyala**, isi ucapan terima kasih atau biarkan kosong untuk ucapan bawaan, lihat **Pratinjau**, lalu simpan (F15-03). Mematikannya mengembalikan web seperti semula.
    - [ ] **Hasil > Laporan akhir**: nyalakan **Tampilkan halaman Ringkasan** lalu **Simpan** supaya `/ringkasan` terbuka untuk umum (bawaan mati, 404) (F15-02); unduh Laporan akhir PDF dan Excel untuk panitia.

### Daftar periksa deploy Tahap 16 (pemilik)

Satu kali deploy kapan pun setelah Tahap 16 selesai (K327); boleh bersamaan dengan deploy Tahap 15 di atas, karena `mlk deploy` memasang isi `main` dan menjalankan semua migrasi yang belum. Rincian di panduan pemasangan produksi revisi 31 bagian 10. Kerjakan di staging dulu, lalu produksi.

1. [ ] `mlk deploy staging`. Migrasi Tahap 16 hanya satu dan hanya menambah tabel:
   - [ ] `2026-12-09-100000_BuatTabelLangkahDasbor` (F16-07: tabel `langkah_dasbor`). Periksa dengan `mlk staging spark migrate:status`.
2. [ ] Buka **Dasbor** sekali: langkah **Tahap berikutnya** terisi sendiri (delapan langkah lama). Ubah, urutkan, atau tambah langkah di **Pengaturan > Tahap dasbor** bila perlu (F16-07).
3. [ ] **Pengaturan > Halaman depan**, pil **Tombol dan menu**: periksa pilihan tombol kepala, tombol hero, dan tempat butir menu; bawaan **Otomatis** mengikuti keadaan pendaftaran dan masa lomba (F16-02).
4. [ ] **Pengaturan > Istilah**, kelompok Jadwal: isi UPP dan ISHOMA bila panitia ingin sebutan lain (F16-05).
5. [ ] **Pengaturan > Nomor lomba**: isi **Cara start** nomor yang belum diatur sekaligus lewat saringan dan kotak centang (F16-11).
6. [ ] Periksa staging:
   - [ ] Halaman publik di ponsel: kapsul kepala bergradasi saat digulir, kaki putih empat kolom, Sponsor rata tengah (F16-01); menu bawah masa lomba Beranda, Jadwal, Hasil, Bantuan, Bagikan (K328).
   - [ ] `/cek-jadwal`: cari nama atlet atau sekolah, hasil 30 pertama dengan ajakan mempersempit pencarian (F16-03).
   - [ ] Halaman Jadwal: **Unduh** PDF dan JPG per hari tanpa ZIP; hari dengan banyak gambar memberi beberapa JPG (F16-04).
   - [ ] Panel: simpan satu pengaturan (jendela pesan mendaftar yang berubah), Daftar ulang **Ikut** (pesan singkat yang hilang sendiri), galat isian tetap kotak merah (F16-06); pil di Pengaturan yang penuh (F16-09); tabel ringkas berhalaman 24 (F16-08).
7. [ ] `mlk deploy produksi`, lalu langkah 2–5 di produksi. Cloudflare tidak perlu dibersihkan (K253).
8. [ ] Beri tahu admin: pesan simpan kini muncul di jendela; tekan **Tutup** atau Esc. Panduan admin hari lomba revisi 22 (`dokumen/pdf/panduan-admin-hari-lomba.pdf`) siap dibagikan.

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

- Deploy Tahap 15 dan Tahap 16 ke staging dan produksi: daftar periksa di bagian Berikutnya (agen tidak punya akses ke VPS, K182).
- Jawaban atas tujuh butir **Untuk dikonfirmasi pemilik** Tahap 16 di bagian Sedang berjalan.
- Pemeriksaan di perangkat nyata yang tidak bisa dilakukan agen: kotak tanya Sobat di Android dan iPhone (F15-42), unggah foto Galeri ke R2 sungguhan (F15-01), dan videotron arena dengan rasio selain 16:9 (F15-23).
- Temuan F11-26 dari luar server yang belum tercatat diperbaiki: `http://mac2026.web.id/` belum dialihkan ke `https://` dan staging belum mengirim `X-Robots-Tag: noindex`. Periksa dengan `sudo mlk periksa` di VPS.
