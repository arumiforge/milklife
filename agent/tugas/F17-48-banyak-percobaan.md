# F17-48 Banyak percobaan bawaan 4, Trilomba 3, sampai 10

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Nomor berpercobaan tidak lagi bergantung pada angka 3 tetap: bawaan 4 untuk nomor lompat dan lempar, 3 untuk komponen Trilomba, bisa diatur 1–10 (K376).

## Hasil

- [x] `Percobaan`: bawaan menurut nomor (`jumlahUntuk($nomor)`: jarak individu 4, komponen Trilomba jarak 3), `MAKSIMAL` 10; semua pemakai (`HasilLomba`, `PindaiLembar`, `admin/juri/pdf.php`, `GantiCaraStart`, Buku Hasil, Excel, isian wasit) memakai nilai itu, tidak ada `?? 3` tersisa.
- [x] Pengaturan > Nomor lomba: teks bantuan dan placeholder sesuai bawaan baru; tindakan massal 1–10.
- [x] Migrasi sekali: komponen Trilomba jarak dengan `jumlah_percobaan` = 2 menjadi 3.
- [x] `php spark data:awal` mengikuti bawaan baru.

## Berkas dan uji

`app/Libraries/Hasil/Percobaan.php`, `HasilLomba.php`, `PindaiLembar.php`, `GantiCaraStart.php`, `app/Models/NomorLombaModel.php`, `app/Views/admin/pengaturan/nomor_lomba/formulir.php`, `index.php`, `app/Views/admin/juri/pdf.php`, `app/Commands/DataAwal.php`, migrasi baru `2026-12-10-150000_UbahPercobaanTrilomba`.

Uji: `vendor/bin/phpunit --filter 'Percobaan|NomorLombaAturanTest|GantiCaraStartTest|DataAwalTest|LembarJuri'`.

## Selesai bila

Uji lulus; Lempar Cakram tanpa isian memakai 4 kotak percobaan di Isian wasit, komponen Trilomba 3.

## Catatan

Keputusan K376. Dikerjakan sebelum F17-49 (berkas yang sama).
