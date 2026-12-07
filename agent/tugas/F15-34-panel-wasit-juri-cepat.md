# F15-34 Panel hari lomba cepat: Isian wasit, Lembar juri, Heat dan lintasan, Hasil lomba

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap; aman dipasang di sela hari lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 11, sejajar dengan F15-28 dan F15-29; sebaiknya terpasang sebelum lomba 9 Desember 07.00 |
| Keputusan | K304 butir 1, 2, 3; K299 |

## Tujuan

Wasit, juri, dan admin hasil di lintasan langsung melihat babak sesi yang sedang berjalan, berpindah ke babak berikutnya tanpa kembali ke daftar panjang, dan tidak kehilangan saringan.

## Latar

Audit kode 7 Desember: daftar babak Isian wasit dan Lembar juri (`admin/juri/_daftar_babak.php`) membuka hari ini tetapi saringan bawaan kosong (`JuriController::saringan`, sekitar baris 207–217), jadi 30–40 babak sehari harus digulir; halaman satu babak (`admin/wasit/babak.php` sekitar baris 164) hanya bertautan ke Hasil dan Juri. Tabel Heat dan lintasan (`admin/seri/index.php`) menyaring di peramban tetapi saringan dan halamannya tidak disimpan (`tabel-admin.js` hanya menyimpan keadaan tabel server). Hasil lomba admin (`admin/hasil/index.php`) menampilkan 87 nomor per KU tanpa saringan.

## Hasil

- [ ] **Saringan bawaan Isian wasit dan Lembar juri**: bila alamat tidak membawa saringan, daftar memilih hari ini (pada hari lomba), sesi yang sedang berjalan menurut jam WIB (atau sesi berikutnya), dan "Belum lengkap"; keterangan kecil menyebut saringan yang aktif dengan tombol "Tampilkan semua". Saringan dari alamat tetap dihormati; di luar hari lomba perilaku sekarang.
- [ ] **Halaman satu babak** Isian wasit dan Lembar juri: tautan **Kembali ke daftar** membawa saringan yang dipakai saat membuka (kueri `kembali` yang diperiksa hanya alamat panel sendiri) dan tombol **Babak berikutnya** (babak berikut di sesi yang sama menurut jam lalu kode; tidak tampil di babak terakhir). Isian yang belum disimpan tetap dilindungi peringatan dan cadangan lokal yang ada (K237).
- [ ] **Heat dan lintasan**: saringan KU, Hari, Keadaan, cari, dan nomor halaman tabel peramban disimpan di alamat (`history.replaceState`) dan dipulihkan saat halaman dibuka lagi atau tombol Kembali ditekan. Perubahan di `tabel-admin.js` hanya untuk mode tabel peramban; tabel server tidak berubah.
- [ ] **Hasil lomba (panel)**: saringan hari, keadaan (Belum diisi, Diisi belum terbit, Terbit), dan cari nama nomor atau kode, tersimpan di alamat; jumlah per keadaan tampil di dekat saringan.
- [ ] Semua tombol baru paling sedikit 44 px dan nyaman di ponsel.

## Berkas dan uji

`app/Controllers/Admin/{JuriController,WasitController,SeriController,HasilController}.php`, `app/Views/admin/juri/{_daftar_babak,babak,index}.php`, `app/Views/admin/wasit/{babak,index}.php`, `app/Views/admin/seri/index.php`, `app/Views/admin/hasil/index.php`, `public/aset/js/tabel-admin.js` (mode tabel peramban saja). Jangan menyentuh Dasbor, Daftar ulang, Atlet, Pendaftaran (F15-35) dan Jadwal pertandingan (F15-36). Uji: `vendor/bin/phpunit --filter "Juri|Wasit|Seri|HasilBabak|HasilAdmin|TabelAdmin"`, `npm run bangun`.

## Selesai bila

Uji lulus, termasuk uji baru: saringan bawaan pada jam dibekukan di sesi pagi dan siang, tautan Babak berikutnya benar dan tidak keluar sesi, `kembali` menolak alamat luar, saringan Hasil lomba. Tangkapan layar PR ponsel 390: daftar Isian wasit bawaan dan kepala satu babak.
