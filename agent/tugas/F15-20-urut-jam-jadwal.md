# F15-20 Jadwal urut jam: kode ikut jam

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 1, sejajar dengan F15-09, **sebelum** `jadwal:awal --timpa` dijalankan di staging dan produksi; pengecualian K260 butir 1 (K278) |
| Bergantung | F15-08 (#342) |
| Keputusan | K284, K275, K218 |

## Tujuan

Di setiap hari jadwal, waktu selalu berurutan dan kode ikut urutan waktu: tidak ada lagi 08.35 tampil sebelum 08.15.

## Latar

Berkas FIKS punya baris yang jamnya mundur. F15-08 menomori ulang menurut urutan baris (K275), jadi kode dan jam tidak sejalan di tiga tempat. Kode baru menurut K284 (urut hari, jam, lalu urutan baris FIKS bila jamnya sama; dihitung dari berkas FIKS 7 Desember 2026):

| Hari | Jam | Acara | Kode lama (K275) | Kode baru |
|---|---|---|---|---|
| 1 | 08.15 | Trilomba Lompat Jauh Putri KU 12 | 109 | 108 |
| 1 | 08.15 | Trilomba Tolak Peluru Putra KU 12 | 110 | 109 |
| 1 | 08.35 | Lari 40 m Putra KU 8 Penyisihan | 108 | 110 |
| 3 | 14.00 | Lompat Tinggi Pa/Pi KU 15 | 159 | 158 |
| 3 | 14.00 | Lempar Lembing Putra KU 15 | 160 | 159 |
| 3 | 14.10 | Lari 80 m Putra KU 15 Final | 158 | 160 |
| 4 | 09.00 | Tolak Peluru Putra KU 18 | 175 | 174 |
| 4 | 09.00 | Lempar Lembing Putri KU 18 | 176 | 175 |
| 4 | 09.15 | Lari 100 m Putra KU 18 Penyisihan | 174 | 176 |

Kode lain tetap. Kode 172 (baris kedua 800 m Putra KU 18, 08.15) tetap tidak dipakai. Komponen Trilomba ikut kodenya sendiri.

## Hasil

- [ ] `data/jadwal/jadwal-seri-2.json`: baris tiap hari urut jam lalu urutan FIKS, kode sesuai tabel di atas; kode komponen Trilomba dan butir UPP tidak rusak.
- [ ] Uji data jadwal bawaan: di setiap hari, kode naik bersama jam (jam sama boleh); dihitung dari isi berkas, bukan angka tetap.
- [ ] `jadwal:awal --timpa` memasang pertukaran kode ini dengan benar, termasuk bila kode dijaga unik (tukar lewat kode sementara dalam satu transaksi). Babak yang sudah punya daftar heat atau hasil uji coba mendapat kode baru tanpa menyentuh isinya (F15-08).
- [ ] Periksa setiap keluaran jadwal urut **tanggal, jam (kosong di akhir), kode, id**: halaman Jadwal web, PDF `UnduhanJadwal`, JPG `FlyerJadwal`, Excel `JadwalExcel` (lembar utama dan "Sesi dan acara lain"), panel Jadwal pertandingan, daftar `/layar`. Yang masih urut kode saja diperbaiki; baris UPP dan ISHOMA tetap di tempat jamnya (K283).
- [ ] Tanda admin "Jam tidak urut" tetap ada untuk perubahan tangan yang membuat kode tidak sejalan dengan jam.
- [ ] Dokumen yang menyebut "urut ulang menurut urutan baris" (`dokumen/final/`, panduan) diganti menurut K284.

## Berkas dan uji

`data/jadwal/jadwal-seri-2.json`, `app/Libraries/Hasil/{JadwalBawaan,ButirJadwal,UnduhanJadwal,JadwalExcel,JadwalPertandingan}.php`, `app/Libraries/Flyer/FlyerJadwal.php`, uji data jadwal bawaan. Uji: `vendor/bin/phpunit --filter "JadwalBawaan|JadwalAwal|ImporJadwal|JadwalPertandingan|UnduhanJadwal|JadwalExcel|FlyerJadwal|ButirJadwal"`.

## Selesai bila

Uji lulus; di basis data uji yang berisi jadwal F15-08, `jadwal:awal --timpa` mengubah sembilan kode di atas dan setiap keluaran jadwal hari 1, 3, dan 4 urut jam.

## Catatan

Bila F15-08 sudah dipasang di server sebelum tugas ini, jalankan `jadwal:awal --timpa` sekali lagi setelah deploy. Beri tahu pemilik bahwa kode 108–110, 158–160, dan 174–176 berbeda dengan buku cetakan panitia revisi 2.
