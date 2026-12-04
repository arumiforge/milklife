# F14-07 Flyer JPG jadwal, hasil, juara umum, dan daftar start

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Panitia bisa mengunduh flyer JPG siap unggah ke media sosial, bergaya flyer Seri 1 kiriman pemilik (K242).

## Hasil

- [ ] Pembuat gambar dengan GD (tanpa pustaka baru) di `app/Libraries/Flyer/`, kanvas 1080 × 1350, JPG kualitas 90, huruf TTF yang sudah ada di repo atau di `vendor/mpdf` (sans tebal; catat pilihan huruf).
- [ ] Latar: `public/aset/gambar/flyer/latar-hasil-biru.jpg` (putra dan campuran), `latar-hasil-oranye.jpg` (putri), `latar-medali.jpg` (juara umum), `latar-jadwal.jpg` (jadwal, 1440 × 1808 dikecilkan ke 1080 lebar). Latar sudah bersih dari tulisan; logo dan siluet sudah ada di latar.
- [ ] Tata mengikuti rujukan `desain/referensi/flyer-hasil-seri-1-disamarkan.jpg`, `flyer-medali-seri-1.jpg`, dan `flyer-jadwal-seri-1.jpg`:
  - Hasil final per nomor: "HASIL FINAL", nama nomor besar (misalnya "LOMPAT TINGGI PUTRA KU 18"), garis tipis, nama acara dan seri, hari-tanggal | tempat; baris peringkat: kotak nomor biru muda, kotak biru tua berisi nomor BIB dan tulisan kecil "BIB", nama (huruf besar) dan sekolah, kotak prestasi biru muda. Paling banyak 8 baris per gambar.
  - Juara umum per KU: "PEROLEHAN MEDALI", "JUARA UMUM KU 15", kepala kolom dengan lingkaran emas/perak/perunggu, tiga teratas kuning dengan kotak nomor dan total oranye, sisanya biru tua.
  - Jadwal per hari: "JADWAL PERTANDINGAN" kuning, nama acara dan seri, hari-tanggal | tempat, kepala tabel gradien oranye-merah muda (Kode, Waktu, Nomor lomba, Putra/Putri, KU, Babak), baris membulat biru.
  - Daftar start per heat: pola hasil dengan kolom lintasan atau urutan di kiri dan tanpa prestasi.
- [ ] Data melimpah dipecah beberapa gambar ("1/3" di pojok) dan diunduh sebagai ZIP; satu gambar langsung JPG. Teks terlalu panjang dikecilkan atau dipotong rapi, tidak keluar kotak.
- [ ] Tombol "Flyer JPG" di samping tombol PDF: Jadwal pertandingan (per hari), Hasil lomba per nomor (hanya Final yang sudah terbit), Klasemen per KU, Heat dan lintasan per heat. Hanya untuk admin.
- [ ] Jadwal publik (K251): tombol "Unduh JPG" per hari di halaman Jadwal publik (`/jadwal`), dekat tombol PDF, memakai pembuat flyer jadwal yang sama; hanya tampil bila halaman Jadwal menyala. Hasil disimpan sementara di `writable/cache` (kunci = isi jadwal) agar unduhan berulang tidak membuat gambar ulang; batasi laju per IP seperti unduhan PDF publik bila ada.
- [ ] Baris UPP dan ISHOMA di flyer jadwal mengikuti K252: tanpa ikon, UPP oranye muda dengan kode dan waktu digabung, ISHOMA hijau muda satu baris rata tengah "ISHOMA — Istirahat, Sholat, dan Makan".
- [ ] Uji: ukuran gambar 1080 × 1350, pemecahan baris, nama berkas, hasil belum terbit ditolak.

## Berkas dan uji

`app/Libraries/Flyer/` (baru), controller admin jadwal, hasil, klasemen, dan heat (`JadwalPertandinganController`, `HasilController`, `KlasemenController`, `SeriController`), rute di `app/Config/Routes.php`, view tempat tombol. Dikerjakan setelah F14-04 digabung (tombol PDF baru). Uji `--filter Flyer`. Untuk jadwal publik juga `JadwalController` publik dan view `app/Views/jadwal/index.php`; kerjakan setelah F14-14 digabung.

## Selesai bila

Uji lulus; contoh keempat jenis flyer dengan data uji (nama karangan) dilampirkan di PR.

## Catatan

Pesan pemilik 4 Desember 2026: "sesuaikan dengan desain untuk flyer, buatkan juga versi jpg untuk flyer" dan "ambil background dan desain dari flyer yang aku kirim jika dibutuhkan". Contoh hasil Seri 1 berisi nama siswa asli, jadi yang di-commit hanya versi dengan nama disamarkan; data uji memakai nama karangan.
