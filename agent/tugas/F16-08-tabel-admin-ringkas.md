# F16-08 Tabel panel ringkas: lebar kolom, tombol, bilah saringan, dan halaman

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 3, setelah F16-11 digabung (berkas `nomor_lomba/index.php`); sejajar dengan F16-05 dan F16-09; dipasang paling awal malam 10 Desember (K317) |
| Keputusan | K324, K317; K247, F10-04, F12-08, F15-38 |

## Tujuan

Tabel di panel admin muat lebih banyak baris di satu layar, tombolnya tidak memakan ruang, dan saringan tidak turun ke baris baru selama ruang masih cukup.

## Latar

Satu mesin tabel `public/aset/js/tabel-admin.js` (DataTables 2): `GAYA_TW.layout` sekitar baris 211–218, kotak cari `w-full sm:w-64` (sekitar baris 226), saringan kolom `buatSaringanKolom` (sekitar baris 853), tabel klien berhalaman hanya di atas 10 baris (sekitar baris 902). Pengaturan > Nomor lomba `data-tabel-klien data-panjang="100"` (`admin/pengaturan/nomor_lomba/index.php` sekitar baris 147). Formulir saringan per halaman memakai kisi dengan tombol di baris `col-span-full` sendiri (`atlet/index.php`, `pendaftaran/index.php`, `sekolah/index.php`, `hari_lomba/daftar_ulang_rekap.php`). Daftar ulang (`hari_lomba/daftar_ulang.php`) memakai `ul` dengan tombol Ikut/Tidak ikut `min-h-12 w-full sm:w-auto`. Rekap kehadiran: kepala tanpa lebar, tombol Batal dari `daftar-ulang-rekap.js` (`KELAS_TOMBOL`, `min-h-11`).

## Hasil

- [ ] **Ukuran tombol ringkas** di `komponen('tombol')` (misalnya `ukuran => 'ringkas'`: sekitar 36 px di `lg` dengan pointer halus, 44 px di layar sentuh kecil) dipakai untuk tombol di dalam sel tabel dan baris daftar panel.
- [ ] Kolom pendek (BIB, kode, nomor, status, tanggal, tombol) selebar isinya (`w-px whitespace-nowrap` atau kelas setara); kolom nama/sekolah mengambil sisa.
- [ ] **Daftar ulang**: baris atlet lebih rapat; Ikut/Tidak ikut ringkas berdampingan di layar lebar, tetap besar di ponsel; daftar sekolah sama. **Rekap kehadiran**: lebar kolom dan tombol Batal ringkas.
- [ ] **Bilah atas tabel** satu baris selama muat: per halaman dan saringan kolom di kiri, cari di kanan (`ms-auto`, lebar tetap sekitar 14–16 rem, penuh hanya di bawah `sm`). Formulir saringan server: tombol Terapkan dan Atur ulang di sel terakhir kisi saringan, bukan baris sendiri.
- [ ] **Halaman**: tabel klien bawaan 25 baris dan berhalaman di atas 25 baris; Nomor lomba memakai bawaan itu. Daftar panel tanpa halaman yang bisa lebih dari 25 baris (Galeri foto, Teks berjalan, Juri dan wasit, Seri per nomor, Daftar peserta hari lomba bila tabel) diberi halaman lewat mesin yang sama; tabel ber-`colspan` yang tidak bisa dibuat berhalaman dicatat di PR.
- [ ] Periksa tabel panel lain (Pendaftaran, Atlet, Sekolah, Rekap, BIB, Hasil, Jadwal pertandingan, Riwayat) dengan aturan yang sama dan rapikan yang jelas; daftar halaman yang diubah ditulis di PR.

## Berkas dan uji

`public/aset/js/tabel-admin.js`, `public/aset/js/daftar-ulang-rekap.js`, `app/Views/komponen/tombol.php` dan `App\Libraries\KelasTombol` (ukuran baru), `app/Views/admin/hari_lomba/{daftar_ulang,daftar_ulang_rekap}.php`, `app/Views/admin/pengaturan/nomor_lomba/index.php`, formulir saringan di `admin/{atlet,pendaftaran,sekolah}/index.php` dan tabel panel lain. Jangan mengubah view Pengaturan yang dipecah pil di F16-09 (`halaman_depan`, `pengumuman`, `cadangan`, `buku`, `pendaftaran`, `asisten`). Uji: `vendor/bin/phpunit --filter "TabelAdmin|DaftarUlang|NomorLomba|Atlet|Pendaftaran|Sekolah|KelasTombol"`, `npm run bangun`.

## Selesai bila

Uji lulus; tangkapan layar sebelum dan sesudah di 1440 dan 1024 untuk Daftar ulang, Rekap kehadiran, Nomor lomba (berhalaman 25), dan Atlet (bilah saringan satu baris).
