# G14-01 Ilustrasi nomor lomba putra dan putri

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 (K243) |
| Dibuat | 4 Desember 2026 |
| Dipakai oleh | F14-08 (`IlustrasiBeranda::nomor()` memilih berkas `-putra`/`-putri` bila ada) |
| Melengkapi | G10-05 (berkas lama tetap untuk nomor campuran) |

## Tujuan

Tiap nomor lomba punya ilustrasi **atlet putra** dan **atlet putri** yang sedang melakukan lomba itu, supaya jadwal nomor putra tidak lagi menampilkan atlet putri (dan sebaliknya). Tujuh ilustrasi G10-05 yang hanya bergambar benda (estafet, Formula 1, cakram, lembing, tolak peluru, trilomba, turbo throw) juga dibuat dengan atlet.

Gaya: **anime olahraga 2D cel-shaded** sesuai `AGENTS.md` bagian "Gaya bersama", rujukan `desain/referensi/gaya-anime-lintasan.webp`, dan tokoh `public/aset/gambar/tokoh/lembar-tokoh.webp`. Ukuran, garis, dan komposisi sama dengan G10-05 (`public/aset/gambar/nomor/lompat-tinggi.webp` dan `lari-pendek.webp` sebagai acuan): satu atlet seluruh badan, latar transparan tanpa lingkaran atau kotak, alat lomba dan sedikit lintasan/pasir boleh ada. Harus tetap jelas saat dikecilkan sampai 64 piksel.

Atlet putra dan putri sama-sama anak sekolah Indonesia usia SD sampai SMA, pakaian olahraga sopan (celana pendek selutut atau celana panjang). Sebagian atlet putri memakai jilbab olahraga (paling sedikit 5 dari 14). Warna kaus berganti antara biru muda, biru tua, dan oranye seperti G10-05. Putra dan putri satu nomor tidak harus berpose sama, tapi jelas lomba yang sama.

## Keluaran

Folder `public/aset/gambar/nomor/`, **WebP alfa 512 × 512, paling besar 60 KB**, 28 berkas. Berkas G10-05 yang sudah ada **tidak diubah dan tidak dihapus**.

| Nomor | Berkas putra | Berkas putri | Gambar |
|---|---|---|---|
| Lari 40/60/80/100 m | `lari-pendek-putra.webp` | `lari-pendek-putri.webp` | Pelari keluar dari balok start |
| Lari 400–1500 m | `lari-menengah-putra.webp` | `lari-menengah-putri.webp` | Pelari di tikungan lintasan |
| Jalan Cepat | `jalan-cepat-putra.webp` | `jalan-cepat-putri.webp` | Pejalan cepat dengan ayunan lengan, satu kaki selalu menapak |
| Estafet | `estafet-putra.webp` | `estafet-putri.webp` | Pelari membawa tongkat estafet, lengan terulur menyerahkan tongkat |
| Lompat Jauh | `lompat-jauh-putra.webp` | `lompat-jauh-putri.webp` | Pelompat melayang di atas bak pasir |
| Lompat Tinggi | `lompat-tinggi-putra.webp` | `lompat-tinggi-putri.webp` | Pelompat melewati mistar gaya flop |
| Tolak Peluru | `tolak-peluru-putra.webp` | `tolak-peluru-putri.webp` | Atlet menolak peluru dari leher |
| Lempar Lembing | `lempar-lembing-putra.webp` | `lempar-lembing-putri.webp` | Atlet melempar lembing dengan langkah silang |
| Lempar Cakram | `lempar-cakram-putra.webp` | `lempar-cakram-putri.webp` | Atlet berputar melempar cakram |
| Frog Jump | `frog-jump-putra.webp` | `frog-jump-putri.webp` | Anak melompat jongkok |
| Turbo Throw | `turbo-throw-putra.webp` | `turbo-throw-putri.webp` | Anak melempar turbo busa bersirip |
| Kanga's Escape | `kangas-escape-putra.webp` | `kangas-escape-putri.webp` | Anak melompati gawang rendah busa |
| Formula 1 | `formula-1-putra.webp` | `formula-1-putri.webp` | Anak berlari berkelok di antara kerucut dan gawang mini |
| Trilomba / Pancalomba | `trilomba-putra.webp` | `trilomba-putri.webp` | Satu atlet melompat jauh, dengan peluru dan garis lintasan kecil di sekitarnya |

## Logo di kaus (K153)

Sama dengan G10-05: kaus digambar dengan area dada polos, lalu logo resmi `sumber/logo/logo-milklife-athletics-challenge.webp` ditempel apa adanya dengan skrip pasca-proses (sekitar 18–22% lebar dada, sedikit perspektif mengikuti badan, tidak tertutup lengan). Bila dada tidak terlihat jelas, logo tidak ditempel. Logo tidak pernah digambar model. Skrip tidak di-commit; langkahnya ditulis di `desain/catatan/G14-01.md`.

## Larangan

Tanpa teks, huruf, angka, nomor dada, merek selain logo tempelan, wajah realistis, titik hiasan, halftone, bingkai, atau latar berwarna penuh. Tidak meniru tokoh atau adegan anime lain.

## Selesai bila

28 berkas sesuai tabel, `desain/catatan/G14-01.md` ada (ukuran, besar berkas, ringkasan arahan tiap gambar), dan PR menampilkan pratinjau 128 dan 64 piksel berpasangan putra/putri.
