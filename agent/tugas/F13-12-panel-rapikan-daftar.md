# F13-12 Panel admin: daftar 3 kolom bernomor, halaman dipoles, nama menu, pil seragam

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 3 Desember 2026 |

## Tujuan

Halaman yang dipakai panitia di hari lomba lebih ringkas dan rapi (K232).

## Hasil

- [x] **Daftar 3 kolom bernomor** di desktop (ponsel satu kolom), nomor urut otomatis: peserta per heat, tabel semua babak di Heat dan lintasan (kolom No), daftar di Lembar juri dan Isian wasit.
- [x] **Dipoles**: Hasil lomba, Lembar juri, Pengaturan > Nomor lomba, Daftar peserta (jarak, judul, urutan tombol, keterangan singkat, tampilan ponsel).
- [x] **Nama menu** disesuaikan ulang: singkat, akrab, sesuai isi halaman; jejak halaman dan judul ikut.
- [x] **Pil** di semua halaman panel diperiksa dan diseragamkan (ukuran, warna menurut arti, satu komponen yang sama).
- [x] Uji terdampak disesuaikan.

## Selesai bila

Uji terdampak lulus; halaman di atas dicoba di 1366 px dan 390 px tanpa geser mendatar dan tanpa galat CSP.

## Catatan

Pesan pemilik 3 Desember 2026 dan wawancara (K232). Dimulai setelah F13-11 digabung karena halamannya sama.

Hasil F13-12:

- Daftar bernomor (nomor urut dari server, 1 kolom di ponsel, 2 di tablet, 3 di desktop): peserta per heat di Heat dan lintasan babak (kartu ringkas dengan isian Heat dan Lint.), peserta per heat di Lembar juri, kartu babak per hari di Lembar juri dan Isian wasit (`admin/juri/_daftar_babak`), kartu atlet Isian wasit (tetap 3 per baris di `lg`, K223). Tabel Semua babak punya kolom No (`data-bentuk="nomor"`, ditulis ulang `tabel-admin.js` setelah saring dan urut); di ponsel status pindah ke bawah nama nomor supaya tidak terpotong.
- Nama menu: Urutkan nomor atlet (BIB) → Urutkan BIB, Usulan nama sekolah → Usulan sekolah, Tambahkan nama desa → Nama desa, Pengaturan "Hasil" → Aturan klasemen (judul dan jejak ikut). Jadwal pertandingan, Lembar juri, Isian wasit, Heat dan lintasan, dan Analitik tetap. Ikon tab Hari lomba disamakan dengan menu samping.
- Pil: satu komponen `komponen('lencana')` (parameter baru `kelas`, `atribut`); pil yang ditulis sendiri di view diganti komponen ini; warna menurut arti (hijau selesai, kuning menunggu/belum, merah ditolak/tidak dilombakan, abu keterangan, biru hanya navigasi). Analitik tidak punya pil.
- Dipoles: keadaan kosong bergambar di Hasil lomba dan Daftar peserta, jumlah nomor per kelompok umur, pil "Belum ada babak", kisi 3 kolom Daftar peserta, kolom Status di Nomor lomba, lencana foto per heat di Lembar juri.
