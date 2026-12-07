# F15-17 Rekap juara per UPP untuk panitia

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 3, sejajar dengan F15-12; UPP pertama Rabu 9 Desember 11.30; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Keputusan | K276, K278 |

## Tujuan

Pada setiap Upacara Penghormatan Pemenang (UPP), panitia dan pembawa acara punya rekap juara 1–3 semua nomor di UPP itu, siap dibaca di layar atau dicetak.

## Latar

- Butir UPP sudah ada di jadwal (`butir_jadwal` jenis `upp`, kolom `nomor` berisi daftar ID nomor lomba, `teks` tambahan; K220). Contoh isi: Rabu 11.30 "Lari 1000 m putra dan putri, tolak peluru putra, lompat jauh putri"; Sabtu 16.00 ditambah "Juara Umum KU 10, 12, 15 dan 18".
- Contoh Seri 1 dari panitia (Word, Tahoma 14, A4, tidak disimpan di repo): judul "REKAP HASIL JUARA / MILKLIFE ATLETIK CHALLENGE KU 10 / SERIES I TAHUN 2026", per nomor bernomor urut ("1. LARI 40M PUTRA") tabel NO, BIB, NAMA, SEKOLAH, HASIL, JUARA; nomor beregu tabel NO, SEKOLAH (+ regu A/B), JUARA, WAKTU. Contoh itu berisi salah ketik (nomor ganda, juara 2 di baris pertama); sistem menampilkan juara apa adanya dari isian juri (K197) tetapi urut menurut juara.
- Gaya cetak: lembar resmi mono seperti buku resmi panitia Seri 2 (Courier Prime; kepala "MILKLIFE ATHLETIC CHALLENGE / SERI 2 TAHUN 2026", garis `====`, kaki "n dari N").

## Hasil

- [ ] Huruf **Courier Prime** (Regular dan Bold, OFL, sertakan lisensinya) didaftarkan di mPDF dan dimuat lewat `@font-face` untuk panel. Bila F15-18 dikerjakan lebih dulu, pakai yang sudah ada.
- [ ] Pustaka rekap (misalnya `App\Libraries\Hasil\RekapUpp`): untuk satu butir UPP, setiap nomor di daftarnya → babak **Final** → peserta dengan peringkat 1–3 dari hasil yang sudah diisi, **walau belum terbit**; peringkat sama tampil apa adanya; nomor multi (Trilomba) memakai total poin; nomor beregu memakai nama sekolah + regu dan anggota regu (inti dulu, cadangan bertanda). Nomor yang Final-nya belum lengkap atau belum ada diberi tanda "Hasil belum lengkap". UPP yang `teks`-nya menyebut juara umum, atau UPP terakhir di hari terakhir, memuat juara umum per KU dari `Klasemen` (metode di Pengaturan > Hasil), juara 1–3 sekolah.
- [ ] Halaman panel **Rekap UPP** (admin; tautan dari Jadwal pertandingan di setiap baris UPP dan dari menu Hari lomba): pilih hari dan UPP, tampilan besar mudah dibaca di ponsel pembawa acara, bergaya mono.
- [ ] Unduhan (A4 atau F4 lewat `KertasPdf`, K278) **PDF per UPP**, **PDF satu hari** (semua UPP hari itu, tiap UPP mulai halaman baru), dan **Word (.docx)** per UPP: kepala acara, "REKAP JUARA UPP — Rabu, 9 Desember 2026 pukul 11.30", per nomor "1. Lari 1000 m Putri · KU 12 (Kode 101)", tabel Juara, BIB, Nama, Sekolah, Prestasi, **Paraf**; nomor beregu berisi sekolah + regu lalu anggota; tanda CR bila ada.
- [ ] Word memakai pustaka baru `phpoffice/phpword` (tambahkan ke composer; periksa lisensi LGPL dan ukuran image Docker) dengan huruf Courier Prime bila terpasang di komputer pembuka, cadangan Courier New.
- [ ] Hanya admin; tidak ada versi publik. Tidak memuat NISN atau data pribadi selain nama, BIB, dan sekolah.

## Berkas dan uji

Pustaka baru di `app/Libraries/Hasil/`, controller panel baru atau `JadwalPertandinganController`, view `app/Views/admin/rekap_upp/`, `app/Libraries/HariLomba/PdfHariLomba.php` (huruf), `app/Libraries/Panel/MenuAdmin.php`, `app/Config/Routes.php`, `composer.json`/`composer.lock`, `Dockerfile` bila perlu. Uji: `vendor/bin/phpunit --filter "RekapUpp|ButirJadwal|Klasemen|JadwalPertandingan"`: juara dari hasil belum terbit, peringkat sama, nomor beregu dengan anggota, hasil belum lengkap bertanda, juara umum di UPP terakhir, akses admin saja.

## Selesai bila

Uji lulus; dari data uji, halaman Rekap UPP Rabu 11.30 menampilkan empat nomor dengan juara 1–3; PDF per UPP, PDF satu hari, dan .docx bisa dibuka dan dilampirkan tangkapannya di PR.
