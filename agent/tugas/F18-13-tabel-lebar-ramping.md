# F18-13 Tabel lebar ramping: Atlet, Sekolah, Pendaftaran

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Tabel Atlet, Sekolah, dan Pendaftaran muat tanpa digeser ke samping di laptop, dengan rincian lengkap tetap mudah dibuka (K391 butir 4). Gelombang 6.

## Hasil

- [ ] Kolom berkaitan digabung menjadi baris kecil di bawah kolom utama (misalnya kabupaten dan jenjang di bawah nama sekolah) di `atlet/index.php:126-137`, `sekolah/index.php:122-134`, `pendaftaran/index.php`.
- [ ] Klik baris (atau tombol rincian) membuka rincian baris di laci kanan (F18-05).
- [ ] Pilih kolom tampil per tabel, diingat per perangkat; bawaannya kolom inti; ekspor Excel/PDF tetap lengkap.
- [ ] Saringan jarang pakai masuk **Saringan lanjutan** (terlipat, terbuka sendiri bila ada nilai), grid isian menyesuaikan lebar (Atlet 6 saringan, `atlet/index.php:50`).
- [ ] Aksi baris memakai menu ⋮ (F18-07); bilah pilih massal Pendaftaran (l.130) tetap.
- [ ] Kolom Tindakan (menu ⋮) menempel di kanan saat tabel masih lebih lebar dari wadahnya, juga dengan kolom tampil yang dipilih admin (K398 butir 2).
- [ ] Bekerja dengan `tabel-admin.js` (paginasi, urut, kerangka muat).

## Berkas dan uji

`atlet/index.php`, `sekolah/index.php`, `pendaftaran/index.php`, `public/aset/js/tabel-admin.js` (pilih kolom), pengendali data tabel bila kolom gabungan dari server.

Uji: `vendor/bin/phpunit --filter 'Atlet|Sekolah|Pendaftaran|TabelAdmin'`.

## Selesai bila

Uji lulus; ketiga tabel tanpa gulir samping pada 1280 px dengan kolom bawaan.

## Catatan

K391 butir 4, K398 butir 2. Catatan F16-08 "tabel Atlet tetap bergeser" tidak berlaku lagi.
