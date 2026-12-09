# F17-03 Atlet belum masuk heat dan kode acak berpola

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Admin langsung melihat atlet Lunas yang belum masuk heat setelah babak pertama dibagi, dan bisa memasukkannya sekali tekan. Kode acak pembagian heat berpola `112-1`, `112-2`, … sehingga jelas cara memakainya dan pembagian bisa diulang (K332).

## Hasil

- [x] Kolom `babak.kode_acak` (migrasi `2026-12-09-130000_TambahKodeAcakBabak`); `babak.benih` tetap angka pengacak yang diturunkan dari kode.
- [x] Bagi otomatis dan Susun babak berikut tanpa kode memakai kode berikutnya `<kode acara>-<n+1>` (babak tanpa kode acara `B<id>-<n>`); kode berpola atau angka kode lama yang diketik admin mengulang pembagian yang sama; kode salah ditolak dengan contoh polanya.
- [x] Kotak Kode acak di luar Pilihan lanjutan, berisi contoh kode berikutnya dan penjelasan pola; kode sekarang di ringkasan babak, di jendela setelah dibagi, dan di PDF daftar heat (tidak di lembar juri).
- [x] Kotak kuning di halaman heat babak pertama yang sudah dibagi: atlet atau regu Lunas yang belum masuk (bukan Tidak ikut), tanda "belum ditandai hadir", tombol **Tambah** ke tempat kosong yang disarankan selama belum dikunci.
- [x] Tabel semua babak: tanda "n belum masuk heat" di kolom Status dan kotak ringkas di atas tabel.
- [x] Jendela setelah Bagi otomatis berjenis peringatan bila ada yang tertinggal (misalnya karena "Hanya yang sudah hadir").
- [x] Kode acak ikut paket pindah server (`PaketPendaftaran`).

## Berkas dan uji

`app/Database/Migrations/2026-12-09-130000_TambahKodeAcakBabak.php`, `app/Libraries/Hasil/PembagiSeri.php`, `app/Libraries/Hasil/SeriLintasan.php`, `app/Libraries/Hasil/JadwalBawaan.php`, `app/Libraries/Hasil/UnduhanSeri.php`, `app/Libraries/Panel/PaketPendaftaran.php`, `app/Controllers/Admin/SeriController.php`, `app/Views/admin/seri/babak.php`, `app/Views/admin/seri/index.php`, `app/Views/seri/pdf.php`.

Uji: `vendor/bin/phpunit --filter 'SeriLintasanTest|HasilPembagiSeriTest|MigrasiStrukturTest|PanelPaketPendaftaranTest'`.

## Selesai bila

Uji di atas lulus dan suite lengkap hijau di CI; di staging, babak yang dibagi dengan "Hanya yang sudah hadir" menampilkan atlet yang belum hadir di kotak kuning dan di tabel semua babak, dan kode acak bertambah 112-1, 112-2 setiap Bagi ulang.

## Catatan

- Deploy menjalankan satu migrasi yang hanya menambah kolom. Babak yang dibagi sebelum deploy menampilkan angka kode lamanya; bagi ulang berikutnya mulai dari `<kode acara>-1`.
- Babak lanjutan tidak diperiksa karena pesertanya dipilih panitia lewat Susun babak berikut.
- Panduan admin hari lomba (bagian 2.4, Kode acak) diperbarui saat penutupan Tahap 17 bersama F17-02.
