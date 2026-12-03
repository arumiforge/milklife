# F13-10 Halaman publik: tanpa tombol Jeda, tanpa tanggal tutup, menu bawah dengan Bagikan

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 3 Desember 2026 |

## Tujuan

Halaman publik lebih ringkas menjelang hari lomba, dan pengunjung bisa membagikan halaman apa pun ke WhatsApp, Instagram, dan aplikasi lain, juga lewat kode QR (K230).

## Hasil

- [x] **Our Athletes** (`beranda/_tokoh.php`, `gelembung-atlet.js`): teks "Sebagian atlet yang ikut, dipilih acak" dan tombol Jeda/Putar lagi di atas gelembung dihapus; judul, keterangan, angka ringkas, dan tautan Peserta tetap. Pergantian berhenti selama ditunjuk, difokus, atau disentuh (dan 5 detik sesudah jari diangkat), diam bila kurangi gerak.
- [x] **Teks berjalan** (`tata_letak/_teks_berjalan.php`, `teks-berjalan.js`): tombol Berikutnya dan Jeda dihapus. Berhenti selama ditunjuk, difokus, atau disentuh; bila kurangi gerak, semua butir tampil bersusun tanpa bergerak.
- [x] **Pendaftaran ditutup tanpa tanggal** (`beranda/_kepala.php`): pita fakta "Ditutup" tanpa "sejak <tanggal>", kotak pembuka tanpa "Ditutup <tanggal>.", kalimat pembaca layar "Pendaftaran sudah ditutup.".
- [x] **Tombol "Saya mengerti" tanpa garis tambahan**: garis oranye itu cincin fokus saat jendela dibuka. Skrip jendela memfokus tanpa cincin (`focus({ focusVisible: false })`) dan cincin di tombol jendela keputusan, pengumuman, petunjuk iPhone, Bagikan, dan banner aplikasi hanya tampil saat memakai papan ketik (blok F13-10 `masukan.css`). Latar padat di bawah kuas (K226) tetap.
- [x] **Menu bawah ponsel** (`MenuPublik::bawah()`, `_menu_bawah_publik.php`): Beranda, Cek, tombol tengah (Daftar/Hasil), Jadwal (mati: Unduhan), Bagikan. Bantuan tetap di bilah atas dan laci.
- [x] **Bagikan** (`tata_letak/_bagikan_publik.php`, `bagikan.js`, `Libraries/Bagikan`, `BagikanController`, GET `bagikan/qr?alamat=/<jalur>`): panel berisi Bagikan lewat aplikasi (`navigator.share`, bila ada), WhatsApp, Facebook, X, Telegram, Salin tautan ("Tautan disalin"), kode QR halaman dan Unduh kode QR (PNG), catatan Instagram. Tombol di menu bawah ponsel dan bilah atas layar lebar. Alamat dan kode QR selalu alamat publik tanpa kueri atau kode; titik akhir QR menolak alamat luar, `//`, skema, `..`, kueri, dan jalur pribadi (admin, bukti, notifikasi), dibatasi 60 permintaan per menit per IP, tembolok sehari.
- [x] **Uji**: `BagikanTest` baru; `KatalogTampilanTest`, `TataLetakHalamanTest`, `TeksBerjalanTest`, `HalamanDepanAtletAplikasiTest`, `HalamanDepanKepalaTest`, `HalamanSetelahTutupTest` disesuaikan.
- [x] **Coba di peramban**: halaman depan, Jadwal, Hasil, Peserta, Cek Pendaftaran, Bantuan di 390 px dan 1366 px (menu bawah, panel Bagikan, kode QR terbaca, salin tautan, kurangi gerak), tanpa geser mendatar dan tanpa galat CSP.

## Berkas dan uji

`app/Views/beranda/_tokoh.php`, `_kepala.php`, `app/Views/tata_letak/_teks_berjalan.php`, `_menu_bawah_publik.php`, `_bagikan_publik.php`, `publik_tw.php`, `app/Libraries/MenuPublik.php`, `Bagikan.php`, `app/Controllers/BagikanController.php`, `app/Config/Routes.php`, `public/aset/js/gelembung-atlet.js`, `teks-berjalan.js`, `jendela-keputusan.js`, `jendela-pengumuman.js`, `bagikan.js`, `public/aset/tailwind/masukan.css`. Uji: `--filter 'Bagikan|Katalog|TataLetak|TeksBerjalan|HalamanDepan|HalamanSetelahTutup|Pengumuman|Notifikasi'`.

## Selesai bila

Uji terdampak lulus; halaman publik dicoba di 1366 px dan 390 px.

## Catatan

Pesan pemilik 3 Desember 2026 (K230). Panel Bagikan selalu dibuka lebih dulu, supaya kode QR selalu terlihat; Bagikan lewat aplikasi ada di dalam panel. Server tidak perlu perintah data.
