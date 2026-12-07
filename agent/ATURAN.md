# Aturan yang Berlaku

Ringkasan keputusan pemilik yang **masih berlaku**, satu baris per aturan dengan nomor K. Alasan dan riwayatnya di `agent/KEPUTUSAN.md` (`grep K<nomor>`). Bila keputusan baru mengubah aturan, baris di sini **diganti** dalam PR yang sama, bukan ditambah. Rincian perilaku ada di `dokumen/final/rancangan-web-pendaftaran.md`.

## Proses dan repo

- Satu-satunya penulis commit Arumi Studios, tanpa atribusi alat AI di commit, PR, kode, dan dokumen (K13). Cabang utama `main` (K14).
- Repo privat, lisensi hak milik di `LICENSE` (K29, K138). Data siswa, foto unggahan, cadangan, `.env`, dan rahasia tetap tidak masuk git.
- CI GitHub menjalankan semua uji di setiap PR dan push ke `main` (K46), paralel lewat `composer uji:cepat` dengan migrasi sekali per proses dan MySQL uji yang tidak menunggu disk (K213). Sebelum PR, agen cukup menjalankan uji yang terdampak (K213).
- Sesi cloud disiapkan Setup script; agen tidak memasang ulang (K62). Skrip juga memakai mesin sepenuhnya: cache InnoDB 25% RAM, setelan MySQL uji K213, CSS dan ikon dibangun, satu basis data uji per inti CPU (K214). Isi skrip: `agent/SETUP-CLOUD.md`.
- Koordinator membuat sub-sesi sendiri, paling banyak 3 sekaligus, dikelompokkan per gelombang tanpa berkas yang sama (K38, K65, K212), dan menggabung PR (*squash*) bila CI hijau dan tidak konflik, tidak wajib sejajar `main`; PR bertumpuk boleh digabung berurutan bila pohonnya sama dengan yang diuji CI (K212). Sub-sesi tidak menggabung PR sendiri (K126), hanya menjalankan uji yang terdampak, dan tidak mengubah `agent/PETA-KODE.md` atau `agent/PROGRES.md` (K212). Uji tidak memakai jumlah tetap yang berubah tiap PR (K212).
- Dokumen boleh diubah langsung sesuai kondisi terbaru, PDF dibuat ulang (K100, K101).
- Aturan agen (`CLAUDE.md`, `agent/ALUR-KERJA.md`, `agent/SETUP-CLOUD.md`), pesan commit, serta judul dan isi PR berbahasa Inggris; dokumen agen lain dan dokumen panitia tetap berbahasa Indonesia (K210).
- Di antarmuka, bahasa Inggris hanya untuk slogan, judul bagian bergaya editorial, dan art; tombol, formulir, pesan, menu fungsional, dan panel admin tetap berbahasa Indonesia, kecuali judul editorial "Admin Area" di halaman masuk admin (K153, K171).
- Backup pendaftaran (data siswa asli) tidak masuk git; diuji di basis data lokal dan diimpor pemilik di server (K138, K153).
- Staging dan produksi di Docker Compose pada VPS Ubuntu 24.04: PHP 8.5.13+ di FrankenPHP (mode biasa), MySQL 8.4, OPcache tanpa Redis/Memcached, tanpa port ke jaringan luar (K182, menggantikan K08 dan K18). Web lewat Cloudflare Tunnel: cloudflared di host, tunnel yang sama dengan aplikasi lain di VPS, ke `127.0.0.1:<PORT_LOKAL>` per lingkungan; container cloudflared hanya pilihan (`COMPOSE_PROFILES=tunnel`) (K184). IP dari `CF-Connecting-IP` dipercaya dari 127.0.0.1, ::1, dan subnet compose `MILKLIFE_SUBNET_PROXY` (K31, K182). Produksi pindah dari Laragon lewat cadangan basis data lengkap; zip Backup data hanya pembanding dan jalan cadangan (K185).
- Tidak menambah pustaka kecuali yang disetujui: Turnstile tanpa pustaka PHP (K122), PHPStan `require-dev` (K123), Lucide dan Three.js lokal tanpa CDN (K140), huruf judul Barlow Condensed lokal (K155), dan rantai bangun Flowbite Pro (Tailwind 4, plugin dan JS Flowbite) dengan Node hanya di komputer pengembang dan CI (K141).
- Tampilan pindah ke Tailwind 4 berdasar Flowbite Pro (`template-flowbites/`) per halaman di Tahap 9; CSS Tailwind dan sprite ikon Lucide tidak di-commit, dibangun `npm run bangun` di komputer pengembang, CI, dan tahap Node image Docker; server tanpa Node di luar image (K211, menggantikan "CSS hasil bangun di-commit" K141); halaman yang belum dipindah tetap Bootstrap 5 (K140, K141, menggantikan K103). Mode terang; ilustrasi Codex bergaya anime olahraga 2D cel-shaded (K153, menggantikan 3D lembut), hero halaman depan memakai foto asli bergaya editorial. Stadion di gambar Codex dikenali sebagai Supersoccer Arena Kudus dari foto rujukan pemilik, tanpa menyalin tulisan, sponsor, atau watermark (K158). Videotron cair untuk ukuran layar apa pun (K141).
- Codex hanya membuat aset gambar lewat `desain/` dan `AGENTS.md`; kode ditulis Claude, yang juga meninjau dan menggabung PR Codex (K140). Semua kebutuhan gambar dan visual dipesan ke Codex tanpa batas jumlah tugas; pemasangannya di halaman lewat tugas Claude (K150). Favicon, ikon aplikasi, dan logo merek bawaan memakai logo resmi utuh dari pemilik (`sumber/logo/`), bukan gambar Codex (K152).
- Staging dan produksi mengambil `main`; setiap PR ke `main` harus aman langsung dipasang di produksi (K139, K140).
- Rencana Tahap 9 dan 8 asumsinya disetujui; tugas dijalankan paralel bila memungkinkan, paling banyak 5 sub-sesi (K142, K145). Koordinator memulai tugas berikutnya dan menggabung PR otomatis sampai Tahap 9 selesai, memakai rekomendasi untuk pertanyaan terbuka, meninjau PR Codex, dan menutup dengan uji lengkap, uji peramban, dan uji asap (K145, K149). F9-05 digabung begitu CI hijau tanpa menunggu pendaftaran tutup; halaman pendaftaran ditangani admin (K149).
- Susunan dokumen agen ringkas: `ATURAN.md`, `PETA-KODE.md`, `SETUP-CLOUD.md`, status hanya di `PROGRES.md` (K120).
- Kesiapan server (`/sehat`, uptime, tembolok, `client_max_body_size`, `memory_limit`, uji pulih) ditangani pemilik (K119).

## Sekolah dan pendaftaran

- Wilayah 5 kabupaten: Blora, Rembang, Pati, Kudus, Jepara (K01). SLB tidak ikut (K28).
- Data sekolah dari Sekolah Kita; menu Sekolah untuk nama pembeda; sekolah disunting tidak ditimpa `sekolah:impor` (K97).
- Usulan nama sekolah dari pendaftar, diputuskan admin (K99). Nama desa sekaligus untuk sekolah bernama sama (K114).
- Ofisial: foto wajib (K50); tampil sebaris di bukti (K52, K108). Istilah "ofisial", "nomor atlet (BIB)" di kalimat dan "BIB" di judul kolom tabel, PDF, Excel, videotron, dan flyer (K113, K248; setelah menu Istilah terpasang, mengikuti Pengaturan > Istilah, K273), "pertemuan teknik", "mixed" (K113).
- NISN yang sudah terdaftar ditolak; perubahan atlet terdaftar lewat admin (K06).
- Pendaftaran baru masuk hanya bersama bukti transfer, di langkah 5 (K90). Ofisial bisa menambah bukti lewat Cek (K83).
- Kirim pendaftaran idempoten dengan `kunci_kirim` unik (K118 B2). Galat CSRF terlihat, `regenerate = false` (K118 B1).
- Turnstile di wizard, Cek Pendaftaran, dan masuk admin; kunci kosong = mati; kunci rahasia tidak pernah di git (K122). Cek Pendaftaran tidak diperiksa lagi 30 menit setelah lolos, selama alamat IP sama dan paling banyak 30 pencarian (K128, K236). Produksi menolak berjalan bila cookie `Secure` atau `forceGlobalSecureRequests` mati (K236).
- CSP menyala, termasuk izin `challenges.cloudflare.com`; tanpa skrip dan gaya sebaris tanpa nonce (K127).
- Wizard: isian salah kembali normal saat diubah (K88); jendela konfirmasi, bilah muat, pemilih tanggal (K89).
- Admin tidak membuat pendaftaran baru dari panel (K58). Ofisial tidak mengubah pendaftaran tersimpan (K32).

## Kelompok umur

- Ditentukan jenjang dulu, lalu tahun lahir; rentang boleh beririsan antar-jenjang (K95, K23, K24). Atlet tidak bisa masuk kelompok umur jenjang lain.
- Dalam satu jenjang rentang boleh beririsan bila sakelar "Pendaftar memilih kelompok umur" menyala (bawaan); atlet di tahun irisan wajib memilih satu kelompok umur di wizard, admin boleh memindahnya di Ubah; mati = irisan ditolak (K134).
- Batas tahun lahir data awal sama dengan isian panitia di produksi: KU 8 2018–2021, KU 10 2016–2017, KU 12 2014–2016, KU 15 2010–2014, KU 18 2008–2012; KU 10 dan KU 12 beririsan di 2016 dan pendaftar memilih (K186, menggantikan angka K36 dan K112; K134).
- Agenda data awal: pertemuan teknik daring Sabtu 5 Desember 2026 pukul 13.00 (Zoom Meeting / Teams); nomor atlet (BIB) diambil Selasa 8 Desember 2026 pukul 13.00 di Supersoccer Arena, Kudus; lomba 9–12 Desember mulai 06.30 (K186, menggantikan K112 butir 3).
- Usia hanya keterangan, dihitung pada tanggal mulai acara (K37). Juknis resmi sudah dicocokkan (K112).

## Nomor lomba, regu, dan biaya

- Frog Jump, Turbo Throw individu (K21); Trilomba satu nomor individu (K22).
- Paling banyak 2 nomor individu per atlet; atlet per nomor per sekolah tidak dibatasi secara bawaan (K53).
- Mixed: hanya jumlah putra dan putri yang diperiksa, pada inti (K09, K105).
- Lebih dari satu regu per nomor; inti tepat, cadangan sampai batas; biaya per regu; susulan memilih regu dan boleh menurunkan inti lama (K105).
- Regu susulan dikonfirmasi ofisial sendiri (K57). Tim tanpa pembayar tidak dipindah otomatis, ditandai (K68).
- Nama regu: Ketentuan admin atau Bebas (K106); bawaan tanpa batas regu, huruf A, B, C…, awalan diatur admin (K107).
- Regu tunggal ditulis tanpa nama regu untuk ofisial (K108).
- Biaya individu per kelompok umur (K02); data awal biaya, jenjang, rekening contoh (K73). Rupiah `Rp 150.000` (K80).

## ID, status, dan nomor atlet

- ID pendaftaran tetap saat diubah (K63).
- Status Lunas dan Menunggu (K90). Lunas diubah dan total berubah → kembali Menunggu (K32); total tetap → atlet baru langsung dapat nomor (K59).
- Nomor atlet dibuat saat Lunas (K11), awalan per kelompok umur, bisa banyak awalan (K05, K33).
- Reset nomor atlet setelah uji coba (K94); urutkan ulang per sekolah sebelum nomor atlet dibagikan (K111).
- Pendaftaran Lunas ber-NPSN sama digabung otomatis, tidak bisa dipisah (K109, K110); pendaftaran susulan buatan admin tidak pernah digabung (K258).
- Pendaftaran susulan: dibuat admin, langsung Lunas, tanpa biaya (dibayar di luar sistem), pemeriksaan sama dengan wizard kecuali tanggal tutup, BIB selalu nomor baru setelah nomor terakhir KU tanpa memakai BIB cadangan, tanda Susulan hanya di panel, Excel, dan bukti PDF (K258). Saat ini foto penanggung jawab tetap wajib seperti di wizard; angka pendaftaran, atlet, dan sekolah di dasbor ikut menghitung pendaftaran susulan, hanya jumlah rupiah (rekap keuangan, tagihan dan lunas di dasbor, keuangan Analitik) yang tidak; regu di pendaftaran susulan dihitung sudah dibayar (tidak masuk tim tanpa pembayar); pendaftaran susulan tidak bisa dikembalikan ke Menunggu (F14-18).
- Tolak atlet per atlet dari pendaftaran Menunggu; NISN bisa didaftarkan lagi; catatan di `atlet_ditolak` (K116).
- Status tampilan "Semua atlet ditolak", bahasa untuk sekolah, menu Atlet ditolak, jejak navigasi (K117).

## Cek pendaftaran dan bukti PDF

- Cek lewat NPSN atau ID; data penuh sesuai MoU kecuali tanggal lahir (K03, K49, K52). Nomor atlet tampil setelah Lunas (K88).
- Alamat bukti `/bukti/<kode acak>/<ID>`, F4 tegak, kode QR (K77). Stempel LUNAS atau MENUNGGU (K78, K91).
- Nomor atlet di bukti setelah Lunas; nama berkas memuat ID dan status; tanpa tembolok (K87).
- Kode QR di pojok kanan bawah halaman terakhir dengan keterangan keaslian (K89). Bukti formal, kepala dan kaki tiap halaman (K108).
- Atlet di bukti, Cek Pendaftaran, rincian pendaftaran admin, dan anggota regu diurutkan per kelompok umur (termuda dulu, putra lalu putri) lalu nomor atlet naik; yang belum punya nomor atlet menurut nama (K207).

## Panel admin

- Tiga peran: admin (semua halaman), juri (daftar heat, cetak lembar, dan foto lembar juri per heat, K223), dan wasit (halaman isian wasit dan foto lembar juri, K223); juri dan wasit hanya membuka halamannya sendiri dan Akun miliknya, satu akun per orang, mengganti nama dan kata sandinya sendiri, nama pengguna diganti admin. Halaman Akun hanya untuk akun sendiri; akun admin lain lewat `admin:buat`; akun juri dan wasit dibuat admin di Pengaturan atau `admin:buat --peran juri|wasit` (K26, K181, K223).
- Bukti bayar paling banyak sesuai Pengaturan > Pembayaran (1–200, bawaan 100), dikecilkan otomatis (K34, K83, K135, K136).
- Rekap memuat semua pendaftaran dengan saringan status; keuangan selalu keduanya (K60); Rekap Gabungan (K85).
- Kolom No, pilih massal (100), Backup data dan `pendaftaran:impor` (K76, K77); Backup data tanpa dimuat ke memori (K118 B4). Cadangan pindah ke Pengaturan > Cadangan: semua data, berkas, dan pengaturan; impor web mengganti semua setelah cadangan otomatis dan konfirmasi sandi (K174).
- Antarmuka tanpa teks teknis (K79). Ubah boleh mempertahankan KU dan nomor yang sudah ditutup (K98).
- Monitoring `arumi.php`, catatan pengunjung, menu Pengecekan, dasbor bergrafik (K102, K104).
- `pembaruan:periksa` setelah `git pull` dan bangun ulang image (K115, K182). Cadangan harian 14 hari lewat cron host; `cadangan:buat` juga mengirimnya ke bucket Cloudflare R2 panitia yang diatur admin di Pengaturan > Cadangan, dengan rahasia terenkripsi, sambungan diperiksa sebelum disimpan, dan isi bucket tampil di panel (K66, K182, K187). Pembaruan server lewat `mlk deploy staging` lalu `mlk deploy produksi` (image staging yang sama), yang kembali ke versi sebelumnya bila gagal; pemasangan pertama lewat `mlk pasang <lingkungan>` (K189). `mlk periksa` memeriksa server, aplikasi lain di VPS yang sama, staging, dan produksi tanpa mengubah apa pun, kode keluar 1 bila ada GAGAL (K193).

## Halaman depan

- Pembuka dan kepala mengikuti K81–K86, K92, K93; kartu kelompok umur bergambar (K85, K88).
- Rincian biaya disembunyikan bawaan (K74). Gambar kepala dan logo yang belum diunggah disembunyikan (K41).
- Aset kecil dan penanda versi `?v=` (K72, K86). Juknis jadi unduhan bawaan (K112). Logo Djarum di kaki (K84).

## Tahap 8: hari lomba dan hasil

- Cakupan: riwayat tindakan admin, penanda bukti baru, daftar ulang QR dan hadir, BIB massal, daftar peserta, hasil semua babak, klasemen sekolah (K124; per kelompok umur sejak K172). Rencana dan 8 asumsinya disetujui (K125).
- Juara I–III dari peringkat babak Final yang diisi juri; regu juara = satu piala (K124, K197).
- Poin multi-lomba (Trilomba): admin mengisi prestasi mentah tiap komponen, web menghitung poin dari tabel skor yang bisa diubah admin (bawaan tabel panitia Trilomba O2SN SMP dan Pancalomba SMA/SMK); di antara dua baris memakai baris yang lebih buruk, di luar tabel 0 poin dengan peringatan; total = jumlah poin komponen (K140 butir 7b, menggantikan K124 butir 3).
- Juara umum **per kelompok umur**, kelompok umur yang digabung dalam satu klasemen diatur admin (K172, menggantikan per jenjang K124); metode pilihan admin di Pengaturan > Hasil: **Medali** (bawaan, juknis: juara I, lalu II, lalu III) atau **Poin per peringkat** 1–8 (bawaan 7-5-4-3-2-1-0-0; poin, lalu juara I, II, III); masih sama = peringkat bersama; kolom poin selalu tampil; kontingen = NPSN (K124, K140 butir 7a). Gabungan disimpan di pengaturan `Klasemen.gabungan` (JSON daftar id kelompok umur); bawaan dan pengaturan rusak = satu klasemen per kelompok umur; kelompok umur di luar gabungan punya klasemen sendiri (K172).
- Hasil publik setelah "Terbitkan" per nomor; PDF dan Excel; akun admin yang sama (K124). Hasil dan klasemen punya butir menu admin sendiri (K130). Di ponsel semua butir ada di sidebar yang dibuka tombol menu di kepala halaman; menu bawah 5 butir: Dasbor, Pendaftaran, Atlet, Rekap, dan Pengaturan (Atlet ditolak hanya di sidebar); butir aktif ikon dan label oranye tanpa garis bawah (K131–K133, K157, K174).
- Tandai hadir di daftar ulang hanya untuk pendaftaran Lunas (K129). Daftar ulang menu sendiri: pindai kode QR (kamera dengan `BarcodeDetector` atau jsQR lokal, alat pindai, atau ketik ID), ofisial hadir dan BIB diambil per pendaftaran, atlet Ikut atau Tidak ikut, rekap kehadiran berhalaman dengan Excel dan PDF; atlet Tidak ikut keluar dari pembagian heat dan daftar start (K195).
- Cetak BIB per kelompok umur (PDF) dan per sekolah (PDF, ZIP gambar JPG 300 dpi); unduh semua sekolah dipisah: ZIP gambar (satu folder per sekolah, JPG saja) dan ZIP PDF (satu PDF per sekolah); daftar sekolah berupa tabel admin bernomor, bersaringan, berurut nama alami (K216); satu latar penuh untuk semua BIB diunggah admin (latar panitia ada di `data/bib/`), tanpa latar bawaan dan tanpa pilihan mode gelap atau terang; tanpa latar: polos hitam di area KU dan putih di area nomor; isi BIB: kelompok umur (tanpa putra atau putri) besar di area biru atas dengan logo MilkLife di pojok kiri atas dan kanan atas gambar, lalu di kotak putih nomor atlet sebesar mungkin dengan nama atlet dan sekolah di bawahnya dekat tepi bawah kotak, kecil berukuran sama, huruf kapital putih bergaris tepi hitam tipis, tanpa judul lomba; nomor atlet memakai huruf tanpa kait (sans-serif) (K137, K198, K205, K206).
- Pecah berkas besar tanpa ubah perilaku setelah F7-26, F7-27, F8-01 (K121).

## Tahap 9 (rombak tampilan dan hari lomba)

- Biaya di FAQ dirinci hanya bila "Tampilkan biaya di halaman depan" menyala; bila mati, FAQ menunjuk langkah Biaya (K74, K143).
- Poin multi-lomba: prestasi di luar tabel = 0 poin dengan peringatan; komponen kosong = 0 poin, atlet tetap masuk peringkat; server lama memindah Trilomba lewat `tabel-skor:impor --trilomba` (K143).
- Halaman depan: sakelar Hasil di atas untuk hari lomba (bawaan mati); foto carousel unggahan 1600 px; menu Kategori dipertahankan (K143).
- Peserta publik: nama, sekolah, nomor atlet, kelompok umur, putra/putri, nomor lomba; hanya Lunas; dibatasi 60 permintaan per menit per IP (K140, K144).
- Heat dan lintasan (urutan pelari kini dalam cakupan; hanya untuk nomor bercara start Heat dan lintasan, K272; di panel, publik, PDF, Excel, dan videotron selalu disebut Heat, K231): lintasan per heat bawaan 8, lompat/lempar urutan tampil; urutan lintasan unggulan bawaan World Athletics `3,4,5,6;7,8;1,2`; Q = n terbaik tiap heat, q = m prestasi terbaik berikutnya, kosong = otomatis; babak pertama diacak penuh berbenih dengan paling banyak 3 atlet satu sekolah per heat (bila tidak mungkin, serata mungkin dengan peringatan); babak lanjutan: panitia mencentang atlet lolos dan memilih jumlah heat atau langsung Final, sistem membagi heat dan lintasan, panitia boleh menggeser; tanpa Q/q otomatis (K196); publik hanya babak yang dikunci, sakelar bawaan mati (K140 butir 8).
- Cara start per nomor diisi admin manual di Pengaturan > Nomor lomba, tanpa tebakan; nomor yang belum diatur tidak bisa dibagi: **Heat dan lintasan** (lari 40–800 m, estafet, Kanga's Escape, Formula 1, 60 m Trilomba; Final 400/800 m lebih dari 8 peserta dibagi heat, peringkat gabungan waktu), **Start bersama** (1000 m, 1500 m, Jalan Cepat; satu putaran tanpa lintasan, boleh dibagi kelompok, peringkat gabungan waktu), **Lapangan** (lompat, lempar, Frog Jump, Turbo Throw, LJ dan TP Trilomba; satu daftar urutan tampil). Pa/Pi di jadwal tetap terpisah per kategori. Berlaku di panel, lembar juri, isian wasit, publik, videotron, PDF, dan Excel (K272).
- Aturan nomor (K140 butir 7c): lompat/lempar bawaan 3 percobaan (paling banyak 6), prestasi = jarak sah terjauh; prestasi sama dipisah prestasi terbaik kedua lalu ketiga (sakelar per nomor, bawaan menyala); lari dipisah seperseribu detik bila diisi, prestasi dibulatkan ke atas ke perseratus; peringkat tidak dihitung sistem: juri mengisi peringkat, lintasan, urutan kedatangan, dan waktu atau jarak per heat, disimpan dan ditampilkan apa adanya; yang dihitung hanya poin Trilomba dan juara umum (K197).
- Cara pencatatan waktu (K172 butir 5, F11-04): nomor berjenis waktu memilih elektronik (bawaan) atau tangan. Waktu tangan dibulatkan ke atas ke 0,1 detik saat disimpan (TR 19: 12,34 menjadi 12,4; 12,30 tetap 12,3), tanpa seperseribu, ditulis satu angka desimal di semua keluaran, dan lembar hasilnya bertanda waktu tangan. Prestasi yang sudah tersimpan tidak ditulis ulang; untuk tampilan dan peringkat dibaca bulat ke atas.
- Juri mengisi lembar kertas; panel hanya menyimpan foto lembar juri per heat (boleh beberapa, diunggah akun juri atau admin). Hasil diisi dari lembar wasit di halaman isian wasit oleh admin atau akun wasit: 3 atlet per baris di desktop, 1 di ponsel, per heat bisa dibuka-tutup; simpan bertransaksi, baris yang diubah orang lain sejak dibuka ditolak; peringkat diisi, bukan dihitung (K197, K223). Terbitkan di halaman hasil.
- Lembar juri cetak resmi dan hemat kertas: hitam-putih, huruf Courier Prime, kepala satu baris (kode, nomor, KU, babak, jadwal, halaman), kolom Sekolah dan Ket., tanda tangan juri; start bersama satu lembar per kelompok; tanpa logo, jumlah atlet, dan catatan tambahan (K286).
- Galeri: album berupa sampul dan tautan luar (Instagram/Google Drive panitia), tautan hanya `https://`, dibuka di tab baru; album tanpa tautan atau disembunyikan tidak tampil; halaman `/galeri` dan menunya bersakelar bawaan mati; album bawaan "Seri sebelumnya" dipasang sekali (K140). Album foto: admin mengunggah banyak foto ke album berjudul bebas di `/galeri/<slug>`, paling banyak 300 foto per album, dilihat di penampil di dalam halaman (keterangan per foto, pratinjau di kanan, putar otomatis, layar penuh, unduh, bagikan) (K267).
- Videotron `/layar` seperti slide, satu tautan satu tampilan (K280): daftar per hari lalu per acara urut jam lalu kode, tiap acara tautan Daftar atlet (per heat, per kelompok, atau satu daftar lapangan) dan Hasil (per heat lalu gabungan; Final berisi juara), ditambah klasemen per KU, per sesi, per KU, dan papan putar `/layar/putar` (6 nomor terbaru, klasemen sampai 10). Paling banyak 8 baris per tampilan; lebih dari itu menjadi tautan halaman tersendiri, tanpa ganti halaman otomatis. Semua tautan selalu bisa diklik dan menampilkan "belum ada" bila data belum siap; isi diperbarui diam-diam. Gaya: tanpa jam dan nama acara di kepala, logo di kanan kotak heat, judul nomor besar dengan pil, baris putih berhuruf biru tua kapital, latar sapuan kuas diam atau unggahan; sebutan Heat (K231); tata letak cair; sakelar tampil bawaan mati (K141, K173, K192, K234).
- Jadwal pertandingan: status Berlangsung sampai hasil terbit; peringkat sama di klasemen Poin mendapat poin penuh masing-masing; galeri paling banyak 60 album, sampul boleh kosong; Lompat Tinggi tanpa aturan kegagalan, pemecah seri bisa dimatikan per nomor (K146).

## Tahap 10 (identitas visual anime, panel admin, data terbaru)

- Rilis langsung aktif tanpa sakelar tampilan; selama pendaftaran buka, perilaku wizard, Cek Pendaftaran, dan unggah bukti tetap sama dan diuji di peramban (K153).
- Logo di kaus tokoh gambar Codex ditempel dari berkas resmi saat pasca-proses, tidak digambar model (K153).
- Bilah submenu atas publik diatur admin dan memuat Masuk panitia; menu bawah publik ponsel Beranda, Cek, Daftar (tengah, menonjol; setelah pendaftaran tutup menjadi Hasil), Jadwal (bila mati diganti Unduhan), Bagikan; Bantuan di bilah atas dan laci (K230); tombol menu publik ponsel di kanan, laci dari kanan; menu utama tanpa Kategori; sidebar admin `#021F7B`, pojok kiri atas `#234987` dengan logo tanpa wadah putih, submenu Pengaturan tanpa mengulang halaman kelompok lain (K154, K157, K168).
- Tanpa garis kiri berwarna dan tanpa garis pendek atau latar hiasan sebelum tulisan, di panel admin maupun halaman publik; tautan kembali yang sudah ada di jejak halaman tidak diulang; nomor pendaftaran di halaman publik bisa disalin sekali klik (K168).
- Judul editorial Inggris di pita judul dan bagian halaman depan hanya hiasan; `<h1>`/`<h2>` tetap Indonesia (K153, K157).
- Server yang sudah terisi disamakan dengan `php spark data:sesuaikan` (KU 8, WA, media sosial; hanya nilai bawaan lama) (K154).
- Teks antarmuka, pesan, dan panduan mengikuti skill `.claude/skills/bahasa-indonesia-plain/SKILL.md` dengan sapaan "Anda"; bila bertentangan, keputusan yang ada menang (`Rp 150.000` K80, FAQ, istilah K113, judul editorial Inggris) (K159).
- Tampilan publik tanpa alis di atas judul dan tanpa garis atas oranye pada kartu; wizard: Bantuan dan Kosongkan di judul langkah (ikon saja di ponsel), jenjang berupa daftar pilihan dan kabupaten berkotak cari di ponsel, isian terkunci abu-abu bergaris putus berketerangan gembok; tombol halaman depan "Daftar sekarang", menu "Tanya panitia", keadaan terbuka "Daftar sampai <tanggal>"; judul editorial Inggris dan keterangannya rata tengah, kecuali pita judul berilustrasi di kanan yang rata kiri di desktop (K199); "Bagikan lewat WA" dan "Kirim pesan WA" (K160–K167); Jadwal di ponsel: pil hari satu baris selebar sama, unduh PDF dan JPG ikon saja (K263).
- Judul kolom dan nama sheet Excel panel admin tetap Title Case; bila diubah ke sentence case, dikerjakan di tugas terpisah bersama ekspor publik (K169).
- Ukuran dan kecepatan halaman bukan prioritas: ilustrasi, animasi, Three.js, dan tampilan unik tetap dipakai walau web lebih berat; angka kinerja hanya dicatat, bukan batas, dan tidak ada pemangkasan pustaka demi ukuran (K170).

## Tahap 11 (pelajaran hasil Seri 1)

- Semua sebelum lomba: ganti atlet oleh admin, tanpa atlet tak terdaftar di hasil; rekor kejuaraan mulai Seri 2 tanpa impor Seri 1; status nomor "Tidak dilombakan" dan peringatan batas peserta per nomor; cara pencatatan waktu per nomor (tangan dibulatkan ke atas 0,1 detik); bawaan urutan lintasan tetap (K172).
- Panel admin: kepala tanpa judul menu, pencarian menu (desktop) atau kotak cari dan ikon keluar (ponsel); jejak halaman mulai Dasbor tanpa ikon rumah, seragam dengan pil navigasi; teks lebih dari dua baris dipotong dengan Selengkapnya; saringan dua per baris; tombol aksi ponsel tiga per baris; tombol unduh Excel/PDF ikon saja (K174).
- Halaman depan: nomor lomba satu KU satu baris di desktop, isi KU bisa disembunyikan, kolom Putra dan Putri terpisah, ikon lebih besar; kartu KU berart khas sebagai latar pudar seluruh kartu (K180) dengan isian huruf bertekstur, angka KU memenuhi kartu dan terpotong kotak di tepi bawah dan kanan, dan jumlah nomor individu dan beregu berupa ikon dan angka di bawah yang boleh menimpa angka (K179); tanpa ikon tanggal/lokasi/pengeras suara di bawah hero, dan di ponsel lokasi Supersoccer Arena ditulis SSA (K179); titik slide ponsel disembunyikan; tombol unduh hasil ikon saja; tombol sejenis di ponsel satu baris dengan satu tombol berteks (K175).
- Hero halaman depan: slideshow foto berganti tiap 3 detik; sembilan foto bawaan dari pemilik, dan `halaman-depan:carousel` mengganti salinan foto bawaan lama di server yang sudah berjalan tanpa menyentuh foto unggahan admin; di bawah layar lg logo acara di kanan judul, lapisan teratas (K191).
- Rekor kejuaraan per nomor, spesifikasi alat (teks bebas), dan cara pencatatan waktu (tangan dan elektronik tidak saling memecahkan): rekor baru saat hasil Final terbit bila lebih baik dari rekor yang berlaku (belum ada rekor = prestasi terbaik Final), sama tidak memecahkan; NM, DNS, DNF, DQ tidak membuat rekor; tanda CR di hasil, PDF, Excel, dan videotron; tarik terbitan mengembalikan rekor lama; admin bisa mengisi rekor dengan tangan; halaman Rekor publik bersakelar, bawaan mati (K172).
- Kode per babak (101, 102, …; dulu "nomor acara", K240): diberi admin dengan satu tombol, berurutan menurut tanggal dan jam mulai nomor awal (bawaan 101), menimpa nomor lama; babak tanpa tanggal tanpa nomor; bisa diubah per babak, tidak boleh kembar; babak tanpa nomor tetap tampil tanpa label (K172).
- Status nomor: alasan wajib bila "Tidak dilombakan" dan tampil di hasil publik walau belum terbit; terpisah dari sakelar Aktif pendaftaran; batas peserta 1–99 (atlet untuk individu, regu untuk beregu), dihitung dari peserta Lunas sampai ada yang ditandai hadir (K176).
- Kode NM dan r hanya untuk nomor jarak (lompat dan lempar): NM tanpa peringkat, terisi otomatis saat tersimpan bila semua percobaan gagal; r tetap dinilai bila punya prestasi, boleh lolos dan juara; pasal DQ paling banyak 12 huruf, hanya untuk DQ (K176).
- Rekor: prestasi terbaik yang sama dicatat sebagai rekor bersama; hanya babak Final; rekor tetap bila atlet dihapus, ikut terhapus bila babak Final dihapus (K176).
- Cadangan di Pengaturan > Cadangan: akun admin tidak ikut dan tidak diubah impor; tabel yang tidak ada di cadangan dikosongkan; cadangan dari web versi lebih baru ditolak; cadangan otomatis sebelum impor di `writable/cadangan/`, lima terakhir; berkas terlalu besar dipulihkan dengan `php spark cadangan:pulihkan` (K174, K176).
- Tombol unduh ikon (admin dan hasil publik) di ponsel: bila teksnya belum tampil, ketukan pertama hanya menampilkan teks dan ketukan berikutnya mengunduh; teks tertutup lagi setelah 4 detik, ketuk di luar, atau membuka tombol unduh lain. Kursor dan papan ketik langsung mengunduh. Tekan dua kali di tombol aksi hanya bila teksnya terpotong (K176, K177).
- Sekolah meminta ganti atlet saat pertemuan teknik, saat mengambil nomor atlet, atau di hari lomba, ditambah WA panitia; sakelar Ganti atlet dibuka dan Boleh setelah seri dikunci di Pengaturan > Pendaftaran, bawaan menyala seperti Seri 1, dan atlet pengganti mengambil seri dan lintasan atlet lama (K188, menggantikan batas seri dikunci K183); panitia belum punya rekor awal Seri 2; admin berlatih di staging sebelum pertemuan teknik (K183).

## Tahap 12 (daftar ulang, hasil apa adanya, informasi setelah pendaftaran tutup)

- Tahap 12 dikerjakan sub-agen paralel, satu tugas satu cabang dan satu PR dari `main` (K194).
- Setelah pendaftaran tutup: sorotan keadaan tutup, kartu tahap berikutnya, pengingat bawa bukti pendaftaran cetak untuk pindai kehadiran dan pengambilan BIB, FAQ terbaru (K199).
- Keputusan resmi panitia: pembayaran yang diterima dan dikonfirmasi tidak dikembalikan, atlet bisa digantikan atlet lain; jendela pemberitahuan di halaman depan (sekali per jam, K226) dan Cek Pendaftaran (setiap hasil cek, ditambah teks tetap), juga di Bantuan (K200); judul, isi, dan tombolnya diatur admin dan jendela bisa dinonaktifkan (K235).
- PWA dengan menu Pasang aplikasi; notifikasi web push lewat `minishlink/web-push`, kunci VAPID di server, pengunjung mengizinkan sendiri, panitia mengirim dari panel (K201).
- Teks berjalan satu baris dan jendela pengumuman (gambar, berkas, teks, video, sematan YouTube/Vimeo `https://`) diatur admin, bersakelar bawaan mati, sekali per versi per pengunjung, tidak bersamaan dengan jendela K200 (K202); tampil satu daftar dengan jendela keputusan panitia, masing-masing bisa diaktifkan atau dinonaktifkan (K235).
- Panel admin: atlet unik dihitung sekali walau ikut beberapa nomor; kartu tahap berikutnya di dasbor; grafik dan data rinci di menu Analitik, dasbor tinggal kartu ringkas (K233); menu Riwayat langsung menampilkan semua tindakan; semua tabel berhalaman, bersaringan, dan bisa diurutkan; data baru bisa diekspor Excel dan PDF (K203).
- Avatar atlet lingkaran menurut kelompok umur dan jenis kelamin, bukan foto asli (G12-01, K204), hanya di halaman publik (Our Athletes); tidak di panel admin (K262), tidak di Cek Pendaftaran (K229), dan tidak di Peserta publik (K244).
- Jenis babak hanya Penyisihan, Semi final, dan Final; jadwal bisa diunggah dan diunduh sebagai Excel berformat panitia, satu baris per seri: nomor seri, waktu mulai, nomor lomba, putra/putri, KU, jenis babak (K208).
- Jadwal hari lomba dikelompokkan per sesi; tiap hari boleh punya sesi berapa saja, nomor sesi otomatis berurutan lintas hari (Sesi 1 sampai sesi terakhir di hari terakhir), keterangan dan jam mulai diatur admin (K219). UPP dan ISHOMA butir jadwal tersendiri yang ditambah admin; isi UPP daftar bebas nomor lomba dari hari mana pun ditambah teks bebas (K220).

## Tahap 13 (hari lomba Seri 2)

- Tahap 13 dikerjakan paling banyak 3 sub-agen per gelombang; jadwal di `sumber/jadwal-seri-2/` adalah data awal yang disunting panitia di panel (K215).
- Cetak BIB: tabel sekolah bernomor, berhalaman, bersaringan, bisa diurutkan; unduh semua dipisah Gambar (ZIP JPG) dan PDF, begitu juga per sekolah (K216).
- Jam selalu 24 jam `07.00`, tanpa AM/PM dan tanpa "WIB"; isian jam panel bukan `type="time"`/`datetime-local` bawaan peramban (K217).
- Data awal jadwal: Hari 1 = 9 Desember 2026, "40 M KU12 Final" = Final 40 m KU 8, kode urut ulang menurut hari, jam, lalu urutan baris (sejak jadwal FIKS 101–188, K275, K284), baris Pa/Pi = babak putra dan putri berkode sama, jadwal urut jam dan tanda "jam tidak urut" di admin hanya untuk perubahan tangan (K284), tidak ada nomor lomba baru (K218).
- Trilomba satu babak Final; jadwal menampilkan baris per komponen dengan kode dan jam sendiri (K221, K240).
- Denah venue tampil di Jadwal publik, bisa diunduh di Unduhan, dan bisa diganti admin (K222).
- Batal BIB diambil dan batal Ikut/Tidak ikut juga di Rekap kehadiran, dengan konfirmasi dan Riwayat; semua babak (termasuk nama lama) bisa dihapus dengan konfirmasi dan Riwayat (K224).
- Halaman publik umum tidak memakai "Lunas": "Terverifikasi" atau tanpa istilah; Lunas tetap di Cek Pendaftaran, bukti PDF, dan panel admin (K225).
- Jendela keputusan panitia di halaman depan sekali per jam per pengunjung; tombol jendela selalu kontras, juga tanpa gambar kuas, tanpa garis tambahan saat jendela dibuka (K226, K230).
- Banner pasang aplikasi setelah jendela pertama, "Nanti" menyembunyikan 3 hari, tidak tampil bila sudah dipasang; kartu ajakan di halaman depan, Jadwal, dan Hasil (K227).
- "Our Athletes" berisi kartu atlet acak mendatar yang bergeser tanpa akhir dalam dua baris berlawanan arah (avatar, nama, sekolah, KU, satu nomor lomba) dan angka ringkas; avatar art Codex G12-01 per KU dan jenis kelamin (K228, K245); tanpa tombol Jeda (K230).
- Carousel pembuka, Our Athletes, dan teks berjalan tanpa tombol Jeda/Berikutnya: ketukan menjeda dan ketukan berikutnya menjalankan lagi, dengan tanda "Dijeda"; berhenti selama ditunjuk atau difokus, dan diam bila pengunjung memilih kurangi gerak (K230, K238).
- Setelah pendaftaran ditutup, halaman depan cukup menulis "Ditutup" tanpa "sejak" dan tanggal (K230).
- Tombol Bagikan membuka panel: bagikan lewat aplikasi HP, WhatsApp, Facebook, X, Telegram, salin tautan, dan kode QR halaman (bisa diunduh); yang dibagikan selalu alamat publik tanpa kueri atau kode (K230).
- Istilah pembagian babak "Heat" di semua tempat, tanpa pilihan Seri; istilah yang kurang dikenal (misalnya "benih") diganti kata akrab, boleh tidak baku, dengan penjelasan singkat; nama acara "Seri 2 – 2026" dan alamat `admin/seri`, `layar/seri` tetap (K231); setelah menu Istilah terpasang, sebutan heat dan istilah lain mengikuti Pengaturan > Istilah (K273).
- Panel admin: daftar peserta per heat, tabel semua babak, serta daftar Lembar juri dan Isian wasit ringkas 3 kolom di desktop dan bernomor urut otomatis; nama menu disesuaikan ulang; pil di semua halaman panel seragam (K232).
- Menu Analitik: grafik dan tabel data lengkap untuk Pendaftaran & peserta, Daftar ulang & kehadiran, Hasil & prestasi, dan Keuangan (K233).
- Jendela keputusan panitia diatur admin (judul, isi, tombol); semua jendela pengunjung satu daftar, masing-masing bisa diaktifkan atau dinonaktifkan; aturan tampil K226 tetap (K235).

## Tahap 14 (penyempurnaan sebelum hari lomba Seri 2)

- Isian wasit: "Kedatangan" (bukan "Tiba ke-"), tanpa Pasal DQ, prestasi dan keterangan sebaris, nama dan sekolah di kiri dan BIB di kanan, kotak sesuai jenis nomor; kiriman berbatas waktu dan isian belum tersimpan bisa dipulihkan (K237, K239).
- Semua PDF bisa F4 atau A4 lewat menu di tombol PDF, termasuk langkah Cetak lembar juri di Alur isian; kecuali cetak BIB, tetap A4 karena ukuran BIB tetap. Dokumen panitia (`dokumen/pdf/`) A4, atau F4 dengan `php spark dokumen:pdf --kertas f4`. Kepala kiri judul dan hari-tanggal, kanan logo; kaki kiri nama acara, seri, dan tahun, kanan "hal : n/N" tanpa garis (K241, K287).
- Flyer JPG 1080 × 1350 bergaya flyer Seri 1 untuk jadwal per hari, hasil final per nomor, juara umum per KU, dan daftar start per heat; latar dari flyer pemilik (K242).
- Ilustrasi nomor lomba sesuai jenis kelamin; campuran dan berkas yang belum ada memakai gambar lama (K243).
- Saringan Peserta tanpa muat ulang, alamat diperbarui diam-diam (K244). Denah diperbesar di halaman yang sama (K246).
- Galat formulir terbaca pembaca layar dan fokus pindah ke isian salah pertama; tombol paling sedikit 44 px; tulisan putih di atas oranye memakai `oranye-600` (K237).
- Desain seragam: tombol lewat `komponen('tombol')`, tombol utama publik sapuan kuas, ukuran kecil 44 px, hapus `bahaya-garis` (baris) atau `bahaya` (final), unduh panel ikon saja kecuali unduhan besar; kotak pesan `peringatan` dan keadaan kosong `kosong`; halaman publik pita judul bersama dan jejak di subhalaman; tabel publik berkepala gradasi oranye–magenta; pil keadaan `lencana`; tab panel satu gaya pil biru terisi; formulir panel satu pola isian (K247).
- Jadwal publik bisa diunduh JPG per hari bergaya flyer (K251). Baris UPP dan ISHOMA tanpa ikon dan berwarna khusus; ISHOMA satu sel rata tengah "ISHOMA — Istirahat, Sholat, dan Makan"; UPP kolom kode dan waktu digabung (K252).
- `aset()` memberi versi dari isi berkas, sehingga deploy hanya mengganti alamat berkas yang berubah (K253).
- Asisten AI "Sobat MilkLife" hanya menjawab dari konten publik dengan tautan, penyedia kompatibel OpenAI dan semua batas diatur di panel, kunci API terenkripsi, bawaan mati; batas tercapai atau API gagal = mode arahan berisi tautan tanpa AI; pertanyaan disimpan tanpa identitas 30 hari (K255).
- Panel admin tidak memakai istilah AI untuk Sobat MilkLife: menu dan judul "Sobat MilkLife", sakelar "Jawaban lengkap", sambungan dan kuota di "Pengaturan lanjutan (untuk pengelola teknis)" yang terlipat; sapaan santai dan saran bawaan untuk hari lomba (K264).
- Sobat MilkLife bergerak dengan animasi CSS dan WebP beranimasi G14-03 bila ada, hanya bila tidak kurangi gerak; tanpa GIF (K259).
- BIB cadangan dipesan per KU setelah nomor terakhir; atlet pengganti dan atlet baru Lunas memakai cadangan terkecil dulu (kecuali atlet susulan, K258); cetak dengan titik-titik tipis rata tengah untuk nama dan sekolah tulis tangan, tanpa label dan garis (K261); panel punya daftar BIB cadangan, cadangan regu estafet, dan riwayat Ganti atlet (K256).
- BIB khusus (K268) hanya BIB, di luar sistem pendaftaran dan tanpa biaya: admin mengisi nama, sekolah (boleh kosong), dan KU per nama; nomor setelah atlet dan BIB cadangan KU itu, nama KU di atas BIB; unduh JPG per BIB dan ZIP; ganti KU memberi nomor baru; nomor yang dihapus tidak dipakai ulang kecuali nomor teratas awalannya; Urutkan BIB ditolak selama ada BIB khusus; hanya akun admin dan tercatat di Riwayat.
- Tahap 15 dikerjakan dan digabung mulai 13 Desember 2026; sebelum itu hanya dokumen agen yang masuk `main` (K260).
- Galeri foto lomba: setiap berkas foto yang diterima server paling besar 2 MB (K260); foto yang lebih besar dikecilkan dulu di peramban. Foto disimpan sebagai WebP tanpa EXIF di Cloudflare R2 lewat domain publik (kunci akses Cadangan), atau di server selama R2 belum diatur; hapus foto atau album ikut menghapus berkasnya, di R2 hanya di folder server ini (K267).
- Laporan akhir panitia: PDF ringkasan dan Excel rincian hanya untuk admin, ditambah halaman ringkasan publik berisi angka utama; piagam tidak dibuat web (K260, K124).
- Mode arsip seri dinyalakan dan dimatikan admin di Pengaturan, tidak otomatis: pendaftaran dan daftar ulang tertutup, halaman depan menonjolkan hasil, klasemen, galeri, ringkasan, dan ucapan terima kasih (K260).
- Jadwal FIKS panitia dipasang dengan `jadwal:awal --timpa`; sistem memberi kode berurutan 101–188 menurut hari, jam, lalu urutan baris berkas (K284; kode 172, baris kedua 800 m Putra KU 18, tidak dipakai), panitia mengikuti kode web; rencana tampil dulu, babak yang berubah struktur ditanyakan satu per satu, babak terbit tidak disentuh; tanpa tombol panel (K271, K275). Semua tugas K271–K277 dikerjakan sebelum lomba dalam 7 gelombang, dan setiap PDF baru bisa A4 atau F4 (K275, K278). Satu sesi agen mengerjakan satu tugas sampai PR-nya hijau; tugas berikutnya di sesi baru; tanpa sesi koordinator dengan sub-agen untuk gelombang ini (K279, K281); prompt tiap sesi disalin dari `agent/PROGRES.md`, dan di akhir sesi, bila diminta, sesi menampilkan prompt berikutnya dari daftar itu (K282).
- Rekap UPP (panel): per butir UPP, juara 1–3 setiap nomornya dari hasil Final yang sudah diisi walau belum terbit, nomor beregu dengan anggota, kolom paraf, tanda hasil belum lengkap, juara umum di UPP terakhir; halaman panel, PDF A4 per UPP dan per hari, Word; gaya lembar resmi mono Courier Prime (K276).
- Buku Acara dari sistem (sebelum hasil ada): jadwal per hari dengan UPP dan ISHOMA dan kolom Hal., lalu daftar start dan pencatatan hasil per acara (kolom prestasi dan peringkat kosong, baris susulan, catatan petugas, kotak regu); babak lanjutan yang belum dibagi dicetak per acara setelah pembagian; rekap UPP tidak dijilid (K277, K283, K285).
- Buku Hasil: bingkai dan jadwal sama dengan Buku Acara, per acara hasil terbit menurut Cara start (heat lalu gabungan, start bersama, lapangan, regu, Trilomba), acara yang belum terbit berisi "Hasil belum ada."; semua hari atau satu hari; Hasil Lengkap POPDA tetap terpisah (K285).
- Setiap jadwal dan daftar acara urut tanggal, jam, lalu kode; kode jadwal mengikuti urutan jam (K284).
- Semua jadwal (web, PDF, JPG, Excel, buku, jadwal cetak mono) memuat baris UPP dan ISHOMA di tempat jamnya; jadwal cetak hanya satu versi (K283).
- Menu Istilah: setiap istilah punya label web dan label laporan resmi, paket Indonesia dan Internasional, Kembalikan bawaan; label bebas, termasuk "Seri"; teks bebas tidak ikut berubah (K273).
- Hasil Lengkap: PDF bergaya POPDA/Hy-Tek (sampul unggahan, Event n per nomor dan kode jadwal per babak, heat lalu gabungan, YR, angin, percobaan lapangan, O/X/P Lompat Tinggi, Trilomba per komponen, medali per KU dan gabungan, dua penanda tangan), tim = sekolah dengan nama utuh turun baris, estafet nama sekolah + regu; huruf Courier Prime dan Caladea di web dan PDF; hasil per nomor di web bawaan lembar resmi dengan tombol ke tampilan biasa, halaman publik Hasil Lengkap, ponsel digeser ke samping (K274).
- Panel admin tanpa perintah server, nama berkas pengaturan, atau jalur folder server (php spark, .env, writable/, public/unggahan) di halaman dan pesan galat; contoh format teks dan pengaturan alamat videotron tetap (K265).
- Alamat publik yang dibagikan memakai jalur bersih, misalnya `/jadwal/rabu-9-des`, dengan alamat `?hari=` lama dialihkan permanen; pencarian, saringan, dan nomor halaman (Peserta, tabel admin) tetap memakai `?` (K266).
