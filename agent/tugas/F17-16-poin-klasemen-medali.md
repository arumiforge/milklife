# F17-16 Klasemen metode Medali tanpa kolom poin

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Pada metode Medali, klasemen cukup menampilkan juara I, II, dan III tanpa poin di semua tampilan (K342).

## Hasil

- [x] `MetodeKlasemen::tampilPoin()`: hanya metode Poin.
- [x] Tanpa kolom poin pada metode Medali: halaman Klasemen dan panel (`hasil/_klasemen_tw.php`), PDF, Excel, dan Laporan akhir.

## Berkas dan uji

`app/Libraries/Hasil/MetodeKlasemen.php`, `UnduhanKlasemen.php`, `app/Libraries/Panel/RingkasanSeri.php`, view `hasil/_klasemen_tw.php`, `hasil/klasemen_pdf.php`, `admin/hasil/klasemen.php`, `admin/laporan_akhir/pdf.php`.

Uji: `vendor/bin/phpunit --filter 'KlasemenSekolahTest|LaporanAkhirTest|RekapUppTest'`.

## Selesai bila

Uji lulus; di staging dengan metode Medali, Klasemen web, PDF, dan Excel tanpa kolom poin; dengan metode Poin kolomnya tetap ada.
