# F16-02 Tombol kepala, tombol hero, dan menu publik diatur dari panel

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 2, setelah F16-01 dan F16-03 digabung; sejajar dengan F16-05 dan F16-07 |
| Keputusan | K319, K317; K310, K199, K230, K154, F15-30, F15-40 |

## Tujuan

Pada hari lomba pengunjung langsung melihat tombol **Cek Jadwal**, dan panitia bisa mengganti tombol serta isi menu publik sendiri tanpa menunggu perubahan kode.

## Latar

Label dan tujuan tombol tertanam di kode: `MenuPublik::tombol()` (Cek Pendaftaran selalu, Daftar saat buka), `MenuPublik::utama()` (Beranda, Jadwal, Hasil, Peserta, Bantuan), `MenuPublik::lainnya()` / `bilahAtas()` (centang `HalamanDepan.bilah_atas_<kunci>`), `MenuPublik::bawah()` (butir Cek), dan `IsiHalamanDepan::tombol()` / `tombolKedua()` (hero: Cek Pendaftaran saat ditutup). Halaman Cek Jadwal dibuat F16-03 di `/cek-jadwal`.

## Hasil

- [ ] **Satu sumber aturan** (misalnya `App\Libraries\TombolMenuPublik`, murni dan diuji unit): keadaan `buka`, `masa_lomba` (pendaftaran ditutup dan sakelar `HalamanDepan.tampil_jadwal` menyala), `ditutup` (Jadwal mati), `arsip` (F15-03). Mengembalikan tombol kanan kepala, tombol hero utama dan kedua, tempat tiap butir menu (`utama`, `lainnya`, `sembunyi`), dan butir Cek menu bawah ponsel.
- [ ] **Otomatis** (bawaan, K319 butir 2): buka = Cek Pendaftaran + Daftar, hero Daftar sekarang + Cek Pendaftaran; masa lomba = **Cek Jadwal**, hero Cek Jadwal (tombol kuas) + Lihat hasil lomba (bila hasil di atas) atau Lihat jadwal lomba; **Cek Pendaftaran dan Bantuan di Lainnya**; butir Cek di menu bawah menjadi Cek Jadwal (ikon kalender-cari); ditutup tanpa Jadwal = seperti sekarang; arsip = seperti sekarang.
- [ ] **Pengaturan > Halaman depan, bagian "Tombol dan menu"** (menjadi pil sendiri di F16-09): pilihan tombol kanan kepala, tombol hero utama, tombol hero kedua (Otomatis, Daftar, Cek Pendaftaran, Cek Jadwal, Jadwal, Hasil, Klasemen, Galeri, Tahap berikutnya, Tanpa tombol; butir yang halamannya mati diberi keterangan dan tidak tampil di publik), label pengganti opsional (kosong = label bawaan), dan tabel butir menu (Jadwal, Hasil, Peserta, Bantuan, Cek Pendaftaran, Cek Jadwal, Unduhan, Galeri, Ringkasan, Tanya panitia, Bagikan, notifikasi, Pasang aplikasi) dengan pilihan Otomatis / Menu utama / Lainnya / Sembunyi. Ringkasan "Yang tampil sekarang" menunjukkan hasil pilihan untuk keadaan saat ini.
- [ ] Bagian lama **Menu Lainnya** (centang `bilah_atas_<kunci>`) diganti tabel butir menu; nilai lama dibaca sekali sebagai pilihan awal (centang mati = Sembunyi) tanpa migrasi, lalu kunci lama tidak dipakai lagi.
- [ ] `MenuPublik::utama()`, `lainnya()`, `bilahAtas()` (laci ponsel), `tombol()`, `bawah()` dan `IsiHalamanDepan::tombol()` memakai sumber aturan itu. Menu utama paling banyak sekitar 5 butir; selebihnya otomatis ke Lainnya.
- [ ] Hari lomba 9 Desember dengan Jadwal menyala dan tanpa isian admin: kepala menampilkan Cek Jadwal, Lainnya berisi Cek Pendaftaran dan Bantuan, hero Cek Jadwal.
- [ ] Teks baru dengan skill `bahasa-indonesia-plain`.

## Berkas dan uji

`app/Libraries/MenuPublik.php`, `app/Libraries/IsiHalamanDepan.php` (`tombol()`, `tombolKedua()`), pustaka aturan baru, `app/Controllers/Admin/Pengaturan/HalamanDepanController.php`, `app/Views/admin/pengaturan/halaman_depan.php` (bagian baru, ganti bagian Menu Lainnya), `app/Views/tata_letak/_menu_bawah_publik.php` dan `_laci_publik.php` bila perlu, `app/Views/beranda/_kepala.php` hanya bila bentuk data tombol berubah, rute POST bila perlu. Jangan mengubah kaki di `publik_tw.php` (F16-01). Uji: unit aturan baru, `vendor/bin/phpunit --filter "MenuPublik|IsiHalamanDepan|PengaturanHalamanDepan|TataLetakHalaman|ModeArsip|Beranda"`, `npm run bangun`.

## Selesai bila

Uji lulus untuk keempat keadaan dan untuk pilihan admin yang menimpa; tangkapan layar PR: kepala, hero, Lainnya, dan menu bawah ponsel pada masa lomba; bagian pengaturan baru.
