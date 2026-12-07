# F15-14 Isian untuk laporan: angin dan ketinggian Lompat Tinggi

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 4, sejajar dengan F15-18; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Keputusan | K274 butir 3, K278, K294 |

## Tujuan

Data yang dibutuhkan Buku Hasil (F15-15) bisa diisi: angin per heat dan per lompatan, dan ketinggian O/X/P Lompat Tinggi. Sampul, logo, teks kaki, dan penanda tangan pindah ke Pengaturan > Buku di F15-18 (K294), supaya dua tugas sejajar gelombang 4 tidak menyentuh halaman pengaturan yang sama.

## Hasil

- [ ] Migrasi: angin per heat (`babak` per heat, misalnya kolom JSON `angin_seri`) dan per percobaan lompat (di rincian percobaan yang ada, `Percobaan`); nilai seperti `-0.7`, `+1.2`, atau `NWI`.
- [ ] Isian wasit: kotak angin per heat untuk nomor lari bercara start Heat dan lintasan, dan per percobaan untuk Lompat Jauh; tidak wajib.
- [ ] Lompat Tinggi: isian ketinggian per babak (daftar tinggi naik) dan per atlet per tinggi O, X, XO, XXO, XXX, P; prestasi tetap diisi juri (K197, K146), sistem hanya menyimpan dan menampilkan.
- [ ] Data baru ikut paket pindah server dan cadangan.

## Berkas dan uji

Migrasi baru, `app/Libraries/Hasil/{IsianWasit,Percobaan,HasilLomba}.php`, `app/Views/admin/wasit/babak.php`, `app/Views/admin/hasil/babak.php`, `app/Libraries/Panel/PaketPendaftaran.php`. Uji: `vendor/bin/phpunit --filter "IsianWasit|Percobaan|PaketPendaftaran|Cadangan"`.

## Selesai bila

Uji lulus; wasit bisa mengisi angin dan O/X/P.
