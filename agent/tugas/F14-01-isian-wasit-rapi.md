# F14-01 Isian wasit dirapikan, berbatas waktu, dan bisa dipulihkan

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Isian wasit lebih ringkas dan cocok dengan jenis nomor lomba, dan isian tidak hilang atau macet saat sinyal di venue lemah (K237 butir 1, K239).

## Hasil

- [ ] Kepala kartu atlet: nama lengkap dan nama sekolah di kiri, nomor BIB di kanan (beregu: nama regu dan sekolah di kiri, tanpa BIB).
- [ ] Kotak "Tiba ke-" menjadi "Kedatangan" di isian, petunjuk, pesan galat, dan uji.
- [ ] Isian "Pasal DQ" dihapus dari tampilan dan tidak lagi dibaca dari kiriman; nilai lama di basis data tetap tersimpan dan tetap tampil di tempat lain yang sudah memakainya. Petunjuk atas tidak lagi menyebut pasal.
- [ ] Prestasi (waktu, jarak tunggal, atau poin) dan Keterangan satu baris berdampingan, juga di ponsel 390 px. Untuk nomor lompat/lempar, baris percobaan tetap di atas, lalu baris prestasi terbaik dan Keterangan.
- [ ] Kotak disesuaikan jenis nomor: periksa `JenisHasil` dan aturan babak (lintasan, urutan, peringkat, kedatangan, percobaan, komponen multi-lomba, waktu tangan) dan tampilkan hanya kotak yang dipakai; contoh: lompat/lempar tanpa Kedatangan dan lintasan. Catat di Catatan pelaksana kotak apa yang tampil untuk tiap jenis.
- [ ] `admin-wasit.js`: `fetch` berbatas 20 detik (`AbortController`), habis waktu memakai pesan "Belum tersambung" yang sudah ada dan tombol kembali bisa ditekan.
- [ ] Isian yang belum tersimpan disalin ke `localStorage` (kunci per babak, heat, dan versi data) setiap berubah; saat halaman dibuka lagi tampil kotak "Ada isian yang belum tersimpan" dengan tombol Pulihkan dan Buang; dihapus setelah tersimpan. Semua akses `localStorage` di dalam try/catch.
- [ ] Uji terdampak disesuaikan; halaman dicoba di 1366 px dan 390 px untuk nomor waktu, jarak, poin, dan multi-lomba.

## Berkas dan uji

`app/Views/admin/wasit/babak.php`, `public/aset/js/admin-wasit.js`, pustaka isian wasit di `app/Libraries/Hasil/` (`IsianWasit` dan sejenisnya), `app/Controllers/Admin/WasitController.php`, uji `--filter Wasit`. Jangan menyentuh berkas PDF (F14-04) atau istilah Kode (F14-02).

## Selesai bila

Uji terdampak lulus dan tangkapan layar ponsel dan desktop dilampirkan di PR.

## Catatan

Pesan pemilik 4 Desember 2026: "cek lagi kesesuaian isian di lembar wasit dengan kondisi nomor lomba, ubah tiba ke menjadi kedatangan, pasal dq hilangkan saja, waktu dan keterangan jadikan 1 baris, nomor bib pindahkan ke kanan, jadi sebelah kiri nama lengkap dan nama sekolah".
