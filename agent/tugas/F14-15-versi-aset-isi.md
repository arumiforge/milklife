# F14-15 Versi aset dari isi berkas

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Setelah deploy, peramban, Cloudflare, dan service worker langsung memakai berkas CSS, JS, dan gambar yang baru, sedangkan berkas yang tidak berubah tetap dari tembolok (K253).

## Hasil

- [x] `aset()` di `app/Helpers/aplikasi_helper.php` memberi `?v=` berupa 10 huruf pertama `hash_file('xxh128', …)` (atau `md5` bila xxh128 tidak ada) dari berkas yang benar-benar dilayani (termasuk varian `.min`). Sidik disimpan di tembolok CI dengan kunci jalur + waktu ubah + ukuran, jadi berkas tidak di-hash di setiap permintaan; berkas tidak ada = tanpa `?v=` seperti sekarang.
- [x] Cari `base_url('aset/` dan `/aset/` yang ditulis langsung di view, JS, CSS, `manifest`, dan `sw.js`; yang bisa diganti `aset()` diganti, sisanya dicatat di PR beserta alasannya. Gambar yang diunggah admin (`writable/uploads` dan sejenisnya) tidak termasuk.
- [x] `public/sw.js`: aset berversi tetap cache-first; pastikan daftar pra-muat memakai alamat berversi atau versi SW naik otomatis saat isi berkas pra-muat berubah (misalnya `VERSI` dibentuk dari sidik `aset()` lewat rute `sw.js` atau ditulis oleh `aset:minify`). Pilih cara paling sederhana yang tetap memaksa pembaruan SW setelah deploy.
- [x] Perintah `php spark aset:minify` (image Docker) tidak mengubah sidik berkas yang isinya sama.
- [x] Uji: dua berkas dengan isi sama memberi versi sama walau waktu ubah berbeda; isi berubah = versi berubah; berkas `vendor/` tetap tanpa versi.

## Berkas dan uji

`app/Helpers/aplikasi_helper.php`, `public/sw.js`, `app/Commands/` (aset:minify), view yang menulis alamat aset langsung, `tests/unit/` untuk helper. Uji `--filter "Aset|Helper|ServiceWorker"`.

## Selesai bila

Uji lulus; penjelasan singkat cara kerja tembolok setelah deploy ditulis di PR (untuk catatan deploy di PROGRES).

## Catatan

Pesan pemilik 4 Desember 2026: "cek apakah cache jika ada deploy baru otomatis pakai aset versi berarti cache lama hilang dan pakai file fresh baru biar tampilan bener-bener update". Temuan koordinator: versi waktu ubah sudah berganti setiap deploy (berkas `.min` dibuat ulang di image), tetapi rapuh dan membuang seluruh tembolok di setiap deploy. Header `Cache-Control` sudah diatur F14-05 (setahun `immutable` untuk alamat berversi).

## Catatan pelaksana (4 Desember 2026)

- `sidik_berkas($berkasPenuh)` baru di `aplikasi_helper`: 10 huruf pertama `xxh128` (cadangan `md5`), disimpan di tembolok CI 30 hari dengan kunci `sidik_berkas_` + md5(jalur|waktu ubah|ukuran), ditambah simpanan per permintaan. Gagal tembolok tidak menggagalkan halaman. `aset()`, `GambarOpsional::alamat()`, dan sprite Lucide (`alamat_sprite_ikon()` baru di `tampilan_helper`, dipakai `ikon()` dan `pendaftaran.php`) memakainya. `vendor/` lewat `aset()` tetap tanpa versi; sprite Lucide tetap berversi karena dibuat `npm run ikon`.
- Service worker: halaman mendaftarkan `sw.js?v=<sidik>` dari `alamat_service_worker()` (gabungan sidik `sw.js`, `luring.html`, `ikon-192.png`). `sw.js` membaca `v` dari alamatnya sendiri untuk `VERSI` dan nama tembolok, jadi alamat berganti → service worker dipasang ulang → tembolok lama dihapus. Pra-muat memakai `cache: 'reload'`. `VERSI` tidak perlu diganti tangan lagi. Daftar pra-muat di `sw.js` dan di `alamat_service_worker()` dijaga `ServiceWorkerTest`.
- Alamat yang diganti: ikon pratinjau `admin/notifikasi/index.php` (`aset()`), ilustrasi `errors/html/_galat.php` (`GambarOpsional::alamat()`, tetap dengan cadangan lama), sprite di `pendaftaran.php`.
- Alamat yang dibiarkan: `base_url('aset/vendor/…')` huruf dan Flowbite di `publik_tw`, `admin_tw`, `polos_tw`, `layar/index`, `beranda` (hasil `aset()` sama persis karena `vendor/` tanpa versi; dibiarkan supaya tidak bentrok dengan F14-06); `url('../gambar/…')` dan `url('../vendor/…')` di `tw.css` (CSS statis hasil Tailwind); ikon di `manifest.webmanifest` dan `luring.html` (berkas statis); `IKON` di `sw.js` tanpa `?v=` supaya cocok dengan gambar di `luring.html` saat luring. Semuanya tembolok satu hari, dan ikon/gambar ini jarang berubah.
- `aset:minify` tidak diubah (hasilnya sudah tetap untuk isi yang sama); uji `MinifyAsetTest::testSidikBerkasMinTetapBilaIsinyaSama`.
- Entri tembolok lama (kunci waktu ubah sebelumnya) tidak dibaca lagi dan tertinggal kecil di `writable/cache` sampai dibersihkan; tidak berbahaya.
