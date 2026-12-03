# F13-15 Penutupan lanjutan Tahap 13

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 3 Desember 2026 |

## Tujuan

Dokumen panitia dan dokumen agen sesuai hasil tugas lanjutan F13-10 sampai F13-14 (K230–K235).

## Hasil

- [x] `dokumen/final/panduan-admin-hari-lomba.md` revisi 7 untuk F13-10 sampai F13-14: sebutan heat di seluruh panduan (Cara memakai panduan ini, Ringkasan alur, 1, 1.2, 1.4, 1.5, 2.1, 2.2, 2.4, 3.1, 3.4, 4.2, 5, 6), videotron di 1.7 dan 3.7, jendela untuk pengunjung, menu bawah, dan Membagikan halaman ke sekolah di 1.10, Dasbor tanpa grafik di 2.1, Analitik di 4.4 (baru), dan F13-12: Pengaturan → Aturan klasemen (1.3, Ringkasan alur, 3.7, 5), Atlet → Urutkan BIB (1.8), daftar bernomor 3 kolom (2.4, 3.1), dan arti warna pil (Cara memakai panduan ini).
- [x] `dokumen/final/rancangan-web-pendaftaran.md` revisi 52 untuk F13-10 sampai F13-14 (bagian 5, 8, 9, 10, 11, 13, 14, 16, 18, 19).
- [x] `dokumen/final/panduan-pemasangan-produksi.md` revisi 21: langkah `data:sesuaikan` `FaqHeat` di bagian 10.
- [x] `agent/PETA-KODE.md` diperbarui dari usulan laporan F13-10 sampai F13-14.
- [x] PDF dibuat ulang dengan `php spark dokumen:pdf`.
- [x] `agent/PROGRES.md` dan arsip Tahap 13 diperbarui koordinator.

## Berkas dan uji

Dokumen dan berkas agen saja. `vendor/bin/phpunit --filter 'DokumenAgen|Dokumen'`.

## Selesai bila

CI hijau dan PDF ikut di PR.

## Catatan

Dikerjakan sub-agen dokumen untuk koordinator setelah PR #283, #285, #286, #287, dan #288 tergabung.

Langkah server:

- F13-10 (#283): tidak ada selain pemasangan biasa (`aset:minify` jalan di image).
- F13-11 (#285): `php spark data:sesuaikan` sekali untuk kata heat di tanya-jawab bawaan (`Bantuan/FaqHeat`, penanda `Bantuan.faqHeat`); `pembaruan:periksa` menyebutnya sampai dijalankan. Tanpa migrasi.
- F13-12 (#288): tidak ada selain pemasangan biasa; tanpa migrasi dan tanpa pengaturan baru.
- F13-13 (#287): tidak ada selain pemasangan biasa; tanpa migrasi.
- F13-14 (#286): tidak ada. Teks keputusan kosong memakai bawaan `InfoPeserta`, jadi tanpa migrasi dan tanpa `data:sesuaikan`.

Keputusan sub-agen F13-10:

- Bagikan selalu membuka panel dulu; Bagikan lewat aplikasi ada di dalamnya, supaya kode QR tetap terlihat.
- Kode QR berupa PNG dari `bagikan/qr` memakai `KodeQr` bertema tanpa logo, bukan SVG sebaris.
- Hanya halaman depan yang tanpa tanggal tutup; Bantuan, wizard, dan bukti PDF tetap menulis "Pendaftaran sudah ditutup pada 30 November 2026 pukul 23.59."
- Di layar lebar Bagikan hanya ada di bilah atas, tidak di laci.
- Tautan X memakai `twitter.com/intent/tweet`.

Keputusan sub-agen F13-11:

- Logo hanya di kotak judul panel paling kanan bila beberapa panel berdampingan; tanpa logo, ruang kosong menjaga tombol layar penuh.
- Label KU dipisah ke pil sendiri karena menimpa judul di layar tegak 1080 × 1920.
- Tautan Heat tanpa tombol Salin, dan alamat lengkap pindah ke keterangan tautan (melonggarkan alamat tertulis K173).
- Alamat baru `layar/heat/…`; `layar/seri/…` tetap jalan.
- Satu tampilan per heat yang berganti sendiri dari daftar start ke hasil, bukan tautan start dan hasil terpisah.
- Excel jadwal tetap membaca judul kolom lama "Nomor seri"; unduhan bernama `Daftar_Heat_…`, lembar juri tetap `Lembar_Juri_…`.
- Di server yang belum menjalankan langkah Tahap 12, uji coba `data:sesuaikan` bisa menyebut jawaban ganti atlet di FaqHeat dan FaqTahap12 sekaligus; `data:sesuaikan` menulisnya dengan benar.

Keputusan sub-agen F13-12:

- "Jadwal pertandingan" tidak diganti karena sama dengan nama halaman publik.
- "Lengkap" (Isian wasit) dan "Ada foto" (Lembar juri) hijau; "Terbit" hijau berikon globe.
- Babak tanpa peserta berpil abu "Tanpa peserta".
- Ikon tab Hari lomba disamakan dengan ikon sidebar.
- Nomor urut mulai dari 1 lagi di setiap heat dan setiap hari.
- Dibiarkan: "Final 0 peserta" di kartu Hasil lomba kadang terlipat dua baris di 1366 piksel; pil jumlah usulan di tombol Usulan tetap berlatar putih.

Keputusan sub-agen F13-13:

- Alamat data `admin/analitik/<bagian>/data|excel`, bukan `data/<bagian>`, supaya uji jejak halaman tidak perlu diubah.
- Judul tab memakai "dan", bukan "&".
- Keuangan hanya memakai saringan kabupaten, dengan catatan di halaman.
- Medali menghitung peringkat 1–3 Final walau belum terbit, seperti Klasemen admin, dengan kolom Terbit.
- Saringan putra/putri di Hasil memakai kategori nomor; nomor mixed ikut keduanya.
- Grafik besar hanya 25 nomor atau 15 sekolah teratas; tabel tetap lengkap.
- Tabel ada di bagian terlipat di bawah grafik; grafik pengunjung di tab Pendaftaran dan tidak ikut saringan.
- Jam ditulis tanpa "WIB" (K217).

Keputusan sub-agen F13-14:

- Teks tetap keputusan di Cek Pendaftaran dan Bantuan selalu tampil walau jendelanya dinonaktifkan, karena itu aturan resmi.
- Nama halaman dan menu tetap "Pengumuman"; keterangan pengaturan diganti.
- Sakelar di formulir pengumuman tetap ada walau sama dengan tombol di daftar jendela.
- Daftar jendela tidak dipotong "Selengkapnya" di ponsel (`data-tanpa-ringkas`).
- Bila kedua jendela aktif, jendela keputusan tetap muncul lebih dulu.
