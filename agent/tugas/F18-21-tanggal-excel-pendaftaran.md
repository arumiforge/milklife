# F18-21 Tanggal daftar dan Waktu lunas berformat Indonesia di unduhan pendaftaran

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 15 Desember 2026 |

## Tujuan

Kolom **Tanggal daftar** dan **Waktu lunas** di Excel pendaftaran tidak lagi berbentuk basis data (`2026-11-02 10:22:33`), tetapi sel tanggal Excel yang tampil `02/11/2026 10.22` dan tetap bisa diurutkan dan disaring (K413, catatan F15-25). Gelombang 1 (tidak berbagi berkas dengan tugas gelombang 1 lain).

## Hasil

- [ ] `EksporExcel` punya jenis kolom baru `tanggal`: nilai `Y-m-d H:i:s` atau `Y-m-d` ditulis sebagai sel tanggal Excel (nomor seri, `PhpOffice\PhpSpreadsheet\Shared\Date`) dengan format angka `dd/mm/yyyy hh"."mm` (tanpa jam bila nilainya hanya tanggal: `dd/mm/yyyy`); nilai kosong tetap sel kosong; nilai yang tidak bisa dibaca ditulis apa adanya sebagai teks.
- [ ] `DataPanelPendaftaran::KOLOM_EXCEL`: `tanggal` dan `waktu_lunas` berjenis `tanggal`.
- [ ] PDF Daftar Pendaftaran (`PendaftaranController::pdf`, `EksporPdf`, memakai kolom yang sama) menulis kedua kolom itu dengan format yang sama (`02/11/2026 10.22`), bukan bentuk basis data.
- [ ] Kolom berjenis lain dan unduhan lain yang memakai `EksporExcel` tidak berubah.

## Berkas dan uji

`app/Libraries/Panel/EksporExcel.php` (`JENIS`, `tulisSel()`), `app/Libraries/Panel/EksporPdf.php`, `app/Libraries/Panel/DataPanelPendaftaran.php` (`KOLOM_EXCEL`). Uji: `vendor/bin/phpunit --filter 'PanelPendaftaranHalamanTest|EksporExcel'`; tambahkan uji yang membaca berkas Excel hasil unduhan dan memeriksa sel tanggal (jenis numerik, format angka, nilai yang benar) dan PDF/HTML-nya.

## Selesai bila

Excel pendaftaran yang diunduh dari panel menampilkan `02/11/2026 10.22` di kedua kolom, sel bisa diurutkan sebagai tanggal di Excel, dan uji terkait lulus.

## Catatan

Rekap Keuangan (`Rekap.php`) sudah menulis tanggal lewat `tanggal_id()` sebagai teks; tidak diubah di tugas ini.
