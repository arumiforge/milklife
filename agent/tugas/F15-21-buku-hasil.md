# F15-21 Buku Hasil

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 5, sejajar dengan F15-15; pengecualian K260 butir 1 (K278) |
| Bergantung | F15-18 (bingkai Buku Acara), F15-09 sampai F15-11 (Cara start) |
| Keputusan | K285, K277, K283, K284, K278 |

## Tujuan

Setelah hasil ada, panitia mengunduh **Buku Hasil** yang bentuknya sama dengan Buku Acara, tetapi kolom prestasi dan peringkat sudah terisi.

## Hasil

- [ ] Memakai bingkai Buku Acara dari F15-18 (pustaka, kepala, kaki "n dari N", Courier New (K290), A4 atau F4 lewat `KertasPdf`); bingkai dipakai bersama, tidak disalin.
- [ ] Judul bagian "HASIL PERLOMBAAN"; halaman jadwal sama dengan Buku Acara (UPP dan ISHOMA, kolom Hal., urut jam K284).
- [ ] Per acara, urut hari, jam, lalu kode: kepala sama dengan Buku Acara ("Acara 102  Tolak Peluru Putra · KU 12", "Final · 07:00 WIB"). Isi menurut Cara start (K272):
  - Heat dan lintasan: tabel per heat (Lint., BIB, Nama atlet, Sekolah, Waktu, Peringkat heat, Q/q), lalu "Peringkat gabungan" bila lebih dari satu heat.
  - Start bersama: satu daftar urut peringkat.
  - Lapangan: urut peringkat dengan prestasi terbaik; Lompat Tinggi dengan tinggi terakhir yang lolos.
  - Beregu: kotak per sekolah dan regu dengan prestasi dan peringkat, anggota di dalamnya.
  - Trilomba: tiap komponen dengan poin, lalu rekap total.
  - Kode DNS, DNF, DQ, dan NM di kolom prestasi; juara 1–3 tebal.
- [ ] Hanya hasil yang **sudah terbit**. Acara yang hasilnya belum terbit tetap punya halaman berkepala dengan "Hasil belum ada.", supaya nomor Hal. tidak bergeser antara unduhan.
- [ ] Unduh semua hari atau satu hari. Panel Hasil lomba punya tombol **Unduh Buku Hasil** (admin), di samping **Unduh Buku Acara** dari F15-18.
- [ ] Label kolom dari `Istilah::laporan()` bila F15-12 sudah ada.

## Berkas dan uji

Pustaka bingkai dari F15-18 (misalnya `App\Libraries\HariLomba\BukuResmi`), pustaka baru `BukuHasil`, view di folder buku F15-18, `app/Libraries/Hasil/HasilLomba.php` (dibaca), controller panel, `app/Config/Routes.php`. Uji: `vendor/bin/phpunit --filter "BukuHasil|BukuResmi|HasilLomba"`: hanya hasil terbit, acara tanpa hasil berisi "Hasil belum ada.", kolom Hal. benar, setiap Cara start dan nomor beregu tampil.

## Selesai bila

Uji lulus; Buku Hasil dari data uji dibuka, lalu tangkapan halaman jadwal, satu acara heat (dengan gabungan), satu start bersama, satu lapangan, satu beregu, dan satu acara tanpa hasil dilampirkan di PR.

## Catatan

Hasil Lengkap bergaya POPDA (F15-15) tetap laporan terpisah. Bila waktu tidak cukup sebelum lomba, Buku Hasil boleh menyusul setelah lomba karena dipakai setelah hasil terbit.
