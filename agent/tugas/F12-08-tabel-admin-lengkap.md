# F12-08 Semua tabel admin berhalaman, bersaringan, dan bisa diurutkan

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Setiap tabel di panel admin bisa dibagi halaman, disaring, dan diurutkan, dan data yang belum punya ekspor mendapat Excel/PDF. (K203)

## Hasil

- [x] Audit semua tabel admin (daftar di deskripsi PR); yang belum berhalaman, bersaringan, atau bisa diurutkan dilengkapi lewat `TabelSisiServer`/`tabel-admin.js`.
- [ ] Halaman Rekap berhalaman (semua jenis rekap). Ditunda ke F12-07, pemilik tabel Rekap (pembagian kerja Tahap 12); mekanisme umum `tabel-admin.js` sudah siap dipakai.
- [x] Ekspor Excel/PDF untuk tabel yang belum punya.
- [x] Tidak menyentuh tabel milik F12-01 (daftar ulang) dan F12-07 (atlet unik, riwayat).

## Berkas dan uji

`public/aset/js/tabel-admin.js`, `app/Libraries/Panel/TabelSisiServer.php`, view admin. `vendor/bin/phpunit --testsuite fitur`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
