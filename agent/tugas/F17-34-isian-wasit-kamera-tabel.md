# F17-34 Isian wasit: kamera, tampilan ponsel, format otomatis, tabel di laptop

| | |
|---|---|
| Tahap | 17 — Lomba berjalan |
| Dibuat | 9 Desember 2026 |

## Tujuan

Wasit dan juri mengisi hasil lebih cepat: foto lembar juri langsung dari kamera ponsel, isian prestasi cukup angka lalu diformat otomatis, tampilan khusus di ponsel, dan di laptop isian berupa tabel seperti Excel yang bisa ditelusuri dengan panah tanpa klik satu per satu (K360).

## Hasil

- [x] **Kamera ponsel** di semua tempat unggah foto lembar juri: halaman Juri (`admin/juri/babak.php`, ganti foto di `admin/juri/_foto_seri.php`) dan halaman wasit (`admin/wasit/babak.php`, `[data-pindai-berkas]`). Dua tombol: **Ambil foto** (membuka aplikasi kamera, `capture="environment"`) dan **Pilih dari galeri** (tanpa `capture`, tetap boleh banyak berkas di halaman Juri). Di laptop cukup satu tombol pilih berkas. Batas ukuran, HEIC, dan pengecilan `FotoLembarJuri` tetap.
- [x] **Format otomatis prestasi**: wasit cukup mengetik angka, sistem menulisnya dalam format panitia (K296) saat kotak ditinggalkan dan saat disimpan. Tanda petik `'`, petik dua `"`, koma, dan titik tetap diterima bila diketik (laptop). Kotak prestasi tidak lagi `pattern="[0-9]*"`; papan ketik ponsel tetap angka (`inputmode="numeric"` atau `decimal`, pilih yang menampilkan koma bila perlu).
- [x] **Tampilan ponsel** khusus: satu atlet satu kartu selebar layar, kotak besar (paling kecil 44 px), urutan isian mengikuti urutan lomba, tombol Berikutnya di papan ketik (`enterkeyhint="next"`) pindah ke kotak atau atlet berikutnya, bilah Simpan heat tetap menempel di bawah.
- [x] **Tabel di laptop** (`lg` ke atas): satu baris satu atlet, kolom Lintasan/Urutan, BIB, Nama, Sekolah, lalu kotak sesuai jenis nomor (`IsianWasit::kotakLapangan()`: waktu, peringkat, kedatangan, percobaan dengan X, poin, total, keterangan). Panah atas/bawah dan Enter pindah ke kolom yang sama di baris atas/bawah; Tab dan Shift+Tab ke kanan/kiri; panah kiri/kanan berpindah kolom hanya bila kursor di ujung teks; baris dan kolom aktif disorot. Simpan per heat seperti sekarang ditambah draf otomatis di peramban (`[data-draf-seri]`, K237).
- [x] Fitur yang ada tetap jalan: peringkat otomatis gabungan (`[data-peringkat-otomatis]`, K336), tombol Isi peringkat dari prestasi (K299), dialog peringkat, angin per heat dan per lompatan, Lompat Tinggi, Trilomba, panel foto di samping, istilah (K273), kiriman tanpa muat ulang dan pemulihan draf.

## Aturan format otomatis (usul; tanyakan pemilik bila ragu)

Hanya bila isian berupa angka saja; isian yang sudah bertanda dibiarkan dan diurai seperti sekarang (`Hasil/Prestasi::urai()`).

| Jenis nomor | Ketik | Jadi | Catatan |
|---|---|---|---|
| Waktu, 1–4 angka | `730`, `1234` | `7,30`, `12,34` | dua angka terakhir perseratus |
| Waktu, 5–6 angka | `10971`, `010971` | `01'09"71` | menit, detik, perseratus |
| Waktu tangan | `124`, `1064`, `01064` | `12,4`, `01'06"4` | nomor bertanda waktu tangan: satu angka terakhir persepuluh (4–5 angka menit, 6 angka menit dengan perseratus) |
| Waktu seperseribu | `0109713` | `01'09"713` | 7 angka; seperseribu di bawah satu menit diketik dengan koma (`10,091`), karena 5 angka dibaca menit (K372) |
| Jarak/tinggi | `345`, `1205` | `3,45`, `12,05` | dua angka terakhir sentimeter |
| Poin | `512` | `512` | tetap angka bulat |

Isian yang tidak masuk akal (misalnya detik 60 atau lebih) ditolak dengan pesan biasa (`Prestasi::pesanGalat()`). Format otomatis di peramban (`admin-wasit.js`) dan di server (sumber kebenaran, supaya kiriman tanpa skrip sama hasilnya). Kode DNS/DNF/DQ/NM/r dan X percobaan tidak berubah.

## Berkas dan uji

`app/Views/admin/wasit/babak.php`, `public/aset/js/admin-wasit.js`, `app/Libraries/Hasil/IsianWasit.php`, `app/Libraries/Hasil/Prestasi.php`, `app/Views/admin/juri/babak.php`, `app/Views/admin/juri/_foto_seri.php`, `public/aset/js/admin-juri.js`, `public/aset/tailwind/masukan.css`. Baca dulu baris "Aturan nomor dan lembar juri" dan "Kode NM, r, dan pasal DQ" di `agent/PETA-KODE.md`.

`vendor/bin/phpunit --filter 'Wasit|Juri|Prestasi|FotoLembarJuri|PeringkatGabungan|UrutPeringkat'`, ditambah uji unit format otomatis (semua baris tabel di atas, dan kasus tepi) dan uji Playwright kecil untuk panah di tabel laptop dan dua tombol foto di ponsel (contoh pola: `alat/uji-layar.mjs`).

## Selesai bila

- Di ponsel (Playwright perangkat ponsel): tombol Ambil foto punya `capture="environment"`, tombol galeri tidak; kartu selebar layar; Berikutnya memindah fokus.
- Di laptop: panah bawah dari kotak prestasi baris 1 memindah fokus ke kotak prestasi baris 2; Enter sama; isian `010971` jadi `01'09"71` saat kotak ditinggalkan dan tersimpan benar.
- Uji di atas lulus; tangkapan layar ponsel dan laptop dicek.

## Catatan

- Keputusan pemilik 9 Desember 2026 (K360): kamera = buka aplikasi kamera ponsel (bukan kamera langsung di halaman); di halaman Juri dan wasit; tanda petik lewat format otomatis dari angka; laptop = tabel seperti Excel dengan simpan per heat dan draf otomatis.
- Tanyakan pemilik sebelum mulai bila aturan format otomatis di atas bentrok dengan kebiasaan panitia (terutama 5 angka: menit atau seperseribu).
- Pemilik 10 Desember 2026 (K372): 5 angka dibaca menit. 1–2 angka tetap detik atau meter utuh seperti sebelumnya.
- Dikerjakan: `Prestasi::formatAngka()` dan `IsianWasit::formatIsian()` (server), `formatAngka()` di `urut-peringkat.js` (peramban) dengan contoh bersama `tests/_support/data/contoh-format-prestasi.json`; `admin/juri/_pilih_foto` untuk ketiga tempat unggah; tabel laptop memakai satu markah kartu (`lg:contents`, lebar sel tetap `$sel`), bukan tabel kedua. Uji Playwright di `alat/uji-peringkat.mjs` (CI).
