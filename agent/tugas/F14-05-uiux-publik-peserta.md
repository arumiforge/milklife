# F14-05 Perbaikan UI/UX publik, wizard, dan halaman Peserta

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Menerapkan saran UI/UX dan aksesibilitas yang tersisa, ketuk untuk menjeda, dan halaman Peserta yang lebih lancar (K237 butir 2, 4, 5, 6; K238; K244).

## Hasil

- [x] `docker/Caddyfile`: aset `/aset/*` dengan kueri `v=` dikirim `Cache-Control: public, max-age=31536000, immutable`; aset lain di `/aset/` `max-age=86400`. `public/.htaccess` mendapat aturan setara bila memungkinkan.
- [x] Wizard (`public/aset/js/pendaftaran/langkah.js` dan view langkah): `tandaiIsian` memberi `aria-invalid="true"` dan menautkan pesan lewat `aria-describedby` (id unik); fokus pindah ke isian salah pertama; butir ringkasan galat menjadi tautan ke isiannya; semua dibersihkan saat galat hilang; isian wajib bertanda `aria-required="true"`.
- [x] Lencana putih di atas oranye memakai `bg-oranye-600` (`pendaftaran/_tertutup.php`, `bantuan/index.php`, dan tempat lain yang sama).
- [x] Kelas tombol kecil di `app/Libraries/Pendaftaran/KelasTampilan.php` paling sedikit `min-h-11`; label menu bawah ponsel 12 px.
- [x] Ketuk untuk menjeda carousel pembuka (`carousel-beranda.js`) dan teks berjalan (`teks-berjalan.js`, `_teks_berjalan.php`): ketuk/klik menjeda dan menjalankan lagi, tanpa tombol, tanda kecil "Dijeda" (bisa dibaca pembaca layar lewat `aria-live` sopan). Berhenti saat ditunjuk/difokus dan kurangi gerak tetap. Pola ini dipakai ulang F14-06; tulis di Catatan pelaksana nama atribut dan fungsinya.
- [x] Halaman Peserta: avatar atlet dihapus dari daftar; saringan (pencarian, KU, jenis kelamin, nomor, sekolah, halaman) bekerja tanpa muat ulang lewat `fetch` ke alamat yang sama yang mengembalikan potongan HTML, alamat diperbarui dengan `history.replaceState` (pencarian) atau `pushState` (pilihan), tombol Kembali memulihkan saringan; tanpa JavaScript tetap formulir biasa. Tombol "Hapus saringan" berbentuk sama dengan tombol sekunder lain, hanya tampil bila ada saringan, dan mengosongkan saringan tanpa muat ulang. Jumlah hasil diumumkan lewat `aria-live`.
- [x] Uji terdampak disesuaikan; halaman dicoba di 1366 px dan 390 px.

## Berkas dan uji

`docker/Caddyfile`, `public/.htaccess`, `public/aset/js/pendaftaran/langkah.js`, view wizard di `app/Views/pendaftaran/`, `app/Views/bantuan/index.php`, `app/Libraries/Pendaftaran/KelasTampilan.php`, `app/Views/tata_letak/_menu_bawah_publik.php`, `public/aset/js/carousel-beranda.js`, `public/aset/js/teks-berjalan.js`, `app/Views/tata_letak/_teks_berjalan.php`, `app/Views/peserta/`, `public/aset/js/peserta.js`, `app/Controllers/PesertaController.php`, `app/Libraries/PesertaPublik.php`. Jangan menyentuh `IlustrasiBeranda.php` (F14-08) dan `beranda/_tokoh.php` (F14-06). Uji `--filter "Peserta|Pendaftaran|Beranda|TeksBerjalan"`.

## Selesai bila

Uji terdampak lulus; saringan Peserta dicoba dengan tombol Kembali dan tanpa JavaScript.

## Catatan

Pesan pemilik 4 Desember 2026: "perbaikan ui ux dan aksesibilitas no 1–7 semua", "jaga carousel ketuk untuk menjeda", "hilangkan avatar atlet di halaman peserta", "perbaiki tampilan tombol hapus saringan, halaman masih ?q=, lebih seamless".

Catatan pelaksana (4 Desember 2026):

- Ketuk untuk menjeda ada di modul bersama `public/aset/js/ketuk-jeda.js`, dimuat `tata_letak/publik_tw.php` (dan halaman admin Teks berjalan) sebelum `carousel-beranda.js` dan `teks-berjalan.js`. Pemakaian: `const jeda = window.KetukJeda.pasang(wadah, { ubah(berhenti), bisa(), tautanMenjedaDulu, tempatTanda, tandaMelayang, letakTanda, kelasTanda })`, hasilnya `{ berhenti(), dijeda(), lepas() }`. `ubah` dipanggil tiap keadaan berubah; `bisa()` mengembalikan false bila sedang tidak bergerak (ketukan diabaikan); `tautanMenjedaDulu: true` membuat ketukan sentuh pertama pada tautan yang bergerak hanya menjeda (ketukan kedua membuka tautan; klik tetikus langsung membuka).
- Atribut di wadah: `data-ketuk-jeda` (terpasang), `data-dijeda` (dijeda karena ketukan), `data-berhenti` (dijeda karena ketukan, ditunjuk tetikus, atau difokus papan ketik `:focus-visible`). CSS cukup memakai `[data-berhenti]`. Tanda "Dijeda" `[data-tanda-jeda]` (`aria-hidden`) hanya tampil saat `data-dijeda`; pengumuman pembaca layar di `[data-pengumuman-jeda]` (`aria-live="polite"`, `sr-only`). Elemen di dalam wadah yang tidak boleh ikut menjeda diberi `data-tanpa-ketuk-jeda`; tautan, tombol, dan isian sudah dikecualikan. Saat kurangi gerak, ketukan diabaikan dan jeda dilepas.
- Teks berjalan: aturan CSS hover/focus-within lama hanya berlaku bila skrip belum terpasang (`.teks-berjalan:not([data-ketuk-jeda])`); tanda Dijeda ditaruh di `[data-teks-berjalan-baris]` (baru di `_teks_berjalan.php`).
- `beranda/_kepala.php`: isi kepala di layar lebar diberi `lg:pointer-events-none lg:*:pointer-events-auto`, karena lapisan isi menutupi carousel sehingga klik dan tunjuk tidak pernah sampai (masalah lama).
- Halaman Peserta: alamat JSON `peserta/data` dihapus. Skrip meminta `/peserta?…` yang sama dengan `X-Requested-With`, pengendali mengembalikan potongan `peserta/_hasil.php` (`Vary: X-Requested-With`, 429 tetap berupa potongan berisi pesan batas). `PesertaPublik::disaring()`, `kueri()`, dan `keterangan()` dipakai bersama halaman utuh dan potongan. `CatatPengunjung` tidak mencatat permintaan skrip. Avatar dan templat kartu dihapus; `AvatarAtlet::data()` dan `pasanganTemplat()` kini hanya dipakai uji.
- Tombol "Hapus saringan" (`komponen('tombol')` varian `kedua`, tautan ke `/peserta`) dipindah ke samping kalimat jumlah hasil `[data-keterangan-peserta]` (`aria-live`); atribut `hidden` saat tanpa saringan.
- Saringan "sekolah" dipenuhi kotak pencarian (nama, sekolah, nomor atlet); tidak ada pilihan sekolah tersendiri.
- Wizard: penanda galat bersama `W.tandaiSalah(sasaran, pesan, umpan)`, `W.lepasSalah(sasaran, umpan)`, dan `W.sasaranFokus(sasaran)` di `langkah.js` (id pesan `galat-isian-N`); tombol kabupaten di ponsel ikut mendapat `aria-describedby` dari pilihannya.
