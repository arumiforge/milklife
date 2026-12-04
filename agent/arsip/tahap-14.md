# Arsip Tahap 14 — Penyempurnaan sebelum hari lomba Seri 2

Selesai: 4 Desember 2026

Keputusan K236–K259, dari pesan pemilik 4 Desember 2026 setelah tinjauan keamanan dan UI/UX, wawancara tiga tahap (K236–K248), permintaan Sekolah per KU dan unduh grafik (K249, K250), jadwal JPG, baris UPP dan ISHOMA, versi aset, ponsel, dan asisten AI (K251–K255), BIB cadangan (K256), pendaftaran susulan (K258), dan animasi Sobat (K259). Sembilan belas tugas dikerjakan paling banyak 3 sub-agen bersamaan; PR digabung koordinator setelah CI hijau. Sisipan: sesi agen dipadatkan pada 400 ribu token (K257, #303), uji halaman galat tidak lagi gagal acak karena nonce CSP (#307), dan perbaikan uji (#313). Penutupan memperbarui panduan admin hari lomba (revisi 10), rancangan web (revisi 53), panduan pemasangan produksi (revisi 23), `PETA-KODE`, dan `ATURAN`.

| Tugas | Status | Gelombang | PR |
|---|---|---|---|
| [F14-01 Isian wasit dirapikan, berbatas waktu, bisa dipulihkan](../tugas/F14-01-isian-wasit-rapi.md) (K237, K239) | selesai | 1 | #294 |
| [F14-02 Istilah Kode menggantikan nomor acara](../tugas/F14-02-istilah-kode.md) (K240) | selesai | 1 | #292 |
| [F14-03 Pengamanan Cek Pendaftaran, masuk admin, produksi](../tugas/F14-03-pengamanan-cek-masuk.md) (K236, K237) | selesai | 1 | #293 |
| [F14-04 PDF F4/A4, kepala dan kaki baru](../tugas/F14-04-pdf-kertas-kepala-kaki.md) (K241) | selesai | 2 | #301 |
| [F14-05 UI/UX publik, wizard, ketuk jeda, Peserta](../tugas/F14-05-uiux-publik-peserta.md) (K237, K238, K244) | selesai | 2 | #296 |
| [F14-06 Our Athletes kartu mendatar dua baris](../tugas/F14-06-our-athletes-mendatar.md) (K245) | selesai | 2 | #305 |
| [F14-12 Menu Sekolah per KU](../tugas/F14-12-sekolah-per-ku.md) (K249) | selesai | 2 | #298 |
| [F14-13 Unduh gambar PNG di setiap grafik](../tugas/F14-13-unduh-grafik-gambar.md) (K250) | selesai | 2 | #299 |
| [F14-17 BIB cadangan, Cadangan dan pengganti](../tugas/F14-17-bib-cadangan.md) (K256) | selesai | 2 | #310 |
| [F14-07 Flyer JPG jadwal, hasil, juara umum, daftar start](../tugas/F14-07-flyer-jpg.md) (K242, K251) | selesai | 3 | #315 |
| [F14-08 Ilustrasi nomor lomba per jenis kelamin dan denah](../tugas/F14-08-ilustrasi-jk-denah.md) (K243, K246) | selesai | 3 | #308 |
| [F14-14 Baris UPP dan ISHOMA](../tugas/F14-14-baris-upp-ishoma.md) (K252) | selesai | 3 | #306 |
| [F14-15 Versi aset dari isi berkas](../tugas/F14-15-versi-aset-isi.md) (K253) | selesai | 3 | #304 |
| [F14-16 Asisten AI "Sobat MilkLife"](../tugas/F14-16-asisten-sobat-milklife.md) (K255) | selesai | 3 | #314 |
| [F14-09 Tombol, kotak pesan, dan keadaan kosong seragam](../tugas/F14-09-tombol-pesan-kosong-seragam.md) (K247) | selesai | 4 | #319 |
| [F14-10 Halaman publik seragam dan judul kolom BIB](../tugas/F14-10-halaman-publik-seragam-bib.md) (K247, K248, K254) | selesai | 4 | #322 |
| [F14-11 Tab dan formulir panel admin seragam](../tugas/F14-11-tab-formulir-admin-seragam.md) (K247) | selesai | 4 | #316 |
| [F14-18 Pendaftaran susulan buatan admin](../tugas/F14-18-pendaftaran-susulan.md) (K258) | selesai | 5 | #321 |
| [F14-19 Sobat MilkLife bergerak](../tugas/F14-19-animasi-sobat.md) (K259) | selesai | 5 | #320 |
| Penutupan Tahap 14 | selesai | akhir | PR penutupan |

Catatan:

- Gambar Codex: G14-01 ilustrasi nomor lomba putra dan putri (28 berkas, K243) digabung #312, dan G14-02 maskot Sobat MilkLife (8 berkas, K255) digabung #311, keduanya 4 Desember 2026. **G14-03** animasi Sobat (5 WebP beranimasi, `desain/tugas/G14-03-animasi-sobat-milklife.md`, K259) belum dikirim; kode F14-19 otomatis memakainya begitu berkas `asisten/sobat-*-gerak.webp` ada di `public/aset/gambar/asisten/`, dan sampai itu Sobat bergerak dengan animasi CSS.
- Langkah server Tahap 14 (pemilik, sebelum 8 Desember 13.00) ada di `PROGRES.md` bagian Berikutnya dan di panduan pemasangan produksi revisi 23 bagian 10: `.env` produksi dengan `cookie.secure`, `app.forceGlobalSecureRequests`, dan `encryption.key` (tanpa dua yang pertama web produksi berhenti dengan halaman 503, K236); tiga migrasi; `data:sesuaikan` sekali untuk tanya-jawab Kode (`Bantuan.faqKode`); pengaturan Asisten AI; GD dengan FreeType dan JPEG serta zip untuk flyer.
- Tidak diperiksa agen di staging: flyer JPG di image Docker (GD FreeType dianggap ada dari `install-php-extensions gd`), panggilan API AI sungguhan (uji memakai `TiruanAi`), dan Cetak BIB cadangan dengan latar panitia.
