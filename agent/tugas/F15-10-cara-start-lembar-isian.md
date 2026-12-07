# F15-10 Cara start: lembar juri dan isian wasit

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 2, setelah F15-09, sejajar dengan F15-11; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Bergantung | F15-09 |
| Keputusan | K272 butir 5, K278 |

## Tujuan

Juri dan wasit mendapat lembar dan isian yang sesuai cara start: tanpa kolom lintasan untuk start bersama dan lapangan, dan satu daftar panjang untuk start bersama.

## Hasil

- [ ] Lembar juri (cetak dan daftar heat juri): Heat dan lintasan seperti sekarang; Start bersama = satu lembar per kelompok berkolom BIB, nama, sekolah, urutan tiba, waktu, tanpa lintasan, cukup baris untuk semua peserta (berlanjut ke halaman berikut); Lapangan = urutan tampil dan kolom percobaan seperti sekarang.
- [ ] Foto lembar juri tetap per heat atau per kelompok; untuk lapangan satu daftar.
- [ ] Isian wasit: kolom lintasan disembunyikan untuk start bersama dan lapangan; sebutan pembungkus mengikuti cara start (Heat n, Kelompok n, atau tanpa judul bila satu daftar).
- [ ] Final yang dibagi beberapa heat: isian wasit memberi catatan bahwa peringkat diisi gabungan semua heat.

## Berkas dan uji

`app/Libraries/Hasil/LembarJuri.php`, `app/Libraries/Hasil/IsianWasit.php`, `app/Libraries/Hasil/FotoLembarJuri.php`, `app/Views/admin/juri/babak.php`, `app/Views/admin/wasit/babak.php`, `app/Views/admin/hasil/babak.php`, `app/Controllers/Admin/{JuriController,WasitController,HasilController}.php`. Uji: `vendor/bin/phpunit --filter "LembarJuri|IsianWasit|FotoLembarJuri|Wasit|Juri"`.

## Selesai bila

Uji lulus; lembar juri PDF 1000 m 30 atlet berupa satu daftar tanpa lintasan, isian wasit 1000 m tanpa kolom lintasan, dan 60 m tidak berubah.
