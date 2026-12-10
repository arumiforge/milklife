# F17-38 Kolom angka dan nomor di tabel publik selebar isinya

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Di tabel web publik, kolom yang isinya pendek (nomor lomba, peringkat, BIB, YR, prestasi, medali) tidak lagi mengambil sisa lebar halaman; sisa lebar masuk ke kolom yang isinya panjang atau ke kolom terakhir (K364).

## Hasil

- [x] Jadwal pertandingan: kolom Nomor selebar `w-64` (muat "Trilomba (Lompat Jauh)" dengan gambar); sisa lebar masuk ke kolom Hasil di ujung kanan. Lebar paling kecil tabel 67rem, 76rem bila kolom Daftar heat tampil.
- [x] Cek Jadwal: kolom Nomor lomba `w-64`; sisa lebar masuk ke kolom tautan, tombolnya kini rata kiri tepat setelah Status. Lebar paling kecil 66rem.
- [x] Lembar hasil resmi di web (hasil nomor, Hasil Lengkap): kolom Rank, BIB, YR, prestasi, poin, percobaan, CR, dan Q/q selebar isinya tanpa turun baris; Nama atlet dan Sekolah (kelas `lentur` di view Buku Hasil) mengambil sisa lebar dan tetap turun baris bila panjang. PDF tidak berubah (kelas `lentur` hanya dipakai `masukan.css`).
- [x] Hasil tampilan biasa: kolom Peringkat, BIB, dan Prestasi `w-px`.
- [x] Klasemen web: kolom Peringkat, Jumlah, dan Poin `w-px`; I, II, III `w-14`.
- [x] Cek Pendaftaran: kolom No `w-px`.
- [x] Diperiksa tanpa perubahan: Peserta, Daftar heat, Rekor, daftar videotron `/layar`.

## Berkas dan uji

View `jadwal/index.php`, `cek_jadwal/_atlet.php`, `cek_pendaftaran/_kartu.php`, `hasil/_tabel_tw.php`, `hasil/_klasemen_tw.php`, `hasil/buku_hasil_pdf.php`, `hasil/buku_hasil_pdf/_tabel.php`, `_tabel_trilomba.php`, `_medali.php`; `public/aset/tailwind/masukan.css` (blok F15-16 lembar resmi).

Uji: semua uji yang menyentuh Jadwal, Cek Jadwal, Cek Pendaftaran, hasil, klasemen, dan Buku Hasil (`vendor/bin/phpunit --filter '/(CekJadwal|JadwalPertandingan|HasilPublik|BukuHasil|HasilLengkap|…)/'`).

## Selesai bila

Uji lulus; di layar 1440 px kolom Nomor di Jadwal 256 px (sebelumnya 414 px) dan kolom Rank di lembar hasil 50 px (sebelumnya 98 px).

## Catatan

Permintaan pemilik 9 Desember 2026: "di publik, kolom nomor terlalu lebar, maksud saya kolom hanya butuh lebar sedikit, buat sedikit saja lebarnya. coba cek juga di halaman lain".
