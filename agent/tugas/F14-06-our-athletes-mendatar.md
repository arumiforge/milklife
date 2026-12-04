# F14-06 Our Athletes kartu mendatar dua baris

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Bagian "Our Athletes" di halaman depan menjadi dua baris kartu atlet yang bergeser tanpa akhir berlawanan arah (K245, K238).

## Hasil

- [x] Data: 40 atlet acak dari sumber yang sama dengan gelembung sekarang (`GelembungAtlet`, pendaftaran terverifikasi, bukan Tidak ikut), dibagi dua baris masing-masing 20; bila atlet kurang dari 40, dibagi rata; kurang dari 6, satu baris diam.
- [x] Kartu mendatar: avatar lingkaran (`komponen('avatar')`) di kiri; di kanannya nama (tebal, satu baris terpotong rapi), nama sekolah di bawahnya, lalu baris bawah berisi pil KU dan di sebelah kanannya satu nomor lomba. Lebar kartu tetap, tinggi sama.
- [x] Gerak CSS (`@keyframes` translate) dengan isi digandakan supaya tanpa sambungan; baris atas ke kiri, baris bawah ke kanan, kecepatan tenang (sekitar 40–60 detik per putaran). Salinan kedua `aria-hidden` dan `inert`.
- [x] Ketuk/klik pada baris menjeda baris itu dan ketukan berikutnya menjalankan lagi, dengan tanda "Dijeda" (pola F14-05). Berhenti saat ditunjuk/difokus; kurangi gerak: kartu diam dan bisa digulir mendatar.
- [x] Kartu menaut ke halaman Peserta dengan pencarian nama atlet itu (hanya bila halaman Peserta menyala); ketukan pertama pada baris yang sedang bergerak hanya menjeda, bukan membuka tautan.
- [x] Angka ringkas dan tokoh G10-01 tetap; teks bagian disesuaikan. `gelembung-atlet.js` dihapus bila tidak dipakai lagi.
- [x] Uji terdampak disesuaikan; dicoba di 1366 px dan 390 px.

## Berkas dan uji

`app/Views/beranda/_tokoh.php`, `app/Libraries/GelembungAtlet.php`, `app/Libraries/IsiHalamanDepan.php` (bagian atlet saja), `public/aset/js/gelembung-atlet.js` (diganti berkas baru), `app/Views/beranda.php` (muat skrip), CSS sumber Tailwind bila perlu. Dikerjakan setelah F14-05 digabung (pola ketuk jeda). Uji `--filter "Beranda|Gelembung|HalamanDepan"`.

## Selesai bila

Uji terdampak lulus; tangkapan layar desktop dan ponsel di PR.

## Catatan

Pesan pemilik 4 Desember 2026: "buat Our Athletes dengan desain mendatar yang bergeser otomatis tiada akhir, desain: avatar di kiri, terus nama dan bawahnya nama sekolah, bawahnya KU dan sebelah kanannya nomor lomba"; wawancara: dua baris berlawanan arah.

Catatan pelaksana (4 Desember 2026):

- Data: `GelembungAtlet` (nama kelas dan `IsiHalamanDepan::gelembungAtlet()` tetap) kini `JUMLAH` 40 dari kumpulan 80 di tembolok 5 menit; aturan baris murni `GelembungAtlet::bagiBaris()` (`PER_BARIS` 20, `MINIMAL_BERGESER` 6). `gelembungAtlet()` mengembalikan `baris` (daftar baris) sebagai ganti `atlet`.
- Markah `beranda/_tokoh.php`: baris penuh selebar layar di antara judul dan angka ringkas. Baris bergeser `[data-atlet-berjalan-baris][data-arah=kiri|kanan]` berisi `ul[data-atlet-berjalan-asli]` dan salinan `ul[data-atlet-berjalan-salinan][aria-hidden=true][inert]` dengan isi sama persis; baris diam `[data-atlet-diam]` tanpa salinan dan tanpa skrip. Kartu `li[data-kartu-atlet]` berisi tautan `peserta?q=<nama>`, `komponen('avatar')` besar, `data-kartu-nama`, `data-kartu-sekolah`, `komponen('lencana')` KU (`data-kartu-ku`), dan `data-kartu-nomor`. Lebar kartu 17rem (ponsel) dan 18rem (mulai 640 px).
- Gerak: `public/aset/js/atlet-berjalan.js` (pengganti `gelembung-atlet.js`, dimuat hanya bila ada dua baris) memberi kelas `siap`, mengisi `--lama-putaran` (2,75 detik per kartu, 20 kartu = 55 detik, paling sedikit 12 detik) dan `--salinan`, menambah salinan bila satu kelompok lebih sempit dari layar, lalu `KetukJeda.pasang(baris, { tautanMenjedaDulu: true, letakTanda: 'right-4 top-0 sm:right-6' })`. CSS blok F14-06 di `masukan.css`: `@keyframes atlet-berjalan` menggeser jalur sejauh `-100% / var(--salinan)`; baris bawah `animation-direction: reverse`; `[data-berhenti]` menjeda; tepi baris memudar (`mask-image`).
- Tanpa skrip, kurangi gerak, dan selama fokus papan ketik ada di baris (`:has(:focus-visible)`): salinan disembunyikan, kartu diam, dan baris bisa digulir mendatar sehingga kartu yang difokus terlihat. Guliran dikembalikan ke awal begitu fokus keluar dan gerak berjalan lagi.
- Kartu di salinan `inert` tidak bisa dibuka; ketukan di sana menjeda/menjalankan baris seperti ketukan di sela kartu.
- Dicoba dengan Playwright di 1366, 390, dan 360 px (data karangan): tanpa geser mendatar halaman, tinggi dan lebar kartu sama, ketukan pertama menjeda dengan tanda "Dijeda", ketukan kedua membuka Peserta, klik tetikus di sela kartu menjeda, Tab memfokus kartu yang terlihat, kurangi gerak diam dan bisa digulir, dan baris berisi sedikit atlet tetap tanpa celah.
- Belum diubah: `dokumen/final/rancangan-web-pendaftaran.md` (bagian Atlet masih menyebut gelembung) dan `dokumen/final/panduan-admin-hari-lomba.md` (Our Athletes, butir tanpa tombol Jeda); disesuaikan saat penutupan tahap.
