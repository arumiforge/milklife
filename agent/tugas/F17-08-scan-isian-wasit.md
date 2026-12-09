# F17-08 Pindai lembar wasit, cari atlet, dan Isian wasit ramah ponsel

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Wasit cukup memotret atau memilih foto lembar rekap, lalu sistem mengisi kotak Isian wasit (prestasi, keterangan, lintasan, kedatangan, peringkat bila babak tidak berperingkat gabungan) untuk diperiksa sebelum disimpan. Isian wasit juga punya pencarian atlet dan lebih enak dipakai di ponsel.

## Hasil

- [ ] Tombol **Pindai lembar** per heat di Isian wasit: unggah atau potret foto lembar, kirim ke model AI dengan kunci yang sama seperti Sobat MilkLife (Pengaturan > Sobat MilkLife), jawaban terstruktur per BIB atau nama.
- [ ] Hasil pindaian hanya mengisi kotak di layar (tidak langsung tersimpan), kotak yang terisi ditandai, baris yang tidak cocok BIB-nya didaftar; wasit memeriksa lalu menekan Simpan seperti biasa.
- [ ] Pindaian bisa memakai foto lembar juri yang sudah diunggah untuk heat itu.
- [ ] Kotak **Cari atlet** (BIB, nama, sekolah) di Isian wasit: menyaring kartu di semua heat dan membuka heat yang memuatnya.
- [ ] Tata letak ponsel: kotak angka lebih besar, papan ketik angka (`inputmode`), tombol Simpan heat menempel di bawah, lompat antar-heat.
- [ ] Batas pemakaian dan galat jelas bila kunci AI belum diisi atau kuota habis; riwayat admin mencatat pindaian.

## Berkas dan uji

Mulai dari `app/Views/admin/wasit/babak.php`, `public/aset/js/admin-wasit.js`, `app/Libraries/Hasil/IsianWasit.php`, `app/Controllers/Admin/WasitController.php`, dan klien AI Sobat MilkLife (cari `SobatMilkLife` di `agent/PETA-KODE.md`).

Uji: uji fitur pindai dengan klien AI tiruan (tanpa memanggil layanan sungguhan), `WasitTest`, `BantuUrutPeringkatTest`, uji Playwright ponsel bila ada.

## Selesai bila

Di staging, foto lembar rekap contoh mengisi kotak heat yang benar, cari atlet menemukan kartu di heat lain, dan Isian wasit nyaman di layar 360 px.

## Catatan

- Dikerjakan di sesi baru atas permintaan pemilik.
- Jangan kirim data pribadi selain yang tertulis di lembar; foto lembar tetap disimpan seperti sekarang.
