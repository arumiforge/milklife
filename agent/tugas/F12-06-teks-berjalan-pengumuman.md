# F12-06 Teks berjalan dan jendela pengumuman

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Admin bisa menampilkan teks berjalan satu baris dan jendela pengumuman di tengah halaman publik. (K202)

## Hasil

- [x] Pengaturan > Teks berjalan: sakelar (bawaan mati), butir teks (tambah, ubah, urutkan, sembunyikan); tampil satu baris bergerak di atas halaman publik, berhenti saat diarahkan kursor, menghormati `prefers-reduced-motion`.
- [x] Pengaturan > Pengumuman: sakelar (bawaan mati), judul, teks, gambar, berkas unduhan, video unggahan, atau sematan YouTube/Vimeo (`https://` saja); CSP `frame-src` untuk dua host itu.
- [x] Jendela di tengah halaman, sekali per versi per pengunjung (`localStorage` dalam try/catch), menunggu `jendela:tutup` bila `body[data-jendela-terbuka]` (F12-04).
- [x] Ikut cadangan panel; uji fitur.

## Berkas dan uji

`app/Controllers/Admin/Pengaturan/`, `app/Views/tata_letak/publik_tw.php`, `public/aset/js/`, migrasi. `vendor/bin/phpunit --filter 'Pengaturan|TeksBerjalan|Pengumuman|KepalaKeamanan'`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
