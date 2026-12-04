# F14-01 Isian wasit dirapikan, berbatas waktu, dan bisa dipulihkan

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Isian wasit lebih ringkas dan cocok dengan jenis nomor lomba, dan isian tidak hilang atau macet saat sinyal di venue lemah (K237 butir 1, K239).

## Hasil

- [x] Kepala kartu atlet: nama lengkap dan nama sekolah di kiri, nomor BIB di kanan (beregu: nama regu dan sekolah di kiri, tanpa BIB).
- [x] Kotak "Tiba ke-" menjadi "Kedatangan" di isian, petunjuk, pesan galat, dan uji.
- [x] Isian "Pasal DQ" dihapus dari tampilan dan tidak lagi dibaca dari kiriman; nilai lama di basis data tetap tersimpan dan tetap tampil di tempat lain yang sudah memakainya. Petunjuk atas tidak lagi menyebut pasal.
- [x] Prestasi (waktu, jarak tunggal, atau poin) dan Keterangan satu baris berdampingan, juga di ponsel 390 px. Untuk nomor lompat/lempar, baris percobaan tetap di atas, lalu baris prestasi terbaik dan Keterangan.
- [x] Kotak disesuaikan jenis nomor: periksa `JenisHasil` dan aturan babak (lintasan, urutan, peringkat, kedatangan, percobaan, komponen multi-lomba, waktu tangan) dan tampilkan hanya kotak yang dipakai; contoh: lompat/lempar tanpa Kedatangan dan lintasan. Catat di Catatan pelaksana kotak apa yang tampil untuk tiap jenis.
- [x] `admin-wasit.js`: `fetch` berbatas 20 detik (`AbortController`), habis waktu memakai pesan "Belum tersambung" yang sudah ada dan tombol kembali bisa ditekan.
- [x] Isian yang belum tersimpan disalin ke `localStorage` (kunci per babak, heat, dan versi data) setiap berubah; saat halaman dibuka lagi tampil kotak "Ada isian yang belum tersimpan" dengan tombol Pulihkan dan Buang; dihapus setelah tersimpan. Semua akses `localStorage` di dalam try/catch.
- [x] Uji terdampak disesuaikan; halaman dicoba di 1366 px dan 390 px untuk nomor waktu, jarak, poin, dan multi-lomba.

## Berkas dan uji

`app/Views/admin/wasit/babak.php`, `public/aset/js/admin-wasit.js`, pustaka isian wasit di `app/Libraries/Hasil/` (`IsianWasit` dan sejenisnya), `app/Controllers/Admin/WasitController.php`, uji `--filter Wasit`. Jangan menyentuh berkas PDF (F14-04) atau istilah Kode (F14-02).

## Selesai bila

Uji terdampak lulus dan tangkapan layar ponsel dan desktop dilampirkan di PR.

## Catatan

Pesan pemilik 4 Desember 2026: "cek lagi kesesuaian isian di lembar wasit dengan kondisi nomor lomba, ubah tiba ke menjadi kedatangan, pasal dq hilangkan saja, waktu dan keterangan jadikan 1 baris, nomor bib pindahkan ke kanan, jadi sebelah kiri nama lengkap dan nama sekolah".

Catatan pelaksana (4 Desember 2026):

- Kotak per jenis nomor (`IsianWasit::kotakLapangan()`, dipakai view dan saringan kiriman):
  - waktu (lari, jalan cepat, estafet; juga waktu tangan): baris 1 Lintasan, Peringkat, Kedatangan; baris 2 Waktu (detik) dan Keterangan. Waktu tangan hanya beda petunjuk dan contoh isian (12,4).
  - jarak (lompat/lempar): baris Percobaan (meter) dengan tombol X, lalu satu baris Peringkat, Terbaik (m) (tampilan, bukan isian), dan Keterangan. Baris lama yang prestasinya diisi tanpa percobaan memakai kotak Prestasi (m) di tempat Terbaik. Tanpa Lintasan/Urutan dan Kedatangan.
  - poin: satu baris Peringkat, Poin, dan Keterangan.
  - multi-lomba: kotak komponen (2 per baris) dengan poin tiap komponen, lalu satu baris Peringkat, Total (tampilan), dan Keterangan.
- Kotak yang tidak tampil tidak dibaca dari kiriman wasit, jadi lintasan (urutan tampil) dan kedatangan nomor jarak, poin, dan multi tetap seperti tersimpan; urutan tampil tetap diatur di Heat dan lintasan atau halaman hasil. Pasal DQ juga tidak dibaca: `HasilLomba::simpanHasil()` tanpa kunci `pasal` mempertahankan pasal tersimpan selama keterangan tetap DQ, dan mengosongkannya bila keterangan diganti (pasal hanya untuk DQ, seperti sebelumnya). Pasal tetap diisi admin di halaman hasil babak dan tetap tampil di hasil publik, PDF, Excel, dan ringkasan.
- Pesan galat kedatangan di isian wasit memakai sebutan "Kedatangan" (`IsianWasit::SEBUTAN` mengganti "Urutan tiba" dari `HasilLomba::uraiAngkaLapangan()`); halaman hasil admin tetap "Urutan tiba".
- Kepala kartu: nomor urut, nama lengkap (regu: "Regu A" dari kunci baris) dan sekolah di kiri, BIB di kanan. Lencana lintasan/urutan di kepala kartu dibuang; nomor waktu tetap punya kotak Lintasan, nomor lain urut menurut urutan tampil.
- Kiriman berhenti setelah 20 detik (`BATAS_KIRIM`, `AbortController`; peramban tanpa `AbortController` tetap berhenti menunggu), lalu pesan "Belum tersambung ke server…" dan tombol Simpan aktif lagi.
- Salinan isian di `localStorage`: kunci `milklife-wasit:<id babak>:<heat>:<sidik>`, sidik = djb2 basis 36 dari `id.versi` semua kartu heat itu; isi `{waktu, isian: {id kotak: nilai}}` hanya untuk kartu yang berubah. Ditulis tiap isian berubah, dihapus setelah tersimpan (ubahan yang tersisa disalin ulang dengan kunci versi baru). Saat halaman dibuka: salinan heat yang sama dengan versi lain dan salinan lebih dari 7 hari dibuang; salinan yang sama dengan isian di layar dihapus tanpa ditanya; selain itu kotak "Ada isian yang belum tersimpan" (Pulihkan, Buang) tampil dan heat-nya terbuka.
- Dicoba di Chromium 1366 px dan 390 px untuk nomor waktu, jarak, poin, dan multi-lomba: tanpa gulir samping, label tidak terpotong, pulihkan dan buang, habis waktu 20 detik, simpan tanpa `localStorage`.
- Panduan admin hari lomba (bagian Wasit: mengisi hasil dan tabel Kode hasil) masih menyebut "Tiba ke-" dan "Pasal DQ"; belum diubah di tugas ini.
