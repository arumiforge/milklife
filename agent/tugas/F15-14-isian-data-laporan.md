# F15-14 Isian untuk laporan: angin, ketinggian Lompat Tinggi, dan pengaturan laporan

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 4, sejajar dengan F15-18; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Keputusan | K274 butir 3 dan 4, K278 |

## Tujuan

Data yang dibutuhkan laporan Hasil Lengkap bisa diisi: angin per heat dan per lompatan, ketinggian O/X/P Lompat Tinggi, penanda tangan, dan sampul.

## Hasil

- [ ] Migrasi: angin per heat (`babak` per heat, misalnya kolom JSON `angin_seri`) dan per percobaan lompat (di rincian percobaan yang ada, `Percobaan`); nilai seperti `-0.7`, `+1.2`, atau `NWI`.
- [ ] Isian wasit: kotak angin per heat untuk nomor lari bercara start Heat dan lintasan, dan per percobaan untuk Lompat Jauh; tidak wajib.
- [ ] Lompat Tinggi: isian ketinggian per babak (daftar tinggi naik) dan per atlet per tinggi O, X, XO, XXO, XXX, P; prestasi tetap diisi juri (K197, K146), sistem hanya menyimpan dan menampilkan.
- [ ] Pengaturan > Hasil (atau bagian Laporan): kota penandatanganan, sampai dua penanda tangan (jabatan dan nama, misalnya Technical Delegate I dan II), gambar sampul unggahan (JPG/PNG, satu halaman penuh), dan teks kaki halaman (bawaan nama acara).
- [ ] Data baru ikut paket pindah server dan cadangan.

## Berkas dan uji

Migrasi baru, `app/Libraries/Hasil/{IsianWasit,Percobaan,HasilLomba}.php`, `app/Views/admin/wasit/babak.php`, `app/Views/admin/hasil/babak.php`, `app/Views/admin/pengaturan/hasil.php`, `app/Libraries/Panel/PaketPendaftaran.php`. Uji: `vendor/bin/phpunit --filter "IsianWasit|Percobaan|Pengaturan|PaketPendaftaran|Cadangan"`.

## Selesai bila

Uji lulus; wasit bisa mengisi angin dan O/X/P, admin mengisi penanda tangan dan sampul.
