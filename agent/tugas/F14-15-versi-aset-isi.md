# F14-15 Versi aset dari isi berkas

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Setelah deploy, peramban, Cloudflare, dan service worker langsung memakai berkas CSS, JS, dan gambar yang baru, sedangkan berkas yang tidak berubah tetap dari tembolok (K253).

## Hasil

- [ ] `aset()` di `app/Helpers/aplikasi_helper.php` memberi `?v=` berupa 10 huruf pertama `hash_file('xxh128', …)` (atau `md5` bila xxh128 tidak ada) dari berkas yang benar-benar dilayani (termasuk varian `.min`). Sidik disimpan di tembolok CI dengan kunci jalur + waktu ubah + ukuran, jadi berkas tidak di-hash di setiap permintaan; berkas tidak ada = tanpa `?v=` seperti sekarang.
- [ ] Cari `base_url('aset/` dan `/aset/` yang ditulis langsung di view, JS, CSS, `manifest`, dan `sw.js`; yang bisa diganti `aset()` diganti, sisanya dicatat di PR beserta alasannya. Gambar yang diunggah admin (`writable/uploads` dan sejenisnya) tidak termasuk.
- [ ] `public/sw.js`: aset berversi tetap cache-first; pastikan daftar pra-muat memakai alamat berversi atau versi SW naik otomatis saat isi berkas pra-muat berubah (misalnya `VERSI` dibentuk dari sidik `aset()` lewat rute `sw.js` atau ditulis oleh `aset:minify`). Pilih cara paling sederhana yang tetap memaksa pembaruan SW setelah deploy.
- [ ] Perintah `php spark aset:minify` (image Docker) tidak mengubah sidik berkas yang isinya sama.
- [ ] Uji: dua berkas dengan isi sama memberi versi sama walau waktu ubah berbeda; isi berubah = versi berubah; berkas `vendor/` tetap tanpa versi.

## Berkas dan uji

`app/Helpers/aplikasi_helper.php`, `public/sw.js`, `app/Commands/` (aset:minify), view yang menulis alamat aset langsung, `tests/unit/` untuk helper. Uji `--filter "Aset|Helper|ServiceWorker"`.

## Selesai bila

Uji lulus; penjelasan singkat cara kerja tembolok setelah deploy ditulis di PR (untuk catatan deploy di PROGRES).

## Catatan

Pesan pemilik 4 Desember 2026: "cek apakah cache jika ada deploy baru otomatis pakai aset versi berarti cache lama hilang dan pakai file fresh baru biar tampilan bener-bener update". Temuan koordinator: versi waktu ubah sudah berganti setiap deploy (berkas `.min` dibuat ulang di image), tetapi rapuh dan membuang seluruh tembolok di setiap deploy. Header `Cache-Control` sudah diatur F14-05 (setahun `immutable` untuk alamat berversi).
