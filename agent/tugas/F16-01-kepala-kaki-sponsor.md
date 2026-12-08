# F16-01 Kepala bergradasi saat digulir, kaki putih empat kolom, dan Sponsor rata tengah

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 1, sejajar dengan F16-03 dan F16-04 |
| Keputusan | K318, K317; K310, K311, K300 butir 4 dan 6, K84, F15-30, F15-40 |

## Tujuan

Kepala halaman publik tetap terbaca di atas foto dan isi saat digulir, kaki halaman lebih ringan dan hanya berisi yang perlu, dan logo sponsor tampil rapi di tengah berapa pun jumlahnya.

## Latar

Sekarang (`tata_letak/publik_tw.php`, `public/aset/js/kepala-publik.js`, blok F15-30 dan F15-40 di `public/aset/tailwind/masukan.css`): kepala bening di posisi atas lalu menyusut menjadi kapsul biru tua berkabur (desktop) atau kapsul putih (ponsel) setelah 24 px. Kaki biru tua tiga kolom: nama acara + seri + logo Djarum; Tautan (menu utama, Cek Pendaftaran, isi Lainnya, Masuk panitia); Kontak + media sosial + ©; baris bawah teks kaki admin. Sponsor (`tata_letak/_sponsor.php`): kisi 3/6 kolom, tiap logo di kotak bergaris (`.sponsor-publik-kotak`), baris terakhir rata kiri.

## Hasil

- [ ] **Kepala, posisi atas**: tidak berubah (bilah penuh bening, menu kiri, logo tengah, tombol kanan, K310 butir 1).
- [ ] **Kepala setelah digulir** (penanda `data-kapsul` boleh diganti nama, misalnya `data-tergulir`): tetap **bilah penuh selebar layar** (bukan kapsul melayang) dengan latar gradasi biru `160deg #021F7B → #123C9C → #1F6FC0` (`latar-gradasi-biru` yang sama dengan kaki), teks menu putih, butir aktif tebal dengan garis bawah putih, logo mengecil seperti sekarang, tombol kanan putih berteks biru tua, Lainnya bergaris putih tipis; bayangan halus di bawah bilah. Ponsel dan tablet sama: bilah penuh bergradasi, tombol menu putih. Kurangi gerak: tanpa transisi. Kontras teks AA. `scroll-margin-top` dan `--tinggi-kepala` disesuaikan dengan tinggi bilah baru.
- [ ] **Kaki** berlatar putih, garis atas tipis abu-abu, teks abu-abu tua/biru tua, empat kolom di `lg` (bersusun rata tengah di ponsel, dua kolom di `sm` bila rapi):
  1. **Media sosial**: ikon dari Kontak (`MenuPublik::mediaSosial()`), tombol 44 px, tanpa nama acara dan seri.
  2. **Tautan**: hanya **Sobat MilkLife** (tombol yang membuka panel Sobat seperti `[data-buka-asisten]`; tidak tampil bila Sobat mati), **Pasang aplikasi** (`data-pasang-aplikasi`, perilakunya sama dengan butir di Lainnya; tidak tampil bila aplikasi sudah terpasang), **Masuk panitia**.
  3. **Kontak**: narahubung WA seperti sekarang.
  4. **Logo Djarum Foundation** (`IsiHalamanDepan::logoDjarum()`), tanpa kapsul putih karena latarnya sudah putih.
  Kolom yang kosong tidak ditulis dan kolom lain tetap rapi.
- [ ] **Baris bawah kaki** bergradasi biru: "© 2026 MilkLife Athletics Challenge" (tahun dan nama dari Pengaturan, seperti `data-kaki-hak-cipta` sekarang) di kiri, teks kaki admin (`IsiHalamanDepan::kaki()`, "Developed by …") di kanan; di ponsel bersusun rata tengah. Ruang bawah untuk menu bawah ponsel tetap.
- [ ] Sobat tetap menyingkir saat kaki terlihat (`data-dekat-kaki`, K300 butir 2) dengan kaki yang baru.
- [ ] **Sponsor**: logo tanpa kotak bergaris dan tanpa latar, tinggi seragam (sekitar 48 px ponsel, 56 px desktop, `object-contain`, lebar paling besar sekitar 160 px), daftar `flex flex-wrap justify-center` dengan jarak seragam sehingga baris yang lebih pendek tetap di tengah; fokus keyboard tetap terlihat (cincin fokus di tautan).
- [ ] Uji yang menulis susunan kaki lama (nama acara di kaki, tautan menu di kaki, `data-kaki-nama`, `data-kaki-seri`) disesuaikan; penanda baru diuji (empat kolom, butir Tautan sesuai sakelar Sobat, hak cipta dan teks kaki di baris bawah).

## Berkas dan uji

`app/Views/tata_letak/publik_tw.php` (kepala dan kaki saja; jangan mengubah `MenuPublik`, itu F16-02), `app/Views/tata_letak/_sponsor.php`, `public/aset/js/kepala-publik.js`, `public/aset/js/asisten-muat.js` bila penanda kaki berubah, blok F15-30 dan F15-40 di `masukan.css`. Uji: `vendor/bin/phpunit --filter "TataLetakHalaman|Sponsor|TombolPermukaanSobat|KatalogTampilan|HalamanPublik"`, `npm run bangun`.

## Selesai bila

Uji lulus; tangkapan layar PR desktop 1440 dan ponsel 390: kepala di posisi atas dan setelah digulir, kaki lengkap, dan sponsor dengan 7 logo (baris kedua rata tengah).

## Catatan

Bila pemilik ternyata ingin kapsul tetap ada dan hanya warnanya bergradasi (lihat catatan K318), cukup ubah blok gaya kapsul; tanyakan lewat PR bila ragu.
