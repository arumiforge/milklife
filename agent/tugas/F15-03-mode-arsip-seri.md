# F15-03 Mode arsip Seri 2

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 4 Desember 2026 |
| Mulai dikerjakan | 13 Desember 2026 (K260 butir 1) |
| Keputusan | K260 butir 4 |

## Tujuan

Setelah lomba, admin menyalakan mode arsip supaya web menjadi arsip Seri 2: tidak ada lagi ajakan mendaftar atau daftar ulang, dan halaman depan menonjolkan hasil, klasemen, galeri, ringkasan, dan ucapan terima kasih.

## Hasil

- [ ] Pengaturan > Acara (atau tempat sakelar serupa): sakelar **Mode arsip** bawaan mati, dengan isian teks ucapan terima kasih (Markdown sederhana) dan pratinjau. Perubahan tercatat di Riwayat admin. Tidak ada penyalaan otomatis.
- [ ] Saat menyala: wizard pendaftaran dan daftar ulang tertutup dengan pesan jelas; Cek pendaftaran dan bukti PDF tetap bisa dibuka. Pakai `BukaTutupPendaftaran` yang ada, jangan membuat jalur kedua.
- [ ] Halaman depan mode arsip: hero dengan ucapan terima kasih, kartu juara umum per jenjang, tautan besar ke Hasil, Klasemen, Galeri, dan Ringkasan (bila sakelarnya menyala), dan bagian jadwal, biaya, dan tahap pendaftaran disembunyikan. Pita, banner pasang aplikasi, notifikasi, dan Sobat mengikuti: Sobat tetap ada, jawabannya mengikuti konten yang tampil.
- [ ] `TahapBerikutnya` dan pengumuman tidak lagi mengajak mendaftar. Videotron `/layar` tidak berubah.
- [ ] Mematikan sakelar mengembalikan web persis seperti sebelumnya.

## Berkas dan uji

`app/Libraries/IsiHalamanDepan.php`, `app/Libraries/BukaTutupPendaftaran.php`, `app/Libraries/TahapBerikutnya.php`, `app/Libraries/MenuPublik.php`, view `beranda/`, Pengaturan acara. Uji `--filter "Beranda|Arsip|Pendaftaran|DaftarUlang|Cek|Bukti|TahapBerikutnya"`: wizard dan daftar ulang tertutup, cek dan bukti tetap terbuka, halaman depan berubah dan kembali saat dimatikan.
