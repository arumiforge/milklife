# F14-18 Pendaftaran susulan

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |
| Keputusan | K258 (pengecualian K109 dan K256 butir 2) |

## Tujuan

Panitia menambahkan atlet susulan setelah pendaftaran tutup. Admin membuat **pendaftaran susulan** per sekolah di panel; pendaftaran itu langsung Lunas, tanpa biaya (dibayar di luar sistem), punya ID dan bukti PDF sendiri walau NPSN-nya sama dengan pendaftaran lain, dan atletnya mendapat BIB baru setelah nomor terakhir KU-nya. Perlu siap sebelum pengambilan BIB 8 Desember 2026.

## Hasil

### Data

- [ ] Migrasi (tambah kolom saja, aman di produksi): penanda susulan di `pendaftaran` (misalnya `susulan` TINYINT bawaan 0, plus `dibuat_oleh` admin bila belum ada kolom serupa). Pendaftaran lama tetap 0.

### Menu dan formulir

- [ ] Menu panel **Pendaftaran susulan** di kelompok Pendaftaran (hanya peran admin; juri dan wasit ditolak seperti halaman admin lain). Halaman daftar pendaftaran susulan (ID, sekolah, NPSN, jumlah atlet, dibuat oleh, waktu) dan tombol **Buat pendaftaran susulan**.
- [ ] Formulir memakai aturan dan pustaka wizard yang ada (jangan menyalin logika): data sekolah/NPSN (boleh sama dengan sekolah yang sudah terdaftar; isian sekolah bisa diambil dari data NPSN yang ada), penanggung jawab, atlet (nama, NISN, tanggal lahir, jenis kelamin, KU), nomor lomba perorangan, dan regu estafet (inti dan cadangan).
- [ ] Pemeriksaan sama dengan wizard: umur per KU, NISN tidak dobel di seluruh data, batas atlet per nomor lomba per sekolah, aturan regu. Yang diabaikan hanya tanggal tutup pendaftaran dan pembayaran (tanpa bukti bayar).
- [ ] Simpan: ID pendaftaran dibuat seperti biasa, status langsung Lunas, nomor atlet diberikan dalam transaksi yang sama, Riwayat admin mencatat "Pendaftaran susulan dibuat oleh …" dengan nomor BIB yang diberikan.
- [ ] Ubah pendaftaran susulan memakai halaman Ubah yang ada; atlet baru di pendaftaran susulan juga mendapat nomor baru tanpa cadangan, dan status tidak kembali Menunggu karena total tetap 0.

### Biaya

- [ ] Total dan subtotal pendaftaran susulan 0 dan tidak dihitung: tidak masuk total, rekap, dasbor, analitik pendapatan, atau Excel keuangan. Bukti PDF dan rincian panel menulis "Pendaftaran susulan. Pembayaran diurus panitia di luar sistem." di tempat rincian biaya.

### Tidak digabung (pengecualian K109)

- [ ] Penggabungan NPSN sama (`StatusPembayaran`, `php spark pendaftaran:gabung`, Ubah NPSN) melewati pendaftaran susulan, ke dua arah: pendaftaran susulan tidak digabung ke pendaftaran lain, dan pendaftaran biasa yang baru Lunas tidak menarik pendaftaran susulan.

### Nomor atlet (pengecualian K256 butir 2)

- [ ] Atlet susulan selalu mendapat nomor baru setelah nomor terakhir KU-nya, dengan kunci dan aturan yang sama seperti `StatusPembayaran::beriNomorDada()` (nomor terakhir = maks dari `nomor_terakhir` awalan, `atlet`, dan `bib_cadangan`), tetapi **tidak** mengambil BIB cadangan. Tambahkan pilihan pada `beriNomorDada()` (misalnya parameter tanpa cadangan) daripada menyalin kodenya. Awalan penuh = tidak tersimpan dan pesan jelas seperti Lunas biasa.

### Tanda Susulan

- [ ] Lencana "Susulan" di daftar Pendaftaran panel (dengan saringan Susulan/Biasa), rincian pendaftaran, Excel pendaftaran dan atlet (kolom Susulan), daftar Cadangan dan pengganti bila relevan, dan bukti PDF. Halaman publik (Peserta, Cek Pendaftaran publik selain bukti, daftar start, hasil, klasemen, videotron) tidak menampilkan tanda apa pun; atlet susulan tampil seperti atlet lain.

### Uji

- [ ] Akses admin saja; validasi umur/NISN dobel/batas per nomor; pendaftaran susulan Lunas dengan total 0 dan tidak masuk rekap; NPSN sama tidak digabung ke dua arah; BIB = nomor terakhir + 1 walau ada cadangan belum dipakai, dan cadangan tetap utuh; regu estafet susulan; bukti PDF memuat keterangan susulan; publik tanpa tanda; Riwayat admin.

## Berkas dan uji

Migrasi baru, `app/Libraries/Panel/StatusPembayaran.php` (pilihan tanpa cadangan, lewati susulan saat gabung), pustaka pendaftaran/wizard yang ada untuk validasi dan simpan, controller dan view baru di panel, `app/Config/Routes.php`, `app/Libraries/Panel/MenuAdmin.php`, view daftar/rincian/Ubah pendaftaran, bukti PDF, ekspor Excel, rekap dan analitik pendapatan, `app/Libraries/Cadangan/` bila daftar kolom ekspor perlu diperbarui. Uji `--filter "Susulan|Pendaftaran|StatusPembayaran|Gabung|NomorDada|Rekap|Analitik|Bukti"` lalu seluruh suite. Panduan admin hari lomba diperbarui saat penutupan Tahap 14.
