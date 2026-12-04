# F14-06 Our Athletes kartu mendatar dua baris

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Bagian "Our Athletes" di halaman depan menjadi dua baris kartu atlet yang bergeser tanpa akhir berlawanan arah (K245, K238).

## Hasil

- [ ] Data: 40 atlet acak dari sumber yang sama dengan gelembung sekarang (`GelembungAtlet`, pendaftaran terverifikasi, bukan Tidak ikut), dibagi dua baris masing-masing 20; bila atlet kurang dari 40, dibagi rata; kurang dari 6, satu baris diam.
- [ ] Kartu mendatar: avatar lingkaran (`komponen('avatar')`) di kiri; di kanannya nama (tebal, satu baris terpotong rapi), nama sekolah di bawahnya, lalu baris bawah berisi pil KU dan di sebelah kanannya satu nomor lomba. Lebar kartu tetap, tinggi sama.
- [ ] Gerak CSS (`@keyframes` translate) dengan isi digandakan supaya tanpa sambungan; baris atas ke kiri, baris bawah ke kanan, kecepatan tenang (sekitar 40–60 detik per putaran). Salinan kedua `aria-hidden` dan `inert`.
- [ ] Ketuk/klik pada baris menjeda baris itu dan ketukan berikutnya menjalankan lagi, dengan tanda "Dijeda" (pola F14-05). Berhenti saat ditunjuk/difokus; kurangi gerak: kartu diam dan bisa digulir mendatar.
- [ ] Kartu menaut ke halaman Peserta dengan pencarian nama atlet itu (hanya bila halaman Peserta menyala); ketukan pertama pada baris yang sedang bergerak hanya menjeda, bukan membuka tautan.
- [ ] Angka ringkas dan tokoh G10-01 tetap; teks bagian disesuaikan. `gelembung-atlet.js` dihapus bila tidak dipakai lagi.
- [ ] Uji terdampak disesuaikan; dicoba di 1366 px dan 390 px.

## Berkas dan uji

`app/Views/beranda/_tokoh.php`, `app/Libraries/GelembungAtlet.php`, `app/Libraries/IsiHalamanDepan.php` (bagian atlet saja), `public/aset/js/gelembung-atlet.js` (diganti berkas baru), `app/Views/beranda.php` (muat skrip), CSS sumber Tailwind bila perlu. Dikerjakan setelah F14-05 digabung (pola ketuk jeda). Uji `--filter "Beranda|Gelembung|HalamanDepan"`.

## Selesai bila

Uji terdampak lulus; tangkapan layar desktop dan ponsel di PR.

## Catatan

Pesan pemilik 4 Desember 2026: "buat Our Athletes dengan desain mendatar yang bergeser otomatis tiada akhir, desain: avatar di kiri, terus nama dan bawahnya nama sekolah, bawahnya KU dan sebelah kanannya nomor lomba"; wawancara: dua baris berlawanan arah.
