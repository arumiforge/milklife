# F12-03 BIB baru dengan latar panitia

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Nomor atlet (BIB) dicetak di latar baru dari panitia, berisi kelompok umur besar di tengah atas dan nomor atlet sangat besar diapit dua logo MilkLife. (K198)

## Hasil

- [ ] Latar `data/bib/latar-bib-panitia-seri-2.jpg` disalin ke `public/aset/gambar/bib/` sebagai latar bawaan pertama (dipilih bila belum ada pilihan); latar unggahan tetap bisa.
- [ ] `GambarBib` dan PDF BIB: KU besar tengah atas, nomor sangat besar di kotak putih tengah, logo MilkLife kiri dan kanan nomor; tanpa nama, sekolah, kepala; warna tulisan biru tua di kotak terang.
- [ ] Pengaturan kepala BIB dan keterangan halaman Cetak BIB disesuaikan; contoh BIB di panel memakai tampilan baru.
- [ ] Uji `HariLombaCetakTest`, `HariLombaBibSekolahTest` disesuaikan.

## Berkas dan uji

`app/Libraries/HariLomba/{GambarBib,CetakBib,TampilanBib}.php`, `app/Views/admin/hari_lomba/bib*.php`, `public/aset/gambar/bib/`. `vendor/bin/phpunit --filter HariLomba`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
