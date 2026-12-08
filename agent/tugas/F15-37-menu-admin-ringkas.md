# F15-37 Sidebar admin terang dan menu sekitar 15 butir bertab

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300) |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 14, setelah F15-34, F15-35, dan F15-36 digabung (mockup Dasbor dan Heat dan lintasan disetujui, K312); sejajar dengan F15-39 dan F15-40 |
| Keputusan | K305 butir 1, 2; K154, K157, K168, K174 |

## Tujuan

Panitia menemukan halaman panel dari sekitar 15 butir menu yang tersusun menurut tahap acara, di sidebar terang yang tenang, tanpa menghafal 40 butir.

## Latar

Sidebar sekarang biru tua `#021F7B` dengan sekitar 40 butir dalam 6 kelompok (`App\Libraries\Panel\MenuAdmin::kelompok()`). Mockup yang dikirim ke pemilik 8 Desember: `desain/referensi/mockup-k305-k310/mockup-admin-dasbor.webp` dan `desain/referensi/mockup-k305-k310/mockup-admin-heat-lintasan.webp` (dibuat koordinator dari HTML statis; tidak masuk repo, susunannya ditulis di bawah).

## Hasil

- [ ] **Sidebar terang** (`tata_letak/_menu_admin_tw.php`, `tata_letak/admin_tw.php`): lebar 256 px, latar `#fafafa`, garis kanan `gray-200`; atas logo 32 px + "MilkLife Athletics" / "Seri <n> · Panel admin"; label kelompok 11,5 px abu-abu; butir 34 px, ikon Lucide 16 px abu-abu tua, teks 14 px `slate-700`, aktif latar `#eef0f3` teks tebal `slate-900`; angka kecil abu-abu di kanan butir bila ada (Juri dan wasit: babak belum lengkap hari ini; Hasil lomba: menunggu terbit). Bawah: Pengaturan, lalu kartu akun (inisial, nama, peran, ikon Keluar). Kepala konten 56 px: tombol lipat sidebar, jejak, kotak cari menu (Ctrl K) di kanan. Sidebar bisa dilipat ke ikon saja (pilihan diingat peramban).
- [ ] **Susunan menu** (K305 butir 2) di `MenuAdmin`: Dasbor; Hari lomba: Jadwal pertandingan, Heat dan lintasan, Juri dan wasit, Daftar ulang, BIB; Hasil: Hasil lomba, Videotron, Laporan akhir; Pendaftaran: Pendaftaran, Atlet, Sekolah, Rekap; Situs: Konten halaman publik; bawah: Pengaturan. Setelah pendaftaran ditutup, kelompok Hari lomba dan Hasil di atas Pendaftaran; selama buka, Pendaftaran di atas.
- [ ] **Tab halaman gabungan**: halaman anggota satu butir menampilkan baris tab yang sama di bawah judul (`komponen('tab')`), misalnya Juri dan wasit: Lembar juri, Isian wasit, Rekap UPP; Daftar ulang: Daftar ulang, Rekap kehadiran, Daftar peserta; BIB: Cetak BIB, BIB khusus, Cadangan dan pengganti, Urutkan BIB; Hasil lomba: Hasil, Klasemen, Rekor; Pendaftaran: Semua, Susulan, Riwayat; Atlet: Atlet, Ditolak; Sekolah: Sekolah, Usulan, Nama desa; Rekap: Rekap, Sekolah per KU, Analitik; Konten: Halaman depan, Bantuan, Galeri, Unduhan, Notifikasi. Butir sidebar aktif untuk semua anggota tabnya. Alamat halaman tidak berubah; jejak (K174) mengikuti butir dan tab.
- [ ] Ponsel: laci bergaya sama; menu bawah admin tetap (K157), butirnya menaut ke butir baru yang setara.
- [ ] Akun juri dan wasit: menu terbatasnya tetap (`kelompokTerbatas`), bergaya sama.
- [ ] Cari menu (`cari-menu.js`) tetap menemukan semua halaman, termasuk anggota tab.

## Berkas dan uji

`app/Libraries/Panel/MenuAdmin.php`, `app/Views/tata_letak/{admin_tw,_menu_admin_tw}.php`, `public/aset/js/{menu-admin,cari-menu}.js`, kepala tab di view halaman anggota (hanya menambah tab), gaya sidebar di `masukan.css`. Uji: `vendor/bin/phpunit --filter "MenuAdmin|TataLetakAdmin|Jejak|Panel"`, `npm run bangun`. Uji tidak boleh mengunci jumlah butir menu (ALUR-KERJA butir 6).

## Selesai bila

Uji lulus; tangkapan layar PR desktop 1440 dan ponsel 390 (laci) sesuai mockup yang disetujui, dengan dan tanpa pendaftaran ditutup.

Art panel admin G10-08 (Masuk, sapaan Dasbor, kosong admin, cetak BIB, daftar ulang, hasil lomba) tetap dipakai; gaya ikon polos K305 hanya untuk ikon antarmuka (K315).
