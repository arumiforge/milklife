# F17-10 Klasemen sementara sampai semua nomor selesai

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Selama lomba masih berjalan, klasemen sekolah disebut klasemen sementara dan belum menyebut juara umum. Admin bisa memfinalkan lebih awal atau menahannya (K337).

## Hasil

- [x] `Klasemen::tandaiStatus()` (murni): klasemen sementara selama ada nomor yang belum selesai (`HasilLomba::nomorBelumSelesai()`: dilombakan, bukan komponen, sudah punya babak, belum ada Final terbit), `juara_umum` dikosongkan, peringkat tetap; status `otomatis`, `sementara`, atau `final` dari `Klasemen.status`.
- [x] Halaman Klasemen dan panel: judul "Klasemen sementara" dan catatan per klasemen; PDF berkepala "KLASEMEN SEMENTARA".
- [x] Halaman depan: kartu "Klasemen sementara" berisi tiga teratas; Ringkasan dan videotron tanpa juara umum, judul slide "Klasemen sementara".
- [x] Flyer juara umum ditolak selama sementara.
- [x] Pengaturan > Hasil: Status klasemen dan daftar nomor yang belum selesai.

## Berkas dan uji

`app/Config/Klasemen.php`, `app/Libraries/Hasil/Klasemen.php`, `MetodeKlasemen.php`, `HasilLomba.php`, `TampilanVideotron.php`, `PapanVideotron.php`, `app/Libraries/IsiHalamanDepan.php`, `app/Libraries/Flyer/UnduhanFlyer.php`, `app/Controllers/Admin/Pengaturan/MetodeKlasemenController.php`, view `hasil/_klasemen_tw.php`, `hasil/klasemen.php`, `hasil/klasemen_pdf.php`, `beranda/_hasil.php`, `ringkasan/index.php`, `admin/pengaturan/hasil.php`.

Uji: `vendor/bin/phpunit --filter 'HasilKlasemenTest|KlasemenSekolahTest|HalamanDepanAngkaHasilTest|RingkasanPublikTest|RekapUppTest|LaporanAkhirTest'`.

## Selesai bila

Uji lulus; di staging, klasemen hari lomba tertulis "Klasemen sementara" tanpa juara umum, dan menjadi final sendiri setelah nomor terakhir diterbitkan.

## Catatan

- Tanpa migrasi. Pengaturan baru `Klasemen.status`, bawaan `otomatis`.
- Bila ada nomor yang punya babak tetapi memang tidak jadi dilombakan, tandai Tidak dilombakan atau pakai Final sekarang.
