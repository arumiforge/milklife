# F17-53 Rekap juara: regu tanpa nama ganda, kolom Prestasi, tanpa tanda r dan keadaan terbit

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Rekap juara (F17-47, K375) lebih rapi untuk panitia dan pembawa acara: nomor beregu tidak lagi menulis nama sekolah dua kali (kolom Nama dan Sekolah sama), judul kolom prestasi cukup "Prestasi", tanda r (mundur) tidak tampil, dan dokumen PDF tidak menyebut hasil yang belum diterbitkan (K381).

## Hasil

- [x] Nomor beregu: Nama dan BIB kosong, Sekolah berisi nama sekolah, ditambah nama regu bila sekolah punya lebih dari satu regu (`RekapJuara::susun()`). Tabel web nomor beregu tanpa kolom BIB dan Nama; PDF membuang kolom kosong sendiri; Excel kolom Nama kosong.
- [x] Judul kolom "Hasil akhir terbaik" menjadi "Prestasi" di web, PDF, dan Excel (`UnduhanRekapJuara::kolom()`).
- [x] Tanda r tidak ditulis di kolom Prestasi (`RekapJuara::teksPrestasi()`); kode lain tetap.
- [x] PDF admin: keterangan tanpa ", termasuk yang belum diterbitkan" dan judul nomor tanpa "(belum terbit)". Lencana belum terbit di halaman panel tetap.

## Berkas dan uji

`app/Libraries/Hasil/RekapJuara.php`, `app/Libraries/Hasil/UnduhanRekapJuara.php`, `app/Views/hasil/_rekap_juara_tabel.php`, `app/Views/hasil/rekap_juara_pdf.php`.

Uji: `vendor/bin/phpunit --filter 'RekapJuara'`.

## Selesai bila

Uji lulus; rekap nomor beregu hanya kolom No, Sekolah, Prestasi, Juara; tidak ada "r" dan "belum diterbitkan" di dokumen.

## Catatan

Keputusan K381. Tanpa migrasi. Satu PR bersama F17-54 dan F17-55 (satu cabang sesi).
