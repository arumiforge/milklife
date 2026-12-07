# F15-15 Buku Hasil (Hasil Lengkap) bergaya contoh POPDA

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026; digabung dengan F15-21 7 Desember 2026 (K294) |
| Mulai dikerjakan | Gelombang 5; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-14 (angin dan O/X/P), F15-12 (Istilah), F15-18 (Pengaturan > Buku, kaki, sampul, Caladea, dan hitung Hal. bersama) |
| Keputusan | K274, K278, K285, K294 |

## Tujuan

Admin mengunduh **Buku Hasil**: satu PDF hasil seluruh lomba dengan bentuk seperti contoh Hasil POPDA Jateng 2026 dan Hasil Lengkap Jateng Open 2026, dengan tim berupa sekolah. Ini satu-satunya dokumen hasil; Buku Hasil berbingkai Buku Acara (F15-21 lama) tidak dibuat (K294).

## Contoh acuan

Dua PDF dari pemilik (tidak disimpan di repo; minta lagi bila perlu): "HASIL POPDA JATENG 2026" (37 halaman) dan "HASIL LENGKAP JATENG OPEN 2026" (98 halaman), keluaran Hy-Tek Meet Manager, kertas Letter. Ciri:

- Halaman 1 sampul gambar penuh; kaki tetap tampil di sampul.
- Kop tiga baris tebal rata tengah (nama kejuaraan, nama acara, "STADION … - Rabu 02/09/26 to Jum'At 04/09/26") dengan logo kiri dan kanan, lalu garis `====`, **hanya sekali** di halaman isi pertama.
- Kaki "2 | P O P D A  J A T E N G  A T L E T I K  2 0 2 6" rata kiri, tebal miring berspasi, garis tipis di atasnya, tanpa jumlah halaman (POPDA Cambria, Jateng Open Courier New).
- Isi Courier New 10 pt berjarak sama, bersambung; antar-nomor dipisah garis `====`.
- "Event 1 SD Putra 60 Meter" / "Hasil - Babak I - Rabu 02/09/26" / "8 Advance: Top 1 Each Heat Plus Next 5 Best Times"; heat: PL, BIB, NAMA ATLET, YR, TEAM, TIME Q/q dengan "Wind Reading:" per heat; gabungan RANK; Final "Compiled By Time"; juara 1–3 tebal; tanpa prestasi peringkat "-" dan DNS/DNF/DQ/ND.
- Lapangan: RANK, BIB, NAMA, YR, TEAM, MARK "5.03m", lalu "Field Event Series" percobaan 1st–6th, FOUL, BEST, PL, angin di bawah tiap lompatan; Lompat Tinggi tabel ketinggian (cm) O/X/P.
- Estafet: per heat tim saja; gabungan RANK, singkatan, nama tim, waktu, anggota "1) Nama YR" dua per baris.
- Trilomba: "#1 60 Meter" TIME PTS, "#2 Lompat Jauh" MARK PTS, "#3 Tolak Peluru", lalu "Hasil Juara Trilomba" (prestasi per komponen dengan poin dalam kurung, total).
- Penutup: tabel medali (TEAM, GOLD, SILVER, BRONZE, TOTAL) urut emas, perak, perunggu; "Semarang, 4 September 2026 / Mengetahui / Technical Delegate" dengan gambar tanda tangan pindaian di atas nama (POPDA satu, Jateng Open dua).

## Yang berbeda dari contoh (K294)

- Kertas **A4 atau F4** (`KertasPdf`, K287), bukan Letter.
- **Daftar isi per nomor dengan Hal.** setelah sampul (contoh tidak punya).
- Judul babak memuat **kode jadwal**: "Hasil – Penyisihan – Rabu 09/12/26 – Kode 113" (K274 butir 1).
- Nama atlet apa adanya, nama sekolah **utuh dan turun baris** (tidak dipotong); estafet nama sekolah utuh + regu (A, B), **tanpa singkatan**.
- Penutup memuat **perolehan medali per KU saja**, tanpa tabel gabungan semua KU.
- Label kolom dan kalimat (RANK/Peringkat, Compiled By Time/hasil gabungan menurut waktu, aturan lolos, MEDAL COUNT/Perolehan medali) dari `Istilah::laporan()`, bawaan paket Indonesia.

## Hasil

- [ ] Huruf **Courier New** dari `font/` lewat `PdfHariLomba::opsiHurufResmi()` (K290); **Caladea** untuk kaki halaman sudah ditambahkan F15-18.
- [ ] Kaki dan sampul memakai komponen bersama dari F15-18 (kaki "n | N A M A  A C A R A" rata kiri, tebal miring berspasi, garis tipis di atasnya, tanpa jumlah halaman; teks kaki dari Pengaturan > Buku); tidak disalin.
- [ ] Halaman 1 sampul Buku Hasil dari gambar unggahan (Pengaturan > Buku, F15-18); bila belum diunggah, tanpa sampul.
- [ ] Daftar isi per nomor dengan Hal. (dua lintasan render seperti Buku Acara); babak yang hasilnya belum terbit ditulis "belum terbit" di samping nomornya.
- [ ] Kop tiga baris tebal rata tengah dengan logo kiri dan kanan (unggahan Pengaturan > Buku, logo kosong tidak dicetak) dan garis `====`, sekali di halaman isi pertama.
- [ ] Per nomor urut lomba (per KU lalu kategori, semua babak satu nomor berkumpul, bukan urut jam; pengecualian K284 butir 2): "Event n KU 12 Putri Lari 60 m", dipisah garis `====`; per babak "Hasil – Penyisihan – Rabu 09/12/26 – Kode 113", kalimat aturan lolos bila ada Q/q. Babak yang belum terbit tidak dicetak.
- [ ] Heat dan lintasan: tabel per heat seperti contoh (PL urut peringkat, BIB, NAMA ATLET, YR, SEKOLAH, WAKTU, Q/q; tanpa kolom lintasan) dengan angin per heat bila diisi, lalu peringkat gabungan semua heat (RANK); Final "Hasil gabungan menurut waktu". Start bersama: satu daftar (per kelompok lalu gabungan). Lapangan: RANK, BIB, NAMA, YR, SEKOLAH, MARK (5.03m), lalu tabel percobaan 1–6 dan angin per lompatan bila diisi; Lompat Tinggi tabel ketinggian O/X/P.
- [ ] Estafet dan nomor beregu: nama sekolah utuh + regu, prestasi, anggota "1) Nama YR" dua per baris di bawahnya.
- [ ] Trilomba: tabel tiap komponen dengan poin, lalu rekap juara (prestasi dan poin per komponen, total).
- [ ] Juara 1–3 tebal; tanpa prestasi peringkat "-" dan kode DNS, DNF, DQ, NM di kolom prestasi; tanda CR.
- [ ] Nama sekolah utuh, **turun baris** bila melebihi lebar kolom; nama atlet apa adanya (K274 butir 2).
- [ ] Penutup: **perolehan medali per KU** (sekolah, Emas, Perak, Perunggu, Total; urutan juknis), kota dan tanggal, "Mengetahui", sampai dua penanda tangan (jabatan, nama) dengan **gambar tanda tangan bila diunggah**, ruang kosong untuk tanda tangan basah bila tidak.
- [ ] Hanya babak yang hasilnya terbit; unduh semua hari atau satu hari (babak di hari itu); A4 dan F4 (`KertasPdf`); label kolom dari `Istilah::laporan()`.
- [ ] Panel: tombol **Unduh Buku Hasil** (admin) di Hasil lomba, di samping **Unduh Buku Acara** dari F15-18. Pembuatan untuk 80-an babak harus selesai dalam batas waktu permintaan; bila tidak, simpan di cache dan buat ulang saat ada hasil yang terbit atau ditarik.

## Berkas dan uji

Pustaka baru (misalnya `App\Libraries\Hasil\BukuHasil`), view `app/Views/hasil/buku_hasil_pdf.php`, komponen bingkai F15-18 (dibaca dan dipakai), `app/Libraries/HariLomba/PdfHariLomba.php` (huruf), folder huruf mPDF, `app/Libraries/Hasil/HasilLomba.php` (dibaca), `app/Controllers/Admin/HasilController.php`, `app/Config/Routes.php`. Uji: `vendor/bin/phpunit --filter "BukuHasil|UnduhanHasil|Klasemen|BukuResmi"`: hanya babak terbit, daftar isi menandai "belum terbit", kolom Hal. benar, setiap Cara start dan nomor beregu tampil, medali per KU, tanda tangan gambar dan kosong.

## Selesai bila

Uji lulus; PDF dari data uji berisi semua jenis nomor (lari heat, start bersama, lapangan, Lompat Tinggi, estafet, Trilomba), daftar isi, dan tabel medali per KU; tangkapan halaman dibandingkan dengan contoh POPDA dan dilampirkan di PR.
