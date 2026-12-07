# F15-29 Halaman depan, Bantuan, dan Unduhan ringkas setelah pendaftaran ditutup

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 11, sejajar dengan F15-28 dan F15-34; secepatnya |
| Keputusan | K302, K307 butir 2, K300 butir 3, K175, K42, K227, K245 |

## Tujuan

Selama dan setelah lomba, halaman depan dan Bantuan tidak lagi dipenuhi info pendaftaran yang sudah ditutup, tanggal tidak tampil dua kali, dan semua berkas gambar di Unduhan bisa dilihat langsung.

## Latar

Produksi 7 Desember: halaman depan sekitar 11.400 px (desktop) dan 15.600 px (ponsel); lima KU di Choose Your Race terbuka penuh; jadwal tampil di What's Next dan Key Dates; angka 1.641 atlet dan 190 sekolah tampil di Our Athletes dan di blok "Sudah bergabung"; Bantuan 6.500 px dan 10.500 px dengan "Cara mendaftar" tujuh langkah; Denah venue Seri 2 (WEBP) tanpa tombol Lihat karena `BerkasUnduhan::JENIS_LIHAT` hanya PDF, JPG, JPEG, PNG.

## Hasil

- [ ] **Choose Your Race** (`beranda/_lomba.php`): bila pendaftaran ditutup atau mode arsip, `<details>` isi nomor lomba tiap KU tertutup bawaan (tanpa `open`), ringkasan menulis "Lihat nomor lomba" dengan jumlah nomor; biaya individu, biaya regu, dan catatan biaya tidak ditulis. Selama pendaftaran buka tetap seperti K175 (terbuka, biaya mengikuti sakelar).
- [ ] **Tahap dan tanggal penting digabung** (`beranda/_tahap.php`, `beranda/_jadwal.php`, `beranda.php`): satu bagian berjudul Inggris "What's Next" dengan `<h2>` Indonesia, isinya tahap dari data jadwal acara (yang lewat, Berikutnya disorot, yang akan datang), mendatar di desktop (lg) dan tegak di ponsel, tanpa geser samping. Kotak "Bawa bukti pendaftaran yang sudah dicetak" tetap di bagian ini selama berlaku. Selama pendaftaran buka bagian yang sama berisi tanggal penting (pengganti Key Dates). Tidak ada tanggal yang ditulis dua kali di halaman depan. Tautan dari tombol "Lihat tahap berikutnya" di pembuka dan jangkar lama `#jadwal` serta `#tahap-berikutnya` tetap sampai ke bagian ini.
- [ ] **Angka digabung ke Our Athletes** (`beranda/_angka.php`, `beranda/_tokoh.php`): satu baris angka di Our Athletes berisi atlet, sekolah, kabupaten/kota, nomor lomba, dan atlet per KU (angka `tabular-nums`); blok biru tua "Sudah bergabung" tidak ditulis lagi. Bila belum ada atlet terverifikasi, perilaku sekarang tetap (bagian tidak tampil).
- [ ] **Kartu ajakan pasang aplikasi** di halaman depan dihapus (`beranda.php`, K300 butir 3). Jangan menyentuh `tata_letak/_ajakan_aplikasi.php`, Jadwal, dan Hasil (bagian F15-31 dan F15-32).
- [ ] **Bantuan** (`bantuan/index.php`): setelah pendaftaran ditutup panduan "Cara mendaftar" tidak ditulis; kartu kategori dan daftar tanya-jawab mengurutkan Hari lomba dan Hasil dan juara lebih dulu, lalu kategori pendaftaran. Selama buka tetap seperti sekarang. Pencarian tetap mencari semua tanya-jawab.
- [ ] **Unduhan** (`App\Libraries\BerkasUnduhan`, `beranda/_daftar_unduhan.php`, rute lihat): WEBP dan GIF bisa dilihat (`image/webp`, `image/gif`) di modal seperti JPG/PNG. Jenis dan ukuran berkas tampil kecil di kartu ("PDF · 2,4 MB"), di halaman depan dan `/unduhan`.
- [ ] **Latar kartu KU selebar halaman** (K307 butir 2, `beranda/_kepala.php` sekitar baris 337): gambar `beranda/latar-lintasan.webp` dipindah dari dalam wadah `max-w-screen-xl` ke pembungkus selebar halaman, jadi di layar lebih lebar dari 1280 px latar tidak berhenti di tepi wadah; tampil juga di bawah md dengan gradien terang di atasnya supaya kartu terbaca. Kartu KU tidak diubah. Hanya bagian deret KU yang disentuh di `_kepala.php` (pembuka dirombak F15-40).
- [ ] Mode arsip (F15-03) tetap benar: periksa halaman depan dengan sakelar arsip menyala.
- [ ] Teks baru ditulis dengan skill `bahasa-indonesia-plain`.

## Berkas dan uji

`app/Views/beranda.php`, `app/Views/beranda/_kepala.php` (deret KU saja), `app/Views/beranda/{_lomba,_tahap,_jadwal,_angka,_tokoh,_daftar_unduhan}.php`, `app/Views/bantuan/index.php`, `app/Libraries/BerkasUnduhan.php`, bila perlu `App\Libraries\IsiHalamanDepan` (data saja) dan `BantuanController`. Gaya di `public/aset/tailwind/masukan.css` hanya bagian halaman depan. Jangan menyentuh `tata_letak/publik_tw.php` (F15-30) dan `komponen/tombol.php` (F15-31). Uji: `vendor/bin/phpunit --filter "HalamanDepan|Beranda|Bantuan|Unduhan|ModeArsip"`, `npm run bangun`.

## Selesai bila

Uji lulus, termasuk uji baru: KU tertutup dan tanpa biaya saat ditutup, terbuka saat buka; satu bagian tahap tanpa tanggal ganda; tanpa blok "Sudah bergabung"; Bantuan tanpa Cara mendaftar saat ditutup; WEBP punya tombol Lihat. Tangkapan layar PR halaman depan desktop dan ponsel saat ditutup, dengan tinggi halaman sebelum dan sesudah.

## Catatan

Langkah panel setelah pasang (K302 butir 6): nyalakan "Tampilkan hasil di atas (hari lomba)" dan halaman Jadwal; perbaiki teks tahap "NOMER" dan spasi sebelum tanda baca di data acara.
