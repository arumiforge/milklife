# F17-40 Satu tautan semua slide satu hari di videotron

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Operator videotron cukup membuka satu tautan per hari lalu memakai panah atau remote presentasi untuk menelusuri semua slide hari itu, dalam dua jenis: Daftar atlet dan hasil, atau Hasil saja (K366).

## Hasil

- [x] `TampilanVideotron::deretHari($tanggal, $jenis)`: alamat semua slide satu hari, sama dengan deret tombol acara di daftar `/layar`, acara urut jadwal. `daftar-hasil` = tiap acara Daftar atlet lalu Hasil; `hasil` = Hasil saja.
- [x] `/layar/rangkaian/<tanggal>/<daftar-hasil|hasil>` mengalihkan ke slide pertama hari itu dengan `?rangkaian=`; parameter lain (`?rasio=`, `?skala=`) ikut. Tanggal salah atau hari tanpa acara 404; sakelar tampil mati 404.
- [x] Slide dengan `?rangkaian=` sah: `navigasi` mengikuti deret hari itu (pindah ke acara lain), berhenti di ujung. Data JSON diminta dengan `?rangkaian=` yang sama dan ditembolok terpisah. Tanpa atau dengan nilai salah: tetap per acara (K365).
- [x] Daftar `/layar`: tiap hari diawali baris "Semua slide hari ini" dengan tombol bernomor "Daftar atlet dan hasil" dan "Hasil saja".
- [x] Alamat slide tetap alamat aslinya, jadi pengambilan ulang tiap 30 detik tidak melompat ke slide lain walau banyak halaman berubah.

## Berkas dan uji

`app/Libraries/Hasil/TampilanVideotron.php`, `app/Controllers/LayarController.php`, `app/Config/Routes.php`, `app/Views/layar/daftar.php`. `layar.js` tidak berubah: panah tampilan tetap (F17-39) sudah membawa parameter alamat.

Uji: `vendor/bin/phpunit --filter '/(TampilanVideotronTest|PapanVideotronTest)/'`, `npm run uji:layar`.

## Selesai bila

Uji lulus; di staging tautan "Semua slide hari ini · Daftar atlet dan hasil" membuka Daftar atlet acara pertama, dan panah kanan melewati Hasil acara itu lalu Daftar atlet acara berikutnya.

## Catatan

Permintaan pemilik 10 Desember 2026: "buatkan juga 1 link yang berisi semua slide di hari tersebut. 2 tipe, daftar dan hasil, hasil saja."

Tidak berganti sendiri: untuk itu tetap ada "Semua hasil hari ini, berganti sendiri" (K335). Slide yang datanya belum siap ikut tampil "belum ada" seperti tombolnya; layar mengambil ulang data sehingga operator bisa menunggu di slide hasil sampai hasil terbit.
