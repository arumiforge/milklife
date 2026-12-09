# F17-04 Lintasan babak pertama berurutan dan Kanga's Escape 4 per heat

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Heat babak pertama memakai lintasan 1, 2, 3, … tanpa lompat walau pesertanya diacak, dan Kanga's Escape serta Formula 1 paling banyak 4 per heat lewat satu isian massal (K333).

## Hasil

- [x] `PembagiSeri::bagiAcak` memberi lintasan `1..n` per heat (n = jumlah peserta heat), urutannya diacak berbenih; tidak lagi memakai urutan lintasan unggulan. Kode acak yang sama tetap mengulang pembagian yang sama.
- [x] Babak lanjutan (`bagiUnggulan`) tetap memakai urutan lintasan unggulan `3,4,5,6;7,8;1,2`.
- [x] Saran tempat kosong (kartu Tambah peserta dan kotak atlet tertinggal) di babak pertama memakai lintasan kosong terkecil; babak lanjutan tetap urutan unggulan.
- [x] Pengaturan > Nomor lomba, bilah ubah cara start massal: isian **Lintasan per heat** (kosong = tidak diubah, 1–12, hanya untuk Heat dan lintasan). Nomor yang cara start-nya sudah sama tetap diubah lintasannya; urutan lintasan unggulan yang tidak cocok dikosongkan; dicatat di riwayat admin; ringkasan menyebut jumlah nomor yang diubah.

## Berkas dan uji

`app/Libraries/Hasil/PembagiSeri.php`, `app/Libraries/Hasil/SeriLintasan.php`, `app/Libraries/Hasil/GantiCaraStart.php`, `app/Controllers/Admin/Pengaturan/NomorLombaController.php`, `app/Views/admin/pengaturan/nomor_lomba/index.php`.

Uji: `vendor/bin/phpunit --filter 'HasilPembagiSeriTest|SeriLintasanTest|GantiCaraStartTest|PengaturanNomorLombaTest'`.

## Selesai bila

Uji di atas lulus dan suite lengkap hijau di CI; di staging, heat babak pertama berisi 6 pelari memakai lintasan 1–6, dan Kanga's Escape yang diatur Lintasan per heat 4 terbagi paling banyak 4 per heat.

## Catatan

- Tanpa migrasi. Setelah deploy, admin mencentang Kanga's Escape dan Formula 1 di Pengaturan > Nomor lomba, memilih Heat dan lintasan, mengisi Lintasan per heat 4, lalu Terapkan. Babak yang sudah dibagi dan belum dikunci dibagi ulang; yang sudah dikunci dibuka dulu.
- Babak yang sudah dibagi sebelum deploy tidak berubah sampai dibagi ulang.
