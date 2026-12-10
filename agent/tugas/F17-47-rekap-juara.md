# F17-47 Rekap juara per kelompok klasemen

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Panitia dan publik punya rekap juara 1–3 tiap nomor lomba, dikelompokkan seperti klasemen tetapi bernama bebas, dengan unduhan resmi semua kelompok atau satu kelompok (K375).

## Hasil

- [ ] Menu admin **Rekap juara** di kelompok Hasil: satu bagian per kelompok klasemen (`MetodeKlasemen::susunan()`), nama bawaan dari kelompok umur ("KU 8 dan KU 10"), isian ubah nama per kelompok (pengaturan `RekapJuara.nama`, JSON kunci id kelompok umur terurut).
- [ ] Isi per nomor urut seperti hasil: babak Final saja (Trilomba gabungan), peringkat 1–3, kolom No, BIB, Nama, Sekolah, Hasil akhir terbaik, Juara; nomor beregu Nama = sekolah, ditambah nama regu bila sekolah punya lebih dari satu regu di nomor itu.
- [ ] Unduh PDF bergaya mono resmi (`PdfHariLomba`, A4/F4) dan Excel, semua kelompok atau satu kelompok.
- [ ] Halaman publik (tautan dari halaman Hasil), hanya nomor terbit, unduh PDF; alamat bersih Indonesia.
- [ ] Kosong yang jelas bila belum ada juara.

## Berkas dan uji

Pustaka baru `app/Libraries/Hasil/RekapJuara.php`, pengendali admin dan publik, view admin dan publik, view PDF, `app/Config/Routes.php`, `app/Libraries/Panel/MenuAdmin.php`, `app/Views/hasil/index.php` (tautan), `HasilLomba::juara()`/`klasemen()` dipakai ulang.

Uji: `vendor/bin/phpunit --filter 'RekapJuara|MenuAdmin|KlasemenSekolahTest'`.

## Selesai bila

Uji lulus; rekap tampil per kelompok, nama bisa diubah, PDF dan Excel terunduh, publik hanya nomor terbit.

## Catatan

Keputusan K375.
