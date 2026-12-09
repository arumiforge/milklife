# F17-07 Peringkat gabungan semua heat dan halaman Semua hasil

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Babak yang dibagi lebih dari satu heat atau kelompok (Penyisihan, Semi final, Final) diperingkat dari prestasi semua heat, bukan per heat. Admin punya halaman yang menampilkan semua hasil satu babak urut terbaik, dan unduhan mengikuti urutan itu (K336).

## Hasil

- [x] Babak Heat dan lintasan atau Start bersama lebih dari satu heat atau kelompok: peringkat dihitung sistem dari prestasi setiap kali disimpan (Isian wasit dan isian hasil admin), tanpa menaikkan versi baris heat lain; kotak Peringkat hanya dibaca, tombol Isi peringkat dari prestasi tidak tampil.
- [x] Halaman **Semua hasil** `admin/hasil/babak/<id>/semua`: satu tabel urut terbaik dengan heat asal, lintasan, dan peringkat di heat; unduh PDF dan Excel urutan sama; tombol **Terapkan** untuk hasil yang diisi sebelum aturan ini.
- [x] Perintah `php spark hasil:peringkat-gabungan [--cek]` dan pemeriksaan pembaruan `peringkat_gabungan`.
- [x] Excel hasil nomor menambah kolom peringkat di heat; videotron per heat menulis peringkat di heat; Susun babak berikut urut gabungan semua heat.
- [x] Isian hasil admin satu tabel dengan kolom Heat; tombol **Kosongkan** di kepala kolom Rank, Lint., dan Tiba untuk semua heat sekaligus (Rank hanya bila tidak gabungan).
- [x] Rekap UPP: nomor komponen Trilomba diganti nomor gabungannya; nomor tidak dilombakan ditulis beserta alasannya, bukan "belum lengkap".
- [x] Trilomba: nomor gabungan yang bertanda Tidak dilombakan diperingatkan di formulir nomor dan di halaman hasil nomor (penyebab Trilomba selalu tampil "Tidak dilombakan. Gabungan." di `/hasil`).

## Berkas dan uji

`app/Libraries/Hasil/PeringkatGabungan.php`, `SemuaHasilBabak.php`, `CaraStart.php`, `HasilLomba.php`, `IsianWasit.php`, `SeriLintasan.php`, `UnduhanHasil.php`, `PapanVideotron.php`, `RekapUpp.php`, `app/Libraries/PemeriksaPembaruan.php`, `app/Commands/PeringkatGabungan.php`, `app/Controllers/Admin/HasilController.php`, `app/Config/Routes.php`, view `admin/hasil/semua.php`, `hasil/semua_pdf.php`, `admin/hasil/babak.php`, `admin/wasit/babak.php`, `admin/seri/susun.php`, `admin/rekap_upp/`, `admin/hasil/_gabungan.php`, `admin/pengaturan/nomor_lomba/formulir.php`, skrip `admin-hasil-babak.js`, `admin-wasit.js`.

Uji: `vendor/bin/phpunit --filter 'PeringkatGabunganTest|HasilCaraStartTest|BantuUrutPeringkatTest|GabunganNomorTest|SeriLintasanTest|HasilPublikCaraStartTest|PeriksaPembaruanTest|RekapUppTest'`.

## Selesai bila

Uji di atas lulus dan suite lengkap hijau di CI; di staging, Penyisihan dua heat yang disimpan per heat berperingkat 1, 2, 3, … dari semua heat, dan halaman Semua hasil serta unduhannya urut sama.

## Catatan

- Tanpa migrasi.
- Setelah deploy: jalankan `php spark hasil:peringkat-gabungan` (atau tombol Terapkan di halaman Semua hasil) supaya hasil yang sudah diisi per heat memakai peringkat gabungan. Periksa dulu dengan `--cek`.
- Matikan **Tidak dilombakan** di Pengaturan > Nomor lomba untuk nomor gabungan Trilomba Putra dan Putri KU 12. Hasilnya tetap baru tampil di `/hasil` setelah diterbitkan.
