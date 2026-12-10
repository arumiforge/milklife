# Arsip Tahap 14 — Penyempurnaan sebelum hari lomba Seri 2

Selesai: 4 Desember 2026

Keputusan K236–K259, dari pesan pemilik 4 Desember 2026 setelah tinjauan keamanan dan UI/UX, wawancara tiga tahap (K236–K248), permintaan Sekolah per KU dan unduh grafik (K249, K250), jadwal JPG, baris UPP dan ISHOMA, versi aset, ponsel, dan asisten AI (K251–K255), BIB cadangan (K256), pendaftaran susulan (K258), dan animasi Sobat (K259). Sembilan belas tugas dikerjakan paling banyak 3 sub-agen bersamaan; PR digabung koordinator setelah CI hijau. Sisipan: sesi agen dipadatkan pada 400 ribu token (K257, #303), uji halaman galat tidak lagi gagal acak karena nonce CSP (#307), dan perbaikan uji (#313). Penutupan memperbarui panduan admin hari lomba (revisi 10), rancangan web (revisi 53), panduan pemasangan produksi (revisi 23), `PETA-KODE`, dan `ATURAN`.

| Tugas | Status | Gelombang | PR |
|---|---|---|---|
| F14-01 Isian wasit dirapikan, berbatas waktu, bisa dipulihkan (K237, K239) | selesai | 1 | #294 |
| F14-02 Istilah Kode menggantikan nomor acara (K240) | selesai | 1 | #292 |
| F14-03 Pengamanan Cek Pendaftaran, masuk admin, produksi (K236, K237) | selesai | 1 | #293 |
| F14-04 PDF F4/A4, kepala dan kaki baru (K241) | selesai | 2 | #301 |
| F14-05 UI/UX publik, wizard, ketuk jeda, Peserta (K237, K238, K244) | selesai | 2 | #296 |
| F14-06 Our Athletes kartu mendatar dua baris (K245) | selesai | 2 | #305 |
| F14-12 Menu Sekolah per KU (K249) | selesai | 2 | #298 |
| F14-13 Unduh gambar PNG di setiap grafik (K250) | selesai | 2 | #299 |
| F14-17 BIB cadangan, Cadangan dan pengganti (K256) | selesai | 2 | #310 |
| F14-07 Flyer JPG jadwal, hasil, juara umum, daftar start (K242, K251) | selesai | 3 | #315 |
| F14-08 Ilustrasi nomor lomba per jenis kelamin dan denah (K243, K246) | selesai | 3 | #308 |
| F14-14 Baris UPP dan ISHOMA (K252) | selesai | 3 | #306 |
| F14-15 Versi aset dari isi berkas (K253) | selesai | 3 | #304 |
| F14-16 Asisten AI "Sobat MilkLife" (K255) | selesai | 3 | #314 |
| F14-09 Tombol, kotak pesan, dan keadaan kosong seragam (K247) | selesai | 4 | #319 |
| F14-10 Halaman publik seragam dan judul kolom BIB (K247, K248, K254) | selesai | 4 | #322 |
| F14-11 Tab dan formulir panel admin seragam (K247) | selesai | 4 | #316 |
| F14-18 Pendaftaran susulan buatan admin (K258) | selesai | 5 | #321 |
| F14-19 Sobat MilkLife bergerak (K259) | selesai | 5 | #320 |
| Penutupan Tahap 14 | selesai | akhir | PR penutupan |

Catatan:

- Gambar Codex: G14-01 ilustrasi nomor lomba putra dan putri (28 berkas, K243) digabung #312, dan G14-02 maskot Sobat MilkLife (8 berkas, K255) digabung #311, keduanya 4 Desember 2026. G14-03 animasi Sobat (5 WebP beranimasi alfa, K259, catatan `desain/catatan/G14-03.md`) digabung #324 pada 4 Desember 2026; kode F14-19 langsung memakainya, dan pengguna yang memilih kurangi gerak tetap melihat gambar diam.
- Langkah server Tahap 14 (pemilik, sebelum 8 Desember 13.00) ada di `PROGRES.md` bagian Berikutnya dan di panduan pemasangan produksi revisi 23 bagian 10: `.env` produksi dengan `cookie.secure`, `app.forceGlobalSecureRequests`, dan `encryption.key` (tanpa dua yang pertama web produksi berhenti dengan halaman 503, K236); tiga migrasi; `data:sesuaikan` sekali untuk tanya-jawab Kode (`Bantuan.faqKode`); pengaturan Asisten AI; GD dengan FreeType dan JPEG serta zip untuk flyer.
- Tidak diperiksa agen di staging: flyer JPG di image Docker (GD FreeType dianggap ada dari `install-php-extensions gd`), panggilan API AI sungguhan (uji memakai `TiruanAi`), dan Cetak BIB cadangan dengan latar panitia.
