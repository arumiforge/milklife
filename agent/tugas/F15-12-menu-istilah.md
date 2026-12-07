# F15-12 Menu Istilah: daftar, label, dan paket

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 3, sejajar dengan F15-17; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Keputusan | K273, K278 |

## Tujuan

Admin bisa melihat dan mengganti istilah sistem (misalnya BIB menjadi COMP, Sekolah menjadi TEAM) di satu menu, dengan label terpisah untuk web dan laporan resmi.

## Hasil

- [ ] Pustaka `App\Libraries\Istilah` (nama boleh lain): daftar kunci istilah tetap di kode, masing-masing berisi bawaan Indonesia, bawaan Internasional, batas panjang, dan tempat pemakaian; `Istilah::web('bib')` dan `Istilah::laporan('bib')` membaca isian tersimpan atau bawaan; disimpan di pengaturan (`setting()`), di-cache per permintaan.
- [ ] Daftar awal (K273 butir 4): BIB; Heat; Lintasan; Urutan tampil; Kelompok start bersama; Sekolah; Kelompok umur dan singkatan KU; Putra; Putri; Mix; Penyisihan; Semi final; Final; Peringkat; Prestasi waktu, jarak, poin; Tahun lahir (YR); DNS; DNF; DQ; NM; Q; q; CR; Juara umum; Perolehan medali; Emas; Perak; Perunggu; Hasil gabungan menurut waktu; kalimat aturan lolos (dengan tempat angka n dan m); Angin; Technical Delegate.
- [ ] Pengaturan > Istilah: tabel berkelompok (Atlet dan sekolah, Babak dan heat, Kolom hasil, Kode, Juara, Laporan) dengan kolom Istilah, Label web, Label laporan, Dipakai di, dan Kembalikan bawaan per baris; tombol **Pakai paket Indonesia** dan **Pakai paket Internasional** dengan konfirmasi; label boleh apa saja termasuk "Seri" (K273 butir 3), tidak boleh kosong, dibatasi panjang.
- [ ] Riwayat admin mencatat perubahan; istilah ikut cadangan pengaturan.
- [ ] Belum mengganti teks di halaman lain; itu F15-13 (gelombang 7). Untuk membuktikan, cukup satu tempat contoh (misalnya judul kolom BIB di daftar peserta panel).

## Berkas dan uji

Pustaka baru, controller dan view baru di `app/Controllers/Admin/Pengaturan/` dan `app/Views/admin/pengaturan/`, `_navigasi.php`, `app/Config/Routes.php`, cadangan pengaturan. Uji: `vendor/bin/phpunit --filter "Istilah|Pengaturan|Cadangan"`.

## Selesai bila

Uji lulus; admin mengganti label web BIB menjadi COMP dan label laporan menjadi COMP, paket Internasional mengisi semua label, dan Kembalikan bawaan bekerja.
