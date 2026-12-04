# F14-10 Halaman publik seragam, istilah BIB, dan poles ponsel

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Semua halaman publik memakai pita judul, jejak, tabel, dan pil yang sama, dan judul kolom nomor atlet "BIB" di semua tempat (K247 butir 3, K248).

## Hasil

- [ ] Halaman yang membuat pita judul sendiri (`jadwal/index.php`, `bantuan/index.php`, `layar/daftar.php`, `peserta/index.php`, `seri/babak.php`) memakai `_judul_halaman_tw`; garis oranye di atas judul `seri/babak.php` dihapus (K164).
- [ ] Subhalaman publik memakai `jejak`; `rekor/index.php` tidak lagi memakai `kembali`.
- [ ] Semua tabel publik (Jadwal, Hasil, Klasemen, Rekor, Peserta, Cek Pendaftaran) memakai kepala gradasi oranye–magenta seperti Jadwal dan satu bingkai (pola `komponen('tabel')`); teks kepala tetap kontras cukup.
- [ ] Pil keadaan publik memakai `lencana` bersudut kecil; bulat penuh hanya tab hari Jadwal; peta warna medali satu tempat bersama (`hasil/index.php`, `beranda/_hasil.php`, `_klasemen_tw.php`).
- [ ] Judul kolom nomor atlet "BIB" di semua tabel publik dan panel admin, Excel (`app/Libraries/**/…Excel.php`), dan videotron (`layar.js`); kalimat tetap "nomor atlet (BIB)". PDF diurus F14-04 bila sudah digabung; bila belum, ubah juga di view PDF.
- [ ] Poles tampilan ponsel semua halaman publik (K254) di 360 dan 390 px: Beranda, Jadwal, Hasil, Klasemen, Rekor, Peserta, Bantuan, Pengumuman, Galeri, Unduhan, Cek Pendaftaran. Periksa jarak tepi sama (16 px), tidak ada gulir mendatar halaman (tabel lebar menggulir di dalam bingkainya dengan bayangan tepi), judul panjang terpotong rapi, ukuran huruf minimal 14 px untuk isi, target sentuh minimal 44 px, tab dan pil tidak menumpuk, konten tidak tertutup menu bawah dan tombol mengambang. Lampirkan tangkapan layar sebelum dan sesudah di PR.
- [ ] Uji terdampak disesuaikan; halaman dicoba di 1366 px, 390 px, dan 360 px.

## Berkas dan uji

`app/Views/tata_letak/_judul_halaman_tw.php`, view publik di atas, `app/Views/hasil/`, `app/Views/rekor/`, `app/Views/cek_pendaftaran/_kartu.php`, `app/Views/komponen/lencana.php`, pustaka Excel, `public/aset/js/layar.js`, view panel yang memakai "No. Atlet"/"Nomor atlet (BIB)". Gelombang 4, setelah F14-04 sampai F14-08 digabung; tidak bersamaan dengan F14-09 untuk berkas yang sama (koordinator membagi berkas). Uji `--filter "Jadwal|Hasil|Klasemen|Rekor|Peserta|CekPendaftaran|Layar|Excel"`.

## Selesai bila

Uji terdampak lulus; grep "No. Atlet\|No. atlet\|Nomor atlet (BIB)" di judul kolom tidak menemukan sisa.

## Catatan

Temuan tinjauan penyeragaman 4 Desember 2026 butir 7, 8, 11; wawancara tahap 3: gradasi untuk semua tabel publik, "BIB saja" (K247, K248). Pesan pemilik 4 Desember 2026: "polish dan rapikan tampilan mobile di beberapa halaman publik" (K254).
