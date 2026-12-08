# F16-07 Tahap berikutnya di dasbor admin diatur dari panel

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 2, sejajar dengan F16-02 dan F16-05. Stempel migrasi: `2026-12-09-100000` |
| Keputusan | K323, K317; K203, F12-07 |

## Tujuan

Panitia melihat langkah mana yang sudah beres dan mana yang belum di dasbor, dan bisa mencoret, menambah, atau mengubah langkah sendiri.

## Latar

Kartu "Tahap berikutnya" (`app/Views/admin/dasbor.php` sekitar baris 128–166) diisi `App\Libraries\Panel\TahapBerikutnya::langkah()`: tujuh langkah tetap; tanggal teknik dan daftar ulang dicari dari judul Agenda dengan pola (`POLA_TEKNIK`, `POLA_BIB`); coret hanya bila `selesai` dari data (bukti, BIB, heat, hasil); `teknik`, `daftar_ulang`, `juri`, `klasemen` tidak pernah selesai, tanggal lewat hanya memberi label "Sudah lewat". Kartu tampil hanya setelah pendaftaran ditutup.

## Hasil

- [ ] Tabel `langkah_dasbor` (migrasi `2026-12-09-100000`): id, judul, keterangan (boleh kosong), tanggal (DATE, boleh kosong), tautan (jalur panel `admin/...`, boleh kosong, divalidasi jalur dalam), pemicu (kunci pemicu lama atau kosong), keadaan (`otomatis`/`selesai`/`belum`), urutan, waktu dibuat/diubah. Isi awal tujuh langkah lama dengan judul, ikon/pemicu, tautan, dan tanggal yang sekarang dihitung (bila ada) — diisi sekali saat migrasi atau saat tabel kosong pertama kali dibaca.
- [ ] Aturan murni (unit): Otomatis = selesai bila pemicu menyatakan selesai **atau** tanggal sudah lewat (lewat pukul 23.59 hari itu, zona waktu aplikasi); Selesai/Belum menimpa. Langkah Belum yang tanggalnya lewat diberi lencana oranye "Sudah lewat".
- [ ] Kartu dasbor: langkah selesai **dicoret, hijau pudar, ikon centang**; tombol kecil per langkah **Tandai selesai** / **Batalkan** (POST, CSRF, kembali ke dasbor, pesan singkat); tautan **Atur langkah**.
- [ ] Halaman pengaturan langkah (misalnya Pengaturan > Tahap dasbor, atau rute `admin/dasbor/langkah`): tambah, ubah, hapus dengan konfirmasi, naik/turun, keadaan Otomatis/Selesai/Belum; hanya akun admin. Butir di daftar Pengaturan (`BerandaPengaturanController::daftarHalaman()`).
- [ ] Kartu tetap tampil hanya setelah pendaftaran ditutup (seperti sekarang) kecuali ada langkah yang diisi manual; tentukan dan catat di PR.
- [ ] Teks dengan skill `bahasa-indonesia-plain`.

## Berkas dan uji

Migrasi `2026-12-09-100000`, model baru `LangkahDasborModel`, `app/Libraries/Panel/TahapBerikutnya.php`, `app/Controllers/Admin/DasborController.php`, pengendali pengaturan baru, `app/Views/admin/dasbor.php` (hanya kartu Tahap berikutnya), view pengaturan baru, rute di `app/Config/Routes.php`, `BerandaPengaturanController::daftarHalaman()`. Uji: unit aturan, b/f `TahapBerikutnyaTest`, `vendor/bin/phpunit --filter "TahapBerikutnya|Dasbor|BerandaPengaturan"`, `npm run bangun`.

## Selesai bila

Uji lulus (isi awal tujuh langkah, coret otomatis karena data, coret otomatis karena tanggal lewat, timpa Selesai/Belum, tambah/hapus/urut); tangkapan layar kartu dasbor dan halaman pengaturan. Langkah pasang di PROGRES: migrasi `2026-12-09-100000`.
