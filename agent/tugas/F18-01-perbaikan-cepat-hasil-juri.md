# F18-01 Perbaikan cepat Hasil, juri, dan buku

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Bug dan gesekan kecil di Hasil, Juri dan wasit, dan menu buku hilang tanpa mengubah tata letak (K394, K390 butir 3, K391 butir 3 bagian Pasal DQ). Gelombang 1.

## Hasil

- [ ] Rekap UPP tidak lagi menulis jenis kelamin dua kali ("Turbo Throw putra Putra · KU 10") di web dan PDF: `RekapUpp::judulNomor()` (`app/Libraries/Hasil/RekapUpp.php:309`) menggabung `namaLengkap()` yang sudah berisi jenis kelamin (`HasilLomba.php:306`, `NomorLombaModel.php:457`) dengan `kategori` (`RekapUpp.php:365`). Uji unit memakai nama dari `namaLengkap()`, bukan nama mentah (`tests/unit/RekapUppMurniTest.php:67`).
- [ ] Isi hasil (`app/Views/admin/hasil/babak.php:377`): kotak Pasal DQ hanya tampil bila Ket. = DQ, muncul dan hilang saat Ket. diganti (`public/aset/js/admin-hasil-babak.js`); baris yang sudah punya pasal tetap menampilkannya; tanpa skrip kotak tetap tampil.
- [ ] Buku Acara (`app/Views/admin/buku_acara/index.php`): di dekat tombol unduh tampil hitungan "n acara akan dicetak, m dilewati" menurut pilihan yang dicentang, diperbarui saat pilihan diganti; bila 0 tampil peringatan satu baris dan unduhan tetap boleh. Bawaan centang tetap (K363).
- [ ] Buku Lomba (`app/Views/admin/buku_lomba/index.php`): sebelum tombol unduh tampil satu baris peringatan untuk tiap hari tercentang yang punya babak perlu diperiksa ("Jumat: 24 dari 25 babak perlu diperiksa, dicetak dengan catatan"). Bawaan centang tetap (K358).
- [ ] Rekap juara (`app/Views/admin/hasil/rekap_juara.php:72-82`): isian Nama rekap dan Simpan nama diganti judul kelompok dengan ikon pensil; klik membuka isian di tempat dengan Simpan dan Batal; tanpa skrip formulir lama tetap jalan.
- [ ] Juri dan wasit (`app/Views/admin/juri/_daftar_babak.php:82-101`): dropdown Sesi cukup lebar untuk "Sesi 4 Sore · Kamis, 11 Des" tanpa terpotong di desktop; Saring dan Hapus saringan sejajar dengan isian.

## Berkas dan uji

`RekapUpp.php`, `hasil/babak.php`, `admin-hasil-babak.js`, `buku_acara/index.php`, `buku_lomba/index.php` (dan pengendalinya bila hitungan dari server), `hasil/rekap_juara.php`, `juri/_daftar_babak.php`. Tidak menyentuh `nomor_dada.php` (F18-02) dan berkas Pengaturan (F18-03).

Uji: `vendor/bin/phpunit --filter 'RekapUpp|HasilBabak|BukuAcara|BukuLomba|RekapJuara|Juri'`.

## Selesai bila

Uji lulus; Rekap UPP satu jenis kelamin; Pasal DQ hanya pada baris DQ; hitungan Buku Acara dan peringatan Buku Lomba tampil; nama rekap diubah dari judul; dropdown Sesi tidak terpotong.

## Catatan

K390, K391, K394. Tombol Kosongkan di Isi hasil dipindah ke menu ⋮ di F18-11, setelah komponennya ada (F18-07).
