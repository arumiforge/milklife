# F14-02 Istilah Kode menggantikan nomor acara

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Nomor 101, 102, … disebut "Kode" di semua tempat, bukan "nomor acara" atau "Acara" (K240).

## Hasil

- [ ] Semua teks antarmuka, PDF, Excel (kepala kolom), videotron, pesan, Riwayat, dan tanya-jawab bawaan memakai "Kode" (misalnya "Kode 101", kolom "Kode", tombol "Beri kode", "Kode sudah dipakai babak lain").
- [ ] Impor Excel jadwal tetap menerima kepala kolom lama ("Acara", "No. Acara") selain "Kode".
- [ ] Tanya-jawab bawaan yang sudah tersimpan di server diperbarui lewat `data:sesuaikan` (hanya bila teksnya masih bawaan), dan `pembaruan:periksa` menandainya.
- [ ] Nama kolom data (`nomor_acara`), alamat, nama kelas, dan pengaturan nama acara (`Acara.*`, "MilkLife Athletics Challenge") tidak berubah.
- [ ] Panduan admin hari lomba (`dokumen/final/panduan-admin-hari-lomba.md`) diubah langsung dengan baris revisi dan PDF-nya dibuat ulang (`php spark dokumen:pdf`).
- [ ] Uji terdampak disesuaikan.

## Berkas dan uji

Hasil `grep -rni "nomor acara\|No\. acara\|>Acara<\|'Acara'\|acara [0-9]"` di `app/` dan `public/aset/js/` (sekitar 40 berkas, antara lain `app/Views/jadwal/`, `app/Views/seri/pdf.php`, `app/Views/layar/`, `app/Views/admin/jadwal_pertandingan/`, `app/Libraries/Hasil/Jadwal*.php`, `ImporJadwal.php`, `TampilanVideotron.php`, `FaqBawaan.php`, `SesuaikanData.php`, `PemeriksaPembaruan.php`). Kerjakan sebelum F14-04 karena berkas PDF dipakai bersama. Uji: `--filter "Jadwal|Videotron|Seri|NomorAcara|Faq|SesuaikanData"`.

## Selesai bila

Uji terdampak lulus dan `grep -rni "nomor acara"` di `app/Views` tidak menemukan teks tampilan.

## Catatan

Pesan pemilik 4 Desember 2026: "acara kan isinya kode 101 dst, ganti semua penamaannya jadi Kode, bukan acara karena aneh".
