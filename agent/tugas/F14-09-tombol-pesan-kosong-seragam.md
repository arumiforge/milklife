# F14-09 Tombol, kotak pesan, dan keadaan kosong seragam

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Tombol, kotak pesan, dan keadaan kosong tampil dan berperilaku sama di halaman publik dan panel admin (K247 butir 1 dan 2).

## Hasil

- [ ] `komponen('tombol')`: ukuran `kecil` menjadi `min-h-11`; tambalan `'kelas' => 'min-h-11'` (sekitar 59 tempat) dihapus; varian baru `bahaya-garis` (garis merah, teks merah, latar putih).
- [ ] Tombol buatan tangan (sekitar 35, misalnya `beranda/_jadwal.php:77`, `_tahap.php:55`, `_lokasi.php:43`, `_kontak.php:100,104`, `_aplikasi_publik.php:91`, `_bagikan_publik.php:42`, `_ajakan_aplikasi.php:28`) dan konstanta tombol wizard di `KelasTampilan.php` memakai kelas komponen yang sama; semua tombol utama publik bergaya sapuan kuas (`tombol-utama-berart`).
- [ ] Tombol hapus: hapus baris `bahaya-garis`, tindakan final `bahaya`; gaya lain (`kedua` dengan teks merah, garis `border-red-300`, tautan merah) diganti.
- [ ] Tombol unduh Excel/ZIP/JPG di panel memakai `tombol_unduh` ikon saja dengan ikon Excel satu jenis, kecuali unduhan besar sekali jalan (Cadangan, BIB semua sekolah); tombol kecil buatan di `hari_lomba/bib.php` diganti.
- [ ] `komponen('peringatan')` mendapat parameter `atribut` (id, `data-*`, `hidden`); sekitar 42 kotak kuning/merah/biru buatan tangan dipindah ke komponen; satu gaya info.
- [ ] Keadaan kosong: `komponen('kosong')` dengan `padat` bila satu bagian kosong; satu baris `text-sm text-gray-600` bila daftar di dalam bagian kosong; kotak bergaris putus buatan tangan dan `<p>Belum ada…</p>` bergaris diganti.
- [ ] Uji terdampak disesuaikan (uji yang mencari kelas lama); halaman yang berubah dicoba di 1366 px dan 390 px.

## Berkas dan uji

`app/Views/komponen/tombol.php`, `peringatan.php`, `kosong.php`, `tombol_unduh.php`, `app/Libraries/Pendaftaran/KelasTampilan.php`, dan view yang memakai pola lama (cari dengan grep: `'kelas' => 'min-h-11'`, `text-red-700`, `border-red-300`, `bg-yellow-50`, `border-dashed`, `Belum ada`). Dikerjakan di gelombang 4 setelah F14-04 sampai F14-08 digabung. Uji `--filter "Komponen|Tombol|TataLetak"` dan uji halaman yang tersentuh.

## Selesai bila

Uji terdampak lulus; grep pola lama di `app/Views` tidak menemukan sisa selain yang dicatat sebagai pengecualian.

## Catatan

Temuan tinjauan penyeragaman 4 Desember 2026 butir 1–6; wawancara tahap 3 (K247).
