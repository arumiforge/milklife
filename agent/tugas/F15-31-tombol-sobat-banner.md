# F15-31 Tombol bersudut, permukaan kartu, Sobat aman, dan banner aplikasi hanya di ponsel

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 13, setelah F15-29, F15-30, F15-32, dan F15-33 digabung (sama-sama menyentuh gaya publik dan kartu ajakan); sejajar dengan F15-35 dan F15-36 |
| Keputusan | K300 butir 1, 2, 3, dan 5; K308; K311; K313; K247, K226, K230, K255, K259 |

## Tujuan

Halaman publik memakai satu bahasa tombol yang rapi dengan batas klik jelas (sapuan kuas hanya di pembuka halaman depan), kartu terasa bersih, tombol Sobat tidak pernah menutupi isi, dan ajakan pasang aplikasi tidak muncul berlebihan di desktop.

## Hasil

- [ ] **Tombol** (`komponen/tombol.php`, `App\Libraries\KelasTombol`, gaya `tombol-utama-berart`): varian `utama` dan `oranye` bersudut 10 px, latar penuh biru tua atau oranye (`oranye-600` untuk teks putih, K237 butir 5), tanpa gambar sapuan kuas; `kedua` putih bergaris abu-abu; `hantu` tanpa garis dengan latar abu-abu muda saat ditunjuk. Tinggi paling sedikit 44 px semua ukuran (K247). Berlaku untuk semua tombol publik, wizard, jendela (K226), banner, panel Bagikan, Unduhan, Cari, Tanya panitia lewat WA.
- [ ] **Sapuan kuas hanya di pembuka halaman depan**: parameter baru, misalnya `'gaya' => 'kuas'`, dipakai hanya oleh tombol di `beranda/_kepala.php` (Cek Pendaftaran/Daftar dan Lihat tahap berikutnya); teks tetap terbaca bila gambar kuas gagal dimuat (K226). Tombol sekunder di atas foto hero memakai latar gelap semi-transparan berkabur dengan garis putih tipis supaya selalu terbaca.
- [ ] **Permukaan**: latar halaman publik abu-abu sangat muda (misalnya `#F8FAFC`), kartu putih dengan garis `gray-200` dan bayangan halus (`shadow-lembut` disamakan), lencana Putra/Putri/Beregu/Mixed berlatar pastel dengan teks pekat (kontras AA), angka statistik, tanggal, dan BIB memakai `tabular-nums`. Huruf (Inter, Barlow Condensed) dan palet tetap (K300 butir 5).
- [ ] **Sobat MilkLife** (`tata_letak/_asisten.php`, gaya dan `asisten.js` atau skrip kecil baru): tombol mengambang lebih kecil (sekitar 56 px di desktop, 48 px di ponsel), berjarak 24 px dari kanan dan bawah (ponsel tetap di atas menu bawah); `main` halaman publik diberi ruang bawah setinggi tombol supaya isi terakhir, tombol Unduh, dan panah tanya-jawab tidak tertutup; saat kaki halaman masuk layar tombol bergeser naik di atas kaki atau memudar (`IntersectionObserver`), sehingga logo kaki tidak tertutup. Animasi K259 dan kurangi gerak tetap.
- [ ] **Ajakan aplikasi** (`tata_letak/_aplikasi_publik.php`, `public/aset/js/aplikasi.js`): banner bawah hanya tampil di layar di bawah lg (ponsel dan tablet); butir Pasang aplikasi di menu (menu Lainnya F15-30 dan laci) tetap. Kartu ajakan di Jadwal dan Hasil dihapus oleh F15-32; di halaman depan oleh F15-29. Bila `_ajakan_aplikasi.php` tidak dipakai lagi setelah keduanya, hapus berkasnya dan ujinya.
- [ ] **Gradasi blok biru** (K311): kelas bersama `latar-gradasi-biru` di `masukan.css` (`linear-gradient(160deg, #021F7B 0%, #123C9C 55%, #1F6FC0 100%)`, warna dasar `#021F7B` sebagai cadangan) menggantikan `bg-primary-900` rata pada permukaan besar saja: kotak Our Athletes (`beranda/_angka.php`), kartu keadaan dan kontak di Bantuan (`bantuan/index.php`), kotak jumlah Cek Pendaftaran (`cek_pendaftaran.php`), pita `pendaftaran/_tertutup.php`, kaki tiga kolom (`publik_tw.php`, hanya kelas latar kaki), dan kotak keadaan di pita fakta bila masih biru tua. Hiasan yang sudah ada di blok itu tetap. Periksa kontras teks putih AA di ujung paling terang. Tombol, lencana, chip, bilah teks berjalan, kepala Sobat, jendela, menu bawah, kepala kapsul, videotron, dan panel admin tidak diberi gradasi.
- [ ] **Placeholder satu baris** (K308): aturan dasar di `masukan.css` (bagian isian sendiri) untuk semua `input` dan `textarea`: `input:placeholder-shown { text-overflow: ellipsis }`, `::placeholder { white-space: nowrap; overflow: hidden; text-overflow: ellipsis }`, dan `textarea:placeholder-shown { white-space: nowrap; overflow: hidden; text-overflow: ellipsis }`, sehingga placeholder yang tidak muat dipotong dengan "…"; teks yang diketik tidak terpotong, textarea berganti baris lagi begitu diisi; periksa kotak tanya Sobat (`rows="1"`, tinggi otomatis di `asisten.js` tetap benar). Perpendek placeholder yang tidak muat utuh di ponsel 360 px dan pindahkan keterangannya ke label atau teks bantuan, paling tidak: `peserta/index.php` (cari peserta, misalnya "Nama, sekolah, atau BIB"), `bantuan/index.php` (misalnya "Contoh: bukti transfer, KU 10"), `admin/hasil/babak.php` ("Boleh kosong" ke label), `admin/pengaturan/cadangan.php` (keterangan kata sandi tersimpan ke teks bantuan), dan `pendaftaran/_laci_bantuan.php` bila tidak muat. Catatan Daftar ulang dikerjakan F15-35. Cari placeholder panjang lain dengan `grep -rnE "placeholder" app/Views public/aset/js` dan periksa di panel pada isian sempit.
- [ ] **Keterangan terlipat** (K313): pakai partial `seri/_keterangan.php` dari F15-33. Di halaman publik yang tidak dikerjakan F15-32 dan F15-33 (hasil satu nomor `hasil/nomor.php`, halaman depan selain pembuka F15-40, Bantuan, Unduhan, Cek Pendaftaran, Rekor, Galeri, ringkasan publik), teks penjelasan panjang dibungkus pembuka kecil **Keterangan** (`<details>` tertutup bawaan, gaya sama dengan yang dipakai F15-32 dan F15-33; bila sudah ada komponen bersama, pakai itu). Label satu baris, pesan keadaan kosong, dan peringatan mendesak tetap terlihat. Uji: penjelasan berada di dalam `<details>` tanpa atribut `open`.
- [ ] **Kaki bergradasi** (K311, sisa F15-30): `.kaki-publik` di `masukan.css` memakai `latar-gradasi-biru`.
- [ ] Katalog tampilan admin (`admin/gaya`) diperbarui untuk tombol baru.

## Berkas dan uji

`app/Views/komponen/tombol.php`, `app/Libraries/KelasTombol.php`, `app/Views/beranda/_kepala.php` (hanya parameter tombol), kelas latar saja di `app/Views/{beranda/_angka,bantuan/index,cek_pendaftaran,pendaftaran/_tertutup}.php`, `app/Views/tata_letak/{_asisten,_aplikasi_publik}.php`, `public/aset/js/{asisten,aplikasi}.js`, `public/aset/tailwind/masukan.css` (tombol, kartu, lencana, Sobat, placeholder isian), teks placeholder saja di `app/Views/{peserta/index,bantuan/index,admin/hasil/babak,admin/pengaturan/cadangan,pendaftaran/_laci_bantuan}.php`, `app/Views/admin/gaya*`. Jangan menyentuh `publik_tw.php` kecuali kelas latar `body`/`main` dan kelas latar kaki (K311), dan jangan menyentuh view Jadwal, Hasil, Peserta (F15-32) selain teks placeholder. Uji: `vendor/bin/phpunit --filter "Tombol|KelasTombol|Komponen|Asisten|Aplikasi|HalamanPublik"`, `npm run bangun`.

## Selesai bila

Uji lulus (uji yang mengharapkan kelas kuas pada semua tombol utama diubah ke aturan baru: kuas hanya di pembuka); tangkapan layar PR: halaman depan, Unduhan, kontak halaman depan, wizard langkah 1, ujung halaman dengan Sobat dan kaki, Our Athletes dan kartu Bantuan bergradasi, serta cari Peserta, cari Bantuan, dan kotak tanya Sobat dengan placeholder di ponsel 360, di desktop 1440 dan ponsel 390.

## Catatan

Tombol panel admin tidak berubah bentuk kecuali yang memakai varian sama dan memang tampil kuas; periksa panel setelah perubahan `KelasTombol`.
