# F14-19 Animasi Sobat MilkLife

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |
| Keputusan | K259 (melanjutkan K255) |
| Gambar | G14-03 (`asisten/*-gerak.webp`, belum ada; dipakai otomatis bila ada) |

## Tujuan

Asisten Sobat MilkLife (F14-16) terlihat hidup tanpa membebani halaman: animasi CSS pada gambar G14-02 yang ada, dan WebP beranimasi G14-03 bila berkasnya ada. Semua gerak berhenti bila pengunjung memilih kurangi gerak.

## Hasil

- [ ] Animasi CSS (blok F14-16 di `public/aset/tailwind/masukan.css`, hanya di dalam `@media (prefers-reduced-motion: no-preference)`):
  - tombol mengambang naik-turun pelan (sekitar 3 detik), sesekali bergoyang "melambai" (misalnya tiap 8 detik), berhenti saat ditunjuk/difokus dan selama panel terbuka;
  - saat panel dibuka, maskot sapaan melompat kecil sekali;
  - saat menunggu jawaban (keadaan berpikir), maskot memantul kecil dan tiga titik "sedang mengetik" bergantian;
  - saat jawaban arahan atau maaf, maskot bergoyang singkat sekali.
- [ ] WebP beranimasi G14-03: untuk tiap gambar (`sobat-tombol`, `sobat`, `sobat-berpikir`, `sobat-arahan`, `sobat-maaf`), bila `<nama>-gerak.webp` ada, pakai `<picture>` dengan `<source srcset="…-gerak.webp" media="(prefers-reduced-motion: no-preference)">` dan `<img>` berkas diam; bila tidak ada, hanya berkas diam. Pengecekan berkas di server (pola `GambarOpsional` atau helper yang dipakai `_asisten.php`) dengan alamat bersidik isi (F14-15). Pergantian gambar per keadaan di `asisten.js` ikut mengganti `source` dan `img`.
- [ ] Pita sapaan G14-02 `sobat-sapa-latar.webp` (960 × 400, sudah ada, belum dipakai): tampil di atas gelembung sapaan saat obrolan masih kosong, lebar penuh, sudut membulat, `alt=""`, `loading="lazy"`; bila berkas tidak ada, tidak tampil. Hilang bersama sapaan begitu obrolan dimulai bila sapaan disembunyikan; bila tidak, ikut tergulir.
- [ ] Tanpa pustaka baru, tanpa GIF, tanpa JavaScript tambahan untuk animasi (kecuali kelas keadaan yang sudah ada); CSP tetap lolos.
- [ ] Uji: markah `<picture>` muncul hanya bila berkas `-gerak` ada (berkas uji di folder sementara), keadaan tanpa berkas tetap memakai gambar diam atau ikon, pita sapaan hanya ada bila berkasnya ada, kelas animasi ada di markah, dan CSS animasi berada di dalam kueri `prefers-reduced-motion: no-preference`.

## Berkas dan uji

`app/Views/tata_letak/_asisten.php`, `public/aset/js/asisten.js`, `public/aset/tailwind/masukan.css` (blok F14-16), helper gambar asisten bila ada. Uji `--filter Asisten`.
