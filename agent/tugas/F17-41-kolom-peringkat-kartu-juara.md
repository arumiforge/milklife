# F17-41 Kolom peringkat kartu juara selebar angkanya

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Di kartu juara halaman Hasil dan bagian hasil beranda, kolom angka peringkat (1, 2, 3) cukup selebar angkanya; nama dan sekolah memakai sisa lebar kartu (K367, melengkapi K364).

## Hasil

- [x] `hasil/_juara_kartu`: `colgroup` dengan kolom peringkat `w-8`. Penyebab: tabel `table-fixed` mengambil lebar kolom dari baris pertama, yaitu judul kolom untuk pembaca layar yang tanpa lebar, sehingga `w-7` di sel isi diabaikan dan ketiga kolom sama lebar (sepertiga kartu).
- [x] Berlaku di Hasil dan beranda karena keduanya memakai potongan yang sama; nomor beregu ikut.

## Berkas dan uji

`app/Views/hasil/_juara_kartu.php`. Uji: `vendor/bin/phpunit --filter '/(HalamanDepanAngkaHasilTest|HasilLombaTest|AlurMenyeluruhTest|HasilPublikRingkasTest|HasilLengkapTest)/'`.

## Selesai bila

Uji lulus; di staging kartu juara Hasil menampilkan angka peringkat rapat dengan nama di layar lebar dan ponsel.

## Catatan

Permintaan pemilik 10 Desember 2026: "cek kolom no di halaman hasil publik". Halaman hasil nomor (lembar resmi dan Tampilan biasa) dan Klasemen sudah sempit sejak F17-38; yang masih lebar hanya kartu juara.
