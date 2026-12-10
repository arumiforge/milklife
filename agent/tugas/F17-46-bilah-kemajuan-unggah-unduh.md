# F17-46 Unggah dan unduh di latar dengan bilah kemajuan

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Unggah berkas dan unduhan PDF, Excel, JPG, ZIP berjalan di latar dengan bilah kemajuan berpersen, di panel dan web publik (K374).

## Hasil

- [x] Satu skrip bersama (`public/aset/js/proses-berkas.js`) dimuat tata letak admin dan publik: formulir `multipart/form-data` dikirim dengan XHR, bilah persen unggah dan tombol Batal; setelah selesai halaman berikutnya dibuka dan pesan flash tetap tampil.
- [x] Penyaring server: permintaan berkepala khusus yang dijawab pengalihan diubah menjadi JSON `{alamat}` (status 200) tanpa mengikuti pengalihan, supaya flashdata tidak terpakai; jawaban HTML biasa (galat isian) tetap tampil benar.
- [x] Tautan unduh (alamat berakhiran `/pdf`, `/excel`, `/jpg`, `/zip`, `/unduh`, atribut `download`, menu kertas PDF, menu Unduh) diambil dengan `fetch`: kotak kemajuan "Menyiapkan berkas…" lalu persen bila `Content-Length` ada, berkas disimpan dengan nama `Content-Disposition`; galat (HTML, 4xx, 5xx, sesi habis) tampil di kotak; beberapa unduhan bersamaan.
- [x] Pengecualian dengan `data-tanpa-proses` (cadangan besar, tautan tab baru yang memang untuk melihat); tanpa skrip semuanya berjalan seperti biasa.
- [x] Unggah yang sudah memakai `fetch` sendiri (foto lembar juri dikecilkan, galeri, bukti bayar wizard) memakai pembantu yang sama sehingga punya bilah persen.
- [x] Aksesibel: `role="status"`/`progressbar` dengan `aria-valuenow`, teks Indonesia polos, gerak dikurangi dihormati.

## Berkas dan uji

`public/aset/js/proses-berkas.js` (baru), `app/Filters/` (penyaring baru) dan `app/Config/Filters.php`, `app/Views/tata_letak/admin_tw.php`, `publik_tw.php`, `public/aset/js/admin-juri.js`, `admin-galeri-foto.js`, `kemajuan.js`, CSS di `public/aset/css/masukan.css` bila perlu.

Uji: uji fitur penyaring (pengalihan jadi JSON, flash tetap), uji Playwright sekali jalan untuk unggah dan unduh; `vendor/bin/phpunit --filter 'ProsesBerkas|FotoLembarJuriTest|Galeri'`.

## Selesai bila

Uji lulus; di peramban, unggah foto lembar juri dan unduh Buku Hasil menampilkan bilah persen lalu selesai dengan pesan dan berkas yang benar.

## Catatan

Keputusan K374.
