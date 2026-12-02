# F12-01 Menu daftar ulang seperti daftar hadir

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Panitia punya menu Daftar ulang sendiri untuk hari pengambilan nomor atlet (BIB): memindai kode QR bukti cetak, mencatat ofisial hadir dan BIB diambil, memverifikasi atlet Ikut atau Tidak ikut, dan melihat rekap kehadiran. (K195, K129)

## Hasil

- [ ] Butir menu sidebar **Daftar ulang** sendiri (bukan hanya tab Hari lomba), halaman pindai yang tetap terbuka untuk pindai berikutnya.
- [ ] Kamera: `BarcodeDetector` bila ada, selain itu jsQR lokal di `public/aset/vendor/` (disalin `alat/vendor.mjs` dari npm, tanpa CDN); alat pindai USB/Bluetooth (masukan seperti papan ketik, kirim otomatis saat Enter); ketik ID.
- [ ] Per pendaftaran Lunas: tombol **Ofisial hadir, BIB diambil** dengan waktu, petugas, nama pengambil (boleh kosong); bisa dibatalkan; tercatat di riwayat admin.
- [ ] Per atlet: **Ikut** / **Tidak ikut** (verifikasi ulang), Tandai semua ikut, batal; kolom baru di `atlet` lewat migrasi (data lama: belum diverifikasi).
- [ ] Rekap kehadiran per sekolah dan per atlet: kartu angka (sekolah sudah/belum, atlet ikut/tidak/belum), tabel berhalaman, saringan (status, KU, kabupaten, cari), urut per kolom, ekspor Excel dan PDF.
- [ ] Atlet Tidak ikut keluar dari pembagian heat dan daftar start (`SeriLintasan`, `DaftarPeserta`): satu fungsi penyaring bersama yang juga dipakai F12-02.
- [ ] Uji fitur dan unit; `agent/PETA-KODE.md` diperbarui.

## Berkas dan uji

`app/Controllers/Admin/DaftarUlangController.php`, `app/Libraries/HariLomba/DaftarUlang.php`, `app/Views/admin/hari_lomba/daftar_ulang*.php`, `public/aset/js/daftar-ulang.js`, `app/Libraries/Panel/MenuAdmin.php`, migrasi baru. `vendor/bin/phpunit --filter HariLomba`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
