# F13-06 Batal BIB diambil dan Ikut/Tidak ikut di Rekap kehadiran

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Bila panitia salah menandai saat daftar ulang 8 Desember, tanda bisa dibatalkan langsung dari Rekap kehadiran (K224 butir 1).

## Hasil

- [ ] Rekap per sekolah: tombol **Batalkan BIB diambil** pada baris yang sudah daftar ulang.
- [ ] Rekap per atlet: tombol **Batalkan Ikut** / **Batalkan Tidak ikut** pada atlet yang sudah diverifikasi.
- [ ] Setiap pembatalan memakai dialog konfirmasi (`konfirmasi.js`) yang menyebut sekolah/atlet dan akibatnya, tercatat di Riwayat (memakai rute dan aturan `batal-bib`/`batal-ikut` yang ada), lalu kembali ke rekap dengan saringan, halaman, dan posisi yang sama, dengan pesan sukses.
- [ ] Kolom rekap tidak terpotong: nama sekolah terbaca utuh (bukan "SD KARANGA… Selengkapnya" tiap baris), kolom status terlihat di 1366 px.
- [ ] Bentuk kolom tombol didaftarkan dari JS halaman (`TabelAdmin.bentuk.*`); **jangan ubah `tabel-admin.js`**.

## Berkas dan uji

`app/Controllers/Admin/DaftarUlangController.php`, `app/Views/admin/hari_lomba/daftar_ulang_rekap.php`, `_tab_daftar_ulang.php` bila perlu, pustaka rekap daftar ulang, JS halaman rekap. Uji: `--filter 'DaftarUlang'`.

## Selesai bila

Uji terdampak lulus; batal dicoba di peramban 1366 px dan 390 px, riwayat tercatat.

## Catatan

Gelombang 1. K195, K224.
