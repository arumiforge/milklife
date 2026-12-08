# F16-05 UPP dan ISHOMA di menu Istilah

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 2, setelah F16-04 digabung (berkas `jadwal/index.php`); sejajar dengan F16-02 dan F16-07 |
| Keputusan | K321, K317; K273, K283, K295, F15-12, F15-13, F15-22 |

## Tujuan

Panitia bisa mengganti sebutan UPP dan ISHOMA (singkatan dan kepanjangannya) sekali di Pengaturan > Istilah, dan semua jadwal ikut berubah.

## Latar

`App\Libraries\Istilah` punya kelompok atlet, babak, kolom, kode, juara, laporan; UPP dan ISHOMA belum ada. Teks tetap ada di `Hasil/ButirJadwal::JENIS` ("UPP (upacara penyerahan piala)", "ISHOMA — Istirahat, Sholat, dan Makan") dan di view/PDF/Excel jadwal, Buku Acara, Rekap UPP, Jadwal pertandingan panel, videotron.

## Hasil

- [ ] Kelompok baru **Jadwal** di `Istilah`: `upp` (bawaan "UPP"), `upp_panjang` ("Upacara penyerahan piala"), `ishoma` ("ISHOMA"), `ishoma_panjang` ("Istirahat, Sholat, dan Makan"), dengan label web dan laporan, paket Indonesia dan Internasional (misalnya "Victory Ceremony" dan "Break"), panjang paling besar, dan keterangan "dipakai di".
- [ ] Semua keluaran yang menulis UPP atau ISHOMA memakai istilah: Jadwal publik (web, PDF, JPG), Excel jadwal (kolom Jenis), Buku Acara dan jadwal cetak, Rekap UPP (judul, PDF, menu panel "Rekap UPP" bila wajar), Jadwal pertandingan panel, videotron, Sobat bila menyebut. Isian bebas UPP dari admin tidak diubah. Tembolok gambar jadwal ikut berganti saat istilah berubah (pola F15-22).
- [ ] Cari semua teks tetap `UPP`/`ISHOMA` di `app/` dan catat di PR yang sengaja dibiarkan (misalnya nama kode atau kolom basis data).

## Berkas dan uji

`app/Libraries/Istilah.php`, `app/Libraries/Hasil/ButirJadwal.php`, `app/Views/admin/pengaturan/istilah.php` bila kelompok baru perlu tempat, view dan pustaka keluaran jadwal yang menulis UPP/ISHOMA (jangan mengubah bagian unduh `jadwal/index.php` dari F16-04 selain teks UPP/ISHOMA). Uji: `vendor/bin/phpunit --filter "Istilah|ButirJadwal|Jadwal|BukuAcara|RekapUpp|Videotron|Flyer"`, `npm run bangun`.

## Selesai bila

Uji lulus: mengganti `upp` menjadi "VC" mengubah Jadwal web, PDF, Excel, Buku Acara, dan Rekap UPP; Kembalikan bawaan mengembalikan "UPP".
