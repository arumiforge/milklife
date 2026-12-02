# F13-02 Foto lembar juri dan halaman isian wasit

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Juri tetap memakai kertas; panel menyimpan foto lembarnya per heat. Hasil resmi diisi dari lembar wasit di halaman yang ringkas oleh admin atau akun wasit (K223).

## Hasil

- [ ] Tabel baru `foto_lembar_juri` (babak, seri/heat, berkas, pengunggah, waktu; migrasi `2026-12-03-000100_BuatTabelFotoLembarJuri`). Berkas di `writable/` (tidak publik), dilayani pengendali dengan pemeriksaan peran; JPG/PNG/WEBP/HEIC-dikonversi bila bisa, batas ukuran jelas, foto ponsel diperkecil.
- [ ] Akun juri: daftar heat, cetak lembar juri, **unggah/ganti/hapus foto per heat (boleh beberapa)**; isian hasil di ponsel untuk juri **dihapus dari tampilan dan ditolak di server** (rute simpan juri lama mengembalikan pesan jelas).
- [ ] Peran baru `wasit` (`AdminModel::peranSah()`, `AdminFilter`, `SesiAdmin`, menu sendiri): hanya halaman isian wasit, foto lembar juri, Akun, Keluar. Dibuat admin di Pengaturan (halaman Akun juri menjadi "Akun juri dan wasit" dengan pilihan peran) dan `admin:buat --peran wasit`.
- [ ] Halaman isian wasit `admin/wasit` (daftar babak per hari/sesi, saringan) dan `admin/wasit/babak/(:num)`: per heat dalam blok yang bisa dibuka-tutup, tombol **Buka semua** / **Tutup semua**; tiap atlet kartu ringkas berisi BIB, nama, sekolah, lintasan, peringkat, urutan tiba, prestasi/waktu, keterangan (DNS/DNF/DQ/NM/r + pasal); **3 atlet per baris di desktop (lg), 1 per baris di ponsel**; foto lembar juri heat itu bisa dibuka di samping/di atas (lightbox sederhana tanpa pustaka baru). Simpan per heat bertransaksi lewat `HasilLomba::simpanHasil()` (versi baris, aturan K197) dengan pesan yang menyebut baris salah.
- [ ] Admin juga bisa membuka halaman isian wasit dan foto lembar juri dari menu Hari lomba.
- [ ] Riwayat admin mencatat unggah/hapus foto dan simpan isian wasit.

## Berkas dan uji

`app/Controllers/Admin/JuriController.php`, baru `app/Controllers/Admin/WasitController.php`, `app/Views/admin/juri/*`, baru `app/Views/admin/wasit/*`, JS baru `public/aset/js/admin-wasit.js` (dan `admin-juri.js` bila ada), `app/Models/AdminModel.php`, `app/Libraries/SesiAdmin.php`, `app/Filters/AdminFilter.php`, `app/Libraries/Panel/MenuAdmin.php`, `app/Controllers/Admin/Pengaturan/AkunJuriController.php` + view, `app/Commands/BuatAdmin.php`, rute grup `juri`/`wasit`/`pengaturan/akun-juri`. **Jangan ubah** `app/Libraries/Hasil/HasilLomba.php` dan `app/Views/admin/hasil/*` (F13-05); bila perlu, tulis usulannya di laporan. Uji: `--filter 'LembarJuri|PeranJuri|Wasit|FotoLembarJuri|AkunJuri'`.

## Selesai bila

Uji terdampak lulus; akun juri, wasit, dan admin dicoba di peramban 1366 px dan 390 px; unggah foto dari ponsel dicoba.

## Catatan

Gelombang 2, setelah F13-03 (isian jam) tergabung. K140 butir 7d, K181, K197, K223.
