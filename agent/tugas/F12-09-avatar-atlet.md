# F12-09 Avatar atlet per kelompok umur dan jenis kelamin

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Daftar atlet menampilkan avatar lingkaran sederhana menurut kelompok umur dan jenis kelamin, bukan foto asli. (K204)

## Hasil

- [x] Brief Codex `desain/tugas/G12-01-avatar-atlet.md` (lingkaran, per KU 8–18 × putra/putri, gaya K153) mengikuti `desain/README.md`.
- [x] Komponen avatar: gambar bila ada (`gambar_opsional`), selain itu lingkaran warna per KU dan jenis kelamin dengan inisial.
- [x] Dipakai di daftar Atlet admin, rincian pendaftaran, Cek Pendaftaran, dan Peserta publik. Daftar ulang (milik F12-01) belum: koordinator memasang `komponen('avatar', ['nama' => …, 'ku' => …, 'jenis_kelamin' => …, 'ukuran' => 'kecil'])` setelah F12-01 digabung.

## Berkas dan uji

`app/Views/komponen/avatar.php`, `desain/tugas/`, view daftar atlet. `vendor/bin/phpunit --filter 'Atlet|PesertaPublik'`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
