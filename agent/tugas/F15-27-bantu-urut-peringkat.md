# F15-27 Bantu urut peringkat di Isian wasit

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba, pengecualian K260 butir 1) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 9c, setelah F15-26 digabung; harus terpasang sebelum lomba 9 Desember 07.00 |
| Keputusan | K299, K197, K223, K272, K239 |

## Tujuan

Wasit tidak lagi salah mengurutkan peringkat karena mengurutkan sendiri. Sistem mengisi peringkat dari urutan prestasi dan memeriksa peringkat sebelum disimpan, tetapi rekap wasit tetap hasil final: wasit bisa mengubah peringkat dan tetap menyimpannya.

## Latar

Alurnya: juri mengisi lembar kertas, wasit merekap semua lembar juri menjadi satu lembar wasit, lalu hasil rekap diisi di web (K223). Sejak K197 sistem menyimpan peringkat persis seperti diisi dan tidak mengurutkan. Peringkat diketik manual di kartu atlet Isian wasit (`admin/wasit/babak/<id>`, `app/Views/admin/wasit/babak.php`, `aset/js/admin-wasit.js`, simpan per heat `IsianWasit::simpanSeri()`) dan di isian hasil admin (`admin/hasil/babak/<id>`, `app/Views/admin/hasil/babak.php`, satu formulir semua baris, `HasilLomba::simpanHasil()`). Babak berperingkat gabungan (`peringkat_gabungan` dari `SeriLintasan::babak()`, `CaraStart::peringkatGabungan()`: Final beberapa heat, start bersama beberapa kelompok, K272 butir 3) diberi catatan bahwa peringkat diisi gabungan. Kode yang tanpa peringkat: `Peringkat::tanpaPeringkat()` (DNS, DNF, DQ, NM); r tetap dinilai (`Peringkat::TETAP_DINILAI`). Prestasi disimpan dalam satuan terkecil (`Prestasi`); urutan menurut jenis hasil ada di `JenisHasil`.

## Hasil

- [ ] Satu kelas murni (misalnya `app/Libraries/Hasil/UrutPeringkat.php`): dari baris satu heat atau satu babak (prestasi, keterangan, urutan tiba, jenis hasil), kembalikan peringkat usulan per baris dan daftar baris berprestasi sama. Aturan: nomor waktu tercepat dulu; jarak, tinggi, poin, dan multi-lomba (total poin Trilomba) terbesar dulu; DNS/DNF/DQ/NM tanpa peringkat; r berperingkat menurut prestasinya; baris tanpa prestasi dan tanpa kode tidak diberi peringkat. Prestasi sama: nomor waktu diurutkan menurut Kedatangan (yang kosong atau sama tetap berperingkat sama); nomor lapangan dan poin berperingkat sama (1, 2, 2, 4) dan ditandai.
- [ ] Isian wasit: tombol **Isi peringkat dari prestasi** di setiap heat; pada babak berperingkat gabungan satu tombol mengurutkan semua heat atau kelompok di halaman sekaligus dan mengisi peringkat gabungan (Penyisihan tetap per heat). Peringkat yang terisi bisa diubah sebelum disimpan; kartu dengan prestasi sama diberi tanda yang jelas ("Prestasi sama, tentukan peringkatnya"). Isian di ponsel tetap 1 kartu per baris. Logika urut di peramban sama dengan kelas murni (uji keduanya dengan contoh yang sama).
- [ ] Isian hasil admin: tombol dan tanda yang sama di formulir hasil babak.
- [ ] Saat menyimpan (Isian wasit per heat dan isian hasil admin), bila peringkat yang diisi berbeda dari urutan prestasi, tampil dialog sebelum dikirim: "Peringkat berbeda dari urutan prestasi:" lalu daftar singkat atlet (nama, peringkat diisi, peringkat menurut prestasi), dengan tombol **Tetap simpan** dan **Periksa lagi**. Tetap simpan menyimpan apa adanya. Tanpa skrip: server tidak menolak, halaman sesudah simpan menampilkan pemberitahuan yang sama. Prestasi sama yang diberi peringkat berbeda bukan perbedaan.
- [ ] Teks di Isian wasit dan isian hasil admin: ganti "Sistem menyimpan persis seperti yang diisi dan tidak menghitung peringkat" dengan penjelasan singkat bahwa tombol membantu mengurutkan dan peringkat yang disimpan adalah keputusan wasit. Ikuti `.claude/skills/bahasa-indonesia-plain/SKILL.md`, tanpa teks teknis (K297).
- [ ] Hasil yang sudah tersimpan tidak diubah sendiri; tidak ada migrasi.
- [ ] PETA-KODE diperbarui (baris Isian wasit dan hasil lomba). ATURAN sudah memuat K299, ubah hanya bila ada aturan yang berubah saat dikerjakan.
- [ ] Uji: unit kelas murni (waktu, jarak, poin, multi-lomba, DNS/DNF/DQ/NM, r, waktu sama dengan dan tanpa Kedatangan, jarak sama, baris kosong); fitur Isian wasit dan isian hasil admin (tombol ada, babak gabungan bertombol gabungan, simpan dengan peringkat berbeda tetap tersimpan dan tampil pemberitahuan tanpa skrip); peramban (`npm run uji:layar` atau uji Playwright yang ada): tombol mengisi peringkat dan dialog Tetap simpan/Periksa lagi muncul.

## Berkas dan uji

`app/Libraries/Hasil/{IsianWasit,HasilLomba,Peringkat}.php` (baca, ubah seperlunya), kelas baru di `app/Libraries/Hasil/`, `app/Controllers/Admin/{WasitController,HasilController}.php`, `app/Views/admin/wasit/babak.php`, `app/Views/admin/hasil/babak.php`, `public/aset/js/admin-wasit.js`, skrip baru bersama bila perlu (daftarkan sesuai PETA-KODE). Jangan mengubah tampilan publik, videotron, PDF, dan Buku Hasil. Uji: `vendor/bin/phpunit --filter "Wasit|HasilLomba|Peringkat|UrutPeringkat"`, `npm run bangun`; CI menjalankan semuanya.

## Selesai bila

Uji lulus; tangkapan layar di PR (data karangan, tanpa catatan teknis): Isian wasit sebelum dan sesudah tombol ditekan (layar lebar dan ponsel), tanda prestasi sama, dialog peringkat berbeda, dan isian hasil admin dengan tombol.

## Catatan

Pesan pemilik 7 Desember 2026 (K299): "cek aturan wasit, wasit menerima lembar dari juri, lalu wasit merekap semua lembar dari juri jadi 1 lembar, dan kemudian input hasil rekap di web, hasil rekap dari wasit final, namun sistem membantu membuat urutan rank biar keputusan wasit minim kesalahan pengurutan karena manual". Wawancara: tombol dan peringatan; waktu sama menurut Kedatangan, lapangan sama berperingkat sama; tanya dulu lalu simpan; gabungan semua heat; di Isian wasit dan isian hasil admin; sebelum lomba. F15-22 menyentuh panel hasil juga, jadi dikerjakan setelah F15-27 digabung.
