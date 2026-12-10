# F18-02 Komponen bersama: dropdown, bagian lipat, pilih berkas, angka, Urutkan BIB

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Gesekan tampilan yang muncul di banyak halaman diperbaiki sekali di komponen bersama, dan halaman Urutkan BIB tidak lagi menawarkan tombol yang pasti ditolak (K394, K390 butir 5). Gelombang 1.

## Hasil

- [ ] Teks `select` panel tidak lagi tertimpa panah: `kelas_isian()` (`app/Helpers/tampilan_helper.php:178`) memberi `p-2.5` yang menimpa `padding-right` Flowbite; `select` mendapat ruang kanan untuk panah di semua halaman (Pendaftaran, Riwayat, Atlet, dan lainnya). Tambalan `pe-8` lokal di `buku_lomba/index.php:33` dan `buku_acara/index.php:29` dibuang bila tidak perlu lagi.
- [ ] Semua `<details>` panel punya tanda ▸/▾ dan efek arahkan, termasuk `<summary class="flex">` di `jadwal_pertandingan/index.php:179,275,298` yang kini kehilangan segitiga bawaan; satu kelas atau gaya bersama, mencontoh "Angka lain" di `dasbor.php:385`.
- [ ] Komponen pilih berkas berbahasa Indonesia ("Pilih berkas" / "Belum ada berkas dipilih", nama berkas tampil setelah dipilih) menggantikan tampilan bawaan peramban di semua isian berkas panel (±17: `jadwal_pertandingan/index.php:285`, `pengaturan/buku.php:58`, `cadangan.php:100`, `pembayaran.php:86`, `_halaman_jadwal.php:70`, `halaman_depan.php:120,394`, `unduhan/formulir.php:99`, `pengumuman.php:232`, `videotron.php:75`, `sponsor/_isian.php:37`, `tabel_skor/baris.php:82`, `galeri/formulir.php:121`, `hari_lomba/bib.php:89`, `pendaftaran/ubah.php:201`, `pendaftaran/_bukti_bayar.php:163`). Tetap bisa dipakai papan ketik dan tetap bekerja dengan unggah berbilah kemajuan K374.
- [ ] Satu helper angka bertitik ribuan (misalnya `angka()` di `app/Helpers/aplikasi_helper.php`, di samping `rupiah()`); closure `number_format` per view (`dasbor.php:85`, `rekap/index.php:33`, `riwayat/index.php:22`, `sekolah_per_ku/index.php:30`, `hari_lomba/bib.php:38`, dan lainnya) diganti helper itu; angka mentah di `atlet/nomor_dada.php:41,49,61,69,71,78` dan `dasbor.php:117,144,271,399` memakai helper.
- [ ] Urutkan BIB (`app/Views/admin/atlet/nomor_dada.php:114-117`): isian dan tombol URUTKAN mati bila BIB terkunci (cadangan sudah dipakai l.67 atau BIB khusus l.75-78), dengan alasan satu baris; penolakan server di `UrutkanNomorDada.php:123-143` tetap.
- [ ] Teks "lihat Agenda di Pengaturan > Jadwal" (`nomor_dada.php:29`) menjadi tautan "Pengaturan › Agenda" ke `admin/pengaturan/jadwal`.
- [ ] Tombol Urutkan BIB di halaman Atlet (`atlet/index.php:44-45`) mati dengan alasan singkat bila BIB terkunci, sama dengan halaman Urutkan BIB.
- [ ] Tombol reset saringan "Kosongkan" dan "Kosongkan saringan" menjadi **Hapus saringan** di semua halaman (`hari_lomba/daftar_ulang_rekap.php:143`, `atlet/index.php:110`, `sekolah/index.php:106`, `hari_lomba/bib.php:151`, `atlet_ditolak/index.php:82`, `riwayat/index.php:90`, `analitik/index.php:73`, `rekap/index.php:199`, `pendaftaran/index.php:95`); "Kosongkan" tinggal untuk menghapus isi data (K398 butir 5).

## Berkas dan uji

`tampilan_helper.php`, `aplikasi_helper.php`, `public/aset/tailwind/masukan.css`, satu komponen view baru untuk pilih berkas (`app/Views/komponen/`), skrip kecil bila perlu (`public/aset/js/`), view yang disebut di atas, `nomor_dada.php`. Tidak menyentuh `pengaturan/hasil.php`, `notifikasi/`, `tahap_dasbor/` (F18-03) dan berkas F18-01.

Uji: `vendor/bin/phpunit --filter 'Tampilan|Aplikasi|NomorDada|UrutkanNomorDada|KepalaKeamanan'`; periksa CSP (tanpa gaya dan skrip sebaris). `npm run bangun`, `php spark aset:minify`.

## Selesai bila

Uji lulus; dropdown di Pendaftaran pada 1280 px tidak terpotong; semua bagian lipat bertanda panah; tidak ada "Choose File" di panel; angka 1.641 seragam; URUTKAN mati saat terkunci.

## Catatan

K390 butir 5, K394, K398 butir 5. F18-19 menyusul setelah tugas ini digabung karena berbagi `dasbor.php`.
