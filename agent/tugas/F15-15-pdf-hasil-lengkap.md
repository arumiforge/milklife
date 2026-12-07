# F15-15 PDF Hasil Lengkap bergaya POPDA

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 5; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-14, F15-12 |
| Keputusan | K274, K278 |

## Tujuan

Admin bisa mengunduh satu PDF hasil seluruh lomba dengan bentuk seperti laporan Hasil POPDA Jateng 2026 dan Jateng Open 2026, dengan tim berupa sekolah.

## Contoh acuan

Dua PDF dari pemilik (tidak disimpan di repo; minta lagi bila perlu): "HASIL POPDA JATENG 2026" (37 halaman) dan "HASIL LENGKAP JATENG OPEN 2026" (98 halaman), keluaran Hy-Tek Meet Manager. Ciri: isi Courier New 10 pt berjarak sama; kepala tiga baris (nama kejuaraan, nama acara, stadion dan rentang tanggal) dengan logo kiri dan kanan dan garis `====`; kaki halaman "n | N A M A  A C A R A" Cambria tebal miring berjarak.

## Hasil

- [ ] Huruf **Courier New** dari `font/` lewat `PdfHariLomba::opsiHurufResmi()` (K290); **Caladea** (OFL, sertakan lisensinya) ditambahkan untuk kaki halaman.
- [ ] Sampul dari gambar unggahan (F15-14), lalu per nomor urut lomba: "Event n KU 12 Putri Lari 60 m"; per babak "Hasil – Penyisihan – Rabu 09/12/26 – Kode 113" (kode jadwal per babak, K274 butir 1), kalimat aturan lolos bila ada Q/q.
- [ ] Heat dan lintasan: tabel per heat (PL, BIB, NAMA ATLET, YR, SEKOLAH, WAKTU, Q/q) dengan angin per heat bila diisi, lalu peringkat gabungan semua heat; Final "Hasil gabungan menurut waktu". Start bersama: satu daftar (per kelompok lalu gabungan). Lapangan: RANK, BIB, NAMA, YR, SEKOLAH, MARK (5.03m), lalu tabel percobaan 1–6 dan angin per lompatan; Lompat Tinggi tabel ketinggian O/X/P.
- [ ] Estafet: nama sekolah utuh + regu, prestasi, anggota bernomor "1) Nama YR" di bawahnya.
- [ ] Trilomba: tabel tiap komponen dengan poin, lalu rekap juara (prestasi dan poin per komponen, total).
- [ ] Juara 1–3 tebal; kode DNS, DNF, DQ, NM di kolom prestasi; tanda CR.
- [ ] Nama sekolah utuh, **turun baris** bila melebihi lebar kolom; nama atlet apa adanya (K274 butir 2).
- [ ] Penutup: perolehan medali per KU dan gabungan semua KU (sekolah, Emas, Perak, Perunggu, Total; urutan juknis), kota dan tanggal, "Mengetahui", sampai dua penanda tangan.
- [ ] Hanya babak yang hasilnya terbit; A4 dan F4 (`KertasPdf`); label kolom dari `Istilah::laporan()` bila F15-12 sudah ada.
- [ ] Panel: tombol **Unduh Hasil Lengkap (PDF)** di Hasil lomba. Pembuatan untuk 80-an babak harus selesai dalam batas waktu permintaan; bila tidak, simpan di cache dan buat ulang saat ada hasil yang terbit atau ditarik.

## Berkas dan uji

Pustaka baru (misalnya `App\Libraries\Hasil\HasilLengkapPdf`), view `app/Views/hasil/lengkap_pdf.php`, `app/Libraries/HariLomba/PdfHariLomba.php` (huruf), `public/aset/huruf/` atau folder huruf mPDF, `app/Controllers/Admin/HasilController.php`. Uji: `vendor/bin/phpunit --filter "HasilLengkap|UnduhanHasil|Klasemen"`.

## Selesai bila

Uji lulus; PDF dari data uji berisi semua jenis nomor (lari heat, start bersama, lapangan, Lompat Tinggi, estafet, Trilomba) dan tabel medali; tangkapan halaman dibandingkan dengan contoh POPDA dan dilampirkan di PR.
