# F15-28 Daftar videotron ringkas: tab hari, cari, satu baris per acara, pratinjau saat diminta

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 11, sejajar dengan F15-29 dan F15-34; secepatnya, sebaiknya terpasang sebelum lomba 9 Desember 07.00 |
| Keputusan | K301, K300, K296 butir 7, K280 |

## Tujuan

Operator videotron menemukan slide acara yang sedang berjalan dalam beberapa detik: daftar `/layar` hanya menampilkan satu hari, bisa dicari, satu acara satu baris, dan tidak memuat ratusan gambar kecil.

## Latar

Produksi 7 Desember: 787 tautan slide di satu halaman, tinggi sekitar 48.000 px (desktop) dan 128.000 px (ponsel). Setiap tautan punya gambar kecil `iframe` (F15-23) yang dipasang saat digulir lewat `IntersectionObserver` dan tidak pernah dilepas, jadi menggulir sampai bawah memasang ratusan halaman slide di peramban operator.

## Hasil

- [ ] Bagian **Per hari dan acara** punya tab hari (Rabu–Sabtu, gaya tab hari publik yang ada). Bawaan: hari ini bila tanggal hari lomba, selain itu hari pertama. Tab terpilih ada di alamat (`#hari-<tanggal>` atau `?hari=<tanggal>`) dan bisa dibagikan; pindah tab tidak memuat ulang halaman.
- [ ] Kotak **Cari acara** (kode, nama nomor, KU, putra/putri; tanpa huruf besar/kecil) menyaring acara di tab aktif seketika; bila ada teks cari, semua hari ikut dicari dan hasilnya diberi nama hari. Keadaan kosong "Tidak ada acara yang cocok." Tombol **Sekarang** memilih tab hari ini dan menggulir ke acara dengan jam terdekat sebelum atau sama dengan jam sekarang (WIB), lalu menyorotnya sebentar; tidak tampil di luar hari lomba.
- [ ] **Satu acara satu baris**: jam, kode, nama nomor, KU, babak, lalu dua kelompok tombol kecil bernomor (nomor urut tampilan seperti sekarang): **Daftar atlet** (Heat 1, Heat 2, … atau 1/3, 2/3, …) dan **Hasil** (Hasil heat 1, …, Gabungan 1/3, …). Tombol membuka slide di tab baru; tombol Salin alamat tetap (ikon). Di ponsel baris boleh membungkus, tanpa geser samping. Bagian Per sesi, Klasemen, Kelompok umur dan nomor lomba, dan Papan putar memakai baris ringkas yang sama.
- [ ] **Pratinjau hanya saat diminta**: saat halaman dibuka dan digulir tidak ada `iframe` sama sekali. Tombol **Pratinjau** per acara membuka gambar kecil slide acara itu (rasio dari Pengaturan > Videotron, `?pratinjau=1` seperti F15-23); menutupnya melepas bingkai. Paling banyak satu acara terbuka sekaligus (membuka acara lain menutup yang lama).
- [ ] Tanpa JavaScript: semua hari tampil bersusun dengan tautan teks, tanpa pratinjau.
- [ ] Alamat slide, nomor urut tampilan, isi slide, dan sakelar `Videotron.tampil` tidak berubah (K280). Petunjuk "Cara memakai di videotron" dan teks pembuka disesuaikan (tab hari, cari, Sekarang, Pratinjau) dengan skill `bahasa-indonesia-plain`.
- [ ] Ukuran halaman: di data uji dengan 87 acara, HTML `/layar` tidak berisi `iframe` dan tinggi tab satu hari di desktop 1440 px paling tinggi sekitar 3 layar.

## Berkas dan uji

`app/Views/layar/daftar.php`, `public/aset/js/layar-daftar.js`, bila perlu `App\Libraries\Hasil\TampilanVideotron::daftar()` (hanya menambah data, misalnya tanggal ISO per hari), gaya daftar di `public/aset/tailwind/masukan.css` (bagian sendiri, jangan menyentuh gaya kepala dan tombol yang dikerjakan F15-30 dan F15-31). Jangan mengubah `app/Views/layar/index.php` dan `public/aset/js/layar.js` (slide). Uji: `vendor/bin/phpunit --filter "TampilanVideotron|PapanVideotron|Layar"`, `npm run uji:layar` bila ada pemeriksaan daftar, `npm run bangun`.

## Selesai bila

Uji lulus, termasuk uji baru: HTML daftar tanpa `iframe`, tab hari bawaan sesuai tanggal (tanggal dibekukan di uji), setiap slide tetap punya tautan dan nomor urut yang sama dengan sebelumnya. Tangkapan layar PR (desktop 1440 dan ponsel 390): tab satu hari, hasil cari, satu acara dengan pratinjau terbuka.

## Catatan

Tautan `/layar` yang sudah dibagikan ke vendor tetap sama; setelah pasang, cukup beri tahu operator soal tab hari, Cari, dan tombol Sekarang.
