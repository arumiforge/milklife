# F14-08 Ilustrasi nomor lomba per jenis kelamin dan denah di halaman yang sama

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Ilustrasi nomor lomba sesuai putra atau putri (K243), dan denah venue diperbesar tanpa pindah halaman (K246).

## Hasil

- [ ] `IlustrasiBeranda::nomor(string $nama, ?string $jenisKelamin = null)`: bila berkas `nomor/<nama>-putra.webp` atau `-putri.webp` ada, itu yang dipakai; campuran, tanpa jenis kelamin, atau berkas belum ada memakai `<nama>.webp`.
- [ ] Pemanggil mengirim jenis kelamin babak atau nomor: Jadwal publik (`jadwal/index.php`), Peserta (`peserta/index.php`), halaman depan (`beranda/_lomba.php`, kartu yang mewakili putra dan putri memakai gambar lama atau bergantian sesuai keputusan pelaksana), dan tempat lain yang memakai ilustrasi nomor.
- [ ] Denah di Jadwal publik: tombol "Perbesar denah" membuka jendela penampil layar penuh di halaman yang sama (`<dialog>`), dengan geser dan perbesar (cubit di ponsel, roda tetikus, tombol + dan −, tombol Ukuran awal), ditutup dengan Esc, tombol Tutup, atau ketuk latar; fokus kembali ke tombol. Tanpa JavaScript tautan tetap membuka gambar. Tanpa pustaka baru.
- [ ] Uji: pemilihan berkas putra/putri dan cadangan; denah tanpa `target="_blank"`.

## Berkas dan uji

`app/Libraries/IlustrasiBeranda.php`, `app/Views/jadwal/index.php`, `app/Views/peserta/index.php`, `app/Views/beranda/_lomba.php`, skrip baru `public/aset/js/denah.js`. Dikerjakan setelah F14-02, F14-04, dan F14-05 digabung (berkas sama). Gambar dari Codex G14-01 tidak perlu ditunggu. Uji `--filter "Ilustrasi|Jadwal|Peserta"`.

## Selesai bila

Uji lulus; denah dicoba di 390 px dengan cubit dan di desktop dengan roda tetikus.

## Catatan

Pesan pemilik 4 Desember 2026: "tiap nomor lomba harus punya [gambar] unik untuk setiap jenis kelamin, di jadwal nomor lomba putra malah menampilkan ilustrasi putri. order gambar baru codex" dan "perbesar denah itu bukan ke halaman lain, kalau bisa masih di satu halaman".
