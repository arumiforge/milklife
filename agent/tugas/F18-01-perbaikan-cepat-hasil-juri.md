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
- [ ] Buku Acara (`app/Views/admin/buku_acara/index.php`): di dekat tombol unduh tampil hitungan "n acara akan dicetak, m dilewati" menurut pilihan yang dicentang, diperbarui saat pilihan diganti; bila 0 tampil peringatan satu baris dan unduhan tetap boleh. Hari yang semua acaranya sudah ada hasil tidak dicentang bawaan; "Lewati acara yang sudah ada hasilnya" tetap dicentang (K398 butir 1, mengubah K362).
- [ ] Buku Lomba (`app/Views/admin/buku_lomba/index.php`): sebelum tombol unduh tampil satu baris peringatan untuk tiap hari tercentang yang punya babak perlu diperiksa ("Jumat: 24 dari 25 babak perlu diperiksa, dicetak dengan catatan"). Bawaan centang tetap (K358).
- [ ] Rekap juara (`app/Views/admin/hasil/rekap_juara.php:72-82`): isian Nama rekap dan Simpan nama diganti judul kelompok dengan ikon pensil; klik membuka isian di tempat dengan Simpan dan Batal; tanpa skrip formulir lama tetap jalan.
- [ ] Juri dan wasit (`app/Views/admin/juri/_daftar_babak.php:82-101`): dropdown Sesi cukup lebar untuk "Sesi 4 Sore · Kamis, 11 Des" tanpa terpotong di desktop; Saring dan Hapus saringan sejajar dengan isian.
- [ ] Hapus babak (`hasil/babak.php:251-256`) pindah dari kepala tabel ke tindakan kepala halaman, jauh dari tabel; bila babak punya hasil, jendela konfirmasi meminta admin mengetik **HAPUS** (atribut baru `data-konfirmasi-ketik` di `public/aset/js/konfirmasi.js`, diperiksa juga di server `HasilController::hapusBabak` l.622); babak kosong cukup konfirmasi biasa (K396 butir 3).
- [ ] Kode internal tidak tampil: "(K336)" di `hasil/babak.php:226`, "(K143)" dan "(F12-04)" di `app/Libraries/Bantuan/JawabanFaq.php:44,51`; uji baru menolak pola `(K123)`/`(F12-34)` di teks yang dirender view panel dan publik (bukan komentar PHP/JS), kecuali halaman gaya `admin/gaya` (K398 butir 3).
- [ ] Contoh isian Prestasi mengikuti format nomor (K296, K398 butir 4) di Isi hasil (`hasil/babak.php:107,329,353`) dan Isian wasit (`wasit/babak.php:567,587-591`): `7,30` lari di bawah 1 menit, `01'09"71` lari bermenit (perkiraan dari jarak nomor atau rekor), `12,4` waktu tangan, `3,45` jarak, `1250` poin.
- [ ] Saringan Juri, Isian wasit (`juri/_daftar_babak.php:69-104`), dan Hasil lomba (`hasil/index.php:95-128`) langsung berlaku saat pilihan diganti; tombol Saring tetap untuk tanpa skrip (K398 butir 6). Judul daftar menyebut saringan yang berlaku ("16 babak tampil · Sesi 5 · belum lengkap", l.116) (K398 butir 7).

## Berkas dan uji

`RekapUpp.php`, `hasil/babak.php`, `admin-hasil-babak.js`, `buku_acara/index.php`, `buku_lomba/index.php` (dan pengendalinya bila hitungan dari server), `hasil/rekap_juara.php`, `juri/_daftar_babak.php`, `hasil/index.php` (hanya saringan), `wasit/babak.php` (hanya contoh prestasi), `konfirmasi.js`, `HasilController.php`, `JawabanFaq.php`, uji baru penolak kode internal. Tidak menyentuh `nomor_dada.php` (F18-02) dan berkas Pengaturan (F18-03).

Uji: `vendor/bin/phpunit --filter 'RekapUpp|HasilBabak|BukuAcara|BukuLomba|RekapJuara|Juri'`.

## Selesai bila

Uji lulus; Rekap UPP satu jenis kelamin; Pasal DQ hanya pada baris DQ; hitungan Buku Acara dan peringatan Buku Lomba tampil; nama rekap diubah dari judul; dropdown Sesi tidak terpotong.

## Catatan

K390, K391, K394, K396 butir 3, K398 butir 1, 3, 4, 6, 7. Hapus babak pindah ke menu ⋮ di F18-11. Tombol Kosongkan di Isi hasil dipindah ke menu ⋮ di F18-11, setelah komponennya ada (F18-07).
