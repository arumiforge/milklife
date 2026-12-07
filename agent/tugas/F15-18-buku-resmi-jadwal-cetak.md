# F15-18 Buku Acara dan jadwal cetak

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 4, sejajar dengan F15-14; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-08 (kode 101–188), F15-09 (Cara start) |
| Keputusan | K277, K278, K283, K284, K285, K291, K294 |

## Tujuan

Panitia mengunduh **Buku Acara** (buku resmi "Daftar start dan pencatatan hasil", sebelum hasil ada) langsung dari sistem, dan bisa mencetak jadwal bergaya sama. Keduanya memuat UPP dan ISHOMA (K283). Kaki dan sampul mengikuti contoh Hasil POPDA, kop tetap gaya panitia (K294).

## Contoh acuan

"Buku MilkLife Seri 2 2026 KU8–KU18 revisi 2" (174 halaman, Courier Prime) dan "Jadwal dengan UPP" (4 halaman) dari panitia, tidak disimpan di repo karena berisi nama siswa; minta ke pemilik bila perlu. Ciri:

- Kepala setiap halaman: "MILKLIFE ATHLETIC CHALLENGE / SERI 2 TAHUN 2026", judul bagian ("JADWAL PERLOMBAAN" atau "DAFTAR START DAN PENCATATAN HASIL"), hari dan tanggal; kaki "n dari N" kanan bawah. Sistem memakai kop ini, tetapi kakinya diganti gaya contoh Hasil POPDA (K294, lihat Hasil).
- Jadwal: per sesi (SESI PAGI, SESI SORE) kolom Mulai, Acara, Nomor lomba ("Lari 1000 m Putri · KU 12", "Trilomba - 60 m Putri · KU 12", "Estafet 8 × 50 m Campuran · KU 12"), Babak, **Hal.**; "Waktu dalam WIB." Buku panitia revisi 2 tidak memuat UPP; "Jadwal dengan UPP" menambah bagian "UPACARA PENGHORMATAN PEMENANG (UPP)" (jam dan kalimat daftar nomor). Sistem memakai bentuk dengan UPP dan ISHOMA untuk keduanya (K283).
- Daftar start: garis `====`, "Acara 102  Tolak Peluru Putra · KU 12", "Final · 07:00 WIB" (+ "· Lanjutan" di halaman sambungan); lapangan dan start bersama kolom Urut, BIB, Nama atlet, Sekolah, Jarak (m) atau Waktu (d) `________`, Peringkat `_____`; heat "Heat 1 dari 2 · 18 atlet" (buku panitia menulis "Seri"; sistem tetap "Heat" sampai menu Istilah, K275) dengan kolom Lint. untuk Heat dan lintasan; nomor beregu kotak per sekolah "/ Regu A" berisi No., BIB, Nama atlet, Keterangan (Cadangan); di akhir acara "Peserta tambahan / susulan" dua baris kosong dan "Catatan petugas: ____". Sistem menambah paraf juri dan paraf wasit sesudahnya (K294).

## Hasil

- [ ] Courier New dari `font/` dipakai lewat `PdfHariLomba::opsiHurufResmi()` (K290).
- [ ] Pustaka buku (misalnya `App\Libraries\HariLomba\BukuResmi`) membuat PDF A4 atau F4 (`KertasPdf`, K278): halaman jadwal semua hari **dengan UPP dan ISHOMA** (K283: UPP baris tebal bergaris di tabel sesi, kolom Acara "UPP", Nomor lomba berisi daftar nomornya, Hal. kosong; ISHOMA baris pemisah rata tengah "ISHOMA — Istirahat, Sholat, dan Makan"; ringkasan "Upacara Penghormatan Pemenang (UPP)" per hari di bawah tabel) dengan kolom Hal. yang benar (dua lintasan render: hitung halaman dulu, lalu isi nomor), disusul daftar start setiap babak urut hari, jam, lalu kode (K284). Komponen Trilomba tampil sebagai acara sendiri seperti di jadwal.
- [ ] Bingkai (K294): kop teks gaya panitia di setiap halaman (seperti Rekap UPP, K291); **kaki gaya contoh Hasil POPDA**: "n | N A M A  A C A R A" rata kiri, tebal miring berspasi (Caladea, OFL, sertakan lisensinya), garis tipis di atasnya, tanpa jumlah halaman; teks kaki dari Pengaturan > Buku, bawaan nama acara. Halaman 1 **sampul Buku Acara** dari gambar unggahan (terpisah dari sampul Buku Hasil); bila belum diunggah, tanpa sampul. Kaki, sampul, dan hitung Hal. dibuat sebagai komponen yang dipakai ulang Buku Hasil (F15-15).
- [ ] Di akhir setiap acara, setelah "Catatan petugas", baris **paraf juri** dan **paraf wasit** (K294).
- [ ] **Pengaturan > Buku** (admin), semua pengaturan kedua buku di satu halaman: gambar sampul Buku Acara dan gambar sampul Buku Hasil (JPG/PNG, satu halaman penuh), teks kaki buku (bawaan nama acara), logo kiri dan logo kanan kop Buku Hasil, kota penandatanganan, dan sampai dua penanda tangan Buku Hasil (jabatan, nama, gambar tanda tangan PNG tidak wajib; misalnya Technical Delegate I dan II). Setiap gambar bisa dihapus. Ikut paket pindah server dan cadangan. Buku Hasil (F15-15) hanya membaca pengaturan ini.
- [ ] Isi daftar start mengikuti Cara start (K272) dan pembagian yang ada; hanya atlet Lunas dan Ikut (K195); atlet pengganti (K188) tampil sebagai atlet barunya.
- [ ] Babak lanjutan yang belum dibagi: halaman acara berisi kepala dan "Daftar start dicetak setelah pembagian." Tombol **Cetak lembar acara** per babak di panel (Daftar heat atau Jadwal pertandingan) menghasilkan halaman acara yang sama untuk satu babak setelah dibagi.
- [ ] **Jadwal cetak** (satu versi, K283): PDF A4 atau F4, semua hari atau satu hari, bergaya sama dengan halaman jadwal buku termasuk UPP dan ISHOMA, tanpa kolom Hal. Rekap UPP tidak dijilid di buku. Unduhan jadwal publik di web tidak berubah (sudah memuat UPP dan ISHOMA).
- [ ] Panel: tombol **Unduh Buku Acara** dan **Unduh jadwal cetak** (admin). Bila pembuatan buku 170-an halaman melewati batas waktu permintaan, buat di latar dan simpan sementara, atau batasi per hari; catat pilihannya di PR.

## Berkas dan uji

Pustaka baru di `app/Libraries/HariLomba/` atau `app/Libraries/Hasil/`, view baru `app/Views/admin/buku_resmi/` atau `app/Views/jadwal/`, `app/Libraries/Hasil/{UnduhanJadwal,JadwalPertandingan,SeriLintasan}.php` (dibaca saja bila bisa), controller panel, `app/Config/Routes.php`, view baru `app/Views/admin/pengaturan/buku.php` dan `_navigasi.php`, `app/Libraries/Panel/PaketPendaftaran.php`, font Caladea di folder huruf mPDF. Uji: `vendor/bin/phpunit --filter "BukuResmi|UnduhanJadwal|JadwalPertandingan|LembarJuri|Pengaturan|PaketPendaftaran|Cadangan"`: kolom Hal. menunjuk halaman yang benar, kaki gaya contoh tanpa jumlah halaman, paraf juri dan wasit di akhir acara, sampul hanya bila diunggah, jadwal buku dan jadwal cetak memuat baris UPP dan ISHOMA di tempat jamnya, babak belum dibagi berupa kepala saja, nomor beregu berkotak regu.

## Selesai bila

Uji lulus; buku dari data uji dibuka dan tangkapan sampul, halaman jadwal, satu acara lapangan, satu acara heat, satu acara start bersama, dan satu acara beregu dilampirkan di PR.

## Catatan

Kode di buku panitia Seri 2 revisi 2 (146–156 ganda) berbeda dengan kode web setelah F15-08; beri tahu pemilik supaya panitia memakai buku dari sistem atau mencatat perbedaannya untuk petugas.
