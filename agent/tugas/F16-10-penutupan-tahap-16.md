# F16-10 Penutupan Tahap 16

| | |
|---|---|
| Tahap | 16 — Tampilan hari lomba dan panel admin ringkas |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Setelah F16-01 sampai F16-09 dan F16-11 digabung |
| Keputusan | K317–K326 |

## Tujuan

Catatan Tahap 16 diarsipkan dan dokumen panitia sesuai tampilan baru.

## Hasil

- [ ] `agent/arsip/tahap-16.md` berisi tabel tugas, PR, dan catatan; bagian Sedang berjalan di `PROGRES.md` diringkas.
- [ ] `agent/PETA-KODE.md` memuat berkas baru (Cek Jadwal, aturan tombol dan menu, langkah dasbor, jendela pesan, ukuran tombol ringkas).
- [ ] Panduan admin hari lomba (Tombol dan menu, Tahap dasbor, jendela pesan, pil Pengaturan, Istilah UPP/ISHOMA), rancangan web (kepala, kaki, Cek Jadwal, unduh jadwal), dan PDF-nya dibuat ulang (`php spark dokumen:pdf`) dengan baris revisi.
- [ ] Daftar periksa deploy Tahap 16 di `PROGRES.md` (migrasi `2026-12-09-100000`, pilihan Tombol dan menu, langkah dasbor).

## Berkas dan uji

`agent/PROGRES.md`, `agent/PETA-KODE.md`, `agent/arsip/tahap-16.md`, `dokumen/final/*`, `dokumen/pdf/*`. Uji: `composer uji:cepat` tidak wajib (CI); `php spark dokumen:pdf`.

## Selesai bila

PR dokumen hijau dan Tahap 16 tercatat selesai.
