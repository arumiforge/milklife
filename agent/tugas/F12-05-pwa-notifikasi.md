# F12-05 Pasang aplikasi (PWA) dan notifikasi web push

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Pengunjung bisa memasang web sebagai aplikasi dan mengizinkan notifikasi; panitia mengirim notifikasi dari panel. (K201)

## Hasil

- [x] Manifest `display: standalone`, service worker di akar (`/sw.js`) dengan cakupan aman (tanpa tembolok halaman admin dan data pribadi), halaman luring sederhana.
- [x] Menu publik **Pasang aplikasi** (prompt `beforeinstallprompt`; iPhone: petunjuk Bagikan > Tambah ke Layar Utama).
- [x] Pustaka `minishlink/web-push`; perintah `php spark notifikasi:kunci` membuat kunci VAPID ke `.env` (kunci di `.env.example` tanpa nilai); tabel langganan.
- [x] Tombol **Izinkan notifikasi** publik; panel admin menu Notifikasi: tulis judul, isi, tautan, kirim ke semua, riwayat kiriman (jumlah terkirim/gagal), langganan kedaluwarsa dihapus.
- [x] CSP dan `KepalaKeamananTest` tetap lulus; uji unit dan fitur.

## Berkas dan uji

`public/manifest.webmanifest`, `public/sw.js`, `app/Controllers/NotifikasiController.php`, `app/Controllers/Admin/NotifikasiController.php`, `app/Libraries/Notifikasi/`, migrasi, `composer.json`. `vendor/bin/phpunit --filter Notifikasi`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
