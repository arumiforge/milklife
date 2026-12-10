# F18-03 Perbaikan kecil Pengaturan

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Tiga halaman Pengaturan tidak lagi menyesatkan admin: Aturan klasemen, Notifikasi, dan Tahap dasbor (K394). Gelombang 1.

## Hasil

- [ ] Aturan klasemen (`app/Views/admin/pengaturan/hasil.php:118-123`): isian Poin per peringkat tampak mati dan tidak bisa diisi saat metode Medali dipilih, hidup lagi saat Poin dipilih (skrip berkas, bukan sebaris); nilai lama tetap tersimpan. Pakai `readonly` (atau server menyimpan poin lama saat Medali), bukan `disabled`: isian `disabled` tidak terkirim dan `MetodeKlasemen::periksa()` (`app/Libraries/Hasil/MetodeKlasemen.php:182-186`) menolak simpan tanpa 8 nilai. Dengan Medali, poin tidak dipakai di klasemen, Rekap juara per sekolah, PDF, maupun Laporan akhir (K342, K395 butir 3). Kalimat "Kolom poin tampil di klasemen apa pun metodenya" (l.42) disesuaikan dengan K342.
- [ ] Notifikasi (`app/Views/admin/pengaturan/notifikasi/index.php:97`): contoh isian Tautan berupa jalur singkat `/jadwal`, sama dengan teks bantuan (K308).
- [ ] Tahap dasbor (`app/Views/admin/pengaturan/tahap_dasbor/_isian.php:50`): tujuan langkah dipilih dari daftar berlabel menurut menu panel ("BIB › Urutkan BIB", diambil dari `MenuAdmin`), dengan pilihan "Jalur lain" yang tetap menerima jalur ketik `admin/…`; daftar langkah (`tahap_dasbor/index.php:82`) menampilkan label tujuan, bukan jalur mentah. Data lama tetap terbaca.

## Berkas dan uji

`pengaturan/hasil.php`, `pengaturan/notifikasi/index.php`, `pengaturan/tahap_dasbor/*`, pengendali Tahap dasbor bila perlu, skrip baru di `public/aset/js/`. Tidak menyentuh berkas F18-01 dan F18-02.

Uji: `vendor/bin/phpunit --filter 'PengaturanHasil|Notifikasi|TahapDasbor|LangkahDasbor|MenuAdmin'`.

## Selesai bila

Uji lulus; Poin mati saat Medali; contoh Notifikasi singkat; Tahap dasbor menampilkan label tujuan.

## Catatan

K394.
