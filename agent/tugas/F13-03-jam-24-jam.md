# F13-03 Jam 24 jam di mana pun

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Semua jam tampil dan diisi sebagai `07.00`, tanpa AM/PM dan tanpa "WIB" (K217).

## Hasil

- [ ] Pembantu tunggal untuk tampilan jam (misalnya `jam_id()` di helper yang ada) dan pengurai isian (`07.00`, `07:00`, `0700`, `7.5` ditolak dengan pesan jelas), dengan uji unit.
- [ ] Komponen isian jam 24 jam (`komponen('isian_jam', …)`: `type="text"`, `inputmode="numeric"`, pola, petunjuk "Contoh: 07.00", JS kecil yang merapikan saat keluar isian; tanpa skrip/gaya sebaris, CSP ketat). Semua `<input type="time">` diganti.
- [ ] Semua `datetime-local` di panel (Pengaturan > Pendaftaran, Agenda, dan lainnya) diganti isian tanggal + isian jam 24 jam; nilai lama tetap terbaca dan tersimpan sama.
- [ ] Tulisan "WIB" dibuang dari tampilan, PDF, Excel (petunjuk), teks bawaan Bantuan (`FaqBawaan`, `FaqTahap12`; jawaban yang sudah di basis data disesuaikan lewat `data:sesuaikan` bila teksnya masih bawaan), Agenda halaman depan, lembar juri, jadwal publik dan PDF, seri.
- [ ] Format jam di tampilan selalu titik (`07.00`), termasuk JS (`admin-jadwal-pertandingan.js` pratinjau isi berurutan).

## Berkas dan uji

`app/Helpers/*`, baru `app/Views/komponen/isian_jam.php`, baru `public/aset/js/isian-jam.js`, `app/Views/admin/jadwal_pertandingan/*`, `public/aset/js/admin-jadwal-pertandingan.js`, `app/Views/admin/hasil/babak.php` (isian jam babak saja), `app/Views/admin/juri/*`, `app/Views/jadwal/*`, `app/Views/seri/*`, `app/Views/beranda/_jadwal.php`, `app/Views/beranda/_kepala.php`, `app/Views/admin/pengaturan/pendaftaran.php`, `app/Views/admin/pengaturan/jadwal/*` + pengendalinya, `app/Libraries/TahapBerikutnya.php`, `app/Libraries/Hasil/UnduhanSeri.php`, `app/Libraries/Hasil/JadwalExcel.php` (teks petunjuk), `app/Libraries/Bantuan/*`, `app/Commands/SesuaikanData.php`. **Jangan ubah** berkas Cetak BIB (F13-01) dan daftar ulang (F13-06); bila ada jam berformat salah di sana, tulis di laporan. Uji: `--filter 'Jadwal|Agenda|PengaturanPendaftaran|TahapBerikutnya|Faq|LembarJuri|Tampilan'` dan uji baru.

## Selesai bila

`grep -rn 'type="time"\|datetime-local\|WIB' app/Views app/Libraries public/aset/js` hanya menyisakan komentar; halaman yang diubah dicoba dengan peramban berbahasa Inggris (en-US) di 1366 px dan 390 px tanpa AM/PM.

## Catatan

Gelombang 1. K217.
