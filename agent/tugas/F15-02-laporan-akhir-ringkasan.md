# F15-02 Laporan akhir panitia dan ringkasan publik

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 4 Desember 2026 |
| Mulai dikerjakan | 13 Desember 2026 (K260 butir 1) |
| Keputusan | K260 butir 3 |

## Tujuan

Panitia dan sponsor mendapat laporan akhir Seri 2 dari panel, dan pengunjung melihat angka utama seri di halaman ringkasan publik.

## Hasil

- [ ] Satu pustaka data ringkasan (misalnya `App\Libraries\Panel\RingkasanSeri`) yang memakai ulang `Analitik*`, `Rekap`, dan klasemen yang ada, bukan menghitung ulang: jumlah pendaftaran Lunas, atlet per KU dan jenis kelamin, sekolah per jenjang dan kabupaten, kehadiran daftar ulang, nomor yang hasilnya terbit, juara I–III per nomor, juara umum per jenjang, rekor baru bila ada, dan angka pemakaian web (kunjungan, pemasangan aplikasi, pemakaian Sobat) yang sudah dicatat. Pendaftaran susulan dihitung sebagai atlet, tidak dihitung dalam uang (K258).
- [ ] Panel: menu **Laporan akhir** (hanya admin) dengan pratinjau dan tombol **Unduh PDF** (ringkasan dan grafik, logo acara, ukuran kertas dari `KertasPdf`) dan **Unduh Excel** (lembar per bagian: sekolah, atlet per KU, kehadiran, juara per nomor, klasemen). Uang hanya di laporan admin.
- [ ] Publik: halaman `/ringkasan` berisi angka utama (atlet, sekolah, nomor lomba, kehadiran), juara umum per jenjang, dan tautan ke Hasil, Klasemen, dan Galeri. Tanpa uang, NISN, atau data pribadi selain nama juara yang sudah tampil di Hasil. Bersakelar `Ringkasan.tampil` bawaan mati; hanya menghitung nomor yang sudah terbit.
- [ ] Grafik mengikuti gaya grafik Analitik yang ada.
- [ ] Laporan Hasil Lengkap bergaya POPDA (Buku Hasil, K294) dibuat di F15-15 dan F15-16, bukan di sini (K274); menu Laporan akhir dan halaman `/ringkasan` cukup menautkan PDF dan halaman Hasil Lengkap bila sudah ada.

## Berkas dan uji

`app/Libraries/Panel/`, controller panel dan publik baru, `app/Libraries/Panel/MenuAdmin.php`, `app/Libraries/MenuPublik.php`, `app/Config/Routes.php`, view baru, `EksporPdf`/`EksporExcel`. Uji `--filter "Ringkasan|Laporan|Analitik|Rekap|Klasemen"`: angka cocok dengan Analitik dan Rekap, susulan tanpa uang, halaman publik tanpa uang dan hanya nomor terbit, sakelar mati = 404, akses admin saja.
