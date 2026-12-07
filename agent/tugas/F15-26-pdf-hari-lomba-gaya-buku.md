# F15-26 PDF hari lomba bergaya Buku Hasil

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba, pengecualian K260 butir 1) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 9b, setelah F15-25 digabung; harus terpasang sebelum lomba 9 Desember 07.00 |
| Keputusan | K298, K297, K295, K294, K290, K273 |

## Tujuan

Semua PDF hari lomba tampil rapi dan seragam seperti Buku Hasil: huruf mono, hitam-putih, tanpa garis sel dan warna, tanpa kolom kosong, tanpa teks berulang, dan judul kolom dengan huruf awal kapital. PDF hasil satu nomor sama dengan halaman Buku Hasil untuk nomor itu.

## Latar

Pemilik melihat PDF hasil PR #365 (7 Desember 2026, K298): kolom kosong (Heat, Tiba) tetap tampil, judul kolom campur kapital (RANK, BIB, Heat, Lint., Tiba), garis di setiap sel, latar biru tua dan oranye, "Final (Final)", baris "Jenis hasil: Waktu.", kaki "MILKLIFE ATHLETICS CHALLENGE Seri 2 Tahun 2026" campur kapital. Kepala dan kaki yang sama (`PdfHariLomba::kepala()`, `tata_letak/_pdf_hari_lomba.php`) dipakai PDF jadwal, daftar peserta, daftar ulang, daftar heat, klasemen, dan hasil. Buku Hasil (`BukuHasil`, `hasil/buku_hasil_pdf/`, `BingkaiBuku`) dan Rekap UPP (K290) sudah bergaya mono resmi, dan `BukuHasil::data($tanggal, $nomorId)` sudah bisa memuat satu nomor. Kode hasil sudah di sel prestasi dan CR di kolom sendiri sejak F15-25 (K298 butir 1).

## Hasil

- [ ] PDF hasil satu nomor (`hasil/<id>/pdf`, panel `admin/hasil/nomor/<id>/pdf`): isi dan gaya sama dengan halaman Buku Hasil untuk nomor itu saja (kop, judul nomor, tabel per babak dan heat, CR kolom sendiri, kode di sel prestasi, angin, Q/q, percobaan dan ketinggian, multi-lomba), A4 atau F4, tanpa sampul, daftar isi, perolehan medali, dan tanda tangan. Nama berkas tetap (`UnduhanHasil::namaBerkas()`).
- [ ] PDF jadwal, daftar peserta, daftar ulang, daftar heat (seri), dan klasemen memakai gaya mono resmi (K290) seperti Rekap UPP dan Buku Hasil: Courier New, hitam-putih, kepala rata tengah nama acara dan judul dengan garis tebal di bawahnya, judul kolom bergaris titik, tanpa garis sel dan warna latar; juara cukup ditebalkan. Isi tiap PDF tetap.
- [ ] Kolom yang kosong di semua baris satu tabel tidak ditampilkan (misalnya Heat, Tiba, Lint.).
- [ ] Tanpa teks berulang atau tidak perlu: tidak ada "Final (Final)"; tidak ada baris "Jenis hasil"; legenda kode hanya untuk kode yang muncul di tabel itu.
- [ ] Kepala dan kaki seragam hurufnya: kaki satu gaya untuk semua PDF hari lomba (pilih bentuk Buku Hasil "n | N A M A  A C A R A" atau "n dari N" Rekap UPP, satu saja, dan catat di PETA-KODE).
- [ ] Judul kolom huruf awal kapital di semua tabel web, panel, PDF, dan Excel, termasuk Buku Hasil dan lembar resmi: bawaan Istilah (`awal`) menjadi Rank, Time, Distance, Height, Points; label Indonesia tetap (Peringkat, Waktu, …); singkatan BIB, YR, CR, KU, Lint. tetap. Judul kolom yang ditulis langsung di view/unduhan (misalnya "RANK", "Urutan Tiba") ikut seragam. Isian admin di Pengaturan > Istilah tidak diubah.
- [ ] Tanda tangan Buku Hasil (`hasil/buku_hasil_pdf/_ttd.php`, `_gaya.php`) lebih lega: jarak "Mengetahui," ke jabatan, ruang tanda tangan, dan nama ditambah, supaya garis dan nama tidak mepet ke teks di atasnya. Periksa juga blok tanda tangan PDF lain bila ada (daftar ulang, lembar juri).
- [ ] ATURAN: ganti baris K295 (bawaan judul kolom) dan baris gaya PDF hari lomba bila ada; PETA-KODE diperbarui.
- [ ] Uji: PDF hasil sama dengan Buku Hasil satu nomor (CR, kode, tanpa "Final (Final)", tanpa "Jenis hasil", tanpa kolom kosong); setiap PDF hari lomba tetap terbuat (`%PDF`) dengan gaya mono; bawaan Istilah baru; uji yang memeriksa teks lama disesuaikan; uji pembanding Buku Hasil disesuaikan untuk judul kolom baru saja.

## Berkas dan uji

`app/Libraries/Hasil/UnduhanHasil.php`, `app/Views/hasil/pdf.php` (diganti atau dihapus), `app/Libraries/Hasil/BukuHasil.php`, `app/Views/hasil/buku_hasil_pdf/{_ttd,_gaya}.php`, `app/Libraries/HariLomba/{PdfHariLomba,BingkaiBuku,DaftarPesertaPdf,DaftarUlangPdf}.php`, `app/Views/tata_letak/_pdf_hari_lomba.php`, `app/Views/{jadwal,seri}/pdf.php`, `app/Views/hasil/klasemen_pdf.php`, `app/Views/admin/hari_lomba/{daftar_peserta_pdf,daftar_ulang_pdf}.php`, `app/Libraries/Hasil/{UnduhanJadwal,UnduhanSeri,UnduhanKlasemen}.php`, `app/Libraries/Istilah.php`. Jangan mengubah `app/Views/layar/`, `layar.js`, flyer. Uji: `vendor/bin/phpunit --filter "BukuHasil|HasilLomba|HasilLengkap|Unduhan|Jadwal|Seri|Klasemen|DaftarPeserta|DaftarUlang|Istilah|RekapUpp"`, `npm run uji:unduh`, `npm run bangun`; CI menjalankan semuanya.

## Selesai bila

Uji lulus; tangkapan layar di PR (data karangan, tanpa catatan teknis): PDF hasil satu nomor lari dengan CR dan DNS, satu nomor lapangan, PDF jadwal, daftar peserta, daftar ulang, daftar heat, klasemen, dan blok tanda tangan Buku Hasil.

## Catatan

Pesan pemilik 7 Desember 2026 (K298): "perlu perombakan baik dari tampilan maupun isi … ket dan hasil harusnya jadi 1 saja … RANK, heat, tiba juga textnya tidak konsisten kapital atau tidak, juga isi kosong kenapa harus ditampilkan. penggunaan garis border juga tidak perlu, pewarnaan, teks final 2 kali, teks jenis juga tidak perlu, teks footer besar kecil juga"; "tempat ttd, jarak garis dengan teks diatasnya terlalu mepet, tanda tangan dan nama butuh lebih lega". Wawancara: Buku Hasil, satu kolom Prestasi (sudah di F15-25), semua PDF hari lomba bergaya mono resmi, huruf awal kapital termasuk Buku Hasil, semua sebelum lomba. F15-22 (Istilah di panel, flyer, dan cetakan) menyentuh berkas yang sama, jadi dikerjakan setelah F15-26 digabung.
