# G14-03 Animasi maskot "Sobat MilkLife"

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 (K259) |
| Dibuat | 4 Desember 2026 |
| Dipakai oleh | F14-19 (tombol mengambang dan panel obrolan asisten; berkas dipakai otomatis bila ada) |
| Melengkapi | G14-02 (berkas diam tetap ada dan tidak diubah) |

## Tujuan

Sobat MilkLife terlihat hidup: berkedip, melambai, berpikir, dan menunjuk dengan gerak sungguhan per bingkai. Dipakai bersama animasi CSS F14-19 dan hanya tampil bila pengunjung tidak memilih "kurangi gerak".

## Tokoh

Sama persis dengan G14-02 (`desain/catatan/G14-02.md`, `public/aset/gambar/asisten/sobat-lembar.webp`): bentuk, warna, garis tepi biru tua tipis, ikat kepala oranye, sepatu biru tua. Gaya anime 2D cel-shaded sesuai `AGENTS.md`.

## Keluaran

Folder `public/aset/gambar/asisten/`, **WebP beranimasi, alfa (latar transparan), berulang tanpa akhir** (`loop=0`). Bingkai pertama sama dengan pose berkas diam G14-02 yang sepadan, dan bingkai terakhir menyambung mulus ke bingkai pertama. Bingkai digambar satu per satu dengan pose konsisten, lalu dirangkai dengan Pillow (`save_all=True`, `duration` per bingkai, `loop=0`, `lossless=False`, `quality` 80–90, `method=6`), tanpa tepi bergerigi di latar putih dan biru tua `#021F7B`.

| Berkas | Ukuran | Bingkai | Satu putaran | Paling besar | Gerak |
|---|---|---|---|---|---|
| `sobat-tombol-gerak.webp` | 192 × 192 | 10–16 | 2,4 detik | 120 KB | Pose `sobat-tombol.webp`: tangan melambai dua kali lalu diam sejenak, berkedip sekali, ujung ikat kepala berkibar pelan |
| `sobat-gerak.webp` | 384 × 384 | 12–18 | 2 detik | 220 KB | Pose `sobat.webp`: melompat kecil sambil melambai, mendarat lembut |
| `sobat-berpikir-gerak.webp` | 384 × 384 | 10–16 | 1,6 detik | 160 KB | Pose `sobat-berpikir.webp`: jari mengetuk dagu, jarum stopwatch bergerak, bentuk tanda tanya kecil naik-turun (bentuk, bukan huruf) |
| `sobat-arahan-gerak.webp` | 384 × 384 | 8–12 | 1,4 detik | 140 KB | Pose `sobat-arahan.webp`: tangan menunjuk maju-mundur dua kali ke papan penunjuk kosong |
| `sobat-maaf-gerak.webp` | 384 × 384 | 8–12 | 1,6 detik | 140 KB | Pose `sobat-maaf.webp`: menggaruk kepala, tetes keringat kecil jatuh, senyum malu |

## Larangan

Tanpa teks, huruf, angka, logo, atau merek. Tanpa latar berwarna, bingkai, titik hiasan, kedipan cepat atau kilatan (paling banyak 3 perubahan terang-gelap per detik), dan tanpa wajah realistis. Tidak meniru maskot atau anime lain. Bentuk dan warna sama persis dengan G14-02 di setiap bingkai.

## Selesai bila

Lima berkas sesuai tabel (ukuran, besar berkas, berulang, alfa), `desain/catatan/G14-03.md` ada (jumlah bingkai, lama tiap bingkai, besar berkas, ringkasan gerak), dan PR menampilkan pratinjau `sobat-tombol-gerak.webp` pada 56 piksel di latar putih dan biru tua serta lembar bingkai (semua bingkai berjajar) tiap berkas.
