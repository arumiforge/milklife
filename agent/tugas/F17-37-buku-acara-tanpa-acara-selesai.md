# F17-37 Buku Acara tanpa acara yang sudah ada hasilnya

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Buku Acara dari menu Buku Acara hanya memuat acara yang belum berlangsung: daftar start yang hasilnya masih kosong (K363, koreksi atas F17-36).

## Hasil

- [x] `BukuAcara::data()`: tiap acara membawa `ada_hasil` (minimal satu peserta punya prestasi atau keterangan, walau belum terbit; komponen Trilomba dari isian komponen itu).
- [x] `PilihanBukuAcara`: centang `selesai=lewati` "Lewati acara yang sudah ada hasilnya", dicentang bawaan di menu bersama empat centang F17-36.
- [x] Halaman menu: per hari jumlah acara, yang sudah dibagi, dan yang sudah ada hasilnya; pesan bila tidak ada acara yang bisa dicetak.

## Berkas dan uji

`Libraries/HariLomba/BukuAcara.php`, `Libraries/HariLomba/PilihanBukuAcara.php`, `Controllers/Admin/BukuAcaraController.php`, view `admin/buku_acara/index.php`.

Uji: `vendor/bin/phpunit --filter BukuAcaraTest`.

## Selesai bila

Uji lulus; di staging Buku Acara hari berjalan hanya berisi acara yang hasilnya masih kosong, Hal. di jadwal kosong untuk acara yang sudah berlangsung.
