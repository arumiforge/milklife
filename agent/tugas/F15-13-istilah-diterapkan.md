# F15-13 Istilah diterapkan di semua keluaran

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 7 (terakhir); sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-12; sebaiknya setelah F15-09 sampai F15-11 (kolom cara start) |
| Keputusan | K273, K278 |

## Tujuan

Istilah yang diatur di Pengaturan > Istilah benar-benar tampil di web publik, panel, videotron, flyer (label web), serta PDF dan Excel (label laporan).

## Hasil

- [ ] Inventaris dulu: `grep` teks tetap untuk setiap kunci istilah (misalnya `'BIB'`, `Heat`, `Lint.`, `Sekolah`, `Putra`, `Penyisihan`, `DNS`, `Juara umum`) di `app/Views`, `app/Libraries`, dan JavaScript; catat di PR mana yang diganti dan mana yang sengaja tidak (teks bebas, tanya-jawab, pengumuman, panduan, nama acara "Seri 2", alamat `admin/seri`).
- [ ] Ganti teks tetap dengan `Istilah::web()` atau `Istilah::laporan()`; bila terlalu banyak untuk satu PR, pecah per kelompok keluaran (publik dan videotron; panel; PDF dan Excel) dan catat sisanya sebagai tugas lanjutan di PROGRES.
- [ ] Kode status (DNS, DNF, DQ, NM, Q, q, CR) diganti di tampilan saja; nilai tersimpan tidak berubah.
- [ ] Uji yang mencari teks tetap memakai nilai dari `Istilah`, bukan teks harfiah.

## Berkas dan uji

Banyak view dan pustaka; daftar pasti dari inventaris. Uji: suite penuh di CI; lokal `--filter` untuk kelompok yang disentuh.

## Selesai bila

Dengan paket Internasional, halaman hasil publik, daftar heat, `/layar`, PDF hasil, dan Excel hasil memakai COMP, TEAM, RANK, dan seterusnya; dengan paket Indonesia tampilannya sama dengan sebelum tugas ini.
