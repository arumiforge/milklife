# F18-11 Heat dan lintasan, Isi hasil

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Ringkasan heat bisa diklik, urutan start bersih dari hasil, dan tombol Kosongkan di Isi hasil tidak bisa tertekan tanpa sengaja (K392 butir 2, K391 butir 3). Gelombang 5.

## Hasil

- [ ] Heat dan lintasan (`seri/index.php:105-111`): kartu status pindah ke kolom kanan (Ringkasan); klik kartu = saringan Status tabel dengan nilai itu (alamat tersimpan seperti K304); kalimat langkah berikutnya (l.76) menyesuaikan.
- [ ] Halaman babak (`seri/babak.php:299`): baris sekolah di kartu Urutan start tanpa prestasi dan kode DNS/DNF/DQ; kotak babak sebelumnya (l.304-312, K352) tetap; hasil tetap di bagian hasil babak.
- [ ] Isi hasil (`hasil/babak.php:280-287`, `admin-hasil-babak.js:17,73`): tombol Kosongkan di judul kolom Per., Lint./Urutan, dan Tiba pindah ke menu ⋮ (F18-07) di judul kolom, dengan konfirmasi yang menyebut kolom dan jumlah heat.
- [ ] Hapus babak (sudah di kepala halaman sejak F18-01, dengan ketik HAPUS bila ada hasil) masuk menu ⋮ kepala halaman, paling bawah dan merah (K396 butir 3).
- [ ] Panduan cara mengisi hasil dan kode DQ pindah ke kolom kanan; Ringkasan babak di kanan.
- [ ] `agent/ATURAN.md` baris l.115 (Kosongkan di kepala kolom) disesuaikan.

## Berkas dan uji

`seri/index.php`, `seri/babak.php`, `hasil/babak.php`, `admin-hasil-babak.js`, skrip Heat, `agent/ATURAN.md`.

Uji: `vendor/bin/phpunit --filter 'Seri|Babak|HasilBabak|Kosongkan'`.

## Selesai bila

Uji lulus; klik kartu menyaring; Urutan start tanpa hasil; Kosongkan lewat ⋮ dan konfirmasi.

## Catatan

K391 butir 3, K392 butir 2, K396 butir 3.
