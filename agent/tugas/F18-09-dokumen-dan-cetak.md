# F18-09 Menu Dokumen & Cetak dan Rekap UPP di Hasil

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Semua buku (Buku Acara, Buku Lomba, Buku Hasil) dibuat dari satu menu, dan halaman kerja tidak lagi dibuka dengan kotak PDF besar (K390 butir 2 dan 4). Gelombang 4.

## Hasil

- [ ] Menu baru **Dokumen & Cetak** (kelompok Hasil) bertab **Buku Acara / Buku Lomba / Buku Hasil**, menggantikan butir menu Buku Acara dan Buku Lomba; alamat lama `admin/buku-acara` dan `admin/buku-lomba` tetap bekerja (dialihkan atau menjadi tab).
- [ ] Tab Buku Hasil berisi pilihan tampilan dan isi yang kini ada di kotak "Buku Hasil dan Buku Acara" (`hasil/index.php:63-91`, K357, K361).
- [ ] Kotak buku di `hasil/index.php:63-91`, `jadwal_pertandingan/index.php:230-245`, dan tombol Buku Hasil di `laporan_akhir/index.php:52-57` diganti satu tombol kecil **Unduh buku** (atau tautan di kolom kanan) yang membuka tab yang tepat.
- [ ] Hitungan Buku Acara dan peringatan Buku Lomba dari F18-01 tetap.
- [ ] **Rekap UPP** pindah dari Juri dan wasit ke kelompok Hasil di `MenuAdmin.php`, dekat Rekap juara; alamat `admin/rekap-upp` tetap. Tautan baris UPP di Jadwal tetap.
- [ ] `agent/ATURAN.md` dan `agent/PETA-KODE.md` (lewat laporan ke koordinator) disesuaikan.

## Berkas dan uji

`MenuAdmin.php`, pengendali dan view baru Dokumen & Cetak (memakai ulang `BukuAcaraController`, `BukuLombaController`, dan pembuat Buku Hasil), `Routes.php`, `hasil/index.php`, `jadwal_pertandingan/index.php` (hanya kotak buku), `laporan_akhir/index.php`.

Uji: `vendor/bin/phpunit --filter 'BukuAcara|BukuLomba|BukuHasil|MenuAdmin|RekapUpp|LaporanAkhir|JadwalPertandingan'`.

## Selesai bila

Uji lulus; ketiga buku terunduh dari Dokumen & Cetak; tidak ada kotak buku besar di Jadwal, Hasil lomba, dan Laporan akhir; Rekap UPP di kelompok Hasil.

## Catatan

K390 butir 2–4. Berbagi `MenuAdmin.php` dengan F18-08 dan `jadwal_pertandingan/index.php` dengan F18-10 (gelombang berbeda).
