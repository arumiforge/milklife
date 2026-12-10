# F17-43 Tombol panah kecil di semua layar videotron

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Petugas videotron bisa pindah slide tanpa papan ketik: tiap tampilan `/layar/...` punya dua tombol panah kecil Sebelumnya/Berikutnya di pojok kanan bawah, tipis dan agak tembus pandang (K370).

## Hasil

- [x] `app/Views/layar/index.php`: `nav.vt-panah[data-panah-layar]` berisi dua tombol (`data-panah="sebelum"` dan `"sesudah"`), ikon chevron bergaris tipis. Tidak ada di pratinjau.
- [x] `public/aset/js/layar.js`: `geser(arah)` dipakai bersama tombol papan ketik dan tombol panah. Tampilan tetap membuka `navigasi.sebelum/sesudah`; Semua hasil hari ini dan papan putar pindah slide. Di tampilan tetap tombol mati (redup) bila tidak ada tampilan sebelum/sesudahnya.
- [x] `public/aset/tailwind/masukan.css`: `.vt-panah` (pojok kanan bawah, bulat 2,25rem, garis 1px putih tipis, latar hitam samar, opasitas 45 %, jelas saat disentuh atau difokus, 15 % saat mati).
- [x] `alat/uji-layar.mjs`: kerangka uji berisi tombol panah; uji letak, ukuran, opasitas, status di awal deret, klik Berikutnya di tampilan tetap dan di Semua hasil hari ini, pratinjau tanpa tombol.

## Berkas dan uji

`app/Views/layar/index.php`, `public/aset/js/layar.js`, `public/aset/tailwind/masukan.css`, `alat/uji-layar.mjs`.

Uji: `npm run uji:layar` (tampilan tetap, hasil satu hari, pratinjau), `TampilanVideotronTest`, `PapanVideotronTest`.

## Selesai bila

Uji lulus; di staging tiap tautan videotron menampilkan dua panah kecil di pojok kanan bawah dan klik panah berpindah seperti tombol panah papan ketik.

## Catatan

Permintaan pemilik 10 Desember 2026: "semua layar videotron ada arrow kecil back next di pojok kanan bawah tipis, sedikit transparan".

Tanpa migrasi.
