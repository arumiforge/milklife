# Progres

Diperbarui: 8 Desember 2026

## Sedang berjalan

Tahap 13 selesai 3 Desember 2026 dan dipindah ke [`agent/arsip/tahap-13.md`](arsip/tahap-13.md).

Tugas sisipan Tahap 13 (pesan pemilik 3 Desember 2026, K230–K235) selesai 3 Desember 2026: F13-10 sampai F13-14 dan penutupan F13-15, dicatat di arsip Tahap 13.

Gambar G12-01 avatar atlet dari Codex digabung 4 Desember 2026 (#290).

Tahap 14 — Penyempurnaan sebelum hari lomba Seri 2 selesai 4 Desember 2026 dan dipindah ke [`agent/arsip/tahap-14.md`](arsip/tahap-14.md): F14-01 sampai F14-19 (#292–#322), sisipan #303 (K257), #307, dan #313, gambar G14-01 (#312), G14-02 (#311), dan G14-03 animasi Sobat (#324).

Tahap 15 — Setelah lomba Seri 2 (K260) direncanakan 4 Desember 2026 dan **mulai dikerjakan 13 Desember 2026**, setelah lomba selesai. Sampai itu `main` hanya menerima dokumen agen. Tugas:

- F15-01 Galeri foto lomba (`agent/tugas/F15-01-galeri-foto-lomba.md`): selesai 4 Desember 2026 (#334, K267, digabung sebelum lomba sebagai pengecualian K260 butir 1); diperiksa ulang 7 Desember 2026 di `main` (semua butir Hasil ada, uji `Galeri|Unggahan|Cadangan` hijau). Pemasangan: deploy menjalankan migrasi `2026-12-04-200000` (kolom album foto di `galeri`, tabel `galeri_foto` dan `galeri_r2`); untuk R2 buat bucket foto terpisah dengan custom domain, beri token Cadangan izin Object Read & Write untuk bucket itu, lalu isi bucket, domain, dan folder di Pengaturan > Galeri (panduan pemasangan produksi, bagian Galeri). Tanpa R2, foto disimpan di server.
- F15-02 Laporan akhir panitia dan ringkasan publik (`agent/tugas/F15-02-laporan-akhir-ringkasan.md`): selesai 7 Desember 2026 (#374); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Menu admin Hasil > **Laporan akhir** (pratinjau, Unduh PDF A4/F4, Unduh Excel satu lembar per tabel, tautan Buku Hasil dan Hasil Lengkap); halaman publik `/ringkasan` bersakelar `Ringkasan.tampil` bawaan mati (404), nyalakan di Laporan akhir setelah lomba. Pemasangan aplikasi tidak dicatat web, jadi tidak ada di laporan.
- F15-03 Mode arsip Seri 2 (`agent/tugas/F15-03-mode-arsip-seri.md`): selesai 7 Desember 2026 (#373, digabung sebelum 13 Desember atas perintah pemilik sebagai pengecualian K260 butir 1). Tanpa migrasi. Pemakaian: Pengaturan > Data acara > Mode arsip (bawaan mati); nyalakan setelah lomba selesai, isi ucapan terima kasih atau pakai ucapan bawaan, lihat pratinjau, lalu simpan. Mematikannya mengembalikan web seperti semula.
- F15-05 Ubah pendaftaran: hapus eksplisit dan kiriman ramping (`agent/tugas/F15-05-ubah-pendaftaran-hapus-eksplisit.md`, K270): selesai 7 Desember 2026 (#372), dikerjakan lebih awal atas permintaan pemilik (K260 butir 1); belum dipasang di server, tanpa migrasi dan pengaturan, ikut deploy berikutnya. Atlet dan ofisial tersimpan hanya terhapus bila ditekan Hapus (kartu diciutkan dengan tombol Batalkan); kiriman tanpa salah satu baris tersimpan ditolak dengan "Data <nama> tidak ikut terkirim"; jendela konfirmasi menyebut nama yang dihapus; pilihan regu nomor yang tidak dicentang tidak dikirim. Setelah deploy, uji di staging: ubah pendaftaran dengan banyak atlet, hapus satu atlet, pastikan namanya tampil di jendela konfirmasi dan atlet lain utuh.
- F15-06 Ubah pendaftaran: penjaga versi (`agent/tugas/F15-06-ubah-pendaftaran-penjaga-versi.md`, K270): selesai 7 Desember 2026 (#375), dikerjakan lebih awal atas permintaan pemilik (K260 butir 1); belum dipasang di server, tanpa migrasi dan pengaturan, ikut deploy berikutnya. Halaman ubah membawa sidik data (`versi`); pratinjau dan simpan ditolak dengan "Pendaftaran ini sudah diubah sejak halaman ini dibuka (oleh <admin> pukul <jam> WIB). Muat ulang halaman …" bila pendaftaran sudah berubah, juga oleh Tandai Lunas, ganti atlet, atau gabung; daftar ulang, verifikasi, bukti bayar, dan urut BIB tidak membuat ditolak. Tab yang dibuka sebelum deploy ikut ditolak sekali; muat ulang halamannya. Setelah deploy, uji di staging: buka halaman ubah yang sama di dua tab, simpan di tab pertama, lalu simpan di tab kedua; tab kedua ditolak dan perubahan tab pertama tetap ada.
- F15-07 Ubah pendaftaran: kiriman JSON (`agent/tugas/F15-07-ubah-pendaftaran-kiriman-json.md`, K270): selesai 7 Desember 2026 (#376), dikerjakan lebih awal atas permintaan pemilik (K260 butir 1); belum dipasang di server, tanpa migrasi dan pengaturan, ikut deploy berikutnya. Halaman ubah pendaftaran dan Buat pendaftaran susulan mengirim pratinjau dan simpan sebagai JSON (token CSRF di kepala), jadi jumlah atlet tidak lagi bergantung pada `max_input_vars`; simpan yang gagal tampil di halaman tanpa memuat ulang dan isian tidak hilang. Kiriman formulir biasa tetap diterima selama masa peralihan; tab yang dibuka sebelum deploy tetap bisa menyimpan, muat ulang sekali. Setelah deploy, uji di staging: ubah pendaftaran dengan 60 atlet atau lebih, simpan, dan pastikan di Network peramban kirimannya `application/json`.
- F15-04 Penutupan Tahap 15 (`agent/tugas/F15-04-penutupan-tahap-15.md`): setelah F15-01 sampai F15-03 dan F15-05 sampai F15-42.

F15-01, F15-02, dan F15-03 bisa dikerjakan sejajar; F15-03 menautkan halaman ringkasan F15-02 bila sakelarnya menyala. F15-05, F15-06, dan F15-07 menyentuh berkas yang sama, jadi dikerjakan berurutan, sejajar dengan F15-01 sampai F15-03.

Sisipan sebelum lomba (wawancara 7 Desember 2026, K271–K285, pengecualian K260 butir 1). Satu tugas satu sesi agen (paling banyak 200 ribu token konteks). Semua PDF baru A4 atau F4. Pemilik menjalankan satu gelombang setiap kali; gelombang berikutnya setelah gelombang sebelumnya digabung (K278):

Cara menjalankan (K279): buka **satu sesi baru per tugas** dengan pesan "Kerjakan F15-xx sesuai `agent/tugas/<berkas>`". Sesi bekerja sampai PR-nya hijau dan memperbarui baris tugasnya sendiri di sini. Tugas sejajar dalam satu gelombang dibuka di sesi terpisah pada waktu yang sama. Stempel waktu migrasi yang sudah ditetapkan: F15-09 `2026-12-07-100000`, F15-14 `2026-12-07-140000`, F15-12 `2026-12-07-120000` (bila perlu tabel), F15-08 dan lainnya tanpa migrasi kecuali disebut di PR.

- **Gelombang 1:** F15-08 Timpa jadwal FIKS, kode 101–188 (`agent/tugas/F15-08-timpa-jadwal-fiks.md`): selesai 7 Desember 2026 (#342); belum dipasang di server: setelah deploy jalankan `mlk staging spark jadwal:awal --timpa`, lalu `mlk produksi spark jadwal:awal --timpa` (panduan pemasangan produksi bagian 10). F15-09 Cara start: pengaturan dan pembagian (`agent/tugas/F15-09-cara-start-nomor.md`): selesai 7 Desember 2026 (#345); belum dipasang di server: deploy menjalankan migrasi `2026-12-07-100000` (kolom `nomor_lomba.cara_start`), lalu admin wajib mengisi Cara start semua nomor di Pengaturan > Nomor lomba sebelum membagi heat (staging dulu, lalu produksi). F15-20 Jadwal urut jam, kode ikut jam (`agent/tugas/F15-20-urut-jam-jadwal.md`, K284): selesai 7 Desember 2026 (#346); belum dipasang di server, tanpa migrasi: setelah deploy jalankan `mlk staging spark jadwal:awal --timpa`, lalu `mlk produksi spark jadwal:awal --timpa` (sekali lagi bila jadwal FIKS sudah terpasang sebelumnya); Kode 108–110, 158–160, dan 174–176 berbeda dengan buku cetakan panitia revisi 2, beri tahu panitia. F15-09 harus terpasang sebelum 9 Desember 07.00 (1000 m KU 12).
- **Gelombang 2:** F15-10 Cara start: lembar juri dan isian wasit (`agent/tugas/F15-10-cara-start-lembar-isian.md`): selesai 7 Desember 2026 (#348); belum dipasang di server, tanpa migrasi, perlu F15-09 terpasang dan Cara start semua nomor sudah diisi. F15-11 Cara start: publik, PDF, dan Excel (`agent/tugas/F15-11-cara-start-publik-unduhan.md`; selesai 7 Desember 2026 (#347); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya), dan F15-19 Videotron seperti slide (`agent/tugas/F15-19-videotron-slide.md`, K280; selesai 7 Desember 2026 (#349); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya; tautan `/layar` yang sudah dibagikan ke vendor tetap jalan, tetapi kirim ulang `/layar` supaya operator memakai tautan Daftar atlet dan Hasil yang baru): belum mulai, tiga sesi sejajar.
- **Gelombang 3:** F15-17 Rekap juara per UPP (`agent/tugas/F15-17-rekap-upp.md`; selesai 7 Desember 2026 (#353); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya; Word ditunda (K291); satu nomor hanya di satu UPP (K293): setelah deploy, hapus centang Lempar Lembing Putri KU 15 dari UPP Jumat 16.00 bila masih ada, ditandai di Langkah berikutnya) dan F15-12 Menu Istilah (`agent/tugas/F15-12-menu-istilah.md`; selesai 7 Desember 2026 (#352); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya; Pengaturan > Istilah baru mengubah judul kolom BIB di Daftar atlet dan PDF Daftar peserta, keluaran lain menyusul F15-13): selesai.
- **Gelombang 4:** F15-18 Buku Acara dan jadwal cetak (dengan UPP dan ISHOMA, K283, K285; kaki, sampul, paraf juri dan wasit, dan Pengaturan > Buku, K294) (`agent/tugas/F15-18-buku-resmi-jadwal-cetak.md`) dan F15-14 Isian untuk laporan (`agent/tugas/F15-14-isian-data-laporan.md`; selesai 7 Desember 2026 (#355); belum dipasang di server: deploy menjalankan migrasi `2026-12-07-140000` (kolom angin dan ketinggian di `babak` dan `hasil`), tanpa pengaturan yang perlu diisi): F15-18 selesai 7 Desember 2026 (#356); belum dipasang di server: deploy tanpa migrasi; isi Pengaturan > Buku (sampul, teks kaki) bila panitia mau, tanpa isian buku tetap bisa diunduh.
- **Gelombang 5:** F15-15 Buku Hasil (Hasil Lengkap) bergaya contoh POPDA (`agent/tugas/F15-15-buku-hasil.md`, K294; F15-21 digabung ke sini): selesai 7 Desember 2026 (#357), dirapikan K295 (#358: judul kolom bawaan RANK/YR/Time/Distance/Height/Points, CR kolom sendiri, angka rata kiri, angin di atas tabel, kaki berjarak); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya; menu Hasil lomba > **Unduh Buku Hasil** (semua hari atau per hari, A4/F4), hanya nomor yang terbit; isi Pengaturan > Buku (sampul Buku Hasil, logo kiri dan kanan, kota, penanda tangan dan gambar tanda tangan) sebelum dicetak; folder `writable/cache/buku-hasil/` dibuat sendiri dan harus bisa ditulisi www-data.
- **Gelombang 6:** F15-16 Web lembar resmi dan halaman Hasil Lengkap (`agent/tugas/F15-16-web-lembar-resmi.md`): selesai 7 Desember 2026 (#359); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya; `hasil/<id>` bawaannya lembar resmi dengan tombol Tampilan biasa (pilihan diingat peramban), halaman publik baru `hasil/lengkap` (hanya nomor terbit, daftar isi per hari, unduh Buku Hasil PDF semua hari atau per hari); huruf Courier New dari perangkat pengunjung, tanpa berkas huruf di web (K290).
- **Gelombang 7:** F15-13 Istilah diterapkan di semua keluaran (`agent/tugas/F15-13-istilah-diterapkan.md`): selesai 7 Desember 2026 (#360); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Pengaturan > Istilah kini dipakai hasil publik (web, PDF, Excel), klasemen, daftar heat publik (web, PDF, Excel), jadwal publik, Peserta, kotak hasil halaman depan, dan videotron; kode DNS/DNF/DQ/NM/Q/q/CR diganti di tampilan saja. Dengan paket Indonesia tampilannya sama dengan sebelumnya; **tanpa isian, bawaan sistem K295 membuat judul kolom Peringkat dan Poin di web dan videotron menjadi RANK dan Points** (tekan **Pakai paket Indonesia** di Pengaturan > Istilah bila panitia ingin Per. dan Poin). Panel, flyer, lembar juri, Buku Acara, dan Rekap UPP menyusul di F15-22 (`agent/tugas/F15-22-istilah-panel-cetakan.md`, boleh setelah lomba).
- **Gelombang 8** (sisipan K296, pesan pemilik 7 Desember 2026 dengan slide videotron Seri 1; harus terpasang sebelum lomba 9 Desember 07.00): F15-23 Videotron bergaya slide panitia (`agent/tugas/F15-23-videotron-slide-panitia.md`): selesai 7 Desember 2026 (#362); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Setelah deploy: bila dulu ada gambar latar videotron yang diunggah, centang **Hapus gambar latar** di Pengaturan > Videotron lalu simpan supaya latar oranye/biru gaya panitia tampil, dan pilih **Rasio slide** sesuai videotron arena (bawaan 16:9); kirim ulang `/layar` ke operator (sekarang dengan gambar kecil tiap slide). F15-24 Format waktu gaya panitia (`agent/tugas/F15-24-format-waktu-panitia.md`): selesai 7 Desember 2026 (#363); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Waktu lari kini `7,30` dan `03'38"25` di semua keluaran; Buku Hasil dan lembar resmi tetap `3:38.25`; isian wasit, admin, rekor, dan tabel skor menerima keduanya. Dua sesi sejajar; F15-23 tidak menyentuh `Prestasi`, F15-24 tidak menyentuh tampilan videotron.
- **Gelombang 9** (sisipan K297, pesan pemilik 7 Desember 2026 setelah PR #363; harus terpasang sebelum lomba 9 Desember 07.00): F15-25 Tanda hasil di kolom sendiri dan tanpa teks teknis (`agent/tugas/F15-25-kolom-tanda-hasil.md`): selesai 7 Desember 2026 (#365); belum dipasang di server, tanpa migrasi dan pengaturan, ikut deploy berikutnya. Kode hasil di sel prestasi, CR kolom sendiri (K298 butir 1). Catatan pemeriksaan teks teknis: kolom Tanggal Daftar dan Waktu Lunas di Excel pendaftaran masih bentuk basis data (`2026-11-02 10:22:33`), dibiarkan karena mudah diurutkan; ubah bila pemilik meminta.
- **Gelombang 9b** (sisipan K298, pesan pemilik 7 Desember 2026 setelah melihat PDF hasil PR #365; harus terpasang sebelum lomba 9 Desember 07.00): F15-26 PDF hari lomba bergaya Buku Hasil (`agent/tugas/F15-26-pdf-hari-lomba-gaya-buku.md`): selesai 7 Desember 2026 (#367); belum dipasang di server, tanpa migrasi dan pengaturan, ikut deploy berikutnya. PDF hasil satu nomor sekarang halaman Buku Hasil nomor itu; jadwal, daftar peserta, daftar ulang, daftar heat, dan klasemen bergaya mono resmi; semua PDF hari lomba berkaki "n | NAMA ACARA". **Tanpa isian, bawaan Istilah kini Rank, Team, dan Mark** (bukan RANK, TEAM, MARK); judul kolom Excel panel juga berhuruf awal kapital saja (Kelompok umur, Nomor lomba, ID pendaftaran). Isian admin di Pengaturan > Istilah tidak diubah.
- **Gelombang 9c** (sisipan K299, pesan pemilik 7 Desember 2026 dengan wawancara; harus terpasang sebelum lomba 9 Desember 07.00): F15-27 Bantu urut peringkat di Isian wasit (`agent/tugas/F15-27-bantu-urut-peringkat.md`): selesai 7 Desember 2026 (#369); belum dipasang di server, tanpa migrasi dan pengaturan, ikut deploy berikutnya. Tombol Isi peringkat dari prestasi ada di Isian wasit (per heat, atau gabungan semua heat) dan isian hasil admin; peringkat yang berbeda dari urutan prestasi ditanyakan sebelum simpan, dan tanpa skrip diberitahukan sesudah simpan. Setelah deploy, beri tahu wasit bahwa tombol hanya mengisi kotak; peringkat yang disimpan tetap keputusan wasit.
- **Gelombang 10** (boleh setelah lomba, setelah F15-25, F15-26, dan F15-27 digabung karena sama-sama menyentuh Rekap UPP, panel hasil, dan cetakan): F15-22 Istilah di panel, flyer, dan cetakan hari lomba (`agent/tugas/F15-22-istilah-panel-cetakan.md`): selesai 7 Desember 2026 (#370); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Halaman panel (hasil babak, seri, isian wasit, lembar juri, jadwal pertandingan, Rekap UPP, BIB, daftar ulang, cadangan dan pengganti) dan flyer JPG memakai label web; lembar juri PDF, Buku Acara, Rekap UPP PDF, daftar peserta, dan daftar ulang (PDF dan Excel) memakai label laporan. Dengan paket Indonesia tampilannya sama dengan sebelumnya; tanpa isian, bawaan K295 (Rank, Time, Distance, Points) ikut tampil di sini seperti di F15-13. Impor/ekspor Excel jadwal, nama berkas, dan teks bantuan tetap.
- **Sisipan K297** (pesan pemilik 7 Desember 2026 setelah melihat tangkapan layar PR #363): di semua tabel hasil CR dan kode DNS/DNF/DQ/NM/r di kolom sendiri, sel prestasi hanya angka; tidak ada teks teknis (tipe data, nama kolom, kode internal) di mana pun untuk panitia, pengunjung, dan admin. Catatan "tipe: s (teks)" hanya ada di tangkapan layar agen, bukan di web. Hanya dokumen agen; dikerjakan di gelombang 9 (F15-25).
- **Sisipan K298** (pesan pemilik 7 Desember 2026 setelah melihat PDF hasil PR #365, dengan wawancara): kode DNS/DNF/DQ/NM/r di sel prestasi tanpa kolom Ket., CR tetap kolom sendiri (sudah di #365, F15-25); PDF hasil satu nomor = halaman Buku Hasil nomor itu; semua PDF hari lomba bergaya mono resmi tanpa garis sel, warna, kolom kosong, dan teks berulang; judul kolom huruf awal kapital termasuk Buku Hasil (Rank, Time, …); tanda tangan Buku Hasil lebih lega. Sisanya dikerjakan di gelombang 9b (F15-26), sebelum lomba.
- **Sisipan K299** (pesan pemilik 7 Desember 2026, dengan wawancara): wasit merekap semua lembar juri menjadi satu lembar wasit dan rekap itu hasil final; sistem membantu mengurutkan peringkat dengan tombol Isi peringkat dari prestasi di Isian wasit dan isian hasil admin (waktu sama menurut Kedatangan, prestasi lapangan sama berperingkat sama dan ditandai, babak gabungan diurutkan semua heat sekaligus) dan bertanya dulu bila peringkat yang disimpan berbeda dari urutan prestasi. Mengubah K197 butir 1. Dikerjakan di gelombang 9c (F15-27), sebelum lomba.
- **Sisipan K288** (pesan pemilik 7 Desember 2026): jadwal dengan UPP panitia mengubah pagi hari 4 (Penyisihan Lari 100 m KU 18 putri 08.15 dan putra 08.50, baris kedua 800 m putra KU 18 dihapus), kode menjadi 101–187 tanpa celah, PDF di `sumber/jadwal-seri-2/`. Rekap gabungan pendaftaran tidak masuk repo; staging diisi dengan memulihkan cadangan produksi (panduan pemasangan produksi bagian 9). Selesai 7 Desember 2026; belum dipasang di server, tanpa migrasi: setelah deploy jalankan `mlk staging spark jadwal:awal --timpa`, lalu `mlk produksi spark jadwal:awal --timpa`. Beri tahu panitia Kode 172, 173, dan 176–187 hari 4 yang baru.
- **Sisipan K289** (pesan pemilik 7 Desember 2026): UPP hanya untuk nomor yang lombanya sudah selesai (ditolak saat disimpan dan saat `jadwal:awal`, ditandai di Langkah berikutnya), UPP Jumat dan Sabtu 16.00 mengikuti jadwal FIKS lengkap (Lari 1500 m di Jumat, Lari 400 m di Sabtu), PDF di `sumber/jadwal-seri-2/`. Selesai 7 Desember 2026, satu PR dengan K288; pemasangan sama: `jadwal:awal --timpa` di staging lalu produksi.
- **Sisipan K290** (pesan pemilik 7 Desember 2026): huruf mono dokumen resmi Courier New dari `font/` menggantikan Courier Prime, mulai lembar juri resmi; Courier Prime dihapus dari vendor. Selesai 7 Desember 2026, satu PR dengan K288 dan K289; tanpa migrasi, ikut deploy berikutnya. Bold, Italic, dan Bold Italic sudah ada di `font/`.
- **Sisipan K296** (pesan pemilik 7 Desember 2026 dengan PDF slide hasil hari 1 Seri 1 dan templat latar oranye dan biru): wawancara dan mockup memutuskan videotron bergaya slide panitia (judul sederhana, 8 bilah, kotak prestasi, latar oranye/biru, rasio 16:9 dengan pilihan, pratinjau per slide) dan format waktu gaya panitia (`7,30`, `03'38"25`) di semua keluaran kecuali Buku Hasil dan lembar resmi. Hanya dokumen agen, tanpa kode; dikerjakan di gelombang 8.
- **Sisipan K294** (pesan pemilik 7 Desember 2026 dengan contoh Hasil POPDA Jateng 2026 dan Hasil Lengkap Jateng Open 2026): wawancara memutuskan ulang bentuk kedua buku. Buku Hasil dan Hasil Lengkap menjadi satu dokumen bergaya contoh (F15-21 digabung ke F15-15), urut per nomor dengan daftar isi; Buku Acara tetap berkop panitia, ditambah sampul, kaki gaya contoh, dan paraf juri dan wasit. Pengaturan sampul, logo, kaki, dan penanda tangan pindah dari F15-14 ke F15-18 (Pengaturan > Buku) supaya dua sesi gelombang 4 tidak menyentuh halaman yang sama. Hanya dokumen agen, tanpa kode.

Sisipan audit UI/UX dan halaman padat data (pesan pemilik 7–8 Desember 2026 dengan berkas audit eksternal, wawancara, K300–K312). Tugas K300–K304 dan K306 dipasang begitu PR hijau, juga di sela hari lomba pada malam hari (K300); F15-36 dipasang malam hari atau setelah 12 Desember. Mockup F15-37, F15-38, F15-40, dan kepala F15-30 dianggap disetujui dan F15-41 memakai alamat rekomendasi koordinator (K312). Semua tugas F15-28 sampai F15-42 dijalankan dari satu sesi baru yang berdiri sendiri dengan sub-agen paralel per gelombang (K312; prompt di bawah "Sesi pelaksana sisipan K300–K312"). Stempel migrasi: F15-40 `2026-12-08-100000`; tugas lain tanpa migrasi kecuali disebut di PR.

- **Gelombang 11** (secepatnya, sebelum lomba 9 Desember 07.00 bila sempat): F15-28 Daftar videotron ringkas (`agent/tugas/F15-28-daftar-videotron-ringkas.md`): selesai 8 Desember 2026 (#380); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Daftar `/layar` bertab hari (`#hari-…`/`?hari=`), Cari acara, tombol Sekarang, satu acara satu baris dengan tombol bernomor, Pratinjau hanya saat diminta (tanpa `iframe`); alamat dan nomor urut slide tetap. Setelah pasang, beri tahu operator soal tab hari, Cari, Sekarang, dan Pratinjau. F15-29 Halaman depan, Bantuan, Unduhan ringkas dan latar KU selebar halaman (`agent/tugas/F15-29-beranda-bantuan-ringkas.md`): selesai 8 Desember 2026 (#379); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Setelah pendaftaran ditutup: nomor lomba tiap KU tertutup tanpa biaya, tahap dan Agenda satu bagian What's Next (jangkar `#jadwal` ikut), angka atlet di Our Athletes (`_angka.php` dihapus), kartu ajakan aplikasi dihapus dari halaman depan, Bantuan tanpa Cara mendaftar dengan Hari lomba dan Hasil lebih dulu; Unduhan WEBP/GIF bisa dilihat dan kartu menulis jenis dan ukuran; latar kartu KU selebar halaman (K307 butir 2). Langkah panel K302 butir 6 menunggu panitia. `dokumen/final/rancangan-web-pendaftaran.md` (Key Dates, jenis dan ukuran berkas Unduhan) diperbarui di F15-04. F15-34 Panel hari lomba cepat: Isian wasit, Lembar juri, Heat dan lintasan, Hasil lomba (`agent/tugas/F15-34-panel-wasit-juri-cepat.md`): selesai 8 Desember 2026 (#381); belum dipasang di server, tanpa migrasi, aman dipasang di sela hari lomba. Isian wasit dan Lembar juri langsung tersaring hari ini, sesi berjalan, dan belum lengkap (Tampilkan semua, `?semua=1`); halaman babak punya Kembali ke daftar dan Babak berikutnya; saringan dan halaman Heat dan lintasan diingat di alamat; Hasil lomba bisa disaring hari, keadaan, dan cari dengan jumlah per keadaan. F15-42 Kotak tanya Sobat tidak tertutup keyboard ponsel (`agent/tugas/F15-42-sobat-keyboard-ponsel.md`): selesai 8 Desember 2026 (#378); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Panel Sobat di ponsel mengikuti `visualViewport` (kotak tanya di atas keyboard, halaman belakang terkunci, di layar sentuh keyboard tidak dibuka lagi setelah jawaban); meta `interactive-widget` tidak dipakai karena menu bawah dan banner akan naik ke atas keyboard. Pemilik perlu memeriksa di Android dan iPhone nyata setelah terpasang.
- **Gelombang 12**: F15-30 Kepala logo tengah berkapsul dan kaki tiga kolom (`agent/tugas/F15-30-kepala-kaki-publik.md`): selesai 8 Desember 2026 (#385); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Kepala logo tengah berkapsul (`kepala-publik.js`), menu Lainnya, bilah biru dihapus (pilihan admin kini di kartu Menu Lainnya, Pengaturan > Halaman depan), kaki tiga kolom biru tua dengan Masuk panitia dan media sosial; gradasi kaki K311 menyusul di F15-31. F15-32 Hasil, Hasil Lengkap, Klasemen ringkas (`agent/tugas/F15-32-hasil-publik-ringkas.md`): selesai 8 Desember 2026 (#384); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Hasil Lengkap per hari (`/hasil/lengkap/<hari>`), strip Terbaru dan chip KU di Hasil, klasemen bertab 10 baris dengan Cari sekolah; penjelasan klasemen dilipat (K313); kartu ajakan aplikasi di Hasil dihapus. F15-33 Jadwal, halaman babak, Peserta, cari atlet (`agent/tugas/F15-33-jadwal-babak-peserta-cari.md`): selesai 8 Desember 2026 (#387); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Jadwal: tombol Sekarang dan chip KU, kartu ajakan aplikasi dihapus; halaman babak: Alur babak ringkas tanpa nama, lompat antar-heat, Cari atlet (juga di hasil satu nomor); Peserta: lencana nomor bertautan dan paginasi bernomor; penjelasan terlipat di Keterangan (K313, `seri/_keterangan.php`).
- **Gelombang 13**: F15-31 Tombol bersudut, permukaan, Sobat aman, banner aplikasi ponsel (`agent/tugas/F15-31-tombol-sobat-banner.md`): selesai 8 Desember 2026 (#392); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Tombol bersudut 10 px dan padat (`utama` biru tua, `oranye`, `kedua`, `hantu`); gambar kuas hanya lewat `'gaya' => 'kuas'` di tombol utama pembuka; latar publik `bg-slate-50` dan angka `tabular-nums`; Sobat 48 px di ponsel dan 56 px di desktop, memberi ruang bawah pada isi halaman, dan memudar saat kaki terlihat; banner aplikasi hanya di ponsel dan tablet (`_ajakan_aplikasi.php` dihapus); gradasi biru `latar-gradasi-biru` (K311) di Our Athletes, kartu Bantuan, total Cek Pendaftaran, pita ditutup, dan kaki; placeholder satu baris berelipsis (K308); penjelasan panjang dilipat di Keterangan (K313). Tombol admin ikut bersudut 10 px dan `utama` menjadi biru tua. F15-35 Dasbor hari lomba, Daftar ulang cari sekolah, kolom Ikut, aksi massal terlipat (`agent/tugas/F15-35-dasbor-daftar-ulang-atlet.md`): selesai 8 Desember 2026 (#390); belum dipasang di server, tanpa migrasi, aman dipasang di sela hari lomba. Setelah pendaftaran ditutup dasbor mendahulukan Tahap berikutnya, Persiapan lomba, dan kartu Hari ini (babak hari ini, belum diisi, diisi belum terbit, terbit; bertautan ke Hasil lomba tersaring); Daftar ulang menerima nama sekolah (paling sedikit 3 huruf, banyak cocok tampil daftar pilihan); Atlet punya kolom dan saringan Daftar ulang (Ikut/Tidak ikut/Belum) termasuk Excel dan PDF; bilah aksi massal Pendaftaran tersembunyi sampai ada baris dicentang lalu lengket di bawah layar; placeholder "ID atau nama sekolah" dan "Diwakili guru" (K308). F15-36 Jadwal pertandingan per hari dengan penjaga versi (`agent/tugas/F15-36-jadwal-pertandingan-per-hari.md`): selesai 8 Desember 2026 (#389); belum dipasang di server, tanpa migrasi, pasang malam hari setelah lomba hari itu atau setelah 12 Desember dan beri tahu panitia. Tab hari di Jadwal pertandingan (`?hari=`, bawaan hari ini selama lomba, selain itu hari pertama, ditambah tab Belum dijadwalkan); formulir dan Simpan hanya untuk hari yang tampil; penjaga versi per hari (`versiHari()`, `simpanHari()` dengan kunci bernama) menolak tab lama dengan nama admin dan jam dari Riwayat `ubah_jadwal` (baru). Tab yang dibuka sebelum deploy ikut ditolak sekali, muat ulang halaman.
- **Gelombang 14**: F15-37 Sidebar admin terang dan menu bertab (`agent/tugas/F15-37-menu-admin-ringkas.md`): selesai 8 Desember 2026 (#395); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Sidebar admin terang 256 px yang bisa dilipat jadi rel ikon (diingat peramban), menu dikelompokkan ulang (Dasbor, Hari lomba, Hasil, Pendaftaran, Situs, Pengaturan di bawah; Hari lomba dan Hasil naik setelah pendaftaran ditutup), angka kecil di Juri dan wasit dan Hasil lomba, halaman gabungan memakai baris tab, jejak dan cari menu (Ctrl/Cmd+K, "/") di kepala 56 px, kartu akun dengan Keluar di bawah. Alamat halaman tidak berubah; menu bawah ponsel tetap (K157). F15-40 Pembuka kolase dan bagian Sponsor (`agent/tugas/F15-40-pembuka-sponsor.md`): selesai 8 Desember 2026 (#396); belum dipasang di server: deploy menjalankan migrasi `2026-12-08-100000` (tabel `sponsor`). Pembuka dua kolom dengan kolase 4 kotak miring (foto berganti tiap 3 detik, diam bila gerak dikurangi), pita fakta di dalam pembuka, tombol kedua Lihat hasil lomba atau Lihat jadwal lomba sesuai sakelar; tanpa art Codex (K314) dan tanpa pemisah, tokoh, dan tekstur kertas (K315); tanpa foto teks berdiri satu kolom. Pengaturan > Sponsor (logo PNG/JPG/WEBP/SVG paling besar 1 MB, SVG berisi skrip ditolak, urutan, sakelar tampil) dan bagian "Didukung oleh" di atas kaki halaman publik, tidak tampil selama belum ada sponsor yang tampil. Setelah pasang: admin mengunggah logo sponsor. F15-39 Sobat membaca data lebih luas (`agent/tugas/F15-39-sobat-data-luas.md`; dimajukan ke gelombang 13): selesai 8 Desember 2026 (#393); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Sobat kini menjawab dari data lomba: peserta Lunas (nama, sekolah, BIB, KU, tahun lahir, nomor), heat dan lintasan babak yang sudah dikunci, hasil nomor yang sudah terbit dan rekor, status pendaftaran sekolah (tanpa nominal dan ID), dan nama penanggung jawab (tanpa WA dan foto). NISN, WA, tanggal lahir lengkap, foto, alamat, catatan, nominal, kode bukti, hasil belum terbit, dan lintasan belum dikunci tidak pernah dibaca (`IndeksKonten::KOLOM_TERLARANG`); jawaban menyamarkan tanggal lahir menjadi tahun. Tautan Peserta memakai `peserta?q=`.
- **Gelombang 15**: F15-38 Gaya panel admin (`agent/tugas/F15-38-gaya-panel-admin.md`): selesai 8 Desember 2026 (#399); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Gaya panel netral (tombol bersudut 8 px setinggi 36 px di desktop dan 44 px di ponsel, lencana bertitik, kartu tanpa bayangan, info dan sukses abu-abu), satu tombol Unduh bermenu dengan pilihan kertas A4/F4 menggantikan deretan tombol format, satu keadaan per baris dengan kotak ringkas di atas tabel (Heat dan lintasan, Hasil lomba), katalog `admin/gaya` diperbarui; art admin G10-08 tetap. F15-41 Alamat saringan tabel publik bersih (`agent/tugas/F15-41-alamat-saringan-bersih.md`): selesai 8 Desember 2026 (#398); belum dipasang di server, tanpa migrasi, ikut deploy berikutnya. Peserta memakai segmen jalur (`/peserta/ku-10/putri/2`, `/peserta/ku-12/lari-60-m-putri`, `?cari=` hanya bila diisi); alamat lama berkueri (termasuk yang sudah dibagikan lewat WhatsApp) dan formulir tanpa skrip dialihkan 301, segmen tak dikenal 404. Hasil `/hasil/ku-10`, tab Klasemen `/hasil/klasemen/ku-8-dan-ku-10`, dan Rekor `/rekor/ku-12` (chip KU baru); chip tanpa skrip tetap jangkar, jangkar lama diganti alamat bersih. `canonical` dan panel Bagikan mengikuti alamat bersih; tautan Sobat kini `peserta?cari=` dan `rekor/ku-10`. Semua tugas sisipan F15-28 sampai F15-42 selesai 8 Desember 2026; sisa Tahap 15 hanya F15-04 penutupan.
- **Langkah panel tanpa kode** (panitia, sekarang): nyalakan halaman Jadwal (produksi 7 Desember menjawab 404 di `/jadwal`) dan, saat lomba, sakelar "Tampilkan hasil di atas (hari lomba)"; perbaiki teks tahap "REGISTRASI ULANG, PENGAMBILAN NOMER BIB dan ID CARD" (NOMER → NOMOR, huruf besar-kecil) dan spasi sebelum tanda baca ("online .", "ulang :") di data acara; ganti teks kaki "Developed by : Mr. F" bila perlu.

### Prompt sesi per tugas (K279, K282)

Salin satu blok ke satu sesi baru. Mulai gelombang berikutnya setelah semua PR gelombang sebelumnya digabung. Di akhir sesi, minta "tampilkan prompt berikutnya" untuk mendapat blok dari daftar ini.

Gelombang 1:

```
Kerjakan F15-08 sesuai agent/tugas/F15-08-timpa-jadwal-fiks.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-08 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-09 sesuai agent/tugas/F15-09-cara-start-nomor.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-09 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-20 sesuai agent/tugas/F15-20-urut-jam-jadwal.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-20 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 2:

```
Kerjakan F15-10 sesuai agent/tugas/F15-10-cara-start-lembar-isian.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-10 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-11 sesuai agent/tugas/F15-11-cara-start-publik-unduhan.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-11 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-19 sesuai agent/tugas/F15-19-videotron-slide.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-19 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 3:

```
Kerjakan F15-17 sesuai agent/tugas/F15-17-rekap-upp.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-17 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-12 sesuai agent/tugas/F15-12-menu-istilah.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-12 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 4:

```
Kerjakan F15-18 sesuai agent/tugas/F15-18-buku-resmi-jadwal-cetak.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-18 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-14 sesuai agent/tugas/F15-14-isian-data-laporan.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-14 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 5:

```
Kerjakan F15-15 sesuai agent/tugas/F15-15-buku-hasil.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-15 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 6:

```
Kerjakan F15-16 sesuai agent/tugas/F15-16-web-lembar-resmi.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-16 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 7:

```
Kerjakan F15-13 sesuai agent/tugas/F15-13-istilah-diterapkan.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-13 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 8:

```
Kerjakan F15-23 sesuai agent/tugas/F15-23-videotron-slide-panitia.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-23 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-24 sesuai agent/tugas/F15-24-format-waktu-panitia.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-24 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 9:

```
Kerjakan F15-25 sesuai agent/tugas/F15-25-kolom-tanda-hasil.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-25 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 9b (sebelum lomba 9 Desember 07.00):

```
Kerjakan F15-26 sesuai agent/tugas/F15-26-pdf-hari-lomba-gaya-buku.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-26 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 9c (sebelum lomba 9 Desember 07.00):

```
Kerjakan F15-27 sesuai agent/tugas/F15-27-bantu-urut-peringkat.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-27 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 10 (setelah F15-25, F15-26, dan F15-27 digabung; boleh setelah lomba):

```
Kerjakan F15-22 sesuai agent/tugas/F15-22-istilah-panel-cetakan.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-22 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 11:

```
Kerjakan F15-28 sesuai agent/tugas/F15-28-daftar-videotron-ringkas.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-28 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-29 sesuai agent/tugas/F15-29-beranda-bantuan-ringkas.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-29 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-34 sesuai agent/tugas/F15-34-panel-wasit-juri-cepat.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-34 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-42 sesuai agent/tugas/F15-42-sobat-keyboard-ponsel.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-42 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 12 (setelah semua PR gelombang 11 digabung):

```
Kerjakan F15-30 sesuai agent/tugas/F15-30-kepala-kaki-publik.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-30 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-32 sesuai agent/tugas/F15-32-hasil-publik-ringkas.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-32 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-33 sesuai agent/tugas/F15-33-jadwal-babak-peserta-cari.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-33 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 13:

```
Kerjakan F15-31 sesuai agent/tugas/F15-31-tombol-sobat-banner.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-31 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-35 sesuai agent/tugas/F15-35-dasbor-daftar-ulang-atlet.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-35 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-36 sesuai agent/tugas/F15-36-jadwal-pertandingan-per-hari.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-36 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 14:

```
Kerjakan F15-37 sesuai agent/tugas/F15-37-menu-admin-ringkas.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-37 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-39 sesuai agent/tugas/F15-39-sobat-data-luas.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-39 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-40 sesuai agent/tugas/F15-40-pembuka-sponsor.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-40 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Gelombang 15:

```
Kerjakan F15-38 sesuai agent/tugas/F15-38-gaya-panel-admin.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-38 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

```
Kerjakan F15-41 sesuai agent/tugas/F15-41-alamat-saringan-bersih.md. Satu sesi satu tugas (K279, K281): kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, buka PR, perbaiki sampai CI hijau, perbarui hanya baris F15-41 di agent/PROGRES.md, lalu gabungkan PR kalau CI sudah hijau. Setelah selesai, tampilkan prompt sesi berikutnya dari agent/PROGRES.md.
```

Sesi pelaksana sisipan K300–K312 (satu sesi baru yang berdiri sendiri, memakai sub-agen paralel; K312):

```
Kamu koordinator pelaksana sisipan K300–K312 di repo arumiforge/milklife. Baca CLAUDE.md, agent/PROGRES.md (bagian "Sisipan audit UI/UX" dan Gelombang 11–15), agent/ALUR-KERJA.md, dan K300–K312 di agent/KEPUTUSAN.md. Kerjakan F15-28 sampai F15-42 berurutan per gelombang: Gelombang 11 (F15-28, F15-29, F15-34, F15-42), 12 (F15-30, F15-32, F15-33), 13 (F15-31, F15-35, F15-36), 14 (F15-37, F15-39, F15-40), 15 (F15-38, F15-41). Untuk tiap tugas jalankan satu sub-agen (Agent dengan isolation worktree), paling banyak tiga sejajar; F15-42 kecil dan didahulukan di gelombang 11. Tiap sub-agen: baca berkas tugasnya di agent/tugas/, buat cabang sendiri dari origin/main terbaru, kerjakan semua butir Hasil, jalankan uji terkait dan npm run bangun, commit sebagai Arumi Studios <226232558+arumiforge@users.noreply.github.com> tanpa atribusi AI, buka PR (judul dan isi bahasa Inggris), perbaiki sampai CI hijau, perbarui hanya baris tugasnya di agent/PROGRES.md, lalu gabungkan PR begitu CI hijau (pemilik sudah meminta, K300 dan K312). Gelombang berikutnya mulai setelah semua PR gelombang sebelumnya digabung; rebase pada origin/main sebelum PR. Mockup acuan di desain/referensi/mockup-k305-k310/. Jangan mengubah sumber/, jangan commit data siswa, .env, atau rahasia. Bila sub-agen buntu, catat penyebabnya di deskripsi PR dan lanjutkan tugas lain yang tidak bergantung padanya. Di akhir, tulis ringkasan semua PR dan yang belum selesai.
```

Setelah F15-09 terpasang, admin wajib mengisi Cara start semua nomor di Pengaturan > Nomor lomba sebelum membagi heat; jadwal FIKS dipasang dengan `mlk produksi spark jadwal:awal --timpa`. Kode web hari 1 (108–110), hari 3 sore, dan hari 4 berbeda dengan buku cetakan panitia revisi 2 (K275, K284); panitia perlu diberi tahu.

Sisipan 6 Desember 2026 (K269, pengecualian K260 butir 1): selesai, #336, dan terpasang di staging dan produksi 6 Desember 2026. Kiriman yang terpotong `max_input_vars` ditolak, `max_input_vars` dinaikkan menjadi 10.000, dan pesan galat di halaman ubah pendaftaran menyebut penyebab yang sebenarnya. Pemilik memastikan pendaftaran yang sebelumnya gagal (MAC2A0012826) tersimpan di produksi tanpa galat, dan 7 Desember 2026 memeriksa Riwayat pendaftaran yang atletnya banyak: tidak ada atlet yang terhapus tanpa sengaja.

Tugas sisipan Tahap 11:

- F11-22 Ganti atlet seperti Seri 1 dengan dua sakelar (K188): selesai, #246.
- F11-26 Pemeriksaan server `mlk periksa` dan Setup script cloud (K193): selesai, #253. Setelah `mlk deploy staging`, pemilik menjalankan `sudo mlk periksa` di VPS. Temuan dari luar server: `http://mac2026.web.id/` belum dialihkan ke `https://` dan staging belum mengirim `X-Robots-Tag: noindex`.

## Berikutnya

- Pembaruan server produksi Tahap 11 berlangsung sekaligus saat produksi pindah ke Docker (F11-17, panduan produksi bagian 8): `migrate --all` dan perintah yang diminta `pembaruan:periksa`, misalnya `data:sesuaikan` dan `halaman-depan:carousel` (foto hero baru, F11-24). Sakelar Rekor dan Videotron dinyalakan admin setelah dicoba di staging (https://staging.mac2026.web.id, K139), dan alamat `/layar` diberikan ke operator videotron vendor; gaya videotron baru (F11-25, sebutan bawaan Heat, latar sapuan kuas diam) dicoba bersama operator di staging. Panduan admin hari lomba (`dokumen/final/panduan-admin-hari-lomba.md`, K178, revisi 1 K183) siap dibagikan ke admin panitia dan juri sebelum pertemuan teknik; setelah pembaruan server, admin membuat akun juri di Pengaturan > Akun juri dan menyunting jawaban ganti atlet di Bantuan.
- Pembaruan server Tahap 12 (pemilik): `mlk deploy staging`, lalu di staging `php spark migrate --all`, `php spark pembaruan:periksa` dan perintah yang dimintanya (termasuk `data:sesuaikan` untuk tanya-jawab Tahap 12), `php spark notifikasi:kunci` bila `.env` belum punya kunci VAPID (simpan `.env` bersama cadangan); unggah `data/bib/latar-bib-panitia-seri-2.jpg` sebagai latar di Cetak BIB (tidak ada latar bawaan lagi, K206); coba daftar ulang dengan ponsel dan alat pindai panitia sebelum 8 Desember; lalu `mlk deploy produksi`.
- Pembaruan server Tahap 13 (pemilik), sebelum pengambilan BIB 8 Desember:
  1. `mlk deploy staging`. Perintah ini sudah menjalankan `migrate --all` (tabel `foto_lembar_juri`, `sesi_lomba`, `butir_jadwal`) dan `pembaruan:periksa`. CSS dan JavaScript kecil (`aset:minify`) sudah dibuat di image Docker; menjalankannya lagi tidak apa-apa.
  2. Di staging: `mlk staging spark migrate --all` (memastikan), `mlk staging spark data:sesuaikan` (tulisan "WIB" di tanya-jawab, denah venue di Unduhan, teks agenda pengambilan BIB tanpa "berstatus Lunas", kata seri menjadi heat di tanya-jawab bawaan F13-11), `mlk staging spark jadwal:awal` (jawab `y`, atau `--ya`; jadwal panitia 101–184 tanpa 168, sesi 1–8, UPP, ISHOMA, komponen Trilomba), lalu `mlk staging spark pembaruan:periksa` sampai tidak ada `[PERLU]`.
  3. Periksa staging: Jadwal pertandingan (kotak Langkah berikutnya; jam tidak urut 109/110, 155, 171 memang dari gambar panitia), Cetak BIB (Semua gambar dan Semua PDF), akun wasit di Pengaturan > Akun juri dan wasit, unggah satu foto lembar juri dari ponsel, Isian wasit, hapus babak uji, Rekap kehadiran, halaman depan (gelembung Our Athletes, banner pasang aplikasi).
  4. Folder `writable/unggahan/lembar-juri/` dibuat sendiri saat foto pertama diunggah dan harus bisa ditulisi www-data. Bila unggah gagal karena izin: `mlk <lingkungan> exec -u root app chown -R www-data:www-data /app/writable/unggahan`.
  5. `mlk deploy produksi`, lalu langkah 2 di produksi (`mlk produksi spark …`). Jangan tekan **Beri nomor acara** setelah `jadwal:awal` karena nomor panitia 101–184 diganti semua.
  6. Pilihan: Imagick dengan HEIC di image Docker supaya foto HEIC iPhone langsung terbaca. Tanpa itu, juri dengan iPhone memilih Pengaturan > Kamera > Format > Paling Kompatibel.
  Setelah tugas lanjutan F13-10 sampai F13-14, periksa juga di staging: tombol Bagikan dan kode QR di halaman publik, menu bawah HP, sebutan Heat dan daftar `/layar` bernomor (tautan di tab baru, layar per heat), menu Analitik, dan Pengaturan > Pengumuman (jendela keputusan panitia bisa diubah dan dinonaktifkan). Tidak ada migrasi baru.
  Panduan admin hari lomba revisi 7 (`dokumen/pdf/panduan-admin-hari-lomba.pdf`) siap dibagikan ke admin panitia, juri, dan wasit sebelum pertemuan teknik 5 Desember. Pilihan dari gambar jadwal yang perlu dikonfirmasi panitia: hari 2 pukul 09.00 dibaca Kanga's Escape putri dan Formula 1 putra; UPP hari 3 16.00 "Lari 400M" ke KU 15; UPP hari 4 16.00 "1500M" ke KU 18; acara 168 mengulang Final 800 m putra KU 18 sehingga menjadi seri 2 acara 165.
- Pembaruan server Tahap 14 (pemilik), **sebelum pengambilan BIB 8 Desember 13.00**. Rincian di panduan pemasangan produksi revisi 23 bagian 10 (`dokumen/pdf/panduan-pemasangan-produksi.pdf`).
  1. `.env` produksi (dan staging) berisi `cookie.secure = true` dan `app.forceGlobalSecureRequests = true`. Tanpa keduanya web produksi berhenti dengan halaman 503 "Web belum bisa dibuka" (K236). Pastikan juga ada `encryption.key` (dipakai menyimpan kunci API asisten); simpan `.env` bersama cadangan.
  2. `mlk deploy staging`. Perintah ini menjalankan `migrate --all` (tabel `asisten_riwayat`, `asisten_pemakaian`, `bib_cadangan`, kolom `pendaftaran.susulan` dan `dibuat_oleh`; semua hanya menambah) dan `pembaruan:periksa`.
  3. `mlk staging spark data:sesuaikan` sekali ("nomor acara" menjadi "Kode" di tanya-jawab bawaan, penanda `Bantuan.faqKode`), lalu `mlk staging spark pembaruan:periksa` sampai tidak ada `[PERLU]`.
  4. Di panel staging, Pengaturan > Asisten AI: nyalakan **Tampilkan Sobat MilkLife di web** lalu **Simpan pengaturan**; isi **Alamat dasar API** (harus `https://`), **Model**, dan **Kunci API**; tekan **Coba sambungan**; bila berhasil nyalakan **Pakai AI**; atur **Batas pemakaian AI**. Tanpa AI, Sobat tetap menjawab dalam mode arahan.
  5. Flyer JPG perlu GD dengan FreeType dan JPEG serta ekstensi zip (sudah ada di image Docker) dan `writable/cache/` yang bisa ditulisi www-data. Bila unduh JPG gagal karena izin: `mlk <lingkungan> exec -u root app chown -R www-data:www-data /app/writable/cache`.
  6. Periksa staging: Isian wasit (Kedatangan, Pulihkan/Buang), menu PDF F4/A4, unduh JPG jadwal publik dan panel, Sekolah per KU, Cadangan dan pengganti (pesan beberapa BIB cadangan lalu lepas), Pendaftaran susulan (buat satu, lalu hapus), Our Athletes dan ketuk jeda, Sobat MilkLife, denah, dan unduh grafik Analitik.
  7. `mlk deploy produksi`, lalu langkah 3 dan 4 di produksi (`mlk produksi spark …`). Cloudflare tidak perlu dibersihkan karena alamat aset bersidik isi berkas (K253). Jangan tekan **Beri kode** setelah `jadwal:awal`, karena kode panitia 101–184 diganti semua.
  8. Animasi Sobat G14-03 (#324) sudah di `main`. Bila produksi sudah dideploy sebelum 4 Desember sore, jalankan `mlk deploy produksi` sekali lagi; tidak ada langkah lain.
  Panduan admin hari lomba revisi 10 (`dokumen/pdf/panduan-admin-hari-lomba.pdf`) siap dibagikan ke admin panitia, juri, dan wasit.
- Pendaftaran tutup 30 November, pertemuan teknik daring 5 Desember, pengambilan nomor atlet 8 Desember, lomba 9–12 Desember 2026 (K186).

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
- Tugas sisipan Tahap 11 setelah penutupan: F11-15 kartu KU dan pita fakta halaman depan (K179), F11-16 peran juri (K181, #234), F11-17 migrasi server ke Docker (K182, #235), F11-18 tunnel Cloudflare di host VPS (K184, #241), F11-19 pemeriksaan pembaruan untuk data pindahan (K185, #242), F11-20 data awal sesuai isian panitia di produksi (K186, #244), F11-21 salinan cadangan R2 diatur di panel (K187, #243), F11-23 perintah `mlk deploy` dan `mlk pasang` (K189, #245), F11-24 foto hero baru, slideshow 3 detik, dan logo di kanan judul ponsel (K191, #250), F11-25 videotron bergaya baru dan sebutan Heat atau Seri (K192, #251).
- Tahap 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup: [`arsip/tahap-12.md`](arsip/tahap-12.md). Selesai 2 Desember 2026; F12-01 sampai F12-11 (#256–#268), penutupan #270.
- Tahap 13 — Hari lomba Seri 2: [`arsip/tahap-13.md`](arsip/tahap-13.md). Selesai 3 Desember 2026; F13-01 sampai F13-07 dan F13-09 (#274–#281), penutupan F13-08; tugas sisipan F13-10 sampai F13-14 (#283, #285–#288) dan penutupan F13-15.
- Tahap 14 — Penyempurnaan sebelum hari lomba Seri 2: [`arsip/tahap-14.md`](arsip/tahap-14.md). Selesai 4 Desember 2026; F14-01 sampai F14-19 (#292–#322) dan gambar G14-01 (#312), G14-02 (#311), dan G14-03 (#324); sisipan #303, #307, #313.

## Menunggu pemilik

- Pemasangan di VPS Ubuntu 24.04 (F11-17, K182), dikerjakan pemilik karena agen tidak punya akses ke VPS: staging sudah terpasang dengan `mlk pasang staging` dan diperbarui dengan `mlk deploy staging` (26 November 2026; pendaftaran, Cetak BIB, dan `cadangan:buat` sudah dicoba), lalu produksi dipindah dari Laragon pada malam hari sebelum 30 November 2026 (bagian 8), dan salinan R2 diatur admin di Pengaturan > Cadangan lalu dicoba dengan `cadangan:buat` (bagian 7). Langkah yang disesuaikan dengan server spmb-prod ada di Claude Doc "Pemasangan MilkLife di VPS spmb-prod". Deploy key diurus pengembang sendiri dan lisensi Flowbite Pro sudah mencakup semua pengembang (K148).
