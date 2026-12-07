# F15-24 Format waktu gaya panitia di semua keluaran

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba, pengecualian K260 butir 1) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 8, sejajar dengan F15-23; harus terpasang sebelum lomba 9 Desember 07.00 |
| Keputusan | K296 (butir 8), K124, K172 butir 5, K197, K294, K295 |

## Tujuan

Waktu lari ditulis seperti slide panitia di semua tempat: `7,30` di bawah satu menit dan `03'38"25` mulai satu menit, kecuali Buku Hasil dan lembar resmi yang tetap memakai format sekarang.

## Latar

Sekarang `Prestasi::tulis()` (`app/Libraries/Hasil/Prestasi.php`) menulis `12,34` dan `2:05,10`; `tulisTangan()` dan `tulisSeperseribu()` menulis turunannya. `BukuHasil::tulisPrestasi()` mengubah teks itu menjadi gaya contoh (`1:05.20`) dengan mengganti koma; lembar resmi web (F15-16) memakai gaya yang sama.

## Hasil

- [ ] Format baru (K296 butir 8), satu tempat di `Prestasi`: di bawah 60 detik `7,30`, `10,09` (tanpa nol depan); mulai 60 detik menit dua angka + `'` + detik dua angka + `"` + perseratus, tanpa spasi: `01'09"71`, `03'38"25`, `12'05"30` (menit di atas 99 ditulis apa adanya). Waktu tangan satu desimal: `12,4`, `01'02"4`. Seperseribu: `10,091`, `01'09"713`. Jarak dan poin tidak berubah (jarak tanpa satuan di tempat yang sekarang tanpa satuan).
- [ ] Format lama tetap tersedia (misalnya parameter gaya atau metode `tulisResmi()`) dan dipakai **hanya** Buku Hasil (`BukuHasil`, PDF semua hari dan per hari) dan lembar resmi (`LembarResmi`, web `hasil/<id>` tampilan resmi dan `hasil/lengkap`), sehingga keluaran keduanya tidak berubah sama sekali (uji pembanding).
- [ ] Semua keluaran lain memakai format baru: halaman hasil publik tampilan biasa, klasemen, kotak hasil halaman depan, panel admin (hasil, isian wasit, rekap, analitik, rekor), videotron dan JSON-nya, flyer JPG, Rekap UPP, Buku Acara bila menulis waktu, PDF hasil dan daftar heat biasa, dan Excel (sebagai teks). Cari semua pemanggil `Prestasi::tulis*` dan penulisan waktu sendiri di view, PDF, Excel, dan JavaScript.
- [ ] Penguraian (`Prestasi::urai`, `uraiWaktuRinci`) menerima format lama dan baru: `3:38,25`, `3.38,25`, `03'38"25`, `3'38"25`, `3'38''25`, petik miring ponsel (`’ ” ′ ″`), dengan atau tanpa spasi, dan detik saja `7,30`/`7.30`. Pesan galat dan contoh isian (`Rekor::contohPrestasi`, placeholder isian wasit dan rekor) menyebut format baru, misalnya "misalnya 12,34 atau 01'05"10".
- [ ] JavaScript yang membaca atau mengurutkan teks waktu (`public/aset/js/tabel-admin.js`, `admin-wasit.js`, `admin-rekor.js`, `analitik.js`, dan lainnya yang ditemukan) memahami format baru; pengurutan tabel admin tetap benar.
- [ ] Nilai tersimpan tidak berubah (perseratus/seperseribu detik bilangan bulat); tanpa migrasi.
- [ ] Uji unit `Prestasi` untuk semua contoh di atas (tulis dan urai, termasuk waktu tangan dan seperseribu, batas 59,99 dan 60,00), uji pembanding Buku Hasil dan lembar resmi tidak berubah, dan uji yang memeriksa teks waktu lama disesuaikan.
- [ ] Panduan dan tanya-jawab yang mencontohkan cara menulis waktu disesuaikan bila ada (cari `2:05` dan `1:0` di `dokumen/final/` dan data tanya-jawab bawaan; teks yang sudah tersimpan di basis data tidak diubah kecuali lewat `data:sesuaikan` yang sudah ada polanya).

## Berkas dan uji

`app/Libraries/Hasil/{Prestasi,BukuHasil,LembarResmi,Rekor,HasilLomba,TabelSkor,Percobaan,LompatTinggi,RekapUpp}.php`, `app/Libraries/Panel/AnalitikHasil.php`, unduhan Excel dan PDF di `app/Libraries/Hasil/Unduhan*.php`, view hasil dan panel, `public/aset/js/*.js` yang membaca waktu. Jangan mengubah gaya videotron (`app/Views/layar/`, `layar.js`, milik F15-23). Uji: `vendor/bin/phpunit --filter "Prestasi|BukuHasil|LembarResmi|Rekor|Hasil|Unduhan|Wasit"`, `npm run bangun`; CI menjalankan semuanya.

## Selesai bila

Uji lulus; tangkapan layar di PR: hasil publik 1000 m (`03'38"25`) dan 60 m (`7,30`), isian wasit menerima `3:38,25` dan `03'38"25`, satu halaman Excel, dan Buku Hasil yang tetap `3:38.25`.

## Catatan

Keputusan wawancara 7 Desember 2026: "Menit dua angka" dan "Semua kecuali Buku Hasil dan lembar resmi" (K296).
