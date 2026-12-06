# F15-07 Ubah pendaftaran: kiriman JSON

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 |
| Dibuat | 6 Desember 2026 |
| Mulai dikerjakan | 13 Desember 2026 (K260 butir 1) |
| Bergantung | F15-05, F15-06 (berkas yang sama) |
| Keputusan | K270 butir 3 |

## Tujuan

Halaman ubah pendaftaran dan Buat pendaftaran susulan mengirim isiannya sebagai JSON, seperti wizard pendaftaran publik. Dengan begitu, berapa pun jumlah atletnya, kiriman tidak lagi bergantung pada `max_input_vars` PHP.

## Hasil

- [ ] `admin-ubah-pendaftaran.js` mengirim pratinjau **dan** simpan lewat `fetch` dengan badan JSON: `{sekolah, penanggung_jawab, atlet, bebankan_tim, hapus_atlet, hapus_pj, versi, setuju_menunggu, pratinjau}`. Token CSRF dikirim di kepala `X-CSRF-TOKEN` (`Config\Security::$headerName`).
- [ ] Simpan yang berhasil menjawab JSON `{alamat}`, dan pesan kilat tetap diatur server, lalu skrip pindah ke alamat itu. Simpan yang gagal menjawab `{galat}` dan ditampilkan di halaman tanpa memuat ulang, jadi isian admin tidak hilang.
- [ ] `PendaftaranController::perbarui` dan `PendaftaranSusulanController::simpan` membaca JSON (`getJSON(true)`) bila jenis isinya `application/json`. Kiriman formulir biasa tetap diterima selama masa peralihan, dan uji yang ada tetap lulus.
- [ ] Penanganan jawaban dari #336 tetap berlaku untuk kedua jenis kiriman: sesi habis, CSRF kedaluwarsa dengan satu kali ulang, galat server dengan kode, dan penolakan JSON berisi `pesan`.
- [ ] Foto baru tetap dikirim sebagai data URL yang sudah diperkecil di peramban (sisi terpanjang 800 piksel). Ukuran kiriman tetap di bawah `post_max_size`.
- [ ] Formulir tanpa JavaScript tidak perlu didukung, karena halaman ubah sudah bergantung pada skrip untuk pratinjau. Tuliskan ini di docblock view.

## Berkas dan uji

`public/aset/js/admin-ubah-pendaftaran.js`, `app/Controllers/Admin/PendaftaranController.php`, `app/Controllers/Admin/PendaftaranSusulanController.php`, `app/Views/admin/pendaftaran/ubah.php`. Contoh pola yang sudah ada: wizard (`public/aset/js/pendaftaran/`, `App\Controllers\PendaftaranController`) dan `CsrfFilter::mintaJson`.

Uji: `vendor/bin/phpunit --filter "PanelUbahPendaftaran|PendaftaranSusulan|BatasUnggah|Csrf"`. Uji baru:
- kiriman JSON pratinjau dan simpan untuk ubah dan susulan;
- kiriman JSON tanpa token CSRF ditolak;
- kiriman JSON dengan lebih dari 1.000 nilai tetap diproses utuh.

Ditambah uji Playwright sementara seperti di #336 (simpan berhasil pindah halaman, galat tampil tanpa memuat ulang).

## Selesai bila

Uji lulus. Di staging, pendaftaran dengan 60 atlet atau lebih bisa dipratinjau dan disimpan, dan Network peramban menunjukkan kiriman `application/json`.

## Catatan

- Pilihan lain yang dibahas pemilik 6 Desember 2026: **ubah per atlet** (jendela Ubah untuk setiap kartu, simpan satu atlet per kiriman). Pilihan ini tidak diambil sekarang. Aturan tingkat pendaftaran (total biaya, kelengkapan regu, K32, K59) harus diperiksa ulang setiap kali menyimpan satu atlet, dan alur konfirmasinya berubah banyak. Pertimbangkan lagi bila pendaftaran Seri berikutnya jauh lebih besar.
- Pengaman `max_input_vars` di `BatasUnggahFilter` (K269) tetap dipasang untuk formulir lain.
