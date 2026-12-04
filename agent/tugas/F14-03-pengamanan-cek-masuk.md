# F14-03 Pengamanan Cek Pendaftaran, masuk admin, dan produksi

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Menutup tiga celah dari tinjauan keamanan dan merapikan unggah bukti di Cek Pendaftaran (K236, K237 butir 3 dan 7).

## Hasil

- [x] Izin Turnstile Cek Pendaftaran menyimpan alamat IP (`getIPAddress()`); IP berbeda atau lebih dari 30 pencarian dengan izin yang sama berarti diperiksa Turnstile lagi. Bila Turnstile mati (kunci kosong), batas per IP yang ada tetap berlaku.
- [x] `MasukController`: hash tiruan dibuat dengan `password_hash(..., PASSWORD_DEFAULT)` (disimpan di cache supaya tidak dibuat tiap permintaan), sehingga biayanya sama dengan hash akun.
- [x] Di `ENVIRONMENT === 'production'`, aplikasi berhenti dengan pesan log dan halaman galat yang jelas bila `Cookie::$secure` atau `App::$forceGlobalSecureRequests` mati. Uji dan lingkungan `development`/`testing` tidak terpengaruh. Panduan produksi menyebut pemeriksaan ini.
- [x] Unggah bukti bayar di kartu Cek Pendaftaran: setelah konfirmasi, tombol mati dan formulir ditandai sedang dikirim; kiriman kedua diabaikan; tombol aktif lagi saat `pageshow` dari riwayat. Foto dikecilkan di peramban memakai fungsi pengecil foto wizard (dipindah ke berkas bersama bila perlu). Keterangan ukuran bertaut lewat `aria-describedby`.
- [x] Kolom pencarian Cek Pendaftaran: `aria-invalid="true"` dan `aria-describedby` ke pesan galat saat galat; `autocapitalize="characters"` dan `spellcheck="false"`.
- [x] Uji: izin dengan IP lain ditolak, batas 30 pencarian, hash tiruan memakai cost bawaan, pemeriksaan produksi.

## Berkas dan uji

`app/Controllers/CekPendaftaranController.php`, `app/Controllers/Admin/MasukController.php`, pemeriksaan boot (`app/Config/Boot/production.php` atau `app/Config/Events.php`), `app/Views/cek_pendaftaran.php`, `app/Views/cek_pendaftaran/_kartu.php`, `public/aset/js/konfirmasi.js` atau `kemajuan.js`, `dokumen/final/panduan-pemasangan-produksi.md` (baris revisi). Uji `--filter "CekPendaftaran|Masuk|Bukti"`.

## Selesai bila

Uji terdampak lulus; Cek Pendaftaran dan unggah bukti dicoba di 390 px.

## Catatan

Pesan pemilik 4 Desember 2026 memilih: ikat izin Turnstile ke IP dan batasi pencarian per sesi; hash tiruan; gagal saat boot bila cookie aman mati.

Catatan pelaksana (4 Desember 2026):

- Izin di sesi `cek_turnstile_izin` kini berbentuk `sampai`, `ip`, `pencarian` (`CekPendaftaranController::izinBerlaku()`); izin bentuk lama (hanya waktu) tidak berlaku lagi, jadi pengunjung yang sedang membuka halaman saat pembaruan dipasang diperiksa sekali lagi. Pencarian yang membuat izin dihitung sebagai yang pertama; hasil pencarian ke-30 langsung memuat kotak Turnstile supaya pencarian berikutnya tidak ditolak. Membuka formulir tanpa `?kode=` dan isian kosong tidak dihitung.
- Hash tiruan disimpan di cache `masuk_admin_hash_tiruan` 30 hari (`MasukController::hashTiruan()`), dibuat ulang bila `password_needs_rehash()` (biaya bawaan PHP berubah) atau isinya rusak.
- Pemeriksaan boot di `App\Libraries\PemeriksaanProduksi`, dipanggil dari `pre_system` di `Config/Events.php`: hanya permintaan web di `production`; perintah `spark` tetap jalan. Halaman 503 "Web belum bisa dibuka" memakai kerangka `errors/html/_galat.php` dan menyebut baris `.env` yang perlu ditulis; log `critical`. Dicoba dengan server PHP lokal: kedua sakelar mati atau salah satu mati = 503, keduanya nyala = 307 lalu 200 dengan `X-Forwarded-Proto: https`. Karena cek kesehatan `mlk deploy` memakai `/admin/masuk`, salah isi `.env` membuat deploy kembali ke versi sebelumnya. Komentar `.env.example` yang membolehkan `app.forceGlobalSecureRequests = false` sementara diganti.
- Pengecil foto wizard dipindah ke `public/aset/js/kecilkan-foto.js` (`window.KecilkanFoto.dataUrl()` dan `.berkas()`); `pendaftaran/ofisial.js` tetap menyediakan `W.kecilkanFoto` dengan bawaan yang sama, dan `pendaftaran.php` memuat berkas bersama sebelum bagian wizard. `admin-ubah-pendaftaran.js` masih punya salinan sendiri (di luar tugas ini).
- `konfirmasi.js` menangani `data-kirim-sekali` (tombol mati, `aria-busy`, teks "Mengirim…", kiriman kedua diabaikan, pulih saat `pageshow`) dan `data-kecilkan-foto`/`data-kecilkan-batas` (berkas diganti lewat `DataTransfer`; bila gagal atau hasilnya lebih besar, berkas asli dikirim). Unggah bukti di Cek Pendaftaran memakai sisi 1600 piksel dan batas 1,5 MB seperti wizard.
- Dicoba dengan Playwright di 390 px (kiriman unggah ditiru, tanpa menulis data): foto 3,4 MB terkirim sebagai 335 KB, satu kiriman saja walau formulir dikirim dua kali, tombol aktif lagi setelah Kembali, tanpa gulir mendatar, tanpa galat konsol.
- Panduan pemasangan produksi revisi 22 (bagian 4, 6, 11) dan PDF-nya.
