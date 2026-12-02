# F13-07 Seri dan lintasan rapi dan perbaikan UI/UX panel admin

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Halaman admin yang dipakai di hari lomba ringkas, jelas langkahnya, dan tidak terlalu lebar atau tinggi (K224 butir 3).

## Hasil

- [ ] **Seri dan lintasan**: tabel ringkas semua babak (KU, nomor, babak, nomor acara, hari/jam, jumlah heat, status Dikunci/Belum dibagi) dengan saringan KU, hari, status, dan cari; tombol unduh per hari berlabel; nomor tanpa babak dikelompokkan sekali, bukan baris "Belum ada babak" berulang; langkah berikutnya jelas.
- [ ] **Dasbor**: angka "Persiapan lomba" dan "Angka lain" tidak berulang; bagian jarang dipakai bisa dilipat.
- [ ] **Pengaturan > Nomor lomba**: satu tabel dengan saringan KU, bukan satu tabel per KU dengan kontrol berulang.
- [ ] **Sekolah > Nama desa** tidak butuh 10 detik (periksa kueri).
- [ ] Temuan audit kecil lain yang ditemukan saat mengerjakan (tombol ikon tanpa label di tempat penting, teks pengantar panjang) dicatat dan diperbaiki.
- [ ] Tangkapan layar sebelum/sesudah 1366 px dan 390 px untuk halaman yang diubah ada di isi PR (tautan atau ringkasan ukuran tinggi halaman).

## Berkas dan uji

`app/Controllers/Admin/SeriController.php`, `app/Views/admin/seri/*`, `app/Views/admin/dasbor.php`, `app/Libraries/Panel/RingkasanDasbor.php`, `app/Views/admin/pengaturan/nomor_lomba/index.php`, sekolah nama desa. Uji: `--filter 'Seri|Dasbor|RingkasanDasbor|NomorLomba|Sekolah'`.

## Selesai bila

Uji terdampak lulus dan halaman yang diubah dicoba di 1366 px dan 390 px.

## Catatan

Gelombang 3, setelah gelombang 2 tergabung. Audit koordinator 2 Desember 2026. K224.
