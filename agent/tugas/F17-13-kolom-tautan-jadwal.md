# F17-13 Tabel Jadwal publik: Daftar heat dan Lihat hasil kolom sendiri

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Tautan di tabel Jadwal publik layar lebar tidak lagi berganti baris (K340).

## Hasil

- [x] Kolom **Daftar heat** dan **Hasil** sendiri, isi satu baris tanpa patah; "Hasil menyusul" di kolom Hasil.
- [x] Kolom Daftar heat hanya bila daftar heat publik menyala (`SeriLintasan::tampil()`).
- [x] Kartu ponsel tetap.

## Berkas dan uji

`app/Views/jadwal/index.php`.

Uji: `vendor/bin/phpunit --filter 'JadwalPertandinganTest|SeriLintasanTest'`.

## Selesai bila

Uji lulus; di staging layar 1280 px, Daftar heat dan Lihat hasil masing-masing satu baris.
