# F14-14 Baris UPP dan ISHOMA di jadwal

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Baris UPP dan ISHOMA di jadwal tampil rapi tanpa ikon tambahan, dengan warna khusus dan sel gabungan, dan istilah ISHOMA ditulis "Istirahat, Sholat, dan Makan" (K252).

## Hasil

- [ ] Label butir di `app/Libraries/Hasil/ButirJadwal.php` menjadi "ISHOMA — Istirahat, Sholat, dan Makan"; cari dan ganti sisa "salat"/"istirahat, salat, makan" untuk ISHOMA di view, PDF, Excel, Bantuan bawaan (bila ada, lewat `data:sesuaikan` seperti FaqKode F14-02), dan dokumen `dokumen/final/` yang menyebutnya.
- [ ] Jadwal publik `app/Views/jadwal/index.php` (tabel desktop dan kartu ponsel): ikon `award` dan `utensils` dihapus. UPP: kolom Kode dan Waktu digabung (`colspan`) berisi jam, latar oranye muda (`bg-oranye-50`, teks `text-oranye-800`). ISHOMA: satu sel selebar baris (`colspan` semua kolom), rata tengah, latar hijau muda (token hijau yang sudah ada, kontras AA), berisi "ISHOMA — Istirahat, Sholat, dan Makan" dan jam di bawahnya bila jam diisi. Kartu ponsel mengikuti warna dan tata yang sama.
- [ ] PDF jadwal (view PDF dari F14-04) dan daftar Jadwal pertandingan admin memakai tata dan warna yang sama (mPDF: `colspan` dan `background-color` hex).
- [ ] Excel jadwal: sel digabung dan diwarnai sama bila praktis; bila tidak, cukup teks label baru.
- [ ] Flyer jadwal mengikuti aturan ini (dikerjakan F14-07 setelah tugas ini digabung).
- [ ] Uji: baris UPP dan ISHOMA tanpa ikon, `colspan` benar, label baru di web dan PDF, ISHOMA tanpa jam tetap tampil.

## Berkas dan uji

`app/Libraries/Hasil/ButirJadwal.php`, `app/Views/jadwal/index.php`, view PDF jadwal, view admin Jadwal pertandingan (`app/Views/admin/…jadwal…`), pustaka Excel jadwal, `app/Libraries/Bantuan/` bila FAQ menyebut ISHOMA. Setelah F14-04 digabung (view PDF baru). Uji `--filter "Jadwal|ButirJadwal"`.

## Selesai bila

Uji terdampak lulus; tangkapan layar publik desktop dan 390 px serta halaman PDF dilampirkan di PR.

## Catatan

Pesan pemilik 4 Desember 2026: "upp dan ishoma tidak perlu ikon tambahan, atur tampilannya center seperti merge center untuk ishoma karena tidak ada waktu dan kode, istilah ishoma yang benar isinya Istirahat, Sholat, dan Makan. untuk waktu di upp merge dengan kode karena kode kosong biar rapi, atur pewarnaan khusus untuk upp dan ishoma."
