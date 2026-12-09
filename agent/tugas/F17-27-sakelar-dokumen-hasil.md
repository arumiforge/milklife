# F17-27 Sakelar tanda CR dan teks peringkat gabungan di dokumen

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Panitia bisa mencetak dokumen hasil tanpa tanda CR atau tanpa kalimat "Peringkat gabungan semua …" bila diperlukan (K351).

## Hasil

- [x] `Config/DokumenHasil` (`tanda_rekor`, `teks_gabungan`, bawaan menyala) dan `Hasil/DokumenHasil` (`tandaRekor()`, `teksGabungan()`, `simpan()`, `bersihkan()`).
- [x] Buku Hasil dan PDF hasil nomor (`BukuHasil::isi()`, kunci tembolok ikut sakelar), Excel hasil nomor (`UnduhanHasil`), PDF daftar heat (`seri/pdf.php`), Rekap UPP PDF (`UnduhanRekapUpp::kolom()`).
- [x] Pengaturan > Aturan klasemen bagian Isi dokumen hasil (`[data-dokumen-hasil]`).

## Berkas dan uji

`app/Config/DokumenHasil.php`, `Libraries/Hasil/DokumenHasil.php`, `BukuHasil.php`, `UnduhanHasil.php`, `UnduhanRekapUpp.php`, `MetodeKlasemenController.php`, view `admin/pengaturan/hasil.php`, `hasil/buku_hasil_pdf.php`, `seri/pdf.php`.

Uji: `vendor/bin/phpunit --filter 'HasilLengkapTest|RekapUppTest|KlasemenSekolahTest'`.

## Selesai bila

Uji lulus; di staging, mematikan Tanda CR menghilangkan CR dari Buku Hasil PDF tetapi tidak dari halaman Hasil.
