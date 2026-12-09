# F17-26 Peringkat dan hasil babak sebelumnya di halaman heat

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia melihat peringkat dan hasil babak sebelumnya di samping tiap peserta Semi final atau Final, untuk memastikan hasil bagi otomatis sesuai (K352).

## Hasil

- [x] `SeriLintasan::hasilSebelum()` (peringkat gabungan atau tersimpan, prestasi, kode, heat asal) dari `calonSusun()` babak sebelumnya.
- [x] Halaman `admin/seri/babak/<id>` babak lanjutan: kotak abu-abu `[data-asal-sebelum]` per peserta dan catatan `[data-catatan-asal]`; babak pertama tanpa kotak; PDF, Excel, publik, dan videotron tidak berubah.

## Berkas dan uji

`SeriLintasan.php`, `Admin/SeriController::babak()`, view `admin/seri/babak.php`.

Uji: `vendor/bin/phpunit --filter testHasilApaAdanyaLaluPanitiaMenyusunFinal`.

## Selesai bila

Uji lulus; di staging, heat Final Lari 60 m menampilkan peringkat Penyisihan tiap atlet.
