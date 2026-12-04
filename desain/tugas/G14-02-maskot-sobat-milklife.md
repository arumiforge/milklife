# G14-02 Maskot asisten "Sobat MilkLife"

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 (K255) |
| Dibuat | 4 Desember 2026 |
| Dipakai oleh | F14-16 (tombol mengambang dan panel obrolan asisten) |

## Tujuan

Maskot tetap untuk asisten AI web, "Sobat MilkLife": teman ramah yang membantu siswa, orang tua, dan guru menemukan informasi lomba. Harus terlihat keren dan mudah dikenali walau kecil (tombol 56 piksel di ponsel).

## Tokoh

**Tetesan susu bergaya chibi** setinggi kira-kira dua kepala: badan berbentuk tetes susu putih krem (`#FFFDF7`) dengan bayangan biru muda lembut, mata anime besar berkilau, pipi merah muda, senyum percaya diri. Ikat kepala olahraga oranye `#E85F31` dengan ujung berkibar, sepatu lari biru tua `#021F7B` bergaris biru muda `#9BCCEC`, sarung tangan putih kecil. Tidak berpakaian lain dan tidak memakai logo; tidak bernomor dada.

Gaya: **anime olahraga 2D cel-shaded** sesuai `AGENTS.md` bagian "Gaya bersama", garis dan cahaya sama dengan `public/aset/gambar/tokoh/lembar-tokoh.webp` (satu sumber cahaya dari kiri atas), palet K153. Siluet harus tetap terbaca di latar putih dan latar biru tua `#021F7B` (beri garis tepi biru tua tipis).

## Keluaran

Folder `public/aset/gambar/asisten/`, **WebP alfa (latar transparan)**.

| Berkas | Ukuran | Paling besar | Isi |
|---|---|---|---|
| `sobat-lembar.webp` | 1600 × 900 | 250 KB | Lembar tokoh: tampak depan, samping, belakang, dan tiga ekspresi (senang, berpikir, maaf) untuk rujukan |
| `sobat.webp` | 768 × 768 | 90 KB | Seluruh badan, melambai dengan satu tangan, sedikit melompat, sapaan di panel obrolan |
| `sobat-tombol.webp` | 192 × 192 | 20 KB | Kepala dan badan atas, melambai, menghadap kanan depan, mengisi 85% kanvas; jelas saat 56 dan 40 piksel |
| `sobat-avatar.webp` | 128 × 128 | 12 KB | Wajah dan ikat kepala saja, tersenyum, komposisi aman untuk dipotong lingkaran |
| `sobat-berpikir.webp` | 384 × 384 | 40 KB | Mengetuk dagu sambil melihat stopwatch kecil, satu tanda tanya kecil di atas kepala boleh berupa bentuk, bukan huruf |
| `sobat-arahan.webp` | 384 × 384 | 40 KB | Menunjuk ke kanan dengan semangat ke papan penunjuk jalan kosong (tanpa tulisan) |
| `sobat-maaf.webp` | 384 × 384 | 40 KB | Menggaruk kepala, tersenyum malu, keringat kecil |
| `sobat-sapa-latar.webp` | 960 × 400 | 80 KB | Pita sapaan lebar: Sobat berlari di lintasan atletik biru di sisi kiri, sisi kanan kosong terang untuk teks; tokoh A dan D dari G10-01 boleh tampil kecil di belakang |

## Larangan

Tanpa teks, huruf, angka, logo, atau merek (logo resmi tidak ditempel pada maskot). Tanpa latar berwarna penuh selain `sobat-sapa-latar.webp`, tanpa bingkai, titik hiasan, halftone, atau wajah realistis. Tidak meniru maskot, tokoh, atau adegan dari merek atau anime lain. Bentuk dan warna sama persis di semua berkas.

## Selesai bila

Delapan berkas sesuai tabel, `desain/catatan/G14-02.md` ada (ukuran, besar berkas, ringkasan arahan tiap gambar), dan PR menampilkan pratinjau `sobat-tombol.webp` pada 56 dan 40 piksel di latar putih dan biru tua.
