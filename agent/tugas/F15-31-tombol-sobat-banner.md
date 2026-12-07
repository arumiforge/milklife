# F15-31 Tombol bersudut, permukaan kartu, Sobat aman, dan banner aplikasi hanya di ponsel

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 13, setelah F15-29, F15-30, F15-32, dan F15-33 digabung (sama-sama menyentuh gaya publik dan kartu ajakan); sejajar dengan F15-35 dan F15-36 |
| Keputusan | K300 butir 1, 2, 3, dan 5; K247, K226, K230, K255, K259 |

## Tujuan

Halaman publik memakai satu bahasa tombol yang rapi dengan batas klik jelas (sapuan kuas hanya di pembuka halaman depan), kartu terasa bersih, tombol Sobat tidak pernah menutupi isi, dan ajakan pasang aplikasi tidak muncul berlebihan di desktop.

## Hasil

- [ ] **Tombol** (`komponen/tombol.php`, `App\Libraries\KelasTombol`, gaya `tombol-utama-berart`): varian `utama` dan `oranye` bersudut 10 px, latar penuh biru tua atau oranye (`oranye-600` untuk teks putih, K237 butir 5), tanpa gambar sapuan kuas; `kedua` putih bergaris abu-abu; `hantu` tanpa garis dengan latar abu-abu muda saat ditunjuk. Tinggi paling sedikit 44 px semua ukuran (K247). Berlaku untuk semua tombol publik, wizard, jendela (K226), banner, panel Bagikan, Unduhan, Cari, Tanya panitia lewat WA.
- [ ] **Sapuan kuas hanya di pembuka halaman depan**: parameter baru, misalnya `'gaya' => 'kuas'`, dipakai hanya oleh tombol di `beranda/_kepala.php` (Cek Pendaftaran/Daftar dan Lihat tahap berikutnya); teks tetap terbaca bila gambar kuas gagal dimuat (K226). Tombol sekunder di atas foto hero memakai latar gelap semi-transparan berkabur dengan garis putih tipis supaya selalu terbaca.
- [ ] **Permukaan**: latar halaman publik abu-abu sangat muda (misalnya `#F8FAFC`), kartu putih dengan garis `gray-200` dan bayangan halus (`shadow-lembut` disamakan), lencana Putra/Putri/Beregu/Mixed berlatar pastel dengan teks pekat (kontras AA), angka statistik, tanggal, dan BIB memakai `tabular-nums`. Huruf (Inter, Barlow Condensed) dan palet tetap (K300 butir 5).
- [ ] **Sobat MilkLife** (`tata_letak/_asisten.php`, gaya dan `asisten.js` atau skrip kecil baru): tombol mengambang lebih kecil (sekitar 56 px di desktop, 48 px di ponsel), berjarak 24 px dari kanan dan bawah (ponsel tetap di atas menu bawah); `main` halaman publik diberi ruang bawah setinggi tombol supaya isi terakhir, tombol Unduh, dan panah tanya-jawab tidak tertutup; saat kaki halaman masuk layar tombol bergeser naik di atas kaki atau memudar (`IntersectionObserver`), sehingga logo kaki tidak tertutup. Animasi K259 dan kurangi gerak tetap.
- [ ] **Ajakan aplikasi** (`tata_letak/_aplikasi_publik.php`, `public/aset/js/aplikasi.js`): banner bawah hanya tampil di layar di bawah lg (ponsel dan tablet); butir Pasang aplikasi di menu (menu Lainnya F15-30 dan laci) tetap. Kartu ajakan di Jadwal dan Hasil dihapus oleh F15-32; di halaman depan oleh F15-29. Bila `_ajakan_aplikasi.php` tidak dipakai lagi setelah keduanya, hapus berkasnya dan ujinya.
- [ ] Katalog tampilan admin (`admin/gaya`) diperbarui untuk tombol baru.

## Berkas dan uji

`app/Views/komponen/tombol.php`, `app/Libraries/KelasTombol.php`, `app/Views/beranda/_kepala.php` (hanya parameter tombol), `app/Views/tata_letak/{_asisten,_aplikasi_publik}.php`, `public/aset/js/{asisten,aplikasi}.js`, `public/aset/tailwind/masukan.css` (tombol, kartu, lencana, Sobat), `app/Views/admin/gaya*`. Jangan menyentuh `publik_tw.php` kecuali kelas latar `body`/`main`, dan jangan menyentuh view Jadwal, Hasil, Peserta (F15-32). Uji: `vendor/bin/phpunit --filter "Tombol|KelasTombol|Komponen|Asisten|Aplikasi|HalamanPublik"`, `npm run bangun`.

## Selesai bila

Uji lulus (uji yang mengharapkan kelas kuas pada semua tombol utama diubah ke aturan baru: kuas hanya di pembuka); tangkapan layar PR: halaman depan, Unduhan, kontak halaman depan, wizard langkah 1, dan ujung halaman dengan Sobat dan kaki, di desktop 1440 dan ponsel 390.

## Catatan

Tombol panel admin tidak berubah bentuk kecuali yang memakai varian sama dan memang tampil kuas; periksa panel setelah perubahan `KelasTombol`.
