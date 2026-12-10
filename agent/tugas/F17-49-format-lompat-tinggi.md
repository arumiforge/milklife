# F17-49 Lompat Tinggi: ketinggian, percobaan O/X, best dan peringkat otomatis

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Wasit mengisi Lompat Tinggi seperti lembar resmi: ketinggian sebagai kolom, tiap ketinggian beberapa kotak O/X; sistem menghitung best dan peringkat; laporan menampilkan tabel ketinggian (K377).

## Hasil

- [x] Kolom baru `nomor_lomba.jumlah_ketinggian` (3–10, kosong = 8) dan `nomor_lomba.percobaan_ketinggian` (1–5, kosong = 3), diisi di Pengaturan > Nomor lomba untuk nomor Lompat Tinggi, ikut paket pindah server dan cadangan.
- [x] Isian wasit (ponsel dan tabel laptop): kepala kolom ketinggian bisa diisi angka sentimeter (90, 95, 100), naik, sebanyak Banyak ketinggian; tiap atlet per ketinggian kotak percobaan O/X/kosong (ketuk berganti kosong → O → X, atau ketik o/x/0); O tampil sebagai lingkaran; kolom Best dan Peringkat terisi sendiri, Peringkat boleh diubah wasit.
- [x] Server: tanda per ketinggian tetap disimpan di `hasil.ketinggian` (JSON cm => tanda seperti `XXO`), daftar di `babak.ketinggian`; prestasi = best dihitung server; peringkat kosong diisi aturan hitung mundur (best, gagal di best, total gagal); tanda lama `P`, `XP` tetap terbaca.
- [x] Laporan: halaman hasil admin dan publik, PDF hasil nomor, Buku Hasil, Buku Lomba, Excel menampilkan kolom ketinggian dengan tanda, lalu Best dan Peringkat; pilihan Hanya hasil terbaik tetap menyembunyikan kolom ketinggian.
- [x] Isi peringkat dari prestasi (`urut-peringkat.js`, `BantuUrutPeringkat`) memakai aturan hitung mundur untuk Lompat Tinggi.

## Berkas dan uji

`app/Libraries/Hasil/LompatTinggi.php`, `IsianWasit.php`, `HasilLomba.php`, `BukuHasil.php`, `UnduhanHasil.php`, `app/Models/NomorLombaModel.php`, `app/Views/admin/wasit/babak.php`, `admin/hasil/babak.php`, `hasil/buku_hasil_pdf.php`, view hasil publik, `public/aset/js/admin-wasit.js`, `urut-peringkat.js`, `app/Libraries/Panel/PaketPendaftaran.php`, migrasi baru `2026-12-10-160000_TambahAturanLompatTinggi`.

Uji: `vendor/bin/phpunit --filter 'LompatTinggi|IsianWasit|WasitTest|BukuHasil|NomorLombaAturanTest|PaketPendaftaran|Cadangan'`.

## Selesai bila

Uji lulus; di Isian wasit Lompat Tinggi, isi 90/95/100 dan O/X, best dan peringkat terisi, laporan PDF menampilkan tabel ketinggian.

## Catatan

Keputusan K377. Setelah F17-48.
