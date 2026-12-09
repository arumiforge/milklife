# F17-06 Videotron hasil satu hari berganti sendiri

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Satu tautan videotron memutar semua hasil satu hari, berganti sendiri dengan transisi atau digeser dengan papan ketik (K335).

## Hasil

- [x] Rute `/layar/hari/<tanggal>` dan datanya `/layar/data/hari/<tanggal>`: semua hasil babak yang sudah tampil di hari itu, satu slide per tampilan hasil, urut jadwal; "belum ada" bila belum ada hasil.
- [x] Ganti otomatis menurut lama tampil di Pengaturan > Videotron, dengan transisi masuk (judul lalu bilah bergantian); kurangi gerak mematikan transisi.
- [x] Papan ketik: Panah kanan, Page Down, Spasi = berikutnya; Panah kiri, Page Up = sebelumnya; P = jeda/lanjut dengan tulisan "Dijeda". `?putar=0` mematikan ganti otomatis.
- [x] Daftar `/layar`: tiap hari punya tautan **Semua hasil hari ini** di kelompok Berganti sendiri, beserta penjelasan tombolnya.
- [x] Tautan videotron lain tetap tidak berganti sendiri (K280).

## Berkas dan uji

`app/Config/Routes.php`, `app/Libraries/Hasil/TampilanVideotron.php`, `app/Views/layar/daftar.php`, `public/aset/js/layar.js`, `public/aset/tailwind/masukan.css`, `alat/uji-layar.mjs`.

Uji: `vendor/bin/phpunit --filter TampilanVideotronTest`, `npm run uji:layar`.

## Selesai bila

Uji di atas lulus dan suite lengkap hijau di CI; di staging, `/layar/hari/<tanggal hari lomba>` berganti sendiri, Page Down dan P bekerja.

## Catatan

- Tanpa migrasi. Sakelar tampil videotron tetap berlaku.
