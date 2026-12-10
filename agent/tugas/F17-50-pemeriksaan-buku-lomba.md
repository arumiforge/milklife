# F17-50 Pemeriksaan data Buku Lomba dua kolom dan ringkas

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Bagian Pemeriksaan data di menu Buku Lomba tidak memanjang: kartu per hari dua kolom, isinya terpotong dengan tombol Lihat semua (K378).

## Hasil

- [x] Kartu per hari dalam kisi dua kolom mulai layar lebar, satu kolom di ponsel.
- [x] Daftar babak tiap kartu terpotong (misalnya 5 baris pertama) dengan tombol **Lihat semua (n)** dan **Ringkas**; tanpa skrip semua tampil.
- [x] Bisa dipakai lagi (`data-` atribut umum) bila halaman lain perlu.

## Berkas dan uji

`app/Views/admin/buku_lomba/index.php`, skrip kecil baru atau yang ada (`public/aset/js/`), `komponen('peringatan')` bila perlu.

Uji: `vendor/bin/phpunit --filter 'BukuLomba'`.

## Selesai bila

Uji lulus; halaman Buku Lomba dengan banyak babak belum siap tampil dua kolom dan ringkas.

## Catatan

Keputusan K378.
