# F15-38 Gaya panel admin: ikon polos, garis abu-abu, tombol seragam, keadaan tidak diulang

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300) |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 15, setelah F15-31 dan F15-37 digabung (mockup disetujui, K312); sejajar dengan F15-41 |
| Keputusan | K305 butir 3–6; K247, K156, K168, K174, K237 |

## Tujuan

Semua halaman panel terlihat satu keluarga yang tenang: ikon tanpa kotak warna, garis abu-abu tipis, tombol dengan ikon dan teks yang seragam, dan satu keadaan per baris.

## Latar

Tangkapan layar panel 8 Desember: kotak ikon pastel di Dasbor (Ringkasan pendaftaran, Atlet unik, Persiapan lomba), di semua kartu Pengaturan dan langkah Dasbor; kartu langkah selesai bergaris dan berlatar hijau; lencana "Lengkap" hijau; tombol Excel hijau dan PDF merah; tombol jadwal dengan ikon oranye berkotak; Heat dan lintasan menulis "Cara start belum diatur" merah dua kali per baris. Hitungan kasar di `app/Views/admin`, `komponen`, dan tata letak admin: sekitar 95 kelas garis berwarna (`border-red|green|primary|oranye…`) dan 17 kotak ikon berlatar pastel.

Mockup yang disetujui: `desain/referensi/mockup-k305-k310/mockup-admin-dasbor.webp` dan `mockup-admin-heat-lintasan.webp` (K312).

## Hasil

- [ ] **Komponen dulu**: `komponen('tombol')` varian panel (utama biru tua padat, kedua putih bergaris `gray-200`, hantu, bahaya-garis putih bergaris merah muda teks merah, bahaya merah padat), tinggi 36 px desktop / 44 px ponsel, sudut 8 px, ikon 16 px + jarak 8 px; `komponen('lencana')` netral bergaris abu-abu dengan titik warna (hijau, kuning, merah, biru, abu-abu); `komponen('kartu')` garis `gray-200`, sudut 12 px, tanpa bayangan berat; `komponen('peringatan')` info dan sukses netral abu-abu berikon, peringatan kuning muda, bahaya merah muda (hanya untuk yang mendesak, K156 butir 1 disesuaikan); tombol **Unduh** bermenu baru (`komponen('tombol_unduh')` atau setara) untuk beberapa format.
- [ ] **Sapu semua view panel**: hapus latar warna di belakang ikon (kartu Dasbor, Pengaturan, langkah, angka, kosong); ikon abu-abu tua sebaris judul. Ganti garis dan latar berwarna pada kartu/kotak/baris dengan abu-abu, kecuali galat isian, fokus, dan bahaya. Kelompokkan tombol unduh beberapa format menjadi satu Unduh bermenu (Pendaftaran, Atlet, Jadwal pertandingan, Hasil, Rekap, BIB).
- [ ] **Satu keadaan per baris** di tabel panel (Heat dan lintasan, Hasil lomba, Pendaftaran, Juri, Wasit): teks keadaan di bawah nama dihapus bila sudah ada lencana; peringatan yang sama untuk banyak baris menjadi satu kotak ringkas di atas tabel dengan satu tombol tindakan (contoh mockup: "69 nomor belum punya cara start" + Atur sekarang).
- [ ] Katalog `admin/gaya` diperbarui dan menjadi acuan; uji `HalamanPublikSeragam`/panel yang memeriksa kelas lama disesuaikan.
- [ ] Panel tetap terbaca di ponsel 390 px; tombol 44 px.

## Berkas dan uji

`app/Views/komponen/*.php`, `app/Libraries/KelasTombol.php` (varian panel saja; publik sudah diubah F15-31), `app/Views/admin/**`, `app/Views/tata_letak/admin_tw.php` (kelas saja), `public/aset/tailwind/masukan.css`. Tugas besar: kerjakan per kelompok halaman dalam beberapa commit, satu PR. Uji: `composer uji:cepat` (banyak view tersentuh), `npm run bangun`.

## Selesai bila

CI hijau; `grep` kelas garis berwarna di `app/Views/admin` hanya tersisa untuk galat, fokus, dan bahaya (daftar sisa ditulis di PR); tangkapan layar PR Dasbor, Pengaturan, Heat dan lintasan, Jadwal pertandingan, Pendaftaran, desktop dan ponsel.

Art panel admin G10-08 (Masuk, sapaan Dasbor, kosong admin, cetak BIB, daftar ulang, hasil lomba) tetap dipakai; gaya ikon polos K305 hanya untuk ikon antarmuka (K315).
