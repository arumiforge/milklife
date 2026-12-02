# F13-05 Hapus babak (termasuk babak lama) dan alur isian hasil

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Panitia bisa menghapus babak yang salah dibuat dengan aman, dan alur dari babak sampai terbit jelas (K224 butir 2).

## Hasil

- [ ] Uji: babak bernama lama (misalnya "Heat 1", "Penyisihan seri 2", "Semifinal") bisa dihapus beserta hasilnya, rekor dihitung ulang, jadwal dan seri ikut bersih.
- [ ] Hapus babak tercatat di Riwayat admin (nama babak, nomor lomba, jumlah hasil terhapus).
- [ ] Dialog konfirmasi memperingatkan bila hasil nomor itu sudah terbit (sarankan Tarik dulu atau tetap hapus) atau babak sudah dipakai menyusun babak berikut.
- [ ] Tombol Hapus juga ada per babak di halaman nomor (`admin/hasil/nomor/(:num)`), tidak hanya di dasar halaman babak.
- [ ] Di `admin/hasil/babak/(:num)` ada tautan ke halaman isian wasit dan foto lembar juri (rute dari F13-02: `admin/wasit/babak/(:num)`), dan kotak "Alur isian" singkat: buat babak → bagi seri dan kunci → cetak lembar juri → foto lembar juri → isian wasit → periksa → Terbitkan → susun babak berikut.
- [ ] Laporan PR berisi pemeriksaan alur ujung ke ujung (apa yang jalan, apa yang janggal), untuk panduan admin hari lomba.

## Berkas dan uji

`app/Controllers/Admin/HasilController.php`, `app/Libraries/Hasil/HasilLomba.php` (`hapusBabak()`), `app/Views/admin/hasil/*`. Uji: `--filter 'HasilLomba|PanelHasil|Rekor|HapusBabak'`.

## Selesai bila

Uji terdampak lulus dan hapus babak lama dicoba di peramban.

## Catatan

Gelombang 2. Tautan wasit memakai alamat tetap `admin/wasit/babak/<id>` walau F13-02 belum tergabung. K197, K208, K224.
