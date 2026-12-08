# F16-06 Jendela pesan untuk simpan dan tindakan penting di panel admin

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 4, setelah F16-08 dan F16-09 digabung (banyak pengendali yang sama); dipasang paling awal malam 10 Desember (K317) |
| Keputusan | K322, K317; K247, F13-14 |

## Tujuan

Setelah menyimpan atau melakukan tindakan penting, admin melihat jelas apa yang berubah di satu jendela, bukan kotak kecil di atas halaman yang mudah terlewat.

## Latar

`tata_letak/_pesan_tw.php` (dipasang `admin_tw.php`) menampilkan `pesan_sukses`, `pesan_galat`, `pesan_peringatan` sebagai kotak di atas `<main>` yang ditutup manual. 166 `pesan_sukses` di `app/Controllers/Admin` (terbanyak: Pengaturan/Galeri, JadwalPertandingan, TeksBerjalan, TabelSkor, GaleriFoto, Hasil, Seri, Faq, Pendaftaran, DaftarUlang, Sponsor, BuktiBayar). Komponen `komponen/modal.php` dan `konfirmasi.js` sudah ada.

## Hasil

- [ ] Komponen jendela pesan (`<dialog>` atau `komponen/modal.php`) dipasang di `admin_tw.php`: judul (misalnya "Pengaturan pendaftaran disimpan"), ikon keadaan, isi, **daftar yang berubah** (misalnya "Batas atlet per sekolah: 20 → 25", "3 heat dikunci", "12 baris jadwal diperbarui"), tombol Tutup; fokus pindah ke jendela, Esc dan ketuk latar menutup, fokus kembali ke isi halaman. Tanpa JavaScript tampil sebagai kotak di atas seperti sekarang.
- [ ] Penolong pengendali (misalnya `pesan_jendela(string $judul, list<string> $rincian, string $jenis = 'sukses')` di helper atau `BasePanelController`) dan penolong membandingkan nilai lama dan baru pengaturan menjadi rincian berlabel manusiawi (tanpa nama kunci teknis, K265).
- [ ] Dipakai untuk: semua simpan di Pengaturan, impor (jadwal Excel, cadangan, sekolah, data awal), tindakan massal (beri BIB, bagi dan kunci heat, terbitkan hasil, kirim notifikasi), hapus, dan semua `pesan_galat` yang bukan galat isian per kolom.
- [ ] Tetap pesan singkat: tindakan berulang hari lomba (Ikut/Tidak ikut, daftar ulang dan pindai, isi hasil per baris, naik/turun urutan, sakelar tampil satu baris). Pesan sukses singkat **hilang sendiri** setelah sekitar 5 detik (berhenti saat ditunjuk atau difokus; kurangi gerak tetap hilang tanpa animasi); peringatan dan galat tidak hilang sendiri.
- [ ] Daftar pengendali yang diubah dan yang sengaja dibiarkan ditulis di isi PR.

## Berkas dan uji

`app/Views/tata_letak/{admin_tw,_pesan_tw}.php`, komponen jendela baru, JS baru (misalnya `public/aset/js/pesan-admin.js`), helper atau pengendali dasar, pengendali `app/Controllers/Admin/**` yang memakai pesan penting. Uji: uji baru `JendelaPesanAdminTest`, lalu `vendor/bin/phpunit --filter "Pengaturan|Jadwal|Seri|Hasil|Pendaftaran|DaftarUlang|Cadangan"`; uji yang memeriksa teks `pesan_sukses` disesuaikan. `npm run bangun`.

## Selesai bila

Uji lulus; tangkapan layar jendela setelah simpan Pengaturan > Pendaftaran (dengan rincian berubah), setelah impor jadwal, dan pesan singkat Ikut di Daftar ulang.
