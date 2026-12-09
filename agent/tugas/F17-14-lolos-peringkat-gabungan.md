# F17-14 Tambah babak dari peringkat teratas memakai peringkat gabungan

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Pemeriksaan logika tambah babak setelah K336: isian peserta **Peringkat teratas dari babak lain** harus memakai peringkat gabungan semua heat, sama dengan Susun babak berikut.

## Hasil

- [x] `HasilLomba::tambahBabak()` mode `lolos`: bila babak asal dibagi beberapa heat atau kelompok, peringkat dihitung dari prestasi (`PeringkatGabungan::hitung()`), juga untuk hasil yang diisi sebelum K336 dengan peringkat per heat. Babak satu heat tetap memakai peringkat isian wasit.
- [x] Bantuan formulir: peringkat sama di batas ikut, babak beberapa heat memakai peringkat gabungan.
- [x] Diperiksa tanpa perubahan: Susun babak berikut (`SeriLintasan::calonSusun()`) dan pembagian unggulan babak lanjutan sudah urut gabungan sejak F17-07.

## Berkas dan uji

`app/Libraries/Hasil/HasilLomba.php`, `app/Views/admin/hasil/nomor.php`.

Uji: `vendor/bin/phpunit --filter 'BantuUrutPeringkatTest|HasilLombaTest'`.

## Selesai bila

Uji lulus.

## Catatan

- Mengikuti K336; tanpa keputusan baru.
