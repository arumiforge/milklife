# F12-02 Pembagian heat baru dan hasil lapangan apa adanya

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Babak pertama diacak penuh dengan paling banyak 3 atlet satu sekolah per heat; babak lanjutan disusun panitia (centang yang lolos, pilih jumlah heat atau langsung Final); hasil diisi juri apa adanya tanpa peringkat otomatis. (K196, K197)

## Hasil

- [x] `PembagiSeri`: acak penuh berbenih dengan batas 3 atlet satu sekolah per heat (angka di konstanta/pengaturan), serata mungkin dan peringatan bila tidak mungkin.
- [x] Babak lanjutan: halaman pilih atlet lolos (dicentang, urut dari peringkat isian babak sebelumnya), jumlah heat atau langsung Final, sistem membagi heat dan lintasan; geser heat dan lintasan manual sebelum dikunci. Q/q otomatis dilepas dari alur (kolom lama dibiarkan).
- [x] Hasil: juri mengisi peringkat, lintasan, urutan kedatangan (kolom baru), dan prestasi per heat; sistem tidak menghitung peringkat atau pemecah seri; hasil tampil sesuai isian (urut peringkat isian, yang kosong di akhir).
- [x] Tetap dihitung: poin Trilomba dari tabel skor (peringkatnya tetap diisi juri) dan juara umum dari peringkat Final isian.
- [x] Lembar juri, halaman hasil admin, hasil publik, PDF/Excel, dan videotron membaca peringkat isian.
- [ ] Atlet Tidak ikut (K195) tidak masuk pembagian heat. (Kueri sumber peserta milik F12-01; F12-02 tidak mengubahnya.)
- [x] Uji unit dan fitur disesuaikan. Rancangan dan panduan admin hari lomba disesuaikan koordinator di PR penutupan Tahap 12 (mencegah bentrok antar-PR).

## Berkas dan uji

`app/Libraries/Hasil/*` (`PembagiSeri`, `SeriLintasan`, `HasilLomba`, `Peringkat`, `LembarJuri`), `app/Controllers/Admin/{Hasil,Seri,Juri}Controller.php`, view `admin/hasil*`. `vendor/bin/phpunit --filter 'HasilLomba|HasilPrestasi|SeriLintasan|HasilPembagiSeri|LembarJuri|Klasemen|Rekor'`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
