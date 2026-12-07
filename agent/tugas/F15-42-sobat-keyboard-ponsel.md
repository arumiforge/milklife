# F15-42 Kotak tanya Sobat MilkLife tidak tertutup keyboard ponsel

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 11, didahulukan (kecil, sebaiknya terpasang sebelum lomba 9 Desember 07.00); berkasnya tidak beririsan dengan F15-28, F15-29, dan F15-34 |
| Keputusan | K309; K255, K259, K300 butir 2 |

## Tujuan

Penonton yang bertanya ke Sobat MilkLife lewat ponsel selalu melihat kotak tanya dan tombol kirim di atas keyboard, juga jawaban terakhirnya, tanpa harus menutup keyboard dulu.

## Hasil

- [x] **Penyebab** (ditelusuri koordinator): `#panel-asisten` di ponsel `fixed inset-0`, jendela `h-[85dvh]` menempel di bawah (`tata_letak/_asisten.php`). Safari iPhone dan Chrome Android tidak memperkecil layar tata letak saat keyboard terbuka, jadi `dvh` dan `bottom: 0` tetap memakai tinggi layar penuh dan keyboard menutupi bagian bawah panel. `public/aset/js/asisten.js` belum membaca `window.visualViewport`.
- [x] **Panel mengikuti layar terlihat** (`asisten.js`): selama panel terbuka dan layar di bawah sm, dengarkan `visualViewport` `resize` dan `scroll` (dengan `requestAnimationFrame`); atur `#panel-asisten` memakai `top` = `visualViewport.offsetTop` dan `height` = `visualViewport.height` (bukan `inset-0` bawah), dan jendela `max-height` = tinggi terlihat. Bila keyboard terbuka (tinggi terlihat jauh lebih kecil dari `innerHeight`), jendela memakai seluruh tinggi terlihat; kepala panel tetap tampak, daftar obrolan (`data-isi-asisten`) menyusut dan bergulir ke pesan terakhir, form tanya tepat di atas keyboard. Saat keyboard tertutup kembali ke 85 % seperti sekarang. Lepas semua pendengar dan gaya sebaris saat panel ditutup. Tanpa `visualViewport` (peramban lama) perilaku sekarang tetap.
- [x] **Meta viewport** halaman publik (`tata_letak/publik_tw.php`, hanya baris `<meta name="viewport">`): tambah `interactive-widget=resizes-content` supaya Chrome Android memperkecil layar saat keyboard terbuka; skrip `visualViewport` tetap dipakai untuk Safari. Pastikan menu bawah (K230) dan banner aplikasi tidak melompat ke atas keyboard saat mengetik di isian halaman lain; bila melompat, sembunyikan saat keyboard terbuka atau batalkan meta ini dan andalkan skrip saja (tulis pilihan di PR). **Pilihan:** meta dibatalkan, `publik_tw.php` tidak diubah. Dengan `resizes-content` layar tata letak Chrome Android ikut mengecil, jadi menu bawah (`fixed bottom-0`), banner aplikasi, dan tombol Sobat di semua halaman naik ke atas keyboard; menyembunyikannya butuh skrip dan gaya di luar berkas tugas ini. Chrome Android sejak versi 108 memakai `resizes-visual`, yang memperkecil `visualViewport`, jadi skrip yang sama berlaku di Chrome Android dan Safari iPhone.
- [x] **Halaman belakang tidak bergulir** selama panel terbuka di ponsel (kunci gulir `body` dengan menyimpan dan mengembalikan `scrollY`, tanpa lompatan saat ditutup).
- [x] **Fokus setelah jawaban**: di layar sentuh (`matchMedia('(pointer: coarse)')`) jangan panggil `kotak.focus()` setelah jawaban datang, supaya keyboard tidak menutupi jawaban; di desktop tetap kembali ke kotak tanya. Saat kotak tanya difokus, obrolan bergulir ke bawah. Tambahan: di layar sentuh kotak tanya dilepas fokusnya saat pertanyaan terkirim (keyboard tertutup selama menunggu), karena tombol Enter dan tombol kirim di ponsel membiarkan keyboard tetap terbuka.
- [x] Tinggi otomatis kotak tanya (`aturTinggi`, paling tinggi 112 px), jebakan fokus, Esc, dan kurangi gerak tetap benar.

## Berkas dan uji

`public/aset/js/asisten.js`, `app/Views/tata_letak/_asisten.php` (kelas panel bila perlu), `app/Views/tata_letak/publik_tw.php` (hanya meta viewport), gaya Sobat di `public/aset/tailwind/masukan.css` bila perlu (bagian Sobat). Jangan menyentuh bagian lain `publik_tw.php` (F15-30) dan tombol mengambang Sobat (F15-31). Uji: `vendor/bin/phpunit --filter "Asisten|TataLetak|HalamanPublik"`, `npm run bangun`. Uji Playwright kecil boleh meniru keyboard dengan memperkecil tinggi viewport setelah panel terbuka (`page.setViewportSize`) dan memeriksa form tanya tetap di dalam layar.

## Selesai bila

Uji lulus; di PR ada tangkapan layar dari ponsel nyata dengan keyboard terbuka saat mengetik di Sobat: Chrome Android dan Safari iPhone (bila tidak ada iPhone, tulis di PR dan minta pemilik memeriksa setelah terpasang); kotak tanya, tombol kirim, dan pesan terakhir terlihat.

## Catatan

Placeholder kotak tanya satu baris dengan "…" dikerjakan F15-31 (K308).
