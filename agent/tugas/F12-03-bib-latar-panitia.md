# F12-03 BIB baru dengan latar panitia

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Nomor atlet (BIB) dicetak di latar baru dari panitia, berisi kelompok umur besar di tengah atas dan nomor atlet sangat besar diapit dua logo MilkLife. (K198)

## Hasil

- [x] Latar `data/bib/latar-bib-panitia-seri-2.jpg` disalin ke `public/aset/gambar/bib/` sebagai latar bawaan pertama (dipilih bila belum ada pilihan); latar unggahan tetap bisa.
- [x] `GambarBib` dan PDF BIB: KU besar tengah atas, nomor sangat besar di kotak putih tengah, logo MilkLife kiri dan kanan nomor; tanpa nama, sekolah, kepala; warna tulisan biru tua di kotak terang.
- [x] Pengaturan kepala BIB dan keterangan halaman Cetak BIB disesuaikan; contoh BIB di panel memakai tampilan baru.
- [x] Uji `HariLombaCetakTest`, `HariLombaBibSekolahTest` disesuaikan.

## Berkas dan uji

`app/Libraries/HariLomba/{GambarBib,CetakBib,TampilanBib}.php`, `app/Views/admin/hari_lomba/bib*.php`, `public/aset/gambar/bib/`. `vendor/bin/phpunit --filter HariLomba`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.

Catatan pengerjaan:

- Keputusan pemilik 2 Desember 2026 selama pengerjaan mengubah sebagian hasil di atas: nomor atlet memakai huruf tanpa kait (K205), dan isi serta latar BIB diubah (K206). Hasil akhirnya seperti di bawah.
- Tidak ada latar bawaan dan tidak ada mode terang/gelap. Latar panitia `data/bib/latar-bib-panitia-seri-2.jpg` (diganti dengan latar panitia terbaru, JPG 2480 × 1754, 300 dpi) tetap di repo dan diunggah admin di halaman Cetak BIB seperti latar lain. Empat latar bawaan G9-01 dan salinan latar panitia di `public/aset/gambar/bib/` dihapus. Nilai lama `bawaan:…` di `Bib.latar` dan pengaturan `Bib.tampilkan_kepala` serta `Bib.warna_teks` diabaikan.
- Tanpa latar unggahan: BIB polos, hitam di atas tepi atas kotak (37,8 mm) dan putih di bawahnya. Dengan latar unggahan: hanya tulisan dan logo, tanpa pita atau kotak tambahan.
- Tata letak mengikuti kotak putih bening latar panitia terbaru (diukur per piksel: 10,3–199,7 mm × 37,8–141,2 mm). Bidang di atas kotak: logo MilkLife Athletics Challenge di sudut kiri dan kanan (tinggi 30 mm, di tengah tegak bidang), kelompok umur (nama dari pengaturan, tanpa tambahan putra/putri) putih besar di tengah, dikecilkan bila mendekati logo. Di kotak: nomor atlet biru tua sebesar mungkin (tinggi angka sampai 78 mm, 5 huruf tetap muat), lalu nama atlet dan sekolah, keduanya berhuruf besar, kecil dan seukuran, putih bergaris tepi hitam 0,25 mm, di dekat tepi bawah kotak. Sekolah dua baris hanya bila perlu, dan dikecilkan bila dua baris belum cukup.
- Garis tepi: JPG menggambar tulisan hitam bergeser melingkar di bawah tulisan putih; PDF menulis tulisan hanya-garis (mode teks 1) setebal 0,5 mm lalu tulisan putih di atasnya. JPG ditandai 300 dpi.
- Huruf: Barlow Condensed 800 (huruf tampilan web, K155) untuk semua tulisan. GD dan mPDF tidak membaca WOFF, jadi `npm run vendor` membongkar WOFF fontsource menjadi TTF (`node:zlib` bawaan, tanpa pustaka baru). Bila TTF tidak ada, hanya DejaVu Sans Bold (juga tanpa kait).
- Logo: salinan utuh logo resmi 657 × 682 di `public/aset/gambar/bib/` (logo kepala web 153 × 160 terlalu kecil untuk cetak).
- PDF digambar langsung dengan mPDF (tanpa view HTML `bib_pdf.php`) supaya letak dan ukuran tulisan sama persis dengan JPG.
