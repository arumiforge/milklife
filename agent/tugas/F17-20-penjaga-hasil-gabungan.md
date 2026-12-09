# F17-20 Kotak Hasil gabungan hanya di Trilomba utuh

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Admin tidak keliru memilih komponen di halaman nomor komponen. Pemilik bertanya apakah cara pengisian di halaman "Trilomba - Lompat Jauh putra" sudah benar; kotak Hasil gabungan tampil di sana dan menawarkan Trilomba putra sebagai komponen (melengkapi K330).

## Hasil

- [x] `GabunganNomor::bisaGabungan()`: hanya nomor multi-lomba lebih dari satu komponen (Trilomba utuh); nomor satu komponen tanpa kotak Hasil gabungan dan simpan komponennya ditolak.
- [x] `GabunganNomor::calon()`: calon komponen hanya nomor satu komponen; komponen yang sudah tersimpan tetap tampil.

## Berkas dan uji

`app/Libraries/Hasil/GabunganNomor.php`.

Uji: `vendor/bin/phpunit --filter 'GabunganNomorTest|PanelGabunganTest'`.

## Selesai bila

Uji lulus; di staging, halaman Trilomba - Lompat Jauh putra tidak punya kotak Hasil gabungan, dan Trilomba putra menawarkan tepat tiga komponennya.
