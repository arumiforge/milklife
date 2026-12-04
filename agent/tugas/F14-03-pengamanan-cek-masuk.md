# F14-03 Pengamanan Cek Pendaftaran, masuk admin, dan produksi

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Menutup tiga celah dari tinjauan keamanan dan merapikan unggah bukti di Cek Pendaftaran (K236, K237 butir 3 dan 7).

## Hasil

- [ ] Izin Turnstile Cek Pendaftaran menyimpan alamat IP (`getIPAddress()`); IP berbeda atau lebih dari 30 pencarian dengan izin yang sama berarti diperiksa Turnstile lagi. Bila Turnstile mati (kunci kosong), batas per IP yang ada tetap berlaku.
- [ ] `MasukController`: hash tiruan dibuat dengan `password_hash(..., PASSWORD_DEFAULT)` (disimpan di cache supaya tidak dibuat tiap permintaan), sehingga biayanya sama dengan hash akun.
- [ ] Di `ENVIRONMENT === 'production'`, aplikasi berhenti dengan pesan log dan halaman galat yang jelas bila `Cookie::$secure` atau `App::$forceGlobalSecureRequests` mati. Uji dan lingkungan `development`/`testing` tidak terpengaruh. Panduan produksi menyebut pemeriksaan ini.
- [ ] Unggah bukti bayar di kartu Cek Pendaftaran: setelah konfirmasi, tombol mati dan formulir ditandai sedang dikirim; kiriman kedua diabaikan; tombol aktif lagi saat `pageshow` dari riwayat. Foto dikecilkan di peramban memakai fungsi pengecil foto wizard (dipindah ke berkas bersama bila perlu). Keterangan ukuran bertaut lewat `aria-describedby`.
- [ ] Kolom pencarian Cek Pendaftaran: `aria-invalid="true"` dan `aria-describedby` ke pesan galat saat galat; `autocapitalize="characters"` dan `spellcheck="false"`.
- [ ] Uji: izin dengan IP lain ditolak, batas 30 pencarian, hash tiruan memakai cost bawaan, pemeriksaan produksi.

## Berkas dan uji

`app/Controllers/CekPendaftaranController.php`, `app/Controllers/Admin/MasukController.php`, pemeriksaan boot (`app/Config/Boot/production.php` atau `app/Config/Events.php`), `app/Views/cek_pendaftaran.php`, `app/Views/cek_pendaftaran/_kartu.php`, `public/aset/js/konfirmasi.js` atau `kemajuan.js`, `dokumen/final/panduan-pemasangan-produksi.md` (baris revisi). Uji `--filter "CekPendaftaran|Masuk|Bukti"`.

## Selesai bila

Uji terdampak lulus; Cek Pendaftaran dan unggah bukti dicoba di 390 px.

## Catatan

Pesan pemilik 4 Desember 2026 memilih: ikat izin Turnstile ke IP dan batasi pencarian per sesi; hash tiruan; gagal saat boot bila cookie aman mati.
