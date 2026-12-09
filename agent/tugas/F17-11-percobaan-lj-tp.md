# F17-11 Percobaan Lompat Jauh dan Tolak Peluru, kotak percobaan Trilomba

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Lompat Jauh dan Tolak Peluru individu memakai 4 percobaan, komponen Trilomba 2, dan nomor komponen Trilomba jarak diisi per percobaan (K338).

## Hasil

- [x] `Percobaan::komponenJarak()` dan `dipakai()`: nomor multi-lomba berisi satu komponen jarak memakai percobaan; `Peringkat::jenisKeterangan()` menawarkan NM dan r.
- [x] Simpan hasil: percobaan sah terjauh menjadi prestasi komponen, poin dari tabel skor, semua X = NM; isian satu kotak lama tetap diterima.
- [x] Isian wasit dan isian hasil admin menampilkan kotak percobaan; lembar juri satu kolom per percobaan dengan kolom Terbaik berisi jarak.
- [x] Pengaturan > Nomor lomba: banyak percobaan untuk komponen Trilomba jarak (`NomorLombaModel::pakaiPercobaan()`), dan isian **Banyak percobaan** di tindakan massal cara start (nomor tanpa percobaan dilewati dan dihitung).
- [x] `php spark data:awal`: Lompat Jauh dan Tolak Peluru individu 4 percobaan.

## Berkas dan uji

`app/Libraries/Hasil/Percobaan.php`, `Peringkat.php`, `HasilLomba.php`, `LembarJuri.php`, `GantiCaraStart.php`, `app/Models/NomorLombaModel.php`, `app/Controllers/Admin/Pengaturan/NomorLombaController.php`, `app/Commands/DataAwal.php`, view `admin/wasit/babak.php`, `admin/hasil/babak.php`, `admin/juri/pdf.php`, `admin/pengaturan/nomor_lomba/formulir.php` dan `index.php`, `hasil/nomor.php`, `public/aset/js/admin-wasit.js`, `admin-nomor-lomba-formulir.js`.

Uji: `vendor/bin/phpunit --filter 'PercobaanTrilombaTest|PercobaanAnginTest|NomorLombaAturanTest|GantiCaraStartTest|DataAwalTest'`.

## Selesai bila

Uji lulus; di staging, setelah tindakan massal (4 untuk Lompat Jauh dan Tolak Peluru individu, 2 untuk komponen Trilomba), Isian wasit komponen Lompat Jauh Trilomba berisi dua kotak percobaan dan poinnya terhitung.
