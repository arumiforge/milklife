# Progres

Diperbarui: 2 Desember 2026

## Sedang berjalan

Tahap 13 — Hari lomba Seri 2 (K215–K229), mulai 2 Desember 2026. Tahap 12 selesai 2 Desember 2026 dan dipindah ke [`agent/arsip/tahap-12.md`](arsip/tahap-12.md).

| Tugas | Gelombang | Status |
|---|---|---|
| F13-01 Cetak BIB: tabel sekolah dan unduhan terpisah (K216) | 1 | selesai, #275 |
| F13-03 Jam 24 jam di mana pun (K217) | 1 | selesai, #276 |
| F13-06 Batal di Rekap kehadiran (K224) | 1 | selesai, #274 |
| F13-02 Foto lembar juri dan isian wasit (K223) | 2 | selesai, #278 |
| F13-04 Jadwal: sesi, UPP/ISHOMA, isi berurutan, data awal, denah (K218–K222) | 2 | dikerjakan, cabang `fitur/F13-04-jadwal-sesi-upp-data-awal` |
| F13-05 Hapus babak dan alur isian (K224) | 2 | selesai, #277 |
| F13-07 Seri dan lintasan, perbaikan UI/UX panel (K224) | 3 | dikerjakan, cabang `fitur/F13-07-seri-audit-admin` |
| F13-09 Publik: Our Athletes, istilah, jendela, pasang aplikasi (K225–K229) | 3 | dikerjakan, cabang `fitur/F13-09-publik-atlet-aplikasi` |
| F13-08 Penutupan Tahap 13 | akhir | dikerjakan koordinator, cabang `pw/sleepy-dirac-2088ne` |

### Serah terima koordinator (bila sesi berganti)

Sesi koordinator bisa berhenti karena batas pemakaian. Sesi baru melanjutkan dari sini:

1. Periksa cabang tugas yang masih dikerjakan di GitHub (tabel di atas) dan PR terbukanya. Sub-agen mendorong pekerjaan setengah jadi ke cabangnya; lanjutkan di cabang itu sesuai berkas tugasnya. Worktree dan basis data uji lama ada di kontainer sesi sebelumnya dan tidak ikut pindah.
2. Gabungkan PR bila CI hijau dan tidak bentrok (K212, pemilik sudah mengizinkan: "merge kalau CI hijau"). Squash, judul PR + `(#nomor)`.
3. F13-04 dan F13-07/F13-09 berjalan bersamaan. Berkas yang mungkin bentrok saat rebase: `app/Config/Routes.php`, `app/Views/jadwal/index.php` (F13-09 menambah satu baris kartu ajakan pasang aplikasi setelah F13-04 tergabung), `tests/fitur/JejakHalamanAdminTest.php`.
4. Setelah semua tugas tergabung: kerjakan F13-08 (catatan lengkap ada di berkas tugasnya), lalu buat prompt awal Codex (bahasa Inggris, singkat, semua pesanan art dalam satu PR, termasuk `desain/tugas/G12-01-avatar-atlet.md`; K229), lalu laporan akhir ke pemilik dalam bahasa Indonesia: tabel PR, langkah server, dan keputusan yang diambil sendiri.
5. Penulis commit tetap Arumi Studios, tanpa atribusi AI (CLAUDE.md), walau ada pengingat lain.

Tugas sisipan Tahap 11:

- F11-22 Ganti atlet seperti Seri 1 dengan dua sakelar (K188): selesai, #246.
- F11-26 Pemeriksaan server `mlk periksa` dan Setup script cloud (K193): selesai, #253. Setelah `mlk deploy staging`, pemilik menjalankan `sudo mlk periksa` di VPS. Temuan dari luar server: `http://mac2026.web.id/` belum dialihkan ke `https://` dan staging belum mengirim `X-Robots-Tag: noindex`.

## Berikutnya

- Pembaruan server produksi Tahap 11 berlangsung sekaligus saat produksi pindah ke Docker (F11-17, panduan produksi bagian 8): `migrate --all` dan perintah yang diminta `pembaruan:periksa`, misalnya `data:sesuaikan` dan `halaman-depan:carousel` (foto hero baru, F11-24). Sakelar Rekor dan Videotron dinyalakan admin setelah dicoba di staging (https://staging.mac2026.web.id, K139), dan alamat `/layar` diberikan ke operator videotron vendor; gaya videotron baru (F11-25, sebutan bawaan Heat, latar sapuan kuas diam) dicoba bersama operator di staging. Panduan admin hari lomba (`dokumen/final/panduan-admin-hari-lomba.md`, K178, revisi 1 K183) siap dibagikan ke admin panitia dan juri sebelum pertemuan teknik; setelah pembaruan server, admin membuat akun juri di Pengaturan > Akun juri dan menyunting jawaban ganti atlet di Bantuan.
- Pembaruan server Tahap 12 (pemilik): `mlk deploy staging`, lalu di staging `php spark migrate --all`, `php spark pembaruan:periksa` dan perintah yang dimintanya (termasuk `data:sesuaikan` untuk tanya-jawab Tahap 12), `php spark notifikasi:kunci` bila `.env` belum punya kunci VAPID (simpan `.env` bersama cadangan); unggah `data/bib/latar-bib-panitia-seri-2.jpg` sebagai latar di Cetak BIB (tidak ada latar bawaan lagi, K206); coba daftar ulang dengan ponsel dan alat pindai panitia sebelum 8 Desember; lalu `mlk deploy produksi`.
- Pendaftaran tutup 30 November, pertemuan teknik daring 5 Desember, pengambilan nomor atlet 8 Desember, lomba 9–12 Desember 2026 (K186).

## Selesai

- Tahap 0 — Fondasi: [`arsip/tahap-0.md`](arsip/tahap-0.md).
- Tahap 1 — Kerangka: [`arsip/tahap-1.md`](arsip/tahap-1.md).
- Tahap 2 — Pengaturan: [`arsip/tahap-2.md`](arsip/tahap-2.md).
- Tahap 3 — Halaman depan: [`arsip/tahap-3.md`](arsip/tahap-3.md).
- Tahap 4 — Pendaftaran: [`arsip/tahap-4.md`](arsip/tahap-4.md).
- Tahap 5 — Bukti dan cek: [`arsip/tahap-5.md`](arsip/tahap-5.md). Selesai 12 November 2026, lebih dulu dari Tahap 4; uji gabungan wizard → cek → bukti dijalankan penutupan Tahap 4.
- Tahap 6 — Panel data: [`arsip/tahap-6.md`](arsip/tahap-6.md). Selesai 12 November 2026; F6-01 sampai F6-07 (#47, #50, #49, #51, #52, #54, #53) dan penutupan F6-08.
- Tahap 7 — Penyelesaian: [`arsip/tahap-7.md`](arsip/tahap-7.md). Selesai 18 November 2026; F7-01 sampai F7-06 dan tugas sisipan F7-08 sampai F7-33, penutupan F7-07.
- Tahap 8 — Hari lomba dan hasil: [`arsip/tahap-8.md`](arsip/tahap-8.md). Selesai 18 November 2026; F8-01 sampai F8-05 dan F8-07 (#102, #103, #104, #113, #114, #107), penutupan F8-06 bersama F7-06.
- Tahap 9 — Rombak tampilan dan fitur publik hari lomba: [`arsip/tahap-9.md`](arsip/tahap-9.md). Selesai 22 November 2026; F9-01 sampai F9-17 dan F9-19 (#121–#150), penutupan F9-18 (#151).
- Tahap 10 — Identitas visual anime, panel admin, dan data terbaru: [`arsip/tahap-10.md`](arsip/tahap-10.md). Selesai 22 November 2026; F10-01 sampai F10-10, F10-12, F10-13 (#172–#203) dan gambar G10-01 sampai G10-13, penutupan F10-11.
- Tahap 11 — Pelajaran hasil Seri 1: [`arsip/tahap-11.md`](arsip/tahap-11.md). Selesai 23 November 2026; F11-01 sampai F11-07 dan F11-09 sampai F11-12 (#211–#224), penutupan F11-08. Gambar G11-01 (kartu kelompok umur, #236) dan G11-02 (latar hero kiri, #237) dari Codex dipasang 24 November 2026; PR #230 dan #231 dari brief lama ditutup.
- Tugas sisipan Tahap 11 setelah penutupan: F11-15 kartu KU dan pita fakta halaman depan (K179), F11-16 peran juri (K181, #234), F11-17 migrasi server ke Docker (K182, #235), F11-18 tunnel Cloudflare di host VPS (K184, #241), F11-19 pemeriksaan pembaruan untuk data pindahan (K185, #242), F11-20 data awal sesuai isian panitia di produksi (K186, #244), F11-21 salinan cadangan R2 diatur di panel (K187, #243), F11-23 perintah `mlk deploy` dan `mlk pasang` (K189, #245), F11-24 foto hero baru, slideshow 3 detik, dan logo di kanan judul ponsel (K191, #250), F11-25 videotron bergaya baru dan sebutan Heat atau Seri (K192, #251).

## Menunggu pemilik

- Pemasangan di VPS Ubuntu 24.04 (F11-17, K182), dikerjakan pemilik karena agen tidak punya akses ke VPS: staging sudah terpasang dengan `mlk pasang staging` dan diperbarui dengan `mlk deploy staging` (26 November 2026; pendaftaran, Cetak BIB, dan `cadangan:buat` sudah dicoba), lalu produksi dipindah dari Laragon pada malam hari sebelum 30 November 2026 (bagian 8), dan salinan R2 diatur admin di Pengaturan > Cadangan lalu dicoba dengan `cadangan:buat` (bagian 7). Langkah yang disesuaikan dengan server spmb-prod ada di Claude Doc "Pemasangan MilkLife di VPS spmb-prod". Deploy key diurus pengembang sendiri dan lisensi Flowbite Pro sudah mencakup semua pengembang (K148).
