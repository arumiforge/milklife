# F18-19 Hitungan babak Trilomba gabungan dan kartu Belum diverifikasi

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 11 Desember 2026 |

## Tujuan

Dasbor, Heat dan lintasan, dan Jadwal menyebut jumlah babak yang sama, dan jumlah atlet di Dasbor genap (K397, K398 butir 7). Gelombang 1, setelah F18-02 digabung (berbagi `dasbor.php`).

## Hasil

- [ ] Satu cara mengenali babak gabungan (babak nomor yang menjadi `gabung_ke` nomor lain), dipakai bersama `JadwalPertandingan::semua()` (`app/Libraries/Hasil/JadwalPertandingan.php:145-158`, `sisipGabungan()` l.201-213).
- [ ] `RingkasanDasbor::persiapan()` (`app/Libraries/Panel/RingkasanDasbor.php:131`) dan `TahapBerikutnya` (l.224-227) tidak menghitung babak gabungan dan nomor Tidak dilombakan; langkah "seri" bisa selesai otomatis tanpa membagi babak Trilomba gabungan.
- [ ] Heat dan lintasan (`SeriController::index` l.66-87, `SeriLintasan::keadaan()` l.298-308, `seri/index.php:49-76`): babak gabungan berstatus **Hasil dari komponen** dengan tautan ke Isi hasil, tidak masuk "Bagi heat n babak", kartu Belum dibagi, dan "Belum terjadwal".
- [ ] Dasbor (`dasbor.php:379-383`, `RingkasanDasbor.php:113-119`): kartu **Belum diverifikasi** (Lunas, `ikut` NULL) menuju Rekap kehadiran bersaringan itu, sehingga Ikut + Tidak ikut + Belum diverifikasi = atlet Lunas.

## Berkas dan uji

`JadwalPertandingan.php` (hanya mengekspos pengenal gabungan), `RingkasanDasbor.php`, `TahapBerikutnya.php`, `SeriController.php`, `SeriLintasan.php`, `seri/index.php`, `dasbor.php`.

Uji: `vendor/bin/phpunit --filter 'RingkasanDasbor|TahapBerikutnya|SeriLintasan|SeriController|JadwalPertandingan|Dasbor'`.

## Selesai bila

Uji lulus; dengan Trilomba gabungan di data uji, Dasbor dan Jadwal menyebut jumlah babak yang sama dan Heat tidak meminta membagi babak gabungan.

## Catatan

K397, K398 butir 7. F18-11 (gelombang 5) memindah kartu status Heat ke kolom kanan; pengenal gabungan dari tugas ini tetap dipakai.
