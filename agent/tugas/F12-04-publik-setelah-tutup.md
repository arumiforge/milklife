# F12-04 Halaman publik setelah pendaftaran tutup

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Pengunjung langsung paham bahwa pendaftaran sudah ditutup, apa tahap berikutnya, wajib membawa bukti cetak, dan keputusan resmi tanpa pengembalian uang. (K199, K200)

## Hasil

- [x] Pita judul berilustrasi rata kiri di desktop (Unduhan, Bantuan, Cek Pendaftaran); halaman depan tetap tengah.
- [x] Sorotan khusus keadaan tutup: tombol, lencana, dan teks "Pendaftaran sudah ditutup" yang jelas di halaman depan, menu, dan wizard.
- [x] Kartu tahap berikutnya di halaman depan (pertemuan teknik, pengambilan BIB, lomba) dari Jadwal/Pengaturan.
- [x] Pengingat bawa bukti cetak untuk pindai kehadiran dan ambil BIB: halaman depan, Cek Pendaftaran, bukti PDF, Bantuan.
- [x] Jendela pemberitahuan resmi tanpa refund (K200): halaman depan sekali per hari, Cek Pendaftaran setiap hasil cek + teks tetap; atribut `data-jendela-terbuka` di `<body>` selama terbuka dan event `jendela:tutup` di `document` saat ditutup (dipakai F12-06 agar tidak bersamaan).
- [x] FAQ bawaan dan Bantuan diperbarui (tutup, pengambilan BIB 8 Desember, bukti cetak, ganti atlet, tanpa refund); perintah atau langkah pembaruan agar server yang sudah berjalan mendapat FAQ baru tanpa menimpa suntingan admin.

## Berkas dan uji

`app/Views/tata_letak/_judul_halaman_tw.php`, `app/Views/beranda/`, `app/Views/cek_pendaftaran*`, `app/Libraries/Bantuan/FaqBawaan.php`, bukti PDF. `vendor/bin/phpunit --filter 'Beranda|IsiHalamanDepan|CekPendaftaran|Faq|Bantuan|BuktiPendaftaran'`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
