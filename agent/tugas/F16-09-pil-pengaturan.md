# F16-09 Pil di halaman Pengaturan yang penuh

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 3, setelah F16-02 digabung (berkas `halaman_depan.php`); sejajar dengan F16-05 dan F16-08; dipasang paling awal malam 10 Desember (K317) |
| Keputusan | K325, K317; K247, F14-11, F15-37 |

## Tujuan

Setiap halaman Pengaturan menampilkan satu pekerjaan sekali buka, sehingga admin tidak menggulir panjang melewati formulir yang tidak sedang diurus.

## Latar

Komponen pil `app/Views/komponen/tab.php` (F14-11). Halaman penuh: Halaman depan (7 bagian + 2 sisipan, 8 formulir; ditambah bagian Tombol dan menu dari F16-02), Pengumuman (8 judul, 3 formulir), Cadangan (Unduh, R2, Impor, Otomatis, Riwayat), Buku (Sampul, Kaki halaman, Buku Hasil, Logo kop, Tanda tangan), Pendaftaran (Jadwal, Buka manual, Batas, Ganti atlet), Sobat MilkLife (Tampil di web, Batas pertanyaan, Panel obrolan, Coba sambungan).

## Hasil

- [ ] Pil di bawah judul halaman, alamat `?tab=<kunci>`, pil pertama bawaan; pengendali hanya merender bagian pil aktif; simpan kembali ke pil yang sama (redirect membawa `tab`); galat isian membuka pil tempat isian itu. Tanpa JavaScript tetap jalan. Kunci `tab` yang tidak dikenal = pil pertama.
- [ ] Usulan pembagian (boleh disesuaikan, catat di PR):
  - **Halaman depan**: Gambar dan teks · Tombol dan menu (F16-02) · Bagian lomba · Foto carousel · Peta lokasi · Halaman Peserta dan Jadwal · Tombol WA bila tidak masuk pil lain.
  - **Pengumuman**: Jendela untuk pengunjung · Jendela pengumuman (isi, media, tombol, tampilkan, tampilkan lagi) · Pratinjau.
  - **Cadangan**: Unduh dan impor · R2 · Otomatis · Riwayat.
  - **Buku**: Sampul · Kop dan logo · Kaki dan Buku Hasil · Tanda tangan.
  - **Pendaftaran**: Jadwal dan buka manual · Batas · Ganti atlet.
  - **Sobat MilkLife**: Tampil dan batas · Panel obrolan · Coba sambungan.
- [ ] Tautan lama ke jangkar bagian (misalnya `#formulir-pengumuman`, tautan dari dasbor atau Langkah berikutnya) diarahkan ke pil yang benar.
- [ ] Pil memakai gaya panel yang sama dengan tab menu (K247), tidak bertumpuk dengan baris tab menu di atasnya.

## Berkas dan uji

`app/Views/admin/pengaturan/{halaman_depan,_halaman_peserta,_halaman_jadwal,pengumuman,cadangan,buku,pendaftaran,asisten}.php`, pengendali masing-masing di `app/Controllers/Admin/Pengaturan/` (redirect dengan `tab`), `CarouselController`, `HalamanPesertaController`, `HalamanJadwalController`, `KeputusanPanitiaController` bila bagiannya ikut. Uji: `vendor/bin/phpunit --filter "Pengaturan|Cadangan|Buku|Pengumuman|Asisten|Carousel"`, `npm run bangun`.

## Selesai bila

Uji lulus (setiap pil terbuka, simpan kembali ke pil, galat membuka pil yang benar); tangkapan layar tiap halaman dengan pil.
