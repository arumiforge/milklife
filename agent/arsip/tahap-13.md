# Arsip Tahap 13 — Hari lomba Seri 2

Selesai: 3 Desember 2026

Keputusan K215–K229. Delapan tugas dikerjakan paling banyak 3 sub-agen paralel per gelombang (K212, K215); PR digabung koordinator setelah CI hijau. Sisipan: keputusan, berkas tugas, gambar jadwal panitia, dan denah venue di `sumber/` (#273); revisi panduan admin hari lomba (revisi 6), rancangan web (revisi 51), dan panduan pemasangan produksi (revisi 20) di PR penutupan.

| Tugas | Status | Gelombang | PR |
|---|---|---|---|
| [F13-01 Cetak BIB: tabel sekolah dan unduhan terpisah](../tugas/F13-01-cetak-bib-tabel-unduhan.md) (K216) | selesai | 1 | #275 |
| [F13-03 Jam 24 jam di mana pun](../tugas/F13-03-jam-24-jam.md) (K217) | selesai | 1 | #276 |
| [F13-06 Batal di Rekap kehadiran](../tugas/F13-06-batal-rekap-kehadiran.md) (K224) | selesai | 1 | #274 |
| [F13-02 Foto lembar juri dan isian wasit](../tugas/F13-02-foto-juri-isian-wasit.md) (K223) | selesai | 2 | #278 |
| [F13-04 Jadwal: sesi, UPP/ISHOMA, isi berurutan, data awal, denah](../tugas/F13-04-jadwal-sesi-upp-data-awal.md) (K218–K222) | selesai | 2 | #279 |
| [F13-05 Hapus babak dan alur isian](../tugas/F13-05-hapus-babak-alur-isian.md) (K224) | selesai | 2 | #277 |
| [F13-07 Seri dan lintasan, perbaikan UI/UX panel](../tugas/F13-07-seri-rapikan-panel.md) (K224) | selesai | 3 | #280 |
| [F13-09 Publik: Our Athletes, istilah, jendela, pasang aplikasi](../tugas/F13-09-publik-atlet-istilah-aplikasi.md) (K225–K229) | selesai | 3 | #281 |
| [F13-08 Penutupan Tahap 13](../tugas/F13-08-penutupan-tahap-13.md) | selesai | akhir | PR penutupan |
| [F13-10 Halaman publik: tanpa tombol Jeda, tanpa tanggal tutup, menu bawah dengan Bagikan](../tugas/F13-10-publik-menu-bagikan.md) (K230) | selesai | sisipan 1 | #283 |
| [F13-11 Istilah Heat di semua tempat dan videotron dirapikan](../tugas/F13-11-istilah-heat-videotron.md) (K231, K234) | selesai | sisipan 1 | #285 |
| [F13-13 Menu Analitik](../tugas/F13-13-analitik.md) (K233) | selesai | sisipan 1 | #287 |
| [F13-14 Jendela keputusan panitia diatur admin](../tugas/F13-14-jendela-diatur-admin.md) (K235) | selesai | sisipan 2 | #286 |
| [F13-12 Panel admin: daftar 3 kolom bernomor, halaman dipoles, nama menu, pil seragam](../tugas/F13-12-panel-rapikan-daftar.md) (K232) | selesai | sisipan 2 | #288 |
| [F13-15 Penutupan lanjutan Tahap 13](../tugas/F13-15-penutupan-lanjutan.md) | selesai | akhir | PR penutupan lanjutan |

Catatan:

- Sesi koordinator berganti sekali karena batas pemakaian (3 Desember 2026). Sub-agen F13-07 dan F13-09 di sesi lama berhenti; pekerjaan setengah jadi di cabangnya dilanjutkan sub-agen baru dari GitHub.
- Calon tugas lanjutan: `PaketPendaftaran` (paket pindah server dan `pendaftaran:impor`) belum membawa tabel `sesi_lomba` dan `butir_jadwal`; setelah impor paket, `jadwal:awal` dijalankan lagi. Server Docker belum punya Imagick dengan HEIC, jadi foto HEIC dari iPhone ditolak dengan pesan cara menggantinya ke JPG.
- Gambar G12-01 (avatar per KU dan putra/putri) belum dikirim Codex; avatar memakai lingkaran berinisial sampai gambarnya ada.
- Tugas sisipan F13-10 sampai F13-14 dari pesan pemilik 3 Desember 2026 (K230–K235; keputusan dan berkas tugas di #284). F13-12 menunggu F13-11 karena halamannya sama. Hanya F13-11 yang perlu langkah server: `data:sesuaikan` sekali untuk kata heat di tanya-jawab bawaan (`Bantuan/FaqHeat`).
