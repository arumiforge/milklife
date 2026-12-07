# F15-32 Hasil, Hasil Lengkap, dan Klasemen publik ringkas di ponsel

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 12, sejajar dengan F15-30 dan F15-33 |
| Keputusan | K303 butir 1, 2, 3, 8, 9; K266, K274, K247 |

## Tujuan

Penonton dan orang tua menemukan hasil terbaru, hasil satu hari, dan posisi sekolahnya di klasemen tanpa menggulir ribuan baris di ponsel.

## Latar

Audit kode 7 Desember (volume penuh): `/hasil` 87 kartu urut KU tanpa kendali, yang baru terbit terkubur, dua tautan sama per kartu (`hasil/index.php` baris sekitar 57 dan 74); `/hasil/lengkap` semua babak semua hari dalam satu dokumen (3.000–5.000 baris), daftar isi sekitar 150–250 tautan sebelum hasil pertama di ponsel; `/hasil/klasemen` sampai 5 tabel × 40–100 sekolah tanpa tab atau cari.

## Hasil

- [ ] **Hasil Lengkap per hari**: `/hasil/lengkap` bertab hari (gaya tab hari Jadwal) dengan alamat bersih `/hasil/lengkap/<hari singkat>-<tanggal>-<bulan singkat>` seperti K266; `/hasil/lengkap` membuka hari ini selama lomba, selain itu hari terakhir yang punya hasil terbit; hari tanpa hasil terbit tetap ada tabnya dengan keadaan kosong. Daftar isi hari itu di dalam `<details>` (terbuka di desktop, tertutup di ponsel); setiap nomor diakhiri tautan "Kembali ke daftar isi". Lembar resmi (K274, K290) tidak berubah; geser samping di dalam lembar tetap boleh. Tombol unduh Buku Hasil semua hari dan per hari tetap. Alamat lama tanpa hari tetap jalan.
- [ ] **Hasil**: strip **Terbaru** di atas berisi paling banyak 6 nomor yang terakhir terbit (urut waktu terbit, sertakan jam terbit "terbit 09.42"); chip KU yang lengket di bawah kepala untuk melompat ke `#hasil-ku-<id>`; tiap bagian KU dalam `<details>` (terbuka bawaan di desktop, KU pertama saja di ponsel). Satu tautan per kartu (kartu utuh bisa diklik, nama juara tidak menjadi tautan kedua ke alamat sama).
- [ ] **Klasemen**: tab atau chip KU/gabungan (satu tabel tampil sekali waktu dengan JavaScript; tanpa skrip semua bersusun); tiap tabel menampilkan 10 baris pertama dan tombol "Lihat semua (<n> sekolah)"; kotak "Cari sekolah" menyaring atau menyorot baris yang cocok di semua tabel dan membuka tabelnya. PDF dan Excel klasemen tidak berubah.
- [ ] Kartu ajakan pasang aplikasi di `hasil/index.php` dihapus (K300 butir 3).
- [ ] Target jangkar di halaman ini memakai `scroll-margin-top` supaya tidak tertutup kepala lengket.
- [ ] Teks baru ditulis dengan skill `bahasa-indonesia-plain`; istilah memakai Pengaturan > Istilah (F15-13).

## Berkas dan uji

`app/Controllers/HasilController.php` (`index`, `lengkap`, `klasemen`), `app/Config/Routes.php` (rute hari Hasil Lengkap saja), `app/Views/hasil/{index,lengkap,klasemen,_klasemen_tw}.php`, data waktu terbit dari `App\Libraries\Hasil\HasilLomba` (tanpa migrasi bila kolom waktu terbit sudah ada; bila tidak ada, pakai waktu ubah babak dan catat di PR), JS baru kecil (misalnya `public/aset/js/hasil-publik.js`), gaya di bagian sendiri `masukan.css`. Jangan menyentuh `hasil/nomor.php` dan `seri/` (F15-33). Uji: `vendor/bin/phpunit --filter "HasilLomba|HasilLengkap|Klasemen|HasilPublik"`, `npm run bangun`.

## Selesai bila

Uji lulus, termasuk uji baru: alamat hari Hasil Lengkap hanya berisi nomor hari itu, hari bawaan sesuai tanggal (dibekukan di uji), strip Terbaru urut waktu terbit, klasemen 10 baris dengan tombol Lihat semua. Tangkapan layar PR ponsel 390: Hasil, Hasil Lengkap satu hari, Klasemen dengan cari sekolah.
