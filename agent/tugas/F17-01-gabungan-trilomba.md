# F17-01 Hasil gabungan Trilomba dari nomor komponen

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 8 Desember 2026 |

## Tujuan

Panitia menjalankan 60 m, Lompat Jauh, dan Tolak Peluru Trilomba sebagai nomor sendiri (kode, jam, dan cara start masing-masing). Admin bisa menggabungkan hasil ketiganya ke satu nomor "Trilomba" yang menghitung total poin, dan hanya nomor gabungan itu yang memberi juara di klasemen (K330).

## Hasil

- [x] Kolom `nomor_lomba.gabung_ke` (migrasi `2026-12-09-120000_TambahGabungNomor`): id nomor gabungan pemilik nomor komponen.
- [x] Halaman hasil nomor individu multi-lomba (**Hasil > nomor**): kartu **Hasil gabungan dari nomor komponen** untuk memilih nomor komponen (Trilomba lain di KU dan kategori sama, bertabel skor sama), keadaan hasil tiap komponen, dan tombol **Gabungkan hasil**.
- [x] Gabungkan hasil: peserta babak Final nomor gabungan = atlet di Final komponennya (tanpa daftar ke nomor itu), prestasi mentah disalin, poin dan total dihitung lewat `HasilLomba::simpanHasil()`, peringkat tidak diubah; boleh diulang.
- [x] Halaman hasil nomor komponen menunjuk nomor gabungannya.
- [x] Nomor komponen keluar dari `HasilLomba::juara()`: klasemen, perolehan medali Buku Hasil, ringkasan, halaman depan, dan daftar juara publik.
- [x] Riwayat admin **Gabungkan hasil** untuk pilihan komponen dan setiap penggabungan.

## Berkas dan uji

`app/Database/Migrations/2026-12-09-120000_TambahGabungNomor.php`, `app/Libraries/Hasil/GabunganNomor.php`, `app/Libraries/Hasil/HasilLomba.php` (`daftarNomor()`, `gabungKe()`, `juara()`), `app/Controllers/Admin/HasilController.php` (`nomor()`, `komponenGabungan()`, `gabungkan()`), `app/Config/Routes.php`, `app/Views/admin/hasil/nomor.php`, `app/Views/admin/hasil/_gabungan.php`, `app/Libraries/Panel/RiwayatAdmin.php`.

Uji: `vendor/bin/phpunit --filter 'GabunganNomorTest|GabunganNomorMurniTest'`.

## Selesai bila

Uji di atas lulus dan suite lengkap hijau di CI; di staging, nomor Trilomba gabungan menampilkan total poin dari tiga nomor komponen dan klasemen tidak menghitung juara komponen.

## Catatan

- Langkah admin di server: buat nomor **Trilomba** Putra dan Putri KU 12 (individu, Poin multi-lomba, tabel skor Trilomba dengan ketiga komponen, cara start Lapangan, tidak dibuka untuk pendaftaran), buka **Hasil > Trilomba putra**, centang ketiga nomor komponen, simpan; setelah ketiga komponen berhasil, tekan **Gabungkan hasil**, lalu **Isi peringkat dari prestasi**, simpan, dan terbitkan. Ganti nomor komponen di **UPP 16.00** dengan Trilomba Putra dan Putri.
- `gabung_ke` belum ikut `PaketPendaftaran` (pindah server lewat paket): pilih komponennya lagi setelah impor paket. Cadangan penuh membawanya.
- Rekap UPP mengikuti daftar nomor di butir UPP. Sejak F17-07 (K336) nomor komponen di butir UPP diganti nomor gabungannya secara otomatis.
- Nomor gabungan jangan ditandai **Tidak dilombakan**: selama tanda itu menyala hasilnya tidak tampil di halaman Hasil dan juaranya tidak dihitung (F17-07 memperingatkannya).
