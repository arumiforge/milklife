# F15-22 Istilah di panel, flyer, dan cetakan hari lomba

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Setelah F15-13 digabung; boleh setelah lomba (sisa F15-13, K273, K278) |
| Bergantung | F15-13 |
| Keputusan | K273, K278 |

## Tujuan

Sisa penerapan Pengaturan > Istilah yang tidak muat di PR F15-13: halaman panel admin, flyer JPG (label web), serta PDF dan Excel hari lomba (label laporan). F15-13 sudah menerapkan istilah di hasil publik (web, PDF, Excel), klasemen (web, PDF, Excel), daftar heat publik (web, PDF, Excel), jadwal publik, halaman peserta, kotak hasil halaman depan, dan videotron.

## Hasil

- [ ] Panel (label web): Hasil lomba > babak (`admin/hasil/babak.php`), Seri dan lintasan (`admin/seri/index.php`, `babak.php`, `susun.php`), Isian wasit (`admin/wasit/babak.php`), Lembar juri (`admin/juri/babak.php`), Jadwal pertandingan, Rekap UPP, Cetak BIB dan Daftar ulang (judul kolom BIB dan Sekolah), Daftar atlet dan Cadangan dan pengganti (kolom BIB). Teks bantuan dan penjelasan di panel tetap (K273 butir 5).
- [ ] Flyer JPG (label web): `Flyer/FlyerHasil` (tulisan kecil "BIB"), `Flyer/FlyerJadwal` (judul kolom Putra/Putri, KU, nama babak), `Flyer/UnduhanFlyer` (Heat, Lintasan, nama babak), `Flyer/FlyerMedali` (Emas, Perak, Perunggu, Poin).
- [ ] PDF dan Excel hari lomba (label laporan): lembar juri (`admin/juri/pdf.php`, `Hasil/LembarJuri`), Buku Acara (`HariLomba/BukuAcara`, `admin/buku_acara_pdf/`), Rekap UPP (`Hasil/RekapUpp`, `UnduhanRekapUpp`, `admin/rekap_upp/pdf.php`), Daftar peserta (kolom selain BIB di `HariLomba/DaftarPeserta`), Daftar ulang, jadwal pertandingan admin.
- [ ] Pakai pembantu F15-13: `Istilah::atau()` untuk singkatan lama ("Per.", "Lint."), `Istilah::kode()`, `Istilah::babak()`, `Istilah::nomor()`, `CaraStart::label()`; nilai tersimpan dan penanda (`CaraStart::kolom()`) tetap.
- [ ] Uji yang mencari teks tetap memakai nilai dari `Istilah`; tambah uji paket Internasional untuk lembar juri, Buku Acara, dan flyer.

## Berkas dan uji

Lihat daftar di Hasil. Uji: `vendor/bin/phpunit --filter "LembarJuri|BukuAcara|RekapUpp|Flyer|DaftarPeserta|Seri|Wasit|HasilLomba"`.

## Selesai bila

Dengan paket Internasional, lembar juri, Buku Acara, Rekap UPP, flyer, dan halaman panel di atas memakai COMP, TEAM, RANK, Lane, dan seterusnya; dengan paket Indonesia tampilannya sama dengan sebelum tugas ini.
