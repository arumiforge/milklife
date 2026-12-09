# F17-29 Klasemen sementara sampai semua nomor selesai, kartu beranda

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Beranda dan halaman klasemen tidak menyebut juara umum selama pertandingan masih berlangsung di KU mana pun (K354).

## Hasil

- [x] `Klasemen::tandaiStatus()` status Otomatis: sementara selama ada nomor belum selesai di klasemen mana pun; `belum_semua` dan kalimat `teksSementara()` untuk klasemen yang nomornya sudah selesai.
- [x] Beranda `beranda/_hasil.php`: kartu sementara tanpa piala dan gambar medali (angka 1–3, ikon jam pasir, kalimat `[data-beranda-sementara]`); satu klasemen satu kartu di tengah.

## Berkas dan uji

`Libraries/Hasil/Klasemen.php`, view `beranda/_hasil.php`.

Uji: `vendor/bin/phpunit --filter 'HasilKlasemenTest|HalamanDepanAngkaHasilTest|KlasemenSekolahTest'`.

## Selesai bila

Uji lulus; di staging, selama KU lain masih bertanding beranda menulis "Klasemen sementara KU 12" tanpa medali.
