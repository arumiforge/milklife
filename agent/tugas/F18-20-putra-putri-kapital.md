# F18-20 Putra, Putri, Mix berhuruf kapital di judul dan tabel

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 11 Desember 2026 |

## Tujuan

Nama nomor di judul, kolom tabel, dan dokumen panel menulis jenis kelamin dengan huruf kapital yang sama di semua halaman (K398 butir 8). Gelombang 2 (sejajar dengan F18-04).

## Hasil

- [ ] Satu cara membuat nama nomor untuk judul dan tabel (misalnya `NomorLombaModel::namaJudul()` lewat `Istilah::jenisKelamin()`, `app/Libraries/Istilah.php:429`), terpisah dari `namaLengkap()` untuk kalimat (`app/Models/NomorLombaModel.php:451-463`).
- [ ] Judul dan kolom di Heat dan lintasan, Hasil lomba, Isi hasil, Juri dan wasit, Rekap UPP, Rekap juara, videotron daftar `/layar`, dan unduhan PDF/Excel panel memakai bentuk judul; kalimat tetap huruf kecil. "Mix" mengikuti K113 butir 4 di dalam kalimat.
- [ ] Label dari Istilah (K273) tetap berlaku: bila admin mengganti label Putra/Putri, bentuk judul mengikutinya.

## Berkas dan uji

`NomorLombaModel.php`, `HasilLomba.php` (`nomor`/`nama` l.128, 306), `JadwalPertandingan.php` (`nomor_lengkap`), view yang menampilkan nama nomor sebagai judul atau kolom. Cari pemakaian dengan `grep -rn "namaLengkap\|nomor_lengkap" app/`.

Uji: `vendor/bin/phpunit --filter 'NomorLomba|Istilah|HasilLomba|JadwalPertandingan|RekapUpp|RekapJuara'`; uji yang mengunci teks lama disesuaikan, bukan dilewati.

## Selesai bila

Uji lulus; "Lari 60 m Putri" sama di Heat, Hasil, Jadwal, dan Buku Lomba.

## Catatan

K398 butir 8. Dikerjakan setelah gelombang 1 digabung karena F18-01 mengubah `RekapUpp::judulNomor()`.
