# F17-56 Rekap perolehan medali per sekolah di menu Rekap juara

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Panitia punya rekap perolehan medali tiap sekolah per kelompok, karena juara umum dihitung per sekolah dari hasil atletnya: ringkasan semua sekolah urut klasemen dan daftar atlet peraih medali tiap sekolah, dengan unduhan resmi (K385).

## Hasil

- [x] Menu Rekap juara bertab **Per nomor** (`admin/rekap-juara`) dan **Per sekolah** (`admin/rekap-juara/sekolah`) lewat `MenuAdmin` (`tab`).
- [x] Kelompok dan nama sama dengan Per nomor (`RekapJuara::judul()`, `RekapJuara.nama`).
- [x] Semua sekolah Lunas yang punya atlet di nomor yang dilombakan di kelompok itu, juga tanpa medali (`RekapMedaliSekolah::sekolahPeserta()`); kontingen NPSN seperti klasemen.
- [x] Medali dari `HasilLomba::juara()` (termasuk belum terbit), urutan sama dengan klasemen lewat `Klasemen::urutkan()` yang kini juga dipakai `Klasemen::hitung()`; kolom Poin hanya metode Poin.
- [x] Pilihan isi **Ringkasan dan daftar atlet** (bawaan) atau **Ringkasan saja** (`?isi=ringkasan`) di halaman dan unduhan; daftar atlet hanya sekolah bermedali, urut juara lalu urutan nomor; regu = nama regu (bila lebih dari satu) dan anggota inti (`HasilLomba::juara()` kini membawa `anggota`).
- [x] Unduh PDF mono resmi (A4/F4) dan Excel (lembar ringkasan, ditambah lembar atlet bila lengkap), semua kelompok atau satu kelompok; dokumen tanpa keadaan terbit, panel dengan lencana belum terbit.
- [x] Tanpa halaman publik.

## Berkas dan uji

Baru: `app/Libraries/Hasil/RekapMedaliSekolah.php`, `app/Libraries/Hasil/UnduhanRekapMedaliSekolah.php`, `app/Views/admin/hasil/rekap_medali_sekolah.php`, `app/Views/hasil/rekap_medali_sekolah_pdf.php`. Ubah: `app/Libraries/Hasil/Klasemen.php` (`urutkan()`), `app/Libraries/Hasil/HasilLomba.php` (`juara()` + `anggota`), `app/Libraries/Hasil/UnduhanRekapJuara.php` (`judulLembar()` publik), `app/Controllers/Admin/RekapJuaraController.php`, `app/Config/Routes.php`, `app/Libraries/Panel/MenuAdmin.php`.

Uji: `vendor/bin/phpunit --filter 'RekapMedaliSekolah|RekapJuara|Klasemen|MenuAdmin|HasilLomba'`.

## Selesai bila

Uji lulus; tab Per sekolah tampil di menu Rekap juara, semua sekolah urut klasemen, dua pilihan isi, PDF dan Excel terunduh.

## Catatan

Keputusan K385. Tanpa migrasi dan tanpa pengaturan baru.
