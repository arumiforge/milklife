# F17-42 ACC panitia hasil babak untuk videotron

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Panitia bisa menyetujui (ACC) hasil satu babak untuk videotron sebelum nomornya terbit, dan petugas videotron melihat di daftar `/layar` hasil mana yang sudah di-ACC (K368). Tautan Semua slide hari ini tanpa slide Hasil yang belum ada (K369).

## Hasil

- [x] Migrasi `2026-12-10-100000_TambahAccPanitiaBabak`: kolom `babak.acc_panitia_pada` (DATETIME, kosong = belum).
- [x] `HasilLomba::accPanitia($babakId, $acc)`; `semuaBabak()` membawa `acc_pada`; `JadwalPertandingan` dan `SeriLintasan::babak()` membawa `acc`.
- [x] Admin, halaman nomor: tiap babak berlencana Belum ACC / ACC panitia dengan tombol ACC panitia / Batalkan ACC (dialog konfirmasi), POST `admin/hasil/babak/(:num)/acc`. Nomor terbit: lencana "ACC panitia · terbit" tanpa tombol.
- [x] Videotron: `TampilanVideotron::tayang()` = nomor terbit atau babak di-ACC. Berlaku untuk slide Hasil per acara, per sesi, Semua hasil hari ini, dan tautan satu hari. Per nomor, per KU, klasemen, dan papan putar tetap hanya terbit.
- [x] Daftar `/layar`: kolom ACC panitia (ikon centang hijau "ACC" atau "Belum"); di ponsel berlabel.
- [x] Halaman Hasil publik dan klasemen tidak berubah: tetap menunggu Terbitkan.
- [x] Semua slide hari ini (K369): `deretHari()` hanya memuat slide Hasil yang sudah ada (babak tayang dan heat atau gabungan berhasil); hasil yang baru tersedia masuk deret dengan sendirinya. Daftar atlet tidak berubah.

## Berkas dan uji

`app/Database/Migrations/2026-12-10-100000_TambahAccPanitiaBabak.php`, `app/Libraries/Hasil/{HasilLomba,JadwalPertandingan,SeriLintasan,TampilanVideotron}.php`, `app/Controllers/Admin/HasilController.php`, `app/Config/Routes.php`, `app/Views/admin/hasil/nomor.php`, `app/Views/layar/daftar.php`, `public/aset/tailwind/masukan.css`.

Uji: `TampilanVideotronTest::testAccPanitiaTayangDiVideotronSebelumTerbit`, `testSatuTautanSemuaSlideSatuHari`, `MigrasiStrukturTest`, dan uji yang memakai `/layar`, `perHari()`, atau halaman nomor admin.

## Selesai bila

Uji lulus; setelah deploy dan `php spark migrate`, ACC satu babak di staging membuat slide Hasilnya terisi dan kolom ACC panitia di `/layar` bertanda ACC, sementara halaman Hasil publik belum menampilkannya.

## Catatan

Permintaan pemilik 10 Desember 2026: "tambahkan kolom approved untuk hasil videotron dari admin", "kolom approved tampil di halaman publik, jadi petugas tau itu sudah di acc panitia", "acc panitia". Pilihan pemilik: per babak; hasil terbit otomatis ACC, ACC menayangkan lebih awal sebelum terbit. Pesan berikutnya di hari yang sama: "hasil yang belum ada jangan ditampilkan di semua slide hari ini" (K369).

Butuh migrasi.
