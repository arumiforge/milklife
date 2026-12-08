# Progres

Diperbarui: 8 Desember 2026 (Tahap 16 gelombang 1–4 selesai, tinggal penutupan F16-10)

## Sedang berjalan

### Tahap 16 — Tampilan hari lomba dan panel admin ringkas

Direncanakan 8 Desember 2026 dari pesan dan wawancara pemilik (K317–K326). Dikerjakan **selama lomba** sebagai pengecualian pemilik (K317): PR hijau langsung digabung, dan **server diperbarui sekali setelah semua tugas Tahap 16 beres, kapan pun waktunya** (K327, menggantikan aturan pemasangan malam hari K317 butir 2). Diperiksa 8 Desember: tidak ada PR terbuka atau tugas tersisa yang sudah menangani permintaan ini. Paling banyak tiga sub-agen sekaligus (K212); berkas bersama `app/Config/Routes.php` dan `masukan.css` dirapikan koordinator saat rebase.

| Tugas | Status | Gelombang | PR |
|---|---|---|---|
| [F16-11 Cara start banyak nomor sekaligus](tugas/F16-11-cara-start-massal.md) (K326) | selesai | 1 | #405 |
| [F16-01 Kapsul kepala bergradasi saat digulir, kaki putih empat kolom, Sponsor rata tengah](tugas/F16-01-kepala-kaki-sponsor.md) (K318) | selesai | 1 | #406 |
| [F16-03 Halaman Cek Jadwal](tugas/F16-03-cek-jadwal.md) (K319 butir 1) | selesai | 1 | #407 |
| [F16-04 Unduh jadwal publik PDF/JPG tanpa ZIP](tugas/F16-04-unduh-jadwal-gambar.md) (K320) | selesai | 2 | #409 |
| [F16-02 Tombol kepala, hero, dan menu diatur dari panel](tugas/F16-02-tombol-menu-diatur.md) (K319) | selesai | 2 | #411 |
| [F16-07 Tahap berikutnya di dasbor diatur dari panel](tugas/F16-07-tahap-dasbor-diatur.md) (K323; migrasi `2026-12-09-100000`) | selesai | 2 | #410 |
| [F16-05 UPP dan ISHOMA di menu Istilah](tugas/F16-05-istilah-upp-ishoma.md) (K321) | selesai | 3 | #412 |
| [F16-08 Tabel panel ringkas](tugas/F16-08-tabel-admin-ringkas.md) (K324) | selesai | 3 | #414 |
| [F16-09 Pil di halaman Pengaturan yang penuh](tugas/F16-09-pil-pengaturan.md) (K325) | selesai | 3 | #415 |
| [F16-06 Jendela pesan untuk tindakan penting](tugas/F16-06-jendela-pesan-admin.md) (K322) | selesai | 4 | #418 |
| [F16-10 Penutupan Tahap 16](tugas/F16-10-penutupan-tahap-16.md) | rencana | sesudah 4 | |

Urutan gelombang mengikuti berkas yang disentuh dan kebutuhan hari lomba: F16-11 paling dulu karena cara start harus terisi sebelum heat dibagi (K326); F16-02 menunggu kaki F16-01 dan rute Cek Jadwal F16-03; F16-05 menunggu bagian unduh `jadwal/index.php` F16-04; F16-08 menunggu kolom centang F16-11 di `nomor_lomba/index.php`; F16-09 menunggu bagian Tombol dan menu F16-02 di `halaman_depan.php`; F16-06 menyentuh banyak pengendali sehingga berjalan sendiri setelah F16-08 dan F16-09.

Catatan gelombang 1 (untuk tugas berikutnya atau penutupan F16-10):

- Komentar blok F15-31 di `masukan.css` (sekitar baris 2280) masih menyebut "kaki tiga kolom" di antara permukaan bergradasi; ganti menjadi "baris bawah kaki dan kapsul kepala" saat ada PR yang menyentuh blok itu (F16-01 tidak boleh menyentuhnya).
- `HasilCaraStartTest::testJudulSeriDanTempatHasil` bisa gagal bergantung urutan uji di satu basis data ("Section 1" alih-alih "Kelompok 1", sisa Istilah dari uji lain); terjadi juga di `main` sebelum F16-11. Belum diperbaiki.
- Formulir ubah satu nomor belum mencatat riwayat admin saat cara start diganti (pengisian massal F16-11 mencatatnya); tindak lanjut kecil bila pemilik mau.
- Cek Jadwal memakai sebutan keadaan halaman Jadwal (Belum mulai, Berlangsung, Selesai) dan menampilkan 30 atlet pertama dengan ajakan mempersempit pencarian bila lebih.

Catatan gelombang 2 dan F16-05:

- Deploy Tahap 16 menjalankan migrasi `2026-12-09-100000_BuatTabelLangkahDasbor` (F16-07, hanya menambah tabel `langkah_dasbor`); langkah dasbor terisi sendiri saat dasbor pertama dibuka (delapan langkah lama, termasuk klasemen, bukan tujuh seperti K323). Tanggal langkah disalin dari Agenda sekali saat terisi dan tidak mengikuti ubahan Agenda sesudahnya.
- Jadwal publik JPG (F16-04): hari dengan satu gambar bernama `jadwal-<hari>.jpg` tanpa `-1`; hari dengan banyak gambar `-1`, `-2`, dan seterusnya.
- **Untuk dikonfirmasi pemilik (F16-02, K319):** (1) selama pendaftaran dibuka dan Jadwal menyala, tombol hero kedua tetap "Lihat jadwal lomba" (perilaku F15-40), bukan Cek Pendaftaran seperti bunyi K319 butir 2; (2) pilihan tombol kepala admin hanya mengganti tombol Cek, Daftar tetap di sebelahnya selama pendaftaran dibuka; label pengganti hanya untuk tombol yang dipilih; (3) mode arsip: hero mengabaikan pilihan admin, kepala dan menu tetap mengikuti; (4) Bagikan, notifikasi, dan Pasang aplikasi hanya bisa Lainnya atau Sembunyi; (5) pada Otomatis, butir yang sudah menjadi tombol kepala disembunyikan dari menu. `app/Config/HalamanDepan.php` masih menyimpan bawaan `bilah_atas_*` untuk pembacaan awal sekali.
- **Untuk dikonfirmasi pemilik (F16-05, K321):** judul ringkasan UPP di Buku Acara tetap "Upacara Penghormatan Pemenang" (sebutan panitia) selama kepanjangan UPP di Istilah masih bawaan, sedangkan keluaran lain memakai "upacara penyerahan piala"; satu baris di `BukuAcara::judulUpp()` bila pemilik ingin satu sebutan.

Catatan gelombang 3:

- Tabel panel ringkas (F16-08): Galeri foto dan daftar hari Lembar juri/Isian wasit berhalaman 24 (bukan 25 seperti K324) supaya kisi 2 dan 3 kolom berakhir penuh; Daftar peserta hari lomba tidak berhalaman (dikelompokkan per KU). Bilah saringan Nomor lomba masih dua baris di 1024 px; tabel lebar (Atlet, Rekap kehadiran per atlet) tetap bergulir mendatar di dalam bingkainya.
- Pil Pengaturan (F16-09): nama dan pengelompokan pil sedikit berbeda dari berkas tugas (Pendaftaran "Batas dan regu" termasuk Tampilan usia; isian WhatsApp di pil Tombol dan menu; Buku "Kaki halaman" terpisah dari "Kop dan logo"; Sobat MilkLife pil "Sambungan"; Pengumuman pil "Pratinjau"; Cadangan impor di "Unduh dan impor"). Tautan lama berjangkar (`cadangan#salinan-r2`) dialihkan ke pil yang benar. Menyalakan Pengumuman tanpa judul kini kembali ke `?tab=pengumuman#judul` dengan pesan.

Sisipan pemilik 8 Desember (K328): menu bawah ponsel pada masa lomba tanpa Cek Jadwal (labelnya terpotong): Beranda, Jadwal, Hasil, Bantuan, Bagikan (`MenuPublik::bawah()`, #417).

Catatan gelombang 4:

- Jendela pesan panel (F16-06): simpanan dan tindakan penting memakai `pesan_jendela()` (jendela `<dialog>` dengan daftar yang berubah, mis. "Batas atlet per sekolah pada satu nomor: 25 → 30"); `pesan_sukses` biasa menjadi pesan singkat yang hilang sendiri sekitar 6 detik; `pesan_galat` biasa menjadi jendela "Belum berhasil". Galat yang menyertai isian bertanda merah tetap kotak lewat `->with('pesan_singkat', true)` (Jadwal, Hasil, Seri, Tabel skor, dan enam halaman hari lomba seperti Daftar ulang). Pengendali baru ikut pola ini. Tanpa migrasi.
- **Untuk dikonfirmasi pemilik (F16-06, K322):** (1) bila jendela dan galat datang bersama, galat tampil sebagai kotak di bawah jendela (mis. peringatan Seri bagi bahwa batas 3 atlet per sekolah tidak terpenuhi); (2) jendela pendaftaran massal menjadi peringatan kuning bila sebagian baris tidak berubah, galat merah hanya bila tidak ada yang berhasil.

### Tahap 15 (selesai)

Tahap 15 — Setelah lomba Seri 2 **selesai 8 Desember 2026** dan dipindah ke [`agent/arsip/tahap-15.md`](arsip/tahap-15.md). Semua tugasnya dikerjakan lebih awal atas permintaan pemilik (pengecualian K260 butir 1), termasuk penutupan F15-04 (K316): F15-01 sampai F15-42 kecuali F15-21 (digabung ke F15-15, K294), PR #334–#399.

- **Dua berkas tugas bernomor F15-05**: `agent/tugas/F15-05-bib-khusus.md` (BIB khusus, K268, #335, 4 Desember 2026) dan `agent/tugas/F15-05-ubah-pendaftaran-hapus-eksplisit.md` (ubah pendaftaran hapus eksplisit, K270, #372, 7 Desember 2026). Keduanya selesai; nomornya tidak diubah supaya tautan lama tetap benar. Sebut dengan nama berkasnya bila perlu dibedakan.
- BIB khusus (F15-05, K268) sebelumnya belum tercatat di sini: menu **Hari lomba > BIB > BIB khusus**, hanya akun admin; BIB bernama di luar sistem pendaftaran (tanpa biaya, rekap, heat, hasil), nomor melanjutkan nomor terakhir KU setelah BIB cadangan, unduh JPG per BIB dan ZIP. Deploy menjalankan migrasi `2026-12-04-210000` (tabel `bib_khusus`).
- Lomba 9–12 Desember 2026; sampai 13 Desember `main` hanya menerima dokumen agen dan pengecualian pemilik (K260 butir 1), termasuk Tahap 16 (K317). Semua PR Tahap 15 kecuali #336 belum tercatat terpasang di server: lihat **Daftar periksa deploy Tahap 15** di bagian Berikutnya.

### Prompt sesi berikutnya

Salin ke satu sesi baru (penutupan Tahap 16):

```
Kerjakan F16-10 Penutupan Tahap 16 repo arumiforge/milklife. Baca CLAUDE.md, agent/PROGRES.md, agent/ALUR-KERJA.md, dan agent/tugas/F16-10-penutupan-tahap-16.md. Arsipkan Tahap 16 ke agent/arsip/tahap-16.md (tabel tugas, PR #405–#418, catatan gelombang 1–4, sisipan K328) dan ringkas bagian Sedang berjalan. Tulis Daftar periksa deploy Tahap 16 di PROGRES (satu kali deploy kapan pun, K327; migrasi 2026-12-09-100000 tabel langkah_dasbor; periksa Tombol dan menu, langkah dasbor, Cek Jadwal, unduh jadwal JPG, jendela pesan, menu bawah ponsel K328). Perbarui panduan admin hari lomba dan rancangan web lalu buat ulang PDF (php spark dokumen:pdf) dengan baris revisi. Kumpulkan butir "Untuk dikonfirmasi pemilik" (F16-02, F16-04, F16-05, F16-06, F16-07, F16-08, F16-09) menjadi satu daftar untuk pemilik. Satu PR dokumen (judul dan isi bahasa Inggris), tunggu CI hijau, gabungkan, lalu tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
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

### Lainnya

- **Langkah panel tanpa kode** (panitia): nyalakan halaman Jadwal (produksi 7 Desember menjawab 404 di `/jadwal`) dan, saat lomba, sakelar "Tampilkan hasil di atas (hari lomba)"; perbaiki teks tahap "REGISTRASI ULANG, PENGAMBILAN NOMER BIB dan ID CARD" (NOMER → NOMOR, huruf besar-kecil) dan spasi sebelum tanda baca ("online .", "ulang :") di data acara; ganti teks kaki "Developed by : Mr. F" bila perlu; langkah panel K302 butir 6.
- Ditunda tanpa berkas tugas: unduhan Word Rekap UPP (K291). Kolom Tanggal Daftar dan Waktu Lunas di Excel pendaftaran masih bentuk basis data (`2026-11-02 10:22:33`); ubah bila pemilik meminta (catatan F15-25).
- Lomba 9–12 Desember 2026 (K186); Tahap 15 sudah ditutup; Tahap 16 direncanakan 8 Desember dan dikerjakan selama lomba (K317).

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

## Menunggu pemilik

- Deploy Tahap 15 ke staging dan produksi: daftar periksa di bagian Berikutnya (agen tidak punya akses ke VPS, K182).
- Pemeriksaan di perangkat nyata yang tidak bisa dilakukan agen: kotak tanya Sobat di Android dan iPhone (F15-42), unggah foto Galeri ke R2 sungguhan (F15-01), dan videotron arena dengan rasio selain 16:9 (F15-23).
- Temuan F11-26 dari luar server yang belum tercatat diperbaiki: `http://mac2026.web.id/` belum dialihkan ke `https://` dan staging belum mengirim `X-Robots-Tag: noindex`. Periksa dengan `sudo mlk periksa` di VPS.
