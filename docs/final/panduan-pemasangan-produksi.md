# Panduan Pemasangan Produksi

| | |
|---|---|
| Status | **Disetujui pemilik pada 12 November 2026**; **revisi 1 disetujui 14 November 2026** (K100); **revisi 2 16 November 2026** (K109, K112, diubah langsung sesuai K101); **revisi 3 17 November 2026** (K114, diubah langsung sesuai K101); **revisi 4 17 November 2026** (K115, diubah langsung sesuai K101); **revisi 5 17 November 2026** (K122, diubah langsung sesuai K101); **revisi 6 21 November 2026** (K138, diubah langsung sesuai K101); **revisi 7 21 November 2026** (K140 butir 7b, K143, diubah langsung sesuai K101); **revisi 8 21 November 2026** (K140 butir 11, diubah langsung sesuai K101); **revisi 9 22 November 2026** (penutupan Tahap 9, diubah langsung sesuai K101); **revisi 10 22 November 2026** (penutupan Tahap 10, diubah langsung sesuai K101); **revisi 11 22 November 2026** (K174, diubah langsung sesuai K101); **revisi 12 23 November 2026** (penutupan Tahap 11, diubah langsung sesuai K101); **revisi 13 23 November 2026** (K182, ditulis ulang untuk Ubuntu dan Docker, diubah langsung sesuai K101); **revisi 14 24 November 2026** (K184, diubah langsung sesuai K101); **revisi 15 25 November 2026** (K185, diubah langsung sesuai K101); **revisi 16 25 November 2026** (K187, diubah langsung sesuai K101); **revisi 17 25 November 2026** (K189, diubah langsung sesuai K101); **revisi 18 25 November 2026** (K190, diubah langsung sesuai K101); **revisi 19 1 Desember 2026** (K193, diubah langsung sesuai K101); **revisi 20 3 Desember 2026** (penutupan Tahap 13, K215–K229, diubah langsung sesuai K101); **revisi 21 3 Desember 2026** (lanjutan Tahap 13, K231, diubah langsung sesuai K101); **revisi 22 4 Desember 2026** (K236, diubah langsung sesuai K101); **revisi 23 4 Desember 2026** (penutupan Tahap 14, K236–K259, diubah langsung sesuai K101); **revisi 24 4 Desember 2026** (Sobat MilkLife di panel, K264, diubah langsung sesuai K101); **revisi 25 4 Desember 2026** (foto Galeri di Cloudflare R2, K267, diubah langsung sesuai K101); **revisi 26 7 Desember 2026** (jadwal FIKS, K271, K275, diubah langsung sesuai K101); **revisi 27 7 Desember 2026** (jadwal urut jam, K284, diubah langsung sesuai K101); **revisi 28 7 Desember 2026** (jadwal dengan UPP, K288, diubah langsung sesuai K101); **revisi 29 7 Desember 2026** (UPP sesudah lomba, K289, diubah langsung sesuai K101); **revisi 30 8 Desember 2026** (penutupan Tahap 15, K260–K315, diubah langsung sesuai K101); **revisi 31 8 Desember 2026** (penutupan Tahap 16, K317–K328, diubah langsung sesuai K101) |
| Revisi 32 | Catatan deploy tidak lagi menghentikan `mlk deploy` (K380, F17-52): bila `/opt/apps/milklife/deploy-<lingkungan>.log` tidak bisa ditulisi akun yang menjalankan `mlk` (misalnya berkas dibuat milik root oleh `sudo mlk`), `mlk` menulis peringatan dengan perintah `sudo chown` lalu tetap menghapus image lama dan menjalankan `pembaruan:periksa`. Image memuat ekstensi PHP `pcntl`, sehingga `spark migrate` tidak lagi menulis "PCNTL extension not available". Bagian yang berubah: 10 |
| Revisi 31 | Penutupan Tahap 16 (K317–K328): langkah **Pembaruan server Tahap 16** yang dijalankan sekali, kapan pun setelah semua tugas Tahap 16 beres (K327), dengan satu migrasi yang hanya menambah tabel (`2026-12-09-100000_BuatTabelLangkahDasbor`, tabel `langkah_dasbor`), tanpa perintah sekali jalan baru, dan pemeriksaan panel staging (Tombol dan menu, Tahap dasbor, Cek Jadwal, unduh JPG jadwal, jendela pesan, menu bawah ponsel). Bagian yang berubah: 10 |
| Revisi 30 | Penutupan Tahap 15 (K260–K315): langkah **Pembaruan server Tahap 15** yang dijalankan sekali, yaitu kapan memasang (malam hari di sela lomba karena Jadwal pertandingan per hari F15-36; tab yang dibuka sebelum deploy ditolak sekali), lima migrasi yang hanya menambah tabel atau kolom (`2026-12-04-200000_TambahAlbumFotoGaleri`, `2026-12-04-210000_BuatTabelBibKhusus`, `2026-12-07-100000_TambahCaraStartNomor`, `2026-12-07-140000_TambahIsianLaporan`, `2026-12-08-100000_BuatTabelSponsor`) yang diperiksa dengan `migrate:status`, `jadwal:awal --timpa` lalu `pembaruan:periksa`, langkah di panel (Cara start, centang Lempar Lembing Putri KU 15 di UPP Jumat 16.00, Istilah, Buku, Videotron, Galeri, Sponsor, lalu Mode arsip dan halaman Ringkasan setelah lomba), folder unggahan baru `public/unggahan/galeri/`, `public/unggahan/sponsor/`, `public/unggahan/buku/`, dan `writable/cache/buku-hasil/`, serta `max_input_vars` 10.000 di `docker/php.ini` (K269). Isi cadangan kini menyebut logo sponsor dan gambar Buku. Bagian yang berubah: ringkasan, 7, 10 |
| Revisi 29 | UPP sesudah lomba (K289): UPP Jumat 16.00 memuat Lari 1500 m KU 15 dan KU 18, UPP Sabtu 16.00 memuat Lari 400 m KU 15 dan KU 18, sesuai jadwal FIKS lengkap panitia. `jadwal:awal` menolak berkas jadwal yang memuat UPP sebelum lombanya. Setelah deploy jalankan `jadwal:awal --timpa` sekali lagi. Bagian yang berubah: 10 |
| Revisi 28 | Jadwal dengan UPP panitia (K288): pagi hari 4 berubah (Penyisihan Lari 100 m KU 18 putri 08.15 dan putra 08.50, baris kedua 800 m putra KU 18 dihapus), dan kode menjadi 101–187 tanpa celah. Setelah deploy jalankan `jadwal:awal --timpa` sekali lagi. Langkah baru **Mengisi staging dengan data produksi**. Bagian yang berubah: 9, 10 |
| Revisi 27 | Jadwal urut jam, kode ikut jam (K284, F15-20): kode 101–188 diberi menurut hari, jam, lalu urutan baris jadwal FIKS; `jadwal:awal --timpa` menukar Kode 108–110, 158–160, dan 174–176 tanpa menyentuh daftar heat dan hasil uji coba. Bila jadwal FIKS sudah dipasang sebelum pembaruan ini, jalankan `jadwal:awal --timpa` sekali lagi. Bagian yang berubah: 10 |
| Revisi 26 | Jadwal FIKS panitia (K271, K275, F15-08): langkah **Pembaruan jadwal FIKS** dengan `mlk produksi spark jadwal:awal --timpa`, yang juga menimpa jadwal babak yang daftar heatnya dikunci atau punya hasil uji coba dan menanyakan satu per satu babak yang berubah struktur; kode menjadi 101–188 tanpa 172. Bagian yang berubah: 10 |
| Revisi 25 | Galeri foto lomba (K267): migrasi `2026-12-04-200000_TambahAlbumFotoGaleri`, dan bucket R2 khusus foto dengan domain publik yang diatur admin di **Pengaturan → Galeri** memakai kunci akses Cadangan. Bagian yang berubah: 7, 10 |
| Revisi 24 | Nama menu dan isian Sobat MilkLife mengikuti panel tanpa istilah AI: **Pengaturan → Sobat MilkLife**, sakelar **Jawaban lengkap**, sambungan dan kuota di **Pengaturan lanjutan** (K264). |
| Revisi 23 | Penutupan Tahap 14 (K236–K259): langkah pembaruan Tahap 14 sebelum pengambilan BIB 8 Desember 13.00, yaitu `.env` produksi (`cookie.secure`, `app.forceGlobalSecureRequests`, `encryption.key` untuk kunci API asisten), migrasi `bib_cadangan`, `asisten_riwayat`, `asisten_pemakaian`, dan kolom `pendaftaran.susulan`/`dibuat_oleh`, isi baru `data:sesuaikan` (pertanyaan "Apa itu Kode" di tanya-jawab bawaan, K240), pengaturan Asisten AI di panel, ekstensi PHP GD (FreeType, JPEG) dan zip untuk flyer JPG, folder `writable/cache/` bisa ditulisi, dan alamat aset bersidik isi berkas sehingga peramban langsung memakai berkas baru (K253). Tombol **Beri nomor acara** kini bernama **Beri kode** (K240). Bagian yang berubah: 10 |
| Revisi 22 | Pengamanan tambahan (K236, F14-03): di lingkungan produksi aplikasi berhenti dengan halaman "Web belum bisa dibuka" (kode 503) dan catatan log bila `cookie.secure` atau `app.forceGlobalSecureRequests` di `.env` tidak `true`, sehingga `mlk deploy` gagal di cek kesehatan dan kembali ke versi sebelumnya; `app.forceGlobalSecureRequests` tidak boleh lagi dimatikan sementara. Izin Turnstile Cek Pendaftaran selama 30 menit kini terikat alamat IP dan berlaku untuk paling banyak 30 pencarian. Bagian yang berubah: 4, 6, 11 |
| Revisi 21 | Lanjutan Tahap 13 (K231, F13-11): isi baru `data:sesuaikan` mengganti kata seri dengan heat di dua kalimat bawaan tanya-jawab (ganti atlet dan nomor acara) yang belum diubah admin; sekali jalan, penanda `Bantuan.faqHeat`, dan `pembaruan:periksa` menyebutnya sampai dijalankan. Bagian yang berubah: 10 |
| Revisi 20 | Penutupan Tahap 13 (K215–K229): perintah sekali jalan `jadwal:awal` untuk jadwal panitia Seri 2, isi baru `data:sesuaikan` (tulisan "WIB" di tanya-jawab, denah venue di Unduhan, teks agenda pengambilan BIB), `jadwal:awal` diulang setelah `pendaftaran:impor`, dan peringatan agar tidak menekan Beri nomor acara setelah `jadwal:awal`. Bagian yang berubah: 10 |
| Revisi 19 | Perintah `mlk periksa` (K193): memeriksa server, staging, dan produksi tanpa mengubah apa pun, termasuk yang bisa bentrok dengan aplikasi lain di VPS (port dan `/opt/apps/PORTS`, subnet Docker, port terbuka ke luar, alamat di tunnel bersama), isi `docker/.env` dan `.env`, container, cadangan dan cron, `pembaruan:periksa`, serta alamat publik. Cron cadangan menyebut folder kode lingkungan yang sebenarnya (`/opt/apps/milklife/produksi` atau `/srv/milklife-produksi`). Bagian yang berubah: 7, 10, 11 |
| Revisi 18 | Batas unggah PHP di `docker/php.ini` naik menjadi 100 MB (K190), sehingga cadangan panel sampai 100 MB bisa diimpor lewat **Pengaturan → Cadangan**. Bagian yang berubah: 9 |
| Revisi 17 | Perintah `mlk` di server (K189), mengikuti pola `spmb deploy`: image bertag SHA commit dibangun dari `git archive`, `mlk deploy staging` memasangnya setelah cadangan lalu `migrate --all`, `sekolah:impor`, dan cek kesehatan, dan kembali otomatis ke versi sebelumnya bila gagal; `mlk deploy produksi` memakai image staging tanpa membangun ulang; `mlk rollback`, `mlk status`, `mlk pasang` untuk pemasangan pertama; port dicatat di `/opt/apps/PORTS`; singkatan `alias mlk` diganti tautan ke skrip `docker/mlk`. Flyer, banner, dan juknis bawaan ikut masuk image, jadi `data:awal` tidak lagi gagal memasangnya. Bagian yang berubah: 2, 5, 10, asumsi 4 |
| Revisi 16 | Salinan cadangan ke Cloudflare R2 diatur admin di **Pengaturan → Cadangan**, bukan lagi di `docker/.env` (K187): ID akun, bucket, token, dan folder diisi di panel, sambungan diperiksa sebelum disimpan, isi folder di bucket tampil dengan tombol unduh, dan `cadangan:buat` langsung mengirim zip baru ke R2. Layanan `salin-r2` dan variabel `R2_*` dihapus; cron cukup satu perintah. Bagian yang berubah: ringkasan, 7, 11, asumsi 2 |
| Revisi 15 | Pindah dari Laragon dicoba dengan dump dan zip Backup data produksi (K185): zip Backup data ikut diunduh sebagai pembanding dan jalan cadangan bila basis data gagal dimuat, isian `cadangan.folder` bila `cadangan:buat` menolak, pemeriksaan jumlah atlet, dan jalan mundur yang memperbarui kode Laragon dulu. `pembaruan:periksa` kini menyebut `faq:awal`, `halaman-depan:carousel`, dan `galeri:awal` (F11-19). Bagian yang berubah: 8 |
| Revisi 14 | Cloudflare Tunnel memakai cloudflared di host, tunnel yang sama dengan aplikasi lain di VPS, untuk staging dan produksi (K184): container app membuka port hanya di `127.0.0.1:<PORT_LOKAL>`, tunnel diarahkan ke `http://localhost:<PORT_LOKAL>`, dan container cloudflared menjadi pilihan lewat `COMPOSE_PROFILES=tunnel`. Pindah dari Laragon memindahkan nama alamat ke tunnel di host. Bagian yang berubah: ringkasan, 1, 3, 6, 8, 10, 11, asumsi 1 |
| Revisi 13 | Server pindah dari Windows dan Laragon ke VPS Ubuntu 24.04 dengan Docker Compose (K182): PHP 8.5.13 di FrankenPHP, MySQL 8.4, cloudflared di container, cadangan harian lewat cron host yang disalin ke Cloudflare R2, dan langkah pindah dari server Laragon. Panduan ditulis ulang; ringkasan perintah sekali jalan Tahap 9 sampai 11 diringkas di bagian 10. Bagian yang berubah: semua |
| Revisi 12 | Penutupan Tahap 11 (F11-08): ringkasan perintah sekali jalan pembaruan Tahap 11 (`cadangan:buat`, `migrate --all`, `data:sesuaikan`, `aset:minify`, `pembaruan:periksa`), langkah tanya-jawab baru di `data:sesuaikan`, pengaturan yang diperiksa admin setelah pembaruan (susunan klasemen, pelaksanaan nomor lomba, nomor acara, sakelar Rekor dan Videotron), dan alamat `/layar` untuk operator videotron vendor (K172–K176). Bagian yang berubah: 10 |
| Revisi 11 | Cadangan di panel admin (F11-11, K174): menu Pengaturan > Cadangan menggantikan tombol Backup data, cadangannya berisi semua data, pengaturan, dan berkas unggahan; impor lewat panel mengganti semua setelah cadangan otomatis di `writable\cadangan`; perintah `php spark cadangan:pulihkan` untuk berkas yang terlalu besar diunggah; batas unggah PHP untuk impor. Bagian yang berubah: 8, 9, 10 |
| Revisi 10 | Penutupan Tahap 10 (F10-11): ringkasan perintah sekali jalan pembaruan Tahap 10 berurutan (`migrate --all`, `faq:awal`, `tabel-skor:impor --trilomba`, `halaman-depan:carousel`, `galeri:awal`, `data:sesuaikan`, `aset:minify`, lalu `pendaftaran:impor` bila perlu, K157 butir 4), dan catatan bahwa tanya-jawab serta pesan WA yang sudah tersimpan di server tidak berubah otomatis, disunting admin di Pengaturan → Bantuan dan Pengaturan → Halaman depan (K166 butir 3). Bagian yang berubah: 10 |
| Revisi 9 | Penutupan Tahap 9 (F9-18): daftar lengkap perintah sekali jalan pembaruan Tahap 9 (`migrate --all`, `faq:awal`, `tabel-skor:impor --trilomba`, `halaman-depan:carousel`, `galeri:awal`, `aset:minify`), sakelar fitur publik baru yang bawaan mati, dan server tetap tanpa Node. Bagian yang berubah: 10 |
| Revisi 8 | Pembaruan yang membawa Galeri (F9-06): perintah sekali jalan `php spark galeri:awal` memasang album bawaan "Seri sebelumnya" tanpa menimpa album admin; halaman Galeri tetap tersembunyi sampai dinyalakan di Pengaturan > Galeri (K140 butir 11). Bagian yang berubah: 10 |
| Revisi 7 | Pembaruan yang membawa kalkulator poin multi-lomba (F9-10): perintah sekali jalan `php spark tabel-skor:impor --trilomba` memasang tabel skor bawaan dan memindah nomor Trilomba yang belum punya prestasi ke poin multi-lomba; `pembaruan:periksa` ikut memeriksanya (K140 butir 7b, K143). Bagian yang berubah: 10 |
| Revisi 6 | Repo menjadi privat (K138): komputer server memakai deploy key (kunci SSH baca saja) untuk `git clone` dan `git pull`, termasuk server yang sudah terpasang. Bagian yang berubah: 3, 10, asumsi 5 |
| Revisi 5 | Pemeriksaan keamanan Cloudflare Turnstile di kirim pendaftaran, Cek Pendaftaran, dan masuk admin: memasang kunci rahasia dari dasbor Cloudflare, daftar nama host, dan cara mematikan sementara (K122). Bagian yang berubah: 5, 7, 10, 11 |
| Revisi 4 | Perintah `php spark pembaruan:periksa` untuk memeriksa perintah yang masih perlu dijalankan setelah `git pull` (K115). Bagian yang berubah: 10 |
| Revisi 3 | Pemeriksaan menu Sekolah menyebut tombol Tambahkan nama desa untuk sekolah bernama sama (K114). Bagian yang berubah: 11 |
| Revisi 2 | Perintah sekali jalan `php spark pendaftaran:gabung` saat memasang pembaruan penggabungan pendaftaran (K109); pemeriksaan KU 12, juknis, dan jadwal pertemuan teknik (technical meeting) setelah pembaruan (K112). Bagian yang berubah: 10 |
| Revisi 1 | Data sekolah 4.766 sekolah dari Sekolah Kita, impor sekolah ikut dijalankan saat memperbarui versi, dan pemeriksaan menu Sekolah sebelum dan selama masa pendaftaran (K97, K99). Bagian yang berubah: 6, 10, 11 |
| Tanggal | 12 November 2026, revisi 14, 16, 17, 21, 22, dan 23 November 2026 (revisi 3 sampai 13), revisi 14 24 November 2026, revisi 15 dan 16 25 November 2026, revisi 20 dan 21 3 Desember 2026, revisi 22, 23, dan 24 4 Desember 2026, revisi 26 sampai 29 7 Desember 2026, revisi 30 dan 31 8 Desember 2026 |
| Dasar | Rancangan bagian 15; rencana implementasi Tahap 7 bagian "Cadangan" dan "Panduan pemasangan produksi" (K69); Docker di VPS Ubuntu 24.04 (K182, menggantikan Laragon untuk produksi K08); Cloudflare Tunnel (K31, K184); cadangan harian 14 hari (K66); bagian PRODUKSI dan CADANGAN di `.env.example`; `docker/compose.yaml`, `docker/.env.example`, dan `docker/php.ini` |

## Tujuan

Untuk pengembang atau admin server yang memasang web pendaftaran di VPS. Setelah mengikuti panduan ini langkah demi langkah, web bisa dibuka dari internet lewat alamat `https://`, data tercadang otomatis setiap malam, dan Anda tahu cara memulihkan cadangan, memasang versi baru, serta memindahkan web dari server Laragon lama.

Panduan ini ditulis untuk **Ubuntu 24.04 dengan Docker** (K182). Semua perintah diketik di terminal SSH (misalnya lewat Bitvise) sebagai pengguna admin non-root, kecuali bila disebut lain. Ganti teks di dalam tanda `<…>` dengan isian Anda sendiri, tanpa tanda `<` dan `>`.

## Ringkasan susunan

- Setiap lingkungan (produksi dan staging) punya folder kode sendiri di server, misalnya `/srv/milklife-produksi` dan `/srv/milklife-staging`, dan berjalan sebagai satu proyek Docker Compose dari `docker/compose.yaml`. Keduanya boleh di VPS yang sama, berdampingan dengan aplikasi Docker lain.
- Satu proyek berisi dua container: **app** (FrankenPHP dengan PHP 8.5.13 dan OPcache) dan **db** (MySQL 8.4).
- Pengaturan PHP ada di `docker/php.ini` dan ikut masuk image: batas unggah 100 MB (K190), `max_input_vars` 10.000 (K269), zona waktu `Asia/Jakarta`, dan OPcache. Pengaturan ini tidak diubah di server; perubahannya lewat repo, lalu `mlk deploy`.
- Pengunjung membuka `https://<alamat-pendaftaran>`, Cloudflare memasang HTTPS, lalu meneruskan permintaan lewat **cloudflared yang berjalan di host**, yaitu tunnel yang juga dipakai aplikasi lain di VPS (K184), ke `http://localhost:<PORT_LOKAL>`. Container app hanya membuka port itu di `127.0.0.1`, jadi tidak bisa dijangkau dari jaringan luar. Port yang terbuka di VPS hanya SSH.
- Bila VPS belum punya cloudflared di host, tunnel bisa dijalankan sebagai container ketiga di proyek ini (bagian 6, "Tunnel sebagai container").
- Data yang harus bertahan ada di tiga volume Docker (`writable`, `unggahan`, `mysql`) dan satu folder cadangan di host. Kode ada di dalam image, yang dibangun ulang setiap memperbarui versi.
- Setiap malam cron di host menjalankan `php spark cadangan:buat` di container app, yang menulis satu berkas zip cadangan ke folder cadangan dan menghapus cadangan yang berumur 14 hari atau lebih. Bila salinan Cloudflare R2 sudah diatur admin di **Pengaturan → Cadangan**, perintah yang sama mengirim zip baru ke bucket R2 panitia (K187).

## 1. Yang perlu disiapkan

- VPS Ubuntu 24.04 dengan Docker Engine dan plugin Compose (`docker compose version` menampilkan versi 2). Minimal 2 GB RAM dan 20 GB ruang kosong untuk satu lingkungan.
- Masuk SSH hanya dengan kunci publik (Bitvise), lewat pengguna admin non-root yang bisa `sudo`. Di `/etc/ssh/sshd_config`: `PasswordAuthentication no` dan `PermitRootLogin no`. Coba masuk dengan kunci di jendela kedua sebelum menutup sesi yang sedang terbuka.
- Firewall UFW hanya membuka SSH. Docker melewati aturan UFW untuk port yang dibuka container, karena itu `docker/compose.yaml` sengaja tidak membuka port apa pun.
- Pengguna admin masuk grup `docker` (`sudo usermod -aG docker <pengguna>`, lalu keluar dan masuk lagi). Anggota grup `docker` sama kuatnya dengan root, jadi jangan masukkan pengguna lain.
- Akun Cloudflare yang mengelola domainnya, misalnya `mac2026.web.id`, dan nama alamat yang dipakai. cloudflared di host (`systemctl is-active cloudflared` menampilkan `active`) memakai tunnel di akun yang sama.

## 2. Menyalin aplikasi

1. Buat folder dan deploy key (kunci baca saja khusus server ini, K138, K148). Tekan Enter di setiap pertanyaan `ssh-keygen`, tanpa kata sandi:

   ```
   sudo mkdir -p /srv/milklife-produksi /srv/cadangan/milklife-produksi
   sudo chown $USER:$USER /srv/milklife-produksi
   sudo chown 33:33 /srv/cadangan/milklife-produksi
   sudo chmod 700 /srv/cadangan/milklife-produksi
   ssh-keygen -t ed25519 -C "milklife-produksi" -f ~/.ssh/milklife-produksi
   cat ~/.ssh/milklife-produksi.pub
   ```

   Uid `33` adalah pengguna `www-data` di dalam container app, yang menulis berkas cadangan.

   Pengembang menambahkan baris yang tampil (diawali `ssh-ed25519`) di GitHub → repo `arumiforge/milklife` → **Settings** → **Deploy keys** → **Add deploy key**, dengan judul `Server produksi` dan **tanpa** *Allow write access*. Staging memakai kunci lain dengan judul `Server staging`.
2. Beri tahu Git kunci mana yang dipakai, lalu ambil kodenya:

   ```
   printf 'Host github-milklife-produksi\n  HostName github.com\n  User git\n  IdentityFile ~/.ssh/milklife-produksi\n  IdentitiesOnly yes\n' >> ~/.ssh/config
   git clone github-milklife-produksi:arumiforge/milklife.git /srv/milklife-produksi
   cd /srv/milklife-produksi
   ```

   Jawab `yes` bila ditanya keaslian github.com. Kunci `~/.ssh/milklife-produksi` (tanpa `.pub`) adalah rahasia: jangan dikirim ke siapa pun dan jangan disalin ke folder proyek.
3. Pasang perintah `mlk` (skrip `docker/mlk` di repo) dan singkatan `spark`:

   ```
   sudo ln -sf /srv/milklife-produksi/docker/mlk /usr/local/bin/mlk
   sed -i '/alias mlk=/d; /alias spark=/d' ~/.bashrc
   echo "alias spark='mlk spark'" >> ~/.bashrc
   unalias mlk 2>/dev/null; source ~/.bashrc
   ```

   Di dalam folder kode, `mlk` meneruskan perintah ke Docker Compose (misalnya `mlk ps`), dan `spark` menjalankan perintah aplikasi di container app (misalnya `spark migrate --all`). Dari folder mana pun, sebutkan lingkungannya: `mlk produksi ps`, `mlk staging spark pembaruan:periksa`. `mlk` mencari folder lingkungan di `/opt/apps/milklife/<lingkungan>`, lalu `/srv/milklife-<lingkungan>`. `mlk deploy` (bagian 10) dan `mlk pasang` (bagian 5) menjalankan beberapa langkah sekaligus. Selanjutnya setiap perintah di panduan ini dijalankan dari `/srv/milklife-produksi`.

## 3. Pengaturan Docker (`docker/.env`)

`docker/.env` berisi pengaturan dan rahasia container untuk lingkungan ini. Berkas ini tidak pernah masuk git.

```
cp docker/.env.example docker/.env
chmod 600 docker/.env
nano docker/.env
```

Isi setiap baris bertanda `[ISI]` dan periksa yang lain:

- `COMPOSE_PROJECT_NAME`: `milklife-produksi` (staging: `milklife-staging`).
- `SUBNET`: rentang alamat jaringan internal yang belum dipakai jaringan Docker lain di VPS. Lihat yang sudah dipakai dengan `docker network inspect $(docker network ls -q) | grep Subnet`. Contoh: produksi `10.201.0.0/24`, staging `10.201.1.0/24`.
- `DB_SANDI` dan `DB_SANDI_ROOT`: dua sandi panjang buatan sendiri, huruf dan angka saja, berbeda dari staging.
- `FOLDER_CADANGAN`: `/srv/cadangan/milklife-produksi` dari bagian 2.
- `PORT_LOKAL`: port di `127.0.0.1` host yang belum dipakai (cek dengan `ss -tln`), berbeda untuk setiap lingkungan. Contoh: staging `8102`, produksi `8103`.
- `COMPOSE_PROFILES` dan `TUNNEL_TOKEN`: dibiarkan kosong bila memakai cloudflared di host (bagian 6).

Basis data dan penggunanya dibuat otomatis saat container db pertama kali menyala. Mengubah sandi di `docker/.env` setelah itu tidak mengganti sandi yang sudah ada.

## 4. Berkas `.env` aplikasi

`.env` di folder kode berisi pengaturan aplikasi. Berkas ini juga tidak pernah masuk git dan tidak boleh dikirim ke siapa pun.

1. Salin contoh pengaturan dan buka:

   ```
   cp .env.example .env
   chmod 644 .env
   nano .env
   ```

   Untuk staging, salin `.env.staging.example`, bukan `.env.example`.
2. Semua baris bertanda `[PRODUKSI]` harus diubah. Nilai yang benar ada di bagian **PRODUKSI** paling bawah berkas itu beserta alasannya. Ringkasnya, ubah baris yang sudah ada menjadi:

   ```
   CI_ENVIRONMENT = production
   app.baseURL = 'https://<alamat-pendaftaran>/'
   app.forceGlobalSecureRequests = true
   database.default.hostname = db
   database.default.database = milklife
   database.default.username = milklife
   database.default.password = '<DB_SANDI dari docker/.env>'
   cookie.secure = true
   logger.threshold = 4
   aplikasi.minify = true
   cadangan.folder = '/cadangan'
   cadangan.mysqldump = mysqldump
   ```

   `app.baseURL` diawali `https://` dan diakhiri garis miring, misalnya `'https://mac2026.web.id/'`. Nama basis data, pengguna, dan sandinya **harus sama** dengan `DB_NAMA`, `DB_PENGGUNA`, dan `DB_SANDI` di `docker/.env`. Setiap kunci cukup ditulis sekali: ubah barisnya, jangan menambah baris kembar.
   **Pemeriksaan saat menyala (K236).** Dengan `CI_ENVIRONMENT = production`, aplikasi memeriksa `cookie.secure` dan `app.forceGlobalSecureRequests` di setiap permintaan. Bila salah satu tidak `true`, web tidak dibuka: pengunjung melihat halaman **"Web belum bisa dibuka"** (kode 503) yang menyebut baris `.env` yang perlu ditulis, dan catatan log `writable/logs` berisi "Aplikasi dihentikan: pengaturan HTTPS di .env belum aman untuk produksi". Perbaiki barisnya di `.env`, simpan, lalu muat ulang halaman; container tidak perlu dinyalakan ulang. Perintah `spark` tetap berjalan, dan lingkungan `development` serta uji tidak diperiksa.
3. Kunci rahasia Cloudflare Turnstile (bagian **CLOUDFLARE TURNSTILE**) diisi di akhir bagian 6.
4. Simpan salinan `.env` dan `docker/.env` di tempat aman di luar server. Tanpa keduanya, pemulihan di server baru harus mengisi ulang semua pengaturan.

`.env` dipasang ke container dalam mode baca saja. Perubahan `.env` langsung berlaku di permintaan berikutnya, tanpa perlu menyalakan ulang container.

## 5. Menyalakan dan mengisi aplikasi

Pada pemasangan baru, langkah 1 sampai 5 di bawah bisa dijalankan sekaligus dengan `mlk pasang produksi` (atau `mlk pasang staging`). Perintah itu memeriksa `DB_SANDI` sama dengan sandi di `.env`, mencatat port di `/opt/apps/PORTS`, membangun image dari commit folder kode, menyalakan container, mengisi `encryption.key` bila masih kosong, menjalankan `migrate --all` dan `sekolah:impor`, menjalankan `data:awal` hanya bila basis data belum berisi kelompok umur, menanyakan akun admin, lalu cek kesehatan dan `pembaruan:periksa`. **Jangan** dipakai saat pindah dari server lama: kunci dan data diambil dari server lama (bagian 8).

1. Bangun image dan nyalakan app serta basis data. Pembangunan pertama makan beberapa menit:

   ```
   mlk build app
   mlk up -d app db
   mlk ps
   ```

   Container `db` harus `healthy` dan `app` harus `Up`. Image sudah berisi pustaka PHP dan CSS/JavaScript kecil, jadi `composer install` dan `aset:minify` tidak perlu dijalankan sendiri.
2. Buat kunci rahasia aplikasi, lalu tempel hasilnya di baris `encryption.key` di `.env`:

   ```
   spark key:generate --show
   ```

   Saat pindah dari server lama, pakai kunci dari `.env` lama (bagian 8), jangan membuat kunci baru.
3. Buat tabel dan isi data. Langkah ini dilewati saat pindah dari server lama, karena semuanya sudah ada di cadangan (bagian 8):

   ```
   spark migrate --all
   spark sekolah:impor
   spark data:awal
   ```

   `sekolah:impor` mengisi 4.766 sekolah dan aman diulang kapan saja; sekolah yang sudah disunting admin tidak ditimpa (K97). `data:awal` hanya **sekali** saat pemasangan; bila data sudah ada, perintah menolak supaya isian admin tidak tertimpa.
4. Buat akun admin. Perintah menanyakan nama pengguna, nama, dan kata sandi (minimal 8 karakter):

   ```
   spark admin:buat
   ```

   Perintah yang sama dipakai untuk mengganti kata sandi admin; semua sesi akun itu langsung keluar.
5. Periksa bahwa tidak ada yang terlewat:

   ```
   spark pembaruan:periksa
   ```

   Semua baris harus `[beres]`.

## 6. HTTPS lewat Cloudflare Tunnel

cloudflared yang sudah berjalan di host VPS meneruskan alamat pendaftaran ke port lokal app (K184). Langkah di dasbor Cloudflare; nama menu bisa sedikit berbeda karena Cloudflare kadang mengubah tampilannya.

1. Pastikan app menjawab di port lokalnya. Tanpa kepala HTTPS hasilnya `307` (dialihkan ke `https://`), dengan kepala HTTPS hasilnya `200`:

   ```
   curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:<PORT_LOKAL>/admin/masuk
   curl -s -o /dev/null -w '%{http_code}\n' -H 'X-Forwarded-Proto: https' http://127.0.0.1:<PORT_LOKAL>/admin/masuk
   ```

   Bila yang kedua juga `307`, aplikasi tidak memercayai alamat asal permintaan: periksa `SUBNET` di `docker/.env`. Bila hasilnya `503`, `cookie.secure` atau `app.forceGlobalSecureRequests` di `.env` belum `true` (bagian 4); jangan mematikan `app.forceGlobalSecureRequests` untuk mengatasi halaman yang terus dimuat ulang, karena di produksi web lalu berhenti dengan halaman "Web belum bisa dibuka".
2. Cari tahu cara tunnel di host diatur:

   ```
   systemctl cat cloudflared | grep ExecStart | sed 's/--token [^ ]*/--token [disembunyikan]/'
   ls /etc/cloudflared 2>/dev/null
   ```

   Bila baris `ExecStart` berisi `--token`, tunnel diatur dari dasbor (langkah 3). Bila ada `/etc/cloudflared/config.yml` berisi `ingress:`, tunnel diatur dari berkas itu (langkah 4).
3. **Diatur dari dasbor.** Dasbor Cloudflare → **Zero Trust** → **Networks** → **Tunnels** → tunnel yang menyala di VPS → **Public Hostname** (atau **Published application routes**) → **Add**:
   - **Subdomain** dan **Domain**: alamat pendaftaran, misalnya domain `mac2026.web.id` tanpa subdomain, atau subdomain `staging`.
   - **Service Type**: `HTTP`; **URL**: `localhost:<PORT_LOKAL>`.
   - Kosongkan **HTTP Host Header** di **Additional application settings**.

   Perubahan langsung berlaku tanpa menyalakan ulang cloudflared, dan alamat aplikasi lain di tunnel yang sama tidak terganggu. Bila dasbor menolak karena catatan DNS untuk alamat itu sudah ada, hapus dulu catatan `CNAME` alamat itu di **DNS** → **Records**.
4. **Diatur dari berkas.** Tambahkan satu baris layanan di `/etc/cloudflared/config.yml`, **di atas** baris terakhir `- service: http_status:404`:

   ```
     - hostname: <alamat-pendaftaran>
       service: http://localhost:<PORT_LOKAL>
   ```

   Lalu daftarkan alamatnya dan nyalakan ulang cloudflared (aplikasi lain di tunnel itu terputus beberapa detik):

   ```
   sudo cloudflared tunnel route dns <nama-tunnel> <alamat-pendaftaran>
   sudo systemctl restart cloudflared
   ```

5. Alamat `https://<alamat-pendaftaran>` harus menampilkan halaman depan dengan ikon gembok. Buka juga `https://<alamat-pendaftaran>/admin/masuk` dan coba masuk dengan akun admin.
6. Di dasbor Cloudflare untuk domain itu → **SSL/TLS** → **Edge Certificates**, nyalakan **Always Use HTTPS**. Aplikasi tidak memasang HSTS sendiri; bila diinginkan, nyalakan **HSTS** di halaman yang sama setelah semuanya berjalan baik.

Mengapa `localhost:<PORT_LOKAL>`: Docker meneruskan permintaan dari port itu ke container app dari alamat gateway jaringan proyek, yang ada di dalam `SUBNET`. Aplikasi hanya memercayai keterangan "pengunjung memakai HTTPS" serta alamat asli pengunjung (`CF-Connecting-IP`) bila datang dari subnet itu (K31, K182). Port itu hanya terbuka di `127.0.0.1`, jadi hanya program di VPS sendiri yang bisa memakainya.

### Tunnel sebagai container

Untuk VPS yang belum punya cloudflared di host, tunnel bisa dijalankan sebagai container proyek ini:

1. Dasbor Cloudflare → **Zero Trust** → **Networks** → **Tunnels** → **Create a tunnel** → **Cloudflared** → nama, misalnya `milklife-produksi` → lingkungan **Docker**. Salin bagian setelah `--token` dari perintah yang tampil (jangan jalankan perintahnya).
2. Di `docker/.env`: `COMPOSE_PROFILES=tunnel` dan `TUNNEL_TOKEN=<token>`. Lalu `mlk up -d` dan `mlk logs --tail 20 cloudflared`; di log harus ada `Registered tunnel connection`.
3. **Public Hostname** tunnel itu: **Service Type** `HTTP`, **URL** `app:8080`, **HTTP Host Header** kosong.

### Pemeriksaan keamanan Cloudflare Turnstile

Turnstile adalah kotak pemeriksaan "bukan robot" dari Cloudflare (K122). Kotak ini tampil di tiga tempat: sebelum **Kirim Pendaftaran** di langkah 5 pendaftaran, di formulir **Cek Pendaftaran**, dan di halaman **Masuk Admin**. Biasanya kotak ini mencentang sendiri dalam beberapa detik. Tujuannya menahan program otomatis yang mengirim pendaftaran palsu, menebak NPSN di Cek Pendaftaran, atau menebak kata sandi admin.

Turnstile hanya menyala bila **kunci situs dan kunci rahasia sama-sama terisi** di `.env`. Kunci situs sudah terisi dari `.env.example` (`0x4AAAAAAGFuKUT0k64YcOX5`, publik). Kunci rahasia tidak pernah ditulis di git atau di pesan obrolan; Anda sendiri yang menyalinnya dari dasbor Cloudflare ke `.env` server. Selama kunci rahasia kosong, web berjalan seperti biasa tanpa pemeriksaan ini.

1. Masuk ke dasbor Cloudflare → menu **Turnstile** (di beberapa tampilan di bawah **Application security**). Pilih widget yang kunci situsnya `0x4AAAAAAGFuKUT0k64YcOX5`.
2. Buka **Settings** (atau **Manage widget**) widget itu:
   - **Hostname Management**: pastikan alamat pendaftaran ada di daftar. Untuk server produksi cukup alamat itu; `localhost` tidak perlu.
   - **Widget Mode**: biarkan **Managed**.
3. Salin **Secret Key**, lalu di `.env` bagian **CLOUDFLARE TURNSTILE** ubah dua baris ini:

   ```
   turnstile.kunciRahasia = <kunci-rahasia-dari-dasbor>
   turnstile.namaHost = '<alamat-pendaftaran>'
   ```

   `turnstile.namaHost` berisi nama alamat tanpa `https://` dan tanpa garis miring. Bila lebih dari satu alamat, pisahkan dengan koma. Di server produksi **jangan** tulis `localhost` atau `127.0.0.1`. Bila dikosongkan, aplikasi memakai nama alamat dari `app.baseURL`.
4. Simpan `.env`. Buka `https://<alamat-pendaftaran>/admin/masuk` dari ponsel: kotak pemeriksaan keamanan tampil di atas tombol **Masuk** dan tercentang. Masuk dengan akun admin untuk memastikan kunci rahasianya benar. Bila muncul "Pemeriksaan keamanan gagal", periksa lagi kunci rahasia (tanpa spasi tambahan) dan `turnstile.namaHost`.

Di Cek Pendaftaran, pengunjung yang sudah lolos tidak diperiksa lagi selama 30 menit (K128), supaya halaman hasil tetap terbuka setelah unggah bukti bayar. Izin itu terikat alamat IP pengunjung dan berlaku untuk paling banyak 30 pencarian (K236): bila alamat IP berganti, misalnya ponsel pindah dari Wi-Fi ke data seluler, atau sudah 30 kali mencari, kotak pemeriksaan tampil lagi. Batas 10 pencarian per menit per alamat IP tetap berlaku, juga saat Turnstile mati.

**Mematikan sementara** (misalnya Cloudflare sedang bermasalah dan kotak pemeriksaan tidak muncul): kosongkan nilai kunci rahasia di `.env` menjadi `turnstile.kunciRahasia =`, lalu simpan. Sejak permintaan berikutnya web berjalan tanpa Turnstile. Isi lagi setelah Cloudflare normal; kunci rahasia bisa disalin ulang kapan saja dari dasbor. Kunci rahasia yang bocor diganti dari dasbor yang sama dengan **Rotate Secret Key**, lalu nilai baru diisi di `.env`.

## 7. Cadangan harian otomatis

`spark cadangan:buat` menulis satu berkas `cadangan-milklife-<tahun-bulan-tanggal-jammenit>.zip` di folder cadangan host berisi:

- `basisdata.sql`: seluruh isi basis data (pendaftaran, atlet, pengaturan, akun admin), dibuat dengan klien MySQL 8.4 di dalam image;
- `writable/unggahan/`: foto ofisial dan bukti bayar;
- `public/unggahan/`: gambar halaman depan, logo, galeri (termasuk foto album yang disimpan di server), logo sponsor, gambar Buku Acara dan Buku Hasil, dan berkas unduhan yang diunggah admin.

Setelah berhasil, cadangan yang berumur 14 hari atau lebih di folder itu dihapus. Bila gagal, tidak ada cadangan lama yang dihapus. Berkas zip ini berisi data pribadi siswa: jangan dibagikan dan jangan diunggah ke tempat umum. Sandi basis data tidak pernah tampil di baris perintah.

1. Coba sekali:

   ```
   spark cadangan:buat
   ls -lh /srv/cadangan/milklife-produksi
   ```

   Harus tampil `Cadangan dibuat: /cadangan/cadangan-milklife-….zip`, dan berkasnya ada di folder host. Bila salinan R2 sudah diatur (di bawah), baris berikutnya berbunyi `Dikirim ke Cloudflare R2: <bucket>/<folder>/cadangan-milklife-….zip.` Bila tampil pesan galat, ikuti petunjuk di pesan itu. Bila zip sudah dibuat tetapi kiriman ke R2 gagal, perintah berakhir dengan kode 1 supaya tercatat di log, dan zip tetap ada di server.
2. Jadwalkan setiap pukul 02.00 dengan cron di host:

   ```
   echo '0 2 * * * root cd /srv/milklife-produksi && docker compose -f docker/compose.yaml exec -T app php spark cadangan:buat >> /var/log/milklife-cadangan.log 2>&1' | sudo tee /etc/cron.d/milklife-produksi
   ```

   Ganti `/srv/milklife-produksi` dengan folder kode produksi yang sebenarnya, misalnya `/opt/apps/milklife/produksi` bila dipasang di sana. `-T` wajib, karena cron tidak punya layar. `mlk periksa produksi` memeriksa kedua hal ini.

   Keesokan harinya, periksa bahwa ada berkas baru di folder cadangan dan di daftar isi bucket di **Pengaturan → Cadangan**. Bila tidak ada, baca `/var/log/milklife-cadangan.log`. Staging tidak perlu dijadwalkan.

### Salinan di luar server (Cloudflare R2)

Cadangan di VPS yang sama tidak menolong bila VPS-nya rusak atau hilang. Karena itu setiap cadangan harian juga dikirim ke bucket Cloudflare R2 oleh `cadangan:buat` sendiri (K187). Pengaturannya diisi admin di panel web, bukan di berkas server, dan web tidak pernah menghapus apa pun di bucket.

Di dasbor Cloudflare (sekali saja):

1. **R2** → bucket untuk cadangan. Bila belum ada, **Create bucket**. Di **Settings** bucket itu, pastikan **Public access** mati dan tidak ada domain publik.
2. Masih di **Settings** → **Object lifecycle rules** → **Add rule**: hapus objek setelah, misalnya, 90 hari. Tanpa aturan ini, semua cadangan tetap tersimpan di bucket. Token khusus bucket di langkah 3 tidak bisa mengubah aturan ini, jadi aturan dipasang di dasbor.
3. **R2** → **Manage API tokens** → **Create API token** (Account API token), izin **Object Read & Write**, **Apply to specific buckets only** dengan bucket itu saja. Setelah **Create**, salin **Access Key ID** dan **Secret Access Key**; kunci rahasia hanya tampil sekali. Bila token yang sudah ada punya izin lebih luas (semua bucket atau Admin), buat token baru khusus MilkLife.
4. Catat **ID akun** (Account ID) di halaman R2, atau salin alamat **S3 API** bucket (`https://<id-akun>.r2.cloudflarestorage.com/...`).

Di panel admin produksi, **Pengaturan → Cadangan → Salinan di Cloudflare R2 → Atur salinan R2**:

1. Isi **ID akun Cloudflare** (atau tempel alamat S3 API), **Nama bucket**, **Access Key ID**, dan **Secret Access Key**. **Folder di bucket** bawaannya nama alamat web, misalnya `mac2026.web.id`, jadi staging dan produksi bisa memakai bucket yang sama tanpa tercampur.
2. Ketik kata sandi Anda, lalu tekan **Periksa dan simpan**. Web menulis berkas kecil `uji-sambungan.txt` ke folder itu dan membaca isinya. Pengaturan hanya disimpan bila keduanya berhasil; bila gagal, pesannya menyebut yang perlu diperbaiki (kunci token salah, bucket tidak ada, atau token tidak punya izin untuk bucket itu).
3. Jalankan `spark cadangan:buat` sekali di server, lalu muat ulang halaman. Daftar **Isi folder** harus menampilkan zip yang baru dibuat. Tombol **Unduh** di daftar itu mengunduh langsung dari R2 dan berlaku 10 menit.

Secret Access Key disimpan terenkripsi dengan `encryption.key` di `.env` dan tidak pernah ditampilkan lagi. Pengaturan R2 tidak ikut cadangan dari panel dan tidak berubah saat cadangan diimpor. Bila `encryption.key` berganti, isi ulang Secret Access Key. **Periksa sambungan** menguji pengaturan tersimpan kapan saja, dan **Kiriman terakhir** menunjukkan hasil kiriman malam sebelumnya. **Matikan salinan R2** menghapus pengaturan dari web tanpa menghapus berkas di bucket.

Berkas di R2 berisi data pribadi siswa seperti berkas aslinya. Hanya panitia yang memegang akun Cloudflare atau akun admin web yang boleh mengunduhnya. Setelah lomba selesai dan data tidak diperlukan lagi, hapus folder itu di bucket.

### Foto Galeri di Cloudflare R2

Foto lomba yang diunggah admin di **Pengaturan → Galeri** disimpan di bucket R2 **terpisah** dari bucket cadangan dan tampil ke pengunjung lewat domain publik bucket itu (K267). Bucket cadangan tetap tertutup. Selama bucket foto belum diatur, foto disimpan di server (`public/unggahan/galeri/`) dan ikut cadangan.

Di dasbor Cloudflare:

1. **R2** → **Create bucket**, misalnya `milklife-foto`.
2. Di **Settings** bucket foto → **Custom Domains** → **Connect Domain**, misalnya `foto.mac2026.web.id`, sampai statusnya **Active**. Jangan memakai alamat `r2.dev` untuk produksi.
3. **R2** → **Manage API tokens** → token yang dipakai **Pengaturan → Cadangan** → **Edit**, tambahkan bucket foto di **Apply to specific buckets only** (izin tetap **Object Read & Write**). Web memakai ID akun dan kunci akses yang sama, jadi tidak ada kunci baru yang diisi.

Di panel admin, **Pengaturan → Galeri → Penyimpanan foto → Simpan foto di Cloudflare R2**: isi **Nama bucket foto**, **Domain foto** (tanpa `https://`), dan **Folder di bucket** (bawaannya nama alamat web, misalnya `mac2026.web.id`, sehingga staging dan produksi bisa berbagi bucket tanpa tercampur), lalu **Periksa dan simpan**. Web menulis `uji-galeri.txt` ke folder itu lalu membacanya lewat domain foto. Bila domain belum aktif, pengaturan tetap tersimpan dengan peringatan; foto baru masuk ke R2 tetapi belum tampil sampai domainnya Active.

Berbeda dengan bucket cadangan, web **menghapus** berkas di bucket foto saat admin menghapus foto atau album, tetapi hanya di folder server itu sendiri. Foto di R2 tidak ikut cadangan harian maupun cadangan panel; pengaturan bucket foto juga tidak ikut cadangan, jadi staging yang memuat cadangan produksi tetap memakai folder staging dan tidak bisa menghapus foto produksi. Foto yang sudah di server tidak dipindahkan ke R2. **Berhenti memakai R2** mengembalikan unggahan baru ke server; foto yang sudah di R2 tidak dihapus tetapi tidak tampil sampai bucket diatur lagi.

### Cadangan dari panel admin

Selain cadangan harian, admin bisa mengunduh cadangan kapan saja dari **Pengaturan → Cadangan → Unduh cadangan** (K174). Berkas `Cadangan_MilkLife_<tanggal>_<jam>.zip` berisi semua data, semua pengaturan, dan semua berkas unggahan; akun admin tidak ikut. Berkas yang sama bisa dimasukkan ke server baru yang masih kosong dengan `spark pendaftaran:impor`, atau dipulihkan seluruhnya (bagian 9).

## 8. Pindah dari server Laragon

Langkah ini dijalankan sekali, saat produksi pindah dari komputer Windows dengan Laragon ke VPS (K182). Kerjakan dulu bagian 1 sampai 5 di VPS (lewati langkah 3 di bagian 5) dan coba seluruhnya di staging. Pilih waktu sepi, misalnya malam hari. Web dimatikan dulu sebelum cadangan dibuat, jadi tidak ada pendaftaran yang tertinggal di server lama. Perkiraan jeda 15–30 menit.

1. **Di server Laragon**, matikan web dengan menghentikan cloudflared. Buka Command Prompt sebagai administrator:

   ```
   sc stop cloudflared
   sc config cloudflared start= demand
   ```

   Baris kedua mencegah cloudflared Laragon menyala lagi sendiri saat komputer dinyalakan ulang. Lalu buat cadangan lengkap di terminal Laragon. Server Laragon tidak perlu diperbarui lebih dulu; `spark migrate --all` di VPS melengkapi tabelnya:

   ```
   php spark cadangan:buat
   ```

   Bila perintah menolak karena `cadangan.folder` belum diisi, buat foldernya (misalnya `D:\cadangan-milklife`), isi `cadangan.folder` dengan folder itu dan `cadangan.mysqldump` dengan jalur `mysqldump.exe` di `C:\laragon\bin\mysql\…\bin\` di `.env` Laragon, lalu ulangi.

   Unduh juga zip **Backup data** dari menu Pendaftaran di panel admin lama, dibuka di komputer Laragon (`http://milklife.test/admin`). Zip ini hanya berisi pendaftaran dan berkasnya, tanpa pengaturan; gunanya sebagai pembanding dan jalan cadangan bila basis data gagal dimuat (K185). Catat juga jumlah pendaftaran dan atlet di dasbor lama.

   Salin juga nilai `encryption.key`, `turnstile.kunciRahasia`, dan `arumi.sandiHash` (bila ada) dari `.env` lama ke `.env` baru di VPS. `encryption.key` harus sama supaya hitungan pengunjung unik tetap bersambung.
2. Kirim berkas zip cadangan dan zip Backup data ke VPS lewat jendela SFTP Bitvise, misalnya ke `/srv/pindahan/`, lalu ekstrak:

   ```
   sudo apt-get install -y unzip
   cd /srv/pindahan && unzip cadangan-milklife-<tanggal>.zip -d isi
   cd /srv/milklife-produksi
   ```

3. Isi basis data baru dari cadangan. Sandi root diambil dari `DB_SANDI_ROOT` di `docker/.env`, jadi tidak perlu diketik:

   ```
   mlk exec -T db sh -c 'exec mysql -u root -p"$MYSQL_ROOT_PASSWORD" milklife' < /srv/pindahan/isi/basisdata.sql
   ```

4. Salin unggahan ke volume container app, lalu serahkan kepemilikannya ke `www-data`:

   ```
   mlk cp /srv/pindahan/isi/writable/unggahan/. app:/app/writable/unggahan/
   mlk cp /srv/pindahan/isi/public/unggahan/. app:/app/public/unggahan/
   mlk exec -u root app chown -R www-data:www-data /app/writable/unggahan /app/public/unggahan
   ```

   Bila salah satu folder tidak ada di cadangan, lewati barisnya.
5. Lengkapi tabel dan periksa:

   ```
   spark migrate --all
   spark pembaruan:periksa
   ```

   Jalankan perintah yang diminta `pembaruan:periksa` sampai tertulis "Tidak ada perintah lain yang perlu dijalankan". Dari server Laragon versi lama, biasanya yang diminta `tabel-skor:impor --trilomba`, `faq:awal`, `halaman-depan:carousel`, dan `galeri:awal`.
6. **Pindahkan alamat ke tunnel VPS.** Di dasbor Cloudflare → **Zero Trust** → **Networks** → **Tunnels**, buka tunnel Laragon → **Public Hostname**, lalu hapus baris alamat pendaftaran. Setelah itu tambahkan alamat itu di tunnel yang menyala di VPS, mengikuti bagian 6 langkah 3 atau 4 (`localhost:<PORT_LOKAL>`). Bila dasbor menolak karena catatan DNS sudah ada, hapus dulu catatan `CNAME` alamat itu di **DNS** → **Records**.
7. Buka `https://<alamat-pendaftaran>` dan panel admin dari ponsel: jumlah pendaftaran dan atlet di dasbor (sama dengan catatan di langkah 1), satu rincian pendaftaran beserta foto ofisial dan bukti bayarnya, dan halaman depan harus sama dengan server lama. Jadwalkan cadangan harian (bagian 7).
8. Biarkan server Laragon utuh, tetapi cloudflared-nya tetap mati, sampai lomba selesai sebagai jalan mundur. Hapus `/srv/pindahan` di VPS setelah semuanya benar, karena isinya data pribadi.

**Bila basis data cadangan gagal dimuat** di langkah 3, pakai zip Backup data (K185). Kosongkan basis data dengan baris `DROP DATABASE` di bagian 9 langkah 2, lalu kerjakan bagian 5 langkah 3 (`migrate --all`, `sekolah:impor`, `data:awal`). Samakan pengaturan dengan server lama lewat panel admin, karena zip tidak membawanya: batas tahun lahir dan biaya tiap kelompok umur, nomor lomba, pembayaran (rekening dan logo bank), halaman depan dan gambarnya, aturan pendaftaran, BIB, jadwal, dan berkas unduhan. Setelah itu salin zip ke folder cadangan host dan masukkan:

```
spark pendaftaran:impor /cadangan/Backup_Pendaftaran_<tanggal>.zip
```

Perintah hanya mau berjalan di server yang belum punya pendaftaran. Bila menolak karena nama kelompok umur atau nomor lomba tidak ditemukan, samakan namanya di Pengaturan lalu ulangi. Akun admin dibuat dengan `spark admin:buat`, dan catatan kunjungan lama tidak ikut.

**Mundur ke server Laragon** bila VPS bermasalah: di dasbor Cloudflare hapus alamat pendaftaran dari tunnel VPS, lalu tambahkan kembali di tunnel Laragon dengan URL `127.0.0.1:80` dan HTTP Host Header `milklife.test`; di komputer Laragon `sc start cloudflared`. Pendaftaran yang masuk ke VPS sejak pindah dibawa kembali lewat **Pengaturan → Cadangan**: unduh cadangan di VPS, lalu impor di Laragon. Laragon versi lama belum punya menu itu, jadi perbarui dulu kodenya ke versi yang sama dengan VPS di terminal Laragon: `git pull`, `composer install --no-dev --optimize-autoloader --ignore-platform-req=php` (PHP Laragon 8.3), `php spark migrate --all`, dan `php spark aset:minify`.

## 9. Memulihkan cadangan

### Dari Pengaturan → Cadangan

Cara ini untuk berkas `Cadangan_MilkLife_….zip` yang diunduh dari panel admin. Impor **mengganti semua** data, pengaturan, dan berkas unggahan dengan isi cadangan; akun admin tidak berubah.

1. Buka **Pengaturan → Cadangan**, pilih berkasnya di **Impor cadangan**, ketik kata sandi Anda, lalu tekan **Impor dan ganti semua data**.
2. Sebelum mengganti, web menyimpan cadangan data sekarang di `writable/cadangan/Sebelum_Impor_….zip` di volume app. Lima yang terakhir disimpan dan bisa diunduh di bagian **Cadangan otomatis** di halaman yang sama. Bila impor keliru, unduh cadangan otomatis itu lalu impor lagi.
3. Berkas rusak, berkas dari web versi lebih baru, dan Backup data versi lama ditolak tanpa mengubah apa pun. Bila tertulis versi lebih baru, perbarui web dulu (bagian 10), lalu impor lagi.

Batas ukuran unggah di halaman itu mengikuti `upload_max_filesize` dan `post_max_size` (100 MB, K190) di `docker/php.ini`, sama dengan batas isi kiriman Cloudflare paket gratis. Bila cadangan lebih besar, salin berkasnya ke folder cadangan host lewat SFTP, lalu:

```
spark cadangan:pulihkan /cadangan/Cadangan_MilkLife_20261124_101500.zip
```

Perintah meminta Anda mengetik `GANTI`, lalu bekerja sama persis dengan impor di panel, termasuk cadangan otomatis, tanpa batas ukuran dan waktu.

### Mengisi staging dengan data produksi (K139, K288)

Staging boleh memuat data asli pendaftaran supaya fitur baru dicoba dengan data sungguhan. Data siswa tidak pernah masuk repo; jalannya lewat cadangan.

1. Pastikan staging **dikunci Cloudflare Access** (Zero Trust → **Access** → **Applications**, hanya email panitia dan pengelola web) dan tidak terindeks mesin pencari (K139). Jangan lanjut sebelum kunci ini terpasang.
2. Di produksi: **Pengaturan → Cadangan** → **Unduh cadangan**.
3. Salin berkasnya ke folder cadangan staging di host (`FOLDER_CADANGAN` di `docker/.env` staging) lewat SFTP, lalu jalankan **`mlk staging spark cadangan:pulihkan /cadangan/<nama berkas>.zip`** dan ketik `GANTI`. Berkas di bawah 100 MB juga bisa diimpor lewat **Pengaturan → Cadangan** di staging.
4. Akun admin, salinan R2, pengaturan foto Galeri, dan langganan notifikasi staging tidak berubah, jadi staging tidak mengirim notifikasi ke pengunjung dan tidak bisa menghapus foto produksi.
5. Bila staging menjalankan versi lebih baru dari produksi, jalankan **`mlk staging spark pembaruan:periksa`** dan kerjakan yang disebut, misalnya **`mlk staging spark jadwal:awal --timpa`**.
6. Hapus berkas cadangan dari folder staging setelah selesai bila tidak diperlukan lagi, karena isinya data pribadi.

### Dari cadangan harian `cadangan:buat`

Lakukan hanya bila data rusak atau terhapus. Pemulihan **mengganti seluruh** isi basis data dan unggahan dengan isi cadangan; pendaftaran yang masuk setelah cadangan itu dibuat akan hilang.

1. Pilih berkas zip yang akan dipulihkan (lihat tanggal dan jam di namanya). Bila masih bisa, buat dulu cadangan keadaan sekarang dengan `spark cadangan:buat`.
2. Ekstrak ke folder sementara, kosongkan basis data, lalu isi dari cadangan. Sandi root diambil dari `DB_SANDI_ROOT` di `docker/.env`:

   ```
   sudo unzip /srv/cadangan/milklife-produksi/cadangan-milklife-<tanggal>.zip -d /srv/pemulihan
   mlk exec -T db sh -c 'exec mysql -u root -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE milklife; CREATE DATABASE milklife CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"'
   mlk exec -T db sh -c 'exec mysql -u root -p"$MYSQL_ROOT_PASSWORD" milklife' < /srv/pemulihan/basisdata.sql
   ```

   Hak pengguna `milklife` tetap ada setelah basis data dibuat ulang.
3. Ganti unggahan dengan isi cadangan:

   ```
   mlk exec -u root app sh -c 'rm -rf /app/writable/unggahan/* /app/public/unggahan/*'
   mlk cp /srv/pemulihan/writable/unggahan/. app:/app/writable/unggahan/
   mlk cp /srv/pemulihan/public/unggahan/. app:/app/public/unggahan/
   mlk exec -u root app chown -R www-data:www-data /app/writable/unggahan /app/public/unggahan
   ```

4. Bila kode aplikasi lebih baru dari cadangan, lengkapi tabelnya dengan `spark migrate --all`.
5. Buka panel admin dan periksa jumlah pendaftaran, satu rincian pendaftaran beserta foto dan bukti bayarnya, dan halaman depan. Hapus `/srv/pemulihan` setelah selesai (`sudo rm -rf /srv/pemulihan`).

**Pindah ke VPS baru**: ikuti bagian 1 sampai 5 (pakai salinan `.env` dan `docker/.env` lama), lalu langkah 2–5 di atas, cadangan harian di bagian 7, dan pindahkan tunnel seperti bagian 8 langkah 6.

## 10. Memperbarui ke versi baru

Pembaruan memakai perintah `mlk` (K189). Staging selalu lebih dulu, lalu produksi memakai image yang sama persis:

```
mlk deploy staging
mlk deploy produksi
```

`mlk deploy staging` mengambil `origin/main` (atau versi lain: `mlk deploy staging <commit atau tag>`) dan menjalankan berurutan:

1. Memeriksa `docker/.env` dan `.env` ada dan sandinya sama, tidak ada berkas proyek yang terubah di server, dan `PORT_LOKAL` tercatat di `/opt/apps/PORTS` (daftar port bersama aplikasi lain di server).
2. `git fetch`, lalu membangun image `milklife-app:<12 huruf SHA>` dari isi commit itu persis (`git archive`). Bila image itu sudah ada, tidak dibangun ulang.
3. `spark cadangan:buat` bila container app sedang menyala. Bila cadangan gagal, misalnya kiriman ke R2 ditolak, belum ada yang diubah dan deploy berhenti; perbaiki sebabnya, atau ulangi dengan `--tanpa-cadangan` bila cadangan sudah dibuat dengan cara lain.
4. Memindah folder kode ke commit itu (`git checkout --detach`), sehingga `docker/compose.yaml` ikut versi kodenya, lalu mencatat `TAG` dan `TAG_SEBELUM` di `docker/.env`.
5. `docker compose up -d --remove-orphans --wait`: container diganti dan ditunggu sampai sehat. Web berhenti beberapa detik.
6. `spark migrate --all` dan `spark sekolah:impor`.
7. Cek kesehatan: `/admin/masuk` di port lokal harus menjawab `307`, dan `200` dengan kepala `X-Forwarded-Proto: https`.
8. Bila langkah 5, 6, atau 7 gagal, versi sebelumnya otomatis dinyalakan lagi. Perubahan basis data dari migrate yang sudah berjalan tidak dibatalkan.
9. Mencatat deploy di `/opt/apps/milklife/deploy-<lingkungan>.log`, menghapus image lama (5 terbaru dan yang dipakai staging atau produksi disimpan), lalu menjalankan `spark pembaruan:periksa`. Bila berkas catatan itu tidak bisa ditulisi akun Anda, `mlk` menulis peringatan "Catatan deploy tidak tersimpan" dan tetap melanjutkan; perbaiki sekali dengan `sudo chown <akun Anda> /opt/apps/milklife/deploy-<lingkungan>.log`.

`mlk deploy produksi` tanpa versi memakai image yang sedang jalan di staging, tanpa membangun ulang, sehingga produksi menjalankan yang sudah dicoba di staging. Perintah ini menanyakan "Ketik ya untuk lanjut" (lewati dengan `--ya`), lalu menjalankan langkah 3 sampai 9.

`pembaruan:periksa` memeriksa pustaka Composer, migrasi, data sekolah, pendaftaran Lunas ber-NPSN sama, tabel skor Trilomba, data bawaan, dan CSS/JavaScript kecil, lalu menulis `[beres]` atau `[PERLU]` (K115). Bila ada `[PERLU]`, `mlk deploy` selesai dengan kode 2 dan menyebut perintahnya; jalankan dengan `mlk produksi spark <perintah>`, lalu `mlk produksi spark pembaruan:periksa` lagi sampai tertulis "Tidak ada perintah lain yang perlu dijalankan". Bila tertulis basis data tidak bisa dihubungi, periksa `mlk produksi ps`: container `db` harus `healthy`.

Perintah lain:

| Perintah | Gunanya |
|---|---|
| `mlk rollback <lingkungan>` | Kembali ke image sebelumnya (`TAG_SEBELUM`). Basis data tidak ikut kembali; pulihkan cadangan bila perlu (bagian 9) |
| `mlk status <lingkungan>` | Versi yang jalan, container, dan 5 deploy terakhir |
| `mlk periksa [lingkungan]` | Memeriksa server, staging, dan produksi tanpa mengubah apa pun (lihat di bawah) |
| `mlk <lingkungan> logs --tail 100 app` | Catatan container app |
| `mlk <lingkungan> spark <perintah>` | Perintah aplikasi di container app |

Hanya satu perintah `deploy`, `pasang`, atau `rollback` yang bisa berjalan pada satu waktu. Setelah selesai, buka halaman depan dan panel admin, pastikan tampil normal. Jangan menjalankan `git pull` sendiri di folder kode: folder itu berada di commit yang sedang dipasang, dan `mlk deploy` yang memindahkannya.

### Memeriksa server dengan `mlk periksa`

`mlk periksa` membaca keadaan server dan kedua lingkungan, lalu menulis satu baris per pemeriksaan: `[OK]`, `[AWAS]` (perlu dilihat, web tetap jalan), `[GAGAL]` (perlu diperbaiki, dengan cara memperbaikinya), `[INFO]`, atau `[LEWAT]`. Tidak ada yang diubah, jadi aman dijalankan kapan saja, misalnya setelah `mlk deploy`, setelah VPS dinyalakan ulang, atau bila web terasa aneh. Jalankan dengan `sudo mlk periksa` supaya SSH, UFW, dan aturan tunnel di `/etc/cloudflared` ikut diperiksa. `mlk periksa produksi` memeriksa satu lingkungan saja; `--tanpa-internet` melewati pemeriksaan alamat publik.

Yang diperiksa:

- **Server**: Ubuntu 24.04, Docker dan Compose, zona waktu dan jam, ruang disk, RAM, SSH hanya dengan kunci, UFW hanya membuka SSH, tautan `mlk`, folder `/opt/apps/milklife`.
- **Berdampingan dengan aplikasi lain** (SPMB dan lainnya): daftar proyek compose, container yang mati atau terus menyala ulang, container yang membuka port di `0.0.0.0` (melewati UFW), port kembar atau belum tercatat di `/opt/apps/PORTS`, subnet jaringan Docker yang beririsan, memori per container, cloudflared di host, dan alamat di tunnel bersama yang diarahkan ke port MilkLife.
- **Setiap lingkungan**: asal git dan berkas yang diubah di server, `docker/.env` (izin `600`, semua isian, nama proyek, subnet tidak bentrok dengan aplikasi lain), `.env` (kunci kembar, `app.baseURL`, mode produksi, HTTPS, sandi basis data sama dengan `docker/.env`, `encryption.key`, Turnstile), image dan versi kode, container sehat, port hanya `127.0.0.1:<PORT_LOKAL>`, subnet yang dipercaya app, `.env` terbaca container dengan isi terbaru, cek kesehatan `307` lalu `200`, folder cadangan dan umur cadangan terbaru, cron cadangan produksi, `pembaruan:periksa`, arah tunnel, dan alamat publik (halaman dilayani lingkungan yang benar, `http://` dialihkan ke `https://`, staging tidak diindeks).
- **Staging dibanding produksi**: nama proyek, port, subnet, folder cadangan, sandi basis data, `encryption.key`, dan alamat harus berbeda.

Perintah berakhir dengan kode `1` bila ada `[GAGAL]`.

### Pembaruan Tahap 14 (sebelum 8 Desember 13.00)

Kerjakan di staging dulu, lalu di produksi, sebelum pengambilan BIB Selasa 8 Desember 2026 pukul 13.00.

1. **`.env` produksi.** Pastikan tiga baris ini ada dan terisi (bagian 4):

   ```
   cookie.secure = true
   app.forceGlobalSecureRequests = true
   encryption.key = <kunci yang sudah ada>
   ```

   Tanpa dua baris pertama, web produksi berhenti dengan halaman "Web belum bisa dibuka" (K236). `encryption.key` dipakai untuk menyimpan kunci API asisten AI terenkripsi, sama seperti token R2. Jangan buat kunci baru bila sudah ada, karena token R2 yang tersimpan tidak bisa dibaca lagi.
2. **`mlk deploy staging`.** Perintah ini sudah menjalankan `migrate --all`, yang menambah:
   - tabel `asisten_riwayat` dan `asisten_pemakaian` (`2026-12-04-140000_BuatTabelAsisten`, asisten Sobat MilkLife);
   - tabel `bib_cadangan` (`2026-12-04-170100_BuatTabelBibCadangan`, BIB cadangan);
   - kolom `pendaftaran.susulan` dan `pendaftaran.dibuat_oleh` (`2026-12-04-180000_TambahPendaftaranSusulan`, pendaftaran susulan).

   Ketiganya hanya menambah; data lama tidak berubah dan cadangan panel otomatis membawa tabel baru.
3. **`mlk staging spark data:sesuaikan`.** Mengganti "nomor acara" menjadi "Kode" di tanya-jawab bawaan yang belum diubah admin (`Bantuan.faqKode`, K240). Lalu `mlk staging spark pembaruan:periksa` sampai tidak ada `[PERLU]`.
4. **Sobat MilkLife** (admin, **Pengaturan → Sobat MilkLife**). Asisten mati sampai dinyalakan:
   1. Nyalakan **Tampilkan Sobat MilkLife di web**, lalu **Simpan pengaturan**. Sobat hanya menunjukkan tautan halaman (mode arahan), tanpa biaya.
   2. Bila memakai jawaban lengkap: buka **Pengaturan lanjutan (untuk pengelola teknis)**, isi **Alamat layanan** (diawali `https://`, misalnya `https://api.openai.com/v1`), **Nama model**, dan **Kunci layanan**, lalu simpan. Kunci tidak pernah ditampilkan lagi; kosongkan isian untuk mempertahankan kunci lama.
   3. Tekan **Coba sambungan**.
   4. Bila berhasil, nyalakan **Jawaban lengkap** dan simpan. Periksa **Batas pertanyaan** (per pengunjung dan seluruh web) serta **Kuota per hari** dan **Kuota per bulan** di Pengaturan lanjutan; pemakaian dilihat di **Lihat pemakaian**.
5. **Flyer JPG.** Pembuat flyer memakai ekstensi PHP GD dengan FreeType dan JPEG, serta ekstensi zip. Image Docker sudah memasangnya (`install-php-extensions gd zip`). Folder `writable/cache/` harus bisa ditulisi www-data; flyer jadwal publik disimpan di `writable/cache/flyer/`. Bila unduh JPG gagal karena izin: `mlk <lingkungan> exec -u root app chown -R www-data:www-data /app/writable/cache`.
6. **Periksa staging**: unduh PDF jadwal dengan pilihan F4 dan A4, tombol **Unduh JPG** di Jadwal publik, **Cadangan dan pengganti** (pesan satu BIB cadangan lalu lepas lagi), **Pendaftaran susulan** (buka formulirnya saja), **Sekolah per KU**, Isian wasit, dan tombol Sobat di halaman publik.
7. **`mlk deploy produksi`**, lalu langkah 3 dan 4 di produksi (`mlk produksi spark …`).

Alamat CSS, JavaScript, dan gambar kini memakai sidik isi berkas (K253). Setelah deploy, peramban, Cloudflare, dan service worker langsung mengambil berkas yang isinya berubah; berkas lain tetap dari tembolok. Tidak perlu membersihkan tembolok Cloudflare.

Gambar animasi Sobat (G14-03) belum ada. Setelah berkas `public/aset/gambar/asisten/sobat-*-gerak.webp` digabung, cukup `mlk deploy` lagi; gambarnya langsung dipakai tanpa langkah lain.

### Pembaruan Galeri foto lomba (K267)

1. **`mlk deploy staging`** menjalankan `migrate --all`, yang menambah kolom `jenis`, `slug`, dan `sampul_foto` di tabel `galeri` serta tabel `galeri_foto` dan `galeri_r2` (`2026-12-04-200000_TambahAlbumFotoGaleri`). Hanya menambah; album yang sudah ada menjadi album tautan seperti sebelumnya. Tidak ada perintah sekali jalan.
2. Siapkan bucket foto dan domainnya (bagian 7, **Foto Galeri di Cloudflare R2**), lalu atur di **Pengaturan → Galeri** staging dengan folder staging.
3. Di staging: **Tambah album foto**, unggah beberapa foto (termasuk satu yang lebih dari 2 MB, yang dikecilkan peramban), nyalakan **Tampilkan halaman Galeri** bila perlu, lalu buka `/galeri/<alamat album>` dan coba sebelumnya/berikutnya, layar penuh, dan unduh. Hapus album uji itu; berkasnya di bucket ikut terhapus.
4. **`mlk deploy produksi`**, lalu atur **Pengaturan → Galeri** produksi dengan folder produksi.

### Pembaruan jadwal FIKS (K271, K275, K284, K288, K289)

Jadwal FIKS panitia menambah Penyisihan Kanga's Escape dan Formula 1 KU 10 di hari 2 pagi, dan kode diberi ulang **101–187**. Setiap hari jadwal urut jam, lalu urutan baris jadwal FIKS bila jamnya sama, dan kode mengikuti urutan itu (K284), jadi tidak ada lagi 08.35 sebelum 08.15. Jadwal dengan UPP panitia 7 Desember 2026 (K288) mengubah pagi hari 4: Penyisihan Lari 100 m KU 18 putri 08.15 dan putra 08.50, dan baris kedua Final 800 m putra KU 18 dihapus, jadi kode hari 4 menjadi 164–187 tanpa celah. UPP mengikuti jadwal FIKS lengkap panitia (K289): Lari 1500 m KU 15 dan KU 18 di UPP Jumat 16.00, Lari 400 m KU 15 dan KU 18 di UPP Sabtu 16.00. Tidak ada migrasi.

Bila jadwal sudah dipasang dengan `jadwal:awal --timpa` sebelum pembaruan jadwal dengan UPP, jalankan langkah 1–5 sekali lagi setelah deploy. Perintah mengganti jam dua Penyisihan 100 m KU 18, Kode 172, 173, dan 176–187, dan isi UPP hari 3 dan 4 tanpa menyentuh daftar heat dan hasil uji coba. Bila berkas jadwal memuat UPP sebelum lombanya, perintah berhenti dengan daftar **UPP sebelum lombanya** dan tidak mengubah apa pun.

Bila jadwal FIKS sudah dipasang dengan `jadwal:awal --timpa` sebelum pembaruan urut jam (F15-20), jalankan langkah 1–5 sekali lagi setelah deploy. Perintah menukar Kode 108–110 (hari 1), 158–160 (hari 3), dan 174–176 (hari 4) lewat kode sementara dalam satu transaksi; daftar heat dan hasil uji coba babak itu tidak disentuh.

1. **`mlk deploy staging`**.
2. Di staging: **`mlk staging spark jadwal:awal --timpa`**. Perintah menampilkan rencana lengkap dulu: babak baru, babak yang jadwalnya diubah, babak yang sudah sama, kode yang dilepas, babak yang jadwalnya diganti tetapi daftar heat dan hasil uji cobanya tetap, dan **babak yang berubah struktur**. Babak yang hasilnya sudah terbit tidak pernah diubah dan disebut di **Dilewati**.
3. Untuk setiap babak yang berubah struktur (Final Kanga's Escape dan Formula 1 KU 10 yang sudah berisi regu), perintah menyebut isinya lalu bertanya `y` atau `n`. `y` memindah semua regu ke Penyisihan baru dan mengosongkan Finalnya (hasil uji coba dan daftar heatnya dihapus, kuncinya dibuka). `n` melewati nomor itu; jadwal babak lain tetap dipasang. `--ya` hanya melewati pertanyaan terakhir **Pasang jadwal ini?**; tambahkan `--timpa-semua` untuk menjawab `y` di semua babak yang berubah struktur.
4. Periksa **Jadwal pertandingan** staging: hari 2 berkode 125–142, Penyisihan Kanga's Escape dan Formula 1 berisi semua regu, dan **Riwayat** mencatat **Timpa jadwal**. Semua perubahan dalam satu transaksi; bila gagal, tidak ada yang berubah.
5. **`mlk deploy produksi`**, buat cadangan di **Pengaturan → Cadangan**, lalu **`mlk produksi spark jadwal:awal --timpa`** dengan jawaban yang sama.
6. Periksa juga jadwal hari 1, 3, dan 4 di web, PDF, dan Excel: jam dan kode sama-sama naik, dan kotak **Langkah berikutnya** tidak menyebut jam tidak urut.
7. Beri tahu panitia bahwa Kode 108–110 di hari 1 serta kode hari 3 sore dan hari 4 di web berbeda dengan buku cetakan panitia revisi 2 dan jadwal dengan UPP; panitia memakai kode web.

### Pembaruan server Tahap 15 (K260–K315)

Pembaruan ini memasang semua tugas Tahap 15 yang sudah digabung ke `main` sampai 8 Desember 2026: Galeri foto, BIB khusus, jadwal FIKS urut jam dengan UPP, Cara start, Istilah, Buku Acara dan Buku Hasil, isian angin dan Lompat Tinggi, Rekap UPP, videotron bergaya slide, Laporan akhir, Mode arsip, ubah pendaftaran yang aman untuk pendaftaran besar, tampilan publik dan panel admin baru, dan Sponsor. Kerjakan sekali, di staging dulu, lalu di produksi. Langkah di bagian **Pembaruan Galeri foto lomba** dan **Pembaruan jadwal FIKS** sudah termasuk di sini.

Kapan memasang:

- Cara start (F15-09) harus terpasang dan terisi sebelum lomba pertama, Rabu 9 Desember 2026 pukul 07.00 (Lari 1000 m KU 12).
- Tugas tampilan publik dan panel (K300–K306) aman dipasang begitu siap, juga di sela hari lomba pada malam hari.
- `main` juga membawa Jadwal pertandingan per hari (F15-36, K304 butir 5). Karena itu pasang hanya saat tidak ada lomba berjalan: malam 8 Desember, malam hari setelah lomba hari itu selesai, atau setelah 12 Desember. Beri tahu panitia sebelumnya.
- Halaman Ubah pendaftaran dan Jadwal pertandingan yang sudah terbuka sebelum deploy ditolak sekali saat disimpan (penjaga versi, F15-06, F15-36). Muat ulang halamannya, lalu ulangi.

Langkahnya:

1. **`mlk deploy staging`.** Perintah ini menjalankan `migrate --all`. Migrasi Tahap 15 hanya menambah tabel atau kolom, jadi data lama tidak berubah:
   - `2026-12-04-200000_TambahAlbumFotoGaleri`: kolom `jenis`, `slug`, dan `sampul_foto` di `galeri`, serta tabel `galeri_foto` dan `galeri_r2` (Galeri foto, F15-01, K267);
   - `2026-12-04-210000_BuatTabelBibKhusus`: tabel `bib_khusus` (BIB khusus, K268);
   - `2026-12-07-100000_TambahCaraStartNomor`: kolom `nomor_lomba.cara_start` (F15-09, K272);
   - `2026-12-07-140000_TambahIsianLaporan`: kolom `angin_seri` dan `ketinggian` di `babak`, serta `angin_percobaan` dan `ketinggian` di `hasil` (F15-14);
   - `2026-12-08-100000_BuatTabelSponsor`: tabel `sponsor` (F15-40).

   Dua migrasi pertama mungkin sudah berjalan saat #336 dipasang 6 Desember 2026. Periksa dengan `mlk staging spark migrate:status`: kelima migrasi harus punya tanggal di kolom **Migrated On**. Cadangan panel otomatis membawa tabel baru, kecuali pengaturan bucket foto (`galeri_r2`), sama seperti salinan R2.
2. **`mlk staging spark jadwal:awal --timpa`.** Memasang jadwal FIKS (Kode 101–187, urut jam, dengan UPP) seperti langkah 2–4 bagian **Pembaruan jadwal FIKS**. Rencana tampil dulu, setiap babak yang berubah struktur ditanyakan satu per satu, dan babak yang hasilnya sudah terbit tidak pernah diubah.

   Lalu `mlk staging spark pembaruan:periksa` sampai tidak ada `[PERLU]`. Tahap 15 tidak menambah pemeriksaan baru di `pembaruan:periksa` dan tidak menambah perintah sekali jalan; `data:sesuaikan` juga tidak berubah. `pembaruan:periksa` hanya menyarankan `jadwal:awal` bila jadwal masih kosong, jadi tidak tahu apakah `jadwal:awal --timpa` sudah dijalankan.
3. **Folder yang ditulisi web.** Web membuat sendiri folder baru ini di volume yang sudah bisa ditulisi www-data:
   - `public/unggahan/galeri/`: foto Galeri selama bucket foto R2 belum diatur (volume `unggahan`);
   - `public/unggahan/sponsor/`: logo sponsor (volume `unggahan`);
   - `public/unggahan/buku/`: sampul, logo kop, dan gambar tanda tangan dari **Pengaturan → Buku** (volume `unggahan`);
   - `writable/cache/buku-hasil/`: simpanan Buku Hasil PDF supaya unduhan berikutnya cepat (volume `writable`). Bila folder ini tidak bisa ditulisi, Buku Hasil tetap terunduh, tetapi dibuat ulang setiap kali.

   Bila unggahan atau unduhan gagal karena izin folder:

   ```
   mlk <lingkungan> exec -u root app chown -R www-data:www-data /app/writable/cache /app/public/unggahan
   ```

4. **Pengaturan PHP.** `max_input_vars` 10.000 di `docker/php.ini` (K269) sudah terpasang sejak #336 pada 6 Desember 2026. Periksa sekali dengan `mlk staging exec app php -r 'echo ini_get("max_input_vars"), PHP_EOL;'`; hasilnya harus `10000`. Ubah pendaftaran dan Buat pendaftaran susulan kini mengirim data sebagai JSON (F15-07), jadi jumlah atlet di halaman itu tidak lagi bergantung pada batas ini. Batas tetap berlaku untuk formulir lain, dan kiriman yang terpotong tetap ditolak.
5. **Pengaturan di panel staging** (admin). Menu admin kini dikelompokkan ulang (F15-37): Galeri ada di **Situs → Konten halaman publik**, Videotron dan Laporan akhir di kelompok **Hasil**, dan **Pengaturan** di bawah sidebar. Alamat halaman tidak berubah, dan semua halaman pengaturan tetap tercantum di halaman **Pengaturan**.
   1. **Pengaturan → Nomor lomba**: pilih **Cara start** setiap nomor (Heat dan lintasan, Start bersama, atau Lapangan) sebelum membagi heat. Nomor tanpa cara start tidak bisa dibagi dan ditandai "Cara start belum diatur" di **Heat dan lintasan**. Pembagian heat yang sudah ada tidak berubah.
   2. **Jadwal pertandingan**: bila kotak **Langkah berikutnya** masih menyebut Lempar Lembing Putri KU 15 di dua UPP, hapus centangnya dari UPP Jumat 11 Desember 16.00 (K293). Nomor itu hanya masuk UPP Jumat 10.30.
   3. **Pengaturan → Istilah**: tanpa isian, judul kolom memakai bawaan Rank, Time, Distance, dan Points. Bila panitia ingin Per. dan Poin, tekan **Pakai paket Indonesia**.
   4. **Pengaturan → Buku**: sampul, kaki halaman, logo kop, kota, penanda tangan, dan gambar tanda tangan untuk Buku Acara dan Buku Hasil, bila panitia mau. Tanpa isian, kedua buku tetap bisa diunduh.
   5. **Hasil → Videotron**: bila dulu ada gambar latar yang diunggah, centang **Hapus gambar latar, kembali ke latar bawaan oranye dan biru**, lalu simpan. Pilih **Rasio slide** sesuai videotron arena (bawaan 16:9). Kirim ulang alamat `/layar` ke operator videotron.
   6. **Situs → Konten halaman publik → Galeri**: bila bucket foto belum diatur, ikuti bagian 7, **Foto Galeri di Cloudflare R2**, dengan folder staging.
   7. **Pengaturan → Sponsor**: unggah logo sponsor (PNG, JPG, WEBP, atau SVG, paling besar 1 MB), atur urutan, dan nyalakan sakelar tampil. Bagian "Didukung oleh" di halaman publik baru muncul bila ada sponsor yang tampil.
6. **Periksa staging**: ubah pendaftaran dengan banyak atlet dan hapus satu atlet (jendela konfirmasi menyebut namanya, atlet lain utuh), dua tab Ubah pendaftaran (tab kedua ditolak saat menyimpan), tab hari di **Jadwal pertandingan**, **Unduh Buku Hasil**, **Rekap UPP**, daftar `/layar`, `/hasil/lengkap`, dan halaman depan.
7. **`mlk deploy produksi`.** Lalu di produksi: `mlk produksi spark migrate:status`, `mlk produksi spark jadwal:awal --timpa` dengan jawaban yang sama seperti di staging, `mlk produksi spark pembaruan:periksa`, dan langkah 5 di panel produksi (Galeri dengan folder produksi). Tidak perlu membersihkan tembolok Cloudflare, karena alamat aset memakai sidik isi berkas (K253).

Setelah lomba selesai saja:

- **Pengaturan → Data acara → Mode arsip**: nyalakan **Mode arsip menyala** (bawaan mati), isi ucapan terima kasih atau pakai ucapan bawaan, lihat pratinjau, lalu simpan. Bila dimatikan, web kembali seperti sebelumnya.
- **Hasil → Laporan akhir**, bagian **Halaman Ringkasan untuk umum**: nyalakan **Tampilkan halaman Ringkasan**. Selama mati (bawaan), alamat `/ringkasan` menjawab "tidak ditemukan".

### Pembaruan server Tahap 16 (K317–K328)

Pembaruan ini memasang semua tugas Tahap 16 yang sudah digabung ke `main`: kepala kapsul bergradasi, kaki putih empat kolom, dan Sponsor rata tengah; halaman **Cek Jadwal**; tombol kepala, hero, dan menu publik yang diatur dari panel; unduh jadwal publik PDF dan JPG tanpa ZIP; UPP dan ISHOMA di Istilah; jendela pesan di panel; Tahap berikutnya di dasbor yang diatur dari panel; tabel panel ringkas; pil di halaman Pengaturan; cara start untuk banyak nomor sekaligus; dan menu bawah ponsel masa lomba. Kerjakan sekali, di staging dulu, lalu di produksi.

Kapan memasang: kapan pun, sekali, setelah semua tugas Tahap 16 beres (K327). Tidak perlu menunggu malam hari. Tab panel yang dibuka sebelum deploy dan memakai penjaga versi (Ubah pendaftaran, Jadwal pertandingan) ditolak sekali saat disimpan; muat ulang halamannya, lalu ulangi.

Langkahnya:

1. **`mlk deploy staging`.** Perintah ini menjalankan `migrate --all`. Tahap 16 hanya membawa satu migrasi, dan migrasi itu hanya menambah tabel, jadi data lama tidak berubah:
   - `2026-12-09-100000_BuatTabelLangkahDasbor`: tabel `langkah_dasbor` untuk langkah kartu **Tahap berikutnya** di dasbor (F16-07, K323).

   Periksa dengan `mlk staging spark migrate:status`: migrasi ini harus punya tanggal di kolom **Migrated On**. Tabel dibuat kosong. Isi awalnya (delapan langkah lama) ditulis sendiri saat dasbor atau **Pengaturan → Tahap dasbor** pertama kali dibuka, dengan tanggal dari Agenda dan Data acara. Cadangan panel otomatis membawa tabel baru ini.

   Lalu `mlk staging spark pembaruan:periksa` sampai tidak ada `[PERLU]`. Tahap 16 tidak menambah perintah sekali jalan, folder baru, atau pengaturan `.env`.
2. **Periksa panel staging** (admin):
   1. **Dasbor**: kartu **Tahap berikutnya** berisi langkah lama. Buka **Atur langkah** (**Pengaturan → Tahap dasbor**), lalu sesuaikan judul, tanggal, atau keadaan bila panitia mau.
   2. **Situs → Konten halaman publik → Halaman depan**, pil **Tombol dan menu**: bawaannya **Otomatis** untuk semua tombol dan butir menu. Pada masa lomba (pendaftaran ditutup dan halaman Jadwal menyala) tombol kanan kepala menjadi **Cek Jadwal**, dan Cek Pendaftaran serta Bantuan pindah ke **Lainnya**. Isian lama kartu Menu Lainnya sudah dipindah ke pilihan tempat butir menu.
   3. **Pengaturan → Nomor lomba**: saringan **Cara start** "Belum diatur" lalu **Pilih semua yang tampil** menunjukkan nomor yang belum punya cara start. Isi dulu sebelum membagi heat.
   4. Simpan satu pengaturan apa saja: pesan tampil sebagai **jendela** di tengah layar dengan tombol Tutup.
3. **Periksa halaman publik staging**: kepala bening di atas dan kapsul bergradasi biru saat digulir; kaki putih empat kolom; logo Sponsor rata tengah tanpa kotak; `/cek-jadwal` (cari nama atlet, BIB, atau sekolah); di **Jadwal**, tombol **PDF** dan **JPG** (hari dengan beberapa gambar membuka menu Gambar 1, 2, … dan Semua gambar, tanpa ZIP); di ponsel, menu bawah masa lomba **Beranda, Jadwal, Hasil, Bantuan, Bagikan**.
4. **`mlk deploy produksi`.** Lalu di produksi: `mlk produksi spark migrate:status`, `mlk produksi spark pembaruan:periksa`, dan langkah 2 di panel produksi. Tidak perlu membersihkan tembolok Cloudflare, karena alamat aset memakai sidik isi berkas (K253).

### Perintah sekali jalan dari pembaruan lama

`pembaruan:periksa` menyebut sendiri perintah mana yang masih perlu. Rinciannya, untuk server yang datanya berasal dari versi lama:

| Perintah | Dari pembaruan | Gunanya |
|---|---|---|
| `spark pendaftaran:gabung` | K109 | Menggabungkan pendaftaran Lunas ganda per sekolah; meminta Anda mengetik `GABUNG` |
| `spark faq:awal` | Tahap 9 | Tanya-jawab bawaan halaman Bantuan, tanpa menimpa isian admin |
| `spark tabel-skor:impor --trilomba` | K143 | Tabel skor multi-lomba dan nomor Trilomba ke Poin multi-lomba |
| `spark halaman-depan:carousel` | Tahap 9 | Foto bawaan carousel halaman depan |
| `spark galeri:awal` | K140 | Album bawaan "Seri sebelumnya"; halaman Galeri tetap tersembunyi sampai dinyalakan |
| `spark data:sesuaikan` | K154, Tahap 11–14 | Menyamakan data bawaan lama yang belum diubah admin (KU 8, WA, media sosial, tanya-jawab Tahap 11 dan 12, tulisan "WIB" di tanya-jawab, denah venue di Unduhan, teks agenda pengambilan BIB tanpa "berstatus Lunas", kata seri menjadi heat di tanya-jawab bawaan, K231; "nomor acara" menjadi "Kode" di tanya-jawab bawaan, penanda `Bantuan.faqKode`, K240) |
| `spark jadwal:awal` | K218, Tahap 13; K271, K275, K288 | Jadwal FIKS panitia Seri 2 dengan pagi hari 4 dari jadwal dengan UPP (Kode 101–187, sesi 1–8, UPP, ISHOMA, komponen Trilomba). Menampilkan rencana lalu bertanya `y`; lewati pertanyaan dengan `--ya`. Babak yang sudah berisi hasil atau heat terkunci dilewati; dengan `--timpa` jadwalnya ikut diganti tanpa menyentuh isinya, dan babak yang berubah struktur ditanyakan satu per satu (bagian **Pembaruan jadwal FIKS**) |
| `spark pendaftaran:impor <berkas.zip>` | K157 | Memasukkan pendaftaran dari cadangan panel ke server kosong; jalankan paling akhir, setelah `data:sesuaikan`. Paket ini belum membawa sesi dan butir jadwal Tahap 13, jadi jalankan `spark jadwal:awal` lagi sesudahnya |

Semua perintah di atas aman dijalankan lagi dan tidak menimpa isian admin. Teks tanya-jawab dan pesan WA yang sudah tersimpan tidak berubah otomatis; admin menyuntingnya di **Pengaturan → Bantuan** dan **Pengaturan → Halaman depan**.

Setelah pembaruan Tahap 11 (K172–K176), admin memeriksa dan mengatur:

- **Pengaturan → Hasil → Susunan klasemen**: kelompok umur yang digabung dalam satu klasemen, misalnya KU 8 dan KU 10.
- **Pengaturan → Nomor Lomba**, bagian Pelaksanaan lomba: batas peserta minimal, status Tidak dilombakan, spesifikasi alat, dan cara pencatatan waktu.
- **Jadwal pertandingan**: sejak jadwal FIKS (K275, K288) Kode 101–187 sudah diisi `jadwal:awal --timpa` sesuai jadwal panitia. Jangan tekan **Beri kode** (dulu **Beri nomor acara**) karena semua kode diberi ulang; tekan hanya bila jadwal diisi sendiri tanpa `jadwal:awal`.
- **Hasil → Rekor**: halaman Rekor publik (`/rekor`) **bawaan mati**. Nyalakan setelah isi rekor diperiksa.
- **Pengaturan → Videotron**: sakelar tampil untuk semua alamat videotron **bawaan mati**. Setelah menyala, berikan alamat **`/layar`** situs produksi kepada operator videotron vendor (K173).
- **Pengaturan → Cadangan**: unduh cadangan lengkap sebelum dan sesudah hari lomba.

Catatan:

- `mlk deploy` tidak menyentuh `.env`, volume, dan folder cadangan; dari `docker/.env` hanya `TAG` dan `TAG_SEBELUM` yang diubah. Semuanya tidak ada di git.
- Bila `mlk deploy` menolak karena ada berkas proyek yang terubah di server, jangan menyunting berkas proyek di server; hubungi pengembang.
- Admin yang sedang masuk bisa diminta masuk lagi setelah pembaruan tertentu. Itu wajar.

## 11. Daftar periksa sebelum membuka pendaftaran

Server dan keamanan:

- [ ] `sudo mlk periksa` berakhir tanpa `[GAGAL]`; setiap `[AWAS]` sudah dibaca dan diputuskan.
- [ ] `mlk ps`: app dan db `healthy`, dan keduanya menyala lagi sendiri setelah VPS dinyalakan ulang (`sudo reboot`, lalu `mlk ps`). Kolom PORTS app hanya `127.0.0.1:<PORT_LOKAL>->8080/tcp`.
- [ ] SSH hanya dengan kunci, `PermitRootLogin no`, UFW hanya membuka SSH, dan `mlk ps` tidak menampilkan port yang dibuka ke jaringan luar (kolom PORTS tanpa `0.0.0.0`).
- [ ] `docker/.env` dan `.env`: izin berkas benar (`600` dan `644`), salinannya tersimpan aman di luar server.
- [ ] `.env`: `CI_ENVIRONMENT = production`, `app.baseURL` berawalan `https://`, `app.forceGlobalSecureRequests = true`, `cookie.secure = true`, `aplikasi.minify = true`, `turnstile.kunciRahasia` terisi. Bila salah satu dari dua yang pertama belum `true`, web menampilkan "Web belum bisa dibuka" (bagian 4, K236).
- [ ] `https://<alamat-pendaftaran>` terbuka dengan ikon gembok dari ponsel memakai data seluler.
- [ ] `http://<alamat-pendaftaran>` (tanpa s) dialihkan ke `https://`.
- [ ] `https://<alamat-pendaftaran>/halaman-tidak-ada` menampilkan halaman "tidak ditemukan" yang ramah, tanpa tulisan teknis.
- [ ] Hanya akun admin yang diperlukan yang ada, masing-masing dengan kata sandi kuat.
- [ ] Turnstile menyala di Masuk Admin, Cek Pendaftaran, dan langkah 5 pendaftaran; `turnstile.namaHost` hanya berisi alamat pendaftaran.

Isi:

- [ ] Dasbor admin tidak lagi menampilkan peringatan pengaturan yang belum lengkap.
- [ ] Halaman depan: acara, jadwal, nomor lomba, biaya, rekening pembayaran, kontak, dan unduhan (juknis) benar.
- [ ] Jadwal buka dan tutup pendaftaran benar.
- [ ] Menu **Sekolah**: sekolah bernama sama dengan sekolah lain sudah diberi nama pembeda, misalnya dengan nama desa (K97, K114). Sisanya bisa diusulkan pendaftar sendiri (K99).
- [ ] Coba satu pendaftaran dengan data karangan sampai selesai, buka halaman cek dan bukti PDF-nya, lalu hapus pendaftaran itu dari panel. **Jangan** menandainya Lunas: nomor atlet (BIB) yang sudah terpakai tidak pernah dipakai ulang.

Cadangan:

- [ ] `spark cadangan:buat` berhasil, dan berkas zip muncul di folder cadangan host.
- [ ] `/etc/cron.d/milklife-produksi` ada, dan keesokan paginya ada cadangan baru.
- [ ] Salinan R2 diatur di **Pengaturan → Cadangan**, berkas zip tampil di **Isi folder**, bucket tidak publik, dan aturan lifecycle sudah dipasang.

Selama masa pendaftaran, periksa sesekali bahwa folder cadangan berisi berkas hari ini, dan putuskan usulan nama sekolah dari pendaftar di **Sekolah** → **Usulan nama dari pendaftar**.

## Asumsi yang perlu ditinjau

1. VPS sudah menjalankan Docker dan cloudflared di host untuk aplikasi lain. MilkLife memakai tunnel itu lewat port `127.0.0.1` sendiri per lingkungan, tanpa reverse proxy, dan subnet serta port-nya dipilih supaya tidak bentrok (K182, K184).
2. Cadangan dijalankan pukul 02.00 waktu server oleh cron host, dan `cadangan:buat` langsung mengirimnya ke bucket Cloudflare R2 yang sudah dimiliki panitia, dengan pengaturan dari panel admin (K187). Container app dan db memakai zona waktu `Asia/Jakarta`.
3. `.env` dan `docker/.env` tidak ikut dalam berkas cadangan (berisi rahasia); pengembang menyimpan salinannya sendiri.
4. Image dibangun di server dari isi commit (`git archive`) oleh `mlk deploy staging`, dan produksi memakai image yang sama; tidak ada registry image terpisah (K189).
5. Kode diambil dan diperbarui dengan `git` dari repo privat lewat deploy key baca saja per server (K138, K148).
6. FrankenPHP berjalan dalam mode biasa. Worker mode, Redis, dan Memcached tidak dipakai selama web hanya satu container app (K182).
