# F18-15 Dasbor menurut tahap acara

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Dasbor menampilkan yang penting untuk tahap acara yang sedang berjalan, bukan ±35–45 kartu sekaligus (K392 butir 4). Gelombang 6.

## Hasil

- [ ] Tahap dihitung otomatis: sebelum pendaftaran tutup = Pendaftaran; setelah tutup sampai hari terakhir lomba = Hari lomba; sesudahnya atau Mode arsip menyala = Setelah lomba (dari tanggal Agenda dan pengaturan yang ada; urutan menu K304 butir 4 memakai aturan yang sama bila cocok).
- [ ] Admin bisa memilih tahap lain dari Dasbor (Otomatis / Pendaftaran / Hari lomba / Setelah lomba), disimpan di pengaturan dan berlaku untuk semua admin; pilihan Otomatis mengembalikan hitungan sendiri.
- [ ] Atas: Hari ini dan Tahap berikutnya. Bagian lain (`dasbor.php`: Keadaan pendaftaran, Ringkasan pendaftaran l.216-266, Atlet unik dan tabel KU l.269-333, Persiapan lomba l.336-376, Angka lain l.381-425) tampil atau dilipat dalam **Ringkasan lengkap** menurut tahap.
- [ ] Tandai selesai / Batalkan (l.146-151) menjadi kotak centang kecil di pojok kartu tahap, terpisah dari tautan; perilaku K323 tetap.
- [ ] `agent/ATURAN.md` baris Tahap berikutnya (l.238) disesuaikan.

## Berkas dan uji

`DasborController.php`, `dasbor.php`, pustaka tahap acara baru (kelas tanpa HTTP dengan uji unit), `MenuAdmin.php` bila memakai aturan tahap yang sama.

Uji: `vendor/bin/phpunit --filter 'Dasbor|TahapAcara|LangkahDasbor|MenuAdmin'`.

## Selesai bila

Uji lulus; Dasbor hari lomba menampilkan Hari ini dan Tahap berikutnya di atas, sisanya terlipat; pilihan tahap admin berlaku untuk admin lain.

## Catatan

K392 butir 4.
