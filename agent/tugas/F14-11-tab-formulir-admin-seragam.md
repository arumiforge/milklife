# F14-11 Tab dan formulir panel admin seragam

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Tab dan formulir di panel admin satu gaya (K247 butir 4).

## Hasil

- [ ] Komponen baru `komponen('tab')`: pil biru terisi seperti `hari_lomba/_tab.php`, dengan `aria-current="page"` (tautan) atau pola tab yang dapat dipakai papan ketik; dipakai di `pengaturan/_navigasi.php`, `hari_lomba/_tab.php`, `_tab_daftar_ulang.php`, `rekap/index.php` (dua tempat), `daftar_ulang_rekap.php`.
- [ ] Formulir panel: `$kelasIsian` dan `$label` salinan (sekitar 15 dan 28 berkas) diganti kelas bersama (pola `komponen('isian')`): tinggi isian `min-h-11`, label `text-gray-900` tebal sedang, teks bantuan `text-gray-600`.
- [ ] Kartu panel yang menyalin kelas `$kartu` sendiri memakai kelas bersama; tanggal di `pengaturan/cadangan.php` memakai `tanggal_id()`.
- [ ] Uji terdampak disesuaikan; halaman Pengaturan, Hari lomba, Rekap, dan formulir yang berubah dicoba di 1366 px dan 390 px.

## Berkas dan uji

`app/Views/komponen/` (baru `tab.php`), `app/Views/admin/pengaturan/`, `app/Views/admin/hari_lomba/`, `app/Views/admin/rekap/`, view formulir panel lain yang memakai `$kelasIsian`. Gelombang 4 setelah F14-04 sampai F14-08 digabung. Uji `--filter "Pengaturan|HariLomba|Rekap|Admin"`.

## Selesai bila

Uji terdampak lulus; grep `\$kelasIsian =` di `app/Views/admin` tidak menemukan salinan.

## Catatan

Temuan tinjauan penyeragaman 4 Desember 2026 butir 9–11; wawancara tahap 3 (K247).
