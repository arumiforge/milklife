# F13-01 Cetak BIB: tabel sekolah dan unduhan terpisah

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Panitia menemukan sekolah dengan cepat saat mencetak BIB untuk pengambilan 8 Desember, dan bisa mengunduh semua gambar atau semua PDF secara terpisah (K216).

## Hasil

- [ ] Daftar "Per sekolah" di `admin/nomor-atlet/cetak` menjadi tabel admin (`tabel-admin.js`, data JSON): kolom No (nomor urut), Sekolah, NPSN, Kabupaten, Kelompok umur (ringkas), Jumlah atlet, Unduh; berhalaman, cari, saringan kelompok umur dan kabupaten, urut per kolom; urutan nama alami (KARANGAN 2 sebelum KARANGAN 10).
- [ ] Per sekolah dua tombol berlabel (bukan ikon saja): **Gambar (ZIP JPG)** dan **PDF**.
- [ ] Unduh semua dipisah: **Semua gambar (ZIP JPG)** (satu folder per sekolah, JPG saja) dan **Semua PDF** (ZIP berisi satu PDF per sekolah); tidak ada lagi ZIP campuran. Keterangan ukuran/lama unduh tetap jelas.
- [ ] Kotak "Contoh hasil cetak" tidak tampil kosong: gambar contoh dimuat, atau keterangan jelas bila belum ada atlet ber-BIB.
- [ ] Nama berkas unduhan tetap rapi dan aman (nama sekolah + jenis).

## Berkas dan uji

`app/Controllers/Admin/CetakBibController.php`, `app/Libraries/HariLomba/CetakBib.php` (dan `GambarBib`/`TampilanBib` bila perlu), `app/Views/admin/hari_lomba/bib.php`, JS halaman baru (bentuk kolom didaftarkan lewat `TabelAdmin.bentuk.*`, **jangan ubah `tabel-admin.js`**), rute grup `nomor-atlet/cetak` di `app/Config/Routes.php` (hanya baris grup itu). Uji: `vendor/bin/phpunit --filter 'HariLombaBib|CetakBib|GambarBib'`.

## Selesai bila

Uji terdampak lulus, kedua ZIP terbuka dan isinya benar (dicoba dengan data contoh), halaman dicoba di 1366 px dan 390 px.

## Catatan

Gelombang 1. Jangan menyentuh berkas daftar ulang (F13-06) atau isian jam (F13-03). K137, K206, K216.
