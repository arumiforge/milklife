# F14-13 Tombol unduh gambar di setiap grafik

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Setiap grafik di panel bisa diunduh sebagai gambar PNG untuk laporan atau dibagikan (K250).

## Hasil

- [x] Tiap kartu grafik di Analitik punya tombol ikon unduh (gaya `tombol_unduh`, label untuk pembaca layar "Unduh grafik <judul> sebagai gambar") di pojok kanan atas kartu.
- [x] Gambar dibuat di peramban dari ApexCharts (`chart.dataURI({ scale: 2 })` atau setara) lalu digambar ke kanvas berlatar putih bersama judul dan keterangan grafik di atasnya; legenda ikut. Grafik yang belum tampil (tab tersembunyi) tetap bisa diunduh, atau tombolnya menunggu grafik siap.
- [x] Nama berkas `<judul grafik tanpa tanda baca>_<YYYY-MM-DD>.png`.
- [x] Pola dibuat di satu fungsi bersama di `analitik.js` (atau berkas kecil bersama) sehingga grafik baru otomatis mendapat tombolnya.
- [x] CSP tetap utuh (tanpa skrip sebaris tanpa nonce, tanpa `unsafe-inline`); tanpa pustaka baru.
- [x] Uji tampilan: tombol ada untuk setiap grafik yang ditulis server (uji fitur), dan uji Playwright atau pemeriksaan manual bahwa berkas PNG terunduh berlatar putih.

## Berkas dan uji

`public/aset/js/analitik.js`, `app/Views/admin/analitik/index.php` (dan partial grafik bila ada), uji `--filter Analitik`. Tidak menyentuh berkas F14-04, F14-05, F14-12.

## Selesai bila

Uji lulus; satu contoh PNG dari tiap bagian Analitik diperiksa (judul terbaca, latar putih).

## Catatan

Pesan pemilik 4 Desember 2026: "semua chart ada tombol untuk download jadi gambar".

Catatan pelaksana (4 Desember 2026):

- Kartu grafik disusun `analitik.js` dari data JSON, jadi tombol berasal dari templat `#tombol-unduh-grafik` di `admin/analitik/index.php` yang dipasang `pasangTombolUnduh()` di `kartuGrafik()` (satu-satunya pembuat kartu grafik). Gaya dan label kecil sama dengan `komponen('tombol_unduh')`, ikon Lucide `image-down`, tetapi berupa `<button>` karena gambarnya dibuat di peramban; `tombol_unduh.php` tidak diubah supaya tidak bertabrakan dengan F14-04. Ketukan pertama di layar sentuh tetap hanya membuka label (`data-tombol-unduh`, `tombol-unduh.js`).
- Kartu tanpa data ("Belum ada data untuk grafik ini") tidak mendapat tombol, karena tidak ada grafik untuk diunduh.
- Gambar tidak diambil dari grafik yang tampil: grafik kartu digambar ulang sekali di wadah di luar layar dengan opsi layar lebar (lebar 640–1200 px, tanpa animasi), lalu SVG-nya digambar ke kanvas dua kali resolusi. Jadi grafik di tab tersembunyi atau yang belum selesai digambar tetap bisa diunduh, dan unduhan dari ponsel tidak ikut sempit. Bila grafik kartu belum sempat digambar, tombol menunggu paling lama 5 detik.
- `chart.dataURI()` ApexCharts 4.7 tidak dipakai langsung: ia membungkus legenda HTML dalam `foreignObject`, yang membuat kanvas "tercemar" di sebagian peramban (Safari) dan memakai huruf bawaan. Sebagai gantinya SVG grafik disalin dengan gaya ApexCharts (`#apexcharts-css`) dan huruf Inter (data URL dari `data-huruf`), lalu legenda digambar ulang di kanvas pada letak yang sama. Judul, keterangan, judul kecil grafik (Histogram, Kotak per babak), dan pilihan Nomor lomba di kartu Sebaran ikut di gambar, ditambah satu baris kaki dari keterangan bagian (nama bagian, jam data, saringan) supaya gambar yang bersaringan tidak menyesatkan.
- Nama berkas hanya huruf Latin, angka, dan spasi (tanda baca dan lambang seperti "×" dibuang; Chrome menolak nama berisi "×" dan menggantinya dengan "download"), tanggal dari jam peramban.
- Bila gambar gagal dibuat, kartu menampilkan "Gambar grafik tidak bisa dibuat. Coba lagi, atau buka halaman ini di peramban lain." CSP tetap: tanpa skrip atau gaya sebaris baru; wadah luar layar diatur lewat CSSOM.
- Uji: `AnalitikHalamanTest::testSetiapGrafikPunyaTombolUnduhGambar` (templat tombol, judul setiap grafik di data keempat bagian, `kartuGrafik()` memasang tombol). Pemeriksaan Playwright (Chrome, berkas sementara, tidak masuk git) dengan halaman dan JSON asli berdata karangan di bawah CSP: 33 kartu berdata di empat tab, 33 tombol, setiap klik mengunduh PNG berlatar putih dengan judul terbaca; juga setelah pindah tab, Sebaran dengan nomor kedua, dan di iPhone 13 (ketuk dua kali, gambar tetap lebar); tanpa galat konsol atau pelanggaran CSP. Catatan uji: Chrome membuang unduhan bila belasan unduhan dipicu dalam satu-dua detik, jadi uji memberi jeda 0,4 detik antarklik.
