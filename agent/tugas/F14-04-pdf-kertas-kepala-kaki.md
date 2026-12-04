# F14-04 PDF F4 atau A4 dengan kepala dan kaki baru

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Semua PDF bisa diunduh dalam kertas F4 atau A4, dan PDF hari lomba memakai kepala dan kaki baru yang rapi (K241).

## Hasil

- [x] Komponen tombol PDF bersama: satu tombol "PDF" membuka menu kecil "F4 (215 × 330 mm)" dan "A4"; pilihan terakhir diingat di `localStorage` (try/catch) dan ditandai di menu; tanpa JavaScript tautan bawaan tetap jalan. Bisa dipakai papan ketik dan pembaca layar (pola menu `deret-tombol.js`/`tombol-unduh.js` bila cocok).
- [x] Semua tempat unduh PDF di panel dan halaman publik memakai komponen ini; server menerima `?kertas=f4|a4` dan menolak nilai lain ke bawaan. Bawaan: bukti pendaftaran F4, lainnya seperti sekarang. Cetak BIB tidak termasuk (ukuran BIB tetap).
- [x] Kepala PDF jadwal: kiri "JADWAL PERTANDINGAN" (besar, tebal) dan di bawahnya hari-tanggal ("Rabu, 9 Desember 2026"); kanan logo MilkLife persegi. Tiap hari mulai di halaman baru dengan kepala hari itu.
- [x] Kaki semua PDF hari lomba: kiri "MILKLIFE ATHLETICS CHALLENGE Seri 2 Tahun 2026" (dari pengaturan, `PdfHariLomba::namaAcara()` dan `seriTahun()`), kanan "hal : 1/2"; tanpa garis mendatar di atas kaki.
- [x] Pola yang sama untuk PDF heat dan lintasan (`seri/pdf.php`), hasil, klasemen, daftar peserta, daftar ulang, dan Lembar juri, dengan judul kiri sesuai dokumen (misalnya "HEAT DAN LINTASAN" lalu nama nomor dan babak). Periksa hasil tiap PDF sebagai gambar (`pdftoppm`) di F4 dan A4; bila tata tabel lama jadi jelek, sesuaikan tabelnya.
- [x] Judul kolom nomor atlet di semua PDF "BIB" (K248).
- [x] PDF bukti pendaftaran, rekap, dan tabel panel cukup mendapat pilihan kertas; kepala-kakinya tidak wajib diubah.
- [x] Uji: kedua kertas menghasilkan ukuran halaman yang benar, nilai `kertas` asing jatuh ke bawaan, kaki berisi "hal :".

## Berkas dan uji

`app/Libraries/HariLomba/PdfHariLomba.php`, `app/Libraries/Hasil/Unduhan*.php`, `app/Libraries/Panel/EksporPdf.php`, `RekapPdf.php`, `app/Libraries/BuktiPendaftaran.php`, PDF view (`app/Views/jadwal/pdf.php`, `seri/pdf.php`, `hasil/*pdf.php`, `admin/hari_lomba/*_pdf.php`, `admin/rekap/pdf.php`, `admin/_ekspor_pdf.php`), controller yang mengirim PDF, komponen tombol baru di `app/Views/komponen/`, dan view yang memuat tombol PDF. Dikerjakan setelah F14-02 dan F14-03 digabung. Uji `--filter "Pdf|Unduhan|Bukti|Rekap|Jadwal"`.

## Selesai bila

Uji terdampak lulus; gambar halaman pertama tiap PDF hari lomba (F4 dan A4) dilampirkan di PR.

## Catatan

Pesan pemilik 4 Desember 2026: kepala jadwal kanan logo, kiri "JADWAL PERTANDINGAN" dan "Rabu, 9 Desember 2026"; kaki kiri "MILKLIFE ATHLETICS CHALLENGE Seri 2 Tahun 2026", kanan "hal : 1/2"; tanpa garis di atas nomor halaman; diterapkan di heat, lintasan, dan halaman sejenis; semua dokumen bisa F4 atau A4.

Catatan pelaksana (4 Desember 2026):

- Komponen `komponen('tombol_pdf', [...])` (`app/Views/komponen/tombol_pdf.php`) dengan skrip `public/aset/js/tombol-pdf.js` (dimuat di `admin_tw`, `publik_tw`, dan halaman bukti admin). Pemicu tetap tautan ke kertas bawaan; menu `role="menu"` berisi dua `menuitemradio` "F4 (215 × 330 mm)" dan "A4", bisa dibuka dengan Enter, Spasi, atau panah, ditutup dengan Esc atau Tab. Varian: tombol ikon (`label`, `atribut`), tombol berteks (`tombol`), atau tautan buatan sendiri (`pemicu`, misalnya `#cetak-bukti` yang alamatnya diisi skrip wizard). `tombol-unduh.js` melewati tombol di dalam `[data-tombol-pdf]`, jadi di ponsel ketukan pertama langsung membuka menu.
- Parameter `?kertas=f4|a4` dibaca `App\Libraries\KertasPdf::dariPermintaan()`; nilai lain (termasuk huruf besar) jatuh ke bawaan: bukti pendaftaran F4, lainnya A4. `KertasPdf::opsi()` memberi `format` dan arah mPDF, `KertasPdf::alamat()` menyusun alamat pilihan tanpa membuang saringan lain.
- Pilihan terakhir disimpan di `localStorage` dengan kunci `milklife-kertas-pdf` (semua akses di dalam try/catch); tanpa penyimpanan, menu tetap jalan dengan bawaan tiap tombol.
- Kepala dan kaki hari lomba bersama: `PdfHariLomba::kepala($judul, $subjudul, $logo, $ke)` (view `tata_letak/_pdf_hari_lomba.php`), `PdfHariLomba::pdf()`, `mpdfBerkepala()` (margin atas tetap 33 mm, `use_kwt`), dan `teksKaki()`. Dipakai jadwal, heat dan lintasan, Lembar juri, hasil, klasemen, daftar peserta (kepala per nomor), dan daftar ulang (subjudul "Dicetak …"). Klasemen bersubjudul "Juara umum per kelompok umur".
- PDF jadwal tetap satu hari per berkas (unduhan per hari), jadi tiap hari otomatis mulai di halaman baru dengan kepalanya.
- Heat dan lintasan: judul babak, keterangan, dan judul heat dipindah ke baris di dalam tabel heat supaya tidak tertinggal sendirian di bawah halaman.
- Judul kolom "BIB" (K248) juga berlaku di Excel tabel atlet dan rekap karena definisi kolomnya dipakai bersama PDF.
- Belum memakai komponen: tautan langkah "Lembar juri" di alur kerja `admin/hasil/babak.php` (tetap A4); tombolnya di halaman Seri dan Juri sudah bermenu.
