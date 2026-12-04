# F14-13 Tombol unduh gambar di setiap grafik

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Setiap grafik di panel bisa diunduh sebagai gambar PNG untuk laporan atau dibagikan (K250).

## Hasil

- [ ] Tiap kartu grafik di Analitik punya tombol ikon unduh (gaya `tombol_unduh`, label untuk pembaca layar "Unduh grafik <judul> sebagai gambar") di pojok kanan atas kartu.
- [ ] Gambar dibuat di peramban dari ApexCharts (`chart.dataURI({ scale: 2 })` atau setara) lalu digambar ke kanvas berlatar putih bersama judul dan keterangan grafik di atasnya; legenda ikut. Grafik yang belum tampil (tab tersembunyi) tetap bisa diunduh, atau tombolnya menunggu grafik siap.
- [ ] Nama berkas `<judul grafik tanpa tanda baca>_<YYYY-MM-DD>.png`.
- [ ] Pola dibuat di satu fungsi bersama di `analitik.js` (atau berkas kecil bersama) sehingga grafik baru otomatis mendapat tombolnya.
- [ ] CSP tetap utuh (tanpa skrip sebaris tanpa nonce, tanpa `unsafe-inline`); tanpa pustaka baru.
- [ ] Uji tampilan: tombol ada untuk setiap grafik yang ditulis server (uji fitur), dan uji Playwright atau pemeriksaan manual bahwa berkas PNG terunduh berlatar putih.

## Berkas dan uji

`public/aset/js/analitik.js`, `app/Views/admin/analitik/index.php` (dan partial grafik bila ada), uji `--filter Analitik`. Tidak menyentuh berkas F14-04, F14-05, F14-12.

## Selesai bila

Uji lulus; satu contoh PNG dari tiap bagian Analitik diperiksa (judul terbaca, latar putih).

## Catatan

Pesan pemilik 4 Desember 2026: "semua chart ada tombol untuk download jadi gambar".
