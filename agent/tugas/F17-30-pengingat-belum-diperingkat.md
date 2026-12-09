# F17-30 Pengingat babak belum diperingkat, beranda tanpa cara mengurutkan

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia langsung tahu babak hari ini yang sudah ada hasilnya tetapi peringkatnya belum lengkap (K355), dan kartu juara umum di halaman depan lebih ringkas (K356).

## Hasil

- [x] `JadwalPertandingan::semua()` kunci `tanpa_peringkat`: jumlah baris berprestasi tanpa peringkat per babak (DNS, DNF, DQ, NM tidak dihitung; r dihitung).
- [x] Dasbor kartu Hari ini: kotak peringatan `#hari-ini-tanpa-peringkat` berisi babak, jam, jumlah peserta, tautan ke `admin/hasil/babak/<id>`, dan tombol Lihat di Hasil lomba. Kartu memakai `semua(true)` supaya Trilomba gabungan ikut hari komponennya.
- [x] Hasil lomba: tombol saringan Belum diperingkat (`keadaan=peringkat`, ikut hari dan sesi) dan lencana `[data-lencana-tanpa-peringkat]` per nomor.
- [x] Beranda `beranda/_hasil.php`: kotak Cara mengurutkan dihapus dari kartu juara umum.

## Berkas dan uji

`Libraries/Hasil/JadwalPertandingan.php`, `Controllers/Admin/DasborController.php`, `Controllers/Admin/HasilController.php`, view `admin/dasbor.php`, `admin/hasil/index.php`, `beranda/_hasil.php`.

Uji: `vendor/bin/phpunit --filter 'testDasbor|HalamanDepanAngkaHasilTest|HasilLombaStatusNomorTest'`.

## Selesai bila

Uji lulus; di staging, babak hari ini yang prestasinya terisi tanpa peringkat muncul di Dasbor dan di saringan Belum diperingkat, lalu hilang setelah peringkat diisi.
