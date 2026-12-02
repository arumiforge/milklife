# F12-10 Urutan atlet menurut kelompok umur dan nomor atlet

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 2 Desember 2026 |

## Tujuan

Atlet di bukti pendaftaran dan halaman sejenis diurutkan per kelompok umur lalu nomor atlet (BIB), supaya ofisial dan panitia mudah mencocokkan BIB saat pengambilan. (K207)

## Hasil

- [ ] Satu aturan urutan bersama (satu fungsi atau kelas): kelompok umur termuda dulu, putra lalu putri, lalu nomor atlet naik; atlet tanpa nomor atlet (belum Lunas) menurut nama; nomor atlet dibandingkan sebagai angka.
- [ ] Dipakai di tabel nomor individu bukti pendaftaran (PDF), tetap satu tabel.
- [ ] Dipakai di halaman Cek Pendaftaran dan rincian pendaftaran di admin.
- [ ] Anggota tiap regu di ketiga tempat itu ikut diurutkan dengan aturan yang sama; urutan regu sendiri tidak berubah.
- [ ] Uji: urutan campuran KU, putra/putri, nomor atlet 2–5 digit, dan atlet tanpa nomor atlet.

## Berkas dan uji

`app/Views/bukti/pdf.php`, `app/Libraries/Pendaftaran/DataIndukPendaftaran.php`, view Cek Pendaftaran dan rincian pendaftaran admin. `vendor/bin/phpunit --filter 'Bukti|CekPendaftaran|Pendaftaran'`.

## Selesai bila

`composer uji` lulus, CI hijau, dan bukti PDF serta halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
