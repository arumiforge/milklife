# F16-04 Unduh jadwal publik: PDF dan JPG tanpa ZIP, tanpa teks penegasan

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 2, sejajar dengan F16-02 dan F16-07 (dimundurkan untuk F16-11, K326) |
| Keputusan | K320, K317; K251, K303, F14-07, F15-33 |

## Tujuan

Pengunjung mengunduh jadwal hari itu sebagai gambar yang langsung bisa dibuka dan dibagikan di ponsel, tanpa berkas ZIP dan tanpa teks yang tidak perlu.

## Latar

`app/Views/jadwal/index.php` baris tombol: "Unduh jadwal (PDF)" (`komponen('tombol_pdf')`) dan "Unduh JPG" (`jadwal/<tanggal>/jpg`, `JadwalController::jpg()` → `UnduhanFlyer::jadwalPublik()`, JPG bila satu gambar, ZIP bila lebih). Chip KU menulis "Menampilkan N acara KU …" (`public/aset/js/tabel-publik.js` sekitar baris 128).

## Hasil

- [ ] Baris unduh: teks **Unduh** (bukan tombol) lalu dua tombol **PDF** dan **JPG** bersebelahan, juga di ponsel (label pendek tetap terlihat, tinggi 44 px); `aria-label` lengkap ("Unduh jadwal Rabu, 9 Desember (PDF)").
- [ ] `UnduhanFlyer::jadwalPublik()` (atau metode baru) bisa mengembalikan **gambar ke-n** dan jumlah gambar; alamat `jadwal/<tanggal>/jpg?gambar=<n>` (tanpa rute baru; tanpa `gambar` = gambar 1). Publik **tidak pernah** menerima ZIP. ZIP di panel admin (`Admin/JadwalPertandinganController::jpg`) tetap.
- [ ] Satu gambar: tombol JPG langsung mengunduh. Lebih dari satu: tombol JPG membuka menu (pola menu unduh F15-38 atau `<details>` agar tanpa skrip tetap jalan) berisi **Gambar 1 (kode 101–118)**, **Gambar 2 (…)**, … dan **Semua gambar** (skrip mengunduh berurutan dengan jeda singkat; tanpa skrip butir ini tidak tampil). Nama berkas `jadwal-rabu-9-des-1.jpg`.
- [ ] Jumlah gambar dan rentang kode dihitung di server dari data yang sama dengan pembuat gambar, dengan tembolok yang sudah ada.
- [ ] Teks "Menampilkan N acara KU …" tidak tampil; tetap diumumkan ke pembaca layar (`sr-only`, `aria-live`). Periksa halaman publik lain (Hasil, Klasemen, Peserta, Rekor, Galeri, halaman heat, Cek Pendaftaran) untuk teks penegasan sejenis yang muncul setelah saring atau pilih, ubah dengan aturan yang sama, dan daftar yang diubah di isi PR.
- [ ] Batas permintaan `BATAS_UNDUHAN` tetap berlaku per gambar.

## Berkas dan uji

`app/Views/jadwal/index.php` (hanya bagian unduh; F16-03 menambah satu tautan di dekat judul), `app/Controllers/JadwalController.php` (`jpg()`), `app/Libraries/Flyer/UnduhanFlyer.php` (jalur publik saja), JS unduh beruntun (misalnya `public/aset/js/unduh-gambar.js`), `public/aset/js/tabel-publik.js`, JS publik lain yang menulis teks penegasan. Uji: `vendor/bin/phpunit --filter "Jadwal|Flyer|UnduhanFlyer|TabelPublik"`, `npm run bangun`.

## Selesai bila

Uji lulus (satu gambar = JPG; banyak gambar = JPG per nomor; tidak ada ZIP publik; `gambar` di luar rentang = 404); tangkapan layar baris unduh dan menu gambar di ponsel 390 dan desktop.
