# F17-09 Menu Pengecekan Trilomba di panel admin

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Admin bisa memastikan langkah Trilomba sudah lengkap dan sesuai: komponen (60 m, Lompat Jauh, Tolak Peluru) dilombakan sebagai nomor sendiri, lalu digabung ke nomor Trilomba yang menghitung total poin (F17-01, K330).

## Hasil

- [ ] Menu **Pengecekan Trilomba** di panel admin (dekat Hasil lomba atau Pengecekan), satu kartu per nomor gabungan Trilomba (Putra dan Putri tiap KU).
- [ ] Daftar periksa per kartu, masing-masing beres atau perlu tindakan beserta tautannya:
  - nomor gabungan ada, multi-lomba, bertabel skor, **tidak** bertanda Tidak dilombakan;
  - tiga komponen sudah dipilih (`gabung_ke`), satu per komponen tabel skor, KU dan kategori sama;
  - tiap komponen punya cara start, babak Final, dan hasil Final lengkap (prestasi atau keterangan tiap atlet);
  - atlet Final komponen sama (yang tidak ikut satu komponen ditandai);
  - Gabungkan hasil sudah dijalankan setelah perubahan hasil komponen terakhir (bandingkan waktu ubah);
  - peringkat gabungan terisi, hasil diterbitkan, dan nomor gabungan masuk butir UPP menggantikan komponen.
- [ ] Ringkasan di dasbor atau Pengecekan bila ada yang belum beres.

## Berkas dan uji

Mulai dari `app/Libraries/Hasil/GabunganNomor.php` (`keadaan()`, `terisi()`), `app/Views/admin/hasil/_gabungan.php`, `app/Libraries/Hasil/RekapUpp.php`, `app/Views/admin/pengecekan.php`.

Uji: uji fitur baru dengan data Trilomba karangan seperti `GabunganNomorTest`.

## Selesai bila

Uji lulus dan di staging kartu Trilomba Putra KU 12 menunjukkan semua langkah beres setelah langkah admin F17-01 dijalankan.

## Catatan

- Logika penggabungan sudah ada di F17-01; tugas ini hanya pengecekan dan tautan, tanpa mengubah cara menggabungkan.
