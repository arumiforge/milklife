# F18-07 Menu aksi ⋮ dan aturan tombol yang mengubah data

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Tombol yang mengubah atau menghapus data tidak lagi berdampingan dengan navigasi atau terlipat ke baris kedua (K391 butir 2). Gelombang 3, setelah F18-05.

## Hasil

- [ ] Komponen `komponen('menu_aksi', [...])`: tombol ⋮ dengan menu tindakan; butir berbahaya (Hapus, Kosongkan) selalu paling bawah, merah, dengan konfirmasi `data-konfirmasi` (`konfirmasi.js`); bisa dipakai papan ketik; tanpa skrip tetap bisa dipakai (misalnya `<details>`).
- [ ] Pedoman di halaman gaya: di tabel paling banyak 1–2 tombol utama tampil, sisanya di ⋮; di kartu, aksi yang mengubah data dipisah dari tautan navigasi.
- [ ] Diterapkan di tabel Bantuan (`pengaturan/faq/index.php:110-127`: naik, turun, Ubah, Sembunyikan, Hapus) sebagai contoh pertama.

## Berkas dan uji

Komponen baru di `app/Views/komponen/`, CSS, skrip kecil, `admin/gaya.php`, `pengaturan/faq/index.php`.

Uji: `vendor/bin/phpunit --filter 'Komponen|Faq|Bantuan|KepalaKeamanan'`.

## Selesai bila

Uji lulus; baris Bantuan satu baris dengan menu ⋮; Hapus meminta konfirmasi.

## Catatan

K391 butir 2. Tabel lain mengikuti di tugas modulnya.
