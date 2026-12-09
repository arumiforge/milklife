# F17-33 Halaman publik lebih ringkas, videotron rapi, buku A4

| | |
|---|---|
| Tahap | 17 — Lomba berjalan |
| Dibuat | 9 Desember 2026 |

## Tujuan

Halaman publik cukup judul dan data tanpa teks keterangan, juara tampil sebagai kolom rapi, videotron seperti daftar yang rapi, dan buku PDF A4 konsisten tanpa judul yang terpisah dari isinya (K359).

## Hasil

- [x] Videotron `/layar`: daftar operator berupa tabel berkepala kolom (Jam, Kode, Acara, Daftar atlet, Hasil); tautan "Hasil" atau "Hasil gabungan", tanpa "1/1".
- [x] Slide videotron: satu panel biru tua bergaris tipis, tanpa judul kolom dan tanpa kotak berwarna.
- [x] Slide videotron: heat kecil tipis di bawah judul, nomor regu hanya nama regu, slide 1–6 baris tanpa bilah kosong dengan baris dan huruf lebih besar, kolom angka lebih sempit, perpindahan slide baris demi baris.
- [x] Juara di Hasil dan halaman depan: kolom Peringkat (angka 1–3) | Nama | Sekolah.
- [x] Tanpa waktu terbit, tanpa hitungan dalam kurung, tanpa catatan "pertandingan masih berlangsung" di web publik; keadaan "sementara" kecil miring tipis di kanan judul; penjelasannya di Bantuan (tanya-jawab bawaan).
- [x] Tombol berteks di web publik tanpa ikon (tombol ikon saja tetap berikon; panel tidak berubah); deret tombol ikon halaman depan diganti dua tombol berteks.
- [x] Garis berwarna dan garis kiri di halaman publik diganti garis abu tipis atau dihapus.
- [x] Teks keterangan di halaman publik dihapus, cukup judul (termasuk cara memakai di `/layar`); tanya-jawab bawaan baru untuk arti Q dan q.
- [x] Buku Acara: nomor beregu satu baris per regu, tanpa anggota.
- [x] Buku Acara, Buku Hasil, dan Buku Lomba A4: ukuran huruf konsisten, judul tidak terpisah dari isinya di halaman berikutnya.

## Berkas dan uji

`app/Views/layar/daftar.php`, `public/aset/js/layar.js`, `public/aset/tailwind/masukan.css`, `app/Libraries/Hasil/TampilanVideotron.php`, `app/Views/hasil/_juara_kartu.php`, `app/Views/hasil/index.php`, `app/Views/beranda/_hasil.php`, `app/Views/komponen/tombol.php`, `app/Views/tata_letak/_judul_editorial.php`, `app/Views/admin/buku_acara_pdf/_acara.php`, `app/Libraries/Bantuan/FaqBawaan.php`, dan halaman publik lain.

`vendor/bin/phpunit --filter 'TampilanVideotron|Hasil|Klasemen|HalamanDepan|HalamanPublikSeragam|AlurMenyeluruh|BukuAcara|BukuHasil|BukuLomba|KomponenTampilan|Jadwal|Seri|Ringkasan|Faq'`, `npm run uji:layar`.

## Selesai bila

Uji di atas lulus, `npm run uji:layar` lulus, dan tangkapan layar halaman depan, Hasil, Klasemen, `/layar`, dan slide videotron tampak rapi.

## Catatan

- Tanya-jawab bawaan baru ("sementara" di klasemen) hanya masuk ke pemasangan baru atau tabel `faq` kosong; di produksi admin menambahkannya di Pengaturan > Bantuan bila perlu.
