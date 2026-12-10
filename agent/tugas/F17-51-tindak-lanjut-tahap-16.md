# F17-51 Tindak lanjut kecil Tahap 16: riwayat cara start satu nomor, uji Istilah mandiri, komentar CSS

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Menutup tiga tindak lanjut kecil yang tercatat saat Tahap 16 ditutup (`agent/arsip/tahap-16.md`): mengganti cara start dari formulir satu nomor kini tercatat di riwayat admin seperti pengisian massal, uji unit tidak lagi gagal karena sisa Istilah uji lain, dan komentar gradasi biru di `masukan.css` sesuai tampilan sekarang (K379).

## Hasil

- [x] **Pengaturan > Nomor lomba > Ubah**: bila cara start benar-benar diganti, satu baris riwayat admin `cara_start` tercatat, misalnya "Cara start Lari 60 m Putra di KU 10 diganti dari Heat dan lintasan ke Start bersama. Pembagian heat lama dihapus." Penolakan (heat dikunci, sudah ada hasil, belum dikonfirmasi) dan simpan tanpa mengganti cara start tidak dicatat.
- [x] Teks riwayat satu nomor dan massal dari satu fungsi (`GantiCaraStart::teksRiwayat()`); teks massal tidak berubah, tetap berakhiran "(ubah banyak nomor sekaligus)".
- [x] `HasilCaraStartTest::testJudulSeriDanTempatHasil` dan tujuh uji unit lain di empat kelas yang keluarannya melewati Istilah (`FlyerGambarTest`, `JadwalExcelSesiTest`, `RekapUppMurniTest`, `UppSebelumLombaTest`) memakai `PengaturanBersih`, jadi membaca pengaturan dari memori dan selalu memakai Istilah bawaan, walau tabel `settings` basis data uji masih berisi paket Internasional dari uji sebelumnya.
- [x] Komentar blok F15-31 di `masukan.css` menyebut "baris bawah kaki dan kapsul kepala", bukan "kaki tiga kolom" (kaki empat kolom putih sejak F16-01).

## Berkas dan uji

- `app/Controllers/Admin/Pengaturan/NomorLombaController.php` (`perbarui()`), `app/Libraries/Hasil/GantiCaraStart.php` (`teksRiwayat()`).
- `tests/_support/PengaturanBersih.php` (dokumen sifat), `tests/unit/HasilCaraStartTest.php`, `tests/unit/FlyerGambarTest.php`, `tests/unit/JadwalExcelSesiTest.php`, `tests/unit/RekapUppMurniTest.php`, `tests/unit/UppSebelumLombaTest.php`.
- `tests/fitur/SeriLintasanTest.php` (`testGantiCaraStartDiPengaturanNomorLomba`).
- `public/aset/tailwind/masukan.css` (komentar saja).

Uji: `vendor/bin/phpunit --filter 'SeriLintasanTest|PercobaanTrilombaTest|TabelAdminRingkasTest|PengaturanNomorLombaTest'` dan `vendor/bin/phpunit tests/unit`.

## Selesai bila

Uji di atas lulus. Cara memeriksa uji mandiri: jalankan `vendor/bin/phpunit --filter SeriPublikCaraStartTest` (meninggalkan paket Internasional di tabel `settings` basis data uji), lalu `vendor/bin/phpunit tests/unit`: sebelum tugas ini 8 uji gagal ("Section 1" alih-alih "Kelompok 1"), sesudahnya semua lulus.

## Catatan

Keputusan K379. PR #451. Tanpa migrasi, tanpa perubahan tampilan. Uji unit lain yang kelak memeriksa label Istilah juga memasang `PengaturanBersih` (dokumen sifat itu).
